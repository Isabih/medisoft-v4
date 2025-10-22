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
											success: function (response) {
												console.log("NAC selection updated: " + response.message);
											},
											error: function (jXHR, textStatus, errorThrown) {
												alert("Error updating NAC selection: " + errorThrown);
											}
										});
									}

									// On page load, retrieve the existing NAC selection and pre-check the radio button.
									$(document).ready(function () {
										$.ajax({
											url: base_url + "APIs/opd/updateNACSelection.php",
											type: "GET",
											data: "action=get" +
												"&date=" + "<?= $date_opd ?>" +
												"&client=" + "<?= $code ?>" +
												"&service=" + "<?= $service ?>",
											success: function (response) {
												if (response.status === 'success' && response
													.selected !== null) {
													$("input[name='nac_selection'][id='pcm" + response
														.selected + "']").prop("checked", true);
												}
											},
											error: function (jXHR, textStatus, errorThrown) {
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
										}, function (response) {
											console.log("CHW transfer updated:", response);
										});
									}

									function fetchChwTransfer() {
										$.get(base_url + `APIs/pcm/updateChwTransfer.php`, {
											action: 'get',
											client: clientId,
											service: serviceId,
											date: date
										}, function (response) {
											if (response.status === 'success') {
												document.getElementById('chwCheckbox').checked = response.chwTransfer;
											}
										});
									}

									$(document).ready(function () {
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
				<div class="col-md-12 mt-1 mx-1 ">
					<div class="d-flex align-items-start">
						<div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
							aria-orientation="vertical" style="width: 20%;">
							<div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>

							<button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
								data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
								aria-selected="true">Consultation (drugs,acts,diag,..)</button>
								<button class="nav-link mb-1" id="v-GroupNameEDiv-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupNameEDiv" type="button" role="tab"
								aria-controls="v-GroupNameEDiv" aria-selected="false">RELIGION</button>

<!-- Hidden current entry id (set after first insert) 
							<button class="nav-link mb-1" id="v-GroupNameEDiv-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupNameEDiv" type="button" role="tab"
								aria-controls="v-GroupNameEDiv" aria-selected="false">RELIGION</button>


							<button class="nav-link mb-1" id="v-GroupName1Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName1Div" type="button" role="tab"
								aria-controls="v-GroupName1Div" aria-selected="false">Obstetric History</button>

							<button class="nav-link mb-1" id="v-GroupName2Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName2Div" type="button" role="tab"
								aria-controls="v-GroupName2Div" aria-selected="false">Accompaniment</button>

							<button class="nav-link mb-1" id="v-GroupName3Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName3Div" type="button" role="tab"
								aria-controls="v-GroupName3Div" aria-selected="false">Contact</button>
 
							<button class="nav-link mb-1" id="v-GroupName5Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName5Div" type="button" role="tab"
								aria-controls="v-GroupName5Div" aria-selected="false">PPFP Counselling</button>

							<button class="nav-link mb-1" id="v-GroupName6Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName6Div" type="button" role="tab"
								aria-controls="v-GroupName6Div" aria-selected="false">Vaccination</button>
							<button class="nav-link mb-1" id="v-health-education-tab" data-bs-toggle="pill"
								data-bs-target="#v-health-education" type="button" role="tab"
								aria-controls="v-health-education" aria-selected="false">Health Education</button>

							<button class="nav-link mb-1" id="v-pregnant-woman-tab" data-bs-toggle="pill"
								data-bs-target="#v-pregnant-woman" type="button" role="tab"
								aria-controls="v-pregnant-woman" aria-selected="false">pregnant woman</button>


							<button class="nav-link mb-1" id="v-pregnant-woman2-tab" data-bs-toggle="pill"
								data-bs-target="#v-pregnant-woman2" type="button" role="tab"
								aria-controls="v-pregnant-woman2" aria-selected="false">considaration of
								pregancy</button>


							<button class="nav-link mb-1" id="v-1st-trimester-tab" data-bs-toggle="pill"
								data-bs-target="#v-1st-trimester" type="button" role="tab"
								aria-controls="v-1st-trimester" aria-selected="false">1st trimester</button>


							<button class="nav-link mb-1" id="v-2nd-trimester-tab" data-bs-toggle="pill"
								data-bs-target="#v-2nd-trimester" type="button" role="tab"
								aria-controls="v-2nd-trimester" aria-selected="false">2nd trimester</button>



							<button class="nav-link mb-1" id="v-measures-tab" data-bs-toggle="pill"
								data-bs-target="#v-measures" type="button" role="tab" aria-controls="v-measures"
								aria-selected="false">Preventive Measures</button>


							<button class="nav-link mb-1" id="v-lab-tab" data-bs-toggle="pill" data-bs-target="#v-lab"
								type="button" role="tab" aria-controls="v-lab" aria-selected="false">laboratory
								test</button>


							<button class="nav-link mb-1" id="v-support-tab" data-bs-toggle="pill"
								data-bs-target="#v-support" type="button" role="tab" aria-controls="v-support"
								aria-selected="false">support</button>
-->
	


							<div class="nav-link mb-1">
								<?php include_once(__DIR__ . '/components/itbn.php'); ?>
							</div>
							<button class="nav-link mb-1" id="v-GroupName7Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName7Div" type="button" role="tab"
								aria-controls="v-GroupName7Div" aria-selected="false">
								HIV Testing</button>

							<button class="nav-link mb-1" id="v-GroupName8Div-tab" data-bs-toggle="pill"
								data-bs-target="#v-GroupName8Div" type="button" role="tab"
								aria-controls="v-GroupName8Div" aria-selected="false">
								Observation</button>
						</div>

						<div class="tab-content ml-3 bg-white p-2 rounded" id="v-pills-tabContent" style="width: 80%;">
							<div class="tab-pane fade show mr-5 active" id="v-pills-home" role="tabpanel"
								aria-labelledby="v-pills-home-tab">
								<?php
								require_once __DIR__ . '/../app/views/manage_consult.php';
								?>
							</div>





							<div class="tab-pane fade" id="v-GroupNameEDiv" role="tabpanel"
								aria-labelledby="v-GroupNameEDiv-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/religion.php'; ?>
							</div>


							<div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel"
								aria-labelledby="v-GroupName1Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/obstretic_history.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
								aria-labelledby="v-GroupName2Div-tab" style="height: 320px;"> <br>
								<?php
								require_once __DIR__ . '/components/accompaniment.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
								aria-labelledby="v-GroupName3Div-tab" style="height: 500px;"> <br>
								<?php
								require_once __DIR__ . '/components/1st_contact.php'; ?>
							</div>

							<div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
								aria-labelledby="v-GroupName5Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/ppfp_counselling.php'; ?>
							</div>

							<div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel"
								aria-labelledby="v-GroupName6Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/vaccination.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-health-education" role="tabpanel"
								aria-labelledby="v-health-education-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/health_education.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-pregnant-woman" role="tabpanel"
								aria-labelledby="v-pregnant-woman-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/pregnant_woman.php'; ?>
							</div>


							<div class="tab-pane fade" id="v-pregnant-woman2" role="tabpanel"
								aria-labelledby="v-pregnant-woman2-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/pregnant_woman2.php'; ?>
							</div>


							<div class="tab-pane fade" id="v-1st-trimester" role="tabpanel"
								aria-labelledby="v-1st-trimester-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/1st_trimester.php'; ?>
							</div>




							<div class="tab-pane fade" id="v-2nd-trimester" role="tabpanel"
								aria-labelledby="v-2nd-trimester-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/2nd_trimester.php'; ?>
							</div>


							<div class="tab-pane fade" id="v-measures" role="tabpanel" aria-labelledby="v-measures-tab"
								style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/measures.php'; ?>
							</div>

							<div class="tab-pane fade" id="v-lab" role="tabpanel" aria-labelledby="v-lab-tab"
								style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/laboratory_test.php'; ?>
							</div>

							<div class="tab-pane fade" id="v-support" role="tabpanel" aria-labelledby="v-support-tab"
								style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/support.php'; ?>
							</div>



							<div class="tab-pane fade" id="v-GroupName7Div" role="tabpanel"
								aria-labelledby="v-GroupName7Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/hiv_testing.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-GroupName8Div" role="tabpanel"
								aria-labelledby="v-GroupName8Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/observation.php'; ?>
							</div><!-- Hidden current entry id (set after first insert) -->

							<div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
								aria-labelledby="v-pills-settings-tab" style="height: 220px;">...</div>
							<div class="border border-danger mt-5 shadow rounded">
								<?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
							</div>
						</div>
					</div>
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
	document.addEventListener('DOMContentLoaded', function () {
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
			button.addEventListener('click', function () {
				const targetTabId = this.getAttribute('data-bs-target').substring(1); // remove #
				localStorage.setItem('activeTabId', targetTabId);
			});
		});
	});
</script>




</html>