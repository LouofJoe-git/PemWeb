<?php
if (!function_exists('cepatik_format_rupiah')) {
    function cepatik_format_rupiah($nominal)
    {
        return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Cepatik adalah layanan cetak dokumen dan foto untuk mahasiswa UMM. Unggah berkas, bayar langsung di web, lalu ambil di kiosk atau diantar ke gedung kampus.">
  <meta name="robots" content="index, follow">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $site_info['nama'] }} — Layanan Cetak Kampus Tanpa Antre">
  <meta property="og:description" content="Unggah dokumen atau foto, hitung biaya otomatis, bayar di web, dan ambil di kiosk atau antar area kampus UMM.">
  <meta property="og:url" content="{{ url('/') }}">
  <title>{{ $site_info['nama'] }} — Layanan Cetak Kampus Tanpa Antre</title>
  <link rel="canonical" href="{{ url('/') }}">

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
  </script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer crossorigin=""></script>
  <script src="/assets/js/theme.js" defer></script>
  <script src="/db/database.js" defer></script>
  <script src="/assets/js/script.js" defer></script>
  <script src="/assets/js/chat.js" defer></script>
</head>

<body>

  <aside class="topbar">
    <div class="topbar-container">
      <div class="topbar-item topbar-clock">
        <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <span id="digitalClock">--:--:-- WIB</span>
      </div>
      <div class="topbar-divider">/</div>
      <div class="topbar-item topbar-status is-online" id="operationalStatusBadge">
        <span class="status-indicator-dot online" id="operationalDot"></span>
        <span class="status-text" id="operationalStatusText">Layanan Kiosk &amp; Operator Aktif</span>
      </div>
      <div class="topbar-divider">/</div>
      <div class="topbar-item topbar-info">
        <span>Jam Operasional: 07.00 – 23.00 WIB ({{ count($daftar_kiosk) }} Titik Kampus III UMM)</span>
      </div>
    </div>
  </aside>

  <header class="header-area">
    <nav class="navbar">
      <a href="#hero" class="logo" aria-label="Beranda {{ $site_info['nama'] }}">
        <img src="/assets/images/logo.svg" alt="Logo {{ $site_info['nama'] }} — Layanan Cetak Kampus" width="180" height="44" fetchpriority="high" decoding="async">
      </a>

      <ul class="menu">
        <li><a href="#hero" class="aktif">Beranda</a></li>
        <li><a href="#kalkulator">Kalkulator Tarif</a></li>
        <li><a href="#keunggulan">Keunggulan</a></li>
        <li><a href="#lokasi">Lokasi &amp; Peta</a></li>
        <li><a href="#testimoni">Testimoni</a></li>
        <li><a href="#faq">Bantuan</a></li>
      </ul>

      <div class="tombol-grup">
        <button type="button" class="btn-theme-toggle" data-theme-toggle="1" title="Ubah tema tampilan">
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
          <span class="theme-toggle-label">Auto</span>
        </button>
        <button type="button" class="btn btn-cek" id="btnOpenTicketScreen">
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <span>Cek Tiket</span>
        </button>
        <a href="/cetak" class="btn btn-cetak">
          <span>Mulai Cetak</span>
          <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </a>
        <button type="button" class="btn-mobile-menu" id="btnMobileMenu" aria-label="Buka menu navigasi" aria-expanded="false">
          <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
      </div>
    </nav>
    <div class="mobile-nav-drawer" id="mobileNavDrawer" style="display: none;">
      <a href="#hero">Beranda</a>
      <a href="#kalkulator">Kalkulator Tarif</a>
      <a href="#keunggulan">Keunggulan</a>
      <a href="#lokasi">Lokasi &amp; Peta</a>
      <a href="#testimoni">Rating &amp; Ulasan</a>
      <a href="#faq">Bantuan</a>
      <a href="/login">Portal Operator</a>
      <button type="button" class="mobile-nav-theme-btn" data-theme-toggle="1">Tema: Auto</button>
    </div>
  </header>

  <main>

    <section class="hero" id="hero">
      <div class="container hero-container-wide">

        <header class="hero-header-center">
          <h1 class="hero-title">
            Cetak Dokumen Dari Mana Saja, <span>Ambil di Kiosk atau Diantar ke Gedungmu.</span>
          </h1>

          <p class="hero-desc">
            Unggah dokumen dari HP atau laptop, pilih metode pembayaran langsung di web ini, lalu ambil di mesin kiosk kampus atau gunakan opsi antar khusus area Kampus III UMM.
          </p>
        </header>

        <div class="hero-actions-grid">

          <article class="hero-action-card hero-dropzone-card">
            <div class="action-card-header">
              <div class="action-card-header-left">
                <div class="action-card-icon upload-icon-clean">
                  <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                  </svg>
                </div>
                <div>
                  <h2 class="action-card-title">Unggah Berkas Cetak</h2>
                  <p class="action-card-subtitle">Mulai {{ cepatik_format_rupiah($site_info['tarif_mulai'] ?? 350) }} / lembar · Maksimal 2 MB</p>
                </div>
              </div>
              <a href="/cetak" class="text-link-subtle">Buka Formulir &rarr;</a>
            </div>

            <div id="dropzone">
              <label class="dropzone-label" for="fileInput">
                <input type="file" id="fileInput" style="display: none;" accept=".pdf,.docx,.doc,.pptx,.ppt,.jpg,.jpeg,.png,.webp">
                <div class="dropzone-content">
                  <div class="dropzone-icon-box">
                    <svg class="icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="12" y1="18" x2="12" y2="12"></line>
                      <polyline points="9 15 12 12 15 15"></polyline>
                    </svg>
                  </div>
                  <div>
                    <h3 class="dropzone-title" id="dropzoneTitle">Tarik berkas ke sini atau klik untuk memilih file</h3>
                    <p class="dropzone-subtitle">Mendukung PDF, Word (DOCX), PowerPoint (PPTX), serta Foto (JPG, PNG, WEBP)</p>
                  </div>
                  <div class="dropzone-badges">
                    <span>Ambil di Kiosk</span>
                    <span>Antar Kampus +Rp 2.000</span>
                    <span>Hapus Otomatis {{ (int) $site_info['retensi_jam'] }} Jam</span>
                  </div>
                </div>
              </label>
            </div>
          </article>

          <article class="hero-action-card hero-tracker-card">
            <div class="action-card-header">
              <div class="action-card-header-left">
                <div class="action-card-icon tracker-icon-clean">
                  <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                </div>
                <div>
                  <h2 class="action-card-title">Lacak Tiket Pesanan</h2>
                  <p class="action-card-subtitle">Pantau status cetak atau pengantaran kampus secara langsung</p>
                </div>
              </div>
              <button type="button" class="text-link-subtle" id="btnOpenTicketScreenInline">Layar Penuh</button>
            </div>

            <div class="tracker-box" id="tracker">
              <form class="tracker-form" id="formTracker">
                <div class="tracker-input-group">
                  <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8A8079" stroke-width="2">
                    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                    <line x1="8" y1="8" x2="16" y2="8"></line>
                    <line x1="8" y1="13" x2="14" y2="13"></line>
                  </svg>
                  <input type="text" id="inputTiket" name="ticket_id" value="{{ $searchQuery ?? '' }}" placeholder="Masukkan kode tiket (contoh: CPT-8492)" maxlength="14" autocomplete="off">
                </div>
                <button type="submit" class="btn-tracker">
                  <span>Cek Status</span>
                </button>
              </form>

              @if(count($ordersFromDb) > 0)
                <div class="tracker-quick-suggestions">
                  <span>Pesanan terbaru:</span>
                  @foreach ($ordersFromDb->take(3) as $sampleOrder)
                    <button type="button" class="btn-sample-code" data-ticket="{{ $sampleOrder->ticket_code }}">{{ $sampleOrder->ticket_code }}</button>
                  @endforeach
                </div>
              @endif

              <div id="trackerResult" style="{{ isset($search_result) && $search_result ? 'display: block;' : 'display: none;' }} margin-top: 14px;">
                @if(isset($search_result) && $search_result)
                  <div class="tracker-result-card">
                    <div class="tracker-result-top">
                      <span class="tracker-result-code">{{ $search_result->ticket_code }}</span>
                      <span class="tracker-result-badge">{{ $search_result->status }}</span>
                    </div>
                    <div class="tracker-result-meta">
                      <div><strong>Berkas:</strong> {{ $search_result->file_name }}</div>
                      <div><strong>Pengambilan:</strong> {{ $search_result->getDeliveryLabel() }} · {{ $search_result->delivery_location ?: $search_result->kiosk_name }}</div>
                      <div><strong>Total:</strong> {{ $search_result->getFormattedTotal() }}</div>
                    </div>
                  </div>
                @endif
              </div>
            </div>
          </article>

        </div>

        <ul class="trust-list-wide">
          <li class="trust-item">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0F6E4A" stroke-width="2">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              <path d="m9 12 2 2 4-4"></path>
            </svg>
            <div class="trust-text">
              <strong>Privasi Berkas Terjaga</strong>
              <span>Dokumen dihapus otomatis {{ (int) $site_info['retensi_jam'] }} jam setelah selesai</span>
            </div>
          </li>
          <li class="trust-item">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2">
              <rect x="3" y="3" width="7" height="7" rx="1"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1"></rect>
              <path d="M14 14h3v3h-3zM18 18h3v3h-3z"></path>
            </svg>
            <div class="trust-text">
              <strong>Pembayaran Langsung di Web</strong>
              <span>Pilihan QRIS, e-wallet, dan transfer bank</span>
            </div>
          </li>
          <li class="trust-item">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="2">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
              <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <div class="trust-text">
              <strong>Ambil Kiosk atau Antar Kampus</strong>
              <span>Tersedia titik peta area Kampus III UMM</span>
            </div>
          </li>
        </ul>

      </div>
    </section>

    <section class="status-strip">
      <div class="container status-strip-content">
        <div class="status-left">
          <span class="status-dot"></span>
          <span>{{ count($ordersFromDb) }} Pesanan Tercatat · {{ count($kiosksFromDb) }} Titik Kiosk Kampus III UMM</span>
        </div>
        <div class="status-right">
          <div>Kecepatan cetak: <strong>{{ (int) $site_info['kecepatan_ppm'] }} hlm/menit</strong></div>
          <div>Antar area kampus: <strong>+Rp {{ number_format($site_info['ongkir_kampus'], 0, ',', '.') }}</strong></div>
        </div>
      </div>
    </section>

    <section class="kalkulator-section" id="kalkulator">
      <div class="container">
        <div class="kalkulator-card">
          <header>
            <h2 class="section-title">Kalkulator Estimasi Biaya Cetak</h2>
            <p class="section-subtitle">Hitung perkiraan biaya sebelum mengunggah berkas, termasuk opsi cetak bolak-balik dan antar area kampus.</p>
          </header>

          <div class="kalkulator-layout">
            <form id="calcForm" onsubmit="return false;">
              <div class="form-group-title">1. Ukuran &amp; Jenis Kertas</div>
              <div class="radio-pilihan-grid">
                @foreach ($pilihan_kertas as $kertas)
                  @php $is_selected = ($kertas['id'] === $calc_kertas); @endphp
                  <div class="radio-card radio-kertas {{ $is_selected ? 'selected' : '' }}">
                    <input type="radio" name="paper" value="{{ $kertas['id'] }}" {{ $is_selected ? 'checked' : '' }}>
                    <span class="radio-label">{{ $kertas['nama_alt'] ?? $kertas['nama'] }}</span>
                    <span class="radio-desc">{{ $kertas['gsm'] }}</span>
                    <span class="radio-price">{{ $kertas['label_harga'] }}</span>
                  </div>
                @endforeach
              </div>

              <div class="form-group-title">2. Mode Warna Tinta</div>
              <div class="radio-pilihan-grid">
                @foreach ($pilihan_warna as $warna)
                  @php $is_selected = ($warna['id'] === $calc_warna); @endphp
                  <div class="radio-card radio-warna {{ $is_selected ? 'selected' : '' }}">
                    <input type="radio" name="color" value="{{ $warna['id'] }}" {{ $is_selected ? 'checked' : '' }}>
                    <span class="radio-label">{{ $warna['nama'] }}</span>
                    <span class="radio-desc">{{ $warna['deskripsi_singkat'] }}</span>
                    <span class="radio-price">{{ $warna['label_harga'] }}</span>
                  </div>
                @endforeach
              </div>

              <div class="opsi-halaman-row">
                <div class="input-box">
                  <label for="inputHalaman">Jumlah Halaman</label>
                  <div class="input-number-wrap">
                    <input type="number" id="inputHalaman" value="{{ (int) $calc_halaman }}" min="1" max="500">
                    <span style="font-size: 12px; color: var(--text-muted);">Lembar</span>
                  </div>
                </div>

                <div class="input-box duplex-toggle-box">
                  <div>
                    <label for="toggleDuplex" style="margin-bottom: 2px;">Cetak Bolak-Balik</label>
                    <span style="font-size: 11px; color: #0F6E4A; font-weight: 600;">Hemat 5% kertas</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" id="toggleDuplex" {{ $calc_duplex ? 'checked' : '' }}>
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="input-box duplex-toggle-box">
                  <div>
                    <label for="toggleCalcDelivery" style="margin-bottom: 2px;">Antar Area Kampus</label>
                    <span style="font-size: 11px; color: var(--primary); font-weight: 600;">+Rp 2.000 area UMM</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" id="toggleCalcDelivery">
                    <span class="slider"></span>
                  </label>
                </div>
              </div>
            </form>

            <aside class="struk-preview">
              <div class="struk-head">
                <div>
                  <span style="font-size: 10px; font-family: var(--font-mono); color: var(--primary); font-weight: 700; text-transform: uppercase;">Ringkasan Biaya</span>
                  <h3>Rincian Estimasi</h3>
                </div>
                <svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="1.8">
                  <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                  <line x1="8" y1="7" x2="16" y2="7"></line>
                  <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
              </div>

              <dl class="struk-list">
                <div class="struk-row">
                  <dt>Jenis Kertas</dt>
                  <dd id="strukKertas">{{ $estimasi_awal['nama_kertas'] }}</dd>
                </div>
                <div class="struk-row">
                  <dt>Warna Tinta</dt>
                  <dd id="strukWarna">{{ $estimasi_awal['nama_warna'] }}</dd>
                </div>
                <div class="struk-row">
                  <dt>Volume</dt>
                  <dd id="strukHalaman">{{ $estimasi_awal['halaman'] }} hlm x {{ $estimasi_awal['rangkap'] }} rangkap</dd>
                </div>
                <div class="struk-row">
                  <dt>Metode Sisi</dt>
                  <dd id="strukMetode">{{ $estimasi_awal['metode_sisi'] }}</dd>
                </div>
                <div class="struk-row">
                  <dt>Pengambilan</dt>
                  <dd id="strukPengambilan">Ambil di Kiosk (Gratis)</dd>
                </div>
              </dl>

              <div class="struk-footer">
                <div class="total-row">
                  <div>
                    <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); font-family: var(--font-mono);">Total Estimasi:</span>
                  </div>
                  <div class="total-nominal" id="strukTotal">{{ $estimasi_awal['total_formatted'] }}</div>
                </div>

                <a href="/cetak" class="btn-upload-struk">
                  <span>Lanjut Unggah &amp; Cetak</span>
                  <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                  </svg>
                </a>
              </div>
            </aside>
          </div>
        </div>
      </div>
    </section>

    <section class="keunggulan-section" id="keunggulan">
      <div class="container">
        <header class="keunggulan-header">
          <h2 class="section-title">Dirancang untuk Aktivitas Kampus</h2>
          <p class="section-subtitle">Mulai dari cetak tugas dadakan sebelum kelas sampai pengantaran langsung ke gedung kuliah.</p>
        </header>

        <div class="keunggulan-grid">
          @foreach ($daftar_keunggulan as $item)
            <article class="kartu-keunggulan">
              <div>
                <div class="keunggulan-icon {{ $item['icon_class'] }}">
                  @if ($item['svg_type'] === 'shield')
                    <svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                      <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                  @elseif ($item['svg_type'] === 'printer')
                    <svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                      <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                  @else
                    <svg class="icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                  @endif
                </div>
                <h3>{{ $item['judul'] }}</h3>
                <p>{{ $item['deskripsi'] }}</p>
              </div>
              <div class="keunggulan-tag" {!! !empty($item['tag_style']) ? 'style="' . $item['tag_style'] . '"' : '' !!}>
                {{ $item['tag'] }}
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    <section class="lokasi-section" id="lokasi">
      <div class="container">
        <div class="lokasi-card-wrap">
          <div class="lokasi-top">
            <div>
              <h2 class="section-title">Titik Kiosk &amp; Peta Kampus III UMM</h2>
              <p class="section-subtitle" style="margin-bottom: 0;">Pantau status ketersediaan kertas tiap kiosk atau lihat jangkauan titik antar area kampus.</p>
            </div>

            <div class="search-kiosk">
              <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8A8079" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="inputSearchKiosk" placeholder="Cari gedung atau lokasi kiosk...">
            </div>
          </div>

          <div class="home-map-wrap">
            <div id="homeCampusMap" class="campus-map-canvas" aria-label="Peta titik kiosk dan pengantaran Kampus III UMM"></div>
          </div>

          <div class="kiosk-carousel-wrap" id="kioskCarouselWrap">
            <button type="button" class="kiosk-nav-btn kiosk-nav-prev" id="btnKioskPrev" aria-label="Geser daftar kiosk ke kiri" style="display: none;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
              </svg>
            </button>

            <div class="lokasi-grid kiosk-carousel-track" id="homeKioskGrid">
            @foreach ($daftar_kiosk as $kiosk)
              <article class="kartu-kiosk" data-kiosk-name="{{ strtolower($kiosk['nama'] . ' ' . $kiosk['lokasi']) }}">
                <div class="kiosk-status-head">
                  @if ($kiosk['status'] === 'online')
                    <span class="kiosk-badge-online"><span class="status-dot"></span> Online</span>
                  @else
                    <span class="kiosk-badge-online kiosk-badge-offline"><span class="status-dot"></span> Perawatan</span>
                  @endif
                  <span class="kiosk-distance">{{ $kiosk['jarak'] }}</span>
                </div>
                <h3>{{ $kiosk['nama'] }}</h3>
                <address>{{ $kiosk['lokasi'] }}</address>
                <div class="kiosk-spec-grid">
                  <div>Kertas A4: <strong>{{ number_format($kiosk['stok_a4'], 0, ',', '.') }} lbr</strong></div>
                  <div>Kertas F4: <strong>{{ number_format($kiosk['stok_f4'], 0, ',', '.') }} lbr</strong></div>
                  <div>Jam buka: <strong>{{ $kiosk['jam_buka'] }}</strong></div>
                  <div>Status: <strong style="color: {{ $kiosk['status'] === 'online' ? '#0F6E4A' : '#B91C1C' }};">{{ $kiosk['status'] === 'online' ? 'Siap Cetak' : 'Offline' }}</strong></div>
                </div>
                <div class="kiosk-actions">
                  @if ($kiosk['status'] === 'online')
                    <a href="/cetak?kiosk={{ urlencode($kiosk['id']) }}" class="btn-pilih-kiosk">Cetak di Lokasi Ini</a>
                  @else
                    <span class="btn-pilih-kiosk is-disabled">Sedang Perawatan</span>
                  @endif
                  <button type="button" class="btn-maps btn-focus-map" data-lat="{{ $kiosk['lat'] }}" data-lng="{{ $kiosk['lng'] }}" data-name="{{ $kiosk['nama'] }}" title="Tampilkan di peta">
                    <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                      <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                  </button>
                </div>
              </article>
            @endforeach
            </div>

            <button type="button" class="kiosk-nav-btn kiosk-nav-next" id="btnKioskNext" aria-label="Geser daftar kiosk ke kanan" style="display: none;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 18 15 12 9 6"></polyline>
              </svg>
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="testimoni-section" id="testimoni">
      <div class="container">
        <header class="testimoni-header review-section-head">
          <div>
            <h2 class="section-title">Rating &amp; Ulasan Mahasiswa</h2>
            <p class="section-subtitle" style="margin-bottom: 0;">Ulasan langsung dari pengguna Cepatik di Kampus III UMM. Kamu juga bisa menulis rating setelah mencetak.</p>
          </div>
          <div class="review-summary-bar">
            <div class="review-score-pill">
              <strong id="reviewAverageVal">{{ number_format($reviewAverage ?? 5, 1) }}</strong>
              <span>/ 5 · <em id="reviewCountVal">{{ (int) ($reviewCount ?? count($reviewsFromDb ?? [])) }}</em> ulasan</span>
            </div>
            <button type="button" class="btn btn-cetak" id="btnToggleReviewForm">Tulis Ulasan</button>
          </div>
        </header>

        <div class="review-form-card" id="reviewFormCard" style="display: none;">
          <form id="formSubmitReview" class="review-form-grid">
            <div class="review-stars-field" style="grid-column: 1 / -1;">
              <label>Pilih Rating Layanan</label>
              <div class="star-picker" id="homeStarPicker" role="radiogroup" aria-label="Pilih rating bintang">
                @for ($s = 1; $s <= 5; $s++)
                  <button type="button" class="star-pick-btn active" data-rating="{{ $s }}" aria-label="{{ $s }} bintang">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6">
                      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                  </button>
                @endfor
                <span class="star-picker-label" id="homeStarLabel">5 / 5 — Sangat Puas</span>
              </div>
              <input type="hidden" id="inputReviewRating" value="5">
            </div>

            <div class="input-box">
              <label for="inputReviewName">Nama Kamu (Wajib)</label>
              <input type="text" id="inputReviewName" class="campus-text-input" placeholder="Contoh: Raka Pratama" maxlength="80" required>
            </div>

            <div class="input-box">
              <label for="inputReviewFaculty">Jurusan / Fakultas (Opsional)</label>
              <input type="text" id="inputReviewFaculty" class="campus-text-input" placeholder="Contoh: Informatika UMM" maxlength="100">
            </div>

            <div class="input-box">
              <label for="inputReviewTicket">Kode Tiket Pesanan (Opsional)</label>
              <input type="text" id="inputReviewTicket" class="campus-text-input" placeholder="Contoh: CPT-8492 (untuk lencana terverifikasi)" maxlength="20">
            </div>

            <div class="input-box" style="grid-column: 1 / -1;">
              <label for="inputReviewComment">Ulasan Pengalamanmu (Wajib)</label>
              <textarea id="inputReviewComment" class="campus-text-input" rows="3" placeholder="Ceritakan hasil cetak, kecepatan kiosk, atau pengantaran area kampus..." maxlength="500" required></textarea>
            </div>

            <div class="review-form-footer" style="grid-column: 1 / -1;">
              <div id="reviewFormFeedback" class="review-feedback-msg"></div>
              <div style="display: flex; gap: 8px;">
                <button type="button" class="btn btn-cek" id="btnCancelReviewForm">Batal</button>
                <button type="submit" class="btn btn-cetak" id="btnSendReview">Kirim Ulasan</button>
              </div>
            </div>
          </form>
        </div>

        <div class="reviews-marquee-viewport">
          <div class="reviews-marquee-track" id="reviewsGridContainer">
            @foreach ($reviewsFromDb ?? [] as $rev)
              <article class="testimoni-card review-slide-card">
                <div>
                  <div class="testimoni-top">
                    <span class="badge-verified-ticket">{{ $rev->is_verified ? 'Pesanan Terverifikasi' : 'Ulasan Pengguna' }}</span>
                    <div class="review-stars-display" aria-label="Rating {{ $rev->rating }} dari 5">
                      @for ($s = 1; $s <= 5; $s++)
                        <svg class="review-star-svg {{ $s <= $rev->rating ? 'is-filled' : '' }}" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5">
                          <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                      @endfor
                    </div>
                  </div>
                  <p class="testimoni-text">"{{ $rev->comment }}"</p>
                </div>
                <div>
                  <div class="testimoni-order-spec">{{ $rev->order_summary ?: 'Layanan Cetak Cepatik' }}</div>
                  <div class="testimoni-student">
                    <div class="testimoni-avatar">{{ $rev->getInitials() }}</div>
                    <div class="testimoni-author">
                      <h3>{{ $rev->reviewer_name }}</h3>
                      <p>{{ $rev->faculty ?: 'Mahasiswa UMM' }}</p>
                    </div>
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <section class="faq-section" id="faq">
      <div class="container faq-grid">
        <aside class="faq-sticky-col">
          <div class="faq-sticky-content">
            <h2 class="section-title">Pertanyaan yang Sering Diajukan</h2>
            <p class="faq-desc">
              Ada kendala cetak, pembayaran, atau pengantaran ke gedung kuliah? Semua pertanyaan bisa langsung dibantu lewat chat operator di dalam web.
            </p>
            <div class="faq-cs-card">
              <div class="faq-cs-icon">
                <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
              </div>
              <div class="faq-cs-info">
                <strong>Perlu bantuan langsung?</strong>
                <span>Operator siap membalas di chat web</span>
              </div>
            </div>
            <button type="button" class="btn-faq-cs" data-open-chat="1">
              <span>Chat Operator Sekarang</span>
            </button>
          </div>
        </aside>

        <div class="faq-accordion-col">
          <details class="faq-item" open>
            <summary class="faq-question">
              <span>Bagaimana cara mencetak dan mengambil dokumen?</span>
              <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </summary>
            <div class="faq-answer">
              <p>Unggah berkas di halaman Cetak, atur kertas dan tinta, pilih titik kiosk atau pengantaran area kampus pada peta, lalu selesaikan pembayaran di web. Setelah lunas, kode tiket langsung aktif.</p>
            </div>
          </details>
          <details class="faq-item">
            <summary class="faq-question">
              <span>Area mana saja yang dilayani untuk opsi antar?</span>
              <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </summary>
            <div class="faq-answer">
              <p>Opsi antar hanya berlaku di dalam area Kampus III UMM (GKB 1–4, Perpustakaan Pusat, Masjid AR Fachruddin, Lab Teknik &amp; Informatika, Helipad, Kantin, dan Student Center) dengan tarif datar Rp 2.000.</p>
            </div>
          </details>
          <details class="faq-item">
            <summary class="faq-question">
              <span>Apakah dokumen yang diunggah aman?</span>
              <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </summary>
            <div class="faq-answer">
              <p>Ya. Berkas hanya disimpan sementara selama proses pencetakan dan dibersihkan setelah pesanan selesai diambil.</p>
            </div>
          </details>
        </div>
      </div>
    </section>

    <section class="cta-section" id="cta">
      <div class="container">
        <div class="cta-banner">
          <div class="cta-text">
            <h2>Siap cetak dokumenmu hari ini?</h2>
            <p>Unggah berkas dari mana saja, selesaikan pembayaran di web, lalu ambil di kiosk atau diantar langsung ke gedung kuliahmu.</p>
            <div class="cta-btn-group">
              <a href="/cetak" class="btn btn-cetak"><span>Mulai Cetak Sekarang</span></a>
              <button type="button" class="btn btn-cta-secondary" data-open-chat="1"><span>Tanya Operator di Web</span></button>
            </div>
          </div>

          <aside class="cta-badge-card">
            <strong style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Kode Tiket Cepatik</strong>
            <p style="font-size: 11px; color: #D6CEC8; margin-top: 4px;">Gunakan kode tiket untuk lacak status atau pengambilan di kiosk</p>
            <div class="cta-badge-code">CPT-2026</div>
          </aside>
        </div>
      </div>
    </section>

  </main>

  <footer class="footer">
    <div class="container footer-content">
      <div class="footer-brand">
        <img src="/assets/images/logo.svg" alt="Logo {{ $site_info['nama'] }}" width="180" height="44" loading="lazy" decoding="async">
        <span>{{ $site_info['nama'] }}</span>
        <span style="font-size: 11px; color: var(--text-muted); margin-left: 8px;">© {{ (int) $site_info['tahun'] }} {{ $site_info['perusahaan'] }}</span>
      </div>

      <nav class="footer-links">
        <a href="/login">Portal Operator</a>
        <a href="#kalkulator">Tarif</a>
        <a href="#lokasi">Lokasi &amp; Peta</a>
        <a href="#faq">Bantuan</a>
      </nav>
    </div>
  </footer>

  <div class="ticket-screen-backdrop" id="ticketScreenModal" aria-hidden="true">
    <div class="ticket-screen-dialog" role="dialog" aria-modal="true" aria-labelledby="ticketScreenTitle">
      <div class="ticket-screen-head">
        <div>
          <span class="ticket-screen-kicker">Pelacakan Pesanan</span>
          <h2 id="ticketScreenTitle">Cek Tiket Pesanan Cepatik</h2>
        </div>
        <button type="button" class="ticket-screen-close" id="btnCloseTicketScreen" aria-label="Tutup layar cek tiket">Tutup</button>
      </div>

      <form class="ticket-screen-search" id="formTicketScreen" autocomplete="off">
        <input type="text" id="inputTicketScreen" placeholder="Masukkan kode tiket (misal: CPT-8492)" maxlength="16" autocomplete="off">
        <button type="submit" class="btn btn-cetak">Cari Tiket</button>
      </form>

      <div id="ticketScreenBody" class="ticket-screen-body">
        <div class="ticket-screen-empty">
          Masukkan kode tiket pesananmu untuk melihat detail berkas, metode pengambilan atau pengantaran, status pembayaran, dan progres cetak secara lengkap.
        </div>
      </div>
    </div>
  </div>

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
