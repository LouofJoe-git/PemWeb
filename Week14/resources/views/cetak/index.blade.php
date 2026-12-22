<?php
/**
 * View: resources/views/cetak/index.blade.php
 * Modul Anggota A (Zahra Zusseta Stiawan) - Wizard Pemesanan Cetak 5-Langkah (Laravel 9 + Eloquent CREATE)
 */
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Unggah dokumen PDF, Word, PowerPoint, atau foto untuk dicetak mandiri di mesin kiosk Cepatik. Pilih kertas, warna, dan bayar instan lewat QRIS tanpa antre.">
  <meta name="robots" content="index, follow">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Cetak Dokumen &amp; Foto Mandiri — {{ $site_info['nama'] }}">
  <meta property="og:description" content="Unggah dokumen atau foto hingga 2 MB, atur kertas &amp; jilid, bayar QRIS, lalu ambil langsung di mesin kiosk kampus.">
  <meta property="og:url" content="{{ url('/cetak') }}">
  <title>Cetak Dokumen &amp; Foto Mandiri — {{ $site_info['nama'] }}</title>
  <link rel="canonical" href="{{ url('/cetak') }}">

  <link rel="icon" type="image/svg+xml" href="assets/images/icon.svg">
  <link rel="icon" type="image/png" href="assets/images/icon.png">
  <link rel="shortcut icon" href="favicon.ico">

  <link rel="preload" href="assets/css/style.css" as="style">
  <link rel="stylesheet" href="assets/css/style.css">

  <script>
    window.LARAVEL_DB_ORDERS = @json($clientOrders);
    window.LARAVEL_DB_KIOSKS = @json($daftar_kiosk);
  </script>
  <script src="db/database.js" defer></script>
  <script src="assets/js/sistem.js" defer></script>
</head>

