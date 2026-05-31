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
/////////////////////
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'Adult') {
    $service = $client['service_id'];
    header("Location: ../opd/opd-adult.php?service=$service&client_id=$code&date=$date");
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
$service = $client['service_id'];
include __DIR__ . '/php/fun-pcmi.php';
$fullname = getNurseByDiagnostic($client_id);
$use_id = getNurseByDiagnosticID($client_id);
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src=" https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <link rel="stylesheet" href="css/accordion.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="js/pcmi.js"></script>
    <title>Medisoft PCMI<?= $client['age_group'] ?></title>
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

                        echo ', <div class="mt-1">Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )</div>';

                        // Display transfer info if service is 18
									if (!empty($code)) {
										$db = new Database();
										$pdo = $db->connect();
										if ($pdo) {
											$transfer_query = "SELECT it.transfer_reason, s.service as from_service 
												FROM internal_transfers it 
												LEFT JOIN services s ON it.from_service_id = s.id 
												WHERE it.client_id = ?  
												ORDER BY it.created_at DESC LIMIT 1";
											$stmt = $pdo->prepare($transfer_query);
											$stmt->execute([$code]);
											$transfer_row = $stmt->fetch(PDO::FETCH_ASSOC);

											if ($transfer_row) {
												echo '<div class="mt-2 p-2 bg-warning rounded">';
												echo '<strong>Transfer Information:</strong><br>';
												echo 'From Service: ' . htmlspecialchars($transfer_row['from_service'] ?? 'Unknown') . '<br>';
                                                echo 'To Service: ' . htmlspecialchars($service_name) . '<br>';
												echo 'Reason: ' . htmlspecialchars($transfer_row['transfer_reason']);
												echo '</div>';
											}
										}
									}
                        ?>
                    </div>
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row my-1 h6 bg-light border border-light p-2 rounded">
                            <?php include 'zone.php';
                            if (!empty($client)) {
                                include __DIR__ . '/./plaintes.php';
                            } else
                                echo "";
                            ?>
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
                            <?php // include 'input_vitals.php'; 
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
                                                document.getElementById('chwCheckbox').checked = response
                                                    .chwTransfer;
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
                            <button class="btn btn-warning position-relative m-2"
                                onclick="openInternalOrientation()">Internal Orientation</button>

                            <form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
                                <input type="hidden" name="client_id" value="<?= $code ?>">
                                <input type="hidden" name="date" value="<?= $date ?>">
                                <input type="hidden" name="service" value="<?= $service ?>">

                                <button type="submit" name="completed" class="btn btn-warning position-relative m-2"
                                    id="completeBtn_<?= $code ?>_<?= $date ?>_<?= $service ?>">
                                    Complete
                                </button>
                            </form>

                            <script>
                                document.addEventListener("DOMContentLoaded", function () {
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
                <div class="col-md-12 mt-1 mx-1">
                    <div class="d-flex align-items-start">
                        <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab" role="tablist"
                            aria-orientation="vertical" style="width: 20%;">
                            <div class="nav-link mb-1"><?php was_here(); ?></div>
                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                            <button class="nav-link mb-1" id="v-pills-profile-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-profile" type="button" role="tab"
                                aria-controls="v-pills-profile" aria-selected="false">Signes Generaux de
                                danger,Toux, Diarrhée</button>
                            <button class="nav-link mb-1" id="v-pills-GroupName2Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-GroupName2Div" type="button" role="tab"
                                aria-controls="v-pills-GroupName2Div" aria-selected="false">Fievre, Problemes
                                d'oreille</button>
                            <button class="nav-link mb-1" id="v-pills-GroupName3Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-GroupName3Div" type="button" role="tab"
                                aria-controls="v-pills-GroupName3Div" aria-selected="false">Anemie, Etat
                                Nutritionnel,Infection à VIH</button>
                            <button class="nav-link mb-1" id="v-GroupName4Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName4Div" type="button" role="tab"
                                aria-controls="v-GroupName4Div" aria-selected="false">Risque de TB, Etat vaccinal,
                                Vitamine A et Déparasitage</button>
                            <button class="nav-link mb-1" id="v-GroupName5Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName5Div" type="button" role="tab"
                                aria-controls="v-GroupName5Div" aria-selected="false">Evaluer l'alimentation, Autres
                                problemes</button>
                            <button class="nav-link mb-1" id="v-GroupName6Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName6Div" type="button" role="tab"
                                aria-controls="v-GroupName6Div" aria-selected="false">Conseils à la mère, Quand
                                revenir immédiatement</button>
                            <button class="nav-link mb-1" id="v-GroupName7Div-tab" data-bs-toggle="pill"
                                data-bs-target="#v-GroupName7Div" type="button" role="tab"
                                aria-controls="v-GroupName7Div" aria-selected="false">SUIVI, Nom, Prenom et
                                Signature</button>
                            <!-- <div class="nav-link mb-1">dddddddddddddd</div> -->
                            <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-settings" type="button" role="tab"
                                aria-controls="v-pills-settings" aria-selected="false">
                                Statut d'enregistrement,Etat Gravidique <br>
                                Resultat Ex Parasitologique (TDR ou GE)
                            </button>
                            <div class="nav-link mb-1">
                                <label>
                                    Résultats outcome[<br>

                                    A <input type="checkbox" id="outcome_404"
                                        onchange="updateOutcome(404, this.checked ? 1 : 0)">

                                    H <input type="checkbox" id="outcome_405"
                                        onchange="updateOutcome(405, this.checked ? 1 : 0)">

                                    R <input type="checkbox" id="outcome_406"
                                        onchange="updateOutcome(406, this.checked ? 1 : 0)">

                                    C <input type="checkbox" id="outcome_407"
                                        onchange="updateOutcome(407, this.checked ? 1 : 0)">

                                    D <input type="checkbox" id="outcome_408"
                                        onchange="updateOutcome(408, this.checked ? 1 : 0)"> ]
                                </label>
                                <script>
                                    function updateOutcome(pcmid, value) {
                                        $.get(base_url + "../APIs/pcm/updateOutcome.php", {
                                            pcmid: pcmid,
                                            value: value,
                                            comment: '',
                                            client: clientId,
                                            service: serviceId,
                                            date: date
                                        }, function (res) {
                                            console.log("Outcome update:", res);
                                        }).fail(function (xhr) {
                                            console.error("ERROR:", xhr.responseText);
                                        });
                                    }
                                    function fetchOutcome() {
                                        $.get(base_url + "../APIs/pcm/updateOutcome.php", {
                                            action: 'get',
                                            client: clientId,
                                            service: serviceId,
                                            date: date
                                        },
                                            function (res) {

                                                // console.log("FETCH:", res); 

                                                if (res.status === "success") {
                                                    const data = res.data;

                                                    for (let pcmid in data) {
                                                        const value = data[pcmid]; 

                                                        const checkbox = document.getElementById("outcome_" + pcmid);

                                                        if (checkbox) {
                                                            checkbox.checked = (value == 1);
                                                        }
                                                    }
                                                }
                                            });
                                    }

                                    $(document).ready(function () {
                                        fetchOutcome();
                                    });

                                </script>
                            </div>
                            <a href="../new.php?client_id=<?= $code ?>" target="_blank" class="btn btn-success mb-1">
                                Historique
                            </a>
                        </div>
                        <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent" style="width: 80%;">
                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php
                                require_once __DIR__ . '/../app/views/manage_consult.php';
                                ?>
                            </div>
                            <div class="tab-pane fade" id="v-pills-profile" role="tabpanel"
                                aria-labelledby="v-pills-profile-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">

                                            <details class="w-30 float-start">
                                                <summary class="fw-bold">Signes Generaux de danger</summary>
                                                <table class="table table-bordered table-sm mt-3">
                                                    <tr>
                                                        <td>
                                                            <div id="signesCheckboxes">
                                                                <input type="checkbox" id="signes_pcm1" value="1"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label for="signes_pcm1"> Incapable de boire ou de
                                                                    prendre le sein</label><br>

                                                                <input type="checkbox" id="signes_pcm2" value="2"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label for="signes_pcm2"> Vomit tout</label><br>

                                                                <input type="checkbox" id="signes_pcm3" value="3"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label for="signes_pcm3"> Antécédents de convulsions au
                                                                    cours de la maladie actuelle</label><br>

                                                                <input type="checkbox" id="signes_pcm4" value="4"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label for="signes_pcm4">
                                                                    Léthargique/inconscient</label><br>

                                                                <input type="checkbox" id="signes_pcm5" value="5"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label for="signes_pcm5"> Convulsions
                                                                    actuelles</label><br>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td>
                                                            <label>Signes de danger présent</label><br>
                                                            <div class="form-check form-check-inline">
                                                                <input class="form-check-input" type="radio"
                                                                    name="signes_pcm6" id="signes_pcm6_yes" value="6"
                                                                    onchange="updateSignesGeneraux(this)">
                                                                <label class="form-check-label"
                                                                    for="signes_pcm6_yes">Oui</label>
                                                            </div>
                                                            <div class="form-check form-check-inline">
                                                                <input class="form-check-input" type="radio"
                                                                    name="signes_pcm6" id="signes_pcm6_no" value="6"
                                                                    onchange="uncheckSignesGeneraux(6)">
                                                                <label class="form-check-label"
                                                                    for="signes_pcm6_no">Non</label>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                const clientId = <?= json_encode($code) ?>;
                                                const serviceId = <?= json_encode($service) ?>;
                                                const date = <?= json_encode($date) ?>;
                                            </script>
                                            <script>
                                                function updateSignesGeneraux(el) {
                                                    const pcmid = parseInt(el.value);
                                                    const isChecked = el.checked ?? el.type === 'radio';
                                                    $.get(base_url + `../APIs/pcm/updateSignesGeneraux.php`, {
                                                        pcmid: pcmid,
                                                        value: isChecked ? 1 : 0,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (response) {
                                                        console.log("Signes updated:", response);
                                                    });
                                                }

                                                function uncheckSignesGeneraux(pcmid) {
                                                    $.get(base_url + `../APIs/pcm/updateSignesGeneraux.php`, {
                                                        pcmid: pcmid,
                                                        value: 0,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (response) {
                                                        console.log("Signes unchecked:", response);
                                                    });
                                                }

                                                function fetchSignesGeneraux() {
                                                    $.get(base_url + `../APIs/pcm/updateSignesGeneraux.php`, {
                                                        action: 'get',
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (response) {
                                                        if (response.status === 'success' && Array.isArray(response
                                                            .checked)) {
                                                            response.checked.forEach(pcmid => {
                                                                const checkbox = document.getElementById(
                                                                    'signes_pcm' + pcmid);
                                                                const radio = document.getElementById(
                                                                    'signes_pcm' + pcmid + '_yes');
                                                                if (checkbox) checkbox.checked = true;
                                                                else if (radio) radio.checked = true;
                                                            });
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchSignesGeneraux();
                                                });
                                            </script>

                                        </div>
                                        <div class="col-md-4">
                                            <details class="w-35 float-start">
                                                <summary class="fw-bold">Toux et/ou Difficultés Respiratoires</summary>
                                                <table class="table table-bordered table-sm mt-3">
                                                    <tr>
                                                        <td>
                                                            <div class="form-check form-check-inline">
                                                                <input class="form-check-input" type="radio"
                                                                    id="pcm7_yes" name="pcmi7" value="1"
                                                                    onchange="updateRespiratoire(7, 1)">
                                                                <label class="form-check-label"
                                                                    for="pcm7_yes">Oui</label>
                                                            </div>
                                                            <div class="form-check form-check-inline">
                                                                <input class="form-check-input" type="radio"
                                                                    id="pcm7_no" name="pcmi7" value="0"
                                                                    onchange="updateRespiratoire(7, 0)">
                                                                <label class="form-check-label"
                                                                    for="pcm7_no">Non</label>
                                                            </div><br>

                                                            <input class="form-control d-inline w-auto" type="text"
                                                                id="pcm8" name="pcmi8" placeholder="Jours"
                                                                onchange="updateRespiratoire(8, this.value)">
                                                            <input class="form-control d-inline w-auto" type="text"
                                                                id="pcm9" name="pcmi9" placeholder="Respirations/min"
                                                                onchange="updateRespiratoire(9, this.value)"><br>

                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm10" value="1"
                                                                    onchange="updateRespiratoire(10, this.checked ? 1 : '')">
                                                                <label class="form-check-label" for="pcm10">Respiration
                                                                    rapide</label>
                                                            </div>

                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm11" value="1"
                                                                    onchange="updateRespiratoire(11, this.checked ? 1 : '')">
                                                                <label class="form-check-label" for="pcm11">Tirage
                                                                    sous-costal</label>
                                                            </div>

                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm12" value="1"
                                                                    onchange="updateRespiratoire(12, this.checked ? 1 : '')">
                                                                <label class="form-check-label"
                                                                    for="pcm12">Stridor</label>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm13" value="1"
                                                                    onchange="updateRespiratoire(13, this.checked ? 1 : '')">
                                                                <label class="form-check-label" for="pcm13">Pneumonie
                                                                    Grave ou Maladie très grave</label>
                                                            </div>

                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm14" value="1"
                                                                    onchange="updateRespiratoire(14, this.checked ? 1 : '')">
                                                                <label class="form-check-label"
                                                                    for="pcm14">Pneumonie</label>
                                                            </div>

                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm15" value="1"
                                                                    onchange="updateRespiratoire(15, this.checked ? 1 : '')">
                                                                <label class="form-check-label" for="pcm15">Pas de
                                                                    pneumonie: Toux ou Rhume</label>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateRespiratoire(pcmid, val) {
                                                    $.get(base_url + "../APIs/pcm/updateTouxDifficulteRespiratoire.php", {
                                                        pcmid: pcmid,
                                                        value: val,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Respiratoire updated:", res);
                                                    });
                                                }

                                                function fetchRespiratoire() {
                                                    $.get(base_url + "../APIs/pcm/updateTouxDifficulteRespiratoire.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                let val = data[pcmid];
                                                                const yesRadio = document.getElementById("pcm" +
                                                                    pcmid + "_yes");
                                                                const noRadio = document.getElementById("pcm" +
                                                                    pcmid + "_no");
                                                                const checkbox = document.getElementById("pcm" +
                                                                    pcmid);
                                                                const input = document.getElementById("pcm" +
                                                                    pcmid);

                                                                if (yesRadio && noRadio) {
                                                                    if (val === "1") yesRadio.checked = true;
                                                                    else noRadio.checked = true;
                                                                } else if (checkbox && checkbox.type ===
                                                                    "checkbox") {
                                                                    checkbox.checked = val === "1";
                                                                } else if (input && input.type === "text") {
                                                                    input.value = val;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }


                                                $(document).ready(function () {
                                                    fetchRespiratoire();
                                                });
                                            </script>
                                        </div>
                                        <div class="col-md-4">
                                            <details class="w-35 float-start">
                                                <summary class="fw-bold">Diarrhée</summary>
                                                <div class="p-3 border rounded bg-light">
                                                    <table class="table table-bordered table-sm text-start">
                                                        <tr>
                                                            <td>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm16_yes" name="pcmi16" value="1"
                                                                        onchange="updateDiarrhee(16, 1)">
                                                                    <label class="form-check-label"
                                                                        for="pcm16_yes">Oui</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm16_no" name="pcmi16" value="0"
                                                                        onchange="updateDiarrhee(16, 0)">
                                                                    <label class="form-check-label"
                                                                        for="pcm16_no">No</label>
                                                                </div><br>

                                                                <input type="text" class="form-control w-50 d-inline"
                                                                    id="pcm216" name="216" placeholder="Jours"
                                                                    onchange="updateDiarrhee(216, this.value)"><br>

                                                                <?php for ($i = 17; $i <= 24; $i++): ?>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm<?= $i ?>" value="1"
                                                                            onchange="updateDiarrhee(<?= $i ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label" for="pcm<?= $i ?>">
                                                                            <?= [
                                                                                17 => "Diarrhée durant 14 jours",
                                                                                18 => "Sang dans les selles",
                                                                                19 => "Léthargique /inconscient",
                                                                                20 => "Agité / Irritable",
                                                                                21 => "Yeux enfoncés",
                                                                                22 => "Boit avidement",
                                                                                23 => "Incapable de boire ou boit difficilement",
                                                                                24 => "Pli cutané s'efface lentement"
                                                                            ][$i] ?>
                                                                        </label>
                                                                    </div>
                                                                <?php endfor; ?>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td>
                                                                <?php for ($i = 26; $i <= 31; $i++): ?>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm<?= $i ?>" value="1"
                                                                            onchange="updateDiarrhee(<?= $i ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label" for="pcm<?= $i ?>">
                                                                            <?= [
                                                                                26 => "Déshydratation sévère",
                                                                                27 => "Signes évidents de déshydratation",
                                                                                28 => "Pas de déshydratation",
                                                                                29 => "Diarrhée persistante sévère",
                                                                                30 => "Diarrhée persistante",
                                                                                31 => "Diarrhée sanglante"
                                                                            ][$i] ?>
                                                                        </label>
                                                                    </div>
                                                                <?php endfor; ?>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </details>

                                            <script>
                                                function updateDiarrhee(pcmid, val) {
                                                    $.get(base_url + "../APIs/pcm/updateDiarrhee.php", {
                                                        pcmid: pcmid,
                                                        value: val,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Diarrhée updated:", res);
                                                    });
                                                }

                                                function fetchDiarrhee() {
                                                    $.get(base_url + "../APIs/pcm/updateDiarrhee.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const val = data[pcmid];
                                                                const yes = document.getElementById("pcm" + pcmid +
                                                                    "_yes");
                                                                const no = document.getElementById("pcm" + pcmid +
                                                                    "_no");
                                                                const el = document.getElementById("pcm" + pcmid);

                                                                if (yes && no) {
                                                                    if (val === "1") yes.checked = true;
                                                                    else no.checked = true;
                                                                } else if (el && el.type === "checkbox") {
                                                                    el.checked = val === "1";
                                                                } else if (el && el.type === "text") {
                                                                    el.value = val;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchDiarrhee();
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-pills-GroupName2Div" role="tabpanel"
                                aria-labelledby="v-pills-GroupName2Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-7">
                                            <details>
                                                <summary>Fievre</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#E5E5E5">
                                                        <td scope="col" colspan="2">
                                                            <input type="radio" style="float:left;margin-left:0px;"
                                                                id="pcm32_yes" name="pcm32" value="1"
                                                                onchange="updateFievre(32, 1)">
                                                            <label for="pcm32_yes"
                                                                style="float:left;margin-left:5px;">Oui</label>

                                                            <label style="float:left;margin-left:10px;">
                                                                <input type="text" size="3" id="pcm33" name="33"
                                                                    onchange="updateFievre(33, this.value)"> Jours
                                                            </label>

                                                            <input type="radio" style="float:left;margin-left:20px;"
                                                                id="pcm32_no" name="pcm32" value="0"
                                                                onchange="updateFievre(32, 0)">
                                                            <label for="pcm32_no"
                                                                style="float:left;margin-left:5px;">No</label>
                                                        </td>
                                                    </tr>

                                                    <script>
                                                        function updateFievre(pcmid, val) {
                                                            $.get(base_url + "../APIs/pcm/updateFievre.php", {
                                                                pcmid: pcmid,
                                                                value: val,
                                                                client: clientId,
                                                                service: serviceId,
                                                                date: date
                                                            }, function (res) {
                                                                console.log("Fièvre updated:", res);
                                                            });
                                                        }

                                                        function fetchFievre() {
                                                            $.get(base_url + "../APIs/pcm/updateFievre.php", {
                                                                action: "get",
                                                                client: clientId,
                                                                service: serviceId,
                                                                date: date
                                                            }, function (res) {
                                                                if (res.status === "success") {
                                                                    const data = res.data;
                                                                    if (data[32]) {
                                                                        if (data[32] === "1") document
                                                                            .getElementById("pcm32_yes").checked =
                                                                            true;
                                                                        else document.getElementById("pcm32_no")
                                                                            .checked = true;
                                                                    }
                                                                    if (data[33]) {
                                                                        document.getElementById("pcm33").value =
                                                                            data[33];
                                                                    }
                                                                }
                                                            });
                                                        }

                                                        $(document).ready(function () {
                                                            fetchFievre();
                                                        });
                                                    </script>
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <?php foreach ([34 => "Fièvre depuis 7 jours <br> et présente tous les jours", 35 => "Diarrhée modérée", 36 => "Vomissements mineurs", 37 => "Raideur de la nuque"] as $id => $label): ?>
                                                                <input type="checkbox" id="pcm<?= $id ?>" value="1"
                                                                    onchange="updateFievre(<?= $id ?>, this.checked ? 1 : 0)">
                                                                <label for="pcm<?= $id ?>"><?= $label ?></label><br>
                                                            <?php endforeach; ?>

                                                            <input type="checkbox" id="pcm38" value="1"
                                                                onchange="updateFievre(38, this.checked ? 1 : 0)">
                                                            <label for="pcm38">- Résultats de GE</label><br>

                                                            <input type="radio" id="pcm398_yes" name="pcmi398" value="1"
                                                                onchange="updateFievre(398, 1)">
                                                            <label for="pcm398_yes">Positif(+)</label>
                                                            <input type="radio" id="pcm398_no" name="pcmi398" value="0"
                                                                onchange="updateFievre(398, 0)">
                                                            <label for="pcm398_no">Negatif(-)</label><br>

                                                            <input type="checkbox" id="pcm401" value="1"
                                                                onchange="updateFievre(401, this.checked ? 1 : 0)">
                                                            <label for="pcm401">- Résultats de TDR</label><br>

                                                            <input type="radio" id="pcm399_yes" name="pcmi399" value="1"
                                                                onchange="updateFievre(399, 1)">
                                                            <label for="pcm399_yes">Positif(+)</label>
                                                            <input type="radio" id="pcm399_no" name="pcmi399" value="0"
                                                                onchange="updateFievre(399, 0)">
                                                            <label for="pcm399_no">Negatif(-)</label><br>
                                                        </td>

                                                        <script>
                                                            function updateFievre(pcmid, val) {
                                                                $.get(base_url + "../APIs/pcm/updateFievre1.php", {
                                                                    pcmid: pcmid,
                                                                    value: val,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("Fievre updated:", res);
                                                                });
                                                            }

                                                            function fetchFievre() {
                                                                $.get(base_url + "../APIs/pcm/updateFievre1.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            const val = data[pcmid];
                                                                            const el = document.getElementById(
                                                                                "pcm" + pcmid);
                                                                            const yes = document.getElementById(
                                                                                "pcm" + pcmid + "_yes");
                                                                            const no = document.getElementById(
                                                                                "pcm" + pcmid + "_no");

                                                                            if (yes && no) {
                                                                                if (val === "1") yes.checked = true;
                                                                                else no.checked = true;
                                                                            } else if (el && el.type ===
                                                                                "checkbox") {
                                                                                el.checked = val === "1";
                                                                            }
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchFievre();
                                                            });
                                                        </script>
                                                        <td scope="col">
                                                            <?php foreach ([44 => "Antécédents de rougeole au cours des 3 derniers mois", 45 => "Eruption généralisée et un des signes suivants:"] as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="pcm<?= $id ?>" value="1"
                                                                        onchange="updateRougeole(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>

                                                            <?php foreach ([46 => "toux", 47 => "yeux rouges", 48 => "écoulement nasal"] as $id => $label): ?>
                                                                <div class="form-check ms-4">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="pcm<?= $id ?>" value="1"
                                                                        onchange="updateRougeole(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>

                                                            <div class="mt-2"><strong>Rougeole ?</strong></div>
                                                            <div class="form-check form-check-inline">
                                                                <inputradio" class="form-check-input" name="pcmi49"
                                                                    id="pcm49_yes" value="1"
                                                                    onchange="updateRougeole(49, 1)">
                                                                    <label class="form-check-label"
                                                                        for="pcm49_yes">Oui</label>
                                                            </div>
                                                            <div class="form-check form-check-inline">
                                                                <input type="radio" class="form-check-input"
                                                                    name="pcmi49" id="pcm49_no" value="0"
                                                                    onchange="updateRougeole(49, 0)">
                                                                <label class="form-check-label"
                                                                    for="pcm49_no">Non</label>
                                                            </div>

                                                            <?php foreach (
                                                                [
                                                                    50 => "Ulcerations dans la bouche",
                                                                    51 => "ulcérations profondes et/ou étendues?",
                                                                    52 => "Opacités de la cornée",
                                                                    53 => "Pus aux yeux"
                                                                ] as $id => $label
                                                            ): ?>
                                                                <div class="form-check mt-1">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="pcm<?= $id ?>" value="1"
                                                                        onchange="updateRougeole(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>

                                                        <script>
                                                            function updateRougeole(pcmid, val) {
                                                                $.get(base_url + "../APIs/pcm/updateRougeole.php", {
                                                                    pcmid: pcmid,
                                                                    value: val,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("Rougeole updated:", res);
                                                                });
                                                            }

                                                            function fetchRougeole() {
                                                                $.get(base_url + "../APIs/pcm/updateRougeole.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            const val = data[pcmid];
                                                                            const el = document.getElementById(
                                                                                "pcm" + pcmid);
                                                                            const yes = document.getElementById(
                                                                                "pcm" + pcmid + "_yes");
                                                                            const no = document.getElementById(
                                                                                "pcm" + pcmid + "_no");

                                                                            if (yes && no) {
                                                                                if (val === "1") yes.checked = true;
                                                                                else no.checked = true;
                                                                            } else if (el && el.type ===
                                                                                "checkbox") {
                                                                                el.checked = val === "1";
                                                                            }
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchRougeole();
                                                            });
                                                        </script>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <?php
                                                            $paludismeFields = [
                                                                39 => "Paludisme Grave",
                                                                40 => "Maladie fébrile très Grave",
                                                                41 => "Paludisme simple avec Troubles digestifs mineurs",
                                                                42 => "Paludisme simple",
                                                                43 => "Paludisme peu probable"
                                                            ];
                                                            foreach ($paludismeFields as $id => $label):
                                                                ?>
                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pal_pcm<?= $id ?>" value="1"
                                                                        onchange="updatePaludisme(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="pal_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>

                                                        <script>
                                                            function updatePaludisme(pcmid, val) {
                                                                $.get(base_url + "../APIs/pcm/updatePaludisme.php", {
                                                                    pcmid: pcmid,
                                                                    value: val,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("Paludisme updated:", res);
                                                                });
                                                            }

                                                            function fetchPaludisme() {
                                                                $.get(base_url + "../APIs/pcm/updatePaludisme.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            let el = document.getElementById(
                                                                                "pal_pcm" + pcmid);
                                                                            if (el && el.type === "checkbox") {
                                                                                el.checked = data[pcmid] === "1";
                                                                            }
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchPaludisme();
                                                            });
                                                        </script>
                                                        <td scope="col">
                                                            <?php
                                                            $rougeoleClassification = [
                                                                54 => "Rougeole grave et compliquée",
                                                                55 => "Rougeole avec complications aux yeux et/ou à la Bouche",
                                                                56 => "Rougeole"
                                                            ];
                                                            foreach ($rougeoleClassification as $id => $label):
                                                                ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="rougeolec_pcm<?= $id ?>" value="1"
                                                                        onchange="updateRougeoleClassification(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="rougeolec_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                        <script>
                                                            function updateRougeoleClassification(pcmid, val) {
                                                                $.get(base_url +
                                                                    "../APIs/pcm/updateRougeoleClassification.php", {
                                                                    pcmid: pcmid,
                                                                    value: val,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                },
                                                                    function (res) {
                                                                        console.log("Rougeole classification updated:",
                                                                            res);
                                                                    });
                                                            }

                                                            function fetchRougeoleClassification() {
                                                                $.get(base_url +
                                                                    "../APIs/pcm/updateRougeoleClassification.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                },
                                                                    function (res) {
                                                                        if (res.status === "success") {
                                                                            const data = res.data;
                                                                            for (let pcmid in data) {
                                                                                let el = document.getElementById(
                                                                                    "rougeolec_pcm" + pcmid);
                                                                                if (el && el.type === "checkbox") {
                                                                                    el.checked = data[pcmid] === "1";
                                                                                }
                                                                            }
                                                                        }
                                                                    });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchRougeoleClassification();
                                                            });
                                                        </script>
                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary class="fw-bold">Problèmes d'oreille</summary>
                                                <table class="table table-bordered table-sm mt-3"
                                                    style="font-size:13px;">
                                                    <tr>
                                                        <td>
                                                            <div class="form-check form-check-inline">
                                                                <input type="radio" id="ear_pcm57_yes" name="ear_pcm57"
                                                                    value="1" class="form-check-input"
                                                                    onchange="updateEarProblems(57, 1)">
                                                                <label class="form-check-label"
                                                                    for="ear_pcm57_yes">Oui</label>
                                                            </div>
                                                            <div class="form-check form-check-inline">
                                                                <input type="radio" id="ear_pcm57_no" name="ear_pcm57"
                                                                    value="0" class="form-check-input"
                                                                    onchange="updateEarProblems(57, 0)">
                                                                <label class="form-check-label"
                                                                    for="ear_pcm57_no">Non</label>
                                                            </div><br>

                                                            <?php foreach ([58 => "Douleur d'oreille", 59 => "Écoulement d'oreille depuis", 61 => "Douleur à la pression du tragus", 62 => "Gonflement douloureux derrière l'oreille"] as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" id="ear_pcm<?= $id ?>"
                                                                        class="form-check-input" value="1"
                                                                        onchange="updateEarProblems(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="ear_pcm<?= $id ?>"><?= $label ?></label>
                                                                    <?php if ($id === 59): ?>
                                                                        <input type="text"
                                                                            class="form-control d-inline w-auto ms-2"
                                                                            id="ear_pcm60" placeholder="jours"
                                                                            onchange="updateEarProblems(60, this.value)">
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td>
                                                            <?php foreach ([63 => "Mastoïdïte", 64 => "Infection Aigue de l'oreille", 65 => "Infection chronique de l'oreille", 66 => "Pas d'infection d'oreille"] as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" id="ear_pcm<?= $id ?>"
                                                                        class="form-check-input" value="1"
                                                                        onchange="updateEarProblems(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="ear_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateEarProblems(pcmid, val) {
                                                    $.get(base_url + "../APIs/pcm/updateEarProblems.php", {
                                                        pcmid: pcmid,
                                                        value: val,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Ear problem updated:", res);
                                                    });
                                                }

                                                function fetchEarProblems() {
                                                    $.get(base_url + "../APIs/pcm/updateEarProblems.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const val = data[pcmid];
                                                                const el = document.getElementById("ear_pcm" +
                                                                    pcmid);
                                                                const yes = document.getElementById("ear_pcm" +
                                                                    pcmid + "_yes");
                                                                const no = document.getElementById("ear_pcm" +
                                                                    pcmid + "_no");

                                                                if (yes && no) {
                                                                    if (val === "1") yes.checked = true;
                                                                    else no.checked = true;
                                                                } else if (el && el.type === "checkbox") {
                                                                    el.checked = val === "1";
                                                                } else if (el && el.type === "text") {
                                                                    el.value = val;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchEarProblems();
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName4Div" role="tabpanel"
                                aria-labelledby="v-GroupName4Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details>
                                                <summary>Risque de TB</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <div class="space-y-2 mt-3">

                                                                <?php
                                                                $tb_fields = [
                                                                    120 => "Contact avec TPB+",
                                                                    121 => "Toux depuis 14 jours ou plus",
                                                                    122 => "Fièvre depuis 14 jours ou plus",
                                                                    123 => "Perte de poids ou pas de gain pondéral",
                                                                    125 => "Toux depuis 14 jours ou plus malgré traitement (Amoxicilline pdt 5 jrs)",
                                                                    126 => "Fièvre depuis 14 jours ou plus malgré traitement Amoxy (5 jrs), GE(-) et absence d'autres causes"
                                                                ];
                                                                foreach ($tb_fields as $id => $label): ?>
                                                                    <div class="form-check">
                                                                        <input type="checkbox" class="form-check-input"
                                                                            id="tb_pcm<?= $id ?>"
                                                                            onchange="updateTb(<?= $id ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label"
                                                                            for="tb_pcm<?= $id ?>"><?= $label ?></label>
                                                                    </div>
                                                                <?php endforeach; ?>

                                                                <div class="mt-3">
                                                                    <label class="fw-bold">Risque de TB:</label><br>
                                                                    <input type="radio" name="tb_pcm124"
                                                                        id="tb_pcm124_haut" value="1"
                                                                        onchange="updateTb(124, 1)"> <label
                                                                        for="tb_pcm124_haut">Haut</label>
                                                                    <input type="radio" name="tb_pcm124"
                                                                        id="tb_pcm124_faible" value="0"
                                                                        onchange="updateTb(124, 0)"
                                                                        style="margin-left: 15px;"> <label
                                                                        for="tb_pcm124_faible">Faible</label>
                                                                </div>

                                                                <div class="mt-3">
                                                                    <label class="fw-bold">Microscopie, Culture ou
                                                                        Genexpert:</label><br>
                                                                    <input type="radio" name="tb_pcm127"
                                                                        id="tb_pcm127_pos" value="1"
                                                                        onchange="updateTb(127, 1)"> <label
                                                                        for="tb_pcm127_pos">(+)</label>
                                                                    <input type="radio" name="tb_pcm127"
                                                                        id="tb_pcm127_neg" value="0"
                                                                        onchange="updateTb(127, 0)"
                                                                        style="margin-left: 15px;"> <label
                                                                        for="tb_pcm127_neg">(-)</label>
                                                                </div>
                                                            </div>

                                                            <script>
                                                                function updateTb(pcmid, value) {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateTbRiskAssessment.php", {
                                                                        pcmid: pcmid,
                                                                        value: value,
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            console.log("TB update:", res);
                                                                        });
                                                                }

                                                                function fetchTbData() {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateTbRiskAssessment.php", {
                                                                        action: "get",
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            if (res.status === "success") {
                                                                                const data = res.data;
                                                                                for (let pcmid in data) {
                                                                                    const value = data[pcmid];
                                                                                    const checkbox = document
                                                                                        .getElementById("tb_pcm" +
                                                                                            pcmid);
                                                                                    const radioYes = document
                                                                                        .getElementById("tb_pcm" +
                                                                                            pcmid + "_haut");
                                                                                    const radioNo = document
                                                                                        .getElementById("tb_pcm" +
                                                                                            pcmid + "_faible");
                                                                                    const radioPos = document
                                                                                        .getElementById("tb_pcm" +
                                                                                            pcmid + "_pos");
                                                                                    const radioNeg = document
                                                                                        .getElementById("tb_pcm" +
                                                                                            pcmid + "_neg");

                                                                                    if (checkbox && checkbox.type ===
                                                                                        "checkbox") {
                                                                                        checkbox.checked = value ===
                                                                                            "1";
                                                                                    } else if (radioYes && radioNo) {
                                                                                        radioYes.checked = value ===
                                                                                            "1";
                                                                                        radioNo.checked = value === "0";
                                                                                    } else if (radioPos && radioNeg) {
                                                                                        radioPos.checked = value ===
                                                                                            "1";
                                                                                        radioNeg.checked = value ===
                                                                                            "0";
                                                                                    }
                                                                                }
                                                                            }
                                                                        });
                                                                }

                                                                $(document).ready(function () {
                                                                    fetchTbData();
                                                                });
                                                            </script>
                                                        </td>
                                                        <td scope="col">
                                                            <div class="space-y-3 mt-3">

                                                                <div class="fw-bold">- RX Thorax Suggestive:</div>
                                                                <?php foreach ([128 => "Oui", 129 => "Non", 130 => "Non disponible"] as $id => $label): ?>
                                                                    <div class="form-check">
                                                                        <input type="checkbox" id="hx_pcm<?= $id ?>"
                                                                            class="form-check-input"
                                                                            onchange="updateHx(<?= $id ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label"
                                                                            for="hx_pcm<?= $id ?>"><?= $label ?></label>
                                                                    </div>
                                                                <?php endforeach; ?>

                                                                <div class="fw-bold mt-3">- IDR:</div>
                                                                <?php foreach ([131 => "(+)", 132 => "(-)", 133 => "Non disponible"] as $id => $label): ?>
                                                                    <div class="form-check">
                                                                        <input type="checkbox" id="hx_pcm<?= $id ?>"
                                                                            class="form-check-input"
                                                                            onchange="updateHx(<?= $id ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label"
                                                                            for="hx_pcm<?= $id ?>"><?= $label ?></label>
                                                                    </div>
                                                                <?php endforeach; ?>

                                                                <div class="fw-bold mt-3">- Sérologie VIH:</div>
                                                                <?php foreach ([135 => "(+)", 136 => "(-)", 134 => "Non disponible"] as $id => $label): ?>
                                                                    <div class="form-check">
                                                                        <input type="checkbox" id="hx_pcm<?= $id ?>"
                                                                            class="form-check-input"
                                                                            onchange="updateHx(<?= $id ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label"
                                                                            for="hx_pcm<?= $id ?>"><?= $label ?></label>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>

                                                            <script>
                                                                function updateHx(pcmid, value) {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateRadiologyHivChecks.php", {
                                                                        pcmid: pcmid,
                                                                        value: value,
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            console.log("Radiology/HIV update:", res);
                                                                        });
                                                                }

                                                                function fetchHx() {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateRadiologyHivChecks.php", {
                                                                        action: "get",
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            if (res.status === "success") {
                                                                                const data = res.data;
                                                                                for (let pcmid in data) {
                                                                                    const el = document.getElementById(
                                                                                        "hx_pcm" + pcmid);
                                                                                    if (el && el.type === "checkbox") {
                                                                                        el.checked = data[pcmid] ===
                                                                                            "1";
                                                                                    }
                                                                                }
                                                                            }
                                                                        });
                                                                }

                                                                $(document).ready(function () {
                                                                    fetchHx();
                                                                });
                                                            </script>
                                                        </td>

                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col" colspan="2">
                                                            <div class="space-y-2 mt-3">

                                                                <?php
                                                                $tbClassification = [
                                                                    137 => "TB Pulmonaire Bactériologiquement confirmé",
                                                                    138 => "TB Pulmonaire Cliniquement Diagnostiqué",
                                                                    139 => "Exposition à la TB",
                                                                    140 => "TB Possible",
                                                                    141 => "TB peu Probable"
                                                                ];
                                                                foreach ($tbClassification as $id => $label): ?>
                                                                    <div class="form-check">
                                                                        <input type="checkbox" class="form-check-input"
                                                                            id="tbclass_pcm<?= $id ?>"
                                                                            onchange="updateTbClassification(<?= $id ?>, this.checked ? 1 : 0)">
                                                                        <label class="form-check-label"
                                                                            for="tbclass_pcm<?= $id ?>"><?= $label ?></label>
                                                                    </div>
                                                                <?php endforeach; ?>

                                                            </div>

                                                            <script>
                                                                function updateTbClassification(pcmid, value) {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateTbClassification.php", {
                                                                        pcmid: pcmid,
                                                                        value: value,
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            console.log("TB Classification update:",
                                                                                res);
                                                                        });
                                                                }

                                                                function fetchTbClassification() {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateTbClassification.php", {
                                                                        action: "get",
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            if (res.status === "success") {
                                                                                const data = res.data;
                                                                                for (let pcmid in data) {
                                                                                    const checkbox = document
                                                                                        .getElementById("tbclass_pcm" +
                                                                                            pcmid);
                                                                                    if (checkbox) checkbox.checked =
                                                                                        data[pcmid] === "1";
                                                                                }
                                                                            }
                                                                        });
                                                                }

                                                                $(document).ready(function () {
                                                                    fetchTbClassification();
                                                                });
                                                            </script>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                        <div class="col-md-3">
                                            <details>
                                                <summary>Etat vaccinal</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <!-- BCG -->
                                                            <input type="checkbox" id="vac_pcm142" value="142"
                                                                onchange="updateVaccine(142, this.checked ? 1 : 0)">
                                                            <label for="Signes1"> BCG</label><br>

                                                            <!-- Polio -->
                                                            <label for="Signes1"> - Polio:</label><br>
                                                            <input type="checkbox" id="vac_pcm143" value="143"
                                                                onchange="updateVaccine(143, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">0</label>

                                                            <input type="checkbox" id="vac_pcm144" value="144"
                                                                onchange="updateVaccine(144, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">1</label>

                                                            <input type="checkbox" id="vac_pcm145" value="145"
                                                                onchange="updateVaccine(145, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">2</label>

                                                            <input type="checkbox" id="vac_pcm146" value="146"
                                                                onchange="updateVaccine(146, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">3 +IPV</label><br><br>

                                                            <!-- Pentavalent -->
                                                            <label for="Signes2"> - Pentavalent:</label><br>
                                                            <input type="checkbox" id="vac_pcm147" value="147"
                                                                onchange="updateVaccine(147, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">1</label>

                                                            <input type="checkbox" id="vac_pcm148" value="148"
                                                                onchange="updateVaccine(148, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">2</label>

                                                            <input type="checkbox" id="vac_pcm149" value="149"
                                                                onchange="updateVaccine(149, this.checked ? 1 : 0)">
                                                            <label>3</label><br>

                                                            <!-- Rotavirus -->
                                                            <label>- Rotavirus:</label><br>
                                                            <input type="checkbox" id="vac_pcm150" value="150"
                                                                onchange="updateVaccine(150, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">1</label>

                                                            <input type="checkbox" id="vac_pcm151" value="151"
                                                                onchange="updateVaccine(151, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">2</label><br>

                                                            <!-- PCV -->
                                                            <label>- PCV:</label><br>
                                                            <input type="checkbox" id="vac_pcm152" value="152"
                                                                onchange="updateVaccine(152, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">1</label>

                                                            <input type="checkbox" id="vac_pcm153" value="153"
                                                                onchange="updateVaccine(153, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">2</label>

                                                            <input type="checkbox" id="vac_pcm154" value="154"
                                                                onchange="updateVaccine(154, this.checked ? 1 : 0)">
                                                            <label>3</label><br><br>

                                                            <!-- Rougeole & Rubéole -->
                                                            <label>- Anti Rougeole et Rubéole:</label><br>
                                                            <input type="checkbox" id="vac_pcm155" value="155"
                                                                onchange="updateVaccine(155, this.checked ? 1 : 0)">
                                                            <label style="margin-left:5px;">9 mois</label>

                                                            <input type="checkbox" id="vac_pcm156" value="156"
                                                                onchange="updateVaccine(156, this.checked ? 1 : 0)">
                                                            <label>15 mois</label><br>
                                                        </td>
                                                        <script>
                                                            function updateVaccine(pcmid, value) {
                                                                $.get(base_url + "../APIs/pcm/updateVaccinationRecord.php", {
                                                                    pcmid: pcmid,
                                                                    value: value,
                                                                    client: <?= $code ?>,
                                                                    service: <?= $service ?>,
                                                                    date: "<?= $date ?>"
                                                                }, function (res) {
                                                                    console.log("Vaccine updated:", res);
                                                                });
                                                            }

                                                            function fetchVaccines() {
                                                                $.get(base_url + "../APIs/pcm/updateVaccinationRecord.php", {
                                                                    action: "get",
                                                                    client: <?= $code ?>,
                                                                    service: <?= $service ?>,
                                                                    date: "<?= $date ?>"
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        for (let pcmid in res.data) {
                                                                            const el = document.getElementById(
                                                                                "vac_pcm" + pcmid);
                                                                            if (el) el.checked = res.data[pcmid] ==
                                                                                "1";
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchVaccines();
                                                            });
                                                        </script>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="vac_pcm157" value="157"
                                                                onchange="updateVaccinAdmin(157, this.checked ? 1 : 0)">
                                                            <label for="Signes1"> Vaccins à administrer ce jour:<br>

                                                                <input type="date" size="10" id="vac_pcm158" name="158"
                                                                    placeholder="Enter Date (YYYY-MM-DD)"
                                                                    onchange="updateVaccinAdmin(158, this.value, true)" />
                                                            </label>
                                                        </td>

                                                        <script>
                                                            function updateVaccinAdmin(pcmid, value, isComment = false) {
                                                                $.get(base_url + "../APIs/pcm/updateVaccinToAdminister.php", {
                                                                    pcmid: pcmid,
                                                                    value: value,
                                                                    comment: isComment,
                                                                    client: <?= $code ?>,
                                                                    service: <?= $service ?>,
                                                                    date: "<?= $date ?>"
                                                                }, function (res) {
                                                                    console.log("Vaccin update:", res);
                                                                });
                                                            }

                                                            function fetchVaccinAdmin() {
                                                                $.get(base_url + "../APIs/pcm/updateVaccinToAdminister.php", {
                                                                    action: "get",
                                                                    client: <?= $code ?>,
                                                                    service: <?= $service ?>,
                                                                    date: "<?= $date ?>"
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        if (res.data['157']) document
                                                                            .getElementById("vac_pcm157").checked =
                                                                            res.data['157'] == 1;
                                                                        if (res.data['158']) document
                                                                            .getElementById("vac_pcm158").value =
                                                                            res.data['158'];
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchVaccinAdmin();
                                                            });
                                                        </script>

                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary>Vitamine A et Déparasitage</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <div class="space-y-4 mt-3">
                                                                <div>
                                                                    <label>- Enfant âgé de 6 mois ou plus ?</label><br>
                                                                    <input type="checkbox" id="vit_pcm161"
                                                                        onchange="updateVit(161, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm161" class="ms-2">Oui</label>

                                                                    <input type="checkbox" id="vit_pcm164" class="ms-4"
                                                                        onchange="updateVit(164, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm164" class="ms-2">Non</label>
                                                                </div>

                                                                <div>
                                                                    <label>- Vitamine A reçue au cours des 6 derniers
                                                                        mois</label><br>
                                                                    <input type="checkbox" id="vit_pcm159"
                                                                        onchange="updateVit(159, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm159" class="ms-2">Oui</label>

                                                                    <input type="checkbox" id="vit_pcm160" class="ms-4"
                                                                        onchange="updateVit(160, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm160" class="ms-2">Non</label>
                                                                </div>

                                                                <div>
                                                                    <label>- Mebendazole / Albendazole reçu au cours des
                                                                        6 derniers mois</label><br>
                                                                    <input type="checkbox" id="vit_pcm162"
                                                                        onchange="updateVit(162, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm162" class="ms-2">Oui</label>

                                                                    <input type="checkbox" id="vit_pcm163" class="ms-4"
                                                                        onchange="updateVit(163, this.checked ? 1 : 0)">
                                                                    <label for="vit_pcm163" class="ms-2">Non</label>
                                                                </div>
                                                            </div>

                                                            <script>
                                                                function updateVit(pcmid, value) {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateDewormingVitamin.php", {
                                                                        pcmid: pcmid,
                                                                        value: value,
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            console.log("Vitamin/Deworming update:",
                                                                                res);
                                                                        });
                                                                }

                                                                function fetchVitData() {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateDewormingVitamin.php", {
                                                                        action: "get",
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            if (res.status === "success") {
                                                                                const data = res.data;
                                                                                for (let pcmid in data) {
                                                                                    const checkbox = document
                                                                                        .getElementById("vit_pcm" +
                                                                                            pcmid);
                                                                                    if (checkbox) {
                                                                                        checkbox.checked = data[
                                                                                            pcmid] === "1";
                                                                                    }
                                                                                }
                                                                            }
                                                                        });
                                                                }

                                                                $(document).ready(function () {
                                                                    fetchVitData();
                                                                });
                                                            </script>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <div class="space-y-3 mt-3">
                                                                <div>
                                                                    <input type="checkbox" id="sched_pcm165"
                                                                        onchange="updateScheduled(165, this.checked ? 1 : 0)">
                                                                    <label for="sched_pcm165">Vitamine A à administrer
                                                                        ce jour</label>
                                                                    <input type="date" id="sched_pcm166" class="ms-3"
                                                                        onchange="updateScheduled(166, 1, this.value)">
                                                                </div>

                                                                <div>
                                                                    <input type="checkbox" id="sched_pcm167"
                                                                        onchange="updateScheduled(167, this.checked ? 1 : 0)">
                                                                    <label for="sched_pcm167">Déparasitage à administrer
                                                                        ce jour</label>
                                                                    <input type="date" id="sched_pcm168" class="ms-3"
                                                                        onchange="updateScheduled(168, 1, this.value)">
                                                                </div>

                                                            </div>

                                                            <script>
                                                                function updateScheduled(pcmid, value, comment = '') {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateScheduledSupplements.php", {
                                                                        pcmid: pcmid,
                                                                        value: value,
                                                                        comment: comment,
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            console.log("Scheduled Supplement Update:",
                                                                                res);
                                                                        });
                                                                }

                                                                function fetchScheduledSupplements() {
                                                                    $.get(base_url +
                                                                        "../APIs/pcm/updateScheduledSupplements.php", {
                                                                        action: "get",
                                                                        client: clientId,
                                                                        service: serviceId,
                                                                        date: date
                                                                    },
                                                                        function (res) {
                                                                            if (res.status === "success") {
                                                                                const data = res.data;
                                                                                for (let pcmid in data) {
                                                                                    const value = data[pcmid].value;
                                                                                    const comment = data[pcmid].comment;

                                                                                    const checkbox = document
                                                                                        .getElementById("sched_pcm" +
                                                                                            pcmid);
                                                                                    const dateInput = document
                                                                                        .getElementById("sched_pcm" +
                                                                                            pcmid);

                                                                                    if (checkbox && checkbox.type ===
                                                                                        "checkbox") {
                                                                                        checkbox.checked = value ===
                                                                                            "1";
                                                                                    }

                                                                                    if (dateInput && dateInput.type ===
                                                                                        "date" && comment) {
                                                                                        dateInput.value = comment;
                                                                                    }
                                                                                }
                                                                            }
                                                                        });
                                                                }

                                                                $(document).ready(function () {
                                                                    fetchScheduledSupplements();
                                                                });
                                                            </script>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName5Div" role="tabpanel"
                                aria-labelledby="v-GroupName5Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details>
                                                <summary>Evaluer l'alimentation</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">

                                                            <label for="Signes2"> - Allaitement au sein:</label><br>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm169_oui" name="al_pcm169" value="1"
                                                                onchange="updateAlimentation(169, 1)">
                                                            <label style="float:left;margin-left:5px;">Oui</label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm169_non" name="al_pcm169" value="0"
                                                                onchange="updateAlimentation(169, 0)">
                                                            <label
                                                                style="float:left;margin-left:5px;">No</label><br><br>

                                                            <label for="Signes2">Si oui, la nuit?</label><br>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm170_oui" name="al_pcm170" value="1"
                                                                onchange="updateAlimentation(170, 1)">
                                                            <label style="float:left;margin-left:5px;">Oui</label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm170_non" name="al_pcm170" value="0"
                                                                onchange="updateAlimentation(170, 0)">
                                                            <label
                                                                style="float:left;margin-left:5px;">No</label><br><br>

                                                            <label for="Signes2">Nbre de fois en 24h:
                                                                <input type="text" size="3" id="al_pcm171"
                                                                    onchange="updateAlimentation(171, this.value)" /></label><br>

                                                            <label for="Signes2">- Autres aliments et
                                                                liquides:</label><br>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm172_oui" name="al_pcm172" value="1"
                                                                onchange="updateAlimentation(172, 1)">
                                                            <label style="float:left;margin-left:5px;">Oui</label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="al_pcm172_non" name="al_pcm172" value="0"
                                                                onchange="updateAlimentation(172, 0)">
                                                            <label
                                                                style="float:left;margin-left:5px;">No</label><br><br>

                                                            <label for="Signes5"> -Si oui lesquels?
                                                                <input type="text" size="3" id="al_pcm173"
                                                                    onchange="updateAlimentationComment(173, this.value)" /></label><br>

                                                            <label for="Signes5"> Nbre de fois en 24h:
                                                                <input type="text" size="3" id="al_pcm174"
                                                                    onchange="updateAlimentation(174, this.value)" /></label><br>

                                                            <label for="Signes5"> - Si malnutrition, quantité <br>par
                                                                repas
                                                                <input type="text" size="3" id="al_pcm175"
                                                                    onchange="updateAlimentation(175, this.value)" /></label><br>

                                                            <label for="Signes5"> - Qui fait manger l'enfant?
                                                                <select id="al_pcm176"
                                                                    onchange="updateAlimentationComment(176, this.value)">
                                                                    <option value="">--Select--</option>
                                                                    <option value="mere">Mère</option>
                                                                    <option value="autre">Autre</option>
                                                                </select>
                                                            </label><br><br>

                                                            <label for="Signes5"> Comment?
                                                                <select id="al_pcm177"
                                                                    onchange="updateAlimentationComment(177, this.value)">
                                                                    <option value="">--Select--</option>
                                                                    <option value="assiste">Assisté</option>
                                                                </select>
                                                            </label><br><br>

                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="al_pcm178"
                                                                onchange="updateAlimentation(178, this.checked ? 1 : 0)">
                                                            <label for="Signes1"> Problème d'alimentation</label><br>

                                                            <input type="checkbox" id="al_pcm179"
                                                                onchange="updateAlimentation(179, this.checked ? 1 : 0)">
                                                            <label for="Signes2"> Pas de Problème
                                                                d'alimentation</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateAlimentation(pcmid, value) {
                                                    $.get(base_url + "../APIs/pcm/updateNutritionEvaluation.php", {
                                                        pcmid,
                                                        value,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Updated:", res);
                                                    });
                                                }

                                                function updateAlimentationComment(pcmid, comment) {
                                                    $.get(base_url + "../APIs/pcm/updateNutritionEvaluation.php", {
                                                        pcmid,
                                                        comment,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Comment Updated:", res);
                                                    });
                                                }

                                                function fetchAlimentation() {
                                                    $.get(base_url + "../APIs/pcm/updateNutritionEvaluation.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === 'success') {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const value = data[pcmid];
                                                                const oui = document.getElementById("al_pcm" +
                                                                    pcmid + "_oui");
                                                                const non = document.getElementById("al_pcm" +
                                                                    pcmid + "_non");
                                                                const input = document.getElementById("al_pcm" +
                                                                    pcmid);

                                                                if (oui && non) {
                                                                    oui.checked = value == 1;
                                                                    non.checked = value == 0;
                                                                } else if (input && input.type === "checkbox") {
                                                                    input.checked = value == 1;
                                                                } else if (input && (input.type === "text" || input
                                                                    .type === "number")) {
                                                                    input.value = value;
                                                                } else if (input && input.tagName === "SELECT") {
                                                                    input.value = value;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(fetchAlimentation);
                                            </script>
                                        </div>
                                        <div class="col-md-6">
                                            <details>
                                                <summary class="fw-bold">Autres problèmes</summary>
                                                <div class="p-3">
                                                    <?php
                                                    $otherProbs = [
                                                        180 => "Éruption cutanée non spécifique",
                                                        395 => "Infection cutanée Gale",
                                                        181 => "Infections cutanées Mycoses Superficielles",
                                                        182 => "Infections cutanées autres",
                                                        183 => "Parassitoses intestinales / Méningite presumée",
                                                        184 => "Infections des dents et des gencives",
                                                        185 => "Infections des voies urinaires",
                                                        186 => "Intoxications alimentaires",
                                                        187 => "Fractures",
                                                        188 => "Traumatismes physiques, autres que les Fractures",
                                                    ];
                                                    foreach ($otherProbs as $id => $label): ?>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="other_pcm<?= $id ?>"
                                                                onchange="updateOtherProblems(<?= $id ?>, this.checked ? 1 : 0)">
                                                            <label class="form-check-label"
                                                                for="other_pcm<?= $id ?>"><?= $label ?></label>
                                                        </div>
                                                    <?php endforeach; ?>

                                                    <div class="form-check mt-3">
                                                        <input type="checkbox" id="other_pcm189_check"
                                                            onchange="updateOtherProblems(189, this.checked ? 1 : 0, document.getElementById('other_pcm189_input').value)">
                                                        <label for="other_pcm189_check">Autre problème &
                                                            préciser</label><br>
                                                        <input type="text" id="other_pcm189_input"
                                                            class="form-control mt-1"
                                                            onchange="updateOtherProblems(189, 1, this.value)">
                                                    </div>
                                                </div>
                                            </details>

                                            <script>
                                                function updateOtherProblems(pcmid, value, comment = '') {
                                                    $.get(base_url + "../APIs/pcm/updateOtherProblems.php", {
                                                        pcmid: pcmid,
                                                        value: value,
                                                        comment: comment,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Other problems update:", res);
                                                    });
                                                }

                                                function fetchOtherProblems() {
                                                    $.get(base_url + "../APIs/pcm/updateOtherProblems.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const val = data[pcmid].value;
                                                                const comment = data[pcmid].comment;
                                                                const cb = document.getElementById("other_pcm" +
                                                                    pcmid);
                                                                if (cb) cb.checked = val === "1";

                                                                if (pcmid === "189") {
                                                                    document.getElementById("other_pcm189_check")
                                                                        .checked = val === "1";
                                                                    document.getElementById("other_pcm189_input")
                                                                        .value = comment || '';
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchOtherProblems();
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName6Div" role="tabpanel"
                                aria-labelledby="v-GroupName6Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details>
                                                <summary class="fw-bold">Conseils à la mère ou tuteur</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <?php
                                                            $motherAdviceFields = [
                                                                190 => "Allaitement",
                                                                191 => "Chauffer l'enfant",
                                                                192 => "Espacement des naissances",
                                                                193 => "Alimentation",
                                                                194 => "Position au sein",
                                                                397 => "Traitement à domicile"
                                                            ];
                                                            foreach ($motherAdviceFields as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" id="mom_pcm<?= $id ?>"
                                                                        class="form-check-input"
                                                                        onchange="updateMotherAdvice(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="mom_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>

                                                            <label class="form-label fw-bold mt-2"
                                                                for="mom_pcm398">Quand revenir:</label>
                                                            <input type="date" class="form-control w-auto d-inline"
                                                                id="mom_pcm398"
                                                                onchange="updateMotherAdviceDate(398, this.value)">
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateMotherAdvice(pcmid, value) {
                                                    $.get(base_url + "../APIs/pcm/updateMotherAdvice.php", {
                                                        pcmid: pcmid,
                                                        value: value,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Mother advice update:", res);
                                                    });
                                                }

                                                function updateMotherAdviceDate(pcmid, value) {
                                                    $.get(base_url + "../APIs/pcm/updateMotherAdvice.php", {
                                                        pcmid: pcmid,
                                                        comment: value,
                                                        value: 1,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Return date saved:", res);
                                                    });
                                                }

                                                function fetchMotherAdvice() {
                                                    $.get(base_url + "../APIs/pcm/updateMotherAdvice.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const val = data[pcmid];
                                                                if (pcmid === "398") {
                                                                    document.getElementById("mom_pcm398").value =
                                                                        val;
                                                                } else {
                                                                    const checkbox = document.getElementById(
                                                                        "mom_pcm" + pcmid);
                                                                    if (checkbox) checkbox.checked = val === "1";
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchMotherAdvice();
                                                });
                                            </script>
                                        </div>

                                        <div class="col-md-6">
                                            <details>
                                                <summary class="fw-bold">Quand revenir immédiatement</summary>
                                                <table class="table table-bordered text-sm mt-3 w-100">
                                                    <tr>
                                                        <td>
                                                            <?php
                                                            $qriFields = [
                                                                195 => "Est incapable de",
                                                                196 => "Devient plus malade",
                                                                197 => "Développe de la",
                                                                198 => "Respiration rapide",
                                                                199 => "Respiration difficile",
                                                                200 => "Sang dans les selles",
                                                                201 => "Boit difficilement"
                                                            ];
                                                            foreach ($qriFields as $pcmid => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="qri_pcm<?= $pcmid ?>"
                                                                        onchange="updateQri(<?= $pcmid ?>, this.checked ? 1 : 0)">
                                                                    <label for="qri_pcm<?= $pcmid ?>"
                                                                        class="form-check-label"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateQri(pcmid, value) {
                                                    $.get(base_url + "../APIs/pcm/updateImmediateReturn.php", {
                                                        pcmid: pcmid,
                                                        value: value,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("QRI updated:", res);
                                                    });
                                                }

                                                function fetchQriData() {
                                                    $.get(base_url + "../APIs/pcm/updateImmediateReturn.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            for (let pcmid in res.data) {
                                                                const el = document.getElementById("qri_pcm" +
                                                                    pcmid);
                                                                if (el) el.checked = res.data[pcmid] === "1";
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchQriData();
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-GroupName7Div" role="tabpanel"
                                aria-labelledby="v-GroupName7Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details>
                                                <summary class="fw-bold">SUIVI</summary>
                                                <table class="table table-bordered text-sm mt-3 w-100">
                                                    <tr>
                                                        <td>
                                                            <label class="form-label">Fait le:
                                                                <input type="date" id="suivi_pcm203"
                                                                    class="form-control d-inline w-auto"
                                                                    onchange="updateSuivi(203, '', this.value)">
                                                            </label><br><br>

                                                            <label class="fw-bold">- Résultat:</label><br>

                                                            <?php
                                                            $suiviResultats = [
                                                                204 => "Amélioré",
                                                                205 => "Détérioré",
                                                                206 => "Stationnaire",
                                                                207 => "Non documenté",
                                                                208 => "Décédé"
                                                            ];
                                                            foreach ($suiviResultats as $pcmid => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="suivi_pcm<?= $pcmid ?>"
                                                                        onchange="updateSuivi(<?= $pcmid ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="suivi_pcm<?= $pcmid ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>

                                                            <br>
                                                            <label for="suivi_pcm209">Conduite à tenir:
                                                                <input type="date" id="suivi_pcm209"
                                                                    class="form-control d-inline w-auto"
                                                                    onchange="updateSuivi(209, '', this.value)">
                                                            </label>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateSuivi(pcmid, value = '', comment = '') {
                                                    $.get(base_url + "../APIs/pcm/updateSuivi.php", {
                                                        pcmid: pcmid,
                                                        value: value,
                                                        comment: comment,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Suivi update:", res);
                                                    });
                                                }

                                                function fetchSuivi() {
                                                    $.get(base_url + "../APIs/pcm/updateSuivi.php", {
                                                        action: 'get',
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const value = data[pcmid].value;
                                                                const comment = data[pcmid].comment;

                                                                if ([203, 209].includes(parseInt(pcmid))) {
                                                                    document.getElementById("suivi_pcm" + pcmid)
                                                                        .value = comment;
                                                                } else {
                                                                    document.getElementById("suivi_pcm" + pcmid)
                                                                        .checked = value == 1;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchSuivi();
                                                });
                                            </script>

                                        </div>
                                        <div class="col-md-6">
                                            <details>
                                                <summary>Nom, Prenom et Signature du Prestataire</summary>
                                                <table width="94%" border="1" cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <center>
                                                            <?php
                                                            echo '<span style="font-size:20px; margin:15px;">' . $fullname . '</span>';
                                                            ?>
                                                        </center>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <center>
                                                            <?php
                                                            // $clt = json_decode(file_get_contents('../../database/users.json'));
                                                            // foreach($clt as $user){
                                                            //     if($user->fullname==$fullname){
                                                            //         $sign = $user->signature;
                                                            //         $z = explode('=', $sign);
                                                            //         $y = $z[1];
                                                            //         $w = explode('&', $y);
                                                            //         $t = $w[0];
                                                            //         echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                                                            //     }
                                                            // }
                                                            $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                                                            $retval = mysqli_query($link, $sig);
                                                            if (!$retval) {
                                                                die('Could not get data: ' . mysqli_error($link));
                                                            }
                                                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                                                $sign = $row['signature'];
                                                                $z = explode('=', $sign);
                                                                $y = $z[1];
                                                                $w = explode('&', $y);
                                                                $t = $w[0];
                                                                echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                                                            }
                                                            ?>
                                                        </center>
                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                    </div>

                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-pills-GroupName3Div" role="tabpanel"
                                aria-labelledby="v-pills-GroupName3Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details>
                                                <summary class="fw-bold">Anémie</summary>
                                                <table class="table table-bordered small mt-2">
                                                    <tr>
                                                        <td>
                                                            <label class="form-label">Pâleur palmaire</label><br>

                                                            <?php foreach ([67 => "Sévère", 68 => "Légère", 69 => "Absente (Pas de pâleur)"] as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="anemia_pcm<?= $id ?>" value="1"
                                                                        onchange="updateAnemia(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="anemia_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td>
                                                            <?php foreach ([70 => "Anémie sévère", 71 => "Anémie Légère", 72 => "Pas d'anémie"] as $id => $label): ?>
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input"
                                                                        id="anemia_pcm<?= $id ?>" value="1"
                                                                        onchange="updateAnemia(<?= $id ?>, this.checked ? 1 : 0)">
                                                                    <label class="form-check-label"
                                                                        for="anemia_pcm<?= $id ?>"><?= $label ?></label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>

                                            <script>
                                                function updateAnemia(pcmid, val) {
                                                    $.get(base_url + "../APIs/pcm/updateAnemia.php", {
                                                        pcmid: pcmid,
                                                        value: val,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Anémie updated:", res);
                                                    });
                                                }

                                                function fetchAnemia() {
                                                    $.get(base_url + "../APIs/pcm/updateAnemia.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                let el = document.getElementById("anemia_pcm" +
                                                                    pcmid);
                                                                if (el && el.type === "checkbox") {
                                                                    el.checked = data[pcmid] === "1";
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchAnemia();
                                                });
                                            </script>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary class="fw-bold">État Nutritionnel</summary>
                                                <div class="mt-4 space-y-4">

                                                    <!-- Œdème -->
                                                    <div class="space-y-2">
                                                        <label class="block font-medium">Œdème des deux pieds?</label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="nut_pcm67" id="nut_pcm67_yes"
                                                                class="form-radio text-blue-500"
                                                                onchange="updateNutrition(67, 1)"> Oui
                                                        </label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="nut_pcm67" id="nut_pcm67_no"
                                                                class="form-radio text-blue-500"
                                                                onchange="updateNutrition(67, 0)"> Non
                                                        </label>
                                                    </div>

                                                    <!-- Signe de gravité -->
                                                    <div class="space-y-2">
                                                        <label class="block font-medium">Signe de gravité?</label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="nut_pcm68" id="nut_pcm68_yes"
                                                                class="form-radio text-blue-500"
                                                                onchange="updateNutrition(68, 1)"> Oui
                                                        </label>
                                                        <label class="inline-flex items-center">
                                                            <input type="radio" name="nut_pcm68" id="nut_pcm68_no"
                                                                class="form-radio text-blue-500"
                                                                onchange="updateNutrition(68, 0)"> Non
                                                        </label>
                                                    </div>

                                                    <!-- MUAC -->
                                                    <div>
                                                        <label class="block font-medium">MUAC (en mm)</label>
                                                        <input type="number" id="nut_pcm69"
                                                            class="border p-2 w-full rounded-md"
                                                            placeholder="Entrez la valeur"
                                                            onchange="updateNutrition(69, this.value)">
                                                    </div>

                                                    <!-- Indices Nutritionnels -->
                                                    <div>
                                                        <label class="block font-medium">Indices Nutritionnels</label>
                                                        <table
                                                            class="w-full border-collapse border border-gray-300 text-sm">
                                                            <thead class="bg-gray-100">
                                                                <tr>
                                                                    <th class="border px-2 py-1">SD</th>
                                                                    <th class="border px-2 py-1">P/T</th>
                                                                    <th class="border px-2 py-1">T/A</th>
                                                                    <th class="border px-2 py-1">P/A</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php
                                                                $indexPCMs = [
                                                                    70 => '≤ -3 P/T',
                                                                    71 => '≤ -3 T/A',
                                                                    72 => '≤ -3 P/A',
                                                                    73 => '-2 à -3 P/T',
                                                                    74 => '-2 à -3 T/A',
                                                                    75 => '-2 à -3 P/A',
                                                                    76 => '≥ -2 P/T',
                                                                    77 => '≥ -2 T/A',
                                                                    78 => '≥ -2 P/A'
                                                                ];
                                                                $pcmKeys = array_keys($indexPCMs);
                                                                ?>
                                                                <?php for ($row = 0; $row < 3; $row++): ?>
                                                                    <tr>
                                                                        <td class="border px-2 py-1">
                                                                            <?= explode(' ', $indexPCMs[$pcmKeys[$row * 3]])[0] ?>
                                                                        </td>
                                                                        <?php for ($col = 0; $col < 3; $col++): ?>
                                                                            <?php $id = $pcmKeys[$row * 3 + $col]; ?>
                                                                            <td class="border px-2 py-1 text-center">
                                                                                <input type="checkbox" id="nut_pcm<?= $id ?>"
                                                                                    onchange="updateNutrition(<?= $id ?>, this.checked ? 1 : 0)">
                                                                            </td>
                                                                        <?php endfor; ?>
                                                                    </tr>
                                                                <?php endfor; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>

                                                    <!-- Classification -->
                                                    <div class="space-y-2">
                                                        <label class="block font-medium">Classification</label>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                                                            <?php
                                                            $classificationPCMs = [
                                                                82 => 'Malnutrition Aigue sévère avec complication',
                                                                83 => 'Malnutrition Aigue modérée avec complication',
                                                                84 => 'Malnutrition Aigue sévère sans complication',
                                                                85 => 'Malnutrition Aigue modérée sans complication',
                                                                86 => 'Malnutrition chronique sévère',
                                                                87 => 'Malnutrition chronique modérée',
                                                                88 => 'Pas de Malnutrition'
                                                            ];
                                                            foreach ($classificationPCMs as $pcm => $label): ?>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox" class="form-checkbox"
                                                                        id="nut_pcm<?= $pcm ?>"
                                                                        onchange="updateNutrition(<?= $pcm ?>, this.checked ? 1 : 0)">
                                                                    <span><?= $label ?></span>
                                                                </label>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </details>

                                            <script>
                                                function updateNutrition(pcmid, value) {
                                                    $.get(base_url + "../APIs/pcm/updateNutritionStatus.php", {
                                                        pcmid: pcmid,
                                                        value: value,
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        console.log("Nutrition update:", res);
                                                    });
                                                }

                                                function fetchNutrition() {
                                                    $.get(base_url + "../APIs/pcm/updateNutritionStatus.php", {
                                                        action: "get",
                                                        client: clientId,
                                                        service: serviceId,
                                                        date: date
                                                    }, function (res) {
                                                        if (res.status === "success") {
                                                            const data = res.data;
                                                            for (let pcmid in data) {
                                                                const value = data[pcmid];
                                                                const el = document.getElementById("nut_pcm" +
                                                                    pcmid);
                                                                const yes = document.getElementById("nut_pcm" +
                                                                    pcmid + "_yes");
                                                                const no = document.getElementById("nut_pcm" +
                                                                    pcmid + "_no");

                                                                if (yes && no) {
                                                                    if (value === "1") yes.checked = true;
                                                                    else no.checked = true;
                                                                } else if (el && el.type === "checkbox") {
                                                                    el.checked = value === "1";
                                                                } else if (el && el.type === "number") {
                                                                    el.value = value;
                                                                }
                                                            }
                                                        }
                                                    });
                                                }

                                                $(document).ready(function () {
                                                    fetchNutrition();
                                                });
                                            </script>
                                        </div>
                                        <div class="col-md-4">
                                            <details>
                                                <summary>Infection à VIH</summary>
                                                <table style="font-size:13px; margin:5px;" width="98%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#E5E5E5">
                                                        <td scope="col">
                                                            <label>- Sérologie de l'enfant:</label><br>
                                                            <?php foreach ([92 => '(+)', 93 => '(-)', 94 => 'Non disponible'] as $id => $label): ?>
                                                                <input type="checkbox" id="hiv_pcm<?= $id ?>"
                                                                    onchange="updateHivStatus(<?= $id ?>, this.checked ? 1 : 0)">
                                                                <label style="margin-left:5px;"><?= $label ?></label>
                                                            <?php endforeach; ?>

                                                            <br><br>
                                                            <label>Si positif, enfant à 9 mois?</label><br>
                                                            <input type="radio" id="hiv_pcm95_yes" name="hiv_pcm95"
                                                                value="1" onchange="updateHivStatus(95, 1)">
                                                            <label style="margin-left:3px;">Oui</label>
                                                            <input type="radio" id="hiv_pcm95_no" name="hiv_pcm95"
                                                                value="0" onchange="updateHivStatus(95, 0)">
                                                            <label style="margin-left:3px;">No</label>

                                                            <br><br>
                                                            <label>Si positif, enfant à 24 mois?</label><br>
                                                            <input type="radio" id="hiv_pcm96_yes" name="hiv_pcm96"
                                                                value="1" onchange="updateHivStatus(96, 1)">
                                                            <label style="margin-left:3px;">Oui</label>
                                                            <input type="radio" id="hiv_pcm96_no" name="hiv_pcm96"
                                                                value="0" onchange="updateHivStatus(96, 0)">
                                                            <label style="margin-left:3px;">No</label>

                                                            <br><br>
                                                            <label>PCR à 6 semaines:</label><br>
                                                            <?php foreach ([97 => '(+)', 98 => '(-)', 99 => 'Non disponible'] as $id => $label): ?>
                                                                <input type="checkbox" id="hiv_pcm<?= $id ?>"
                                                                    onchange="updateHivStatus(<?= $id ?>, this.checked ? 1 : 0)">
                                                                <label style="margin-left:5px;"><?= $label ?></label>
                                                            <?php endforeach; ?>

                                                            <br><br>
                                                            <label>PCR de confirmation:</label><br>
                                                            <?php foreach ([100 => '(+)', 101 => '(-)', 102 => 'Non disponible'] as $id => $label): ?>
                                                                <input type="checkbox" id="hiv_pcm<?= $id ?>"
                                                                    onchange="updateHivStatus(<?= $id ?>, this.checked ? 1 : 0)">
                                                                <label style="margin-left:5px;"><?= $label ?></label>
                                                            <?php endforeach; ?>
                                                        </td>

                                                        <script>
                                                            function updateHivStatus(pcmid, value) {
                                                                $.get(base_url + "../APIs/pcm/updateHivStatus.php", {
                                                                    pcmid: pcmid,
                                                                    value: value,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("HIV status updated:", res);
                                                                });
                                                            }

                                                            function fetchHivStatus() {
                                                                $.get(base_url + "../APIs/pcm/updateHivStatus.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            const val = data[pcmid];
                                                                            const yes = document.getElementById(
                                                                                "hiv_pcm" + pcmid + "_yes");
                                                                            const no = document.getElementById(
                                                                                "hiv_pcm" + pcmid + "_no");
                                                                            const el = document.getElementById(
                                                                                "hiv_pcm" + pcmid);

                                                                            if (yes && no) {
                                                                                if (val === "1") yes.checked = true;
                                                                                else no.checked = true;
                                                                            } else if (el && el.type ===
                                                                                "checkbox") {
                                                                                el.checked = val === "1";
                                                                            }
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchHivStatus();
                                                            });
                                                        </script>
                                                        <td>
                                                            <label for="hiv_pcm103">- Sérologie de la mère:</label><br>
                                                            <?php for ($i = 103; $i <= 105; $i++): ?>
                                                                <input type="checkbox" id="hiv_pcm<?= $i ?>" value="1"
                                                                    onclick="updateHivStatus(<?= $i ?>, this.checked ? 1 : 0)">
                                                                <label for="hiv_pcm<?= $i ?>" style="margin-left: 5px;">
                                                                    <?= $i === 103 ? '(+)' : ($i === 104 ? '(-)' : 'Non disponible') ?>
                                                                </label>
                                                            <?php endfor; ?>
                                                            <br><br>

                                                            <label for="hiv_pcm106">- Sérologie du père:</label><br>
                                                            <?php for ($i = 106; $i <= 108; $i++): ?>
                                                                <input type="checkbox" id="hiv_pcm<?= $i ?>" value="1"
                                                                    onclick="updateHivStatus(<?= $i ?>, this.checked ? 1 : 0)">
                                                                <label for="hiv_pcm<?= $i ?>" style="margin-left: 5px;">
                                                                    <?= $i === 106 ? '(+)' : ($i === 107 ? '(-)' : 'Non disponible') ?>
                                                                </label>
                                                            <?php endfor; ?>
                                                        </td>

                                                        <script>
                                                            function updateParentSerology(pcmid, value) {
                                                                $.get(base_url + "../APIs/pcm/updateParentSerology.php", {
                                                                    pcmid: pcmid,
                                                                    value: value,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("HIV status updated:", res);
                                                                });
                                                            }

                                                            function fetchParentSerology() {
                                                                $.get(base_url + "../APIs/pcm/updateParentSerology.php", {
                                                                    action: 'get',
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            const checkbox = document
                                                                                .getElementById("hiv_pcm" + pcmid);
                                                                            if (checkbox) {
                                                                                checkbox.checked = data[pcmid] ===
                                                                                    "1";
                                                                            }
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchHivStatus();
                                                            });
                                                        </script>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col" colspan="2">
                                                            <?php
                                                            $hivDiagnosisLabels = [
                                                                117 => "Infection VIH confirmée",
                                                                118 => "Infection VIH Possible et/ou exposition au VIH",
                                                                217 => "Infection VIH probable",
                                                                119 => "Pas d'infection à VIH"
                                                            ];
                                                            foreach ($hivDiagnosisLabels as $pcmid => $label): ?>
                                                                <input type="checkbox" id="hiv_diag_pcm<?= $pcmid ?>"
                                                                    value="1"
                                                                    onclick="updateHivDiagnosis(<?= $pcmid ?>, this.checked ? 1 : 0)">
                                                                <label for="hiv_diag_pcm<?= $pcmid ?>"
                                                                    style="margin-left: 5px;"><?= $label ?></label><br>
                                                            <?php endforeach; ?>
                                                        </td>

                                                        <script>
                                                            function updateHivDiagnosis(pcmid, value) {
                                                                $.get(base_url + "../APIs/pcm/updateHivClassification.php", {
                                                                    pcmid: pcmid,
                                                                    value: value,
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    console.log("HIV classification updated:", res);
                                                                });
                                                            }

                                                            function fetchHivDiagnosis() {
                                                                $.get(base_url + "../APIs/pcm/updateHivClassification.php", {
                                                                    action: "get",
                                                                    client: clientId,
                                                                    service: serviceId,
                                                                    date: date
                                                                }, function (res) {
                                                                    if (res.status === "success") {
                                                                        const data = res.data;
                                                                        for (let pcmid in data) {
                                                                            const el = document.getElementById(
                                                                                "hiv_diag_pcm" + pcmid);
                                                                            if (el) el.checked = data[pcmid] ===
                                                                                "1";
                                                                        }
                                                                    }
                                                                });
                                                            }

                                                            $(document).ready(function () {
                                                                fetchHivDiagnosis();
                                                            });
                                                        </script>
                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
                                aria-labelledby="v-pills-settings-tab">...</div>
                            <div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
                                aria-labelledby="v-pills-settings-tab">...</div>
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
            to_service_id: document.getElementById('toServiceSelect').value,
            transfer_date: '<?= $date ?>',
            reason: reason
        };

        $.post(base_url + '../APIs/opd/internal_transfer.php', data)
            .done(function (response) {
                if (response.status === 'success') {
                    alert('Patient transferred successfully!');
                    $('#internalOrientationModal').modal('hide');
                    // window.location.href = '../opd/internal-transfer.php?client_id=<?= $code ?>&date=<?= $date ?>';
                    location.reload();
                } else {
                    alert('Transfer failed: ' + response.message);
                }
            })
            .fail(function () {
                alert('Error processing transfer.');
            });
    }
</script>

</html>