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
                        <label class="my-1 h6 bg-light border border-light p-2 rounded">
                            <?php include_once(__DIR__ . '/../app/views/cpn_form.php');
                            ?>
                        </label>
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
                            <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">CPN
                                Follow Up</button>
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
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab"
                            role="tablist" aria-orientation="vertical" style="width: 20%;">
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

                            <!-- <button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName4Div" type="button" role="tab"
                                aria-controls="v-GroupName4Div" aria-selected="false">other contact</button> -->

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

                        <div class="tab-content ml-3 bg-white p-2 rounded" id="v-pills-tabContent"
                            style="width: 80%;">
                            <div class="tab-pane fade show mr-5 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php
                                require_once __DIR__ . '/../app/views/manage_consult.php';
                                ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel"
                                aria-labelledby="v-GroupName1Div-tab" style="height: 320px;">
                                <?php
                                require_once __DIR__ . '/components/obstretic_history.php';     ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-GroupName2Div-tab" style="height: 320px;"> <br>
                                <?php
                                require_once __DIR__ . '/components/accompaniment.php';   ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-GroupName3Div-tab" style="height: 500px;"> <br>
                                <?php
                                require_once __DIR__ . '/components/1st_contact.php'; ?>
                            </div>
                            <!-- <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel"
                                aria-labelledby="v-GroupName4Div-tab" style="height: 320px;">
                                <?php
                                require_once __DIR__ . '/components/other_contact.php'; ?>
                            </div> -->
                            <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
                                aria-labelledby="v-GroupName5Div-tab" style="height: 320px;">
                                <?php
                                require_once __DIR__ . '/components/ppfp_counselling.php';  ?>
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
    const form = document.getElementById('obstetricForm');
    const feedback = document.getElementById('feedback');

    const urlParams = new URLSearchParams(window.location.search);
    const clientId = urlParams.get('client_id');

    // Set hidden input (if exists)
    const clientInput = document.getElementById('client_id');
    if (clientInput && clientId) {
        clientInput.value = clientId;
    }

    // Auto-fetch and populate saved data
    if (clientId) {
        fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    const savedData = data.data;
                    Object.entries(savedData).forEach(([key, value]) => {
                        const input = form.querySelector(`[name="${key}"]`);
                        if (input) {
                            if (input.type === 'radio' || input.type === 'checkbox') {
                                const match = form.querySelector(`[name="${key}"][value="${value}"]`);
                                if (match) match.checked = true;
                            } else {
                                input.value = value;
                            }
                        }
                    });
                }
            });
    }

    // Submit on input change
    form.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('change', submitForm);
    });

    function submitForm() {
        const formData = new FormData(form);
        const jsonData = {};

        formData.forEach((value, key) => {
            jsonData[key] = value;
        });

        if (!jsonData.client_id && clientId) {
            jsonData.client_id = clientId;
        }

        if (!jsonData.client_id) {
            showFeedback('❌ Missing client_id. Cannot submit.', 'danger');
            return;
        }

        fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(jsonData)
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.text();
        })
        .then(text => {
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    showFeedback('✅ ' + data.message, 'success');
                } else {
                    showFeedback('❌ ' + data.message, 'danger');
                }
            } catch (err) {
                showFeedback('❌ Invalid server response.', 'info');
            }
        })
        .catch(error => {
            showFeedback('❌ Error submitting data.', 'info');
        });
    }

    function showFeedback(message, type) {
        feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => {
            feedback.innerHTML = '';
        }, 3000);
    }

    // -----------------------------
    // DPA & AGE GESTATION Calculation (with auto-save)
    // -----------------------------
    const ddrInput = document.getElementById('ddr'); // Date of last menstruation
    const dpaInput = document.getElementById('dpa'); // Due date
    const ageGestationInput = document.getElementById('age_gestation'); // Gestational age in weeks

    function calculateDates() {
        const ddrDate = new Date(ddrInput.value);
        if (isNaN(ddrDate)) return; // Invalid date

        let dpaDate = new Date(ddrDate);
        const month = ddrDate.getMonth(); // 0 = January

        if (month >= 0 && month <= 2) {
            // Jan - Mar: Add 9 months, 7 days
            dpaDate.setMonth(dpaDate.getMonth() + 9);
            dpaDate.setDate(dpaDate.getDate() + 7);
        } else {
            // Apr - Dec: Subtract 3 months, add 7 days
            dpaDate.setMonth(dpaDate.getMonth() - 3);
            dpaDate.setDate(dpaDate.getDate() + 7);
        }

        dpaInput.value = dpaDate.toISOString().split('T')[0];

        const today = new Date();
        const diffWeeks = Math.floor((today - ddrDate) / (1000 * 60 * 60 * 24 * 7));
        ageGestationInput.value = diffWeeks;

        // Auto-save after calculating
        submitForm();
    }

    ddrInput.addEventListener('change', calculateDates);

    // Auto-trigger if pre-filled (e.g., editing existing record)
    if (ddrInput.value) calculateDates();
});
</script>




</html>