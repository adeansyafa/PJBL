<?php
declare(strict_types=1);
// CLI: pengujian session PHP melalui PostgreSQL, tanpa akun nyata.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Core\Auth;
use App\Core\Database;

$ids = [];
$lines = [];
$failed = false;
try {
    Auth::startSession();
    $first = session_id();
    $ids[] = $first;
    $marker = bin2hex(random_bytes(16));
    $_SESSION['_test_session_marker'] = $marker;
    if (!session_write_close()) {
        throw new RuntimeException('Gagal menyimpan session.');
    }
    $db = Database::getConnection();
    $assertRow = static function (string $id, bool $expected) use ($db): void {
        $stmt = $db->prepare('SELECT 1 FROM public.app_sessions WHERE session_hash = :hash AND expires_at > clock_timestamp()');
        $stmt->execute(['hash' => hash('sha256', $id)]);
        if (($stmt->fetchColumn() !== false) !== $expected) {
            throw new RuntimeException('Status row session tidak sesuai.');
        }
    };
    $assertRow($first, true);
    $lines[] = 'OK sesi tersimpan di PostgreSQL.';

    // Dibuka kembali melalui handler dengan koneksi baru, bukan file session lokal.
    session_id($first);
    Auth::startSession();
    if (($_SESSION['_test_session_marker'] ?? '') !== $marker || session_id() !== $first) {
        throw new RuntimeException('Session tidak dapat dibaca kembali.');
    }
    $lines[] = 'OK data session dibaca kembali dari koneksi baru.';

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Regenerasi ID session gagal.');
    }
    $second = session_id();
    $ids[] = $second;
    if ($second === $first || ($_SESSION['_test_session_marker'] ?? '') !== $marker) {
        throw new RuntimeException('Regenerasi ID session tidak sesuai.');
    }
    session_write_close();
    $assertRow($first, false);
    $assertRow($second, true);
    $lines[] = 'OK session lama dinonaktifkan setelah ID diperbarui.';

    session_id($second);
    Auth::startSession();
    if (($_SESSION['_test_session_marker'] ?? '') !== $marker) {
        throw new RuntimeException('Session baru tidak terbaca.');
    }
    Auth::logout();
    $assertRow($second, false);
    $lines[] = 'OK logout menghapus sesi dan ID lama tidak berlaku.';

    // Strict mode must replace an expired ID.
    $expired = bin2hex(random_bytes(16));
    $ids[] = $expired;
    $stmt = $db->prepare("INSERT INTO public.app_sessions (session_hash,payload,expires_at)
        VALUES (:hash, :payload, clock_timestamp() - interval '1 minute')");
    $stmt->execute(['hash' => hash('sha256', $expired), 'payload' => base64_encode('')]);
    session_id($expired);
    Auth::startSession();
    $newId = session_id();
    $ids[] = $newId;
    if ($newId === $expired) {
        throw new RuntimeException('Strict mode menerima ID kedaluwarsa.');
    }
    Auth::logout();
    $lines[] = 'OK strict mode menolak ID kedaluwarsa.';
} catch (Throwable $e) {
    $failed = true;
    $lines[] = 'GAGAL: ' . $e->getMessage();
} finally {
    try {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_abort(); // No test state left to be written on shutdown.
        }
        $db = Database::getConnection();
        $cleanup = $db->prepare('DELETE FROM public.app_sessions WHERE session_hash = :hash');
        foreach (array_unique($ids) as $id) {
            if ($id !== '') {
                $cleanup->execute(['hash' => hash('sha256', $id)]);
            }
        }
        $lines[] = 'OK data session tes dibersihkan.';
    } catch (Throwable) {
        $failed = true;
        $lines[] = 'GAGAL cleanup sesi tes; biarkan expired, jangan hapus sesi pengguna lain.';
    }
}
echo implode(PHP_EOL, $lines) . PHP_EOL;
exit($failed ? 1 : 0);
