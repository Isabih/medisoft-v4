<?php
/** Controller smoke test on scratch _cancertest database. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
require_once $ROOT . '/app/models/cancer/CancerService.php';
require_once $ROOT . '/app/controllers/cancer/CancerController.php';

$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "backend_test on $name\n";
if (!preg_match('/_cancertest$/', $name)) {
    exit(2);
}

/* Minimal host tables */
$db->exec("CREATE TABLE IF NOT EXISTS services (id INT PRIMARY KEY, service VARCHAR(100)) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY, district INT, section INT, sector INT, cellule INT, village INT,
    nida VARCHAR(64), insurance_id INT, department_aff VARCHAR(50), beneficiary VARCHAR(120),
    family_name VARCHAR(80), given_name VARCHAR(80), age DATE, sex INT
) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS clientts (
    id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, service_id INT, token INT, `date` DATE, `time` TIME NULL,
    user_id INT, deleted TINYINT DEFAULT 0
) ENGINE=InnoDB");

$db->prepare('INSERT IGNORE INTO services (id, service) VALUES (?, ?)')->execute([CancerService::PREFERRED_ID, CancerService::NAME]);

$m = new ModuleMigrationModel($db, 'cancer', null, sys_get_temp_dir());
if ($m->pending()) {
    $r = $m->up('test');
    if (empty($r['ok'])) {
        fwrite(STDERR, implode("\n", $r['log']) . "\n");
        exit(1);
    }
}

$db->exec("DELETE FROM cancer_breast_us_report");
$db->exec("DELETE FROM cancer_breast_us_request");
$db->exec("DELETE FROM cancer_breast");
$db->exec("DELETE FROM cancer_hpv_lab");
$db->exec("DELETE FROM cancer_cervical_followup");
$db->exec("DELETE FROM cancer_cervical");
$db->exec("DELETE FROM cancer_visit");
$db->exec("DELETE FROM clientts WHERE client_id IN (SELECT patient_id FROM patients WHERE nida LIKE 'CANTEST-%')");
$db->exec("DELETE FROM patients WHERE nida LIKE 'CANTEST-%'");

$ins = $db->prepare("INSERT INTO patients (district, section, sector, cellule, village, nida, insurance_id, department_aff, beneficiary, family_name, given_name, age, sex)
    VALUES (0,0,0,0,0, ?, 0, '', ?, 'Cancer', 'Synthetic', '1985-01-01', 2)");
$ins->execute(['CANTEST-001', 'CervOne']);
$P = (int) $db->lastInsertId();
$ins->execute(['CANTEST-002', 'NotQueued']);
$P2 = (int) $db->lastInsertId();

$D = '2026-11-17';
$sid = CancerService::PREFERRED_ID;
$q = $db->prepare('INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES (?,?,1,?,1)');
$q->execute([$P, $sid, $D]);

$doc = new CancerController($db, 7, 'nurse');
$pharm = new CancerController($db, 8, 'pharmacist');

$g = $doc->visitGet(['patient_id' => $P, 'date' => $D]);
ok($g['visit'] === null && $g['queued'] === true && $g['can_write'] === true, 'nurse reads empty queued visit');
ok($pharm->visitGet(['patient_id' => $P, 'date' => $D])['can_write'] === false, 'pharmacist cannot write');
throws(fn () => $pharm->cervicalSave(['patient_id' => $P, 'date' => $D, 'payload' => []]), 'pharmacist save refused', 'may not record');
throws(fn () => $doc->cervicalSave(['patient_id' => $P2, 'date' => $D, 'payload' => ['service_unit' => 'opd']]), 'not queued refused', 'not in the Cancer');
throws(fn () => $doc->visitGet(['patient_id' => '0', 'date' => $D]), 'patient 0 refused', 'patient_id');
throws(fn () => $doc->worklist(['service' => 1, 'date' => $D]), 'wrong service refused', 'Not a cancer');

$cerv = $doc->cervicalSave([
    'patient_id' => $P,
    'date' => $D,
    'entry_mode' => 'voluntary',
    'service_unit' => 'wced',
    'screening_method' => 'via',
    'via_result' => 'via_minus',
    'disposition' => 'rescreen_1y',
    'next_appointment' => '2027-11-17',
    'payload' => [
        'service_unit' => 'wced',
        'past_screened' => 'no',
        'hiv_status' => 'negative',
        'screening_method' => 'via',
        'via_result' => 'via_minus',
        'disposition' => 'rescreen_1y',
        'next_appointment' => '2027-11-17',
    ],
]);
ok(!empty($cerv['cervical']['id']), 'cervical saved');
ok(empty($cerv['warnings']), 'no soft warnings when required filled');

$breast = $doc->breastSave([
    'patient_id' => $P,
    'date' => $D,
    'entry_mode' => 'voluntary',
    'service_unit' => 'opd',
    'exam_reason' => 'screening',
    'cbe_finding' => 'normal',
    'clinical_diagnosis' => 'normal',
    'disposition' => 'discharged',
    'payload' => [
        'service_unit' => 'opd',
        'hiv_status' => 'negative',
        'exam_reason' => 'screening',
        'cbe_finding' => 'normal',
        'clinical_diagnosis' => 'normal',
        'disposition' => 'discharged',
        'entry_mode' => 'voluntary',
    ],
]);
ok(!empty($breast['breast']['id']), 'breast saved');
ok(($breast['breast']['next_appointment'] ?? null) === null, 'next appointment cleared on discharged');

$hpv = $doc->hpvSave([
    'patient_id' => $P,
    'date' => $D,
    'specimen_code' => '0040/26/1',
    'sampling_method' => 'provider',
    'result' => 'positive',
    'genotypes' => ['16', '18'],
    'lab_order_id' => 999001,
    'payload' => [],
]);
ok($hpv['hpv_lab']['result'] === 'positive' && count($hpv['hpv_lab']['genotypes']) === 2, 'hpv genotypes saved');
ok((int) $hpv['hpv_lab']['lab_order_id'] === 999001, 'lab_order_id linked');

$usr = $doc->usRequestSave([
    'patient_id' => $P,
    'date' => $D,
    'rad_order_id' => 888002,
    'payload' => ['laterality' => 'left', 'indication' => ['mass' => true]],
]);
ok((int) $usr['us_request']['rad_order_id'] === 888002, 'rad_order_id linked');

$ure = $doc->usReportSave([
    'patient_id' => $P,
    'date' => $D,
    'birads' => '2',
    'payload' => ['breast_lesion' => 'no'],
]);
ok($ure['us_report']['birads'] === '2', 'birads saved');

$wl = $doc->worklist(['service' => $sid, 'date' => $D]);
ok(!empty($wl['available']) && !empty($wl['rows'][(string) $P]['chips']), 'worklist chips present');

$bundle = $doc->visitGet(['patient_id' => $P, 'date' => $D]);
ok($bundle['cervical'] && $bundle['breast'] && $bundle['hpv_lab'] && $bundle['us_request'] && $bundle['us_report'], 'full bundle loads');

done();
