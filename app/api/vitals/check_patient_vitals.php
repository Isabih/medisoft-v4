<?php

// app/api/vitals/check_patient_vitals.php
//
// Used by the OPD "Search Patients" popup's Go button (opd/js/navbar.js):
// before opening a patient's OPD record for a given date, confirm they
// actually have a completed triage/vitals record for that date. Reuses
// TriageStatusModel::hasCompletedVitals() rather than re-deriving the
// required-vitals check, so this can't drift out of sync with the
// Triage Consultation list's own Pending/Completed logic.
//
// Usage: check_patient_vitals.php?client_id=123&date=YYYY-MM-DD

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/TriageStatusModel.php';

$clientId = (int) ($_GET['client_id'] ?? 0);
$date = trim($_GET['date'] ?? '');

if ($clientId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => 'Missing or invalid client_id/date',
    ]);
    exit;
}

try {
    $db = (new Database())->connect();
    $model = new TriageStatusModel($db);

    echo json_encode([
        'ok' => true,
        'hasVitals' => $model->hasCompletedVitals($clientId, $date),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
    ]);
}
