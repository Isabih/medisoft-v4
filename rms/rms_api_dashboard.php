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
      <!-- <div class="card">
        <h3>Submit Order</h3>
        <p>Submit a new order to the system. The order is saved and uploaded to SFTP.</p>
        <a href="rms_submit_order.php" class="button">Go to Form</a>
      </div>

      <div class="card">
        <h3>Prices Lookup</h3>
        <p>Retrieve prices for a list of products for a specific facility and program.</p>
        <a href="rms_prices_lookup.php" class="button">Go to Form</a>
      </div>

      <div class="card">
        <h3>Load Prices</h3>
        <p>Retrieve all current prices from the database.</p>
        <a href="rms_load_prices.php" class="button">Go to Form</a>
      </div>

      <div class="card">
        <h3>Product Master</h3>
        <p>Retrieve all products from the master list, grouped by program.</p>
        <a href="rms_product_master.php" class="button">Go to Form</a>
      </div>

      <div class="card">
        <h3>Delivery Confirmation</h3>
        <p>Confirm the delivery of an order with acceptance and rejection details.</p>
        <a href="rms_delivery_confirmation.php" class="button">Go to Form</a>
      </div> -->
    </div>
  </div>

  <script>
    (function(){
      const logoutBtn = document.getElementById('logoutBtn');
      const authStatus = document.getElementById('authStatus');

      const token = localStorage.getItem('jwt_token');
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return;
      }

      // authStatus.innerHTML = '<div class="success">Authenticated. JWT token is stored in localStorage.</div>';
      authStatus.innerHTML = '<div class="success">Authenticated. JWT token is stored.</div>';

      logoutBtn.addEventListener('click', () => {
        localStorage.removeItem('jwt_token');
        window.location.href = 'rms_api_login.php';
      });
    })();
  </script>
</body>
</html>
