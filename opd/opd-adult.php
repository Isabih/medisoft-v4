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
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(1 | 0);
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');
$client = getClientInfo($code);

// Guard: prevent infinite self-redirects
$currentFile = basename($_SERVER['PHP_SELF']);

function redirectIfNotSame($target, $currentFile)
{
  $targetFile = basename(parse_url($target, PHP_URL_PATH));
  if ($currentFile !== $targetFile) {
    header("Location: $target");
    exit;
  }
}

if ($client['age_group'] == 'White') {
<<<<<<< HEAD
=======
<<<<<<< HEAD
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
=======
>>>>>>> la-paix
  $date = $client['date'] ?? date('Y-m-d');
  redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Yellow') {
  $date = $client['date'] ?? date('Y-m-d');
  redirectIfNotSame("../pcmi/pcmi-yellow.php?service=7&client_id=$code&date=$date", $currentFile);
} elseif ($client['age_group'] == 'Red') {
  $date = $client['date'] ?? date('Y-m-d');
  redirectIfNotSame("../pcmi/pcmi-red.php?service=7&client_id=$code&date=$date", $currentFile);
} else {
  $date = $client['date'] ?? date('Y-m-d');

  if (!empty($code)) {
    switch ($service) {
      case 1:
      case 3:
      case 9:
      case 11:
      case 13:
      case 15:
        redirectIfNotSame("../opd/opd-adult.php?service=$service&client_id=$code&date=$date", $currentFile);
        break;
      case 10:
        redirectIfNotSame("../ncds/ncds.php?service=10&client_id=$code&date=$date", $currentFile);
        break;
      default:
        redirectIfNotSame("../consultation/consultation.php?service=$service&client_id=$code&date=$date", $currentFile);
    }
  } else {
    switch ($service) {
      case 1:
      case 3:
      case 9:
      case 11:
      case 13:
      case 15:
        redirectIfNotSame("../opd/opd-adult.php?service=$service", $currentFile);
        break;
      case 10:
        redirectIfNotSame("../ncds/ncds.php?service=10", $currentFile);
        break;
      default:
        redirectIfNotSame("../consultation/consultation.php?service=$service", $currentFile);
    }
  }
<<<<<<< HEAD
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
>>>>>>> la-paix
}

$service_name = htmlspecialchars($client['service']);
include __DIR__ . '/php/fun-opd.php';
?>

<head>
<<<<<<< HEAD
=======
<<<<<<< HEAD
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <link rel="stylesheet" href="css/accordion.css">
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="js/opd.js"></script>
    <title>Medisoft OPD</title>
    <style>
=======
>>>>>>> la-paix
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
  <link rel="stylesheet" href="css/accordion.css">
  <script src="../app/views/js/manage_consult.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="js/opd.js"></script>
  <title>Medisoft OPD</title>
  <style>
<<<<<<< HEAD
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
<<<<<<< HEAD
    </style>
    <script>
=======
>>>>>>> la-paix
    .input_vitals {
      width: 55px;
      padding: 2px;
      border-radius: 5px;
      border: 1px solid #92f;
    }
  </style>
  <script>
<<<<<<< HEAD
    const base_url = "<?= BASE_URL ?>";
  </script>
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
    const base_url = "<?= BASE_URL ?>";
    </script>
>>>>>>> la-paix
</head>
<?php ?>

<body>
<<<<<<< HEAD
  <div class="container-fluid">
    <div class="card-body" style="background-color: #EFEFEF;">
      <?php
      require_once __DIR__ . '/sections/navbar.php';
      ?>
      <div class="row">
        <div class="col-md-12 rounded" style="background-color: #6be3e9;">
          <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <!-- <div class="bg-white m-2 d-flex"> -->
            <?php
=======
    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php
