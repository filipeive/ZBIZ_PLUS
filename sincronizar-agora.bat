@echo off
chcp 65001 >nul
title ZBIZ+ - Sincronização Manual com a Nuvem
color 0B

cd /d "%~dp0"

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
    echo [ERRO] PHP não encontrado. Execute install-windows.bat primeiro.
    pause
    exit /b 1
)

echo ==============================================================================
echo        ZBIZ+ — SINCRONIZAÇÃO MANUAL PARA A NUVEM ^(zbizplus.online^)
echo ==============================================================================
echo.
"%PHP_BIN%" artisan zbiz:sync-push
echo.
pause
exit /b 0
