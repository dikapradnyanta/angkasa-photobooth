@echo off
echo ================================================
echo  Membuka Port 5173 & 5175 untuk Vite Dev Server
echo  Agar HP bisa akses Booth & Decoration Editor
echo ================================================
echo.
netsh advfirewall firewall delete rule name="Vite Dev 5173" >nul 2>&1
netsh advfirewall firewall add rule name="Vite Dev 5173" dir=in action=allow protocol=TCP localport=5173

netsh advfirewall firewall delete rule name="Vite Dev 5175" >nul 2>&1
netsh advfirewall firewall add rule name="Vite Dev 5175" dir=in action=allow protocol=TCP localport=5175

echo.
echo [OK] Port 5173 (Booth) dan Port 5175 (Decoration) sudah dibuka di Windows Firewall!
echo.
echo IP Komputer saat ini:
ipconfig | findstr "192.168"
echo.
echo Akses dari HP (pastikan terhubung ke Wi-Fi yang sama):
echo   Editor HP:   http://192.168.1.12:5175/editor
echo   Booth Kiosk: http://192.168.1.12:5173/kiosk
echo.
pause
