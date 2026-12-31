<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;

/** @var string $pageTitle */
/** @var string|null $activeNav */
/** @var string|null $layoutMode */
/** @var array{id:int,nama:string,email:string,role:string}|null $currentUser */
/** @var array{type:string,message:string}|null $flash */
/** @var string $csrfToken */
/** @var array{dalam_proses:int,tertunda:int,arsip:int,tugas_kurir:int,paket_seller:int}|null $sidebarStats */

$baseUrl = Router::baseUrl();
$activeNav = $activeNav ?? '';
$layoutMode = $layoutMode ?? 'app';
$pageTitle = $pageTitle ?? 'Orders Express — Sistem Logistik & Pelacakan Pengiriman Barang Lokal';
$sidebarStats = $sidebarStats ?? ['dalam_proses' => 0, 'tertunda' => 0, 'arsip' => 0, 'tugas_kurir' => 0, 'paket_seller' => 0];
?>
<!DOCTYPE html>
<html lang="id" data-base-url="<?= Security::e($baseUrl) ?>" data-csrf-token="<?= Security::e($csrfToken) ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="color-scheme" content="dark light">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('oe_theme');
        var theme = (saved === 'light' || saved === 'dark') ? saved : 'dark';
        document.documentElement.dataset.theme = theme;
        var meta = document.querySelector('meta[name="color-scheme"]');
        if (meta) meta.setAttribute('content', theme);
        if (localStorage.getItem('oe_sidebar_collapsed') === '1') {
          document.documentElement.classList.add('sidebar-precollapsed');
        }
      } catch (e) {}
    })();
  </script>
  <title><?= Security::e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= Security::e(Router::asset('css/style.css')) ?>">
