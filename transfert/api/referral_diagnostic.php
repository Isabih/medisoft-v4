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
require_once __DIR__ . '/../models/ReferralDiagnosticModel.php';

function referralDiagnosticJson(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['valid_user'])) {
    referralDiagnosticJson([
        'status' => 'error',
        'message' => 'You must be logged in to record a diagnostic.',
    ], 401);
}

$pdo = (new Database())->connect();
$plainteModel = new PlainteModel($pdo);
$model = new ReferralDiagnosticModel($pdo);
$action = trim((string) ($_REQUEST['action'] ?? ''));

if ($action === 'check') {
    $clientId = (int) ($_GET['client_id'] ?? $_POST['client_id'] ?? 0);
    $date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));

    if ($clientId <= 0 || !$model->isValidVisitDate($date)) {
        referralDiagnosticJson([
            'status' => 'error',
            'has_plainte' => false,
            'has_diagnostic' => false,
            'message' => 'Client ID and consultation date are required.',
        ], 400);
    }

    $hasPlainte = $plainteModel->hasComplaintVitalSign($clientId, $date);
    $hasDiagnostic = $hasPlainte ? $model->hasActiveDiagnostic($clientId, $date) : false;

    referralDiagnosticJson([
        'status' => 'success',
        'has_plainte' => $hasPlainte,
        'has_diagnostic' => $hasDiagnostic,
        'complaints' => $plainteModel->getReferralComplaints($clientId, $date),
        'diagnostics' => $hasPlainte ? $model->getActiveDiagnostics($clientId, $date) : [],
    ]);
}

if ($action === 'search') {
    $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
    if (strlen($q) < 1) {
        referralDiagnosticJson([
            'status' => 'success',
            'results' => [],
        ]);
    }

    $rows = $model->searchDiagnostics($q);
    $results = [];
    foreach ($rows as $row) {
        $english = trim((string) ($row['english'] ?? ''));
        $french = trim((string) ($row['french'] ?? ''));
        $code = trim((string) ($row['code'] ?? ''));
        $label = $english . ' / ' . $french;
        if ($code !== '') {
            $label = $code . ' — ' . $label;
        }

        $results[] = [
            'id' => (int) $row['id'],
            'code' => $code,
            'english' => $english,
            'french' => $french,
            'label' => $label,
        ];
    }

    referralDiagnosticJson([
        'status' => 'success',
        'results' => $results,
    ]);
}

if ($action === 'save') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        referralDiagnosticJson([
            'status' => 'error',
            'message' => 'Invalid request method.',
        ], 405);
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $date = trim((string) ($_POST['date'] ?? ''));
    $service = (int) ($_POST['service'] ?? 0);
    $diagId = (int) ($_POST['diag_id'] ?? 0);
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if (!$plainteModel->hasComplaintVitalSign($clientId, $date)) {
        referralDiagnosticJson([
            'status' => 'error',
            'has_diagnostic' => false,
            'message' => 'Complaint is required before referral.',
        ], 400);
    }

    $result = $model->recordReferralDiagnostic(
        $clientId,
        $date,
        $diagId,
        $userId,
        $service
    );

    if (empty($result['ok'])) {
        referralDiagnosticJson([
            'status' => 'error',
            'has_diagnostic' => false,
            'message' => $result['message'] ?? 'Failed to save the diagnostic. Please try again.',
        ], 400);
    }

    $hasDiagnostic = $model->hasActiveDiagnostic($clientId, $date);
    if (!$hasDiagnostic) {
        referralDiagnosticJson([
            'status' => 'error',
            'has_diagnostic' => false,
            'message' => 'Failed to save the diagnostic. Please try again.',
        ], 400);
    }

    referralDiagnosticJson([
        'status' => 'success',
        'already_exists' => !empty($result['already_exists']),
        'diag_id' => isset($result['diag_id']) ? (int) $result['diag_id'] : $diagId,
        'diag_client_id' => isset($result['diag_client_id']) ? (int) $result['diag_client_id'] : null,
        'has_diagnostic' => true,
        'diagnostics' => $model->getActiveDiagnostics($clientId, $date),
        'message' => !empty($result['already_exists'])
            ? 'This diagnostic is already recorded for this visit.'
            : 'Diagnostic recorded. You can continue with the referral.',
    ]);
}

if ($action === 'delete') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        referralDiagnosticJson([
            'status' => 'error',
            'message' => 'Invalid request method.',
        ], 405);
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $date = trim((string) ($_POST['date'] ?? ''));
    $diagClientId = (int) ($_POST['diag_client_id'] ?? 0);

    if (!$plainteModel->hasComplaintVitalSign($clientId, $date)) {
        referralDiagnosticJson([
            'status' => 'error',
            'has_diagnostic' => false,
            'message' => 'Complaint is required before referral.',
        ], 400);
    }

    $result = $model->softDeleteReferralDiagnostic($clientId, $date, $diagClientId);
    if (empty($result['ok'])) {
        referralDiagnosticJson([
            'status' => 'error',
            'message' => $result['message'] ?? 'Failed to delete the diagnostic. Please try again.',
        ], 400);
    }

    $hasDiagnostic = $model->hasActiveDiagnostic($clientId, $date);
    referralDiagnosticJson([
        'status' => 'success',
        'has_plainte' => true,
        'has_diagnostic' => $hasDiagnostic,
        'diagnostics' => $model->getActiveDiagnostics($clientId, $date),
        'message' => 'Diagnostic removed.',
    ]);
}

referralDiagnosticJson([
    'status' => 'error',
    'message' => 'Invalid action.',
], 400);
