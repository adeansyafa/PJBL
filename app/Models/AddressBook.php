<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use InvalidArgumentException;
use PDO;
use Throwable;

class AddressBook implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = '
            SELECT ab.*, z.nama_zona
            FROM address_book ab
            LEFT JOIN zones z ON z.id = ab.zone_id
            ORDER BY ab.is_default DESC, ab.updated_at DESC, ab.id DESC
        ';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ab.*, z.nama_zona
             FROM address_book ab
             LEFT JOIN zones z ON z.id = ab.zone_id
             WHERE ab.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUser(int $userId, string $tipe = ''): array
    {
        $where = ['ab.user_id = :user_id'];
        $params = ['user_id' => $userId];

        if ($tipe !== '' && in_array($tipe, ['penerima', 'pengirim'], true)) {
            $where[] = 'ab.tipe = :tipe';
            $params['tipe'] = $tipe;
        }

        $sql = '
            SELECT ab.*, z.nama_zona
            FROM address_book ab
            LEFT JOIN zones z ON z.id = ab.zone_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ab.is_default DESC, ab.updated_at DESC, ab.id DESC
        ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ab.*, z.nama_zona
             FROM address_book ab
             LEFT JOIN zones z ON z.id = ab.zone_id
             WHERE ab.id = :id AND ab.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(int $userId, array $data): array
    {
        $label = trim((string) ($data['label'] ?? ''));
        $tipe = trim((string) ($data['tipe'] ?? 'penerima'));
        $namaKontak = trim((string) ($data['nama_kontak'] ?? ''));
        $telepon = trim((string) ($data['telepon'] ?? ''));
        $alamat = trim((string) ($data['alamat'] ?? ''));
        $zoneIdRaw = $data['zone_id'] ?? '';
        $zoneId = ($zoneIdRaw !== '' && $zoneIdRaw !== null) ? (int) $zoneIdRaw : null;
        $isDefault = !empty($data['is_default']) ? 1 : 0;

        if (!in_array($tipe, ['penerima', 'pengirim'], true)) {
            throw new InvalidArgumentException('Tipe alamat harus Penerima atau Pengirim.');
        }

        if ($label === '' || $namaKontak === '' || $telepon === '' || $alamat === '') {
            throw new InvalidArgumentException('Label, nama kontak, nomor telepon, dan alamat lengkap wajib diisi.');
        }

        if (preg_match('/^[0-9+\-\s]{8,25}$/', $telepon) !== 1) {
            throw new InvalidArgumentException('Nomor telepon kontak harus terdiri dari 8–25 karakter angka/tanda hubung.');
        }

        if ($zoneId !== null) {
            $rateModel = new Rate($this->db);
            if ($rateModel->findZoneById($zoneId) === null) {
                throw new InvalidArgumentException('Zona tujuan yang dipilih tidak ditemukan.');
            }
        }

        $this->db->beginTransaction();
        try {
            if ($isDefault === 1) {
                $resetStmt = $this->db->prepare(
                    'UPDATE address_book SET is_default = 0 WHERE user_id = :user_id AND tipe = :tipe'
                );
                $resetStmt->execute([
                    'user_id' => $userId,
                    'tipe' => $tipe,
                ]);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO address_book
                 (user_id, label, tipe, nama_kontak, telepon, alamat, zone_id, is_default)
                 VALUES
                 (:user_id, :label, :tipe, :nama_kontak, :telepon, :alamat, :zone_id, :is_default) RETURNING id'
            );
            $stmt->execute([
                'user_id' => $userId,
                'label' => $label,
                'tipe' => $tipe,
                'nama_kontak' => $namaKontak,
                'telepon' => $telepon,
                'alamat' => $alamat,
                'zone_id' => $zoneId,
                'is_default' => $isDefault,
            ]);

            $newId = (int) $stmt->fetchColumn();
            $this->db->commit();

            return $this->findByIdForUser($newId, $userId) ?? ['id' => $newId];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM address_book WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
