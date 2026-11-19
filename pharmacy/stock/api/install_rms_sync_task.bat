@echo off
REM Installs the Windows scheduled task that runs the Medisoft -> RMS automatic sync
REM once daily at exactly 00:00 (midnight), whether or not anyone is logged in.
REM
REM Windows counterpart of install_rms_sync_task.sh (Linux). The cross-platform entry point is
REM   php install_rms_sync_task.php
REM which detects the operating system and runs this file on Windows. You can also run this file
REM directly: right-click it and choose "Run as administrator".
REM
REM 2026-09-28: changed from every-15-minutes to once-daily-at-midnight per Shema's request.
REM The page-load trigger (Stock's and Dispensing's autoTick(), wired the same day) is the backup
REM for this: if RMS happens to be unreachable at exactly 00:00, the next person who opens Stock or
REM Dispensing that day will catch it up instead of waiting a full 24h for this task to retry.
REM 2026-10-08: paths now come from this file's own location (%~dp0) instead of a hard-coded folder
REM (the old hard-coded one pointed at the wrong repo copy), PHP can be supplied through RMS_PHP
REM (install_rms_sync_task.php does that), and it stops early when not run as Administrator.

fsutil dirty query %systemdrive% >nul 2>&1
if errorlevel 1 ( echo This installer must be run as Administrator: right-click it and choose "Run as administrator". & pause & exit /b 1 )

set PHP=C:\xampp\php\php.exe
if defined RMS_PHP set PHP=%RMS_PHP%
set SCRIPT=%~dp0rms_sync_run.php
set LOG=%~dp0rms_sync.log

if not exist "%PHP%" ( echo "PHP not found at %PHP%" & pause & exit /b 1 )
if not exist "%SCRIPT%" ( echo "Runner not found at %SCRIPT%" & pause & exit /b 1 )

schtasks /Create /F /SC DAILY /ST 00:00 /TN "Medisoft RMS sync" /RU SYSTEM /RL HIGHEST ^
  /TR "cmd /c \"\"%PHP%\" \"%SCRIPT%\" >> \"%LOG%\" 2>&1\""
if errorlevel 1 ( echo Could not create the task. & pause & exit /b 1 )

echo Task "Medisoft RMS sync" installed: daily at 00:00, log in "%LOG%"
echo Running it once now to confirm it works...
schtasks /Run /TN "Medisoft RMS sync"
pause
