@echo off
chcp 65001 >nul
title ZBIZ+ Enterprise Suite - Instalador Offline-First (Windows)
color 0A

cd /d "%~dp0"
set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

cls
echo ==============================================================================
echo        ZBIZ+ ENTERPRISE CLOUD ^& POS SUITE - MOÇAMBIQUE
echo        Instalador Offline-First ^& Sincronização Híbrida (Windows)
echo        Desenvolvido por: Fdsmultiservices
echo        Suporte Técnico: (+258) 86 213 4230 ^| fdsmultiservices@gmail.com
echo ==============================================================================
echo.
echo Escolha o modo de instalação desejado:
echo.
echo [1] Instalar Ambiente Local Offline-First (Recomendado)
echo     - Configura base de dados SQLite local (sem precisar de XAMPP/MySQL).
echo     - Ativa licença por Chave Serial ou ficheiro (.lic) se disponível.
echo     - Sincroniza com https://zbizplus.online apenas quando houver internet
echo       (ou manualmente pelo utilizador).
echo.
echo [2] Configurar Terminal POS Nuvem (Conectar a https://zbizplus.online)
echo     - Cria atalho na Área de Trabalho ligado diretamente ao servidor online.
echo.
echo [3] Iniciar Servidor Local Agora
echo [4] Sincronizar Dados com a Nuvem Agora (Manual)
echo [0] Sair
echo.
set /p OPTION="Digite a opção [1, 2, 3, 4 ou 0]: "

if "%OPTION%"=="1" goto INSTALL_LOCAL_OFFLINE
if "%OPTION%"=="2" goto INSTALL_TERMINAL_CLOUD
if "%OPTION%"=="3" goto START_SERVER_NOW
if "%OPTION%"=="4" goto SYNC_NOW
if "%OPTION%"=="0" goto EXIT_SCRIPT

echo Opção inválida.
pause
goto EXIT_SCRIPT

:DETECT_PHP
set "PHP_BIN="
if exist "%~dp0runtime\php\php.exe" (
    set "PHP_BIN=%~dp0runtime\php\php.exe"
    goto :eof
)
where php >nul 2>nul
if %errorlevel%==0 (
    set "PHP_BIN=php"
    goto :eof
)
if exist "C:\xampp\php\php.exe" (
    set "PHP_BIN=C:\xampp\php\php.exe"
    goto :eof
)
for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
if defined PHP_BIN goto :eof
if exist "%USERPROFILE%\.config\herd\bin\php.bat" (
    set "PHP_BIN=%USERPROFILE%\.config\herd\bin\php.bat"
    goto :eof
)
goto :eof

:INSTALL_LOCAL_OFFLINE
cls
echo ==============================================================================
echo        INSTALAÇÃO DO AMBIENTE LOCAL OFFLINE-FIRST (WINDOWS)
echo ==============================================================================
echo.

call :DETECT_PHP
if not defined PHP_BIN (
    echo [!] PHP 8.2+ não encontrado nesta máquina ^(runtime\php, PATH, XAMPP, Laragon ou Herd^).
    where winget >nul 2>nul
    if %errorlevel%==0 (
        set /p TRY_WINGET="Deseja tentar instalar o PHP 8.4 automaticamente via winget? [S/N, Padrão: S]: "
        if "%TRY_WINGET%"=="" set "TRY_WINGET=S"
        if /i "%TRY_WINGET%"=="S" (
            winget install -e --id PHP.PHP.8.4 --accept-package-agreements --accept-source-agreements
            call :DETECT_PHP
        )
    )
)

if not defined PHP_BIN (
    echo [ERRO] PHP não disponível. Instale o PHP 8.2+ ou coloque o runtime em runtime\php\php.exe.
    pause
    goto EXIT_SCRIPT
)

echo [✓] PHP detetado: %PHP_BIN%
if exist "%APP_DIR%\runtime\php\php.ini" (
    powershell -NoProfile -ExecutionPolicy Bypass -Command "$iniPath = '%APP_DIR%\runtime\php\php.ini'; $extDir = '%APP_DIR%\runtime\php\ext'; $caPath = '%APP_DIR%\runtime\php\cacert.pem'; $c = Get-Content -Raw -Encoding UTF8 $iniPath; $c = [regex]::Replace($c, '(?m)^\s*;?\s*extension_dir\s*=.*$', ('extension_dir = \"' + $extDir + '\"')); $c = [regex]::Replace($c, '(?m)^\s*;?\s*curl\.cainfo\s*=.*$', ('curl.cainfo = \"' + $caPath + '\"')); $c = [regex]::Replace($c, '(?m)^\s*;?\s*openssl\.cafile\s*=.*$', ('openssl.cafile = \"' + $caPath + '\"')); [System.IO.File]::WriteAllText($iniPath, $c, [System.Text.UTF8Encoding]::new($false))" >nul 2>nul
)
echo.

set "DB_MODE=sqlite"
set /p CLOUD_URL="URL da Nuvem para Sync [ENTER = https://zbizplus.online/api/sync/ingest]: "
if "%CLOUD_URL%"=="" set "CLOUD_URL=https://zbizplus.online/api/sync/ingest"

set /p SYNC_TOKEN="Token / Chave da Nuvem [ENTER = zbiz_sync_default_token]: "
if "%SYNC_TOKEN%"=="" set "SYNC_TOKEN=zbiz_sync_default_token"

echo.
echo Modo de sincronização com a internet:
echo   [A] Automática ^(sincroniza em segundo plano quando detetar internet^) [Padrão]
echo   [M] Apenas Manual ^(só sincroniza quando clicar em "ZBIZ+ Sincronizar Nuvem"^)
set /p SYNC_CHOICE="Escolha [A ou M]: "
if /i "%SYNC_CHOICE%"=="M" (
    set "SYNC_MODE=manual"
) else (
    set "SYNC_MODE=auto"
)

echo.
echo Opcional: Ativação de Licença Offline/Híbrida
set /p LIC_INPUT="Informe a Chave ZBIZ-XXXX... ou caminho de ficheiro .lic [ENTER para pular]: "

echo.
echo A executar configuração offline-first...
if not "%LIC_INPUT%"=="" (
    if exist "%LIC_INPUT%" (
        "%PHP_BIN%" artisan zbiz:offline-setup --db=%DB_MODE% --cloud-url="%CLOUD_URL%" --sync-token="%SYNC_TOKEN%" --sync-mode=%SYNC_MODE% --license-file="%LIC_INPUT%"
    ) else (
        "%PHP_BIN%" artisan zbiz:offline-setup --db=%DB_MODE% --cloud-url="%CLOUD_URL%" --sync-token="%SYNC_TOKEN%" --sync-mode=%SYNC_MODE% --license-key="%LIC_INPUT%"
    )
) else (
    "%PHP_BIN%" artisan zbiz:offline-setup --db=%DB_MODE% --cloud-url="%CLOUD_URL%" --sync-token="%SYNC_TOKEN%" --sync-mode=%SYNC_MODE%
)
if %errorlevel% neq 0 (
    echo [!] Aviso durante zbiz:offline-setup. Verifique a saída acima.
)
"%PHP_BIN%" artisan storage:link >nul 2>nul

if "%SYNC_MODE%"=="auto" (
    echo A configurar tarefa agendada Windows "ZBIZPlus_AutoSync" ^(a cada 10 min^)...
    schtasks /Create /F /SC MINUTE /MO 10 /TN "ZBIZPlus_AutoSync" /TR "cmd /c cd /d \"%APP_DIR%\" && \"%PHP_BIN%\" artisan zbiz:sync-push --auto" >nul 2>nul
    if %errorlevel%==0 (
        echo [✓] Sincronização automática configurada no Agendador de Tarefas do Windows!
    ) else (
        echo [!] Não foi possível registar a tarefa agendada automaticamente ^(execute como Admin se desejar^).
    )
) else (
    schtasks /Delete /F /TN "ZBIZPlus_AutoSync" >nul 2>nul
    echo [✓] Modo manual ativo: use o atalho "ZBIZ+ Sincronizar Nuvem" quando pretender enviar dados.
)

set "SERVER_SCRIPT=%APP_DIR%\iniciar-servidor.bat"
set "SYNC_SCRIPT=%APP_DIR%\sincronizar-agora.bat"

powershell -NoProfile -ExecutionPolicy Bypass -Command "$ws = New-Object -ComObject WScript.Shell; $d = [System.Environment]::GetFolderPath('Desktop'); $s1 = $ws.CreateShortcut($d + '\ZBIZ+ Sistema Local.lnk'); $s1.TargetPath = '%SERVER_SCRIPT%'; $s1.WorkingDirectory = '%APP_DIR%'; $s1.Description = 'Iniciar ZBIZ+ Local Offline-First'; $s1.Save(); $s2 = $ws.CreateShortcut($d + '\ZBIZ+ Sincronizar Nuvem.lnk'); $s2.TargetPath = '%SYNC_SCRIPT%'; $s2.WorkingDirectory = '%APP_DIR%'; $s2.Description = 'Sincronizar ZBIZ+ com a Nuvem'; $s2.Save()"

echo.
echo ==============================================================================
echo [✓] AMBIENTE OFFLINE-FIRST CONFIGURADO COM SUCESSO!
echo     - Pasta instalada:    %APP_DIR%
echo     - Banco de dados:     SQLite Local ^(database\database.sqlite^)
echo     - Sincronização:      %SYNC_MODE% ^(%CLOUD_URL%^)
echo     - Login Empresa ^(se ativou licença^): email da empresa / password123
echo     - Login Owner:        superadmin@zbizpos.com / password123
echo     - Atalhos criados:    "ZBIZ+ Sistema Local" e "ZBIZ+ Sincronizar Nuvem"
echo ==============================================================================
echo.
set /p START_NOW="Deseja iniciar o sistema local agora? [S/N, Padrão: S]: "
if "%START_NOW%"=="" set "START_NOW=S"
if /i "%START_NOW%"=="S" call "%SERVER_SCRIPT%"
goto EXIT_SCRIPT

:INSTALL_TERMINAL_CLOUD
cls
echo ==============================================================================
echo        CONFIGURAÇÃO DE TERMINAL POS NUVEM (APP NATIVO)
echo ==============================================================================
echo.
set /p TARGET_URL="URL [Padrão: https://zbizplus.online/login]: "
if "%TARGET_URL%"=="" set "TARGET_URL=https://zbizplus.online/login"

set "BROWSER_EXE="
if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
    set "BROWSER_EXE=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
) else if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" (
    set "BROWSER_EXE=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"
) else if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    set "BROWSER_EXE=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
) else if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    set "BROWSER_EXE=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
)

