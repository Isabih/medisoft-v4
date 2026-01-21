<?php
// --- Configuration ---
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
error_reporting(E_ERROR | E_PARSE);
session_start();

// --- Session Timeout Handling ---
$idletime = 900; // 15 minutes
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();

// --- Handle POST Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service'])) {
    $service = intval($_POST['service']);
    $p1 = $_POST['p1'] ?? '';
    $p2 = $_POST['p2'] ?? '';

    // Optional: Pass dates to the report file using session or global variables
    $_SESSION['report_p1'] = $p1;
    $_SESSION['report_p2'] = $p2;

    switch ($service) {
        case 1: include(__DIR__ . '/pcmi_report.php'); exit;
        case 2: include(__DIR__ . '/pcmi_red_report.php'); exit;
        case 3: include(__DIR__ . '/pcmi_yellow_report.php'); exit;
        case 4: include(__DIR__ . '/opd_report.php'); exit;
        case 10: include(__DIR__ . '/ncds_report.php'); exit;
        default: break;
    }
}
?>

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8" />
    <title>Report Generator</title>
    <link rel="stylesheet" href="css/medisoft.css">
</head>
<body>
    <form action="global_reports.php" method="POST" target="_blank">
        <center>
            <table class="table_select" style="margin-top: 20px;">
                <tr>
                    <td>
                        <label>Select Service:</label><br />
                        <select name="service" required style="width: 100%;">
                            <option value="">-- Select Service --</option>
                            <option value="1">PCME REPORT</option>
                            <option value="2">PCME-RED REPORT</option>
                            <option value="3">PCME-YELLOW REPORT</option>
                            <option value="4">OPD ADULTS REPORT</option>
                                <option value="5">MATERNITY REPORT</option>
                        <option value="6">ARV REPORT</option>
                        <option value="8">SURGERY REPORT</option>
                        <option value="9">DENTISTRY REPORT</option>
                            
                            <option value="10">NCDS REPORT</option>
                            <option value="11">MENTAL HEALTH REPORT</option>
                        <option value="12">BABYL REPORT</option>
                        <option value="13">EMERGENCY REPORT</option>
                        <option value="14">ECHOGRAPHY REPORT</option>
                        <option value="15">PHYSIOTHERAPY REPORT</option>
                        
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>
                        <label>From Date:</label><br />
                        <input type="date" name="p1" value="<?php echo date('Y-m-d')?>" required />
                    </td>
                </tr>
                <tr>
                    <td>
                        <label>To Date:</label><br />
                        <input type="date" name="p2" value="<?php echo date('Y-m-d')?>" required />
                    </td>
                </tr>
                <tr>
                    <td style="text-align: center; padding-top: 10px;">
                        <button type="submit" class="button"><span>Generate Report</span></button>
                    </td>
                </tr>
            </table>
        </center>
    </form>

    <hr />

    <center>
        <?php include(__DIR__ . '/link.php'); ?>
        <?php if (isset($_POST['p1']) && isset($_POST['p2'])): ?>
            <table>
                <tr>
                    <th colspan="15">From <?= htmlspecialchars($_POST['p1']) ?> To <?= htmlspecialchars($_POST['p2']) ?></th>
                </tr>
                <tr bgcolor="#CCCCCC">
                    <th colspan="15">&nbsp;</th>
                </tr>
            </table>
        <?php endif; ?>
    </center>
</body>
</html>
