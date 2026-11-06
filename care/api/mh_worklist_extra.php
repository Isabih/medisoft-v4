<?php
/**
 * Mental Health worklist chips. READ ONLY. Merged by care/js/worklist.js.
 * Does not change api/worklist.php. A failed read is unavailable, not a zero.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/mental/ProgrammeModel.php';

$service = (int) ($_GET['service'] ?? 0);
$date = (string) ($_GET['date'] ?? '');
if (!hz_is_mental_service($service)) hz_fail('Not a mental health service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) hz_fail('date must be YYYY-MM-DD');

try {
    $r = (new ProgrammeModel($dbh))->queue($date);
} catch (Throwable $e) {
    hz_fail('The mental health queue could not be read', 500);
}
$rows = [];
foreach ($r['rows'] as $id => $row) $rows[(string) $id] = $row;
hz_ok(['date' => $date, 'available' => $r['available'], 'rows' => (object) $rows]);
