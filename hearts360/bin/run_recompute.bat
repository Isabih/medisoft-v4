@echo off
REM Runs the nightly NCD status recompute and appends output to a log file.
REM Edit the PHP path below if your XAMPP PHP lives somewhere else.

set "PHP_EXE=C:\xampp\php\php.exe"
set "SCRIPT=%~dp0recompute_status.php"
set "LOGFILE=%~dp0recompute_status.log"

echo ---- %DATE% %TIME% ---- >> "%LOGFILE%"
"%PHP_EXE%" "%SCRIPT%" >> "%LOGFILE%" 2>&1