</head>
<body>
  <div id="page-progress-bar" class="page-progress-bar" aria-hidden="true"></div>
  <a href="#main-content" class="skip-link visually-hidden">Lewati ke konten utama</a>

  <?php if ($layoutMode === 'public'): ?>
    <div class="public-shell">
      <header class="public-navbar">
        <div class="page-container public-navbar-inner">
          <a href="<?= Security::e(Router::url('/')) ?>" class="brand-link">
            <span class="brand-mark" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"></path>
                <path d="M3 7l9 5 9-5"></path>
                <path d="M12 12v10"></path>
              </svg>
            </span>
            <span class="brand-text">
              <strong class="brand-name">Orders Express</strong>
              <span class="brand-sub">Logistik Lokal</span>
            </span>
          </a>

          <nav id="public-nav-drawer" class="public-nav-links" aria-label="Navigasi Publik">
            <a href="<?= Security::e(Router::url('/')) ?>" class="public-nav-link<?= $activeNav === 'home' ? ' is-active' : '' ?>"<?= $activeNav === 'home' ? ' aria-current="page"' : '' ?>>Beranda</a>
            <a href="<?= Security::e(Router::url('/lacak')) ?>" class="public-nav-link<?= $activeNav === 'track' ? ' is-active' : '' ?>"<?= $activeNav === 'track' ? ' aria-current="page"' : '' ?>>Lacak Paket</a>
            <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="public-nav-link<?= $activeNav === 'rates' ? ' is-active' : '' ?>"<?= $activeNav === 'rates' ? ' aria-current="page"' : '' ?>>Cek Ongkir</a>
            <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="public-nav-link<?= $activeNav === 'drop_points' ? ' is-active' : '' ?>"<?= $activeNav === 'drop_points' ? ' aria-current="page"' : '' ?>>Drop Point</a>
          </nav>

          <div class="public-nav-actions">
            <button
              type="button"
              id="theme-toggle-pill"
              class="theme-switch-pill theme-switch-compact"
              aria-pressed="true"
              aria-label="Ganti mode tampilan Terang atau Gelap"
            >
              <span class="theme-thumb" aria-hidden="true"></span>
              <span class="theme-opt theme-opt-dark">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                  <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                </svg>
                <span class="theme-text">Dark</span>
              </span>
              <span class="theme-opt theme-opt-light">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                  <circle cx="12" cy="12" r="4"></circle>
                  <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <span class="theme-text">Light</span>
              </span>
            </button>

            <?php if ($currentUser !== null): ?>
              <a href="<?= Security::e(Router::url(Auth::homePathForRole($currentUser['role']))) ?>" class="btn-pill btn-neon-lime btn-sm">
                Dashboard
              </a>
            <?php else: ?>
              <a href="<?= Security::e(Router::url('/login')) ?>" class="btn-pill btn-neon-lime btn-sm">
                Login
              </a>
            <?php endif; ?>

            <button
              type="button"
              id="public-mobile-toggle"
              class="btn-pill btn-surface btn-sm public-mobile-toggle"
              aria-expanded="false"
              aria-controls="public-nav-drawer"
              aria-label="Buka atau tutup menu navigasi"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
              </svg>
            </button>
          </div>
        </div>
      </header>

      <main class="site-main">
        <div class="page-container">
          <?php if ($flash !== null): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
              <span class="alert-icon" aria-hidden="true"><?= $flash['type'] === 'success' ? '✓' : '!' ?></span>
              <span><?= Security::e($flash['message']) ?></span>
            </div>
          <?php endif; ?>
  <?php else: ?>
  <div class="app-shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop" hidden></div>

    <aside id="app-sidebar" class="sidebar" aria-label="Sidebar Navigasi">
      <div class="sidebar-top">
        <a href="<?= Security::e(Router::url('/')) ?>" class="brand-link">
          <span class="brand-mark" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"></path>
              <path d="M3 7l9 5 9-5"></path>
              <path d="M12 12v10"></path>
            </svg>
          </span>
          <span class="brand-text">
            <strong class="brand-name">Orders Express</strong>
            <span class="brand-sub">Logistik Lokal</span>
          </span>
        </a>

        <button
          type="button"
          id="sidebar-collapse-btn"
          class="sidebar-collapse-btn"
          aria-expanded="true"
          aria-controls="app-sidebar"
          aria-label="Ciutkan atau lebarkan sidebar"
          title="Ciutkan / Lebarkan Sidebar"
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m15 18-6-6 6-6"></path>
          </svg>
        </button>

        <button type="button" id="sidebar-mobile-close" class="sidebar-mobile-close" aria-label="Tutup menu navigasi">✕</button>
      </div>

      <nav class="sidebar-nav" aria-label="Navigasi Utama">
        <ul class="sidebar-menu">
          <?php if ($currentUser !== null && $currentUser['role'] === 'admin'): ?>
            <li class="sidebar-group">
              <a href="<?= Security::e(Router::url('/admin')) ?>" class="sidebar-link<?= $activeNav === 'admin_dashboard' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_dashboard' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="9" rx="2"></rect>
                  <rect x="14" y="3" width="7" height="5" rx="2"></rect>
                  <rect x="14" y="12" width="7" height="9" rx="2"></rect>
                  <rect x="3" y="16" width="7" height="5" rx="2"></rect>
                </svg>
                <span class="nav-label">Overview</span>
              </a>
              <?php if ($activeNav === 'admin_dashboard'): ?>
                <ul class="sidebar-submenu" aria-label="Ringkasan Overview">
                  <li>
                    <a href="<?= Security::e(Router::url('/admin/shipments?status=Sedang+Diantar')) ?>" class="submenu-link">
                      <span>Dalam Proses</span>
                      <span class="sub-badge mono-text"><?= (int) $sidebarStats['dalam_proses'] ?></span>
                    </a>
                  </li>
                  <li>
                    <a href="<?= Security::e(Router::url('/admin/shipments?status=Gagal+Kirim')) ?>" class="submenu-link">
                      <span>Tertunda</span>
                      <span class="sub-badge sub-badge-warn mono-text"><?= (int) $sidebarStats['tertunda'] ?></span>
                    </a>
                  </li>
                </ul>
              <?php endif; ?>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/shipments')) ?>" class="sidebar-link<?= $activeNav === 'admin_shipments' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_shipments' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                  <path d="m3.3 7 8.7 5 8.7-5"></path>
                  <path d="M12 22V12"></path>
                </svg>
                <span class="nav-label">Pengiriman</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/shipments/create')) ?>" class="sidebar-link<?= $activeNav === 'admin_create' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_create' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M12 8v8"></path>
                  <path d="M8 12h8"></path>
                </svg>
                <span class="nav-label">Buat Paket</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/couriers')) ?>" class="sidebar-link<?= $activeNav === 'admin_couriers' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_couriers' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                  <path d="M15 18H9"></path>
                  <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                  <circle cx="17" cy="18" r="2"></circle>
                  <circle cx="7" cy="18" r="2"></circle>
                </svg>
                <span class="nav-label">Kurir</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/rates')) ?>" class="sidebar-link<?= $activeNav === 'admin_rates' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_rates' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"></path>
                  <circle cx="7" cy="7" r="1.5"></circle>
                </svg>
                <span class="nav-label">Tarif &amp; Zona</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/archives')) ?>" class="sidebar-link<?= $activeNav === 'admin_archives' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_archives' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="2" y="4" width="20" height="5" rx="2"></rect>
                  <path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"></path>
                  <path d="M10 13h4"></path>
                </svg>
                <span class="nav-label">Arsip</span>
                <?php if ((int) $sidebarStats['arsip'] > 0): ?>
                  <span class="nav-pill-count mono-text"><?= (int) $sidebarStats['arsip'] ?></span>
                <?php endif; ?>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/admin/logs')) ?>" class="sidebar-link<?= $activeNav === 'admin_logs' ? ' is-active' : '' ?>"<?= $activeNav === 'admin_logs' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <path d="M14 2v6h6"></path>
                  <path d="M8 13h8"></path>
                  <path d="M8 17h5"></path>
                </svg>
                <span class="nav-label">Log Aktivitas</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/')) ?>" class="sidebar-link<?= $activeNav === 'track' ? ' is-active' : '' ?>"<?= $activeNav === 'track' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="11" cy="11" r="7"></circle>
                  <path d="m20 20-3.5-3.5"></path>
                </svg>
                <span class="nav-label">Cek Resi Publik</span>
              </a>
            </li>

          <?php elseif ($currentUser !== null && $currentUser['role'] === 'kurir'): ?>
            <li>
              <a href="<?= Security::e(Router::url('/kurir')) ?>" class="sidebar-link<?= $activeNav === 'kurir_dashboard' ? ' is-active' : '' ?>"<?= $activeNav === 'kurir_dashboard' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                  <path d="M15 18H9"></path>
                  <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                  <circle cx="17" cy="18" r="2"></circle>
                  <circle cx="7" cy="18" r="2"></circle>
                </svg>
                <span class="nav-label">Tugas Saya</span>
                <span class="nav-pill-count mono-text"><?= (int) $sidebarStats['tugas_kurir'] ?></span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/kurir/history')) ?>" class="sidebar-link<?= $activeNav === 'kurir_history' ? ' is-active' : '' ?>"<?= $activeNav === 'kurir_history' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                  <path d="M3 3v5h5"></path>
                  <path d="M12 7v5l4 2"></path>
                </svg>
                <span class="nav-label">Riwayat Antar</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/')) ?>" class="sidebar-link<?= $activeNav === 'track' ? ' is-active' : '' ?>"<?= $activeNav === 'track' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="11" cy="11" r="7"></circle>
                  <path d="m20 20-3.5-3.5"></path>
                </svg>
                <span class="nav-label">Cek Resi Publik</span>
              </a>
            </li>

          <?php elseif ($currentUser !== null && $currentUser['role'] === 'seller'): ?>
            <li>
              <a href="<?= Security::e(Router::url('/seller')) ?>" class="sidebar-link<?= $activeNav === 'seller_dashboard' ? ' is-active' : '' ?>"<?= $activeNav === 'seller_dashboard' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="9" rx="2"></rect>
                  <rect x="14" y="3" width="7" height="5" rx="2"></rect>
                  <rect x="14" y="12" width="7" height="9" rx="2"></rect>
                  <rect x="3" y="16" width="7" height="5" rx="2"></rect>
                </svg>
                <span class="nav-label">Ringkasan</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/seller/shipments/create')) ?>" class="sidebar-link<?= $activeNav === 'seller_create' ? ' is-active' : '' ?>"<?= $activeNav === 'seller_create' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M12 8v8"></path>
                  <path d="M8 12h8"></path>
                </svg>
                <span class="nav-label">Buat Pengiriman</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/seller/shipments')) ?>" class="sidebar-link<?= $activeNav === 'seller_shipments' ? ' is-active' : '' ?>"<?= $activeNav === 'seller_shipments' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                  <path d="m3.3 7 8.7 5 8.7-5"></path>
                  <path d="M12 22V12"></path>
                </svg>
                <span class="nav-label">Riwayat &amp; Resi</span>
                <?php if ((int) $sidebarStats['paket_seller'] > 0): ?>
                  <span class="nav-pill-count mono-text"><?= (int) $sidebarStats['paket_seller'] ?></span>
                <?php endif; ?>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/seller/addresses')) ?>" class="sidebar-link<?= $activeNav === 'seller_addresses' ? ' is-active' : '' ?>"<?= $activeNav === 'seller_addresses' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                  <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
                <span class="nav-label">Buku Alamat</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/')) ?>" class="sidebar-link">
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M3 12h18"></path>
                  <path d="M12 3a14 14 0 0 1 0 18"></path>
                  <path d="M12 3a14 14 0 0 0 0 18"></path>
                </svg>
                <span class="nav-label">Beranda Publik</span>
              </a>
            </li>

          <?php else: ?>
            <li>
              <a href="<?= Security::e(Router::url('/')) ?>" class="sidebar-link<?= $activeNav === 'home' ? ' is-active' : '' ?>"<?= $activeNav === 'home' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                <span class="nav-label">Beranda</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/lacak')) ?>" class="sidebar-link<?= $activeNav === 'track' ? ' is-active' : '' ?>"<?= $activeNav === 'track' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="11" cy="11" r="7"></circle>
                  <path d="m20 20-3.5-3.5"></path>
                </svg>
                <span class="nav-label">Cek Resi</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="sidebar-link<?= $activeNav === 'rates' ? ' is-active' : '' ?>"<?= $activeNav === 'rates' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"></path>
                  <circle cx="7" cy="7" r="1.5"></circle>
                </svg>
                <span class="nav-label">Cek Ongkir</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="sidebar-link<?= $activeNav === 'drop_points' ? ' is-active' : '' ?>"<?= $activeNav === 'drop_points' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"></path>
                  <circle cx="12" cy="11" r="2"></circle>
                </svg>
                <span class="nav-label">Drop Point</span>
              </a>
            </li>

            <li>
              <a href="<?= Security::e(Router::url('/login')) ?>" class="sidebar-link<?= $activeNav === 'login' ? ' is-active' : '' ?>"<?= $activeNav === 'login' ? ' aria-current="page"' : '' ?>>
                <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                  <polyline points="10 17 15 12 10 7"></polyline>
                  <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                <span class="nav-label">Login Petugas</span>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>

      <div class="sidebar-footer">
        <?php if ($currentUser !== null): ?>
          <div class="sidebar-user-card">
            <div class="user-avatar" aria-hidden="true"><?= Security::e(strtoupper(substr($currentUser['nama'], 0, 1))) ?></div>
            <div class="user-meta">
              <strong class="user-name"><?= Security::e($currentUser['nama']) ?></strong>
              <span class="user-role-tag"><?= Security::e(match ($currentUser['role']) {
                  'admin' => 'Admin Gudang',
                  'kurir' => 'Kurir Pengantar',
                  'seller' => 'Member / Seller',
                  default => 'Pengguna',
              }) ?></span>
            </div>
            <form action="<?= Security::e(Router::url('/logout')) ?>" method="POST" class="logout-form">
              <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
              <button type="submit" class="icon-btn" title="Keluar" aria-label="Keluar dari sistem">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                  <polyline points="16 17 21 12 16 7"></polyline>
                  <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
              </button>
            </form>
          </div>
        <?php endif; ?>

        <button
          type="button"
          id="theme-toggle-pill"
          class="theme-switch-pill"
          aria-pressed="true"
          aria-label="Ganti mode tampilan Terang atau Gelap"
        >
          <span class="theme-thumb" aria-hidden="true"></span>
          <span class="theme-opt theme-opt-dark">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
            </svg>
            <span class="theme-text">Dark</span>
          </span>
          <span class="theme-opt theme-opt-light">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <circle cx="12" cy="12" r="4"></circle>
              <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
            </svg>
            <span class="theme-text">Light</span>
          </span>
        </button>
      </div>
    </aside>

    <div class="app-content">
      <header class="mobile-topbar">
        <button type="button" id="mobile-drawer-btn" class="btn-pill btn-surface btn-sm" aria-expanded="false" aria-controls="app-sidebar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
          <span>Menu</span>
        </button>
        <a href="<?= Security::e(Router::url('/')) ?>" class="mobile-brand">Orders Express</a>
      </header>

      <main class="site-main">
        <div class="page-container">
          <?php if ($flash !== null): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
              <span class="alert-icon" aria-hidden="true"><?= $flash['type'] === 'success' ? '✓' : '!' ?></span>
              <span><?= Security::e($flash['message']) ?></span>
            </div>
          <?php endif; ?>
  <?php endif; ?>
