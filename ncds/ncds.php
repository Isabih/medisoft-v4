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
    <title>Medisoft OPD</title>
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
<?php  ?>

<body>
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
                    <!-- doctor's note -->
                    <?php
                    require_once __DIR__ . '/sections/doctor-notes.php';
                    ?>
                </div>
                <?php
                require_once __DIR__ . '/../app/rhie/history_popup.php';
                require_once __DIR__ . '/sections/ncds_followup.php';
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
                            <button class="btn btn-outline-dark position-relative m-2" onclick="openPopupNCDs()">NCDs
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
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 20%;">
                            <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>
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
                            require_once __DIR__ . '/appointment.php';
                          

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
                            </div>
                            <div class="tab-pane fade" id="v-GroupName1Div" role="tabpanel"
                                aria-labelledby="v-GroupName1Div-tab" style="height: auto;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <?php include './gauge-chart.php' ?>
                                        </div>
                                        <div class="col-md-8">
                                            <?php include './line-chart.php' ?>
                                        </div>
                                        <div class="col-md-12">
                                            <table style="width:99%" border="1" class="table table-bordered table-sm">
                                                <tr>
                                                    <th colspan="18" style="text-align:center;">NCDS</th>
                                                </tr>
                                                <tr style="font-size: small;">
                                                    <td>Mois 0 <br> Month 0 </td>
                                                    <td>Mois 1 <br> Month 1 </td>
                                                    <td>Mois 2 <br> Month 2 </td>
                                                    <td>Mois 3 <br> Month 3 </td>
                                                    <td>Mois 4 <br> Month 4 </td>
                                                    <td>Mois 5 <br> Month 5 </td>
                                                    <td colspan="2" style="background: #EFEFEF;">Mois 6 <br> Month 6 </td>
                                                    <td>Mois 7 <br> Month 7 </td>
                                                    <td>Mois 8 <br> Month 8 </td>
                                                    <td>Mois 9 <br> Month 9 </td>
                                                    <td>Mois 10 <br> Month 10 </td>
                                                    <td>Mois 11 <br> Month 11 </td>
                                                    <td colspan="4" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
                                                    </td>
                                                </tr>
                                                <tr style="font-size: small;">
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA/TTT</td>
                                                    <td>Proteinurie</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA <br> /TTT</td>
                                                    <td>TA/TTT</td>
                                                    <td>Creatinine</td>
                                                    <td>Proteinurie</td>
                                                    <td>Fond d'Oeil</td>
                                                </tr>
                                                <tr style="font-size: medium;">
                                                    <td><?= $vitals['Pressure'] ?? 'N/A'; ?></td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td rowspan="2"></td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td rowspan="2">&nbsp;</td>
                                                    <td rowspan="2">&nbsp;</td>
                                                    <td rowspan="2"></td>
                                                </tr>
                                                <tr style="font-size: medium;">
                                                    <td><?= '1A' ?? 'N/A'; ?> </td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                    <td>&nbsp;</td>
                                                </tr>

                                            </table>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-GroupName2Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4 ">
                                            Nurse Dashboard
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-GroupName3Div-tab" style="height: 220px;">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4 ">
                                            <?php include './appoitment.php' ?>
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
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>