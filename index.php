<?php
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cepatik — Layanan Cetak Mandiri Kampus</title>
  <link rel="icon" type="image/svg+xml" href="Week7/assets/images/icon.svg">
  <style>
    :root {
      --primary: #06b6d4;
      --primary-hover: #0891b2;
      --primary-glow: rgba(6, 182, 212, 0.25);
      --bg-dark: #090d16;
      --card-bg: rgba(17, 24, 39, 0.85);
      --border-color: rgba(255, 255, 255, 0.08);
      --text-main: #f3f4f6;
      --text-muted: #9ca3af;
      --success: #10b981;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    body {
      background: radial-gradient(circle at 50% 0%, #162438 0%, var(--bg-dark) 70%);
      color: var(--text-main);
      min-height: 100vh;
      padding: 40px 20px;
    }

    .container {
      max-width: 1100px;
      margin: 0 auto;
    }

    header {
      text-align: center;
      margin-bottom: 36px;
    }

    .badge-hub {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(6, 182, 212, 0.12);
      border: 1px solid rgba(6, 182, 212, 0.35);
      color: var(--primary);
      padding: 6px 16px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 16px;
    }

    .badge-hub span.dot {
      width: 8px;
      height: 8px;
      background: var(--primary);
      border-radius: 50%;
      box-shadow: 0 0 10px var(--primary);
    }

    h1 {
      font-size: 32px;
      font-weight: 800;
      letter-spacing: -0.5px;
      margin-bottom: 10px;
    }

    h1 span {
      background: linear-gradient(135deg, #38bdf8 0%, var(--primary) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    p.subtitle {
      color: var(--text-muted);
      font-size: 15px;
      max-width: 650px;
      margin: 0 auto;
      line-height: 1.6;
    }

    .team-card {
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 20px 24px;
      margin-bottom: 36px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      backdrop-filter: blur(12px);
    }

    .team-info h3 {
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: var(--primary);
      margin-bottom: 8px;
    }

    .members-list {
      display: flex;
      flex-wrap: wrap;
      gap: 24px;
    }

    .member-item {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, rgba(6, 182, 212, 0.3), rgba(59, 130, 246, 0.3));
      border: 1px solid var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      color: var(--primary);
      font-size: 15px;
    }

    .member-item div strong {
      display: block;
      font-size: 14px;
      color: var(--text-main);
    }

    .member-item div span {
      font-size: 12px;
      color: var(--text-muted);
    }

    .grid-weeks {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 20px;
      margin-bottom: 36px;
    }

    .card-week {
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 24px;
      transition: all 0.25s ease;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      backdrop-filter: blur(8px);
    }

    .card-week:hover {
      transform: translateY(-4px);
      border-color: rgba(6, 182, 212, 0.4);
      box-shadow: 0 12px 24px -10px var(--primary-glow);
    }

    .card-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .pill-week {
      background: rgba(6, 182, 212, 0.15);
      color: var(--primary);
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 700;
    }

    .status-ok {
      color: var(--success);
      font-size: 12px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .card-week h2 {
      font-size: 18px;
      margin-bottom: 8px;
      color: #fff;
    }

    .card-week p {
      font-size: 13px;
      color: var(--text-muted);
      line-height: 1.5;
      margin-bottom: 20px;
    }

    .tech-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 20px;
    }

    .tag {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 11px;
      color: #cbd5e1;
      padding: 3px 8px;
      border-radius: 4px;
    }

    .btn-launch {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
      color: #fff;
      text-decoration: none;
      padding: 11px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      transition: opacity 0.2s;
    }

    .btn-launch:hover {
      opacity: 0.92;
    }

    .card-doc {
      background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(17, 24, 39, 0.8) 100%);
      border: 1px dashed rgba(6, 182, 212, 0.4);
      border-radius: 16px;
      padding: 24px;
      text-align: center;
    }

    .card-doc h3 {
      font-size: 18px;
      margin-bottom: 8px;
    }

    .card-doc p {
      font-size: 14px;
      color: var(--text-muted);
      margin-bottom: 16px;
    }

    .doc-links {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 10px;
    }

    .btn-doc {
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.12);
      color: #e2e8f0;
      text-decoration: none;
      padding: 8px 14px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      transition: all 0.2s;
    }

    .btn-doc:hover {
      background: var(--primary);
      color: #fff;
      border-color: var(--primary);
    }

    footer {
      text-align: center;
      margin-top: 40px;
      color: var(--text-muted);
      font-size: 12px;
    }
  </style>
</head>

