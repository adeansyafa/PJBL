<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $rates */
/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, string> $sampleResis */
/** @var array<int, array<string, mixed>> $dropPoints */
/** @var array{total:int,open:int,closed:int} $dropPointCounts */
/** @var string|null $dbError */
/** @var bool $migrationPending */
?>
<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <span class="alert-icon" aria-hidden="true">!</span>
    <div>
      <strong>Koneksi Database Belum Siap:</strong> <?= Security::e($dbError) ?>
      <div class="hint">Jalankan <code>supabase_setup.sql</code> melalui SQL Editor Supabase dan periksa koneksi PHP.</div>
    </div>
  </div>
<?php endif; ?>

<section class="public-hero-grid" aria-label="Beranda Orders Express">
  <div class="hero-copy-col stagger-item" style="--stagger:0;">
    <span class="pill-tag pill-lime">Logistik Lokal Cepat &amp; Transparan</span>
    <h1 id="main-content" tabindex="-1" class="hero-title">
      Kirim Paket Lokal Lebih Cepat, Lacak Real-Time Setiap Langkah.
    </h1>
    <p class="lead hero-lead">
      Orders Express menghubungkan pengirim, seller toko online, agen drop point, dan kurir lokal dalam satu sistem pelacakan yang akurat, mendukung layanan Reguler, Ekspres, hingga COD.
    </p>

    <div class="hero-cta-row">
      <a href="<?= Security::e(Router::url('/lacak')) ?>" class="btn-pill btn-neon-lime">Lacak Paket Sekarang</a>
      <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="btn-pill btn-surface">Cek Tarif Ongkir</a>
      <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="btn-pill btn-surface">Cari Drop Point</a>
    </div>

    <div class="hero-stats-strip">
      <div class="hero-stat-pill">
        <strong class="mono-text"><?= count($zones) ?> Zona</strong>
        <span>Cakupan Wilayah Lokal</span>
      </div>
      <div class="hero-stat-pill">
        <strong class="mono-text"><?= count($rates) ?> Tarif</strong>
        <span>Reguler &amp; Ekspres</span>
      </div>
      <div class="hero-stat-pill">
        <strong class="mono-text"><?= (int) ($dropPointCounts['open'] ?? 0) ?>/<?= (int) ($dropPointCounts['total'] ?? 0) ?> Buka</strong>
        <span>Agen Drop Point Aktif</span>
      </div>
    </div>
  </div>

  <article class="bento-card bento-dark hero-widget-card stagger-item" style="--stagger:1;" id="hero-interactive-widget">
    <div class="card-head">
      <div>
        <h2>Widget Cepat Publik</h2>
        <p class="card-sub">Lacak resi atau hitung estimasi ongkir langsung dari beranda</p>
      </div>
      <span class="pill-tag pill-subtle">Live API</span>
    </div>

    <div class="pill-tabs js-hero-tabs" role="tablist" aria-label="Pilih Layanan Cepat">
      <button type="button" role="tab" id="hero-tab-track" class="pill-tab is-active js-hero-tab" data-panel="hero-panel-track" aria-selected="true" aria-controls="hero-panel-track">Lacak Paket</button>
      <button type="button" role="tab" id="hero-tab-rates" class="pill-tab js-hero-tab" data-panel="hero-panel-rates" aria-selected="false" aria-controls="hero-panel-rates">Cek Ongkir</button>
    </div>

    <div id="hero-panel-track" class="hero-widget-panel" role="tabpanel" aria-labelledby="hero-tab-track">
      <form id="public-track-form" class="track-form" novalidate>
        <div class="field">
          <label for="track-resi-input">Nomor Resi Pengiriman <span aria-hidden="true">*</span></label>
          <span id="track-resi-hint" class="hint">Contoh: OE-20261130-A7F9 atau OE-20261130-SL01</span>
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
            <button type="submit" id="track-submit-btn" class="btn-pill btn-neon-lime">Lacak</button>
          </div>
          <div id="track-resi-error" class="error-msg">
            <span role="img" aria-label="Kesalahan">!</span> Masukkan nomor resi yang valid minimal 6 karakter.
          </div>
        </div>
      </form>

      <?php if ($sampleResis !== []): ?>
        <div class="demo-resi-bar">
          <span class="demo-resi-label">Resi contoh:</span>
          <div class="demo-resi-list">
            <?php foreach ($sampleResis as $resi): ?>
              <button type="button" class="chip-btn js-sample-resi" data-resi="<?= Security::e($resi) ?>">
                <?= Security::e($resi) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div id="hero-panel-rates" class="hero-widget-panel" role="tabpanel" aria-labelledby="hero-tab-rates" hidden>
      <form id="public-rate-form" class="stack-form" novalidate>
        <div class="form-grid-2">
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
              <option value="">-- Pilih Tujuan --</option>
              <?php foreach ($zones as $zone): ?>
                <option value="<?= (int) $zone['id'] ?>"><?= Security::e((string) $zone['nama_zona']) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="rate-dest-error" class="error-msg">Pilih zona tujuan pengiriman.</div>
          </div>
        </div>

        <div class="field">
          <label for="rate-weight">Berat Paket (kg) <span aria-hidden="true">*</span></label>
          <span class="hint">Pembulatan ke atas per 1 kg (minimal 1 kg).</span>
          <div class="track-input-row">
            <input type="number" id="rate-weight" name="berat" required min="0.1" max="1000" step="0.1" value="1.5" data-error="rate-weight-error">
            <button type="submit" id="rate-submit-btn" class="btn-pill btn-neon-lime">Hitung Ongkir</button>
          </div>
          <div id="rate-weight-error" class="error-msg">Masukkan berat antara 0.1 hingga 1000 kg.</div>
        </div>
      </form>
    </div>
  </article>
