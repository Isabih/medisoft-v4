<?php
/** Controller and report behaviour. Scratch database only. Synthetic patients, removed at the end. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
require_once $ROOT . '/app/controllers/eye/EyeController.php';
require_once $ROOT . '/app/models/eye/EyeCatalogue.php';

$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "backend_test on $name\n";
if (!preg_match('/_eyetest$/', $name)) exit(2);

$m = new ModuleMigrationModel($db, 'eye', null, sys_get_temp_dir());
if ($m->pending()) {
    $r = $m->up('test');
    if (!$r['ok']) { fwrite(STDERR, implode("\n", $r['log']) . "\n"); exit(1); }
}

function eye_wipe(PDO $db): void
{
    $ids = $db->query("SELECT patient_id FROM patients WHERE nida LIKE 'EYETEST-%'")->fetchAll(PDO::FETCH_COLUMN);
    if (!$ids) return;
    $in = implode(',', array_map('intval', $ids));
    if ((int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'eye_visit'")->fetchColumn()) {
        $db->exec("DELETE FROM eye_assessment WHERE visit_id IN (SELECT id FROM eye_visit WHERE patient_id IN ($in))");
        $db->exec("DELETE FROM eye_complaint WHERE visit_id IN (SELECT id FROM eye_visit WHERE patient_id IN ($in))");
        $db->exec("DELETE FROM eye_visit WHERE patient_id IN ($in)");
    }
    $db->exec("DELETE FROM clientts WHERE client_id IN ($in)");
    $db->exec("DELETE FROM patients WHERE patient_id IN ($in)");
}
eye_wipe($db);

$ins = $db->prepare("INSERT INTO patients (district, section, sector, cellule, village, nida, insurance_id, department_aff, beneficiary, family_name, given_name, age, sex)
    VALUES (0,0,0,0,0, ?, 0, '', '', ?, 'Synthetic', '1990-01-01', ?)");
$ins->execute(['EYETEST-SYN-001', 'EyeOne', 2]);
$P = (int) $db->lastInsertId();
$ins->execute(['EYETEST-SYN-002', 'EyeTwo', 1]);
$P2 = (int) $db->lastInsertId();
$ins->execute(['EYETEST-SYN-003', 'EyeThree', 2]);
$P3 = (int) $db->lastInsertId();
$ins->execute(['EYETEST-SYN-004', 'EyeFour', 1]);
$P4 = (int) $db->lastInsertId();

$D = '2026-10-20';
$D2 = '2026-10-21';
$D3 = '2026-10-22';
$q = $db->prepare('INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES (?,?,1,?,1)');
foreach ([$D, $D2, $D3] as $day) $q->execute([$P, 3, $day]);
$q->execute([$P3, 1, $D]);
$q->execute([$P4, 3, $D]);

$host = function () use ($db) {
    $n = function (string $t) use ($db) {
        $has = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $db->quote($t))->fetchColumn();
        return $has ? (int) $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() : null;
    };
    return ['orders' => $n('orders'), 'eval' => $n('evaluations_old'), 'diag' => $n('diag_client'), 'patients' => $n('patients')];
};
$before = $host();

$doc = new EyeController($db, 7, 'nurse');
$pharm = new EyeController($db, 8, 'pharmacist');
$recv = new EyeController($db, 9, 'reception');

echo "auth and ownership\n";
$g = $doc->visitGet(['patient_id' => $P, 'date' => $D]);
ok($g['visit'] === null && $g['queued'] === true && $g['can_write'] === true, 'nurse can read an empty queued visit');
$g = $pharm->visitGet(['patient_id' => $P, 'date' => $D]);
ok($g['can_write'] === false, 'pharmacist can read and cannot write');
throws(fn() => $pharm->complaintsSave(['patient_id' => $P, 'date' => $D, 'complaints' => []]), 'pharmacist cannot save complaints', 'may not record');
throws(fn() => $recv->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => []]), 'reception cannot save an assessment', 'may not record');
throws(fn() => $doc->visitSave(['patient_id' => $P2, 'date' => $D, 'field' => 'education', 'value' => 'x']), 'patient with no queue row is refused', 'not in the Eye-care queue');
throws(fn() => $doc->visitSave(['patient_id' => $P3, 'date' => $D, 'field' => 'education', 'value' => 'x']), 'a different service queue is refused', 'not in the Eye-care queue');
throws(fn() => $doc->visitSave(['patient_id' => 999999, 'date' => $D, 'field' => 'education', 'value' => 'x']), 'unknown patient is refused', 'No such patient');
throws(fn() => $doc->visitGet(['patient_id' => '0', 'date' => $D]), 'patient 0 is refused', 'patient_id');
throws(fn() => $doc->visitGet(['patient_id' => $P, 'date' => '20-10-2026']), 'bad date is refused', 'date');
throws(fn() => $doc->worklist(['service' => 1, 'date' => $D]), 'worklist refuses another service', 'Not an eye-care');
throws(fn() => $doc->register(['service' => 3, 'date_from' => '2026-01-01', 'date_to' => '2026-05-01']), 'register refuses more than 92 days', '92');

echo "complaints\n";
$empty = $doc->complaintsSave(['patient_id' => $P, 'date' => $D3, 'complaints' => [], 'visit_id' => 999]);
ok($empty['visit_id'] === null && $doc->visitGet(['patient_id' => $P, 'date' => $D3])['visit'] === null, 'an empty complaint list does not create a visit');
throws(fn() => $doc->complaintsSave(['patient_id' => $P, 'date' => $D, 'complaints' => [['symptom_code' => 25, 'affected_eye' => 1]]]), 'unknown symptom refused', 'Unknown symptom');
throws(fn() => $doc->complaintsSave(['patient_id' => $P, 'date' => $D, 'complaints' => [['symptom_code' => 5, 'affected_eye' => 5]]]), 'affected eye outside 1-4 refused', 'affected eye');
throws(fn() => $doc->complaintsSave(['patient_id' => $P, 'date' => $D, 'complaints' => [['symptom_code' => 24, 'affected_eye' => 3]]]), 'other symptoms needs text', 'needs a description');
throws(fn() => $doc->complaintsSave(['patient_id' => $P, 'date' => $D, 'complaints' => [['symptom_code' => 5, 'affected_eye' => 1], ['symptom_code' => 5, 'affected_eye' => 2]]]), 'repeated symptom refused', 'repeated');
ok($doc->visitGet(['patient_id' => $P, 'date' => $D])['visit'] === null, 'refused complaints did not create a visit');

$saved = $doc->complaintsSave([
    'patient_id' => $P, 'date' => $D, 'visit_id' => 1,
    'complaints' => [
        ['symptom_code' => 5, 'affected_eye' => 1],
        ['symptom_code' => 9, 'affected_eye' => 2],
        ['symptom_code' => 24, 'affected_eye' => 3],
    ],
    'other_symptoms' => 'Sees halos at night',
]);
ok(count($saved['complaints']) === 3 && $saved['other_symptoms'] === 'Sees halos at night', 'three complaints including other symptoms');
ok((int) $saved['visit']['context'] === 2 && (int) $saved['visit']['service_id'] === 3, 'first save stores Regular Consultation on service 3');
$codes = array_column($saved['complaints'], 'symptom_code');
ok($codes === [5, 9, 24], 'only the selected codes are stored, in code order');
$raw = $db->prepare('SELECT symptom_code, affected_eye FROM eye_complaint WHERE visit_id = ? ORDER BY symptom_code');
$raw->execute([$saved['visit_id']]);
$stored = array_map(fn($r) => [(int) $r['symptom_code'], (int) $r['affected_eye']], $raw->fetchAll());
ok($stored === [[5, 1], [9, 2], [24, 3]], 'stored values are codes, not labels');

$replaced = $doc->complaintsSave([
    'patient_id' => $P, 'date' => $D,
    'complaints' => [['symptom_code' => 9, 'affected_eye' => 2]],
]);
ok(count($replaced['complaints']) === 1 && (int) $replaced['complaints'][0]['symptom_code'] === 9 && $replaced['other_symptoms'] === null, 'POST replaces the set and clears other text');
$saved = $doc->complaintsSave([
    'patient_id' => $P, 'date' => $D,
    'complaints' => [
        ['symptom_code' => 5, 'affected_eye' => 1],
        ['symptom_code' => 9, 'affected_eye' => 2],
        ['symptom_code' => 24, 'affected_eye' => 3],
    ],
    'other_symptoms' => 'Sees halos at night',
]);
$visitA = (int) $saved['visit_id'];

echo "assessment\n";
$opts = [];
foreach (EyeCatalogue::all()['assessment_items'] as $it) {
    $codes = EyeCatalogue::answerCodes((int) $it['no']);
    $opts[(int) $it['no']] = $codes;
    ok(count($codes) >= 2 && count($codes) <= 3, 'item ' . $it['no'] . ' has its answer codes');
}
throws(fn() => $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [['item_no' => 1, 'right_code' => 3, 'left_code' => 1]]]), 'yes/no item refuses code 3', 'Invalid answer');
throws(fn() => $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [['item_no' => 8, 'right_code' => 4, 'left_code' => null]]]), 'distance refuses code 4', 'Invalid answer');
throws(fn() => $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [['item_no' => 3, 'right_code' => 1, 'left_code' => 2]]]), 'items 3 and 4 refuse two different answers', 'both eyes');
ok($doc->assessmentGet(['patient_id' => $P, 'date' => $D])['items'] === [], 'refused assessment answers were not stored');

$both = $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [
    ['item_no' => 3, 'right_code' => 1],
    ['item_no' => 4, 'left_code' => 2],
]]);
$by = [];
foreach ($both['items'] as $it) $by[$it['item_no']] = $it;
ok($by[3]['right_code'] === 1 && $by[3]['left_code'] === 1, 'item 3 one answer is stored for both eyes');
ok($by[4]['right_code'] === 2 && $by[4]['left_code'] === 2, 'item 4 one answer is stored for both eyes');

$asym = $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [
    ['item_no' => 8, 'right_code' => 1, 'left_code' => 3],
    ['item_no' => 9, 'right_code' => 2, 'left_code' => null],
    ['item_no' => 2, 'right_code' => null, 'left_code' => null],
]]);
$by = [];
foreach ($asym['items'] as $it) $by[$it['item_no']] = $it;
ok($by[8]['right_code'] === 1 && $by[8]['left_code'] === 3, 'asymmetric distance vision is stored');
ok($by[9]['right_code'] === 2 && $by[9]['left_code'] === null, 'pinhole failed on the right and not assessed on the left');
ok($by[2]['right_code'] === null && $by[2]['left_code'] === null, 'an explicit blank stays null');
ok($by[3]['right_code'] === 1 && $by[3]['left_code'] === 1, 'an omitted item is left as it was');
ok(!isset($by[11]), 'an item that was never answered has no row');
$cleared = $doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [['item_no' => 8, 'right_code' => null, 'left_code' => null]]]);
$by = [];
foreach ($cleared['items'] as $it) $by[$it['item_no']] = $it;
ok($by[8]['right_code'] === null && $by[8]['left_code'] === null, 'clearing distance vision stores null, not a normal result');
$doc->assessmentSave(['patient_id' => $P, 'date' => $D, 'items' => [
    ['item_no' => 8, 'right_code' => 1, 'left_code' => 3],
    ['item_no' => 9, 'right_code' => 2, 'left_code' => null],
]]);

echo "consultation and treatment\n";
$tx = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_type', 'value' => 1]);
ok((int) $tx['visit']['treatment_type'] === 1 && (int) $tx['visit']['context'] === 2, 'eyewear is stored and regular context stays');
$doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_type', 'value' => 2]);
$doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_type', 'value' => 3]);
$tx = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_type', 'value' => '']);
ok($tx['visit']['treatment_type'] === null, 'treatment type can be cleared');
$doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_type', 'value' => 1]);
$act = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_action', 'value' => 'Glasses advised']);
$edu = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'education', 'value' => 'Return if pain increases']);
ok($act['visit']['treatment_action'] === 'Glasses advised' && $edu['visit']['education'] === 'Return if pain increases', 'action and education are stored');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'context', 'value' => 9]), 'bad context refused', 'Campaign or Regular');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'diagnosis', 'value' => 'x']), 'unknown visit field refused', 'Unknown field');

$camp = $doc->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'context', 'value' => 1]);
$camp = $doc->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'education', 'value' => 'Campaign education']);
ok((int) $camp['visit']['context'] === 1, 'a later save does not overwrite Campaign');
$back = $doc->visitGet(['patient_id' => $P, 'date' => $D]);
$backC = $doc->complaintsGet(['patient_id' => $P, 'date' => $D]);
$backA = $doc->assessmentGet(['patient_id' => $P, 'date' => $D]);
ok((int) $back['visit']['context'] === 2 && (int) $back['visit']['treatment_type'] === 1, 'reopen reads regular context and eyewear');
ok($backC['other_symptoms'] === 'Sees halos at night' && count($backC['complaints']) === 3, 'reopen reads the three complaints');
$aby = [];
foreach ($backA['items'] as $it) $aby[$it['item_no']] = $it;
ok($aby[8]['right_code'] === 1 && $aby[8]['left_code'] === 3 && $aby[9]['right_code'] === 2 && $aby[9]['left_code'] === null, 'reopen reads the asymmetric assessment');
ok((int) $backC['visit_id'] === $visitA, 'a visit_id sent by the client did not retarget the visit');

echo "worklist and register\n";
$wl = $doc->worklist(['service' => 3, 'date' => $D]);
ok($wl['available'] === true, 'worklist could be read');
$chips = $wl['rows'][(string) $P]['chips'];
$texts = array_column($chips, 'text');
ok(!in_array('Campaign', $texts, true), 'regular visit has no campaign chip');
ok(in_array('Vision < 6/60', $texts, true), 'worst assessed eye is the 6/60 band');
$vision = null;
foreach ($chips as $c) if (strpos($c['text'], 'Vision') === 0) $vision = $c;
ok($vision && $vision['cls'] === 'muted' && strpos($vision['title'], 'Left eye: Can see 6/12') !== false && strpos($vision['title'], 'not assessed') === false, 'both assessed eyes are named on the chip');
ok($wl['rows'][(string) $P4]['chips'] === [], 'a queued patient with no assessment has no vision chip');
$wl2 = $doc->worklist(['service' => 3, 'date' => $D2]);
ok(array_column($wl2['rows'][(string) $P]['chips'], 'text') === ['Campaign'], 'campaign chip only, with no invented vision');

$reg = $doc->register(['service' => 3, 'date_from' => $D, 'date_to' => $D2]);
ok($reg['available'] === true, 'register could be read');
$row = $reg['rows'][$P . '|' . $D];
ok($row['context'] === 'Regular Consultation', 'register context');
ok($row['complaints'] === 'Itchiness (RE); Blurry far vision (LE); Other symptoms: Sees halos at night (BE)', 'register complaints');
ok($row['distance_re'] === 'Cannot see 6/60' && $row['distance_le'] === 'Can see 6/12', 'register distance vision');
ok($row['pinhole_re'] === 'Failed (cannot see 6/12 with pinhole)' && $row['pinhole_le'] === null && $row['near_re'] === null && $row['near_le'] === null, 'register pinhole and near');
ok($row['treatment_type'] === 'Vision Correction Options (Eyewear)' && $row['treatment_action'] === 'Glasses advised', 'register treatment');
ok(!array_key_exists('diagnosis', $row) && !array_key_exists('outcome', $row), 'the eye register does not invent diagnosis or outcome');
ok(!isset($reg['rows'][$P . '|' . $D3]), 'a queue day with no eye row is absent rather than a zero record');
ok($reg['rows'][$P . '|' . $D2]['context'] === 'Campaign' && $reg['rows'][$P . '|' . $D2]['distance_re'] === null, 'campaign visit is a normal queue visit with no vision filled in');

echo "shared files\n";
$modal = (string) file_get_contents($ROOT . '/care/js/care-modal.js');
ok(strpos($modal, 'No principal diagnosis') !== false, 'prescription still requires a principal diagnosis');
ok(strpos($modal, "profile === 'eye'") === false, 'the shared modal does not branch on the eye profile name');
ok(strpos($modal, "getElementById('nav-eye-assess-tab')") !== false, 'the eye step is kept only when its button exists');
$page = (string) file_get_contents($ROOT . '/opd/opd-adult.php');
ok(strpos($page, "[42, 'YES'") !== false && strpos($page, "[43, 'NO'") !== false && strpos($page, "[44, 'Pas fait'") !== false, 'Dépistage Œil ids are unchanged');
ok(strpos($page, "? 'eye'") !== false, 'service 3 selects the eye profile');
$tile = (string) file_get_contents($ROOT . '/applications1x.php');
ok(strpos($tile, "care/worklist.php?service=3") !== false, 'the Eye-care tile opens the shared worklist');
$after = $host();
ok($before === $after, 'orders, evaluations, diagnoses and the patient count are unchanged');

echo "teardown\n";
eye_wipe($db);
$left = (int) $db->query("SELECT COUNT(*) FROM patients WHERE nida LIKE 'EYETEST-%'")->fetchColumn();
$visits = (int) $db->query('SELECT COUNT(*) FROM eye_visit')->fetchColumn();
ok($left === 0 && $visits === 0, 'synthetic patients and eye rows removed');
done();
