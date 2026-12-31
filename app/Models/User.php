<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class User implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nama, email, role, created_at FROM users ORDER BY role ASC, nama ASC'
        );
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nama, email, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nama, email, password_hash, role, created_at FROM users WHERE LOWER(email) = :email LIMIT 1'
        );
        $stmt->execute(['email' => trim(strtolower($email))]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findCouriers(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nama, email, created_at FROM users WHERE role = 'kurir' ORDER BY nama ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Statistik performa pengantaran setiap kurir untuk grafik Chart.js dashboard admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCourierPerformance(): array
    {
        $sql = "
            SELECT
                u.id,
                u.nama,
                SUM(CASE WHEN s.status_terakhir = 'Terkirim' THEN 1 ELSE 0 END) AS terkirim,
                SUM(CASE WHEN s.status_terakhir IN ('Dikemas', 'Dalam Perjalanan', 'Sedang Diantar') AND s.deleted_at IS NULL THEN 1 ELSE 0 END) AS dalam_proses,
                SUM(CASE WHEN s.status_terakhir = 'Gagal Kirim' AND s.deleted_at IS NULL THEN 1 ELSE 0 END) AS gagal_kirim,
                SUM(CASE WHEN s.status_terakhir = 'Retur' THEN 1 ELSE 0 END) AS retur
            FROM users u
            LEFT JOIN shipments s ON s.kurir_id = u.id
            WHERE u.role = 'kurir'
            GROUP BY u.id, u.nama
            ORDER BY u.nama ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
