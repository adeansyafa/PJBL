<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<string, mixed> $stats */
/** @var array<int, array<string, mixed>> $courierPerformance */
/** @var array<int, array<string, mixed>> $couriers */
/** @var array<int, string> $statuses */
/** @var array{id:int,nama:string,email:string,role:string}|null $currentUser */

$statusCounts = $stats['status_counts'] ?? [];
$weekly = $stats['weekly_counts'] ?? ['labels' => [], 'values' => []];
$featured = $stats['featured_shipment'] ?? null;

$steps = ['Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Terkirim'];
$featuredStatus = (string) ($featured['status_terakhir'] ?? '');
$activeStepIndex = array_search($featuredStatus, $steps, true);
if ($activeStepIndex === false) {
    $activeStepIndex = 3;
}
?>
<section class="bento-topbar" aria-label="Header Dashboard">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Halo, <?= Security::e($currentUser['nama'] ?? 'Admin') ?></h1>
    <p class="lead">Pantau pergerakan paket, performa kurir, dan distribusi logistik Orders Express hari ini.</p>
  </div>

  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/admin/shipments/create')) ?>" class="btn-pill btn-neon-lime btn-quick-add" title="Buat Pengiriman Baru">
      <span class="plus-circle" aria-hidden="true">+</span>
      <span>Buat Paket</span>
    </a>
  </div>
</section>

<!-- Baris Atas: 2 Kartu KPI Kontras Tinggi -->
<section class="kpi-bento-row" aria-label="Indikator Utama Pengiriman">
  <article class="bento-card bento-white stagger-item" style="--stagger:0;">
    <div class="card-top-row">
      <div class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
          <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
          <path d="m3.3 7 8.7 5 8.7-5"></path>
          <path d="M12 22V12"></path>
        </svg>
      </div>
      <a href="<?= Security::e(Router::url('/admin/shipments')) ?>" class="arrow-circle arrow-dark" aria-label="Buka daftar paket aktif">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <span class="kpi-kicker">Total Paket Aktif</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) ($stats['total_aktif'] ?? 0) ?>"><?= (int) ($stats['total_aktif'] ?? 0) ?></strong>
      <span class="pill-tag pill-dark">Dalam Proses: <?= (int) ($stats['dalam_proses'] ?? 0) ?></span>
    </div>
    <p class="kpi-foot">Hari ini dibuat: <strong class="mono-text"><?= (int) ($stats['dibuat_hari_ini'] ?? 0) ?></strong> · Arsip: <strong class="mono-text"><?= (int) ($stats['total_arsip'] ?? 0) ?></strong></p>
  </article>

  <article class="bento-card bento-lime stagger-item" style="--stagger:1;">
    <div class="card-top-row">
      <div class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
          <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
      </div>
      <a href="<?= Security::e(Router::url('/admin/archives')) ?>" class="arrow-circle arrow-dark" aria-label="Buka arsip dan ringkasan selesai">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <span class="kpi-kicker">Total Terkirim &amp; Omzet</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) ($stats['total_terkirim'] ?? 0) ?>"><?= (int) ($stats['total_terkirim'] ?? 0) ?></strong>
      <span class="pill-tag pill-outline-dark">Tertunda: <?= (int) ($stats['tertunda_atau_gagal'] ?? 0) ?></span>
    </div>
    <p class="kpi-foot">Akumulasi Ongkir: <strong class="mono-text js-rupiah-counter" data-target="<?= (int) round((float) ($stats['total_omzet'] ?? 0)) ?>">Rp <?= Security::e(number_format((float) ($stats['total_omzet'] ?? 0), 0, ',', '.')) ?></strong></p>
  </article>
</section>

