<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;
use App\Models\ActivityLog;
use App\Models\Rate;
use App\Models\Shipment;
use App\Models\User;
use Throwable;

class AdminController
{
    public function dashboard(): void
    {
        Auth::requireRole('admin');

        $shipmentModel = new Shipment();
        $userModel = new User();
        $activityModel = new ActivityLog();

        $stats = $shipmentModel->getDashboardStats();
        $courierPerformance = $userModel->getCourierPerformance();
        $couriers = $userModel->findCouriers();
        $recentLogs = $activityModel->getPaginated('', '', 1, 5)['items'];

        Router::render('admin/dashboard', [
            'pageTitle' => 'Dashboard Logistik | Orders Express',
            'activeNav' => 'admin_dashboard',
            'includeCharts' => true,
            'stats' => $stats,
            'courierPerformance' => $courierPerformance,
            'couriers' => $couriers,
            'statuses' => Shipment::STATUSES,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function shipments(): void
    {
        Auth::requireRole('admin');

        $userModel = new User();
        $couriers = $userModel->findCouriers();

        Router::render('admin/shipments', [
            'pageTitle' => 'Daftar Pengiriman Aktif | Orders Express',
            'activeNav' => 'admin_shipments',
            'couriers' => $couriers,
            'statuses' => Shipment::STATUSES,
        ]);
    }

    public function couriers(): void
    {
        Auth::requireRole('admin');

        $userModel = new User();
        $couriers = $userModel->findCouriers();
        $courierPerformance = $userModel->getCourierPerformance();

        Router::render('admin/couriers', [
            'pageTitle' => 'Manajemen & Performa Kurir | Orders Express',
            'activeNav' => 'admin_couriers',
            'includeCharts' => true,
            'couriers' => $couriers,
            'courierPerformance' => $courierPerformance,
        ]);
    }

    public function createShipmentForm(): void
    {
        Auth::requireRole('admin');

        $rateModel = new Rate();
        $userModel = new User();

        Router::render('admin/create_shipment', [
            'pageTitle' => 'Buat Paket Baru | Orders Express',
            'activeNav' => 'admin_create',
            'zones' => $rateModel->findAllZones(),
            'rates' => $rateModel->findAll(),
            'services' => $rateModel->getDistinctServices(),
            'couriers' => $userModel->findCouriers(),
        ]);
    }

    /**
     * Fallback non-JS untuk form pembuatan pengiriman baru.
     */
    public function storeShipment(): void
    {
        Auth::requireRole('admin');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan formulir tidak valid.');
            Router::redirect('/admin/shipments/create');
        }

        try {
            $shipmentModel = new Shipment();
            $created = $shipmentModel->createWithInitialLog($_POST, (int) Auth::id());
            Router::setFlash('success', 'Pengiriman berhasil dibuat dengan nomor resi ' . $created['no_resi'] . '.');
            Router::redirect('/admin/shipments');
        } catch (Throwable $e) {
            Router::setFlash('error', $e->getMessage());
            Router::redirect('/admin/shipments/create');
        }
    }

    public function archives(): void
    {
        Auth::requireRole('admin');

        Router::render('admin/archives', [
            'pageTitle' => 'Arsip Pengiriman | Orders Express',
            'activeNav' => 'admin_archives',
            'statuses' => Shipment::ARCHIVABLE_STATUSES,
        ]);
    }

    public function rates(): void
    {
        Auth::requireRole('admin');

        $rateModel = new Rate();
        Router::render('admin/rates', [
            'pageTitle' => 'Tarif & Zona Pengiriman | Orders Express',
            'activeNav' => 'admin_rates',
            'zones' => $rateModel->findAllZones(),
            'rates' => $rateModel->findAll(),
        ]);
    }

    public function storeZone(): void
    {
        Auth::requireRole('admin');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan tidak valid.');
            Router::redirect('/admin/rates');
        }

        $namaZona = trim((string) ($_POST['nama_zona'] ?? ''));
        $daftarWilayah = trim((string) ($_POST['daftar_wilayah'] ?? ''));

        if ($namaZona === '' || $daftarWilayah === '') {
            Router::setFlash('error', 'Nama zona dan daftar wilayah wajib diisi.');
            Router::redirect('/admin/rates');
        }

        try {
            $rateModel = new Rate();
            $rateModel->createZone($namaZona, $daftarWilayah);

            $activityModel = new ActivityLog();
            $activityModel->log((int) Auth::id(), 'CREATE_ZONE', 'Menambahkan zona baru: ' . $namaZona);

            Router::setFlash('success', 'Zona pengiriman baru berhasil ditambahkan.');
        } catch (Throwable $e) {
            Router::setFlash('error', 'Gagal menambah zona: ' . $e->getMessage());
        }

        Router::redirect('/admin/rates');
    }

    public function updateZone(): void
    {
        Auth::requireRole('admin');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan tidak valid.');
            Router::redirect('/admin/rates');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $namaZona = trim((string) ($_POST['nama_zona'] ?? ''));
        $daftarWilayah = trim((string) ($_POST['daftar_wilayah'] ?? ''));

        if ($id <= 0 || $namaZona === '' || $daftarWilayah === '') {
            Router::setFlash('error', 'Data zona untuk pembaruan tidak lengkap.');
            Router::redirect('/admin/rates');
        }

        try {
            $rateModel = new Rate();
            $rateModel->updateZone($id, $namaZona, $daftarWilayah);

            $activityModel = new ActivityLog();
            $activityModel->log((int) Auth::id(), 'UPDATE_ZONE', 'Memperbarui zona #' . $id . ': ' . $namaZona);

            Router::setFlash('success', 'Zona pengiriman berhasil diperbarui.');
        } catch (Throwable $e) {
            Router::setFlash('error', 'Gagal memperbarui zona: ' . $e->getMessage());
        }

        Router::redirect('/admin/rates');
    }

    public function storeRate(): void
    {
        Auth::requireRole('admin');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan tidak valid.');
            Router::redirect('/admin/rates');
        }

        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $layanan = trim((string) ($_POST['layanan'] ?? ''));
        $tarifPerKg = (float) ($_POST['tarif_per_kg'] ?? 0);
        $estimasiHari = (int) ($_POST['estimasi_hari'] ?? 0);

        if ($zoneId <= 0 || $layanan === '' || $tarifPerKg <= 0 || $estimasiHari <= 0) {
            Router::setFlash('error', 'Lengkapi zona, layanan, tarif per kg (> 0), dan estimasi hari (>= 1).');
            Router::redirect('/admin/rates');
        }

        try {
            $rateModel = new Rate();
            if ($rateModel->findByZoneAndService($zoneId, $layanan) !== null) {
                Router::setFlash('error', 'Tarif untuk zona dan layanan tersebut sudah ada. Gunakan pembaruan tarif.');
                Router::redirect('/admin/rates');
            }

            $rateModel->createRate($zoneId, $layanan, $tarifPerKg, $estimasiHari);

            $activityModel = new ActivityLog();
            $activityModel->log(
                (int) Auth::id(),
                'CREATE_RATE',
                sprintf('Menambah tarif %s untuk zona #%d (Rp %s/kg)', $layanan, $zoneId, number_format($tarifPerKg, 0, ',', '.'))
            );

            Router::setFlash('success', 'Tarif layanan baru berhasil disimpan.');
        } catch (Throwable $e) {
            Router::setFlash('error', 'Gagal menambah tarif: ' . $e->getMessage());
        }

        Router::redirect('/admin/rates');
    }

