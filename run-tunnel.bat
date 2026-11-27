@echo off
title Delixie CargoTrace - Cloudflare Tunnel
echo ===================================================================
echo   DELIXIE (CargoTrace) - CLOUDFLARE PUBLIC TUNNEL
echo ===================================================================
echo.
echo 1. Pastikan MySQL di Laragon AKTIF (port 3306).
echo 2. Pastikan web server berjalan di terminal: php artisan serve
echo.
echo Menghubungkan tunnel ke http://127.0.0.1:8000...
echo Salin link HTTPS "trycloudflare.com" di bawah ini untuk demo UAS:
echo -------------------------------------------------------------------
echo.
C:\laragon\bin\cloudflared.exe tunnel --url http://127.0.0.1:8000
pause
