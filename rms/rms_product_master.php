<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Product Master</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    body { font-family: Arial, Helvetica, sans-serif; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px; cursor:pointer; }
    table{ border-collapse:collapse; width:100%; margin-top:8px; margin-bottom:16px; }
    th, td{ border:1px solid #DDD; padding:8px; text-align:left; }
    th{ background:#f5f5f5; }
    .result { margin-top:12px; }
    .program-section { margin-bottom:20px; }
    h3 { color:#069; margin-top:20px; margin-bottom:8px; }
  </style>
</head>
<body>
  <?php include(__DIR__ . '/../link.php'); ?>
  <div>
    <em><b>PRODUCT MASTER</b></em>
    <hr />
    <p>Click the button to load all products from the master list, grouped by program.</p>
    <p><button id="loadBtn" class="button">Load Product Master</button></p>

    <div id="status" class="result"></div>
    <div id="listWrap" class="result"></div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; // Testing
    const BASE_URL = 'http://197.243.23.190:9099'; //Production

    function checkAuth() {
      const token = localStorage.getItem('jwt_token');
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return null;
      }
      return token;
    }

    (function(){
      const token = checkAuth();
      if (!token) return;

      const loadBtn = document.getElementById('loadBtn');
      const statusEl = document.getElementById('status');
      const listWrap = document.getElementById('listWrap');

      function renderProducts(programs){
        if (!Array.isArray(programs) || programs.length === 0) {
          listWrap.innerHTML = '<em>No products returned.</em>';
          return;
        }
        let html = '';
        programs.forEach(prog => {
          html += '<div class="program-section"><h3>Program: ' + (prog.program || 'N/A') + '</h3>';
          if (Array.isArray(prog.items) && prog.items.length > 0) {
            html += '<table><thead><tr><th>NPC Code</th><th>Material Description</th></tr></thead><tbody>';
            prog.items.forEach(item => {
              html += '<tr><td>' + (item.npcCode || '') + '</td><td>' + (item.materialDescription || '') + '</td></tr>';
            });
            html += '</tbody></table>';
          } else {
            html += '<em>No items in this program.</em>';
          }
          html += '</div>';
        });
        listWrap.innerHTML = html;
      }

      loadBtn.addEventListener('click', function(){
        statusEl.textContent = '';
        listWrap.innerHTML = '';
        loadBtn.disabled = true;
        loadBtn.textContent = 'Loading...';

        fetch('api_product_master_proxy.php', { 
          method: 'GET', 
          headers: { 
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
          } 
        })
          .then(async (resp) => {
            const body = await resp.json().catch(()=>null);
            if (resp.status === 200 && Array.isArray(body)) {
              renderProducts(body);
              statusEl.textContent = 'Product master loaded successfully.';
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
            loadBtn.textContent = 'Load Product Master';
          });
      });
    })();
  </script>
</body>
</html>
