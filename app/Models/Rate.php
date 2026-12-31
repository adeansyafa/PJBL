<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class Rate implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = '
            SELECT r.id, r.zone_id, r.layanan, r.tarif_per_kg, r.estimasi_hari,
                   z.nama_zona, z.daftar_wilayah
            FROM rates r
            INNER JOIN zones z ON z.id = r.zone_id
            ORDER BY z.id ASC, r.tarif_per_kg ASC
        ';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.zone_id, r.layanan, r.tarif_per_kg, r.estimasi_hari, z.nama_zona
             FROM rates r
             INNER JOIN zones z ON z.id = r.zone_id
             WHERE r.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllZones(): array
    {
        return $this->db->query('SELECT id, nama_zona, daftar_wilayah FROM zones ORDER BY id ASC')->fetchAll();
    }

    public function findZoneById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nama_zona, daftar_wilayah FROM zones WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function createZone(string $namaZona, string $daftarWilayah): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO zones (nama_zona, daftar_wilayah) VALUES (:nama_zona, :daftar_wilayah) RETURNING id'
        );
        $stmt->execute([
            'nama_zona' => $namaZona,
            'daftar_wilayah' => $daftarWilayah,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function updateZone(int $id, string $namaZona, string $daftarWilayah): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE zones SET nama_zona = :nama_zona, daftar_wilayah = :daftar_wilayah WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id,
            'nama_zona' => $namaZona,
            'daftar_wilayah' => $daftarWilayah,
        ]);
    }

    public function findByZoneAndService(int $zoneId, string $layanan): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, zone_id, layanan, tarif_per_kg, estimasi_hari
             FROM rates
             WHERE zone_id = :zone_id AND layanan = :layanan
             LIMIT 1'
        );
        $stmt->execute([
            'zone_id' => $zoneId,
            'layanan' => $layanan,
        ]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function createRate(int $zoneId, string $layanan, float $tarifPerKg, int $estimasiHari): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO rates (zone_id, layanan, tarif_per_kg, estimasi_hari)
             VALUES (:zone_id, :layanan, :tarif_per_kg, :estimasi_hari) RETURNING id'
        );
        $stmt->execute([
            'zone_id' => $zoneId,
            'layanan' => $layanan,
            'tarif_per_kg' => $tarifPerKg,
            'estimasi_hari' => $estimasiHari,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function updateRate(int $id, float $tarifPerKg, int $estimasiHari): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE rates SET tarif_per_kg = :tarif_per_kg, estimasi_hari = :estimasi_hari WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id,
            'tarif_per_kg' => $tarifPerKg,
            'estimasi_hari' => $estimasiHari,
        ]);
    }

    /**
     * Menghitung ongkir dan tanggal estimasi tiba secara server-side.
     * Berat dibulatkan ke atas per kg minimal 1 kg.
     *
     * @return array{tarif_per_kg:float,berat_dihitung:int,ongkir:float,estimasi_hari:int,estimasi_tiba:string}|null
     */
    public function calculateShipping(int $zoneId, string $layanan, float $berat): ?array
    {
        if ($berat <= 0) {
            return null;
        }

        $rate = $this->findByZoneAndService($zoneId, $layanan);
        if ($rate === null) {
            return null;
        }

        $chargeableWeight = max(1, (int) ceil($berat));
        $tarifPerKg = (float) $rate['tarif_per_kg'];
        $estimasiHari = max(1, (int) $rate['estimasi_hari']);
        $ongkir = $chargeableWeight * $tarifPerKg;
        $estimasiTiba = date('Y-m-d', strtotime('+' . $estimasiHari . ' days'));

        return [
            'tarif_per_kg' => $tarifPerKg,
            'berat_dihitung' => $chargeableWeight,
            'ongkir' => $ongkir,
            'estimasi_hari' => $estimasiHari,
            'estimasi_tiba' => $estimasiTiba,
        ];
    }

    /**
     * Menghitung seluruh opsi layanan dan estimasi ongkir untuk suatu zona tujuan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calculateAllServicesForZone(int $zoneId, float $berat): array
    {
        if ($berat <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT id, zone_id, layanan, tarif_per_kg, estimasi_hari
             FROM rates
             WHERE zone_id = :zone_id
             ORDER BY tarif_per_kg ASC, estimasi_hari ASC'
        );
        $stmt->execute(['zone_id' => $zoneId]);
        $rows = $stmt->fetchAll();

        $chargeableWeight = max(1, (int) ceil($berat));
        $results = [];
        foreach ($rows as $rate) {
            $tarifPerKg = (float) $rate['tarif_per_kg'];
            $estimasiHari = max(1, (int) $rate['estimasi_hari']);
            $results[] = [
                'id' => (int) $rate['id'],
                'zone_id' => (int) $rate['zone_id'],
                'layanan' => (string) $rate['layanan'],
                'tarif_per_kg' => $tarifPerKg,
                'berat_dihitung' => $chargeableWeight,
                'ongkir' => $chargeableWeight * $tarifPerKg,
                'estimasi_hari' => $estimasiHari,
                'estimasi_tiba' => date('Y-m-d', strtotime('+' . $estimasiHari . ' days')),
            ];
        }

        return $results;
    }

    /**
     * @return array<int, string>
     */
    public function getDistinctServices(): array
    {
        $rows = $this->db->query('SELECT DISTINCT layanan FROM rates ORDER BY layanan ASC')->fetchAll();
        return array_map(static fn(array $r): string => (string) $r['layanan'], $rows);
    }
}
