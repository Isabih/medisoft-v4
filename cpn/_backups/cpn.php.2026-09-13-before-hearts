<!DOCTYPE html>
<html lang="en">
<?php
$client_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
$_SESSION['last_client_id'] = $client_id; // add this line

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();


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
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
include '../link.php';
include __DIR__ . '/../link_base_url.php';
include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Yellow') {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Red') {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
    exit;
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';
$discharged = isPatientDischarge($client_id, $date);
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/opd.js"></script>
    <link rel="stylesheet" href="../css/consultation.css">

    <script src="../transfert/js/referral.js"></script>
    <title>Medisoft CPN</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    .input_vitals {
        width: 55px;
        padding: 2px;
        border-radius: 5px;
        border: 1px solid #92f;
    }
    </style>
    <script>
    const base_url = "<?= BASE_URL ?>";
    const clientId = <?= json_encode($client_id) ?>;
    console.log("Client ID:", clientId);
    const serviceId = <?= json_encode((int) ($service ?? 0)) ?>;
    const date = <?= json_encode($date) ?>;
    </script>
</head>
<?php ?>

<body>
    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php
            require_once __DIR__ . '/sections/navbar.php';
            ?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                        <?php
                        require_once __DIR__ . '/sections/patient.php';
                        echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )';
                        $date_opd = $date;
                        $period = date('F-Y', strtotime($date));

                        // Display transfer info if service is 18
                        if (!empty($code)) {
                            $db = new Database();
                            $pdo = $db->connect();
                            if ($pdo) {
                                $transfer_query = "SELECT it.transfer_reason, s.service as from_service 
                                    FROM internal_transfers it 
                                    LEFT JOIN services s ON it.from_service_id = s.id 
                                    WHERE it.client_id = ?  
                                    ORDER BY it.created_at DESC LIMIT 1";
                                $stmt = $pdo->prepare($transfer_query);
                                $stmt->execute([$code]);
                                $transfer_row = $stmt->fetch(PDO::FETCH_ASSOC);

                                if ($transfer_row) {
                                    echo '<div class="mt-2 p-2 bg-warning rounded">';
                                    echo '<strong>Transfer Information:</strong><br>';
                                    echo 'From Service: ' . htmlspecialchars($transfer_row['from_service'] ?? 'Unknown') . '<br>';
                                    echo 'To Service: ' . htmlspecialchars($service_name) . '<br>';
                                    echo 'Reason: ' . htmlspecialchars($transfer_row['transfer_reason']);
                                    echo '</div>';
                                }
                            }
                        }
                        ?>
                    </div>
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row my-1 h6 bg-light border border-light p-2 rounded">
                            <?php include 'zone.php'; ?>
                            <div class="col-md-1 py-2 pl-4">
                                NC:
                                <input type="radio" name="nac_selection" id="pcm2"
                                    onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                                AC:
                                <input type="radio" name="nac_selection" id="pcm3"
                                    onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                                <script>
                                // Function to update NAC selection via API.
                                function updateNACSelection(selectedValue, date, client, service) {
                                    $.ajax({
                                        url: base_url + "../APIs/opd/updateNACSelection.php",
                                        type: "GET",
                                        data: "value=" + selectedValue +
                                            "&date=" + date +
                                            "&client=" + client +
                                            "&service=" + service +
                                            "&type=radio",
                                        success: function(response) {
                                            console.log("NAC selection updated: " + response.message);
                                        },
                                        error: function(jXHR, textStatus, errorThrown) {
                                            alert("Error updating NAC selection: " + errorThrown);
                                        }
                                    });
                                }

                                // On page load, retrieve the existing NAC selection and pre-check the radio button.
                                $(document).ready(function() {
                                    $.ajax({
                                        url: base_url + "../APIs/opd/updateNACSelection.php",
                                        type: "GET",
                                        data: "action=get" +
                                            "&date=" + "<?= $date_opd ?>" +
                                            "&client=" + "<?= $code ?>" +
                                            "&service=" + "<?= $service ?>",
                                        success: function(response) {
                                            if (response.status === 'success' && response
                                                .selected !== null) {
                                                $("input[name='nac_selection'][id='pcm" + response
                                                    .selected + "']").prop("checked", true);
                                            }
                                        },
                                        error: function(jXHR, textStatus, errorThrown) {
                                            console.log("Error retrieving NAC selection: " +
                                                errorThrown);
                                        }
                                    });
                                });
                                </script>
                            </div>
                            <?php include __DIR__ . '/./plaintes.php' ?>
                            <?php //include 'input_vitals.php'; 
                            ?>
                            <div class="col-md-2 py-2 pl-4">
                                Transferée par CHW:
                                Oui
                                <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
                                <script>
                                function updateChwTransfer(checked) {
                                    $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
                                        value: checked ? 1 : 0,
                                        client: clientId,
                                        service: serviceId,
                                        date: date
                                    }, function(response) {
                                        console.log("CHW transfer updated:", response);
                                    });
                                }

                                function fetchChwTransfer() {
                                    $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
                                        action: 'get',
                                        client: clientId,
                                        service: serviceId,
                                        date: date
                                    }, function(response) {
                                        if (response.status === 'success') {
                                            document.getElementById('chwCheckbox').checked = response
                                                .chwTransfer;
                                        }
                                    });
                                }

                                $(document).ready(function() {
                                    fetchChwTransfer();
                                });
                                </script>

                            </div>
                        </div>
                    </div>
                    <div class="row m-2 d-flex justify-content-between align-items-center rounded">
                        <div class="col-md-5 p-2 rounded text-center">
                            <?php  ?>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel"
                    aria-hidden="true">
                    <?php
                    require_once __DIR__ . '/sections/doctor-notes.php';
                    ?>
                </div>
                <?php
                require_once __DIR__ . '/../app/rhie/history_popup.php';
                // require_once __DIR__ . '/sections/CPN_followup.php';
                ?>

                <!-- Internal Orientation Modal -->
                <div class="modal fade" id="internalOrientationModal" tabindex="-1"
                    aria-labelledby="internalOrientationModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="internalOrientationModalLabel">Internal Orientation -
                                    Transfer Patient</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php
                                require_once __DIR__ . '/../link2.php';
                                $database = new Database();
                                $pdo = $database->connect();
                                ?>
                                <form id="transferReasonForm">
                                    <div class="mb-3">
                                        <label for="transferReason" class="form-label">Service to Transfer To:</label>
                                        <select name="to_service" id="toServiceSelect" class="form-control" required>
                                            <option value="">Select Service</option>
                                            <?php
                                            // Fetch services from database
                                            $stmt = $pdo->query("SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC");
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['service']) . '</option>';
                                            }
                                            ?>
                                        </select>
                                        <label for="transferReason" class="form-label">Transfer Reason</label>
                                        <textarea class="form-control" id="transferReason" name="reason" rows="4"
                                            placeholder="Enter reason for internal orientation..." required></textarea>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" onclick="submitTransferReason()">Submit
                                    Transfer</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-2">
                            <?php
                            echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
                            if ($_GET['service'] == 10) {
                                echo '';
                            } else {
                                echo '<font size=2 color=white>Should be in </font>' . $service_name;
                            }
                            echo '</span>';
                            ?>
                        </div>
                        <div class="col-md-9 d-flex justify-content-end flex-wrap">
                            <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                                (RHIE)</button>
                            <button class="btn btn-success position-relative m-2"
                                onclick="openAncWorklist()">Worklist</button>
                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">
                                Fiche MUSA
                            </a>
                            <a href="../cpn/sections/anc.php?client_id=<?= $code ?>date=<?= $date ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">
                                Fiche du cpn
                            </a>
                            <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">
                                Fiche du Patient
                            </a>
                            <a href="../anc_report.php" target="_blank" class="btn btn-secondary position-relative m-2">
                                ANC Report
                            </a>
                            <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            <button class="btn btn-info position-relative m-2">Edit</button>
                            <button class="btn btn-warning position-relative m-2"
                                onclick="openInternalOrientation()">Internal Orientation</button>
                            <button class="btn btn-warning position-relative m-2">Complete</button>

                            <script>
                            function openInternalOrientation() {
                                const clientId = '<?= $code ?>';
                                if (!clientId) {
                                    alert('Please select a patient first.');
                                    return;
                                }
                                $('#internalOrientationModal').modal('show');
                            }

                            function submitTransferReason() {
                                const reason = document.getElementById('transferReason').value.trim();

                                if (!reason) {
                                    alert('Please enter a transfer reason.');
                                    return;
                                }

                                const data = {
                                    client_id: '<?= $code ?>',
                                    from_service_id: '<?= $service ?>',
                                    to_service_id: document.getElementById('toServiceSelect').value,
                                    transfer_date: '<?= $date ?>',
                                    reason: reason
                                };

                                $.post(base_url + '../APIs/opd/internal_transfer.php', data)
                                    .done(function(response) {
                                        if (response.status === 'success') {
                                            alert('Patient transferred successfully!');
                                            $('#internalOrientationModal').modal('hide');
                                            location.reload();
                                        } else {
                                            alert('Transfer failed: ' + response.message);
                                        }
                                    })
                                    .fail(function() {
                                        alert('Error processing transfer.');
                                    });
                            }
                            </script>
                        </div>

                    </div>
                </div>
                <div class="col-md-12 mt-1 mx-1">
                    <div class="d-flex align-items-start">
                        <!-- SIDEBAR -->
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 22%;">

                            <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>
                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">
                                Consultation (drugs,acts,diag,..)
                            </button>
                            <?php if ($gender == 'F') { ?>
                            <!-- New: Patient Details -->
                            <button class="nav-link mb-1 " id="tab-patient-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-patient" type="button" role="tab" aria-controls="tab-patient"
                                aria-selected="true">
                                Patient Details
                            </button>

                            <!-- Consultation (ANC visit header + sub-sections) -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-consultation-tab"
                                data-bs-toggle="pill" data-bs-target="#tab-consultation" type="button" role="tab"
                                aria-controls="tab-consultation" aria-selected="false">
                                Consultation (ANC)
                            </button>

                            <!-- Investigations (Woman & Partner) -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-investigation-tab"
                                data-bs-toggle="pill" data-bs-target="#tab-investigation" type="button" role="tab"
                                aria-controls="tab-investigation" aria-selected="false">
                                Investigation
                            </button>

                            <!-- Treatment / Medication administration -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-treatment-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-treatment" type="button" role="tab" aria-controls="tab-treatment"
                                aria-selected="false">
                                Treatment
                            </button>

                            <!-- Consumables (Woman & Partner) -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-consumables-tab"
                                data-bs-toggle="pill" data-bs-target="#tab-consumables" type="button" role="tab"
                                aria-controls="tab-consumables" aria-selected="false">
                                Consumables
                            </button>

                            <!-- Follow-up (includes ultrasound, vitals, lab panel, education) -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-followup-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-followup" type="button" role="tab" aria-controls="tab-followup"
                                aria-selected="false">
                                Follow-up
                            </button>

                            <!-- Vaccination -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-vaccination-tab"
                                data-bs-toggle="pill" data-bs-target="#tab-vaccination" type="button" role="tab"
                                aria-controls="tab-vaccination" aria-selected="false">
                                TD Vaccination
                            </button>

                            <!-- Final Diagnosis -->
                            <!-- <button class="nav-link mb-1" id="tab-finaldx-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-finaldx" type="button" role="tab" aria-controls="tab-finaldx"
                                aria-selected="false">
                                Final Diagnosis
                            </button> -->

                            <!-- Discharge -->
                            <button class="nav-link mb-1 anc-protected-tab" id="tab-discharge-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-discharge" type="button" role="tab" aria-controls="tab-discharge"
                                aria-selected="false">
                                Discharge / Outcome
                            </button>
                            <?php } else { ?>
                            <div style="height: 540px;"></div>
                            <?php } ?>
                        </div>

                        <!-- CONTENT PANE -->
                        <div class="tab-content ms-3 bg-white p-2 rounded" id="v-pills-tabContent" style="width:78%;">

                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                                <div class="border border-danger mt-5 shadow rounded">
                                    <?php
                                    require_once __DIR__ . '/../app/views/manage_invoice.php';
                                    ?>
                                </div>
                            </div>

                            <!-- Patient Details -->
                            <div class="tab-pane fade show active" id="tab-patient" role="tabpanel"
                                aria-labelledby="tab-patient-tab">
                                <?php require_once '../anc/sections/patient_details.php'; ?>
                            </div>

                            <!-- Consultation (ANC) -->
                            <div class="tab-pane fade" id="tab-consultation" role="tabpanel"
                                aria-labelledby="tab-consultation-tab">
                                <?php require_once '../anc/sections/consultation.php'; ?>
                            </div>

                            <!-- Investigation -->
                            <div class="tab-pane fade" id="tab-investigation" role="tabpanel"
                                aria-labelledby="tab-investigation-tab">
                                <?php require_once '../anc/sections/investigation.php'; ?>
                            </div>

                            <!-- Treatment -->
                            <div class="tab-pane fade" id="tab-treatment" role="tabpanel"
                                aria-labelledby="tab-treatment-tab">
                                <?php require_once '../anc/sections/treatment.php'; ?>
                            </div>

                            <!-- Consumables -->
                            <div class="tab-pane fade" id="tab-consumables" role="tabpanel"
                                aria-labelledby="tab-consumables-tab">
                                <?php require_once '../anc/sections/consumables.php'; ?>
                            </div>

                            <!-- Follow-up -->
                            <div class="tab-pane fade" id="tab-followup" role="tabpanel"
                                aria-labelledby="tab-followup-tab">
                                <?php require_once '../anc/sections/followup.php'; ?>
                            </div>

                            <!-- Vaccination -->
                            <div class="tab-pane fade" id="tab-vaccination" role="tabpanel"
                                aria-labelledby="tab-vaccination-tab">
                                <?php require_once '../anc/sections/vaccination.php'; ?>
                            </div>

                            <!-- Final Diagnosis -->
                            <div class="tab-pane fade" id="tab-finaldx" role="tabpanel"
                                aria-labelledby="tab-finaldx-tab">
                                <?php require_once '../anc/sections/final_diagnosis.php'; ?>
                            </div>

                            <!-- Discharge -->
                            <div class="tab-pane fade" id="tab-discharge" role="tabpanel"
                                aria-labelledby="tab-discharge-tab">
                                <?php require_once '../anc/sections/discharge.php'; ?>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
            <!-- row -->
        </div>
    </div>
    </div>
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Define CLIENT_ID from PHP
const CLIENT_ID = <?php echo json_encode($client_id); ?>;

