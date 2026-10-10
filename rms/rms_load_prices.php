<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Load Prices</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    body { font-family: Arial, Helvetica, sans-serif; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px; cursor:pointer; }
    table{ border-collapse:collapse; width:100%; margin-top:8px; }
    th, td{ border:1px solid #DDD; padding:8px; text-align:left; }
    th{ background:#f5f5f5; }
    .result { margin-top:12px; }
  </style>
</head>
<body>
  <?php include(__DIR__ . '/../link.php'); ?>
  <div>
    <em><b>LOAD PRICES</b></em>
    <hr />
    <p>Click the button to load all current prices from the system.</p>
    <p><button id="loadBtn" class="button">Load Prices</button></p>

    <div id="status" class="result"></div>
    <div id="tableWrap" class="result"></div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; // Testing
    const BASE_URL = 'http://197.243.23.190:9099'; //Production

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

    (function(){
      const token = checkAuth();
      if (!token) return;

      const loadBtn = document.getElementById('loadBtn');
      const statusEl = document.getElementById('status');
      const tableWrap = document.getElementById('tableWrap');

      function renderTable(prices){
        if (!Array.isArray(prices) || prices.length === 0) {
          tableWrap.innerHTML = '<em>No prices returned.</em>';
          return;
        }
        const hdr = '<table><thead><tr><th>NPC Code</th><th>Material Description</th><th>Program</th><th>Price</th></tr></thead>';
        const rows = prices.map(p => '<tr><td>'+ (p.npcCode||'') +'</td><td>'+ (p.materialDescription||'') +'</td><td>'+ (p.program||'') +'</td><td>'+ (p.price!=null? p.price : '') +'</td></tr>').join('');
        tableWrap.innerHTML = hdr + '<tbody>' + rows + '</tbody></table>';
      }

      loadBtn.addEventListener('click', function(){
        statusEl.textContent = '';
        tableWrap.innerHTML = '';
        loadBtn.disabled = true;
        loadBtn.textContent = 'Loading...';

        fetch('api_load_prices_proxy.php', { 
          method: 'GET', 
          headers: { 
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
          } 
        })
          .then(async (resp) => {
            const body = await resp.json().catch(()=>null);
            if (resp.status === 200 && Array.isArray(body)) {
              renderTable(body);
              statusEl.textContent = 'Prices loaded successfully.';
            } else if (resp.status === 401) {
              localStorage.removeItem('jwt_token');
              window.location.href = 'rms_api_login.php';
            } else {
              statusEl.textContent = (body && (body.message||body.error)) ? (body.message||body.error) : ('Unexpected response: '+resp.status);
            }
          }).catch(err => {
            statusEl.textContent = 'Network error: ' + err;
          }).finally(() => {
            loadBtn.disabled = false;
            loadBtn.textContent = 'Load Prices';
          });
      });
    })();
  </script>
</body>
</html>
