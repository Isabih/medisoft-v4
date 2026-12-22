<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><?php require_once __DIR__ . '/../config/app_paths.php'; ?>
<!DOCTYPE html>
<html lang="en">
<?php
/**
 * CPN (antenatal) consultation page, on the HEARTS360 shell (13 Sep 2026).
 *
 * UI only. The host consultation half (manage_consult.php: vitals, complaints,
 * consultation act, exams, diagnosis, medicines, consumables, acts,
 * hospitalisation, referral) is rebuilt on the same shell as opd/opd-adult.php,
 * driven by ../pcmi/js/care-modal.js with the new profile 'anc'. Every id, name,
 * endpoint and handler the previous page used is kept.
 *
 * The purpose-built ANC forms (../anc/sections/*) are folded in UNCHANGED as the
 * assessment step's sub-pills -- the same slot the adult page uses for Screening
 * and PCIME uses for the IMCI assessment. Their internals, their API and their
 * localStorage consultation id are left exactly as they were: those are the §2
 * items still to be settled (see project doc anc-start-here.md), not this pass.
 *
 * Host files are not touched. What is deliberately not done here: no ANC danger
 * thresholds are invented (pre-eclampsia, bleeding, reduced fetal movement remain
 * an open clinical question), so the care modal shows vitals without grading them.
 */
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
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
error_reporting(1 | 0);
include '../link.php';
include __DIR__ . '/../link_base_url.php';
include_once('../app/api/get_one_client_info.php');
require_once __DIR__ . '/../pcmi/api/hz_clinical.php';   // age parsing, same rule as the worklist

$client = getClientInfo($code);
$cpnGenderRaw = strtoupper(trim((string) ($client['sex'] ?? '')));
$cpnGender = ($cpnGenderRaw === '1' || $cpnGenderRaw === 'M' || $cpnGenderRaw === 'MALE') ? 'M'
    : (($cpnGenderRaw === '2' || $cpnGenderRaw === 'F' || $cpnGenderRaw === 'FEMALE') ? 'F' : '');

