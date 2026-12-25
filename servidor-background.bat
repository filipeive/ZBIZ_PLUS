@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

set "PHP_BIN="
if exist "%APP_DIR%\runtime\php\php.exe" (
    set "PHP_BIN=%APP_DIR%\runtime\php\php.exe"
) else (
    where php >nul 2>nul
    if %errorlevel%==0 (
        set "PHP_BIN=php"
    ) else if exist "C:\xampp\php\php.exe" (
        set "PHP_BIN=C:\xampp\php\php.exe"
    ) else (
        for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
    )
)

if not defined PHP_BIN exit /b 1
if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs" >nul 2>nul

:: Inicia apenas o servidor Laravel oculto em segundo plano (sem abrir navegador).
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; " ^
  "if (-not $c) { " ^
  "  Start-Process -FilePath '%PHP_BIN%' -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8000' -WorkingDirectory '%APP_DIR%' -WindowStyle Hidden -RedirectStandardOutput '%APP_DIR%\storage\logs\local-server.log' -RedirectStandardError '%APP_DIR%\storage\logs\local-server-error.log'; " ^
  "}"

exit /b 0
