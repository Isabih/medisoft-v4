<?php
include(__DIR__ . '/link.php');

session_start();
if (!isset($_SESSION['name']) || !$_SESSION['name']) {
    header("Location: login.php");
    exit;
}

// Session timeout
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();
$name = $_SESSION['name'];
?>

<html>
<head>
    <title>EasyTabs Demo</title>

 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-hashchange/v1.3/jquery.ba-hashchange.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.easytabs/3.2.0/jquery.easytabs.min.js"></script>

    <style>
        .etabs { margin: 0; padding: 0; }

        .tab {
            display: inline-block;
            zoom: 1;
            background: #eee;
            border: solid 1px #06F;
            color: #000;
            border-bottom: none;
            border-radius: 4px 4px 0 0;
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

        .tab:hover { background-color: #CAE4FF; }

        .tab.active {
            background: #fff;
            box-shadow: 0px 0px 5px 0px #000;
            padding-top: 6px;
            position: relative;
            top: 1px;
            border: 3px solid #F00;
        }

        .tab-container .panel-container {
            background: #fff;
            border: solid #666 1px;
            padding: 10px;
            border-radius: 0 4px 4px 4px;
        }

        .panel-container {
            margin-bottom: 10px;
            height: 85vh;
        }

        /* ✅ KEY FIX: hide all panels by default */
        .panel-container > div {
            display: none;
            height: 100%;
        }

        /* ✅ EasyTabs will add .active to the current panel */
        .panel-container > div.active {
            display: block;
        }

        /* Optional: make iframe fill the panel nicely */
        .panel-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }
    </style>

    <script type="text/javascript">
        $(function () {
            $('#tab-container').easytabs({
                tabActiveClass: 'active',
                panelActiveClass: 'active',
                animate: false,
                updateHash: false
            });
        });
    </script>
</head>

<body>
<div id="tab-container" class="tab-container">
    <ul class="etabs">
        <?php
        include(__DIR__ . '/sections/manage_tabs.php');
        tabline('#reports', 'Reports');
        tabline('#finder', 'Invoice finder');
        tabline('#souches', 'Souches');
        tabline('#analysis', 'Analysis');
        tabline('#Debts', 'Debts');
        tabline('#Users', 'Users');
        tabline('#Deleted', 'Deleted');
        tabline('#Received', 'Received Clients');
        ?>
    </ul>

    <div class="panel-container">
        <?php
        tab_iframe_full_size('reports', 'globalx.php');
        tab_iframe_full_size('finder', 'cashedx.php');
        tab_iframe_full_size('souches', 'mustpayx.php');
        tab_iframe_full_size('analysis', 'analysis1x.php');
        tab_iframe_full_size('Debts', 'debt2x.php');
        tab_iframe_full_size('Users', 'usersx.php');
        tab_iframe_full_size('Deleted', 'deletedx.php');
        tab_iframe_full_size('Received', 'reclientx.php');
        ?>
    </div>
</div>
</body>
</html>