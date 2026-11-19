<?php
header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php';

function jsonResponse($status, $msg = '')
{
    echo json_encode(["status" => $status, "msg" => $msg]);
    exit;
}

$action = $_POST['action'] ?? null;

switch ($action) {
    case 'update_second_diag':
        updateSecondDiag($link);
        break;

    default:
        jsonResponse('invalid', 'Unknown or missing action');
        break;
}

function updateSecondDiag($link)
{
    $client_id = $_POST['client_id'] ?? null;
    $diag_id = $_POST['diag_id'] ?? null;
    $date = $_POST['date'] ?? null;



    if (!$client_id || !$diag_id || !$date) {
        jsonResponse('invalid', 'Missing parameters');
    }

    $client_id = mysqli_real_escape_string($link, $client_id);
    $diag_id = mysqli_real_escape_string($link, $diag_id);
    $date = mysqli_real_escape_string($link, $date);

    $sql = "UPDATE diag_client_s SET deleted = 1,deleted_at=now() WHERE client_id = '$client_id' AND id = '$diag_id' AND date = '$date'";

    if (mysqli_query($link, $sql)) {
        jsonResponse('success');
    } else {
        jsonResponse('error', mysqli_error($link));
    }
}
