@echo off
REM Start XAMPP when Windows starts, so Apache and MySQL come back
REM after the computer is turned off. Run this file once as Administrator.
set "XAMPP=C:\xampp"
if not exist "%XAMPP%\mysql_start.bat" (
  echo XAMPP was not found at %XAMPP%
  echo Edit XAMPP in this file if it is installed somewhere else.
  exit /b 1
)

set "STARTER=%~dp0start-xampp-boot.bat"
schtasks /Create /F /SC ONSTART /DELAY 0000:30 /RL HIGHEST /TN "Medisoft XAMPP" /TR "\"%STARTER%\""
if errorlevel 1 (
  echo Could not create the startup task. Right-click this file and choose Run as administrator.
  exit /b 1
)
echo Startup task "Medisoft XAMPP" is installed.
echo Apache and MySQL will start about 30 seconds after Windows starts.
schtasks /Run /TN "Medisoft XAMPP"
