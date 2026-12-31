<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Utilitas keamanan: escaping HTML, CSRF token, masking privasi,
 * pembangkit resi acak, rate limiting berbasis session, dan validasi upload foto.
 */
class Security
{
    private const RESI_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const MAX_PROOF_BYTES = 2097152; // 2 MB

    /**
     * Escape output HTML untuk mencegah XSS.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Mengambil atau membuat CSRF token pada session aktif.
     */
    public static function csrfToken(): string
    {
        Auth::startSession();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    /**
     * Memverifikasi CSRF token secara timing-safe.
     */
    public static function verifyCsrf(?string $token): bool
    {
        Auth::startSession();
        if (empty($_SESSION['_csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    /**
     * Mengambil CSRF token dari body POST atau header X-CSRF-Token.
     */
    public static function extractRequestCsrfToken(): ?string
    {
        if (!empty($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            return $_POST['csrf_token'];
        }
        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        return null;
    }

    /**
     * Menyamarkan nama penerima untuk halaman cek resi publik.
     * Contoh: "Budi Santoso" -> "B*** S******"
     */
    public static function maskName(string $name): string
    {
        $trimmed = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($trimmed === '') {
            return '***';
        }

        $parts = explode(' ', $trimmed);
        $masked = [];

        foreach ($parts as $part) {
            $len = function_exists('mb_strlen') ? mb_strlen($part, 'UTF-8') : strlen($part);
            if ($len <= 1) {
                $masked[] = $part . '**';
                continue;
            }
            $first = function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
            $masked[] = $first . str_repeat('*', $len - 1);
        }

        return implode(' ', $masked);
    }

    /**
     * Membuat nomor resi unik dengan segmen acak kriptografis.
     * Contoh: OE-20261130-A7F9
     */
    public static function generateResi(): string
    {
        $datePart = date('Ymd');
        $chars = self::RESI_CHARS;
        $maxIndex = strlen($chars) - 1;
        $randomPart = '';

        for ($i = 0; $i < 4; $i++) {
            $randomPart .= $chars[random_int(0, $maxIndex)];
        }

        return sprintf('OE-%s-%s', $datePart, $randomPart);
    }

    /**
     * Memeriksa batas percobaan berbasis session (rate limiting).
     *
     * @return array{allowed:bool, retry_after:int, remaining:int}
     */
    public static function checkRateLimit(string $bucket, int $maxAttempts, int $windowSeconds): array
    {
        Auth::startSession();
        $now = time();

        if (!isset($_SESSION['_rate_limits']) || !is_array($_SESSION['_rate_limits'])) {
            $_SESSION['_rate_limits'] = [];
        }

        $attempts = $_SESSION['_rate_limits'][$bucket] ?? [];
        if (!is_array($attempts)) {
            $attempts = [];
        }

        $validAttempts = array_values(array_filter(
            $attempts,
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));
        $_SESSION['_rate_limits'][$bucket] = $validAttempts;

        $count = count($validAttempts);
        if ($count >= $maxAttempts) {
            $oldest = $validAttempts[0];
            $retryAfter = max(1, $windowSeconds - ($now - $oldest));

            return [
                'allowed' => false,
                'retry_after' => $retryAfter,
                'remaining' => 0,
            ];
        }

        return [
            'allowed' => true,
            'retry_after' => 0,
            'remaining' => $maxAttempts - $count,
        ];
    }

    /**
     * Mencatat satu percobaan pada bucket rate limit.
     */
    public static function recordAttempt(string $bucket, int $windowSeconds): void
    {
        Auth::startSession();
        $now = time();

        if (!isset($_SESSION['_rate_limits']) || !is_array($_SESSION['_rate_limits'])) {
            $_SESSION['_rate_limits'] = [];
        }

        $attempts = $_SESSION['_rate_limits'][$bucket] ?? [];
        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts = array_values(array_filter(
            $attempts,
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));
        $attempts[] = $now;

        $_SESSION['_rate_limits'][$bucket] = $attempts;
    }

    /**
     * Menghapus catatan rate limit setelah autentikasi berhasil.
     */
    public static function clearRateLimit(string $bucket): void
    {
        Auth::startSession();
        if (isset($_SESSION['_rate_limits'][$bucket])) {
            unset($_SESSION['_rate_limits'][$bucket]);
        }
    }

    /**
     * Memvalidasi foto bukti terima; file sementara akan dikirim server ke Storage.
     *
     * @param array<string, mixed> $file
     * @return array{ok:bool, filename?:string, tmp_path?:string, error?:string}
     */
    public static function validateProofImage(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Format unggahan foto bukti terima tidak valid.'];
        }

        switch ((int) $file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['ok' => false, 'error' => 'Foto bukti terima wajib diunggah untuk status Terkirim.'];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['ok' => false, 'error' => 'Ukuran foto bukti terima melebihi batas maksimal 2 MB.'];
            default:
                return ['ok' => false, 'error' => 'Gagal mengunggah foto bukti terima. Silakan coba lagi.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Berkas unggahan tidak valid.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_PROOF_BYTES) {
            return ['ok' => false, 'error' => 'Ukuran foto bukti terima harus antara 1 byte hingga 2 MB.'];
        }

        $originalName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return ['ok' => false, 'error' => 'Ekstensi foto hanya boleh JPG, JPEG, atau PNG.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];
        if (!array_key_exists($mime, $allowedMimes)) {
            return ['ok' => false, 'error' => 'Tipe MIME file harus JPG atau PNG yang sah.'];
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            return ['ok' => false, 'error' => 'File yang diunggah bukan gambar yang valid.'];
        }

        $safeExt = $allowedMimes[$mime];
        $randomFilename = sprintf('proof-%s-%s.%s', date('Ymd'), bin2hex(random_bytes(16)), $safeExt);
        return ['ok' => true, 'filename' => $randomFilename, 'tmp_path' => $tmpPath];
    }
}