set "TERMINAL_LAUNCHER=%USERPROFILE%\ZBIZ_Terminal.bat"
(
    echo @echo off
    if defined BROWSER_EXE (
        echo start "" "%BROWSER_EXE%" --app=%TARGET_URL%
    ) else (
        echo start "" "%TARGET_URL%"
    )
) > "%TERMINAL_LAUNCHER%"

powershell -ExecutionPolicy Bypass -Command "$ws = New-Object -ComObject WScript.Shell; $s = $ws.CreateShortcut([System.Environment]::GetFolderPath('Desktop') + '\ZBIZ+ Terminal POS.lnk'); $s.TargetPath = '%TERMINAL_LAUNCHER%'; $s.WindowStyle = 7; $s.Description = 'ZBIZ+ Enterprise POS Suite - Fdsmultiservices'; $s.Save()"

echo.
echo [✓] Atalho "ZBIZ+ Terminal POS" criado para %TARGET_URL%!
set /p OPEN_NOW="Deseja abrir agora? [S/N, Padrão: S]: "
if "%OPEN_NOW%"=="" set "OPEN_NOW=S"
if /i "%OPEN_NOW%"=="S" call "%TERMINAL_LAUNCHER%"
goto EXIT_SCRIPT

:START_SERVER_NOW
cls
call "%~dp0iniciar-servidor.bat"
goto EXIT_SCRIPT

:SYNC_NOW
cls
call "%~dp0sincronizar-agora.bat"
goto EXIT_SCRIPT

:EXIT_SCRIPT
echo.
echo Obrigado por utilizar as soluções Fdsmultiservices.
timeout /t 2 >nul
exit /b 0
