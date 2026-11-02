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
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');

$client = getClientInfo($code);

$service_name = htmlspecialchars($client['service']);
$service = $client['service_id'];
include __DIR__ . '/php/fun-pcmi.php';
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
echo $groupe = $client['age_group'];
echo $service;

if ($service == 7) {
    if ($client['age_group'] === 'White') {
        redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date&groupe=$groupe", $currentFile);
    } elseif ($client['age_group'] === 'Yellow') {
        redirectIfNotSame("../pcmi/pcmi-yellow.php?service=7&client_id=$code&date=$date", $currentFile);
    } elseif ($client['age_group'] === 'Red') {
        redirectIfNotSame("../pcmi/pcmi-red.php?service=7&client_id=$code&date=$date", $currentFile);
    }
} else {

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
}

?>

<?php
function yellow_input_box($date, $code, $pcmid)
{

    if (isset($code)) {
        global $link;
        echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
        $retval_select = mysqli_query($link, $select);
        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                echo 'value="' . $rowselect['value'] . '"';
            }
        }
        echo '/>';
    }
}

function yellow_check_box($date, $code, $checked, $disabled)
{

    if (isset($code)) {
        global $link;
        echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
        $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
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
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../care/css/hearts.css?v=122"> <!-- v120 2026-10-11: adds the .hz-acctmodal-* My Account popup classes -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/pcmi.js"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="../transfert/js/referral.js"></script>
    <link rel="stylesheet" href="../css/consultation.css">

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
                                echo '<div class="hz-patient-alert"><strong>Transfer information:</strong> ';
                                echo 'From: ' . htmlspecialchars($transfer_row['from_service'] ?? 'Unknown');
                                echo ' &rarr; To: ' . htmlspecialchars($service_name);
                                echo ' &middot; Reason: ' . htmlspecialchars($transfer_row['transfer_reason']) . '</div>';
                            }
                        } catch (Exception $e) { /* the alert is optional */ }
                    }
                    ?>
                </div>

                <script>
                
                const clientId = <?= json_encode($code) ?>;
                const serviceId = <?= json_encode($service) ?>;
                const date = <?= json_encode($date) ?>;
                </script>

                <div class="row">
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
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
                                                        $("input[name='nac_selection'][id='pcm" +
                                                            response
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
                                    <input type="checkbox" id="chwCheckbox"
                                        onchange="updateChwTransfer(this.checked)" />
                                    <script>
                                        function updateChwTransfer(checked) {
                                            $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
                                                value: checked ? 1 : 0,
                                                client: clientId,
                                                service: serviceId,
                                                date: date
                                            }, function(response) {
                                                console.log("CHW transfer updated:", response);
                                            });
                                        }

                                        function fetchChwTransfer() {
                                            $.get(base_url + `../APIs/pcm/updateChwTransfer.php`, {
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
                        <!-- the address is page context, not a complaint -->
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
                            <?php if ($client['service_id'] == $_GET['service']) echo $service_name; else echo '<small>Should be in</small> ' . $service_name; ?>
                        </span>
                        <button type="button" class="hz-btn hz-btn-primary" onclick="hzOpenCare()"><i class="fas fa-stethoscope"></i> Open care</button>
                                <button class="hz-btn" onclick="openPopup()">Patient
                                    History (RHIE)</button>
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
                                <div class="nav-link mb-1"><?php was_here(); ?></div>
                                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                    aria-selected="true">Autre</button>
                                <button class="nav-link mb-1" id="GroupName1Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName1Div" type="button" role="tab"
                                    aria-controls="GroupName1Div" aria-selected="false">Rechercher une maladie
                                    grave,d'une petit poids</button>
                                <button class="nav-link mb-1" id="GroupName2Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName2Div" type="button" role="tab"
                                    aria-controls="GroupName2Div" aria-selected="false">VIH/SIDA,Diffucltès
                                    d'alimentation</button>
                                <button class="nav-link mb-1" id="GroupName3Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName3Div" type="button" role="tab"
                                    aria-controls="GroupName3Div" aria-selected="false">Evaluer l'allaitement</button>
                                <button class="nav-link mb-1" id="GroupName4Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName4Div" type="button" role="tab"
                                    aria-controls="GroupName4Div" aria-selected="false">Etat vaccinal à jour,Autres
                                    problèmes</button>
                                <button class="nav-link mb-1" id="GroupName5Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName5Div" type="button" role="tab"
                                    aria-controls="GroupName5Div" aria-selected="false">Conseilller la mère,Quand
                                    revenir Immédiatement</button>
                                <!-- <div class="nav-link mb-1">dddddddddddddd</div> -->
                                <button class="nav-link mb-1" id="GroupName6Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName6Div" type="button" role="tab"
                                    aria-controls="GroupName6Div" aria-selected="false">
                                    Réfère à,Rendez-vous de suivi,resultats
                                </button>
                                <!-- <div class="nav-link mb-1">dddddddddddddd</div> -->
                                <button hidden class="nav-link mb-1" id="GroupName7Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#GroupName7Div" type="button" role="tab"
                                    aria-controls="GroupName7Div" aria-selected="false">Historique</button>
                            </div>
                            <div class="tab-content ml-5" id="v-pills-tabContent">
                                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                    aria-labelledby="v-pills-home-tab">
                                    <?php
                                    require_once __DIR__ . '/../app/views/manage_consult.php';
                                    ?>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName1Div" role="tabpanel"
                                    aria-labelledby="GroupName1Div-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">Rechercher une maladie grave</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm310" name="pcmi310"
                                                                value="310"
                                                                onchange="toggleMaladieGraveCheckbox(310, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm310"> Convulsion</label><br>
                                                            <input type="checkbox" id="pcm311" name="pcmi311"
                                                                value="311"
                                                                onchange="toggleMaladieGraveCheckbox(311, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm311"> Incapable de s'alimenter</label><br>
                                                            <input type="checkbox" id="pcm312" name="pcmi312"
                                                                value="312"
                                                                onchange="toggleMaladieGraveCheckbox(312, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm312"> Respiration rapide (≥ 60
                                                                resp/min)</label><br>
                                                            <input type="checkbox" id="pcm313" name="pcmi313"
                                                                value="313"
                                                                onchange="toggleMaladieGraveCheckbox(313, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm313"> Tirage sous-costal grave</label><br>
                                                            <input type="checkbox" id="pcm314" name="pcmi314"
                                                                value="314"
                                                                onchange="toggleMaladieGraveCheckbox(314, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm314"> Geignement expiratoire</label><br>
                                                            <input type="checkbox" id="pcm315" name="pcmi315"
                                                                value="315"
                                                                onchange="toggleMaladieGraveCheckbox(315, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm315"> Movement si stimulation </label><br>
                                                            <input type="checkbox" id="pcm316" name="pcmi316"
                                                                value="316"
                                                                onchange="toggleMaladieGraveCheckbox(316, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm316"> Pas de mouvement même à la stimulation
                                                            </label><br>
                                                            <input type="checkbox" id="pcm317" name="pcmi317"
                                                                value="317"
                                                                onchange="toggleMaladieGraveCheckbox(317, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm317"> Température ≥ 37,5 °C</label><br>
                                                            <input type="checkbox" id="pcm318" name="pcmi318"
                                                                value="318"
                                                                onchange="toggleMaladieGraveCheckbox(318, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm318"> Température < 35,5 °C</label><br>
                                                                    <input type="checkbox" id="pcm319" name="pcmi319"
                                                                        value="319"
                                                                        onchange="toggleMaladieGraveCheckbox(319, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                    <label for="pcm319"> Rougeur omblical s'étendants à
                                                                        la peau</label><br>
                                                                    <input type="checkbox" id="pcm320" name="pcmi320"
                                                                        value="320"
                                                                        onchange="toggleMaladieGraveCheckbox(320, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                    <label for="pcm320"> pustules cutanées</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm321" name="pcmi321"
                                                                value="321"
                                                                onchange="toggleMaladieGraveCheckbox(321, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm321"> Infection bactérienne grave ou maladie
                                                                grave</label><br>
                                                            <input type="checkbox" id="pcm322" name="pcmi322"
                                                                value="322"
                                                                onchange="toggleMaladieGraveCheckbox(322, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm322"> Infection bactérienne
                                                                locale</label><br>
                                                            <input type="checkbox" id="pcm323" name="pcmi323"
                                                                value="323"
                                                                onchange="toggleMaladieGraveCheckbox(323, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm323"> Hypothermie modérée</label><br>
                                                            <input type="checkbox" id="pcm324" name="pcmi324"
                                                                value="324"
                                                                onchange="toggleMaladieGraveCheckbox(324, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm324"> Infection bactérienne peu probable et
                                                                pas d'hypothérmie</label><br>
                                                            <br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Maladie Grave checkboxes via API.
                                                function toggleMaladieGraveCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateMaladieGrave.php",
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
                                                            console.log("Maladie grave checkbox (" +
                                                                indicatorId + ") update: " + response
                                                                .message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Maladie grave checkbox: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateMaladieGrave.php",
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
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Maladie grave selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">Recherche d'une petit poids</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm325" name="pcmi325"
                                                                value="325"
                                                                onchange="togglePetitPoidsCheckbox(325, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm325"> Poids actuel: < 1500g</label><br>
                                                                    <input type="checkbox" id="pcm326" name="pcmi326"
                                                                        value="326"
                                                                        onchange="togglePetitPoidsCheckbox(326, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                    <label for="pcm326"> entre 1500g et
                                                                        2500g</label><br>
                                                                    <input type="checkbox" id="pcm327" name="pcmi327"
                                                                        value="327"
                                                                        onchange="togglePetitPoidsCheckbox(327, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                                    <label for="pcm327"> ≥ 2500g</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm328" name="pcmi328"
                                                                value="328"
                                                                onchange="togglePetitPoidsCheckbox(328, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm328"> Trés Petit Poids</label><br>
                                                            <input type="checkbox" id="pcm329" name="pcmi329"
                                                                value="329"
                                                                onchange="togglePetitPoidsCheckbox(329, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm329"> Petit Poids</label><br>
                                                            <input type="checkbox" id="pcm330" name="pcmi330"
                                                                value="330"
                                                                onchange="togglePetitPoidsCheckbox(330, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm330"> Pas de Petit Poids</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update "Recherche d'une petit poids" checkboxes via API.
                                                function togglePetitPoidsCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updatePetitPoids.php",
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
                                                            console.log("Petit Poids indicator " + indicatorId +
                                                                " update: " + response.message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Petit Poids indicator " +
                                                                indicatorId + ": " + errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updatePetitPoids.php",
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
                                                                    $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Petit Poids selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName2Div" role="tabpanel"
                                    aria-labelledby="GroupName2Div-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">VIH/SIDA</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm343" name="pcmi343"
                                                                value="343"
                                                                onchange="toggleVIHSidaCheckbox(343, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm343"> Mère et/ou Père séropositif</label><br>
                                                            <input type="checkbox" id="pcm344" name="pcmi344"
                                                                value="344"
                                                                onchange="toggleVIHSidaCheckbox(344, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm344"> Sérologie des 2 parents
                                                                inconue</label><br>
                                                            <input type="checkbox" id="pcm345" name="pcmi345"
                                                                value="345"
                                                                onchange="toggleVIHSidaCheckbox(345, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm345">Un parent séronégatif, l'autre
                                                                Inconnu</label><br>
                                                            <input type="checkbox" id="pcm346" name="pcmi346"
                                                                value="346"
                                                                onchange="toggleVIHSidaCheckbox(346, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm346">Sérologie des 2 parents
                                                                négative</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm347" name="pcmi347"
                                                                value="347"
                                                                onchange="toggleVIHSidaCheckbox(347, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm347"> Transmission VIH Possible </label><br>
                                                            <input type="checkbox" id="pcm348" name="pcmi348"
                                                                value="348"
                                                                onchange="toggleVIHSidaCheckbox(348, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm348"> Transmisssion VIH Probable</label><br>
                                                            <input type="checkbox" id="pcm349" name="pcmi349"
                                                                value="349"
                                                                onchange="toggleVIHSidaCheckbox(349, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm349"> Transmission VIH Peu
                                                                Probable</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update VIH/SIDA checkboxes via API.
                                                function toggleVIHSidaCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateVIH_SIDA.php",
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
                                                            console.log("VIH/SIDA indicator " + indicatorId +
                                                                " update: " + response.message);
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
                                                            "APIs/pcm/yellow/updateVIH_SIDA.php",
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
                                                                    $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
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
                                        </div>
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">Diffucltès d'alimentation </summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm350" name="pcmi350"
                                                                value="350"
                                                                onchange="toggleAlimentationCheckbox(350, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm350"> Incapable de se nourrir </label><br>
                                                            <input type="checkbox" id="pcm351" name="pcmi351"
                                                                value="351"
                                                                onchange="toggleAlimentationCheckbox(351, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm351"> Incapable de têter</label><br>
                                                            <input type="checkbox" id="pcm352" name="pcmi352"
                                                                value="352"
                                                                onchange="toggleAlimentationCheckbox(352, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm352">Mauvaise prise de sein</label><br>
                                                            <input type="checkbox" id="pcm353" name="pcmi353"
                                                                value="353"
                                                                onchange="toggleAlimentationCheckbox(353, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm353">Pas de succion </label><br>
                                                            <input type="checkbox" id="pcm354" name="pcmi354"
                                                                value="354"
                                                                onchange="toggleAlimentationCheckbox(354, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm354">Succion non efficace</label><br>
                                                            <input type="checkbox" id="pcm355" name="pcmi355"
                                                                value="355"
                                                                onchange="toggleAlimentationCheckbox(355, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm355"> Reçoit d'autres aliments ou liquides
                                                                Observer dans la bouche</label><br>
                                                            <input type="checkbox" id="pcm356" name="pcmi356"
                                                                value="356"
                                                                onchange="toggleAlimentationCheckbox(356, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm356"> Muguet</label><br>
                                                            <input type="checkbox" id="pcm357" name="pcmi357"
                                                                value="357"
                                                                onchange="toggleAlimentationCheckbox(357, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm357">Malformation au niveau dela bouche (bec
                                                                de lièvre,...)</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm358" name="pcmi358"
                                                                value="358"
                                                                onchange="toggleAlimentationCheckbox(358, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm358"> Maladie ou infection bactérienne grave
                                                            </label><br>
                                                            <input type="checkbox" id="pcm359" name="pcmi359"
                                                                value="359"
                                                                onchange="toggleAlimentationCheckbox(359, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm359"> Problème d'alimentation </label><br>
                                                            <input type="checkbox" id="pcm360" name="pcmi360"
                                                                value="360"
                                                                onchange="toggleAlimentationCheckbox(360, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm360"> Pas de problème d'alimentation
                                                            </label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update "Difficultés d'alimentation" checkboxes via API.
                                                function toggleAlimentationCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateAlimentation.php",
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
                                                            console.log("Alimentation indicator " +
                                                                indicatorId + " update: " + response.message
                                                            );
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Alimentation indicator " +
                                                                indicatorId + ": " + errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateAlimentation.php",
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
                                                                    $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Alimentation selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName3Div" role="tabpanel"
                                    aria-labelledby="GroupName3Div-tab">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <details open>
                                                <summary class="fw-bold">Evaluer l'allaitement</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" colspan="2">
                                                            <input type="checkbox" id="pcm361" name="pcmi361"
                                                                value="361"
                                                                onchange="toggleAllaitementCheckbox(361, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm361"> Le menton touche le sein</label><br>
                                                            <input type="checkbox" id="pcm362" name="pcmi362"
                                                                value="362"
                                                                onchange="toggleAllaitementCheckbox(362, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm362"> La bouche grandement ouverte
                                                            </label><br>
                                                            <input type="checkbox" id="pcm363" name="pcmi363"
                                                                value="363"
                                                                onchange="toggleAllaitementCheckbox(363, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm363"> lèvre inférieur éversée vers
                                                                l'exterieur</label><br>
                                                            <input type="checkbox" id="pcm364" name="pcmi364"
                                                                value="364"
                                                                onchange="toggleAllaitementCheckbox(364, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm364"> L'aréole plus visible au dessus qu'au
                                                                dessous</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td>
                                                            <div style="display: flex;">
                                                                <label for="Signes2"> Prise de sein </label><br>
                                                                <input type="checkbox" id="pcm365" name="pcmi365"
                                                                    value="365"
                                                                    onchange="toggleAllaitementCheckbox(365, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <div style="display: flex;">
                                                                <label for="pcm365" style="float:left;margin-left:5px;">
                                                                    Bonne </label>
                                                                <input type="checkbox" id="pcm366" name="pcmi366"
                                                                    value="366"
                                                                    onchange="toggleAllaitementCheckbox(366, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <div style="display: flex;">
                                                                <label for="pcm366" style="float:left;margin-left:5px;">
                                                                    Mauvaise </label>
                                                                <input type="checkbox" id="pcm367" name="pcmi367"
                                                                    value="367"
                                                                    onchange="toggleAllaitementCheckbox(367, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <label for="pcm367" style="float:left;margin-left:5px;"> Pas
                                                                du tout</label> <br> <br>
                                                            <div style="display: flex;">
                                                                <label for="Signes2">Succion </label><br>
                                                                <input type="checkbox" id="pcm368" name="pcmi368"
                                                                    value="368"
                                                                    onchange="toggleAllaitementCheckbox(368, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <div style="display: flex;">
                                                                <label for="pcm368" style="float:left;margin-left:5px;">
                                                                    Efficace </label>
                                                                <input type="checkbox" id="pcm369" name="pcmi369"
                                                                    value="369"
                                                                    onchange="toggleAllaitementCheckbox(369, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <div style="display: flex;">
                                                                <label for="pcm369" style="float:left;margin-left:5px;">
                                                                    Non-Efficace </label>
                                                                <input type="checkbox" id="pcm370" name="pcmi370"
                                                                    value="370"
                                                                    onchange="toggleAllaitementCheckbox(370, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            </div>
                                                            <label for="pcm370" style="float:left;margin-left:5px;"> Pas
                                                                du tout</label> <br> <br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Allaitement checkboxes via API.
                                                function toggleAllaitementCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateAllaitement.php",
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
                                                            console.log("Allaitement indicator " + indicatorId +
                                                                " update: " + response.message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Allaitement indicator " +
                                                                indicatorId + ": " + errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateAllaitement.php",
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
                                                                    $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Allaitement selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName4Div" role="tabpanel"
                                    aria-labelledby="GroupName4Div-tab">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <details open>
                                                <summary class="fw-bold">Etat vaccinal à jour </summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" colspan="2">
                                                            <input type="checkbox" id="pcm371" name="pcmi371"
                                                                value="371"
                                                                onchange="toggleEtatVaccinalCheckbox(371, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm371"> BCG</label><br>
                                                            <input type="checkbox" id="pcm372" name="pcmi372"
                                                                value="372"
                                                                onchange="toggleEtatVaccinalCheckbox(372, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm372"> Polio 0 </label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm373" name="pcmi373"
                                                                value="373"
                                                                onchange="toggleEtatVaccinalCheckbox(373, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm373"> Vaccination pas à jour</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Etat Vaccinal checkboxes via API.
                                                function toggleEtatVaccinalCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateEtatVaccinal.php",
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
                                                            console.log("Etat Vaccinal indicator " +
                                                                indicatorId + " update: " + response.message
                                                            );
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Etat Vaccinal indicator " +
                                                                indicatorId + ": " + errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateEtatVaccinal.php",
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
                                                                    $("input[type='checkbox'][id='pcm" +
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Etat Vaccinal selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName5Div" role="tabpanel"
                                    aria-labelledby="GroupName5Div-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">Conseils à la mère ou tuteur</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm375" name="pcmi375"
                                                                value="375"
                                                                onchange="toggleConseilsCheckbox(375, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm375"> Allaitement</label><br>
                                                            <input type="checkbox" id="pcm376" name="pcmi376"
                                                                value="376"
                                                                onchange="toggleConseilsCheckbox(376, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm376"> Garde le nouveau-é à</label><br>
                                                            <input type="checkbox" id="pcm377" name="pcmi377"
                                                                value="377"
                                                                onchange="toggleConseilsCheckbox(377, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm377"> Espacement des naissances </label><br>
                                                            <input type="checkbox" id="pcm378" name="pcmi378"
                                                                value="378"
                                                                onchange="toggleConseilsCheckbox(378, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm378"> Soins du nouveau-né à
                                                                domicile</label><br>
                                                            <input type="checkbox" id="pcm379" name="pcmi379"
                                                                value="379"
                                                                onchange="toggleConseilsCheckbox(379, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm379"> Quand revenir</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Conseils à la mère ou tuteur checkboxes via API.
                                                function toggleConseilsCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateConseils.php",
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
                                                            console.log("Conseils checkbox (" + indicatorId +
                                                                ") update: " + response.message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Conseils checkbox: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateConseils.php",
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
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Conseils selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                        <div class="col-md-6">
                                            <details open>
                                                <summary class="fw-bold">Quand revenir immédiatement</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm380" name="pcmi380"
                                                                value="380"
                                                                onchange="toggleQuandRevenirCheckbox(380, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm380"> S'alimente difficilement </label><br>
                                                            <input type="checkbox" id="pcm381" name="pcmi381"
                                                                value="381"
                                                                onchange="toggleQuandRevenirCheckbox(381, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm381"> Devient plus malade</label><br>
                                                            <input type="checkbox" id="pcm382" name="pcmi382"
                                                                value="382"
                                                                onchange="toggleQuandRevenirCheckbox(382, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm382"> Dèveloppe de la fièvre</label><br>
                                                            <input type="checkbox" id="pcm383" name="pcmi383"
                                                                value="383"
                                                                onchange="toggleQuandRevenirCheckbox(383, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm383"> Respire rapidement</label><br>
                                                            <input type="checkbox" id="pcm384" name="pcmi384"
                                                                value="384"
                                                                onchange="toggleQuandRevenirCheckbox(384, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm384"> Respire Léthargique</label><br>
                                                            <input type="checkbox" id="pcm385" name="pcmi385"
                                                                value="385"
                                                                onchange="toggleQuandRevenirCheckbox(385, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm385"> Respiration difficile</label><br>
                                                            <input type="checkbox" id="pcm386" name="pcmi386"
                                                                value="386"
                                                                onchange="toggleQuandRevenirCheckbox(386, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm386"> L'abdomen semble froid</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Quand Revenir checkbox via API.
                                                function toggleQuandRevenirCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateQuandRevenir.php",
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
                                                            console.log("Quand revenir checkbox (" +
                                                                indicatorId + ") update: " + response
                                                                .message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Quand revenir checkbox: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateQuandRevenir.php",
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
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Quand revenir selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade questions" id="GroupName6Div" role="tabpanel"
                                    aria-labelledby="GroupName6Div-tab">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <details open>
                                                <summary class="fw-bold">Référé à</summary>
                                                
                                                <div class="hz-imci-empty" style="padding:14px"><b>Recorded in the Referral step.</b><br>The receiving facility is captured there.</div>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details open>
                                                <summary class="fw-bold">Rendez-vous de suivi (date)</summary>
                                                <div class="hz-imci-empty" style="padding:14px"><b>Recorded in the Referral step.</b><br>The follow-up appointment is captured there.</div>
                                            </details>
                                        </div>
                                        <div class="col-md-4">
                                            <details open>
                                                <summary class="fw-bold">Fait le (date) &middot; r&eacute;sultats</summary>
                                                <div class="form-check" style="padding:8px 14px 0 34px">
                                                    
                                                    <input type="checkbox" class="form-check-input" id="pcm389" name="pcmi389" value="389"
                                                        onchange="toggleFaitLeCheckbox(389, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                                    <label class="form-check-label" for="pcm389">Fait le (date)</label>
                                                </div>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm390" name="pcmi390"
                                                                value="390"
                                                                onchange="toggleFaitLeCheckbox(390, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm390"> Amélioré</label><br>
                                                            <input type="checkbox" id="pcm391" name="pcmi391"
                                                                value="391"
                                                                onchange="toggleFaitLeCheckbox(391, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm391"> Détélioré</label><br>
                                                            <input type="checkbox" id="pcm392" name="pcmi392"
                                                                value="392"
                                                                onchange="toggleFaitLeCheckbox(392, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm392"> Stationaire </label><br>
                                                            <input type="checkbox" id="pcm393" name="pcmi393"
                                                                value="393"
                                                                onchange="toggleFaitLeCheckbox(393, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm393"> Non documenté</label><br>
                                                            <input type="checkbox" id="pcm394" name="pcmi394"
                                                                value="394"
                                                                onchange="toggleFaitLeCheckbox(394, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                                            <label for="pcm394"> Décédé</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                    </tr>
                                                </table>
                                            </details>
                                            <script>
                                                // Function to update Fait le (date) checkboxes via API.
                                                function toggleFaitLeCheckbox(indicatorId, date, client, service,
                                                    isChecked) {
                                                    $.ajax({
                                                        url: base_url + "../APIs/pcm/yellow/updateFaitLeDate.php",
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
                                                            console.log("Fait le checkbox (" + indicatorId +
                                                                ") update: " + response.message);
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.error("Error updating Fait le checkbox: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                }

                                                $(document).ready(function() {
                                                    $.ajax({
                                                        url: base_url +
                                                            "APIs/pcm/yellow/updateFaitLeDate.php",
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
                                                                            indicatorId + "']")
                                                                        .prop("checked", true);
                                                                });
                                                            }
                                                        },
                                                        error: function(jXHR, textStatus, errorThrown) {
                                                            console.log(
                                                                "Error retrieving Fait le selections: " +
                                                                errorThrown);
                                                        }
                                                    });
                                                });
                                            </script>
                                        </div>
                                    </div>
                                </div>
                                <div hidden class="tab-pane fade" id="GroupName7Div" role="tabpanel"
                                    aria-labelledby="GroupName7Div-tab">
                                    Historique
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hz-invoice">
                    <div class="border border-danger mt-1 shadow rounded">
                        <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                    </div>
                </div>

                <!-- ===== Outcome ===== -->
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
                    'band'        => 'yellow',
                    'ageDays'     => isset($diff) ? (int) $diff->days : null,
                    'autoOpen'    => !empty($code),
                    'imciFirst'   => 'GroupName1Div',
                    'imciSections' => [
                        'GroupName1Div-tab' => ['Serious illness, low weight', "Rechercher une maladie grave \u{b7} Petit poids de naissance"],
                        'GroupName2Div-tab' => ['HIV, feeding difficulties', "VIH/SIDA \u{b7} Difficult\u{e9}s d'alimentation"],
                        'GroupName3Div-tab' => ['Breastfeeding', "\u{c9}valuer l'allaitement"],
                        'GroupName4Div-tab' => ['Vaccines, other problems', "Etat vaccinal \u{e0} jour \u{b7} Autres probl\u{e8}mes"],
                        'GroupName5Div-tab' => ['Counselling', "Conseiller la m\u{e8}re \u{b7} Quand revenir imm\u{e9}diatement"],
                        'GroupName6Div-tab' => ['Referral & follow-up', "R\u{e9}f\u{e9}r\u{e9} \u{e0} \u{b7} Rendez-vous de suivi \u{b7} R\u{e9}sultats"],
                        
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