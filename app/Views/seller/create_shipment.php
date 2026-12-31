<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, string> $services */
/** @var array<int, array<string, mixed>> $recipientAddresses */
/** @var array<int, array<string, mixed>> $senderAddresses */
/** @var int $preselectedAddressId */
/** @var array{id:int,nama:string,email:string,role:string}|null $currentUser */
/** @var string $csrfToken */

$defaultSender = null;
foreach ($senderAddresses as $sa) {
    if (!empty($sa['is_default'])) {
        $defaultSender = $sa;
        break;
    }
}
if ($defaultSender === null && $senderAddresses !== []) {
    $defaultSender = $senderAddresses[0];
}
$initialSenderName = $defaultSender !== null ? (string) $defaultSender['nama_kontak'] : (string) ($currentUser['nama'] ?? '');
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Buat Pengiriman Baru (Seller)</h1>
    <p class="lead">Pilih kontak dari Buku Alamat untuk pengisian otomatis, tentukan opsi COD jika diperlukan, dan cetak label resi instan.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/seller/addresses')) ?>" class="btn-pill btn-surface">Kelola Buku Alamat</a>
    <a href="<?= Security::e(Router::url('/seller/shipments')) ?>" class="btn-pill btn-surface">Riwayat &amp; Resi</a>
  </div>
</section>

<div id="seller-create-result" class="alert alert-success" hidden role="status"></div>

