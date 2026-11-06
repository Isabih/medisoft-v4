<!DOCTYPE html>
<html lang="en">
<?php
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
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="js/opd.js"></script>
    <link rel="stylesheet" href="../css/consultation.css">

    <script src="../transfert/js/referral.js"></script>
    <title>Medisoft NCDs</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    @keyframes blinkWarning {
        0% {
            background-color: #dc3545;
            color: #fff;
        }

        50% {
            background-color: #ffc107;
            color: #000;
        }

        100% {
            background-color: #dc3545;
            color: #fff;
        }
    }

    .blink-warning {
        animation: blinkWarning 1.2s infinite;
        border-color: transparent;
    }
    </style>
    <script>
    const base_url = "<?= BASE_URL ?>";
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
						$date_opd = $date;
						$period = date('F-Y', strtotime($date));
						?>
                    </div>
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="d-flex flex-wrap align-items-center gap-2 p-2">
                            <label class="h6 bg-light border border-light p-2 rounded mb-0">
                                <?php include_once(__DIR__ . '/../app/views/ncds_form.php'); ?>
                            </label>
                        </div>
                    </div>

                    <div class="row m-2 d-flex justify-content-between align-items-center rounded">
                        <?php include './plaintes.php' ?>
                        <div class="col-md-5 p-2 rounded text-center">
                            <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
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
				require_once __DIR__ . '/sections/ncds_followup.php';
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
                                <form id="transferReasonForm">
                                    <div class="mb-3">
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
								echo 'NCDs';
							} else {
								echo '<font size=2 color=white>Should be in </font>' . $service_name;
							}
							echo '</span>';
							?>
                        </div>
                        <div class="col-md-9 d-flex justify-content-end flex-wrap">
                            <button id="digitalVitalBtn" class="btn btn-outline-secondary position-relative m-2"
                                data-bs-toggle="modal" data-bs-target="#digitalVitalModal" style="display:none;">
                                Digital Vital Sign </button>

                            <a href="../ncds_report.php?service=<?= $service ?>" target="_blank"
                                class="btn btn-primary position-relative m-2">
                                Registers
                            </a>

                            <a href="reports/reports.php?service=<?= $service ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">
                                Reports
                            </a>
                            <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                                (RHIE)</button>
                            <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">NCDs
                                Follow Up</button>
                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">
                                Fiche MUSA
                            </a>
                            <a href="../fiche_display2.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">
                                Fiche du Patient
                            </a>
                            <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            <button class="btn btn-info position-relative m-2" hidden>Edit</button>
                            <button class="btn btn-warning position-relative m-2"
                                onclick="openInternalOrientation()">Internal Orientation</button>
                            <form action="../app/views/complete_token.php" method="post">
                                <input type="hidden" name="client_id" value="<?= $code ?>">
                                <input type="hidden" name="date" value="<?= $date ?>">
                                <input type="hidden" name="service" value="<?= $service ?>">
                                <button type="submit" name="completed" class="btn btn-warning position-relative m-2">
                                    Complete
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
                <div class="col-md-12 mt-1 mx-1 ">
                    <div class="d-flex align-items-start">
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 20%;">
                            <div class="nav-link mb-1 p-2"><?php was_here(); ?></div>
                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">
                                Consultation (drugs,acts,diag,..)
                            </button>
                            <button class="nav-link mb-1" id="v-GroupName1Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName1Div" type="button" role="tab"
                                aria-controls="v-GroupName1Div" aria-selected="false">
                                Patient Dashboard
                            </button>
                            <button class="nav-link mb-1" id="v-GroupName2Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName2Div" type="button" role="tab"
                                aria-controls="v-GroupName2Div" aria-selected="false">
                                Nurse Dashboard
                            </button>
                            <button class="nav-link mb-1" id="v-GroupName3Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName3Div" type="button" role="tab"
                                aria-controls="v-GroupName3Div" aria-selected="false">
                                Appointment
                            </button>
                            <button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName4Div" type="button" role="tab"
                                aria-controls="v-GroupName4Div" aria-selected="false">
                                Set Appointment
                            </button>
                            <button class="nav-link mb-1" id="v-GroupName5Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName5Div" type="button" role="tab"
                                aria-controls="v-GroupName5Div" aria-selected="false">
                                Set NCDs Drugs
                            </button>
                        </div>
                        <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 80%;">
                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php
								require_once __DIR__ . '/../app/views/manage_consult.php';
								?>

                                <div class="border border-danger mt-5 shadow rounded">
                                    <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                                </div>
                                <?php
                                    /* Cash / Irembo payment (rules in app/api/pay_visit.php). Read from the URL: the partials above overwrite $code and $service. */
                                    $hzpClient = (int) ($_GET['client_id'] ?? 0);
                                    $hzpDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
                                    $hzpService = (int) ($_GET['service'] ?? 0);
                                    if ($hzpClient > 0 && $hzpService > 0): ?>
                                    <link rel="stylesheet" href="../care/css/pay-panel.css?v=<?= @filemtime(__DIR__ . '/../care/css/pay-panel.css') ?: 1 ?>">
                                    <div id="hzPayPanel" class="hzp" data-client="<?= $hzpClient ?>" data-date="<?= htmlspecialchars($hzpDate) ?>" data-service="<?= $hzpService ?>" data-api="../app/api/"></div>
                                    <script src="../care/js/pay-panel.js?v=<?= @filemtime(__DIR__ . '/../care/js/pay-panel.js') ?: 1 ?>"></script>
                                <?php endif; ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel"
                                aria-labelledby="v-GroupName1Div-tab" style="height: auto;">
                                <section class="questions">
                                    <?php include  __DIR__ . '/patient-dashboard.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-GroupName2Div-tab" style="height: auto;">
                                <section class="questions">
                                    <div class="row">
                                        <?php include  __DIR__ . '/nurse-dashboard.php' ?>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-GroupName3Div-tab" style="height: auto;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <?php include  __DIR__ . '/appoitment.php' ?>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel"
                                aria-labelledby="v-GroupName4Div-tab" style="height: 680px;overflow-x: hidden;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <?php include  __DIR__ . '/appointments/set-appointment.php' ?>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
                                aria-labelledby="v-GroupName5Div-tab" style="height: 680px;overflow-x: hidden;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <?php include  __DIR__ . '/drugs.php' ?>
                                        </div>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="digitalVitalModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Digital Vital Signs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-0" style="height:75vh;">
                    <iframe id="digitalVitalFrame" src="" style="width:100%; height:100%; border:0;"></iframe>
                </div>

            </div>
        </div>
    </div>
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const urlParams = new URLSearchParams(window.location.search);
const clientId = urlParams.get('client_id');
const date = urlParams.get('date');

const btn = document.getElementById('digitalVitalBtn');
const iframe = document.getElementById('digitalVitalFrame');

if (clientId && date) {
    fetch(base_url + `../app/api/zakhealth/check_pending_vitals.php?client_id=${clientId}&date=${date}`)
        .then(res => res.json())
        .then(res => {
            if (res.has_pending) {
                btn.style.display = 'inline-block';
                btn.classList.add('blink-warning');

                iframe.src = base_url + `../vitals/zakhealth.php?patient_id=${clientId}&date=${date}`;
            }
        });
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('#v-pills-tab button');
    const tabContent = document.getElementById('v-pills-tabContent');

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
    } else {
        // If no tab is stored, ensure the default one is active
        setActiveTab('v-pills-home');
    }

    // Add event listener for tab clicks
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTabId = this.getAttribute('data-bs-target').substring(
                1); // Remove the '#'
            localStorage.setItem('activeTabId', targetTabId);
        });
    });
});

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
                location.reload();   // 2 Nov 2026: the old target opd/internal-transfer.php does not exist (404 after a successful transfer)
            } else {
                alert('Transfer failed: ' + response.message);
            }
        })
        .fail(function() {
            alert('Error processing transfer.');
        });
}
</script>

</html>