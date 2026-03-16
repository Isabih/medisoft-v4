<html>

<head>
  <title>EasyTabs Demo</title>
  <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
  <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
  <style>
    /* Example Styles  */
    .etabs {
      margin: 0;
      padding: 0;
    }

    .tab {
      display: inline-block;
      zoom: 1;
      /* *display: inline; */
      background: #eee;
      border: solid 1px #06F;
      color: #000;
      border-bottom: none;
      -moz-border-radius: 4px 4px 0 0;
      -webkit-border-radius: 4px 4px 0 0;
    }

    .tab a {
      font-size: 14px;
      text-decoration: none;
      color: #000;
      line-height: 2em;
      display: block;
      padding: 0 10px;
      outline: none;
    }

    .tab a:hover {
      text-decoration: none;
    }

    .tab:hover {
      background-color: #CAE4FF;
    }

    .tab.active {
      background: #fff;
      box-shadow: 0px 0px 5px 0px #000;
      padding-top: 6px;
      position: relative;
      top: 1px;
      border: 3px solid #F00;
    }

    .tab a.active {
      font-weight: bold;
    }

    .tab-container .panel-container {
      background: #fff;
      border: solid #666 1px;
      padding: 10px;
      -moz-border-radius: 0 4px 4px 4px;
      -webkit-border-radius: 0 4px 4px 4px
    }

    .panel-container {
      margin-bottom: 10px;
      height: 530px;
    }
  </style>
  <script type="text/javascript">
    $(document).ready(function() {
      $('#tab-container').easytabs();
    });
  </script>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ////////////////////////
  $idletime = 900;
  if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
      header("Location: logout.php");
    }
  }
  $_SESSION['timeout'] = time();
  ///////////////////
  ?>

</head>

<body>
  <div id="tab-container" class='tab-container'>
    <ul class='etabs'>
      <?php
      require __DIR__ . '/sections/manage_tabs.php';

      // Define the tabline function if not already defined
      if (!function_exists('tabline')) {
        function tabline($id, $label) {
          echo "<li class='tab'><a href='{$id}'>{$label}</a></li>";
        }
      }

      tabline('#med', 'MEDICAMENTS');
      // tabline('#sugg', 'MEDI SUGGESTION');
      tabline('#conso', 'CONSUMABLES');
      tabline('#act', 'ACTS MEDICAL ');
      // tabline('#prod', '(KWIVUZA to HC) PRODUCTS ');
      if ($_SESSION['post'] == 'admin' && $_SESSION['post'] != 'pharmacist') {
        tabline('#reset', 'RESET Products TABLES ');
        tabline('#reset_conso', 'RESET Consommable TABLES ');
      }
      // tarifxy-suggest
      ?>
    </ul>
    <div class='panel-container'>
      <?php
      // Define the tab_iframe_full_size function if not already defined
      if (!function_exists('tab_iframe_full_size')) {
        function tab_iframe_full_size($id, $src) {
          echo "<div id='{$id}'><iframe src='{$src}' style='width:100%;height:100%;border:none;'></iframe></div>";
        }
      }
      tab_iframe_full_size('med', 'tarifxy.php');
      // tab_iframe_full_size('sugg', 'tarifxy-suggest.php');
      tab_iframe_full_size('conso', 'tarif-consox.php');
      tab_iframe_full_size('act', 'tarif-actsx.php');
      // tab_iframe_full_size('prod', 'corrections/products.php');
      tab_iframe_full_size('reset', 'corrections/reset_tables.php');
      tab_iframe_full_size('reset_conso', 'corrections/reset_tables_conso.php');
      ?>
    </div>
  </div>
</body>

</html>