<?php
/* =============================================================================
   POST /api/queue.php   { patient_id }
   -----------------------------------------------------------------------------
   Put an EXISTING Medisoft client in today's Eye-care queue (service 3) - "Add to today's queue" in the
   client pop-up and the New consultation picker. It writes the same clientts row reception's
   orientation writes (an existing row of the day is reused, or the next token is taken), and nothing else.
   Today only: a past or future queue is never edited from here.

   Answer: { queue: {queued, already, token}, client: {...} }   already:true = was in the queue, nothing changed.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_registry.php';
require_method('POST');
require_json_write();
eye_require_writer();

$b = request_body();
$pid = $b['patient_id'] ?? $b['patientId'] ?? null;
if (!is_scalar($pid) || !ctype_digit((string)$pid) || (int)$pid <= 0) json_error('patient_id is required');
$pid = (int)$pid;
$pdo = db();

$st = $pdo->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
$st->execute([$pid]);
if (!$st->fetchColumn()) json_error("Patient $pid not found in the register", 404);

try {
    $pdo->beginTransaction();
    $queue = eye_queue_today($pdo, $pid, current_provider_id());
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[eye] queue: ' . $e->getMessage());
    json_error('Could not add the client to the queue: nothing was saved.', 500, 'server');
}
json_ok(['queue' => $queue, 'client' => eye_client_payload($pdo, $pid, $queue)]);
