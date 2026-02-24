<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include(__DIR__ . '/../link.php');

?>
<html>

<head>
    <title>Kwivuza</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/medisoft.css">
    <style>
    .nav-tabs .nav-link {
        border-radius: 8px 8px 0 0;
        font-weight: 500;
    }

    .nav-tabs .nav-link.active {
        background-color: #198754;
        /* medical green */
        color: #fff;
    }

    .tab-content {
        border-radius: 0 0 10px 10px;
    }
    </style>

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
    <div class="container mt-4">

        <?php
    include(__DIR__ . '/../sections/manage_tabs.php');

    /* ---------- TAB BUTTONS ---------- */
    tabs_start("kwivuzaTabs");

    tab_button("list", "List of Clients", true);
    tab_button("no_diag", "No Diagnostic With Service");

    tabs_end();

    /* ---------- TAB CONTENT ---------- */
    tabs_content_start();

    tab_pane_iframe("list", "showList.php", true);
    tab_pane_iframe("no_diag", "no_diag.php");

    tabs_content_end();
    ?>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>