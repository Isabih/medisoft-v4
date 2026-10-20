<?php
/**
 * Eye-care back end against the scratch DB: controller + models. Run migration_test.php first.
 * Host tables are only read; the test compares their checksums before and after.
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/eye/EyeController.php';
require_once $ROOT . '/app/models/eye/EyeSelftestModel.php';
$db = test_pdo();
echo "backend_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

/* ---------- fixtures (scratch DB only) ---------- */
$P = 19; $Q = 20; $R = 21; $D = '2026-10-20'; $D2 = '2026-10-27';
foreach (['eye_assessment', 'eye_complaint', 'eye_visit'] as $t) $db->exec("DELETE FROM $t");
$db->exec("DELETE FROM clientts WHERE `date` IN ('$D', '$D2')");
$db->exec("INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES ($P, 3, 1, '$D', 1), ($Q, 1, 2, '$D', 1), ($P, 3, 1, '$D2', 1)");
$hostSum = function () use ($db) {
    return [
        'clientts' => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', mouvement_id, client_id, service_id, `date`, deleted) ORDER BY mouvement_id)) FROM clientts")->fetchColumn(),
        'patients' => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', patient_id, family_name) ORDER BY patient_id)) FROM patients")->fetchColumn(),
        'services' => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', id, service) ORDER BY id)) FROM services")->fetchColumn(),
    ];
};
$before = $hostSum();
$nurse = new EyeController($db, 7, 'nurse');
$k = ['patient_id' => $P, 'date' => $D];

echo "visit: access + queue\n";
$r = $nurse->visitGet($k);
ok($r['ok'] && $r['visit'] === null && $r['queued'] === true && $r['can_write'] === true, 'before any save: no row, queued, can write');
$r = $nurse->visitSave($k + ['field' => 'treatment_type', 'value' => 1]);
ok($r['ok'] && (int) $r['visit']['treatment_type'] === 1, 'first save creates the row');
ok((int) $r['visit']['context'] === 2 && (int) $r['visit']['service_id'] === 3, 'new row starts Regular (2), service 3');
foreach (['pharmacist', 'dentist', '', 'receptionist'] as $role) {
    $x = (new EyeController($db, 8, $role))->visitSave($k + ['field' => 'education', 'value' => 'x']);
    ok(!$x['ok'] && $x['http'] === 403, "role '$role' refused (403) on visit");
    $x = (new EyeController($db, 8, $role))->complaintsSave($k + ['complaints' => [['symptom_code' => 3, 'affected_eye' => 1]]]);
    ok(!$x['ok'] && $x['http'] === 403, "role '$role' refused (403) on complaints");
    $x = (new EyeController($db, 8, $role))->assessmentSave($k + ['items' => [['item_no' => 8, 'right' => 1]]]);
    ok(!$x['ok'] && $x['http'] === 403, "role '$role' refused (403) on assessment");
}
$rd = new EyeController($db, 8, 'pharmacist');
ok($rd->visitGet($k)['ok'] && $rd->visitGet($k)['can_write'] === false, 'reading is open to any logged-in role, can_write=false');
foreach (['doctor', 'midwife', 'admin', 'titulaire'] as $role) ok((new EyeController($db, 8, $role))->visitSave($k + ['field' => 'education', 'value' => 'ok'])['ok'], "role '$role' may write");
$r = $nurse->visitSave(['patient_id' => $Q, 'date' => $D, 'field' => 'education', 'value' => 'x']);
ok(!$r['ok'] && $r['http'] === 409, 'patient queued in another service only: refused (409)');
$r = $nurse->visitSave(['patient_id' => 999999, 'date' => $D, 'field' => 'education', 'value' => 'x']);
ok(!$r['ok'] && $r['http'] === 409, 'unknown patient refused');
$r = $nurse->visitSave(['patient_id' => $P, 'date' => '2026-10-21', 'field' => 'education', 'value' => 'x']);
ok(!$r['ok'] && $r['http'] === 409, 'no queue row that date: refused');
ok($db->query("SELECT COUNT(*) FROM eye_visit WHERE patient_id IN ($Q, 999999)")->fetchColumn() == 0, 'refused saves created no row');
ok(!$nurse->visitGet(['patient_id' => 'x', 'date' => $D])['ok'] && !$nurse->visitGet(['patient_id' => $P, 'date' => '2026-02-31'])['ok'], 'bad patient_id / date refused');

