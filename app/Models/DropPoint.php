<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class DropPoint implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = '
            SELECT dp.*, z.nama_zona
            FROM drop_points dp
            INNER JOIN zones z ON z.id = dp.zone_id
            ORDER BY dp.is_active DESC, dp.zone_id ASC, dp.nama_agen ASC
        ';
        $rows = $this->db->query($sql)->fetchAll();

        return array_map(fn(array $row): array => $this->enrichWithOpenStatus($row), $rows);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT dp.*, z.nama_zona
             FROM drop_points dp
             INNER JOIN zones z ON z.id = dp.zone_id
             WHERE dp.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $this->enrichWithOpenStatus($row) : null;
    }

    /**
     * Pencarian dan filter agen/drop point berdasarkan kata kunci, zona, dan status Buka/Tutup.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $q = '', ?int $zoneId = null, string $statusFilter = 'all'): array
    {
        $where = ['1=1'];
        $params = [];

        $trimmedQ = trim($q);
        if ($trimmedQ !== '') {
            $where[] = '(dp.nama_agen ILIKE :q1 OR dp.kota_kecamatan ILIKE :q2 OR dp.alamat ILIKE :q3 OR dp.kode_agen ILIKE :q4 OR z.nama_zona ILIKE :q5)';
            $like = '%' . $trimmedQ . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        if ($zoneId !== null && $zoneId > 0) {
            $where[] = 'dp.zone_id = :zone_id';
            $params['zone_id'] = $zoneId;
        }

        $sql = '
            SELECT dp.*, z.nama_zona
            FROM drop_points dp
            INNER JOIN zones z ON z.id = dp.zone_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY dp.is_active DESC, dp.zone_id ASC, dp.nama_agen ASC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = array_map(fn(array $row): array => $this->enrichWithOpenStatus($row), $stmt->fetchAll());

        $normalizedStatus = strtolower(trim($statusFilter));
        if ($normalizedStatus === 'open' || $normalizedStatus === 'buka') {
            return array_values(array_filter($rows, static fn(array $r): bool => (bool) $r['is_open']));
        }
        if ($normalizedStatus === 'closed' || $normalizedStatus === 'tutup') {
            return array_values(array_filter($rows, static fn(array $r): bool => !(bool) $r['is_open']));
        }

        return $rows;
    }

    /**
     * @return array{total:int,open:int,closed:int}
     */
    public function getSummaryCounts(): array
    {
        $all = $this->findAll();
        $open = 0;
        foreach ($all as $item) {
            if (!empty($item['is_open'])) {
                $open++;
            }
        }

        return [
            'total' => count($all),
            'open' => $open,
            'closed' => count($all) - $open,
        ];
    }

    /**
     * Menghitung status Buka/Tutup real-time berdasarkan waktu Asia/Jakarta,
     * hari operasional, dan flag is_active.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function enrichWithOpenStatus(array $row): array
    {
        $isActive = (int) ($row['is_active'] ?? 0) === 1;
        $jamBuka = substr((string) ($row['jam_buka'] ?? '08:00:00'), 0, 5);
        $jamTutup = substr((string) ($row['jam_tutup'] ?? '20:00:00'), 0, 5);
        $hariOp = (string) ($row['hari_operasional'] ?? 'Senin - Minggu');

        $is24Hours = $jamBuka === '00:00' && ($jamTutup === '23:59' || $jamTutup === '24:00');
        $nowTime = date('H:i');
        $dayNum = (int) date('N'); // 1 (Senin) .. 7 (Minggu)

        $operatesToday = true;
        if (stripos($hariOp, 'Senin - Sabtu') !== false && $dayNum === 7) {
            $operatesToday = false;
        } elseif (stripos($hariOp, 'Senin - Jumat') !== false && $dayNum >= 6) {
            $operatesToday = false;
        }

        $withinHours = $is24Hours || ($nowTime >= $jamBuka && $nowTime <= $jamTutup);
        $isOpen = $isActive && $operatesToday && $withinHours;

        $row['is_open'] = $isOpen;
        $row['status_label'] = $isOpen ? 'Buka' : 'Tutup';
        $row['jam_operasional'] = $is24Hours ? '24 Jam' : "{$jamBuka} - {$jamTutup} WIB";

        return $row;
    }
}