<<<<<<< HEAD
			require_once __DIR__ . '/sections/navbar.php';
			?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                        <!-- <div class="bg-white m-2 d-flex"> -->
                        <?php
						require_once __DIR__ . '/sections/patient.php';
						$date_opd = $date;
						$period = date('F-Y', strtotime($date));
						?>
                    </div>
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <label class="my-1 h6 bg-light border border-light p-2 rounded">
                            Zone:
                            <input type="radio" name="zone_selection" id="pcm39"
                                onclick="updateZoneSelection(39, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                            HZ:
                            <input type="radio" name="zone_selection" id="pcm40"
                                onclick="updateZoneSelection(40, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                            HD:
                            <input type="radio" name="zone_selection" id="pcm41"
                                onclick="updateZoneSelection(41, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                            <script>
                            // Function to update zone selection via API.
                            function updateZoneSelection(selectedValue, date, client, service) {
                                $.ajax({
                                    url: base_url + "APIs/opd/updateZoneSelection.php",
                                    type: "GET",
                                    data: "value=" + selectedValue +
                                        "&date=" + date +
                                        "&client=" + client +
                                        "&service=" + service +
                                        "&type=radio",
                                    success: function(response) {
                                        console.log("Zone selection updated: " + response.message);
                                    },
                                    error: function(jXHR, textStatus, errorThrown) {
                                        alert("Error updating zone selection: " + errorThrown);
                                    }
                                });
                            }

                            // On page load, retrieve the existing zone selection and pre-check the radio button.
                            $(document).ready(function() {
                                $.ajax({
                                    url: base_url + "APIs/opd/updateZoneSelection.php",
                                    type: "GET",
                                    data: "action=get" +
                                        "&date=" + "<?= $date_opd ?>" +
                                        "&client=" + "<?= $code ?>" +
                                        "&service=" + "<?= $service ?>",
                                    success: function(response) {
                                        if (response.status === 'success' && response
                                            .selected !== null) {
                                            $("input[name='zone_selection'][id='pcm" + response
                                                .selected + "']").prop("checked", true);
                                        }
                                    },
                                    error: function(jXHR, textStatus, errorThrown) {
                                        console.log("Error retrieving zone selection: " +
                                            errorThrown);
                                    }
                                });
                            });
                            </script>
                            ,&nbsp;&nbsp;
                            Poids:
                            <?= input_box($link, 7, $code, $date, 45, $service); ?>, &nbsp;&nbsp;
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
                            ,&nbsp;&nbsp;
                            Taille:
                            <?= input_box($link, 8, $code, $date, 45, $service); ?>,
                            Temperature:
                            <?= input_box($link, 37, $code, $date, 45, $service); ?> &deg;C,
                            Tension:
                            <?= input_box_depistage($link, 45, $code, $date, 45, $service); //input_box(403, $code, $date, 45, $service); 
							?>&nbsp;,
                            Oxygen:
                            <?= input_box($link, 38, $code, $date, 45, $service); ?>&nbsp;,
                            Transferée par CHW:
                            Oui
                            <?= check_box($link, 1, '', $code, $date, $service); ?>
                            </form>
                        </label>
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
                    <!-- doctor's note -->
                    <?php
					require_once __DIR__ . '/sections/doctor-notes.php';
					?>
                </div>
                <?php
				require_once __DIR__ . '/../app/rhie/history_popup.php';
				?>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-2">
                            <?php
							echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
							if ($client['service_id'] == $_GET['service']) {
								echo $service_name;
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
                            <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                                class="btn btn-secondary position-relative m-2">
                                Fiche du Patient
                            </a>
                            <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            <button class="btn btn-info position-relative m-2">Edit</button>
                            <button class="btn btn-warning position-relative m-2">Complete</button>
                        </div>

                        <?php include './plaintes.php' ?>
                        <div class="col-md-5 p-2 rounded text-center">
                            <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel"
                    aria-hidden="true">
                    <!-- doctor's note -->
                    <?php
					require_once __DIR__ . '/sections/doctor-notes.php';
					?>
                </div>
                <?php
				require_once __DIR__ . '/../app/rhie/history_popup.php';
				?>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-2">
                            <?php
							echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
							if ($client['service_id'] == $_GET['service']) {
								echo $service_name;
							} else {
								echo '<font size=2 color=white>Should be in </font>' . $service_name;
							}
							echo '</span>';
							?>
                        </div>
                        <div class="col-md-9 d-flex justify-content-end flex-wrap">
                            <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                                (RHIE)</button>
                            <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">
                                Fiche MUSA
                            </a>
                            <a href="../fiche_display2.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                                target="_blank" class="btn btn-secondary position-relative m-2">
                                Fiche du Patient
                            </a>
                            <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            <!-- <button class="btn btn-info position-relative m-2">Edit</button> -->
                            <button class="btn btn-warning position-relative m-2">Complete</button>
                        </div>

                        <script>
                        // Function to update fever history selection via API.
                        function updateFeverHistorySelection(selectedValue, date, client, service) {
                            $.ajax({
                                url: base_url + "APIs/opd/updateFeverHistorySelection.php",
                                type: "GET",
                                data: {
                                    value: selectedValue,
                                    date: date,
                                    client: client,
                                    service: service,
                                    type: "radio"
                                },
                                success: function(response) {
                                    console.log("Fever history updated: " + response.message);
                                },
                                error: function(jXHR, textStatus, errorThrown) {
                                    alert("Error updating fever history: " + errorThrown);
                                }
                            });
                        }

                        // On page load, retrieve the existing fever history selection and pre-check the corresponding radio button.
                        $(document).ready(function() {
                            $.ajax({
                                url: base_url + "APIs/opd/updateFeverHistorySelection.php",
                                type: "GET",
                                data: {
                                    action: "get",
                                    date: "<?= $date_opd ?>",
                                    client: "<?= $code ?>",
                                    service: "<?= $service ?>"
                                },
                                success: function(response) {
                                    if (response.status === 'success' && response.selected !==
                                        null) {
                                        $("input[name='fever_history'][id='pcm" + response
                                            .selected + "']").prop("checked", true);
                                    }
                                },
                                error: function(jXHR, textStatus, errorThrown) {
                                    console.log("Error retrieving fever history selection: " +
                                        errorThrown);
                                }
                            });
                        });
                        </script>

                        // On page load, retrieve the existing fever history selection and pre-check the corresponding
                        radio button.
                        $(document).ready(function() {
                        $.ajax({
                        url: "http://localhost/hie/medisoft/APIs/opd/updateFeverHistorySelection.php",
                        type: "GET",
                        data: {
=======
>>>>>>> la-paix
            require_once __DIR__ . '/sections/patient.php';
            $date_opd = $date;
            $period = date('F-Y', strtotime($date));
            ?>
          </div>
<<<<<<< HEAD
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
=======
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
>>>>>>> la-paix
        </div>
        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <!-- doctor's note -->
          <?php
          require_once __DIR__ . '/sections/doctor-notes.php';
          ?>
        </div>
        <?php
        require_once __DIR__ . '/../app/rhie/history_popup.php';
        ?>
        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-2">
              <?php
              echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
              if ($client['service_id'] == $_GET['service']) {
                echo $service_name;
              } else {
                echo '<font size=2 color=white>Should be in </font>' . $service_name;
              }
              echo '</span>';
              ?>
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History
                (RHIE)</button>
              <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>"
                target="_blank" class="btn btn-secondary position-relative m-2">
                Fiche MUSA
              </a>
              <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                class="btn btn-secondary position-relative m-2">
                Fiche du Patient
              </a>
              <button class="btn btn-info position-relative m-2" data-bs-toggle="modal"
                data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="btn btn-info position-relative m-2">Edit</button>
<<<<<<< HEAD

              <form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
                <input type="hidden" name="client_id" value="<?= $code ?>">
                <input type="hidden" name="date" value="<?= $date ?>">
                <input type="hidden" name="service" value="<?= $service ?>">

                <button
                  type="submit"
                  name="completed"
                  class="btn btn-warning position-relative m-2"
                  id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>">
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
=======
            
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
>>>>>>> la-paix


              </form>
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
                data-bs-target="#v-GroupName1Div" type="button" role="tab" aria-controls="v-GroupName1Div"
                aria-selected="false">Dépistage TB, TB
                Screening</button>
              <button class="nav-link mb-1" id="v-GroupName2Div-tab" data-bs-toggle="pill"
                data-bs-target="#v-GroupName2Div" type="button" role="tab" aria-controls="v-GroupName2Div"
                aria-selected="false">Dépistage VIH /HIV
                Screening</button>
              <button class="nav-link mb-1" id="v-GroupName3Div-tab" data-bs-toggle="pill"
                data-bs-target="#v-GroupName3Div" type="button" role="tab" aria-controls="v-GroupName3Div"
                aria-selected="false">Dépistage OEIL /EYE
                Screening</button>
              <button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
                data-bs-target="#v-GroupName4Div" type="button" role="tab" aria-controls="v-GroupName4Div"
                aria-selected="false">Dépistage IST,IST
                SCREENING</button>
              <button class="nav-link mb-1" id="v-GroupName5Div-tab" data-bs-toggle="pill"
                data-bs-target="#v-GroupName5Div" type="button" role="tab" aria-controls="v-GroupName5Div"
                aria-selected="false">Depistage NCDs/Screening
                NCDs</button>
              <div class="nav-link mb-1">
                History of fever within 48 hours <br>
                O = Oui
                <input type="radio" name="fever_history" id="pcm35"
                  onclick="updateFeverHistorySelection(35, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                N = Non
                <input type="radio" name="fever_history" id="pcm36"
                  onclick="updateFeverHistorySelection(36, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

                <script>
                  // Function to update fever history selection via API.
                  function updateFeverHistorySelection(selectedValue, date, client, service) {
                    $.ajax({
                      url: base_url + "APIs/opd/updateFeverHistorySelection.php",
                      type: "GET",
                      data: {
                        value: selectedValue,
                        date: date,
                        client: client,
                        service: service,
                        type: "radio"
                      },
<<<<<<< HEAD
                      success: function(response) {
                        console.log("Fever history updated: " + response.message);
                      },
                      error: function(jXHR, textStatus, errorThrown) {
=======
                      success: function (response) {
                        console.log("Fever history updated: " + response.message);
                      },
                      error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                        alert("Error updating fever history: " + errorThrown);
                      }
                    });
                  }

                  // On page load, retrieve the existing fever history selection and pre-check the corresponding radio button.
<<<<<<< HEAD
                  $(document).ready(function() {
=======
                  $(document).ready(function () {
>>>>>>> la-paix
                    $.ajax({
                      url: base_url + "APIs/opd/updateFeverHistorySelection.php",
                      type: "GET",
                      data: {
<<<<<<< HEAD
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
>>>>>>> la-paix
                        action: "get",
                        date: "<?= $date_opd ?>",
                        client: "<?= $code ?>",
                        service: "<?= $service ?>"
<<<<<<< HEAD
                      },
                      success: function(response) {
=======
<<<<<<< HEAD
                        },
                        success: function(response) {
                        if (response.status === 'success' && response
                        .selected !== null) {
                        $("input[name='fever_history'][id='pcm" + response
                        .selected + "']").prop("checked", true);
                        }
                        },
                        error: function(jXHR, textStatus, errorThrown) {
                        console.log(
                        "Error retrieving fever history selection: " +
                        errorThrown);
                        }
                        });
                        });
                        </script>

=======
                      },
                      success: function (response) {
>>>>>>> la-paix
                        if (response.status === 'success' && response.selected !== null) {
                          $("input[name='fever_history'][id='pcm" + response.selected + "']").prop("checked", true);
                        }
                      },
<<<<<<< HEAD
                      error: function(jXHR, textStatus, errorThrown) {
=======
                      error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                        console.log("Error retrieving fever history selection: " + errorThrown);
                      }
                    });
                  });
                </script>

              </div>
              <button class="nav-link mb-1" id="v-GroupName6Div-tab" data-bs-toggle="pill"
                data-bs-target="#v-GroupName6Div" type="button" role="tab" aria-controls="v-GroupName6Div"
                aria-selected="false">
                Statut d'enregistrement,Etat Gravidique <br>
                Resultat Ex Parasitologique (TDR ou GE)
              </button>
              <div class="nav-link mb-1">
                <label>Résultats outcome [<br>
                  A <input type="radio" name="outcome_selection" id="pcm21"
                    onclick="updateOutcomeSelection(21, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                  H <input type="radio" name="outcome_selection" id="pcm22"
                    onclick="updateOutcomeSelection(22, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                  R <input type="radio" name="outcome_selection" id="pcm23"
                    onclick="updateOutcomeSelection(23, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                  C <input type="radio" name="outcome_selection" id="pcm24"
                    onclick="updateOutcomeSelection(24, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                  D <input type="radio" name="outcome_selection" id="pcm25"
                    onclick="updateOutcomeSelection(25, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                  ]
                </label>

                <script>
                  // Function to update outcome selection via API.
                  function updateOutcomeSelection(selectedValue, date, client, service) {
                    $.ajax({
                      url: base_url + "APIs/opd/updateOutcomeSelection.php",
                      type: "GET",
                      data: "value=" + selectedValue +
                        "&date=" + date +
                        "&client=" + client +
                        "&service=" + service +
                        "&type=radio",
<<<<<<< HEAD
                      success: function(response) {
                        console.log("Outcome selection updated: " + response.message);
                      },
                      error: function(jXHR, textStatus, errorThrown) {
=======
                      success: function (response) {
                        console.log("Outcome selection updated: " + response.message);
                      },
                      error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                        alert("Error updating outcome selection: " + errorThrown);
                      }
                    });
                  }

                  // On page load, retrieve the existing outcome selection and pre-check the corresponding radio button.
<<<<<<< HEAD
                  $(document).ready(function() {
=======
                  $(document).ready(function () {
>>>>>>> la-paix
                    $.ajax({
                      url: base_url + "APIs/opd/updateOutcomeSelection.php",
                      type: "GET",
                      data: "action=get" +
                        "&date=" + "<?= $date_opd ?>" +
                        "&client=" + "<?= $code ?>" +
                        "&service=" + "<?= $service ?>",
<<<<<<< HEAD
                      success: function(response) {
=======
                      success: function (response) {
>>>>>>> la-paix
                        if (response.status === 'success' && response.selected !== null) {
                          $("input[name='outcome_selection'][id='pcm" + response.selected + "']").prop("checked", true);
                        }
                      },
<<<<<<< HEAD
                      error: function(jXHR, textStatus, errorThrown) {
=======
                      error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                        console.log("Error retrieving outcome selection: " + errorThrown);
                      }
                    });
                  });
                </script>
              </div>
              <a href="../new.php?client_id=<?= $code ?>" target="_blank" class="btn btn-success mb-1">Historique </a>
            </div>
            <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 80%;">
              <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                aria-labelledby="v-pills-home-tab">
                <?php
                require_once __DIR__ . '/../app/views/manage_consult.php';
                ?>
              </div>
              <div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel" aria-labelledby="v-GroupName2Div-tab"
                style="height: 220px;">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4 ">
                      <details>
                        <summary>
                          Dépistage TB, TB Screening <br>
                          Y = Presumptive TB
                          <!-- Radio button for Y selection (indicator id 26) -->
                          <input type="radio" name="tb_selection" id="pcm26"
                            onclick="updateTBSelection(26, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          N = not presumptive
                          <!-- Radio button for N selection (indicator id 27) -->
                          <input type="radio" name="tb_selection" id="pcm27"
                            onclick="updateTBSelection(27, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

                        <script>
                          // Function to update TB screening selection via API.
                          function updateTBSelection(selectedValue, date, client, service) {
                            $.ajax({
                              url: base_url + "APIs/opd/updateTBSelection.php",
                              type: "GET",
                              data: "value=" + selectedValue +
                                "&date=" + date +
                                "&client=" + client +
                                "&service=" + service +
                                "&type=radio",
<<<<<<< HEAD
                              success: function(response) {
                                console.log("TB screening updated: " +
                                  response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              success: function (response) {
                                console.log("TB screening updated: " +
                                  response.message);
                              },
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating TB screening: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing TB screening selection and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateTBSelection.php",
                              type: "GET",
                              data: "action=get" +
                                "&date=" + "<?= $date_opd ?>" +
                                "&client=" + "<?= $code ?>" +
                                "&service=" + "<?= $service ?>",
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='tb_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving TB screening selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>

                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel" aria-labelledby="v-GroupName2Div-tab"
                style="height: 220px;"> <br>
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Dépistage VIH /HIV Screening:<br>
                          <!-- Option for Positif (indicator id 28) -->
                          Positif
                          <input type="radio" name="hiv_selection" id="pcm28"
                            onclick="updateHIVSelection(28, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                          <br>
                          <!-- Option for Négatif (indicator id 29) -->
                          Négatif
                          <input type="radio" name="hiv_selection" id="pcm29"
                            onclick="updateHIVSelection(29, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                          <br>
                          <!-- Option for Pas fait (indicator id 30) -->
                          Pas fait
                          <input type="radio" name="hiv_selection" id="pcm30"
                            onclick="updateHIVSelection(30, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

<<<<<<< HEAD
                        <script>
                          // Function to update HIV selection via API.
                          function updateHIVSelection(selectedValue, date, client, service) {
                            $.ajax({
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
                        <script>
                        // Function to update outcome selection via API.
                        function updateOutcomeSelection(selectedValue, date, client, service) {
                            $.ajax({
<<<<<<< HEAD
                                url: base_url + "APIs/opd/updateOutcomeSelection.php",
                                type: "GET",
                                data: "value=" + selectedValue +
                                    "&date=" + date +
                                    "&client=" + client +
                                    "&service=" + service +
                                    "&type=radio",
                                success: function(response) {
                                    console.log("Outcome selection updated: " + response.message);
                                },
                                error: function(jXHR, textStatus, errorThrown) {
                                    alert("Error updating outcome selection: " + errorThrown);
                                }
                            });
                        }
=======
>>>>>>> la-paix
                              url: base_url + "APIs/opd/updateHIVSelection.php",
                              type: "GET",
                              data: "value=" + selectedValue +
                                "&date=" + date +
                                "&client=" + client +
                                "&service=" + service +
                                "&type=radio",
<<<<<<< HEAD
                              success: function(response) {
                                console.log("HIV selection updated: " +
                                  response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              success: function (response) {
                                console.log("HIV selection updated: " +
                                  response.message);
                              },
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating HIV selection: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing HIV screening selection and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateHIVSelection.php",
                              type: "GET",
                              data: "action=get" +
                                "&date=" + "<?= $date_opd ?>" +
                                "&client=" + "<?= $code ?>" +
                                "&service=" + "<?= $service ?>",
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  // Pre-check the radio button corresponding to the selected indicator.
                                  $("input[name='hiv_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving HIV selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel" aria-labelledby="v-GroupName3Div-tab"
                style="height: 220px;">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Dépistage OEIL / EYE Screening:<br>
                          YES
                          <input type="radio" name="eye_selection" id="pcm42"
                            onclick="updateEyeSelection(42, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          NO
                          <input type="radio" name="eye_selection" id="pcm43"
                            onclick="updateEyeSelection(43, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas fait
                          <input type="radio" name="eye_selection" id="pcm44"
                            onclick="updateEyeSelection(44, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>
<<<<<<< HEAD

                        <script>
                          // Function to update Eye screening selection via API.
                          function updateEyeSelection(selectedValue, date, client, service) {
                            $.ajax({
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

                        // On page load, retrieve the existing outcome selection and pre-check the corresponding radio button.
                        $(document).ready(function() {
                            $.ajax({
<<<<<<< HEAD
                                url: base_url + "APIs/opd/updateOutcomeSelection.php",
                                type: "GET",
                                data: "action=get" +
                                    "&date=" + "<?= $date_opd ?>" +
                                    "&client=" + "<?= $code ?>" +
                                    "&service=" + "<?= $service ?>",
                                success: function(response) {
                                    if (response.status === 'success' && response.selected !==
                                        null) {
                                        $("input[name='outcome_selection'][id='pcm" + response
                                            .selected + "']").prop("checked", true);
                                    }
                                },
                                error: function(jXHR, textStatus, errorThrown) {
                                    console.log("Error retrieving outcome selection: " +
                                        errorThrown);
                                }
=======
>>>>>>> la-paix
                              url: base_url + "APIs/opd/updateEyeSelection.php",
                              type: "GET",
                              data: "value=" + selectedValue +
                                "&date=" + date +
                                "&client=" + client +
                                "&service=" + service +
                                "&type=radio",
<<<<<<< HEAD
                              success: function(response) {
                                console.log("Eye screening updated: " +
                                  response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              success: function (response) {
                                console.log("Eye screening updated: " +
                                  response.message);
                              },
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating Eye screening: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing Eye screening selection and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateEyeSelection.php",
                              type: "GET",
                              data: "action=get" +
                                "&date=" + "<?= $date_opd ?>" +
                                "&client=" + "<?= $code ?>" +
                                "&service=" + "<?= $service ?>",
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='eye_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving Eye screening selection: " +
                                  errorThrown);
                              }
<<<<<<< HEAD
                            });
                          });
                        </script>
                      </details>
                    </div>
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
                            });
                        });
                        </script>
                    </div>
<<<<<<< HEAD
                    <a href="../new.php?client_id=<?= $code ?>" target="_blank" class="btn btn-success mb-1">Historique
                    </a>
                </div>
                <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 80%;">
                    <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                        aria-labelledby="v-pills-home-tab">
                        <?php
						require_once __DIR__ . '/../app/views/manage_consult.php';
						?>
                    </div>
                    <div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel"
                        aria-labelledby="v-GroupName2Div-tab" style="height: 220px;">
                        <section class="questions">
                            <div class="row">
                                <div class="col-md-4 ">
                                    <details>
                                        <summary>
                                            Dépistage TB, TB Screening <br>
                                            Y = Presumptive TB
                                            <!-- Radio button for Y selection (indicator id 26) -->
                                            <input type="radio" name="tb_selection" id="pcm26"
                                                onclick="updateTBSelection(26, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            N = not presumptive
                                            <!-- Radio button for N selection (indicator id 27) -->
                                            <input type="radio" name="tb_selection" id="pcm27"
                                                onclick="updateTBSelection(27, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

                                        <script>
                                        // Function to update TB screening selection via API.
                                        function updateTBSelection(selectedValue, date, client, service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateTBSelection.php",
                                                type: "GET",
                                                data: "value=" + selectedValue +
                                                    "&date=" + date +
                                                    "&client=" + client +
                                                    "&service=" + service +
                                                    "&type=radio",
                                                success: function(response) {
                                                    console.log("TB screening updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating TB screening: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing TB screening selection and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateTBSelection.php",
                                                type: "GET",
                                                data: "action=get" +
                                                    "&date=" + "<?= $date_opd ?>" +
                                                    "&client=" + "<?= $code ?>" +
                                                    "&service=" + "<?= $service ?>",
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='tb_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving TB screening selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>

                                        // On page load, retrieve the existing TB screening selection and pre-check the
                                        radio button.
                                        $(document).ready(function() {
                                        $.ajax({
                                        url: "http://localhost/hie/medisoft/APIs/opd/updateTBSelection.php",
                                        type: "GET",
                                        data: "action=get" +
                                        "&date=" + "<?= $date_opd ?>" +
                                        "&client=" + "<?= $code ?>" +
                                        "&service=" + "<?= $service ?>",
                                        success: function(response) {
                                        if (response.status === 'success' &&
                                        response.selected !== null) {
                                        $("input[name='tb_selection'][id='pcm" +
                                        response.selected + "']"
                                        ).prop("checked", true);
                                        }
                                        },
                                        error: function(jXHR, textStatus,
                                        errorThrown) {
                                        console.log(
                                        "Error retrieving TB screening selection: " +
                                        errorThrown);
                                        }
                                        });
                                        });
                                        </script>

                                        <script>
                                        // Function to update HIV selection via API.
                                        function updateHIVSelection(selectedValue, date, client, service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateHIVSelection.php",
                                                type: "GET",
                                                data: "value=" + selectedValue +
                                                    "&date=" + date +
                                                    "&client=" + client +
                                                    "&service=" + service +
                                                    "&type=radio",
                                                success: function(response) {
                                                    console.log("HIV selection updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating HIV selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing HIV screening selection and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateHIVSelection.php",
                                                type: "GET",
                                                data: "action=get" +
                                                    "&date=" + "<?= $date_opd ?>" +
                                                    "&client=" + "<?= $code ?>" +
                                                    "&service=" + "<?= $service ?>",
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        // Pre-check the radio button corresponding to the selected indicator.
                                                        $("input[name='hiv_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving HIV selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                        aria-labelledby="v-GroupName3Div-tab" style="height: 220px;">
                        <section class="questions">
                            <div class="row">
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Dépistage OEIL / EYE Screening:<br>
                                            YES
                                            <input type="radio" name="eye_selection" id="pcm42"
                                                onclick="updateEyeSelection(42, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            NO
                                            <input type="radio" name="eye_selection" id="pcm43"
                                                onclick="updateEyeSelection(43, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas fait
                                            <input type="radio" name="eye_selection" id="pcm44"
                                                onclick="updateEyeSelection(44, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

                                        <script>
                                        // Function to update Eye screening selection via API.
                                        function updateEyeSelection(selectedValue, date, client, service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateEyeSelection.php",
                                                type: "GET",
                                                data: "value=" + selectedValue +
                                                    "&date=" + date +
                                                    "&client=" + client +
                                                    "&service=" + service +
                                                    "&type=radio",
                                                success: function(response) {
                                                    console.log("Eye screening updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating Eye screening: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing Eye screening selection and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateEyeSelection.php",
                                                type: "GET",
                                                data: "action=get" +
                                                    "&date=" + "<?= $date_opd ?>" +
                                                    "&client=" + "<?= $code ?>" +
                                                    "&service=" + "<?= $service ?>",
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='eye_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving Eye screening selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel"
                        aria-labelledby="v-GroupName4Div-tab" style="height: 220px;">
                        <section class="questions">
                            <div class="row">
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Dépistage IST :<br>
                                            Positif (PRESISE IST &nbsp;
                                            <input type="text" id="ist_comment" placeholder="Type IST details"
                                                style="width:140px;" onblur="if(this.value.trim() != '') {
=======
>>>>>>> la-paix
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel" aria-labelledby="v-GroupName4Div-tab"
                style="height: 220px;">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Dépistage IST :<br>
                          Positif (PRESISE IST &nbsp;
                          <input type="text" id="ist_comment" placeholder="Type IST details" style="width:140px;"
                            onblur="if(this.value.trim() != '') {
<<<<<<< HEAD
                                                $('#pcm13').prop('checked', true);
                                                updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                            }" />
                          <input type="radio" name="ist_selection" id="pcm13"
                            onclick="updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ist_comment').val())" />
                          )<br>
                          Négatif
                          <input type="radio" name="ist_selection" id="pcm14"
                            onclick="updateISTSelection(14, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas fait
                          <input type="radio" name="ist_selection" id="pcm15"
                            onclick="updateISTSelection(15, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas Applicable
                          <input type="radio" name="ist_selection" id="pcm16"
                            onclick="updateISTSelection(16, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
                                                $('#pcm13').prop('checked', true);
                                                updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                            }" />
                                            <input type="radio" name="ist_selection" id="pcm13"
                                                onclick="updateISTSelection(13, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ist_comment').val())" />
                                            )<br>
                                            Négatif
                                            <input type="radio" name="ist_selection" id="pcm14"
                                                onclick="updateISTSelection(14, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas fait
                                            <input type="radio" name="ist_selection" id="pcm15"
                                                onclick="updateISTSelection(15, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas Applicable
                                            <input type="radio" name="ist_selection" id="pcm16"
                                                onclick="updateISTSelection(16, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

<<<<<<< HEAD
                                        <script>
                                        // Function to update IST screening selection via API.
                                        function updateISTSelection(selectedValue, date, client, service,
                                            comment = "") {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateISTSelection.php",
                                                type: "GET",
                                                data: {
                                                    value: selectedValue,
                                                    date: date,
                                                    client: client,
                                                    service: service,
                                                    comment: comment,
                                                    type: "radio"
                                                },
                                                success: function(response) {
                                                    console.log("IST screening updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating IST screening: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing IST screening selection and pre-check the radio button.
                                        // If indicator 13 is selected and a comment exists, populate the input box.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateISTSelection.php",
                                                type: "GET",
                                                data: {
                                                    action: "get",
                                                    date: "<?= $date_opd ?>",
                                                    client: "<?= $code ?>",
                                                    service: "<?= $service ?>"
                                                },
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='ist_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                        if (response.selected == 13 &&
                                                            response.comment) {
                                                            $("#ist_comment").val(
                                                                response.comment);
                                                        }
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving IST screening selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Dépistage Nutrition :<br>
                                            Positif
                                            <input type="radio" name="nutrition_selection" id="pcm17"
                                                onclick="updateNutritionSelection(17, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Négatif
                                            <input type="radio" name="nutrition_selection" id="pcm18"
                                                onclick="updateNutritionSelection(18, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas fait
                                            <input type="radio" name="nutrition_selection" id="pcm19"
                                                onclick="updateNutritionSelection(19, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas Applicable
                                            <input type="radio" name="nutrition_selection" id="pcm20"
                                                onclick="updateNutritionSelection(20, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

                                        <script>
                                        // Function to update Nutrition screening selection via API.
                                        function updateNutritionSelection(selectedValue, date, client,
                                            service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateNutritionSelection.php",
                                                type: "GET",
                                                data: {
                                                    value: selectedValue,
                                                    date: date,
                                                    client: client,
                                                    service: service,
                                                    type: "radio"
                                                },
                                                success: function(response) {
                                                    console.log(
                                                        "Nutrition screening updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating Nutrition screening: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing Nutrition screening selection and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateNutritionSelection.php",
                                                type: "GET",
                                                data: {
                                                    action: "get",
                                                    date: "<?= $date_opd ?>",
                                                    client: "<?= $code ?>",
                                                    service: "<?= $service ?>"
                                                },
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='nutrition_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving Nutrition screening selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
                        aria-labelledby="v-GroupName5Div-tab" style="height: 220px;">
                        <section class="questions">
                            <div class="row">
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Depistage NCDs/Screening NCDs:<br>
                                            Positif (préciser NCD &nbsp;
                                            <input type="text" id="ncd_comment" placeholder="Type NCD details"
                                                style="width:140px;" onblur="if(this.value.trim()!=''){ 
=======
>>>>>>> la-paix
                        <script>
                          // Function to update IST screening selection via API.
                          function updateISTSelection(selectedValue, date, client, service,
                            comment = "") {
                            $.ajax({
                              url: base_url + "APIs/opd/updateISTSelection.php",
                              type: "GET",
                              data: {
                                value: selectedValue,
                                date: date,
                                client: client,
                                service: service,
                                comment: comment,
                                type: "radio"
                              },
<<<<<<< HEAD
                              success: function(response) {
                                console.log("IST screening updated: " +
                                  response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              success: function (response) {
                                console.log("IST screening updated: " +
                                  response.message);
                              },
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating IST screening: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing IST screening selection and pre-check the radio button.
                          // If indicator 13 is selected and a comment exists, populate the input box.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateISTSelection.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date_opd ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='ist_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                  if (response.selected == 13 &&
                                    response.comment) {
                                    $("#ist_comment").val(
                                      response.comment);
                                  }
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving IST screening selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Dépistage Nutrition :<br>
                          Positif
                          <input type="radio" name="nutrition_selection" id="pcm17"
                            onclick="updateNutritionSelection(17, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Négatif
                          <input type="radio" name="nutrition_selection" id="pcm18"
                            onclick="updateNutritionSelection(18, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas fait
                          <input type="radio" name="nutrition_selection" id="pcm19"
                            onclick="updateNutritionSelection(19, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas Applicable
                          <input type="radio" name="nutrition_selection" id="pcm20"
                            onclick="updateNutritionSelection(20, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

                        <script>
                          // Function to update Nutrition screening selection via API.
                          function updateNutritionSelection(selectedValue, date, client,
                            service) {
                            $.ajax({
                              url: base_url + "APIs/opd/updateNutritionSelection.php",
                              type: "GET",
                              data: {
                                value: selectedValue,
                                date: date,
                                client: client,
                                service: service,
                                type: "radio"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                console.log(
                                  "Nutrition screening updated: " +
                                  response.message);
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating Nutrition screening: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing Nutrition screening selection and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateNutritionSelection.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date_opd ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='nutrition_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving Nutrition screening selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel" aria-labelledby="v-GroupName5Div-tab"
                style="height: 220px;">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Depistage NCDs/Screening NCDs:<br>
                          Positif (préciser NCD &nbsp;
                          <input type="text" id="ncd_comment" placeholder="Type NCD details" style="width:140px;"
                            onblur="if(this.value.trim()!=''){ 
<<<<<<< HEAD
                                                  $('#pcm31').prop('checked', true); 
                                                  updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                              }" />
                          <input type="radio" name="ncd_selection" id="pcm31"
                            onclick="updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ncd_comment').val())" />
                          )<br>
                          Négatif
                          <input type="radio" name="ncd_selection" id="pcm32"
                            onclick="updateNCDsSelection(32, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas fait
                          <input type="radio" name="ncd_selection" id="pcm33"
                            onclick="updateNCDsSelection(33, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Pas Applicable
                          <input type="radio" name="ncd_selection" id="pcm34"
                            onclick="updateNCDsSelection(34, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
                                                  $('#pcm31').prop('checked', true); 
                                                  updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                              }" />
                                            <input type="radio" name="ncd_selection" id="pcm31"
                                                onclick="updateNCDsSelection(31, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ncd_comment').val())" />
                                            )<br>
                                            Négatif
                                            <input type="radio" name="ncd_selection" id="pcm32"
                                                onclick="updateNCDsSelection(32, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas fait
                                            <input type="radio" name="ncd_selection" id="pcm33"
                                                onclick="updateNCDsSelection(33, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Pas Applicable
                                            <input type="radio" name="ncd_selection" id="pcm34"
                                                onclick="updateNCDsSelection(34, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

<<<<<<< HEAD
                                        <script>
                                        // Function to update NCDs screening selection via API.
                                        function updateNCDsSelection(selectedValue, date, client, service,
                                            comment = "") {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateNCDsSelection.php",
                                                type: "GET",
                                                data: {
                                                    value: selectedValue,
                                                    date: date,
                                                    client: client,
                                                    service: service,
                                                    comment: comment,
                                                    type: "radio"
                                                },
                                                success: function(response) {
                                                    console.log("NCDs selection updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating NCDs selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing NCDs screening selection and pre-check the radio button,
                                        // and if the selection is 31, fill the input box with the stored comment.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateNCDsSelection.php",
                                                type: "GET",
                                                data: {
                                                    action: "get",
                                                    date: "<?= $date_opd ?>",
                                                    client: "<?= $code ?>",
                                                    service: "<?= $service ?>"
                                                },
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='ncd_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                        if (response.selected == 31 &&
                                                            response.comment) {
                                                            $("#ncd_comment").val(
                                                                response.comment);
                                                        }
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving NCDs selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel"
                        aria-labelledby="v-GroupName6Div-tab" style="height: 220px;">
                        <section class="questions">
                            <div class="row">
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Statut d'enregistrement:<br>
                                            Referée
                                            <input type="radio" name="status_selection" id="pcm4"
                                                onclick="updateStatusEnregistrement(4, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Patient habituel
                                            <input type="radio" name="status_selection" id="pcm5"
                                                onclick="updateStatusEnregistrement(5, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Contre référe
                                            <input type="radio" name="status_selection" id="pcm6"
                                                onclick="updateStatusEnregistrement(6, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

                                        <script>
                                        // Function to update registration status via API.
                                        function updateStatusEnregistrement(selectedValue, date, client,
                                            service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateStatusEnregistrement.php",
                                                type: "GET",
                                                data: {
                                                    value: selectedValue,
                                                    date: date,
                                                    client: client,
                                                    service: service,
                                                    type: "radio"
                                                },
                                                success: function(response) {
                                                    console.log(
                                                        "Registration status updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating registration status: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing registration status and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url +
                                                    "APIs/opd/updateStatusEnregistrement.php",
                                                type: "GET",
                                                data: {
                                                    action: "get",
                                                    date: "<?= $date_opd ?>",
                                                    client: "<?= $code ?>",
                                                    service: "<?= $service ?>"
                                                },
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='status_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving registration status: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Etat Gravidique:<br>
                                            Enceinte
                                            <input type="radio" name="gravidique_selection" id="pcm10"
                                                onclick="updateGravidiqueSelection(10, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Non Enceinte
                                            <input type="radio" name="gravidique_selection" id="pcm11"
                                                onclick="updateGravidiqueSelection(11, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Non applicable
                                            <input type="radio" name="gravidique_selection" id="pcm12"
                                                onclick="updateGravidiqueSelection(12, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

                                        <script>
                                        // Function to update Gravidique selection via API.
                                        function updateGravidiqueSelection(selectedValue, date, client,
                                            service) {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateGravidiqueSelection.php",
                                                type: "GET",
                                                data: "value=" + selectedValue +
                                                    "&date=" + date +
                                                    "&client=" + client +
                                                    "&service=" + service +
                                                    "&type=radio",
                                                success: function(response) {
                                                    console.log(
                                                        "Gravidique selection updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating Gravidique selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        // On page load, retrieve the existing Gravidique selection and pre-check the radio button.
                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url +
                                                    "APIs/opd/updateGravidiqueSelection.php",
                                                type: "GET",
                                                data: "action=get" +
                                                    "&date=" + "<?= $date_opd ?>" +
                                                    "&client=" + "<?= $code ?>" +
                                                    "&service=" + "<?= $service ?>",
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='gravidique_selection'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving Gravidique selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                                <div class="col-md-4">
                                    <details>
                                        <summary>
                                            Resultat Ex Parasitologique (TDR ou GE):<br>
                                            Positif (with details &nbsp;
                                            <input type="text" id="ex_paras_comment" placeholder="Type details"
                                                style="width:140px;" onblur="if(this.value.trim() != '') {
=======
>>>>>>> la-paix
                        <script>
                          // Function to update NCDs screening selection via API.
                          function updateNCDsSelection(selectedValue, date, client, service,
                            comment = "") {
                            $.ajax({
                              url: base_url + "APIs/opd/updateNCDsSelection.php",
                              type: "GET",
                              data: {
                                value: selectedValue,
                                date: date,
                                client: client,
                                service: service,
                                comment: comment,
                                type: "radio"
                              },
<<<<<<< HEAD
                              success: function(response) {
                                console.log("NCDs selection updated: " +
                                  response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              success: function (response) {
                                console.log("NCDs selection updated: " +
                                  response.message);
                              },
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating NCDs selection: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing NCDs screening selection and pre-check the radio button,
                          // and if the selection is 31, fill the input box with the stored comment.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateNCDsSelection.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date_opd ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='ncd_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                  if (response.selected == 31 &&
                                    response.comment) {
                                    $("#ncd_comment").val(
                                      response.comment);
                                  }
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving NCDs selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel" aria-labelledby="v-GroupName6Div-tab"
                style="height: 220px;">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Statut d'enregistrement:<br>
                          Referée
                          <input type="radio" name="status_selection" id="pcm4"
                            onclick="updateStatusEnregistrement(4, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Patient habituel
                          <input type="radio" name="status_selection" id="pcm5"
                            onclick="updateStatusEnregistrement(5, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Contre référe
                          <input type="radio" name="status_selection" id="pcm6"
                            onclick="updateStatusEnregistrement(6, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

                        <script>
                          // Function to update registration status via API.
                          function updateStatusEnregistrement(selectedValue, date, client,
                            service) {
                            $.ajax({
                              url: base_url + "APIs/opd/updateStatusEnregistrement.php",
                              type: "GET",
                              data: {
                                value: selectedValue,
                                date: date,
                                client: client,
                                service: service,
                                type: "radio"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                console.log(
                                  "Registration status updated: " +
                                  response.message);
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating registration status: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing registration status and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateStatusEnregistrement.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date_opd ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='status_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving registration status: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Etat Gravidique:<br>
                          Enceinte
                          <input type="radio" name="gravidique_selection" id="pcm10"
                            onclick="updateGravidiqueSelection(10, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Non Enceinte
                          <input type="radio" name="gravidique_selection" id="pcm11"
                            onclick="updateGravidiqueSelection(11, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Non applicable
                          <input type="radio" name="gravidique_selection" id="pcm12"
                            onclick="updateGravidiqueSelection(12, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

                        <script>
                          // Function to update Gravidique selection via API.
                          function updateGravidiqueSelection(selectedValue, date, client,
                            service) {
                            $.ajax({
                              url: base_url + "APIs/opd/updateGravidiqueSelection.php",
                              type: "GET",
                              data: "value=" + selectedValue +
                                "&date=" + date +
                                "&client=" + client +
                                "&service=" + service +
                                "&type=radio",
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                console.log(
                                  "Gravidique selection updated: " +
                                  response.message);
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating Gravidique selection: " +
                                  errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the existing Gravidique selection and pre-check the radio button.
<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateGravidiqueSelection.php",
                              type: "GET",
                              data: "action=get" +
                                "&date=" + "<?= $date_opd ?>" +
                                "&client=" + "<?= $code ?>" +
                                "&service=" + "<?= $service ?>",
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='gravidique_selection'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving Gravidique selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-4">
                      <details>
                        <summary>
                          Resultat Ex Parasitologique (TDR ou GE):<br>
                          Positif (with details &nbsp;
                          <input type="text" id="ex_paras_comment" placeholder="Type details" style="width:140px;"
                            onblur="if(this.value.trim() != '') {
<<<<<<< HEAD
                                                  $('#pcm38').prop('checked', true);
                                                  updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                              }" />
                          <input type="radio" name="ex_parasitologique" id="pcm46"
                            onclick="updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ex_paras_comment').val())" />
                          )<br>
                          Negatif
                          <input type="radio" name="ex_parasitologique" id="pcm47"
                            onclick="updateExParasitologiqueSelection(47, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                          Non applicable
                          <input type="radio" name="ex_parasitologique" id="pcm48"
                            onclick="updateExParasitologiqueSelection(48, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                        </summary>

=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
                                                  $('#pcm38').prop('checked', true);
                                                  updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', this.value);
                                              }" />
                                            <input type="radio" name="ex_parasitologique" id="pcm46"
                                                onclick="updateExParasitologiqueSelection(46, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>', $('#ex_paras_comment').val())" />
                                            )<br>
                                            Negatif
                                            <input type="radio" name="ex_parasitologique" id="pcm47"
                                                onclick="updateExParasitologiqueSelection(47, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                            Non applicable
                                            <input type="radio" name="ex_parasitologique" id="pcm48"
                                                onclick="updateExParasitologiqueSelection(48, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />
                                        </summary>

<<<<<<< HEAD
                                        <script>
                                        // Function to update Ex Parasitologique selection via API.
                                        function updateExParasitologiqueSelection(selectedValue, date,
                                            client, service, comment = "") {
                                            $.ajax({
                                                url: base_url + "APIs/opd/updateExParasitologiqueSelection.php",
                                                type: "GET",
                                                data: {
                                                    value: selectedValue,
                                                    date: date,
                                                    client: client,
                                                    service: service,
                                                    comment: comment,
                                                    type: "radio"
                                                },
                                                success: function(response) {
                                                    console.log(
                                                        "Ex Parasitologique selection updated: " +
                                                        response.message);
                                                },
                                                error: function(jXHR, textStatus, errorThrown) {
                                                    alert("Error updating Ex Parasitologique selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        }

                                        $(document).ready(function() {
                                            $.ajax({
                                                url: base_url +
                                                    "APIs/opd/updateExParasitologiqueSelection.php",
                                                type: "GET",
                                                data: {
                                                    action: "get",
                                                    date: "<?= $date_opd ?>",
                                                    client: "<?= $code ?>",
                                                    service: "<?= $service ?>"
                                                },
                                                success: function(response) {
                                                    if (response.status === 'success' &&
                                                        response.selected !== null) {
                                                        $("input[name='ex_parasitologique'][id='pcm" +
                                                            response.selected + "']"
                                                        ).prop("checked", true);
                                                        if (response.selected == 38 &&
                                                            response.comment) {
                                                            $("#ex_paras_comment").val(
                                                                response.comment);
                                                        }
                                                    }
                                                },
                                                error: function(jXHR, textStatus,
                                                    errorThrown) {
                                                    console.log(
                                                        "Error retrieving Ex Parasitologique selection: " +
                                                        errorThrown);
                                                }
                                            });
                                        });
                                        </script>
                                    </details>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
                        aria-labelledby="v-pills-settings-tab" style="height: 220px;">...</div>
                    <div class="border border-danger mt-5 shadow rounded">
                        <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                    </div>
                </div>
=======
>>>>>>> la-paix
                        <script>
                          // Function to update Ex Parasitologique selection via API.
                          function updateExParasitologiqueSelection(selectedValue, date,
                            client, service, comment = "") {
                            $.ajax({
                              url: base_url + "APIs/opd/updateExParasitologiqueSelection.php",
                              type: "GET",
                              data: {
                                value: selectedValue,
                                date: date,
                                client: client,
                                service: service,
                                comment: comment,
                                type: "radio"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                console.log(
                                  "Ex Parasitologique selection updated: " +
                                  response.message);
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus, errorThrown) {
=======
                              error: function (jXHR, textStatus, errorThrown) {
>>>>>>> la-paix
                                alert("Error updating Ex Parasitologique selection: " +
                                  errorThrown);
                              }
                            });
                          }

<<<<<<< HEAD
                          $(document).ready(function() {
=======
                          $(document).ready(function () {
>>>>>>> la-paix
                            $.ajax({
                              url: base_url + "APIs/opd/updateExParasitologiqueSelection.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date_opd ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
<<<<<<< HEAD
                              success: function(response) {
=======
                              success: function (response) {
>>>>>>> la-paix
                                if (response.status === 'success' &&
                                  response.selected !== null) {
                                  $("input[name='ex_parasitologique'][id='pcm" +
                                    response.selected + "']"
                                  ).prop("checked", true);
                                  if (response.selected == 38 &&
                                    response.comment) {
                                    $("#ex_paras_comment").val(
                                      response.comment);
                                  }
                                }
                              },
<<<<<<< HEAD
                              error: function(jXHR, textStatus,
=======
                              error: function (jXHR, textStatus,
>>>>>>> la-paix
                                errorThrown) {
                                console.log(
                                  "Error retrieving Ex Parasitologique selection: " +
                                  errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab"
                style="height: 220px;">...</div>
              <div class="border border-danger mt-5 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
              </div>
<<<<<<< HEAD
            </div>
          </div>
        </div>
      </div>
      <script defer src="js/navbar.js"></script>
      <script src="js/consultation.js"></script>
      <script src="../app/views/js/manage_orders.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
=======
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
            </div>
        </div>
    </div>
<<<<<<< HEAD
    </div>
    </div>
=======
  </div>
  <script defer src="js/navbar.js"></script>
  <script src="js/consultation.js"></script>
  <script src="../app/views/js/manage_orders.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd
>>>>>>> la-paix
</body>

</html>