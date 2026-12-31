# Cepatik

**Cepatik** adalah aplikasi web cetak mandiri (_self-service cloud printing_) dan pengantaran dokumen khusus area **Kampus III Universitas Muhammadiyah Malang (UMM)**. Mahasiswa dapat mengunggah dokumen atau foto dari HP/laptop, melihat estimasi biaya otomatis, memilih ambil sendiri di mesin kiosk kampus atau diantar ke titik lokasi kampus lewat peta interaktif, membayar langsung di dalam web, serta memantau status tiket dan menghubungi operator tanpa berpindah aplikasi.

## Tech Stack

- **Framework:** Laravel 9 (PHP 8+) + Vanilla JavaScript & Responsive CSS
- **Database:** SQLite / MySQL (Eloquent ORM + Migration & Seeder)
- **Autentikasi:** JWT Authentication (HS256) + Role-Based Access Control (`Super Admin` & `Operator Kiosk`)
- **Peta & Utilitas:** Leaflet OpenStreetMap (Geofence Kampus III UMM + GPS) & QR Code Generator

## Akun Demo (Wajib Aktif)

| Role               | Email / Username      | Password      | Akses                                                                                 |
| ------------------ | --------------------- | ------------- | ------------------------------------------------------------------------------------- |
| **Super Admin**    | `admin@cepatik.id`    | `cepatik2026` | Kelola seluruh titik kiosk, pesanan, hapus data, inbox chat, & moderasi ulasan        |
| **Operator Kiosk** | `operator@cepatik.id` | `cepatik2026` | Kelola antrean cetak, stok mesin Kiosk Perpustakaan Pusat UMM, & balas chat pelanggan |

> **Halaman Login Admin:** `/login`  
> **Contoh Kode Tiket Siap Lacak (di halaman Beranda `/`):** `CPT-1001`, `CPT-1002`, `CPT-1003`, `CPT-1005`, `CPT-1007`

## Fitur Utama

1. **Unggah Dokumen/Foto & Kalkulator Biaya Real-Time** — Mendukung PDF, DOCX, PPTX, JPG, PNG, dan WEBP hingga 2 MB dengan perhitungan biaya otomatis (jenis kertas, warna tinta, duplex diskon 5%, rangkap, dan finishing jilid).
2. **Ambil di Kiosk & Antar Area Kampus III UMM (Peta Interaktif)** — Pilihan ambil gratis di 4 titik mesin kiosk kampus atau antar area Kampus III UMM (+Rp 2.000) dengan pin peta yang dapat digeser bebas, batas wilayah (geofence), dan tombol lokasi GPS.
3. **Pembayaran Langsung di Dalam Web** — Mendukung QRIS, e-wallet (DANA, GoPay, ShopeePay, OVO), dan transfer bank (BCA, BRI, Mandiri, BNI, SeaBank) lengkap dengan kode unik, timer pembayaran, dan verifikasi status otomatis.
4. **Pelacakan Tiket Pesanan** — Lacak progres cetakan atau pengantaran secara real-time melalui kode tiket di halaman Beranda maupun layar cek tiket.
5. **Live Chat In-App (Pelanggan ↔ Operator)** — Widget chat langsung di halaman pengguna dengan pintasan pesan cepat (_quick reply_) yang terhubung ke kotak masuk admin bergaya WhatsApp/LINE.
6. **Rating & Ulasan Terverifikasi** — Pengguna dapat mengirim ulasan setelah pemesanan yang langsung tersimpan ke database dan tampil otomatis di halaman Beranda.
7. **Panel Operasional Admin & Role Middleware** — Dashboard responsif desktop & mobile untuk memantau antrean cetak, memperbarui status mesin kiosk, membalas pesan pelanggan, dan memoderasi ulasan.

## Cara Menjalankan Lokal

1. Salin file konfigurasi environment:
   ```bash
   cp .env.example .env
   ```
2. Instalasi dependency PHP:
   ```bash
   composer install
   ```
3. Generate application key (opsional jika belum terisi):
   ```bash
   php artisan key:generate
   ```
4. Migrasi tabel dan isi data awal (akun demo, 4 kiosk, 8 pesanan, 6 ulasan, 3 pesan chat):
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
6. Buka aplikasi di browser pada URL yang ditampilkan (default `http://127.0.0.1:8000`).

## Tim Pengembang

- **Zahra Zusseta Stiawan** ([@LouOfJoe-Git](https://github.com/LouOfJoe-git)) — Frontend UI/UX, Responsive Mobile, Peta Kampus, Live Chat UI & Rating UI
- **Damar Ghulamul Abror** ([@DamarAbror-Git](https://github.com/DamarAbror-Git)) — Backend REST API, Database & Seeder, Payment Gateway Integration, JWT & Role Middleware

## Video Marketing & Pameran

- **Instagram (Publik):** https://www.instagram.com/reel/DhO3pAZPz8_/?lqvp=MTN0NGpvdGV6ejJxbA== *(mention/tag `gitkarya.rajatransform.com`)*
