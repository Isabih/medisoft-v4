<?php
/* =============================================================================
   /api/visit.php - the eye-care record of one visit
   -----------------------------------------------------------------------------
   GET  ?patient_id=..&date=YYYY-MM-DD
        visit (context, treatment type, action, education, status), complaints,
        otherSymptoms, assessment, and the completion check (blocking / notes).
   POST {patient_id, date, action:'field',    field, value}   save one visit field
        {patient_id, date, action:'complete'}                  complete the record
        {patient_id, date, action:'reopen'}                    reopen a completed record
   Fields: context (1 campaign, 2 regular), treatment_type (1 eyewear, 2 pharmacotherapy, 3 both),
           treatment_action (text), education (text). A blank saves as NULL.
   The row is created on the first write, only for a patient who is in the Eye-care queue that day.
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/_record.php';
eye_require_tables();

$rec = new EyeRecord(db(), (int)current_provider_id());
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    [$pid, $date] = eye_key($_GET);
    eye_run(fn() => $rec->load($pid, $date) + ['canWrite' => eye_role() === 'full']);
}

if ($method !== 'POST') json_error('Method not allowed', 405);
eye_require_writer();
require_json_write();
$b = request_body();
[$pid, $date] = eye_key($b);
$action = (string)($b['action'] ?? '');

switch ($action) {
    case 'field':
        if (!isset($b['field']) || !is_string($b['field']) || !array_key_exists('value', $b)) json_error('field and value are required');
        eye_run(fn() => $rec->saveField($pid, $date, $b['field'], $b['value']));
    case 'complete':
        eye_run(fn() => $rec->complete($pid, $date));
    case 'reopen':
        eye_run(fn() => $rec->reopen($pid, $date));
    default:
        json_error('Unknown action');
}
