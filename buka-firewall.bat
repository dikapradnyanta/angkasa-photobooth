@echo off
:: Meminta hak Administrator otomatis jika belum
>nul 2>&1 "%SYSTEMROOT%\system32\cacls.exe" "%SYSTEMROOT%\system32\config\system"
if '%errorlevel%' NEQ '0' (
    echo Meminta izin Administrator...
    goto UACPrompt
) else ( goto gotAdmin )

:UACPrompt
    echo Set UAC = CreateObject^("Shell.Application"^) > "%temp%\getadmin.vbs"
    echo UAC.ShellExecute "%~s0", "", "", "runas", 1 >> "%temp%\getadmin.vbs"
    "%temp%\getadmin.vbs"
    exit /B

:gotAdmin
    if exist "%temp%\getadmin.vbs" ( del "%temp%\getadmin.vbs" )
    pushd "%CD%"
    CD /D "%~dp0"

echo ========================================================
echo   Membuka Port Firewall 5173 (Booth) ^& 5175 (Deco HP)
echo ========================================================
netsh advfirewall firewall delete rule name="Vite Dev 5173" >nul 2>&1
netsh advfirewall firewall add rule name="Vite Dev 5173" dir=in action=allow protocol=TCP localport=5173

netsh advfirewall firewall delete rule name="Vite Dev 5175" >nul 2>&1
netsh advfirewall firewall add rule name="Vite Dev 5175" dir=in action=allow protocol=TCP localport=5175

echo.
echo [BERHASIL] Port 5173 dan 5175 sudah diizinkan di Windows Firewall!
echo HP sekarang bisa mengakses http://192.168.1.12:5175/editor tanpa terblokir.
echo.
pause

