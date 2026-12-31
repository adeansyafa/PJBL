<?php

declare(strict_types=1);

// Konfigurasi server. Environment variables diprioritaskan atas file lokal opsional.
$localPath = __DIR__ . '/database.local.php';
$local = is_file($localPath) ? require $localPath : [];

$value = static function (string $name, string $key, string $default = '') use ($local): string {
    $env = getenv($name);
    return $env !== false ? (string) $env : (string) ($local[$key] ?? $default);
};

return [
    'host' => $value('DB_HOST', 'host'),
    'port' => (int) $value('DB_PORT', 'port', '5432'),
    'dbname' => $value('DB_NAME', 'dbname', 'postgres'),
    'username' => $value('DB_USER', 'username'),
    'password' => $value('DB_PASS', 'password'),
    'sslmode' => $value('DB_SSLMODE', 'sslmode', 'require'),
    'sslrootcert' => $value('DB_SSLROOTCERT', 'sslrootcert'),
    'emulate_prepares' => filter_var(
        $value('DB_EMULATE_PREPARES', 'emulate_prepares', '0'),
        FILTER_VALIDATE_BOOLEAN
    ),
];
