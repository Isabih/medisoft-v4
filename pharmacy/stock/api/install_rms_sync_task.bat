@echo off
REM Installs the Windows scheduled task that runs the Medisoft -> RMS automatic sync
REM every 15 minutes, whether or not anyone is logged in. Run this file once as Administrator.
set PHP=C:\xampp\php\php.exe
set SCRIPT=C:\xampp\htdocs\hie\medisoft\pharmacy\stock\api\rms_sync_run.php
set LOG=C:\xampp\htdocs\hie\medisoft\pharmacy\stock\api\rms_sync.log

if not exist "%PHP%" ( echo PHP not found at %PHP% & pause & exit /b 1 )
if not exist "%SCRIPT%" ( echo Runner not found at %SCRIPT% & pause & exit /b 1 )

schtasks /Create /F /SC MINUTE /MO 15 /TN "Medisoft RMS sync" /RU SYSTEM /RL HIGHEST ^
  /TR "cmd /c \"\"%PHP%\" \"%SCRIPT%\" >> \"%LOG%\" 2>&1\""
if errorlevel 1 ( echo Could not create the task - run this file as Administrator. & pause & exit /b 1 )

echo Task "Medisoft RMS sync" installed: every 15 minutes, log in %LOG%
echo Running it once now...
schtasks /Run /TN "Medisoft RMS sync"
pause
