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
	$date = $client['date'] ?? date('Y-m-d');
	header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
	exit;
} elseif ($client['age_group'] == 'Yellow') {
	$service = $client['service_id'];
	$date = $client['date'] ?? date('Y-m-d');
	header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
	exit;
} elseif ($client['age_group'] == 'Red') {
	$service = $client['service_id'];
	$date = $client['date'] ?? date('Y-m-d');
	header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
	exit;
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';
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
											url: base_url + "APIs/opd/updateNACSelection.php",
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
											url: base_url + "APIs/opd/updateNACSelection.php",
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
							<?php include 'input_vitals.php'; ?>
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
												document.getElementById('chwCheckbox').checked = response.chwTransfer;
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
						<?php include __DIR__ . '/./plaintes.php' ?>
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
				require_once __DIR__ . '/sections/CPN_followup.php';
				?>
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
							<a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
								class="btn btn-secondary position-relative m-2">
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
							<button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
								data-bs-target="#drsNoteModal">Dr's Note</button>
							<button class="btn btn-info position-relative m-2">Edit</button>
							<button class="btn btn-warning position-relative m-2">Complete</button>
						</div>

					</div>
				</div>
				<div class="col-md-12 mt-1 mx-1">
          <div class="d-flex align-items-start">
            <!-- SIDEBAR -->
            <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded"
                 id="v-pills-tab" role="tablist" aria-orientation="vertical" style="width: 22%;">

              <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

              <!-- 0. General OPD -->
              <button class="nav-link mb-1 active" id="tab-consultation-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-consultation" type="button" role="tab"
                      aria-controls="tab-consultation" aria-selected="true">
                Consultation (drugs, acts, diag)
              </button>

              <!-- 1. Pregnancy (anc_pregnancy) -->
              <button class="nav-link mb-1" id="tab-pregnancy-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-pregnancy" type="button" role="tab"
                      aria-controls="tab-pregnancy" aria-selected="false">
                Pregnancy Summary
              </button>

              <!-- 2. Visits (anc_visit) -->
              <button class="nav-link mb-1" id="tab-visits-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-visits" type="button" role="tab"
                      aria-controls="tab-visits" aria-selected="false">
                ANC Contacts / Visits
              </button>

              <!-- 3. Ultrasound (anc_ultrasound) -->
              <button class="nav-link mb-1" id="tab-ultrasound-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-ultrasound" type="button" role="tab"
                      aria-controls="tab-ultrasound" aria-selected="false">
                Ultrasound
              </button>

              <!-- 4. Vital signs (anc_vital_signs) -->
              <button class="nav-link mb-1" id="tab-vitals-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-vitals" type="button" role="tab"
                      aria-controls="tab-vitals" aria-selected="false">
                Vital Signs
              </button>

              <!-- 5. Labs (anc_lab_request / anc_lab_result) -->
              <button class="nav-link mb-1" id="tab-labs-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-labs" type="button" role="tab"
                      aria-controls="tab-labs" aria-selected="false">
                Laboratory Exams
              </button>

              <!-- 6. Screening (anc_screening) -->
              <button class="nav-link mb-1" id="tab-screening-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-screening" type="button" role="tab"
                      aria-controls="tab-screening" aria-selected="false">
                Baseline Screening
              </button>

              <!-- 7. Preventive (anc_preventive_measures) -->
              <button class="nav-link mb-1" id="tab-preventive-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-preventive" type="button" role="tab"
                      aria-controls="tab-preventive" aria-selected="false">
                Preventive Measures
              </button>

              <!-- 8. Health Education (anc_health_education) -->
              <button class="nav-link mb-1" id="tab-education-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-education" type="button" role="tab"
                      aria-controls="tab-education" aria-selected="false">
                Health Education
              </button>

              <!-- 9. Vaccination (anc_vaccination_td) -->
              <button class="nav-link mb-1" id="tab-vaccination-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-vaccination" type="button" role="tab"
                      aria-controls="tab-vaccination" aria-selected="false">
                TD Vaccination
              </button>

              <!-- 10. Danger Signs (anc_danger_sign) -->
              <button class="nav-link mb-1" id="tab-danger-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-danger" type="button" role="tab"
                      aria-controls="tab-danger" aria-selected="false">
                Danger Signs
              </button>

              <!-- 11. Discharge (anc_pregnancy outcome) -->
              <button class="nav-link mb-1" id="tab-discharge-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-discharge" type="button" role="tab"
                      aria-controls="tab-discharge" aria-selected="false">
                Discharge / Outcome
              </button>

              <!-- 12. Previous Pregnancies (legacy/linked) -->
              <button class="nav-link mb-1" id="tab-previous-tab" data-bs-toggle="pill"
                      data-bs-target="#tab-previous" type="button" role="tab"
                      aria-controls="tab-previous" aria-selected="false">
                Previous Pregnancies
              </button>
            </div>

            <!-- CONTENT -->
            <div class="tab-content ms-3 bg-white p-2 rounded" id="v-pills-tabContent" style="width:78%;">

              <!-- 0. OPD -->
              <div class="tab-pane fade show active" id="tab-consultation" role="tabpanel" aria-labelledby="tab-consultation-tab">
                <?php require_once __DIR__ . '/../app/views/manage_consult.php'; ?>
              </div>

              <!-- 1. Pregnancy (anc_pregnancy) -->
              <div class="tab-pane fade" id="tab-pregnancy" role="tabpanel" aria-labelledby="tab-pregnancy-tab">
                <?php require_once  '../anc/sections/anc_pregnancy_summary.php'; ?>
              </div>

              <!-- 2. Visits (anc_visit) -->
              <div class="tab-pane fade" id="tab-visits" role="tabpanel" aria-labelledby="tab-visits-tab">
                <?php require_once '../anc/sections/anc_visits.php'; ?>
              </div>

              <!-- 3. Ultrasound (anc_ultrasound) -->
              <div class="tab-pane fade" id="tab-ultrasound" role="tabpanel" aria-labelledby="tab-ultrasound-tab">
                <?php require_once  '../anc/sections/anc_ultrasound.php'; ?>
              </div>

              <!-- 4. Vital signs (anc_vital_signs) -->
              <div class="tab-pane fade" id="tab-vitals" role="tabpanel" aria-labelledby="tab-vitals-tab">
                <?php require_once  '../anc/sections/anc_vital_signs.php'; ?>
              </div>

              <!-- 5. Labs (anc_lab_request / anc_lab_result) -->
              <div class="tab-pane fade" id="tab-labs" role="tabpanel" aria-labelledby="tab-labs-tab">
                <?php require_once  '../anc/sections/anc_labs.php'; ?>
              </div>

              <!-- 6. Screening (anc_screening) -->
              <div class="tab-pane fade" id="tab-screening" role="tabpanel" aria-labelledby="tab-screening-tab">
                <?php require_once '../anc/sections/anc_screening.php'; ?>
              </div>

              <!-- 7. Preventive measures -->
              <div class="tab-pane fade" id="tab-preventive" role="tabpanel" aria-labelledby="tab-preventive-tab">
                <?php require_once '../anc/sections/anc_preventive_measures.php'; ?>
              </div>

              <!-- 8. Health education -->
              <div class="tab-pane fade" id="tab-education" role="tabpanel" aria-labelledby="tab-education-tab">
                <?php require_once '../anc/sections/anc_health_education.php'; ?>
              </div>

              <!-- 9. Vaccination TD -->
              <div class="tab-pane fade" id="tab-vaccination" role="tabpanel" aria-labelledby="tab-vaccination-tab">
                <?php require_once  '../anc/sections/anc_vaccination_td.php'; ?>
              </div>

              <!-- 10. Danger Signs -->
              <div class="tab-pane fade" id="tab-danger" role="tabpanel" aria-labelledby="tab-danger-tab">
                <?php require_once  '../anc/sections/anc_danger_signs.php'; ?>
              </div>

              <!-- 11. Discharge -->
              <div class="tab-pane fade" id="tab-discharge" role="tabpanel" aria-labelledby="tab-discharge-tab">
                <?php require_once  '../anc/sections/anc_discharge.php'; ?>
              </div>

              <!-- 12. Previous pregnancies -->
              <div class="tab-pane fade" id="tab-previous" role="tabpanel" aria-labelledby="tab-previous-tab">
                <?php require_once '../anc/details_information_previous_pregnancies.php'; ?>
              </div>

              <!-- Invoice block -->
              <div class="border border-danger mt-4 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
              </div>
            </div>
          </div>
        </div>
      </div><!-- row -->
			</div>
		</div>
	</div>
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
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
			button.addEventListener('click', function() {
				const targetTabId = this.getAttribute('data-bs-target').substring(1); // remove #
				localStorage.setItem('activeTabId', targetTabId);
			});
		});
	});
</script>




</html>