echo "visit: fields\n";
$s = fn($f, $v) => $nurse->visitSave($k + ['field' => $f, 'value' => $v]);
ok($s('context', 1)['visit']['context'] == 1 && $s('context', '2')['visit']['context'] == 2, 'context 1 / "2" saved');
ok(!$s('context', 3)['ok'] && !$s('context', 'campaign')['ok'] && !$s('context', 0)['ok'], 'context 3 / text / 0 refused');
ok($s('context', '')['visit']['context'] === null, 'blank clears context to NULL (can be cleared)');
ok($s('context', 1)['visit']['context'] == 1, 'context set again');
ok($s('treatment_type', 3)['visit']['treatment_type'] == 3 && !$s('treatment_type', 4)['ok'] && !$s('treatment_type', true)['ok'], 'treatment_type 1-3 only');
ok($s('treatment_type', null)['visit']['treatment_type'] === null, 'treatment_type cleared to NULL');
$r = $s('treatment_action', 'Atropine drops, review in 1 week'); ok($r['ok'] && $r['visit']['treatment_action'] === 'Atropine drops, review in 1 week', 'action text saved');
$r = $s('education', "  Wash hands  "); ok($r['visit']['education'] === 'Wash hands', 'education trimmed');
ok(!$s('education', str_repeat('x', 4001))['ok'] && $s('education', str_repeat('é', 4000))['ok'], 'text limit 4000 characters (multibyte counted as characters)');
ok($s('education', '   ')['visit']['education'] === null, 'blank text saves NULL');
ok(!$s('user_id', 5)['ok'] && !$s('other_symptoms', 'x')['ok'] && !$s('id', 1)['ok'], 'only allow-listed fields (other_symptoms is not a visit field)');
ok(!$nurse->visitSave($k + ['field' => 'education'])['ok'], 'value is required');
ok(!$s('education', ['a'])['ok'], 'array value refused');
$cnt = $db->query("SELECT COUNT(*) FROM eye_visit WHERE patient_id = $P AND visit_date = '$D'")->fetchColumn();
ok($cnt == 1, 'one row per patient/date/service after many saves');
$s('context', 2); $s('treatment_type', null); $s('treatment_action', null); $s('education', null);

echo "complaints: save + read back\n";
$g = $nurse->complaintsGet($k);
ok($g['ok'] && $g['complaints'] === [] && $g['other_symptoms'] === null, 'empty before any tick');
$r = $nurse->complaintsSave($k + ['complaints' => [['symptom_code' => 3, 'affected_eye' => 1], ['symptom_code' => 9, 'affected_eye' => 3], ['symptom_code' => 24, 'affected_eye' => 2]], 'other_symptoms' => ' Headache with light ']);
ok($r['ok'] && count($r['complaints']) === 3 && $r['other_symptoms'] === 'Headache with light', 'three complaints incl. Other + text saved');
$g = $nurse->complaintsGet($k);
ok($g['complaints'] === [['symptom_code' => 3, 'affected_eye' => 1], ['symptom_code' => 9, 'affected_eye' => 3], ['symptom_code' => 24, 'affected_eye' => 2]] && $g['other_symptoms'] === 'Headache with light', 'read back identical (RE / BE / LE)');
$r = $nurse->complaintsSave($k + ['complaints' => [['symptom_code' => 3, 'affected_eye' => 1], ['symptom_code' => 24, 'affected_eye' => 2]], 'other_symptoms' => 'Headache']);
ok($r['ok'] && count($r['complaints']) === 2 && $r['complaints'][1]['symptom_code'] === 24, 'untick one: the set is replaced (2 left)');
$r = $nurse->complaintsSave($k + ['complaints' => [['symptom_code' => 3, 'affected_eye' => 4], ['symptom_code' => 5]], 'other_symptoms' => 'stale text']);
ok($r['ok'] && $r['other_symptoms'] === null && $db->query("SELECT other_symptoms FROM eye_visit WHERE patient_id = $P AND visit_date = '$D'")->fetchColumn() === null, "Other unticked: its text is cleared, not kept");
ok($r['complaints'] === [['symptom_code' => 3, 'affected_eye' => 4], ['symptom_code' => 5, 'affected_eye' => null]], 'None = 4 stored; a tick with no eye stored as NULL (not defaulted)');
echo "complaints: refusals leave the stored set untouched\n";
$snap = json_encode($nurse->complaintsGet($k));
foreach ([
    'Other ticked without text'      => ['complaints' => [['symptom_code' => 24, 'affected_eye' => 1]]],
    'Other ticked, blank text'       => ['complaints' => [['symptom_code' => 24, 'affected_eye' => 1]], 'other_symptoms' => '   '],
    'symptom 0'                      => ['complaints' => [['symptom_code' => 0, 'affected_eye' => 1]]],
    'symptom 25'                     => ['complaints' => [['symptom_code' => 25, 'affected_eye' => 1]]],
    'symptom text'                   => ['complaints' => [['symptom_code' => 'redness', 'affected_eye' => 1]]],
    'eye 5'                          => ['complaints' => [['symptom_code' => 3, 'affected_eye' => 5]]],
    'duplicate symptom'              => ['complaints' => [['symptom_code' => 3, 'affected_eye' => 1], ['symptom_code' => 3, 'affected_eye' => 2]]],
    'missing symptom_code'           => ['complaints' => [['affected_eye' => 1]]],
    'complaints not a list'          => ['complaints' => 'x'],
    'other text not a string'        => ['complaints' => [['symptom_code' => 24, 'affected_eye' => 1]], 'other_symptoms' => ['a']],
    'other text too long'            => ['complaints' => [['symptom_code' => 24, 'affected_eye' => 1]], 'other_symptoms' => str_repeat('x', 2001)],
] as $name => $payload) {
    $x = $nurse->complaintsSave($k + $payload);
    ok(!$x['ok'] && $x['http'] === 400, "refused: $name");
}
ok(json_encode($nurse->complaintsGet($k)) === $snap, 'stored set unchanged after all refusals');
$x = $nurse->complaintsSave($k); ok(!$x['ok'], 'complaints key is required');
echo "complaints: empty set creates no row\n";
$x = $nurse->complaintsSave(['patient_id' => $P, 'date' => $D2, 'complaints' => []]);
ok($x['ok'] && $x['complaints'] === [] && $db->query("SELECT COUNT(*) FROM eye_visit WHERE visit_date = '$D2'")->fetchColumn() == 0, 'nothing ticked and no visit: no row created');
$x = $nurse->complaintsSave(['patient_id' => $Q, 'date' => $D, 'complaints' => [['symptom_code' => 3, 'affected_eye' => 1]]]);
ok(!$x['ok'] && $x['http'] === 409 && $db->query("SELECT COUNT(*) FROM eye_complaint c JOIN eye_visit v ON v.id=c.visit_id WHERE v.patient_id = $Q")->fetchColumn() == 0, 'patient not in the Eye-care queue: refused, nothing stored');
$x = $nurse->complaintsSave($k + ['complaints' => []]);
ok($x['ok'] && $x['complaints'] === [], 'untick everything: set emptied on an existing visit');

