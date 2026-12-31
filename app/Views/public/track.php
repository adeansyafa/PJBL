<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $rates */
/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, string> $sampleResis */
/** @var string|null $dbError */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Lacak Paket Orders Express</h1>
    <p class="lead">Masukkan nomor resi untuk memantau posisi paket, estimasi tiba, dan riwayat perjalanan secara real-time.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="btn-pill btn-surface">Cek Ongkir</a>
    <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="btn-pill btn-surface">Drop Point</a>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <span class="alert-icon" aria-hidden="true">!</span>
    <div>
      <strong>Koneksi Database Belum Siap:</strong> <?= Security::e($dbError) ?>
      <div class="hint">Jalankan <code>supabase_setup.sql</code> melalui SQL Editor Supabase dan periksa konfigurasi database.</div>
    </div>
  </div>
<?php endif; ?>

<article class="bento-card bento-dark waybill-search-card stagger-item" style="--stagger:0;">
  <div class="card-head">
    <div>
      <h2>Cek Nomor Resi</h2>
      <p class="card-sub">Pelacakan cepat berbasis JSON API tanpa perlu login</p>
    </div>
    <span class="pill-tag pill-lime">Publik</span>
  </div>

  <form id="public-track-form" class="track-form" novalidate>
    <div class="field">
      <label for="track-resi-input">Nomor Resi Pengiriman <span aria-hidden="true">*</span></label>
      <span id="track-resi-hint" class="hint">Format: OE-YYYYMMDD-XXXX (contoh: OE-20261130-A7F9)</span>
      <div class="track-input-row">
        <input
          type="text"
          id="track-resi-input"
          name="resi"
          class="mono-input"
          required
          pattern="[A-Za-z0-9\-]{6,30}"
          autocorrect="off"
          autocapitalize="characters"
          spellcheck="false"
          enterkeyhint="search"
          aria-describedby="track-resi-hint"
          data-error="track-resi-error"
          placeholder="OE-20261130-A7F9"
        >
        <button type="submit" id="track-submit-btn" class="btn-pill btn-neon-lime">Lacak Paket</button>
      </div>
      <div id="track-resi-error" class="error-msg">
        <span role="img" aria-label="Kesalahan">!</span> Masukkan nomor resi yang valid minimal 6 karakter (huruf, angka, dan tanda hubung).
      </div>
    </div>
  </form>

  <?php if ($sampleResis !== []): ?>
    <div class="demo-resi-bar">
      <span class="demo-resi-label">Resi uji coba:</span>
      <div class="demo-resi-list">
        <?php foreach ($sampleResis as $resi): ?>
          <button type="button" class="chip-btn js-sample-resi" data-resi="<?= Security::e($resi) ?>">
            <?= Security::e($resi) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</article>

<section id="track-result-section" class="track-result-section" hidden aria-live="polite">
  <article class="bento-card bento-white spotlight-track-card">
    <div class="waybill-head">
      <div>
        <span class="spotlight-kicker">Hasil Pelacakan Resi</span>
        <h2 id="res-no-resi" class="spotlight-resi mono-text">-</h2>
      </div>
      <div id="res-status-badge"></div>
    </div>

    <div id="res-step-progress"></div>

    <dl class="waybill-meta-grid">
      <div class="meta-item">
        <dt>Nama Barang</dt>
        <dd id="res-nama-barang">-</dd>
      </div>
      <div class="meta-item">
        <dt>Penerima (Disamarkan)</dt>
        <dd id="res-penerima">-</dd>
      </div>
      <div class="meta-item">
        <dt>Zona &amp; Layanan</dt>
        <dd id="res-zona-layanan">-</dd>
      </div>
      <div class="meta-item">
        <dt>Estimasi Tiba</dt>
        <dd id="res-estimasi" class="mono-text">-</dd>
      </div>
    </dl>

    <p class="privacy-note">
      Demi perlindungan data pribadi, alamat lengkap, nomor telepon, dan foto bukti penerima hanya dapat diakses oleh petugas berwenang.
    </p>

    <h3>Timeline Pelacakan Kronologis</h3>
    <ol id="res-timeline" class="timeline-list timeline-on-white"></ol>
  </article>
</section>

<section id="track-feedback-section" class="track-feedback-section" hidden></section>

<section class="bento-card bento-dark stagger-item" style="--stagger:1;">
  <h2>Daftar Zona &amp; Tarif Layanan Orders Express</h2>
  <p class="card-sub">Tarif dihitung berdasarkan zona tujuan, jenis layanan, dan berat paket (pembulatan ke atas per 1 kg).</p>

  <div tabindex="0" role="region" aria-labelledby="public-rates-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'Zona Tujuan';--label-2:'Wilayah Cakupan';--label-3:'Layanan';--label-4:'Tarif / Kg';--label-5:'Estimasi';">
      <caption id="public-rates-caption">Referensi Zona Wilayah dan Tarif Pengiriman Orders Express</caption>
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
              <th scope="row">
                <div class="cell-with-icon">
                  <span class="left-icon-pill" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                  </span>
                  <span><?= Security::e((string) $rate['nama_zona']) ?></span>
                </div>
              </th>
              <td><?= Security::e((string) $rate['daftar_wilayah']) ?></td>
              <td><?= Security::e((string) $rate['layanan']) ?></td>
              <td class="mono-text">Rp <?= Security::e(number_format((float) $rate['tarif_per_kg'], 0, ',', '.')) ?></td>
              <td><?= Security::e((string) $rate['estimasi_hari']) ?> hari</td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
