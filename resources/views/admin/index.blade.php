<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Panel operasional Cepatik untuk memantau antrean cetak, pengantaran area kampus, status mesin kiosk, dan pesan pelanggan secara langsung.">
  <meta name="robots" content="noindex, nofollow">
  <title>Panel Operasional Admin — Cepatik</title>
  <link rel="canonical" href="<?= htmlspecialchars(url('/admin')); ?>">

  <link rel="icon" type="image/svg+xml" href="/assets/images/icon.svg">
  <link rel="icon" type="image/png" href="/assets/images/icon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script>(function(){try{var m=localStorage.getItem('cepatik_theme')||'auto';var d=m==='dark'||(m==='auto'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');document.documentElement.setAttribute('data-theme-mode',m);}catch(e){}})();</script>

  <link rel="preload" href="/assets/css/style.css" as="style">
  <link rel="stylesheet" href="/assets/css/style.css">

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

  <script src="/assets/js/theme.js" defer></script>
  <script src="/assets/js/admin.js" defer></script>
</head>

<body class="admin-body">

  <header class="admin-header">
    <div class="admin-header-inner">
      <div class="admin-brand-wrap">
        <a href="/" class="logo" title="Beranda Cepatik">
          <img src="/assets/images/logo.svg" alt="Logo Cepatik — Panel Operasional" width="180" height="44" fetchpriority="high" decoding="async">
        </a>
        <span class="admin-badge-panel">Panel Operasional</span>
        <div class="admin-mobile-header-tools">
          <button type="button" class="btn-theme-toggle btn-theme-compact" data-theme-toggle="1" data-theme-compact="1" title="Ubah tema tampilan" aria-label="Ubah tema tampilan"></button>
          <button type="button" class="admin-mobile-profile-trigger" id="btnMobileHeaderProfile" aria-label="Buka profil admin">
            <span class="operator-avatar" id="mobileHeaderAvatar">A</span>
          </button>
        </div>
      </div>

      <div class="admin-header-actions">
        <button type="button" class="btn-theme-toggle" data-theme-toggle="1" title="Ubah tema tampilan">
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
          <span class="theme-toggle-label">Auto</span>
        </button>
        <a href="/" class="btn btn-cek" style="font-size: 12px; padding: 7px 14px;">Lihat Beranda</a>

        <div class="kiosk-filter-select-wrap" id="kioskSwitcherWrap">
          <select id="selectKioskAdminFilter" class="kiosk-filter-select" title="Saring lokasi kiosk">
            <option value="all">Semua Lokasi</option>
            <option value="umm_perpus">Perpustakaan Pusat Lt. 1</option>
            <option value="umm_gkb1">GKB 1 UMM</option>
            <option value="umm_gkb2">GKB 2 Lobby Lt. 1</option>
            <option value="umm_lab_it">Lab Informatika Lt. 6</option>
            <option value="campus_delivery">Khusus Antar Kampus</option>
          </select>
        </div>

        <button type="button" class="operator-profile-badge" onclick="switchAdminTab('profile')" title="Buka Profil & Pengaturan" style="cursor: pointer; border: 1px solid var(--border-color); background: #FFFFFF;">
          <span class="operator-avatar" id="operatorAvatar">A</span>
          <div style="text-align: left;">
            <div style="font-weight: 700; font-size: 12px; color: var(--text-dark);" id="operatorNameDisplay">Administrator</div>
            <div style="font-size: 10px; color: var(--text-muted);" id="operatorRoleDisplay">Super Admin</div>
          </div>
        </button>

        <button type="button" class="btn-logout" onclick="logoutAdmin()">Keluar</button>
      </div>
    </div>
  </header>

  <main class="admin-shell">
    <h1 class="sr-only">Panel Pengelolaan Antrean, Pesan Pelanggan, dan Mesin Kiosk Cepatik</h1>

    <aside class="admin-sidebar">
      <nav class="admin-sidebar-nav" aria-label="Menu Panel Admin">
        <button type="button" class="admin-side-btn active" data-admin-tab="orders" id="sideTabOrders">
          <span>Antrean Pesanan</span>
          <span class="admin-side-count" id="sideOrdersCount">0</span>
        </button>
        <button type="button" class="admin-side-btn" data-admin-tab="chat" id="sideTabChat">
          <span>Pesan Pelanggan</span>
          <span class="admin-side-badge" id="sideChatUnread" style="display: none;">0</span>
        </button>
        <button type="button" class="admin-side-btn" data-admin-tab="kiosks" id="sideTabKiosks">
          <span>Unit Kiosk</span>
          <span class="admin-side-count"><?= count($kiosks); ?></span>
        </button>
        <button type="button" class="admin-side-btn" data-admin-tab="reviews" id="sideTabReviews">
          <span>Ulasan &amp; Rating</span>
          <span class="admin-side-count" id="sideReviewsCount">0</span>
        </button>
        <button type="button" class="admin-side-btn" data-admin-tab="profile" id="sideTabProfile">
          <span>Profil Akun</span>
        </button>
      </nav>

      <div class="admin-sidebar-footer">
        <div id="activeKioskTopbar">Semua Titik Kampus III UMM</div>
        <div id="liveClock"><?= date('d M Y, H:i') ?> WIB</div>
      </div>
    </aside>

    <div class="admin-workspace">

      <?php if (session('success')): ?>
      <div class="laravel-flash-banner" role="alert">
        <span><?= htmlspecialchars(session('success')); ?></span>
      </div>
      <?php endif; ?>

      <?php if (session('error')): ?>
      <div class="laravel-error-banner" role="alert">
        <span><?= htmlspecialchars(session('error')); ?></span>
      </div>
      <?php endif; ?>

      <section id="adminSectionOrders" class="admin-tab-section">
        <div class="admin-workspace-head">
          <div>
            <h2>Antrean Cetak &amp; Pengantaran Kampus</h2>
            <p>Pantau pesanan masuk, perbarui status pengerjaan, atau tambah pesanan loket secara langsung.</p>
          </div>
          <div class="admin-head-actions">
            <button type="button" class="btn btn-cek" id="btnRefreshOrders" onclick="fetchOrdersFromApi(true)">Muat Ulang</button>
            <button type="button" class="btn btn-cek" id="btnRunRetention" onclick="runZeroRetention()">Bersihkan Selesai</button>
            <button type="button" class="btn-add-order" onclick="openOrderModal('create')">+ Tambah Pesanan</button>
          </div>
        </div>

        <div class="admin-metrics-grid">
          <article class="admin-metric-card">
            <span class="admin-metric-title">Total Pesanan</span>
            <div class="admin-metric-value" id="metricTotalOrders">0</div>
            <div class="admin-metric-footer"><span id="metricCompletedOrders">0 selesai</span></div>
          </article>
          <article class="admin-metric-card">
            <span class="admin-metric-title">Perlu Diproses</span>
            <div class="admin-metric-value" id="metricPendingOrders" style="color: var(--primary);">0</div>
            <div class="admin-metric-footer">Menunggu / sedang cetak</div>
          </article>
          <article class="admin-metric-card">
            <span class="admin-metric-title">Antar Kampus</span>
            <div class="admin-metric-value" id="metricCampusDeliveries">0</div>
            <div class="admin-metric-footer">Area Kampus III UMM</div>
          </article>
          <article class="admin-metric-card">
            <span class="admin-metric-title">Total Omzet</span>
            <div class="admin-metric-value" id="metricTotalRevenue" style="color: #0F6E4A;">Rp 0</div>
            <div class="admin-metric-footer">Unit aktif: <strong id="metricActiveKiosks"><?= $onlineKiosksCount; ?> / <?= count($kiosks); ?></strong></div>
          </article>
        </div>

        <div class="admin-card">
          <div class="admin-filter-bar">
            <div class="admin-filter-pills" id="statusFilterPills">
              <button type="button" class="filter-pill active" data-filter="Semua">Semua</button>
              <button type="button" class="filter-pill" data-filter="Menunggu Pembayaran">Belum Bayar</button>
              <button type="button" class="filter-pill" data-filter="Menunggu Cetak">Menunggu Cetak</button>
              <button type="button" class="filter-pill" data-filter="Sedang Diproses">Diproses</button>
              <button type="button" class="filter-pill" data-filter="Siap Diambil">Siap Diambil</button>
              <button type="button" class="filter-pill" data-filter="Sedang Diantar">Sedang Diantar</button>
              <button type="button" class="filter-pill" data-filter="Selesai">Selesai</button>
            </div>
            <div class="admin-search-box">
              <input type="text" id="adminSearchInput" placeholder="Cari tiket, nama berkas, penerima, atau gedung...">
            </div>
          </div>

          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Tiket</th>
                  <th>Berkas &amp; Spesifikasi</th>
                  <th>Pengambilan / Pengantaran</th>
                  <th>Pembayaran</th>
                  <th>Status</th>
                  <th style="text-align: right;">Aksi</th>
                </tr>
              </thead>
              <tbody id="adminOrderTableBody">
                <tr class="admin-loading-row">
                  <td colspan="6">Memuat daftar pesanan...</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div id="emptyOrderState" class="admin-empty-state" style="display: none;">
            <p>Belum ada pesanan yang sesuai dengan filter saat ini.</p>
          </div>
        </div>
      </section>

      <section id="adminSectionChat" class="admin-tab-section" style="display: none;">
        <div class="admin-workspace-head">
          <div>
            <h2>Pesan Masuk Pelanggan</h2>
            <p>Semua percakapan bantuan dari halaman Beranda dan Cetak masuk langsung ke sini.</p>
          </div>
          <button type="button" class="btn btn-cek" onclick="fetchAdminChatThreads(true)">Segarkan Inbox</button>
        </div>

        <div class="admin-chat-inbox" id="adminChatInbox">
          <div class="admin-chat-threads" id="adminChatThreadsList">
            <div class="admin-chat-empty">Memuat daftar percakapan...</div>
          </div>
          <div class="admin-chat-conversation" id="adminChatConversation">
            <div class="admin-chat-conv-head" id="adminChatConvHeadWrap">
              <button type="button" class="admin-chat-back-btn" id="btnAdminChatBack" onclick="closeMobileAdminChat()" aria-label="Kembali ke daftar chat">
                <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                  <line x1="19" y1="12" x2="5" y2="12"></line>
                  <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
              </button>
              <div class="admin-chat-head-avatar" id="adminChatHeadAvatar" style="display: none;">M</div>
              <div class="admin-chat-head-info">
                <strong id="adminChatConvHead">Pilih percakapan untuk mulai membalas</strong>
                <span id="adminChatConvSub">Klik salah satu pelanggan di daftar chat</span>
              </div>
            </div>
            <div class="admin-chat-conv-body" id="adminChatConvBody">
              <div class="admin-chat-empty">Belum ada percakapan dipilih.</div>
            </div>
            <div class="chat-quick-replies admin-quick-replies" id="adminChatQuickReplies" style="display: none;">
              <button type="button" class="chat-quick-chip" data-admin-quick="Halo kak, pesanan sedang kami cetak ya.">Sedang dicetak</button>
              <button type="button" class="chat-quick-chip" data-admin-quick="Dokumen sudah siap diambil di mesin kiosk.">Siap diambil</button>
              <button type="button" class="chat-quick-chip" data-admin-quick="Kurir sedang menuju titik pengantaran kakak.">Kurir OTW</button>
              <button type="button" class="chat-quick-chip" data-admin-quick="Kurir sudah sampai di lokasi tujuan ya kak.">Sudah sampai</button>
              <button type="button" class="chat-quick-chip" data-admin-quick="Pembayaran sudah terkonfirmasi, terima kasih kak!">Bayar lunas</button>
            </div>
            <form class="admin-chat-reply-form" id="adminChatReplyForm" style="display: none;" autocomplete="off">
              <input type="text" id="adminChatReplyInput" placeholder="Ketik pesan..." maxlength="1000" autocomplete="off" required>
              <button type="submit" class="btn-chat-send-icon" aria-label="Kirim balasan">
                <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <line x1="22" y1="2" x2="11" y2="13"></line>
                  <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
              </button>
            </form>
          </div>
        </div>
      </section>

      <section id="adminSectionKiosks" class="admin-tab-section" style="display: none;">
        <div class="admin-workspace-head">
          <div>
            <h2>Status Mesin Kiosk &amp; Stok Kertas</h2>
            <p>Perbarui ketersediaan baki kertas A4/F4 serta status online/offline mesin kiosk kampus.</p>
          </div>
          <button type="button" class="btn btn-cek" onclick="fetchKiosksFromApi()">Segarkan Kiosk</button>
        </div>

        <div class="kiosk-grid-cards" id="kioskGridCards" style="padding: 0;"></div>
      </section>

      <section id="adminSectionReviews" class="admin-tab-section" style="display: none;">
        <div class="admin-workspace-head">
          <div>
            <h2>Rating &amp; Ulasan Mahasiswa</h2>
            <p>Rata-rata rating layanan: <strong id="adminReviewAvg">0.0 / 5</strong> (<span id="adminReviewTotal">0</span> ulasan)</p>
          </div>
          <button type="button" class="btn btn-cek" onclick="fetchAdminReviews(true)">Segarkan Ulasan</button>
        </div>

        <div class="admin-card">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Pengulas</th>
                  <th>Rating</th>
                  <th>Ulasan</th>
                  <th>Tiket / Detail</th>
                  <th style="text-align: right;">Aksi</th>
                </tr>
              </thead>
              <tbody id="adminReviewsTableBody">
                <tr class="admin-loading-row"><td colspan="5">Memuat ulasan...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section id="adminSectionProfile" class="admin-tab-section" style="display: none;">
        <div class="admin-workspace-head">
          <div>
            <h2>Profil &amp; Pengaturan Operator</h2>
            <p>Informasi akun aktif, filter lokasi kiosk, dan pintasan operasional.</p>
          </div>
        </div>

        <div class="admin-profile-card">
          <div class="admin-profile-top">
            <div class="admin-profile-avatar-lg" id="profileAvatarBig">A</div>
            <div class="admin-profile-meta">
              <strong id="profileNameBig">Administrator</strong>
              <span id="profileEmailBig">admin@cepatik.id</span>
              <div class="admin-profile-badges">
                <span class="admin-tag-delivery is-campus" id="profileRoleBig">Super Admin</span>
                <span class="admin-tag-delivery is-kiosk" id="profileKioskBig">Semua Titik Kampus</span>
              </div>
            </div>
          </div>

          <div class="admin-profile-section">
            <label for="selectKioskMobileProfile">Filter Lokasi Kiosk Aktif</label>
            <select id="selectKioskMobileProfile" class="kiosk-filter-select" style="width: 100%; height: 40px;">
              <option value="all">Semua Lokasi</option>
              <option value="umm_perpus">Perpustakaan Pusat Lt. 1</option>
              <option value="umm_gkb1">GKB 1 UMM</option>
              <option value="umm_gkb2">GKB 2 Lobby Lt. 1</option>
              <option value="umm_lab_it">Lab Informatika Lt. 6</option>
              <option value="campus_delivery">Khusus Antar Kampus</option>
            </select>
          </div>

          <div class="admin-profile-section">
            <div class="admin-profile-perm-title">Tampilan Tema</div>
            <div class="theme-segmented" role="group" aria-label="Pilih mode tema">
              <button type="button" class="theme-seg-btn" data-theme-choice="auto">Auto</button>
              <button type="button" class="theme-seg-btn" data-theme-choice="light">Terang</button>
              <button type="button" class="theme-seg-btn" data-theme-choice="dark">Gelap</button>
            </div>
          </div>

          <div class="admin-profile-section">
            <div class="admin-profile-perm-title">Hak Akses Akun</div>
            <p class="admin-profile-perm-desc" id="profilePermSummary">Akses penuh semua kiosk, hapus pesanan, dan moderasi ulasan.</p>
          </div>

          <div class="admin-profile-actions">
            <button type="button" class="btn btn-cek" onclick="fetchOrdersFromApi(true)">Muat Ulang Data</button>
            <button type="button" class="btn btn-cek" onclick="runZeroRetention()">Bersihkan Selesai</button>
            <a href="/" class="btn btn-cek" style="justify-content: center;">Lihat Web Beranda</a>
            <button type="button" class="btn-profile-logout" onclick="logoutAdmin()">Keluar dari Akun</button>
          </div>
        </div>
      </section>

    </div>
  </main>

  <button type="button" class="admin-mobile-fab" id="btnMobileAddOrder" onclick="openOrderModal('create')" aria-label="Tambah pesanan baru">+</button>

  <nav class="admin-mobile-bottom-nav" aria-label="Navigasi Mobile Admin">
    <button type="button" class="admin-bottom-btn active" data-admin-tab="orders">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
      </svg>
      <span>Antrean</span>
    </button>
    <button type="button" class="admin-bottom-btn" data-admin-tab="chat">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
      </svg>
      <span>Chat</span>
      <em class="admin-bottom-badge" id="bottomChatUnread" style="display: none;">0</em>
    </button>
    <button type="button" class="admin-bottom-btn" data-admin-tab="kiosks">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="2" y="3" width="20" height="8" rx="2"></rect>
        <rect x="2" y="13" width="20" height="8" rx="2"></rect>
      </svg>
      <span>Kiosk</span>
    </button>
    <button type="button" class="admin-bottom-btn" data-admin-tab="reviews">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
      </svg>
      <span>Ulasan</span>
    </button>
    <button type="button" class="admin-bottom-btn" data-admin-tab="profile">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
      <span>Profil</span>
    </button>
  </nav>

  <footer class="login-footer-text" style="padding: 18px 16px; text-align: center;">
    © 2026 Cepatik Kampus UMM · Panel Operasional
  </footer>

  <div class="admin-modal-backdrop" id="orderFormModal" aria-hidden="true">
    <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="orderModalTitle">
      <div class="admin-card-head" style="border-bottom: 1px solid var(--border-color); padding: 18px 24px;">
        <div>
          <h3 id="orderModalTitle" style="font-size: 16px; font-weight: 700; color: var(--text-dark);">Tambah Pesanan Baru</h3>
          <p id="orderModalSubtitle" style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Catat pesanan loket atau ubah rincian pesanan pelanggan.</p>
        </div>
        <button type="button" class="btn btn-cek" onclick="closeOrderModal()" style="padding: 6px 12px; font-size: 12px;">Tutup</button>
      </div>

      <form id="adminOrderModalForm" class="crud-form-body">
        <input type="hidden" id="modalOrderId" value="">
        <div id="orderModalError" class="admin-modal-error"></div>

        <div class="crud-form-grid">
          <div class="crud-field span-2">
            <label for="modalFileName">Nama Berkas Dokumen</label>
            <input type="text" id="modalFileName" required maxlength="100" placeholder="Contoh: Laporan_Praktikum.pdf">
          </div>

          <div class="crud-field">
            <label for="modalPages">Jumlah Halaman</label>
            <input type="number" id="modalPages" min="1" max="2000" value="10" required>
          </div>

          <div class="crud-field">
            <label for="modalCopies">Jumlah Rangkap</label>
            <input type="number" id="modalCopies" min="1" max="500" value="1" required>
          </div>

          <div class="crud-field">
            <label for="modalPaperType">Jenis Kertas</label>
            <select id="modalPaperType">
              <option value="a4_75">A4 Standard (75 GSM)</option>
              <option value="a4_80">A4 Tebal (80 GSM)</option>
              <option value="f4_80">F4 Folio (80 GSM)</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modalInkMode">Mode Tinta</label>
            <select id="modalInkMode">
              <option value="bw">Hitam Putih</option>
              <option value="color_std">Warna Standar</option>
              <option value="color_full">Full Color Foto</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modalFinishing">Penjilidan</label>
            <select id="modalFinishing">
              <option value="none">Tanpa Jilid</option>
              <option value="steples">Steples Pojok</option>
              <option value="lakban">Jilid Lakban Mika</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modalStatus">Status Pesanan</label>
            <select id="modalStatus">
              <option value="Menunggu Pembayaran">Menunggu Pembayaran</option>
              <option value="Menunggu Cetak">Menunggu Cetak</option>
              <option value="Sedang Diproses">Sedang Diproses</option>
              <option value="Siap Diambil">Siap Diambil</option>
              <option value="Sedang Diantar">Sedang Diantar</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>

          <div class="crud-field">
            <label for="modalDeliveryType">Metode Pengambilan</label>
            <select id="modalDeliveryType" onchange="toggleModalDeliveryFields()">
              <option value="kiosk">Ambil di Kiosk (Gratis)</option>
              <option value="campus">Antar Area Kampus (+Rp 2.000)</option>
            </select>
          </div>

          <div class="crud-field span-2" id="modalKioskWrap">
            <label for="modalKioskName">Lokasi Kiosk</label>
            <select id="modalKioskName">
              <?php foreach ($kiosks as $k): ?>
              <option value="<?= htmlspecialchars($k->name); ?>"><?= htmlspecialchars($k->name); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="crud-field" id="modalCampusLocWrap" style="display: none;">
            <label for="modalDeliveryLocation">Gedung Tujuan Kampus</label>
            <input type="text" id="modalDeliveryLocation" placeholder="Contoh: GKB 3 (Gedung Kuliah Bersama III)">
          </div>

          <div class="crud-field" id="modalCampusDetailWrap" style="display: none;">
            <label for="modalDeliveryDetail">Detail Ruangan</label>
            <input type="text" id="modalDeliveryDetail" placeholder="Contoh: Lantai 4, Ruang 408">
          </div>

          <div class="crud-field" id="modalRecipientWrap" style="display: none;">
            <label for="modalRecipientName">Nama Penerima</label>
            <input type="text" id="modalRecipientName" placeholder="Nama mahasiswa">
          </div>
        </div>

        <div class="crud-form-footer">
          <label class="crud-duplex-toggle">
            <input type="checkbox" id="modalIsDuplex">
            <span>Cetak Bolak-Balik (Diskon 5%)</span>
          </label>
          <div style="display: flex; gap: 10px;">
            <button type="button" class="btn btn-cek" onclick="closeOrderModal()">Batal</button>
            <button type="submit" class="btn-crud-submit" id="btnModalSubmit">Simpan Pesanan</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div id="thermalPrintArea" class="thermal-print-area" aria-hidden="true"></div>
  <div id="adminToastContainer" class="admin-toast-container"></div>

</body>

</html>
