<?php
declare(strict_types=1);
// CLI: pindahkan file lama yang terdaftar di delivery_proofs (tanpa menghapus atau mengubah database).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\SupabaseStorage;
use App\Models\DeliveryProof;

$done = 0;
$failed = 0;
try {
    $storage = new SupabaseStorage();
    $root = realpath(dirname(__DIR__) . '/public/uploads/proofs');
    $proofs = (new DeliveryProof())->findAll();
    foreach ($proofs as $proof) {
        $name = (string) $proof['foto'];
        $shipmentId = (int) $proof['shipment_id'];
        try {
            if (!SupabaseStorage::isSafeFilename($name)) {
                throw new RuntimeException('Nama foto tidak valid.');
            }
            $path = $root !== false ? realpath($root . DIRECTORY_SEPARATOR . $name) : false;
            $localAvailable = $path !== false && $root !== false && str_starts_with($path, $root . DIRECTORY_SEPARATOR) && is_file($path);
            $remote = null;
            try {
                $remote = $storage->download($name);
            } catch (\App\Core\StorageException) {
                // Jika belum ada, coba upload tanpa upsert. Kegagalan auth/jaringan tetap akan dilaporkan.
            }
            if ($remote !== null) {
                if ($localAvailable && !hash_equals(hash_file('sha256', $path), hash('sha256', $remote['bytes']))) {
                    throw new RuntimeException('Object existing berbeda dari file lokal; tidak ditimpa.');
                }
                echo "OK sudah ada di Storage: {$name}" . ($localAvailable ? " (SHA-256 cocok)" : " (file lokal tidak tersedia)") . PHP_EOL;
                $done++;
                continue;
            }
            if (!$localAvailable) {
                throw new RuntimeException('Foto tidak ditemukan di Storage maupun folder lokal.');
            }
            $storage->upload($name, $path);
            $remote = $storage->download($name);
            if (!hash_equals(hash_file('sha256', $path), hash('sha256', $remote['bytes']))) {
                throw new RuntimeException('Isi object tidak sesuai dengan foto lokal.');
            }
            echo "OK dimigrasikan: {$name} (SHA-256 cocok)" . PHP_EOL;
            $done++;
        } catch (Throwable $e) {
            $failed++;
            fwrite(STDERR, "GAGAL shipment #{$shipmentId}: " . $e->getMessage() . PHP_EOL);
        }
    }
    echo "Selesai: {$done} bukti siap di Storage, {$failed} gagal. Data database dan file lama tidak dihapus." . PHP_EOL;
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
