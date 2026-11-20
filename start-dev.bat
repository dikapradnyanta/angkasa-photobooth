@echo off
echo =======================================================
echo   Menjalankan AngkasaBooth: Booth (5173) ^& HP Deco (5175)
echo =======================================================
echo.
echo 1. Membuka server Booth Kiosk di port 5173...
start "Booth Kiosk (Port 5173)" cmd /k "cd frontend\booth && npm run dev"

echo 2. Membuka server Decoration Editor HP di port 5175...
start "Decoration Client HP (Port 5175)" cmd /k "cd frontend\decoration && npm run dev"

echo.
echo =======================================================
echo  Kedua server sedang berjalan di window terpisah!
echo  - Layar Kiosk Laptop: http://localhost:5173/
echo  - Layar Editor HP:    http://192.168.1.12:5175/editor
echo =======================================================
echo.
pause

