<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Unggah dokumen atau foto untuk dicetak di Cepatik. Pilih ambil mandiri di kiosk atau antar area Kampus III UMM dengan peta interaktif dan pembayaran langsung di web.">
  <meta name="robots" content="index, follow">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Pemesanan Cetak — {{ $site_info['nama'] }}">
  <meta property="og:description" content="Unggah berkas hingga 2 MB, atur spesifikasi cetak, pilih kiosk atau titik antar kampus di peta, lalu bayar langsung di web.">
  <meta property="og:url" content="{{ url('/cetak') }}">
  <title>Pemesanan Cetak — {{ $site_info['nama'] }}</title>
  <link rel="canonical" href="{{ url('/cetak') }}">

  <link rel="icon" type="image/svg+xml" href="/assets/images/icon.svg">
  <link rel="icon" type="image/png" href="/assets/images/icon.png">
  <link rel="shortcut icon" href="/favicon.ico">
  <script>(function(){try{var m=localStorage.getItem('cepatik_theme')||'auto';var d=m==='dark'||(m==='auto'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');document.documentElement.setAttribute('data-theme-mode',m);}catch(e){}})();</script>

  <link rel="preload" href="/assets/css/style.css" as="style">
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

  <script>
    window.LARAVEL_DB_ORDERS = @json($clientOrders);
    window.LARAVEL_DB_KIOSKS = @json($daftar_kiosk);
    window.CEPATIK_CAMPUS_SPOTS = @json($daftar_lokasi_antar);
    window.CEPATIK_PAYMENT_METHODS = @json($daftar_metode_bayar);
    window.CEPATIK_DELIVERY_FEE = {{ (int) $site_info['ongkir_kampus'] }};
  </script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer crossorigin=""></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer crossorigin=""></script>
  <script src="/assets/js/theme.js" defer></script>
  <script src="/db/database.js" defer></script>
  <script src="/assets/js/sistem.js" defer></script>
  <script src="/assets/js/chat.js" defer></script>
</head>

<body class="app-body">

  <header class="app-navbar">
    <div class="app-navbar-inner">
      <div style="display: flex; align-items: center; gap: 14px;">
        <a href="/" class="logo" title="Kembali ke Beranda">
          <img src="/assets/images/logo.svg" alt="Logo {{ $site_info['nama'] }} — Layanan Cetak Kampus" width="180" height="44" fetchpriority="high" decoding="async">
        </a>
        <span class="app-status-pill">Kampus III UMM</span>
      </div>

      <div style="display: flex; align-items: center; gap: 10px;">
        <button type="button" class="btn-theme-toggle" data-theme-toggle="1" title="Ubah tema tampilan">
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
          <span class="theme-toggle-label">Auto</span>
        </button>
        <button type="button" class="btn-back-home" data-open-chat="1">
          <span>Chat Operator</span>
        </button>
        <a href="/" class="btn-back-home">
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span>Beranda</span>
        </a>
      </div>
    </div>
  </header>

  <div class="app-wrapper">
    <h1 class="sr-only">Pemesanan Cetak Dokumen dan Foto {{ $site_info['nama'] }}</h1>

    <nav class="wizard-progress" aria-label="Langkah Pemesanan">
      <div class="wizard-step active" id="stepIndicator1" onclick="pindahLangkah(1)">
        <span class="step-num">1</span>
        <span>Unggah Berkas</span>
      </div>
      <div class="wizard-step" id="stepIndicator2" onclick="pindahLangkah(2)">
        <span class="step-num">2</span>
        <span>Atur Cetakan</span>
      </div>
      <div class="wizard-step" id="stepIndicator3" onclick="pindahLangkah(3)">
        <span class="step-num">3</span>
        <span>Pengambilan &amp; Peta</span>
      </div>
      <div class="wizard-step" id="stepIndicator4" onclick="pindahLangkah(4)">
        <span class="step-num">4</span>
        <span>Pembayaran</span>
      </div>
      <div class="wizard-step" id="stepIndicator5">
        <span class="step-num">5</span>
        <span>Tiket Selesai</span>
      </div>
    </nav>

    <div class="app-grid-layout">

      <main class="app-main-panel">

        <section class="step-panel active-panel" data-step="1">
          <header class="panel-header">
            <h2>Langkah 1: Unggah Dokumen atau Foto</h2>
            <p>Unggah berkas siap cetak berformat PDF, DOCX, PPTX, JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</p>
          </header>

          <div id="wizardUploadError" role="alert" class="wizard-alert-error" style="display: none;">
            <span id="wizardUploadErrorText"></span>
          </div>

          <label for="inputAppFile" class="dropzone-label" style="max-width: 100%;" id="boxUploadArea">
            <input type="file" id="inputAppFile" name="image" style="display: none;" accept=".pdf,.docx,.doc,.pptx,.ppt,.jpg,.jpeg,.png,.webp">
            <div class="dropzone-content">
              <div class="dropzone-icon-box">
                <svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
              </div>
              <h3 class="dropzone-title">Klik atau tarik berkas ke area ini</h3>
              <p class="dropzone-subtitle">Mendukung dokumen (PDF, Word, PowerPoint) dan foto (JPG, PNG, WEBP) · Maks. 2 MB</p>
              <div class="dropzone-badges">
                <span>Pratinjau Foto Langsung</span>
                <span>Deteksi Halaman Awal</span>
                <span>Privasi Berkas Terjaga</span>
              </div>
            </div>
          </label>

          <div class="uploaded-preview-box" id="previewUpload" style="display: none;">
            <div class="file-preview-left">
              <img id="previewThumbImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="Pratinjau foto yang akan dicetak" width="52" height="52" loading="lazy" decoding="async" style="display: none; width: 52px; height: 52px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border-color); flex-shrink: 0;">
              <div class="file-badge-icon" id="previewFileBadgeIcon">PDF</div>
              <div class="file-badge-meta">
                <h3 id="previewNamaFile">Nama_Dokumen.pdf</h3>
                <p id="previewInfoFile">0 Halaman · 0 MB</p>
              </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
              <span class="file-ready-pill">Siap Cetak</span>
              <button type="button" id="btnHapusBerkas" class="btn-remove-file">Hapus</button>
            </div>
          </div>

          <div class="wizard-actions">
            <div></div>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(2)">
              <span>Lanjut: Atur Cetakan</span>
              <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="2">
          <header class="panel-header">
            <h2>Langkah 2: Opsi Cetak &amp; Penjilidan</h2>
            <p>Sesuaikan kertas, warna tinta, jumlah halaman, rangkap, dan finishing.</p>
          </header>

          <div class="form-group-title">1. Jenis Kertas</div>
          <div class="radio-pilihan-grid">
            @foreach ($pilihan_kertas as $kertas)
              <div class="radio-card opsi-app-kertas {{ $kertas['default'] ? 'selected' : '' }}">
                <input type="radio" name="app_paper" value="{{ $kertas['id'] }}" {{ $kertas['default'] ? 'checked' : '' }}>
                <span class="radio-label">{{ $kertas['nama'] }}</span>
                <span class="radio-desc">{{ $kertas['gsm'] }}</span>
                <span class="radio-price">{{ $kertas['label_harga'] }}</span>
              </div>
            @endforeach
          </div>

          <div class="form-group-title">2. Mode Warna Tinta</div>
          <div class="radio-pilihan-grid">
            @foreach ($pilihan_warna as $warna)
              <div class="radio-card opsi-app-warna {{ $warna['default'] ? 'selected' : '' }}">
                <input type="radio" name="app_color" value="{{ $warna['id'] }}" {{ $warna['default'] ? 'checked' : '' }}>
                <span class="radio-label">{{ $warna['nama_pendek'] ?? $warna['nama'] }}</span>
                <span class="radio-desc">{{ $warna['deskripsi'] }}</span>
                <span class="radio-price">{{ $warna['label_harga_per_lbr'] }}</span>
              </div>
            @endforeach
          </div>

          <div class="opsi-halaman-row" style="margin-bottom: 22px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
            <div class="input-box">
              <label for="inputAppHalaman">Jumlah Halaman</label>
              <div class="input-number-wrap">
                <input type="number" id="inputAppHalaman" value="12" min="1" max="500">
                <span style="font-size: 12px; color: var(--text-muted);">Hlm</span>
              </div>
            </div>

            <div class="input-box">
              <label for="inputRangkap">Jumlah Rangkap</label>
              <div class="input-number-wrap">
                <input type="number" id="inputRangkap" value="1" min="1" max="20">
                <span style="font-size: 12px; color: var(--text-muted);">Set</span>
              </div>
            </div>

            <div class="input-box duplex-toggle-box">
              <div>
                <label for="toggleDuplexApp" style="margin-bottom: 2px;">Cetak Bolak-Balik</label>
                <span style="font-size: 11px; color: #0F6E4A; font-weight: 600;">Diskon 5% kertas</span>
              </div>
              <label class="switch">
                <input type="checkbox" id="toggleDuplexApp">
                <span class="slider"></span>
              </label>
            </div>
          </div>

          <div class="form-group-title">3. Penjilidan &amp; Finishing</div>
          <div class="radio-pilihan-grid">
            @foreach ($pilihan_jilid as $jilid)
              <div class="radio-card opsi-app-jilid {{ $jilid['default'] ? 'selected' : '' }}">
                <input type="radio" name="app_jilid" value="{{ $jilid['id'] }}" {{ $jilid['default'] ? 'checked' : '' }}>
                <span class="radio-label">{{ $jilid['nama'] }}</span>
                <span class="radio-desc">{{ $jilid['deskripsi'] }}</span>
                <span class="radio-price">{{ $jilid['label_harga'] }}</span>
              </div>
            @endforeach
          </div>

          <div class="wizard-actions">
            <button type="button" class="btn-wizard-prev" onclick="pindahLangkah(1)">
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(3)">
              <span>Lanjut: Pengambilan &amp; Peta</span>
              <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="3">
          <header class="panel-header">
            <h2>Langkah 3: Pengambilan &amp; Peta Kampus</h2>
            <p>Pilih ambil sendiri di mesin kiosk (gratis) atau diantar ke gedung di area Kampus III UMM (+Rp 2.000). Klik titik langsung pada peta.</p>
          </header>

          <div id="wizardDeliveryError" role="alert" class="wizard-alert-error" style="display: none;">
            <span id="wizardDeliveryErrorText"></span>
          </div>

          <div class="delivery-mode-switch" role="tablist">
            <button type="button" class="delivery-mode-btn active" id="btnModeKiosk" data-mode="kiosk">
              <strong>Ambil di Kiosk</strong>
              <span>Gratis · Ambil dengan kode tiket</span>
            </button>
            <button type="button" class="delivery-mode-btn" id="btnModeCampus" data-mode="campus">
              <strong>Antar Area Kampus</strong>
              <span>+Rp 2.000 · Khusus Kampus III UMM</span>
            </button>
          </div>

          <div class="cetak-map-card">
            <div class="cetak-map-toolbar">
              <div>
                <strong id="cetakMapTitle">Peta Titik Mesin Kiosk Kampus III UMM</strong>
                <span id="cetakMapHint" style="display: block;">Klik pin pada peta untuk memilih lokasi</span>
              </div>
              <button type="button" class="btn-use-gps" id="btnUseGpsLocation" style="display: none;">
                <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <circle cx="12" cy="12" r="3"></circle>
                  <path d="M12 2v3M12 19v3M2 12h3M19 12h3"></path>
                </svg>
                <span>Gunakan Lokasi Saya</span>
              </button>
            </div>
            <div id="cetakCampusMap" class="campus-map-canvas" aria-label="Peta interaktif lokasi pengambilan Kampus III UMM"></div>
            <div class="cetak-map-selected-bar" id="cetakMapSelectedBar">
              <span id="cetakMapSelectedText">Lokasi terpilih: Kiosk Perpustakaan Pusat UMM (Lt. 1)</span>
            </div>
          </div>

          <div id="panelPilihKiosk" style="display: flex; flex-direction: column; gap: 12px; margin-top: 16px;">
            @foreach ($daftar_kiosk as $kiosk)
              <div class="radio-card opsi-app-kiosk {{ $kiosk['default'] ? 'selected' : '' }} {{ $kiosk['status'] !== 'online' ? 'is-disabled-card' : '' }}"
                data-kiosk-id="{{ $kiosk['id'] }}"
                data-lat="{{ $kiosk['lat'] }}"
                data-lng="{{ $kiosk['lng'] }}"
                data-online="{{ $kiosk['status'] === 'online' ? '1' : '0' }}"
                style="padding: 16px;">
                <input type="radio" name="app_kiosk" value="{{ $kiosk['nama_lengkap_app'] }}" {{ $kiosk['default'] ? 'checked' : '' }} {{ $kiosk['status'] !== 'online' ? 'disabled' : '' }}>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                  <div>
                    <span class="radio-label" style="font-size: 14px;">{{ $kiosk['nama_lengkap_app'] }}</span>
                    <span class="radio-desc" style="font-size: 12px;">{{ $kiosk['lokasi'] }}</span>
                  </div>
                  <span class="kiosk-mini-status {{ $kiosk['status'] === 'online' ? 'online' : 'offline' }}">
                    {{ $kiosk['status'] === 'online' ? 'Siap Cetak' : 'Perawatan' }}
                  </span>
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; font-family: var(--font-mono);">
                  Jam buka: {{ $kiosk['jam_buka'] }} · Stok A4: {{ $kiosk['stok_a4'] }} lembar
                </div>
              </div>
            @endforeach
          </div>

          <div id="panelAntarKampus" class="campus-delivery-panel" style="display: none; margin-top: 16px;">
            <div class="campus-quick-label">Pintasan area populer (atau langsung klik / geser pin di peta mana saja dalam zona kampus):</div>
            <div class="campus-quick-pills">
              @foreach ($daftar_lokasi_antar as $idx => $spot)
                <button type="button"
                  class="campus-spot-chip {{ $idx === 0 ? 'selected' : '' }}"
                  data-spot-id="{{ $spot['id'] }}"
                  data-spot-name="{{ $spot['nama'] }}"
                  data-spot-lat="{{ $spot['lat'] }}"
                  data-spot-lng="{{ $spot['lng'] }}"
                  data-spot-eta="{{ $spot['eta'] }}">
                  {{ $spot['nama'] }}
                </button>
              @endforeach
            </div>

            <div class="campus-form-grid">
              <div class="input-box" style="grid-column: 1 / -1;">
                <label for="inputDeliveryPlace">Nama Tempat / Area di Kampus <span class="req-mark">*</span></label>
                <input type="text" id="inputDeliveryPlace" class="campus-text-input" placeholder="Contoh: Gazebo Taman Danau, Asrama Putri, Lapangan Helipad, atau GKB 3" maxlength="120">
                <span class="field-inline-error" id="errDeliveryPlace"></span>
              </div>
              <div class="input-box">
                <label for="inputDeliveryDetail">Patokan Spesifik / Lantai / Ruangan <span class="req-mark">*</span></label>
                <input type="text" id="inputDeliveryDetail" class="campus-text-input" placeholder="Contoh: Bangku dekat jembatan, Kamar 204, atau Lt. 4 R.408" maxlength="160">
                <span class="field-inline-error" id="errDeliveryDetail"></span>
              </div>
              <div class="input-box">
                <label for="inputRecipientName">Nama Penerima <span class="req-mark">*</span></label>
                <input type="text" id="inputRecipientName" class="campus-text-input" placeholder="Contoh: Nadia Pratama" maxlength="80">
                <span class="field-inline-error" id="errRecipientName"></span>
              </div>
              <div class="input-box" style="grid-column: 1 / -1;">
                <label for="inputDeliveryNotes">Catatan untuk Kurir (Opsional)</label>
                <input type="text" id="inputDeliveryNotes" class="campus-text-input" placeholder="Contoh: Pakai jaket krem, duduk di sisi barat lapangan" maxlength="250">
              </div>
            </div>
          </div>

          <div class="wizard-actions">
            <button type="button" class="btn-wizard-prev" onclick="pindahLangkah(2)">
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(4)">
              <span>Lanjut: Pilih Pembayaran</span>
              <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="4">
          <header class="panel-header">
            <h2>Langkah 4: Pembayaran di Dalam Web</h2>
            <p>Pilih metode pembayaran yang paling nyaman, lalu selesaikan transaksi langsung di halaman ini tanpa keluar aplikasi.</p>
          </header>

          <div id="wizardPaymentError" role="alert" class="wizard-alert-error" style="display: none;">
            <span id="wizardPaymentErrorText"></span>
          </div>

          <div class="form-group-title">Pilih Metode Pembayaran</div>
          <div class="payment-method-grid" id="paymentMethodGrid">
            @foreach ($daftar_metode_bayar as $idx => $pm)
              <button type="button" class="payment-method-card {{ $idx === 0 ? 'selected' : '' }}" data-method="{{ $pm['id'] }}" data-label="{{ $pm['nama'] }}">
                <div class="payment-method-top">
                  <strong>{{ $pm['nama'] }}</strong>
                  <span>{{ $pm['kategori'] }}</span>
                </div>
                <small>{{ $pm['deskripsi'] }}</small>
              </button>
            @endforeach
          </div>

          <div class="payment-action-bar" id="paymentInitBar">
            <div class="payment-init-info">
              <span>Total Pesanan</span>
              <strong id="qrisTotalDisplay">Rp 0</strong>
            </div>
            <button type="button" class="btn-wizard-next" id="btnCreatePayment">
              <span>Buat Tagihan Pembayaran</span>
            </button>
          </div>

          <div class="qris-card" id="paymentInvoiceBox" style="display: none;">
            <div class="invoice-head-pill" id="invoiceMethodTitle">PEMBAYARAN QRIS CEPATIK</div>

            <div class="qris-image-wrap" id="qrCodeRenderWrap">
              <div id="qrCodeCanvas"></div>
              <span class="qr-caption" id="qrCaptionText">Pindai kode QR di atas menggunakan aplikasi pembayaran</span>
            </div>

            <div class="transfer-dest-box" id="transferDestBox" style="display: none;">
              <div class="transfer-dest-label" id="transferDestTypeLabel">Nomor Rekening / Tujuan Transfer</div>
              <div class="transfer-dest-number-row">
                <strong id="transferDestNumber">-</strong>
                <button type="button" class="btn-copy-mini" id="btnCopyDestNumber">Salin</button>
              </div>
              <div class="transfer-dest-holder">Atas nama: <strong id="transferDestName">Cepatik Kampus UMM</strong></div>
            </div>

            <div class="invoice-amount-box">
              <div class="invoice-amount-row">
                <span>Nominal Pesanan</span>
                <strong id="invoiceBaseAmount">Rp 0</strong>
              </div>
              <div class="invoice-amount-row">
                <span>Kode Unik</span>
                <strong id="invoiceUniqueCode">+Rp 0</strong>
              </div>
              <div class="invoice-amount-row is-total">
                <span>Total Bayar Tepat</span>
                <strong id="invoiceExactTotal">Rp 0</strong>
              </div>
            </div>

            <p class="invoice-note">Harap transfer sesuai nominal tepat (termasuk kode unik) agar verifikasi pembayaran berjalan otomatis.</p>

            <span class="qris-timer-pill" id="qrisTimerText">Sisa Waktu Bayar: 50:00</span>

            <div class="invoice-status-line" id="invoiceStatusLine">
              Menunggu pembayaran terdeteksi otomatis...
            </div>

            <div class="invoice-btn-group">
              <button type="button" class="btn-wizard-prev" id="btnCheckPaymentStatus">Cek Status Sekarang</button>
              <button type="button" class="btn-wizard-next" id="btnConfirmDemoPayment" style="display: none; background-color: #0F6E4A;">Konfirmasi Pembayaran</button>
            </div>
          </div>

          <div class="wizard-actions">
            <button type="button" class="btn-wizard-prev" onclick="pindahLangkah(3)">
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-prev" data-open-chat="1">
              <span>Kendala Bayar? Chat Operator</span>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="5">
          <div class="ticket-success-box">
            <div class="ticket-check-circle">
              <svg class="icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>

            <h2 style="font-size: 22px; font-weight: 800; color: #0F6E4A; margin-bottom: 4px;">Pembayaran Terkonfirmasi</h2>
            <p style="font-size: 13px; color: var(--text-muted); max-width: 480px; margin: 0 auto;">
              Pesanan cetakmu sudah masuk ke antrean. Simpan kode tiket di bawah untuk pelacakan atau pengambilan.
            </p>

            <div class="ticket-code-display">
              <span style="font-size: 11px; text-transform: uppercase; font-family: var(--font-mono); font-weight: 700; color: var(--text-muted); letter-spacing: 1px;">Kode Tiket Pesanan</span>
              <div class="ticket-big-code" id="displayTiket">CPT-8492</div>
              <div class="ticket-pin-info" id="displayTicketHint">
                Gunakan kode tiket ini di mesin kiosk atau pantau statusnya di halaman Beranda.
              </div>
            </div>

            <div class="ticket-detail-summary">
              <div class="ticket-detail-row">
                <span>Metode</span>
                <strong id="displayMetodeSukses">Ambil di Kiosk</strong>
              </div>
              <div class="ticket-detail-row">
                <span>Lokasi / Tujuan</span>
                <strong id="displayLokasiSukses">Kiosk Perpustakaan Pusat UMM (Lt. 1)</strong>
              </div>
              <div class="ticket-detail-row" id="rowDetailRuanganSukses" style="display: none;">
                <span>Detail Ruangan &amp; Penerima</span>
                <strong id="displayRuanganSukses">-</strong>
              </div>
              <div class="ticket-detail-row">
                <span>Status Pembayaran</span>
                <strong style="color: #0F6E4A;" id="displayPaymentSukses">Lunas</strong>
              </div>
              <div class="ticket-detail-row">
                <span>Status Pesanan</span>
                <strong id="displayStorageStatus" style="color: #0F6E4A;">Masuk Antrean Cetak</strong>
              </div>
            </div>

            <div id="ticketStoragePreviewBox" style="display: none; background: #FAF7F2; border: 1px solid var(--border-color); border-radius: 12px; padding: 14px; margin-bottom: 22px; text-align: left;">
              <div style="font-size: 11px; font-weight: 700; color: var(--primary); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.4px;">
                Pratinjau Berkas
              </div>
              <div id="ticketStoragePreviewContent"></div>
            </div>

            <div class="cetak-inline-review" id="cetakInlineReviewBox">
              <div class="cetak-review-title">Beri Rating Pengalaman Pemesanan</div>
              <form id="formCetakReview" class="cetak-review-form">
                <div class="star-picker" id="cetakStarPicker" style="justify-content: center;">
                  @for ($s = 1; $s <= 5; $s++)
                    <button type="button" class="star-pick-btn active" data-rating="{{ $s }}" aria-label="{{ $s }} bintang">
                      <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                      </svg>
                    </button>
                  @endfor
                </div>
                <input type="hidden" id="cetakReviewRating" value="5">
                <div class="campus-form-grid" style="margin-top: 10px;">
                  <input type="text" id="cetakReviewName" class="campus-text-input" placeholder="Nama kamu" maxlength="80" required>
                  <input type="text" id="cetakReviewFaculty" class="campus-text-input" placeholder="Jurusan / Fakultas (opsional)" maxlength="100">
                </div>
                <input type="text" id="cetakReviewComment" class="campus-text-input" style="margin-top: 8px;" placeholder="Tulis ulasan singkatmu tentang Cepatik..." maxlength="500" required>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; gap: 10px; flex-wrap: wrap;">
                  <span id="cetakReviewFeedback" class="review-feedback-msg"></span>
                  <button type="submit" class="btn btn-cetak" id="btnSubmitCetakReview" style="padding: 8px 16px; font-size: 12px;">Kirim Rating</button>
                </div>
              </form>
            </div>

            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
              <button type="button" class="btn-wizard-next" onclick="window.location.reload()">
                <span>Cetak Berkas Lain</span>
              </button>
              <button type="button" class="btn btn-cek" id="btnChatAfterOrder">
                <span>Chat Operator soal Tiket Ini</span>
              </button>
              <a href="/#tracker" class="btn-back-home" style="padding: 11px 20px;">
                <span>Lacak di Beranda</span>
              </a>
            </div>
          </div>
        </section>

      </main>

      <aside class="app-sidebar-panel">
        <header style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 14px; border-bottom: 1px dashed var(--border-color); margin-bottom: 14px;">
          <h2 style="font-size: 15px; font-weight: 700; color: var(--text-dark);">Ringkasan Pesanan</h2>
          <span style="font-size: 11px; background: var(--primary-soft); color: var(--primary); font-weight: 700; padding: 2px 8px; border-radius: 6px; font-family: var(--font-mono);">LIVE</span>
        </header>

        <div id="sidebarImagePreviewWrap" style="display: none; margin-bottom: 14px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color); background: #FAF8F5;">
          <img id="sidebarImagePreview" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="Pratinjau foto pada ringkasan pesanan" width="320" height="150" loading="lazy" decoding="async" style="width: 100%; max-height: 150px; object-fit: cover; display: block;">
        </div>

        <dl class="struk-list" style="font-size: 12px; gap: 8px;">
          <div class="struk-row">
            <dt>Berkas:</dt>
            <dd id="ringkasFile" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Belum dipilih</dd>
          </div>
          <div class="struk-row">
            <dt>Volume:</dt>
            <dd id="ringkasHalaman">0 lembar</dd>
          </div>
          <div class="struk-row">
            <dt>Kertas:</dt>
            <dd id="ringkasKertas">{{ $pilihan_kertas['a4_75']['deskripsi_lengkap'] }}</dd>
          </div>
          <div class="struk-row">
            <dt>Warna:</dt>
            <dd id="ringkasWarna">{{ $pilihan_warna['bw']['nama'] }}</dd>
          </div>
          <div class="struk-row">
            <dt>Metode:</dt>
            <dd id="ringkasDuplex">1 Sisi (Simplex)</dd>
          </div>
          <div class="struk-row">
            <dt>Jilid:</dt>
            <dd id="ringkasJilid">{{ $pilihan_jilid['none']['nama'] }}</dd>
          </div>
          <div class="struk-row">
            <dt>Pengambilan:</dt>
            <dd id="ringkasPengambilan">Ambil di Kiosk</dd>
          </div>
          <div class="struk-row">
            <dt>Lokasi:</dt>
            <dd id="ringkasKiosk" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Perpustakaan Pusat UMM</dd>
          </div>
          <div class="struk-row">
            <dt>Biaya Antar:</dt>
            <dd id="ringkasOngkir">Rp 0</dd>
          </div>
        </dl>

        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--border-color);">
          <div class="total-row">
            <div>
              <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); font-family: var(--font-mono);">Total Biaya:</span>
            </div>
            <div class="total-nominal" id="ringkasTotal">Rp 0</div>
          </div>
        </div>
      </aside>

    </div>

  </div>

  <footer class="login-footer-text" style="padding: 18px 16px; text-align: center;">
    © {{ (int) $site_info['tahun'] }} {{ $site_info['perusahaan'] }} · Layanan Cetak Kampus III UMM
  </footer>

  <div class="cepatik-chat-widget" id="cepatikChatWidget">
    <button type="button" class="cepatik-chat-fab" id="cepatikChatFab" aria-label="Buka chat operator">
      <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
      </svg>
      <span>Chat Operator</span>
    </button>

    <div class="cepatik-chat-drawer" id="cepatikChatDrawer" style="display: none;">
      <div class="cepatik-chat-head">
        <div>
          <strong>Chat Bantuan Cepatik</strong>
          <span>Terhubung langsung ke Operator Kampus</span>
        </div>
        <button type="button" class="cepatik-chat-close" id="cepatikChatClose">Tutup</button>
      </div>

      <div class="cepatik-chat-identity">
        <input type="text" id="chatSenderName" placeholder="Nama kamu (opsional)" maxlength="60" autocomplete="off">
        <input type="text" id="chatTicketRef" placeholder="Kode tiket (opsional)" maxlength="16" autocomplete="off">
      </div>

      <div class="cepatik-chat-messages" id="chatMessagesList"></div>

      <div class="chat-quick-replies" id="userChatQuickReplies">
        <button type="button" class="chat-quick-chip" data-quick-msg="Halo, pesanan saya sudah sampai mana ya?">Status pesanan?</button>
        <button type="button" class="chat-quick-chip" data-quick-msg="Stok kertas A4/F4 di kiosk masih aman?">Stok kertas aman?</button>
        <button type="button" class="chat-quick-chip" data-quick-msg="Saya sudah di titik pengantaran ya kak.">Sudah di titik antar</button>
        <button type="button" class="chat-quick-chip" data-quick-msg="Pembayaran saya sudah terkonfirmasi?">Cek pembayaran</button>
        <button type="button" class="chat-quick-chip" data-quick-msg="Terima kasih banyak kak!">Terima kasih</button>
      </div>

      <form class="cepatik-chat-form" id="chatSendForm" autocomplete="off">
        <input type="text" id="chatMessageInput" placeholder="Tulis pesan ke operator..." maxlength="1000" autocomplete="off" required>
        <button type="submit">Kirim</button>
      </form>
    </div>
  </div>

</body>

</html>
