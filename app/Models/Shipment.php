<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use App\Interfaces\RepositoryInterface;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

class Shipment implements RepositoryInterface
{
    public const STATUSES = [
        'Diterima Gudang',
        'Dikemas',
        'Dalam Perjalanan',
        'Sedang Diantar',
        'Terkirim',
        'Gagal Kirim',
        'Retur',
    ];

    public const ALLOWED_TRANSITIONS = [
        'Diterima Gudang' => ['Dikemas'],
        'Dikemas' => ['Dalam Perjalanan'],
        'Dalam Perjalanan' => ['Sedang Diantar'],
        'Sedang Diantar' => ['Terkirim', 'Gagal Kirim'],
        'Gagal Kirim' => ['Sedang Diantar', 'Retur'],
        'Terkirim' => [],
        'Retur' => [],
    ];

    public const EDITABLE_STATUSES = [
        'Diterima Gudang',
        'Dikemas',
        'Dalam Perjalanan',
    ];

    public const ARCHIVABLE_STATUSES = [
        'Terkirim',
        'Retur',
    ];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Memvalidasi transisi status berdasarkan state machine dan peran aktor.
     * Penanganan Gagal Kirim (jadwalkan ulang ke Sedang Diantar atau Retur) khusus Admin.
     */
    public static function canTransition(string $currentStatus, string $nextStatus, string $actorRole): bool
    {
        if (!isset(self::ALLOWED_TRANSITIONS[$currentStatus])) {
            return false;
        }

        if (!in_array($nextStatus, self::ALLOWED_TRANSITIONS[$currentStatus], true)) {
            return false;
        }

        if ($currentStatus === 'Gagal Kirim' && $actorRole !== 'admin') {
            return false;
        }

        return in_array($actorRole, ['admin', 'kurir'], true);
    }

    /**
     * Mengembalikan daftar status tujuan yang sah untuk aktor tertentu.
     *
     * @return array<int, string>
     */
    public static function allowedNextStatuses(string $currentStatus, string $actorRole): array
    {
        $candidates = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
        return array_values(array_filter(
            $candidates,
            static fn(string $next): bool => self::canTransition($currentStatus, $next, $actorRole)
        ));
    }

    /**
     * Admin hanya boleh mengoreksi data penerima sebelum status mencapai Sedang Diantar.
     *
     * @param array<string, mixed> $shipment
     */
    public static function canEdit(array $shipment): bool
    {
        return empty($shipment['deleted_at'])
            && in_array((string) ($shipment['status_terakhir'] ?? ''), self::EDITABLE_STATUSES, true);
    }

    /**
     * Hanya paket aktif berstatus Terkirim atau Retur yang dapat diarsipkan (soft delete).
     *
     * @param array<string, mixed> $shipment
     */
    public static function canArchive(array $shipment): bool
    {
        return empty($shipment['deleted_at'])
            && in_array((string) ($shipment['status_terakhir'] ?? ''), self::ARCHIVABLE_STATUSES, true);
    }

