(function () {
  const STORAGE_KEY = 'cepatik_theme';
  const MODES = ['auto', 'light', 'dark'];
  const LABELS = { auto: 'Auto', light: 'Terang', dark: 'Gelap' };
  const TITLES = {
    auto: 'Tema: Otomatis ikut perangkat (klik untuk ubah)',
    light: 'Tema: Mode Terang (klik untuk ubah)',
    dark: 'Tema: Mode Gelap (klik untuk ubah)'
  };
  const ICONS = {
    auto: '<svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>',
    light: '<svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>',
    dark: '<svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>'
  };

  const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function getStoredMode() {
    try {
      const saved = localStorage.getItem(STORAGE_KEY);
      return MODES.indexOf(saved) !== -1 ? saved : 'auto';
    } catch (e) {
      return 'auto';
    }
  }

  function resolveTheme(mode) {
    if (mode === 'dark') return 'dark';
    if (mode === 'light') return 'light';
    return mediaQuery && mediaQuery.matches ? 'dark' : 'light';
  }

  function syncLogos(resolved) {
    const targetSrc = resolved === 'dark' ? '/assets/images/logo-dark.svg' : '/assets/images/logo.svg';
    document.querySelectorAll('img[src*="logo.svg"], img[src*="logo-dark.svg"]').forEach(function (img) {
      if (img.getAttribute('src') !== targetSrc) {
        img.setAttribute('src', targetSrc);
      }
    });
  }

  function syncControls(mode) {
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      const compact = btn.getAttribute('data-theme-compact') === '1';
      btn.setAttribute('title', TITLES[mode]);
      btn.setAttribute('aria-label', TITLES[mode]);
      btn.innerHTML = compact
        ? ICONS[mode]
        : ICONS[mode] + '<span class="theme-toggle-label">' + LABELS[mode] + '</span>';
    });

    document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
      const isMatch = btn.getAttribute('data-theme-choice') === mode;
      btn.classList.toggle('is-active', isMatch);
      btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
    });
  }

  function applyTheme(mode, persist) {
    const safeMode = MODES.indexOf(mode) !== -1 ? mode : 'auto';
    const resolved = resolveTheme(safeMode);
    document.documentElement.setAttribute('data-theme', resolved);
    document.documentElement.setAttribute('data-theme-mode', safeMode);

    if (persist) {
      try {
        localStorage.setItem(STORAGE_KEY, safeMode);
      } catch (e) {}
    }

    syncLogos(resolved);
    syncControls(safeMode);
  }

  window.setCepatikTheme = function (mode) {
    applyTheme(mode, true);
  };

  window.cycleCepatikTheme = function () {
    const current = getStoredMode();
    const next = MODES[(MODES.indexOf(current) + 1) % MODES.length];
    applyTheme(next, true);
  };

  document.addEventListener('DOMContentLoaded', function () {
    applyTheme(getStoredMode(), false);

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.cycleCepatikTheme();
      });
    });

    document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.setCepatikTheme(btn.getAttribute('data-theme-choice'));
      });
    });
  });

  if (mediaQuery) {
    const onSystemChange = function () {
      if (getStoredMode() === 'auto') {
        applyTheme('auto', false);
      }
    };
    if (typeof mediaQuery.addEventListener === 'function') {
      mediaQuery.addEventListener('change', onSystemChange);
    } else if (typeof mediaQuery.addListener === 'function') {
      mediaQuery.addListener(onSystemChange);
    }
  }

  window.addEventListener('storage', function (e) {
    if (e.key === STORAGE_KEY) {
      applyTheme(getStoredMode(), false);
    }
  });
})();
