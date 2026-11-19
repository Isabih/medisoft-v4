<?php
/**
 * care/asrh.php — ASRH (Adolescent Sexual and Reproductive Health), PLANS/10-asrh, 29 Oct 2026.
 *
 * The two MoH paper registers (version of 2019) as one page:
 *   Overview                 this month's totals + today's ASRH queue (patients reception sent to service ASRH)
 *   IEC group sessions       ASRH IEC GROUP REGISTER           → app/api/asrh/iec.php
 *   Individual counselling   ASRH INDIVIDUAL COUNSELLING REG.  → app/api/asrh/counselling.php
 *   Monthly report           totals by sex / age band / school  → app/api/asrh/summary.php (printable)
 *
 * Same frame as the Nutrition pages (login guard, idle timeout, HEARTS head, sidebar, top bar). The body is rendered
 * by js/asrh-app.js; this page hands it window.ASRH. Tables are installed here on first open for an admin or on
 * localhost (shared migration runner, module 'asrh'); anyone else sees a note.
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
include __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/../link2.php';   // Database (PDO); link.php is not needed here
require_once __DIR__ . '/api/hz_clinical.php';
require_once __DIR__ . '/../app/models/care/ModuleMigrationModel.php';
require_once __DIR__ . '/../app/models/asrh/AsrhAccess.php';
require_once __DIR__ . '/../app/models/asrh/AsrhModel.php';

$asrh_install = ['installed' => false, 'error' => null, 'log' => []];
$asrh_sid = null;
try {
    $asrh_db = (new Database())->connect();
    $asrh_model = new AsrhModel($asrh_db);
    $asrh_sid = AsrhModel::serviceId($asrh_db);
    if (!$asrh_model->installed() && AsrhAccess::canAdmin()) {
        $mig = new ModuleMigrationModel($asrh_db, 'asrh');
        $r = $mig->ledgerExists() || !$mig->moduleTables() ? $mig->up((string) ($_SESSION['name'] ?? 'asrh page')) : ['ok' => true, 'log' => $mig->adopt((string) ($_SESSION['name'] ?? 'asrh page'))];
        $asrh_install['log'] = $r['log'] ?? [];
        if (empty($r['ok'])) $asrh_install['error'] = implode(' / ', $asrh_install['log']);
    }
    $asrh_install['installed'] = $asrh_model->installed();
} catch (Throwable $e) {
    $asrh_install['error'] = $e->getMessage();
}

$service      = $asrh_sid ?: AsrhModel::SERVICE_FALLBACK_ID;
$hz_asrh      = true;          // read by sections/sidebar.php: the ASRH menu
$hz_module    = 'ASRH';        // read by sections/navbar.php
$hz_nav_title = 'Adolescent sexual & reproductive health';
$asrh_cfg = [
    'today'     => $date,
    'month'     => date('Y-m'),
    'tab'       => isset($_GET['tab']) ? preg_replace('/[^a-z]/', '', (string) $_GET['tab']) : 'overview',
    'serviceId' => $asrh_sid,
    'canWrite'  => AsrhAccess::canWrite(),
    'installed' => $asrh_install['installed'],
    'installError' => $asrh_install['error'],
    'user'      => (string) ($_SESSION['name'] ?? ''),
    'facility'  => '',
];
try {
    $f = $asrh_db->query("SELECT hc, district FROM address LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($f) $asrh_cfg['facility'] = trim((string) ($f['hc'] ?? ''));
} catch (Throwable $e) { /* facility name only decorates the printed report */ }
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
    <link rel="stylesheet" href="css/asrh.css?v=2">
    <title>ASRH &middot; Medisoft</title>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content">
                <script>window.ASRH = <?= json_encode($asrh_cfg, JSON_UNESCAPED_UNICODE) ?>;</script>
                <div id="asrhApp" class="asrh-app"><div class="asrh-empty">Loading&hellip;</div></div>
            </div>
        </div>
    </div>
    <div class="asrh-toast" id="asrhToast" role="status" aria-live="polite" hidden></div>
    <script src="js/asrh-app.js?v=2"></script>
</body>

</html>
