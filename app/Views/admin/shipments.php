<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $couriers */
/** @var array<int, string> $statuses */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Daftar Pengiriman Aktif</h1>
    <p class="lead">Kelola paket aktif, tugaskan kurir, perbarui status bertahap, koreksi alamat penerima, atau arsipkan paket selesai.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/admin/shipments/create')) ?>" class="btn-pill btn-neon-lime">+ Buat Paket</a>
    <a href="<?= Security::e(Router::url('/admin/archives')) ?>" class="btn-pill btn-surface">Lihat Arsip</a>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="admin-shipments-app" data-archived="0">
  <div class="section-row">
    <div>
      <h2>Filter &amp; Pencarian Pengiriman</h2>
      <p class="card-sub" id="shipments-count-info">Memuat data...</p>
    </div>
  </div>

  <div class="pill-tabs" role="group" aria-label="Filter Cepat Status Pengiriman">
    <button type="button" class="pill-tab is-active js-status-pill" data-status="" aria-pressed="true">Semua</button>
    <?php foreach (['Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Terkirim', 'Gagal Kirim'] as $pillStatus): ?>
      <button type="button" class="pill-tab js-status-pill" data-status="<?= Security::e($pillStatus) ?>" aria-pressed="false"><?= Security::e($pillStatus) ?></button>
    <?php endforeach; ?>
  </div>

  <form id="admin-shipments-filter" class="filter-grid">
    <div class="field">
      <label for="filter-q">Cari Resi / Barang / Penerima</label>
      <input type="search" id="filter-q" name="q" placeholder="Ketik resi OE-... atau nama">
    </div>
    <div class="field">
      <label for="filter-status">Status Pengiriman</label>
      <select id="filter-status" name="status">
        <option value="">Semua Status</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="filter-date-from">Dari Tanggal</label>
      <input type="date" id="filter-date-from" name="date_from">
    </div>
    <div class="field">
      <label for="filter-date-to">Sampai Tanggal</label>
      <input type="date" id="filter-date-to" name="date_to">
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Terapkan</button>
      <button type="button" id="filter-reset-btn" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="shipments-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Pengirim';--label-3:'Rute &amp; Penerima';--label-4:'Layanan &amp; Ongkir';--label-5:'Kurir';--label-6:'Status';--label-7:'Aksi';">
      <caption id="shipments-table-caption">Daftar Paket Aktif Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">No. Resi</th>
          <th scope="col">Barang &amp; Pengirim</th>
          <th scope="col">Rute &amp; Penerima</th>
          <th scope="col">Layanan &amp; Ongkir</th>
          <th scope="col">Kurir</th>
          <th scope="col">Status</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="shipments-tbody">
        <tr><td colspan="7" class="empty-cell">Memuat daftar pengiriman...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="shipments-pagination" class="pagination-bar" aria-label="Paginasi Pengiriman"></nav>
</section>

<?php require __DIR__ . '/partials/shipment_modals.php'; ?>
