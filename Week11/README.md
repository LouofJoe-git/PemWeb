# Cepatik Cloud Printing Kiosk — Week 11 (JWT Authentication & Protected API)

Pengembangan lanjutan dari `Week10` sesuai 3 Task Pertemuan 11:
- **Task 01 — Implement JWT Login**: Tabel `users`, Model `User`, `JwtService` (HS256 RFC 7519), dan `AuthController@login` (`POST /api/login`) yang menerbitkan `access_token` bertipe `bearer`.
- **Task 02 — Protect API dengan JWT Middleware**: `JwtMiddleware` (`jwt.auth`) melindungi seluruh endpoint `/api/orders`, `/api/kiosks`, dan `/api/me` (`401 Unauthorized` bila tanpa token atau token invalid).
- **Task 03 — Test JWT Authentication**: Pengujian lengkap 5 langkah (`01 Login` → `02 Copy Token` → `03 Akses Valid 200` → `04 Tanpa Token 401` → `05 Invalid Token 401`) melalui Postman maupun Playground interaktif di Dashboard Admin.

## Pembagian Tugas Kelompok
- **Damar Ghulamul Abror (Backend & Keamanan JWT)**: Migration `users`, Model `User`, `JwtService`, `AuthController`, `JwtMiddleware`, proteksi `routes/api.php`, `DatabaseSeeder`, dan `test_week11.php`.
- **Zahra Zusseta Stiawan (Frontend, UI & API Testing)**: Integrasi JWT di `resources/views/admin/login.blade.php`, JWT Authentication Playground di `resources/views/admin/index.blade.php`, koleksi Postman `Cepatik_Week11_Postman_Collection.json`, serta update portal `index.php` & `README.md`.

## Akun Demo Login (`POST /api/login`)
| Email | Password | Role |
|---|---|---|
| `admin@cepatik.id` | `cepatik2026` | Super Admin |
| `operator@cepatik.id` | `cepatik2026` | Operator Kiosk |
| `user@example.com` | `password` | Demo User (sesuai slide) |

## Cara Menjalankan & Pengujian
1. Jalankan `start_server.bat` dari root repository lalu buka `http://localhost:8000/Week11/login.php` atau `http://localhost:8000/Week11/admin.php`.
2. Pengujian Postman: Import [Cepatik_Week11_Postman_Collection.json](./Cepatik_Week11_Postman_Collection.json) atau kirim request ke `http://localhost:8000/api/login` & `http://localhost:8000/api/orders`.
3. Jalankan 20 automated tests:
   ```powershell
   php test_week11.php
   ```