<!-- Baris Tengah: 3 Kartu Bento (Donut Dark, Bar Mingguan Neon-Lime, Sorotan Paket Aktif Putih) -->
<section class="middle-bento-grid" id="admin-dashboard-charts" aria-label="Analitik dan Sorotan Paket">
  <article class="bento-card bento-dark chart-card stagger-item" style="--stagger:2;">
    <div class="card-head">
      <div>
        <h2>Distribusi Status</h2>
        <p class="card-sub">Sebaran seluruh paket per status</p>
      </div>
      <span class="pill-tag pill-subtle mono-text"><?= (int) array_sum($statusCounts) ?> Total</span>
    </div>

    <figure class="chart-figure">
      <div class="chart-canvas-wrap chart-donut-wrap">
        <canvas id="statusChart" role="img" aria-label="Grafik donat distribusi status pengiriman"></canvas>
      </div>
      <figcaption class="visually-hidden">Distribusi paket berdasarkan status pengiriman Orders Express.</figcaption>
    </figure>

    <details class="chart-table-fallback">
      <summary>Tabel data status</summary>
      <table>
        <thead><tr><th scope="col">Status</th><th scope="col">Jumlah</th></tr></thead>
        <tbody>
          <?php foreach ($statusCounts as $statusName => $count): ?>
            <tr><th scope="row"><?= Security::e($statusName) ?></th><td class="mono-text"><?= (int) $count ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
  </article>

  <article class="bento-card bento-lime chart-card stagger-item" style="--stagger:3;">
    <div class="card-head">
      <div>
        <h2>Pengiriman Mingguan</h2>
        <p class="card-sub">Volume paket 7 hari terakhir</p>
      </div>
      <span class="pill-tag pill-dark mono-text">7 Hari</span>
    </div>

    <figure class="chart-figure">
      <div class="chart-canvas-wrap">
        <canvas id="weeklyChart" role="img" aria-label="Grafik batang pengiriman mingguan 7 hari terakhir"></canvas>
      </div>
      <figcaption class="visually-hidden">Jumlah paket masuk harian dalam 7 hari terakhir.</figcaption>
    </figure>

    <details class="chart-table-fallback fallback-dark-ink">
      <summary>Tabel volume mingguan</summary>
      <table>
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Paket</th></tr></thead>
        <tbody>
          <?php foreach (($weekly['labels'] ?? []) as $idx => $lbl): ?>
            <tr><th scope="row"><?= Security::e((string) $lbl) ?></th><td class="mono-text"><?= (int) ($weekly['values'][$idx] ?? 0) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
  </article>

  <article class="bento-card bento-white spotlight-card stagger-item" style="--stagger:4;" id="spotlight-card">
    <div class="card-head">
      <div>
        <span class="spotlight-kicker">Paket Aktif Sorotan</span>
        <?php if ($featured !== null): ?>
          <h2 class="spotlight-resi mono-text">#<?= Security::e((string) $featured['no_resi']) ?></h2>
        <?php else: ?>
          <h2>Belum Ada Paket Aktif</h2>
        <?php endif; ?>
      </div>
      <?php if ($featured !== null): ?>
        <span class="pill-tag pill-dark"><?= Security::e((string) $featured['status_terakhir']) ?></span>
      <?php endif; ?>
    </div>

    <?php if ($featured !== null): ?>
      <div class="spotlight-meta">
        <div class="spotlight-item-row">
          <span class="left-icon-box" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
          </span>
          <div>
            <strong><?= Security::e((string) $featured['nama_barang']) ?></strong>
            <div class="spotlight-sub">Penerima: <?= Security::e((string) $featured['penerima_nama']) ?></div>
          </div>
        </div>

        <div class="spotlight-item-row">
          <span class="left-icon-box" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
          </span>
          <div>
            <strong><?= Security::e((string) $featured['nama_zona']) ?></strong>
            <div class="spotlight-sub">Kurir: <?= Security::e((string) ($featured['kurir_nama'] ?: 'Belum ditugaskan')) ?> · ETA <?= Security::e((string) $featured['estimasi_tiba']) ?></div>
          </div>
        </div>
      </div>

      <?php $progressRatio = count($steps) > 1 ? round($activeStepIndex / (count($steps) - 1), 4) : 0; ?>
      <ol class="step-progress" aria-label="Progres Status Paket Sorotan" style="--progress-ratio: <?= Security::e((string) $progressRatio) ?>;">
        <?php foreach ($steps as $idx => $stepLabel): ?>
          <?php $done = $idx <= $activeStepIndex; $current = $idx === $activeStepIndex; ?>
          <li class="step-node<?= $done ? ' is-done' : '' ?><?= $current ? ' is-current' : '' ?>" style="--step-idx: <?= (int) $idx ?>;" title="<?= Security::e($stepLabel) ?>">
            <span class="step-dot" aria-hidden="true"><?= $done ? '✓' : ($idx + 1) ?></span>
            <span class="step-text"><?= Security::e($stepLabel) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>

      <div class="spotlight-actions">
        <button type="button" class="btn-pill btn-dark js-spotlight-detail" data-id="<?= (int) $featured['id'] ?>">Lihat Detail</button>
        <?php if (!empty($featured['allowed_next_statuses'])): ?>
          <button type="button" class="btn-pill btn-neon-lime js-spotlight-status" data-id="<?= (int) $featured['id'] ?>">Update Status</button>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <p class="spotlight-sub">Buat pengiriman baru untuk memantau progres paket secara langsung.</p>
      <a href="<?= Security::e(Router::url('/admin/shipments/create')) ?>" class="btn-pill btn-dark">+ Buat Pengiriman</a>
    <?php endif; ?>
  </article>
