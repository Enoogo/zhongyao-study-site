@echo off
setlocal
cd /d "%~dp0"
set "HOST=127.0.0.1"
set "PORT=8099"

where php >nul 2>nul
if errorlevel 1 (
    echo PHP was not found on PATH. Add PHP to PATH and try again.
    pause
    exit /b 1
)

for /f %%P in ('powershell -NoProfile -ExecutionPolicy Bypass -Command "$p=8099; while($true){$c=New-Object Net.Sockets.TcpClient; try{$c.Connect('127.0.0.1',$p);$busy=$true}catch{$busy=$false};$c.Dispose();if(-not $busy){$p;break};$p++}"') do set "PORT=%%P"
set "URL=http://%HOST%:%PORT%/"

start "Zhongyao PHP Server" /min cmd /c "php -S %HOST%:%PORT% -t ."
powershell -NoProfile -ExecutionPolicy Bypass -Command "$url='%URL%'; for($i=0; $i -lt 30; $i++){ try { Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 2 | Out-Null; Start-Process $url; exit 0 } catch { Start-Sleep -Milliseconds 400 } }; Start-Process $url"
echo Opened %URL%
echo Close the minimized PHP server window to stop the local server.
endlocal