<?php
session_start();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <title>RMS API Authentication</title>
    <style>
    body {
        font-family: Arial, Helvetica, sans-serif;
        background: #f5f5f5;
    }

    .login-container {
        max-width: 420px;
        margin: 50px auto;
        background: #FFF;
        padding: 20px;
        border: 1px solid #DDD;
        border-radius: 6px;
    }

    .login-container h2 {
        color: #069;
        text-align: center;
    }

    table {
        width: 100%;
    }

    td {
        padding: 8px;
    }

    input {
        border: 1px solid #069;
        padding: 8px;
        font-size: 14px;
        width: 100%;
        box-sizing: border-box;
    }

    .button {
        border: hidden;
        display: block;
        width: 100%;
        border-radius: 4px;
        background-color: #069;
        color: #FFF;
        padding: 10px;
        cursor: pointer;
        font-size: 16px;
        margin-top: 10px;
    }

    .button:disabled {
        background-color: #CCC;
        cursor: not-allowed;
    }

    .status {
        margin-top: 12px;
        padding: 8px;
        border-radius: 4px;
    }

    .success {
        background: #E8F5E9;
        color: #2E7D32;
    }

    .error {
        background: #FFEBEE;
        color: #C62828;
    }

    .info {
        text-align: center;
        margin-top: 20px;
        font-size: 12px;
        color: #666;
    }
    </style>
</head>

<body>
    <div class="login-container shadow">
        <h2 class="mb-4">RMS API Authentication</h2>
        <form id="loginForm">
            <table>
                <tr>
                    <td><label>Username:</label></td>
                    <td><input class="form-control" type="text" id="username" name="username" required
                            placeholder="TEST.USER" value="TEST.USER" /></td>
                </tr>
                <tr>
                    <td><label>Password:</label></td>
                    <td><input class="form-control" type="password" id="password" name="password" required
                            placeholder="Password" value="VeRrzeUOzXM8" /></td>
                </tr>
                <tr>
                    <td></td>
                    <td><button type="submit" id="loginBtn" class="btn btn-primary m-4">Authenticate</button></td>
                </tr>
            </table>
        </form>
        <div id="status"></div>
        <div class="info">
            <p>Enter your credentials to authenticate. Successful login will save a JWT into localStorage and redirect
                to the export page.</p>
        </div>
    </div>

    <script>
    (function() {
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const statusEl = document.getElementById('status');

        const TOKEN_VALIDITY_MS = 9 * 60 * 60 * 1000; // 9 hours

        function isTokenValid() {
            const token = localStorage.getItem('jwt_token');
            const expiryTime = localStorage.getItem('jwt_token_expiry');
            if (!token || !expiryTime) return false;
            const now = new Date().getTime();
            return now < parseInt(expiryTime);
        }

        if (isTokenValid()) {
            statusEl.innerHTML = '<div class="status success">Already authenticated! Redirecting...</div>';
            loginBtn.disabled = true;
            loginBtn.textContent = 'Already Logged In';
            setTimeout(() => {
                window.location.href = 'trigger_pharmacy_export.php';
            }, 900);
            return;
        }

        loginForm.addEventListener('submit', function(ev) {
            ev.preventDefault();
            statusEl.innerHTML = '';

            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (!username || !password) {
                statusEl.innerHTML = '<div class="status error">Username and password are required.</div>';
                return;
            }

            loginBtn.disabled = true;
            loginBtn.textContent = 'Authenticating...';

            const payload = {
                username: username,
                password: password
            };

            fetch('api_auth_proxy.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            }).then(async (resp) => {
                const body = await resp.text().catch(() => null);
                if (resp.status === 200 && body) {
                    // store raw token text
                    localStorage.setItem('jwt_token', body);
                    const expiryTime = new Date().getTime() + TOKEN_VALIDITY_MS;
                    localStorage.setItem('jwt_token_expiry', expiryTime.toString());
                    statusEl.innerHTML =
                        '<div class="status success">Authentication successful! Redirecting to export...</div>';
                    setTimeout(() => {
                        window.location.href = 'trigger_pharmacy_export.php';
                    }, 1000);
                } else if (resp.status === 401) {
                    statusEl.innerHTML =
                        '<div class="status error">Incorrect username or password.</div>';
                } else {
                    statusEl.innerHTML = '<div class="status error">' + (body || (
                        'Unexpected response: ' + resp.status)) + '</div>';
                }
            }).catch(err => {
                statusEl.innerHTML = '<div class="status error">Network error: ' + err + '</div>';
            }).finally(() => {
                loginBtn.disabled = false;
                loginBtn.textContent = 'Authenticate';
            });
        });
    })();
    </script>
</body>

</html>