@echo off
REM Installs the Windows scheduled task that runs the Medisoft -> RMS automatic sync
REM once daily at exactly 00:00 (midnight), whether or not anyone is logged in.
REM Run this file once as Administrator.
REM
REM 2026-09-28: changed from every-15-minutes to once-daily-at-midnight per Shema's request.
REM The page-load trigger (Stock's and Dispensing's autoTick(), wired the same day) is the backup
REM for this: if RMS happens to be unreachable at exactly 00:00, the next person who opens Stock or
REM Dispensing that day will catch it up instead of waiting a full 24h for this task to retry.
set PHP=C:\xampp\php\php.exe
set SCRIPT=C:\xampp\htdocs\rhie-medisoft-v-2026\pharmacy\stock\api\rms_sync_run.php
set LOG=C:\xampp\htdocs\rhie-medisoft-v-2026\pharmacy\stock\api\rms_sync.log

if not exist "%PHP%" ( echo PHP not found at %PHP% & pause & exit /b 1 )
if not exist "%SCRIPT%" ( echo Runner not found at %SCRIPT% & pause & exit /b 1 )

schtasks /Create /F /SC DAILY /ST 00:00 /TN "Medisoft RMS sync" /RU SYSTEM /RL HIGHEST ^
  /TR "cmd /c \"\"%PHP%\" \"%SCRIPT%\" >> \"%LOG%\" 2>&1\""
if errorlevel 1 ( echo Could not create the task - run this file as Administrator. & pause & exit /b 1 )

echo Task "Medisoft RMS sync" installed: daily at 00:00, log in %LOG%
echo Running it once now to confirm it works...
schtasks /Run /TN "Medisoft RMS sync"
pause
