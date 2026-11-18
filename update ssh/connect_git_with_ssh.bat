@echo off
setlocal enabledelayedexpansion

REM --- Configuration ---
set GIT_EMAIL=dynasoftserver1@gmail.com
set SSH_KEY=%USERPROFILE%\.ssh\id_rsa.pub
set SSH_PRIV=%USERPROFILE%\.ssh\id_rsa

REM --- Step 1: Check for Git ---
where git >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ❌ Git is not installed or not in PATH. Install Git for Windows first.
    exit /b
)

REM --- Step 2: Generate SSH key if missing ---
if exist "%SSH_KEY%" (
    echo ✅ SSH key already exists at %SSH_KEY%
) else (
    echo 🔐 No SSH key found, generating one...
    echo. | ssh-keygen -t rsa -b 4096 -C "%GIT_EMAIL%" -f "%SSH_PRIV%" -N ""
)

REM --- Step 3: Start ssh-agent and add key ---
echo 🔄 Starting ssh-agent...
call ssh-agent >nul
ssh-add "%SSH_PRIV%"

REM --- Step 4: Show public key ---
echo.
echo 📋 Your SSH Public Key:
echo ------------------------------------------------------------
type "%SSH_KEY%"
echo ------------------------------------------------------------

REM --- Step 5: Open GitHub SSH settings page ---
start https://github.com/settings/keys
echo 🌐 GitHub SSH Key page opened in your browser.
echo 👉 Paste the key above into GitHub as a new SSH key.

REM --- Step 6: Ask to test connection ---
set /p testssh="❓ Do you want to test SSH connection to GitHub now? (y/n): "
if /I "%testssh%"=="y" (
    ssh -T git@github.com
)

pause
