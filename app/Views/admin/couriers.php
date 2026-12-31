<?php
declare(strict_types=1);

use App\Core\Security;

/** @var array<int, array<string, mixed>> $couriers */
/** @var array<int, array<string, mixed>> $courierPerformance */
?>
<section class="bento-topbar">
  <div class="topbar-greeting">
    <h1 id="main-content" tabindex="-1">Manajemen &amp; Performa Kurir</h1>
    <p class="lead">Daftar kurir terdaftar beserta statistik paket yang sedang diantar, berhasil terkirim, maupun gagal kirim.</p>
  </div>
</section>

<section class="kpi-bento-row" id="admin-couriers-app">
  <article class="bento-card bento-white stagger-item" style="--stagger:0;">
    <span class="kpi-kicker">Kurir Aktif Terdaftar</span>
    <div class="kpi-main-row">
      <strong class="kpi-big mono-text js-counter" data-target="<?= count($couriers) ?>"><?= count($couriers) ?></strong>
      <span class="pill-tag pill-dark">Armada Lokal</span>
    </div>
    <p class="kpi-foot">Siap menerima penugasan pengiriman zona dalam kota hingga regional.</p>
  </article>

  <article class="bento-card bento-dark chart-card stagger-item" style="--stagger:1;">
    <div class="card-head">
      <div>
        <h2>Grafik Performa Kurir</h2>
        <p class="card-sub">Perbandingan hasil pengantaran per petugas</p>
      </div>
    </div>
    <figure class="chart-figure">
      <div class="chart-canvas-wrap">
        <canvas id="courierChart" role="img" aria-label="Grafik performa kurir Orders Express"></canvas>
      </div>
      <figcaption class="visually-hidden">Ringkasan kinerja pengantaran seluruh kurir.</figcaption>
    </figure>
  </article>
</section>

<section class="bento-card bento-dark stagger-item" style="--stagger:2;">
  <h2>Daftar Kurir &amp; Beban Tugas</h2>
  <div tabindex="0" role="region" aria-labelledby="couriers-table-caption" class="table-wrapper">
    <table class="data-table responsive-cards-table" style="--label-1:'Nama Kurir';--label-2:'Email';--label-3:'Terkirim';--label-4:'Dalam Proses';--label-5:'Gagal Kirim';--label-6:'Retur';">
      <caption id="couriers-table-caption">Daftar Kurir Aktif Orders Express</caption>
      <thead>
        <tr>
          <th scope="col">Nama Kurir</th>
          <th scope="col">Email</th>
          <th scope="col">Terkirim</th>
          <th scope="col">Dalam Proses</th>
          <th scope="col">Gagal Kirim</th>
          <th scope="col">Retur</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courierPerformance as $idx => $row): ?>
          <tr class="stagger-item" style="--stagger:<?= (int) $idx ?>;">
            <th scope="row">
              <div class="cell-with-icon">
                <span class="left-icon-pill" aria-hidden="true">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <span><?= Security::e((string) $row['nama']) ?></span>
              </div>
            </th>
            <td class="mono-text">
              <?php
              $email = '';
              foreach ($couriers as $c) {
                  if ((int) $c['id'] === (int) $row['id']) {
                      $email = (string) $c['email'];
                      break;
                  }
              }
              echo Security::e($email);
              ?>
            </td>
            <td class="mono-text"><?= (int) $row['terkirim'] ?></td>
            <td class="mono-text"><?= (int) $row['dalam_proses'] ?></td>
            <td class="mono-text"><?= (int) $row['gagal_kirim'] ?></td>
            <td class="mono-text"><?= (int) $row['retur'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
