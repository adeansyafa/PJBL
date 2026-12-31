<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<string, int|float> $sellerStats */
/** @var array<int, array<string, mixed>> $recentShipments */
/** @var array{id:int,nama:string,email:string,role:string}|null $currentUser */

$statusClasses = [
    'Diterima Gudang' => 'status-gudang',
    'Dikemas' => 'status-dikemas',
    'Dalam Perjalanan' => 'status-perjalanan',
    'Sedang Diantar' => 'status-diantar',
    'Terkirim' => 'status-terkirim',
    'Gagal Kirim' => 'status-gagal',
    'Retur' => 'status-retur',
];
?>
<section class="bento-topbar" aria-label="Header Dashboard Seller">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Halo, <?= Security::e($currentUser['nama'] ?? 'Seller') ?></h1>
    <p class="lead">Kelola order pengiriman toko Anda, cetak label resi, pantau dana COD, dan gunakan buku alamat cepat.</p>
  </div>

  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/seller/addresses')) ?>" class="btn-pill btn-surface">Buku Alamat</a>
    <a href="<?= Security::e(Router::url('/seller/shipments/create')) ?>" class="btn-pill btn-neon-lime">
      <span class="plus-circle" aria-hidden="true">+</span>
      <span>Buat Pengiriman</span>
    </a>
  </div>
</section>

<!-- 4 Kartu KPI Bento Seller -->
<section class="kpi-bento-4" aria-label="Ringkasan Statistik Pengiriman Seller">
  <article class="bento-card bento-white stagger-item" style="--stagger:0;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
          <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
          <path d="m3.3 7 8.7 5 8.7-5"></path>
          <path d="M12 22V12"></path>
        </svg>
      </span>
      <a href="<?= Security::e(Router::url('/seller/shipments')) ?>" class="arrow-circle arrow-dark" aria-label="Lihat semua paket">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <span class="kpi-kicker">Total Paket Saya</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) ($sellerStats['total_paket'] ?? 0) ?>"><?= (int) ($sellerStats['total_paket'] ?? 0) ?></strong>
      <span class="pill-tag pill-dark">Hari ini: <?= (int) ($sellerStats['dibuat_hari_ini'] ?? 0) ?></span>
    </div>
    <p class="kpi-foot">Total Ongkir: <strong class="mono-text">Rp <?= Security::e(number_format((float) ($sellerStats['total_ongkir'] ?? 0), 0, ',', '.')) ?></strong></p>
  </article>

  <article class="bento-card bento-dark stagger-item" style="--stagger:1;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
          <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
          <path d="M15 18H9"></path>
          <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
          <circle cx="17" cy="18" r="2"></circle>
          <circle cx="7" cy="18" r="2"></circle>
        </svg>
      </span>
      <span class="pill-tag pill-subtle">Aktif</span>
    </div>
    <span class="kpi-kicker">Dalam Pengiriman</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) ($sellerStats['dalam_pengiriman'] ?? 0) ?>"><?= (int) ($sellerStats['dalam_pengiriman'] ?? 0) ?></strong>
      <span class="pill-tag pill-lime">Proses</span>
    </div>
    <p class="kpi-foot">Kendala / Retur: <strong class="mono-text"><?= (int) ($sellerStats['gagal_atau_retur'] ?? 0) ?></strong></p>
  </article>

  <article class="bento-card bento-dark stagger-item" style="--stagger:2;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
          <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
      </span>
      <span class="pill-tag pill-subtle">Selesai</span>
    </div>
    <span class="kpi-kicker">Paket Terkirim</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) ($sellerStats['terkirim'] ?? 0) ?>"><?= (int) ($sellerStats['terkirim'] ?? 0) ?></strong>
      <span class="pill-tag pill-lime">Terkirim</span>
    </div>
    <p class="kpi-foot">Telah diterima penerima dengan bukti serah terima.</p>
  </article>

  <article class="bento-card bento-lime stagger-item" style="--stagger:3;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <rect x="2" y="6" width="20" height="12" rx="2"></rect>
          <circle cx="12" cy="12" r="2.5"></circle>
        </svg>
      </span>
      <span class="pill-tag pill-dark mono-text"><?= (int) ($sellerStats['cod_count'] ?? 0) ?> COD</span>
    </div>
    <span class="kpi-kicker">Rekap Dana COD</span>
    <div class="kpi-main-row">
      <strong class="kpi-big kpi-big-compact mono-text js-rupiah-counter" data-target="<?= (int) round((float) ($sellerStats['cod_total'] ?? 0)) ?>">Rp <?= Security::e(number_format((float) ($sellerStats['cod_total'] ?? 0), 0, ',', '.')) ?></strong>
    </div>
    <p class="kpi-foot">
      Cair/Terkirim: <strong class="mono-text">Rp <?= Security::e(number_format((float) ($sellerStats['cod_terkirim'] ?? 0), 0, ',', '.')) ?></strong> ·
      Berjalan: <strong class="mono-text">Rp <?= Security::e(number_format((float) ($sellerStats['cod_berjalan'] ?? 0), 0, ',', '.')) ?></strong>
    </p>
  </article>
