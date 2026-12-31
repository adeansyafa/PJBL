<?php
declare(strict_types=1);
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Log Aktivitas Sistem</h1>
    <p class="lead">Jejak audit seluruh aksi penting petugas di sistem Orders Express.</p>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:0;" id="admin-logs-app">
  <div class="section-row">
    <div>
      <h2>Riwayat Audit Trail</h2>
      <p class="card-sub" id="logs-count-info">Memuat log...</p>
    </div>
  </div>

  <form id="admin-logs-filter" class="filter-grid">
    <div class="field">
      <label for="logs-q">Cari Detail atau Nama Petugas</label>
      <input type="search" id="logs-q" name="q" placeholder="Contoh: OE-2026 atau Raka...">
    </div>
    <div class="field">
      <label for="logs-aksi">Jenis Aksi</label>
      <select id="logs-aksi" name="aksi">
        <option value="">Semua Aksi</option>
        <option value="CREATE_SHIPMENT">CREATE_SHIPMENT</option>
        <option value="EDIT_SHIPMENT">EDIT_SHIPMENT</option>
        <option value="ASSIGN_KURIR">ASSIGN_KURIR</option>
        <option value="UPDATE_STATUS">UPDATE_STATUS</option>
        <option value="ARCHIVE_SHIPMENT">ARCHIVE_SHIPMENT</option>
        <option value="CREATE_ZONE">CREATE_ZONE</option>
        <option value="UPDATE_ZONE">UPDATE_ZONE</option>
        <option value="CREATE_RATE">CREATE_RATE</option>
        <option value="UPDATE_RATE">UPDATE_RATE</option>
        <option value="LOGIN">LOGIN</option>
        <option value="LOGOUT">LOGOUT</option>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn-pill btn-neon-lime btn-sm">Filter</button>
      <button type="button" id="logs-reset-btn" class="btn-pill btn-surface btn-sm">Reset</button>
    </div>
  </form>

  <div tabindex="0" role="region" aria-labelledby="logs-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'Waktu';--label-2:'Petugas';--label-3:'Peran';--label-4:'Aksi';--label-5:'Detail';">
      <caption id="logs-table-caption">Audit Trail Aktivitas Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">Waktu</th>
          <th scope="col">Petugas</th>
          <th scope="col">Peran</th>
          <th scope="col">Aksi</th>
          <th scope="col">Detail</th>
        </tr>
      </thead>
      <tbody id="logs-tbody">
        <tr><td colspan="5" class="empty-cell">Memuat log aktivitas...</td></tr>
      </tbody>
    </table>
  </div>

  <nav id="logs-pagination" class="pagination-bar" aria-label="Paginasi Log Aktivitas"></nav>
</section>