    public function findAll(): array
    {
        $sql = '
            SELECT s.*, z.nama_zona, u.nama AS kurir_nama
            FROM shipments s
            INNER JOIN zones z ON z.id = s.zone_id
            LEFT JOIN users u ON u.id = s.kurir_id
            WHERE s.deleted_at IS NULL
            ORDER BY s.created_at DESC, s.id DESC
        ';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, z.nama_zona, z.daftar_wilayah, u.nama AS kurir_nama
             FROM shipments s
             INNER JOIN zones z ON z.id = s.zone_id
             LEFT JOIN users u ON u.id = s.kurir_id
             WHERE s.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findByResi(string $resi): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, z.nama_zona, z.daftar_wilayah, u.nama AS kurir_nama
             FROM shipments s
             INNER JOIN zones z ON z.id = s.zone_id
             LEFT JOIN users u ON u.id = s.kurir_id
             WHERE s.no_resi = :no_resi
             LIMIT 1'
        );
        $stmt->execute(['no_resi' => strtoupper(trim($resi))]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * Pencarian, filter status/tanggal, dan pagination untuk daftar aktif, arsip, maupun tugas kurir.
     *
     * @param array<string, mixed> $filters
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,per_page:int,total_pages:int}
     */
    public function searchPaginated(array $filters): array
    {
        $archived = !empty($filters['archived']);
        $historyMode = !empty($filters['history_mode']);
        $q = trim((string) ($filters['q'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        $kurirId = isset($filters['kurir_id']) && $filters['kurir_id'] !== '' ? (int) $filters['kurir_id'] : null;
        $sellerId = isset($filters['seller_id']) && $filters['seller_id'] !== '' ? (int) $filters['seller_id'] : null;
        $codFilter = trim((string) ($filters['cod'] ?? ''));

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 8)));
        $offset = ($page - 1) * $perPage;

        if ($historyMode) {
            $where = ["s.status_terakhir IN ('Terkirim', 'Retur')"];
        } else {
            $where = [$archived ? 's.deleted_at IS NOT NULL' : 's.deleted_at IS NULL'];
        }
        $params = [];

        if ($q !== '') {
            $where[] = '(s.no_resi ILIKE :q1 OR s.nama_barang ILIKE :q2 OR s.penerima_nama ILIKE :q3 OR s.pengirim_nama ILIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 's.status_terakhir = :status';
            $params['status'] = $status;
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $where[] = 'DATE(s.created_at) >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $where[] = 'DATE(s.created_at) <= :date_to';
            $params['date_to'] = $dateTo;
        }

        if ($kurirId !== null) {
            $where[] = 's.kurir_id = :kurir_id';
            $params['kurir_id'] = $kurirId;
        }

        if ($sellerId !== null) {
            $where[] = 's.seller_id = :seller_id';
            $params['seller_id'] = $sellerId;
        }

        if ($codFilter === 'cod') {
            $where[] = 's.is_cod = 1';
        } elseif ($codFilter === 'non_cod') {
            $where[] = 's.is_cod = 0';
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM shipments s WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT s.*, z.nama_zona, u.nama AS kurir_nama,
                   dp.foto AS proof_foto, dp.nama_penerima AS proof_penerima, dp.waktu AS proof_waktu
            FROM shipments s
            INNER JOIN zones z ON z.id = s.zone_id
            LEFT JOIN users u ON u.id = s.kurir_id
            LEFT JOIN delivery_proofs dp ON dp.shipment_id = s.id
            WHERE {$whereSql}
            ORDER BY s.updated_at DESC, s.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['can_edit'] = self::canEdit($item);
            $item['can_archive'] = self::canArchive($item);
        }
        unset($item);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * Membuat pengiriman baru dengan nomor resi acak unik, ongkir server-side,
     * log pelacakan awal "Diterima Gudang", dan catatan audit trail.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createWithInitialLog(array $data, int $adminId): array
    {
        $namaBarang = trim((string) ($data['nama_barang'] ?? ''));
        $pengirimNama = trim((string) ($data['pengirim_nama'] ?? ''));
        $penerimaNama = trim((string) ($data['penerima_nama'] ?? ''));
        $penerimaTelp = trim((string) ($data['penerima_telp'] ?? ''));
        $alamatTujuan = trim((string) ($data['alamat_tujuan'] ?? ''));
        $zoneId = (int) ($data['zone_id'] ?? 0);
        $berat = (float) ($data['berat'] ?? 0);
        $layanan = trim((string) ($data['layanan'] ?? ''));
        $kurirId = isset($data['kurir_id']) && $data['kurir_id'] !== '' ? (int) $data['kurir_id'] : null;

        if ($namaBarang === '' || $pengirimNama === '' || $penerimaNama === '' || $penerimaTelp === '' || $alamatTujuan === '') {
            throw new InvalidArgumentException('Seluruh kolom data barang, pengirim, dan penerima wajib diisi.');
        }

        if ($berat <= 0 || $berat > 1000) {
            throw new InvalidArgumentException('Berat barang harus lebih dari 0 kg dan maksimal 1000 kg.');
        }

        $rateModel = new Rate($this->db);
        $zone = $rateModel->findZoneById($zoneId);
        if ($zone === null) {
            throw new InvalidArgumentException('Zona tujuan tidak valid.');
        }

        $calc = $rateModel->calculateShipping($zoneId, $layanan, $berat);
        if ($calc === null) {
            throw new InvalidArgumentException('Kombinasi zona dan jenis layanan tidak tersedia.');
        }

        if ($kurirId !== null) {
            $userModel = new User($this->db);
            $kurir = $userModel->findById($kurirId);
            if ($kurir === null || $kurir['role'] !== 'kurir') {
                throw new InvalidArgumentException('Kurir yang dipilih tidak valid.');
            }
        }

        $this->db->beginTransaction();
        try {
            $noResi = $this->generateUniqueResi();
            $initialStatus = 'Diterima Gudang';

            $stmt = $this->db->prepare(
                'INSERT INTO shipments
                 (no_resi, nama_barang, pengirim_nama, penerima_nama, penerima_telp, alamat_tujuan,
                  zone_id, berat, layanan, ongkir, estimasi_tiba, status_terakhir, kurir_id)
                 VALUES
                 (:no_resi, :nama_barang, :pengirim_nama, :penerima_nama, :penerima_telp, :alamat_tujuan,
                  :zone_id, :berat, :layanan, :ongkir, :estimasi_tiba, :status_terakhir, :kurir_id) RETURNING id'
            );
            $stmt->execute([
                'no_resi' => $noResi,
                'nama_barang' => $namaBarang,
                'pengirim_nama' => $pengirimNama,
                'penerima_nama' => $penerimaNama,
                'penerima_telp' => $penerimaTelp,
                'alamat_tujuan' => $alamatTujuan,
                'zone_id' => $zoneId,
                'berat' => $berat,
                'layanan' => $layanan,
                'ongkir' => $calc['ongkir'],
                'estimasi_tiba' => $calc['estimasi_tiba'],
                'status_terakhir' => $initialStatus,
                'kurir_id' => $kurirId,
            ]);

            $shipmentId = (int) $stmt->fetchColumn();

            $trackingModel = new TrackingLog($this->db);
            $trackingModel->create(
                $shipmentId,
                $initialStatus,
                'Gudang Sortir Pusat Orders Express',
                sprintf(
                    'Paket diterima di gudang (%s - %s, estimasi tiba %s).',
                    $zone['nama_zona'],
                    $layanan,
                    $calc['estimasi_tiba']
                ),
                $adminId
            );

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $adminId,
                'CREATE_SHIPMENT',
                sprintf('Membuat resi %s untuk %s (%s, %s)', $noResi, $penerimaNama, $zone['nama_zona'], $layanan)
            );

            if ($kurirId !== null) {
                $activityModel->log(
                    $adminId,
                    'ASSIGN_KURIR',
                    sprintf('Menugaskan kurir ID #%d pada resi %s saat pembuatan paket', $kurirId, $noResi)
                );
            }

            $this->db->commit();

            return $this->findById($shipmentId) ?? ['id' => $shipmentId, 'no_resi' => $noResi];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengoreksi data penerima (nama, telp, alamat) hanya sebelum status mencapai Sedang Diantar.
     *
     * @param array<string, mixed> $data
     */
    public function updateRecipientDetails(int $id, array $data, int $adminId): array
    {
        $shipment = $this->findById($id);
        if ($shipment === null) {
            throw new RuntimeException('Data pengiriman tidak ditemukan.');
        }

        if (!self::canEdit($shipment)) {
            throw new InvalidArgumentException(
                'Data penerima tidak dapat diubah karena status paket sudah mencapai "' . $shipment['status_terakhir'] . '" atau sudah diarsipkan.'
            );
        }

        $penerimaNama = trim((string) ($data['penerima_nama'] ?? $shipment['penerima_nama']));
        $penerimaTelp = trim((string) ($data['penerima_telp'] ?? ''));
        $alamatTujuan = trim((string) ($data['alamat_tujuan'] ?? ''));

        if ($penerimaNama === '' || $penerimaTelp === '' || $alamatTujuan === '') {
            throw new InvalidArgumentException('Nama penerima, nomor HP, dan alamat tujuan wajib diisi.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE shipments
                 SET penerima_nama = :penerima_nama,
                     penerima_telp = :penerima_telp,
                     alamat_tujuan = :alamat_tujuan
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([
                'id' => $id,
                'penerima_nama' => $penerimaNama,
                'penerima_telp' => $penerimaTelp,
                'alamat_tujuan' => $alamatTujuan,
            ]);

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $adminId,
                'EDIT_SHIPMENT',
                sprintf('Memperbarui data penerima untuk resi %s', $shipment['no_resi'])
            );

            $this->db->commit();
            return $this->findById($id) ?? $shipment;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function assignKurir(int $id, int $kurirId, int $adminId): array
    {
        $shipment = $this->findById($id);
        if ($shipment === null || !empty($shipment['deleted_at'])) {
            throw new RuntimeException('Paket aktif tidak ditemukan.');
        }

        $userModel = new User($this->db);
        $kurir = $userModel->findById($kurirId);
        if ($kurir === null || $kurir['role'] !== 'kurir') {
            throw new InvalidArgumentException('Kurir yang dipilih tidak valid.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE shipments SET kurir_id = :kurir_id WHERE id = :id');
            $stmt->execute([
                'id' => $id,
                'kurir_id' => $kurirId,
            ]);

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $adminId,
                'ASSIGN_KURIR',
                sprintf('Menugaskan kurir %s untuk resi %s', $kurir['nama'], $shipment['no_resi'])
            );

            $this->db->commit();
            return $this->findById($id) ?? $shipment;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Memperbarui status paket sesuai state machine, menambahkan baris baru di tracking_logs,
     * serta menyimpan bukti terima jika status menjadi Terkirim.
     *
     * @param array{foto:string,nama_penerima:string}|null $proof
     */
    public function transitionStatus(
        int $id,
        string $nextStatus,
        string $lokasi,
        string $catatan,
        int $actorId,
        string $actorRole,
        ?array $proof = null
    ): array {
        $shipment = $this->findById($id);
        if ($shipment === null || !empty($shipment['deleted_at'])) {
            throw new RuntimeException('Paket aktif tidak ditemukan.');
        }

        if ($actorRole === 'kurir' && (int) ($shipment['kurir_id'] ?? 0) !== $actorId) {
            throw new RuntimeException('Anda tidak berhak mengubah status paket milik kurir lain.', 403);
        }

        $currentStatus = (string) $shipment['status_terakhir'];
        if (!self::canTransition($currentStatus, $nextStatus, $actorRole)) {
            $allowed = self::allowedNextStatuses($currentStatus, $actorRole);
            $hint = $allowed !== [] ? ' Status berikutnya yang sah: ' . implode(', ', $allowed) . '.' : ' Tidak ada transisi lanjutan untuk peran Anda.';
            throw new InvalidArgumentException(
                sprintf('Transisi status dari "%s" ke "%s" tidak diizinkan.%s', $currentStatus, $nextStatus, $hint)
            );
        }

        $lokasi = trim($lokasi);
        $catatan = trim($catatan);

        if ($lokasi === '') {
            throw new InvalidArgumentException('Lokasi pembaruan status wajib diisi.');
        }

        if ($nextStatus === 'Gagal Kirim' && $catatan === '') {
            throw new InvalidArgumentException('Alasan/catatan wajib diisi saat menandai paket Gagal Kirim.');
        }

        if ($nextStatus === 'Terkirim') {
            $namaPenerimaBukti = trim((string) ($proof['nama_penerima'] ?? ''));
            $fotoBukti = trim((string) ($proof['foto'] ?? ''));
            if ($namaPenerimaBukti === '' || $fotoBukti === '') {
                throw new InvalidArgumentException('Nama penerima dan foto bukti terima wajib disertakan untuk status Terkirim.');
            }
        }

        if ($catatan === '') {
            $catatan = match ($nextStatus) {
                'Dikemas' => 'Paket sedang dikemas dan disegel untuk keberangkatan.',
                'Dalam Perjalanan' => 'Paket dalam perjalanan menuju titik distribusi tujuan.',
                'Sedang Diantar' => $currentStatus === 'Gagal Kirim'
                    ? 'Pengantaran dijadwalkan ulang oleh admin dan paket sedang diantar kembali.'
                    : 'Paket sedang dibawa kurir menuju alamat penerima.',
                'Terkirim' => 'Paket telah diterima oleh ' . trim((string) ($proof['nama_penerima'] ?? 'penerima')) . '.',
                'Retur' => 'Paket dikembalikan ke pengirim setelah pengantaran gagal.',
                default => 'Pembaruan status pengiriman.',
            };
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE shipments SET status_terakhir = :status WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([
                'id' => $id,
                'status' => $nextStatus,
            ]);

            $trackingModel = new TrackingLog($this->db);
            $trackingModel->create($id, $nextStatus, $lokasi, $catatan, $actorId);

            if ($nextStatus === 'Terkirim' && $proof !== null) {
                $proofModel = new DeliveryProof($this->db);
                $proofModel->create($id, (string) $proof['foto'], trim((string) $proof['nama_penerima']));
            }

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $actorId,
                'UPDATE_STATUS',
                sprintf('Mengubah status %s dari "%s" menjadi "%s" di %s', $shipment['no_resi'], $currentStatus, $nextStatus, $lokasi)
            );

            $this->db->commit();
            return $this->findById($id) ?? $shipment;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Soft delete: memindahkan paket berstatus Terkirim atau Retur ke arsip.
     */
    public function softDelete(int $id, int $adminId): array
    {
        $shipment = $this->findById($id);
        if ($shipment === null) {
            throw new RuntimeException('Data pengiriman tidak ditemukan.');
        }

        if (!self::canArchive($shipment)) {
            throw new InvalidArgumentException(
                'Hanya paket aktif berstatus "Terkirim" atau "Retur" yang dapat diarsipkan.'
            );
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE shipments SET deleted_at = (CURRENT_TIMESTAMP AT TIME ZONE \'Asia/Jakarta\') WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute(['id' => $id]);

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $adminId,
                'ARCHIVE_SHIPMENT',
                sprintf('Mengarsipkan resi %s (status: %s)', $shipment['no_resi'], $shipment['status_terakhir'])
            );

            $this->db->commit();
            return $this->findById($id) ?? $shipment;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ringkasan statistik dashboard & data grafik Chart.js admin.
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        $statusCounts = array_fill_keys(self::STATUSES, 0);

        $stmt = $this->db->query(
            'SELECT status_terakhir, COUNT(*) AS jumlah FROM shipments GROUP BY status_terakhir'
        );
        foreach ($stmt->fetchAll() as $row) {
            $st = (string) $row['status_terakhir'];
            if (array_key_exists($st, $statusCounts)) {
                $statusCounts[$st] = (int) $row['jumlah'];
            }
        }

        $summary = $this->db->query(
            "SELECT
                SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS total_aktif,
                SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS total_arsip,
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir IN ('Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar') THEN 1 ELSE 0 END) AS dalam_proses,
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir = 'Gagal Kirim' THEN 1 ELSE 0 END) AS gagal_kirim_aktif,
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir NOT IN ('Terkirim', 'Retur') AND estimasi_tiba < DATE(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta') THEN 1 ELSE 0 END) AS terlambat_aktif,
                SUM(CASE WHEN DATE(created_at) = DATE(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta') THEN 1 ELSE 0 END) AS dibuat_hari_ini,
                SUM(CASE WHEN status_terakhir = 'Terkirim' AND DATE(updated_at) = DATE(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta') THEN 1 ELSE 0 END) AS terkirim_hari_ini,
                SUM(CASE WHEN status_terakhir = 'Terkirim' THEN 1 ELSE 0 END) AS total_terkirim,
                COALESCE(SUM(ongkir), 0) AS total_omzet
            FROM shipments"
        )->fetch();

        return [
            'status_counts' => $statusCounts,
            'total_aktif' => (int) ($summary['total_aktif'] ?? 0),
            'total_arsip' => (int) ($summary['total_arsip'] ?? 0),
            'dalam_proses' => (int) ($summary['dalam_proses'] ?? 0),
            'gagal_kirim_aktif' => (int) ($summary['gagal_kirim_aktif'] ?? 0),
            'terlambat_aktif' => (int) ($summary['terlambat_aktif'] ?? 0),
            'tertunda_atau_gagal' => (int) ($summary['gagal_kirim_aktif'] ?? 0) + (int) ($summary['terlambat_aktif'] ?? 0),
            'dibuat_hari_ini' => (int) ($summary['dibuat_hari_ini'] ?? 0),
            'terkirim_hari_ini' => (int) ($summary['terkirim_hari_ini'] ?? 0),
            'total_terkirim' => (int) ($summary['total_terkirim'] ?? 0),
            'total_omzet' => (float) ($summary['total_omzet'] ?? 0),
            'weekly_counts' => $this->getWeeklyCounts(),
            'featured_shipment' => $this->getFeaturedShipment(),
        ];
    }

    /**
     * Menghitung jumlah paket untuk badge sidebar Admin.
     *
     * @return array{dalam_proses:int,tertunda:int,arsip:int}
     */
    public function getSidebarCounts(): array
    {
        $row = $this->db->query(
            "SELECT
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir IN ('Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar') THEN 1 ELSE 0 END) AS dalam_proses,
                SUM(CASE WHEN deleted_at IS NULL AND (status_terakhir = 'Gagal Kirim' OR (status_terakhir NOT IN ('Terkirim', 'Retur') AND estimasi_tiba < DATE(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta'))) THEN 1 ELSE 0 END) AS tertunda,
                SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS arsip
             FROM shipments"
        )->fetch();

        return [
            'dalam_proses' => (int) ($row['dalam_proses'] ?? 0),
            'tertunda' => (int) ($row['tertunda'] ?? 0),
            'arsip' => (int) ($row['arsip'] ?? 0),
        ];
    }

    /**
     * Menghitung statistik tugas aktif & selesai untuk seorang kurir.
     *
     * @return array{aktif:int,sedang_diantar:int,terkirim:int}
     */
    public function getKurirStats(int $kurirId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS aktif,
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir = 'Sedang Diantar' THEN 1 ELSE 0 END) AS sedang_diantar,
                SUM(CASE WHEN status_terakhir = 'Terkirim' THEN 1 ELSE 0 END) AS terkirim
             FROM shipments
             WHERE kurir_id = :kurir_id"
        );
        $stmt->execute(['kurir_id' => $kurirId]);
        $row = $stmt->fetch();

        return [
            'aktif' => (int) ($row['aktif'] ?? 0),
            'sedang_diantar' => (int) ($row['sedang_diantar'] ?? 0),
            'terkirim' => (int) ($row['terkirim'] ?? 0),
        ];
    }

    public function countActiveForKurir(int $kurirId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM shipments WHERE kurir_id = :kurir_id AND deleted_at IS NULL AND status_terakhir NOT IN ('Terkirim', 'Retur')"
        );
        $stmt->execute(['kurir_id' => $kurirId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil satu paket sorotan aktif untuk kartu putih di Dashboard Bento.
     *
     * @return array<string, mixed>|null
     */
    public function getFeaturedShipment(): ?array
    {
        $sql = "
            SELECT s.*, z.nama_zona, u.nama AS kurir_nama
            FROM shipments s
            INNER JOIN zones z ON z.id = s.zone_id
            LEFT JOIN users u ON u.id = s.kurir_id
            WHERE s.deleted_at IS NULL
            ORDER BY
                CASE s.status_terakhir
                    WHEN 'Sedang Diantar' THEN 1
                    WHEN 'Dalam Perjalanan' THEN 2
                    WHEN 'Dikemas' THEN 3
                    WHEN 'Diterima Gudang' THEN 4
                    WHEN 'Gagal Kirim' THEN 5
                    ELSE 6
                END ASC,
                s.updated_at DESC
            LIMIT 1
        ";
        $row = $this->db->query($sql)->fetch();
        if ($row === false) {
            return null;
        }

        $row['allowed_next_statuses'] = self::allowedNextStatuses((string) $row['status_terakhir'], 'admin');
        return $row;
    }

    /**
     * Data jumlah pengiriman 7 hari terakhir untuk grafik Pengiriman Mingguan.
     *
     * @return array{labels:array<int,string>,values:array<int,int>}
     */
    public function getWeeklyCounts(): array
    {
        $stmt = $this->db->query(
            'SELECT DATE(created_at) AS tgl, COUNT(*) AS jumlah
             FROM shipments
             WHERE DATE(created_at) >= DATE(CURRENT_TIMESTAMP AT TIME ZONE \'Asia/Jakarta\') - 6
             GROUP BY DATE(created_at)
             ORDER BY tgl ASC'
        );

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['tgl']] = (int) $row['jumlah'];
        }

        $labels = [];
        $values = [];
        for ($i = 6; $i >= 0; $i--) {
            $ts = strtotime("-{$i} days");
            $key = date('Y-m-d', $ts);
            $labels[] = date('d M', $ts);
            $values[] = $map[$key] ?? 0;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSampleResiNumbers(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT no_resi FROM shipments WHERE deleted_at IS NULL ORDER BY id ASC LIMIT :limit'
        );
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $r): string => (string) $r['no_resi'], $stmt->fetchAll());
    }

    /**
     * Membuat pengiriman baru oleh Member / Seller dengan dukungan COD opsional,
     * nomor resi acak unik, log awal "Diterima Gudang", dan catatan audit trail.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createForSeller(array $data, int $sellerId): array
    {
        $namaBarang = trim((string) ($data['nama_barang'] ?? ''));
        $pengirimNama = trim((string) ($data['pengirim_nama'] ?? ''));
        $penerimaNama = trim((string) ($data['penerima_nama'] ?? ''));
        $penerimaTelp = trim((string) ($data['penerima_telp'] ?? ''));
        $alamatTujuan = trim((string) ($data['alamat_tujuan'] ?? ''));
        $zoneId = (int) ($data['zone_id'] ?? 0);
        $berat = (float) ($data['berat'] ?? 0);
        $layanan = trim((string) ($data['layanan'] ?? ''));
        $isCod = !empty($data['is_cod']) && (string) $data['is_cod'] !== '0';
        $codNominal = $isCod ? (float) ($data['cod_nominal'] ?? 0) : 0.0;

        if ($namaBarang === '' || $pengirimNama === '' || $penerimaNama === '' || $penerimaTelp === '' || $alamatTujuan === '') {
            throw new InvalidArgumentException('Seluruh kolom data barang, pengirim, dan penerima wajib diisi.');
        }

        if ($berat <= 0 || $berat > 1000) {
            throw new InvalidArgumentException('Berat barang harus lebih dari 0 kg dan maksimal 1000 kg.');
        }

        if ($isCod && ($codNominal < 1000 || $codNominal > 50000000)) {
            throw new InvalidArgumentException('Nominal COD harus antara Rp 1.000 hingga Rp 50.000.000.');
        }

        $rateModel = new Rate($this->db);
        $zone = $rateModel->findZoneById($zoneId);
        if ($zone === null) {
            throw new InvalidArgumentException('Zona tujuan tidak valid.');
        }

        $calc = $rateModel->calculateShipping($zoneId, $layanan, $berat);
        if ($calc === null) {
            throw new InvalidArgumentException('Kombinasi zona dan jenis layanan tidak tersedia.');
        }

        $this->db->beginTransaction();
        try {
            $noResi = $this->generateUniqueResi();
            $initialStatus = 'Diterima Gudang';

            $stmt = $this->db->prepare(
                'INSERT INTO shipments
                 (no_resi, nama_barang, pengirim_nama, penerima_nama, penerima_telp, alamat_tujuan,
                  zone_id, berat, layanan, ongkir, estimasi_tiba, status_terakhir, kurir_id, seller_id, is_cod, cod_nominal)
                 VALUES
                 (:no_resi, :nama_barang, :pengirim_nama, :penerima_nama, :penerima_telp, :alamat_tujuan,
                  :zone_id, :berat, :layanan, :ongkir, :estimasi_tiba, :status_terakhir, NULL, :seller_id, :is_cod, :cod_nominal) RETURNING id'
            );
            $stmt->execute([
                'no_resi' => $noResi,
                'nama_barang' => $namaBarang,
                'pengirim_nama' => $pengirimNama,
                'penerima_nama' => $penerimaNama,
                'penerima_telp' => $penerimaTelp,
                'alamat_tujuan' => $alamatTujuan,
                'zone_id' => $zoneId,
                'berat' => $berat,
                'layanan' => $layanan,
                'ongkir' => $calc['ongkir'],
                'estimasi_tiba' => $calc['estimasi_tiba'],
                'status_terakhir' => $initialStatus,
                'seller_id' => $sellerId,
                'is_cod' => $isCod ? 1 : 0,
                'cod_nominal' => $codNominal,
            ]);

            $shipmentId = (int) $stmt->fetchColumn();

            $codInfo = $isCod ? ' · COD Rp ' . number_format($codNominal, 0, ',', '.') : '';
            $trackingModel = new TrackingLog($this->db);
            $trackingModel->create(
                $shipmentId,
                $initialStatus,
                'Order Online Seller — Menunggu Pickup/Drop Off',
                sprintf(
                    'Order dibuat oleh seller %s (%s - %s, estimasi tiba %s%s).',
                    $pengirimNama,
                    $zone['nama_zona'],
                    $layanan,
                    $calc['estimasi_tiba'],
                    $codInfo
                ),
                $sellerId
            );

            $activityModel = new ActivityLog($this->db);
            $activityModel->log(
                $sellerId,
                'SELLER_CREATE_SHIPMENT',
                sprintf('Seller membuat resi %s untuk %s (%s, %s%s)', $noResi, $penerimaNama, $zone['nama_zona'], $layanan, $codInfo)
            );

            $this->db->commit();

            return $this->findById($shipmentId) ?? ['id' => $shipmentId, 'no_resi' => $noResi];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ringkasan statistik paket & COD milik Member / Seller.
     *
     * @return array<string, int|float>
     */
    public function getSellerStats(int $sellerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_paket,
                SUM(CASE WHEN deleted_at IS NULL AND status_terakhir IN ('Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar') THEN 1 ELSE 0 END) AS dalam_pengiriman,
                SUM(CASE WHEN status_terakhir = 'Terkirim' THEN 1 ELSE 0 END) AS terkirim,
                SUM(CASE WHEN status_terakhir IN ('Gagal Kirim', 'Retur') THEN 1 ELSE 0 END) AS gagal_atau_retur,
                COALESCE(SUM(ongkir), 0) AS total_ongkir,
                SUM(CASE WHEN is_cod = 1 THEN 1 ELSE 0 END) AS cod_count,
                COALESCE(SUM(CASE WHEN is_cod = 1 THEN cod_nominal ELSE 0 END), 0) AS cod_total,
                COALESCE(SUM(CASE WHEN is_cod = 1 AND status_terakhir = 'Terkirim' THEN cod_nominal ELSE 0 END), 0) AS cod_terkirim,
                COALESCE(SUM(CASE WHEN is_cod = 1 AND status_terakhir IN ('Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar') THEN cod_nominal ELSE 0 END), 0) AS cod_berjalan,
                SUM(CASE WHEN DATE(created_at) = DATE(CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta') THEN 1 ELSE 0 END) AS dibuat_hari_ini
             FROM shipments
             WHERE seller_id = :seller_id"
        );
        $stmt->execute(['seller_id' => $sellerId]);
        $row = $stmt->fetch();

        return [
            'total_paket' => (int) ($row['total_paket'] ?? 0),
            'dalam_pengiriman' => (int) ($row['dalam_pengiriman'] ?? 0),
            'terkirim' => (int) ($row['terkirim'] ?? 0),
            'gagal_atau_retur' => (int) ($row['gagal_atau_retur'] ?? 0),
            'total_ongkir' => (float) ($row['total_ongkir'] ?? 0),
            'cod_count' => (int) ($row['cod_count'] ?? 0),
            'cod_total' => (float) ($row['cod_total'] ?? 0),
            'cod_terkirim' => (float) ($row['cod_terkirim'] ?? 0),
            'cod_berjalan' => (float) ($row['cod_berjalan'] ?? 0),
            'dibuat_hari_ini' => (int) ($row['dibuat_hari_ini'] ?? 0),
        ];
    }

    public function countActiveForSeller(int $sellerId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM shipments WHERE seller_id = :seller_id AND deleted_at IS NULL AND status_terakhir NOT IN ('Terkirim', 'Retur')"
        );
        $stmt->execute(['seller_id' => $sellerId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentForSeller(int $sellerId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, z.nama_zona, u.nama AS kurir_nama
             FROM shipments s
             INNER JOIN zones z ON z.id = s.zone_id
             LEFT JOIN users u ON u.id = s.kurir_id
             WHERE s.seller_id = :seller_id
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':seller_id', $sellerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    private function generateUniqueResi(): string
    {
        $checkStmt = $this->db->prepare('SELECT 1 FROM shipments WHERE no_resi = :no_resi LIMIT 1');
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = Security::generateResi();
            $checkStmt->execute(['no_resi' => $candidate]);
            if ($checkStmt->fetchColumn() === false) {
                return $candidate;
            }
        }

        throw new RuntimeException('Gagal menghasilkan nomor resi unik. Silakan ulangi.');
    }
}
