<?php
/* =============================================================================
   /api/assessment.php - the WHO primary-eye-care screen of a visit (11 items, a code per eye)
   -----------------------------------------------------------------------------
   POST {patient_id, date, items:[{item_no, right?, left?, both?}]}
        Upserts the items given; a key that is present (even null) is written, one that is absent is left alone.
        null = not assessed (an item with both eyes empty is removed). Items 3 and 4 describe both eyes:
        send them with `both` (written to both eyes, as eBuzima stores them).
   Answers the whole record, like visit.php.
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/_record.php';
require_method('POST');
eye_require_writer();
require_json_write();
eye_require_tables();

$b = request_body();
[$pid, $date] = eye_key($b);
$rec = new EyeRecord(db(), (int)current_provider_id());
eye_run(fn() => $rec->saveAssessment($pid, $date, $b['items'] ?? null));
