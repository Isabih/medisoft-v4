<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Integration Dashboard</title>
  <style>
    body { font-family: Arial, Helvetica, sans-serif; }
    .container { max-width:1000px; margin:20px auto; }
    .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px 12px; cursor:pointer; text-decoration:none; }
    .button:hover{ background-color:#047; }
    .logout-btn { background-color:#D32F2F; }
    .logout-btn:hover{ background-color:#B71C1C; }
    .grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:16px; }
    .card { border:1px solid #DDD; border-radius:4px; padding:16px; background:#FFF; }
    .card h3 { color:#069; margin-top:0; }
    .card p { margin:8px 0; font-size:14px; }
    .card a { display:inline-block; margin-top:8px; }
    .status { padding:8px; border-radius:4px; margin-bottom:16px; }
    .success { background:#E8F5E9; color:#2E7D32; }
    .error { background:#FFEBEE; color:#C62828; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Login</h1>
      <button id="logoutBtn" class="button logout-btn">Logout</button>
    </div>

    <div id="authStatus" class="status"></div>

    <div class="grid">
      <div class="card">
        <h3>Successfully Authenticated</h3>
        <p>You can now access the integrated systems using the above tabs.</p>
        <!-- <a href="rms_submit_order.php" class="button">Go to Form</a> -->
      </div>
      
    </div>
  </div>

  <script>
    (function(){
      const logoutBtn = document.getElementById('logoutBtn');
      const authStatus = document.getElementById('authStatus');

      function checkAuth() {
        const token = localStorage.getItem('jwt_token');
        const expiryTime = localStorage.getItem('jwt_token_expiry');
        
        if (!token) {
          window.location.href = 'rms_api_login.php';
          return null;
        }
               
        if (expiryTime) {
          const now = new Date().getTime();
          if (now > parseInt(expiryTime)) {            
            localStorage.removeItem('jwt_token');
            localStorage.removeItem('jwt_token_expiry');
            alert('Your session has expired. Please log in again.');
            window.location.href = 'rms_api_login.php';
            return null;
          }
        }
        
        return token;
      }

      const token = checkAuth();
      if (!token) return;

      // authStatus.innerHTML = '<div class="success">Authenticated. JWT token is stored in localStorage.</div>';
      authStatus.innerHTML = '<div class="success">Authenticated. JWT token is stored.</div>';

      logoutBtn.addEventListener('click', () => {
        localStorage.removeItem('jwt_token');
        localStorage.removeItem('jwt_token_expiry');
        window.location.href = 'rms_api_login.php';
      });
    })();
  </script>
</body>
</html>
