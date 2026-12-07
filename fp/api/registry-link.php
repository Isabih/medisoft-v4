<?php
/* =============================================================================
   /api/registry-link.php - "Start consultation" for an FP-registered client
   -----------------------------------------------------------------------------
   POST ?action=start   {id}   registration id (fp_registry_clients.id)
        Adds today's FP queue entry (if the client is not queued yet) and
        returns what openConsultationFor() needs, so the nurse can open the
        consultation straight from the FP Registrations page.

        Clients registered with the full form are already in Medisoft. An OLDER
        registration that never reached Medisoft (patient_id empty) cannot be
        consulted: the answer is a 409 {code:'not_linked'} telling the nurse to
        register the client again with the full form (same National ID - the
        old row is completed, not duplicated).

   Registering itself (patients + upid_patients + FP register + enrolment +
   today's queue, in one transaction) is api/registry.php.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_registry_schema.php';
require __DIR__ . '/_registry_link.php';

fp_registry_ensure(db());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') json_error('Method not allowed', 405);
if ((string)($_GET['action'] ?? '') !== 'start') json_error('Unknown action.', 400);

$b = request_body();
$id = (int)($b['id'] ?? 0);
if ($id <= 0) json_error('Registration id required.', 422);

$st = db()->prepare('SELECT id, full_name, patient_id FROM fp_registry_clients WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) json_error('Registration not found.', 404);

$patientId = (int)($r['patient_id'] ?? 0);
if ($patientId > 0) {
    $c = db()->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
    $c->execute([$patientId]);
    if (!$c->fetchColumn()) $patientId = 0;
}
if ($patientId <= 0) {
    http_response_code(409);
    echo json_encode([
        'ok'    => false,
        'code'  => 'not_linked',
        'error' => $r['full_name'] . ' was registered before the full Medisoft registration existed, so there is no Medisoft patient to consult. '
                 . 'Register the client again with the full form (same National ID) - the old entry is completed, not duplicated.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $queue = fp_link_queue_today(db(), $patientId, FP_SERVICE_ID, current_provider_id());
} catch (Throwable $e) {
    json_error('Could not add the client to today\'s FP queue: ' . $e->getMessage(), 500);
}
json_ok(fp_client_payload($patientId, $queue));
