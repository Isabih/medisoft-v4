<?php
/**
 * care/sections/anc-page.php — the shared shell of the three ANC pages (11 Oct 2026; the thin pages and this
 * file were missing on this machine, so the Dashboard / Appointments / Reports & Register links gave 404).
 *
 *   anc-dashboard.php     $hz_anc_view = 'dash'   KPIs, expected deliveries, risk mix, labs, follow-up status
 *   anc-appointments.php  $hz_anc_view = 'appts'  calendar of next visits (rendezvous), overdue, reschedule
 *   anc-reports.php       $hz_anc_view = 'hmis'   HMIS report · ANC register · other reports
 *   (worklist.php?service=2 is the fourth ANC page: sections/worklist-anc.php, $hz_anc_view = 'worklist')
 *
 * Each page sets $hz_anc_view and $hz_nav_title, then requires this file. It is worklist.php's shell for the
 * CPN module — login guard, idle timeout, HEARTS head, sidebar (CPN menu, the active link follows the script
 * name), top bar — around the same content as the worklist: sections/ancdash-body.php rendered by
 * js/anc-dash.js over api/anc_dashboard.php. Only the page's own section is shown (window.ANC_VIEW).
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

$service = 2;                                   // CPN / antenatal
$date    = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : date('Y-m-d');

include __DIR__ . '/../../link.php';
include __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../api/hz_clinical.php';

$hz_anc      = true;                            // read by sections/sidebar.php: the CPN menu
$hz_module   = 'CPN Module';                    // read by sections/navbar.php
$hz_anc_view = isset($hz_anc_view) ? $hz_anc_view : 'dash';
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/hearts.css?v=122">
    <link rel="stylesheet" href="css/anc-dash.css?v=3">

    <title>ANC <?= htmlspecialchars($hz_nav_title) ?></title>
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
                <script>window.ANC_VIEW = <?= json_encode($hz_anc_view) ?>; window.HZ_USER = <?= json_encode((string) ($_SESSION['name'] ?? '')) ?>;</script>
                <?php include __DIR__ . '/ancdash-body.php'; ?>
            </div>
        </div>
    </div>

    <script src="vendor/jspdf.umd.min.js"></script>
    <script src="vendor/jspdf.plugin.autotable.min.js"></script>
    <script src="js/anc-logic.js?v=1"></script>
    <script src="js/anc-api.js?v=3"></script>
    <script src="js/anc-dash.js?v=22"></script>
    <?php if ($hz_anc_view === 'appts'): ?><script src="js/anc-appt-vaccinations.js?v=1"></script><?php endif; ?>
</body>

</html>