<section class="create-layout" id="seller-create-app">
  <article class="bento-card bento-dark stagger-item" style="--stagger:0;">
    <h2>Formulir Order Pengiriman</h2>
    <form id="seller-create-form" action="<?= Security::e(Router::url('/seller/shipments/store')) ?>" method="POST" class="stack-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">

      <fieldset class="form-fieldset">
        <legend>Informasi Barang &amp; Pengirim</legend>
        <?php if ($senderAddresses !== []): ?>
          <div class="field">
            <label for="pick-sender-address">Pilih Cepat Alamat Pengirim (Buku Alamat)</label>
            <select id="pick-sender-address">
              <option value="">-- Gunakan manual / pilih tersimpan --</option>
              <?php foreach ($senderAddresses as $sa): ?>
                <option
                  value="<?= (int) $sa['id'] ?>"
                  data-nama="<?= Security::e((string) $sa['nama_kontak']) ?>"
                  <?= ($defaultSender !== null && (int) $defaultSender['id'] === (int) $sa['id']) ? 'selected' : '' ?>
                >
                  <?= Security::e((string) $sa['label']) ?> — <?= Security::e((string) $sa['nama_kontak']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="form-grid-2">
          <div class="field">
            <label for="seller-nama-barang">Nama Barang <span aria-hidden="true">*</span></label>
            <input type="text" id="seller-nama-barang" name="nama_barang" required maxlength="150" placeholder="Contoh: Jaket Denim Lokal Ukuran L" data-error="err-seller-barang">
            <div id="err-seller-barang" class="error-msg">Nama barang wajib diisi.</div>
          </div>

          <div class="field">
            <label for="seller-pengirim-nama">Nama Toko / Pengirim <span aria-hidden="true">*</span></label>
            <input type="text" id="seller-pengirim-nama" name="pengirim_nama" required maxlength="100" value="<?= Security::e($initialSenderName) ?>" data-error="err-seller-pengirim">
            <div id="err-seller-pengirim" class="error-msg">Nama pengirim wajib diisi.</div>
          </div>
        </div>
      </fieldset>

      <fieldset class="form-fieldset">
        <legend>Data Penerima</legend>
        <?php if ($recipientAddresses !== []): ?>
          <div class="field">
            <label for="pick-recipient-address">Isi Cepat dari Buku Alamat Penerima</label>
            <select id="pick-recipient-address" data-preselect="<?= (int) $preselectedAddressId ?>">
              <option value="">-- Ketik manual atau pilih alamat tersimpan --</option>
              <?php foreach ($recipientAddresses as $ra): ?>
                <option
                  value="<?= (int) $ra['id'] ?>"
                  data-nama="<?= Security::e((string) $ra['nama_kontak']) ?>"
                  data-telp="<?= Security::e((string) $ra['telepon']) ?>"
                  data-alamat="<?= Security::e((string) $ra['alamat']) ?>"
                  data-zone="<?= (int) ($ra['zone_id'] ?? 0) ?>"
                  <?= ($preselectedAddressId > 0 && $preselectedAddressId === (int) $ra['id']) ? 'selected' : '' ?>
                >
                  <?= Security::e((string) $ra['label']) ?> — <?= Security::e((string) $ra['nama_kontak']) ?> (<?= Security::e((string) ($ra['nama_zona'] ?? 'Tanpa Zona')) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="form-grid-2">
          <div class="field">
            <label for="seller-penerima-nama">Nama Penerima <span aria-hidden="true">*</span></label>
            <input type="text" id="seller-penerima-nama" name="penerima_nama" required maxlength="100" data-error="err-seller-penerima">
            <div id="err-seller-penerima" class="error-msg">Nama penerima wajib diisi.</div>
          </div>

          <div class="field">
            <label for="seller-penerima-telp">Nomor HP Penerima <span aria-hidden="true">*</span></label>
            <input type="tel" id="seller-penerima-telp" name="penerima_telp" required pattern="[0-9+\-\s]{8,25}" placeholder="081234567890" data-error="err-seller-telp">
            <div id="err-seller-telp" class="error-msg">Masukkan nomor telepon valid (8–25 karakter).</div>
          </div>
        </div>

        <div class="field">
          <label for="seller-alamat-tujuan">Alamat Lengkap Tujuan <span aria-hidden="true">*</span></label>
          <textarea id="seller-alamat-tujuan" name="alamat_tujuan" rows="3" required maxlength="400" data-error="err-seller-alamat"></textarea>
          <div id="err-seller-alamat" class="error-msg">Alamat tujuan wajib diisi.</div>
        </div>
      </fieldset>

      <fieldset class="form-fieldset">
        <legend>Zona, Layanan, Berat &amp; Pembayaran COD</legend>
        <div class="form-grid-3">
          <div class="field">
            <label for="seller-zone-id">Zona Tujuan <span aria-hidden="true">*</span></label>
            <select id="seller-zone-id" name="zone_id" required data-error="err-seller-zone">
              <option value="">-- Pilih Zona --</option>
              <?php foreach ($zones as $zone): ?>
                <option value="<?= (int) $zone['id'] ?>"><?= Security::e((string) $zone['nama_zona']) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="err-seller-zone" class="error-msg">Pilih zona tujuan pengiriman.</div>
          </div>

          <div class="field">
            <label for="seller-layanan">Jenis Layanan <span aria-hidden="true">*</span></label>
            <select id="seller-layanan" name="layanan" required data-error="err-seller-layanan">
              <option value="">-- Pilih Layanan --</option>
              <?php foreach ($services as $svc): ?>
                <option value="<?= Security::e($svc) ?>"><?= Security::e($svc) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="err-seller-layanan" class="error-msg">Pilih jenis layanan pengiriman.</div>
          </div>

          <div class="field">
            <label for="seller-berat">Berat (kg) <span aria-hidden="true">*</span></label>
            <input type="number" id="seller-berat" name="berat" required min="0.1" max="1000" step="0.1" value="1.0" data-error="err-seller-berat">
            <div id="err-seller-berat" class="error-msg">Berat barang minimal 0.1 kg.</div>
          </div>
        </div>

        <label class="cod-toggle-row" for="seller-is-cod">
          <input type="checkbox" id="seller-is-cod" name="is_cod" value="1">
          <span>
            <strong>Aktifkan Pembayaran COD (Bayar di Tempat)</strong>
            <span class="hint">Kurir akan menagih nominal COD saat serah terima paket kepada penerima.</span>
          </span>
        </label>

        <div id="seller-cod-fields" class="proof-fieldset" hidden>
          <div class="field">
            <label for="seller-cod-nominal">Nominal Tagihan COD (Rp) <span aria-hidden="true">*</span></label>
            <span class="hint">Masukkan total yang harus ditagih kurir (Rp 1.000 – Rp 50.000.000).</span>
            <input type="number" id="seller-cod-nominal" name="cod_nominal" min="1000" max="50000000" step="500" class="mono-input" placeholder="150000" data-error="err-seller-cod">
            <div id="err-seller-cod" class="error-msg">Nominal COD wajib diisi minimal Rp 1.000.</div>
          </div>
        </div>
      </fieldset>

      <div class="dialog-actions">
        <button type="submit" id="btn-seller-create" class="btn-pill btn-neon-lime">Buat Order &amp; Terbitkan Resi</button>
      </div>
    </form>
  </article>

  <aside class="bento-card bento-lime estimator-card stagger-item" style="--stagger:1;" aria-label="Ringkasan Estimasi Ongkir">
    <h2>Pratinjau Ongkir Seller</h2>
    <p class="card-sub">Dihitung real-time dari tarif server Orders Express.</p>
    <dl class="meta-stack meta-stack-dark">
      <div>
        <dt>Berat Dihitung</dt>
        <dd id="seller-est-weight" class="mono-text">- kg</dd>
      </div>
      <div>
        <dt>Tarif per Kg</dt>
        <dd id="seller-est-rate" class="mono-text">Rp -</dd>
      </div>
      <div>
        <dt>Total Ongkos Kirim</dt>
        <dd id="seller-est-total" class="mono-text estimator-total">Rp -</dd>
      </div>
      <div>
        <dt>Estimasi Tiba</dt>
        <dd id="seller-est-eta" class="mono-text">-</dd>
      </div>
      <div>
        <dt>Metode Bayar</dt>
        <dd id="seller-est-cod" class="mono-text">Non-COD</dd>
      </div>
    </dl>
    <p id="seller-est-note" class="estimator-note">Pilih zona, layanan, dan berat untuk melihat estimasi otomatis.</p>
  </aside>
</section>

<?php require __DIR__ . '/partials/seller_modals.php'; ?>
