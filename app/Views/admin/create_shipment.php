<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, array<string, mixed>> $rates */
/** @var array<int, string> $services */
/** @var array<int, array<string, mixed>> $couriers */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Buat Pengiriman Baru</h1>
    <p class="lead">Nomor resi acak (<code class="mono-text">OE-...</code>), ongkos kirim, estimasi tiba, dan log awal "Diterima Gudang" akan diterbitkan otomatis.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/admin/shipments')) ?>" class="btn-pill btn-surface">Kembali ke Pengiriman</a>
  </div>
</section>

<div id="create-shipment-result" class="alert alert-success" hidden role="status"></div>

<section class="create-layout">
  <article class="bento-card bento-dark stagger-item" style="--stagger:0;">
    <h2>Formulir Input Paket</h2>
    <form id="create-shipment-form" action="<?= Security::e(Router::url('/admin/shipments/store')) ?>" method="POST" class="stack-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">

      <fieldset class="form-fieldset">
        <legend>Informasi Barang &amp; Pengirim</legend>
        <div class="form-grid-2">
          <div class="field">
            <label for="nama_barang">Nama Barang <span aria-hidden="true">*</span></label>
            <input type="text" id="nama_barang" name="nama_barang" required maxlength="150" placeholder="Contoh: Monitor IPS 24 Inci" data-error="err-nama-barang">
            <div id="err-nama-barang" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama barang wajib diisi.</div>
          </div>

          <div class="field">
            <label for="pengirim_nama">Nama Pengirim <span aria-hidden="true">*</span></label>
            <input type="text" id="pengirim_nama" name="pengirim_nama" required maxlength="100" placeholder="Contoh: Toko Sentral" data-error="err-pengirim">
            <div id="err-pengirim" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama pengirim wajib diisi.</div>
          </div>
        </div>
      </fieldset>

      <fieldset class="form-fieldset">
        <legend>Data Penerima</legend>
        <div class="form-grid-2">
          <div class="field">
            <label for="penerima_nama">Nama Penerima <span aria-hidden="true">*</span></label>
            <input type="text" id="penerima_nama" name="penerima_nama" required maxlength="100" autocomplete="name" data-error="err-penerima">
            <div id="err-penerima" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama penerima wajib diisi.</div>
          </div>

          <div class="field">
            <label for="penerima_telp">Nomor HP Penerima <span aria-hidden="true">*</span></label>
            <input type="tel" id="penerima_telp" name="penerima_telp" required pattern="[0-9+\-\s]{8,20}" placeholder="081234567890" data-error="err-telp">
            <div id="err-telp" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Masukkan nomor telepon 8–20 karakter.</div>
          </div>
        </div>

        <div class="field">
          <label for="alamat_tujuan">Alamat Lengkap Tujuan <span aria-hidden="true">*</span></label>
          <textarea id="alamat_tujuan" name="alamat_tujuan" rows="3" required maxlength="400" autocomplete="street-address" data-error="err-alamat"></textarea>
          <div id="err-alamat" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Alamat tujuan wajib diisi.</div>
        </div>
      </fieldset>

      <fieldset class="form-fieldset">
        <legend>Zona, Layanan, Berat &amp; Penugasan</legend>
        <div class="form-grid-2">
          <div class="field">
            <label for="zone_id">Zona Tujuan <span aria-hidden="true">*</span></label>
            <select id="zone_id" name="zone_id" required data-error="err-zone">
              <option value="">-- Pilih Zona --</option>
              <?php foreach ($zones as $zone): ?>
                <option value="<?= (int) $zone['id'] ?>"><?= Security::e((string) $zone['nama_zona']) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="err-zone" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Pilih zona tujuan pengiriman.</div>
          </div>

          <div class="field">
            <label for="layanan">Jenis Layanan <span aria-hidden="true">*</span></label>
            <select id="layanan" name="layanan" required data-error="err-layanan">
              <option value="">-- Pilih Layanan --</option>
              <?php foreach ($services as $svc): ?>
                <option value="<?= Security::e($svc) ?>"><?= Security::e($svc) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="err-layanan" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Pilih jenis layanan pengiriman.</div>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field">
            <label for="berat">Berat Barang (kg) <span aria-hidden="true">*</span></label>
            <span id="berat-hint" class="hint">Pembulatan ke atas per 1 kg untuk perhitungan tarif.</span>
            <input type="number" id="berat" name="berat" required min="0.1" max="1000" step="0.1" value="1.0" aria-describedby="berat-hint" data-error="err-berat">
            <div id="err-berat" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Berat barang minimal 0.1 kg.</div>
          </div>

          <div class="field">
            <label for="kurir_id">Tugaskan Kurir (Opsional)</label>
            <select id="kurir_id" name="kurir_id">
              <option value="">Belum Ditugaskan</option>
              <?php foreach ($couriers as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= Security::e((string) $c['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </fieldset>

      <div class="dialog-actions">
        <button type="submit" id="btn-submit-create" class="btn-pill btn-neon-lime">Simpan &amp; Terbitkan Resi</button>
      </div>
    </form>
  </article>

  <aside class="bento-card bento-lime estimator-card stagger-item" style="--stagger:1;" aria-label="Ringkasan Estimasi Ongkir">
    <h2>Pratinjau Tarif &amp; Estimasi</h2>
    <p class="card-sub">Dihitung otomatis dari tabel tarif server Orders Express.</p>
    <dl class="meta-stack meta-stack-dark">
      <div>
        <dt>Berat Dihitung</dt>
        <dd id="est-weight" class="mono-text">- kg</dd>
      </div>
      <div>
        <dt>Tarif per Kg</dt>
        <dd id="est-rate" class="mono-text">Rp -</dd>
      </div>
      <div>
        <dt>Total Ongkos Kirim</dt>
        <dd id="est-total" class="mono-text estimator-total">Rp -</dd>
      </div>
      <div>
        <dt>Estimasi Tiba</dt>
        <dd id="est-eta" class="mono-text">-</dd>
      </div>
    </dl>
    <p id="est-note" class="estimator-note">Pilih zona, layanan, dan berat untuk melihat estimasi otomatis.</p>
  </aside>
</section>
