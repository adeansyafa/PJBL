<?php
declare(strict_types=1);
// CLI smoke test: upload object unik, download, cek bytes, lalu hapus.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\SupabaseStorage;

$filename = 'storage-test-' . bin2hex(random_bytes(12)) . '.png';
$sample = dirname(__DIR__) . '/public/uploads/proofs/sample-proof-h2m6.png';
$tmp = null;
$storage = null;
$attempted = false;
try {
    if (!is_file($sample)) {
        // PNG valid 1x1 untuk pengujian jika foto contoh tidak ada.
        $tmp = tempnam(sys_get_temp_dir(), 'oe-');
        if ($tmp === false) {
            throw new RuntimeException('File sementara tidak dapat dibuat.');
        }
        file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jp2sAAAAASUVORK5CYII=', true));
        $sample = $tmp;
    }
    $storage = new SupabaseStorage();
    $attempted = true;
    $storage->upload($filename, $sample);
    echo "OK upload private bucket\n";
    $photo = $storage->download($filename);
    if (!hash_equals(hash_file('sha256', $sample), hash('sha256', $photo['bytes']))) {
        throw new RuntimeException('Isi hasil download berbeda dari file sumber.');
    }
    echo "OK download dan validasi SHA-256\n";
    $storage->delete($filename);
    $attempted = false;
    echo "OK cleanup object pengujian.\n";
} catch (Throwable $e) {
    if ($storage !== null && $attempted) {
        try {
            $storage->delete($filename);
        } catch (Throwable) {
            fwrite(STDERR, 'Periksa object pengujian di bucket: ' . $filename . PHP_EOL);
        }
    }
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    if (is_string($tmp) && is_file($tmp)) {
        unlink($tmp);
    }
}
