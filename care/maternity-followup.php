<!DOCTYPE html>
<html lang="en">
<?php
/**
 * maternity-followup.php — Follow-up, on the HEARTS shell (the Follow-up tab of the maternity worklist: women expected to deliver (ANC register EDDs) and
 * postnatal checks due (CPoN 1–4 against the delivery date). Sits beside Today's queue (worklist.php?service=5).).
 * Reference app localhost/maternity merged 6 Oct 2026; split into one page per job the same day
 * (Festus). Shared markup: sections/matdash-body.php · css/mat-dash.css · js/mat-logic.js (reference
 * engine, unchanged) · js/mat-api.js (Medisoft data layer) · js/mat-dash.js (reference app.js, patched).
 * Plan: claude/maternity-dashboard-merge-plan.md · claude/maternity-pages-split-2026-10-06.md.
 */
error_reporting(1 | 0);
session_start();
if (empty($_SESSION['valid_user'])) { header("Location: ../login.php"); exit; }
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) { header("Location: ../logout.php"); }
$_SESSION['timeout'] = time();

$service = 5;
$date    = date('Y-m-d');
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
$hz_maternity = true;
$hz_wl = ['title' => 'Maternity worklist'];
$hz_mat_view = 'followup';
$hz_wl_link = 'worklist.php?service=5';
$hz_module = 'Maternity Module';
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
    <link rel="stylesheet" href="css/mat-dash.css?v=4">
    <title>Follow-up</title>
    <script>const base_url = "<?= BASE_URL ?>"; window.MAT_VIEW = "followup";</script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content">
                <?php $hz_wl_tab = (($_GET['tab'] ?? '') === 'pnc') ? 'pnc' : 'expected'; include __DIR__ . '/sections/worklist-tabs.php'; ?>
                <?php include __DIR__ . '/sections/matdash-body.php'; ?>
            </div>
        </div>
    </div>
<script src="vendor/jspdf.umd.min.js"></script>
<script src="vendor/jspdf.plugin.autotable.min.js"></script>
<script src="js/mat-logic.js?v=1"></script>
<script src="js/mat-api.js?v=3"></script>
<script src="js/mat-dash.js?v=6"></script>
</body>
</html>
