<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\KurirController;
use App\Controllers\SellerController;
use App\Core\Auth;
use App\Core\Router;

date_default_timezone_set('Asia/Jakarta');

try {
    Auth::startSession();
} catch (Throwable $e) {
    // DB/session failure: fail closed, do not silently fall back to local files.
    error_log('Orders Express: gagal membuka session server.');
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Session server tidak tersedia. Silakan coba lagi nanti.';
    exit;
}

$router = new Router();

// Halaman Publik & Autentikasi
$router->get('/', [HomeController::class, 'index']);
$router->get('/lacak', [HomeController::class, 'trackPage']);
$router->get('/cek-ongkir', [HomeController::class, 'ratesPage']);
$router->get('/drop-point', [HomeController::class, 'dropPointsPage']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Halaman Admin Gudang
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/shipments', [AdminController::class, 'shipments']);
$router->get('/admin/shipments/create', [AdminController::class, 'createShipmentForm']);
$router->post('/admin/shipments/store', [AdminController::class, 'storeShipment']);
$router->get('/admin/couriers', [AdminController::class, 'couriers']);
$router->get('/admin/archives', [AdminController::class, 'archives']);
$router->get('/admin/rates', [AdminController::class, 'rates']);
$router->post('/admin/zones/store', [AdminController::class, 'storeZone']);
$router->post('/admin/zones/update', [AdminController::class, 'updateZone']);
$router->post('/admin/rates/store', [AdminController::class, 'storeRate']);
$router->post('/admin/rates/update', [AdminController::class, 'updateRate']);
$router->get('/admin/logs', [AdminController::class, 'logs']);

// Halaman Kurir
$router->get('/kurir', [KurirController::class, 'dashboard']);
$router->get('/kurir/history', [KurirController::class, 'history']);

// Halaman Member / Seller
$router->get('/seller', [SellerController::class, 'dashboard']);
$router->get('/seller/shipments', [SellerController::class, 'shipments']);
$router->get('/seller/shipments/create', [SellerController::class, 'createShipmentForm']);
$router->post('/seller/shipments/store', [SellerController::class, 'storeShipment']);
$router->get('/seller/addresses', [SellerController::class, 'addresses']);
$router->post('/seller/addresses/store', [SellerController::class, 'storeAddress']);
$router->post('/seller/addresses/{id}/delete', [SellerController::class, 'deleteAddress']);

// Endpoint JSON API
$router->get('/api/proofs/{id}', [ApiController::class, 'shipmentProof']);
$router->get('/api/track', [ApiController::class, 'track']);
$router->get('/api/rates/estimate', [ApiController::class, 'estimateRate']);
$router->get('/api/public/rates/check', [ApiController::class, 'publicCheckRates']);
$router->get('/api/public/drop-points', [ApiController::class, 'publicDropPoints']);

$router->get('/api/admin/dashboard', [ApiController::class, 'adminDashboard']);
$router->get('/api/admin/shipments', [ApiController::class, 'adminShipments']);
$router->post('/api/admin/shipments', [ApiController::class, 'adminCreateShipment']);
$router->get('/api/admin/shipments/{id}', [ApiController::class, 'adminShipmentDetail']);
$router->post('/api/admin/shipments/{id}/update', [ApiController::class, 'adminUpdateShipment']);
$router->post('/api/admin/shipments/{id}/assign', [ApiController::class, 'adminAssignKurir']);
$router->post('/api/admin/shipments/{id}/status', [ApiController::class, 'adminUpdateStatus']);
$router->post('/api/admin/shipments/{id}/archive', [ApiController::class, 'adminArchiveShipment']);
$router->get('/api/admin/logs', [ApiController::class, 'adminLogs']);

$router->get('/api/kurir/shipments', [ApiController::class, 'kurirShipments']);
$router->get('/api/kurir/history', [ApiController::class, 'kurirHistory']);
$router->get('/api/kurir/shipments/{id}', [ApiController::class, 'kurirShipmentDetail']);
$router->post('/api/kurir/shipments/{id}/status', [ApiController::class, 'kurirUpdateStatus']);

$router->get('/api/seller/rates/estimate', [ApiController::class, 'sellerEstimateRate']);
$router->get('/api/seller/shipments', [ApiController::class, 'sellerShipments']);
$router->post('/api/seller/shipments', [ApiController::class, 'sellerCreateShipment']);
$router->get('/api/seller/shipments/{id}', [ApiController::class, 'sellerShipmentDetail']);
$router->get('/api/seller/addresses', [ApiController::class, 'sellerAddresses']);
$router->post('/api/seller/addresses', [ApiController::class, 'sellerCreateAddress']);
$router->post('/api/seller/addresses/{id}/delete', [ApiController::class, 'sellerDeleteAddress']);

try {
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $e) {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    if (str_contains($uri, '/api/')) {
        Router::json(['ok' => false, 'message' => 'Kesalahan server: ' . $e->getMessage()], 500);
    }

    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kesalahan Sistem | Orders Express</title></head><body>';
    echo '<main style="font-family:system-ui,sans-serif;max-width:640px;margin:3rem auto;padding:1.5rem;border:1px solid #2A2C30;background:#1A1B1E;color:#F5F7FA;border-radius:20px;">';
    echo '<h1>Terjadi Kesalahan Sistem</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a style="color:#FF7A1A;" href="' . htmlspecialchars(Router::url('/'), ENT_QUOTES, 'UTF-8') . '">Kembali ke Beranda</a></p>';
    echo '</main></body></html>';
}
