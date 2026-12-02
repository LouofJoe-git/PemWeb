# Cepatik Cloud Printing Kiosk — Week 12 (File Upload Gambar, Validasi & Public Storage)

Pengembangan lanjutan dari `Week11` dengan fitur lengkap **Upload Gambar Cetak & Cover Dokumen** ke Laravel Public Storage:
1. **Migration & Model**: Kolom `image` ditambahkan ke tabel `orders` (`2026_12_02_000001_add_image_to_orders_table.php`) dan didaftarkan pada `Order::$fillable`.
2. **Form `multipart/form-data`**: Tersedia pada halaman **Cetak (`cetak.php`)** dan **Admin (`admin.php`)** dengan input `name="image"`.
3. **Validasi File Ketat**: Menolak request tanpa file, file selain gambar (`.pdf`/`.txt`), dan gambar lebih dari **2048 KB (2 MB)** dengan pesan error bahasa Indonesia.
4. **Public Storage & Pratinjau Gambar**: File disimpan ke `storage/app/public/orders` melalui `$request->file('image')->store('orders', 'public')`, terhubung lewat `php artisan storage:link`, dan ditampilkan langsung pada galeri halaman **Cetak** & tabel **Admin**.

## Cara Cek Database di MySQL XAMPP (phpMyAdmin)
1. Buka **XAMPP Control Panel** lalu klik **Start** pada **Apache** dan **MySQL**.
2. Buka `http://localhost/phpmyadmin`, buat database baru bernama **`cepatik_db`**.
3. Di file `Week12/.env`, ubah `DB_CONNECTION=mysql` dan hapus tanda `#` pada baris `DB_HOST` s.d. `DB_PASSWORD`.
4. Jalankan perintah berikut di terminal:
   ```powershell
   cd Week12
   C:\xampp\php\php.exe artisan migrate:fresh --seed
   ```
5. Refresh phpMyAdmin ➔ buka database `cepatik_db` ➔ klik tabel **`orders`** ➔ lihat kolom **`image`** terisi path `orders/xxxx.jpg` setelah kamu mengunggah gambar di `cetak.php`!
