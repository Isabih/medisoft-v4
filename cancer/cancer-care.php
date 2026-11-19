<!DOCTYPE html>
<html lang="en">
<?php
/**
 * Cancer Screening care page (Breast + Cervical).
 * URL: cancer-care.php?service=&client_id=&date=
 * Consultation billing reuses manage_consult / order_consults.
 */
session_start();
if (!$_SESSION['valid_user']) {
    header('Location: ../login.php');
    exit;
}
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
    header('Location: ../logout.php');
    exit;
}
$_SESSION['timeout'] = time();

$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
error_reporting(1 | 0);
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once __DIR__ . '/../app/api/get_one_client_info.php';
require_once __DIR__ . '/../care/api/hz_clinical.php';
require_once __DIR__ . '/../app/models/cancer/CancerService.php';

$client = getClientInfo($code);
$currentFile = basename($_SERVER['PHP_SELF']);
function redirectIfNotSame($target, $currentFile)
{
    $targetFile = basename(parse_url($target, PHP_URL_PATH));
    if ($currentFile !== $targetFile) {
        header("Location: $target");
        exit;
    }
}

if (!hz_is_cancer_service($service, $dbh)) {
    $hz_q = $code !== '' ? "&client_id=$code&date=$date" : '';
    redirectIfNotSame("../opd/opd-adult.php?service=$service$hz_q", $currentFile);
}

$service_name = htmlspecialchars($client['service'] ?? 'CANCER SCREENING');
$hz_shell = '../care/';
$hz_adult = true;
$hz_module = 'Cancer Screening';
$hz_wl = ['title' => 'Cancer Screening worklist'];
$hz_svc_label = 'Cancer Screening';
$hz_rules_label = '';
$hz_years = hz_age_years($client['age'] ?? '', $date);
if ($hz_years !== null) {
    $hz_rules_label = $hz_years >= HZ_IITT_ADULT_MIN_YEARS ? 'Adult limits, 12 and over'
        : ($hz_years >= HZ_IITT_CHILD_MIN_YEARS ? 'Child limits, 5 to 11' : 'Under 5');
}
$date_opd = $date;
$hz_queued = [];
try {
    if ($code !== '') {
        $hz_qs = $dbh->prepare("SELECT c.service_id, s.service FROM clientts c LEFT JOIN services s ON s.id = c.service_id
            WHERE c.client_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0) ORDER BY c.`time` ASC");
        $hz_qs->execute([(int) $code, $date]);
        while ($hz_r = $hz_qs->fetch(PDO::FETCH_ASSOC)) {
            $hz_queued[(int) $hz_r['service_id']] = (string) $hz_r['service'];
        }
    }
} catch (Throwable $e) { /* ignore */ }
$hz_in_queue = isset($hz_queued[$service]);

/* Ensure schema present when an admin/localhost opens the page (best-effort). */
try {
    require_once __DIR__ . '/../app/models/care/ModuleMigrationModel.php';
    $hz_cm = new ModuleMigrationModel($dbh, 'cancer');
    if ($hz_cm->pending()) {
        require_once __DIR__ . '/../app/models/cancer/CancerAccess.php';
        if (CancerAccess::canMigrate()) {
            $hz_cm->up((string) ($_SESSION['name'] ?? 'cancer-care'));
        }
    }
} catch (Throwable $e) { /* forms still load; API will report missing tables */ }
?>
<head>



    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="../opd/css/style.css">
    <link rel="stylesheet" href="../css/consultation.css">
    <link rel="stylesheet" href="../care/css/hearts.css?v=135">
    <link rel="stylesheet" href="css/cancer.css?v=lab-us-split">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>Cancer Screening — Medisoft</title>
    <script>const base_url = "<?= BASE_URL ?>";</script>