    public function updateRate(): void
    {
        Auth::requireRole('admin');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan tidak valid.');
            Router::redirect('/admin/rates');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $tarifPerKg = (float) ($_POST['tarif_per_kg'] ?? 0);
        $estimasiHari = (int) ($_POST['estimasi_hari'] ?? 0);

        if ($id <= 0 || $tarifPerKg <= 0 || $estimasiHari <= 0) {
            Router::setFlash('error', 'Tarif per kg dan estimasi hari harus lebih dari nol.');
            Router::redirect('/admin/rates');
        }

        try {
            $rateModel = new Rate();
            $rateModel->updateRate($id, $tarifPerKg, $estimasiHari);

            $activityModel = new ActivityLog();
            $activityModel->log(
                (int) Auth::id(),
                'UPDATE_RATE',
                sprintf('Memperbarui tarif #%d menjadi Rp %s/kg (%d hari)', $id, number_format($tarifPerKg, 0, ',', '.'), $estimasiHari)
            );

            Router::setFlash('success', 'Tarif layanan berhasil diperbarui.');
        } catch (Throwable $e) {
            Router::setFlash('error', 'Gagal memperbarui tarif: ' . $e->getMessage());
        }

        Router::redirect('/admin/rates');
    }

    public function logs(): void
    {
        Auth::requireRole('admin');

        Router::render('admin/logs', [
            'pageTitle' => 'Log Aktivitas Sistem | Orders Express',
            'activeNav' => 'admin_logs',
        ]);
    }
}