// Function to check patient details and disable tabs (moved outside DOMContentLoaded)
function checkPatientDetailsAndDisableTabs() {
    const clientId = <?php echo json_encode($client_id); ?>;
    if (!clientId) return;

    // Use the same API endpoint as ANC sections
    $.ajax({
        url: '../anc/api/anc_api.php',
        type: 'GET',
        data: {
            action: 'list',
            resource: 'anc_patient_details',
            patient_id: clientId
        },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success' && response.data && response.data.length > 0) {
                // Patient details exist - enable all tabs
                $('.anc-protected-tab').removeClass('disabled').removeAttr('disabled');
                $('.anc-protected-tab').css({
                    'opacity': '1',
                    'pointer-events': 'auto',
                    'color': ''
                });
                $('.anc-protected-tab').off('click.patientDetails');
                $('.anc-protected-tab').removeAttr('data-bs-toggle data-bs-target');
                $('.anc-protected-tab').attr('data-bs-toggle', 'pill');
                $('.anc-protected-tab').each(function() {
                    const target = $(this).attr('id').replace('-tab', '');
                    $(this).attr('data-bs-target', '#' + target);
                });
            } else {
                // No patient details - disable protected tabs
                $('.anc-protected-tab').addClass('disabled').attr('disabled', true);
                $('.anc-protected-tab').css({
                    'opacity': '0.5',
                    'pointer-events': 'none',
                    'color': '#6c757d'
                });
                // Remove Bootstrap tab functionality
                $('.anc-protected-tab').removeAttr('data-bs-toggle data-bs-target');

                // Add click handler to show message and prevent tab switching
                $('.anc-protected-tab').off('click.patientDetails').on('click.patientDetails', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    alert(
                        'Patient detail of pregnant woman needed. Please fill the Patient Details tab.'
                    );
                    return false;
                });
            }
        },
        error: function() {
            // On error, disable tabs as safety measure
            $('.anc-protected-tab').addClass('disabled').attr('disabled', true);
            $('.anc-protected-tab').css({
                'opacity': '0.5',
                'pointer-events': 'none',
                'color': '#6c757d'
            });
            $('.anc-protected-tab').removeAttr('data-bs-toggle data-bs-target');
        }
    });
}

