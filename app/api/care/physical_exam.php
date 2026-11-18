<?php
/** Shared systematic examination. GET the rows. POST one system. */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/care/PhysicalExamModel.php';
require_once __DIR__ . '/../../models/dental/DentalAccess.php';

function px_out(array $r, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $m = new PhysicalExamModel((new Database())->connect());
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $in = $method === 'POST' ? json_decode((string) file_get_contents('php://input'), true) : $_GET;
    if (!is_array($in)) px_out(['ok' => false, 'error' => 'Invalid JSON'], 400);
    if ($method === 'POST' && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) px_out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);
    $patient = (int) ($in['patient_id'] ?? 0);
    $date = (string) ($in['date'] ?? '');
    $service = (int) ($in['service'] ?? 0);
    if ($method === 'GET') px_out(['ok' => true, 'exam' => $m->forVisit($patient, $date, $service), 'can_write' => DentalAccess::canWrite()]);
    if ($method !== 'POST') px_out(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!DentalAccess::canWrite()) px_out(['ok' => false, 'error' => 'Your role may not record an examination'], 403);
    $rows = $m->save($patient, $date, $service, (int) ($in['system'] ?? 0), $in['status'] ?? null, $in['findings'] ?? [], isset($in['note']) ? (string) $in['note'] : null, (int) ($_SESSION['user_id'] ?? 0));
    px_out(['ok' => true, 'exam' => $rows]);
} catch (InvalidArgumentException $e) {
    px_out(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (DomainException $e) {
    px_out(['ok' => false, 'error' => $e->getMessage()], 409);
} catch (Throwable $e) {
    error_log('[physical exam] ' . $e->getMessage());
    px_out(['ok' => false, 'error' => 'Server error: nothing was saved'], 500);
}