</head>
<body class="hz-body">
<div class="hz-app">
    <?php require_once __DIR__ . '/../care/sections/sidebar.php'; ?>
    <div class="hz-main">
        <?php require_once __DIR__ . '/../care/sections/navbar.php'; ?>
        <div class="hz-content">
            <div class="hz-patient">
                <?php require_once __DIR__ . '/../opd/sections/patient.php'; ?>
                <?php require __DIR__ . '/../care/sections/transfer-banner.php'; ?>
            </div>

            <?php if (empty($code)): ?>
            <div class="hz-patient-alert"><strong>No patient selected.</strong>
                Open a patient from the <a href="../care/worklist.php?service=<?= (int) $service ?>"><?= htmlspecialchars($hz_wl['title']) ?></a>.</div>
            <?php endif; ?>

            <div class="hz-actions mb-3">
                <span class="hz-service">
                    <span class="hz-avatar hz-avatar-sm"><?= isset($hz_ini) ? htmlspecialchars($hz_ini) : '' ?></span>
                    <span class="hz-service-name"><?= isset($hz_name) ? $hz_name : '' ?></span>
                    <span class="hz-service-sep">&middot;</span>
                    Cancer Screening<?= $hz_in_queue ? '' : ' <small class="text-muted">(not in queue today)</small>' ?>
                </span>
                <a href="../care/worklist.php?service=<?= (int) $service ?>&date=<?= htmlspecialchars($date) ?>" class="hz-btn"><i class="fas fa-list"></i> Worklist</a>
                <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= urlencode($code) ?>&date=<?= urlencode($date) ?>&service=<?= (int) $service ?>" target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
                <form action="../app/views/complete_token.php" method="post" class="d-inline">
                    <input type="hidden" name="client_id" value="<?= htmlspecialchars($code) ?>">
                    <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">
                    <input type="hidden" name="service" value="<?= (int) $service ?>">
                    <button type="submit" name="completed" class="btn btn-warning btn-sm">Complete</button>
                </form>
            </div>

            <?php require __DIR__ . '/../care/sections/orientation-modal.php'; ?>

            <ul class="nav nav-tabs hz-cancer-tabs" id="cancerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-consult" type="button" role="tab">Consultation</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-cervical" type="button" role="tab">Cervical</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-breast" type="button" role="tab">Breast CBE</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-lab" type="button" role="tab">Lab</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-us" type="button" role="tab">Ultrasound</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-disp" type="button" role="tab">Disposition</button>
                </li>
            </ul>

            <div class="tab-content pt-3" id="cancerTabContent">
                <div class="tab-pane fade show active" id="tab-consult" role="tabpanel">
                    <div class="hz-cancer-pane">
                        <h3>Consultation billing</h3>
                        <p class="hz-cancer-note">Shared consultation acts (manage_consult → order_consults). Seed screening consult acts if missing at the facility.</p>
                        <?php if ($code !== ''): ?>
                            <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                        <?php else: ?>
                            <p class="text-muted">Select a patient to bill a consultation.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-cervical" role="tabpanel">
                    <?php require __DIR__ . '/sections/cervical-form.php'; ?>
                </div>
                <div class="tab-pane fade" id="tab-breast" role="tabpanel">
                    <?php require __DIR__ . '/sections/breast-form.php'; ?>
                </div>
                <div class="tab-pane fade" id="tab-lab" role="tabpanel">
                    <?php require __DIR__ . '/sections/hpv-lab-form.php'; ?>
                </div>
                <div class="tab-pane fade" id="tab-us" role="tabpanel">
                    <?php require __DIR__ . '/sections/ultrasound-form.php'; ?>
                </div>
                <div class="tab-pane fade" id="tab-disp" role="tabpanel">
                    <?php require __DIR__ . '/sections/disposition-form.php'; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
window.CANCER = {
    patientId: <?= (int) ($code ?: 0) ?>,
    date: <?= json_encode($date) ?>,
    service: <?= (int) $service ?>,
    apiBase: '../app/api/cancer/'
};
</script>
<script src="js/cancer-care.js?v=1"></script>




<?php if ($code !== ''): ?>
<script>
window.HZ_CARE = <?= json_encode([
    'profile'     => 'adult',
    'vitalsOnly'  => true,
    'clientId'    => (int) $code,
    'service'     => (int) $service,
    'serviceName' => 'Cancer Screening',
    'date'        => $date,
    'insurance'   => $insu ?? '',
    'ageYears'    => $hz_years,
    'ageMonths'   => isset($years, $mons)
        ? (int) $years * 12 + (int) $mons : null,
    'ageDays'     => isset($diff) && $diff instanceof DateInterval
        ? (int) $diff->days : null,
    'patientName' => $hz_name ?? '',
    'autoOpen'    => false,
    'api'         => '../care/api/',
    'worklist'    => '../care/worklist.php',
], JSON_HEX_TAG | JSON_HEX_AMP |
   JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="../care/js/care-rules.js?v=3"></script>
<script src="../care/js/care-profiles.js?v=7"></script>
<script src="../care/js/care-modal.js?v=50a7d7e0d9c4"></script>
<?php endif; ?>

<script src="../app/views/js/manage_orders.js?v=b266a4f04f6e"></script>



</body>
</html>
