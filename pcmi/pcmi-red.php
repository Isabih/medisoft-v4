<!DOCTYPE html>
<html lang="en">
<?php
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
} elseif ($client['age_group'] === 'White') {
    redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date&groupe=$groupe", $currentFile);
}

$service_name = htmlspecialchars($client['service']);
$service = $client['service_id'];
include __DIR__ . '/php/fun-pcmi.php';
$fullname = getNurseByDiagnostic($client_id);
$use_id = getNurseByDiagnosticID($client_id);
?>

<?php
function red_input_box($date, $code, $pcmid)
{

    if (isset($code)) {
        global $link;                            // and printed four warnings into every section pane,
                                                 // and opened a fresh DB connection per checkbox.
        echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                echo 'value="' . $rowselect['value'] . '"';
            }
        }
        echo '/>';
    }
}

function red_check_box($date, $code, $checked, $disabled)
{
    if (isset($code)) {
        global $link;                            // and printed four warnings into every section pane,
                                                 // and opened a fresh DB connection per checkbox.
        echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            echo 'checked';
        }
        echo '>';
    }
}
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../css/consultation.css">
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="../care/css/hearts.css?v=122"> <!-- v120 2026-10-11: adds the .hz-acctmodal-* My Account popup classes -->
    <script src="../transfert/js/referral.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <title>Medisoft PCMI [<?= $client['age_group'] ?>]</title>
    <script>
        const base_url = "<?= BASE_URL ?>";
    </script>
    <script>
    
    if (window.jQuery) {
        jQuery.ajaxPrefilter(function (options) {
            if (!options.url || options.url.indexOf('order_seconddiagnostic.php') === -1) return;
            if ((options.type || 'GET').toUpperCase() !== 'GET') return;
            options.dataFilter = function (raw) {
                try {
                    var rows = JSON.parse(raw);
                    if (!Array.isArray(rows)) return raw;
                    return JSON.stringify(rows.filter(function (r) { return Number(r.deleted) !== 1; }));
                } catch (e) { return raw; }
            };
        });
    }
    </script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php $hz_shell = '../care/'; require_once __DIR__ . '/../care/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/../care/sections/navbar.php'; ?>
            <div class="hz-content">

                <div class="hz-patient">
                    <?php
                    require_once __DIR__ . '/sections/patient.php';
                    $date_opd = $date;

                    if (!empty($code)) {
                        try {
                            $hz_tq = $dbh->prepare("SELECT it.transfer_reason, s.service AS from_service
                                                    FROM internal_transfers it
                                                    LEFT JOIN services s ON it.from_service_id = s.id
                                                    WHERE it.client_id = ? AND it.transfer_date = ? AND it.to_service_id = ?
                                                    ORDER BY it.created_at DESC, it.id DESC LIMIT 1");   /* this visit's transfer to this service (2 Nov 2026) */
                            $hz_tq->execute([$code, $date, (int) $service]);
                            $transfer_row = $hz_tq->fetch(PDO::FETCH_ASSOC);
                            if ($transfer_row) {
                                echo '<div class="hz-patient-alert">';
                                echo '<strong>Transfer information:</strong> ';
                                echo 'From: ' . htmlspecialchars($transfer_row['from_service'] ?? 'Unknown');
                                echo ' &rarr; To: ' . htmlspecialchars($service_name);
                                echo ' &middot; Reason: ' . htmlspecialchars($transfer_row['transfer_reason']);
                                echo '</div>';
                            }
                        } catch (Exception $e) { /* the alert is optional */ }
                    }
                    ?>
                </div>

            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <script>
                    
                    const clientId = <?= json_encode($code) ?>;
                    const serviceId = <?= json_encode($service) ?>;
                    const date = <?= json_encode($date) ?>;
                    </script>
                    <div class="hz-triage">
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
                                                console.error("Error updating NAC selection: " + errorThrown);
                                            }
                                        });
                                    }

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
                            </div>
                            <div class="col-md-2 py-2 pl-4">
                                Transferée par CHW:
                                Oui
                                <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
                                <script>
                                    function updateChwTransfer(checked) {
                                        $.get(base_url + "../APIs/pcm/updateChwTransfer.php", {
                                            value: checked ? 1 : 0,
                                            client: clientId,
                                            service: serviceId,
                                            date: date
                                        }, function(response) {
                                            console.log("CHW transfer updated:", response);
                                        });
                                    }

                                    function fetchChwTransfer() {
                                        $.get(base_url + "../APIs/pcm/updateChwTransfer.php", {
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
                        <div class="row m-2 d-flex justify-content-between align-items-center rounded">
                            <?php if (!empty($client)) {
                                include __DIR__ . '/./plaintes.php';
                            } else echo ""; ?>
                        </div>
                    </div><!-- /.hz-triage -->
                    
                    <div class="row m-2">
                        <div class="col-md-5 p-2 rounded">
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
                <!-- ===== Action bar ===== -->
                <div class="hz-actions">
                    <span class="hz-service">
                        <span class="hz-avatar hz-avatar-sm"><?= isset($hz_ini) ? htmlspecialchars($hz_ini) : '' ?></span>
                        <span class="hz-service-name"><?= isset($hz_name) ? $hz_name : '' ?></span>
                        <span class="hz-service-sep">&middot;</span>
                        <i class="fas fa-child"></i>
                        <?= strtoupper($service_name) ?>
                    </span>
                    <button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
                            <button class="hz-btn" onclick="openPopup()">Patient History
                                (RHIE)</button>
                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>"
                                target="_blank" class="hz-btn">
                                Fiche MUSA
                            </a>
                            <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank"
                                class="hz-btn">
                                Fiche du Patient
                            </a>
                            <button class="hz-btn" data-bs-toggle="modal"
                                data-bs-target="#drsNoteModal">Dr's Note</button>
                            
                            <form action="../app/views/complete_token.php" method="post" onsubmit="turnGreen(this)">
                                <input type="hidden" name="client_id" value="<?= $code ?>">
                                <input type="hidden" name="date" value="<?= $date ?>">
                                <input type="hidden" name="service" value="<?= $service ?>">

                                <button type="submit" name="completed" class="hz-btn hz-btn-warning"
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
                                    // Do nothing visually here - only change after successful PHP redirect
                                }
                            </script>
                </div><!-- /.hz-actions -->
                <div class="col-md-12 mt-1 mx-1 bg-white shadow-sm">
                    <div class="d-flex align-items-start">
                        <div class="nav flex-column nav-pills p-4 me-3 rounded hz-stepper-wrap" id="v-pills-tab"
                            role="tablist" aria-orientation="vertical">
                            <div class="nav-link mb-1">dddddddddddddd</div>
                            <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                aria-selected="true">Consultation (drugs,acts,diag,..)</button>

                            <button class="nav-link mb-1" id="GroupName1Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName1Div" type="button" role="tab" aria-controls="GroupName1Div"
                                aria-selected="false">Possibilité d'infection Bactérienne,Diarrhée</button>

                            <button class="nav-link mb-1" id="GroupName2Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName2Div" type="button" role="tab" aria-controls="GroupName2Div"
                                aria-selected="false">Problème d'alimentation,VIH/SIDA</button>

                            <button class="nav-link mb-1" id="GroupName3Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName3Div" type="button" role="tab" aria-controls="GroupName3Div"
                                aria-selected="false">Etat vaccinal à jour,Autres problèmes &tem;</button>

                            <button class="nav-link mb-1" id="GroupName4Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName4Div" type="button" role="tab" aria-controls="GroupName4Div"
                                aria-selected="false">Conseilller la mère,Quand revenir Immédiatement</button>

                            <button class="nav-link mb-1" id="GroupName5Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName5Div" type="button" role="tab" aria-controls="GroupName5Div"
                                aria-selected="false">Réfère à,Visite de suivi (date),Fait le (date):resultats</button>

                            <div class="nav-link mb-1">dddddddddddddd</div>
                            <button class="nav-link mb-1" id="GroupName6Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName6Div" type="button" role="tab" aria-controls="GroupName6Div"
                                aria-selected="false">
                                NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
                            </button>

                            <div class="nav-link mb-1">dddddddddddddd</div>

                            <button hidden class="nav-link mb-1" id="GroupName7Div-tab" data-bs-toggle="pill"
                                data-bs-target="#GroupName7Div" type="button" role="tab" aria-controls="GroupName7Div"
                                aria-selected="false">Historique</button>
                        </div>
                        <div class="tab-content ml-5" id="v-pills-tabContent">
                            <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                aria-labelledby="v-pills-home-tab">
                                <?php
                                require_once __DIR__ . '/../app/views/manage_consult.php';
                                ?>
                            </div>
                            <div class="tab-pane fade" id="GroupName1Div" role="tabpanel"
                                aria-labelledby="GroupName1Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Possibilité d'infection
                                                    Bactérienne ou maladie grave</summary>

                                                <div class="row mt-3 g-3">
                                                    <div class="col-md-6">
                                                        <?php
                                                        
                                                        $hz_rr = null;
                                                        try {
                                                            $hz_q = $dbh->prepare("SELECT `value` FROM vital_sign WHERE patient_id = ? AND `date` = ? AND vital_id = 5 ORDER BY created_at DESC LIMIT 1");
                                                            $hz_q->execute([(int) $code, $date]);
                                                            $hz_v = $hz_q->fetchColumn();
                                                            if ($hz_v !== false && is_numeric($hz_v)) $hz_rr = (float) $hz_v;
                                                        } catch (Exception $e) { /* shown as not recorded */ }
                                                        $hz_rr_box = $hz_rr === null
                                                            ? '<input type="text" class="form-control form-control-sm d-inline-block" style="width:110px" readonly placeholder="not at triage" title="Not recorded at triage">'
                                                            : '<input type="text" class="form-control form-control-sm d-inline-block" style="width:70px" readonly value="' . htmlspecialchars((string) $hz_rr) . '" title="Recorded at triage">';
                                                        $indicatorsCol1 = [
                                                            223 => "Incapacité de se nourrir",
                                                            224 => "Convulsion",
                                                            225 => "Fréquence respiratoire: " . $hz_rr_box . " /Minute",
                                                            226 => "Respiration rapide",
                                                            228 => "Tirage sous-costal grave",
                                                            229 => "Battements des ailes du nez",
                                                            230 => "Geignements",
                                                            231 => "Fontanelle bombée",
                                                            232 => "Écoulement du pus de l'oreille",
                                                            233 => "Rougeur ombilicale s'étendant à la peau",
                                                            234 => "Pustules cutanées nombreuses ou sévères",
                                                            235 => "Léthargique ou inconscient",
                                                            236 => "Mouvements inférieurs à la normale"
                                                        ];

                                                        foreach ($indicatorsCol1 as $id => $label):
                                                        ?>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm<?= $id ?>" name="pcm<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="mb-2 fw-bold">Classification :</div>
                                                        <?php
                                                        $classifications = [
                                                            237 => "Possibilité d'infection bactérienne grave ou maladie grave",
                                                            238 => "Infection bactérienne locale",
                                                            239 => "Infection bactérienne peu probable"
                                                        ];
                                                        foreach ($classifications as $id => $label):
                                                        ?>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pcm<?= $id ?>" name="pcm<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <div class="mt-4 border-top pt-3 small text-muted">
                                                    NOM, PRÉNOM ET SIGNATURE DU PRESTATAIRE
                                                </div>

                                                <script>
                                                    function toggleBactCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.get(base_url + "../APIs/pcm/updateBact.php", {
                                                            value: indicatorId,
                                                            date: date,
                                                            client: client,
                                                            service: service,
                                                            checked: isChecked ? "true" : "false",
                                                            type: "checkbox"
                                                        }, function(response) {
                                                            console.log("Checkbox update:", response.message);
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.get(base_url + "../APIs/pcm/updateBact.php", {
                                                            action: "get",
                                                            date: "<?= $date ?>",
                                                            client: "<?= $code ?>"
                                                        }, function(response) {
                                                            if (response.status === 'success' && response
                                                                .selected) {
                                                                response.selected.forEach(id => {
                                                                    $("#pcm" + id).prop("checked",
                                                                        true);
                                                                });
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Diarrhée</summary>

                                                <div class="row mt-3 g-4">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">Diarrhée?</label><br />
                                                        <div class="form-check form-check-inline">
                                                            <input type="radio" class="form-check-input"
                                                                id="diarrhee_oui" name="diarrhee_group" value="oui"
                                                                onclick="updateDiarrheeOuiNo('oui', '')" />
                                                            <label class="form-check-label"
                                                                for="diarrhee_oui">Oui</label>
                                                        </div>
                                                        <div class="form-check form-check-inline">
                                                            <input type="radio" class="form-check-input"
                                                                id="diarrhee_no" name="diarrhee_group" value="no"
                                                                onclick="updateDiarrheeOuiNo('no', $('#diarrhee_days').val())" />
                                                            <label class="form-check-label"
                                                                for="diarrhee_no">Non</label>
                                                        </div>

                                                        <div class="mt-2">
                                                            <input type="text" id="diarrhee_days"
                                                                class="form-control form-control-sm w-50 d-inline-block"
                                                                placeholder="Nombre de jours"
                                                                onchange="if($('#diarrhee_no').is(':checked')) { updateDiarrheeOuiNo('no', this.value); }" />
                                                        </div>

                                                        <div class="form-check mt-3">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="pcm242" name="pcm242" value="242"
                                                                onchange="toggleDiarrheeCheckbox(242, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                                            <label class="form-check-label" for="pcm242">Diarrhée
                                                                durant 14 jours ou plus</label>
                                                        </div>

                                                        <?php
                                                        $diarrheeCol1 = [
                                                            243 => "Sang dans les selles",
                                                            244 => "Léthargique ou inconscient",
                                                            245 => "Agité et irritable",
                                                            246 => "Les yeux enfoncés",
                                                            247 => "Boit avidement, pli cutané s'efface",
                                                            248 => "Très lentement",
                                                            249 => "Lentement"
                                                        ];
                                                        foreach ($diarrheeCol1 as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcm<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="fw-semibold d-block mb-2">Classification</label>
                                                        <?php
                                                        $diarrheeCol2 = [
                                                            250 => "Déshydratation Sévère",
                                                            251 => "Signes Évidents de Déshydratation",
                                                            252 => "Pas de Déshydratation",
                                                            253 => "Diarrhée Persistante Grave",
                                                            254 => "Diarrhée Sanglante"
                                                        ];
                                                        foreach ($diarrheeCol2 as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcm<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <script>
                                                    function updateDiarrheeOuiNo(option, days) {
                                                        const daysVal = option === 'no' ? days : '';
                                                        $.get(base_url + "../APIs/pcm-red/updateDiarrhee.php", {
                                                            value: 240,
                                                            date: "<?= $date ?>",
                                                            client: "<?= $code ?>",
                                                            service: "<?= $service ?>",
                                                            type: "radio_oui_no",
                                                            days: daysVal
                                                        }, function(res) {
                                                            console.log("Diarrhée Oui/No update:", res.message);
                                                        });
                                                    }

                                                    function toggleDiarrheeCheckbox(id, date, client, service, isChecked) {
                                                        $.get(base_url + "../APIs/pcm-red/updateDiarrhee.php", {
                                                            value: id,
                                                            date: date,
                                                            client: client,
                                                            service: service,
                                                            checked: isChecked ? "true" : "false"
                                                        }, function(res) {
                                                            console.log("Checkbox", id, ":", res.message);
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.get(base_url + "../APIs/pcm-red/updateDiarrhee.php", {
                                                            action: "get",
                                                            date: "<?= $date ?>",
                                                            client: "<?= $code ?>"
                                                        }, function(res) {
                                                            if (res.status === 'success' && res.selected) {
                                                                res.selected.forEach(rec => {
                                                                    if (rec.pcmid == 240) {
                                                                        if (rec.value && rec.value
                                                                            .trim() !== '') {
                                                                            $("#diarrhee_no").prop(
                                                                                "checked", true);
                                                                            $("#diarrhee_days").val(
                                                                                rec.value);
                                                                        } else {
                                                                            $("#diarrhee_oui").prop(
                                                                                "checked", true);
                                                                        }
                                                                    } else {
                                                                        $("#pcm" + rec.pcmid).prop(
                                                                            "checked", true);
                                                                    }
                                                                });
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="GroupName2Div" role="tabpanel"
                                aria-labelledby="GroupName2Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Problème d'alimentation et
                                                    d'insuffisance pondérale</summary>
                                                <div class="row mt-3 g-4">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">Recherchez les difficultés
                                                            à se nourrir</label>

                                                        <div class="mb-2">
                                                            <label>Combien de tétées en 24h:</label>
                                                            <input type="text" id="pcm255" name="255"
                                                                class="form-control form-control-sm w-50 d-inline-block"
                                                                onchange="updateAlim(255, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
                                                        </div>

                                                        <div class="mb-2">
                                                            <input type="text" id="pcm256" name="256"
                                                                class="form-control form-control-sm w-50 d-inline-block"
                                                                onchange="updateAlim(256, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
                                                            <label> Allaitement au sein moins de 8 fois/jour</label>
                                                        </div>

                                                        <?php $leftIndicators = [257 => "Reçoit d'autres aliments ou liquides", 258 => "Poids faible pour l'Âge", 259 => "Lésions buccales (Muguet)"]; ?>
                                                        <?php foreach ($leftIndicators as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" value="<?= $id ?>"
                                                                    onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <?php $rightIndicators = [
                                                            263 => "Menton touche le sein",
                                                            264 => "Bouche grandement ouverte",
                                                            265 => "Lèvre inférieur éversé",
                                                            266 => "L'aréole plus visible au dessus"
                                                        ];
                                                        foreach ($rightIndicators as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" value="<?= $id ?>"
                                                                    onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>

                                                        <label class="fw-semibold mt-3">Prise de sein:</label><br />
                                                        <?php $prise = [267 => "Bonne", 268 => "Mauvaise", 269 => "Pas du tout"];
                                                        foreach ($prise as $id => $label): ?>
                                                            <div class="form-check form-check-inline">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" value="<?= $id ?>"
                                                                    onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>

                                                        <label class="fw-semibold mt-3">Succion:</label><br />
                                                        <?php $succion = [270 => "Efficace", 271 => "Non-Efficace", 272 => "Pas du tout"];
                                                        foreach ($succion as $id => $label): ?>
                                                            <div class="form-check form-check-inline">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" value="<?= $id ?>"
                                                                    onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="col-12 mt-4">
                                                        <?php $finalClass = [260 => "Possibilité d'infection bactérienne grave ou maladie grave", 261 => "Problème d'alimentation et du poids faible pour l'Âge", 262 => "Pas de probléme d'alimentation et pas de poids faible pour l'Âge"];
                                                        foreach ($finalClass as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" value="<?= $id ?>"
                                                                    onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <script>
                                                    // Function to update alimentation section via API.
                                                    function updateAlim(indicatorId, date, client, service, type, data) {
                                                        var params = {
                                                            value: indicatorId,
                                                            date: date,
                                                            client: client,
                                                            service: service,
                                                            type: type
                                                        };
                                                        if (type === "text") {
                                                            params.data = data;
                                                        } else if (type === "checkbox") {
                                                            params.checked = data ? "true" : "false";
                                                        }
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateAlim.php",
                                                            type: "GET",
                                                            data: params,
                                                            success: function(response) {
                                                                console.log("Indicator " + indicatorId +
                                                                    " update: " + response.message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating indicator " +
                                                                    indicatorId + ": " + errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateAlim.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.records) {
                                                                    response.records.forEach(function(
                                                                        rec) {
                                                                        var el = $("#pcm" + rec
                                                                            .pcmid);
                                                                        if (el.length) {
                                                                            if (el.attr(
                                                                                    "type") ===
                                                                                "text") {
                                                                                el.val(rec
                                                                                    .value);
                                                                            } else if (el.attr(
                                                                                    "type") ===
                                                                                "checkbox") {
                                                                                el.prop("checked",
                                                                                    true);
                                                                            }
                                                                        }
                                                                    });
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving alimentation records: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">VIH / SIDA</summary>
                                                <div class="row mt-3 g-4">
                                                    <div class="col-md-6">
                                                        <?php $vihtop = [273 => "PCR de confirmation positive", 274 => "Sérologie VIH de la mere et/ou du pere positive", 275 => "PCR ou Serologie du nourrison positive", 276 => "Sérologie des parents inconnue", 277 => "Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement"]; ?>
                                                        <?php foreach ($vihtop as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcmi<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleVIHSidaCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <?php $vihbottom = [278 => "Inféction VIH Confirmée", 279 => "Inféction VIH Possible", 280 => "Inféction VIH Probable", 281 => "Inféction VIH peu Probable"]; ?>
                                                        <?php foreach ($vihbottom as $id => $label): ?>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcmi<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleVIHSidaCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <script>
                                                    function toggleVIHSidaCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateVIHSida.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                checked: isChecked ? "true" : "false",
                                                                type: "checkbox"
                                                            },
                                                            success: function(response) {
                                                                console.log("VIH/SIDA indicator " +
                                                                    indicatorId + " update: " + response
                                                                    .message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating VIH/SIDA indicator " +
                                                                    indicatorId + ": " + errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateVIHSida.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.selected) {
                                                                    response.selected.forEach(function(
                                                                        indicatorId) {
                                                                        $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId +
                                                                            "']").prop(
                                                                            "checked", true);
                                                                    });
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving VIH/SIDA selections: " +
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
                            <div class="tab-pane fade" id="GroupName3Div" role="tabpanel"
                                aria-labelledby="GroupName3Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">État vaccinal à jour
                                                </summary>
                                                <div class="row mt-3 g-4">
                                                    <div class="col-12">
                                                        <?php
                                                        $vaccinationIndicators = [
                                                            282 => 'BCG',
                                                            283 => 'Polio 0',
                                                            284 => 'Polio 1',
                                                            285 => 'Pentavalent 1',
                                                            286 => 'PCV 1',
                                                            287 => 'Rotavirus 1',
                                                            288 => 'Vaccination pas à jour'
                                                        ];
                                                        ?>

                                                        <?php foreach ($vaccinationIndicators as $id => $label): ?>
                                                            <div class="form-check mb-2">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcmi<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleVaccStatusCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <script>
                                                    function toggleVaccStatusCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateVaccStatus.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                checked: isChecked ? "true" : "false",
                                                                type: "checkbox"
                                                            },
                                                            success: function(response) {
                                                                console.log("Vaccination indicator " +
                                                                    indicatorId + " update: " + response
                                                                    .message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating vaccination indicator " +
                                                                    indicatorId + ": " + errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateVaccStatus.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.selected) {
                                                                    response.selected.forEach(function(
                                                                        indicatorId) {
                                                                        $("#pcm" + indicatorId)
                                                                            .prop("checked",
                                                                                true);
                                                                    });
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving vaccination status records: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Autres problèmes</summary>
                                                <div class="mt-3">
                                                    <label for="pcm289" class="form-label">Précisez d'autres problèmes
                                                        de santé:</label>
                                                    <input type="text" id="pcm289" name="289"
                                                        class="form-control border-secondary rounded"
                                                        placeholder="Détaillez ici..."
                                                        onchange="updateAutresProblemes(289, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
                                                </div>

                                                <script>
                                                    // Function to update "Autres problèmes" text input via API.
                                                    function updateAutresProblemes(indicatorId, date, client, service,
                                                        text) {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateAutresProblemes.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                type: "text",
                                                                data: text
                                                            },
                                                            success: function(response) {
                                                                console.log("Autres problèmes update: " +
                                                                    response.message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating Autres problèmes: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateAutresProblemes.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.record !== null) {
                                                                    $("#pcm289").val(response.record
                                                                        .value);
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving Autres problèmes record: " +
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
                            <div class="tab-pane fade" id="GroupName4Div" role="tabpanel"
                                aria-labelledby="GroupName4Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Conseiller la mère</summary>
                                                <div class="row mt-3 g-3">
                                                    <?php
                                                    $conseilMereIndicators = [
                                                        290 => "Allaitement",
                                                        291 => "Chauffer l'enfant",
                                                        296 => "Espacement des naissances",
                                                        292 => "Conseil sur l'alimentation, position du sein et du traitement à domicile"
                                                    ];
                                                    ?>
                                                    <?php foreach ($conseilMereIndicators as $id => $label): ?>
                                                        <div class="col-12 form-check">
                                                            <input class="form-check-input" type="checkbox"
                                                                id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                                                onchange="toggleConseilMereCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label class="form-check-label"
                                                                for="pcm<?= $id ?>"><?= $label ?></label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>

                                                <script>
                                                    function toggleConseilMereCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateConseilMere.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                checked: isChecked ? "true" : "false",
                                                                type: "checkbox"
                                                            },
                                                            success: function(response) {
                                                                console.log("Conseiller la mère indicator " +
                                                                    indicatorId + " update: " + response
                                                                    .message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating indicator " +
                                                                    indicatorId + ": " + errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateConseilMere.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.selected) {
                                                                    response.selected.forEach(function(
                                                                        indicatorId) {
                                                                        $("#pcm" + indicatorId)
                                                                            .prop("checked",
                                                                                true);
                                                                    });
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving 'Conseiller la mère' records: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-6" style="width: 70vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Quand revenir Immédiatement
                                                </summary>
                                                <div class="row mt-3">
                                                    <div class="col-12">
                                                        <?php
                                                        $revenirIndicators = [
                                                            293 => "Ne s'alimente pas bien",
                                                            294 => "Devient plus malade",
                                                            295 => "Développe de la fièvre",
                                                            296 => "Respire rapidement",
                                                            297 => "Respire difficilement",
                                                            298 => "Sang dans les selles"
                                                        ];
                                                        ?>

                                                        <?php foreach ($revenirIndicators as $id => $label): ?>
                                                            <div class="form-check mb-2">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="pcm<?= $id ?>" name="pcmi<?= $id ?>"
                                                                    value="<?= $id ?>"
                                                                    onchange="toggleRevenirCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                <label class="form-check-label"
                                                                    for="pcm<?= $id ?>"><?= $label ?></label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>

                                                <script>
                                                    function toggleRevenirCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateRevenirImmediatement.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                checked: isChecked ? "true" : "false",
                                                                type: "checkbox"
                                                            },
                                                            success: function(response) {
                                                                console.log("✅ Indicator " + indicatorId +
                                                                    " updated: " + response.message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                alert("❌ Failed to update indicator " +
                                                                    indicatorId + ": " + errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url +
                                                                "APIs/pcm-red/updateRevenirImmediatement.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    Array.isArray(response.selected)) {
                                                                    response.selected.forEach(function(
                                                                        indicatorId) {
                                                                        $("#pcm" + indicatorId)
                                                                            .prop("checked",
                                                                                true);
                                                                    });
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "❌ Failed to load existing indicators: " +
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
                            <div class="tab-pane fade" id="GroupName5Div" role="tabpanel"
                                aria-labelledby="GroupName5Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4" style="width: 40vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Réfère à</summary>

                                                <div class="mt-3">
                                                    <label for="pcm299" class="form-label">Entrez la structure ou
                                                        destination :</label>
                                                    <input type="text" id="pcm299" name="299"
                                                        class="form-control form-control-sm"
                                                        placeholder="Entrez le texte ici"
                                                        onchange="updateRefer('<?= $date ?>','<?= $code ?>','<?= $service ?>', this.value)" />
                                                </div>

                                                <script>
                                                    function updateRefer(date, client, service, value) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateRefer.php",
                                                            type: "GET",
                                                            data: {
                                                                value: 299,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                type: "text",
                                                                data: value
                                                            },
                                                            success: function(response) {
                                                                console.log("Réfère à updated:", response
                                                                    .message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating Réfère à: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateRefer.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.value !== null) {
                                                                    $("#pcm299").val(response.value);
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving Réfère à:",
                                                                    errorThrown);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-4" style="width: 40vh !important;">
                                            <details open>
                                                <summary class="fw-bold">Visite de suivi (date)
                                                </summary>

                                                <div class="mt-3">
                                                    <label for="pcm300" class="form-label fw-semibold">Date prévue de
                                                        visite</label>
                                                    <input type="date" class="form-control w-100" id="pcm300" name="300"
                                                        onchange="updateVisite(300, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
                                                </div>

                                                <script>
                                                    function updateVisite(indicatorId, date, client, service, data) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateVisite.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                type: "text",
                                                                data: data
                                                            },
                                                            success: function(response) {
                                                                console.log("Visite de suivi update:", response
                                                                    .message);
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.error("Error updating Visite de suivi: " +
                                                                    errorThrown);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateVisite.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.record) {
                                                                    $("#pcm300").val(response.record
                                                                        .value);
                                                                }
                                                            },
                                                            error: function(jXHR, textStatus, errorThrown) {
                                                                console.log(
                                                                    "Error retrieving Visite de suivi:",
                                                                    errorThrown);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                        <div class="col-md-4" style="width: 40vh !important;">
                                            <details open>
                                                <summary class="fw-bold">
                                                    Fait le (date):
                                                    <input type="checkbox" id="pcm301" name="pcm301" value="301"
                                                        onchange="toggleFaitLeCheckbox(301, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                    <span>Résultats</span>
                                                </summary>

                                                <div class="table-responsive mt-3">
                                                    <table class="table table-bordered table-sm">
                                                        <tbody>
                                                            <?php
                                                            $indicators = [
                                                                302 => 'Amélioré',
                                                                303 => 'Détérioré',
                                                                304 => 'Stationnaire',
                                                                305 => 'Non documenté',
                                                                306 => 'Décédé'
                                                            ];
                                                            foreach ($indicators as $id => $label) {
                                                                $isChecked = mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$id")) > 0 ? 'checked' : '';
                                                                echo '
                                            <tr>
                                                <td>
                                                    <input type="checkbox" id="pcm' . $id . '" name="pcmi' . $id . '" value="' . $id . '" ' . $isChecked . '
                                                        onchange="toggleFaitLeCheckbox(' . $id . ', \'' . $date . '\', \'' . $code . '\', \'' . $service . '\', this.checked)">
                                                    <label for="pcm' . $id . '"> ' . $label . '</label>
                                                </td>
                                            </tr>';
                                                            }
                                                            ?>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <script>
                                                    function toggleFaitLeCheckbox(indicatorId, date, client, service,
                                                        isChecked) {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateFaitLe.php",
                                                            type: "GET",
                                                            data: {
                                                                value: indicatorId,
                                                                date: date,
                                                                client: client,
                                                                service: service,
                                                                checked: isChecked ? "true" : "false",
                                                                type: "checkbox"
                                                            },
                                                            success: function(response) {
                                                                console.log("Fait le indicator " + indicatorId +
                                                                    " updated:", response.message);
                                                            },
                                                            error: function(xhr, status, error) {
                                                                console.error("Error updating indicator " +
                                                                    indicatorId + ": " + error);
                                                            }
                                                        });
                                                    }

                                                    $(document).ready(function() {
                                                        $.ajax({
                                                            url: base_url + "../APIs/pcm-red/updateFaitLe.php",
                                                            type: "GET",
                                                            data: {
                                                                action: "get",
                                                                date: "<?= $date ?>",
                                                                client: "<?= $code ?>",
                                                                service: "<?= $service ?>"
                                                            },
                                                            success: function(response) {
                                                                if (response.status === 'success' &&
                                                                    response.selected) {
                                                                    response.selected.forEach(function(
                                                                        id) {
                                                                        $('#pcm' + id).prop(
                                                                            'checked', true);
                                                                    });
                                                                }
                                                            },
                                                            error: function(xhr, status, error) {
                                                                console.log(
                                                                    "Error fetching Fait le selections:",
                                                                    error);
                                                            }
                                                        });
                                                    });
                                                </script>
                                            </details>
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div class="tab-pane fade" id="GroupName6Div" role="tabpanel"
                                aria-labelledby="GroupName6Div-tab">
                                <section class="questions">
                                    <div class="row">
                                        <div class="col-md-4">
                                            NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
                                        </div>
                                        <div class="col-md-4">
                                            NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
                                        </div>
                                    </div>
                                </section>
                            </div>
                            <div hidden class="tab-pane fade" id="GroupName7Div" role="tabpanel"
                                aria-labelledby="GroupName7Div-tab">
                                Historique
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== Orders / invoice ===== -->
                
                <div class="hz-invoice">
                    <div class="border border-danger mt-1 shadow rounded">
                        <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                    </div>
                </div>
            </div>

                <div class="hz-outcome">
                    <span class="hz-outcome-label">Résultat / outcome</span>
                        <label class="hz-outcome-opt"><b>A</b> Ambulatoire <input type="checkbox" id="outcome_404"
                                        onchange="updateOutcome(404, this.checked ? 1 : 0)"></label>
                        <label class="hz-outcome-opt"><b>H</b> Hospitalisé <input type="checkbox" id="outcome_405"
                                        onchange="updateOutcome(405, this.checked ? 1 : 0)"></label>
                        <label class="hz-outcome-opt"><b>R</b> Référé <input type="checkbox" id="outcome_406"
                                        onchange="updateOutcome(406, this.checked ? 1 : 0)"></label>
                        <label class="hz-outcome-opt"><b>C</b> Contre-référé <input type="checkbox" id="outcome_407"
                                        onchange="updateOutcome(407, this.checked ? 1 : 0)"></label>
                        <label class="hz-outcome-opt"><b>D</b> Décédé <input type="checkbox" id="outcome_408"
                                        onchange="updateOutcome(408, this.checked ? 1 : 0)"></label>
                    <script>
                    function updateOutcome(pcmid, value) {
                        $.get(base_url + "../APIs/pcm/updateOutcome.php", {
                            pcmid: pcmid,
                            value: value,
                            comment: '',
                            client: clientId,
                            service: serviceId,
                            date: date
                        }, function(res) {
                            console.log("Outcome update:", res);
                        }).fail(function(xhr) {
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
                            function(res) {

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

                    $(document).ready(function() {
                        fetchOutcome();
                    });
                    </script>
                </div>

                <!-- ===== Care modal ===== -->
                <div class="hz-care" id="hzCare" hidden>
                    <div class="hz-care-dialog" role="dialog" aria-modal="true" aria-labelledby="hzCareTitle">
                        <div class="hz-care-head" id="hzCareHead">
                            <button type="button" class="hz-care-close" onclick="hzCloseCare()" aria-label="Close">&times;</button>
                        </div>
                        <div class="hz-care-stepper" id="hzCareStepper"></div>
                        <div class="hz-care-body" id="hzCareBody"></div>
                        <div class="hz-care-foot">
                            <span class="hz-care-foot-note">Every OK saves immediately. Closing this window loses nothing.</span>
                            <button type="button" class="hz-btn" onclick="hzCloseCare()">Cancel</button>
                            <button type="button" class="hz-btn hz-btn-primary" onclick="hzCloseEncounter(this)"><i class="fas fa-check"></i> Close encounter</button>
                        </div>
                    </div>
                </div>
                <?php
                
                $hz_care = [
                    'clientId'    => (int) $code,
                    'service'     => (int) $service,
                    'serviceName' => $service_name,
                    'date'        => $date,
                    'insurance'   => $insu ?? '',
                    'ageYears'    => isset($years) ? (int) $years : null,
                    'ageMonths'   => isset($years, $mons) ? (int) $years * 12 + (int) $mons : null,
                    'patientName' => $hz_name ?? '',
                    'band'        => 'red',
                    'ageDays'     => isset($diff) ? (int) $diff->days : null,
                    'autoOpen'    => !empty($code),
                    'imciFirst'   => 'GroupName1Div',
                    'imciSections' => [
                        'GroupName1Div-tab' => ['Bacterial infection, diarrhoea', "Possibilit\u{e9} d'infection bact\u{e9}rienne \u{b7} Diarrh\u{e9}e"],
                        'GroupName2Div-tab' => ['Feeding problem, HIV', "Probl\u{e8}me d'alimentation \u{b7} VIH/SIDA"],
                        'GroupName3Div-tab' => ['Vaccines, other problems', "Etat vaccinal \u{e0} jour \u{b7} Autres probl\u{e8}mes"],
                        'GroupName4Div-tab' => ['Counselling', "Conseiller la m\u{e8}re \u{b7} Quand revenir imm\u{e9}diatement"],
                        'GroupName5Div-tab' => ['Referral & follow-up', "R\u{e9}f\u{e8}re \u{e0} \u{b7} Visite de suivi \u{b7} R\u{e9}sultats"],
                        'GroupName6Div-tab' => ['Signature', "Nom, pr\u{e9}nom et signature du prestataire"],
                        
                    ],
                ];
                ?>
                <script>window.HZ_CARE = <?= json_encode($hz_care, JSON_UNESCAPED_UNICODE) ?>;</script>
                <script src="../care/js/care-rules.js?v=1"></script>
                <script src="../care/js/care-profiles.js?v=1"></script>
                <script src="../care/js/care-modal.js?v=36"></script>

            </div><!-- /.hz-content -->
        </div><!-- /.hz-main -->
    </div><!-- /.hz-app -->
</body>
<script src="js/consultation.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>