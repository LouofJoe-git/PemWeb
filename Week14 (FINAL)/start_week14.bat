@echo off
title Cepatik Week 14 - Launcher Backend (8000) & Frontend (1080)
cd /d "%~dp0"

echo ========================================================
echo   Cepatik Cloud Printing - Week 14 (SEO & Optimasi)
echo ========================================================
echo.
echo [1/3] Membersihkan cache konfigurasi Laravel...
C:\xampp\php\php.exe artisan config:clear

echo.
echo [2/3] Menjalankan Backend API di http://127.0.0.1:8000 ...
start "Cepatik Backend API (:8000)" cmd /k "cd /d "%~dp0" && C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000"

echo [3/3] Menjalankan Frontend UI di http://127.0.0.1:1080 ...
start "Cepatik Frontend UI (:1080)" cmd /k "cd /d "%~dp0" && C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=1080"

echo.
echo ========================================================
echo   Kedua server sudah berjalan!
echo   - Beranda : http://127.0.0.1:1080/
echo   - Cetak   : http://127.0.0.1:1080/cetak
echo   - Admin   : http://127.0.0.1:1080/login
echo   - Sitemap : http://127.0.0.1:1080/sitemap.xml
echo   - Robots  : http://127.0.0.1:1080/robots.txt
echo ========================================================
pause
