<!DOCTYPE html>
<html lang="en">
<?php
/**
 * anc-dashboard.php — ANC dashboard, on the HEARTS shell: KPIs (active pregnancies, high risk, compliance, deliveries ≤ 30 days, ANC1 this month), expected deliveries, risk stratification, required labs, registrations & completeness, follow-up status — read over
 * Medisoft's own tables (care/api/anc_dashboard.php); the follow-up log (care/api/anc_followup.php) is the only write.
 * Reference app localhost/anc merged 6 Oct 2026 (the worklist was merged on 13 Sep: worklist.php?service=2), one page
 * per job like the maternity dashboard. Shared markup: sections/ancdash-body.php · css/anc-dash.css · js/anc-logic.js
 * (reference engine, unchanged) · js/anc-api.js (Medisoft data layer) · js/anc-dash.js (reference app.js, patched).
 * Status: claude/anc-dashboard-merge-status.md.
 */
error_reporting(1 | 0);
session_start();
if (empty($_SESSION['valid_user'])) { header("Location: ../login.php"); exit; }
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) { header("Location: ../logout.php"); }
$_SESSION['timeout'] = time();

$service = 2;
$date    = date('Y-m-d');
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
$hz_anc = true;
$hz_wl = ['title' => 'ANC worklist'];
$hz_anc_view = 'dash';
$hz_wl_link = 'worklist.php?service=2';
$hz_module = 'CPN · Antenatal care';
$hz_nav_title = 'Dashboard';
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/hearts.css?v=107">
    <link rel="stylesheet" href="css/anc-dash.css?v=2">
    <title>ANC dashboard</title>
    <script>const base_url = "<?= BASE_URL ?>"; window.ANC_VIEW = "dash"; window.HZ_USER = <?= json_encode((string) ($_SESSION['name'] ?? '')) ?>;</script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content">
                <?php include __DIR__ . '/sections/ancdash-body.php'; ?>
            </div>
        </div>
    </div>
<script src="vendor/jspdf.umd.min.js"></script>
<script src="vendor/jspdf.plugin.autotable.min.js"></script>
<script src="js/anc-logic.js?v=1"></script>
<script src="js/anc-api.js?v=3"></script>
<script src="js/anc-dash.js?v=9"></script>
</body>
</html>
