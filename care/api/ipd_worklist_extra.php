<?php
/** Bed chip for a patient who has an open inpatient admission. Read only. */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/ipd/CensusModel.php';

try {
    $r = (new CensusModel($dbh))->bedChips();
} catch (Throwable $e) {
    hz_ok(['available' => false, 'rows' => (object) []]);
}
hz_ok(['available' => $r['available'], 'rows' => (object) $r['rows']]);
