(() => {
  'use strict';

  const root = document.documentElement;
  const BASE_URL = (root.dataset.baseUrl || '').replace(/\/$/, '');
  const CSRF_TOKEN = root.dataset.csrfToken || '';
  const prefersReducedMotion =
    typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const apiUrl = (path) => `${BASE_URL}/${String(path).replace(/^\/+/, '')}`;

  const escapeHtml = (value) =>
    String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');

  const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

  const STATUS_META = {
    'Diterima Gudang': { cls: 'status-gudang', icon: '▣' },
    'Dikemas': { cls: 'status-dikemas', icon: '◫' },
    'Dalam Perjalanan': { cls: 'status-perjalanan', icon: '➤' },
    'Sedang Diantar': { cls: 'status-diantar', icon: '◈' },
    'Terkirim': { cls: 'status-terkirim', icon: '✓' },
    'Gagal Kirim': { cls: 'status-gagal', icon: '!' },
    'Retur': { cls: 'status-retur', icon: '↺' },
  };

  const renderStatusBadge = (status) => {
    const meta = STATUS_META[status] || { cls: 'status-gudang', icon: '•' };
    return `<span class="status-badge ${meta.cls}"><span class="status-badge-icon" aria-hidden="true">${meta.icon}</span><span>${escapeHtml(status)}</span></span>`;
  };

  const showToast = (message, type = 'info') => {
    const region = document.querySelector('#toast-region');
    if (!region) return;
    const item = document.createElement('div');
    item.className = `toast-item toast-${type}`;
    const iconChar = type === 'success' ? '✓' : type === 'error' ? '!' : 'i';
    item.innerHTML = `
      <span class="toast-icon" aria-hidden="true">${iconChar}</span>
      <span class="toast-text">${escapeHtml(message)}</span>
      <span class="toast-progress" aria-hidden="true"></span>
    `;
    region.appendChild(item);

    const dismiss = () => {
      if (!item.isConnected || item.classList.contains('is-leaving')) return;
      if (prefersReducedMotion) {
        item.remove();
        return;
      }
      item.classList.add('is-leaving');
      item.addEventListener('animationend', () => item.remove(), { once: true });
      setTimeout(() => item.remove(), 350);
    };

    setTimeout(dismiss, 3950);
  };

  const setButtonLoading = (btn, isLoading, loadingText = 'Memproses...') => {
    if (!btn) return;
    if (isLoading) {
      if (!btn.dataset.originalLabel) {
        btn.dataset.originalLabel = btn.textContent.trim();
      }
      btn.disabled = true;
      btn.classList.add('is-loading');
      btn.textContent = loadingText;
    } else {
      btn.disabled = false;
      btn.classList.remove('is-loading');
      if (btn.dataset.originalLabel) {
        btn.textContent = btn.dataset.originalLabel;
      }
    }
  };

  const spawnCelebrationSparks = (anchorEl) => {
    if (prefersReducedMotion || !anchorEl) return;
    const rect = anchorEl.getBoundingClientRect();
    if (!rect.width && !rect.height) return;
    const cx = rect.left + rect.width / 2;
    const cy = rect.top + rect.height / 2;
    const colors = ['#FF7A1A', '#22C55E', '#FFB067', '#FFFFFF'];

    for (let i = 0; i < 12; i++) {
      const spark = document.createElement('span');
      spark.className = 'motion-spark';
      const angle = (Math.PI * 2 * i) / 12 + (Math.random() - 0.5) * 0.35;
      const dist = 28 + Math.random() * 38;
      spark.style.left = `${cx}px`;
      spark.style.top = `${cy}px`;
      spark.style.background = colors[i % colors.length];
      spark.style.setProperty('--dx', `${Math.round(Math.cos(angle) * dist)}px`);
      spark.style.setProperty('--dy', `${Math.round(Math.sin(angle) * dist)}px`);
      document.body.appendChild(spark);
      spark.addEventListener('animationend', () => spark.remove(), { once: true });
      setTimeout(() => spark.remove(), 760);
    }
  };

  const createPageProgressController = () => {
    let activeCount = 0;
    let showTimer = null;
    let hideTimer = null;

    const getBar = () => document.querySelector('#page-progress-bar');

    const start = () => {
      if (prefersReducedMotion) return;
      activeCount += 1;
      if (activeCount > 1) return;
      clearTimeout(hideTimer);
      clearTimeout(showTimer);
      showTimer = setTimeout(() => {
        const bar = getBar();
        if (!bar) return;
        bar.classList.remove('is-done');
        void bar.offsetWidth;
        bar.classList.add('is-loading');
      }, 120);
    };

    const done = (immediate = false) => {
      if (prefersReducedMotion) return;
      activeCount = Math.max(0, activeCount - 1);
      if (activeCount > 0 && !immediate) return;
      activeCount = 0;
      clearTimeout(showTimer);
      const bar = getBar();
      if (!bar) return;
      if (bar.classList.contains('is-loading')) {
        bar.classList.remove('is-loading');
        bar.classList.add('is-done');
        clearTimeout(hideTimer);
        hideTimer = setTimeout(() => bar.classList.remove('is-done'), 460);
      }
    };

    return { start, done };
  };

  const pageProgress = createPageProgressController();

  const renderSkeletonRows = (tbody, colSpan, rowCount = 4) => {
    if (!tbody) return;
    tbody.innerHTML = Array.from({ length: rowCount })
      .map(() => {
        const cols = Array.from({ length: colSpan })
          .map(() => '<td><span class="skeleton-bar"></span></td>')
          .join('');
        return `<tr>${cols}</tr>`;
      })
      .join('');
  };

  /**
   * Fetch JSON API menggunakan async/await + pengecekan response.ok + try/catch/finally.
   */
  const requestJson = async (path, options = {}) => {
    const method = (options.method || 'GET').toUpperCase();
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');

    if (method !== 'GET' && CSRF_TOKEN) {
      headers.set('X-CSRF-Token', CSRF_TOKEN);
    }

    pageProgress.start();
    try {
      const response = await fetch(apiUrl(path), {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
      });

      let data = null;
      try {
        data = await response.json();
      } catch {
        data = null;
      }

      if (!response.ok) {
        const msg = data?.message || `Permintaan gagal dengan kode HTTP ${response.status}.`;
        throw new Error(msg);
      }

      if (data && data.ok === false) {
        throw new Error(data.message || 'Operasi gagal dijalankan.');
      }

      return data;
    } finally {
      pageProgress.done();
    }
  };

  // Theme Switch (Light / Dark) dengan localStorage + sinkron <meta name="color-scheme">
  let chartRefreshCallbacks = [];

  const applyTheme = (theme) => {
    const validTheme = theme === 'light' ? 'light' : 'dark';
    root.dataset.theme = validTheme;
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
      meta.setAttribute('content', validTheme);
    }
    const toggleBtn = document.querySelector('#theme-toggle-pill');
    if (toggleBtn) {
      toggleBtn.setAttribute('aria-pressed', String(validTheme === 'dark'));
    }
    chartRefreshCallbacks.forEach((cb) => cb(validTheme));
  };

  const setupThemeToggle = () => {
    const toggleBtn = document.querySelector('#theme-toggle-pill');
    const current = root.dataset.theme === 'light' ? 'light' : 'dark';
    applyTheme(current);

    let themeMorphTimer = null;
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        const next = root.dataset.theme === 'light' ? 'dark' : 'light';
        if (!prefersReducedMotion) {
          root.classList.add('theme-transitioning');
          clearTimeout(themeMorphTimer);
          themeMorphTimer = setTimeout(() => {
            root.classList.remove('theme-transitioning');
          }, 380);
        }
        try {
          localStorage.setItem('oe_theme', next);
        } catch {
          // Abaikan jika penyimpanan dibatasi
        }
        applyTheme(next);
      });
    }

    window.addEventListener('storage', (e) => {
      if (e.key === 'oe_theme' && (e.newValue === 'light' || e.newValue === 'dark')) {
        applyTheme(e.newValue);
      }
    });
  };

  // Sidebar Left Collapse + Mobile Drawer
  const setupSidebar = () => {
    const sidebar = document.querySelector('#app-sidebar');
    const collapseBtn = document.querySelector('#sidebar-collapse-btn');
    const drawerBtn = document.querySelector('#mobile-drawer-btn');
    const mobileClose = document.querySelector('#sidebar-mobile-close');
    const backdrop = document.querySelector('#sidebar-backdrop');
    if (!sidebar) return;

    if (root.classList.contains('sidebar-precollapsed')) {
      sidebar.classList.add('is-collapsed');
      root.classList.remove('sidebar-precollapsed');
      collapseBtn?.setAttribute('aria-expanded', 'false');
    }

    collapseBtn?.addEventListener('click', () => {
      const collapsed = sidebar.classList.toggle('is-collapsed');
      collapseBtn.setAttribute('aria-expanded', String(!collapsed));
      try {
        localStorage.setItem('oe_sidebar_collapsed', collapsed ? '1' : '0');
      } catch {
        // Abaikan
      }
    });

    const closeDrawer = () => {
      sidebar.classList.remove('is-mobile-open');
      drawerBtn?.setAttribute('aria-expanded', 'false');
      if (backdrop) backdrop.hidden = true;
      document.body.classList.remove('has-drawer-open');
    };

    drawerBtn?.addEventListener('click', () => {
      const open = sidebar.classList.toggle('is-mobile-open');
      drawerBtn.setAttribute('aria-expanded', String(open));
      if (backdrop) backdrop.hidden = !open;
      document.body.classList.toggle('has-drawer-open', open);
    });

    mobileClose?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    window.addEventListener('resize', () => {
      if (window.innerWidth > 960 && sidebar.classList.contains('is-mobile-open')) {
        closeDrawer();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('is-mobile-open')) {
        closeDrawer();
      }
    });
  };

  // Animasi Counter Angka KPI & Rupiah
  const animateCounters = () => {
    const counters = document.querySelectorAll('.js-counter, .js-rupiah-counter');
    if (!counters.length || prefersReducedMotion) return;

    const runCounter = (el) => {
      if (el.dataset.counted === '1') return;
      el.dataset.counted = '1';
      const isRupiah = el.classList.contains('js-rupiah-counter');
      const target = Number(el.dataset.target || 0);
      if (!Number.isFinite(target) || target <= 0) return;

      const duration = 780;
      const startTime = performance.now();

      const tick = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
        const current = Math.round(target * eased);
        el.textContent = isRupiah ? formatRupiah(current) : String(current);
        if (progress < 1) {
          requestAnimationFrame(tick);
        } else {
          el.textContent = isRupiah ? formatRupiah(target) : String(target);
          el.classList.add('is-counted');
          setTimeout(() => el.classList.remove('is-counted'), 380);
        }
      };

      requestAnimationFrame(tick);
    };

    if ('IntersectionObserver' in window) {
      const obs = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              runCounter(entry.target);
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.25 }
      );
      counters.forEach((el) => obs.observe(el));
    } else {
      counters.forEach(runCounter);
    }
  };

  // Sistem Motion: Progress Bar, Spotlight Card Glow, Ripple, Scroll Reveal & Sliding Pill Tabs
  const setupPageProgressBar = () => {
    if (prefersReducedMotion) return;

    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const link = e.target.closest('a[href]');
      if (!link) return;
      const href = link.getAttribute('href') || '';
      if (!href || href.startsWith('#') || link.target === '_blank' || link.hasAttribute('download')) return;
      try {
        const url = new URL(link.href, window.location.href);
        if (url.origin === window.location.origin && url.href !== window.location.href) {
          const bar = document.querySelector('#page-progress-bar');
          if (bar) {
            bar.classList.remove('is-done');
            void bar.offsetWidth;
            bar.classList.add('is-loading');
          }
        }
      } catch {
        // Abaikan URL tidak valid
      }
    });

    window.addEventListener('pageshow', () => {
      pageProgress.done(true);
      const bar = document.querySelector('#page-progress-bar');
      if (bar) {
        bar.classList.remove('is-loading', 'is-done');
      }
    });
  };

  const setupCardSpotlightGlow = () => {
    if (prefersReducedMotion) return;
    if (typeof window.matchMedia === 'function' && !window.matchMedia('(pointer: fine)').matches) return;

    const cards = document.querySelectorAll('.bento-card');
    cards.forEach((card) => {
      let rafId = 0;
      let latestX = 0;
      let latestY = 0;

      card.addEventListener('pointermove', (e) => {
        const rect = card.getBoundingClientRect();
        latestX = e.clientX - rect.left;
        latestY = e.clientY - rect.top;
        if (!rafId) {
          rafId = requestAnimationFrame(() => {
            card.style.setProperty('--mouse-x', `${latestX}px`);
            card.style.setProperty('--mouse-y', `${latestY}px`);
            card.classList.add('is-glowing');
            rafId = 0;
          });
        }
      });

      card.addEventListener('pointerleave', () => {
        if (rafId) {
          cancelAnimationFrame(rafId);
          rafId = 0;
        }
        card.classList.remove('is-glowing');
      });
    });
  };

  const setupButtonRipples = () => {
    if (prefersReducedMotion) return;

    document.addEventListener('pointerdown', (e) => {
      if (e.button !== 0) return;
      const target = e.target.closest('.btn-pill, .chip-btn, .pill-tab, .sidebar-link');
      if (!target || target.disabled || target.getAttribute('aria-disabled') === 'true') return;

      const rect = target.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      if (!size) return;

      const ripple = document.createElement('span');
      ripple.className = 'motion-ripple';
      ripple.style.width = `${size}px`;
      ripple.style.height = `${size}px`;
      ripple.style.left = `${e.clientX - rect.left}px`;
      ripple.style.top = `${e.clientY - rect.top}px`;
      target.appendChild(ripple);

      ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
      setTimeout(() => ripple.remove(), 580);
    });
  };

  const setupScrollReveals = () => {
    if (prefersReducedMotion) return;

    const targets = Array.from(document.querySelectorAll('.bento-card')).filter(
      (el) => !el.closest('[hidden]') && !el.closest('dialog')
    );
    if (!targets.length) return;

    if (!('IntersectionObserver' in window)) {
      targets.forEach((el) => el.classList.add('is-visible'));
      return;
    }

    const reveal = (el) => el.classList.add('is-visible');
    const obs = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            reveal(entry.target);
            obs.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08, rootMargin: '0px 0px -30px 0px' }
    );

    targets.forEach((el) => {
      el.classList.add('reveal-on-scroll');
      obs.observe(el);
    });

    // Safety fallback agar tidak ada kartu yang tetap tersembunyi
    setTimeout(() => {
      targets.forEach(reveal);
    }, 900);
  };

  const setupSlidingPillTabs = () => {
    document.querySelectorAll('.pill-tabs').forEach((container) => {
      const indicator = document.createElement('span');
      indicator.className = 'pill-tab-indicator';
      indicator.setAttribute('aria-hidden', 'true');
      container.prepend(indicator);
      container.classList.add('has-sliding-indicator');

      const syncIndicator = () => {
        const active = container.querySelector('.pill-tab.is-active');
        if (!active || !active.offsetWidth) {
          indicator.classList.remove('is-ready');
          return;
        }
        indicator.style.width = `${active.offsetWidth}px`;
        indicator.style.height = `${active.offsetHeight}px`;
        indicator.style.transform = `translate3d(${active.offsetLeft}px, ${active.offsetTop}px, 0)`;
        indicator.classList.add('is-ready');
      };

      container.addEventListener('click', (e) => {
        const tab = e.target.closest('.pill-tab');
        if (!tab) return;
        if (container.scrollWidth > container.clientWidth + 4 && typeof container.scrollTo === 'function') {
          container.scrollTo({
            left: Math.max(0, tab.offsetLeft - 16),
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
          });
        }
      });

      requestAnimationFrame(syncIndicator);
      window.addEventListener('resize', () => requestAnimationFrame(syncIndicator));
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncIndicator).catch(() => {});
      }

      if ('MutationObserver' in window) {
        const mutObs = new MutationObserver(() => requestAnimationFrame(syncIndicator));
        mutObs.observe(container, { attributes: true, subtree: true, attributeFilter: ['class'] });
      }

      if ('ResizeObserver' in window) {
        const resObs = new ResizeObserver(() => requestAnimationFrame(syncIndicator));
        resObs.observe(container);
      }
    });
  };

  const initMotionSystem = () => {
    if (!prefersReducedMotion) {
      root.classList.add('js-motion-ready');
    }
    setupPageProgressBar();
    setupCardSpotlightGlow();
    setupButtonRipples();
    setupScrollReveals();
    setupSlidingPillTabs();
  };

  // Sinkronisasi ARIA untuk validasi form setelah interaksi (:user-invalid + fallback)
  const setupAccessibleValidation = () => {
    const announcer = document.querySelector('#a11y-announcer');
    const flagged = new WeakSet();
    const announced = new WeakSet();
    const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('selector(:user-invalid)');
    let announceTimer = null;

    const linkError = (el, shown) => {
      const errorId = el.dataset?.error;
      if (!errorId) return;
      const ids = (el.getAttribute('aria-describedby') || '')
        .split(/\s+/)
        .filter((id) => id && id !== errorId);
      if (shown) ids.push(errorId);
      if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
      else el.removeAttribute('aria-describedby');
    };

    const announceError = (el) => {
      const errorId = el.dataset?.error;
      if (!errorId || !announcer) return;
      const errorEl = document.getElementById(errorId);
      if (!errorEl) return;
      const labelText = el.labels?.[0]?.textContent?.replace('*', '').trim() || '';
      clearTimeout(announceTimer);
      announcer.textContent = '';
      announceTimer = setTimeout(() => {
        announcer.textContent = `${labelText ? labelText + ': ' : ''}${errorEl.textContent.trim()}`;
      }, 350);
    };

    const syncAria = (el, shouldAnnounce = false) => {
      if (!el || !el.matches || !el.matches('input, select, textarea')) return;
      const isInvalid = supportsUserInvalid
        ? el.matches(':user-invalid')
        : el.classList.contains('user-invalid-fallback');

      if (isInvalid) {
        if (shouldAnnounce && !announced.has(el)) {
          announceError(el);
          announced.add(el);
        }
        el.setAttribute('aria-invalid', 'true');
        linkError(el, true);
        flagged.add(el);
      } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
        el.setAttribute('aria-invalid', 'false');
        linkError(el, false);
        flagged.delete(el);
        announced.delete(el);
      }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => {
      if (!el.hasAttribute('aria-invalid')) {
        el.setAttribute('aria-invalid', 'false');
      }
    });

    document.addEventListener('blur', (e) => {
      const target = e.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea') && target.value !== '') {
        target.classList.toggle('user-invalid-fallback', !target.validity.valid);
      }
      syncAria(target, true);
    }, true);

    document.addEventListener('input', (e) => {
      const target = e.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea')) {
        if (target.classList.contains('user-invalid-fallback')) {
          target.classList.toggle('user-invalid-fallback', !target.validity.valid);
        }
      }
      if (target.hasAttribute?.('aria-invalid')) {
        syncAria(target, false);
      }
    });

    document.addEventListener('change', (e) => {
      const target = e.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea')) {
        target.classList.toggle('user-invalid-fallback', !target.validity.valid);
      }
      syncAria(target, true);
    }, true);

    document.addEventListener('invalid', (e) => {
      const target = e.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea')) {
        target.classList.add('user-invalid-fallback');
      }
      announced.add(target);
      syncAria(target, false);
    }, true);
  };

  const validateFormClientSide = (form) => {
    const elements = Array.from(form.querySelectorAll('input, select, textarea'));
    let firstInvalid = null;

    for (const el of elements) {
      if (el.disabled || el.type === 'hidden') continue;
      if (!el.checkValidity()) {
        el.classList.add('user-invalid-fallback');
        el.setAttribute('aria-invalid', 'true');
        if (!prefersReducedMotion) {
          el.classList.remove('is-shaking');
          void el.offsetWidth;
          el.classList.add('is-shaking');
          setTimeout(() => el.classList.remove('is-shaking'), 400);
        }
        if (!firstInvalid) firstInvalid = el;
      } else {
        el.classList.remove('user-invalid-fallback');
        el.setAttribute('aria-invalid', 'false');
      }
    }

    if (firstInvalid) {
      firstInvalid.focus();
      return false;
    }
    return true;
  };

  // Setup native <dialog> (reset returnValue + close buttons + light-dismiss fallback)
  const setupDialogs = () => {
    document.querySelectorAll('.js-close-dialog').forEach((btn) => {
      btn.addEventListener('click', () => {
        const dialog = document.getElementById(btn.dataset.dialog || '');
        if (dialog && typeof dialog.close === 'function') {
          dialog.close('');
        }
      });
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const outside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
          pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
          if (pressedOutside && outside(e, dialog)) {
            dialog.close('');
          }
        });
      });
    }
  };

  const renderTimelineHtml = (timeline = []) => {
    if (!timeline.length) {
      return '<p class="hint">Belum ada catatan pelacakan.</p>';
    }

    return `<ol class="timeline-list">${timeline
      .map(
        (item, idx) => `
      <li class="timeline-item" style="--item-idx:${idx};">
        <div class="timeline-top">
          ${renderStatusBadge(item.status)}
          <span class="timeline-time mono-text">${escapeHtml(item.waktu)}</span>
        </div>
        <p class="timeline-loc">${escapeHtml(item.lokasi)}</p>
        ${item.catatan ? `<p class="timeline-note">${escapeHtml(item.catatan)}</p>` : ''}
        ${item.petugas_nama ? `<p class="hint">Petugas: ${escapeHtml(item.petugas_nama)}</p>` : ''}
      </li>`
      )
      .join('')}</ol>`;
  };

  const renderStepProgressHtml = (currentStatus) => {
    const steps = ['Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Terkirim'];
    let idx = steps.indexOf(currentStatus);
    if (idx === -1) idx = 3;
    const ratio = steps.length > 1 ? (idx / (steps.length - 1)).toFixed(4) : '0';

    return `<ol class="step-progress is-animating" aria-label="Progres Pengiriman" style="--progress-ratio:${ratio};">${steps
      .map((label, i) => {
        const done = i <= idx;
        const curr = i === idx;
        return `<li class="step-node${done ? ' is-done' : ''}${curr ? ' is-current' : ''}" style="--step-idx:${i};">
          <span class="step-dot" aria-hidden="true">${done ? '✓' : i + 1}</span>
          <span class="step-text">${escapeHtml(label)}</span>
        </li>`;
      })
      .join('')}</ol>`;
  };

  // 1. Halaman Cek Resi Publik
  const initPublicTracking = () => {
    const form = document.querySelector('#public-track-form');
    if (!form) return;

    const input = document.querySelector('#track-resi-input');
    const submitBtn = document.querySelector('#track-submit-btn');
    const resultSection = document.querySelector('#track-result-section');
    const feedbackSection = document.querySelector('#track-feedback-section');

    const performTrack = async (resiValue) => {
      const cleanResi = String(resiValue || '').trim().toUpperCase();
      input.value = cleanResi;

      if (!validateFormClientSide(form)) return;

      setButtonLoading(submitBtn, true, 'Memeriksa...');
      feedbackSection.hidden = true;
      feedbackSection.innerHTML = '';

      try {
        const res = await requestJson(`/api/track?resi=${encodeURIComponent(cleanResi)}`);
        const d = res.data;

        document.querySelector('#res-no-resi').textContent = '#' + d.no_resi;
        const badgeWrap = document.querySelector('#res-status-badge');
        badgeWrap.innerHTML = renderStatusBadge(d.status_terakhir);
        document.querySelector('#res-step-progress').innerHTML = renderStepProgressHtml(d.status_terakhir);
        document.querySelector('#res-nama-barang').textContent = `${d.nama_barang} (${d.berat} kg)`;
        document.querySelector('#res-penerima').textContent = d.penerima_samaran;
        document.querySelector('#res-zona-layanan').textContent = `${d.zona_tujuan} — ${d.layanan}`;
        document.querySelector('#res-estimasi').textContent = d.estimasi_tiba;
        document.querySelector('#res-timeline').innerHTML = renderTimelineHtml(d.timeline || []);

        resultSection.hidden = false;
        if (!prefersReducedMotion) {
          resultSection.classList.remove('is-entering');
          void resultSection.offsetWidth;
          resultSection.classList.add('is-entering');
        }
        resultSection.scrollIntoView({
          behavior: prefersReducedMotion ? 'auto' : 'smooth',
          block: 'nearest',
        });
        if (d.status_terakhir === 'Terkirim') {
          spawnCelebrationSparks(badgeWrap);
        }
      } catch (err) {
        resultSection.hidden = true;
        feedbackSection.hidden = false;
        feedbackSection.innerHTML = `
          <div class="alert alert-error" role="alert">
            <span class="alert-icon" aria-hidden="true">!</span>
            <span>${escapeHtml(err.message)}</span>
          </div>`;
      } finally {
        setButtonLoading(submitBtn, false);
      }
    };

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      performTrack(input.value);
    });

    document.querySelectorAll('.js-sample-resi').forEach((btn) => {
      btn.addEventListener('click', () => performTrack(btn.dataset.resi || ''));
    });

    const params = new URLSearchParams(window.location.search);
    if (params.get('resi')) {
      performTrack(params.get('resi'));
    }
  };

  // 2. Halaman Login
  const initLoginForm = () => {
    const form = document.querySelector('#login-form');
    if (!form) return;

    const toggleBtn = document.querySelector('#toggle-password-btn');
    const passwordInput = document.querySelector('#login-password');
    if (toggleBtn && passwordInput) {
      toggleBtn.addEventListener('click', () => {
        const show = passwordInput.type === 'password';
        passwordInput.type = show ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', String(show));
        toggleBtn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
      });
    }

    form.addEventListener('submit', (e) => {
      if (!validateFormClientSide(form)) {
        e.preventDefault();
      }
    });
  };

  const renderCourierChart = (canvas, couriers, isLight) => {
    if (!canvas || typeof window.Chart === 'undefined') return null;
    const tickColor = isLight ? '#334155' : '#C5CBD4';
    const gridColor = isLight ? 'rgba(15, 23, 42, 0.08)' : 'rgba(255, 255, 255, 0.08)';

    return new window.Chart(canvas, {
      type: 'bar',
      data: {
        labels: couriers.map((c) => c.nama),
        datasets: [
          { label: 'Terkirim', data: couriers.map((c) => Number(c.terkirim || 0)), backgroundColor: '#FF7A1A', borderRadius: 6 },
          { label: 'Dalam Proses', data: couriers.map((c) => Number(c.dalam_proses || 0)), backgroundColor: isLight ? '#111214' : '#F5F7FA', borderRadius: 6 },
          { label: 'Gagal Kirim', data: couriers.map((c) => Number(c.gagal_kirim || 0)), backgroundColor: '#EF4444', borderRadius: 6 },
          { label: 'Retur', data: couriers.map((c) => Number(c.retur || 0)), backgroundColor: '#8B5CF6', borderRadius: 6 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: {
          duration: prefersReducedMotion ? 0 : 850,
          easing: 'easeOutQuart',
          delay: (ctx) =>
            prefersReducedMotion || ctx.type !== 'data' ? 0 : ctx.dataIndex * 65 + ctx.datasetIndex * 35,
        },
        plugins: {
          legend: { labels: { color: tickColor } },
        },
        scales: {
          x: { ticks: { color: tickColor }, grid: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
        },
      },
    });
  };

  // 3. Dashboard Admin Bento (Charts + Spotlight buttons)
  const initAdminDashboard = async () => {
    const chartsContainer = document.querySelector('#admin-dashboard-charts');
    if (!chartsContainer || typeof window.Chart === 'undefined') return;

    let statusChart = null;
    let weeklyChart = null;
    let courierChart = null;

    try {
      const res = await requestJson('/api/admin/dashboard');
      const stats = res.data.stats;
      const couriers = res.data.courier_performance || [];
      const weekly = stats.weekly_counts || { labels: [], values: [] };

      const statusLabels = Object.keys(stats.status_counts || {});
      const statusValues = Object.values(stats.status_counts || {});

      const buildCharts = (theme) => {
        const isLight = theme === 'light';
        const textColor = isLight ? '#111214' : '#C5CBD4';

        statusChart?.destroy();
        weeklyChart?.destroy();
        courierChart?.destroy();

        const statusCanvas = document.querySelector('#statusChart');
        if (statusCanvas) {
          statusChart = new window.Chart(statusCanvas, {
            type: 'doughnut',
            data: {
              labels: statusLabels,
              datasets: [
                {
                  data: statusValues,
                  backgroundColor: ['#4B5563', '#9CA3AF', '#D1D5DB', '#FF7A1A', '#22C55E', '#EF4444', '#A855F7'],
                  borderColor: isLight ? '#FFFFFF' : '#1A1B1E',
                  borderWidth: 3,
                },
              ],
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              cutout: '62%',
              animation: {
                animateRotate: !prefersReducedMotion,
                animateScale: !prefersReducedMotion,
                duration: prefersReducedMotion ? 0 : 900,
                easing: 'easeOutQuart',
              },
              elements: {
                arc: {
                  hoverOffset: prefersReducedMotion ? 0 : 8,
                },
              },
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: { color: textColor, boxWidth: 10, padding: 10, font: { size: 11 } },
                },
              },
            },
          });
        }

        const weeklyCanvas = document.querySelector('#weeklyChart');
        if (weeklyCanvas) {
          const ctx = weeklyCanvas.getContext('2d');
          const grad = ctx.createLinearGradient(0, 0, 0, 220);
          grad.addColorStop(0, '#111214');
          grad.addColorStop(1, '#3B3E47');

          weeklyChart = new window.Chart(weeklyCanvas, {
            type: 'bar',
            data: {
              labels: weekly.labels || [],
              datasets: [
                {
                  label: 'Paket Masuk',
                  data: weekly.values || [],
                  backgroundColor: grad,
                  borderRadius: 8,
                },
              ],
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              animation: {
                duration: prefersReducedMotion ? 0 : 850,
                easing: 'easeOutQuart',
                delay: (c) => (prefersReducedMotion || c.type !== 'data' ? 0 : c.dataIndex * 60),
              },
              plugins: { legend: { display: false } },
              scales: {
                x: { ticks: { color: '#111214', font: { weight: '600' } }, grid: { display: false } },
                y: {
                  beginAtZero: true,
                  ticks: { precision: 0, color: '#111214' },
                  grid: { color: 'rgba(17, 18, 20, 0.14)' },
                },
              },
            },
          });
        }

        courierChart = renderCourierChart(document.querySelector('#courierChart'), couriers, isLight);
      };

      buildCharts(root.dataset.theme === 'light' ? 'light' : 'dark');
      chartRefreshCallbacks.push(buildCharts);
    } catch (err) {
      showToast('Gagal memuat grafik dashboard: ' + err.message, 'error');
    }

    // Wire spotlight buttons
    document.querySelector('.js-spotlight-detail')?.addEventListener('click', (e) => {
      const id = e.currentTarget.dataset.id;
      if (id) openDetailModal(`/api/admin/shipments/${id}`);
    });

    document.querySelector('.js-spotlight-status')?.addEventListener('click', (e) => {
      const id = e.currentTarget.dataset.id;
      if (id) openAdminStatusModal(id);
    });
  };

  // Halaman Manajemen Kurir (/admin/couriers)
  const initAdminCouriers = async () => {
    const app = document.querySelector('#admin-couriers-app');
    if (!app || typeof window.Chart === 'undefined') return;

    const canvas = document.querySelector('#courierChart');
    if (!canvas) return;

    let chart = null;
    try {
      const res = await requestJson('/api/admin/dashboard');
      const couriers = res.data.courier_performance || [];
      const rebuild = (theme) => {
        chart?.destroy();
        chart = renderCourierChart(canvas, couriers, theme === 'light');
      };
      rebuild(root.dataset.theme === 'light' ? 'light' : 'dark');
      chartRefreshCallbacks.push(rebuild);
    } catch (err) {
      showToast('Gagal memuat grafik kurir: ' + err.message, 'error');
    }
  };

  const renderPagination = (container, page, totalPages, onPageChange) => {
    if (!container) return;
    if (totalPages <= 1) {
      container.innerHTML = `<span class="hint">Halaman 1 dari 1</span>`;
      return;
    }

    let buttons = '';
    buttons += `<button type="button" class="btn-pill btn-surface btn-sm js-page-btn" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>Sebelumnya</button>`;
    for (let p = 1; p <= totalPages; p++) {
      buttons += `<button type="button" class="btn-pill ${p === page ? 'btn-neon-lime' : 'btn-surface'} btn-sm js-page-btn" data-page="${p}">${p}</button>`;
    }
    buttons += `<button type="button" class="btn-pill btn-surface btn-sm js-page-btn" data-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''}>Berikutnya</button>`;

    container.innerHTML = `
      <span class="hint">Halaman ${page} dari ${totalPages}</span>
      <div class="pagination-buttons">${buttons}</div>
    `;

    container.querySelectorAll('.js-page-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetPage = Number(btn.dataset.page);
        if (targetPage >= 1 && targetPage <= totalPages && targetPage !== page) {
          onPageChange(targetPage);
        }
      });
    });
  };

  const openDetailModal = async (endpoint) => {
    const dialog = document.querySelector('#modal-detail');
    const body = document.querySelector('#modal-detail-body');
    if (!dialog || !body) return;

    body.innerHTML = '<div class="stack-form"><span class="skeleton-bar"></span><span class="skeleton-bar"></span></div>';
    dialog.showModal();

    try {
      const res = await requestJson(endpoint);
      const s = res.data;
      const proofHtml = s.proof
        ? `
          <div class="bento-card bento-dark">
            <h3>Bukti Terima Pengantaran</h3>
            <p>Diterima oleh: <strong>${escapeHtml(s.proof.nama_penerima)}</strong> pada <span class="mono-text">${escapeHtml(s.proof.waktu)}</span></p>
            <img class="proof-image" src="${escapeHtml(apiUrl('/api/proofs/' + encodeURIComponent(s.id)))}" alt="Foto bukti serah terima paket ${escapeHtml(s.no_resi)}">
          </div>`
        : '';

      body.innerHTML = `
        <div class="card-head">
          <div>
            <span class="hint">Nomor Resi</span>
            <h2 class="mono-text">#${escapeHtml(s.no_resi)}</h2>
          </div>
          ${renderStatusBadge(s.status_terakhir)}
        </div>
        <dl class="meta-stack">
          <div><dt>Nama Barang</dt><dd>${escapeHtml(s.nama_barang)} (${escapeHtml(s.berat)} kg)</dd></div>
          <div><dt>Pengirim</dt><dd>${escapeHtml(s.pengirim_nama)}</dd></div>
          <div><dt>Penerima</dt><dd>${escapeHtml(s.penerima_nama)} (${escapeHtml(s.penerima_telp)})</dd></div>
          <div><dt>Alamat Tujuan</dt><dd>${escapeHtml(s.alamat_tujuan)}</dd></div>
          <div><dt>Zona &amp; Layanan</dt><dd>${escapeHtml(s.nama_zona)} — ${escapeHtml(s.layanan)}</dd></div>
          <div><dt>Ongkos Kirim</dt><dd class="mono-text">${formatRupiah(s.ongkir)}</dd></div>
          <div><dt>Estimasi Tiba</dt><dd class="mono-text">${escapeHtml(s.estimasi_tiba)}</dd></div>
          <div><dt>Kurir Bertugas</dt><dd>${escapeHtml(s.kurir_nama || 'Belum ditugaskan')}</dd></div>
        </dl>
        ${proofHtml}
        <h3>Riwayat Pelacakan</h3>
        ${renderTimelineHtml(s.timeline || [])}
      `;
    } catch (err) {
      body.innerHTML = `<div class="alert alert-error">${escapeHtml(err.message)}</div>`;
    }
  };

  const toggleStatusConditionalFields = (
    nextStatus,
    catatanEl,
    catatanReqBadge,
    proofContainer,
    namaPenerimaEl,
    fotoEl
  ) => {
    const isFailed = nextStatus === 'Gagal Kirim';
    const isDelivered = nextStatus === 'Terkirim';

    if (catatanEl) catatanEl.required = isFailed;
    if (catatanReqBadge) catatanReqBadge.hidden = !isFailed;
    if (proofContainer) proofContainer.hidden = !isDelivered;
    if (namaPenerimaEl) namaPenerimaEl.required = isDelivered;
    if (fotoEl) fotoEl.required = isDelivered;
  };

  const openAdminStatusModal = async (id) => {
    try {
      const detailRes = await requestJson(`/api/admin/shipments/${id}`);
      const detail = detailRes.data;
      const nextStatuses = detail.allowed_next_statuses || [];
      const select = document.querySelector('#status-next');

      document.querySelector('#status-shipment-id').value = id;
      document.querySelector('#status-resi-info').textContent = `Resi: ${detail.no_resi} — Status saat ini: ${detail.status_terakhir}`;
      document.querySelector('#status-lokasi').value = '';
      document.querySelector('#status-catatan').value = '';
      document.querySelector('#status-nama-penerima').value = detail.penerima_nama || '';
      document.querySelector('#status-foto-bukti').value = '';

      select.innerHTML = nextStatuses.length
        ? nextStatuses.map((s) => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('')
        : '<option value="">Tidak ada status lanjutan</option>';

      toggleStatusConditionalFields(
        select.value,
        document.querySelector('#status-catatan'),
        document.querySelector('#status-catatan-req'),
        document.querySelector('#status-proof-fields'),
        document.querySelector('#status-nama-penerima'),
        document.querySelector('#status-foto-bukti')
      );

      document.querySelector('#modal-status').showModal();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  // 4. Daftar Pengiriman Aktif (Admin Dashboard + Halaman Pengiriman)
  const initAdminShipments = () => {
    const app = document.querySelector('#admin-shipments-app');
    if (!app) return;

    const filterForm = document.querySelector('#admin-shipments-filter');
    const qInput = document.querySelector('#filter-q');
    const statusSelect = document.querySelector('#filter-status');
    const fromInput = document.querySelector('#filter-date-from');
    const toInput = document.querySelector('#filter-date-to');
    const resetBtn = document.querySelector('#filter-reset-btn');
    const tbody = document.querySelector('#shipments-tbody');
    const countInfo = document.querySelector('#shipments-count-info');
    const pagination = document.querySelector('#shipments-pagination');
    const pillTabs = document.querySelectorAll('.js-status-pill');

    let currentPage = 1;
    let searchTimer = null;
    const itemMap = new Map();

    const syncPillTabs = (selectedStatus) => {
      pillTabs.forEach((pill) => {
        const active = (pill.dataset.status || '') === selectedStatus;
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', String(active));
      });
    };

    const loadShipments = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 7, 4);

      const params = new URLSearchParams({
        archived: '0',
        q: qInput.value.trim(),
        status: statusSelect.value,
        date_from: fromInput.value,
        date_to: toInput.value,
        page: String(currentPage),
        per_page: '8',
      });

      try {
        const res = await requestJson(`/api/admin/shipments?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        countInfo.textContent = `Total ${total} paket aktif`;
        itemMap.clear();

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="7" class="empty-cell">Tidak ada paket aktif yang sesuai filter.</td></tr>';
          renderPagination(pagination, 1, 1, loadShipments);
          return;
        }

        tbody.innerHTML = items
          .map((item, idx) => {
            itemMap.set(String(item.id), item);
            const editBtn = item.can_edit
              ? `<button type="button" class="btn-pill btn-surface btn-sm js-open-edit" data-id="${item.id}">Edit</button>`
              : '';
            const archiveBtn = item.can_archive
              ? `<button type="button" class="btn-pill btn-danger btn-sm js-open-archive" data-id="${item.id}">Arsipkan</button>`
              : '';
            const statusBtn =
              item.status_terakhir !== 'Terkirim' && item.status_terakhir !== 'Retur'
                ? `<button type="button" class="btn-pill btn-neon-lime btn-sm js-open-status" data-id="${item.id}">Status</button>`
                : '';

            return `
              <tr class="stagger-item" style="--stagger:${idx};">
                <th scope="row" class="mono-text">
                  <div class="cell-with-icon">
                    <span class="left-icon-pill" aria-hidden="true">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
                    </span>
                    <span>${escapeHtml(item.no_resi)}</span>
                  </div>
                </th>
                <td>
                  <strong>${escapeHtml(item.nama_barang)}</strong>
                  <div class="hint">Pengirim: ${escapeHtml(item.pengirim_nama)} · ${escapeHtml(item.berat)} kg</div>
                </td>
                <td>
                  <div class="cell-with-icon">
                    <span class="left-icon-pill" aria-hidden="true">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                    </span>
                    <div>
                      <strong>${escapeHtml(item.penerima_nama)}</strong>
                      <div class="hint">${escapeHtml(item.nama_zona)}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <div>${escapeHtml(item.layanan)}</div>
                  <div class="mono-text hint">${formatRupiah(item.ongkir)}</div>
                </td>
                <td>${escapeHtml(item.kurir_nama || 'Belum ditugaskan')}</td>
                <td>${renderStatusBadge(item.status_terakhir)}</td>
                <td>
                  <div class="table-actions">
                    <button type="button" class="btn-pill btn-surface btn-sm js-open-detail" data-id="${item.id}">Detail</button>
                    <button type="button" class="btn-pill btn-surface btn-sm js-open-assign" data-id="${item.id}">Kurir</button>
                    ${editBtn}
                    ${statusBtn}
                    ${archiveBtn}
                  </div>
                </td>
              </tr>`;
          })
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadShipments);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    // Baca ?status= dari URL jika datang dari sub-menu sidebar
    const urlStatus = new URLSearchParams(window.location.search).get('status');
    if (urlStatus) {
      statusSelect.value = urlStatus;
      syncPillTabs(urlStatus);
    }

    pillTabs.forEach((pill) => {
      pill.addEventListener('click', () => {
        const chosen = pill.dataset.status || '';
        statusSelect.value = chosen;
        syncPillTabs(chosen);
        loadShipments(1);
      });
    });

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadShipments(1);
    });

    qInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadShipments(1), 280);
    });

    statusSelect.addEventListener('change', () => {
      syncPillTabs(statusSelect.value);
      loadShipments(1);
    });

    fromInput.addEventListener('change', () => loadShipments(1));
    toInput.addEventListener('change', () => loadShipments(1));

    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      syncPillTabs('');
      loadShipments(1);
    });

    tbody.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      const id = btn.dataset.id;
      const item = itemMap.get(String(id));
      if (!id || !item) return;

      if (btn.classList.contains('js-open-detail')) {
        openDetailModal(`/api/admin/shipments/${id}`);
      } else if (btn.classList.contains('js-open-edit')) {
        document.querySelector('#edit-shipment-id').value = id;
        document.querySelector('#edit-resi-info').textContent = `Resi: ${item.no_resi} (${item.status_terakhir})`;
        document.querySelector('#edit-penerima-nama').value = item.penerima_nama;
        document.querySelector('#edit-penerima-telp').value = item.penerima_telp;
        document.querySelector('#edit-alamat-tujuan').value = item.alamat_tujuan;
        document.querySelector('#modal-edit').showModal();
      } else if (btn.classList.contains('js-open-assign')) {
        document.querySelector('#assign-shipment-id').value = id;
        document.querySelector('#assign-resi-info').textContent = `Resi: ${item.no_resi} — ${item.nama_barang}`;
        document.querySelector('#assign-kurir-id').value = item.kurir_id || '';
        document.querySelector('#modal-assign').showModal();
      } else if (btn.classList.contains('js-open-status')) {
        openAdminStatusModal(id);
      } else if (btn.classList.contains('js-open-archive')) {
        const archiveDialog = document.querySelector('#modal-archive');
        document.querySelector('#archive-confirm-text').textContent = `Pindahkan resi ${item.no_resi} (${item.nama_barang}) ke arsip?`;
        archiveDialog.dataset.targetId = id;
        archiveDialog.returnValue = '';
        archiveDialog.showModal();
      }
    });

    const editForm = document.querySelector('#form-edit-shipment');
    editForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(editForm)) return;

      const id = document.querySelector('#edit-shipment-id').value;
      const submitBtn = document.querySelector('#btn-save-edit');
      setButtonLoading(submitBtn, true, 'Menyimpan...');

      try {
        const res = await requestJson(`/api/admin/shipments/${id}/update`, {
          method: 'POST',
          body: new FormData(editForm),
        });
        document.querySelector('#modal-edit').close('');
        showToast(res.message, 'success');
        loadShipments(currentPage);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    const assignForm = document.querySelector('#form-assign-kurir');
    assignForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(assignForm)) return;

      const id = document.querySelector('#assign-shipment-id').value;
      const submitBtn = document.querySelector('#btn-save-assign');
      setButtonLoading(submitBtn, true, 'Menugaskan...');

      try {
        const res = await requestJson(`/api/admin/shipments/${id}/assign`, {
          method: 'POST',
          body: new FormData(assignForm),
        });
        document.querySelector('#modal-assign').close('');
        showToast(res.message, 'success');
        loadShipments(currentPage);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    const statusSelectModal = document.querySelector('#status-next');
    statusSelectModal?.addEventListener('change', () => {
      toggleStatusConditionalFields(
        statusSelectModal.value,
        document.querySelector('#status-catatan'),
        document.querySelector('#status-catatan-req'),
        document.querySelector('#status-proof-fields'),
        document.querySelector('#status-nama-penerima'),
        document.querySelector('#status-foto-bukti')
      );
    });

    const statusForm = document.querySelector('#form-update-status');
    statusForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(statusForm)) return;

      const id = document.querySelector('#status-shipment-id').value;
      const submitBtn = document.querySelector('#btn-save-status');
      const nextStatusVal = statusSelectModal?.value || '';
      setButtonLoading(submitBtn, true, 'Menyimpan...');

      try {
        const res = await requestJson(`/api/admin/shipments/${id}/status`, {
          method: 'POST',
          body: new FormData(statusForm),
        });
        document.querySelector('#modal-status').close('');
        showToast(res.message, 'success');
        if (nextStatusVal === 'Terkirim') {
          spawnCelebrationSparks(document.querySelector('#toast-region'));
        }
        loadShipments(currentPage);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    const archiveDialog = document.querySelector('#modal-archive');
    archiveDialog?.addEventListener('close', async () => {
      const action = archiveDialog.returnValue;
      const targetId = archiveDialog.dataset.targetId;
      archiveDialog.returnValue = '';
      archiveDialog.dataset.targetId = '';
      if (action !== 'confirm' || !targetId) return;

      try {
        const res = await requestJson(`/api/admin/shipments/${targetId}/archive`, {
          method: 'POST',
        });
        showToast(res.message, 'success');
        loadShipments(currentPage);
      } catch (err) {
        showToast(err.message, 'error');
      }
    });

    loadShipments(1);
  };

  // 5. Halaman Buat Pengiriman Baru (Admin)
  const initCreateShipment = () => {
    const form = document.querySelector('#create-shipment-form');
    if (!form) return;

    const zoneEl = document.querySelector('#zone_id');
    const layananEl = document.querySelector('#layanan');
    const beratEl = document.querySelector('#berat');
    const resultBanner = document.querySelector('#create-shipment-result');
    const submitBtn = document.querySelector('#btn-submit-create');
    const estTotalEl = document.querySelector('#est-total');
    let lastEstimateTotal = 0;
    let estimateRafId = 0;

    const animateEstimateTotal = (targetVal) => {
      const target = Number(targetVal || 0);
      if (estimateRafId) cancelAnimationFrame(estimateRafId);
      if (prefersReducedMotion) {
        estTotalEl.textContent = formatRupiah(target);
        lastEstimateTotal = target;
        return;
      }
      const startVal = lastEstimateTotal;
      const startTime = performance.now();
      const duration = 360;

      const tick = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(startVal + (target - startVal) * eased);
        estTotalEl.textContent = formatRupiah(current);
        if (progress < 1) {
          estimateRafId = requestAnimationFrame(tick);
        } else {
          estTotalEl.textContent = formatRupiah(target);
          lastEstimateTotal = target;
          estTotalEl.classList.remove('is-updated');
          void estTotalEl.offsetWidth;
          estTotalEl.classList.add('is-updated');
          estimateRafId = 0;
        }
      };

      estimateRafId = requestAnimationFrame(tick);
    };

    const updateEstimate = async () => {
      const zoneId = zoneEl.value;
      const layanan = layananEl.value;
      const berat = Number(beratEl.value);

      if (!zoneId || !layanan || !berat || berat <= 0) {
        if (estimateRafId) cancelAnimationFrame(estimateRafId);
        lastEstimateTotal = 0;
        document.querySelector('#est-weight').textContent = '- kg';
        document.querySelector('#est-rate').textContent = 'Rp -';
        estTotalEl.textContent = 'Rp -';
        document.querySelector('#est-eta').textContent = '-';
        return;
      }

      try {
        const params = new URLSearchParams({ zone_id: zoneId, layanan, berat: String(berat) });
        const res = await requestJson(`/api/rates/estimate?${params.toString()}`);
        const d = res.data;
        document.querySelector('#est-weight').textContent = `${d.berat_dihitung} kg`;
        document.querySelector('#est-rate').textContent = formatRupiah(d.tarif_per_kg);
        animateEstimateTotal(d.ongkir);
        document.querySelector('#est-eta').textContent = `${d.estimasi_tiba} (${d.estimasi_hari} hari)`;
        document.querySelector('#est-note').textContent = 'Estimasi ongkir dihitung langsung dari tarif server.';
      } catch (err) {
        lastEstimateTotal = 0;
        estTotalEl.textContent = 'Belum tersedia';
        document.querySelector('#est-note').textContent = err.message;
      }
    };

    zoneEl.addEventListener('change', updateEstimate);
    layananEl.addEventListener('change', updateEstimate);
    beratEl.addEventListener('input', updateEstimate);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(form)) return;

      setButtonLoading(submitBtn, true, 'Menyimpan & Membuat Resi...');
      resultBanner.hidden = true;

      try {
        const res = await requestJson('/api/admin/shipments', {
          method: 'POST',
          body: new FormData(form),
        });
        const created = res.data;
        resultBanner.hidden = false;
        resultBanner.className = 'alert alert-success';
        resultBanner.innerHTML = `
          <span class="alert-icon" aria-hidden="true">✓</span>
          <div>
            <strong>Resi Berhasil Diterbitkan: <span class="mono-text">${escapeHtml(created.no_resi)}</span></strong>
            <div>Ongkir: ${formatRupiah(created.ongkir)} · Estimasi Tiba: ${escapeHtml(created.estimasi_tiba)} · Status awal: ${escapeHtml(created.status_terakhir)}</div>
          </div>`;
        form.reset();
        beratEl.value = '1.0';
        updateEstimate();
        showToast(res.message, 'success');
        spawnCelebrationSparks(submitBtn);
      } catch (err) {
        resultBanner.hidden = false;
        resultBanner.className = 'alert alert-error';
        resultBanner.innerHTML = `<span class="alert-icon" aria-hidden="true">!</span><span>${escapeHtml(err.message)}</span>`;
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });
  };

  // 6. Halaman Arsip Pengiriman (Admin)
  const initAdminArchives = () => {
    const app = document.querySelector('#admin-archives-app');
    if (!app) return;

    const filterForm = document.querySelector('#admin-archives-filter');
    const qInput = document.querySelector('#archive-q');
    const statusSelect = document.querySelector('#archive-status');
    const resetBtn = document.querySelector('#archive-reset-btn');
    const tbody = document.querySelector('#archives-tbody');
    const countInfo = document.querySelector('#archives-count-info');
    const pagination = document.querySelector('#archives-pagination');

    let currentPage = 1;
    let searchTimer = null;

    const loadArchives = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 6, 3);

      const params = new URLSearchParams({
        archived: '1',
        q: qInput.value.trim(),
        status: statusSelect.value,
        page: String(currentPage),
        per_page: '8',
      });

      try {
        const res = await requestJson(`/api/admin/shipments?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        countInfo.textContent = `Total ${total} paket di arsip`;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Belum ada paket di dalam arsip.</td></tr>';
          renderPagination(pagination, 1, 1, loadArchives);
          return;
        }

        tbody.innerHTML = items
          .map(
            (item, idx) => `
          <tr class="stagger-item" style="--stagger:${idx};">
            <th scope="row" class="mono-text">${escapeHtml(item.no_resi)}</th>
            <td>
              <strong>${escapeHtml(item.nama_barang)}</strong>
              <div class="hint">Penerima: ${escapeHtml(item.penerima_nama)}</div>
            </td>
            <td>
              <div>${escapeHtml(item.nama_zona)}</div>
              <div class="mono-text hint">${formatRupiah(item.ongkir)}</div>
            </td>
            <td>${renderStatusBadge(item.status_terakhir)}</td>
            <td class="mono-text">${escapeHtml(item.deleted_at)}</td>
            <td>
              <button type="button" class="btn-pill btn-surface btn-sm js-open-archive-detail" data-id="${item.id}">Detail &amp; Bukti</button>
            </td>
          </tr>`
          )
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadArchives);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadArchives(1);
    });
    qInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadArchives(1), 280);
    });
    statusSelect.addEventListener('change', () => loadArchives(1));
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      loadArchives(1);
    });

    tbody.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-open-archive-detail');
      if (btn) openDetailModal(`/api/admin/shipments/${btn.dataset.id}`);
    });

    loadArchives(1);
  };

  // 7. Halaman Log Aktivitas (Admin)
  const initAdminLogs = () => {
    const app = document.querySelector('#admin-logs-app');
    if (!app) return;

    const filterForm = document.querySelector('#admin-logs-filter');
    const qInput = document.querySelector('#logs-q');
    const aksiSelect = document.querySelector('#logs-aksi');
    const resetBtn = document.querySelector('#logs-reset-btn');
    const tbody = document.querySelector('#logs-tbody');
    const countInfo = document.querySelector('#logs-count-info');
    const pagination = document.querySelector('#logs-pagination');

    let currentPage = 1;
    let timer = null;

    const loadLogs = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 5, 4);

      const params = new URLSearchParams({
        q: qInput.value.trim(),
        aksi: aksiSelect.value,
        page: String(currentPage),
        per_page: '12',
      });

      try {
        const res = await requestJson(`/api/admin/logs?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        countInfo.textContent = `Total ${total} catatan`;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="5" class="empty-cell">Tidak ada log yang sesuai pencarian.</td></tr>';
          renderPagination(pagination, 1, 1, loadLogs);
          return;
        }

        tbody.innerHTML = items
          .map(
            (log, idx) => `
          <tr class="stagger-item" style="--stagger:${idx};">
            <th scope="row" class="mono-text">${escapeHtml(log.waktu)}</th>
            <td>${escapeHtml(log.user_nama)}</td>
            <td>${escapeHtml(log.user_role)}</td>
            <td><span class="action-pill">${escapeHtml(log.aksi)}</span></td>
            <td>${escapeHtml(log.detail)}</td>
          </tr>`
          )
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadLogs);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="5" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadLogs(1);
    });
    qInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => loadLogs(1), 280);
    });
    aksiSelect.addEventListener('change', () => loadLogs(1));
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      loadLogs(1);
    });

    loadLogs(1);
  };

  // 8. Dashboard Kurir (Tugas Saya)
  const initKurirDashboard = () => {
    const app = document.querySelector('#kurir-dashboard-app');
    if (!app) return;

    const filterForm = document.querySelector('#kurir-filter-form');
    const qInput = document.querySelector('#kurir-q');
    const statusSelect = document.querySelector('#kurir-status');
    const resetBtn = document.querySelector('#kurir-reset-btn');
    const tbody = document.querySelector('#kurir-tbody');
    const countInfo = document.querySelector('#kurir-count-info');
    const pagination = document.querySelector('#kurir-pagination');
    const pillTabs = document.querySelectorAll('.js-kurir-pill');

    const statusDialog = document.querySelector('#modal-kurir-status');
    const statusForm = document.querySelector('#form-kurir-status');
    const nextSelect = document.querySelector('#kurir-next-status');
    const fotoInput = document.querySelector('#kurir-foto-bukti');
    const previewImg = document.querySelector('#kurir-foto-preview');

    let currentPage = 1;
    let timer = null;
    const itemMap = new Map();

    const syncPills = (val) => {
      pillTabs.forEach((pill) => {
        const active = (pill.dataset.status || '') === val;
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', String(active));
      });
    };

    const loadTasks = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 5, 3);

      const params = new URLSearchParams({
        q: qInput.value.trim(),
        status: statusSelect.value,
        page: String(currentPage),
        per_page: '10',
      });

      try {
        const res = await requestJson(`/api/kurir/shipments?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        countInfo.textContent = `${total} paket tugas Anda`;
        itemMap.clear();

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="5" class="empty-cell">Belum ada paket yang ditugaskan kepada Anda.</td></tr>';
          renderPagination(pagination, 1, 1, loadTasks);
          return;
        }

        tbody.innerHTML = items
          .map((item, idx) => {
            itemMap.set(String(item.id), item);
            const canUpdate = (item.allowed_next_statuses || []).length > 0;
            const updateBtn = canUpdate
              ? `<button type="button" class="btn-pill btn-neon-lime btn-sm js-kurir-update" data-id="${item.id}">Perbarui Status</button>`
              : '';

            return `
              <tr class="stagger-item" style="--stagger:${idx};">
                <th scope="row" class="mono-text">${escapeHtml(item.no_resi)}</th>
                <td>
                  <strong>${escapeHtml(item.nama_barang)}</strong>
                  <div class="hint">Penerima: ${escapeHtml(item.penerima_nama)}</div>
                </td>
                <td>
                  <div>${escapeHtml(item.alamat_tujuan)}</div>
                  <div class="mono-text hint">Telp: ${escapeHtml(item.penerima_telp)}</div>
                </td>
                <td>${renderStatusBadge(item.status_terakhir)}</td>
                <td>
                  <div class="table-actions">
                    <button type="button" class="btn-pill btn-surface btn-sm js-kurir-detail" data-id="${item.id}">Detail</button>
                    ${updateBtn}
                  </div>
                </td>
              </tr>`;
          })
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadTasks);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="5" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    pillTabs.forEach((pill) => {
      pill.addEventListener('click', () => {
        const val = pill.dataset.status || '';
        statusSelect.value = val;
        syncPills(val);
        loadTasks(1);
      });
    });

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadTasks(1);
    });
    qInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => loadTasks(1), 280);
    });
    statusSelect.addEventListener('change', () => {
      syncPills(statusSelect.value);
      loadTasks(1);
    });
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      syncPills('');
      loadTasks(1);
    });

    tbody.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      const id = btn.dataset.id;
      const item = itemMap.get(String(id));
      if (!id || !item) return;

      if (btn.classList.contains('js-kurir-detail')) {
        openDetailModal(`/api/kurir/shipments/${id}`);
      } else if (btn.classList.contains('js-kurir-update')) {
        const nextStatuses = item.allowed_next_statuses || [];
        document.querySelector('#kurir-shipment-id').value = id;
        document.querySelector('#kurir-resi-info').textContent = `Resi: ${item.no_resi} — Status saat ini: ${item.status_terakhir}`;
        document.querySelector('#kurir-lokasi').value = '';
        document.querySelector('#kurir-catatan').value = '';
        document.querySelector('#kurir-nama-penerima').value = item.penerima_nama || '';
        fotoInput.value = '';
        previewImg.hidden = true;
        previewImg.src = '';

        nextSelect.innerHTML = nextStatuses
          .map((s) => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`)
          .join('');

        toggleStatusConditionalFields(
          nextSelect.value,
          document.querySelector('#kurir-catatan'),
          document.querySelector('#kurir-catatan-req'),
          document.querySelector('#kurir-proof-fields'),
          document.querySelector('#kurir-nama-penerima'),
          fotoInput
        );

        statusDialog.showModal();
      }
    });

    nextSelect.addEventListener('change', () => {
      toggleStatusConditionalFields(
        nextSelect.value,
        document.querySelector('#kurir-catatan'),
        document.querySelector('#kurir-catatan-req'),
        document.querySelector('#kurir-proof-fields'),
        document.querySelector('#kurir-nama-penerima'),
        fotoInput
      );
    });

    fotoInput.addEventListener('change', () => {
      const file = fotoInput.files?.[0];
      if (!file) {
        previewImg.hidden = true;
        return;
      }

      if (!['image/jpeg', 'image/png'].includes(file.type)) {
        showToast('Format foto harus JPG atau PNG.', 'error');
        fotoInput.value = '';
        previewImg.hidden = true;
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        showToast('Ukuran foto maksimal 2 MB.', 'error');
        fotoInput.value = '';
        previewImg.hidden = true;
        return;
      }

      const reader = new FileReader();
      reader.onload = () => {
        previewImg.src = String(reader.result || '');
        previewImg.hidden = false;
      };
      reader.readAsDataURL(file);
    });

    statusForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(statusForm)) return;

      const id = document.querySelector('#kurir-shipment-id').value;
      const submitBtn = document.querySelector('#btn-kurir-save-status');
      const nextStatusVal = nextSelect?.value || '';
      setButtonLoading(submitBtn, true, 'Mengirim Pembaruan...');

      try {
        const res = await requestJson(`/api/kurir/shipments/${id}/status`, {
          method: 'POST',
          body: new FormData(statusForm),
        });
        statusDialog.close('');
        showToast(res.message, 'success');
        if (nextStatusVal === 'Terkirim') {
          spawnCelebrationSparks(document.querySelector('#toast-region'));
        }
        loadTasks(currentPage);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    loadTasks(1);
  };

  // 9. Riwayat Antar Kurir (/kurir/history)
  const initKurirHistory = () => {
    const app = document.querySelector('#kurir-history-app');
    if (!app) return;

    const filterForm = document.querySelector('#kurir-history-filter');
    const qInput = document.querySelector('#kurir-hist-q');
    const statusSelect = document.querySelector('#kurir-hist-status');
    const resetBtn = document.querySelector('#kurir-hist-reset');
    const tbody = document.querySelector('#kurir-history-tbody');
    const info = document.querySelector('#kurir-history-info');
    const pagination = document.querySelector('#kurir-history-pagination');

    let currentPage = 1;
    let timer = null;

    const loadHistory = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 6, 3);

      const params = new URLSearchParams({
        q: qInput.value.trim(),
        status: statusSelect.value,
        page: String(currentPage),
        per_page: '10',
      });

      try {
        const res = await requestJson(`/api/kurir/history?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        info.textContent = `${total} paket selesai`;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Belum ada riwayat pengantaran selesai.</td></tr>';
          renderPagination(pagination, 1, 1, loadHistory);
          return;
        }

        tbody.innerHTML = items
          .map(
            (item, idx) => `
          <tr class="stagger-item" style="--stagger:${idx};">
            <th scope="row" class="mono-text">${escapeHtml(item.no_resi)}</th>
            <td>
              <strong>${escapeHtml(item.nama_barang)}</strong>
              <div class="hint">Penerima: ${escapeHtml(item.penerima_nama)}</div>
            </td>
            <td>${escapeHtml(item.nama_zona)}</td>
            <td>${renderStatusBadge(item.status_terakhir)}</td>
            <td class="mono-text">${escapeHtml(item.updated_at)}</td>
            <td>
              <button type="button" class="btn-pill btn-surface btn-sm js-hist-detail" data-id="${item.id}">Detail &amp; Bukti</button>
            </td>
          </tr>`
          )
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadHistory);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadHistory(1);
    });
    qInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => loadHistory(1), 280);
    });
    statusSelect.addEventListener('change', () => loadHistory(1));
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      loadHistory(1);
    });

    tbody.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-hist-detail');
      if (btn) openDetailModal(`/api/kurir/shipments/${btn.dataset.id}`);
    });

    loadHistory(1);
  };

  // 10. Navbar Publik Mobile & Hero Interactive Widget Tabs
  const initPublicNavbar = () => {
    const toggleBtn = document.querySelector('#public-mobile-toggle');
    const drawer = document.querySelector('#public-nav-drawer');
    const navbar = document.querySelector('.public-navbar');
    if (!toggleBtn || !drawer) return;

    const closeNavDrawer = () => {
      drawer.classList.remove('is-open');
      toggleBtn.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('has-drawer-open');
    };

    toggleBtn.addEventListener('click', () => {
      const open = drawer.classList.toggle('is-open');
      toggleBtn.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('has-drawer-open', open);
    });

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', closeNavDrawer);
    });

    document.addEventListener('click', (e) => {
      if (drawer.classList.contains('is-open') && navbar && !navbar.contains(e.target)) {
        closeNavDrawer();
      }
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 960 && drawer.classList.contains('is-open')) {
        closeNavDrawer();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        closeNavDrawer();
      }
    });
  };

  const initHeroWidgetTabs = () => {
    const tabs = document.querySelectorAll('.js-hero-tab');
    if (!tabs.length) return;

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const targetPanelId = tab.dataset.panel || '';
        tabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', String(active));
        });

        document.querySelectorAll('.hero-widget-panel').forEach((panel) => {
          panel.hidden = panel.id !== targetPanelId;
        });
      });
    });
  };

  // 11. Cek Tarif Ongkir Publik (/ & /cek-ongkir)
  const initPublicRateChecker = () => {
    const form = document.querySelector('#public-rate-form');
    if (!form) return;

    const originEl = document.querySelector('#rate-origin-zone');
    const destEl = document.querySelector('#rate-dest-zone');
    const weightEl = document.querySelector('#rate-weight');
    const submitBtn = document.querySelector('#rate-submit-btn');
    const resultsSection = document.querySelector('#rate-results-section');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(form)) return;

      setButtonLoading(submitBtn, true, 'Menghitung...');
      try {
        const params = new URLSearchParams({
          origin_zone_id: originEl ? originEl.value : '',
          destination_zone_id: destEl.value,
          berat: String(weightEl.value),
        });
        const res = await requestJson(`/api/public/rates/check?${params.toString()}`);
        const d = res.data;
        const originName = d.origin_zone?.nama_zona || 'Semua Asal Lokal';
        const destName = d.destination_zone?.nama_zona || '-';

        const cardsHtml = (d.services || [])
          .map((svc, idx) => {
            const isFeatured = String(svc.layanan).toLowerCase().includes('ekspres');
            return `
              <article class="rate-option-card${isFeatured ? ' is-featured' : ''} stagger-item" style="--stagger:${idx};">
                <div class="droppoint-card-head">
                  <span class="pill-tag ${isFeatured ? 'pill-dark' : 'pill-subtle'}">${escapeHtml(svc.layanan)}</span>
                  <span class="mono-text hint">${escapeHtml(svc.estimasi_hari)} hari</span>
                </div>
                <strong class="rate-option-price mono-text">${formatRupiah(svc.ongkir)}</strong>
                <div class="hint">
                  Tarif ${formatRupiah(svc.tarif_per_kg)}/kg × ${escapeHtml(svc.berat_dihitung)} kg (pembulatan)
                </div>
                <div class="hint">Estimasi Tiba: <strong class="mono-text">${escapeHtml(svc.estimasi_tiba)}</strong></div>
              </article>`;
          })
          .join('');

        resultsSection.innerHTML = `
          <article class="bento-card bento-dark">
            <div class="card-head">
              <div>
                <span class="pill-tag pill-lime">Hasil Estimasi Ongkir</span>
                <h2 style="margin-top:0.5rem;">${escapeHtml(originName)} → ${escapeHtml(destName)}</h2>
                <p class="card-sub">Berat input ${escapeHtml(d.berat_input)} kg (dihitung ${escapeHtml(d.berat_dihitung)} kg)</p>
              </div>
            </div>
            <div class="rate-results-grid">${cardsHtml}</div>
          </article>`;

        resultsSection.hidden = false;
        if (!prefersReducedMotion) {
          resultsSection.classList.remove('is-entering');
          void resultsSection.offsetWidth;
          resultsSection.classList.add('is-entering');
        }
        resultsSection.scrollIntoView({
          behavior: prefersReducedMotion ? 'auto' : 'smooth',
          block: 'nearest',
        });
      } catch (err) {
        resultsSection.hidden = false;
        resultsSection.innerHTML = `
          <div class="alert alert-error" role="alert">
            <span class="alert-icon" aria-hidden="true">!</span>
            <span>${escapeHtml(err.message)}</span>
          </div>`;
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });
  };

  // 12. Pencarian & Filter Agen Drop Point (/drop-point)
  const initPublicDropPoints = () => {
    const app = document.querySelector('#public-droppoints-app');
    if (!app) return;

    const filterForm = document.querySelector('#public-droppoint-filter');
    const qInput = document.querySelector('#dp-q');
    const zoneSelect = document.querySelector('#dp-zone');
    const resetBtn = document.querySelector('#dp-reset-btn');
    const grid = document.querySelector('#dp-grid');
    const countInfo = document.querySelector('#dp-count-info');
    const openSummary = document.querySelector('#dp-open-summary');
    const statusPills = document.querySelectorAll('.js-dp-status-pill');

    let currentStatus = 'all';
    let timer = null;

    const syncStatusPills = (val) => {
      statusPills.forEach((pill) => {
        const active = (pill.dataset.status || 'all') === val;
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', String(active));
      });
    };

    const loadDropPoints = async () => {
      grid.innerHTML = Array.from({ length: 3 })
        .map(() => '<article class="droppoint-card"><span class="skeleton-bar"></span><span class="skeleton-bar"></span><span class="skeleton-bar"></span></article>')
        .join('');

      try {
        const params = new URLSearchParams({
          q: qInput.value.trim(),
          zone_id: zoneSelect.value,
          status: currentStatus,
        });
        const res = await requestJson(`/api/public/drop-points?${params.toString()}`);
        const { items, counts } = res.data;

        countInfo.textContent = `Menampilkan ${items.length} agen (${counts.open} sedang buka, ${counts.closed} tutup)`;
        if (openSummary) {
          openSummary.textContent = `${counts.open} Buka`;
        }

        if (!items.length) {
          grid.innerHTML = '<p class="hint">Tidak ada drop point yang sesuai dengan pencarian atau filter Anda.</p>';
          return;
        }

        grid.innerHTML = items
          .map(
            (dp, idx) => `
          <article class="droppoint-card stagger-item" style="--stagger:${idx};">
            <div class="droppoint-card-head">
              <span class="action-pill">${escapeHtml(dp.kode_agen)}</span>
              <span class="status-badge ${dp.is_open ? 'open-badge' : 'closed-badge'}">
                <span aria-hidden="true">${dp.is_open ? '●' : '○'}</span>
                <span>${escapeHtml(dp.status_label)}</span>
              </span>
            </div>
            <h3>${escapeHtml(dp.nama_agen)}</h3>
            <p class="hint">${escapeHtml(dp.nama_zona)} · ${escapeHtml(dp.kota_kecamatan)}</p>
            <p class="droppoint-addr">${escapeHtml(dp.alamat)}</p>
            <div class="droppoint-meta">
              <span><strong>Jam:</strong> ${escapeHtml(dp.jam_operasional)} (${escapeHtml(dp.hari_operasional)})</span>
              <span><strong>Layanan:</strong> ${escapeHtml(dp.layanan_tersedia)}</span>
              <span class="mono-text"><strong>Telp:</strong> ${escapeHtml(dp.telepon)}</span>
            </div>
          </article>`
          )
          .join('');
      } catch (err) {
        grid.innerHTML = `<div class="alert alert-error">${escapeHtml(err.message)}</div>`;
      }
    };

    statusPills.forEach((pill) => {
      pill.addEventListener('click', () => {
        currentStatus = pill.dataset.status || 'all';
        syncStatusPills(currentStatus);
        loadDropPoints();
      });
    });

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadDropPoints();
    });
    qInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(loadDropPoints, 260);
    });
    zoneSelect.addEventListener('change', loadDropPoints);
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      currentStatus = 'all';
      syncStatusPills('all');
      loadDropPoints();
    });
  };

  // 13. Generator Barcode SVG & Cetak Label Resi Seller
  const generateBarcodeSvg = (code) => {
    const clean = String(code || 'OE').toUpperCase();
    let x = 4;
    const bars = [];
    for (let i = 0; i < clean.length; i++) {
      const charCode = clean.charCodeAt(i);
      for (let b = 0; b < 5; b++) {
        const isThick = ((charCode >> b) & 1) === 1;
        const w = isThick ? 3 : 1.5;
        if (b % 2 === 0 || isThick) {
          bars.push(`<rect x="${x}" y="0" width="${w}" height="48" fill="#111214" />`);
        }
        x += w + ((b % 2 === 1) ? 2.5 : 1.5);
      }
      x += 2;
    }
    return `<svg class="label-barcode-svg" viewBox="0 0 ${Math.max(120, Math.ceil(x + 4))} 48" preserveAspectRatio="none" role="img" aria-label="Barcode resi ${escapeHtml(clean)}">${bars.join('')}</svg>`;
  };

  const renderShippingLabelHtml = (s) => {
    const isCod = Number(s.is_cod || 0) === 1;
    const codBadge = isCod
      ? `<span class="label-chip label-chip-cod">COD ${formatRupiah(s.cod_nominal)}</span>`
      : '<span class="label-chip">NON-COD</span>';

    return `
      <div class="shipping-label-sheet">
        <div class="label-header">
          <div>
            <div class="label-brand-title">ORDERS EXPRESS</div>
            <div style="font-size:0.75rem;color:#475569;">Label Pengiriman Resmi</div>
          </div>
          <div class="label-badges">
            <span class="label-chip">${escapeHtml(s.layanan)}</span>
            ${codBadge}
          </div>
        </div>

        <div class="label-barcode-box">
          ${generateBarcodeSvg(s.no_resi)}
          <div class="label-resi-big">${escapeHtml(s.no_resi)}</div>
        </div>

        <div class="label-parties-grid">
          <div>
            <span class="label-party-title">Pengirim (Seller)</span>
            <strong>${escapeHtml(s.pengirim_nama)}</strong>
          </div>
          <div>
            <span class="label-party-title">Penerima</span>
            <strong>${escapeHtml(s.penerima_nama)}</strong>
            <div class="mono-text" style="font-size:0.84rem;">${escapeHtml(s.penerima_telp)}</div>
            <div style="font-size:0.82rem;margin-top:0.2rem;">${escapeHtml(s.alamat_tujuan)}</div>
          </div>
        </div>

        <div class="label-meta-footer">
          <div><span>Barang</span><strong>${escapeHtml(s.nama_barang)}</strong></div>
          <div><span>Berat</span><strong class="mono-text">${escapeHtml(s.berat)} kg</strong></div>
          <div><span>Zona Tujuan</span><strong>${escapeHtml(s.nama_zona)}</strong></div>
          <div><span>Ongkir</span><strong class="mono-text">${formatRupiah(s.ongkir)}</strong></div>
        </div>
      </div>`;
  };

  const openSellerPrintModal = async (shipmentId) => {
    const dialog = document.querySelector('#modal-print-label');
    const preview = document.querySelector('#print-label-preview');
    const printBtn = document.querySelector('#btn-trigger-print-label');
    if (!dialog || !preview) return;

    preview.innerHTML = '<div class="stack-form"><span class="skeleton-bar"></span><span class="skeleton-bar"></span></div>';
    if (printBtn) printBtn.disabled = true;
    dialog.showModal();

    try {
      const res = await requestJson(`/api/seller/shipments/${shipmentId}`);
      const html = renderShippingLabelHtml(res.data);
      preview.innerHTML = html;
      const stage = document.querySelector('#print-label-stage');
      if (stage) stage.innerHTML = html;
      if (printBtn) printBtn.disabled = false;
    } catch (err) {
      preview.innerHTML = `<div class="alert alert-error">${escapeHtml(err.message)}</div>`;
    }
  };

  const setupPrintLabelTrigger = () => {
    const printBtn = document.querySelector('#btn-trigger-print-label');
    if (!printBtn) return;

    printBtn.addEventListener('click', () => {
      const stage = document.querySelector('#print-label-stage');
      const preview = document.querySelector('#print-label-preview');
      if (stage && preview) {
        stage.innerHTML = preview.innerHTML;
      }
      document.body.classList.add('is-printing-label');
      const cleanup = () => document.body.classList.remove('is-printing-label');
      window.addEventListener('afterprint', cleanup, { once: true });
      window.print();
      setTimeout(cleanup, 1200);
    });
  };

  // 14. Dashboard Seller (/seller)
  const initSellerDashboard = () => {
    const app = document.querySelector('#seller-dashboard-app');
    if (!app) return;

    app.addEventListener('click', (e) => {
      const detailBtn = e.target.closest('.js-seller-detail');
      if (detailBtn) {
        openDetailModal(`/api/seller/shipments/${detailBtn.dataset.id}`);
        return;
      }
      const printBtn = e.target.closest('.js-seller-print');
      if (printBtn) {
        openSellerPrintModal(printBtn.dataset.id);
      }
    });
  };

  // 15. Buat Pengiriman Seller (/seller/shipments/create)
  const initSellerCreateShipment = () => {
    const form = document.querySelector('#seller-create-form');
    if (!form) return;

    const senderPick = document.querySelector('#pick-sender-address');
    const recipientPick = document.querySelector('#pick-recipient-address');
    const pengirimInput = document.querySelector('#seller-pengirim-nama');
    const penerimaNamaInput = document.querySelector('#seller-penerima-nama');
    const penerimaTelpInput = document.querySelector('#seller-penerima-telp');
    const alamatInput = document.querySelector('#seller-alamat-tujuan');
    const zoneEl = document.querySelector('#seller-zone-id');
    const layananEl = document.querySelector('#seller-layanan');
    const beratEl = document.querySelector('#seller-berat');
    const codCheck = document.querySelector('#seller-is-cod');
    const codFields = document.querySelector('#seller-cod-fields');
    const codNominalEl = document.querySelector('#seller-cod-nominal');
    const estTotalEl = document.querySelector('#seller-est-total');
    const estCodEl = document.querySelector('#seller-est-cod');
    const resultBanner = document.querySelector('#seller-create-result');
    const submitBtn = document.querySelector('#btn-seller-create');

    let lastTotal = 0;
    let estRaf = 0;

    const animateSellerTotal = (val) => {
      const target = Number(val || 0);
      if (estRaf) cancelAnimationFrame(estRaf);
      if (prefersReducedMotion) {
        estTotalEl.textContent = formatRupiah(target);
        lastTotal = target;
        return;
      }
      const startVal = lastTotal;
      const startTime = performance.now();
      const tick = (now) => {
        const progress = Math.min(1, (now - startTime) / 360);
        const eased = 1 - Math.pow(1 - progress, 3);
        estTotalEl.textContent = formatRupiah(Math.round(startVal + (target - startVal) * eased));
        if (progress < 1) {
          estRaf = requestAnimationFrame(tick);
        } else {
          estTotalEl.textContent = formatRupiah(target);
          lastTotal = target;
          estTotalEl.classList.remove('is-updated');
          void estTotalEl.offsetWidth;
          estTotalEl.classList.add('is-updated');
          estRaf = 0;
        }
      };
      estRaf = requestAnimationFrame(tick);
    };

    const syncCodState = () => {
      const active = Boolean(codCheck?.checked);
      if (codFields) codFields.hidden = !active;
      if (codNominalEl) codNominalEl.required = active;
      if (estCodEl) {
        const nominal = Number(codNominalEl?.value || 0);
        estCodEl.textContent = active
          ? nominal > 0
            ? `COD (${formatRupiah(nominal)})`
            : 'COD Aktif'
          : 'Non-COD';
      }
    };

    codCheck?.addEventListener('change', syncCodState);
    codNominalEl?.addEventListener('input', syncCodState);
    syncCodState();

    senderPick?.addEventListener('change', () => {
      const opt = senderPick.selectedOptions?.[0];
      if (opt && opt.dataset.nama && pengirimInput) {
        pengirimInput.value = opt.dataset.nama;
      }
    });

    const applyRecipientOption = (opt) => {
      if (!opt || !opt.value) return;
      if (penerimaNamaInput && opt.dataset.nama) penerimaNamaInput.value = opt.dataset.nama;
      if (penerimaTelpInput && opt.dataset.telp) penerimaTelpInput.value = opt.dataset.telp;
      if (alamatInput && opt.dataset.alamat) alamatInput.value = opt.dataset.alamat;
      if (zoneEl && opt.dataset.zone && opt.dataset.zone !== '0') {
        zoneEl.value = opt.dataset.zone;
        updateEstimate();
      }
    };

    recipientPick?.addEventListener('change', () => {
      applyRecipientOption(recipientPick.selectedOptions?.[0]);
    });

    const updateEstimate = async () => {
      const zoneId = zoneEl.value;
      const layanan = layananEl.value;
      const berat = Number(beratEl.value);

      if (!zoneId || !layanan || !berat || berat <= 0) {
        if (estRaf) cancelAnimationFrame(estRaf);
        lastTotal = 0;
        document.querySelector('#seller-est-weight').textContent = '- kg';
        document.querySelector('#seller-est-rate').textContent = 'Rp -';
        estTotalEl.textContent = 'Rp -';
        document.querySelector('#seller-est-eta').textContent = '-';
        return;
      }

      try {
        const params = new URLSearchParams({ zone_id: zoneId, layanan, berat: String(berat) });
        const res = await requestJson(`/api/seller/rates/estimate?${params.toString()}`);
        const d = res.data;
        document.querySelector('#seller-est-weight').textContent = `${d.berat_dihitung} kg`;
        document.querySelector('#seller-est-rate').textContent = formatRupiah(d.tarif_per_kg);
        animateSellerTotal(d.ongkir);
        document.querySelector('#seller-est-eta').textContent = `${d.estimasi_tiba} (${d.estimasi_hari} hari)`;
        document.querySelector('#seller-est-note').textContent = 'Estimasi ongkir dihitung otomatis dari tarif server.';
      } catch (err) {
        lastTotal = 0;
        estTotalEl.textContent = 'Belum tersedia';
        document.querySelector('#seller-est-note').textContent = err.message;
      }
    };

    if (recipientPick && Number(recipientPick.dataset.preselect || 0) > 0) {
      applyRecipientOption(recipientPick.selectedOptions?.[0]);
    }

    zoneEl.addEventListener('change', updateEstimate);
    layananEl.addEventListener('change', updateEstimate);
    beratEl.addEventListener('input', updateEstimate);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(form)) return;

      setButtonLoading(submitBtn, true, 'Menerbitkan Resi...');
      resultBanner.hidden = true;

      try {
        const res = await requestJson('/api/seller/shipments', {
          method: 'POST',
          body: new FormData(form),
        });
        const created = res.data;
        const codText = Number(created.is_cod || 0) === 1 ? ` · COD ${formatRupiah(created.cod_nominal)}` : '';
        resultBanner.hidden = false;
        resultBanner.className = 'alert alert-success';
        resultBanner.innerHTML = `
          <span class="alert-icon" aria-hidden="true">✓</span>
          <div style="flex:1;">
            <strong>Resi Seller Terbit: <span class="mono-text">${escapeHtml(created.no_resi)}</span></strong>
            <div>Ongkir: ${formatRupiah(created.ongkir)}${escapeHtml(codText)} · Estimasi Tiba: ${escapeHtml(created.estimasi_tiba)}</div>
          </div>
          <button type="button" class="btn-pill btn-dark btn-sm js-created-print" data-id="${created.id}">Cetak Label Resi</button>`;

        resultBanner.querySelector('.js-created-print')?.addEventListener('click', () => {
          openSellerPrintModal(created.id);
        });

        form.reset();
        beratEl.value = '1.0';
        syncCodState();
        updateEstimate();
        showToast(res.message, 'success');
        spawnCelebrationSparks(submitBtn);
      } catch (err) {
        resultBanner.hidden = false;
        resultBanner.className = 'alert alert-error';
        resultBanner.innerHTML = `<span class="alert-icon" aria-hidden="true">!</span><span>${escapeHtml(err.message)}</span>`;
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });
  };

  // 16. Riwayat & Cetak Label Resi Seller (/seller/shipments)
  const initSellerShipments = () => {
    const app = document.querySelector('#seller-shipments-app');
    if (!app) return;

    const filterForm = document.querySelector('#seller-shipments-filter');
    const qInput = document.querySelector('#seller-filter-q');
    const statusSelect = document.querySelector('#seller-filter-status');
    const codSelect = document.querySelector('#seller-filter-cod');
    const resetBtn = document.querySelector('#seller-filter-reset');
    const tbody = document.querySelector('#seller-shipments-tbody');
    const countInfo = document.querySelector('#seller-shipments-count');
    const pagination = document.querySelector('#seller-shipments-pagination');
    const statusPills = document.querySelectorAll('.js-seller-status-pill');

    let currentPage = 1;
    let timer = null;

    const syncPills = (val) => {
      statusPills.forEach((pill) => {
        const active = (pill.dataset.status || '') === val;
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', String(active));
      });
    };

    const loadShipments = async (page = 1) => {
      currentPage = page;
      renderSkeletonRows(tbody, 6, 4);

      const params = new URLSearchParams({
        q: qInput.value.trim(),
        status: statusSelect.value,
        cod: codSelect.value,
        page: String(currentPage),
        per_page: '8',
      });

      try {
        const res = await requestJson(`/api/seller/shipments?${params.toString()}`);
        const { items, total, total_pages: totalPages } = res.data;
        countInfo.textContent = `Total ${total} paket ditemukan`;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Belum ada paket yang sesuai filter.</td></tr>';
          renderPagination(pagination, 1, 1, loadShipments);
          return;
        }

        tbody.innerHTML = items
          .map((item, idx) => {
            const payBadge =
              Number(item.is_cod || 0) === 1
                ? `<span class="cod-badge">COD ${formatRupiah(item.cod_nominal)}</span>`
                : '<span class="action-pill">Non-COD</span>';

            return `
              <tr class="stagger-item" style="--stagger:${idx};">
                <th scope="row" class="mono-text">${escapeHtml(item.no_resi)}</th>
                <td>
                  <strong>${escapeHtml(item.nama_barang)}</strong>
                  <div class="hint">Penerima: ${escapeHtml(item.penerima_nama)} · ${escapeHtml(item.berat)} kg</div>
                </td>
                <td>
                  <div>${escapeHtml(item.nama_zona)}</div>
                  <div class="mono-text hint">${escapeHtml(item.layanan)} · ${formatRupiah(item.ongkir)}</div>
                </td>
                <td>${payBadge}</td>
                <td>${renderStatusBadge(item.status_terakhir)}</td>
                <td>
                  <div class="table-actions">
                    <button type="button" class="btn-pill btn-surface btn-sm js-seller-detail" data-id="${item.id}">Detail</button>
                    <button type="button" class="btn-pill btn-neon-lime btn-sm js-seller-print" data-id="${item.id}">Cetak Resi</button>
                  </div>
                </td>
              </tr>`;
          })
          .join('');

        renderPagination(pagination, currentPage, totalPages, loadShipments);
      } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escapeHtml(err.message)}</td></tr>`;
      }
    };

    statusPills.forEach((pill) => {
      pill.addEventListener('click', () => {
        const val = pill.dataset.status || '';
        statusSelect.value = val;
        syncPills(val);
        loadShipments(1);
      });
    });

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      loadShipments(1);
    });
    qInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => loadShipments(1), 260);
    });
    statusSelect.addEventListener('change', () => {
      syncPills(statusSelect.value);
      loadShipments(1);
    });
    codSelect.addEventListener('change', () => loadShipments(1));
    resetBtn.addEventListener('click', () => {
      filterForm.reset();
      syncPills('');
      loadShipments(1);
    });

    tbody.addEventListener('click', (e) => {
      const detailBtn = e.target.closest('.js-seller-detail');
      if (detailBtn) {
        openDetailModal(`/api/seller/shipments/${detailBtn.dataset.id}`);
        return;
      }
      const printBtn = e.target.closest('.js-seller-print');
      if (printBtn) {
        openSellerPrintModal(printBtn.dataset.id);
      }
    });

    loadShipments(1);
  };

  // 17. Buku Alamat Seller (/seller/addresses)
  const initSellerAddresses = () => {
    const app = document.querySelector('#seller-addresses-app');
    if (!app) return;

    const form = document.querySelector('#seller-address-form');
    const submitBtn = document.querySelector('#btn-save-address');
    const listEl = document.querySelector('#seller-address-list');
    const countEl = document.querySelector('#seller-addresses-count');
    const typePills = document.querySelectorAll('.js-address-type-pill');
    const deleteDialog = document.querySelector('#modal-delete-address');
    const deleteText = document.querySelector('#delete-address-confirm-text');

    let currentType = '';

    const loadAddresses = async () => {
      try {
        const params = new URLSearchParams();
        if (currentType) params.set('tipe', currentType);
        const res = await requestJson(`/api/seller/addresses?${params.toString()}`);
        const items = res.data.items || [];
        countEl.textContent = `${items.length} alamat tersimpan`;

        if (!items.length) {
          listEl.innerHTML = '<p class="hint">Belum ada alamat tersimpan untuk kategori ini.</p>';
          return;
        }

        listEl.innerHTML = items
          .map((addr, idx) => {
            const defaultBadge = Number(addr.is_default || 0) === 1 ? '<span class="pill-tag pill-lime">Utama</span>' : '';
            const sendLink =
              addr.tipe === 'penerima'
                ? `<a href="${escapeHtml(apiUrl('/seller/shipments/create?address_id=' + addr.id))}" class="btn-pill btn-surface btn-sm">Kirim ke Alamat Ini</a>`
                : '';

            return `
              <article class="address-card stagger-item" style="--stagger:${idx};">
                <div class="address-card-head">
                  <div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                    <span class="action-pill">${addr.tipe === 'pengirim' ? 'Pengirim' : 'Penerima'}</span>
                    ${defaultBadge}
                  </div>
                  <button type="button" class="btn-pill btn-danger btn-sm js-delete-address" data-id="${addr.id}" data-label="${escapeHtml(addr.label)}">Hapus</button>
                </div>
                <h3>${escapeHtml(addr.label)}</h3>
                <p class="address-contact"><strong>${escapeHtml(addr.nama_kontak)}</strong> · <span class="mono-text">${escapeHtml(addr.telepon)}</span></p>
                <p class="hint">${escapeHtml(addr.alamat)}</p>
                <div class="address-card-foot">
                  <span class="hint">${escapeHtml(addr.nama_zona || 'Zona belum diatur')}</span>
                  ${sendLink}
                </div>
              </article>`;
          })
          .join('');
      } catch (err) {
        showToast(err.message, 'error');
      }
    };

    typePills.forEach((pill) => {
      pill.addEventListener('click', () => {
        currentType = pill.dataset.tipe || '';
        typePills.forEach((p) => {
          const active = (p.dataset.tipe || '') === currentType;
          p.classList.toggle('is-active', active);
          p.setAttribute('aria-pressed', String(active));
        });
        loadAddresses();
      });
    });

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateFormClientSide(form)) return;

      setButtonLoading(submitBtn, true, 'Menyimpan...');
      try {
        const res = await requestJson('/api/seller/addresses', {
          method: 'POST',
          body: new FormData(form),
        });
        form.reset();
        showToast(res.message, 'success');
        spawnCelebrationSparks(submitBtn);
        loadAddresses();
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    listEl?.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-delete-address');
      if (!btn || !deleteDialog) return;
      deleteDialog.dataset.targetId = btn.dataset.id || '';
      if (deleteText) {
        deleteText.textContent = `Hapus alamat "${btn.dataset.label || ''}" dari Buku Alamat?`;
      }
      deleteDialog.returnValue = '';
      deleteDialog.showModal();
    });

    deleteDialog?.addEventListener('close', async () => {
      const action = deleteDialog.returnValue;
      const targetId = deleteDialog.dataset.targetId;
      deleteDialog.returnValue = '';
      deleteDialog.dataset.targetId = '';
      if (action !== 'confirm' || !targetId) return;

      try {
        const res = await requestJson(`/api/seller/addresses/${targetId}/delete`, {
          method: 'POST',
        });
        showToast(res.message, 'success');
        loadAddresses();
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    initMotionSystem();
    setupThemeToggle();
    setupSidebar();
    setupDialogs();
    setupAccessibleValidation();
    animateCounters();
    setupPrintLabelTrigger();

    initPublicNavbar();
    initHeroWidgetTabs();
    initPublicTracking();
    initPublicRateChecker();
    initPublicDropPoints();
    initLoginForm();
    initAdminDashboard();
    initAdminCouriers();
    initAdminShipments();
    initCreateShipment();
    initAdminArchives();
    initAdminLogs();
    initKurirDashboard();
    initKurirHistory();
    initSellerDashboard();
    initSellerCreateShipment();
    initSellerShipments();
    initSellerAddresses();
  });
})();
