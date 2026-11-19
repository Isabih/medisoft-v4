<?php
/**
 * APIs/opd/internal_transfer.php - "Internal Orientation": move a patient to another service of the facility.
 * POST client_id, from_service_id, to_service_id, transfer_date (Y-m-d), reason  ->  {status: success|error, message, duplicate?}
 * The work is done by hz_xfer_run() in internal_transfer_lib.php (validation, one transaction, queue row, log row).
 * 2 Nov 2026: signed-in users only, non-clinical roles refused, input checked, no half-done transfers (before, the
 * queue row and the log row were two separate inserts and nothing was checked). The answer keeps its old shape and
 * stays HTTP 200 for a refusal, because every consultation page reads response.status.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/internal_transfer_lib.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function xfer_out($status, $message, array $extra = []) { echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra)); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') xfer_out('error', 'Invalid request method');
if (empty($_SESSION['valid_user'])) xfer_out('error', 'Your session has expired - sign in again.');
if (!hz_xfer_role_allowed($_SESSION['post'] ?? '')) xfer_out('error', 'Your role is not allowed to transfer patients.');

try {
    $pdo = (new Database())->connect();
    if (!$pdo) xfer_out('error', 'Database connection failed');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $r = hz_xfer_run($pdo, $_POST['client_id'] ?? '', $_POST['from_service_id'] ?? null, $_POST['to_service_id'] ?? '',
                     $_POST['transfer_date'] ?? '', $_POST['reason'] ?? '', $_SESSION['user_id'] ?? null);
    if ($r['ok']) xfer_out('success', $r['message'], ['duplicate' => $r['duplicate'], 'to' => $r['to']]);
    xfer_out('error', $r['message']);
} catch (Throwable $e) {
    error_log('[internal_transfer] ' . $e->getMessage());
    xfer_out('error', 'The transfer could not be saved. Nothing was changed.');
}
