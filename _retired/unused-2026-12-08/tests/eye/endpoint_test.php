<?php
/**
 * care/api/eye_worklist_extra.php and care/api/eye_register.php against the scratch DB. The endpoints
 * start with lib/bootstrap.php (login guard + the host connection); here a stand-in bootstrap supplies
 * the scratch connection and loads the real hz_clinical / host / read / respond libraries, so the endpoint
 * code under test is the shipped file, unchanged. Run migration_test.php first.
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/eye/EyeController.php';
$db = test_pdo();
echo "endpoint_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

/* ---- a temporary care/api tree with a stand-in bootstrap ---- */
$tmp = sys_get_temp_dir() . '/eye_ep_' . getmypid();
@mkdir("$tmp/care/api/lib", 0777, true); @mkdir("$tmp/app/models", 0777, true); @mkdir("$tmp/care/config", 0777, true);
foreach (['hz_clinical.php', 'eye_worklist_extra.php', 'eye_register.php'] as $f) copy("$ROOT/care/api/$f", "$tmp/care/api/$f");
foreach (['host.php', 'read.php', 'respond.php'] as $f) copy("$ROOT/care/api/lib/$f", "$tmp/care/api/lib/$f");
copy("$ROOT/care/config/eye-catalogue.json", "$tmp/care/config/eye-catalogue.json");
symlink("$ROOT/app/models/eye", "$tmp/app/models/eye");
$c = test_conf();
file_put_contents("$tmp/care/api/lib/bootstrap.php", '<?php declare(strict_types=1);
$dbh = new PDO("mysql:host=' . $c['host'] . ';port=' . ($c['port'] ?? 3306) . ';dbname=' . $c['db'] . ';charset=utf8mb4", ' . var_export($c['username'], true) . ', ' . var_export($c['password'], true) . ', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
require_once __DIR__ . "/../hz_clinical.php"; require_once __DIR__ . "/host.php"; require_once __DIR__ . "/read.php"; require_once __DIR__ . "/respond.php";');
file_put_contents("$tmp/run.php", '<?php parse_str($argv[2] ?? "", $_GET); $_SERVER["REQUEST_METHOD"] = "GET"; require $argv[1];');
$call = function (string $ep, string $q) use ($tmp): array {
    $out = shell_exec('php ' . escapeshellarg("$tmp/run.php") . ' ' . escapeshellarg("$tmp/care/api/$ep") . ' ' . escapeshellarg($q) . ' 2>&1');
    $j = json_decode((string) $out, true);
    return is_array($j) ? $j : ['_raw' => $out];
};

/* ---- fixtures ---- */
$D = '2026-10-20'; $D2 = '2026-10-21';
foreach (['eye_assessment', 'eye_complaint', 'eye_visit'] as $t) $db->exec("DELETE FROM $t");
$db->exec("DELETE FROM clientts WHERE `date` IN ('$D', '$D2')");
$db->exec("INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES (19,3,1,'$D',1),(20,3,2,'$D',1),(21,3,3,'$D',1),(22,1,4,'$D',1)");
$db->exec("INSERT IGNORE INTO patients (patient_id, family_name, age, sex) VALUES (22, 'TEST D', 50, 'M')");
$n = new EyeController($db, 7, 'nurse');
$k19 = ['patient_id' => 19, 'date' => $D]; $k20 = ['patient_id' => 20, 'date' => $D];
$n->visitSave($k19 + ['field' => 'context', 'value' => 1]);
$n->visitSave($k19 + ['field' => 'treatment_type', 'value' => 1]);
$n->visitSave($k19 + ['field' => 'treatment_action', 'value' => 'Eyewear']);
$n->visitSave($k19 + ['field' => 'education', 'value' => 'Advice']);
$n->complaintsSave($k19 + ['complaints' => [['symptom_code' => 3, 'affected_eye' => 1], ['symptom_code' => 24, 'affected_eye' => 2], ['symptom_code' => 5, 'affected_eye' => null]], 'other_symptoms' => 'Light sensitivity']);
$n->assessmentSave($k19 + ['items' => [['item_no' => 8, 'right' => 1, 'left' => 3], ['item_no' => 9, 'right' => 2], ['item_no' => 11, 'left' => 1], ['item_no' => 10, 'both' => 1]]]);
$n->visitSave($k20 + ['field' => 'education', 'value' => 'Regular visit']);   // regular, nothing else
/* an eye record whose queue row is gone (patient 20 on another day, no clientts row) */
$db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, context) VALUES (20, '$D2', 3, 1)");

echo "worklist chips\n";
$r = $call('eye_worklist_extra.php', "service=3&date=$D");
ok(($r['status'] ?? '') === 'success' && $r['available'] === true, 'status success, available');
ok(array_map('strval', array_keys($r['rows'])) === ['19'], 'only the patient with something to show gets a row (regular visit + no vision test = no chip): ' . implode(',', array_keys($r['rows'] ?? [])));
$ch = $r['rows']['19']['chips'];
ok($ch[0]['t'] === 'Campaign' && $ch[1]['t'] === 'Vision < 6/60', 'chips: Campaign, then Vision < 6/60 (the worst eye, RE) : ' . json_encode(array_column($ch, 't')));
ok(strpos($ch[1]['title'], 'both eyes assessed') !== false && strpos($ch[1]['title'], 'RE: Cannot see 6/60') !== false && strpos($ch[1]['title'], 'LE: Can see 6/12') !== false, 'the chip title names both answers');
$n->assessmentSave($k20 + ['items' => [['item_no' => 8, 'left' => 3]]]);
$r = $call('eye_worklist_extra.php', "service=3&date=$D");
$ch = $r['rows']['20']['chips'];
ok(count($ch) === 1 && $ch[0]['t'] === 'Vision 6/12 +' && strpos($ch[0]['title'], 'left eye only, right not assessed') !== false, 'one eye assessed: chip says so (right not assessed), not a guess for the other eye');
ok(!isset($r['rows']['21']) && !isset($r['rows']['22']), 'queued patient with no eye record, and patient of another service: no chips');
$r = $call('eye_worklist_extra.php', "service=3&date=2026-01-01"); ok($r['status'] === 'success' && (array) $r['rows'] === [], 'a day with nothing recorded: empty, available');
$r = $call('eye_worklist_extra.php', "service=9&date=$D"); ok($r['status'] === 'error', 'a non eye-care service is refused');
$r = $call('eye_worklist_extra.php', "service=3&date=20-10-2026"); ok($r['status'] === 'error', 'a bad date is refused');

echo "register\n";
$r = $call('eye_register.php', "service=3&date_from=$D&date_to=$D");
ok(($r['status'] ?? '') === 'success' && $r['available'] === true, 'status success, available');
ok(array_keys($r['rows']) === ['19|' . $D, '20|' . $D, '21|' . $D] || count($r['rows']) === 3, 'one entry per queue visit of service 3 (3), not the other service, not the orphan record: ' . implode(',', array_keys($r['rows'])));
$x = $r['rows']['19|' . $D];
ok($x['recorded'] === true && $x['context'] === 'Campaign' && $x['treatment_type'] === 'Vision correction options (eyewear)' && $x['action'] === 'Eyewear' && $x['education'] === 'Advice', 'visit 19: recorded, Campaign, treatment type, action, education');
ok(array_column($x['complaints'], 'code') === [3, 5, 24] && $x['complaints'][0]['eye'] === 'RE' && $x['complaints'][1]['eye'] === null && $x['complaints'][2]['eye'] === 'LE', 'complaints with eye (a tick with no eye stays null): ' . json_encode($x['complaints']));
ok($x['other_symptoms'] === 'Light sensitivity', 'other symptoms text');
ok($x['distance']['right']['code'] === 1 && $x['distance']['right']['label'] === 'Cannot see 6/60' && $x['distance']['left']['code'] === 3, 'distance vision RE / LE with code and label');
ok($x['pinhole']['right']['label'] === 'Failed (cannot see 6/12 with pinhole)' && $x['pinhole']['left'] === null, 'pinhole RE failed, LE null (not assessed)');
ok($x['near']['right'] === null && $x['near']['left']['code'] === 1, 'near vision: RE null, LE N8');
ok($x['glasses']['right']['code'] === 1 && $x['glasses']['left']['code'] === 1, 'glasses test answered once for both eyes (item 10 via both)');
ok($x['assessed'] === 4, 'four questions answered of 11');
$y = $r['rows']['20|' . $D];
ok($y['recorded'] === true && $y['context'] === 'Regular consultation' && $y['complaints'] === [] && $y['distance']['left']['code'] === 3 && $y['distance']['right'] === null, 'visit 20: regular, no complaint ticked ([] = a fact on a recorded visit), LE assessed only');
$z = $r['rows']['21|' . $D];
ok($z['recorded'] === false && $z['complaints'] === null && $z['distance'] === null && $z['context'] === null && $z['assessed'] === null && $z['treatment_type'] === null, 'visit 21: no eye record, every value null (unknown), not [] or 0');
$r2 = $call('eye_register.php', "service=3&date_from=$D2&date_to=$D2");
ok(count($r2['rows']) === 0, 'an eye record whose queue row is gone is not listed in the register');
$r3 = $call('eye_register.php', "service=9&date_from=$D&date_to=$D"); ok($r3['status'] === 'error', 'a non eye-care service is refused');
$r3 = $call('eye_register.php', "service=3&date_from=$D&date_to=2025-01-01"); ok($r3['status'] === 'error', 'dates out of order refused');
$r3 = $call('eye_register.php', "service=3&date_from=2026-01-01&date_to=2026-12-31"); ok($r3['status'] === 'error', 'more than 92 days refused');

echo "tables not installed: unknown, never zero\n";
$db->exec('RENAME TABLE eye_assessment TO zz_eye_assessment, eye_complaint TO zz_eye_complaint, eye_visit TO zz_eye_visit');
try {
    $r = $call('eye_register.php', "service=3&date_from=$D&date_to=$D");
    ok($r['status'] === 'success' && $r['available'] === false, 'register: available=false');
    $all = true; foreach ($r['rows'] as $row) foreach (['complaints', 'distance', 'context', 'assessed', 'treatment_type'] as $f) if ($row[$f] !== null) $all = false;
    ok($all && count($r['rows']) === 3, 'register: every eye value null (unknown), the three visits still listed');
    $r = $call('eye_worklist_extra.php', "service=3&date=$D");
    ok($r['status'] === 'success' && $r['available'] === false && (array) $r['rows'] === [], 'worklist: available=false and no chips');
} finally {
    $db->exec('RENAME TABLE zz_eye_assessment TO eye_assessment, zz_eye_complaint TO eye_complaint, zz_eye_visit TO eye_visit');
}
ok((int) $db->query('SELECT COUNT(*) FROM eye_visit')->fetchColumn() === 3, 'tables restored');
/* cleanup of the temp tree */
exec('rm -rf ' . escapeshellarg($tmp));
done();
