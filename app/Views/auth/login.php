<?php
declare(strict_types=1);

use App\Core\Router;
use App\Core\Security;

/** @var string $csrfToken */
?>
<section class="auth-section">
  <article class="bento-card bento-dark auth-card stagger-item" style="--stagger:0;">
    <div class="card-head">
      <div>
        <h1 id="main-content" tabindex="-1">Masuk Portal Orders Express</h1>
        <p class="card-sub">Gunakan akun Admin Gudang, Kurir, atau Member / Seller Orders Express.</p>
      </div>
      <span class="pill-tag pill-lime">Portal</span>
    </div>

    <form id="login-form" action="<?= Security::e(Router::url('/login')) ?>" method="POST" class="stack-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= Security::e($csrfToken) ?>">

      <div class="field">
        <label for="login-email">Alamat Email <span aria-hidden="true">*</span></label>
        <span id="login-email-hint" class="hint">Contoh: admin@ordersexpress.test</span>
        <input
          type="email"
          id="login-email"
          name="email"
          required
          autocomplete="username"
          autocorrect="off"
          autocapitalize="none"
          spellcheck="false"
          enterkeyhint="next"
          aria-describedby="login-email-hint"
          data-error="login-email-error"
        >
        <div id="login-email-error" class="error-msg">
          <span role="img" aria-label="Kesalahan">!</span> Masukkan alamat email yang valid (contoh: nama@ordersexpress.test).
        </div>
      </div>

      <div class="field">
        <label for="login-password">Kata Sandi <span aria-hidden="true">*</span></label>
        <span id="login-password-hint" class="hint">Minimal 6 karakter.</span>
        <div class="password-wrap">
          <input
            type="password"
            id="login-password"
            name="password"
            required
            minlength="6"
            autocomplete="current-password"
            enterkeyhint="done"
            aria-describedby="login-password-hint"
            data-error="login-password-error"
          >
          <button type="button" id="toggle-password-btn" class="btn-pill btn-surface btn-sm password-toggle" aria-pressed="false" aria-controls="login-password">
            Tampilkan
          </button>
        </div>
        <div id="login-password-error" class="error-msg">
          <span role="img" aria-label="Kesalahan">!</span> Kata sandi wajib diisi minimal 6 karakter.
        </div>
      </div>

      <button type="submit" id="login-submit-btn" class="btn-pill btn-neon-lime btn-block">Masuk ke Sistem</button>
    </form>

    <details class="demo-credentials">
      <summary>Akun Uji Coba Fiktif (Pembelajaran)</summary>
      <ul class="demo-cred-list">
        <li><strong>Admin Gudang:</strong> <code class="mono-text">admin@ordersexpress.test</code> / <code class="mono-text">Admin123!</code></li>
        <li><strong>Kurir 1 (Dimas):</strong> <code class="mono-text">kurir1@ordersexpress.test</code> / <code class="mono-text">Kurir123!</code></li>
        <li><strong>Kurir 2 (Nadia):</strong> <code class="mono-text">kurir2@ordersexpress.test</code> / <code class="mono-text">Kurir123!</code></li>
        <li><strong>Member / Seller 1 (Toko Karya Nusantara):</strong> <code class="mono-text">seller1@ordersexpress.test</code> / <code class="mono-text">Seller123!</code></li>
        <li><strong>Member / Seller 2 (Gerai Urban Lokal):</strong> <code class="mono-text">seller2@ordersexpress.test</code> / <code class="mono-text">Seller123!</code></li>
      </ul>
    </details>
  </article>
</section>
