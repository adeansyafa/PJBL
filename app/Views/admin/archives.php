<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, string> $statuses */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Arsip Pengiriman</h1>
    <p class="lead">Paket berstatus Terkirim atau Retur yang telah diarsipkan tetap tersimpan untuk pencarian dan rekap laporan.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/admin/shipments')) ?>" class="btn-pill btn-surface">Kembali ke Paket Aktif</a>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="admin-archives-app" data-archived="1">
  <div class="section-row">
    <div>
      <h2>Daftar Paket Terarsip</h2>
      <p class="card-sub" id="archives-count-info">Memuat arsip...</p>
    </div>
  </div>

  <form id="admin-archives-filter" class="filter-grid">
    <div class="field">
      <label for="archive-q">Cari Resi / Barang / Penerima</label>
      <input type="search" id="archive-q" name="q" placeholder="Cari resi atau nama...">
    </div>
    <div class="field">
      <label for="archive-status">Status Akhir</label>
      <select id="archive-status" name="status">
        <option value="">Semua Status Arsip</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Cari Arsip</button>
      <button type="button" id="archive-reset-btn" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="archives-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Penerima';--label-3:'Zona &amp; Ongkir';--label-4:'Status Akhir';--label-5:'Diarsipkan Pada';--label-6:'Aksi';">
      <caption id="archives-table-caption">Arsip Paket Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">No. Resi</th>
          <th scope="col">Barang &amp; Penerima</th>
          <th scope="col">Zona &amp; Ongkir</th>
          <th scope="col">Status Akhir</th>
          <th scope="col">Diarsipkan Pada</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="archives-tbody">
        <tr><td colspan="6" class="empty-cell">Memuat daftar arsip...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="archives-pagination" class="pagination-bar" aria-label="Paginasi Arsip"></nav>
</section>

<dialog id="modal-detail" class="app-dialog" closedby="any" aria-labelledby="modal-detail-title">
  <div class="dialog-header">
    <h1 id="modal-detail-title">Detail Arsip Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-detail" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div id="modal-detail-body" class="dialog-body">Memuat...</div>
</dialog>
