@echo off
REM Installs a Windows Task Scheduler job that runs the NCD status recompute
REM every day at 1:00 AM. Double-click this file once to set it up.
REM (If it says "Access denied", right-click this file -> Run as administrator.)

setlocal
set "TASKNAME=Hearts360 NCD Recompute Status"
set "RUNNER=%~dp0run_recompute.bat"

schtasks /create /tn "%TASKNAME%" /tr "\"%RUNNER%\"" /sc daily /st 01:00 /f

if %errorlevel%==0 (
  echo.
  echo SUCCESS: "%TASKNAME%" will run every day at 1:00 AM.
  echo You can view or change it in Task Scheduler ^(search "Task Scheduler" in Start^).
) else (
  echo.
  echo FAILED to create the task. Try right-click this file -^> Run as administrator.
)
echo.
pause
