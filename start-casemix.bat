@echo off
title AI Casemix Intelligence - Hospital Local Server
set PHP_BIN=C:\xampp\php83\php.exe
if not exist "%PHP_BIN%" (
    set PHP_BIN=php
)

echo ========================================================
echo   AI CASEMIX INTELLIGENCE - SERVER LOKAL RUMAH SAKIT
echo ========================================================
echo.
echo [1/3] Memeriksa migrasi database...
"%PHP_BIN%" artisan migrate --force

echo [2/3] Menjalankan Laravel Queue Worker (Background)...
start "Casemix Queue Worker" cmd /k ""%PHP_BIN%" artisan queue:work --sleep=3 --tries=2 --timeout=300"

echo [3/3] Menjalankan Web Server di http://127.0.0.1:8090 ...
echo Login Demo: casemix@casemix.rs / password123
cd /d "%~dp0public"
"%PHP_BIN%" -d zend_extension=C:\xampp\php83\ext\php_opcache.dll -d opcache.enable=1 -d opcache.enable_cli=1 -d max_execution_time=120 -S 0.0.0.0:8090 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
