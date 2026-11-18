<?php include(__DIR__ . '/link.php'); ?>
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
    ////////////////////////
    $idletime = 900;
    if (isset($_SESSION['timeout'])) {
        $session_life = time() - $_SESSION['timeout'];
        if ($session_life > $idletime) {
            header("Location: logout.php");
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
    <div id="tab-container" class='tab-container'>
        <ul class='etabs'>
            <?php
            include(__DIR__ . '/sections/manage_tabs.php');
            tabline('#nurse', 'Nurse Reports', true);
            tabline('#clients_opd_service', 'Clients\' Services OPD', false);
            tabline('#clients_service', 'Clients\' Services PCIME', false);
            // tabline('#update_diag', 'Diagnostics\' Update');
            tabline('#pcme_opd', 'PCME & OPD Display', false);
            // tabline('#diag_plaint', 'Diagnostics & Plaintes');
            tabline('#hmis', 'HMIS Report', false);
            tabline('#hospital', 'Hospitalisation Report', false);
            tabline('#diag', 'Diagnostics\' Report', false);
            tabline('#lab', 'Lab Reports', false);
            tabline('#ncds', 'Ncds Reports', false);
            tabline('#secondD', 'Second Diagnostic', false);
            ?>

        </ul>
        <div class='panel-container'>
            <?php
            register_iframe('nurse', 'report_consx.php', true);
            register_iframe('clients_opd_service', 'client_servicesx.php', false);
            register_iframe('clients_service', 'client_services_pcmi.php', false);
            // register_iframe('update_diag', 'hmis/diag_display.php');
            register_iframe('pcme_opd', 'global_reports.php', false);
            // register_iframe('diag_plaint', 'client_services_diag2.php');
            register_iframe('hmis', 'hmis/hmis_period.php', false);
            register_iframe('hospital', 'hospitalisation_report.php', false);
            register_iframe('diag', 'hmis/hmis_report.php', false);
            register_iframe('lab', 'examin/exrep.php', false);
            register_iframe('ncds', 'client_services_pcmi_nc.php', false);
            register_iframe('secondD', 'second_diagnostic.php', false);
            ?>

        </div>
    </div>
</body>

</html>