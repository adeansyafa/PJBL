<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $rates */
/** @var array<int, array<string, mixed>> $zones */
/** @var string|null $dbError */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Cek Tarif Ongkos Kirim</h1>
    <p class="lead">Hitung estimasi biaya kirim dan durasi tiba berdasarkan zona asal, zona tujuan, serta berat paket Anda.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/lacak')) ?>" class="btn-pill btn-surface">Lacak Paket</a>
    <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="btn-pill btn-surface">Cari Drop Point</a>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <span class="alert-icon" aria-hidden="true">!</span>
    <span><?= Security::e($dbError) ?></span>
  </div>
<?php endif; ?>

<article class="bento-card bento-dark stagger-item" style="--stagger:0;">
  <div class="card-head">
    <div>
      <h2>Kalkulator Ongkir Orders Express</h2>
      <p class="card-sub">Perhitungan otomatis langsung dari tabel tarif resmi Orders Express</p>
    </div>
    <span class="pill-tag pill-lime">Semua Layanan</span>
  </div>

  <form id="public-rate-form" class="stack-form" novalidate>
    <div class="form-grid-3">
      <div class="field">
        <label for="rate-origin-zone">Zona Asal</label>
        <select id="rate-origin-zone" name="origin_zone_id">
          <?php foreach ($zones as $zone): ?>
            <option value="<?= (int) $zone['id'] ?>"><?= Security::e((string) $zone['nama_zona']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="rate-dest-zone">Zona Tujuan <span aria-hidden="true">*</span></label>
        <select id="rate-dest-zone" name="destination_zone_id" required data-error="rate-dest-error">
          <option value="">-- Pilih Zona Tujuan --</option>
          <?php foreach ($zones as $zone): ?>
            <option value="<?= (int) $zone['id'] ?>"><?= Security::e((string) $zone['nama_zona']) ?></option>
          <?php endforeach; ?>
        </select>
        <div id="rate-dest-error" class="error-msg">Pilih zona tujuan pengiriman.</div>
      </div>

      <div class="field">
        <label for="rate-weight">Berat Paket (kg) <span aria-hidden="true">*</span></label>
        <input type="number" id="rate-weight" name="berat" required min="0.1" max="1000" step="0.1" value="1.0" data-error="rate-weight-error">
        <div id="rate-weight-error" class="error-msg">Masukkan berat antara 0.1 hingga 1000 kg.</div>
      </div>
    </div>

    <div class="dialog-actions" style="justify-content: flex-start;">
      <button type="submit" id="rate-submit-btn" class="btn-pill btn-neon-lime">Cek Tarif Sekarang</button>
    </div>
  </form>
</article>

<section id="rate-results-section" class="rate-results-section" hidden aria-live="polite"></section>

<section class="bento-card bento-dark stagger-item" style="--stagger:1;">
  <h2>Referensi Zona &amp; Tarif Layanan</h2>
  <p class="card-sub">Pembulatan berat dilakukan ke atas per 1 kg (minimal 1 kg per resi).</p>

  <div tabindex="0" role="region" aria-labelledby="rates-ref-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'Zona Tujuan';--label-2:'Wilayah Cakupan';--label-3:'Layanan';--label-4:'Tarif / Kg';--label-5:'Estimasi';">
      <caption id="rates-ref-caption">Referensi Tarif Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">Zona Tujuan</th>
          <th scope="col">Wilayah Cakupan</th>
          <th scope="col">Layanan</th>
          <th scope="col">Tarif / Kg</th>
          <th scope="col">Estimasi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rates === []): ?>
          <tr>
            <td colspan="5" class="empty-cell">Data tarif belum tersedia.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rates as $rate): ?>
            <tr>
              <th scope="row"><?= Security::e((string) $rate['nama_zona']) ?></th>
              <td><?= Security::e((string) $rate['daftar_wilayah']) ?></td>
              <td><span class="action-pill"><?= Security::e((string) $rate['layanan']) ?></span></td>
              <td class="mono-text">Rp <?= Security::e(number_format((float) $rate['tarif_per_kg'], 0, ',', '.')) ?></td>
              <td><?= Security::e((string) $rate['estimasi_hari']) ?> hari</td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
