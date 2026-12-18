<?php require_once __DIR__ . '/../config/vendor_assets.php'; ?><?php
/**
 * care/physio.php - Physiotherapy module pages (18 Dec 2026), one page per sidebar link under the worklist:
 *   ?tab=dashboard     Dashboard: visits, patients, pain, function, treatments, diagnoses, appointments
 *   ?tab=calendar      Calendar: the month's appointments (Next RDV of the Physio exam), by status
 *   ?tab=followup      Follow-up: missed appointments + those due in the next 7 days
 *   ?tab=appointments  Appointment report: every appointment of a period, attended / missed / upcoming
 *   ?tab=daily         Daily activity report: the patients seen on a day and what was recorded
 *   ?tab=settings      Settings: treatment options, session defaults, missed-RDV rule, working days
 * Data: app/api/physio/reports.php (read only) and app/api/physio/settings.php. Same shell as the worklist.
 */
error_reporting(E_ALL);
session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../login.php'); exit; }
$service = isset($_GET['service']) ? (int) $_GET['service'] : 15;
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';
if (!function_exists('hz_is_physio_service') || !hz_is_physio_service($service)) { header('Location: worklist.php?service=' . (int) $service); exit; }
require_once __DIR__ . '/../config/user_module_access.php';
if (!ms_user_can_access_service($service)) ms_require_module_access('service:' . $service);
$tabs = ['dashboard' => 'Dashboard', 'calendar' => 'Calendar', 'followup' => 'Follow-up', 'appointments' => 'Appointment report', 'daily' => 'Daily activity report', 'settings' => 'Settings'];
$tab = isset($_GET['tab'], $tabs[$_GET['tab']]) ? $_GET['tab'] : 'dashboard';
$hz_adult = true;
$hz_svc_pretty = 'Physiotherapy';
$hz_wl = ['title' => 'Physiotherapy worklist'];
$hz_module = 'Physiotherapy Module';
$hz_nav_title = $tabs[$tab];
$date = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/hearts.css?v=128">
    <link rel="stylesheet" href="css/physio-pages.css?v=10">
    <title>Physiotherapy &middot; <?= htmlspecialchars($tabs[$tab]) ?></title>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>
<body class="hz-body">
<div class="hz-app">
    <?php require __DIR__ . '/sections/sidebar.php'; ?>
    <div class="hz-main">
        <?php require __DIR__ . '/sections/navbar.php'; ?>
        <div class="hz-content">
            <header class="hz-wl-head">
                <div>
                    <h1 class="hz-wl-h1"><?= htmlspecialchars($tabs[$tab]) ?></h1>
                    <div class="hz-wl-sub" id="phSub">Physiotherapy</div>
                </div>
                <div class="hz-wl-tools" id="phTools"></div>
            </header>
            <div id="phBody"><div class="hz-wl-panel"><div class="hz-wl-msg">Loading&hellip;</div></div></div>
        </div>
    </div>
</div>
<script>window.PH = { tab: <?= json_encode($tab) ?>, service: <?= (int) $service ?>, today: <?= json_encode($date) ?> };</script>
<script src="js/physio-pages.js?v=6"></script>
</body>
</html>
