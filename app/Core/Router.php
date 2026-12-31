<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Shipment;
use RuntimeException;
use Throwable;

/**
 * Router HTTP sederhana dengan dukungan parameter dinamis {id}, base URL Laragon,
 * rendering View, response JSON, dan flash message.
 */
class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:array{0:class-string,1:string}}> */
    private array $routes = [];

    private static ?string $cachedBaseUrl = null;

    public function get(string $path, array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $pattern = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $requestMethod, string $requestUri): void
    {
        $uriPath = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($uriPath)) {
            $uriPath = '/';
        }

        $baseUrl = self::baseUrl();
        if ($baseUrl !== '' && str_starts_with($uriPath, $baseUrl)) {
            $uriPath = substr($uriPath, strlen($baseUrl));
        }

        // Tangani akses langsung ke /index.php
        if ($uriPath === '/index.php') {
            $uriPath = '/';
        } elseif (str_starts_with($uriPath, '/index.php/')) {
            $uriPath = substr($uriPath, strlen('/index.php'));
        }

        $normalizedPath = '/' . trim($uriPath, '/');
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        $method = strtoupper($requestMethod);
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $normalizedPath, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[] = ctype_digit((string) $value) ? (int) $value : $value;
                    }
                }

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass();
                $controller->$action(...$params);
                return;
            }
        }

        if (str_starts_with($normalizedPath, '/api/')) {
            self::json(['ok' => false, 'message' => 'Endpoint API tidak ditemukan.'], 404);
        }

        http_response_code(404);
        self::render('errors/404', [
            'pageTitle' => 'Halaman Tidak Ditemukan | Orders Express',
        ]);
    }

    /**
     * Mendeteksi base URL aplikasi (kompatibel dengan VirtualHost Laragon, subfolder, dan php -S).
     */
    public static function baseUrl(): string
    {
        if (self::$cachedBaseUrl !== null) {
            return self::$cachedBaseUrl;
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            self::$cachedBaseUrl = '';
            return '';
        }

        self::$cachedBaseUrl = rtrim($dir, '/');
        return self::$cachedBaseUrl;
    }

    public static function url(string $path = '/'): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }

        return self::baseUrl() . $clean;
    }

    public static function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        return self::baseUrl() . '/' . $clean;
    }

    /**
     * Merender template view PHP di dalam layout header & footer.
     *
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = []): void
    {
        $viewPath = dirname(__DIR__) . '/Views/' . str_replace('..', '', $view) . '.php';
        if (!is_file($viewPath)) {
            throw new RuntimeException("View '{$view}' tidak ditemukan.");
        }

        extract($data, EXTR_SKIP);

        $currentUser = Auth::user();
        $flash = self::getFlash();
        $csrfToken = Security::csrfToken();
        $sidebarStats = ['dalam_proses' => 0, 'tertunda' => 0, 'arsip' => 0, 'tugas_kurir' => 0, 'paket_seller' => 0];

        if ($currentUser !== null) {
            try {
                $shipmentModel = new Shipment();
                if ($currentUser['role'] === 'admin') {
                    $sidebarStats = array_merge($sidebarStats, $shipmentModel->getSidebarCounts());
                } elseif ($currentUser['role'] === 'kurir') {
                    $sidebarStats['tugas_kurir'] = $shipmentModel->countActiveForKurir((int) $currentUser['id']);
                } elseif ($currentUser['role'] === 'seller') {
                    $sidebarStats['paket_seller'] = $shipmentModel->countActiveForSeller((int) $currentUser['id']);
                }
            } catch (Throwable) {
                // Abaikan jika database belum diimpor agar halaman error tetap tampil rapi
            }
        }

        require dirname(__DIR__) . '/Views/layouts/header.php';
        require $viewPath;
        require dirname(__DIR__) . '/Views/layouts/footer.php';
    }

    /**
     * Mengirim respons JSON standar dengan header Content-Type: application/json.
     *
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $statusCode = 200): never
    {
        if (session_status() === PHP_SESSION_ACTIVE && !session_write_close()) {
            throw new RuntimeException('Session gagal disimpan.');
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $path): never
    {
        $target = self::url($path);
        if (session_status() === PHP_SESSION_ACTIVE && !session_write_close()) {
            throw new RuntimeException('Session gagal disimpan.');
        }
        header('Location: ' . $target);
        exit;
    }

    public static function setFlash(string $type, string $message): void
    {
        Auth::startSession();
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type:string,message:string}|null
     */
    public static function getFlash(): ?array
    {
        Auth::startSession();
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }

        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
}