// Children are seen on the PCIME pages, exactly as before.
if ($client['age_group'] == 'White') {
    $svc = $client['service_id'];
    header("Location: ../pcmi/pcmi.php?service=$svc&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Yellow') {
    $svc = $client['service_id'];
    header("Location: ../pcmi/pcmi-yellow.php?service=$svc&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Red') {
    $svc = $client['service_id'];
    header("Location: ../pcmi/pcmi-red.php?service=$svc&client_id=$code&date=$date");
    exit;
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';
$discharged = isPatientDischarge($client_id, $date);

/* Which queue(s) this patient was actually in on the date on screen -- so the
   service pill warns from THIS date's clientts rows, not from getClientInfo()'s
   undated row. Read-only, host tables; nothing here writes. */
$hz_queued = [];
$hz_svc_url_name = '';
try {
    $hz_sn = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $hz_sn->execute([$service]);
    $hz_svc_url_name = (string) $hz_sn->fetchColumn();
} catch (Throwable $e) { /* the sidebar title falls back */ }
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

/* Age, as of the visit date. ANC-specific vital limits are NOT set here -- they
   are still to be confirmed -- so no rules label is shown. */
$hz_years = hz_age_years($client['age'] ?? '', $date);
$hz_rules_label = '';

$hz_pcmi   = '../pcmi/';                 // the shared shell, styles and read-only APIs
$hz_anc     = true;
$hz_module  = 'CPN Module';
$hz_wl_link = '../anc_worklist/';        // the ANC worklist the page already uses
$hz_wl      = ['title' => 'ANC worklist'];
$date_opd   = $date;
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 JS: the module's steps and modals use data-bs-* (Bootstrap 5).
         The local ../bootstrap/ bundle is an older version and does not drive them,
         so this matches opd-adult.php and loads 5.3.3 from the CDN. -->
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="../css/consultation.css">
    <link rel="stylesheet" href="../pcmi/css/hearts.css?v=106">
    <!-- ANC forms' stylesheet, versioned here so a bump is made in one place
         (the ANC sections also link it; same file, later link wins) -->
    <link rel="stylesheet" href="../anc/assets/css/anc.css?v=10">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="<?= ms_vendor('sweetalert2') ?>"></script>
    <script src="../transfert/js/referral.js"></script>
    <title>Medisoft CPN</title>
    <script>
        const base_url = "<?= BASE_URL ?>";
        const clientId = <?= json_encode($client_id) ?>;
        const serviceId = <?= json_encode((int) ($service ?? 0)) ?>;
        const date = <?= json_encode($date) ?>;
    </script>
    <script>
    /* The host's secondary-diagnosis list re-renders soft-deleted rows; drop them
       client-side, as pcmi.php and the adult page do. */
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
    <div class="hz-app">
        <?php require_once __DIR__ . '/../pcmi/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/../pcmi/sections/navbar.php'; ?>
            <div class="hz-content">

                <!-- ===== Patient header ===== -->
                <div class="hz-patient">
                    <?php
                    require_once __DIR__ . '/sections/patient-hearts.php';
                    $date_opd = $date;
                    // The banner may use a different patient reader, so keep ANC rendering
                    // authoritative from the CPN client record already loaded above.
                    $genderRaw = strtoupper(trim((string) ($client['sex'] ?? '')));
                    $cpnGender = ($genderRaw === '1' || $genderRaw === 'M' || $genderRaw === 'MALE') ? 'M'
                        : (($genderRaw === '2' || $genderRaw === 'F' || $genderRaw === 'FEMALE') ? 'F' : '');
                    if ($cpnGender !== '') $gender = $cpnGender;

                    // Transfer info (internal orientation) - unchanged query
                    if (!empty($code)) {
                        $db = new Database();
                        $pdo = $db->connect();
                        if ($pdo) {
                            $transfer_query = "SELECT it.transfer_reason, s.service as from_service_name, t.service as to_service_name
                                FROM internal_transfers it
                                LEFT JOIN services s ON it.from_service_id = s.id
                                LEFT JOIN services t ON it.to_service_id = t.id
                                WHERE it.client_id = ? AND it.transfer_date = ? AND it.to_service_id = ?
                                ORDER BY it.created_at DESC, it.id DESC LIMIT 1";   // this visit's transfer to this service (2 Nov 2026)
                            $stmt = $pdo->prepare($transfer_query);
                            $stmt->execute([$code, $date, (int) $service]);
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

                <!-- ===== Triage strip: zone / complaints / NC-AC / CHW ===== -->
                <div class="hz-triage">
                    <div class="row">
                        <?php include 'zone.php';
                        if (!empty($client)) {
                            // one shared complaints widget (no CDN, honest save states)
                            require __DIR__ . '/../pcmi/sections/complaints.php';
                        }
                        ?>
                        <div class="col-md-1 py-2 pl-4">
                            <span class="hz-field-label">Case</span>
                            NC:
                            <input type="radio" name="nac_selection" id="pcm2"
                                onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                            AC:
                            <input type="radio" name="nac_selection" id="pcm3"
                                onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                            <script>
                                // NAC selection via the host endpoint. Errors go to the console
                                // (a native alert() froze the page); both endpoints write the same row.
                                function updateNACSelection(selectedValue, date, client, service) {
                                    $.ajax({
                                        url: base_url + "../APIs/opd/updateNACSelection.php",
                                        type: "GET",
                                        data: "value=" + selectedValue + "&date=" + date + "&client=" + client +
                                              "&service=" + service + "&type=radio",
                                        success: function (response) { console.log("NAC selection updated: " + (response && response.message)); },
                                        error: function (jXHR, textStatus, errorThrown) { console.error("NAC selection NOT saved: " + errorThrown); }
                                    });
                                }
                                $(document).ready(function () {
                                    $.ajax({
                                        url: base_url + "../APIs/opd/updateNACSelection.php", type: "GET",
                                        data: "action=get&date=" + "<?= $date_opd ?>" + "&client=" + "<?= $code ?>" + "&service=" + "<?= $service ?>",
                                        success: function (response) {
                                            if (response.status === 'success' && response.selected !== null) {
                                                $("input[name='nac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
                                            }
                                        },
                                        error: function (jXHR, textStatus, errorThrown) { console.log("Error retrieving NAC selection: " + errorThrown); }
                                    });
                                });
                            </script>
                        </div>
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

                <!-- Internal Orientation Modal -->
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
                                require_once __DIR__ . '/../link2.php';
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
                    Open a patient from the <a href="../anc_worklist/">ANC worklist</a>.</div>
                <?php endif; ?>

                <!-- ===== Action bar ===== -->
                <div class="hz-actions">
                    <span class="hz-service">
                        <i class="fas fa-user"></i>
                        <?php
                        $hz_pill = $hz_svc_url_name !== '' ? htmlspecialchars($hz_svc_url_name) : $service_name;
                        if (empty($code) || $hz_in_queue || (!$hz_queued && $client['service_id'] == $_GET['service'])) {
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
                    <button type="button" class="hz-btn hz-btn-success" onclick="openAncWorklist()"><i class="fas fa-list-check"></i> ANC Worklist</button>
                    <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                        target="_blank" class="hz-btn"><i class="fas fa-print"></i> Fiche MUSA</a>
                    <a href="../cpn/sections/anc.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="hz-btn"><i class="far fa-file-alt"></i> Fiche du CPN</a>
                    <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="hz-btn"><i class="far fa-id-card"></i> Fiche du Patient</a>
                    <a href="../anc_report.php" target="_blank" class="hz-btn"><i class="far fa-chart-bar"></i> ANC Report</a>
                    <button type="button" class="hz-btn" data-bs-toggle="modal" data-bs-target="#drsNoteModal"><i class="far fa-sticky-note"></i> Dr's Note</button>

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
                            var hzXm = document.getElementById('internalOrientationModal'); if (hzXm && hzXm.parentNode !== document.body) document.body.appendChild(hzXm);   // 6 Nov 2026: above the backdrop (see care/js/host-orientation.js)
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
                     ANC record step's sub-pills. Ids are the previous page's. ===== -->
                <div class="hz-stepper-wrap">
                    <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="horizontal">
                        <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                            aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                        <?php if ($cpnGender === 'F'): ?>
                        <button class="nav-link mb-1" id="tab-patient-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-patient" type="button" role="tab" aria-controls="tab-patient" aria-selected="false">Patient Details</button>
                        <button class="nav-link mb-1" id="tab-consultation-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-consultation" type="button" role="tab" aria-controls="tab-consultation" aria-selected="false">Consultation (ANC)</button>
                        <button class="nav-link mb-1" id="tab-investigation-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-investigation" type="button" role="tab" aria-controls="tab-investigation" aria-selected="false">Investigation</button>
                        <button class="nav-link mb-1" id="tab-treatment-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-treatment" type="button" role="tab" aria-controls="tab-treatment" aria-selected="false">Treatment</button>
                        <button class="nav-link mb-1" id="tab-consumables-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-consumables" type="button" role="tab" aria-controls="tab-consumables" aria-selected="false">Consumables</button>
                        <button class="nav-link mb-1" id="tab-followup-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-followup" type="button" role="tab" aria-controls="tab-followup" aria-selected="false">Follow-up</button>
                        <button class="nav-link mb-1" id="tab-vaccination-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-vaccination" type="button" role="tab" aria-controls="tab-vaccination" aria-selected="false">TD Vaccination</button>
                        <button class="nav-link mb-1" id="tab-discharge-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-discharge" type="button" role="tab" aria-controls="tab-discharge" aria-selected="false">Discharge / Outcome</button>
                        <?php else: ?>
                        <button class="nav-link mb-1" id="tab-notwoman-tab" data-bs-toggle="pill"
                            data-bs-target="#tab-notwoman" type="button" role="tab" aria-controls="tab-notwoman" aria-selected="false">ANC record</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tab-content" id="v-pills-tabContent">
                    <div class="tab-pane fade show active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                        <div class="hz-launch">
                            <div>
                                <div class="hz-launch-title">Consultation &amp; orders</div>
                                <div class="hz-launch-sub">Vitals, complaints, consultation act, exams, diagnosis, medication, consumables, acts, hospitalisation, referral, and the ANC record: step by step.</div>
                            </div>
                            <button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
                        </div>
                        <div id="hzCareSource">
                            <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                        </div>
                    </div>

                    <?php if ($cpnGender === 'F'): ?>
                    <!-- ANC forms, folded in unchanged (§2 items still to be settled) -->
                    <div class="tab-pane fade" id="tab-patient" role="tabpanel" aria-labelledby="tab-patient-tab">
                        <?php require_once '../anc/sections/patient_details.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-consultation" role="tabpanel" aria-labelledby="tab-consultation-tab">
                        <?php require_once '../anc/sections/consultation.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-investigation" role="tabpanel" aria-labelledby="tab-investigation-tab">
                        <?php require_once '../anc/sections/investigation.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-treatment" role="tabpanel" aria-labelledby="tab-treatment-tab">
                        <?php require_once '../anc/sections/treatment.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-consumables" role="tabpanel" aria-labelledby="tab-consumables-tab">
                        <?php require_once '../anc/sections/consumables.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-followup" role="tabpanel" aria-labelledby="tab-followup-tab">
                        <?php require_once '../anc/sections/followup.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-vaccination" role="tabpanel" aria-labelledby="tab-vaccination-tab">
                        <?php require_once '../anc/sections/vaccination.php'; ?>
                    </div>
                    <div class="tab-pane fade" id="tab-discharge" role="tabpanel" aria-labelledby="tab-discharge-tab">
                        <?php require_once '../anc/sections/discharge.php'; ?>
                    </div>
                    <?php else: ?>
                    <div class="tab-pane fade" id="tab-notwoman" role="tabpanel" aria-labelledby="tab-notwoman-tab">
                        <div class="hz-imci-empty">
                            <b>The antenatal record is not shown for this patient.</b><br>
                            This queue is antenatal care, and this patient is recorded as
                            <?= $cpnGender === 'M' ? '&ldquo;Male (1)&rdquo;' : ($cpnGender === 'F' ? '&ldquo;Female (2)&rdquo;' : '&ldquo;not recorded&rdquo;') ?>. If that is wrong, correct the registration in Reception;
                            the consultation, vitals and orders above still work as usual.
                        </div>
                    </div>
                    <?php endif; ?>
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
                    'profile'      => 'anc',
                    'clientId'     => (int) $code,
                    'service'      => (int) $service,
                    'serviceName'  => $hz_svc_url_name !== '' ? $hz_svc_url_name : $service_name,
                    'date'         => $date,
                    'insurance'    => $insu ?? '',
                    'ageYears'     => $hz_years,
                    'ageMonths'    => isset($years, $mons) ? (int) $years * 12 + (int) $mons : null,
                    'ageDays'      => isset($diff) ? (int) $diff->days : null,
                    'patientName'  => $hz_name ?? '',
                    'band'         => '',
                    'autoOpen'     => !empty($code),
                    'imciFirst'    => ($cpnGender === 'F') ? 'tab-patient' : 'tab-notwoman',
                    'assessTitle'  => 'ANC record',
                    'api'          => '../pcmi/api/',
                    'worklist'     => '../anc_worklist/',
                    'imciSections' => ($cpnGender === 'F') ? [
                        'tab-patient-tab'      => ['Patient details', 'Pregnant woman & partner'],
                        'tab-consultation-tab' => ['Consultation', 'ANC visit'],
                        'tab-investigation-tab'=> ['Investigation', 'Woman & partner'],
                        'tab-treatment-tab'    => ['Treatment', 'Medication given'],
                        'tab-consumables-tab'  => ['Consumables', ''],
                        'tab-followup-tab'     => ['Follow-up', 'Ultrasound, vitals, labs, education'],
                        'tab-vaccination-tab'  => ['TD vaccination', ''],
                        'tab-discharge-tab'    => ['Discharge / outcome', ''],
                    ] : [
                        'tab-notwoman-tab'     => ['ANC record', 'Not shown for this patient'],
                    ],
                ];
                ?>
                <script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
                <script src="../pcmi/js/care-modal.js?v=20"></script>
            </div><!-- /.hz-content -->
        </div><!-- /.hz-main -->
    </div><!-- /.hz-app -->

    <!-- ===== ANC Worklists modal (kept from the previous page, 2026-08-13) =====
         Near-fullscreen modal embedding the standalone ANC worklist build, lazy-loaded
         on first open and kept alive after close so reopening is instant. -->
    <div class="modal fade" id="ancWorklistModal" tabindex="-1" aria-labelledby="ancWorklistModalLabel" aria-hidden="true">
        <div class="modal-dialog" style="width:96vw;max-width:96vw;height:94vh;margin:3vh auto;">
            <div class="modal-content" style="height:100%;border-radius:10px;overflow:hidden;">
                <div class="modal-header py-2" style="background:#1B3B6F;color:#fff;">
                    <h5 class="modal-title" id="ancWorklistModalLabel" style="font-size:15px;">ANC Actionable Worklists</h5>
                    <button type="button" class="ms-auto" aria-label="Close"
                        onclick="$(&#39;#ancWorklistModal&#39;).modal(&#39;hide&#39;)"
                        style="background:#E63946;color:#fff;border:0;border-radius:6px;font-size:13px;font-weight:700;padding:7px 16px;cursor:pointer;margin-left:auto;">&#10005;&nbsp; Close</button>
                </div>
                <div class="modal-body p-0" style="height:calc(100% - 46px);">
                    <iframe id="ancWorklistFrame" data-src="<?= app_href('anc_worklist/') ?>" title="ANC Worklists"
                        style="width:100%;height:100%;border:0;display:block;"></iframe>
                </div>
            </div>
        </div>
    </div>
    <script>
    function openAncWorklist() {
        var frame = document.getElementById('ancWorklistFrame');
        if (!frame.getAttribute('src')) {
            frame.setAttribute('src', frame.getAttribute('data-src') + '?_=' + Date.now());
        }
        $('#ancWorklistModal').modal('show');
    }
    </script>

    <!-- ANC forms friendliness layer: one-click choices, collapsed empty tables.
         Presentation only; the real <select>s still submit. -->
    <script src="../anc/assets/js/anc-ui.js?v=8"></script>
    <!-- js/opd.js keeps the host NAC handler etc.; loaded last as before. -->
    <script src="js/opd.js"></script>
    <script src="js/consultation.js"></script>
    <script src="../app/views/js/manage_orders.js"></script>
</body>

</html>
