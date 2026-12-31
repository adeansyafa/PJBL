<?php
declare(strict_types=1);
?>
<!-- Modal Detail & Timeline Seller -->
<dialog id="modal-detail" class="app-dialog" closedby="any" aria-labelledby="modal-detail-title">
  <div class="dialog-header">
    <h1 id="modal-detail-title">Detail Pengiriman</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-detail" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div id="modal-detail-body" class="dialog-body">Memuat...</div>
</dialog>

<!-- Modal Cetak Label Resi Siap Cetak -->
<dialog id="modal-print-label" class="app-dialog" closedby="any" aria-labelledby="modal-print-label-title">
  <div class="dialog-header">
    <h1 id="modal-print-label-title">Pratinjau Label Resi Siap Cetak</h1>
    <button type="button" class="btn-pill btn-surface btn-sm js-close-dialog" data-dialog="modal-print-label" aria-label="Tutup dialog">Tutup</button>
  </div>
  <div class="dialog-body">
    <div id="print-label-preview"></div>
    <div class="dialog-actions">
      <button type="button" class="btn-pill btn-surface js-close-dialog" data-dialog="modal-print-label">Tutup</button>
      <button type="button" id="btn-trigger-print-label" class="btn-pill btn-neon-lime">Cetak Label Resi</button>
    </div>
  </div>
</dialog>
