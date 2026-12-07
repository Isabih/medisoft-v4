<?php
/**
 * GET status · POST ?confirm=yes repair clientts.mouvement_id AUTO_INCREMENT PK.
 * Needed so reception can queue patients into CANCER SCREENING.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';
require_once __DIR__ . '/../../models/cancer/CancerHostRepair.php';

function out(array $r, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        out(['ok' => true, 'clientts' => CancerHostRepair::clienttsMouvementStatus($db)]);
    }
    if (!CancerAccess::canMigrate()) {
        out(['ok' => false, 'error' => 'localhost or an admin session is required'], 403);
    }
    if (($_GET['confirm'] ?? '') !== 'yes') {
        out(['ok' => false, 'error' => 'POST with ?confirm=yes required'], 400);
    }
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
        out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);
    }
    $r = CancerHostRepair::repairClienttsMouvement($db);
    out(['ok' => true] + $r);
} catch (Throwable $e) {
    out(['ok' => false, 'error' => $e->getMessage()], 500);
}