echo "assessment: save + read back, asymmetric eyes\n";
$g = $nurse->assessmentGet($k); ok($g['ok'] && (array) $g['items'] === [], 'nothing assessed: no rows (never defaulted)');
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 8, 'right' => 1, 'left' => 3], ['item_no' => 9, 'right' => 2], ['item_no' => 11, 'left' => 1]]]);
$it = (array) $r['items'];
ok($r['ok'] && $it[8] === ['right' => 1, 'left' => 3], 'item 8: RE cannot see 6/60, LE can see 6/12');
ok($it[9] === ['right' => 2, 'left' => null], 'item 9: pinhole failed RE, LE not assessed (NULL)');
ok($it[11] === ['right' => null, 'left' => 1], 'item 11: LE N8 seen, RE not assessed');
ok(!isset($it[1]) && !isset($it[10]), 'unanswered items have no row');
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 9, 'left' => 1]]]);
ok((array) $r['items'] === (array) $nurse->assessmentGet($k)['items'] && ((array) $r['items'])[9] === ['right' => 2, 'left' => 1], 'answering the other eye keeps the first answer');
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 8, 'right' => 2]]]);
ok(((array) $r['items'])[8] === ['right' => 2, 'left' => 3], 'changing one eye leaves the other');
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 11, 'left' => null]]]);
ok(!isset(((array) $r['items'])[11]) && $db->query("SELECT COUNT(*) FROM eye_assessment WHERE item_no = 11")->fetchColumn() == 0, 'clearing the only answer deletes the row (absence = not assessed)');
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 1, 'right' => 1, 'left' => 2], ['item_no' => 7, 'both' => 2]]]);
ok(((array) $r['items'])[1] === ['right' => 1, 'left' => 2] && ((array) $r['items'])[7] === ['right' => 2, 'left' => 2], 'yes/no items per eye; both= sets both');
echo "assessment: items 3 and 4 (both eyes)\n";
$r = $nurse->assessmentSave($k + ['items' => [['item_no' => 3, 'both' => 1], ['item_no' => 4, 'both' => 2]]]);
ok(((array) $r['items'])[3] === ['right' => 1, 'left' => 1] && ((array) $r['items'])[4] === ['right' => 2, 'left' => 2], 'items 3 / 4 answered once are written to both eyes');
ok(!$nurse->assessmentSave($k + ['items' => [['item_no' => 3, 'right' => 1]]])['ok'], 'item 3 for one eye only refused');
ok(!$nurse->assessmentSave($k + ['items' => [['item_no' => 4, 'right' => 1, 'left' => 2]]])['ok'], 'item 4 with different answers refused');
ok($nurse->assessmentSave($k + ['items' => [['item_no' => 4, 'right' => 1, 'left' => 1]]])['ok'], 'item 4 with the same answer for both accepted');
$nurse->assessmentSave($k + ['items' => [['item_no' => 3, 'both' => null]]]);
ok(!isset(((array) $nurse->assessmentGet($k)['items'])[3]), 'item 3 row removed after clearing both');
echo "assessment: refusals are atomic\n";
$snap = json_encode($nurse->assessmentGet($k));
foreach ([
    'item 0'            => [['item_no' => 0, 'right' => 1]],
    'item 12'           => [['item_no' => 12, 'right' => 1]],
    'item text'         => [['item_no' => 'a', 'right' => 1]],
    'item 8 answer 4'   => [['item_no' => 8, 'right' => 4]],
    'item 9 answer 3'   => [['item_no' => 9, 'left' => 3]],
    'item 1 answer 0'   => [['item_no' => 1, 'right' => 0]],
    'answer text'       => [['item_no' => 1, 'right' => 'yes']],
    'nothing to save'   => [['item_no' => 1]],
    'empty list'        => [],
    'valid then invalid'=> [['item_no' => 8, 'right' => 3], ['item_no' => 9, 'right' => 9]],
] as $name => $items) {
    $x = $nurse->assessmentSave($k + ['items' => $items]);
    ok(!$x['ok'] && $x['http'] === 400, "refused: $name");
}
ok(json_encode($nurse->assessmentGet($k)) === $snap, 'stored assessment unchanged after all refusals (valid item before an invalid one not applied)');
$x = $nurse->assessmentSave(['patient_id' => $Q, 'date' => $D, 'items' => [['item_no' => 8, 'right' => 1]]]);
ok(!$x['ok'] && $x['http'] === 409, 'assessment for a patient not in the Eye-care queue refused');
$x = $nurse->assessmentSave(['patient_id' => $P, 'date' => $D2, 'items' => [['item_no' => 1, 'right' => 1]]]);
ok($x['ok'], 'a different date with its own queue row has its own visit');
ok($nurse->assessmentGet(['patient_id' => $P, 'date' => $D2])['items'] != $nurse->assessmentGet($k)['items'], 'two visits keep separate assessments');