</section>

<!-- Baris Performa Kurir (Chart.js Kurir) -->
<section class="bento-card bento-dark stagger-item" style="--stagger:5;">
  <div class="card-head">
    <div>
      <h2>Performa Pengantaran Kurir</h2>
      <p class="card-sub">Perbandingan paket terkirim, dalam proses, gagal kirim, dan retur setiap kurir</p>
    </div>
    <a href="<?= Security::e(Router::url('/admin/couriers')) ?>" class="btn-pill btn-surface btn-sm">
      <span>Detail Kurir</span>
      <span class="arrow-glyph" aria-hidden="true">↗</span>
    </a>
  </div>
  <figure class="chart-figure">
    <div class="chart-canvas-wrap chart-courier-wrap">
      <canvas id="courierChart" role="img" aria-label="Grafik performa pengantaran setiap kurir"></canvas>
    </div>
    <figcaption class="visually-hidden">Perbandingan performa kurir Orders Express.</figcaption>
  </figure>
  <details class="chart-table-fallback">
    <summary>Tabel performa kurir</summary>
    <table>
      <thead>
        <tr>
          <th scope="col">Kurir</th>
          <th scope="col">Terkirim</th>
          <th scope="col">Dalam Proses</th>
          <th scope="col">Gagal Kirim</th>
          <th scope="col">Retur</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courierPerformance as $row): ?>
          <tr>
            <th scope="row"><?= Security::e((string) $row['nama']) ?></th>
            <td class="mono-text"><?= (int) $row['terkirim'] ?></td>
            <td class="mono-text"><?= (int) $row['dalam_proses'] ?></td>
            <td class="mono-text"><?= (int) $row['gagal_kirim'] ?></td>
            <td class="mono-text"><?= (int) $row['retur'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </details>
</section>

<!-- Baris Bawah: Tabel Pengiriman Live dengan Pill Filter Tabs -->
<section class="bento-card bento-dark stagger-item" style="--stagger:6;" id="admin-shipments-app" data-archived="0">
  <div class="section-row">
    <div>
      <h2>Daftar Pengiriman Aktif</h2>
      <p class="card-sub" id="shipments-count-info">Memuat data pengiriman...</p>
    </div>
    <div class="page-actions">
      <a href="<?= Security::e(Router::url('/admin/shipments/create')) ?>" class="btn-pill btn-neon-lime btn-sm">+ Tambah Paket</a>
      <a href="<?= Security::e(Router::url('/admin/archives')) ?>" class="btn-pill btn-surface btn-sm">Arsip</a>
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
      <label for="filter-status">Status Lainnya</label>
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
