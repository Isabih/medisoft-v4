<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'];

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');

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
                                        url: base_url + "../APIs/opd/updateZoneSelection.php",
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
                                        url: base_url + "../APIs/opd/updateZoneSelection.php",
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
                    <div class="m-2" style="width:85% !important;">
                        <?php include __DIR__ . '/./plaintes.php' ?>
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
                            <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History (RHIE)</button>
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
                                aria-controls="v-GroupName2Div" aria-selected="false">accompaniment</button>

                            <button class="nav-link mb-1" id="v-GroupName3Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName3Div" type="button" role="tab"
                                aria-controls="v-GroupName3Div" aria-selected="false">1st contact</button>

                            <button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName4Div" type="button" role="tab"
                                aria-controls="v-GroupName4Div" aria-selected="false">other contact</button>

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
                                aria-labelledby="v-GroupName1Div-tab" style="height: auto;">
                                <section class="questions">
                                    <?php include __DIR__ . '/patient-dashboard.php' ?>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-GroupName2Div-tab" style="height: auto;">
                                <section class="questions">
                                    <div class="row">
                                        <?php include __DIR__ . '/nurse-dashboard.php' ?>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-GroupName3Div-tab" style="height: auto;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <?php include __DIR__ . '/./appoitment.php' ?>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel"
                                aria-labelledby="v-GroupName4Div-tab" style="height: 680px;overflow-x: hidden;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <?php include __DIR__ . '/appointments/set-appointment.php' ?>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
                                aria-labelledby="v-GroupName5Div-tab" style="height: 220px;">
                                <?php
                                require_once __DIR__ . '/components/ppfp_counselling.php';  ?>
                            </div>

                            <div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel"
                                aria-labelledby="v-GroupName6Div-tab" style="height: 220px;">
                                <?php
                                require_once __DIR__ . '/components/vaccination.php'; ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName7Div" role="tabpanel"
                                aria-labelledby="v-GroupName7Div-tab" style="height: 220px;">
                            <?php
                                require_once __DIR__ . '/components/hiv_testing.php'; ?>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName8Div" role="tabpanel"
                                aria-labelledby="v-GroupName8Div-tab" style="height: 220px;">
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
                const targetTabId = this.getAttribute('data-bs-target').substring(1); // Remove the '#'
                localStorage.setItem('activeTabId', targetTabId);
            });
        });
    });
</script>



</html>