<?php
// Jalankan via CLI dari root project: php tests/check_database.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Models\Shipment;
use App\Models\Rate;
use App\Models\User;
use App\Models\AddressBook;
use App\Models\DropPoint;
use App\Models\TrackingLog;
use App\Models\DeliveryProof;
use App\Models\ActivityLog;

date_default_timezone_set('Asia/Jakarta');
$db = null;
try {
    $db = Database::getConnection();
    echo "OK koneksi: " . $db->getAttribute(PDO::ATTR_DRIVER_NAME) . PHP_EOL;
    foreach (['users','zones','rates','shipments','tracking_logs','delivery_proofs','activity_logs','drop_points','address_book'] as $table) {
        echo $table . ': ' . $db->query('SELECT COUNT(*) FROM public.' . $table)->fetchColumn() . PHP_EOL;
    }
    $userModel = new User($db);
    $admin = $userModel->findByEmail('admin@ordersexpress.test');
    $seller = $userModel->findByEmail('seller1@ordersexpress.test');
    $shipment = new Shipment($db);
    if (!$admin || !$seller || !$shipment->findByResi('OE-20261130-A7F9')) {
        throw new RuntimeException('Data demo belum ditemukan. Pastikan setup SQL selesai.');
    }
    $shipment->getDashboardStats();
    $shipment->getSellerStats((int) $seller['id']);
    $shipment->searchPaginated(['q'=>'lampu','per_page'=>5]);
    (new Rate($db))->findAll();
    (new DropPoint($db))->search('hub');
    (new AddressBook($db))->findByUser((int) $seller['id']);
    (new TrackingLog($db))->findAll();
    (new DeliveryProof($db))->findAll();
    (new ActivityLog($db))->getPaginated('resi');
    echo "OK model baca, pencarian, dashboard, dan pagination." . PHP_EOL;

    // Pengujian RETURNING id tanpa meninggalkan baris demo tambahan.
    // Sequence PostgreSQL dapat tetap maju meski transaksi di-rollback; normal.
    $db->beginTransaction();
    $rate = new Rate($db);
    $zoneId = $rate->createZone('Test rollback', 'Test');
    $rateId = $rate->createRate($zoneId, 'Test', 1000.0, 1);
    $logId = (new ActivityLog($db))->log((int) $admin['id'], 'TEST', 'Test rollback');
    if (min($zoneId, $rateId, $logId) <= 0) {
        throw new RuntimeException('INSERT RETURNING id gagal.');
    }
    $db->rollBack();
    echo "OK INSERT RETURNING id dan rollback; tidak ada data tes tersimpan." . PHP_EOL;
} catch (Throwable $e) {
    if ($db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    if ($e->getPrevious()) {
    fwrite(STDERR, 'SQLSTATE/driver code: ' . $e->getPrevious()->getCode() . PHP_EOL);
    fwrite(STDERR, 'Detail error: ' . $e->getPrevious()->getMessage() . PHP_EOL);
}
    exit(1);
}
