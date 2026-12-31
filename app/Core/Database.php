<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton koneksi PDO PostgreSQL (Supabase).
 * Default: Session pooler dengan native prepared statements dan TLS.
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        self::$instance = self::newConnection();
        return self::$instance;
    }

    /** Koneksi non-persistent yang terpisah untuk transaksi session. */
    public static function newConnection(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        if ($config['host'] === '' || $config['username'] === '' || $config['password'] === '') {
            throw new RuntimeException('Konfigurasi database Supabase belum lengkap.');
        }

        if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('Driver PDO PostgreSQL belum aktif. Aktifkan ekstensi pdo_pgsql pada PHP.');
        }

        if (!in_array($config['sslmode'], ['require', 'verify-ca', 'verify-full'], true)) {
            throw new RuntimeException('Gunakan mode SSL yang aman untuk Supabase.');
        }

        // Semua komponen DSN berasal dari konfigurasi server tepercaya.
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['sslmode']
        );
        // libpq menggunakan PGSSLROOTCERT sebagai path CA apabila ditentukan.
        if ($config['sslrootcert'] !== '') {
            putenv('PGSSLROOTCERT=' . $config['sslrootcert']);
        }

        try {
            return new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => $config['emulate_prepares'],
                PDO::ATTR_PERSISTENT => false,
            ]);
        } catch (PDOException $e) {
            // Jangan tampilkan host/password atau detail koneksi pada respons HTTP.
            error_log('Orders Express: koneksi Supabase gagal (SQLSTATE ' . $e->getCode() . ').');
            throw new RuntimeException('Gagal terhubung ke Supabase PostgreSQL. Periksa konfigurasi, jaringan, dan driver PHP.', 0, $e);
        }

    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
