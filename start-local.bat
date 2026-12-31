@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0" || exit /b 1
where php.exe >nul 2>nul
if errorlevel 1 goto :nophp
php -r "exit(PHP_VERSION_ID>=70300 && PHP_SAPI==='cli' && function_exists('json_decode') ? 0 : 1);"
if errorlevel 1 goto :nophp
if not exist "index.php" goto :failed
set "PORT="
for /f "delims=" %%P in ('powershell.exe -NoProfile -NonInteractive -Command "foreach($p in 8099..8199){$t=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,$p);try{$t.ExclusiveAddressUse=$true;$t.Start();$p;break}catch{}finally{$t.Stop()}}"') do set "PORT=%%P"
if not defined PORT goto :failed
set "URL=http://127.0.0.1:%PORT%/index.php"
title Zhongyao local preview - %PORT%
echo Starting local preview: %URL%
echo Keep this window open. Close it to stop the preview.
if /i "%~1"=="--test" goto :serve
start "" /min powershell.exe -NoProfile -NonInteractive -WindowStyle Hidden -Command "$u=$env:URL;for($i=0;$i -lt 25;$i++){try{$r=Invoke-WebRequest -UseBasicParsing -Uri $u -TimeoutSec 2;if($r.StatusCode -eq 200 -and $r.Content.Contains('catalog-data')){Start-Process $u;exit 0}}catch{};Start-Sleep -Milliseconds 250};exit 1"
:serve
php -S 127.0.0.1:%PORT% -t .
if errorlevel 1 goto :failed
exit /b 0
:nophp
echo Requires PHP CLI 7.3+ with JSON on PATH. A maintained PHP 8.x is recommended.
pause
exit /b 1
:failed
echo Could not start the project. Check index.php and the available ports.
pause
exit /b 1
