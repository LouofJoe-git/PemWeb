<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Halaman masuk khusus operator dan pengelola mesin kiosk Cepatik untuk memantau antrean cetak, pengantaran kampus, dan pesan pelanggan.">
  <meta name="robots" content="noindex, nofollow">
  <title>Masuk Operator &amp; Admin — Cepatik</title>
  <link rel="canonical" href="<?= htmlspecialchars(url('/login')); ?>">

  <link rel="icon" type="image/svg+xml" href="/assets/images/icon.svg">
  <link rel="icon" type="image/png" href="/assets/images/icon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script>(function(){try{var m=localStorage.getItem('cepatik_theme')||'auto';var d=m==='dark'||(m==='auto'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');document.documentElement.setAttribute('data-theme-mode',m);}catch(e){}})();</script>
  <link rel="preload" href="/assets/css/style.css" as="style">
  <link rel="stylesheet" href="/assets/css/style.css">

  <script>
    window.LARAVEL_DB_KIOSKS = <?= json_encode($kiosks->map(fn($k) => [
        'id' => $k->slug,
        'nama' => $k->name,
        'nama_lengkap' => $k->name,
        'lokasi' => $k->location,
        'status' => $k->is_online ? 'online' : 'offline',
    ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>

  <script src="/assets/js/theme.js" defer></script>
  <script src="/db/database.js" defer></script>
</head>

<body class="login-body">

  <header class="login-header-nav">
    <a href="/" class="logo" title="Kembali ke Beranda Cepatik">
      <img src="/assets/images/logo.svg" alt="Logo Cepatik — Layanan Cetak Kampus" width="180" height="44" fetchpriority="high" decoding="async">
    </a>

    <div style="display: flex; align-items: center; gap: 8px;">
      <button type="button" class="btn-theme-toggle" data-theme-toggle="1" title="Ubah tema tampilan">
        <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
        <span class="theme-toggle-label">Auto</span>
      </button>
      <a href="/" class="btn btn-cek" style="font-size: 12px; padding: 7px 16px;">
        <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        <span>Kembali ke Beranda</span>
      </a>
    </div>
  </header>

  <main class="login-main">
    <div class="login-card">

      <div class="login-card-head">
        <h1>Masuk Operator &amp; Admin</h1>
        <p>Gunakan akun operator atau admin untuk mengelola antrean cetak, pengantaran kampus, dan pesan pelanggan.</p>
      </div>

      <div id="loginErrorAlert" class="login-alert-error" role="alert" style="display: none;">
        <span id="loginErrorText">Email atau kata sandi tidak valid.</span>
      </div>

      <form id="formAdminLogin" class="login-form">

        <div class="form-field">
          <label for="selectKioskLocation" class="form-label">
            <span>Lokasi Penugasan</span>
          </label>
          <div class="form-input-wrap">
            <select id="selectKioskLocation" class="form-select-control" required style="padding-left: 14px;">
              <option value="all" selected>Super Admin (Semua Lokasi Kiosk)</option>
              <?php foreach ($kiosks as $kiosk): ?>
              <option value="<?= htmlspecialchars($kiosk->slug); ?>">
                <?= htmlspecialchars($kiosk->kiosk_code); ?> — <?= htmlspecialchars($kiosk->name); ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label for="inputEmail" class="form-label">
            <span>Email Operator / Admin</span>
          </label>
          <div class="form-input-wrap">
            <input type="email" id="inputEmail" class="form-input-control" placeholder="admin@cepatik.id" required autocomplete="email" style="padding-left: 14px;">
          </div>
        </div>

        <div class="form-field">
          <label for="inputPassword" class="form-label">
            <span>Kata Sandi</span>
          </label>
          <div class="form-input-wrap">
            <input type="password" id="inputPassword" class="form-input-control" placeholder="Masukkan kata sandi" required autocomplete="current-password" style="padding-left: 14px;">
            <button type="button" class="btn-toggle-password" id="btnTogglePassword" title="Lihat atau sembunyikan kata sandi">
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
        </div>

        <div class="login-options-row">
          <label class="remember-checkbox">
            <input type="checkbox" id="checkRemember" checked>
            <span>Ingat sesi di peramban ini</span>
          </label>
        </div>

        <button type="submit" class="btn-login-submit" id="btnLoginSubmit">
          <span>Masuk ke Panel Operasional</span>
        </button>

      </form>

    </div>
  </main>

  <footer class="login-footer-text">
    © 2026 Cepatik Kampus UMM · Panel Operasional Kiosk
  </footer>

  <script>
    function getApiBase() {
      return '/api';
    }

    function getAdminPageUrl() {
      return '/admin';
    }

    function getKioskTitle(kioskId) {
      if (kioskId === 'all') return 'Semua Titik Kampus';
      if (window.CepatikDB) {
        const found = window.CepatikDB.getKiosks().find(k => k.id === kioskId);
        if (found) return found.nama_lengkap || found.nama;
      }
      return 'Mesin Kiosk Cepatik';
    }

    const btnTogglePassword = document.getElementById('btnTogglePassword');
    const inputPassword = document.getElementById('inputPassword');
    if (btnTogglePassword && inputPassword) {
      btnTogglePassword.addEventListener('click', function () {
        inputPassword.type = inputPassword.type === 'password' ? 'text' : 'password';
      });
    }

    async function processJwtLogin(kioskId, email, password, remember) {
      const loginErrorAlert = document.getElementById('loginErrorAlert');
      const loginErrorText = document.getElementById('loginErrorText');
      const btnSubmit = document.getElementById('btnLoginSubmit');

      if (loginErrorAlert) loginErrorAlert.style.display = 'none';
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span>Memverifikasi Akun...</span>';
      }

      try {
        const res = await fetch(getApiBase() + '/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ email, password })
        });

        const data = await res.json();

        if (!res.ok || !data.access_token) {
          if (loginErrorAlert) {
            loginErrorAlert.style.display = 'flex';
            loginErrorText.textContent = data.message || 'Email atau kata sandi tidak sesuai.';
          }
          if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<span>Masuk ke Panel Operasional</span>';
          }
          return;
        }

        const user = data.user || {};
        const isSuperAdmin = String(user.role || '').toLowerCase().indexOf('super') !== -1;
        const selectedKiosk = isSuperAdmin ? (kioskId || 'all') : (user.kiosk_slug || kioskId || 'umm_perpus');
        const kioskTitle = getKioskTitle(selectedKiosk);

        const sessionData = {
          isLoggedIn: true,
          username: user.email || email,
          nama: user.name || 'Admin Cepatik',
          displayName: user.name || 'Admin Cepatik',
          role: user.role || 'Super Admin',
          kioskId: selectedKiosk,
          kioskName: kioskTitle,
          kioskTitle: kioskTitle,
          jwtToken: data.access_token
        };

        try {
          sessionStorage.setItem('cepatik_admin_session', JSON.stringify(sessionData));
          sessionStorage.setItem('cepatik_jwt_token', data.access_token);
          if (remember) {
            localStorage.setItem('cepatik_admin_session', JSON.stringify(sessionData));
            localStorage.setItem('cepatik_jwt_token', data.access_token);
          } else {
            localStorage.removeItem('cepatik_admin_session');
            localStorage.removeItem('cepatik_jwt_token');
          }
        } catch (err) {}

        setTimeout(function () {
          window.location.href = getAdminPageUrl();
        }, 250);
      } catch (err) {
        if (loginErrorAlert) {
          loginErrorAlert.style.display = 'flex';
          loginErrorText.textContent = 'Tidak dapat terhubung ke server. Pastikan server utama sedang berjalan.';
        }
        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.innerHTML = '<span>Masuk ke Panel Operasional</span>';
        }
      }
    }

    const formLogin = document.getElementById('formAdminLogin');
    if (formLogin) {
      formLogin.addEventListener('submit', function (e) {
        e.preventDefault();
        const kioskId = document.getElementById('selectKioskLocation').value;
        const email = document.getElementById('inputEmail').value.trim();
        const password = document.getElementById('inputPassword').value;
        const remember = document.getElementById('checkRemember').checked;
        processJwtLogin(kioskId, email, password, remember);
      });
    }
  </script>

</body>

</html>
