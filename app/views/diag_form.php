<!-- load_diagnostics.php -->
<?php
require '../../link.php'; // include DB if necessary
// require '../api/get_client_by_any.php'; // include necessary functions
session_start(); // for $_SESSION['user_id']

$code = $_GET['code'] ?? '';
$date = $_GET['date'] ?? '';
$service = $_GET['service'] ?? 0;
$link = $link ?? null; // if you're using $link from a global scope

ob_start();
?>
<form id="orderDiagForm">
    <?php
    if (
        in_array($service, [1, 2, 3, 4, 5, 6, 8, 9, 11, 13, 14, 15, 19]) &&
        getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)
    ):
        displayDiagnosticForm($code, $date);
    elseif ($service == 7 && getClientPlaint($link, $code, 'evaluations', 'pcmid', [215, 211, 212], $date)):
        displayDiagnosticForm($code, $date);
    elseif ($service == 10 && getClientPlaint($link, $code, 'ncds', 'vitael_id', [18], $date)):
        displayDiagnosticForm($code, $date);
    else:
        echo '<div class="alert alert-danger">'.$date.' You cannot add diagnostics to this patient. Please check the patient\'s complaints.</div>';
    endif;
    ?>
</form>
<?php
echo ob_get_clean();

function displayDiagnosticForm($code, $date)
{
?>
    <div class="d-flex">
        <input class="col-5 form-control border border-success" type="text" id="searchDiag"
            placeholder="Search diagnostic..." autocomplete="off" onkeyup="fetchDiag(this.value)">
        <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
    </div>
    <div id="searchResultsDiag" class="suggestions-box"></div>
    <input type="hidden" name="client_id" value="<?= $code ?>">
    <input type="hidden" name="diag_id" id="diagid" readonly>
    <input type="hidden" name="diag_id_sec" value="0" readonly>
    <input type="hidden" name="date" value="<?= $date ?>">
    <input type="hidden" name="ref" value="none" readonly>
    <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
    <input type="hidden" name="online" value="0" readonly>
    <input type="hidden" name="rhie_status" value="0" readonly>
<?php
}
?>
