<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, array<string, mixed>> $addresses */
/** @var string $csrfToken */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Buku Alamat Tersimpan</h1>
    <p class="lead">Simpan alamat pengirim dan pelanggan tetap Anda agar dapat dipilih cepat saat membuat pengiriman baru.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/seller/shipments/create')) ?>" class="btn-pill btn-neon-lime">+ Buat Pengiriman</a>
  </div>
</section>

<section class="create-layout" id="seller-addresses-app">
  <article class="bento-card bento-dark stagger-item" style="--stagger:0;">
    <div class="section-row">
      <div>
        <h2>Daftar Alamat Tersimpan</h2>
        <p class="card-sub" id="seller-addresses-count"><?= count($addresses) ?> alamat tersimpan</p>
      </div>
    </div>

    <div class="pill-tabs" role="group" aria-label="Filter Tipe Buku Alamat">
      <button type="button" class="pill-tab is-active js-address-type-pill" data-tipe="" aria-pressed="true">Semua</button>
      <button type="button" class="pill-tab js-address-type-pill" data-tipe="penerima" aria-pressed="false">Penerima</button>
      <button type="button" class="pill-tab js-address-type-pill" data-tipe="pengirim" aria-pressed="false">Pengirim</button>
    </div>

    <div id="seller-address-list" class="address-book-grid" aria-live="polite">
      <?php if ($addresses === []): ?>
        <p class="hint">Belum ada alamat tersimpan. Tambahkan alamat baru melalui formulir di samping.</p>
      <?php else: ?>
        <?php foreach ($addresses as $idx => $addr): ?>
          <article class="address-card stagger-item" style="--stagger:<?= (int) $idx ?>;">
            <div class="address-card-head">
              <div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                <span class="action-pill"><?= $addr['tipe'] === 'pengirim' ? 'Pengirim' : 'Penerima' ?></span>
                <?php if (!empty($addr['is_default'])): ?>
                  <span class="pill-tag pill-lime">Utama</span>
                <?php endif; ?>
              </div>
              <button
                type="button"
                class="btn-pill btn-danger btn-sm js-delete-address"
                data-id="<?= (int) $addr['id'] ?>"
                data-label="<?= Security::e((string) $addr['label']) ?>"
              >Hapus</button>
            </div>
            <h3><?= Security::e((string) $addr['label']) ?></h3>
            <p class="address-contact">
              <strong><?= Security::e((string) $addr['nama_kontak']) ?></strong>
              · <span class="mono-text"><?= Security::e((string) $addr['telepon']) ?></span>
            </p>
            <p class="hint"><?= Security::e((string) $addr['alamat']) ?></p>
            <div class="address-card-foot">
              <span class="hint"><?= Security::e((string) ($addr['nama_zona'] ?? 'Zona belum diatur')) ?></span>
              <?php if ($addr['tipe'] === 'penerima'): ?>
                <a href="<?= Security::e(Router::url('/seller/shipments/create?address_id=' . (int) $addr['id'])) ?>" class="btn-pill btn-surface btn-sm">
                  Kirim ke Alamat Ini
                </a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </article>

  <aside class="bento-card bento-dark estimator-card stagger-item" style="--stagger:1;">
    <h2>Tambah Alamat Baru</h2>
    <p class="card-sub">Simpan kontak pengirim atau penerima untuk pengisian 1-klik.</p>

    <form id="seller-address-form" action="<?= Security::e(Router::url('/seller/addresses/store')) ?>" method="POST" class="stack-form" style="margin-top:1rem;" novalidate>
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">

      <div class="field">
        <label for="addr-label">Label Alamat <span aria-hidden="true">*</span></label>
        <input type="text" id="addr-label" name="label" required maxlength="60" placeholder="Contoh: Pelanggan Tetap - Budi" data-error="err-addr-label">
        <div id="err-addr-label" class="error-msg">Label alamat wajib diisi.</div>
      </div>

      <div class="field">
        <label for="addr-tipe">Tipe Alamat <span aria-hidden="true">*</span></label>
        <select id="addr-tipe" name="tipe" required>
          <option value="penerima">Penerima (Tujuan Paket)</option>
          <option value="pengirim">Pengirim (Gudang / Toko)</option>
        </select>
      </div>

      <div class="field">
        <label for="addr-nama">Nama Kontak / Toko <span aria-hidden="true">*</span></label>
        <input type="text" id="addr-nama" name="nama_kontak" required maxlength="100" data-error="err-addr-nama">
        <div id="err-addr-nama" class="error-msg">Nama kontak wajib diisi.</div>
      </div>

      <div class="field">
        <label for="addr-telp">Nomor Telepon <span aria-hidden="true">*</span></label>
        <input type="tel" id="addr-telp" name="telepon" required pattern="[0-9+\-\s]{8,25}" placeholder="081234567890" data-error="err-addr-telp">
        <div id="err-addr-telp" class="error-msg">Masukkan nomor telepon 8–25 karakter.</div>
      </div>

      <div class="field">
        <label for="addr-zone">Zona Wilayah</label>
        <select id="addr-zone" name="zone_id">
          <option value="">-- Pilih Zona (Opsional) --</option>
          <?php foreach ($zones as $z): ?>
            <option value="<?= (int) $z['id'] ?>"><?= Security::e((string) $z['nama_zona']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="addr-alamat">Alamat Lengkap <span aria-hidden="true">*</span></label>
        <textarea id="addr-alamat" name="alamat" rows="3" required maxlength="400" data-error="err-addr-alamat"></textarea>
        <div id="err-addr-alamat" class="error-msg">Alamat lengkap wajib diisi.</div>
      </div>

      <label class="cod-toggle-row" for="addr-default">
        <input type="checkbox" id="addr-default" name="is_default" value="1">
        <span>Jadikan alamat utama untuk tipe ini</span>
      </label>

      <button type="submit" id="btn-save-address" class="btn-pill btn-neon-lime btn-block">Simpan Alamat</button>
    </form>
  </aside>
</section>

<!-- Modal Konfirmasi Hapus Alamat -->
<dialog id="modal-delete-address" class="app-dialog app-dialog-sm" closedby="closerequest" aria-labelledby="modal-del-addr-title">
  <div class="dialog-header">
    <h1 id="modal-del-addr-title">Hapus Alamat Tersimpan</h1>
  </div>
  <div class="dialog-body">
    <p id="delete-address-confirm-text">Apakah Anda yakin ingin menghapus alamat ini dari Buku Alamat?</p>
    <form method="dialog" class="dialog-actions">
      <button type="submit" value="cancel" class="btn-pill btn-surface" autofocus>Batal</button>
      <button type="submit" value="confirm" id="btn-confirm-delete-address" class="btn-pill btn-danger">Ya, Hapus</button>
    </form>
  </div>
</dialog>
