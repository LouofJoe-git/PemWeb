<?php
/**
 * View: resources/views/admin/login.blade.php (Week 11)
 * Modul Frontend & JWT Integration (Zahra Zusseta Stiawan)
 * Portal Masuk Operator & Admin Kiosk terhubung langsung ke endpoint `POST /api/login` (AuthController -> JWT).
 */
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Portal Masuk Admin & Operator Kiosk Mandiri Cepatik Cloud Printing (Week 11 — JWT Authentication).">
  <title>Login Operator &amp; Admin (Week 11 · JWT Auth) - Cepatik Cloud Printing</title>

  <link rel="icon" type="image/svg+xml" href="assets/images/icon.svg">
  <link rel="icon" type="image/png" href="assets/images/icon.png">
  <link rel="shortcut icon" href="favicon.ico">
  <link rel="stylesheet" href="assets/css/style.css">

  <script>
    window.LARAVEL_DB_KIOSKS = <?= json_encode($kiosks->map(fn($k) => [
        'id' => $k->slug,
        'nama' => $k->name,
        'nama_lengkap' => $k->name,
        'lokasi' => $k->location,
        'status' => $k->is_online ? 'online' : 'offline',
    ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>

  <script src="db/database.js" defer></script>
</head>

<body class="login-body">

  <div class="login-hero-glow"></div>

  <header class="login-header-nav">
    <a href="index.php" class="logo" title="Kembali ke Beranda Cepatik">
      <img src="assets/images/logo.svg" alt="Logo Cepatik">
    </a>

    <a href="index.php" class="btn btn-cek" style="font-size: 12px; padding: 7px 16px;">
      <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Beranda</span>
    </a>
  </header>

  <main class="login-main">
    <div class="login-card">

      <div class="login-card-head">
        <div class="login-badge-pill">
          <span class="status-dot"></span>
          <span>JWT Authentication (Week 11 · POST /api/login)</span>
        </div>
        <h1>Portal Operator &amp; Admin</h1>
        <p>Autentikasi ke tabel <code>users</code> untuk mendapatkan <strong>JWT Bearer Token</strong></p>
      </div>

      <!-- Alert Pesan Kesalahan -->
      <div id="loginErrorAlert" class="login-alert-error" role="alert" style="display: none;">
        <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span id="loginErrorText">Email atau kata sandi tidak valid.</span>
      </div>

      <!-- Form Login JWT -->
      <form id="formAdminLogin" class="login-form">

        <div class="form-field">
          <label for="selectKioskLocation" class="form-label">
            <span>Lokasi Penugasan / Peran Kiosk</span>
            <span style="font-size: 11px; color: var(--primary); font-weight: 600;">Eloquent: Kiosk::all()</span>
          </label>
          <div class="form-input-wrap">
            <svg class="icon form-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
              <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <select id="selectKioskLocation" class="form-select-control" required>
              <option value="all" selected>⭐ Super Admin (Semua Lokasi Kiosk)</option>
              <?php foreach ($kiosks as $kiosk): ?>
                <option value="<?= htmlspecialchars($kiosk->slug); ?>">
                  📍 <?= htmlspecialchars($kiosk->kiosk_code); ?> - <?= htmlspecialchars($kiosk->name); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label for="inputEmail" class="form-label">
            <span>Email Akun (Tabel <code>users</code>)</span>
            <span style="font-size: 11px; color: var(--text-muted);">admin@cepatik.id / user@example.com</span>
          </label>
          <div class="form-input-wrap">
            <svg class="icon form-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <input type="email" id="inputEmail" class="form-input-control" placeholder="admin@cepatik.id" value="admin@cepatik.id" required autocomplete="email">
          </div>
        </div>

        <div class="form-field">
          <label for="inputPassword" class="form-label">
            <span>Kata Sandi</span>
            <span style="font-size: 11px; color: var(--text-muted);">Default: cepatik2026</span>
          </label>
          <div class="form-input-wrap">
            <svg class="icon form-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <input type="password" id="inputPassword" class="form-input-control" placeholder="Masukkan kata sandi..." value="cepatik2026" required autocomplete="current-password">
            <button type="button" class="btn-toggle-password" id="btnTogglePassword" title="Lihat/Sembunyikan kata sandi">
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
            <span>Simpan JWT Token di peramban ini</span>
          </label>
          <span style="color: var(--text-muted); font-size: 11px;">HS256 Signed JWT</span>
        </div>

        <button type="submit" class="btn-login-submit" id="btnLoginSubmit">
          <span>Masuk &amp; Terbitkan Token JWT</span>
          <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </button>

      </form>

      <!-- 1-Click Demo Shortcut Login (Menggunakan Akun Real di Database Tabel `users`) -->
      <div class="login-demo-box">
        <div class="login-demo-title">Pintasan Login JWT 1-Klik (Verifikasi Database)</div>
        <div class="login-demo-grid">
          <button type="button" class="btn-demo-quick" onclick="quickLogin('all', 'admin@cepatik.id', 'cepatik2026')">
            <span>👑 Super Admin</span>
            <small>admin@cepatik.id</small>
          </button>
          <button type="button" class="btn-demo-quick" onclick="quickLogin('umm_perpus', 'operator@cepatik.id', 'cepatik2026')">
            <span>📍 Operator Perpus</span>
            <small>operator@cepatik.id</small>
          </button>
          <button type="button" class="btn-demo-quick" onclick="quickLogin('all', 'user@example.com', 'password')">
            <span>🧪 Akun Slide Demo</span>
            <small>user@example.com</small>
          </button>
          <button type="button" class="btn-demo-quick" onclick="quickLogin('all', 'admin@cepatik.id', 'salah123')">
            <span>❌ Uji Password Salah</span>
            <small>Memicu HTTP 401</small>
          </button>
        </div>
      </div>

    </div>
  </main>

  <footer class="login-footer-text">
    © 2026 PT Cepatik Teknologi Nusantara · Week 11 · JWT Authentication &amp; Protected RESTful API
  </footer>

  <script>
    function getApiBase() {
      return window.location.pathname.indexOf('/Week11/') !== -1 ? '/Week11/api' : '/api';
    }

    function getKioskTitle(kioskId) {
      if (kioskId === 'all') return 'Semua Titik Kampus (Pusat)';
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
        btnSubmit.innerHTML = '<span>⏳ Memverifikasi User &amp; Membuat Token JWT...</span>';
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
            loginErrorText.textContent = `HTTP ${res.status}: ${data.message || 'Login gagal.'}`;
          }
          if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<span>Masuk &amp; Terbitkan Token JWT</span>';
          }
          return;
        }

        const user = data.user || {};
        const selectedKiosk = kioskId || user.kiosk_slug || 'all';
        const kioskTitle = getKioskTitle(selectedKiosk);

        const sessionData = {
          isLoggedIn: true,
          username: user.email || email,
          nama: user.name || 'Admin Pusat Cepatik',
          displayName: user.name || 'Admin Pusat Cepatik',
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
          window.location.href = 'admin.php';
        }, 350);
      } catch (err) {
        if (loginErrorAlert) {
          loginErrorAlert.style.display = 'flex';
          loginErrorText.textContent = 'Gagal terhubung ke endpoint POST /api/login.';
        }
        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.innerHTML = '<span>Masuk &amp; Terbitkan Token JWT</span>';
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

    function quickLogin(kioskId, email, password) {
      document.getElementById('selectKioskLocation').value = kioskId;
      document.getElementById('inputEmail').value = email;
      document.getElementById('inputPassword').value = password;
      processJwtLogin(kioskId, email, password, true);
    }
  </script>

</body>

</html>
