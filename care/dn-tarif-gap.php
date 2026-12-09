<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<?php
/**
 * Dental tariff gap (PLANS/08-dental §2.2, §6 phase 1, decision D1). READ ONLY.
 * Lists which of eBuzima's 56 Dentistry procedures exist in this site's act catalogue (acts) and
 * which are missing, so management can price the missing ones from the national tariff. The page
 * never writes a price, never creates an act: pricing stays in the host tariff screens.
 * Data: api/dn_tarif_gap.php (JSON, ?format=csv for the export).
 */
error_reporting(1 | 0);
session_start();
if (empty($_SESSION['valid_user'])) { header("Location: ../login.php"); exit; }
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) { header("Location: ../logout.php"); exit; }
$_SESSION['timeout'] = time();

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';

$service  = isset($_GET['service']) ? (int) $_GET['service'] : HZ_DENTAL_SERVICES[0];
if (!hz_is_dental_service($service)) $service = HZ_DENTAL_SERVICES[0];
$hz_adult = true;
$hz_svc_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
    $hz_svc_name = (string) $hz_sn->fetchColumn();
} catch (Throwable $e) { /* generic label below */ }
$hz_svc_pretty = $hz_svc_name !== '' ? ucwords(strtolower($hz_svc_name)) : 'Dentistry';
$hz_wl = ['title' => $hz_svc_pretty . ' worklist'];
$hz_module = 'OPD Module';
$hz_nav_title = 'Dental tariff gap';
$hz_facility = '';
try {
    $hz_fa = $dbh->query("SELECT hc, district FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($hz_fa) $hz_facility = trim((string) $hz_fa['hc']) . (!empty($hz_fa['district']) ? ', ' . trim((string) $hz_fa['district']) : '');
} catch (Throwable $e) { /* print header omits the facility */ }
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/hearts.css?v=122">
    <link rel="stylesheet" href="css/dental.css?v=1">
    <title>Dental tariff gap</title>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>
<body class="hz-body">
<div class="hz-app">
    <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
    <div class="hz-main">
        <?php require_once __DIR__ . '/sections/navbar.php'; ?>
        <div class="hz-content hz-rp">
            <header class="hz-rp-head">
                <h1 class="hz-rp-h1">Dental tariff gap</h1>
                <div class="hz-rp-head-a">
                    <span class="hz-rp-fac"><i class="fas fa-hospital-alt"></i> <?= htmlspecialchars($hz_facility !== '' ? $hz_facility : 'Medisoft') ?></span>
                    <a class="hz-btn" id="hzTgCsv" href="api/dn_tarif_gap.php?format=csv" aria-disabled="true" hidden><i class="fas fa-download"></i> CSV</a>
                    <button type="button" class="hz-btn" id="hzTgPrint" disabled><i class="fas fa-print"></i> Print</button>
                </div>
            </header>
            <div class="hz-rp-print-head" aria-hidden="true">
                <div class="hz-rp-ph-fac"><?= htmlspecialchars($hz_facility !== '' ? $hz_facility : 'Medisoft') ?></div>
                <div class="hz-rp-ph-t">Dental tariff gap: eBuzima Dentistry procedures vs this site's acts</div>
                <div class="hz-rp-ph-m">Printed <?= date('j M Y H:i') ?> · read only · no prices are proposed by Medisoft</div>
            </div>
            <p class="hz-rp-note">
                eBuzima lists <b>56</b> Dentistry procedures. An act that is not in this site's act catalogue cannot be ordered,
                billed or given a tooth. Names are compared after ignoring case, accents, punctuation and eBuzima's known
                misspellings (Flouride, decidous, caping, Curretage, arginate); nothing is matched loosely. <b>Missing acts are not
                priced here:</b> management prices them from the national tariff in the tariff screens (decision D1).
            </p>
            <div class="hz-wl-panel hz-rp-block">
                <div class="hz-wl-listhead">
                    <div class="hz-rp-kpis" id="hzTgKpis"></div>
                    <span class="hz-rp-cap" id="hzTgCap"></span>
                </div>
                <div id="hzTgBody"><div class="hz-rp-state is-busy" role="status"><i class="fas fa-circle-notch fa-spin"></i><b>Comparing the catalogues…</b></div></div>
            </div>
        </div>
    </div>
</div>
<script src="js/dn-tarif-gap.js?v=1"></script>
</body>
</html>
