<!DOCTYPE html>
<html lang="en">
<?php
/**
 * PROMOTED 6 Oct 2026 from maternity-hearts.php (the staging page tested 25-28 Sep:
 * HEARTS shell + the redesigned labour-guide *-hearts sections, the WHO Labour Care Guide,
 * and the MVC endpoints under app/api/maternity). Previous page kept as
 * maternity/_backups/maternity.php.2026-10-06.bak; maternity-hearts.php now redirects here.
 *
 * Maternity (labour & delivery) consultation page, on the HEARTS360 shell (13 Sep 2026).
 *
 * UI only, built to the same pattern as cpn/cpn.php and opd/opd-adult.php. The host
 * consultation half (manage_consult.php: vitals, complaints, consultation act, exams,
 * diagnosis, medicines, consumables, acts, hospitalisation, referral) is driven by
 * ../care/js/care-modal.js with the new profile 'maternity'. Every id, name, endpoint
 * and handler the previous page used is kept.
 *
 * The eleven purpose-built labour-guide forms (../labour-guide/*) are folded in
 * UNCHANGED as the assessment step's sub-pills -- the same slot the adult page uses
 * for Screening and CPN uses for the ANC record. Their internals, their autosave and
 * their API are left exactly as they were: those are the §2 items still to be settled
 * (see project doc maternity-start-here.md), not this pass.
 *
 * Deliberately NOT done here: no maternity danger thresholds are invented (pregnancy
 * blood pressure, haemorrhage, eclampsia, fetal distress remain an open clinical
 * question), so the care modal shows vitals without grading blood pressure.
 *
 * Staging filename (maternity-hearts.php). Promote to maternity.php only on Festus's word.
 */
error_reporting(1 | 0);
session_start();

$client_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
$_SESSION['last_client_id'] = $client_id;

if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: ../logout.php");
    }
}
$_SESSION['timeout'] = time();
/////////////////////
$date    = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$code    = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
// 6 Oct: this IS the maternity page, so with no (or a zero) ?service= in the URL it still
// belongs to the maternity queue (service 5 = HZ_MATERNITY_SERVICES[0] in care/api/hz_clinical.php).
// Without this, closing the care modal from a bare ?client_id= link went to
// worklist.php?service=0, which renders as the IMCI (PCIME) worklist.
if ($service <= 0) $service = 5;
$hz_service = $service;   // capture the queue service BEFORE the includes: the host
                         // manage_consult.php reassigns $service, so the care modal's
                         // Close-encounter must use this, not $service, to target service 5.

include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // Database class used by the internal-orientation modal
include_once('../app/api/get_one_client_info.php');
require_once __DIR__ . '/../care/api/hz_clinical.php';   // age parsing, same rule as the worklist

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';

/* Which queue(s) this patient was actually in on the date on screen -- so the
   service pill warns from THIS date's clientts rows. Read-only; nothing writes. */
