# Cepatik Cloud Printing Kiosk — Week 9 (Laravel + CRUD + Database)

Implementasi transisi dari PHP MVC manual (`Week7`) ke **Laravel 9** dengan **Database Migration**, **Eloquent ORM**, dan **Full CRUD (Create, Read, Update, Delete)**.

## Pembagian Tugas Kelompok
- **Zahra Zusseta Stiawan (Anggota A — Front-Office)**: Migration `orders`, Model `Order` (`$fillable`), `HomeController`, `CetakController`, Blade Views `home/index.blade.php` & `cetak/index.blade.php`.
- **Damar Ghulamul Abror (Anggota B — Back-Office)**: Migration `kiosks`, Model `Kiosk` (`$fillable`), `DatabaseSeeder`, `AdminController`, `routes/web.php`, Blade Views `admin/login.blade.php` & `admin/index.blade.php`, dan `test_week9.php`.

## Cara Menjalankan
1. Jalankan `start_server.bat` dari root repository lalu buka `http://localhost:8000/Week9/index.php` atau `http://localhost:8000/Week9/admin.php`.
2. Atau jalankan server Laravel langsung:
   ```powershell
   php artisan migrate:fresh --seed
   php artisan serve
   ```
3. Jalankan 20 automated tests:
   ```powershell
   php test_week9.php
   ```
