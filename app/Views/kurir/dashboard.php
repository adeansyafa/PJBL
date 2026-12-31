<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, string> $statuses */
/** @var array{aktif:int,sedang_diantar:int,terkirim:int} $kurirStats */
/** @var array{id:int,nama:string,email:string,role:string}|null $currentUser */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Tugas Pengantaran — <?= Security::e($currentUser['nama'] ?? 'Kurir') ?></h1>
    <p class="lead">Menampilkan paket aktif yang ditugaskan khusus kepada Anda. Perbarui status bertahap dan unggah foto bukti terima.</p>
  </div>
  <div class="topbar-controls">
    <a href="<?= Security::e(Router::url('/kurir/history')) ?>" class="btn-pill btn-surface">Riwayat Antar</a>
  </div>
</section>

<section class="kpi-bento-row">
  <article class="bento-card bento-white stagger-item" style="--stagger:0;">
    <span class="kpi-kicker">Paket Tugas Aktif</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) $kurirStats['aktif'] ?>"><?= (int) $kurirStats['aktif'] ?></strong>
      <span class="pill-tag pill-dark">Sedang Diantar: <?= (int) $kurirStats['sedang_diantar'] ?></span>
    </div>
  </article>

  <article class="bento-card bento-lime stagger-item" style="--stagger:1;">
    <span class="kpi-kicker">Total Pengantaran Selesai</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= (int) $kurirStats['terkirim'] ?>"><?= (int) $kurirStats['terkirim'] ?></strong>
      <span class="pill-tag pill-outline-dark">Terkirim</span>
    </div>
  </article>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:2;" id="kurir-dashboard-app">
  <div class="section-row">
    <div>
      <h2>Paket Tugas Anda</h2>
      <p class="card-sub" id="kurir-count-info">Memuat tugas...</p>
    </div>
  </div>

  <div class="pill-tabs" role="group" aria-label="Filter Status Tugas Kurir">
    <button type="button" class="pill-tab is-active js-kurir-pill" data-status="" aria-pressed="true">Semua</button>
    <?php foreach (['Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Gagal Kirim', 'Terkirim'] as $st): ?>
      <button type="button" class="pill-tab js-kurir-pill" data-status="<?= Security::e($st) ?>" aria-pressed="false"><?= Security::e($st) ?></button>
    <?php endforeach; ?>
  </div>

  <form id="kurir-filter-form" class="filter-grid">
    <div class="field">
      <label for="kurir-q">Cari Resi / Penerima</label>
      <input type="search" id="kurir-q" name="q" placeholder="Nomor resi OE-... atau penerima">
    </div>
    <div class="field">
      <label for="kurir-status">Filter Status</label>
      <select id="kurir-status" name="status">
        <option value="">Semua Status Tugas</option>
        <?php foreach ($statuses as $st): ?>
          <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Filter</button>
      <button type="button" id="kurir-reset-btn" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="kurir-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'No. Resi';--label-2:'Barang &amp; Penerima';--label-3:'Alamat &amp; Telepon';--label-4:'Status Saat Ini';--label-5:'Aksi';">
      <caption id="kurir-table-caption">Daftar Paket Tugas Kurir Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">No. Resi</th>
          <th scope="col">Barang &amp; Penerima</th>
          <th scope="col">Alamat &amp; Telepon</th>
          <th scope="col">Status Saat Ini</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="kurir-tbody">
        <tr><td colspan="5" class="empty-cell">Memuat daftar tugas pengantaran...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="kurir-pagination" class="pagination-bar" aria-label="Paginasi Tugas Kurir"></nav>
</section>

<!-- Modal Detail Tugas Kurir -->
<dialog id="modal-detail" class="app-dialog" closedby="any" aria-labelledby="modal-detail-title">
  <div class="dialog-header">
    <h1 id="modal-detail-title">Detail Tugas Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-detail" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div id="modal-detail-body" class="dialog-body">Memuat...</div>
</dialog>

<!-- Modal Update Status Kurir -->
<dialog id="modal-kurir-status" class="app-dialog" closedby="any" aria-labelledby="modal-kurir-status-title">
  <div class="dialog-header">
    <h1 id="modal-kurir-status-title">Perbarui Status Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-kurir-status" aria-label="Tutup dialog">Tutup</button>
  </div>
  <form id="form-kurir-status" class="dialog-body stack-form" enctype="multipart/form-data" novalidate>
    <input type="hidden" id="kurir-shipment-id" name="id">
    <p class="hint" id="kurir-resi-info"></p>

    <div class="field">
      <label for="kurir-next-status">Status Berikutnya <span aria-hidden="true">*</span></label>
      <select id="kurir-next-status" name="status" required data-error="kurir-status-error"></select>
      <div id="kurir-status-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Pilih status berikutnya.</div>
    </div>

    <div class="field">
      <label for="kurir-lokasi">Lokasi Terkini <span aria-hidden="true">*</span></label>
      <input type="text" id="kurir-lokasi" name="lokasi" required maxlength="120" placeholder="Contoh: Kecamatan Utara" data-error="kurir-lokasi-error">
      <div id="kurir-lokasi-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Lokasi pengantaran wajib diisi.</div>
    </div>

    <div class="field">
      <label for="kurir-catatan">Catatan Pengantaran <span id="kurir-catatan-req" hidden aria-hidden="true">*</span></label>
      <span id="kurir-catatan-hint" class="hint">Wajib diisi apabila menandai Gagal Kirim.</span>
      <textarea id="kurir-catatan" name="catatan" rows="2" maxlength="300" aria-describedby="kurir-catatan-hint" data-error="kurir-catatan-error"></textarea>
      <div id="kurir-catatan-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Alasan gagal kirim wajib diisi.</div>
    </div>

    <div id="kurir-proof-fields" class="proof-fieldset" hidden>
      <div class="field">
        <label for="kurir-nama-penerima">Nama Penerima Paket <span aria-hidden="true">*</span></label>
        <input type="text" id="kurir-nama-penerima" name="nama_penerima" maxlength="100" data-error="kurir-penerima-error">
        <div id="kurir-penerima-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama penerima paket wajib diisi.</div>
      </div>

      <div class="field">
        <label for="kurir-foto-bukti">Foto Bukti Terima (JPG/PNG, maks. 2 MB) <span aria-hidden="true">*</span></label>
        <input type="file" id="kurir-foto-bukti" name="foto_bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-error="kurir-foto-error">
        <div id="kurir-foto-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Foto bukti terima wajib diunggah (JPG/PNG maks. 2 MB).</div>
        <img id="kurir-foto-preview" class="proof-preview" src="" alt="Pratinjau foto bukti serah terima paket" hidden>
      </div>
    </div>

    <div class="dialog-actions">
      <button type="button" class="btn-pill btn-surface js-close-dialog" data-dialog="modal-kurir-status">Batal</button>
      <button type="submit" id="btn-kurir-save-status" class="btn-pill btn-neon-lime">Simpan Pembaruan</button>
    </div>
  </form>
</dialog>
