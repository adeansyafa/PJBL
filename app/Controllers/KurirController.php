<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Router;
use App\Models\Shipment;

class KurirController
{
    public function dashboard(): void
    {
        Auth::requireRole('kurir');

        $shipmentModel = new Shipment();
        $kurirStats = $shipmentModel->getKurirStats((int) Auth::id());

        Router::render('kurir/dashboard', [
            'pageTitle' => 'Tugas Saya | Orders Express',
            'activeNav' => 'kurir_dashboard',
            'statuses' => Shipment::STATUSES,
            'kurirStats' => $kurirStats,
        ]);
    }

    public function history(): void
    {
        Auth::requireRole('kurir');

        $shipmentModel = new Shipment();
        $kurirStats = $shipmentModel->getKurirStats((int) Auth::id());

        Router::render('kurir/history', [
            'pageTitle' => 'Riwayat Antar | Orders Express',
            'activeNav' => 'kurir_history',
            'statuses' => Shipment::ARCHIVABLE_STATUSES,
            'kurirStats' => $kurirStats,
        ]);
    }
}
