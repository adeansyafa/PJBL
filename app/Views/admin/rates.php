<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var array<int, array<string, mixed>> $zones */
/** @var array<int, array<string, mixed>> $rates */
/** @var string $csrfToken */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Pengaturan Zona &amp; Tarif Ongkir</h1>
    <p class="lead">Kelola cakupan wilayah per zona, tarif per kilogram, serta estimasi hari pengiriman.</p>
  </div>
</section>

<div class="rates-layout">
  <article class="bento-card bento-dark stagger-item" style="--stagger:0;">
    <h2>Tambah Zona Baru</h2>
    <form action="<?= Security::e(Router::url('/admin/zones/store')) ?>" method="POST" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
      <div class="field">
        <label for="new-nama-zona">Nama Zona <span aria-hidden="true">*</span></label>
        <input type="text" id="new-nama-zona" name="nama_zona" required placeholder="Contoh: Zona D - Kepulauan">
      </div>
      <div class="field">
        <label for="new-daftar-wilayah">Daftar Wilayah <span aria-hidden="true">*</span></label>
        <textarea id="new-daftar-wilayah" name="daftar_wilayah" rows="2" required placeholder="Pisahkan wilayah dengan koma"></textarea>
      </div>
      <button type="submit" class="btn-pill btn-neon-lime">Simpan Zona</button>
    </form>
  </article>

  <article class="bento-card bento-dark stagger-item" style="--stagger:1;">
    <h2>Tambah Tarif Layanan</h2>
    <form action="<?= Security::e(Router::url('/admin/rates/store')) ?>" method="POST" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
      <div class="field">
        <label for="new-rate-zone">Zona Tujuan <span aria-hidden="true">*</span></label>
        <select id="new-rate-zone" name="zone_id" required>
          <option value="">-- Pilih Zona --</option>
          <?php foreach ($zones as $z): ?>
            <option value="<?= (int) $z['id'] ?>"><?= Security::e((string) $z['nama_zona']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid-3">
        <div class="field">
          <label for="new-rate-layanan">Layanan <span aria-hidden="true">*</span></label>
          <input type="text" id="new-rate-layanan" name="layanan" required placeholder="Reguler / Ekspres">
        </div>
        <div class="field">
          <label for="new-rate-tarif">Tarif / Kg (Rp) <span aria-hidden="true">*</span></label>
          <input type="number" id="new-rate-tarif" name="tarif_per_kg" required min="1000" step="500">
        </div>
        <div class="field">
          <label for="new-rate-estimasi">Estimasi (Hari) <span aria-hidden="true">*</span></label>
          <input type="number" id="new-rate-estimasi" name="estimasi_hari" required min="1" max="30">
        </div>
      </div>
      <button type="submit" class="btn-pill btn-neon-lime">Tambah Tarif</button>
    </form>
  </article>
</div>

<section class="bento-card bento-dark stagger-item" style="--stagger:2;">
  <h2>Daftar Zona Wilayah</h2>
  <div tabindex="0" role="region" aria-labelledby="zones-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'ID';--label-2:'Nama Zona';--label-3:'Cakupan Wilayah';--label-4:'Aksi';">
      <caption id="zones-table-caption">Daftar Zona Wilayah Pengiriman Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">ID</th>
          <th scope="col">Nama Zona</th>
          <th scope="col">Cakupan Wilayah</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($zones as $z): ?>
          <tr>
            <th scope="row" class="mono-text">#<?= (int) $z['id'] ?></th>
            <td>
              <form action="<?= Security::e(Router::url('/admin/zones/update')) ?>" method="POST" class="inline-edit-form" id="zone-form-<?= (int) $z['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $z['id'] ?>">
                <label for="zona-nama-<?= (int) $z['id'] ?>" class="visually-hidden">Nama Zona <?= (int) $z['id'] ?></label>
                <input type="text" id="zona-nama-<?= (int) $z['id'] ?>" name="nama_zona" value="<?= Security::e((string) $z['nama_zona']) ?>" required>
              </form>
            </td>
            <td>
              <label for="zona-wilayah-<?= (int) $z['id'] ?>" class="visually-hidden">Wilayah Zona <?= (int) $z['id'] ?></label>
              <input type="text" id="zona-wilayah-<?= (int) $z['id'] ?>" name="daftar_wilayah" form="zone-form-<?= (int) $z['id'] ?>" value="<?= Security::e((string) $z['daftar_wilayah']) ?>" required>
            </td>
            <td>
              <button type="submit" form="zone-form-<?= (int) $z['id'] ?>" class="btn-pill btn-surface btn-sm">Perbarui</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:3;">
  <h2>Daftar Tarif Ongkos Kirim</h2>
  <div tabindex="0" role="region" aria-labelledby="rates-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'Zona';--label-2:'Layanan';--label-3:'Tarif / Kg (Rp)';--label-4:'Estimasi (Hari)';--label-5:'Aksi';">
      <caption id="rates-table-caption">Daftar Tarif per Zona dan Layanan Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">Zona</th>
          <th scope="col">Layanan</th>
          <th scope="col">Tarif / Kg (Rp)</th>
          <th scope="col">Estimasi (Hari)</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rates as $r): ?>
          <tr>
            <th scope="row"><?= Security::e((string) $r['nama_zona']) ?></th>
            <td><?= Security::e((string) $r['layanan']) ?></td>
            <td>
              <form action="<?= Security::e(Router::url('/admin/rates/update')) ?>" method="POST" id="rate-form-<?= (int) $r['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <label for="rate-tarif-<?= (int) $r['id'] ?>" class="visually-hidden">Tarif <?= Security::e((string) $r['layanan']) ?></label>
                <input type="number" id="rate-tarif-<?= (int) $r['id'] ?>" name="tarif_per_kg" value="<?= (int) $r['tarif_per_kg'] ?>" min="1000" step="500" required class="mono-input">
              </form>
            </td>
            <td>
              <label for="rate-est-<?= (int) $r['id'] ?>" class="visually-hidden">Estimasi Hari <?= Security::e((string) $r['layanan']) ?></label>
              <input type="number" id="rate-est-<?= (int) $r['id'] ?>" name="estimasi_hari" form="rate-form-<?= (int) $r['id'] ?>" value="<?= (int) $r['estimasi_hari'] ?>" min="1" max="30" required class="mono-input">
            </td>
            <td>
              <button type="submit" form="rate-form-<?= (int) $r['id'] ?>" class="btn-pill btn-surface btn-sm">Simpan Tarif</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