// Global function to refresh tab protection
window.refreshTabProtection = function() {
    checkPatientDetailsAndDisableTabs();
};

// Check discharge status and disable inputs if discharged
if (typeof ancCheckDischargeAndDisable === 'function') {
    ancCheckDischargeAndDisable();
}

// Check patient details and disable protected tabs if not provided
checkPatientDetailsAndDisableTabs();

// Initial check on page load
$(document).ready(function() {
    checkPatientDetailsAndDisableTabs();
});

document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('#v-pills-tab button');
    const tabContent = document.getElementById('v-pills-tabContent');
    const urlParams = new URLSearchParams(window.location.search);
    const clientId = urlParams.get('client_id');

    // Store current client_id to compare changes
    const storedClientId = localStorage.getItem('activeClientId');

    // If client_id changed, reset the active tab
    if (storedClientId !== clientId) {
        localStorage.removeItem('activeTabId');
        localStorage.setItem('activeClientId', clientId);
    }

    // Function to set active tab
    function setActiveTab(tabId) {
        const tabButton = document.getElementById(tabId + '-tab');
        const tabPane = document.getElementById(tabId);

        if (tabButton && tabPane) {
            // Remove active from all buttons and panes
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });

            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('show', 'active');
            });

            // Add active to the selected button and pane
            tabButton.classList.add('active');
            tabButton.setAttribute('aria-selected', 'true');
            tabPane.classList.add('show', 'active');
        }
    }

    // On page load, check for a stored active tab
    const storedActiveTabId = localStorage.getItem('activeTabId');
    if (storedActiveTabId) {
        setActiveTab(storedActiveTabId);
    } else if (clientId) {
        // Default to Consultation tab if client_id is present
        setActiveTab('v-pills-home');
        localStorage.setItem('activeTabId', 'v-pills-home');
    } else {
        // Default fallback if no tab or client_id
        setActiveTab('v-pills-home');
    }

    // Add event listener for tab clicks
    tabButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Check if this is a protected tab and if it's disabled
            if (this.classList.contains('anc-protected-tab') && this.classList.contains(
                    'disabled')) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                alert(
                    'Patient detail of pregnant woman needed. Please fill the Patient Details tab.'
                );
                return false;
            }
            const targetTabId = this.getAttribute('data-bs-target');
            if (targetTabId) {
                localStorage.setItem('activeTabId', targetTabId.substring(1)); // remove #
            }
        });
    });


});
</script>





