<?php

ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../app/models/plaintes/PlainteModel.php';

function referralPlainteJson(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['valid_user'])) {
    referralPlainteJson([
        'status' => 'error',
        'message' => 'You must be logged in to record a complaint.',
    ], 401);
}

$model = new PlainteModel((new Database())->connect());
$action = trim((string) ($_REQUEST['action'] ?? ''));

if ($action === 'check') {
    $clientId = (int) ($_GET['client_id'] ?? $_POST['client_id'] ?? 0);
    $date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));

    if ($clientId <= 0 || !$model->isValidVisitDate($date)) {
        referralPlainteJson([
            'status' => 'error',
            'has_plainte' => false,
            'message' => 'Client ID and consultation date are required.',
        ], 400);
    }

    referralPlainteJson([
        'status' => 'success',
        'has_plainte' => $model->hasComplaintVitalSign($clientId, $date),
        'complaints' => $model->getReferralComplaints($clientId, $date),
    ]);
}

if ($action === 'search') {
    $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
    if (strlen($q) < 1) {
        referralPlainteJson([
            'status' => 'success',
            'results' => [],
        ]);
    }

    $rows = $model->searchPlaintesWithId($q);
    $results = [];
    foreach ($rows as $row) {
        $results[] = [
            'id' => (int) $row['id'],
            'plainte' => (string) $row['plainte'],
        ];
    }

    referralPlainteJson([
        'status' => 'success',
        'results' => $results,
    ]);
}

if ($action === 'save') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        referralPlainteJson([
            'status' => 'error',
            'message' => 'Invalid request method.',
        ], 405);
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $date = trim((string) ($_POST['date'] ?? ''));
    $service = (int) ($_POST['service'] ?? 5);
    $plainteId = isset($_POST['plainte_id']) && $_POST['plainte_id'] !== ''
        ? (int) $_POST['plainte_id']
        : 0;
    $newPlainte = trim((string) ($_POST['new_plainte'] ?? ''));
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    $result = $model->recordReferralComplaint(
        $clientId,
        $date,
        $userId,
        $service,
        $plainteId > 0 ? $plainteId : null,
        $newPlainte !== '' ? $newPlainte : null
    );

    if (empty($result['ok'])) {
        referralPlainteJson([
            'status' => 'error',
            'message' => $result['message'] ?? 'Failed to save the complaint. Please try again.',
        ], 400);
    }

    referralPlainteJson([
        'status' => 'success',
        'already_exists' => !empty($result['already_exists']),
        'created_plainte' => !empty($result['created_plainte']),
        'plainte_id' => isset($result['plainte_id']) ? (int) $result['plainte_id'] : null,
        'has_plainte' => $model->hasComplaintVitalSign($clientId, $date),
        'complaints' => $model->getReferralComplaints($clientId, $date),
        'message' => !empty($result['already_exists'])
            ? 'A complaint is already recorded for this visit.'
            : 'Complaint recorded. You can continue with the referral.',
    ]);
}

if ($action === 'delete') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        referralPlainteJson([
            'status' => 'error',
            'message' => 'Invalid request method.',
        ], 405);
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $date = trim((string) ($_POST['date'] ?? ''));
    $vitalSignId = (int) ($_POST['vital_sign_id'] ?? 0);
    $plainteId = (int) ($_POST['plainte_id'] ?? 0);

    $result = $model->deleteReferralComplaint($clientId, $date, $vitalSignId, $plainteId);
    if (empty($result['ok'])) {
        referralPlainteJson([
            'status' => 'error',
            'message' => $result['message'] ?? 'Failed to delete the complaint. Please try again.',
        ], 400);
    }

    $hasPlainte = $model->hasComplaintVitalSign($clientId, $date);
    referralPlainteJson([
        'status' => 'success',
        'has_plainte' => $hasPlainte,
        'complaints' => $model->getReferralComplaints($clientId, $date),
        'message' => 'Complaint removed.',
    ]);
}

referralPlainteJson([
    'status' => 'error',
    'message' => 'Invalid action.',
], 400);
