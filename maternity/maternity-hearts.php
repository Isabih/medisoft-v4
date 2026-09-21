<!DOCTYPE html>
<html lang="en">
<?php
/**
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
    <link rel="stylesheet" href="../care/css/hearts.css?v=106">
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
                    require_once __DIR__ . '/sections/patient.php';
                    $date_opd = $date;

                    // Transfer info (internal orientation) - unchanged query shape
                    if (!empty($code)) {
                        $db = new Database();
                        $pdo = $db->connect();
                        if ($pdo) {
                            $transfer_query = "SELECT it.transfer_reason, s.service as from_service_name, t.service as to_service_name
                                FROM internal_transfers it
                                LEFT JOIN services s ON it.from_service_id = s.id
                                LEFT JOIN services t ON it.to_service_id = t.id
                                WHERE it.client_id = ?
                                ORDER BY it.created_at DESC LIMIT 1";
                            $stmt = $pdo->prepare($transfer_query);
                            $stmt->execute([$code]);
                            $transfer_row = $stmt->fetch(PDO::FETCH_ASSOC);
                            if ($transfer_row) {
                                echo '<div class="hz-patient-alert">';
                                echo '<strong>Transfer information:</strong> ';
                                echo 'From: ' . htmlspecialchars($transfer_row['from_service_name'] ?? 'Unknown');
                                echo ' &rarr; To: ' . htmlspecialchars($transfer_row['to_service_name'] ?? 'Unknown');
                                echo ' &middot; Reason: ' . htmlspecialchars($transfer_row['transfer_reason']);
                                echo '</div>';
                            }
                        }
                    }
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

                <!-- Internal Orientation Modal (kept from the old page, incl. its transfer target) -->
                <div class="modal fade" id="internalOrientationModal" tabindex="-1"
                    aria-labelledby="internalOrientationModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="internalOrientationModalLabel">Internal Orientation - Transfer Patient</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php
                                $database = new Database();
                                $pdo = $database->connect();
                                ?>
                                <form id="transferReasonForm">
                                    <div class="mb-3">
                                        <label for="toServiceSelect" class="form-label">Service to Transfer To:</label>
                                        <select name="to_service" id="toServiceSelect" class="form-control" required>
                                            <option value="">Select Service</option>
                                            <?php
                                            $stmt = $pdo->query("SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC");
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['service']) . '</option>';
                                            }
                                            ?>
                                        </select>
                                        <label for="transferReason" class="form-label">Transfer Reason:</label>
                                        <textarea class="form-control" id="transferReason" name="reason" rows="4"
                                            placeholder="Enter reason for internal orientation..." required></textarea>
                                    </div>
                                </form>
                                <div class="hz-wl-dlg-msg" id="hzXferMsg" hidden></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" id="hzXferGo" onclick="submitTransferReason()">Submit Transfer</button>
                            </div>
                        </div>
                    </div>
                </div>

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
                    <button type="button" class="hz-btn" onclick="openPopup()"><i class="fas fa-notes-medical"></i> Patient History (RHIE)</button>
                    <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                        target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
                    <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="far fa-file-alt"></i> Fiche du Maternit&eacute;</a>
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

                        function openInternalOrientation() {
                            const clientId = '<?= $code ?>';
                            if (!clientId) { hzXferMsg('Please select a patient first.', 'err'); return; }
                            hzXferMsg('');
                            $('#internalOrientationModal').modal('show');
                        }
                        function hzXferMsg(text, kind) {
                            var m = document.getElementById('hzXferMsg'); if (!m) return;
                            m.hidden = !text; m.textContent = text || '';
                            m.className = 'hz-wl-dlg-msg' + (kind ? ' is-' + kind : '');
                        }
                        function submitTransferReason() {
                            const reason = document.getElementById('transferReason').value.trim();
                            const to = document.getElementById('toServiceSelect').value;
                            if (!to) { hzXferMsg('Choose the service to send this patient to.', 'err'); return; }
                            if (!reason) { hzXferMsg('A reason is required for every transfer.', 'err'); return; }
                            const data = {
                                client_id: '<?= $code ?>', from_service_id: '<?= $service ?>',
                                to_service_id: to, transfer_date: '<?= $date ?>', reason: reason
                            };
                            var go = document.getElementById('hzXferGo'); go.disabled = true;
                            $.post(base_url + '../APIs/opd/internal_transfer.php', data)
                                .done(function (response) {
                                    if (response.status === 'success') { $('#internalOrientationModal').modal('hide'); location.reload(); }
                                    else { go.disabled = false; hzXferMsg('Transfer NOT done: ' + (response.message || 'the server refused it.'), 'err'); }
                                })
                                .fail(function () { go.disabled = false; hzXferMsg('Transfer NOT done: the server could not be reached.', 'err'); });
                        }
                    </script>
                </div>

                <!-- ===== Stepper (was: vertical pills). The care modal turns the host
                     consultation tabs into the main steps, and the pills below into the
                     Maternity record step's sub-pills. Ids are the previous page's. ===== -->
                <div class="hz-stepper-wrap">
                    <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="horizontal">
                        <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                        <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                            data-bs-target="#v-mothers-details" type="button" role="tab" aria-controls="v-mothers-details" aria-selected="false">Mother's Details</button>
                        <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill"
                            data-bs-target="#v-hospital" type="button" role="tab" aria-controls="v-hospital" aria-selected="false">Hospitalization</button>
                        <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill"
                            data-bs-target="#v-delivery" type="button" role="tab" aria-controls="v-delivery" aria-selected="false">Delivery</button>
                        <button class="nav-link mb-1" id="v-investigation-tab" data-bs-toggle="pill"
                            data-bs-target="#v-investigation" type="button" role="tab" aria-controls="v-investigation" aria-selected="false">Investigation</button>
                        <button class="nav-link mb-1" id="v-treatment-tab" data-bs-toggle="pill"
                            data-bs-target="#v-treatment" type="button" role="tab" aria-controls="v-treatment" aria-selected="false">Treatment</button>
                        <button class="nav-link mb-1" id="v-consumable-tab" data-bs-toggle="pill"
                            data-bs-target="#v-consumable" type="button" role="tab" aria-controls="v-consumable" aria-selected="false">Consumable</button>
                        <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill"
                            data-bs-target="#v-newborn" type="button" role="tab" aria-controls="v-newborn" aria-selected="false">Newborn Details</button>
                        <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill"
                            data-bs-target="#v-postnatals" type="button" role="tab" aria-controls="v-postnatals" aria-selected="false">Postnatal Consultation</button>
                        <button class="nav-link mb-1" id="v-pronote-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pronote" type="button" role="tab" aria-controls="v-pronote" aria-selected="false">Progress Note</button>
                        <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill"
                            data-bs-target="#v-discharge" type="button" role="tab" aria-controls="v-discharge" aria-selected="false">Discharge</button>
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
                        <section class="questions"><?php include '../labour-guide/mothers-details.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab">
                        <section class="questions"><?php include '../labour-guide/hospitalization.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab">
                        <section class="questions"><?php include '../labour-guide/delivery.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-investigation" role="tabpanel" aria-labelledby="v-investigation-tab">
                        <section class="questions"><?php include '../labour-guide/investigation.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-treatment" role="tabpanel" aria-labelledby="v-treatment-tab">
                        <section class="questions"><?php include '../labour-guide/treatments.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-consumable" role="tabpanel" aria-labelledby="v-consumable-tab">
                        <section class="questions"><?php include '../labour-guide/consumable.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab">
                        <section class="questions"><?php include '../labour-guide/newborn.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-postnatals" role="tabpanel" aria-labelledby="v-postnatals-tab">
                        <section class="questions"><?php include '../labour-guide/postnatals.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-pronote" role="tabpanel" aria-labelledby="v-pronote-tab">
                        <section class="questions"><?php include '../labour-guide/progress_note.php' ?></section>
                    </div>
                    <div class="tab-pane fade" id="v-discharge" role="tabpanel" aria-labelledby="v-discharge-tab">
                        <section class="questions"><?php include '../labour-guide/discharge.php' ?></section>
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
                        'v-mothers-details-tab' => ["Mother's details", 'Admission & pregnancy'],
                        'v-hospital-tab'        => ['Hospitalization', ''],
                        'v-delivery-tab'        => ['Delivery', ''],
                        'v-investigation-tab'   => ['Investigation', ''],
                        'v-treatment-tab'       => ['Treatment', ''],
                        'v-consumable-tab'      => ['Consumables', ''],
                        'v-newborn-tab'         => ['Newborn details', ''],
                        'v-postnatals-tab'      => ['Postnatal', ''],
                        'v-pronote-tab'         => ['Progress note', ''],
                        'v-discharge-tab'       => ['Discharge', ''],
                    ],
                ];
                ?>
                <script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
                <script src="../care/js/care-modal.js?v=23"></script>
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
        const ENDPOINT = new URL('../labour-guide/save_field_maternity.php', window.location.href).toString();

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
                    showConfirmationMessage(`"${field}" saved successfully!`);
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

    <!-- hospitalization autosave (kept verbatim) -->
    <script>
    function bindAutosaveListeners() {
        document.querySelectorAll('.autosave').forEach(input => {
            if (!input.dataset.bound) {
                input.dataset.bound = "true";
                input.addEventListener('blur', function () {
                    const field = this.dataset.field;
                    const value = this.value.trim();
                    if (!field || value === '') return;
                    const patientId = document.getElementById('patient_id')?.value;
                    if (!patientId) return;
                    fetch('../labour-guide/save_field_maternity.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ patient_id: patientId, field, value })
                    }).then(res => res.json())
                        .then(data => {
                            if (data.ok) { console.log(`✅ Saved ${field}: ${value}`); }
                            else { console.error(`❌ Failed to save ${field}:`, data.error); }
                        }).catch(err => { console.error('🚨 Error during autosave:', err); });
                });
            }
        });
    }
    document.addEventListener('DOMContentLoaded', () => {
        bindAutosaveListeners();
        if (typeof updateTableJsonFields === 'function') updateTableJsonFields();
    });
    </script>

    <!-- newborn CRUD (kept verbatim) -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const showFormBtn = document.getElementById('showNewbornFormBtn');
        const formCard = document.getElementById('newbornAddForm');
        const saveBtn = document.getElementById('saveNewbornRecordBtn');
        const cancelBtn = document.getElementById('cancelNewbornFormBtn');
        const tableBody = document.getElementById('newbornTableBody');
        const patientIdEl = document.getElementById('patient_id');
        if (!showFormBtn || !saveBtn || !tableBody || !patientIdEl) return; // newborn form not on this page yet
        const patientId = patientIdEl.value.trim();
        let editingId = null;

        async function loadNewborns() {
            if (!patientId) return;
            try {
                const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
                const data = await res.json();
                if (data.status === 'success') {
                    tableBody.innerHTML = '';
                    data.data.forEach((nb, i) => {
                        const sexText = nb.newborn_sex_text ?? (nb.newborn_sex == 1 ? 'Female' : nb.newborn_sex == 2 ? 'Male' : '');
                        const stateText = nb.newborn_state_text ?? (nb.newborn_state == 1 ? 'Alive' : nb.newborn_state == 2 ? 'Stillborn' : '');
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
          <td>${i + 1}</td>
          <td>${nb.newborn_names || ''}</td>
          <td>${sexText}</td>
          <td>${stateText}</td>
          <td>${nb.newborn_height_cm || ''}</td>
          <td>${nb.newborn_weight_kg || ''}</td>
          <td>
            <button class="btn btn-sm btn-warning edit-btn" data-id="${nb.id}">Edit</button>
            <button class="btn btn-sm btn-danger delete-btn" data-id="${nb.id}">Delete</button>
          </td>
        `;
                        tableBody.appendChild(tr);
                    });
                    attachRowActions();
                }
            } catch (err) { console.error('Error loading newborns:', err); }
        }

        function attachRowActions() {
            tableBody.querySelectorAll('.edit-btn').forEach(btn =>
                btn.addEventListener('click', () => editRecord(btn.dataset.id))
            );
            tableBody.querySelectorAll('.delete-btn').forEach(btn =>
                btn.addEventListener('click', () => deleteRecord(btn.dataset.id))
            );
        }

        async function editRecord(id) {
            try {
                const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
                const all = await res.json();
                const record = all.data.find(r => r.id == id);
                if (!record) return;
                editingId = id;
                const fieldMap = {
                    date_time_delivery: 'date_time_delivery', newborn_names: 'names', newborn_sex: 'sex',
                    newborn_state: 'state_newborn', newborn_height_cm: 'height', newborn_weight_kg: 'weight',
                    apgar_1: 'apgar_1', apgar_5: 'apgar_5', apgar_10: 'apgar_10', outcome_newborn: 'outcome_newborn',
                    skin_after_birth: 'skin_after_birth', resuscitation_action: 'resuscitation_action',
                    resuscitation_cry_5: 'resuscitation_cry_5', congenital_malformation: 'congenital_malformation',
                    specification_malformation: 'specification_malformation', cleft_palate: 'cleft_palate',
                    breast_fed_1hour: 'breast_fed_1hour', vit_k_delivery: 'vit_k_delivery', observation_24: 'observation_24',
                    cry_birth: 'cry_birth', condition_birth: 'condition_birth', death_within_30: 'death_within_30'
                };
                document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
                    const field = el.getAttribute('data-field');
                    const sourceKey = Object.keys(fieldMap).find(k => fieldMap[k] === field) || field;
                    let value = record[sourceKey] ?? '';
                    if (field === 'date_time_delivery' && value) {
                        value = value.split('.')[0].replace(' ', 'T').slice(0, 16);
                    }
                    if (field === 'weight' && value) value = value * 1000;
                    el.value = value;
                });
                handleConditionalFields(record);
                saveBtn.innerHTML = '<i class="bi bi-save"></i> Update Record';
                showFormBtn.disabled = true;
                formCard.style.display = 'block';
            } catch (err) { console.error('Error editing record:', err); }
        }

        async function deleteRecord(id) {
            if (!confirm('Are you sure you want to delete this newborn record?')) return;
            try {
                const res = await fetch('../labour-guide/save_newborn_details.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_record', id })
                });
                const response = await res.json();
                if (response.status === 'success') loadNewborns();
                else alert('Error deleting record: ' + response.message);
            } catch (err) { console.error('Error deleting record:', err); }
        }

        saveBtn.addEventListener('click', async () => {
            const data = {};
            document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
                data[el.getAttribute('data-field')] = el.value || null;
            });
            if (data.weight) data.weight = parseFloat(data.weight) / 1000;
            const payload = editingId ? { action: 'update_record', id: editingId, data }
                                      : { action: 'save_new_record', patient_id: patientId, data };
            try {
                const res = await fetch('../labour-guide/save_newborn_details.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const response = await res.json();
                if (response.status === 'success') { await loadNewborns(); resetForm(); }
                else { alert('Error: ' + response.message); }
            } catch (err) { console.error('Error saving record:', err); }
        });

        if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

        function resetForm() {
            editingId = null;
            document.getElementById('newbornForm').reset();
            formCard.style.display = 'none';
            showFormBtn.disabled = false;
            saveBtn.innerHTML = '<i class="bi bi-save"></i> Save Record';
        }

        showFormBtn.addEventListener('click', () => {
            formCard.style.display = 'block';
            showFormBtn.disabled = true;
        });

        function handleConditionalFields(record = {}) {
            const stateMap = { 1: 'Alive', 2: 'Stillborn' };
            const state = stateMap[record.newborn_state] || '';
            const cab = document.getElementById('conditionAtBirthContainer');
            const dw30 = document.getElementById('deathWithin30MinContainer');
            if (cab) cab.style.display = (state === 'Alive') ? 'block' : 'none';
            if (dw30) dw30.style.display = (state === 'Stillborn') ? 'block' : 'none';
            const congenitalYes = record.congenital_malformation === 1;
            const csc = document.getElementById('congenitalSpecifyContainer');
            if (csc) csc.style.display = congenitalYes ? 'block' : 'none';
            const yesNoFields = [
                { field: 'skin_after_birth', container: 'skinAfterBirthContainer' },
                { field: 'cry_birth', container: 'cryAtBirthContainer' },
                { field: 'resuscitation_action', container: 'resuscitationActionContainer' },
                { field: 'resuscitation_cry_5', container: 'resuscitationCry5Container' },
                { field: 'breast_fed_1hour', container: 'breastFed1hrContainer' },
                { field: 'vit_k_delivery', container: 'vitKDeliveryContainer' },
                { field: 'observation_24', container: 'observation24Container' },
                { field: 'death_within_30', container: 'deathWithin30Container' }
            ];
            yesNoFields.forEach(item => {
                const value = record[item.field] === 1;
                const el = document.getElementById(item.container);
                if (el) { el.style.display = value ? 'block' : 'none'; }
            });
        }

        loadNewborns();
    });
    </script>

    <script src="js/navbar.js"></script>
    <script src="js/consultation.js"></script>
    <script src="../app/views/js/manage_orders.js"></script>
    <script src="js/opd.js"></script>
</body>

</html>
