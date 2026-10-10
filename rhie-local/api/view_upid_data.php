<?php
header('Content-Type: application/json');

require __DIR__ . '/../../link2.php';
require __DIR__ . '/../models/GetPatientModel.php';
require __DIR__ . '/../config/upid_filter.php';

if (!isset($_GET['upid']) || trim($_GET['upid']) === '') {
    echo json_encode(['success' => false, 'message' => 'UPID is required.']);
    exit;
}

$upid = rhieSanitizeUpid($_GET['upid']) ?? '';

try {
    $db = (new Database())->connect();
    $model = new GetPatientModel($db);
    $data = $model->getPatientRowByUpid($upid);

    if (!$data) {
        echo json_encode([
            'success' => false,
            'message' => "No eligible referred patient data for UPID: {$upid}",
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Data retrieved successfully.',
        'data'    => $data,
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error occurred: ' . $e->getMessage()]);
}
