<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../controllers/hmis/OutpatientController.php';

$month = $_GET['month'] ?? null;

/**
 * Expect month as "YYYY-MM". If invalid, ignore it (treat as all months).
 */
if (is_string($month)) {
    $month = trim($month);
    if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = null;
    }
} else {
    $month = null;
}

$ctrl = new OutpatientController();
echo json_encode(['status' => 'success'] + $ctrl->get($month));
