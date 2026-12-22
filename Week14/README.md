# Cepatik Cloud Printing Kiosk — Week 14 (Optimasi SEO, Semantic HTML & Performa)

Pengembangan lanjutan dari `Week13` dengan penerapan penuh optimasi **SEO, aksesibilitas, semantic HTML, gambar, dan performa halaman**:

1. **Metadata Lengkap & Unik**: Setiap halaman (`Beranda`, `Cetak`, `Login`, `Admin`) dilengkapi `<title>` unik (50–60 karakter), `<meta name="description">` sesuai isi halaman (120–160 karakter), `<link rel="canonical">`, Open Graph (`og:title`, `og:description`, `og:type`, `og:url`) pada halaman publik, serta `<meta name="robots" content="noindex, nofollow">` pada halaman privat operator.
2. **Heading & Semantic HTML Rapi**: Tepat satu `<h1>` per halaman, hierarki heading teratur (`h1 → h2 → h3` tanpa melompati level), serta struktur semantik penuh (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>`).
3. **Optimasi Gambar & `alt` Text**: Seluruh `<img>` (statis maupun pratinjau dinamis dari API) memiliki `alt` deskriptif, dimensi eksplisit `width` & `height` untuk mencegah *Cumulative Layout Shift (CLS)*, `fetchpriority="high"` pada logo atas, `loading="lazy"` + `decoding="async"` pada gambar di bawah lipatan layar, serta bebas `src=""` kosong.
4. **Crawlability & Kesiapan HTTPS**:
   - `public/robots.txt` mengizinkan halaman publik (`/` & `/cetak`), melarang halaman privat (`/admin`, `/login`, `/api/`), dan menunjuk ke `sitemap.xml`.
   - `public/sitemap.xml` dan route dinamis `/sitemap.xml` (`application/xml`).
   - `AppServiceProvider` otomatis memaksa skema `HTTPS` saat `APP_ENV=production` atau di balik proxy HTTPS (`X-Forwarded-Proto: https`).
5. **Integrasi Data API & Pengujian Performa**:
   - Panel Admin tetap memuat & mengelola data penuh lewat REST API (`/api/orders`, `/api/kiosks`) dengan JWT & CORS.
   - Preload stylesheet utama (`<link rel="preload" as="style">`) dan `defer` pada seluruh script JS agar tidak menghalangi render awal.

## Cara Menjalankan & Menguji
1. Nyalakan **MySQL** di XAMPP, lalu klik 2x `Week14/start_week14.bat`.
2. Buka **`http://127.0.0.1:1080/`** dan **`http://127.0.0.1:1080/login`**, lalu tekan `F12` → tab **Lighthouse** → **Analyze page load** untuk melihat skor **Performance, Accessibility, Best Practices, dan SEO**.
3. Jalankan uji otomatis:
   ```powershell
   C:\xampp\php\php.exe Week14\test_week14.php
   ```
