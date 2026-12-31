<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class DeliveryProof implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        return $this->db->query(
            'SELECT id, shipment_id, foto, nama_penerima, waktu FROM delivery_proofs ORDER BY waktu DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, shipment_id, foto, nama_penerima, waktu FROM delivery_proofs WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findByShipmentId(int $shipmentId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, shipment_id, foto, nama_penerima, waktu FROM delivery_proofs WHERE shipment_id = :shipment_id LIMIT 1'
        );
        $stmt->execute(['shipment_id' => $shipmentId]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function create(int $shipmentId, string $foto, string $namaPenerima): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO delivery_proofs (shipment_id, foto, nama_penerima)
             VALUES (:shipment_id, :foto, :nama_penerima) RETURNING id'
        );
        $stmt->execute([
            'shipment_id' => $shipmentId,
            'foto' => $foto,
            'nama_penerima' => $namaPenerima,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
