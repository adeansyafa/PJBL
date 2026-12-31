<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, string> $statuses */
/** @var array{aktif:int,sedang_diantar:int,terkirim:int} $kurirStats */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Riwayat Pengantaran Kurir</h1>
    <p class="lead">Daftar paket berstatus selesai (Terkirim atau Retur) yang pernah Anda tangani di Orders Express.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/kurir')) ?>" class="btn-pill btn-neon-lime">Kembali ke Tugas Saya</a>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="kurir-history-app">
  <div class="section-row">
    <div>
      <h2>Riwayat Pengantaran Selesai</h2>
      <p class="card-sub" id="kurir-history-info">Memuat riwayat...</p>
    </div>
    <span class="pill-tag pill-lime mono-text"><?= (int) $kurirStats['terkirim'] ?> Terkirim</span>
  </div>

  <form id="kurir-history-filter" class="filter-grid">
    <div class="field">
      <label for="kurir-hist-q">Cari Resi / Penerima</label>
      <input type="search" id="kurir-hist-q" name="q" placeholder="Cari resi OE-... atau nama...">
    </div>
    <div class="field">
      <label for="kurir-hist-status">Status Akhir</label>
      <select id="kurir-hist-status" name="status">
        <option value="">Semua</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Cari</button>
      <button type="button" id="kurir-hist-reset" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="kurir-history-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Penerima';--label-3:'Zona';--label-4:'Status Akhir';--label-5:'Diperbarui';--label-6:'Aksi';">
      <caption id="kurir-history-caption">Riwayat Pengantaran Selesai Kurir</caption>
      <thead>
        <tr>
          <th scope="col">No. Resi</th>
          <th scope="col">Barang &amp; Penerima</th>
          <th scope="col">Zona</th>
          <th scope="col">Status Akhir</th>
          <th scope="col">Diperbarui</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="kurir-history-tbody">
        <tr><td colspan="6" class="empty-cell">Memuat riwayat pengantaran...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="kurir-history-pagination" class="pagination-bar" aria-label="Paginasi Riwayat Kurir"></nav>
</section>

<dialog id="modal-detail" class="app-dialog" closedby="any" aria-labelledby="modal-detail-title">
  <div class="dialog-header">
    <h1 id="modal-detail-title">Detail &amp; Bukti Pengantaran</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-detail" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div id="modal-detail-body" class="dialog-body">Memuat...</div>
</dialog>
