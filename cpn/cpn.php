<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
$service = $_GET['service'];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include '../link.php';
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
                            <?php include_once(__DIR__ . '/../app/views/ncds_form.php');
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
                                aria-controls="v-GroupName2Div" aria-selected="false">accompagnment</button>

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
                                <center> ITBN <br>
                                    Yes
                                    <input type="radio" name="fever_history" id="pcm35"
                                        onclick="updateFeverHistorySelection(35, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /> &nbsp;&nbsp;&nbsp;
                                    No
                                    <input type="radio" name="fever_history" id="pcm36"
                                        onclick="updateFeverHistorySelection(36, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
                                    <input type="date" class="form-control" id="date" name="date" required>
                                </center>

                                <script>
                                    // Function to update fever history selection via API.
                                    function updateFeverHistorySelection(selectedValue, date, client, service) {
                                        $.ajax({
                                            url: "http://localhost/hie/medisoft/APIs/opd/updateFeverHistorySelection.php",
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
                                            url: "http://localhost/hie/medisoft/APIs/opd/updateFeverHistorySelection.php",
                                            type: "GET",
                                            data: {
                                                action: "get",
                                                date: "<?= $date_opd ?>",
                                                client: "<?= $code ?>",
                                                service: "<?= $service ?>"
                                            },
                                            success: function(response) {
                                                if (response.status === 'success' && response.selected !== null) {
                                                    $("input[name='fever_history'][id='pcm" + response.selected + "']").prop("checked", true);
                                                }
                                            },
                                            error: function(jXHR, textStatus, errorThrown) {
                                                console.log("Error retrieving fever history selection: " + errorThrown);
                                            }
                                        });
                                    });
                                </script>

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
                                aria-labelledby="v-GroupName2Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-3 p-2 rounded">

                                            <summary>
                                                <select class="form-control " id="martial_status" name="martial_status" required>
                                                    <option value="" selected>-- Select martial status--</option>
                                                    <option id=1 value="1">Single</option>
                                                    <option id=2 value="2">married</option>
                                                    <option id=3 value="3">devorced</option>
                                                    <option id=4 value="4">widower</option>
                                                    
                                                </select>&nbsp;
                                                <input type="text" class="form-control" id="gravidity" name="text" placeholder="gravidity" required>&nbsp;
                                                <input type="text" class="form-control" id="parite" name="gravity" placeholder="parite" required>

                                            </summary>

                                        </div>
                                        <div class="col-md-3 ">
                                            <summary>
                                                <input type="text" class="form-control" id="alive" name="alive" placeholder="child alive" required>&nbsp;
                                                <input type="text" class="form-control" id="stillbirth" name="stillbirth" placeholder="stillbirth" required>&nbsp;
                                                <input type="text" class="form-control" id="abortion" name="abortion" placeholder="abortion" required>
                                               
                                            </summary>
                                        </div>
                                        <div class="col-md-4 ">
                                            <summary>
                                                <input type="text" class="form-control" id="section" name="section" placeholder=" c section" required>&nbsp;
                                                <fieldset class="col-md-12 border" style="font-size:16px; width: 150%;">
                                                    <legend class="text-info" style="font-size:medium;width: 150%;">born</legend>
                                                    <div class="d-flex">
                                                        <div class="mr-8">
                                                            <div class="p-1 bd-highlight">
                                                                &nbsp;<input type="date" class="form-control" id="gravity" name="text" placeholder="gravity" required>
                                                            </div>
                                                        </div>
                                                        <div class="mr-8">

                                                            yes
                                                            <input type="radio" name="hiv_selection" id="">
                                                            no
                                                            <input type="radio" name="hiv_selection" id="">

                                                        </div>

                                                    </div>
                                                </fieldset>
                                            </summary>
                                        </div>
                                        <div class="col-md-3 ">
                                            <summary>
                                                <input type="text" class="form-control" id="martial" name="text" placeholder="DDR" required>&nbsp;
                                                <input type="text" class="form-control" id="gravity" name="text" placeholder="DPA" required>&nbsp;
                                                <input type="text" class="form-control" id="parity" name="text" placeholder="Age gest./" required>
                                            </summary>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-GroupName2Div-tab" style="height: 220px;"> <br>
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    accompagnment<br>
                                                    yes
                                                    <input type="radio" name="hiv_selection" id="">
                                                    no
                                                    <input type="radio" name="hiv_selection" id="">
                                                    <br>

                                                    <labe>visit on conduct</labe>
                                                    <select class="form-control " id="term" name="term" required>
                                                        <option value="" selected>-- Select conduct --</option>
                                                        <option id=1 value="1">1st conduct</option>
                                                        <option id=2 value="2">2nd conduct </option>
                                                        <option id=3 value="3">3rd conduct</option>

                                                    </select>
                                                </summary>
                                            </details>
                                        </div>
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    HIV to accompagnment
                                                    <select class="form-control " id="term" name="term" required>
                                                        <option value="" selected>-- Select result --</option>
                                                        <option id=1 value="1">Positif</option>
                                                        <option id=2 value="2">Negatif </option>
                                                        <option id=3 value="3">Pas fait</option>
                                                    </select>
                                                    <br>
                                                    F
                                                    <input type="radio" name="hiv_selection" id="">
                                                    P
                                                    <input type="radio" name="hiv_selection" id="">
                                                </summary>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-GroupName3Div-tab" style="height: 220px;"> <br>
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    <br>
                                                    <input type="text" class="form-control" id="age_gest" name="age_gest" placeholder="insert age gest" required>
                                                    &nbsp;<input type="text" class="form-control" id="MUAC" name="MUAC" placeholder="insert MUAC" required><br>
                                                </summary>
                                            </details>
                                        </div>

                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    <br>risk factors <br><textarea required></textarea>
                                                </summary>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    urinary infection<br>
                                                    N
                                                    <input type="radio" name="hiv_selection" id="">
                                                    P
                                                    <input type="radio" name="hiv_selection" id="">
                                                    <br>
                                                    Provision of folic acid<br>
                                                    Y
                                                    <input type="radio" name="hiv_selection" id="">
                                                    N
                                                    <input type="radio" name="hiv_selection" id="">
                                                </summary>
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
                                                    <labe> Conduct</labe>
                                                    <select class="form-control " id="term" name="term" required>
                                                        <option value="" selected>-- Select conduct --</option>
                                                        <option id=2 value="2">2nd conduct </option>
                                                        <option id=3 value="3">3rd conduct</option>

                                                    </select>
                                                </summary>

                                            </details>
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
                                                    PPFP Counselling<br>
                                                    yes
                                                    <input type="radio" name="yes" id="">
                                                    no
                                                    <input type="radio" name="no" id="">
                                                    <br>
                                                </summary>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    <label> if, Yes</label>
                                                    <select class="form-control " id="term" name="term" required>
                                                        <option value="" selected>-- Select FP method --</option>
                                                        <option id=ip value="ip">IP </option>
                                                        <option id=pc value="pc">PC </option>
                                                        <option id=s value="s">S </option>
                                                        <option id=i value="i">I </option>
                                                        <option id=cm value="cm">CM </option>
                                                        <option id=cf value="cf">CF </option>
                                                        <option id=b value="b">B </option>
                                                        <option id=a value="a">A </option>
                                                        <option id=lam value="lam">LAM </option>
                                                        <option id=cl value="cl">CL </option>
                                                        <option id=m value="m">M </option>
                                                        <option id=t value="t">T </option>
                                                        <option id=v value="v">V </option>

                                                    </select>
                                                </summary>
                                            </details>
                                        </div>
                                </section>
                            </div>

                            <div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel"
                                aria-labelledby="v-GroupName6Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">

                                            <summary>
                                                TD1<input type="date" class="form-control" id="TD1" name="TD1" required>&nbsp;
                                            </summary>

                                        </div>
                                        <div class="col-md-4 ">
                                            <summary>
                                                TD2 <input type="date" class="form-control" id="TD2" name="TD2" required>&nbsp;

                                            </summary>
                                        </div>

                                        <div class="col-md-4 ">
                                            <summary>
                                                TD3<input type="date" class="form-control" id="TD3" name="TD3" required>&nbsp;

                                            </summary>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName7Div" role="tabpanel"
                                aria-labelledby="v-GroupName7Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details>
                                                <summary>
                                                    Si positive,femme deja sous ARV<br>
                                                    yes
                                                    <input type="radio" name="arv" id="arv">
                                                    no
                                                    <input type="radio" name="arv" id="arv">
                                                    <br>
                                                </summary>
                                            </details><br>
                                            <details>
                                                <summary>
                                                    Test VIH du partenaire<br>
                                                    N
                                                    <input type="radio" name="hiv_selection" id="">
                                                    P
                                                    <input type="radio" name="hiv_selection" id="">
                                                    <br>
                                                    <input type="date" class="form-control" id="date" name="date" required>
                                                </summary>
                                            </details>

                                        </div>
                                        <div class="col-md-4 ">
                                               <details>
                                                <summary>
                                                   Refere dans le service de PMTCT<br>
                                                    yes
                                                    <input type="radio" name="PMTCT" id="PMTCT">
                                                    no
                                                    <input type="radio" name="PMTCT" id="PMTCT">
                                                    <br>
                                                </summary>
                                            </details>
                                            <br>
                                            <details>
                                                <summary>
                                                    Test Syphillis partenaire<br>
                                                    N
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    P
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    <br>
                                                    <input type="date" class="form-control" id="date" name="date" required>
                                                </summary>
                                            </details>
                                         
                                        </div>
                                        <div class="col-md-4 ">
                                            <details>
                                                <summary>
                                                    2 eme test HIV<br>
                                                    N
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    P
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    <br>
                                                    <input type="date" class="form-control" id="date" name="date" required>
                                                </summary>
                                            </details>
                                            <details>
                                                <summary>
                                                    3 eme test HIV<br>
                                                    N
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    P
                                                    <input type="radio" name="Syphillis" id="Syphillis">
                                                    <br>
                                                    <input type="date" class="form-control" id="date" name="date" required>
                                                </summary>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName8Div" role="tabpanel"
                                aria-labelledby="v-GroupName8Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="row">
                                            <div class="col-md-4" style="background-color: #F5F8F8FF;">
                                                <summary style="width:300%; height:180%">
                                                    <label>observation</label><br>
                                                    <textarea style="width:300%; height:50%"></textarea>
                                                </summary>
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