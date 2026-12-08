<?php
require_once __DIR__ . '/../../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select
/**
 * care/sections/maternity-page.php — the shared shell of the three Maternity pages (11 Oct 2026; the thin
 * pages, this shell and api/maternity_register.php were missing on this machine, so the Dashboard / Follow-up /
 * Register & reports links gave 404).
 *
 *   maternity-dashboard.php  $hz_mat_view = 'dash'      KPIs, care cascade, risk mix
 *   maternity-followup.php   $hz_mat_view = 'followup'  expected deliveries · postnatal checks due
 *                                                       (a tab of the Worklist: page strip from worklist-tabs.php)
 *   maternity-reports.php    $hz_mat_view = 'report'    Register · HMIS report · Indicators
 *   (worklist.php?service=5 is the fourth maternity page: today's queue)
 *
 * Each page sets $hz_mat_view and $hz_nav_title, then requires this file. It is worklist.php's shell for the
 * Maternity module — login guard, idle timeout, HEARTS head, sidebar (maternity menu, the active link follows
 * the script name), top bar — around sections/matdash-body.php, which js/mat-dash.js renders over
 * api/maternity_register.php. Only the page's own section is shown (window.MAT_VIEW).
 * Reads: the session. Writes: nothing.
 */
error_reporting(1 | 0);
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
    header("Location: ../logout.php");
}
$_SESSION['timeout'] = time();

$service = 5;                                   // maternity
$date    = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : date('Y-m-d');

include __DIR__ . '/../../link.php';
include __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../api/hz_clinical.php';

$hz_maternity = true;                           // read by sections/sidebar.php: the maternity menu
$hz_module    = 'Maternity Module';             // read by sections/navbar.php
$hz_mat_view  = isset($hz_mat_view) ? $hz_mat_view : 'dash';
$hz_nav_title = isset($hz_nav_title) ? $hz_nav_title : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/hearts.css?v=122">
    <link rel="stylesheet" href="css/mat-dash.css?v=1">

    <title>Maternity <?= htmlspecialchars($hz_nav_title) ?></title>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/navbar.php'; ?>
            <div class="hz-content">
                <script>window.MAT_VIEW = <?= json_encode($hz_mat_view) ?>; window.HZ_USER = <?= json_encode((string) ($_SESSION['name'] ?? '')) ?>;</script>
                <?php if ($hz_mat_view === 'followup') { $hz_wl_tab = 'expected'; include __DIR__ . '/worklist-tabs.php'; } /* Today's queue · Expected deliveries · Postnatal checks */ ?>
                <?php include __DIR__ . '/matdash-body.php'; ?>
            </div>
        </div>
    </div>

    <script src="vendor/jspdf.umd.min.js"></script>
    <script src="vendor/jspdf.plugin.autotable.min.js"></script>
    <script src="js/mat-logic.js?v=1"></script>
    <script src="js/mat-api.js?v=1"></script>
    <script src="js/mat-dash.js?v=1"></script>
</body>

</html>
