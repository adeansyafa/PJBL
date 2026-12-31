<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;
use App\Models\DropPoint;
use App\Models\Rate;
use App\Models\Shipment;
use Throwable;

class HomeController
{
    public function index(): void
    {
        $rates = [];
        $zones = [];
        $sampleResis = [];
        $dropPoints = [];
        $dropPointCounts = ['total' => 0, 'open' => 0, 'closed' => 0];
        $dbError = null;
        $migrationPending = false;

        try {
            $rateModel = new Rate();
            $shipmentModel = new Shipment();
            $rates = $rateModel->findAll();
            $zones = $rateModel->findAllZones();
            $sampleResis = $shipmentModel->getSampleResiNumbers(6);

            try {
                $dropPointModel = new DropPoint();
                $allDropPoints = $dropPointModel->findAll();
                $dropPointCounts = $dropPointModel->getSummaryCounts();
                $dropPoints = array_slice($allDropPoints, 0, 3);
            } catch (Throwable) {
                $migrationPending = true;
            }
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        Router::render('public/home', [
            'pageTitle' => 'Orders Express — Pengiriman Lokal Cepat, Lacak Paket, Cek Ongkir & Drop Point',
            'layoutMode' => 'public',
            'activeNav' => 'home',
            'rates' => $rates,
            'zones' => $zones,
            'sampleResis' => $sampleResis,
            'dropPoints' => $dropPoints,
            'dropPointCounts' => $dropPointCounts,
            'dbError' => $dbError,
            'migrationPending' => $migrationPending,
        ]);
    }

    public function trackPage(): void
    {
        $rates = [];
        $zones = [];
        $sampleResis = [];
        $dbError = null;

        try {
            $rateModel = new Rate();
            $shipmentModel = new Shipment();
            $rates = $rateModel->findAll();
            $zones = $rateModel->findAllZones();
            $sampleResis = $shipmentModel->getSampleResiNumbers(6);
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        Router::render('public/track', [
            'pageTitle' => 'Lacak Paket & Cek Resi | Orders Express',
            'layoutMode' => 'public',
            'activeNav' => 'track',
            'rates' => $rates,
            'zones' => $zones,
            'sampleResis' => $sampleResis,
            'dbError' => $dbError,
        ]);
    }

    public function ratesPage(): void
    {
        $rates = [];
        $zones = [];
        $dbError = null;

        try {
            $rateModel = new Rate();
            $rates = $rateModel->findAll();
            $zones = $rateModel->findAllZones();
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        Router::render('public/rates', [
            'pageTitle' => 'Cek Tarif Ongkir & Layanan | Orders Express',
            'layoutMode' => 'public',
            'activeNav' => 'rates',
            'rates' => $rates,
            'zones' => $zones,
            'dbError' => $dbError,
        ]);
    }

    public function dropPointsPage(): void
    {
        $zones = [];
        $dropPoints = [];
        $dropPointCounts = ['total' => 0, 'open' => 0, 'closed' => 0];
        $dbError = null;
        $migrationPending = false;

        try {
            $rateModel = new Rate();
            $zones = $rateModel->findAllZones();

            try {
                $dropPointModel = new DropPoint();
                $dropPoints = $dropPointModel->findAll();
                $dropPointCounts = $dropPointModel->getSummaryCounts();
            } catch (Throwable) {
                $migrationPending = true;
            }
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        Router::render('public/drop_points', [
            'pageTitle' => 'Cari Agen & Drop Point | Orders Express',
            'layoutMode' => 'public',
            'activeNav' => 'drop_points',
            'zones' => $zones,
            'dropPoints' => $dropPoints,
            'dropPointCounts' => $dropPointCounts,
            'dbError' => $dbError,
            'migrationPending' => $migrationPending,
        ]);
    }
}
