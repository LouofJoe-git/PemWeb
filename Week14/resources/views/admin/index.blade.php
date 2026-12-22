<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Panel operasional Cepatik untuk memantau antrean cetak pelanggan, memperbarui status pengerjaan, dan mengecek stok kertas mesin kiosk secara langsung.">
  <meta name="robots" content="noindex, nofollow">
  <title>Panel Admin Kiosk — Cepatik</title>
  <link rel="canonical" href="<?= htmlspecialchars(url('/admin')); ?>">

  <link rel="icon" type="image/svg+xml" href="assets/images/icon.svg">
  <link rel="icon" type="image/png" href="assets/images/icon.png">
  <link rel="shortcut icon" href="favicon.ico">

  <link rel="preload" href="assets/css/style.css" as="style">
  <link rel="stylesheet" href="assets/css/style.css">

  <script>
    window.LARAVEL_DB_KIOSKS = <?= json_encode($kiosks->map(fn($k) => [
        'id' => $k->slug,
        'db_id' => $k->id,
        'kiosk_code' => $k->kiosk_code,
        'nama' => $k->name,
        'nama_lengkap' => $k->name,
        'lokasi' => $k->location,
        'a4_percentage' => $k->a4_percentage,
        'f4_percentage' => $k->f4_percentage,
        'is_online' => (bool) $k->is_online,
        'status' => $k->is_online ? 'online' : 'offline',
    ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>

  <!-- Script Panel Admin Real-Time -->
  <script src="assets/js/admin.js" defer></script>

  <style>
    .kiosk-grid-section {
      margin-bottom: 24px;
    }

    .kiosk-grid-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 16px;
      padding: 20px 24px;
    }

    .kiosk-ssr-card {
      background: #FFFFFF;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 16px;
      box-shadow: var(--shadow-sm);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 12px;
      transition: all 0.2s ease;
    }

    .kiosk-ssr-card:hover {
      border-color: var(--peach);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .kiosk-ssr-card.is-offline {
      opacity: 0.85;
      background: #FDFBF7;
    }

    .kiosk-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .kiosk-card-id {
      font-size: 11px;
      font-family: var(--font-mono);
      font-weight: 800;
      color: var(--text-muted);
      background: #F4F1EB;
      padding: 2px 6px;
      border-radius: 4px;
    }

    .kiosk-badge-status {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      font-size: 11px;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 999px;
    }

    .kiosk-badge-status.status-online {
      background: #ECFDF5;
      color: #065F46;
      border: 1px solid #A7F3D0;
    }

    .kiosk-badge-status.status-offline {
      background: #FEF2F2;
      color: #991B1B;
      border: 1px solid #FECACA;
    }

    .kiosk-location-title {
      font-size: 13.5px;
      font-weight: 800;
      color: var(--text-dark);
      margin: 4px 0 0;
    }

    .kiosk-hardware-mini {
      display: flex;
      flex-direction: column;
      gap: 8px;
      padding: 8px 0;
      border-top: 1px solid #F1ECE6;
      border-bottom: 1px solid #F1ECE6;
    }

    .kiosk-bar-item {
      font-size: 11px;
      font-family: var(--font-mono);
    }

    .kiosk-bar-label {
      display: flex;
      justify-content: space-between;
      margin-bottom: 2px;
    }

    .kiosk-bar-track {
      width: 100%;
      height: 5px;
      background: #EBE6DF;
      border-radius: 999px;
      overflow: hidden;
    }

    .kiosk-bar-fill {
      height: 100%;
      border-radius: 999px;
      transition: width 0.3s ease;
    }

    .fill-emerald {
      background: #10B981;
    }

    .fill-amber {
      background: #F59E0B;
    }

    .fill-rose {
      background: #EF4444;
    }

    .kiosk-footer-info {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 11px;
      color: var(--text-muted);
    }

    .crud-form-body {
      padding: 20px 24px 24px;
      background: #FFFFFF;
      border-radius: 0 0 var(--radius-lg) var(--radius-lg);
    }

    .crud-form-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }

    .crud-field.span-2 {
      grid-column: span 2;
    }

    @media (max-width: 992px) {
      .crud-form-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .crud-field.span-2 {
        grid-column: span 2;
      }
    }

    @media (max-width: 576px) {
      .crud-form-grid {
        grid-template-columns: 1fr;
      }

      .crud-field.span-2 {
        grid-column: span 1;
      }
    }

    .crud-field label {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12px;
      font-weight: 800;
      color: var(--text-dark);
      margin-bottom: 6px;
    }

    .crud-field input,
    .crud-field select {
      width: 100%;
      height: 40px;
      padding: 8px 12px;
      border-radius: 10px;
      border: 1.5px solid var(--border-color);
      background: #FAF8F5;
      font-size: 13px;
      font-weight: 600;
      color: var(--text-dark);
      transition: all 0.2s ease;
      outline: none;
    }

    .crud-field input:focus,
    .crud-field select:focus {
      border-color: var(--primary);
      background: #FFFFFF;
      box-shadow: 0 0 0 3px rgba(217, 107, 79, 0.14);
    }

    .crud-field input.is-invalid {
      border-color: #DC2626;
      background: #FEF2F2;
    }

    .field-error-msg {
      color: #DC2626;
      font-size: 11.5px;
      font-weight: 700;
      margin-top: 5px;
    }

    .crud-form-footer {
      margin-top: 18px;
      padding-top: 16px;
      border-top: 1px dashed var(--border-color);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }

    .crud-duplex-toggle {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: #FAF6F0;
      border: 1px solid var(--border-color);
      padding: 8px 14px;
      border-radius: 10px;
      font-size: 12.5px;
      font-weight: 700;
      color: var(--text-dark);
      cursor: pointer;
    }

    .btn-crud-submit {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: linear-gradient(135deg, var(--primary) 0%, #C2593E 100%);
      color: #FFFFFF;
      border: none;
      padding: 10px 20px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(217, 107, 79, 0.25);
    }

    .laravel-flash-banner {
      background: #ECFDF5;
      border: 1px solid #A7F3D0;
      color: #065F46;
      padding: 12px 18px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 13px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
    }

    .laravel-error-banner {
      background: #FEF2F2;
      border: 1px solid #FECACA;
      color: #991B1B;
      padding: 12px 18px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 13px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
    }

    .admin-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(24, 24, 27, 0.52);
      backdrop-filter: blur(3px);
      z-index: 1200;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .admin-modal-backdrop.is-open {
      display: flex;
    }

    .admin-modal-dialog {
      width: 100%;
      max-width: 780px;
      max-height: 92vh;
      overflow-y: auto;
      background: #FFFFFF;
      border-radius: var(--radius-lg);
      border: 1px solid var(--border-color);
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.22);
    }

    .admin-modal-error {
      display: none;
      background: #FEF2F2;
      border: 1px solid #FECACA;
      color: #991B1B;
      padding: 10px 14px;
      border-radius: 10px;
      font-size: 12.5px;
      font-weight: 700;
      margin-bottom: 16px;
    }

    .admin-modal-error.show {
      display: block;
    }

    .admin-head-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn-add-order {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: linear-gradient(135deg, var(--primary) 0%, #C2593E 100%);
      color: #FFFFFF;
      border: none;
      padding: 8px 16px;
      border-radius: 10px;
      font-size: 12.5px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(217, 107, 79, 0.22);
      transition: transform 0.15s ease, opacity 0.15s ease;
    }

    .btn-add-order:hover {
      transform: translateY(-1px);
    }

    .admin-loading-row td {
      text-align: center;
      padding: 36px 16px;
      color: var(--text-muted);
      font-weight: 700;
      font-size: 13.5px;
    }
  </style>
</head>

<body class="admin-body">

  <!-- 1. TOPBAR ADMIN -->
  <aside class="admin-topbar">
    <div class="admin-topbar-info">
      <span class="admin-topbar-item">
        <span class="status-dot"></span>
        <span id="activeKioskTopbar"><strong>Kiosk Perpustakaan Pusat UMM (Lt. 1)</strong> (Online 24/7)</span>
      </span>
      <span class="admin-topbar-item" style="color: #A89F91;">|</span>
      <span class="admin-topbar-item" id="liveClock">
        Server Time: <?= date('d M Y, H:i:s') ?> WIB
      </span>
    </div>

    <nav class="admin-topbar-links" aria-label="Navigasi Halaman Cepatik">
      <a href="index.php" title="Kembali ke Beranda Cepatik">
        <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="2.5">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
          <polyline points="9 22 9 12 15 12 15 22"></polyline>
        </svg>
        <span>Lihat Web Beranda</span>
      </a>
      <span style="color: #635A52;">•</span>
      <a href="cetak.php" title="Buka Halaman Cetak Pelanggan">
        <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="2.5">
          <polyline points="6 9 6 2 18 2 18 9"></polyline>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
          <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Portal Cetak Siswa</span>
      </a>
    </nav>
  </aside>

  <!-- 2. HEADER PANEL ADMIN & PROFIL OPERATOR AKTIF -->
  <header class="admin-header">
    <div class="admin-header-inner">
      <div class="admin-brand-wrap">
        <a href="index.php" class="logo" title="Cepatik Cloud Printing">
          <img src="assets/images/logo.svg" alt="Logo Cepatik — Panel Admin Kiosk" width="180" height="44" fetchpriority="high" decoding="async">
        </a>
        <span class="admin-badge-panel">
          <span class="status-dot"></span>
          Admin Dashboard Kiosk
        </span>
      </div>

      <!-- Profil Operator & Pilihan Lokasi Kiosk -->
      <div class="admin-header-actions">

        <div class="kiosk-filter-select-wrap" id="kioskSwitcherWrap">
          <span style="font-size: 11.5px; font-weight: 700; color: var(--text-muted);">Titik Kiosk:</span>
          <select id="selectKioskAdminFilter" class="kiosk-filter-select"
            title="Saring antrean berdasarkan lokasi kiosk">
            <option value="all">Semua Lokasi Kiosk</option>
            <option value="umm_perpus">📍 Kiosk Perpustakaan Pusat UMM (Lt. 1)</option>
            <option value="umm_gkb1">📍 Kiosk GKB 1 UMM</option>
            <option value="umm_gkb2">📍 Kiosk GKB 2 (Lobby Lt. 1)</option>
            <option value="umm_lab_it">📍 Kiosk Lab Komputer</option>
            <option value="umm_kantin_teknik">📍 Kiosk Kantin Teknik</option>
          </select>
        </div>

        <div class="operator-profile-badge" title="Akun Operator Aktif">
          <span class="operator-avatar" id="operatorAvatar">A</span>
          <div>
            <div style="font-weight: 800; font-size: 12px; color: var(--text-dark);" id="operatorNameDisplay">
              Administrator</div>
            <div style="font-size: 10px; color: var(--text-muted);" id="operatorRoleDisplay">Super Admin Kiosk</div>
          </div>
        </div>

        <button type="button" class="btn-logout" onclick="logoutAdmin()" title="Keluar dari sesi admin">
          <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2.2">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Keluar</span>
        </button>

      </div>
    </div>
  </header>

  <!-- 3. KONTEN UTAMA -->
  <main class="admin-container">
    <h1 class="sr-only">Panel Pengelolaan Antrean dan Mesin Kiosk Cepatik</h1>

    <?php if (session('success')): ?>
    <div class="laravel-flash-banner" role="alert">
      <span>✓ <?= htmlspecialchars(session('success')); ?></span>
    </div>
    <?php endif; ?>

    <?php if (session('error')): ?>
    <div class="laravel-error-banner" role="alert">
      <span>✕ <?= htmlspecialchars(session('error')); ?></span>
    </div>
    <?php endif; ?>

    <!-- METRIK RINGKASAN (4 CARDS) -->
    <section class="admin-metrics-grid" aria-label="Ringkasan Metrik Kiosk">

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Total Pesanan</span>
          <div class="admin-metric-icon-wrap coral">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricTotalOrders">0 Pesanan</div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">Antrean Masuk</span>
          <span>· Diperbarui Langsung</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Total Omzet</span>
          <div class="admin-metric-icon-wrap emerald">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricTotalRevenue">Rp 0</div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">✓ Terverifikasi QRIS</span>
          <span>· Transaksi Sah</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Perlu Diproses</span>
          <div class="admin-metric-icon-wrap amber">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricPendingOrders" style="color: #D97706;">0 Antrean</div>
        <div class="admin-metric-footer">
          <span id="metricCompletedOrders" style="font-weight: 700; color: #4B5563;">0 Selesai</span>
          <span>· Antrean Aktif</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Unit Kiosk Aktif</span>
          <div class="admin-metric-icon-wrap indigo">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricActiveKiosks" style="color: #2563EB;">
          <?= $onlineKiosksCount; ?> / <?= count($kiosks); ?> Kiosk
        </div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">Kiosk Kampus UMM</span>
          <span>· Siap Mencetak</span>
        </div>
      </article>

    </section>

    <!-- STATUS MESIN & KETERSEDIAAN KERTAS KIOSK -->
    <section class="admin-card kiosk-grid-section">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.5" style="color: var(--primary);">
              <rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect>
              <rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect>
              <line x1="6" y1="6" x2="6.01" y2="6"></line>
              <line x1="6" y1="18" x2="6.01" y2="18"></line>
            </svg>
            Status Mesin &amp; Ketersediaan Kertas Kiosk
          </h2>
          <p>Pantau ketersediaan baki kertas A4/F4 serta ubah status operasional mesin kiosk secara langsung</p>
        </div>
      </div>

      <div class="kiosk-grid-cards" id="kioskGridCards">
        <?php 
        foreach ($kiosks as $kiosk):
  $a4Pct = $kiosk->getA4Percentage();
  $f4Pct = $kiosk->getF4Percentage();
  $isOnline = $kiosk->isOnline();
        ?>
        <article class="kiosk-ssr-card <?= $isOnline ? '' : 'is-offline'; ?>">
          <div>
            <div class="kiosk-card-header">
              <span class="kiosk-card-id"><?= htmlspecialchars($kiosk->getKioskId()); ?></span>

              <?php  if ($isOnline): ?>
              <span class="kiosk-badge-status status-online">
                <span class="status-dot"></span> Online
              </span>
              <?php  else: ?>
              <span class="kiosk-badge-status status-offline">
                <span class="status-dot" style="background:#DC2626; box-shadow:none;"></span> Offline
              </span>
              <?php  endif; ?>
            </div>

            <h3 class="kiosk-location-title"><?= htmlspecialchars($kiosk->getLocationName()); ?></h3>
          </div>

          <div class="kiosk-hardware-mini">
            <div class="kiosk-bar-item">
              <div class="kiosk-bar-label">
                <span>Tray A4:</span>
                <strong><?= $a4Pct; ?>%</strong>
              </div>
              <div class="kiosk-bar-track">
                <div
                  class="kiosk-bar-fill <?= $a4Pct > 50 ? 'fill-emerald' : ($a4Pct > 20 ? 'fill-amber' : 'fill-rose'); ?>"
                  style="width: <?= $a4Pct; ?>%;"></div>
              </div>
            </div>

            <div class="kiosk-bar-item">
              <div class="kiosk-bar-label">
                <span>Tray F4:</span>
                <strong><?= $f4Pct; ?>%</strong>
              </div>
              <div class="kiosk-bar-track">
                <div
                  class="kiosk-bar-fill <?= $f4Pct > 50 ? 'fill-emerald' : ($f4Pct > 20 ? 'fill-amber' : 'fill-rose'); ?>"
                  style="width: <?= $f4Pct; ?>%;"></div>
              </div>
            </div>
          </div>

          <div class="kiosk-footer-info">
            <span>Status Operasional:</span>
            <button type="button"
              onclick="toggleKioskStatus(<?= (int) $kiosk->id; ?>, <?= $isOnline ? 'false' : 'true'; ?>, <?= $isOnline ? (int) $a4Pct : 90; ?>, <?= $isOnline ? (int) $f4Pct : 80; ?>)"
              style="background:none; border:none; cursor:pointer; font-size:11px; font-weight:800; color: <?= $isOnline ? '#059669' : '#DC2626'; ?>;"
              title="Ubah Status Online/Offline">
              <?= $isOnline ? '✓ Standby (Ubah Status)' : '✕ Maintenance (Aktifkan)'; ?>
            </button>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- TABEL ANTREAN PESANAN REAL-TIME -->
    <section class="admin-card">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.5" style="color: var(--primary);">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            Tabel Antrean Pesanan Kiosk
          </h2>
          <p>Kelola antrean cetak, tambah pesanan loket, perbarui status, dan cetak struk pengambilan</p>
        </div>

        <div class="admin-head-actions">
          <button type="button" class="btn btn-cek" id="btnRefreshOrders" onclick="fetchOrdersFromApi(true)"
            style="font-size: 12px; padding: 8px 14px;">
            <span>↻ Muat Ulang</span>
          </button>
          <button type="button" class="btn-add-order" id="btnOpenCreateModal" onclick="openCreateOrderModal()">
            <span>+ Tambah Pesanan</span>
          </button>
        </div>
      </div>

      <!-- Toolbar Filter & Search -->
      <div class="admin-toolbar">
        <div class="admin-filter-group" role="tablist" aria-label="Filter status pesanan">
          <button type="button" class="admin-filter-btn active" data-filter="Semua">
            Semua <span class="admin-filter-count">0</span>
          </button>
          <button type="button" class="admin-filter-btn" data-filter="Menunggu Cetak">
            Menunggu Cetak <span class="admin-filter-count">0</span>
          </button>
          <button type="button" class="admin-filter-btn" data-filter="Sedang Diproses">
            Sedang Diproses <span class="admin-filter-count">0</span>
          </button>
          <button type="button" class="admin-filter-btn" data-filter="Siap Diambil">
            Siap Diambil <span class="admin-filter-count">0</span>
          </button>
          <button type="button" class="admin-filter-btn" data-filter="Selesai">
            Selesai <span class="admin-filter-count">0</span>
          </button>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
          <div class="admin-search-wrap">
            <svg class="icon admin-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none"
              stroke="currentColor" stroke-width="2.5">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" id="searchOrderInput" class="admin-search-input"
              placeholder="Cari ID Tiket atau Nama File..." autocomplete="off">
          </div>

          <button type="button" class="btn btn-cek" onclick="handlePurgeFiles()"
            title="Hapus arsip berkas pada pesanan yang sudah selesai demi menjaga privasi"
            style="font-size: 12px; padding: 7px 14px; white-space: nowrap;">
            <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
            <span>Retensi Berkas</span>
          </button>
        </div>
      </div>

      <!-- Tabel Antrean (Diisi Dinamis Saat Halaman Dimuat) -->
      <div class="admin-table-container">
        <table class="admin-table" aria-label="Daftar Antrean Pesanan Kiosk">
          <thead>
            <tr>
              <th style="width: 130px;">Kode Tiket</th>
              <th style="width: 160px;">Waktu &amp; Lokasi</th>
              <th>Berkas / Foto</th>
              <th>Opsi Cetak</th>
              <th style="width: 130px;">Total Biaya</th>
              <th style="width: 170px;">Status Pesanan</th>
              <th style="width: 150px; text-align: center;">Aksi</th>
            </tr>
          </thead>
          <tbody id="adminOrderTableBody">
            <tr class="admin-loading-row">
              <td colspan="7">Memuat daftar pesanan...</td>
            </tr>
          </tbody>
        </table>

        <!-- Empty State -->
        <div id="emptyOrderState" class="admin-empty-state" style="display: none;">
          <div class="admin-empty-icon">
            <svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2.2">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
          </div>
          <h3>Belum Ada Antrean Pesanan</h3>
          <p>Pesanan baru yang masuk dari pelanggan atau loket operator akan tampil di sini secara otomatis.</p>
        </div>
      </div>
    </section>

  </main>

  <footer class="login-footer-text" style="padding: 18px 16px; text-align: center;">
    © 2026 PT Cepatik Teknologi Nusantara · Panel Operasional Kiosk Mandiri 24/7
  </footer>

  <!-- MODAL TAMBAH / EDIT PESANAN -->
  <div id="orderFormModal" class="admin-modal-backdrop" role="dialog" aria-modal="true"
    aria-labelledby="orderModalTitle">
    <div class="admin-modal-dialog">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2 id="orderModalTitle">Tambah Pesanan Cetak Baru</h2>
          <p id="orderModalSubtitle">Masukkan rincian berkas dan pengaturan cetak untuk membuat tiket antrean baru</p>
        </div>
        <button type="button" class="btn btn-cek" onclick="closeOrderModal()"
          style="font-size: 12px; padding: 6px 12px;">✕ Tutup</button>
      </div>

      <form id="adminOrderForm" class="crud-form-body" novalidate>
        <input type="hidden" id="modal_order_id" value="">

        <div id="orderModalError" class="admin-modal-error" role="alert"></div>

        <div class="crud-form-grid">
          <div class="crud-field span-2">
            <label for="modal_file_name">Nama Berkas Dokumen / Foto</label>
            <input type="text" id="modal_file_name" name="file_name" placeholder="Contoh: Makalah_Kelompok.pdf" required
              maxlength="100">
          </div>

          <div class="crud-field">
            <label for="modal_paper_type">Jenis &amp; Ukuran Kertas</label>
            <select id="modal_paper_type" name="paper_type">
              <option value="a4_75">A4 Standard (75 GSM)</option>
              <option value="a4_80">A4 Tebal (80 GSM)</option>
              <option value="f4_80">F4 Folio (80 GSM)</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modal_ink_mode">Mode Tinta</label>
            <select id="modal_ink_mode" name="ink_mode">
              <option value="bw">Hitam Putih (BW)</option>
              <option value="color_std">Warna Standar</option>
              <option value="color_full">Full Color Foto</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modal_pages">Jumlah Halaman</label>
            <input type="number" id="modal_pages" name="pages" min="1" max="2000" value="10" required>
          </div>

          <div class="crud-field">
            <label for="modal_copies">Jumlah Rangkap</label>
            <input type="number" id="modal_copies" name="copies" min="1" max="500" value="1" required>
          </div>

          <div class="crud-field">
            <label for="modal_finishing">Opsi Jilid / Finishing</label>
            <select id="modal_finishing" name="finishing">
              <option value="none">Tanpa Jilid</option>
              <option value="steples">Jilid Steples Sudut</option>
              <option value="lakban">Jilid Lakban Mika</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modal_status">Status Pesanan</label>
            <select id="modal_status" name="status">
              <option value="Menunggu Cetak">Menunggu Cetak</option>
              <option value="Sedang Diproses">Sedang Diproses</option>
              <option value="Siap Diambil">Siap Diambil</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>

          <div class="crud-field span-2">
            <label for="modal_kiosk_name">Lokasi Mesin Kiosk</label>
            <select id="modal_kiosk_name" name="kiosk_name">
              <option value="Kiosk Perpustakaan Pusat UMM (Lt. 1)">Kiosk Perpustakaan Pusat UMM (Lt. 1)</option>
              <option value="Kiosk GKB 1 UMM">Kiosk GKB 1 UMM</option>
              <option value="Kiosk GKB 2 (Lobby Lt. 1)">Kiosk GKB 2 (Lobby Lt. 1)</option>
              <option value="Kiosk Lab Informatika & Komputer (Lt. 6)">Kiosk Lab Informatika &amp; Komputer (Lt. 6)
              </option>
              <option value="Kiosk Kantin Teknik">Kiosk Kantin Teknik</option>
            </select>
          </div>

          <div class="crud-field span-2">
            <label for="modal_image">
              <span>Lampiran Berkas / Foto (Opsional)</span>
              <span style="font-size: 10.5px; color: var(--primary); font-weight: 700;">Maks. 2 MB</span>
            </label>
            <input type="file" id="modal_image" name="image" accept=".pdf,.docx,.doc,.pptx,.ppt,.jpg,.jpeg,.png,.webp"
              style="height: auto; padding: 8px 12px; border-style: dashed;">
          </div>
        </div>

        <div class="crud-form-footer">
          <label class="crud-duplex-toggle">
            <input type="checkbox" id="modal_is_duplex" name="is_duplex" value="1">
            <span>Cetak Bolak-Balik (Hemat Kertas 5%)</span>
          </label>

          <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-cek" onclick="closeOrderModal()"
              style="font-size: 12.5px; padding: 10px 16px; border-radius: 10px;">Batal</button>
            <button type="submit" id="btnSubmitOrderModal" class="btn-crud-submit">
              <span>Simpan Pesanan</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- KONTAINER KHUSUS STRUK KASIR / THERMAL -->
  <div id="receipt-print-area" aria-hidden="true"></div>

  <!-- Toast Notifikasi Ringan -->
  <div id="adminToast" class="admin-toast" role="alert"></div>

  <script>
    function printThermalReceipt(ticketId) {
      if (typeof cetakStruk === 'function') {
        cetakStruk(ticketId);
      } else {
        window.print();
      }
    }
  </script>

</body>

</html>