</section>

<!-- Riwayat Terbaru Seller -->
<section class="bento-card bento-dark stagger-item" style="--stagger:4;" id="seller-dashboard-app">
  <div class="section-row">
    <div>
      <h2>Pengiriman Terbaru Anda</h2>
      <p class="card-sub">5 order pengiriman terakhir yang dibuat dari akun Member / Seller Anda</p>
    </div>
    <div class="page-actions">
      <a href="<?= Security::e(Router::url('/seller/shipments')) ?>" class="btn-pill btn-surface btn-sm">Semua Riwayat</a>
      <a href="<?= Security::e(Router::url('/seller/shipments/create')) ?>" class="btn-pill btn-neon-lime btn-sm">+ Order Baru</a>
    </div>
  </div>

  <div tabindex="0" role="region" aria-labelledby="seller-recent-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Penerima';--label-3:'Zona &amp; Layanan';--label-4:'Pembayaran';--label-5:'Status';--label-6:'Aksi';">
      <caption id="seller-recent-caption">5 Pengiriman Terbaru Seller</caption>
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
      <tbody id="seller-recent-tbody">
        <?php if ($recentShipments === []): ?>
          <tr>
            <td colspan="6" class="empty-cell">Belum ada pengiriman. Klik <strong>Buat Pengiriman</strong> untuk menerbitkan resi pertama Anda.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentShipments as $idx => $item): ?>
            <?php
            $status = (string) ($item['status_terakhir'] ?? 'Diterima Gudang');
            $badgeCls = $statusClasses[$status] ?? 'status-gudang';
            $isCod = !empty($item['is_cod']);
            ?>
            <tr class="stagger-item" style="--stagger:<?= (int) $idx ?>;">
              <th scope="row" class="mono-text"><?= Security::e((string) $item['no_resi']) ?></th>
              <td>
                <strong><?= Security::e((string) $item['nama_barang']) ?></strong>
                <div class="hint">Penerima: <?= Security::e((string) $item['penerima_nama']) ?> · <?= Security::e((string) $item['berat']) ?> kg</div>
              </td>
              <td>
                <div><?= Security::e((string) $item['nama_zona']) ?></div>
                <div class="mono-text hint"><?= Security::e((string) $item['layanan']) ?> · Rp <?= Security::e(number_format((float) $item['ongkir'], 0, ',', '.')) ?></div>
              </td>
              <td>
                <?php if ($isCod): ?>
                  <span class="cod-badge">COD Rp <?= Security::e(number_format((float) ($item['cod_nominal'] ?? 0), 0, ',', '.')) ?></span>
                <?php else: ?>
                  <span class="action-pill">Non-COD</span>
                <?php endif; ?>
              </td>
              <td><span class="status-badge <?= Security::e($badgeCls) ?>"><?= Security::e($status) ?></span></td>
              <td>
                <div class="table-actions">
                  <button type="button" class="btn-pill btn-surface btn-sm js-seller-detail" data-id="<?= (int) $item['id'] ?>">Detail</button>
                  <button type="button" class="btn-pill btn-neon-lime btn-sm js-seller-print" data-id="<?= (int) $item['id'] ?>">Cetak Resi</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/partials/seller_modals.php'; ?>
