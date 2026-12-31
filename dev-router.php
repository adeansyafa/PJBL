<?php
// Lokal: php -S 127.0.0.1:8000 -t public dev-router.php
$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$file = realpath(__DIR__ . '/public' . $path);
$root = realpath(__DIR__ . '/public');
$proofRoot = realpath(__DIR__ . '/public/uploads/proofs');
if (preg_match('#^/uploads/proofs(?:/|$)#i', $path)
    || ($file !== false && $proofRoot !== false && ($file === $proofRoot || str_starts_with($file, $proofRoot . DIRECTORY_SEPARATOR)))) {
    http_response_code(403);
    exit('Forbidden');
}
if ($file !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)
    && preg_match('/\.(css|js|png|jpe?g|gif|webp|svg|ico|woff2?)$/i', $file)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/public/index.php';
