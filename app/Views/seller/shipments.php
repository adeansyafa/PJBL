<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, string> $statuses */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Riwayat &amp; Cetak Label Resi</h1>
    <p class="lead">Cari dan filter seluruh paket milik toko Anda, pantau status perjalanan, atau cetak label resi siap tempel.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/seller/shipments/create')) ?>" class="btn-pill btn-neon-lime">+ Buat Pengiriman</a>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="seller-shipments-app">
  <div class="section-row">
    <div>
      <h2>Daftar Pengiriman Saya</h2>
      <p class="card-sub" id="seller-shipments-count">Memuat daftar pengiriman...</p>
    </div>
  </div>

  <div class="pill-tabs" role="group" aria-label="Filter Cepat Status Pengiriman Seller">
    <button type="button" class="pill-tab is-active js-seller-status-pill" data-status="" aria-pressed="true">Semua</button>
    <?php foreach (['Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Terkirim', 'Gagal Kirim'] as $pillStatus): ?>
      <button type="button" class="pill-tab js-seller-status-pill" data-status="<?= Security::e($pillStatus) ?>" aria-pressed="false"><?= Security::e($pillStatus) ?></button>
    <?php endforeach; ?>
  </div>

  <form id="seller-shipments-filter" class="filter-grid">
    <div class="field">
      <label for="seller-filter-q">Cari Resi / Barang / Penerima</label>
      <input type="search" id="seller-filter-q" name="q" placeholder="Ketik resi OE-... atau nama">
    </div>
    <div class="field">
      <label for="seller-filter-status">Status Pengiriman</label>
      <select id="seller-filter-status" name="status">
        <option value="">Semua Status</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="seller-filter-cod">Tipe Pembayaran</label>
      <select id="seller-filter-cod" name="cod">
        <option value="">Semua (COD &amp; Non-COD)</option>
        <option value="cod">Khusus COD</option>
        <option value="non_cod">Khusus Non-COD</option>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Terapkan</button>
      <button type="button" id="seller-filter-reset" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="seller-shipments-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Penerima';--label-3:'Zona &amp; Layanan';--label-4:'Pembayaran';--label-5:'Status';--label-6:'Aksi';">
      <caption id="seller-shipments-caption">Daftar Paket Seller Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">No. Resi</th>
          <th scope="col">Barang &amp; Penerima</th>
          <th scope="col">Zona &amp; Layanan</th>
          <th scope="col">Pembayaran</th>
          <th scope="col">Status</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="seller-shipments-tbody">
        <tr><td colspan="6" class="empty-cell">Memuat data pengiriman Anda...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="seller-shipments-pagination" class="pagination-bar" aria-label="Paginasi Pengiriman Seller"></nav>
</section>

<?php require __DIR__ . '/partials/seller_modals.php'; ?>
