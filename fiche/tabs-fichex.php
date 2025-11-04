<?php include(__DIR__ . '/../link.php'); ?>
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
   ////////////////////////
   $idletime = 900;
   if (isset($_SESSION['timeout'])) {
      $session_life = time() - $_SESSION['timeout'];
      if ($session_life > $idletime) {
         header("Location: ../logout.php");
      }
   }
   $_SESSION['timeout'] = time();
   /////////////////////
   $name = $_SESSION['name'];
   ?>
   <script type="text/javascript">
      $(document).ready(function() {
         $('#tab-container').easytabs();
      });
   </script>

</head>

<body>
   <?php
   include(__DIR__ . '/../sections/html_functions.php');
   ?>
   <div id="tab-container" class='tab-container'>
      <ul class='etabs'>
         <?php
         tab_line('#lab', 'MUSA Form Finder');
         tab_line('#med', 'MUSA Souches');
         tab_line('#med1', 'RAMA Souches');
         tab_line('#med2', 'MMI Souches');
         tab_line('#conso', 'Printed MUSA Forms');
         tab_line('#rssb', 'RSSB DATA');
         ?>
      </ul>
      <div class='panel-container'>
         <?php
         tab_iframe("lab", "../musa_formx.php");
         tab_iframe("med", "formsx.php");
         tab_iframe("med1", "rssb_clients.php");
         tab_iframe("med2", "mmi_clients.php");
         tab_iframe("conso", "../fiche_printedx.php");
         tab_iframe("rssb", "./rssb_test_night.php");
         ?>
      </div>
   </div>
</body>

</html>