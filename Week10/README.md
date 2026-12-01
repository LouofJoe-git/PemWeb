# Cepatik Cloud Printing Kiosk — Week 10 (Controller CRUD, Validation & RESTful API)

Pengembangan lanjutan dari `Week9` sesuai 3 Task Pertemuan 10:
- **Task 01 — Move CRUD into Controller**: Seluruh operasi CRUD pesanan dipusatkan ke `OrderController` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) & `KioskController`.
- **Task 02 — Add Request & Validation**: Validasi input (`required|max:100`, `min:1`) pada `store()` dan `update()` dengan respons error **HTTP 422**.
- **Task 03 — Build RESTful API**: Endpoint JSON melalui `Route::apiResource('orders', OrderController::class)` di `routes/api.php` (`GET`, `POST`, `PUT/PATCH`, `DELETE /api/orders`).

## Cara Menjalankan & Pengujian
1. Jalankan `start_server.bat` dari root repository, lalu buka `http://localhost:8000/Week10/admin.php`.
2. Pengujian Postman: Import [Cepatik_Week10_Postman_Collection.json](./Cepatik_Week10_Postman_Collection.json) atau kirim request ke `http://localhost:8000/api/orders`.
3. Jalankan 22 automated tests:
   ```powershell
   php test_week10.php
   ```
