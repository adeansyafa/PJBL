<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class TrackingLog implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = '
            SELECT tl.id, tl.shipment_id, tl.status, tl.lokasi, tl.catatan, tl.petugas_id, tl.waktu,
                   u.nama AS petugas_nama
            FROM tracking_logs tl
            INNER JOIN users u ON u.id = tl.petugas_id
            ORDER BY tl.waktu DESC, tl.id DESC
        ';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT tl.id, tl.shipment_id, tl.status, tl.lokasi, tl.catatan, tl.petugas_id, tl.waktu,
                    u.nama AS petugas_nama
             FROM tracking_logs tl
             INNER JOIN users u ON u.id = tl.petugas_id
             WHERE tl.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByShipmentId(int $shipmentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT tl.id, tl.shipment_id, tl.status, tl.lokasi, tl.catatan, tl.petugas_id, tl.waktu,
                    u.nama AS petugas_nama, u.role AS petugas_role
             FROM tracking_logs tl
             INNER JOIN users u ON u.id = tl.petugas_id
             WHERE tl.shipment_id = :shipment_id
             ORDER BY tl.waktu ASC, tl.id ASC'
        );
        $stmt->execute(['shipment_id' => $shipmentId]);
        return $stmt->fetchAll();
    }

    /**
     * Selalu menambahkan baris baru (append-only) ke riwayat tracking_logs.
     */
    public function create(int $shipmentId, string $status, string $lokasi, ?string $catatan, int $petugasId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tracking_logs (shipment_id, status, lokasi, catatan, petugas_id)
             VALUES (:shipment_id, :status, :lokasi, :catatan, :petugas_id) RETURNING id'
        );
        $stmt->execute([
            'shipment_id' => $shipmentId,
            'status' => $status,
            'lokasi' => $lokasi,
            'catatan' => $catatan,
            'petugas_id' => $petugasId,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