$hz_queued = [];
$hz_svc_url_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
    $hz_svc_url_name = (string) $hz_sn->fetchColumn();
} catch (Throwable $e) { /* the pill falls back to the host label */ }
if (!empty($code)) {
    try {
        $hz_qs = $dbh->prepare("SELECT c.service_id, s.service
                                FROM clientts c LEFT JOIN services s ON s.id = c.service_id
                                WHERE c.client_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
                                ORDER BY c.`time` ASC");
        $hz_qs->execute([(int) $code, $date]);
        while ($hz_r = $hz_qs->fetch(PDO::FETCH_ASSOC)) $hz_queued[(int) $hz_r['service_id']] = (string) $hz_r['service'];
    } catch (Throwable $e) { /* the pill falls back to the host label */ }
}
$hz_in_queue = isset($hz_queued[$service]);

/* Explicit maternity discharge marker (separate from clientts.token_end, which
   "Complete" also sets) -- see app/api/maternity/discharge_update.php. Read-only;
   the marker table may not exist yet on a site that has not run the migration, so
   this degrades to "not discharged" and the lock simply stays off until then. */
$mat_discharged = false;
if (!empty($code)) {
    try {
        $md = $dbh->prepare("SELECT 1 FROM maternity_discharge WHERE client_id = ? AND `date` = ? LIMIT 1");
        $md->execute([(int) $code, $date]);
        $mat_discharged = (bool) $md->fetchColumn();
    } catch (Throwable $e) { $mat_discharged = false; }
}

/* Age as of the visit date, for the care modal. */
$hz_years = hz_age_years($client['age'] ?? '', $date);

$hz_shell     = '../care/';                          // shared shell, styles and read-only APIs
$hz_maternity = true;                                 // read by care/sections/sidebar.php
$hz_module    = 'Maternity Module';
$hz_wl_link   = '../care/worklist.php?service=5';     // shared queue worklist, maternity profile (13 Sep 2026)
$hz_wl        = ['title' => 'Maternity worklist'];
$date_opd     = $date;
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 JS from the CDN (matches opd-adult.php and cpn.php); the local
         ../bootstrap/ bundle is an older version and does not drive the BS5 tabs/modals. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../labour-guide/labour.css">
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="../css/consultation.css">
    <link rel="stylesheet" href="../care/css/hearts.css?v=122">
    <!-- forms friendliness layer (shared with ANC), scoped to .anc-card; segmented
         controls also fire blur so the labour-guide autosave triggers -->
    <link rel="stylesheet" href="../anc/assets/css/anc.css?v=11">
    <link rel="stylesheet" href="../labour-guide/mat-forms.css?v=15">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../transfert/js/referral.js"></script>
    <title>Medisoft Maternity</title>
    <style>
    .mini-feedback { font-size: 12px; }
    .ts-dropdown { background-color: white !important; border: 1px solid #ccc; box-shadow: 0 2px 5px rgba(0,0,0,0.15); z-index: 1050 !important; }
    .input_vitals { width: 55px; padding: 2px; border-radius: 5px; border: 1px solid #92f; }
    .saved-badge { font-size: 0.8rem; pointer-events: none; z-index: 10; }
    </style>
    <script>
        const base_url = "<?= BASE_URL ?>";
        const clientId = <?= json_encode($client_id) ?>;
        const serviceId = <?= json_encode((int) ($service ?? 0)) ?>;
        const date = <?= json_encode($date) ?>;
    </script>
    <script>
    /* The host's secondary-diagnosis list re-renders soft-deleted rows; drop them
       client-side, as pcmi.php, the adult page and cpn.php do. */
    if (window.jQuery) {
        jQuery.ajaxPrefilter(function (options) {
            if (!options.url || options.url.indexOf('order_seconddiagnostic.php') === -1) return;
            if ((options.type || 'GET').toUpperCase() !== 'GET') return;
            options.dataFilter = function (raw) {
                try {
                    var rows = JSON.parse(raw);
                    if (!Array.isArray(rows)) return raw;
                    return JSON.stringify(rows.filter(function (r) { return Number(r.deleted) !== 1; }));
                } catch (e) { return raw; }
            };
        });
    }
    </script>
</head>

<body class="hz-body">
    <!-- Hidden context for the labour-guide autosave/retrieve JS (kept from the old page) -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($code ?? '') ?>">
    <input type="hidden" id="service" value="<?= htmlspecialchars($service ?? '') ?>">
    <input type="hidden" id="record_date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

    <div class="hz-app">
        <?php require_once __DIR__ . '/../care/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/../care/sections/navbar.php'; ?>
            <div class="hz-content">

                <!-- ===== Patient header ===== -->
                <div class="hz-patient">
                    <?php
                    require_once __DIR__ . '/sections/patient-hearts.php';   // HEARTS banner (staging; replaces sections/patient.php on promotion)
                    $date_opd = $date;

                    // Transfer info (internal orientation): shared read-only banner (care/sections/transfer-banner.php)
                    require __DIR__ . '/../care/sections/transfer-banner.php';
                    ?>
                </div>

                <!-- ===== Triage strip: zone / complaints / CHW (no NC/AC on maternity) ===== -->
                <div class="hz-triage">
                    <div class="row">
                        <?php include 'zone.php';
                        if (!empty($client)) {
                            // one shared complaints widget (no CDN, honest save states)
                            require __DIR__ . '/../care/sections/complaints.php';
                        }
                        ?>
                        <div class="col-md-2 py-2 pl-4">
                            <span class="hz-field-label">Transf&eacute;r&eacute;e par CHW</span>
                            Oui
                            <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
                            <script>
                                function updateChwTransfer(checked) {
                                    $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
                                        value: checked ? 1 : 0, client: clientId, service: serviceId, date: date
                                    }, function (response) { console.log("CHW transfer updated:", response); });
                                }
                                function fetchChwTransfer() {
                                    $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
                                        action: 'get', client: clientId, service: serviceId, date: date
                                    }, function (response) {
                                        if (response.status === 'success') { document.getElementById('chwCheckbox').checked = response.chwTransfer; }
                                    });
                                }
                                $(document).ready(function () { fetchChwTransfer(); });
                            </script>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
                    <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
                </div>
                <?php require_once __DIR__ . '/../app/rhie/history_popup.php'; ?>

                <!-- Internal Orientation: shared dialog (care/sections/orientation-modal.php) -->
                <?php require __DIR__ . '/../care/sections/orientation-modal.php'; ?>

                <?php if (empty($code)): ?>
                <div class="hz-patient-alert"><strong>No patient selected.</strong>
                    Open a patient from the <a href="../care/worklist.php?service=5">Maternity worklist</a>.</div>
                <?php endif; ?>

                <!-- ===== Action bar ===== -->
                <div class="hz-actions">
                    <span class="hz-service">
                        <i class="fas fa-user"></i>
                        <?php
                        $hz_pill = $hz_svc_url_name !== '' ? htmlspecialchars($hz_svc_url_name) : $service_name;
                        if (empty($code) || $hz_in_queue || (!$hz_queued && ($client['service_id'] ?? null) == ($_GET['service'] ?? null))) {
                            echo $hz_pill;
                        } elseif ($hz_queued) {
                            $hz_other = implode(', ', array_map('htmlspecialchars', $hz_queued));
                            echo '<small title="This patient\'s queue on ' . htmlspecialchars($date) . ' is ' . $hz_other . ', not ' . $hz_pill . '">Queued in ' . $hz_other . '</small> ' . $hz_pill;
                        } else {
                            echo '<small title="No queue row for this patient on ' . htmlspecialchars($date) . '">Not in a queue on this date</small> ' . $hz_pill;
                        }
                        ?>
                        <span class="hz-since"><i class="far fa-clock"></i> <?php was_here(); ?></span>
                    </span>
                    <button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
                    <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                        target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
                    <a href="sections/labour_care_guide-hearts.php?client_id=<?= $code ?>" class="hz-btn" onclick="return hzOpenLcg(this.href)" title="WHO Labour Care Guide (partogram)"><i class="far fa-file-alt"></i> LCG Partogram</a>
                    <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="far fa-id-card"></i> Fiche du Patient</a>
                    <button type="button" class="hz-btn" data-bs-toggle="modal" data-bs-target="#drsNoteModal"><i class="far fa-sticky-note"></i> Dr's Note</button>
                    <button type="button" class="hz-btn hz-btn-warning" onclick="openInternalOrientation()"><i class="fas fa-random"></i> Internal Orientation</button>

                    <form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
                        <input type="hidden" name="client_id" value="<?= $code ?>">
                        <input type="hidden" name="date" value="<?= $date ?>">
                        <input type="hidden" name="service" value="<?= $service ?>">
                        <button type="submit" name="completed" class="btn btn-warning position-relative m-2"
                            id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>">Complete</button>
                    </form>

                    <script>
                        document.addEventListener("DOMContentLoaded", function () {
                            const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
                            const button = document.getElementById(btnId);
                            const urlParams = new URLSearchParams(window.location.search);
                            if (localStorage.getItem(btnId) === "completed") markButtonCompleted(button);
                            if (urlParams.get("completed") === "0") { markButtonCompleted(button); localStorage.setItem(btnId, "completed"); }
                        });
                        function markButtonCompleted(button) {
                            if (!button) return;
                            button.classList.remove("btn-warning"); button.classList.add("btn-success"); button.textContent = "Completed";
                        }
                        function turnGreen(form) { /* colour changes only after the server redirect */ }

                    </script>
                    <script>window.HZ_XFER = { code: '<?= $code ?>', service: '<?= $service ?>', date: '<?= $date ?>' };</script>
                    <script src="../care/js/host-orientation.js?v=1"></script>
                </div>

                <!-- ===== Stepper (was: vertical pills). The care modal turns the host
                     consultation tabs into the main steps, and the pills below into the
                     Maternity record step's sub-pills. Ids are the previous page's. ===== -->
                <div class="hz-stepper-wrap">
                    <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="horizontal">
                        <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                        <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                            data-bs-target="#v-mothers-details" type="button" role="tab" aria-controls="v-mothers-details" aria-selected="false">Admission</button>
                        <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill"
                            data-bs-target="#v-hospital" type="button" role="tab" aria-controls="v-hospital" aria-selected="false">Labour</button>
                        <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill"
                            data-bs-target="#v-delivery" type="button" role="tab" aria-controls="v-delivery" aria-selected="false">Delivery</button>
                        <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill"
                            data-bs-target="#v-newborn" type="button" role="tab" aria-controls="v-newborn" aria-selected="false">Newborn</button>
                        <button class="nav-link mb-1" id="v-postpartum-tab" data-bs-toggle="pill"
                            data-bs-target="#v-postpartum" type="button" role="tab" aria-controls="v-postpartum" aria-selected="false">After birth</button>
                        <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill"
                            data-bs-target="#v-discharge" type="button" role="tab" aria-controls="v-discharge" aria-selected="false">Discharge &amp; transfer</button>
                        <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill"
                            data-bs-target="#v-postnatals" type="button" role="tab" aria-controls="v-postnatals" aria-selected="false">Postnatal visits</button>
                        <button class="nav-link mb-1" id="v-pronote-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pronote" type="button" role="tab" aria-controls="v-pronote" aria-selected="false">Progress notes</button>
                        <!-- 6 Oct 2026: the three host order widgets below duplicate the care shell's
                             Lab tests / Treatment / Consultation steps; kept in the DOM, hidden from the nurse -->
                        <button class="nav-link mb-1" id="v-investigation-tab" data-bs-toggle="pill" hidden
                            data-bs-target="#v-investigation" type="button" role="tab" aria-controls="v-investigation" aria-selected="false">Investigation</button>
                        <button class="nav-link mb-1" id="v-treatment-tab" data-bs-toggle="pill" hidden
                            data-bs-target="#v-treatment" type="button" role="tab" aria-controls="v-treatment" aria-selected="false">Treatment</button>
                        <button class="nav-link mb-1" id="v-consumable-tab" data-bs-toggle="pill" hidden
                            data-bs-target="#v-consumable" type="button" role="tab" aria-controls="v-consumable" aria-selected="false">Consumable</button>
                        <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
                    </div>
                </div>

                <div class="tab-content" id="v-pills-tabContent">
                    <div class="tab-pane fade show active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                        <div class="hz-launch">
                            <div>
                                <div class="hz-launch-title">Consultation &amp; orders</div>
                                <div class="hz-launch-sub">Vitals, complaints, consultation act, exams, diagnosis, medication, consumables, acts, hospitalisation, referral, and the maternity record: step by step.</div>
                            </div>
                            <button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
                        </div>
                        <div id="hzCareSource">
                            <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                        </div>
                    </div>

                    <!-- labour-guide forms, folded in unchanged (§2 items still to be settled) -->
                    <div class="tab-pane fade" id="v-mothers-details" role="tabpanel" aria-labelledby="v-mothers-details-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/mothers-details-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/hospitalization-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/delivery-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-investigation" role="tabpanel" aria-labelledby="v-investigation-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/investigation.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-treatment" role="tabpanel" aria-labelledby="v-treatment-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/treatments.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-consumable" role="tabpanel" aria-labelledby="v-consumable-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/consumable.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/newborn-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-postpartum" role="tabpanel" aria-labelledby="v-postpartum-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/postpartum-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-postnatals" role="tabpanel" aria-labelledby="v-postnatals-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/postnatals-hearts.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-pronote" role="tabpanel" aria-labelledby="v-pronote-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/progress_note.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-discharge" role="tabpanel" aria-labelledby="v-discharge-tab">
                        <section class="questions anc-card"><?php include '../labour-guide/discharge.php' ?></section>
                    </div>
                </div>

                <!-- ===== Orders / invoice ===== -->
                <div class="hz-invoice">
                    <div class="border border-danger mt-5 shadow rounded">
                        <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                    </div>
                </div>

                <!-- ===== Care modal ===== -->
                <div class="hz-care" id="hzCare" hidden>
                    <div class="hz-care-dialog" role="dialog" aria-modal="true" aria-labelledby="hzCareTitle">
                        <div class="hz-care-head" id="hzCareHead">
                            <button type="button" class="hz-care-close" onclick="hzCloseCare()" aria-label="Close">&times;</button>
                        </div>
                        <div class="hz-care-stepper" id="hzCareStepper"></div>
                        <div class="hz-care-body" id="hzCareBody"></div>
                        <div class="hz-care-foot">
                            <span class="hz-care-foot-note">Every OK saves immediately. Closing this window loses nothing.</span>
                            <button type="button" class="hz-btn" onclick="hzCloseCare()">Cancel</button>
                            <button type="button" class="hz-btn hz-btn-primary" onclick="hzCloseEncounter(this)"><i class="fas fa-check"></i> Close encounter</button>
                        </div>
                    </div>
                </div>
                <?php
                $hz_care = [
                    'profile'      => 'maternity',
                    'clientId'     => (int) $code,
                    'service'      => (int) $hz_service,
                    'serviceName'  => $hz_svc_url_name !== '' ? $hz_svc_url_name : $service_name,
                    'date'         => $date,
                    'insurance'    => $insu ?? '',
                    'ageYears'     => $hz_years,
                    'ageMonths'    => isset($years, $mons) ? (int) $years * 12 + (int) $mons : null,
                    'ageDays'      => isset($diff) ? (int) $diff->days : null,
                    'patientName'  => $name ?? '',
                    'band'         => '',
                    'autoOpen'     => !empty($code),
                    'imciFirst'    => 'v-mothers-details',
                    'assessTitle'  => 'Maternity record',
                    'api'          => '../care/api/',
                    'worklist'     => '../care/worklist.php',
                    'imciSections' => [
                        'v-mothers-details-tab' => ['Admission', "Mother's details & pregnancy"],
                        'v-hospital-tab'        => ['Labour', 'History, exams, observations'],
                        'v-delivery-tab'        => ['Delivery', 'Birth & complications'],
                        'v-newborn-tab'         => ['Newborn', 'Babies, team, syphilis & HIV'],
                        'v-postpartum-tab'      => ['After birth', 'Mother & baby checks, going home'],
                        'v-discharge-tab'       => ['Discharge & transfer', ''],
                        'v-postnatals-tab'      => ['Postnatal visits', 'CPoN 1–4'],
                        'v-pronote-tab'         => ['Progress notes', ''],
                        'v-investigation-tab'   => ['Investigation', ''],
                        'v-treatment-tab'       => ['Treatment', ''],
                        'v-consumable-tab'      => ['Consumables', ''],
                    ],
                ];
                ?>
                <script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
                <script src="../care/js/care-rules.js?v=1"></script>
                <script src="../care/js/care-profiles.js?v=3"></script>
                <script src="../care/js/care-modal.js?v=39"></script>
            </div><!-- /.hz-content -->
        </div><!-- /.hz-main -->
    </div><!-- /.hz-app -->

    <!-- ================= labour-guide autosave + newborn scripts, kept VERBATIM from the
         previous maternity.php so every field/id/handler in the folded-in forms keeps
         working. Not modified in this shell pass (see maternity-start-here.md §4). ============= -->
    <script>
    (() => {
        console.log("✅ Autosave script initialized");

        const patientIdEl = document.getElementById('patient_id');
        const patientId = patientIdEl ? patientIdEl.value.trim() : null;

        const entryIdEl = document.getElementById('entry_id');
        const sectionBadge = document.getElementById('saveBadge'); // global section badge
        const confirmationEl = document.getElementById('confirmationMessage');
        const ENDPOINT = new URL('../app/api/maternity/save_field.php', window.location.href).toString();   // MVC endpoint (28 Sep): MaternityRecordModel owns the allow-list

        if (!entryIdEl) {
            console.error("❌ Missing #entry_id element. Aborting autosave.");
            return;
        }
        if (!patientId) {
            console.error("❌ Missing #patient_id value. Autosave will not work.");
        }

        const autosaveInputs = document.querySelectorAll('.autosave');
        const touchedFields = new Set();
        const savedData = {};

        const showConfirmationMessage = (message, type = 'success') => {
            if (!confirmationEl) return;
            confirmationEl.textContent = message;
            confirmationEl.className = `alert alert-${type}`;
            confirmationEl.classList.remove('d-none');
            setTimeout(() => confirmationEl.classList.add('d-none'), 5000);
        };

        const showSavedBadge = (inputEl, message = 'Saved') => {
            // A field converted to a one-click segmented control is a visually-hidden
            // <select> with no offsetParent; positioning a floating badge on it throws
            // (and the throw was being caught as a false "Save failed"). Skip the badge
            // for such fields — the save still succeeds and the section badge still updates.
            if (!inputEl || !inputEl.offsetParent) return;
            const badge = document.createElement('span');
            badge.className = 'badge bg-success saved-badge';
            badge.textContent = message;
            badge.style.position = 'absolute';
            badge.style.marginLeft = '10px';
            badge.style.opacity = '1';
            badge.style.transition = 'opacity 1s ease-out';
            const rect = inputEl.getBoundingClientRect();
            const parentRect = inputEl.offsetParent.getBoundingClientRect();
            badge.style.top = `${rect.top - parentRect.top + inputEl.offsetHeight / 4}px`;
            badge.style.left = `${rect.right - parentRect.left + 10}px`;
            inputEl.offsetParent.appendChild(badge);
            setTimeout(() => {
                badge.style.opacity = '0';
                setTimeout(() => badge.remove(), 1000);
            }, 2000);
        };

        const updateSectionBadge = (status = 'Saved', type = 'success') => {
            if (!sectionBadge) return;
            sectionBadge.textContent = status;
            sectionBadge.className = `badge bg-${type}`;
            sectionBadge.style.transition = 'opacity 1s';
            sectionBadge.style.opacity = '1';
            setTimeout(() => { sectionBadge.style.opacity = '0.6'; }, 3000);
        };

        const calculateEDD = (lmpDateStr) => {
            const lmpDate = new Date(lmpDateStr);
            if (isNaN(lmpDate)) return '';
            lmpDate.setDate(lmpDate.getDate() + 280);
            return lmpDate.toISOString().split('T')[0];
        };

        const calculateGestationalAgeWeeks = (lmpStr) => {
            if (!lmpStr) return '';
            const lmpDate = new Date(lmpStr);
            if (isNaN(lmpDate)) return '';
            const diffDays = (new Date() - lmpDate) / (1000 * 60 * 60 * 24);
            if (diffDays < 0) return '';
            return Math.floor(diffDays / 7).toString();
        };

        const saveField = async (field, value, inputEl) => {
            if (!patientId) return;
            try {
                const response = await fetch(ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ patient_id: patientId, field, value })
                });
                const result = await response.json();
                if (result.ok) {
                    savedData[field] = value;
                    showSavedBadge(inputEl, 'Saved');
                    updateSectionBadge('Saved', 'success');
                } else {
                    showSavedBadge(inputEl, 'Error');
                    showConfirmationMessage(`Failed to save "${field}"`, 'danger');
                    updateSectionBadge('Error', 'danger');
                }
            } catch (err) {
                console.error("Save failed:", err);
                showSavedBadge(inputEl, 'Error');
                showConfirmationMessage('Network/server error while saving', 'danger');
                updateSectionBadge('Error', 'danger');
            }
        };

        autosaveInputs.forEach(input => {
            const field = input.dataset.field;
            if (!field) return;
            input.addEventListener('blur', async () => {
                touchedFields.add(field);
                let value;
                if (input.type === 'checkbox') value = input.checked ? '1' : '0';
                else if (input.type === 'radio') {
                    if (!input.checked) return;
                    value = input.value;
                } else value = input.value.trim();
                if (value !== '') await saveField(field, value, input);
                if (field === 'lmp') {
                    const eddInput = document.getElementById('edd');
                    const gestAgeInput = document.getElementById('gestational_age_weeks');
                    const edd = calculateEDD(value);
                    const gestAge = calculateGestationalAgeWeeks(value);
                    if (eddInput && edd) {
                        eddInput.value = edd;
                        setTimeout(() => eddInput.dispatchEvent(new Event('blur')), 50);
                    }
                    if (gestAgeInput && gestAge) {
                        gestAgeInput.value = gestAge;
                        setTimeout(() => gestAgeInput.dispatchEvent(new Event('blur')), 50);
                    }
                }
            });
        });
    })();
    </script>

    <!-- Consolidated 25 Sep: the old page bound TWO .autosave blur handlers, so every
         field saved twice (confirmed live). The second binder is removed; the single
         autosave IIFE above (LMP/EDD calc + honest, guarded save states) is now the only
         one, so each field saves once. The one useful side effect of the removed block
         -- updateTableJsonFields() -- is preserved below. -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof updateTableJsonFields === 'function') updateTableJsonFields();
    });
    </script>

    <!-- Phase 3, 6 Oct 2026: the inline newborn CRUD that used to sit here is gone. It drove an
         older inline form (#newbornAddForm / #newbornTableBody / #saveNewbornRecordBtn) that no
         longer exists in any section, so it returned at its own guard on every load — dead code
         whose only effect was keeping labour-guide/{fetch_newborns,save_newborn_details}.php
         alive. The live newborn list and modal are in labour-guide/newborn-hearts.php and talk
         to app/api/maternity/newborn.php. -->

    <script src="js/navbar.js"></script>
    <script src="js/consultation.js"></script>
    <script src="../app/views/js/manage_orders.js"></script>
    <script src="js/opd.js"></script>
    <!-- forms friendliness layer: one-click choices, folding, sticky Save, toasts.
         Presentation only; the real <select>s still submit and autosave. Loaded last. -->
    <script>window.ANC_UI = { maxOpts: 6, maxLabel: 60 }; /* maternity: 5-6 option / long-label selects become one-click too */</script>
    <script src="../anc/assets/js/anc-ui.js?v=15"></script>
    <?php if ($mat_discharged): ?>
    <!-- Discharged visit = read only. Fires ONLY on an explicit Discharge (the
         maternity_discharge marker), not on Complete. Disables every field/button in
         the maternity record sections and shows a banner. The segmented-control
         buttons follow their (now disabled) selects via anc-ui.js's sync. -->
    <script>
    window.MAT_DISCHARGED = true;
    (function () {
        function lockMaternity() {
            var scope = document.getElementById('v-pills-tabContent');
            if (!scope) return;
            scope.querySelectorAll('.anc-card input:not([type=hidden]), .anc-card select, .anc-card textarea, .anc-card button')
                 .forEach(function (el) { el.disabled = true; });
            if (!document.getElementById('matDischargedNote')) {
                var n = document.createElement('div');
                n.id = 'matDischargedNote';
                n.className = 'hz-patient-alert';
                n.innerHTML = '<i class="fas fa-lock"></i> This visit is discharged — the maternity record is read only.';
                scope.insertBefore(n, scope.firstChild);
            }
        }
        document.addEventListener('DOMContentLoaded', function () { lockMaternity(); setTimeout(lockMaternity, 1200); });
    })();
    </script>
    <?php endif; ?>

    <!-- Fiche du Maternité (WHO Labour Care Guide) in a fitting modal: the guide page is
         loaded in an iframe with ?embed=1 (hides its own top bar); Print prints the guide
         only; the link still works as a plain new-tab link if JS is off. -->
    <div class="modal fade mat-modal hz-lcg" id="lcgModal" tabindex="-1" aria-labelledby="lcgModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="lcgModalLabel"><i class="far fa-file-alt"></i> LCG (Labour Care Guide) Partogram</h5>
                    <div class="hz-lcg-actions">
                        <button type="button" class="btn btn-sm btn-light" onclick="hzLcgReload()" title="Reload with the latest observations"><i class="fas fa-sync-alt"></i> Refresh</button>
                        <a class="btn btn-sm btn-light" id="lcgNewTab" href="#" target="_blank" title="Open in its own tab"><i class="fas fa-external-link-alt"></i> New tab</a>
                        <button type="button" class="btn btn-sm btn-primary" onclick="hzLcgPrint()"><i class="fas fa-print"></i> Print</button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body"><iframe id="lcgFrame" title="WHO Labour Care Guide" src="about:blank"></iframe></div>
            </div>
        </div>
    </div>
    <style>
    body > .hz-lcg .modal-dialog, .hz-lcg .modal-dialog { max-width: 96vw; width: 96vw; margin: 2vh auto; height: 96vh; }
    .hz-lcg .modal-content { height: 96vh; border: 0; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }
    .hz-lcg .modal-header { background: var(--hz-navy, #1B3B6F) !important; color: #fff; padding: 8px 14px; border: 0; display: flex; align-items: center; justify-content: space-between; }
    .hz-lcg .modal-title { color: #fff !important; font-size: 15px; font-weight: 600; }
    .hz-lcg .hz-lcg-actions { display: flex; align-items: center; gap: 6px; }
    .hz-lcg .hz-lcg-actions .btn-light { background: rgba(255,255,255,.16); color: #fff; border: 1px solid rgba(255,255,255,.3); }
    .hz-lcg .hz-lcg-actions .btn-close { background: rgba(255,255,255,.18) !important; color: #fff; filter: none; margin-left: 4px; }
    .hz-lcg .modal-body { padding: 0; flex: 1 1 auto; background: #F1F3F6; }
    .hz-lcg iframe { width: 100%; height: 100%; border: 0; display: block; }
    </style>
    <script>
    function hzLcgUrl(url) { return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'embed=1'; }
    function hzOpenLcg(url) {
        var m = document.getElementById('lcgModal'), f = document.getElementById('lcgFrame');
        if (!m || !f || typeof bootstrap === 'undefined') return true;   // fall back to the plain link
        f.dataset.src = url; f.src = hzLcgUrl(url);
        document.getElementById('lcgNewTab').href = url;
        bootstrap.Modal.getOrCreateInstance(m).show();
        return false;
    }
    function hzLcgReload() { var f = document.getElementById('lcgFrame'); if (f && f.dataset.src) f.src = hzLcgUrl(f.dataset.src); }
    function hzLcgPrint() { var f = document.getElementById('lcgFrame'); try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) { window.open(f.dataset.src, '_blank'); } }
    document.addEventListener('DOMContentLoaded', function () {
        var m = document.getElementById('lcgModal'); if (!m) return;
        m.addEventListener('hidden.bs.modal', function () { document.getElementById('lcgFrame').src = 'about:blank'; });
    });
    </script>
</body>

</html>
