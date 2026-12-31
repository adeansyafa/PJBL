<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var bool|null $includeCharts */
/** @var string|null $layoutMode */
$includeCharts = $includeCharts ?? false;
$layoutMode = $layoutMode ?? 'app';
?>
        </div>
      </main>

      <footer class="site-footer">
        <div class="page-container footer-inner">
          <div class="footer-brand">
            <strong>Orders Express</strong> — Sistem Logistik &amp; Pelacakan Pengiriman Barang Lokal
          </div>
          <p class="footer-disclaimer">
            Catatan Pembelajaran: <strong>Orders Express</strong> adalah aplikasi fiktif yang dibuat khusus untuk keperluan pembelajaran tugas PjBL Pemrograman Web. Seluruh data paket, zona, tarif, dan akun petugas bersifat fiktif.
          </p>
        </div>
      </footer>
    <?php if ($layoutMode === 'public'): ?>
    </div>
    <?php else: ?>
    </div>
  </div>
    <?php endif; ?>

  <div id="print-label-stage" class="print-label-stage" aria-hidden="true"></div>
  <div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true"></div>
  <div id="a11y-announcer" class="visually-hidden" aria-live="polite"></div>

  <?php if ($includeCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
  <?php endif; ?>
  <script src="<?= Security::e(Router::asset('js/app.js')) ?>" defer></script>
</body>
</html>
