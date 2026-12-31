<?php
declare(strict_types=1);

use App\Core\Security;

/** @var array<int, array<string, mixed>> $couriers */
?>
<!-- Modal Detail & Timeline -->
<dialog id="modal-detail" class="app-dialog" closedby="any" aria-labelledby="modal-detail-title">
  <div class="dialog-header">
    <h1 id="modal-detail-title">Detail Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-detail" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div id="modal-detail-body" class="dialog-body">Memuat...</div>
</dialog>

<!-- Modal Edit Penerima -->
<dialog id="modal-edit" class="app-dialog" closedby="any" aria-labelledby="modal-edit-title">
  <div class="dialog-header">
    <h1 id="modal-edit-title">Koreksi Data Penerima</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-edit" aria-label="Tutup dialog">Tutup</button>
  </div>
  <form id="form-edit-shipment" class="dialog-body stack-form" novalidate>
    <input type="hidden" id="edit-shipment-id" name="id">
    <p class="hint" id="edit-resi-info"></p>

    <div class="field">
      <label for="edit-penerima-nama">Nama Penerima <span aria-hidden="true">*</span></label>
      <input type="text" id="edit-penerima-nama" name="penerima_nama" required maxlength="100" data-error="edit-nama-error">
      <div id="edit-nama-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama penerima wajib diisi.</div>
    </div>

    <div class="field">
      <label for="edit-penerima-telp">Nomor HP Penerima <span aria-hidden="true">*</span></label>
      <input type="tel" id="edit-penerima-telp" name="penerima_telp" required pattern="[0-9+\-\s]{8,20}" data-error="edit-telp-error">
      <div id="edit-telp-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Masukkan nomor telepon valid (8–20 digit).</div>
    </div>

    <div class="field">
      <label for="edit-alamat-tujuan">Alamat Tujuan <span aria-hidden="true">*</span></label>
      <textarea id="edit-alamat-tujuan" name="alamat_tujuan" rows="3" required maxlength="400" data-error="edit-alamat-error"></textarea>
      <div id="edit-alamat-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Alamat tujuan wajib diisi.</div>
    </div>

    <div class="dialog-actions">
      <button type="button" class="btn-pill btn-surface js-close-dialog" data-dialog="modal-edit">Batal</button>
      <button type="submit" id="btn-save-edit" class="btn-pill btn-neon-lime">Simpan Perubahan</button>
    </div>
  </form>
</dialog>

<!-- Modal Tugaskan Kurir -->
<dialog id="modal-assign" class="app-dialog" closedby="any" aria-labelledby="modal-assign-title">
  <div class="dialog-header">
    <h1 id="modal-assign-title">Tugaskan Kurir Pengantar</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-assign" aria-label="Tutup dialog">Tutup</button>
  </div>
  <form id="form-assign-kurir" class="dialog-body stack-form" novalidate>
    <input type="hidden" id="assign-shipment-id" name="id">
    <p class="hint" id="assign-resi-info"></p>

    <div class="field">
      <label for="assign-kurir-id">Pilih Kurir <span aria-hidden="true">*</span></label>
      <select id="assign-kurir-id" name="kurir_id" required data-error="assign-kurir-error">
        <option value="">-- Pilih Kurir --</option>
        <?php foreach ($couriers as $c): ?>
          <option value="<?= (int) $c['id'] ?>"><?= Security::e((string) $c['nama']) ?> (<?= Security::e((string) $c['email']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <div id="assign-kurir-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Pilih salah satu kurir.</div>
    </div>

    <div class="dialog-actions">
      <button type="button" class="btn-pill btn-surface js-close-dialog" data-dialog="modal-assign">Batal</button>
      <button type="submit" id="btn-save-assign" class="btn-pill btn-neon-lime">Tugaskan Kurir</button>
    </div>
  </form>
</dialog>

<!-- Modal Update Status (Admin) -->
<dialog id="modal-status" class="app-dialog" closedby="any" aria-labelledby="modal-status-title">
  <div class="dialog-header">
    <h1 id="modal-status-title">Perbarui Status Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-status" aria-label="Tutup dialog">Tutup</button>
  </div>
  <form id="form-update-status" class="dialog-body stack-form" enctype="multipart/form-data" novalidate>
    <input type="hidden" id="status-shipment-id" name="id">
    <p class="hint" id="status-resi-info"></p>

    <div class="field">
      <label for="status-next">Status Berikutnya <span aria-hidden="true">*</span></label>
      <select id="status-next" name="status" required data-error="status-next-error"></select>
      <div id="status-next-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Pilih status tujuan yang sah.</div>
    </div>

    <div class="field">
      <label for="status-lokasi">Lokasi Saat Ini <span aria-hidden="true">*</span></label>
      <input type="text" id="status-lokasi" name="lokasi" required maxlength="120" placeholder="Contoh: Gudang Sortir Pusat" data-error="status-lokasi-error">
      <div id="status-lokasi-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Lokasi pembaruan wajib diisi.</div>
    </div>

    <div class="field">
      <label for="status-catatan">Catatan / Alasan <span id="status-catatan-req" hidden aria-hidden="true">*</span></label>
      <span id="status-catatan-hint" class="hint">Wajib diisi apabila memilih status Gagal Kirim.</span>
      <textarea id="status-catatan" name="catatan" rows="2" maxlength="300" aria-describedby="status-catatan-hint" data-error="status-catatan-error"></textarea>
      <div id="status-catatan-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Alasan wajib diisi untuk status Gagal Kirim.</div>
    </div>

    <div id="status-proof-fields" class="proof-fieldset" hidden>
      <div class="field">
        <label for="status-nama-penerima">Nama Penerima Aktual <span aria-hidden="true">*</span></label>
        <input type="text" id="status-nama-penerima" name="nama_penerima" maxlength="100" data-error="status-penerima-error">
        <div id="status-penerima-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Nama penerima aktual wajib diisi untuk status Terkirim.</div>
      </div>

      <div class="field">
        <label for="status-foto-bukti">Foto Bukti Terima (JPG/PNG, maks. 2 MB) <span aria-hidden="true">*</span></label>
        <input type="file" id="status-foto-bukti" name="foto_bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-error="status-foto-error">
        <div id="status-foto-error" class="error-msg"><span role="img" aria-label="Kesalahan">!</span> Unggah foto JPG/PNG maksimal 2 MB.</div>
      </div>
    </div>

    <div class="dialog-actions">
      <button type="button" class="btn-pill btn-surface js-close-dialog" data-dialog="modal-status">Batal</button>
      <button type="submit" id="btn-save-status" class="btn-pill btn-neon-lime">Simpan Status</button>
    </div>
  </form>
</dialog>

<!-- Modal Konfirmasi Arsip (Soft Delete) -->
<dialog id="modal-archive" class="app-dialog app-dialog-sm" closedby="closerequest" aria-labelledby="modal-archive-title">
  <div class="dialog-header">
    <h1 id="modal-archive-title">Konfirmasi Pengarsipan Paket</h1>
  </div>
  <div class="dialog-body">
    <p id="archive-confirm-text">Apakah Anda yakin ingin memindahkan paket ini ke arsip?</p>
    <p class="hint">Paket yang diarsipkan tidak tampil di daftar aktif, namun tetap tersimpan pada halaman Arsip dan terhitung di laporan.</p>
    <form method="dialog" class="dialog-actions">
      <button type="submit" value="cancel" class="btn-pill btn-surface" autofocus>Batal</button>
      <button type="submit" value="confirm" id="btn-confirm-archive" class="btn-pill btn-danger">Ya, Arsipkan</button>
    </form>
  </div>
</dialog>