<body>

  <div class="container">

    <!-- Header -->
    <header>
      <div class="badge-hub">
        <span class="dot"></span>
        <span>Layanan Cetak Mandiri Kampus</span>
      </div>
      <h1>Cepatik — <span>Cetak Mandiri Tanpa Antre</span></h1>
      <p class="subtitle">Perjalanan pengembangan layanan cetak mandiri untuk mahasiswa — mulai dari tampilan awal hingga pengelolaan antrean lengkap yang siap digunakan.</p>
    </header>

    <!-- Info Kelompok -->
    <div class="team-card">
      <div class="team-info">
        <h3>Tim Pembuat</h3>
        <div class="members-list">
          <div class="member-item">
            <div class="avatar">A</div>
            <div>
              <strong>Zahra Zusseta</strong>
              <span>@LouOfJoe-Git · Tampilan &amp; Alur Pelanggan</span>
            </div>
          </div>
          <div class="member-item">
            <div class="avatar">B</div>
            <div>
              <strong>Damar Abror</strong>
              <span>@DamarAbror-Git · Panel Operator &amp; Sistem Antrean</span>
            </div>
          </div>
        </div>
      </div>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="Week14%20(FINAL)/index.php" class="btn-doc" style="background: rgba(6, 182, 212, 0.18); border-color: rgba(6, 182, 212, 0.45); color: #38bdf8;">
          Buka Beranda Terbaru &rarr;
        </a>
        <a href="Week14%20(FINAL)/cetak.php" class="btn-doc" style="background: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.4); color: #34d399;">
          Mulai Cetak Berkas &rarr;
        </a>
        <a href="Week14%20(FINAL)/login.php" class="btn-doc" style="background: rgba(245, 158, 11, 0.18); border-color: rgba(245, 158, 11, 0.45); color: #fcd34d;">
          Masuk Operator &rarr;
        </a>
      </div>
    </div>

    <!-- Daftar Tahapan Pengembangan -->
    <div class="grid-weeks">

      <!-- Tahap 1 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 01</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Tampilan Awal &amp; Tata Letak</h2>
          <p>Perancangan halaman beranda, formulir pemesanan cetak, serta tampilan antrean yang rapi dan nyaman dibuka di layar laptop maupun ponsel.</p>
          <div class="tech-tags">
            <span class="tag">Halaman Beranda</span>
            <span class="tag">Formulir Cetak</span>
            <span class="tag">Ramah Ponsel</span>
          </div>
        </div>
        <a href="Week2/index.html" class="btn-launch">Buka Tahap 01 &rarr;</a>
      </div>

      <!-- Tahap 2 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 02</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Hitung Biaya &amp; Alur 5 Langkah</h2>
          <p>Kalkulator perkiraan biaya cetak otomatis, pilih berkas dengan tarik-lepas, pemeriksaan ukuran berkas, dan panduan pemesanan 5 langkah.</p>
          <div class="tech-tags">
            <span class="tag">Hitung Harga Instan</span>
            <span class="tag">Tarik-Lepas Berkas</span>
            <span class="tag">Alur 5 Langkah</span>
          </div>
        </div>
        <a href="Week3/index.html" class="btn-launch">Buka Tahap 02 &rarr;</a>
      </div>

      <!-- Tahap 3 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 03</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Pelacakan Antrean &amp; Pembayaran QRIS</h2>
          <p>Pesanan tersimpan otomatis, fitur lacak status pakai kode tiket, hitung mundur pembayaran QRIS, dan penghapusan berkas setelah selesai.</p>
          <div class="tech-tags">
            <span class="tag">Lacak Kode Tiket</span>
            <span class="tag">Pembayaran QRIS</span>
            <span class="tag">Privasi Berkas</span>
          </div>
        </div>
        <a href="Week4/index.html" class="btn-launch">Buka Tahap 03 &rarr;</a>
      </div>

      <!-- Tahap 4 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 04</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Pengaturan Tarif &amp; Diskon Otomatis</h2>
          <p>Daftar pilihan kertas, mode warna, opsi penjilidan, serta potongan harga cetak bolak-balik 5% yang dihitung otomatis.</p>
          <div class="tech-tags">
            <span class="tag">Daftar Tarif</span>
            <span class="tag">Diskon Bolak-Balik</span>
            <span class="tag">Pilihan Jilid</span>
          </div>
        </div>
        <a href="Week5/index.php" class="btn-launch">Buka Tahap 04 &rarr;</a>
      </div>

      <!-- Tahap 5 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 05</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Pemantauan Mesin Kiosk &amp; Rincian Order</h2>
          <p>Menampilkan status ketersediaan kertas A4 dan F4 pada tiap titik mesin kiosk di kampus beserta rincian pesanan pelanggan.</p>
          <div class="tech-tags">
            <span class="tag">Status Mesin Kiosk</span>
            <span class="tag">Stok Kertas A4/F4</span>
            <span class="tag">Rincian Pesanan</span>
          </div>
        </div>
        <a href="Week6/index.php" class="btn-launch">Buka Tahap 05 &rarr;</a>
      </div>

      <!-- Tahap 6 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 06</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Alur Terpadu &amp; Cetak Struk Pengambilan</h2>
          <p>Halaman beranda, pemesanan cetak, masuk operator, dan panel antrean yang saling terhubung rapi dilengkapi fitur cetak struk.</p>
          <div class="tech-tags">
            <span class="tag">Alur Terpadu</span>
            <span class="tag">Panel Operator</span>
            <span class="tag">Cetak Struk</span>
          </div>
        </div>
        <a href="Week7/index.php" class="btn-launch">Buka Tahap 06 &rarr;</a>
      </div>

      <!-- Tahap 7 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 07</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Penyimpanan Pesanan Permanen</h2>
          <p>Seluruh pesanan cetak dan status mesin kiosk tersimpan permanen sehingga data tetap aman walau halaman ditutup atau dimuat ulang.</p>
          <div class="tech-tags">
            <span class="tag">Simpan Permanen</span>
            <span class="tag">Kelola Antrean</span>
            <span class="tag">Status Kiosk</span>
          </div>
        </div>
        <a href="Week9/index.php" class="btn-launch">Buka Tahap 07 &rarr;</a>
      </div>

      <!-- Tahap 8 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 08</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Pemeriksaan Isian &amp; Pengelolaan Cepat</h2>
          <p>Pengecekan isian pesanan secara otomatis agar tidak ada data kosong atau keliru, lengkap dengan pesan peringatan yang mudah dipahami.</p>
          <div class="tech-tags">
            <span class="tag">Cek Isian Otomatis</span>
            <span class="tag">Tambah &amp; Ubah Cepat</span>
            <span class="tag">Peringatan Jelas</span>
          </div>
        </div>
        <a href="Week10/index.php" class="btn-launch">Buka Tahap 08 &rarr;</a>
      </div>

      <!-- Tahap 9 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 09</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Keamanan Akses Operator</h2>
          <p>Perlindungan panel pengelolaan menggunakan halaman masuk khusus operator dan admin agar data pesanan pelanggan terjaga keamanannya.</p>
          <div class="tech-tags">
            <span class="tag">Masuk Operator</span>
            <span class="tag">Sesi Terlindungi</span>
            <span class="tag">Akses Terbatas</span>
          </div>
        </div>
        <a href="Week11/index.php" class="btn-launch">Buka Tahap 09 &rarr;</a>
      </div>

      <!-- Tahap 10 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 10</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Unggah Foto &amp; Dokumen Cetak</h2>
          <p>Mendukung unggah berkas dokumen maupun foto hingga 2 MB langsung di alur pemesanan cetak dengan pratinjau instan sebelum dicetak.</p>
          <div class="tech-tags">
            <span class="tag">Foto &amp; Dokumen</span>
            <span class="tag">Pratinjau Langsung</span>
            <span class="tag">Maksimal 2 MB</span>
          </div>
        </div>
        <a href="Week12/cetak.php" class="btn-launch">Buka Tahap 10 &rarr;</a>
      </div>

      <!-- Tahap 11 -->
      <div class="card-week">
        <div>
          <div class="card-head">
            <span class="pill-week">TAHAP 11</span>
            <span class="status-ok">● Selesai</span>
          </div>
          <h2>Panel Admin Terhubung Langsung</h2>
          <p>Kelola seluruh pesanan cetak secara langsung tanpa perlu memuat ulang halaman: tambah pesanan loket, ubah status, edit rincian, hingga hapus pesanan.</p>
          <div class="tech-tags">
            <span class="tag">Tambah &amp; Edit Instan</span>
            <span class="tag">Ubah Status Langsung</span>
            <span class="tag">Pantau Kiosk</span>
          </div>
        </div>
        <a href="Week13/login.php" class="btn-launch">Buka Tahap 11 &rarr;</a>
      </div>

      <!-- Versi Terbaru -->
      <div class="card-week" style="border-color: rgba(6, 182, 212, 0.55); box-shadow: 0 12px 28px -10px rgba(6, 182, 212, 0.25);">
        <div>
          <div class="card-head">
            <span class="pill-week" style="background: var(--primary); color: #fff;">VERSI TERBARU</span>
            <span class="status-ok">● Siap Pakai</span>
          </div>
          <h2>Halaman Cepat, Rapi &amp; Mudah Ditemukan</h2>
          <p>Penyempurnaan struktur halaman, keterangan gambar lengkap, peta halaman untuk mesin pencari, serta pemuatan halaman yang lebih ringan dan cepat.</p>
          <div class="tech-tags">
            <span class="tag">Cepat Dimuat</span>
            <span class="tag">Struktur Rapi</span>
            <span class="tag">Ramah Pencarian</span>
          </div>
        </div>
        <a href="Week14%20(FINAL)/index.php" class="btn-launch" style="background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%);">Buka Versi Terbaru &rarr;</a>
      </div>

    </div>

    <!-- Pintasan Halaman Utama -->
    <div class="card-doc">
      <h3>Akses Cepat Cepatik (Versi Terbaru)</h3>
      <p>Langsung masuk ke halaman yang kamu butuhkan:</p>
      <div class="doc-links">
        <a href="Week14%20(FINAL)/index.php" class="btn-doc">Beranda Utama</a>
        <a href="Week14%20(FINAL)/cetak.php" class="btn-doc">Cetak Dokumen &amp; Foto</a>
        <a href="Week14%20(FINAL)/login.php" class="btn-doc">Masuk Operator</a>
        <a href="Week14%20(FINAL)/admin.php" class="btn-doc">Panel Antrean Kiosk</a>
      </div>
    </div>

    <!-- Footer -->
    <footer>
      &copy; 2026 Cepatik — Layanan Cetak Mandiri Kampus &middot; Zahra Zusseta &amp; Damar Abror
    </footer>

  </div>

</body>

</html>