<body class="app-body">

  <header class="app-navbar">
    <div class="app-navbar-inner">
      <div style="display: flex; align-items: center; gap: 14px;">
        <a href="index.php" class="logo" title="Kembali ke Beranda">
          <img src="assets/images/logo.svg" alt="Logo {{ $site_info['nama'] }} — Layanan Cetak Mandiri" width="180" height="44" fetchpriority="high" decoding="async">
        </a>
        <span style="font-size: 11px; background: #ECFDF5; color: #065F46; padding: 4px 10px; border-radius: 999px; font-weight: 700; border: 1px solid #A7F3D0;">
          ● {{ count($daftar_kiosk) }} Mesin Kiosk Siap Melayani
        </span>
      </div>

      <a href="index.php" class="btn-back-home">
        <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        <span>Kembali ke Beranda</span>
      </a>
    </div>
  </header>

  <div class="app-wrapper">
    <h1 class="sr-only">Cetak Dokumen dan Foto Mandiri {{ $site_info['nama'] }}</h1>

    <nav class="wizard-progress" aria-label="Alur Langkah Pemesanan">
      <div class="wizard-step active" id="stepIndicator1">
        <span class="step-num">1</span>
        <span>Unggah Berkas</span>
      </div>
      <div class="wizard-step" id="stepIndicator2">
        <span class="step-num">2</span>
        <span>Atur Cetakan</span>
      </div>
      <div class="wizard-step" id="stepIndicator3">
        <span class="step-num">3</span>
        <span>Pilih Kiosk</span>
      </div>
      <div class="wizard-step" id="stepIndicator4">
        <span class="step-num">4</span>
        <span>Bayar QRIS</span>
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
            <h2>Langkah 1: Unggah Dokumen atau Foto Kamu</h2>
            <p>Unggah seluruh jenis berkas siap cetak — dokumen (PDF, DOCX, PPTX) maupun foto/gambar (JPG, PNG, WEBP) · Maks. 2048 KB (2 MB).</p>
          </header>

          <!-- Alert Validasi Upload (Kosong / Format Salah / > 2048 KB) -->
          <div id="wizardUploadError" role="alert" style="display: none; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 11px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 12.5px; font-weight: 700;">
            ⚠️ <span id="wizardUploadErrorText"></span>
          </div>

          <label for="inputAppFile" class="dropzone-label" style="max-width: 100%;" id="boxUploadArea">
            <input type="file" id="inputAppFile" name="image" style="display: none;" accept=".pdf,.docx,.doc,.pptx,.ppt,.jpg,.jpeg,.png,.webp">
            <div class="dropzone-content">
              <div class="dropzone-icon-box">
                <svg class="icon" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                  <path d="M12 12v9"></path>
                  <path d="m16 16-4-4-4 4"></path>
                </svg>
              </div>
              <h3 class="dropzone-title">Klik atau Tarik Berkas / Foto ke Sini</h3>
              <p class="dropzone-subtitle">Mendukung PDF, Word (.docx), PowerPoint (.pptx), serta Foto/Gambar (.jpg, .png, .webp) · Maks. 2 MB</p>
              <div class="dropzone-badges">
                <span>🖼️ Pratinjau Foto Instan</span>
                <span>🔒 Privasi Berkas Terjaga</span>
                <span>⚡ Deteksi Halaman Otomatis</span>
              </div>
            </div>
          </label>

          <div class="uploaded-preview-box" id="previewUpload" style="display: none;">
            <div class="file-preview-left">
              <img id="previewThumbImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="Pratinjau foto yang akan dicetak" width="52" height="52" loading="lazy" decoding="async" style="display: none; width: 52px; height: 52px; object-fit: cover; border-radius: 10px; border: 1.5px solid var(--border-color); flex-shrink: 0;">
              <div class="file-badge-icon" id="previewFileBadgeIcon">PDF</div>
              <div class="file-badge-meta">
                <h3 id="previewNamaFile">Nama_Dokumen.pdf</h3>
                <p id="previewInfoFile">0 Halaman · 0 MB · Siap Cetak</p>
              </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
              <span style="font-size: 11px; background: #ECFDF5; color: #065F46; padding: 4px 10px; border-radius: 6px; font-weight: 800;">
                ✓ Terverifikasi
              </span>
              <button type="button" id="btnHapusBerkas" style="background: #FEE2E2; color: #DC2626; border: 1px solid #FECACA; border-radius: 6px; padding: 4px 10px; font-size: 11px; font-weight: 700; cursor: pointer;">
                ✕ Hapus
              </button>
            </div>
          </div>

          <div class="wizard-actions">
            <div></div>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(2)">
              <span>Lanjut: Atur Cetakan</span>
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="2">
          <header class="panel-header">
            <h2>Langkah 2: Opsi Cetak &amp; Finishing</h2>
            <p>Pilih spesifikasi kertas, warna tinta, dan kebutuhan penjilidan.</p>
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
              <label for="inputAppHalaman">Jumlah Halaman (Lembar)</label>
              <div class="input-number-wrap">
                <input type="number" id="inputAppHalaman" value="12" min="1" max="500">
                <span style="font-size: 12px; color: var(--text-muted);">Hlm</span>
              </div>
            </div>

            <div class="input-box">
              <label for="inputRangkap">Jumlah Rangkap (Salinan)</label>
              <div class="input-number-wrap">
                <input type="number" id="inputRangkap" value="1" min="1" max="20">
                <span style="font-size: 12px; color: var(--text-muted);">Set</span>
              </div>
            </div>

            <div class="input-box duplex-toggle-box">
              <div>
                <label for="toggleDuplexApp" style="margin-bottom: 2px;">Cetak Bolak-Balik</label>
                <span style="font-size: 11px; color: #059669; font-weight:600;">Diskon hemat kertas 5%</span>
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
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(3)">
              <span>Lanjut: Pilih Kiosk</span>
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="3">
          <header class="panel-header">
            <h2>Langkah 3: Pilih Titik Mesin Kiosk Pengambilan</h2>
            <p>Pilih mesin printer kiosk terdekat yang paling nyaman untuk kamu ambil hasilnya.</p>
          </header>

          <div style="display: flex; flex-direction: column; gap: 14px;">
            @foreach ($daftar_kiosk as $kiosk)
              <div class="radio-card opsi-app-kiosk {{ $kiosk['default'] ? 'selected' : '' }}" style="padding: 18px;">
                <input type="radio" name="app_kiosk" value="{{ $kiosk['nama_lengkap_app'] }}" {{ $kiosk['default'] ? 'checked' : '' }}>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                  <div>
                    <span class="radio-label" style="font-size: 14px;">{{ $kiosk['nama_lengkap_app'] }}</span>
                    <span class="radio-desc" style="font-size: 12px;">{{ $kiosk['lokasi'] }}</span>
                  </div>
                  <span style="font-size: 11px; background: #ECFDF5; color: #065F46; padding: 2px 8px; border-radius: 6px; font-weight: 700;">
                    ✓ Siap Cetak
                  </span>
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 8px; font-family: var(--font-mono);">
                  Status: {{ $kiosk['jam_buka'] === '24 Jam' ? 'Online 24 Jam' : 'Buka ' . $kiosk['jam_buka'] }} • Stok Kertas: {{ $kiosk['stok_a4'] > 500 ? 'Penuh' : 'Menipis' }}
                </div>
              </div>
            @endforeach
          </div>

          <div class="wizard-actions">
            <button type="button" class="btn-wizard-prev" onclick="pindahLangkah(2)">
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-next" onclick="pindahLangkah(4)">
              <span>Lanjut: Bayar QRIS</span>
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="4">
          <header class="panel-header">
            <h2>Langkah 4: Pembayaran Instan via QRIS</h2>
            <p>Pindai kode QR di bawah menggunakan aplikasi e-wallet atau mobile banking untuk menyelesaikan pembayaran.</p>
          </header>

          <div class="qris-card">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dark);">
              QRIS STANDAR PEMBAYARAN NASIONAL
            </div>

            <div class="qris-image-wrap">
              <svg width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="#2D2825" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
                <path d="M10 7h4v4h-4z"></path>
              </svg>
              <span style="font-size: 10px; font-family: var(--font-mono); color: var(--text-muted); margin-top: 4px;">NMID: ID1020261948</span>
            </div>

            <div style="font-size: 12px; color: var(--text-muted);">Total Tagihan:</div>
            <div style="font-size: 28px; font-weight: 900; color: var(--primary); font-family: var(--font-main);" id="qrisTotalDisplay">
              Rp 5.250
            </div>

            <span class="qris-timer-pill" id="qrisTimerText">⏱ Sisa Waktu Bayar: 15:00 Menit</span>
          </div>

          <div class="wizard-actions">
            <button type="button" class="btn-wizard-prev" onclick="pindahLangkah(3)">
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
              <span>Kembali</span>
            </button>
            <button type="button" class="btn-wizard-next" id="btnBayarQRIS" style="background-color: #059669;">
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
              <span>Konfirmasi Pembayaran &amp; Cetak</span>
            </button>
          </div>
        </section>

        <section class="step-panel" data-step="5">
          <div class="ticket-success-box">
            <div style="width: 52px; height: 52px; background: #ECFDF5; color: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
              <svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>

            <h2 style="font-size: 22px; font-weight: 900; color: #065F46; margin-bottom: 4px;">Pembayaran Berhasil!</h2>
            <p style="font-size: 13px; color: var(--text-muted); max-width: 480px; margin: 0 auto;">
              Pesanan cetak kamu sudah masuk ke antrean mesin Kiosk. Gunakan kode tiket di bawah untuk mengambil hasil cetakanmu.
            </p>

            <div class="ticket-code-display">
              <span style="font-size: 11px; text-transform: uppercase; font-family: var(--font-mono); font-weight: 800; color: var(--text-muted); letter-spacing: 1px;">KODE TIKET PENGAMBILAN:</span>
              <div class="ticket-big-code" id="displayTiket">CPT-8492</div>
              <div class="ticket-pin-info">
                Masukkan Kode Tiket di atas pada layar mesin Kiosk untuk mencetak / mengambil dokumen.
              </div>
            </div>

            <div style="background: #FAFAF8; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 14px; text-align: left; font-size: 12.5px; margin-bottom: 24px;">
              <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span style="color: var(--text-muted);">Lokasi Pengambilan:</span>
                <strong id="displayLokasiSukses">Kiosk Perpustakaan Pusat UMM (Lt. 1)</strong>
              </div>
              <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                <span style="color: var(--text-muted);">Batas Waktu Pengambilan:</span>
                <strong style="color: #D97706;">{{ (int)$site_info['retensi_jam'] }} Jam sejak pemesanan</strong>
              </div>
              <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-muted);">Status Pesanan:</span>
                <strong id="displayStorageStatus" style="color: #059669;">✓ Berkas Diterima &amp; Masuk Antrean Cetak</strong>
              </div>
            </div>

            <!-- Pratinjau Berkas / Foto Pesanan -->
            <div id="ticketStoragePreviewBox" style="display: none; background: #FFF9F5; border: 1.5px solid var(--border-color); border-radius: 12px; padding: 14px; margin-bottom: 22px; text-align: left;">
              <div style="font-size: 11px; font-weight: 800; color: var(--primary); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.4px;">
                Pratinjau Berkas Kamu
              </div>
              <div id="ticketStoragePreviewContent"></div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
              <button type="button" class="btn-wizard-next" onclick="pindahLangkah(1)">
                <span>Cetak Dokumen Lain</span>
              </button>
              <a href="index.php#tracker" class="btn btn-cek" style="padding: 11px 20px;">
                <span>Lacak Status Pesanan</span>
              </a>
              <a href="index.php" class="btn-back-home" style="padding: 11px 22px;">
                <span>Kembali ke Beranda</span>
              </a>
            </div>
          </div>
        </section>

      </main>

      <aside class="app-sidebar-panel">
        <header style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 14px; border-bottom: 1px dashed var(--border-color); margin-bottom: 14px;">
          <h2 style="font-size: 15px; font-weight: 800; color: var(--text-dark);">Ringkasan Pesanan</h2>
          <span style="font-size: 11px; background: var(--primary-soft); color: var(--primary); font-weight: 800; padding: 2px 8px; border-radius: 6px; font-family: var(--font-mono);">LIVE</span>
        </header>

        <!-- Pratinjau Foto Live di Sidebar (Otomatis Muncul Jika Mengunggah Foto) -->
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
            <dt>Kiosk:</dt>
            <dd id="ringkasKiosk" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Perpustakaan Pusat UMM</dd>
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
    © {{ (int) $site_info['tahun'] }} {{ $site_info['perusahaan'] }} · Layanan Cetak Mandiri Kampus 24/7
  </footer>

</body>

</html>
