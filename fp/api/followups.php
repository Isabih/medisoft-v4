<?php
/* =============================================================================
   /api/followups.php
   GET  ?upid=...  - follow-up action history for a client
   POST            - record one action: { upid, action: {type, outcome, note, ts} }
                     'chw' actions with outcome 'Assigned to CHW' also open an
                     assignment row; 'Assignment closed' closes it.
                     'sms' actions with outcome 'Message sent' also queue the SMS.
   ============================================================================= */
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (empty($_GET['upid'])) json_error('upid required');
    $st = db()->prepare(
        "SELECT a.action_type AS type, a.outcome, a.note, a.done_at AS ts,
                COALESCE(u.fullname, 'Nurse') AS `by`
         FROM fp_followup_actions a
         LEFT JOIN users u ON u.id = a.done_by
         WHERE a.client_upid = ? ORDER BY a.done_at DESC");
    $st->execute([$_GET['upid']]);
    json_ok($st->fetchAll());
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b = request_body();
$upid = $b['upid'] ?? '';
$a = $b['action'] ?? [];
if (!$upid || empty($a['type']) || empty($a['outcome'])) json_error('upid, action.type and action.outcome required');

$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->prepare(
        "INSERT INTO fp_followup_actions (client_upid, action_type, outcome, note, done_by, done_at)
         VALUES (?,?,?,?,?, NOW())")
        ->execute([$upid, $a['type'], $a['outcome'], $a['note'] ?? null, current_provider_id()]);

    if ($a['type'] === 'chw' && $a['outcome'] === 'Assigned to CHW') {
        $pdo->prepare(
            "INSERT INTO fp_chw_assignments (client_upid, chw_name, instruction, assigned_by, assigned_at)
             VALUES (?,?,?,?, NOW())")
            ->execute([$upid, $a['chw'] ?? ($a['note'] ?? 'CHW'), $a['instruction'] ?? null, current_provider_id()]);
    }
    if ($a['type'] === 'chw' && $a['outcome'] === 'Assignment closed') {
        $pdo->prepare(
            "UPDATE fp_chw_assignments SET closed_at = NOW()
             WHERE client_upid = ? AND closed_at IS NULL")
            ->execute([$upid]);
    }
    if ($a['type'] === 'sms' && $a['outcome'] === 'Message sent') {
        $pdo->prepare(
            "INSERT INTO fp_sms_queue (client_upid, recipient, phone, body, queued_by, queued_at)
             VALUES (?,?,?,?,?, NOW())")
            ->execute([$upid, $a['recipient'] ?? 'Client', $a['phone'] ?? null, $a['note'] ?? '', current_provider_id()]);
    }

    $pdo->commit();
    json_ok(['saved' => true]);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Save failed: ' . $e->getMessage(), 500);
}
