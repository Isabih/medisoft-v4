<!DOCTYPE html>
<html lang="en">

<!DOCTYPE html>
<html lang="en">

<head>
  <?php
  if (session_status() === PHP_SESSION_NONE) session_start();
  include __DIR__ . '/../../../link_base_url.php';

  // Ensure CSRF token exists
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  ?>

  <meta charset="utf-8">
  <title>.::Home::.</title>

  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="css/home.css">

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="bootstrap/js/bootstrap.min.js"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    }
    fieldset {
      border: 1px solid #c0c0c0;
      margin-bottom: 20px;
      padding: 20px;
    }
    legend { font-size: 1.2em; }
    p { font-size: 0.9em; }
  </style>

  <script>
    // keep this block if you really use it
    var filePath = 'scrape_login/assets/familyInfo.json';
    var previousModifiedTime = null;

    function checkFileUpdated(callback) {
      var xhr = new XMLHttpRequest();
      xhr.open('GET', filePath, true);
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
          var modifiedTime = xhr.getResponseHeader('Last-Modified');
          callback(modifiedTime !== previousModifiedTime ? '0' : '1');
          previousModifiedTime = modifiedTime;
        }
      };
      xhr.send();
    }

    // ✅ declare base_url ONCE, before loading scripts
    const base_url = "<?= BASE_URL ?>";
    window.CSRF_TOKEN = "<?= htmlspecialchars($_SESSION['csrf_token']) ?>";
  </script>

  <!-- ✅ load list_patient.js ONLY ONCE (cache-busted) -->
  <script src="app/views/js/list_patient.js?v=<?= time() ?>"></script>

  <!-- other scripts -->
  <script src="app/views/js/get_eligible.js?v=<?= time() ?>"></script>
  <script type="text/javascript" src="script.js?v=<?= time() ?>"></script>
  <script type="text/javascript" src="scrape_login/suggestions.js?v=<?= time() ?>"></script>
  <script type="text/javascript" src="app/views/js/getvote.js?v=<?= time() ?>"></script>
</head>