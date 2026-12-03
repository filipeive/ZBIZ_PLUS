@echo off
chcp 65001 >nul
title ZBIZ+ Enterprise - Inicializador do Servidor Local
color 0A

cd /d "%~dp0"

echo ==============================================================================
echo        ZBIZ+ ENTERPRISE CLOUD ^& POS SUITE - SERVIDOR LOCAL OFFLINE-FIRST
echo        Desenvolvido por: Fdsmultiservices
echo        Suporte Técnico: (+258) 86 213 4230 ^| fdsmultiservices@gmail.com
echo ==============================================================================
echo.

set "PHP_BIN="
if exist "%~dp0runtime\php\php.exe" (
    set "PHP_BIN=%~dp0runtime\php\php.exe"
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

powershell -NoProfile -Command "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; if ($c) { exit 0 } else { exit 1 }" >nul 2>nul
if %errorlevel%==0 (
    echo [✓] Servidor ZBIZ+ já está em execução na porta 8000.
) else (
    echo [1/2] A iniciar servidor ZBIZ+ na porta 8000...
    start "ZBIZ+ Servidor Local (Porta 8000) - NAO FECHAR" "%PHP_BIN%" artisan serve --host=127.0.0.1 --port=8000
    echo [2/2] A aguardar inicialização do serviço...
    timeout /t 2 /nobreak >nul
)

set "TARGET_URL=http://127.0.0.1:8000/login"

if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" --app=%TARGET_URL%
) else if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" --app=%TARGET_URL%
) else if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" --app=%TARGET_URL%
) else if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" --app=%TARGET_URL%
) else (
    start "" "%TARGET_URL%"
)

echo.
echo [✓] Sistema pronto em %TARGET_URL%
timeout /t 3 >nul
exit /b 0
