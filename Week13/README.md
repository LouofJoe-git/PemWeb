# Cepatik Cloud Printing Kiosk — Week 13 (CORS & Full API Integration)

Pengembangan lanjutan dari `Week12` yang menghubungkan **Panel Admin Cepatik** secara penuh dengan **Laravel RESTful API** lintas origin (*Cross-Origin Resource Sharing*) dan **JWT Bearer Authentication**:

1. **Task 01 — Configure CORS (`config/cors.php`)**: Mengizinkan origin frontend (`http://localhost:1080`, `http://localhost:3060`, `http://localhost:3000`, `http://localhost:8000`) untuk mengakses endpoint `/api/*` dengan seluruh HTTP method & header `Authorization`.
2. **Task 02 — Consume GET API (`GET /api/orders` & `GET /api/kiosks`)**: Panel Admin (`admin/index.blade.php` & `public/assets/js/admin.js`) memuat daftar pesanan, metrik dashboard, dan status mesin kiosk secara dinamis melalui Fetch API menggunakan token JWT (tanpa data hard-code).
3. **Task 03 — Connect CRUD to Frontend**:
   - **Login JWT** (`POST /api/login`) di `admin/login.blade.php`
   - **Create** (`POST /api/orders`) lewat modal **+ Tambah Pesanan** (JSON maupun `FormData` dengan lampiran)
   - **Update** (`PUT /api/orders/{id}` & `PUT /api/kiosks/{id}`) lewat modal **Edit**, dropdown ubah status, dan toggle status kiosk
   - **Delete** (`DELETE /api/orders/{id}`) lewat tombol **Hapus** dengan penanganan sukses & error (`401` / `422`)

## Cara Menjalankan Pengujian Lintas Port (CORS)
1. Pastikan **MySQL** di XAMPP sudah **Start**.
2. Buka **Terminal 1** di dalam folder `Week13` untuk **Backend API (`:8000`)**:
   ```powershell
   C:\xampp\php\php.exe artisan serve --host=localhost --port=8000
   ```
3. Buka **Terminal 2** di dalam folder `Week13` untuk **Frontend (`:1080` atau `:3060`)**:
   ```powershell
   C:\xampp\php\php.exe artisan serve --host=localhost --port=1080
   ```
4. Buka **`http://localhost:1080/login`** di browser, masuk dengan `admin@cepatik.id` / `cepatik2026`, lalu uji Tambah, Lihat, Edit/Ubah Status, dan Hapus pesanan di Panel Admin sambil memantau tab **DevTools → Network (Fetch/XHR)**!

## Pengujian Otomatis
```powershell
C:\xampp\php\php.exe Week13\test_week13.php
```
