<?php
include(__DIR__ . '/../link.php');

?>
<html>

<head>
  <title>EasyTabs Demo</title>
  <script src="../vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
  <script src="../vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="../lib/jquery.easytabs.min.js" type="text/javascript"></script>
  <link rel="stylesheet" href="../css/medisoft.css">
  <?php
  session_start();
  if (!$_SESSION['name']) {
    header("Location: ../login.php");
    exit;
  }
  $name = $_SESSION['name'];
  ?>
  <script type="text/javascript">
    $(document).ready(function() {
      $('#tab-container').easytabs();
    });
  </script>
</head>

<body>
  <div id="tab-container" class='tab-container'>
    <ul class='etabs'>
      <?php
      include(__DIR__ . '/../sections/manage_tabs.php');
      tabline('#list', 'LIST OF CLIENTS');
      // tabline('#rssb', 'RSSB');
      tabline('#no_diag', 'NO DIAGNOSTIC  WITH SERVICE');
      ?>
    </ul>
    <div class='panel-container' style="border-color:whitesmoke;">
      <?php
      register_iframe('list', 'showList.php');
      // register_iframe('rssb', 'rssbURL.php');
      register_iframe('no_diag', 'no_diag.php');
      ?>
    </div>
  </div>
</body>

</html>