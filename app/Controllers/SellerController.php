<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;
use App\Models\ActivityLog;
use App\Models\AddressBook;
use App\Models\Rate;
use App\Models\Shipment;
use Throwable;

class SellerController
{
    public function dashboard(): void
    {
        Auth::requireRole('seller');

        $sellerId = (int) Auth::id();
        $shipmentModel = new Shipment();
        $sellerStats = $shipmentModel->getSellerStats($sellerId);
        $recentShipments = $shipmentModel->getRecentForSeller($sellerId, 5);

        Router::render('seller/dashboard', [
            'pageTitle' => 'Dashboard Seller | Orders Express',
            'activeNav' => 'seller_dashboard',
            'sellerStats' => $sellerStats,
            'recentShipments' => $recentShipments,
        ]);
    }

    public function createShipmentForm(): void
    {
        Auth::requireRole('seller');

        $sellerId = (int) Auth::id();
        $rateModel = new Rate();
        $addressModel = new AddressBook();

        $recipientAddresses = $addressModel->findByUser($sellerId, 'penerima');
        $senderAddresses = $addressModel->findByUser($sellerId, 'pengirim');
        $preselectedAddressId = (int) ($_GET['address_id'] ?? 0);

        Router::render('seller/create_shipment', [
            'pageTitle' => 'Buat Pengiriman Seller | Orders Express',
            'activeNav' => 'seller_create',
            'zones' => $rateModel->findAllZones(),
            'services' => $rateModel->getDistinctServices(),
            'recipientAddresses' => $recipientAddresses,
            'senderAddresses' => $senderAddresses,
            'preselectedAddressId' => $preselectedAddressId,
        ]);
    }

    /**
     * Fallback non-JS untuk form pembuatan pengiriman baru oleh Seller.
     */
    public function storeShipment(): void
    {
        Auth::requireRole('seller');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan formulir tidak valid.');
            Router::redirect('/seller/shipments/create');
        }

        try {
            $shipmentModel = new Shipment();
            $created = $shipmentModel->createForSeller($_POST, (int) Auth::id());
            Router::setFlash('success', 'Order pengiriman berhasil dibuat dengan resi ' . $created['no_resi'] . '.');
            Router::redirect('/seller/shipments');
        } catch (Throwable $e) {
            Router::setFlash('error', $e->getMessage());
            Router::redirect('/seller/shipments/create');
        }
    }

    public function shipments(): void
    {
        Auth::requireRole('seller');

        Router::render('seller/shipments', [
            'pageTitle' => 'Riwayat & Cetak Resi Seller | Orders Express',
            'activeNav' => 'seller_shipments',
            'statuses' => Shipment::STATUSES,
        ]);
    }

    public function addresses(): void
    {
        Auth::requireRole('seller');

        $sellerId = (int) Auth::id();
        $rateModel = new Rate();
        $addressModel = new AddressBook();

        Router::render('seller/addresses', [
            'pageTitle' => 'Buku Alamat Seller | Orders Express',
            'activeNav' => 'seller_addresses',
            'zones' => $rateModel->findAllZones(),
            'addresses' => $addressModel->findByUser($sellerId),
        ]);
    }

    /**
     * Fallback non-JS untuk menambah alamat ke Buku Alamat Seller.
     */
    public function storeAddress(): void
    {
        Auth::requireRole('seller');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan formulir tidak valid.');
            Router::redirect('/seller/addresses');
        }

        try {
            $sellerId = (int) Auth::id();
            $addressModel = new AddressBook();
            $created = $addressModel->create($sellerId, $_POST);

            $activityModel = new ActivityLog();
            $activityModel->log($sellerId, 'SELLER_ADD_ADDRESS', 'Menambah buku alamat: ' . ($created['label'] ?? 'Alamat'));

            Router::setFlash('success', 'Alamat baru berhasil disimpan ke Buku Alamat.');
        } catch (Throwable $e) {
            Router::setFlash('error', $e->getMessage());
        }

        Router::redirect('/seller/addresses');
    }

    /**
     * Fallback non-JS untuk menghapus alamat dari Buku Alamat Seller.
     */
    public function deleteAddress(int $id): void
    {
        Auth::requireRole('seller');

        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan formulir tidak valid.');
            Router::redirect('/seller/addresses');
        }

        try {
            $sellerId = (int) Auth::id();
            $addressModel = new AddressBook();
            if ($addressModel->deleteForUser($id, $sellerId)) {
                $activityModel = new ActivityLog();
                $activityModel->log($sellerId, 'SELLER_DELETE_ADDRESS', 'Menghapus buku alamat #' . $id);
                Router::setFlash('success', 'Alamat berhasil dihapus dari Buku Alamat.');
            } else {
                Router::setFlash('error', 'Alamat tidak ditemukan atau tidak dapat dihapus.');
            }
        } catch (Throwable $e) {
            Router::setFlash('error', $e->getMessage());
        }

        Router::redirect('/seller/addresses');
    }
}
