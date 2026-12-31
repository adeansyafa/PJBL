<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;
use App\Models\ActivityLog;
use App\Models\User;
use Throwable;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            Router::redirect(Auth::homePathForRole(Auth::role()));
        }

        Router::render('auth/login', [
            'pageTitle' => 'Masuk Portal | Orders Express',
            'activeNav' => 'login',
        ]);
    }

    public function login(): void
    {
        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
            Router::redirect('/login');
        }

        $rateCheck = Security::checkRateLimit('login', 5, 300);
        if (!$rateCheck['allowed']) {
            Router::setFlash(
                'error',
                sprintf('Terlalu banyak percobaan masuk gagal. Silakan tunggu %d detik lagi.', $rateCheck['retry_after'])
            );
            Router::redirect('/login');
        }

        $email = trim(strtolower((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Security::recordAttempt('login', 300);
            Router::setFlash('error', 'Masukkan alamat email yang sah dan kata sandi.');
            Router::redirect('/login');
        }

        try {
            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
                Security::recordAttempt('login', 300);
                Router::setFlash('error', 'Email atau kata sandi tidak cocok.');
                Router::redirect('/login');
            }

            Security::clearRateLimit('login');
            Auth::login($user);

            $activityModel = new ActivityLog();
            $activityModel->log(
                (int) $user['id'],
                'LOGIN',
                sprintf('Pengguna %s (%s) berhasil masuk ke sistem.', $user['nama'], $user['role'])
            );

            Router::setFlash('success', 'Selamat datang, ' . $user['nama'] . '.');
            Router::redirect(Auth::homePathForRole((string) $user['role']));
        } catch (Throwable $e) {
            Router::setFlash('error', 'Gagal memproses login: ' . $e->getMessage());
            Router::redirect('/login');
        }
    }

    public function logout(): void
    {
        if (!Security::verifyCsrf(Security::extractRequestCsrfToken())) {
            Router::setFlash('error', 'Token keamanan logout tidak valid.');
            Router::redirect('/');
        }

        $user = Auth::user();
        if ($user !== null) {
            try {
                $activityModel = new ActivityLog();
                $activityModel->log((int) $user['id'], 'LOGOUT', 'Pengguna keluar dari sistem.');
            } catch (Throwable) {
                // Abaikan kegagalan log saat logout agar sesi tetap ditutup
            }
        }

        Auth::logout();
        Router::setFlash('success', 'Anda telah keluar dari sistem Orders Express.');
        Router::redirect('/login');
    }
}
