  <?php
  include(__DIR__ . '/link.php');

  ?>
  <html>

  <head>
    <title>EasyTabs Demo</title>
    <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
    <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
    <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
    <link rel="stylesheet" href="css/medisoft.css">
    <?php
    session_start();
    if (!$_SESSION['name']) {
      header("Location: login.php");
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
        include(__DIR__ . '/sections/manage_tabs.php');
        tabline('#form', 'FORM');
        tabline('#pcmirecto', 'PCMI RECTO');
        tabline('#pcmiverso', 'PCMI VERSO');
        tabline('#pcmifull', 'PCMI FULL');
        tabline('#red', 'PCMI RED');
        tabline('#yellow', 'PCMI YELLOW');
        tabline('#opdrecto', 'OPD RECTO');
        tabline('#opdverso', 'OPD VERSO');
        tabline('#opdfull', 'OPD FULL');
        tabline('#otherrecto', 'OTHER RECTO');
        tabline('#otherverso', 'OTHER VERSO');
        ?>
      </ul>
      <div class='panel-container'>
        <?php
        register_iframe('form', 'register-pdf/form.php');
        register_iframe('pcmirecto', 'register-pdf/recto.php');
        register_iframe('pcmiverso', 'register-pdf/verso.php');
        register_iframe('pcmifull', 'reportz/pcmi_full.php');
        register_iframe('red', 'register-pdf/red-pdf.php');
        register_iframe('yellow', 'register-pdf/yellow-pdf.php');
        register_iframe('opdrecto', 'register-pdf/opd-recto.php');
        register_iframe('opdverso', 'register-pdf/opd-verso.php');
        register_iframe('opdfull', 'reportz/opd_full.php');
        register_iframe('otherrecto', 'register-pdf/other-recto.php');
        register_iframe('otherverso', 'register-pdf/other-verso.php');
        ?>
      </div>
    </div>
  </body>

  </html>