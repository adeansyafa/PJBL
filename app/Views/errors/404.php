<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;
?>
<section class="bento-card bento-dark error-page-card">
  <h1 id="main-content" tabindex="-1">404 — Halaman Tidak Ditemukan</h1>
  <p class="card-sub">Halaman yang Anda tuju tidak tersedia atau telah dipindahkan.</p>
  <a href="<?= Security::e(Router::url('/')) ?>" class="btn-pill btn-neon-lime">Kembali ke Cek Resi</a>
</section>
