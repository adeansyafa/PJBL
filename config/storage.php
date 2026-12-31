<?php
declare(strict_types=1);

$localPath = __DIR__ . '/storage.local.php';
$local = is_file($localPath) ? require $localPath : [];
$value = static function (string $env, string $key, string $default = '') use ($local): string {
    $v = getenv($env);
    return $v !== false ? $v : (string) ($local[$key] ?? $default);
};
return [
    'url' => rtrim(trim($value('SUPABASE_URL', 'url')), '/'),
    'secret_key' => trim($value('SUPABASE_SECRET_KEY', 'secret_key')),
    'bucket' => trim($value('SUPABASE_STORAGE_BUCKET', 'bucket', 'delivery-proofs')),
];
