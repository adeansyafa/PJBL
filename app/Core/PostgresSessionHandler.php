<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;
use Throwable;

/**
 * PostgreSQL-backed PHP sessions; per-ID transaction-level advisory lock.
 * Connection is separate from application model transactions and released on close.
 * Stored ID is SHA-256, payload is encoded (not encrypted). Keep table private.
 */
final class PostgresSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?PDO $db = null;
    private ?string $lockedHash = null;
    private int $ttl;

    public function __construct(int $ttl = 7200)
    {
        if ($ttl < 300 || $ttl > 86400) {
            throw new RuntimeException('TTL session di luar batas konfigurasi.');
        }
        $this->ttl = $ttl;
    }

    private function db(): PDO
    {
        return $this->db ??= Database::newConnection();
    }

    private static function validIdFormat(string $id): bool
    {
        return preg_match('/^[a-zA-Z0-9,-]{16,256}$/D', $id) === 1;
    }

    private function hashId(string $id): string
    {
        if (!self::validIdFormat($id)) {
            throw new RuntimeException('Format ID session tidak valid.');
        }
        return hash('sha256', $id);
    }

    private function finish(): void
    {
        if ($this->db !== null && $this->db->inTransaction()) {
            $this->db->commit();
        }
        $this->lockedHash = null;
    }

    private function fail(Throwable $e): never
    {
        if ($this->db !== null && $this->db->inTransaction()) {
            try {
                $this->db->rollBack();
            } catch (Throwable) {
                // Connection may already be closed.
            }
        }
        $this->lockedHash = null;
        $this->db = null;
        error_log('Orders Express session: operasi database gagal (' . $e->getCode() . ').');
        throw new RuntimeException('Session server Supabase tidak tersedia.', 0, $e);
    }

    /** Lock belongs to this transaction, not a pooled PostgreSQL connection. */
    private function lock(string $id): string
    {
        $hash = $this->hashId($id);
        $db = $this->db();
        if ($db->inTransaction() && $this->lockedHash === $hash) {
            return $hash;
        }
        $this->finish();
        $db->beginTransaction();
        $db->exec("SET LOCAL lock_timeout = '10s'");
        $stmt = $db->prepare('SELECT pg_advisory_xact_lock(hashtextextended(CAST(:hash AS text), 0))');
        $stmt->execute(['hash' => $hash]);
        $stmt->closeCursor();
        $this->lockedHash = $hash;
        return $hash;
    }

    public function open(string $path, string $name): bool
    {
        try {
            $this->db();
            return true;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function close(): bool
    {
        try {
            $this->finish();
            $this->db = null;
            return true;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function validateId(string $id): bool
    {
        if (!self::validIdFormat($id)) {
            return false;
        }
        try {
            $hash = $this->lock($id);
            $stmt = $this->db()->prepare(
                'SELECT 1 FROM public.app_sessions WHERE session_hash = :hash AND expires_at > clock_timestamp()'
            );
            $stmt->execute(['hash' => $hash]);
            $exists = $stmt->fetchColumn() !== false;
            $stmt->closeCursor();
            // Invalid/expired: release before PHP generates a new ID and calls read().
            if (!$exists) {
                $this->finish();
            }
            return $exists;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function read(string $id): string|false
    {
        try {
            $hash = $this->lock($id);
            $stmt = $this->db()->prepare(
                'SELECT payload FROM public.app_sessions WHERE session_hash = :hash AND expires_at > clock_timestamp()'
            );
            $stmt->execute(['hash' => $hash]);
            $stored = $stmt->fetchColumn();
            $stmt->closeCursor();
            if ($stored === false) {
                return '';
            }
            $decoded = base64_decode((string) $stored, true);
            if ($decoded === false) {
                throw new RuntimeException('Payload session rusak.');
            }
            return $decoded;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $hash = $this->lock($id);
            $stmt = $this->db()->prepare(
                "INSERT INTO public.app_sessions (session_hash, payload, expires_at, updated_at)
                 VALUES (:hash, :payload, clock_timestamp() + CAST(:ttl AS integer) * interval '1 second', clock_timestamp())
                 ON CONFLICT (session_hash) DO UPDATE SET
                    payload = EXCLUDED.payload, expires_at = EXCLUDED.expires_at, updated_at = EXCLUDED.updated_at"
            );
            $stmt->execute(['hash' => $hash, 'payload' => base64_encode($data), 'ttl' => $this->ttl]);
            $this->finish();
            return true;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    /** Preserve full data and extend idle TTL for PHP lazy-write sessions. */
    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        try {
            $hash = $this->lock($id);
            $stmt = $this->db()->prepare('DELETE FROM public.app_sessions WHERE session_hash = :hash');
            $stmt->execute(['hash' => $hash]);
            $this->finish();
            return true;
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            // Bounded cleanup on a separate connection; never abort the live session transaction.
            $db = Database::newConnection();
            return $db->exec(
                'DELETE FROM public.app_sessions WHERE session_hash IN (
                    SELECT session_hash FROM public.app_sessions
                    WHERE expires_at <= clock_timestamp()
                    ORDER BY expires_at LIMIT 200 FOR UPDATE SKIP LOCKED
                )'
            );
        } catch (Throwable $e) {
            error_log('Orders Express: cleanup session expired ditunda.');
            return 0;
        }
    }
}
