<?php
/**
 * View: resources/views/admin/index.blade.php (Week 10)
 * Modul Frontend & UI (Orang Kedua) terintegrasi dengan Backend OrderController & KioskController (Orang Pertama).
 *
 * Fitur Utama Pertemuan 10:
 * 1. Task 01: Form Create, Tabel Read, Form Edit/Update, & Tombol Delete terhubung ke OrderController
 * 2. Task 02: Tampilan Notifikasi Validasi Request ($errors / @error) untuk Input Kosong & >100 Karakter (422)
 * 3. Task 03: Interactive RESTful API Playground & Demo Testing (01 GET, 02 POST, 03 GET/{id}, 04 PUT/{id}, 05 DELETE/{id}, 06 Validation 422)
 */
$hasValidationErrors = isset($errors) && $errors->any();
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Panel Admin Kiosk Cepatik - Week 11: JWT Authentication & Protected RESTful API">
  <title>Panel Admin Kiosk (Week 11: JWT Authentication &amp; Protected API) - Cepatik</title>

  <link rel="icon" type="image/svg+xml" href="assets/images/icon.svg">
  <link rel="icon" type="image/png" href="assets/images/icon.png">
  <link rel="shortcut icon" href="favicon.ico">

  <link rel="stylesheet" href="assets/css/style.css">

  <script>
    window.LARAVEL_DB_ORDERS = <?= json_encode($clientOrders ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    window.LARAVEL_DB_KIOSKS = <?= json_encode($kiosks->map(fn($k) => [
        'id' => $k->slug,
        'nama' => $k->name,
        'nama_lengkap' => $k->name,
        'lokasi' => $k->location,
        'status' => $k->is_online ? 'online' : 'offline',
    ])->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>

  <!-- Database Layer & Script Logika Admin Real-Time -->
  <script src="db/database.js" defer></script>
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

    .fill-emerald { background: #10B981; }
    .fill-amber { background: #F59E0B; }
    .fill-rose { background: #EF4444; }

    .kiosk-footer-info {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 11px;
      color: var(--text-muted);
    }

    /* Form CRUD & Validation Styling (Week 10 Frontend UI) */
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

    .crud-field input.is-invalid,
    .crud-field select.is-invalid {
      border-color: #DC2626;
      background: #FEF2F2;
    }

    .field-error-msg {
      color: #DC2626;
      font-size: 11.5px;
      font-weight: 700;
      margin-top: 5px;
      display: flex;
      align-items: center;
      gap: 4px;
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
      transition: all 0.2s ease;
    }

    .crud-duplex-toggle:hover {
      border-color: var(--primary);
      background: #FFF9F5;
    }

    .crud-duplex-toggle input[type="checkbox"] {
      width: 16px;
      height: 16px;
      accent-color: var(--primary);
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
      transition: all 0.2s ease;
    }

    .btn-crud-submit:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(217, 107, 79, 0.35);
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

    /* RESTful API Playground Styling (Task 03 & Demo 01-06) */
    .api-playground-body {
      padding: 20px 24px 24px;
    }

    .api-demo-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 10px;
      margin-bottom: 16px;
    }

    .btn-api-demo {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      background: #FAF8F5;
      border: 1.5px solid var(--border-color);
      border-radius: 10px;
      cursor: pointer;
      text-align: left;
      transition: all 0.2s ease;
    }

    .btn-api-demo:hover {
      border-color: var(--primary);
      background: #FFF9F5;
      transform: translateY(-1px);
    }

    .api-method-badge {
      font-family: var(--font-mono);
      font-size: 10.5px;
      font-weight: 900;
      padding: 3px 7px;
      border-radius: 5px;
      color: #FFFFFF;
      min-width: 52px;
      text-align: center;
    }

    .method-get { background: #059669; }
    .method-post { background: #2563EB; }
    .method-put { background: #D97706; }
    .method-delete { background: #DC2626; }
    .method-422 { background: #7C3AED; }

    .api-console-box {
      background: #0F172A;
      color: #E2E8F0;
      border-radius: 12px;
      padding: 16px;
      font-family: var(--font-mono);
      font-size: 12px;
      overflow-x: auto;
      border: 1px solid #334155;
    }

    .api-console-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 10px;
      margin-bottom: 10px;
      border-bottom: 1px solid #1E293B;
      font-size: 11.5px;
    }

    .api-status-pill {
      padding: 3px 10px;
      border-radius: 999px;
      font-weight: 800;
      font-size: 11px;
    }

    .status-200 { background: rgba(16, 185, 129, 0.2); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.4); }
    .status-422 { background: rgba(239, 68, 68, 0.2); color: #F87171; border: 1px solid rgba(239, 68, 68, 0.4); }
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

    <div class="admin-topbar-links">
      <a href="index.php" title="Kembali ke Landing Page Cepatik">
        <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
          <polyline points="9 22 9 12 15 12 15 22"></polyline>
        </svg>
        <span>Lihat Web Beranda</span>
      </a>
      <span style="color: #635A52;">•</span>
      <a href="cetak.php" title="Buka Portal Cetak Pelanggan">
        <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <polyline points="6 9 6 2 18 2 18 9"></polyline>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
          <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Portal Cetak Siswa</span>
      </a>
    </div>
  </aside>

  <!-- 2. HEADER PANEL ADMIN & PROFIL OPERATOR AKTIF -->
  <header class="admin-header">
    <div class="admin-header-inner">
      <div class="admin-brand-wrap">
        <a href="index.php" class="logo" title="Cepatik Cloud Printing">
          <img src="assets/images/logo.svg" alt="Logo Cepatik">
        </a>
        <span class="admin-badge-panel">
          <span class="status-dot"></span>
          Week 11 · JWT Authentication &amp; Protected API
        </span>
      </div>

      <!-- Profil Operator & Pilihan Lokasi Kiosk -->
      <div class="admin-header-actions">

        <div class="kiosk-filter-select-wrap" id="kioskSwitcherWrap">
          <span style="font-size: 11.5px; font-weight: 700; color: var(--text-muted);">Titik Kiosk:</span>
          <select id="selectKioskAdminFilter" class="kiosk-filter-select" title="Saring antrean berdasarkan lokasi kiosk">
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
            <div style="font-weight: 800; font-size: 12px; color: var(--text-dark);" id="operatorNameDisplay">Administrator</div>
            <div style="font-size: 10px; color: var(--text-muted);" id="operatorRoleDisplay">Super Admin Kiosk</div>
          </div>
        </div>

        <button type="button" class="btn-logout" onclick="logoutAdmin()" title="Keluar dari sesi admin">
          <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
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

    <!-- Notifikasi Sukses / Error Validasi (Task 02) -->
    <?php if (session('success')): ?>
      <div class="laravel-flash-banner" role="alert">
        <span>✓ <?= htmlspecialchars(session('success')); ?></span>
        <span style="font-size: 11px; font-family: var(--font-mono);">OrderController · Validated 200/201</span>
      </div>
    <?php endif; ?>

    <?php if (session('error') || $hasValidationErrors): ?>
      <div class="laravel-error-banner" role="alert">
        <div>
          <strong>✕ Validasi Request Gagal (HTTP 422 Unprocessable Entity):</strong>
          <span style="margin-left: 6px;"><?= htmlspecialchars(session('error') ?: $errors->first()); ?></span>
        </div>
        <span style="font-size: 11px; font-family: var(--font-mono);">Task 02 · $request-&gt;validate()</span>
      </div>
    <?php endif; ?>

    <!-- METRIK RINGKASAN (4 CARDS) -->
    <section class="admin-metrics-grid" aria-label="Ringkasan Metrik Kiosk">

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Total Pesanan</span>
          <div class="admin-metric-icon-wrap coral">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricTotalOrders"><?= $totalOrdersCount; ?> Pesanan</div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">OrderController@index</span>
          <span>· Database SQL</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Total Omzet</span>
          <div class="admin-metric-icon-wrap emerald">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricTotalRevenue">Rp <?= number_format($totalRevenue, 0, ',', '.'); ?></div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">✓ Terverifikasi QRIS</span>
          <span>· Transaksi Sah</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Perlu Diproses</span>
          <div class="admin-metric-icon-wrap amber">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" id="metricPendingOrders" style="color: #D97706;"><?= $pendingOrdersCount; ?> Antrean</div>
        <div class="admin-metric-footer">
          <span id="metricCompletedOrders" style="font-weight: 700; color: #4B5563;"><?= $completedOrdersCount; ?> Selesai</span>
          <span>· Antrean Aktif</span>
        </div>
      </article>

      <article class="admin-metric-card">
        <div class="admin-metric-top">
          <span class="admin-metric-title">Unit Kiosk Aktif</span>
          <div class="admin-metric-icon-wrap indigo">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
          </div>
        </div>
        <div class="admin-metric-value" style="color: #2563EB;">
          <?= $onlineKiosksCount; ?> / <?= count($kiosks); ?> Kiosk
        </div>
        <div class="admin-metric-footer">
          <span style="color: #059669; font-weight: 700;">KioskController@index</span>
          <span>· Siap Mencetak</span>
        </div>
      </article>

    </section>

    <!-- STATUS MESIN & KETERSEDIAAN KERTAS KIOSK (KioskController) -->
    <section class="admin-card kiosk-grid-section">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--primary);">
              <rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect>
              <rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect>
              <line x1="6" y1="6" x2="6.01" y2="6"></line>
              <line x1="6" y1="18" x2="6.01" y2="18"></line>
            </svg>
            Status Mesin &amp; Ketersediaan Kertas Kiosk (Database Tabel <code>kiosks</code>)
          </h2>
          <p>Dikelola melalui <code>KioskController</code> &amp; Eloquent Model <code>App\Models\Kiosk</code></p>
        </div>
        <div style="font-size: 11.5px; color: var(--text-muted); font-family: var(--font-mono);">
          <span>Controller: <strong>KioskController@update</strong></span>
        </div>
      </div>

      <div class="kiosk-grid-cards">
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

                <?php if ($isOnline): ?>
                  <span class="kiosk-badge-status status-online">
                    <span class="status-dot"></span> Online
                  </span>
                <?php else: ?>
                  <span class="kiosk-badge-status status-offline">
                    <span class="status-dot" style="background:#DC2626; box-shadow:none;"></span> Offline
                  </span>
                <?php endif; ?>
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
                  <div class="kiosk-bar-fill <?= $a4Pct > 50 ? 'fill-emerald' : ($a4Pct > 20 ? 'fill-amber' : 'fill-rose'); ?>" 
                       style="width: <?= $a4Pct; ?>%;"></div>
                </div>
              </div>

              <div class="kiosk-bar-item">
                <div class="kiosk-bar-label">
                  <span>Tray F4:</span>
                  <strong><?= $f4Pct; ?>%</strong>
                </div>
                <div class="kiosk-bar-track">
                  <div class="kiosk-bar-fill <?= $f4Pct > 50 ? 'fill-emerald' : ($f4Pct > 20 ? 'fill-amber' : 'fill-rose'); ?>" 
                       style="width: <?= $f4Pct; ?>%;"></div>
                </div>
              </div>
            </div>

            <div class="kiosk-footer-info">
              <span>Status Operasional:</span>
              <form action="admin.php" method="POST" style="display:inline;">
                <input type="hidden" name="_action" value="update_kiosk">
                <input type="hidden" name="kiosk_id" value="<?= $kiosk->id; ?>">
                <input type="hidden" name="a4_percentage" value="<?= $isOnline ? $a4Pct : 90; ?>">
                <input type="hidden" name="f4_percentage" value="<?= $isOnline ? $f4Pct : 80; ?>">
                <input type="hidden" name="is_online" value="<?= $isOnline ? '0' : '1'; ?>">
                <button type="submit" style="background:none; border:none; cursor:pointer; font-size:11px; font-weight:800; color: <?= $isOnline ? '#059669' : '#DC2626'; ?>;" title="Klik untuk Toggle Status Online/Offline di Database">
                  <?= $isOnline ? '✓ Standby (Klik Toggle)' : '✕ Maintenance (Klik Aktifkan)'; ?>
                </button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- TASK 01 & TASK 02: FORM CRUD CONTROLLER & VALIDASI REQUEST -->
    <section class="admin-card" id="crudFormSection" style="margin-bottom: 24px;">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--primary);">
              <path d="M12 20h9"></path>
              <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
            </svg>
            <?= isset($editingOrder) && $editingOrder ? 'Form Edit / Update Data Pesanan [' . htmlspecialchars($editingOrder->ticket_code) . '] (OrderController@update)' : 'Form Tambah Data Pesanan Baru ke Database (OrderController@store)'; ?>
          </h2>
          <p>
            <?= isset($editingOrder) && $editingOrder
                ? 'Task 01 &amp; 02: Memvalidasi input dengan <code>$request-&gt;validate()</code> lalu memperbarui data melalui <code>OrderController@update</code>'
                : 'Task 01 &amp; 02: Memvalidasi input (<code>required|max:100</code>) lalu menyimpan data melalui <code>OrderController@store</code>'; ?>
          </p>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
          <button type="button" class="btn btn-cek" style="font-size: 11px; padding: 5px 10px;" onclick="fillValidationTest('empty')" title="Uji Validasi Input Kosong (Task 02)">
            ⚠️ Uji Input Kosong
          </button>
          <button type="button" class="btn btn-cek" style="font-size: 11px; padding: 5px 10px;" onclick="fillValidationTest('long')" title="Uji Validasi Input > 100 Karakter (Task 02)">
            ⚠️ Uji &gt;100 Karakter
          </button>
        </div>
      </div>

      <form action="admin.php" method="POST" class="crud-form-body" id="orderCrudForm" novalidate>
        <input type="hidden" name="_action" value="<?= isset($editingOrder) && $editingOrder ? 'update_order' : 'create_order'; ?>">
        <?php if (isset($editingOrder) && $editingOrder): ?>
          <input type="hidden" name="order_id" value="<?= $editingOrder->id; ?>">
        <?php endif; ?>

        <div class="crud-form-grid">
          <div class="crud-field span-2">
            <label for="crud_file_name">
              <span>Nama Berkas Dokumen</span>
              <span style="font-size: 10.5px; color: var(--primary); font-weight: 700;">required | max:100</span>
            </label>
            <?php
              $valFileName = old('file_name', isset($editingOrder) && $editingOrder ? $editingOrder->file_name : '');
              $errFileName = isset($errors) && $errors->has('file_name') ? $errors->first('file_name') : '';
            ?>
            <input type="text" id="crud_file_name" name="file_name"
                   class="<?= $errFileName ? 'is-invalid' : ''; ?>"
                   placeholder="Contoh: Skripsi_Bab_1-5_Final.pdf"
                   value="<?= htmlspecialchars((string) $valFileName); ?>">
            <?php if ($errFileName): ?>
              <div class="field-error-msg">⚠️ <?= htmlspecialchars($errFileName); ?></div>
            <?php endif; ?>
          </div>

          <div class="crud-field">
            <label for="crud_paper_type">Jenis &amp; Ukuran Kertas</label>
            <?php $curPaper = old('paper_type', isset($editingOrder) && $editingOrder ? $editingOrder->paper_type : 'a4_75'); ?>
            <select id="crud_paper_type" name="paper_type">
              <option value="a4_75" <?= $curPaper === 'a4_75' ? 'selected' : ''; ?>>A4 Standard (75 GSM)</option>
              <option value="a4_80" <?= $curPaper === 'a4_80' ? 'selected' : ''; ?>>A4 Tebal (80 GSM)</option>
              <option value="f4_80" <?= $curPaper === 'f4_80' ? 'selected' : ''; ?>>F4 Folio (80 GSM)</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="crud_ink_mode">Mode Tinta</label>
            <?php $curInk = old('ink_mode', isset($editingOrder) && $editingOrder ? $editingOrder->ink_mode : 'bw'); ?>
            <select id="crud_ink_mode" name="ink_mode">
              <option value="bw" <?= $curInk === 'bw' ? 'selected' : ''; ?>>Hitam Putih (BW)</option>
              <option value="color_std" <?= $curInk === 'color_std' ? 'selected' : ''; ?>>Warna Standar</option>
              <option value="color_full" <?= $curInk === 'color_full' ? 'selected' : ''; ?>>Full Color Foto</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="crud_pages">
              <span>Jumlah Halaman</span>
              <span style="font-size: 10.5px; color: var(--text-muted);">min:1</span>
            </label>
            <?php
              $valPages = old('pages', isset($editingOrder) && $editingOrder ? (int) $editingOrder->pages : 15);
              $errPages = isset($errors) && $errors->has('pages') ? $errors->first('pages') : '';
            ?>
            <input type="number" id="crud_pages" name="pages" min="1" max="2000"
                   class="<?= $errPages ? 'is-invalid' : ''; ?>"
                   value="<?= htmlspecialchars((string) $valPages); ?>">
            <?php if ($errPages): ?>
              <div class="field-error-msg">⚠️ <?= htmlspecialchars($errPages); ?></div>
            <?php endif; ?>
          </div>

          <div class="crud-field">
            <label for="crud_finishing">Opsi Jilid / Finishing</label>
            <?php $curFin = old('finishing', isset($editingOrder) && $editingOrder ? $editingOrder->finishing : 'none'); ?>
            <select id="crud_finishing" name="finishing">
              <option value="none" <?= $curFin === 'none' ? 'selected' : ''; ?>>Tanpa Jilid</option>
              <option value="steples" <?= $curFin === 'steples' ? 'selected' : ''; ?>>Jilid Steples Sudut</option>
              <option value="lakban" <?= $curFin === 'lakban' ? 'selected' : ''; ?>>Jilid Lakban Mika</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="crud_kiosk_name">Lokasi Mesin Kiosk</label>
            <?php $curKiosk = old('kiosk_name', isset($editingOrder) && $editingOrder ? $editingOrder->kiosk_name : 'Kiosk Perpustakaan Pusat UMM (Lt. 1)'); ?>
            <select id="crud_kiosk_name" name="kiosk_name">
              <option value="Kiosk Perpustakaan Pusat UMM (Lt. 1)" <?= $curKiosk === 'Kiosk Perpustakaan Pusat UMM (Lt. 1)' ? 'selected' : ''; ?>>Kiosk Perpustakaan Pusat UMM (Lt. 1)</option>
              <option value="Kiosk GKB 1 UMM" <?= $curKiosk === 'Kiosk GKB 1 UMM' ? 'selected' : ''; ?>>Kiosk GKB 1 UMM</option>
              <option value="Kiosk GKB 2 (Lobby Lt. 1)" <?= $curKiosk === 'Kiosk GKB 2 (Lobby Lt. 1)' ? 'selected' : ''; ?>>Kiosk GKB 2 (Lobby Lt. 1)</option>
              <option value="Kiosk Lab Informatika & Komputer (Lt. 6)" <?= $curKiosk === 'Kiosk Lab Informatika & Komputer (Lt. 6)' ? 'selected' : ''; ?>>Kiosk Lab Informatika &amp; Komputer (Lt. 6)</option>
              <option value="Kiosk Kantin Teknik" <?= $curKiosk === 'Kiosk Kantin Teknik' ? 'selected' : ''; ?>>Kiosk Kantin Teknik</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="crud_status">Status Pesanan</label>
            <?php $curStatus = old('status', isset($editingOrder) && $editingOrder ? $editingOrder->status : 'Menunggu Cetak'); ?>
            <select id="crud_status" name="status">
              <option value="Menunggu Cetak" <?= $curStatus === 'Menunggu Cetak' ? 'selected' : ''; ?>>Menunggu Cetak</option>
              <option value="Sedang Diproses" <?= $curStatus === 'Sedang Diproses' ? 'selected' : ''; ?>>Sedang Diproses</option>
              <option value="Siap Diambil" <?= $curStatus === 'Siap Diambil' ? 'selected' : ''; ?>>Siap Diambil</option>
              <option value="Selesai" <?= $curStatus === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
          </div>
        </div>

        <div class="crud-form-footer">
          <label class="crud-duplex-toggle">
            <input type="checkbox" name="is_duplex" value="1" <?= (!isset($editingOrder) || !$editingOrder || $editingOrder->is_duplex) ? 'checked' : ''; ?>>
            <span>Cetak Bolak-Balik (Duplex — Hemat Kertas Diskon 5%)</span>
          </label>

          <div style="display: flex; gap: 10px; align-items: center;">
            <?php if (isset($editingOrder) && $editingOrder): ?>
              <a href="admin.php" class="btn btn-cek" style="font-size: 12.5px; padding: 10px 16px; text-decoration: none; border-radius: 10px;">Batal Edit</a>
            <?php endif; ?>
            <button type="submit" class="btn-crud-submit">
              <span><?= isset($editingOrder) && $editingOrder ? '💾 Simpan Perubahan (OrderController@update)' : '+ Tambah Pesanan ke Database (OrderController@store)'; ?></span>
            </button>
          </div>
        </div>
      </form>
    </section>

    <!-- WEEK 11 (TASK 01, 02, 03): JWT AUTHENTICATION & PROTECTED API TESTING PLAYGROUND -->
    <section class="admin-card" style="margin-bottom: 24px;">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--primary);">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            JWT Authentication &amp; Protected API Testing Playground (Task 01, 02 &amp; 03)
          </h2>
          <p>Uji langsung alur <strong>JWT Login</strong> (<code>POST /api/login</code>), <strong>Bearer Token</strong>, &amp; proteksi <code>JwtMiddleware</code> (<code>401 Unauthorized</code> / <code>200 OK</code>)</p>
        </div>
        <div style="font-size: 11.5px; color: var(--text-muted); font-family: var(--font-mono);">
          <span>Middleware: <strong>jwt.auth (HS256)</strong></span>
        </div>
      </div>

      <div class="api-playground-body">
        <!-- Kotak Token JWT Aktif (02 COPY TOKEN) -->
        <div style="background: #FAF6F0; border: 1.5px solid var(--border-color); border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
          <div style="flex: 1; min-width: 240px;">
            <div style="font-size: 11px; font-weight: 800; color: var(--primary); margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.4px;">
              02 · Active JWT Bearer Token (<code>access_token</code>)
            </div>
            <input type="text" id="activeJwtTokenInput" readonly
                   placeholder="Belum ada token — klik tombol '01 LOGIN' di bawah untuk mendapatkan JWT..."
                   style="width: 100%; font-family: var(--font-mono); font-size: 11.5px; padding: 7px 10px; border-radius: 7px; border: 1px solid var(--border-color); background: #FFFFFF; color: var(--text-dark);">
          </div>
          <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-cek" style="font-size: 11.5px; padding: 8px 12px;" onclick="copyJwtToken()">
              📋 Copy Token
            </button>
            <button type="button" class="btn btn-cek" style="font-size: 11.5px; padding: 8px 12px; color: #DC2626;" onclick="clearJwtToken()">
              🗑 Hapus Token
            </button>
          </div>
        </div>

        <div class="api-demo-grid">
          <button type="button" class="btn-api-demo" onclick="runJwtDemo('01_login_valid')">
            <span class="api-method-badge method-post">01 LOGIN</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">POST /api/login (Valid)</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">user@example.com &rarr; 200 JWT</div>
            </div>
          </button>

          <button type="button" class="btn-api-demo" onclick="runJwtDemo('01_login_wrong_pass')">
            <span class="api-method-badge method-delete">01B PASS</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">Password Salah</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">Ditolak 401 Unauthorized</div>
            </div>
          </button>

          <button type="button" class="btn-api-demo" onclick="runJwtDemo('01_login_no_user')">
            <span class="api-method-badge method-422">01C USER</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">User Tidak Ditemukan</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">Ditolak 401 Unauthorized</div>
            </div>
          </button>

          <button type="button" class="btn-api-demo" onclick="runJwtDemo('03_get_with_token')">
            <span class="api-method-badge method-get">03 VALID</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">GET /api/orders (Bearer)</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">Token valid &rarr; 200 OK</div>
            </div>
          </button>

          <button type="button" class="btn-api-demo" onclick="runJwtDemo('04_remove_token')">
            <span class="api-method-badge method-put">04 NO JWT</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">Remove Token</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">Tanpa token &rarr; 401</div>
            </div>
          </button>

          <button type="button" class="btn-api-demo" onclick="runJwtDemo('05_invalid_token')">
            <span class="api-method-badge method-delete">05 BAD</span>
            <div>
              <div style="font-size: 12px; font-weight: 800; color: var(--text-dark);">Invalid Token</div>
              <div style="font-size: 10.5px; color: var(--text-muted);">Bearer invalidtoken &rarr; 401</div>
            </div>
          </button>
        </div>

        <div class="api-console-box">
          <div class="api-console-header">
            <span id="apiConsoleTitle">Klik tombol 01 LOGIN untuk mendapatkan JWT, lalu uji tombol 03 s.d. 05...</span>
            <span id="apiConsoleStatus" class="api-status-pill status-200">READY</span>
          </div>
          <pre id="apiConsoleOutput" style="margin: 0; white-space: pre-wrap; max-height: 240px; overflow-y: auto;">{
  "info": "Endpoint JWT Authentication siap diuji. Klik 01 LOGIN untuk memperoleh access_token."
}</pre>
        </div>
      </div>
    </section>

    <!-- TABEL ANTREAN PESANAN REAL-TIME & ELOQUENT ORM -->
    <section class="admin-card">
      <div class="admin-card-head">
        <div class="admin-card-head-title">
          <h2>
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--primary);">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            Tabel Antrean Pesanan (<code>OrderController@index</code> &amp; Real-Time Sync)
          </h2>
          <p>Daftar antrean pesanan dari tabel <code>orders</code> yang dikelola oleh <code>OrderController</code></p>
        </div>

        <div style="font-size: 11.5px; color: var(--text-muted); font-family: var(--font-mono);">
          <span>Controller: <strong>OrderController@index</strong></span>
        </div>
      </div>

      <!-- Toolbar Filter & Search -->
      <div class="admin-toolbar">
        <div class="admin-filter-group" role="tablist" aria-label="Filter status pesanan">
          <button type="button" class="admin-filter-btn active" data-filter="Semua">
            Semua <span class="admin-filter-count"><?= $totalOrdersCount; ?></span>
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
            <svg class="icon admin-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" id="searchOrderInput" class="admin-search-input" placeholder="Cari ID Tiket atau Nama File..." autocomplete="off">
          </div>

          <button type="button" class="btn btn-cek" onclick="handlePurgeFiles()" title="Pemusnahan otomatis file dokumen pesanan selesai demi privasi mahasiswa (Zero Data Retention)" style="font-size: 12px; padding: 7px 14px; white-space: nowrap;">
            <svg class="icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
            <span>Retensi Berkas</span>
          </button>
        </div>
      </div>

      <!-- Tabel Antrean -->
      <div class="admin-table-container">
        <table class="admin-table" aria-label="Daftar Antrean Pesanan Kiosk">
          <thead>
            <tr>
              <th style="width: 130px;">Kode Tiket</th>
              <th style="width: 160px;">Waktu &amp; Lokasi</th>
              <th>Nama File</th>
              <th>Opsi Cetak</th>
              <th style="width: 130px;">Total Biaya</th>
              <th style="width: 170px;">Status Pesanan</th>
              <th style="width: 150px; text-align: center;">Aksi CRUD</th>
            </tr>
          </thead>
          <tbody id="adminOrderTableBody">
            <?php foreach ($orders as $order): 
                $status = $order->getStatus();
            ?>
              <tr>
                <td>
                  <span class="badge-ticket"><?= htmlspecialchars($order->getId()); ?></span>
                </td>
                <td>
                  <div style="font-weight: 700; color: var(--text-dark);"><?= htmlspecialchars($order->getTimestamp()); ?></div>
                  <div style="font-size: 10.5px; color: #059669; font-weight: 600; margin-top: 2px;">📍 <?= htmlspecialchars($order->kiosk_name); ?></div>
                </td>
                <td>
                  <div class="admin-file-cell">
                    <div class="admin-file-icon"><?= htmlspecialchars($order->getFileExtension()); ?></div>
                    <div class="admin-file-meta">
                      <h4><?= htmlspecialchars($order->getFileName()); ?></h4>
                      <p><?= $order->getPages(); ?> Hlm · <?= $order->copies ?: 1; ?>x Rangkap</p>
                    </div>
                  </div>
                </td>
                <td>
                  <span style="font-size: 11px; color: #4B5563;"><?= htmlspecialchars($order->getPrintSpecs()); ?></span>
                </td>
                <td>
                  <div style="font-weight: 900; color: var(--text-dark); font-size: 14px;"><?= htmlspecialchars($order->getFormattedTotal()); ?></div>
                </td>
                <td>
                  <span class="badge-status siap">
                    <span class="status-dot"></span>
                    <span><?= htmlspecialchars($status); ?></span>
                  </span>
                </td>
                <td style="text-align: center;">
                  <div style="display:flex; gap:4px; justify-content:center; align-items:center;">
                    <a href="admin.php?edit_id=<?= $order->id; ?>" class="btn-action" style="text-decoration:none; font-size:11px; padding:4px 8px;" title="Edit Data via OrderController@edit">Edit</a>
                    <button type="button" class="btn-action btn-action-print" onclick="printThermalReceipt('<?= addslashes($order->getId()); ?>', '<?= addslashes($order->getFileName()); ?>', '<?= addslashes($order->getPrintSpecs()); ?>', '<?= addslashes($order->getFormattedTotal()); ?>', '<?= addslashes($order->getTimestamp()); ?>')">
                      <span>Struk</span>
                    </button>
                    <form action="admin.php" method="POST" style="display:inline;" onsubmit="return confirm('Hapus pesanan <?= addslashes($order->getId()); ?> dari database?');">
                      <input type="hidden" name="_action" value="delete_order">
                      <input type="hidden" name="order_id" value="<?= $order->id; ?>">
                      <button type="submit" class="btn-action btn-action-delete" title="Hapus dari Database (OrderController@destroy)">✕</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Empty State -->
        <div id="emptyOrderState" class="admin-empty-state" style="display: none;">
          <div class="admin-empty-icon">
            <svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
          </div>
          <h3>Tidak Ada Antrean Pesanan</h3>
          <p>Belum ada pesanan yang sesuai dengan filter atau lokasi kiosk aktif saat ini.</p>
        </div>
      </div>
    </section>

  </main>

  <!-- 4. KONTAINER KHUSUS STRUK KASIR / THERMAL (#receipt-print-area) -->
  <div id="receipt-print-area" aria-hidden="true"></div>

  <!-- Toast Notifikasi Ringan -->
  <div id="adminToast" class="admin-toast" role="alert"></div>

  <script>
    function printThermalReceipt(ticketId, fileName, specs, totalFormatted, timestamp) {
      if (typeof cetakStruk === 'function') {
        cetakStruk(ticketId);
      } else {
        window.print();
      }
    }

    function fillValidationTest(mode) {
      const inputFile = document.getElementById('crud_file_name');
      const form = document.getElementById('orderCrudForm');
      if (!inputFile || !form) return;

      if (mode === 'empty') {
        inputFile.value = '';
      } else if (mode === 'long') {
        inputFile.value = 'Laporan_Skripsi_Mahasiswa_Informatika_UMM_Yang_Sangat_Panjang_Melebihi_Batas_Maksimal_Seratus_Karakter_Pada_Validasi_Laravel.pdf';
      }
      form.submit();
    }

    function getApiBase() {
      return window.location.pathname.indexOf('/Week11/') !== -1 ? '/Week11/api' : '/api';
    }

    function loadStoredJwtToken() {
      try {
        const token = sessionStorage.getItem('cepatik_jwt_token') || localStorage.getItem('cepatik_jwt_token') || '';
        const input = document.getElementById('activeJwtTokenInput');
        if (input && token) input.value = token;
      } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', loadStoredJwtToken);

    function copyJwtToken() {
      const input = document.getElementById('activeJwtTokenInput');
      if (!input || !input.value) {
        alert('Belum ada JWT Token. Klik tombol "01 LOGIN" terlebih dahulu.');
        return;
      }
      if (navigator.clipboard) {
        navigator.clipboard.writeText(input.value).catch(function () {});
      }
      if (typeof showToast === 'function') {
        showToast('JWT access_token berhasil disalin ke clipboard!', 'toast-success');
      }
    }

    function clearJwtToken() {
      const input = document.getElementById('activeJwtTokenInput');
      if (input) input.value = '';
      try {
        sessionStorage.removeItem('cepatik_jwt_token');
        localStorage.removeItem('cepatik_jwt_token');
      } catch (e) {}
      if (typeof showToast === 'function') {
        showToast('JWT token dihapus dari browser.', 'toast-info');
      }
    }

    async function runJwtDemo(scenario) {
      const titleEl = document.getElementById('apiConsoleTitle');
      const statusEl = document.getElementById('apiConsoleStatus');
      const outputEl = document.getElementById('apiConsoleOutput');
      const tokenInput = document.getElementById('activeJwtTokenInput');
      const apiBase = getApiBase();

      let url = apiBase + '/orders';
      let method = 'GET';
      let headers = { 'Accept': 'application/json' };
      let body = null;
      let label = '';

      if (scenario === '01_login_valid') {
        url = apiBase + '/login';
        method = 'POST';
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify({ email: 'user@example.com', password: 'password' });
        label = '01 LOGIN · POST /api/login (email & password benar)';
      } else if (scenario === '01_login_wrong_pass') {
        url = apiBase + '/login';
        method = 'POST';
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify({ email: 'user@example.com', password: 'password_salah' });
        label = '01B LOGIN · POST /api/login (password salah)';
      } else if (scenario === '01_login_no_user') {
        url = apiBase + '/login';
        method = 'POST';
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify({ email: 'tidakada@cepatik.id', password: 'password' });
        label = '01C LOGIN · POST /api/login (user tidak ditemukan)';
      } else if (scenario === '03_get_with_token') {
        const activeToken = tokenInput ? tokenInput.value.trim() : '';
        if (activeToken) {
          headers['Authorization'] = 'Bearer ' + activeToken;
        }
        label = '03 GET /api/orders · Header Authorization: Bearer <access_token>';
      } else if (scenario === '04_remove_token') {
        label = '04 REMOVE TOKEN · GET /api/orders (Tanpa Header Authorization)';
      } else if (scenario === '05_invalid_token') {
        headers['Authorization'] = 'Bearer invalidtoken';
        label = '05 INVALID TOKEN · GET /api/orders (Header Authorization: Bearer invalidtoken)';
      }

      titleEl.textContent = '⏳ Request: ' + label;

      try {
        const fetchOpts = { method, headers };
        if (body !== null) fetchOpts.body = body;

        const res = await fetch(url, fetchOpts);
        const data = await res.json();

        titleEl.textContent = 'Request: ' + label;
        statusEl.textContent = res.status + (res.status === 401 ? ' UNAUTHORIZED' : (res.status === 422 ? ' UNPROCESSABLE' : ' OK'));
        statusEl.className = 'api-status-pill ' + (res.status >= 400 ? 'status-422' : 'status-200');
        outputEl.textContent = JSON.stringify(data, null, 2);

        if (scenario === '01_login_valid' && res.ok && data.access_token) {
          if (tokenInput) tokenInput.value = data.access_token;
          try {
            sessionStorage.setItem('cepatik_jwt_token', data.access_token);
            localStorage.setItem('cepatik_jwt_token', data.access_token);
          } catch (e) {}
        }
      } catch (err) {
        statusEl.textContent = 'ERROR';
        statusEl.className = 'api-status-pill status-422';
        outputEl.textContent = String(err);
      }
    }
  </script>

</body>

</html>
