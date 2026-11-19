<!DOCTYPE html>
<html lang="en">
<?php
session_start();

if (!$_SESSION['valid_user']) {
    header("Location: login.php");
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
if ($client['age_group'] == 'White' && $client['service_id'] == 2) {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Yellow' && $client['service_id'] == 2) {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
    exit;
} elseif ($client['age_group'] == 'Red' && $client['service_id'] == 2) {
    $service = $client['service_id'];
    header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
    exit;
}
$service_name = htmlspecialchars($client['service']);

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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css">
    <link rel="stylesheet" href="css/accordion.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="js/opd.js"></script>
    <link rel="stylesheet" href="../css/consultation.css">

    <script src="../transfert/js/referral.js"></script>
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
<?php include __DIR__ . '/php/fun-consult.php'; ?>

<body>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex">
                <?php
                require_once __DIR__ . '/sections/navbar.php';
                ?>

            </div>
            <div class="card-body" style="background-color: #EFEFEF;">
                <div class="row">
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                            <!-- <div class="bg-white m-2 d-flex"> -->
                            <?php
                            require_once __DIR__ . '/sections/patient.php';
                            $date_opd = $date;
                            $period = date('F-Y', strtotime($date));
                            echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )';
                            // Display transfer info if service is 18
                            if (!empty($code)) {
                                $db = new Database();
                                $pdo = $db->connect();
                                if ($pdo) {
                                    $transfer_query = "SELECT it.transfer_reason, s.service as from_service 
												FROM internal_transfers it 
												LEFT JOIN services s ON it.from_service_id = s.id 
												WHERE it.client_id = ? AND it.transfer_date = ? AND it.to_service_id = ?
												ORDER BY it.created_at DESC, it.id DESC LIMIT 1";   // this visit's transfer to this service (2 Nov 2026)
                                    $stmt = $pdo->prepare($transfer_query);
                                    $stmt->execute([$code, $date, (int) $service]);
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
                            <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                                <?php include 'zone.php';
                                if (!empty($client)) {
                                    include __DIR__ . '/./plaintes.php';
                                } else echo "";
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
                                <?php // include 'input_vitals.php'; 
                                ?>
                                <div class="col-md-2 py-2 pl-4">
                                    Transferée par CHW:
                                    Oui
                                    <?= check_box($link, 1, '', $code, $date, $service); ?>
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
                                            <label for="transferReason" class="form-label">Service to Transfer
                                                To:</label>
                                            <select name="to_service" id="toServiceSelect" class="form-control"
                                                required>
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
                                                placeholder="Enter reason for internal orientation..."
                                                required></textarea>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary"
                                        onclick="submitTransferReason()">Submit Transfer</button>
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
                                <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient
                                    History (RHIE)</button>
                                <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>"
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
                                <form action="../app/views/complete_token.php" method="post">
                                    <input type="hidden" name="client_id" value="<?= $code ?>">
                                    <input type="hidden" name="date" value="<?= $date ?>">
                                    <input type="hidden" name="service" value="<?= $service ?>">
                                    <button type="submit" name="completed"
                                        class="btn btn-warning position-relative m-2">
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

                                <a href="../new.php?client_id=<?= $code ?>" target="_blank"
                                    class="btn btn-success mb-1">Historique </a>
                            </div>
                            <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent"
                                style="width: 80%;">
                                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                    aria-labelledby="v-pills-home-tab">
                                    <?php
                                    require_once __DIR__ . '/../app/views/manage_consult.php';
                                    ?>
                                </div>
                                <div class="border border-danger mt-5 shadow rounded">
                                    <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
                                </div>
                                <?php
                                    /* Cash / Irembo payment (rules in app/api/pay_visit.php). Read from the URL: the partials above overwrite $code and $service. */
                                    $hzpClient = (int) ($_GET['client_id'] ?? 0);
                                    $hzpDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
                                    $hzpService = (int) ($_GET['service'] ?? 0);
                                    if ($hzpClient > 0 && $hzpService > 0): ?>
                                    <link rel="stylesheet" href="../care/css/pay-panel.css?v=<?= @filemtime(__DIR__ . '/../care/css/pay-panel.css') ?: 1 ?>">
                                    <div id="hzPayPanel" class="hzp" data-client="<?= $hzpClient ?>" data-date="<?= htmlspecialchars($hzpDate) ?>" data-service="<?= $hzpService ?>" data-api="../app/api/"></div>
                                    <script src="../care/js/pay-panel.js?v=<?= @filemtime(__DIR__ . '/../care/js/pay-panel.js') ?: 1 ?>"></script>
                                <?php endif; ?>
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
    var hzXm = document.getElementById('internalOrientationModal'); if (hzXm && hzXm.parentNode !== document.body) document.body.appendChild(hzXm);   // 6 Nov 2026: above the backdrop (see care/js/host-orientation.js)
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
        .done(function(response) {
            if (response.status === 'success') {
                alert('Patient transferred successfully!');
                $('#internalOrientationModal').modal('hide');
                // window.location.href = '../opd/internal-transfer.php?client_id=<?= $code ?>&date=<?= $date ?>';
                location.reload();
            } else {
                alert('Transfer failed: ' + response.message);
            }
        })
        .fail(function() {
            alert('Error processing transfer.');
        });
}
</script>

</html>