<<<<<<< HEAD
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
					<div class="m-2" style="width:85% !important;">
            <?php if(!empty($client)){include __DIR__ . '/./plaintes.php';}else echo ""; ?>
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
							<a href="../../cpn/fiche.php?client_id=<?= $code ?>date=<?= $date ?>" target="_blank"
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
							            
<form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
  <input type="hidden" name="client_id" value="<?= $code ?>">
  <input type="hidden" name="date" value="<?= $date ?>">
  <input type="hidden" name="service" value="<?= $service ?>">

  <button 
    type="submit" 
    name="completed" 
    class="btn btn-warning position-relative m-2"
    id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>"
  >
    Complete
  </button>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const btnId = "completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>";
  const button = document.getElementById(btnId);
  const urlParams = new URLSearchParams(window.location.search);

  // If already marked as completed in localStorage
  if (localStorage.getItem(btnId) === "completed") {
    markButtonCompleted(button);
  }

  // If redirected with ?completed=1, mark it now
  if (urlParams.get("completed") === "0") {
    markButtonCompleted(button);
    localStorage.setItem(btnId, "completed");
  }
});

function markButtonCompleted(button) {
  if (!button) return;
  button.classList.remove("btn-warning");
  button.classList.add("btn-success");
  button.textContent = "Completed";
  // button.disabled = true; // optional
}

function turnGreen(form) {
  // Do nothing visually here — only change after successful PHP redirect
}
</script>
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
							<div class="tab-pane fade" id="v-GroupName7Div" role="tabpanel"
								aria-labelledby="v-GroupName7Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/hiv_testing.php'; ?>
							</div>
							<div class="tab-pane fade" id="v-GroupName8Div" role="tabpanel"
								aria-labelledby="v-GroupName8Div-tab" style="height: 320px;">
								<?php
								require_once __DIR__ . '/components/observation.php'; ?>
							</div>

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




=======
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
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 22%;">

                            <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>
                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">
                                Consultation (drugs,acts,diag,..)
                            </button>

                            <!-- New: Patient Details -->
                            <button class="nav-link mb-1 " id="tab-patient-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-patient" type="button" role="tab" aria-controls="tab-patient"
                                aria-selected="true">
                                Patient Details
                            </button>

                            <!-- Consultation (ANC visit header + sub-sections) -->
                            <button class="nav-link mb-1" id="tab-consultation-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-consultation" type="button" role="tab"
                                aria-controls="tab-consultation" aria-selected="false">
                                Consultation (ANC)
                            </button>

                            <!-- Investigations (Woman & Partner) -->
                            <button class="nav-link mb-1" id="tab-investigation-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-investigation" type="button" role="tab"
                                aria-controls="tab-investigation" aria-selected="false">
                                Investigation
                            </button>

                            <!-- Treatment / Medication administration -->
                            <button class="nav-link mb-1" id="tab-treatment-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-treatment" type="button" role="tab" aria-controls="tab-treatment"
                                aria-selected="false">
                                Treatment
                            </button>

                            <!-- Consumables (Woman & Partner) -->
                            <button class="nav-link mb-1" id="tab-consumables-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-consumables" type="button" role="tab"
                                aria-controls="tab-consumables" aria-selected="false">
                                Consumables
                            </button>

                            <!-- Follow-up (includes ultrasound, vitals, lab panel, education) -->
                            <button class="nav-link mb-1" id="tab-followup-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-followup" type="button" role="tab" aria-controls="tab-followup"
                                aria-selected="false">
                                Follow-up
                            </button>

                            <!-- Vaccination -->
                            <button class="nav-link mb-1" id="tab-vaccination-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-vaccination" type="button" role="tab"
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
                            <button class="nav-link mb-1" id="tab-discharge-tab" data-bs-toggle="pill"
                                data-bs-target="#tab-discharge" type="button" role="tab" aria-controls="tab-discharge"
                                aria-selected="false">
                                Discharge / Outcome
                            </button>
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
// Define CLIENT_ID from PHP
const CLIENT_ID = <?php echo json_encode($client_id); ?>;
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




>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
</html>