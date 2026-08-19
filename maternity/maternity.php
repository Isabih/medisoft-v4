<!DOCTYPE html>
<html lang="en">
<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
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
////////////////////////
$date    = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code    = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'] ?? null;


include '../link.php';
include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link2.php'; // uses your Database class

include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
include __DIR__ . '../services/orientation.php';

$patient_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service_name = htmlspecialchars($client['service']);
include 'php/fun-opd.php';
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
    <link rel="stylesheet" href="../labour-guide/labour.css">
    <link rel="stylesheet" href="css/accordion.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../app/views/js/manage_consult.js"></script>

    <script src="js/opd.js"></script>
    <link rel="stylesheet" href="../css/consultation.css">

    <script src="../transfert/js/referral.js"></script>
    <title>Medisoft Maternity</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    .mini-feedback {
        font-size: 12px;
    }

    .ts-dropdown {
        background-color: white !important;
        border: 1px solid #ccc;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
        z-index: 1050 !important;
        /* Do NOT override position */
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
    </script>
</head>

<body>
    <!-- Hidden context for JS (used by auto-save/retrieve) -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($code ?? '') ?>">
    <input type="hidden" id="service" value="<?= htmlspecialchars($service ?? '') ?>">
    <input type="hidden" id="record_date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                        <?php
						require_once __DIR__ . '/sections/patient.php';
						$date_opd = $date;
						$period = date('F-Y', strtotime($date));
						echo ', <div class="mt-1">Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )</div>';

						// Display transfer info if service is 18
						if ($service == 18 && !empty($code)) {
							$db = new Database();
							$pdo = $db->connect();
							if ($pdo) {
								$transfer_query = "SELECT it.transfer_reason, s.service as from_service 
												  FROM internal_transfers it 
												  LEFT JOIN services s ON it.from_service_id = s.id 
												  WHERE it.client_id = ? AND it.to_service_id = 18 
												  ORDER BY it.created_at DESC LIMIT 1";
								$stmt = $pdo->prepare($transfer_query);
								$stmt->execute([$code]);
								$transfer_row = $stmt->fetch(PDO::FETCH_ASSOC);

								if ($transfer_row) {
									echo '<div class="mt-2 p-2 bg-warning rounded">';
									echo '<strong>Transfer Information:</strong><br>';
									echo 'From Service: ' . htmlspecialchars($transfer_row['from_service'] ?? 'Unknown') . '<br>';
									echo 'Reason: ' . htmlspecialchars($transfer_row['transfer_reason']);
									echo '</div>';
								}
							}
						}
						?>
                    </div>

                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row my-1 h6 bg-light border border-light p-2 rounded">
                            <?php
							include 'zone.php';
							if (!empty($client)) {
								include __DIR__ . '/./plaintes.php';
							} else echo "";

							?>
                            <div class="col-md-2 py-2 pl-4">
                                Transferée par CHW:
                                Oui
                                <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
                                <script>
                                function updateChwTransfer(checked) {
                                    $.get(base_url + `APIs/pcm/updateChwTransfer.php`, {
                                        value: checked ? 1 : 0,
                                        client: clientId,
                                        service: serviceId,
                                        date: date
                                    }, function(response) {
                                        console.log("CHW transfer updated:", response);
                                    });
                                }

                                function fetchChwTransfer() {
                                    $.get(base_url + `APIs/pcm/updateChwTransfer.php`, {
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
                        <? php; ?>
                        <div class="col-md-5 p-2 rounded text-center">
                            <?php
							?>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel"
                    aria-hidden="true">
                    <?php require_once __DIR__ . '/sections/doctor-notes.php'; ?>
                </div>

                <?php
				require_once __DIR__ . '/../app/rhie/history_popup.php';
				// require_once __DIR__ . '/sections/followup.php';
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
                                        <label for="transferReason" class="form-label">Transfer
                                            Reason:</label>
                                        <textarea class="form-control" id="transferReason" name="reason"
                                            rows="4" placeholder="Enter reason for internal orientation..."
                                            required></textarea>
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
							if (($_GET['service'] ?? null) == 10) {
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
                            <!-- <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">Follow Up</button> -->
                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">Fiche MUSA</a>
                            <!-- <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">Fiche du Mate</a> -->
                            <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">Fiche du Patient</a>
                            <a href="sections/labour_care_guide.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">Fiche du Maternite</a>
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
                                    to_service_id: 18,
                                    transfer_date: '<?= $date ?>',
                                    reason: reason
                                };

                                $.post(base_url + 'APIs/opd/internal_transfer.php', data)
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
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 20%;">
                            <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">
                                Consultation (drugs,acts,diag,..)
                            </button>
                            <!-- Mother Dashboard -->
                            <button class="nav-link mb-1" id="v-mothers-details-tab" data-bs-toggle="pill"
                                data-bs-target="#v-mothers-details" type="button" role="tab"
                                aria-controls="v-mothers-details" aria-selected="false">
                                Mother's Details
                            </button>
                            <button class="nav-link mb-1" id="v-hospital-tab" data-bs-toggle="pill"
                                data-bs-target="#v-hospital" type="button" role="tab" aria-controls="v-hospital"
                                aria-selected="false">
                                Hospitalization
                            </button>


                            <button class="nav-link mb-1" id="v-delivery-tab" data-bs-toggle="pill"
                                data-bs-target="#v-delivery" type="button" role="tab" aria-controls="v-delivery"
                                aria-selected="false">
                                Delivery
                            </button>
                            <button class="nav-link mb-1" id="v-investigation-tab" data-bs-toggle="pill"
                                data-bs-target="#v-investigation" type="button" role="tab"
                                aria-controls="v-investigation" aria-selected="false">
                                Investigation
                            </button>
                            <button class="nav-link mb-1" id="v-treatment-tab" data-bs-toggle="pill"
                                data-bs-target="#v-treatment" type="button" role="tab" aria-controls="v-treatment"
                                aria-selected="false">
                                Treatment
                            </button>
                            <button class="nav-link mb-1" id="v-consumable-tab" data-bs-toggle="pill"
                                data-bs-target="#v-consumable" type="button" role="tab" aria-controls="v-consumable"
                                aria-selected="false">
                                Consumable
                            </button>

                            <button class="nav-link mb-1" id="v-newborn-tab" data-bs-toggle="pill"
                                data-bs-target="#v-newborn" type="button" role="tab" aria-controls="v-newborn"
                                aria-selected="false">
                                Newborn Details
                            </button>



                            <button class="nav-link mb-1" id="v-postnatals-tab" data-bs-toggle="pill"
                                data-bs-target="#v-postnatals" type="button" role="tab" aria-controls="v-postnatals"
                                aria-selected="false">
                                Postnatal Consultation
                            </button>
                            <!--progress Note-->
                            <button class="nav-link mb-1" id="v-pronote-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pronote" type="button" role="tab" aria-controls="v-pronote"
                                aria-selected="false">
                                progress Note
                            </button>

                            <button class="nav-link mb-1" id="v-discharge-tab" data-bs-toggle="pill"
                                data-bs-target="#v-discharge" type="button" role="tab" aria-controls="v-discharge"
                                aria-selected="false">
                                Discharge
                            </button>


                            <div id="fpFeedFeedback" class="mini-feedback mt-2"></div>
                        </div>

                        <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 100%;">
                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
                                <div class="border border-danger mt-5 shadow rounded">
                                    <?php
									require_once __DIR__ . '/../app/views/manage_invoice.php';
									?>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="v-discharge" role="tabpanel"
                                aria-labelledby="v-discharge-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/discharge.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-postnatals" role="tabpanel"
                                aria-labelledby="v-postnatals-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/postnatals.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-mother" role="tabpanel" aria-labelledby="v-mother-tab"
                                style="height: auto;">
                                <section class="questions"><?php include './mother_dashboard.php' ?></section>
                            </div>

                            <div class="tab-pane fade" id="v-mothers-details" role="tabpanel"
                                aria-labelledby="v-mothers-details-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/mothers-details.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-hospital" role="tabpanel" aria-labelledby="v-hospital-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/hospitalization.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-delivery" role="tabpanel" aria-labelledby="v-delivery-tab"
                                style="height: auto;">

                                <section class="questions"><?php include '../labour-guide/delivery.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-investigation" role="tabpanel"
                                aria-labelledby="v-investigation-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/investigation.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-treatment" role="tabpanel"
                                aria-labelledby="v-treatment-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/treatments.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-consumable" role="tabpanel"
                                aria-labelledby="v-consumable-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/consumable.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-newborn" role="tabpanel" aria-labelledby="v-newborn-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/newborn.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-postnatal" role="tabpanel"
                                aria-labelledby="v-postnatal-tab" style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/postnatal.php' ?></section>
                            </div>
                            <div class="tab-pane fade" id="v-pronote" role="tabpanel" aria-labelledby="v-pronote-tab"
                                style="height: auto;">
                                <section class="questions"><?php include '../labour-guide/progress_note.php' ?>
                                </section>
                            </div>
                            <div class="border border-danger mt-5 shadow rounded">
                                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <!-- /row -->
        </div> <!-- /card-body -->
    </div> <!-- /container-fluid -->

</body>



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

    // --- Show global confirmation message ---
    const showConfirmationMessage = (message, type = 'success') => {
        if (!confirmationEl) return;
        confirmationEl.textContent = message;
        confirmationEl.className = `alert alert-${type}`;
        confirmationEl.classList.remove('d-none');

        setTimeout(() => confirmationEl.classList.add('d-none'), 5000);
    };

    // --- Show saved badge next to input ---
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

    // --- Update global section badge ---
    const updateSectionBadge = (status = 'Saved', type = 'success') => {
        if (!sectionBadge) return;
        sectionBadge.textContent = status;
        sectionBadge.className = `badge bg-${type}`;
        sectionBadge.style.transition = 'opacity 1s';
        sectionBadge.style.opacity = '1';

        // Optional: fade back to neutral after 3s
        setTimeout(() => {
            sectionBadge.style.opacity = '0.6';
        }, 3000);
    };

    // --- Calculate EDD & Gestational Age ---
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

    // --- Save a field ---
    const saveField = async (field, value, inputEl) => {
        if (!patientId) return;

        try {
            const response = await fetch(ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    patient_id: patientId,
                    field,
                    value
                })
            });

            const result = await response.json();

            if (result.ok) {
                savedData[field] = value;
                showSavedBadge(inputEl, 'Saved');
                showConfirmationMessage(`"${field}" saved successfully!`);
                updateSectionBadge('Saved', 'success'); // update section badge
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

    // --- Bind blur event ---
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

            // Update LMP-dependent fields automatically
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

<style>
.saved-badge {
    font-size: 0.8rem;
    pointer-events: none;
    z-index: 10;
}
</style>



<!-- hospitalization -->
<script>
function bindAutosaveListeners() {
    document.querySelectorAll('.autosave').forEach(input => {
        if (!input.dataset.bound) {
            input.dataset.bound = "true"; // prevent re-binding

            input.addEventListener('blur', function() {
                const field = this.dataset.field;
                const value = this.value.trim();
                if (!field || value === '') return;

                const patientId = document.getElementById('patient_id')?.value;
                if (!patientId) return;

                fetch('../labour-guide/save_field_maternity.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            patient_id: patientId,
                            field,
                            value
                        })
                    }).then(res => res.json())
                    .then(data => {
                        if (data.ok) {
                            console.log(`✅ Saved ${field}: ${value}`);
                        } else {
                            console.error(`❌ Failed to save ${field}:`, data.error);
                        }
                    }).catch(err => {
                        console.error('🚨 Error during autosave:', err);
                    });
            });
        }
    });
}

// Bind on page load
document.addEventListener('DOMContentLoaded', () => {
    bindAutosaveListeners();
    updateTableJsonFields();
});
</script>

<!-- newborn -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const showFormBtn = document.getElementById('showNewbornFormBtn');
    const formCard = document.getElementById('newbornAddForm');
    const saveBtn = document.getElementById('saveNewbornRecordBtn');
    const cancelBtn = document.getElementById('cancelNewbornFormBtn');
    const tableBody = document.getElementById('newbornTableBody');
    const patientId = document.getElementById('patient_id').value.trim();
    let editingId = null; // Track record being edited

    // --- Load newborn records ---
    async function loadNewborns() {
        if (!patientId) return;

        try {
            const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
            const data = await res.json();

            if (data.status === 'success') {
                tableBody.innerHTML = '';

                data.data.forEach((nb, i) => {
                    // Map numeric values to text if needed
                    const sexText = nb.newborn_sex_text ?? (nb.newborn_sex == 1 ? 'Female' : nb
                        .newborn_sex == 2 ? 'Male' : '');
                    const stateText = nb.newborn_state_text ?? (nb.newborn_state == 1 ? 'Alive' : nb
                        .newborn_state == 2 ? 'Stillborn' : '');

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
        } catch (err) {
            console.error('Error loading newborns:', err);
        }
    }



    // --- Attach edit/delete button actions ---
    function attachRowActions() {
        tableBody.querySelectorAll('.edit-btn').forEach(btn =>
            btn.addEventListener('click', () => editRecord(btn.dataset.id))
        );
        tableBody.querySelectorAll('.delete-btn').forEach(btn =>
            btn.addEventListener('click', () => deleteRecord(btn.dataset.id))
        );
    }

    // --- Edit a record ---
    async function editRecord(id) {
        try {
            const res = await fetch(`../labour-guide/fetch_newborns.php?patient_id=${patientId}`);
            const all = await res.json();
            const record = all.data.find(r => r.id == id);
            if (!record) return;

            editingId = id;

            // Map PHP keys to form data-field attributes
            const fieldMap = {
                date_time_delivery: 'date_time_delivery',
                newborn_names: 'names',
                newborn_sex: 'sex',
                newborn_state: 'state_newborn',
                newborn_height_cm: 'height',
                newborn_weight_kg: 'weight',
                apgar_1: 'apgar_1',
                apgar_5: 'apgar_5',
                apgar_10: 'apgar_10',
                outcome_newborn: 'outcome_newborn',
                skin_after_birth: 'skin_after_birth',
                resuscitation_action: 'resuscitation_action',
                resuscitation_cry_5: 'resuscitation_cry_5',
                congenital_malformation: 'congenital_malformation',
                specification_malformation: 'specification_malformation',
                cleft_palate: 'cleft_palate',
                breast_fed_1hour: 'breast_fed_1hour',
                vit_k_delivery: 'vit_k_delivery',
                observation_24: 'observation_24',
                cry_birth: 'cry_birth',
                condition_birth: 'condition_birth',
                death_within_30: 'death_within_30'
            };

            document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
                const field = el.getAttribute('data-field');
                const sourceKey = Object.keys(fieldMap).find(k => fieldMap[k] === field) || field;
                let value = record[sourceKey] ?? '';

                // Correctly format datetime for datetime-local input
                if (field === 'date_time_delivery' && value) {
                    // value from DB is like "2025-10-28 14:30:00"
                    value = value.split('.')[0].replace(' ', 'T').slice(0,
                        16); // "2025-10-28T14:30"
                }

                // Convert weight to grams for the form if needed
                if (field === 'weight' && value) value = value * 1000;

                el.value = value;
            });

            handleConditionalFields(record); // existing conditional logic
            saveBtn.innerHTML = '<i class="bi bi-save"></i> Update Record';
            showFormBtn.disabled = true;
            formCard.style.display = 'block';

        } catch (err) {
            console.error('Error editing record:', err);
        }
    }


    // --- Delete a record ---
    async function deleteRecord(id) {
        if (!confirm('Are you sure you want to delete this newborn record?')) return;
        try {
            const res = await fetch('../labour-guide/save_newborn_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete_record',
                    id
                })
            });
            const response = await res.json();
            if (response.status === 'success') loadNewborns();
            else alert('Error deleting record: ' + response.message);
        } catch (err) {
            console.error('Error deleting record:', err);
        }
    }

    // --- Save or update a record ---
    saveBtn.addEventListener('click', async () => {
        const data = {};
        document.querySelectorAll('#newbornForm [data-field]').forEach(el => {
            data[el.getAttribute('data-field')] = el.value || null; // Allow nulls
        });

        // Convert weight to kg for DB if filled
        if (data.weight) data.weight = parseFloat(data.weight) / 1000;

        const payload = editingId ? {
            action: 'update_record',
            id: editingId,
            data
        } : {
            action: 'save_new_record',
            patient_id: patientId,
            data
        };

        try {
            const res = await fetch('../labour-guide/save_newborn_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const response = await res.json();
            if (response.status === 'success') {
                await loadNewborns();
                resetForm();
            } else {
                alert('Error: ' + response.message);
            }
        } catch (err) {
            console.error('Error saving record:', err);
        }
    });

    // --- Cancel editing ---
    cancelBtn.addEventListener('click', resetForm);

    function resetForm() {
        editingId = null;
        document.getElementById('newbornForm').reset();
        formCard.style.display = 'none';
        showFormBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-save"></i> Save Record';
    }

    // --- Show form for new record ---
    showFormBtn.addEventListener('click', () => {
        formCard.style.display = 'block';
        showFormBtn.disabled = true;
    });

    // --- Handle conditional fields visibility ---
    function handleConditionalFields(record = {}) {
        // Map newborn_state numeric values to labels
        const stateMap = {
            1: 'Alive',
            2: 'Stillborn'
        };
        const state = stateMap[record.newborn_state] || '';

        // Show/hide containers based on newborn_state
        document.getElementById('conditionAtBirthContainer').style.display = (state === 'Alive') ? 'block' :
            'none';
        document.getElementById('deathWithin30MinContainer').style.display = (state === 'Stillborn') ? 'block' :
            'none';

        // Show/hide congenitalSpecifyContainer based on congenital_malformation
        const congenitalYes = record.congenital_malformation === 1;
        document.getElementById('congenitalSpecifyContainer').style.display = congenitalYes ? 'block' : 'none';

        // List of other yes/no fields and their containers (update with your actual container IDs)
        const yesNoFields = [{
                field: 'skin_after_birth',
                container: 'skinAfterBirthContainer'
            },
            {
                field: 'cry_birth',
                container: 'cryAtBirthContainer'
            },
            {
                field: 'resuscitation_action',
                container: 'resuscitationActionContainer'
            },
            {
                field: 'resuscitation_cry_5',
                container: 'resuscitationCry5Container'
            },
            {
                field: 'breast_fed_1hour',
                container: 'breastFed1hrContainer'
            },
            {
                field: 'vit_k_delivery',
                container: 'vitKDeliveryContainer'
            },
            {
                field: 'observation_24',
                container: 'observation24Container'
            },
            {
                field: 'death_within_30',
                container: 'deathWithin30Container'
            } // if applicable
        ];

        yesNoFields.forEach(item => {
            const value = record[item.field] === 1; // true if yes
            const el = document.getElementById(item.container);
            if (el) {
                el.style.display = value ? 'block' : 'none';
            }
        });
    }


    // --- Initial load ---
    loadNewborns();
});
</script>





<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>