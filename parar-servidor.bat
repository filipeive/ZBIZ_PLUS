@echo off
chcp 65001 >nul
title ZBIZ+ - Parar Servidor Local
color 0E

echo A procurar servidor local ZBIZ+ na porta 8000...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$conns = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; " ^
  "if (-not $conns) { Write-Host 'Nenhum servidor ZBIZ+ ativo na porta 8000.'; exit 0 } " ^
  "$pids = $conns | Select-Object -ExpandProperty OwningProcess -Unique; " ^
  "foreach ($id in $pids) { Stop-Process -Id $id -Force -ErrorAction SilentlyContinue; Write-Host ('Servidor parado (PID ' + $id + ').') }"

timeout /t 2 >nul
exit /b 0
