<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../link2.php';

$clientId = (int) ($_GET['client_id'] ?? 0);
$date = trim((string) ($_GET['date'] ?? ''));

if ($clientId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['status' => 'error', 'message' => 'client_id and date (YYYY-MM-DD) required']);
    exit;
}

$db = (new Database())->connect();

$hasTransferId = false;
$colCheck = $db->prepare(
    'SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
);
$colCheck->execute(['referral', 'transfer_id']);
$hasTransferId = (int) $colCheck->fetchColumn() > 0;

$sql = $hasTransferId
    ? 'SELECT id AS referral_id, transfer_id FROM referral'
    : 'SELECT id AS referral_id FROM referral';
$sql .= ' WHERE client_id = :client_id
       AND DATE(referral_date) = :date
       AND deleted = 0
     ORDER BY id DESC
     LIMIT 1';

$stmt = $db->prepare($sql);
$stmt->execute([':client_id' => $clientId, ':date' => $date]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row === false) {
    echo json_encode(['status' => 'error', 'message' => 'No referral found for this patient and date']);
    exit;
}

$response = [
    'status'      => 'success',
    'referral_id' => (int) $row['referral_id'],
];
if ($hasTransferId) {
    $response['transfer_id'] = $row['transfer_id'] ?? null;
}

echo json_encode($response);
