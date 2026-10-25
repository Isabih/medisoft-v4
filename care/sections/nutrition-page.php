<?php
/**
 * care/sections/nutrition-page.php — the shared shell of the Nutrition pages (15 Oct 2026).
 *
 *   nut-programme.php   $nut_view = 'programme'  active episodes by arm, due / overdue, referred not enrolled
 *   nut-patient.php     $nut_view = 'patient'    one patient: enrolment, visits, distribution, growth, chart, referral
 *   nut-growth.php      $nut_view = 'growth'     the child growth-monitoring register
 *   nut-reports.php     $nut_view = 'reports'    register, distribution report, FBF, growth, self-test
 *
 * Same frame as the Maternity pages (login guard, idle timeout, HEARTS head, sidebar, top bar). The page body is
 * rendered by js/nut-app.js over api/nutrition/*.php; the page hands it window.NUT.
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

$date = date('Y-m-d');
include __DIR__ . '/../../link.php';
include __DIR__ . '/../../link_base_url.php';
require_once __DIR__ . '/../api/hz_clinical.php';   // hz_nutrition_service_id(): the sidebar links today's queue

$hz_nutrition = true;                           // read by sections/sidebar.php: the nutrition menu
$hz_module    = 'Nutrition';                    // read by sections/navbar.php
$nut_view     = isset($nut_view) ? $nut_view : 'programme';
$hz_nav_title = isset($hz_nav_title) ? $hz_nav_title : 'Programme';
$nut_cfg = [
    'view'      => $nut_view,
    'today'     => $date,
    'patientId' => isset($_GET['patient_id']) ? (int) $_GET['patient_id'] : 0,
    'tab'       => isset($_GET['tab']) ? preg_replace('/[^a-z]/', '', (string) $_GET['tab']) : '',
    'from'      => isset($_GET['from']) ? (int) $_GET['from'] : 0,       // referring service, for "Refer to nutrition"
    'user'      => (string) ($_SESSION['name'] ?? ''),
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/hearts.css?v=122">
    <link rel="stylesheet" href="css/nut.css?v=1">
    <title>Nutrition <?= htmlspecialchars($hz_nav_title) ?></title>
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
                <script>window.NUT = <?= json_encode($nut_cfg) ?>;</script>
                <div id="nutApp" class="nut-app"><div class="nut-empty">Loading&hellip;</div></div>
            </div>
        </div>
    </div>
    <div class="nut-toast" id="nutToast" role="status" aria-live="polite" hidden></div>
    <script src="js/nut-app.js?v=2"></script>
</body>

</html>
