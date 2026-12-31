<?php
declare(strict_types=1);

namespace App\Core;

/** Server-to-server REST client untuk bucket foto private. */
final class SupabaseStorage
{
    private const MAX_BYTES = 2097152;
    private string $base;
    private string $secret;
    private string $bucket;

    public function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/storage.php';
        if (!extension_loaded('curl')) {
            throw new StorageException('Ekstensi PHP curl belum aktif.');
        }
        // Hanya endpoint Supabase hosted HTTPS; cegah key dikirim ke host lain.
        if (!preg_match('#^https://[a-z0-9-]+\.supabase\.co$#D', $config['url'])) {
            throw new StorageException('SUPABASE_URL harus berupa URL project HTTPS Supabase.');
        }
        if ((!str_starts_with($config['secret_key'], 'sb_secret_') && !str_starts_with($config['secret_key'], 'eyJ'))
            || preg_match('/[\s\r\n]/', $config['secret_key'])) {
            throw new StorageException('Secret key Storage belum valid. Gunakan Secret key server, bukan publishable key.');
        }
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/D', $config['bucket'])) {
            throw new StorageException('Nama bucket Storage tidak valid.');
        }
        $this->base = $config['url'] . '/storage/v1';
        $this->secret = $config['secret_key'];
        $this->bucket = $config['bucket'];
    }

    public static function isSafeFilename(string $filename): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,180}\.(?:jpg|jpeg|png)$/Di', $filename) === 1;
    }

    /** Pastikan bytes benar-benar JPG/PNG, dan ekstensi sesuai. */
    private static function imageMime(string $bytes, string $filename): string
    {
        if (!self::isSafeFilename($filename) || strlen($bytes) < 1 || strlen($bytes) > self::MAX_BYTES) {
            throw new StorageException('Nama atau ukuran foto Storage tidak valid.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $expected = strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';
        if ($mime !== $expected || @getimagesizefromstring($bytes) === false) {
            throw new StorageException('Isi foto Storage tidak sesuai dengan format JPG/PNG.');
        }
        return $expected;
    }

    private function objectPath(string $filename): string
    {
        if (!self::isSafeFilename($filename)) {
            throw new StorageException('Nama file Storage tidak valid.');
        }
        return rawurlencode($this->bucket) . '/' . rawurlencode($filename);
    }

    /** Tidak pernah menyertakan key maupun isi respons error dalam pesan ke browser. */
    private function request(string $method, string $path, ?string $body = null, array $headers = [], bool $isImage = false): string
    {
        $authHeaders = ['apikey: ' . $this->secret];
        // Secret key baru menggunakan apikey. Legacy JWT service_role memakai Bearer juga.
        if (str_starts_with($this->secret, 'eyJ')) {
            $authHeaders[] = 'Authorization: Bearer ' . $this->secret;
        }
        $ch = curl_init($this->base . $path);
        if ($ch === false) {
            throw new StorageException('Tidak dapat memulai permintaan Supabase Storage.');
        }
        $response = '';
        $limit = $isImage ? self::MAX_BYTES : 65536;
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => array_merge($authHeaders, $headers),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$response, $limit): int {
                if (strlen($response) + strlen($chunk) > $limit) {
                    return 0;
                }
                $response .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $ok = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($ok === false) {
            error_log('Orders Express Storage: cURL error ' . $errno);
            throw new StorageException('Koneksi Supabase Storage gagal (cURL ' . $errno . ').');
        }
        if ($code < 200 || $code >= 300) {
            error_log('Orders Express Storage: HTTP ' . $code);
            throw new StorageException('Permintaan Supabase Storage gagal (HTTP ' . $code . ').', $code);
        }
        return $response;
    }

    /** Upload file lokal/temporary upload ke object key; tidak menimpa object. */
    public function upload(string $filename, string $path): void
    {
        $size = is_file($path) ? filesize($path) : false;
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new StorageException('File foto lokal tidak tersedia atau melebihi batas 2 MB.');
        }
        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new StorageException('File foto tidak dapat dibaca.');
        }
        $mime = self::imageMime($bytes, $filename);
        $this->request('POST', '/object/' . $this->objectPath($filename), $bytes, [
            'Content-Type: ' . $mime,
            'x-upsert: false',
            'Cache-Control: max-age=0',
        ]);
    }

    /** Download hanya via server PHP, bukan public URL. */
    public function download(string $filename): array
    {
        $bytes = $this->request('GET', '/object/authenticated/' . $this->objectPath($filename), null, [], true);
        return ['bytes' => $bytes, 'mime' => self::imageMime($bytes, $filename)];
    }

    /** Hanya digunakan untuk cleanup object yang tidak tercatat di DB atau file smoke test. */
    public function delete(string $filename): void
    {
        $this->request('DELETE', '/object/' . $this->objectPath($filename));
    }
}
