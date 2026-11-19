<?php
/**
 * GET status · POST ?confirm=yes seed CAN-* consultation/lab acts if missing.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';

function out(array $r, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

function cancer_acts(PDO $db): array
{
    $q = $db->query("SELECT act_id, code, act, type FROM acts WHERE code IN ('CAN-CONS','CAN-FU','CAN-HPV','CAN-BUS') ORDER BY act_id");

    return $q->fetchAll(PDO::FETCH_ASSOC);
}

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        out(['ok' => true, 'acts' => cancer_acts($db)]);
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

    $seeds = [
        ['CAN-CONS', 'consultation', 'Cancer screening consultation (cervical/breast)', 575.00, 591.00],
        ['CAN-FU', 'consultation', 'Cancer screening follow-up consultation', 431.00, 447.00],
        ['CAN-HPV', 'laboratoire', 'HPV DNA test (oncology screening)', 0.00, 0.00],
        ['CAN-BUS', 'soins', 'Breast ultrasound (oncology screening)', 0.00, 0.00],
    ];
    $added = [];
    foreach ($seeds as [$code, $type, $act, $ta, $tb]) {
        $c = $db->prepare('SELECT act_id FROM acts WHERE code = ? OR act = ? LIMIT 1');
        $c->execute([$code, $act]);
        if ($c->fetchColumn() !== false) {
            continue;
        }
        $max = (int) $db->query('SELECT COALESCE(MAX(act_id), 0) FROM acts')->fetchColumn();
        $id = $max + 1;
        $db->prepare('INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te, code, date, insured, rssb) VALUES (?,?,?,?,?,?,?,?,?,CURDATE(),1,0)')
            ->execute([$id, $type, $act, $ta, $tb, $ta, $ta, $ta, $code]);
        $added[] = $code;
    }
    out(['ok' => true, 'added' => $added, 'acts' => cancer_acts($db)]);
} catch (Throwable $e) {
    out(['ok' => false, 'error' => $e->getMessage()], 500);
}
