<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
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
// $id=$_GET['id'];
// $insu=$_GET['insu'];
// $date=$_GET['date'];		

if (isset($_POST['service'])) {
    $service = $_POST['service'];
    if ($service == 1) {
        include(__DIR__ . '/pcmi_report.php');
        exit;
    }
    if ($service == 2) {
        include(__DIR__ . '/pcmi_red_report.php');
        exit;
    }
    if ($service == 3) {
        include(__DIR__ . '/pcmi_yellow_report.php');
        exit;
    }
    if ($service == 4) {
        include(__DIR__ . '/opd_report.php');
        exit;
    }
}
?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <link rel="stylesheet" href="css/medisoft.css">

</head>

<body>
    <form action="global_reports.php" method="POST" target="_blank">
        <center>
            <table class="table_select">
                <tr>
                    <td>
                        <select style="width:100%;" name="service">
                            <option value="">Select Service...</option>
                            <option value="1">PCME REPORT</option>
                            <option value="2">PCME-RED REPORT</option>
                            <option value="3">PCME-YELLOW REPORT</option>
                            <option value="4">OPD REPORT</option>
                        </select>
                    </td>

                    <td><button class="button"><span>OK</span></button></td>
                </tr>
            </table>
        </center>
    </form>

    <hr />
    <center>
        <?php
        error_reporting(E_ERROR | E_PARSE);
        include(__DIR__ . '/link.php');
        if (isset($_POST['p1']) && ($_POST['p2'])) {
            $service = $_POST['service'];
            $p1 = $_POST['p1'];
            $p2 = $_POST['p2'];
            echo '<th colspan="15">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
        }
        ?>
        <?php

        ?>
        <tr bgcolor="#CCCCCC">
            <th colspan="15">&nbsp;</th>
        </tr>
    </center>
</body>

</html>