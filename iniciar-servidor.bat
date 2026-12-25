@echo off
chcp 65001 >nul
title ZBIZ+ Enterprise - Inicializador do Servidor Local
color 0A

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

if not defined PHP_BIN (
    echo [ERRO] O PHP não foi encontrado nesta máquina!
    echo Execute primeiro o install-windows.bat ^(Opção 1^) para configurar o ambiente.
    pause
    exit /b 1
)

if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs" >nul 2>nul

:: 1. Iniciar servidor Laravel em segundo plano (janela oculta — utilizador não fecha por engano)
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; " ^
  "if (-not $c) { " ^
  "  Start-Process -FilePath '%PHP_BIN%' -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8000' -WorkingDirectory '%APP_DIR%' -WindowStyle Hidden -RedirectStandardOutput '%APP_DIR%\storage\logs\local-server.log' -RedirectStandardError '%APP_DIR%\storage\logs\local-server-error.log'; " ^
  "  for ($i = 0; $i -lt 30; $i++) { " ^
  "    Start-Sleep -Milliseconds 350; " ^
  "    if (Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue) { break } " ^
  "  } " ^
  "}"

set "TARGET_URL=http://127.0.0.1:8000/login"
set "PROFILE_DIR=%APP_DIR%\storage\app\zbiz-app-profile"
if not exist "%PROFILE_DIR%" mkdir "%PROFILE_DIR%" >nul 2>nul

:: 2. Modo de janela: por omissão abre como App nativa (sem barras/abas).
::    Passe --kiosk (ex.: iniciar-servidor.bat --kiosk) para ecrã inteiro total (F11 / Alt+F4 para sair).
set "WINDOW_FLAGS=--app=%TARGET_URL% --start-maximized --user-data-dir=\"%PROFILE_DIR%\" --no-first-run --no-default-browser-check --disable-session-crashed-bubble --disable-features=Translate"
if /i "%~1"=="--kiosk" (
    set "WINDOW_FLAGS=--kiosk --app=%TARGET_URL% --user-data-dir=\"%PROFILE_DIR%\" --no-first-run --no-default-browser-check --disable-session-crashed-bubble --disable-features=Translate"
)

:: Preferir app Electron instalada se existir; senão Chrome ou Edge em modo App isolada
set "ELECTRON_EXE="
if exist "%LOCALAPPDATA%\Programs\zbiz-plus\ZBIZ+.exe" set "ELECTRON_EXE=%LOCALAPPDATA%\Programs\zbiz-plus\ZBIZ+.exe"
if exist "%ProgramFiles%\ZBIZ+\ZBIZ+.exe" set "ELECTRON_EXE=%ProgramFiles%\ZBIZ+\ZBIZ+.exe"

if defined ELECTRON_EXE (
    start "" "%ELECTRON_EXE%"
    exit /b 0
)

if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" %WINDOW_FLAGS%
    exit /b 0
)
if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" %WINDOW_FLAGS%
    exit /b 0
)
if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" %WINDOW_FLAGS%
    exit /b 0
)
if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" %WINDOW_FLAGS%
    exit /b 0
)

start "" "%TARGET_URL%"
exit /b 0
