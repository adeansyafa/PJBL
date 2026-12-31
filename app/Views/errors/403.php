<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;
?>
<section class="bento-card bento-dark error-page-card">
  <h1 id="main-content" tabindex="-1">403 — Akses Ditolak</h1>
  <p class="card-sub">Anda tidak memiliki izin peran untuk membuka halaman atau menjalankan aksi ini.</p>
  <a href="<?= Security::e(Router::url('/')) ?>" class="btn-pill btn-neon-lime">Kembali ke Beranda</a>
</section>
