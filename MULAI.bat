@echo off
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File ".\mysql-local.ps1"
if errorlevel 1 goto gagal
php bin/setup.php --demo
if errorlevel 1 goto gagal
echo Akun petugas. Buka .runtime\petugas.txt untuk sandi. Jangan tampilkan file saat presentasi.
echo Buka http://127.0.0.1:8085
php -S 127.0.0.1:8085 -t public public/index.php
:gagal
pause
