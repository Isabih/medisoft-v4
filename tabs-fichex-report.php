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
            tabline('#nurse', 'Nurse Reports');
            tabline('#clients_opd_service', 'Clients\' Services OPD');
            tabline('#clients_service', 'Clients\' Services PCIME');
            // tabline('#update_diag', 'Diagnostics\' Update');
            tabline('#pcme_opd', 'PCME & OPD Display');
            // tabline('#diag_plaint', 'Diagnostics & Plaintes');
            tabline('#hmis', 'HMIS Report');
            tabline('#hospital', 'Hospitalisation Report');
            tabline('#diag', 'Diagnostics\' Report');
            tabline('#lab', 'Lab Reports');
            tabline('#ncds', 'Ncds Reports');
            tabline('#secondD', 'Second Diagnostic');
            ?>

        </ul>
        <div class='panel-container'>
            <?php
            register_iframe('nurse', 'report_consx.php');
            register_iframe('clients_opd_service', 'client_servicesx.php');
            register_iframe('clients_service', 'client_services_pcmi.php');
            // register_iframe('update_diag', 'hmis/diag_display.php');
            register_iframe('pcme_opd', 'global_reports.php');
            // register_iframe('diag_plaint', 'client_services_diag2.php');
            register_iframe('hmis', 'hmis/hmis_period.php');
            register_iframe('hospital', 'hospitalisation_report.php');
            register_iframe('diag', 'hmis/hmis_report.php');
            register_iframe('lab', 'examin/exrep.php');
            register_iframe('ncds', 'client_services_pcmi_nc.php');
            register_iframe('secondD', 'second_diagnostic.php');
            ?>

        </div>
    </div>
</body>

</html>