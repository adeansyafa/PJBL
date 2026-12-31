<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Interfaces\RepositoryInterface;
use PDO;

class ActivityLog implements RepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findAll(): array
    {
        $sql = '
            SELECT al.id, al.user_id, al.aksi, al.detail, al.waktu,
                   u.nama AS user_nama, u.role AS user_role
            FROM activity_logs al
            INNER JOIN users u ON u.id = al.user_id
            ORDER BY al.waktu DESC, al.id DESC
            LIMIT 200
        ';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT al.id, al.user_id, al.aksi, al.detail, al.waktu,
                    u.nama AS user_nama, u.role AS user_role
             FROM activity_logs al
             INNER JOIN users u ON u.id = al.user_id
             WHERE al.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function log(int $userId, string $aksi, string $detail): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO activity_logs (user_id, aksi, detail) VALUES (:user_id, :aksi, :detail) RETURNING id'
        );
        $stmt->execute([
            'user_id' => $userId,
            'aksi' => $aksi,
            'detail' => $detail,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,per_page:int,total_pages:int}
     */
    public function getPaginated(string $q = '', string $aksi = '', int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        if ($q !== '') {
            $where[] = '(al.detail ILIKE :q1 OR al.aksi ILIKE :q2 OR u.nama ILIKE :q3)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        if ($aksi !== '') {
            $where[] = 'al.aksi = :aksi';
            $params['aksi'] = $aksi;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM activity_logs al INNER JOIN users u ON u.id = al.user_id WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT al.id, al.user_id, al.aksi, al.detail, al.waktu,
                   u.nama AS user_nama, u.role AS user_role
            FROM activity_logs al
            INNER JOIN users u ON u.id = al.user_id
            WHERE {$whereSql}
            ORDER BY al.waktu DESC, al.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }
}