<!-- ===== ANC Worklists modal (added 2026-08-13, repointed 2026-08-16) =====
     Near-fullscreen Bootstrap modal embedding the ANC module served from
     /hie/medisoft/anc_worklist/ (PHP + MySQL build), lazy-loaded on first open
     and kept alive after close so reopening is instant.
     Revert: restore cpn/_backups/cpn.php.2026-08-16-before-anc_worklist-path -->
<div class="modal fade" id="ancWorklistModal" tabindex="-1" aria-labelledby="ancWorklistModalLabel" aria-hidden="true">
    <div class="modal-dialog" style="width:96vw;max-width:96vw;height:94vh;margin:3vh auto;">
        <div class="modal-content" style="height:100%;border-radius:10px;overflow:hidden;">
            <div class="modal-header py-2" style="background:#1B3B6F;color:#fff;">
                <h5 class="modal-title" id="ancWorklistModalLabel" style="font-size:15px;">
                    ANC Actionable Worklists
                </h5>
                <button type="button" class="ms-auto" aria-label="Close"
                    onclick="$(&#39;#ancWorklistModal&#39;).modal(&#39;hide&#39;)"
                    style="background:#E63946;color:#fff;border:0;border-radius:6px;font-size:13px;font-weight:700;padding:7px 16px;cursor:pointer;margin-left:auto;">
                    &#10005;&nbsp; Close</button>
            </div>
            <div class="modal-body p-0" style="height:calc(100% - 46px);">
                <iframe id="ancWorklistFrame" data-src="/hie/medisoft/anc_worklist/" title="ANC Worklists"
                    style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>
<script>
function openAncWorklist() {
    var frame = document.getElementById('ancWorklistFrame');
    if (!frame.getAttribute('src')) {
        frame.setAttribute('src', frame.getAttribute('data-src') + '?_=' + Date.now()); // lazy-load once, cache-proof
    }
    $('#ancWorklistModal').modal('show');
}
</script>
</html>
