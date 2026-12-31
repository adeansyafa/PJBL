<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, array<string, mixed>> $dropPoints */
/** @var array{total:int,open:int,closed:int} $dropPointCounts */
/** @var string|null $dbError */
/** @var bool $migrationPending */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Cari Agen &amp; Drop Point</h1>
    <p class="lead">Temukan agen penerimaan dan pengambilan paket Orders Express terdekat lengkap dengan jam operasional dan status Buka/Tutup.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/lacak')) ?>" class="btn-pill btn-surface">Lacak Paket</a>
    <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="btn-pill btn-surface">Cek Ongkir</a>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <span class="alert-icon" aria-hidden="true">!</span>
    <span><?= Security::e($dbError) ?></span>
  </div>
<?php endif; ?>

<?php if ($migrationPending): ?>
  <div class="alert alert-error" role="alert">
    <span class="alert-icon" aria-hidden="true">!</span>
    <span>Tabel <code>drop_points</code> belum tersedia. Jalankan skrip <code>database_migration_public_seller.sql</code> terlebih dahulu.</span>
  </div>
<?php endif; ?>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="public-droppoints-app">
  <div class="section-row">
    <div>
      <h2>Direktori Drop Point Lokal</h2>
      <p class="card-sub" id="dp-count-info">
        Menampilkan <?= count($dropPoints) ?> agen (<?= (int) ($dropPointCounts['open'] ?? 0) ?> sedang buka, <?= (int) ($dropPointCounts['closed'] ?? 0) ?> tutup)
      </p>
    </div>
    <span class="pill-tag pill-lime mono-text" id="dp-open-summary"><?= (int) ($dropPointCounts['open'] ?? 0) ?> Buka</span>
  </div>

  <div class="pill-tabs" role="group" aria-label="Filter Status Operasional Drop Point">
    <button type="button" class="pill-tab is-active js-dp-status-pill" data-status="all" aria-pressed="true">Semua</button>
    <button type="button" class="pill-tab js-dp-status-pill" data-status="open" aria-pressed="false">Sedang Buka</button>
    <button type="button" class="pill-tab js-dp-status-pill" data-status="closed" aria-pressed="false">Tutup</button>
  </div>

  <form id="public-droppoint-filter" class="filter-grid">
    <div class="field">
      <label for="dp-q">Cari Nama Agen / Kecamatan / Alamat</label>
      <input type="search" id="dp-q" name="q" placeholder="Contoh: Utara, Hub Pusat, Pelabuhan...">
    </div>
    <div class="field">
      <label for="dp-zone">Filter Zona Wilayah</label>
      <select id="dp-zone" name="zone_id">
        <option value="">Semua Zona</option>
        <?php foreach ($zones as $z): ?>
          <option value="<?= (int) $z['id'] ?>"><?= Security::e((string) $z['nama_zona']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Cari</button>
      <button type="button" id="dp-reset-btn" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div id="dp-grid" class="droppoint-grid" aria-live="polite">
    <?php if ($dropPoints === []): ?>
      <p class="hint">Belum ada data drop point yang tersedia.</p>
    <?php else: ?>
      <?php foreach ($dropPoints as $idx => $dp): ?>
        <article class="droppoint-card stagger-item" style="--stagger:<?= (int) $idx ?>;">
          <div class="droppoint-card-head">
            <span class="action-pill"><?= Security::e((string) $dp['kode_agen']) ?></span>
            <span class="status-badge <?= !empty($dp['is_open']) ? 'open-badge' : 'closed-badge' ?>">
              <span aria-hidden="true"><?= !empty($dp['is_open']) ? '●' : '○' ?></span>
              <span><?= Security::e((string) $dp['status_label']) ?></span>
            </span>
          </div>
          <h3><?= Security::e((string) $dp['nama_agen']) ?></h3>
          <p class="hint"><?= Security::e((string) $dp['nama_zona']) ?> · <?= Security::e((string) $dp['kota_kecamatan']) ?></p>
          <p class="droppoint-addr"><?= Security::e((string) $dp['alamat']) ?></p>
          <div class="droppoint-meta">
            <span><strong>Jam:</strong> <?= Security::e((string) $dp['jam_operasional']) ?> (<?= Security::e((string) $dp['hari_operasional']) ?>)</span>
            <span><strong>Layanan:</strong> <?= Security::e((string) $dp['layanan_tersedia']) ?></span>
            <span class="mono-text"><strong>Telp:</strong> <?= Security::e((string) $dp['telepon']) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