</section>

<!-- Hasil Lacak Paket (muncul otomatis saat user melacak dari widget beranda) -->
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

<!-- Hasil Cek Ongkir (muncul saat menghitung ongkir dari widget beranda) -->
<section id="rate-results-section" class="rate-results-section" hidden aria-live="polite"></section>

<!-- 3 Kartu Keunggulan Bento -->
<section class="feature-bento-grid" aria-label="Keunggulan Layanan Orders Express">
  <article class="bento-card bento-white stagger-item" style="--stagger:2;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
      </span>
      <a href="<?= Security::e(Router::url('/lacak')) ?>" class="arrow-circle arrow-dark" aria-label="Buka halaman Lacak Paket">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <h2>Pelacakan Kronologis Akurat</h2>
    <p class="card-sub">Setiap perpindahan paket dari gudang sortir, kurir pengantar, hingga foto serah terima tercatat rapi dengan timestamp real-time.</p>
  </article>

  <article class="bento-card bento-lime stagger-item" style="--stagger:3;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"></path><circle cx="7" cy="7" r="1.5"></circle></svg>
      </span>
      <a href="<?= Security::e(Router::url('/cek-ongkir')) ?>" class="arrow-circle arrow-dark" aria-label="Buka halaman Cek Ongkir">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <h2>Tarif Transparan &amp; COD</h2>
    <p class="card-sub">Bandingkan layanan Reguler dan Ekspres per zona sebelum mengirim. Mendukung pembayaran di tempat (COD) bagi Seller.</p>
  </article>

  <article class="bento-card bento-dark stagger-item" style="--stagger:4;">
    <div class="card-top-row">
      <span class="card-icon-badge card-icon-dark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"></path><circle cx="12" cy="11" r="2"></circle></svg>
      </span>
      <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="arrow-circle arrow-dark" style="background: var(--bg-elevated); color: var(--text-primary);" aria-label="Buka halaman Drop Point">
        <span class="arrow-glyph" aria-hidden="true">↗</span>
      </a>
    </div>
    <h2>Jaringan Agen Drop Point</h2>
    <p class="card-sub">Temukan titik serah paket terdekat lengkap dengan jam operasional harian, dukungan layanan, dan status Buka/Tutup terkini.</p>
  </article>
</section>

<!-- Preview Drop Point Terdekat -->
<section class="bento-card bento-dark stagger-item" style="--stagger:5;">
  <div class="section-row">
    <div>
      <h2>Agen &amp; Drop Point Populer</h2>
      <p class="card-sub">Antar paket Anda langsung ke agen terdekat atau cek jam operasional sebelum berkunjung.</p>
    </div>
    <a href="<?= Security::e(Router::url('/drop-point')) ?>" class="btn-pill btn-surface btn-sm">
      <span>Lihat Semua Drop Point</span>
      <span class="arrow-glyph" aria-hidden="true">↗</span>
    </a>
  </div>

  <?php if ($migrationPending): ?>
    <div class="alert alert-error" role="status">
      <span class="alert-icon" aria-hidden="true">!</span>
      <span>Tabel <code>drop_points</code> belum diimpor. Jalankan <code>database_migration_public_seller.sql</code> untuk menampilkan daftar agen.</span>
    </div>
  <?php elseif ($dropPoints === []): ?>
    <p class="hint">Belum ada data drop point yang tersedia.</p>
  <?php else: ?>
    <div class="droppoint-grid">
      <?php foreach ($dropPoints as $dp): ?>
        <article class="droppoint-card">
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
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- CTA Banner Member / Seller -->
<section class="bento-card bento-white stagger-item" style="--stagger:6;">
  <div class="section-row" style="align-items: center; margin-bottom: 0;">
    <div>
      <span class="pill-tag pill-dark">Khusus UMKM &amp; Toko Online</span>
      <h2 style="margin-top: 0.65rem;">Kelola Pengiriman Toko di Dashboard Member / Seller</h2>
      <p class="card-sub" style="color: var(--ink-dark-muted);">
        Buat order &amp; terbitkan resi otomatis, simpan buku alamat pelanggan tetap, cetak label resi siap tempel, dan pantau rekap paket COD dalam satu tempat.
      </p>
    </div>
    <div class="page-actions">
      <?php if (Auth::check()): ?>
        <a href="<?= Security::e(Router::url(Auth::homePathForRole(Auth::role()))) ?>" class="btn-pill btn-dark">Buka Dashboard Saya</a>
      <?php else: ?>
        <a href="<?= Security::e(Router::url('/login')) ?>" class="btn-pill btn-dark">Masuk Portal Seller</a>
      <?php endif; ?>
    </div>
  </div>
</section>