echo "campaign visit\n";
$x = $nurse->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'context', 'value' => 1]);
ok($x['ok'] && $x['visit']['context'] == 1, 'second date saved as a campaign visit');
$cnt = $db->query("SELECT COUNT(*) FROM eye_visit WHERE patient_id = $P")->fetchColumn();
ok($cnt == 2, 'one visit row per date');

echo "host tables untouched\n";
$after = $hostSum();
ok($before === $after, 'patients / clientts / services checksums identical before and after: ' . implode(',', array_keys($after)));
ok($db->query("SELECT COUNT(*) FROM eye_complaint WHERE visit_id NOT IN (SELECT id FROM eye_visit)")->fetchColumn() == 0, 'no orphan complaint rows');

echo "selftest\n";
$st = (new EyeSelftestModel($db, null))->run();
foreach ($st['lines'] as $l) echo "    {$l[0]} {$l[1]}\n";
ok($st['summary']['FAIL'] === 0, 'selftest: 0 FAIL on the scratch DB');
$db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id) VALUES (99999, '2026-01-05', 3)");
$st = (new EyeSelftestModel($db, null))->run();
ok($st['summary']['FAIL'] >= 1, 'selftest FAILs a visit with no such patient');
$db->exec("DELETE FROM eye_visit WHERE patient_id = 99999");
$vid = (int) $db->query("SELECT id FROM eye_visit WHERE patient_id = $P AND visit_date = '$D'")->fetchColumn();
$db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 24, 1)");
$st = (new EyeSelftestModel($db, null))->run();
ok(count(array_filter($st['lines'], fn($l) => $l[0] === 'FAIL' && stripos($l[1], 'Other') !== false)) === 1, "selftest FAILs a ticked 'Other symptoms' with no text");
$db->exec("DELETE FROM eye_complaint WHERE symptom_code = 24 AND visit_id = $vid");
done();
