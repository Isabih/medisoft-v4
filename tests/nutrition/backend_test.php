<<<<<<< HEAD
<?php
/**
 * Nutrition backend tests (scratch DB <dev>_nuttest only; run migration_test.php first). Drives the controller
 * the endpoints use, through the requirements' end-to-end scenario (Phase 6) plus the edge cases:
 *   referral from OPD -> referred, not enrolled -> enrolment links it; a child in Malnutrition with two
 *   follow-ups Moderate -> Normal; host vitals reused, a conflicting value refused; an RUTF distribution on a live
 *   dispensing (duplicate / other patient / cancelled refused; stock untouched); FBF Women month with the ANC / FP /
 *   transferred conditions and monthly uniqueness; FBF Children eligibility; growth monitoring (premature, three
 *   visits, corrected age, chart); discharge and re-enrolment; due / overdue / defaulters; reports; roles; bad input;
 *   host tables unchanged by the module (checksums); no write to `appointement`.
 * Fixtures (test patients, a test RUTF product, test orders, vitals) are created in the scratch DB only.
 * Usage: php tests/nutrition/backend_test.php
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/nutrition/NutritionController.php';
require_once $ROOT . '/app/models/nutrition/NutritionSelftestModel.php';
$db = test_pdo();
$today = date('Y-m-d');
$ago = fn(int $d) => date('Y-m-d', strtotime("-$d days"));
$ahead = fn(int $d) => date('Y-m-d', strtotime("+$d days"));
$nurse = new NutritionController($db, 1, 'nurse');
$pharm = new NutritionController($db, 2, 'pharmacist');

section('fixtures (scratch only)');
foreach (['nut_growth_visit', 'nut_growth', 'nut_referral', 'nut_fbf_month', 'nut_distribution', 'nut_followup', 'nut_anthro', 'nut_enrolment'] as $t) $db->exec("DELETE FROM `$t`");
$mkPatient = function (string $given, int $sex, string $dob) use ($db): int {
    $db->prepare("INSERT INTO patients (given_name, family_name, sex, age, district, section, sector, cellule, village, nida, insurance_id, department_aff, beneficiary, father_name, mother_name)
                  VALUES (?, 'NutTest', ?, ?, 0, 0, 0, 0, 0, ?, 0, '', '', 'Test Father', 'Test Mother')")->execute([$given, $sex, $dob, 'NUTTEST-' . uniqid('', true)]);
    return (int) $db->lastInsertId();
};
$child = $mkPatient('Malnutrition Child', 1, date('Y-m-d', strtotime('-18 months')));
$child30 = $mkPatient('Older Child', 2, date('Y-m-d', strtotime('-30 months')));
$baby = $mkPatient('Growth Baby', 2, date('Y-m-d', strtotime('-9 months')));
$woman = $mkPatient('Fbf Woman', 2, '1998-01-01');
$adult = $mkPatient('Opd Adult', 1, '1990-01-01');
$noDob = $mkPatient('No Dob', 1, '');
$db->exec("INSERT INTO products (description, type, full_desc, code, qtty, unit_price) VALUES ('RUTF PLUMPY NUT TEST', 'med', 'test', 'NUTTEST', 500, 100)");
$rutf = (int) $db->lastInsertId();
$mkOrder = function (int $pid, int $item, string $date, float $qty, int $deleted = 0) use ($db): int {
    $db->prepare("INSERT INTO orders (client_id, item, type, unityp, period, quantity, `date`, deleted, done, status) VALUES (?, ?, 'med', 100, '', ?, ?, ?, 2, '1')")
       ->execute([(string) $pid, (string) $item, $qty, $date, $deleted]);
    return (int) $db->lastInsertId();
};
$vital = function (int $pid, string $date, int $id, float $v) use ($db) {
    $db->prepare('INSERT INTO vital_sign (patient_id, vital_id, `value`, `date`, user_id, service) VALUES (?, ?, ?, ?, 1, 18)')->execute([$pid, $id, $v, $date]);
};
$o1 = $mkOrder($child, $rutf, $today, 14);
$o2 = $mkOrder($adult, $rutf, $today, 7);
$o3 = $mkOrder($child, $rutf, $today, 3, 1);
$vital($child, $today, 3, 10.8); $vital($child, $today, 2, 82.0); $vital($child, $today, 27, 13.6);
/* reception queue today for the Nutrition service (as reception writes it): four live rows, one cancelled */
$queue = function (int $pid, string $time, int $deleted = 0) use ($db, $today) {
    $db->prepare('INSERT INTO clientts (client_id, service_id, token, `date`, `time`, user_id, deleted) VALUES (?, 18, 1, ?, ?, 1, ?)')
       ->execute([$pid, $today, "$today $time", $deleted]);
};
$queue($child, '08:05:00'); $queue($adult, '08:10:00'); $queue($baby, '08:20:00'); $queue($woman, '08:30:00'); $queue($child30, '08:40:00', 1);
ok($child > 0 && $rutf > 0 && $o1 > 0, "test patients #$child #$child30 #$baby #$woman #$adult, product #$rutf, orders #$o1 #$o2 #$o3(cancelled)");
$checksum = function () use ($db) {
    $out = [];
    foreach (['orders', 'products', 'patients', 'clientts', 'vital_sign', 'services'] as $t) $out[$t] = $db->query("CHECKSUM TABLE `$t`")->fetch()['Checksum'];
    return $out;
};
$before = $checksum();

section('reads');
$c = $nurse->catalogue();
ok($c['ok'] && $c['service_id'] === 18 && count($c['products']) >= 1 && $c['can_write'], 'catalogue: service 18 by name, the test RUTF product listed, nurse can write');
ok($pharm->catalogue()['can_write'] === false, 'pharmacist cannot write');
$a = $nurse->assess(['patient_id' => $child, 'date' => $today]);
ok($a['ok'] && $a['host_vitals']['weight'] === 10.8 && $a['assessment']['bmi'] !== null, 'assess with no measurement sent: host vitals of the day are used');
ok($a['ok'] && $a['patient']['sex'] === 1 && $a['patient']['age_days'] > 500 && $a['assessment']['whz'] !== null, "assess returns the age and sex it computed for (W/H {$a['assessment']['whz']})");
$a = $nurse->assess(['patient_id' => $noDob, 'weight' => 10, 'height' => 80, 'recumbent' => 1]);
ok($a['ok'] && $a['assessment']['waz'] === null && $a['assessment']['whz'] !== null, 'no date of birth: only W/L, flagged');
ok($nurse->assess(['patient_id' => 'abc'])['ok'] === false && $nurse->assess(['patient_id' => 99999999])['code'] === 'state', 'bad / unknown patient refused');
ok($nurse->assess(['patient_id' => $child, 'weight' => 900])['ok'] === false, 'weight out of range refused');

section('roles');
$r = $pharm->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($r['ok'] === false && $r['http'] === 403, 'pharmacist: 403 on enrolment');
ok($pharm->referralSave(['patient_id' => $child])['http'] === 403 && $pharm->programme()['ok'], 'pharmacist: 403 on referral, reads allowed');

section('referral (§2.7): never an enrolment by itself');
$r = $nurse->referralSave(['patient_id' => $adult, 'referred_from_service' => 1, 'referral_date' => $today, 'weight' => 48, 'height' => 175, 'notes' => 'Weight loss, TB contact']);
ok($r['ok'] && $r['assessment']['dx_bmi'] === 'Underweight' && $r['assessment']['deg_overall'] === 'Severe', 'OPD referral of an adult: BMI 15.7 Underweight / Severe, computed on the server');
ok(!$db->query("SELECT COUNT(*) FROM nut_enrolment WHERE patient_id = $adult")->fetchColumn(), 'no enrolment created');
$r = $nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'recumbent' => 1, 'notes' => 'IMCI: weight faltering']);
ok($r['ok'], 'PCIME referral of the child');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $today, 'weight' => 9, 'height' => 81])['error'] === 'Clinical notes are required', 'clinical notes required');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 424242, 'referral_date' => $today, 'weight' => 9, 'height' => 81, 'notes' => 'x'])['ok'] === false, 'unknown referring service refused');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $ahead(2), 'weight' => 9, 'height' => 81, 'notes' => 'x'])['ok'] === false, 'future referral date refused');
$p = $nurse->programme();
ok($p['counts']['referred'] === 2 && count($p['active']) === 0, 'programme: 2 referred, not enrolled');

section('enrolment (§2.2)');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 7, 'arm' => 3])['error'] === 'FBF Women is for female patients', 'FBF Women refused for a boy');
ok(strpos($nurse->enrolmentSave(['patient_id' => $child30, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 2])['error'], 'FBF Children is up to 24 months') === 0, 'FBF Children refused at 30 months without disability');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => '1 OR 1=1'])['error'] === 'Choose the programme', 'arm must be a catalogue code');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ahead(1), 'referred_from_service' => 7, 'arm' => 1])['ok'] === false, 'future entry date refused');
$e = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 7, 'arm' => 1, 'has_disability' => '0',
                            'guardian_name' => 'should be dropped', 'lmp' => '2026-01-01', 'father_name' => 'Test Father']);
ok($e['ok'] && $e['enrolment']['guardian_name'] === null && $e['enrolment']['lmp'] === null && (int) $e['enrolment']['has_disability'] === 0, 'Malnutrition episode opened; FBF Women fields stored as NULL');
$eid = $e['id'];
ok((int) $db->query("SELECT COUNT(*) FROM nut_referral WHERE patient_id = $child AND enrolment_id = $eid")->fetchColumn() === 1, 'the pending referral is linked to the episode');
$r = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($r['ok'] === false && $r['http'] === 409, 'second open episode refused (409)');
$r = $nurse->enrolmentSave(['id' => $eid, 'patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 1, 'arm' => 1, 'mother_name' => 'Edited Mother']);
ok($r['ok'] && $r['enrolment']['mother_name'] === 'Edited Mother' && (int) $r['enrolment']['referred_from_service'] === 1, 'episode edited');
ok($nurse->enrolmentSave(['id' => $eid, 'patient_id' => $adult, 'entered_on' => $today, 'referred_from_service' => 1, 'arm' => 1])['ok'] === false, 'episode of another patient cannot be edited through this one');

section('malnutrition follow-up (§2.3): Moderate -> Normal');
$base = ['enrolment_id' => $eid, 'test_hiv' => '0', 'screening_tb' => '0', 'oedema' => '0', 'recumbent' => '1'];
ok($nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 9.3])['error'] === 'Height is required (or record it in the Vitals step)', 'height required when no host vitals that day');
ok($nurse->followupSave(['enrolment_id' => $eid, 'visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'oedema' => '0', 'screening_tb' => '0'])['error'] === 'Test HIV is required', 'Test HIV required');
ok($nurse->followupSave(['enrolment_id' => $eid, 'visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'test_hiv' => '0', 'screening_tb' => '0'])['error'] === 'Oedema is required (0 when none)', 'oedema required');
ok($nurse->followupSave($base + ['visit_date' => $ago(20), 'weight' => 9.3, 'height' => 81.5])['error'] === 'The visit is before the date of entry', 'visit before entry refused');
ok($nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'next_rdv' => $ago(15)])['ok'] === false, 'next RDV before the visit refused');
$f1 = $nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 8.8, 'height' => 81.5, 'muac' => 12.3, 'next_rdv' => $ago(7), 'product_item' => $rutf, 'counselling' => 'Feeding advice']);
ok($f1['ok'] && $f1['assessment']['deg_overall'] === 'Moderate' && $f1['followup']['degree'] === 'Moderate' && $f1['assessment']['source'] === 'entered',
   "visit 1: {$f1['assessment']['dx_overall']} (Moderate), diagnosis / degree defaulted to the computed ones");
ok(in_array('moderate', array_column($f1['assessment']['flags'], 'level'), true), 'visit 1: MUAC 12.3 flagged moderate');
$r = $nurse->followupSave($base + ['visit_date' => $today, 'weight' => 11.5, 'height' => 82]);
ok($r['ok'] === false && strpos($r['error'], 'differs from the Weight recorded in Vitals') !== false, 'a weight different from today\'s host vitals is refused (no conflicting copy)');
$f2 = $nurse->followupSave($base + ['visit_date' => $today, 'next_rdv' => $ahead(3), 'diagnosis' => 'Recovered', 'degree' => 'Normal']);
ok($f2['ok'] && $f2['assessment']['source'] === 'host' && (float) $nurse->patientRecord(['patient_id' => $child])['anthro'][2]['weight'] === 10.8,
   'visit 2 with no measurement sent: weight / height / MUAC taken from the host vitals (source host)');
ok($f2['assessment']['deg_overall'] === 'Normal' && $f2['followup']['diagnosis'] === 'Recovered', "visit 2: {$f2['assessment']['dx_overall']} (Normal)");
$f2b = $nurse->followupSave(array_merge($base, ['visit_date' => $today, 'next_rdv' => $ahead(3), 'oedema' => '1']));
ok($f2b['replaced'] && $f2b['id'] === $f2['id'] && (int) $db->query("SELECT COUNT(*) FROM nut_followup WHERE enrolment_id = $eid")->fetchColumn() === 2, 'same day again: replaced, still 2 visits');
ok((int) $db->query("SELECT COUNT(*) FROM nut_anthro WHERE enrolment_id = $eid")->fetchColumn() === 2, 'the replaced visit\'s measurement row was removed with it');
$bad = $db->query("SELECT prod_id FROM products WHERE prod_id <> $rutf AND UPPER(description) NOT LIKE '%RUTF%' LIMIT 1")->fetchColumn();
ok($nurse->followupSave($base + ['visit_date' => $today, 'product_item' => $bad])['error'] === 'Product given must be a nutrition product of the host product list', 'a non-nutrition product is refused');

section('distribution ledger (§2.4, D6)');
$stockBefore = $db->query("SELECT qtty FROM products WHERE prod_id = $rutf")->fetchColumn();
$d = $nurse->dispensings(['patient_id' => $child]);
ok($d['ok'] && count($d['orders']) === 1 && (int) $d['orders'][0]['order_id'] === $o1, 'the child\'s live RUTF dispensing is offered; the cancelled one is not');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'criteria_code' => 3])['error'] === 'Purchased under is required', 'funder required');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 2])['error'] === 'Met criteria is required', 'criteria required');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => 99999999, 'funder' => 2, 'criteria_code' => 3])['ok'] === false, 'no such order refused');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o2, 'funder' => 2, 'criteria_code' => 3])['error'] === 'That dispensing is for another patient', 'another patient\'s order refused');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o3, 'funder' => 2, 'criteria_code' => 3])['error'] === 'That dispensing was cancelled', 'cancelled order refused');
$nonNut = $db->query("SELECT order_id FROM orders WHERE type = 'med' AND item IN (SELECT prod_id FROM products WHERE UPPER(description) NOT REGEXP 'RUTF|PLUMPY|FBF|CSB|ONGERA|MNP|MILK|LAIT|F-?75|F-?100|RESOMAL|SOSOMA') LIMIT 1")->fetchColumn();
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $nonNut, 'funder' => 2, 'criteria_code' => 3])['ok'] === false, 'a dispensing of a non-nutrition product refused');
$r = $nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 2, 'criteria_code' => 3, 'tracnet' => 'TRAC-001']);
ok($r['ok'], 'RUTF distribution recorded (MCCH, Moderate acute malnutrition)');
$row = $db->query("SELECT * FROM nut_distribution WHERE order_id = $o1")->fetch();
ok((int) $row['product_id'] === $rutf && (float) $row['quantity'] === 14.0 && $row['dist_date'] === $today, 'product, quantity and date copied from the host order');
$r = $nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 1, 'criteria_code' => 2]);
ok($r['ok'] === false && $r['http'] === 409, 'the same hand-out a second time refused (409): one hand-out, one ledger row');
ok($db->query("SELECT qtty FROM products WHERE prod_id = $rutf")->fetchColumn() === $stockBefore, 'stock not moved by the ledger (the host dispensing is the only movement)');
$rec = $nurse->patientRecord(['patient_id' => $child]);
ok((int) $rec['distributions'][0]['dispensed'] === 1 && (int) $rec['distributions'][0]['invoiced'] === 0, 'dispensed / invoiced read live from the host order');

section('FBF Women (§2.5)');
ok($nurse->enrolmentSave(['patient_id' => $woman, 'entered_on' => $today, 'referred_from_service' => 2, 'arm' => 3, 'breastfed' => 2])['error'] === 'How many twins? is required', 'twins: how many required');
$w = $nurse->enrolmentSave(['patient_id' => $woman, 'entered_on' => $ago(30), 'referred_from_service' => 2, 'arm' => 3, 'breastfed' => 2, 'twins_count' => 2,
                            'guardian_name' => 'Test Husband', 'birth_order' => 3, 'delivery_date' => $ago(45), 'distance_hf_min' => 45]);
ok($w['ok'] && (int) $w['enrolment']['twins_count'] === 2, 'FBF Women episode opened');
$wid = $w['id'];
$month = date('Y-m');
$mb = ['enrolment_id' => $wid, 'month_label' => $month, 'visit_date' => $today, 'weight' => 52, 'height' => 160, 'muac' => 22, 'oedema' => '0'];
ok($nurse->fbfSave($mb + ['malnourished' => '1'])['error'] === 'Transferred? is required when malnourished', 'transferred required when malnourished');
ok($nurse->fbfSave($mb + ['anc1' => '1'])['error'] === 'ANC 1 date is required', 'ANC date required when ANC done');
ok($nurse->fbfSave($mb + ['fp_using' => '1', 'fp_method' => 'Something'])['error'] === 'Family planning method is required', 'FP method must be one of the list');
ok($nurse->fbfSave(['visit_date' => $ago(40)] + $mb)['ok'] === false, 'visit date outside the month refused');
$m1 = $nurse->fbfSave($mb + ['malnourished' => '0', 'anc1' => '1', 'anc1_date' => '2026-04-01', 'fp_using' => '1', 'fp_method' => 'Implant', 'fbf_packets' => 4, 'rutf_qty' => 0,
                            'mebendazole' => '1', 'foods_rutf' => 1]);
ok($m1['ok'] && $m1['assessment']['dx_bmi'] === 'Normal', 'month saved; BMI 20.3 Normal');
$row = $db->query("SELECT * FROM nut_fbf_month WHERE id = {$m1['id']}")->fetch();
ok($row['mebendazole'] === null && $row['foods_rutf'] === null && $row['anc1_date'] === '2026-04-01' && $row['fp_method'] === 'Implant', 'children-only fields stored NULL on the women arm');
$m2 = $nurse->fbfSave($mb + ['fbf_packets' => 5]);
ok($m2['replaced'] && (int) $db->query("SELECT COUNT(*) FROM nut_fbf_month WHERE enrolment_id = $wid")->fetchColumn() === 1, 'same month again: replaced (one row per month)');
ok($nurse->fbfSave(['enrolment_id' => $eid, 'month_label' => $month])['error'] === 'Monthly monitoring is for the FBF programmes', 'monthly form refused on the Malnutrition arm');

section('FBF Children (§2.6)');
$c2 = $nurse->enrolmentSave(['patient_id' => $child30, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 2, 'has_disability' => '1', 'distance_hf_min' => 20]);
ok($c2['ok'], 'FBF Children episode at 30 months with a disability (up to 59)');
$cm = $nurse->fbfSave(['enrolment_id' => $c2['id'], 'month_label' => $month, 'visit_date' => $today, 'weight' => 11, 'height' => 88, 'recumbent' => '0', 'head_circ' => 47,
                       'oedema' => '0', 'mebendazole' => '1', 'vitamin_a' => '1', 'vaccines_complete' => '0', 'foods_csb' => 1, 'foods_milk' => 0, 'fbf_packets' => 2, 'anc1' => '1']);
ok($cm['ok'] && $cm['assessment']['hcz'] !== null && $cm['assessment']['whz'] !== null, 'children month: W/H and HC/A computed');
$row = $db->query("SELECT * FROM nut_fbf_month WHERE id = {$cm['id']}")->fetch();
ok($row['anc1'] === null && (int) $row['foods_csb'] === 1 && (int) $row['foods_milk'] === 0 && (int) $row['vaccines_complete'] === 0, 'women-only fields NULL; foods and vaccines stored');

section('growth monitoring (§2.8)');
ok($nurse->growthSave(['patient_id' => $adult, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 3, 'birth_height' => 49])['error'] === 'Growth monitoring is for children under 5', 'adult refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 4])['ok'] === false, 'premature without gestational age refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 1])['error'] === 'GMFCS level is required for cerebral palsy', 'CP without GMFCS refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 12, 'birth_height' => 44])['ok'] === false, 'birth weight 12 kg refused');
$g = $nurse->growthSave(['patient_id' => $baby, 'mother' => 'Test Mother', 'father' => 'Test Father', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 4, 'ga_weeks' => 34, 'gmfcs' => 3]);
ok($g['ok'] && (int) $g['growth']['ga_weeks'] === 34 && $g['growth']['gmfcs'] === null, 'premature child registered (GMFCS dropped: not CP)');
$gv = ['growth_id' => $g['id'], 'recumbent' => '1', 'oedema' => '0', 'breastfeeding' => '1', 'exclusive_bf' => '0', 'vita_deworm_6m' => '1', 'mnp_monthly' => '1', 'milk_substitute' => '0',
       'vitamin_a' => '0', 'mebendazole' => '0', 'mnp' => '1', 'foods_ongera' => 1];
ok($nurse->growthVisitSave($gv + ['visit_date' => $ago(120), 'weight' => 5, 'height' => 60])['error'] === 'Head circumference is required', 'head circumference required');
ok($nurse->growthVisitSave(array_diff_key($gv, ['mnp' => 1]) + ['visit_date' => $ago(120), 'weight' => 5, 'height' => 60, 'head_circ' => 40])['error'] === 'MNP/Ongera given is required', 'treatment yes/no required');
$okv = 0;
foreach ([[120, 5.4, 60.5, 40.5], [60, 6.6, 64.5, 42.0], [0, 7.4, 68.0, 43.5]] as [$d, $wt, $ht, $hc]) {
    $r = $nurse->growthVisitSave($gv + ['visit_date' => $ago($d), 'weight' => $wt, 'height' => $ht, 'head_circ' => $hc]);
    $okv += $r['ok'] && $r['assessment']['hcz'] !== null ? 1 : 0;
}
ok($okv === 3, 'three growth visits saved with HC/A computed');
$v = $db->query("SELECT corrected_age_days FROM nut_growth_visit WHERE growth_id = {$g['id']} AND visit_date = '$today'")->fetchColumn();
$age = NutritionRules::ageDays(NutritionRules::dob(date('Y-m-d', strtotime('-9 months'))), $today);
ok((int) $v === $age - 42, "corrected age = age - (40 - 34) weeks ($v days)");
$ch = $nurse->chart(['patient_id' => $baby, 'index' => 'wfa']);
ok($ch['ok'] && count($ch['points']) === 3 && count($ch['curves']) >= 24 && $ch['sex'] === 2, 'chart W/A: 3 points, WHO curves for a girl');
$ch = $nurse->chart(['patient_id' => $baby, 'index' => 'hcfa']);
ok($ch['ok'] && count($ch['points']) === 3, 'chart HC/A: 3 points');
$ch = $nurse->chart(['patient_id' => $child, 'index' => 'wfh']);
ok($ch['ok'] && $ch['x_label'] === 'Length (cm)' && count($ch['points']) >= 2, 'chart W/L for the under-2 child');
ok($nurse->chart(['patient_id' => $baby, 'index' => 'zzz'])['ok'] === false, 'unknown chart index refused');
ok(count($nurse->growthRegister()['growth']) === 1, 'growth register lists the child');

section('programme lists (due / overdue / defaulters)');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ago(20) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
$p = $nurse->programme();
$byPid = array_column($p['active'], null, 'patient_id');
ok($byPid[$child]['due'] === 'defaulter' && $byPid[$child]['days_overdue'] === 20, 'RDV 20 days ago (> 14): defaulter');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ago(3) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
ok(array_column($nurse->programme()['active'], null, 'patient_id')[$child]['due'] === 'overdue', 'RDV 3 days ago: overdue');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ahead(3) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
$p = $nurse->programme();
ok(array_column($p['active'], null, 'patient_id')[$child]['due'] === 'due' && $p['counts']['due'] >= 1, 'RDV in 3 days: due');
ok($p['counts']['arm']['1'] === 1 && $p['counts']['arm']['2'] === 1 && $p['counts']['arm']['3'] === 1 && $p['counts']['referred'] === 1, 'counts: one per arm, the adult still referred');
ok(array_column($p['active'], null, 'patient_id')[$child]['severe'] === true, 'oedema + at the last measurement: severe flag');
$x = $nurse->worklistExtra(['ids' => "$child,$adult,$woman"]);
$xp = (array) $x['patients'];
ok($xp[$child]['enrolled'] && $xp[$child]['arm'] === 1 && !empty($xp[$adult]['referred']) && $xp[$woman]['arm'] === 3, 'worklist chips data: arm, referred');

section('received today (reception queue) and registering within the module');
$p = $nurse->programme();
$arr = array_column($p['arrivals'], null, 'patient_id');
ok(count($p['arrivals']) === 4 && !isset($arr[$child30]), "4 patients received today; the cancelled queue row is not listed");
ok(array_column($p['arrivals'], 'patient_id') === [$child, $adult, $baby, $woman], 'listed in queue order');
ok($arr[$child]['status'] === 'enrolled' && (int) $arr[$child]['arm'] === 1 && $arr[$woman]['status'] === 'enrolled' && (int) $arr[$woman]['arm'] === 3, 'enrolled arrivals carry their arm');
ok($arr[$adult]['status'] === 'referred' && $arr[$baby]['status'] === 'not_enrolled', 'the referred adult and the not-enrolled baby are told apart');
ok($p['counts']['arrivals'] === 4 && $p['counts']['arrivals_to_enrol'] === 2, 'counts: 4 received, 2 to enrol');
ok(!$db->query("SELECT COUNT(*) FROM nut_enrolment WHERE patient_id IN ($adult, $baby)")->fetchColumn(), 'being received never enrols anyone by itself');
ok($arr[$child]['last'] !== null && $arr[$child]['closed'] === false && $arr[$child]['age_days'] > 500, 'last measurement, open encounter and age shown');
$r = $nurse->enrolmentSave(['patient_id' => $baby, 'entered_on' => $today, 'referred_from_service' => 18, 'arm' => 2, 'has_disability' => '0']);
ok($r['ok'], 'a received patient registered in the programme from within it (FBF Children, referred from Nutrition itself)');
ok(array_column($nurse->programme()['arrivals'], null, 'patient_id')[$baby]['status'] === 'enrolled', 'that arrival now shows enrolled');
ok($pharm->programme()['can_write'] === false && $nurse->programme()['can_write'] === true, 'the page is told who may register');
$db->exec("UPDATE nut_enrolment SET status = 2, open_key = NULL, discharge_status = 2, discharge_date = '$today', discharge_diagnosis = 'test', discharge_degree = 'Normal' WHERE patient_id = $baby");

section('discharge and re-enrolment');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Best'])['ok'] === false, 'degree must be Severe / Moderate / Normal');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $ago(30), 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Normal'])['ok'] === false, 'discharge before entry refused');
$r = $nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Normal']);
ok($r['ok'] && !$nurse->patientRecord(['patient_id' => $child])['open'], 'discharged (phase out)');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'x', 'discharge_degree' => 'Normal'])['http'] === 409, 'discharging twice refused');
ok($nurse->followupSave($base + ['visit_date' => $today])['http'] === 409, 'no visit on a discharged episode');
$re = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($re['ok'] && $re['id'] !== $eid, 'a new episode after discharge');

section('reports');
$from = $ago(60);
$rd = $nurse->report(['kind' => 'distribution', 'from' => $from, 'to' => $today]);
ok($rd['ok'] && count($rd['summary']) === 1 && (float) $rd['summary'][0]['quantity'] === 14.0 && (int) $rd['summary'][0]['beneficiaries'] === 1 && (int) $rd['summary'][0]['funder'] === 2,
   'Distribution Report: product x funder x criteria, quantity 14, 1 beneficiary');
ok(count($nurse->report(['kind' => 'register', 'from' => $from, 'to' => $today])['rows']) === 5, 'register: 5 episodes entered or discharged in the period (incl. the one registered from Today\'s arrivals)');
ok(count($nurse->report(['kind' => 'fbf', 'from' => $from, 'to' => $today])['rows']) === 2, 'FBF monthly: 2 months (women + children)');
ok(count($nurse->report(['kind' => 'growth', 'from' => $ago(200), 'to' => $today])['rows']) === 3, 'growth summary: 3 visits');
ok($nurse->report(['kind' => 'nope'])['ok'] === false, 'unknown report refused');
$rd = $nurse->report(['kind' => 'distribution', 'from' => $today, 'to' => $from]);
ok($rd['from'] === $from, 'period swapped when given backwards');

section('host tables and the selftest');
$after = $checksum();
foreach ($before as $t => $cs) ok($after[$t] === $cs, "host table $t unchanged by the module");
$hits = 0;
foreach (array_merge(glob($ROOT . '/app/*/nutrition/*.php'), glob($ROOT . '/app/api/nutrition/*.php'), [$ROOT . '/care/js/nut-modal.js', $ROOT . '/care/js/nut-app.js']) as $f) {
    $hits += preg_match('/appointement/i', (string) file_get_contents($f));
}
ok($hits === 0, 'no nutrition file mentions the host `appointement` table');
$st = (new NutritionSelftestModel($db))->run();
ok($st['summary']['FAIL'] === 0, "selftest on the scratch DB: {$st['summary']['PASS']} PASS, {$st['summary']['WARN']} WARN, {$st['summary']['FAIL']} FAIL");
foreach ($st['lines'] as $l) if ($l[0] !== 'PASS') echo "     {$l[0]} {$l[1]}\n";

done();
=======
<?php
/**
 * Nutrition backend tests (scratch DB <dev>_nuttest only; run migration_test.php first). Drives the controller
 * the endpoints use, through the requirements' end-to-end scenario (Phase 6) plus the edge cases:
 *   referral from OPD -> referred, not enrolled -> enrolment links it; a child in Malnutrition with two
 *   follow-ups Moderate -> Normal; host vitals reused, a conflicting value refused; an RUTF distribution on a live
 *   dispensing (duplicate / other patient / cancelled refused; stock untouched); FBF Women month with the ANC / FP /
 *   transferred conditions and monthly uniqueness; FBF Children eligibility; growth monitoring (premature, three
 *   visits, corrected age, chart); discharge and re-enrolment; due / overdue / defaulters; reports; roles; bad input;
 *   host tables unchanged by the module (checksums); no write to `appointement`.
 * Fixtures (test patients, a test RUTF product, test orders, vitals) are created in the scratch DB only.
 * Usage: php tests/nutrition/backend_test.php
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/nutrition/NutritionController.php';
require_once $ROOT . '/app/models/nutrition/NutritionSelftestModel.php';
$db = test_pdo();
$today = date('Y-m-d');
$ago = fn(int $d) => date('Y-m-d', strtotime("-$d days"));
$ahead = fn(int $d) => date('Y-m-d', strtotime("+$d days"));
$nurse = new NutritionController($db, 1, 'nurse');
$pharm = new NutritionController($db, 2, 'pharmacist');

section('fixtures (scratch only)');
foreach (['nut_growth_visit', 'nut_growth', 'nut_referral', 'nut_fbf_month', 'nut_distribution', 'nut_followup', 'nut_anthro', 'nut_enrolment'] as $t) $db->exec("DELETE FROM `$t`");
$mkPatient = function (string $given, int $sex, string $dob) use ($db): int {
    $db->prepare("INSERT INTO patients (given_name, family_name, sex, age, district, section, sector, cellule, village, nida, insurance_id, department_aff, beneficiary, father_name, mother_name)
                  VALUES (?, 'NutTest', ?, ?, 0, 0, 0, 0, 0, ?, 0, '', '', 'Test Father', 'Test Mother')")->execute([$given, $sex, $dob, 'NUTTEST-' . uniqid('', true)]);
    return (int) $db->lastInsertId();
};
$child = $mkPatient('Malnutrition Child', 1, date('Y-m-d', strtotime('-18 months')));
$child30 = $mkPatient('Older Child', 2, date('Y-m-d', strtotime('-30 months')));
$baby = $mkPatient('Growth Baby', 2, date('Y-m-d', strtotime('-9 months')));
$woman = $mkPatient('Fbf Woman', 2, '1998-01-01');
$adult = $mkPatient('Opd Adult', 1, '1990-01-01');
$noDob = $mkPatient('No Dob', 1, '');
$db->exec("INSERT INTO products (description, type, full_desc, code, qtty, unit_price) VALUES ('RUTF PLUMPY NUT TEST', 'med', 'test', 'NUTTEST', 500, 100)");
$rutf = (int) $db->lastInsertId();
$mkOrder = function (int $pid, int $item, string $date, float $qty, int $deleted = 0) use ($db): int {
    $db->prepare("INSERT INTO orders (client_id, item, type, unityp, period, quantity, `date`, deleted, done, status) VALUES (?, ?, 'med', 100, '', ?, ?, ?, 2, '1')")
       ->execute([(string) $pid, (string) $item, $qty, $date, $deleted]);
    return (int) $db->lastInsertId();
};
$vital = function (int $pid, string $date, int $id, float $v) use ($db) {
    $db->prepare('INSERT INTO vital_sign (patient_id, vital_id, `value`, `date`, user_id, service) VALUES (?, ?, ?, ?, 1, 18)')->execute([$pid, $id, $v, $date]);
};
$o1 = $mkOrder($child, $rutf, $today, 14);
$o2 = $mkOrder($adult, $rutf, $today, 7);
$o3 = $mkOrder($child, $rutf, $today, 3, 1);
$vital($child, $today, 3, 10.8); $vital($child, $today, 2, 82.0); $vital($child, $today, 27, 13.6);
ok($child > 0 && $rutf > 0 && $o1 > 0, "test patients #$child #$child30 #$baby #$woman #$adult, product #$rutf, orders #$o1 #$o2 #$o3(cancelled)");
$checksum = function () use ($db) {
    $out = [];
    foreach (['orders', 'products', 'patients', 'clientts', 'vital_sign', 'services'] as $t) $out[$t] = $db->query("CHECKSUM TABLE `$t`")->fetch()['Checksum'];
    return $out;
};
$before = $checksum();

section('reads');
$c = $nurse->catalogue();
ok($c['ok'] && $c['service_id'] === 18 && count($c['products']) >= 1 && $c['can_write'], 'catalogue: service 18 by name, the test RUTF product listed, nurse can write');
ok($pharm->catalogue()['can_write'] === false, 'pharmacist cannot write');
$a = $nurse->assess(['patient_id' => $child, 'date' => $today]);
ok($a['ok'] && $a['host_vitals']['weight'] === 10.8 && $a['assessment']['bmi'] !== null, 'assess with no measurement sent: host vitals of the day are used');
ok($a['ok'] && $a['patient']['sex'] === 1 && $a['patient']['age_days'] > 500 && $a['assessment']['whz'] !== null, "assess returns the age and sex it computed for (W/H {$a['assessment']['whz']})");
$a = $nurse->assess(['patient_id' => $noDob, 'weight' => 10, 'height' => 80, 'recumbent' => 1]);
ok($a['ok'] && $a['assessment']['waz'] === null && $a['assessment']['whz'] !== null, 'no date of birth: only W/L, flagged');
ok($nurse->assess(['patient_id' => 'abc'])['ok'] === false && $nurse->assess(['patient_id' => 99999999])['code'] === 'state', 'bad / unknown patient refused');
ok($nurse->assess(['patient_id' => $child, 'weight' => 900])['ok'] === false, 'weight out of range refused');

section('roles');
$r = $pharm->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($r['ok'] === false && $r['http'] === 403, 'pharmacist: 403 on enrolment');
ok($pharm->referralSave(['patient_id' => $child])['http'] === 403 && $pharm->programme()['ok'], 'pharmacist: 403 on referral, reads allowed');

section('referral (§2.7): never an enrolment by itself');
$r = $nurse->referralSave(['patient_id' => $adult, 'referred_from_service' => 1, 'referral_date' => $today, 'weight' => 48, 'height' => 175, 'notes' => 'Weight loss, TB contact']);
ok($r['ok'] && $r['assessment']['dx_bmi'] === 'Underweight' && $r['assessment']['deg_overall'] === 'Severe', 'OPD referral of an adult: BMI 15.7 Underweight / Severe, computed on the server');
ok(!$db->query("SELECT COUNT(*) FROM nut_enrolment WHERE patient_id = $adult")->fetchColumn(), 'no enrolment created');
$r = $nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'recumbent' => 1, 'notes' => 'IMCI: weight faltering']);
ok($r['ok'], 'PCIME referral of the child');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $today, 'weight' => 9, 'height' => 81])['error'] === 'Clinical notes are required', 'clinical notes required');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 424242, 'referral_date' => $today, 'weight' => 9, 'height' => 81, 'notes' => 'x'])['ok'] === false, 'unknown referring service refused');
ok($nurse->referralSave(['patient_id' => $child, 'referred_from_service' => 7, 'referral_date' => $ahead(2), 'weight' => 9, 'height' => 81, 'notes' => 'x'])['ok'] === false, 'future referral date refused');
$p = $nurse->programme();
ok($p['counts']['referred'] === 2 && count($p['active']) === 0, 'programme: 2 referred, not enrolled');

section('enrolment (§2.2)');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 7, 'arm' => 3])['error'] === 'FBF Women is for female patients', 'FBF Women refused for a boy');
ok(strpos($nurse->enrolmentSave(['patient_id' => $child30, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 2])['error'], 'FBF Children is up to 24 months') === 0, 'FBF Children refused at 30 months without disability');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => '1 OR 1=1'])['error'] === 'Choose the programme', 'arm must be a catalogue code');
ok($nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ahead(1), 'referred_from_service' => 7, 'arm' => 1])['ok'] === false, 'future entry date refused');
$e = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 7, 'arm' => 1, 'has_disability' => '0',
                            'guardian_name' => 'should be dropped', 'lmp' => '2026-01-01', 'father_name' => 'Test Father']);
ok($e['ok'] && $e['enrolment']['guardian_name'] === null && $e['enrolment']['lmp'] === null && (int) $e['enrolment']['has_disability'] === 0, 'Malnutrition episode opened; FBF Women fields stored as NULL');
$eid = $e['id'];
ok((int) $db->query("SELECT COUNT(*) FROM nut_referral WHERE patient_id = $child AND enrolment_id = $eid")->fetchColumn() === 1, 'the pending referral is linked to the episode');
$r = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($r['ok'] === false && $r['http'] === 409, 'second open episode refused (409)');
$r = $nurse->enrolmentSave(['id' => $eid, 'patient_id' => $child, 'entered_on' => $ago(14), 'referred_from_service' => 1, 'arm' => 1, 'mother_name' => 'Edited Mother']);
ok($r['ok'] && $r['enrolment']['mother_name'] === 'Edited Mother' && (int) $r['enrolment']['referred_from_service'] === 1, 'episode edited');
ok($nurse->enrolmentSave(['id' => $eid, 'patient_id' => $adult, 'entered_on' => $today, 'referred_from_service' => 1, 'arm' => 1])['ok'] === false, 'episode of another patient cannot be edited through this one');

section('malnutrition follow-up (§2.3): Moderate -> Normal');
$base = ['enrolment_id' => $eid, 'test_hiv' => '0', 'screening_tb' => '0', 'oedema' => '0', 'recumbent' => '1'];
ok($nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 9.3])['error'] === 'Height is required (or record it in the Vitals step)', 'height required when no host vitals that day');
ok($nurse->followupSave(['enrolment_id' => $eid, 'visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'oedema' => '0', 'screening_tb' => '0'])['error'] === 'Test HIV is required', 'Test HIV required');
ok($nurse->followupSave(['enrolment_id' => $eid, 'visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'test_hiv' => '0', 'screening_tb' => '0'])['error'] === 'Oedema is required (0 when none)', 'oedema required');
ok($nurse->followupSave($base + ['visit_date' => $ago(20), 'weight' => 9.3, 'height' => 81.5])['error'] === 'The visit is before the date of entry', 'visit before entry refused');
ok($nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 9.3, 'height' => 81.5, 'next_rdv' => $ago(15)])['ok'] === false, 'next RDV before the visit refused');
$f1 = $nurse->followupSave($base + ['visit_date' => $ago(14), 'weight' => 8.8, 'height' => 81.5, 'muac' => 12.3, 'next_rdv' => $ago(7), 'product_item' => $rutf, 'counselling' => 'Feeding advice']);
ok($f1['ok'] && $f1['assessment']['deg_overall'] === 'Moderate' && $f1['followup']['degree'] === 'Moderate' && $f1['assessment']['source'] === 'entered',
   "visit 1: {$f1['assessment']['dx_overall']} (Moderate), diagnosis / degree defaulted to the computed ones");
ok(in_array('moderate', array_column($f1['assessment']['flags'], 'level'), true), 'visit 1: MUAC 12.3 flagged moderate');
$r = $nurse->followupSave($base + ['visit_date' => $today, 'weight' => 11.5, 'height' => 82]);
ok($r['ok'] === false && strpos($r['error'], 'differs from the Weight recorded in Vitals') !== false, 'a weight different from today\'s host vitals is refused (no conflicting copy)');
$f2 = $nurse->followupSave($base + ['visit_date' => $today, 'next_rdv' => $ahead(3), 'diagnosis' => 'Recovered', 'degree' => 'Normal']);
ok($f2['ok'] && $f2['assessment']['source'] === 'host' && (float) $nurse->patientRecord(['patient_id' => $child])['anthro'][2]['weight'] === 10.8,
   'visit 2 with no measurement sent: weight / height / MUAC taken from the host vitals (source host)');
ok($f2['assessment']['deg_overall'] === 'Normal' && $f2['followup']['diagnosis'] === 'Recovered', "visit 2: {$f2['assessment']['dx_overall']} (Normal)");
$f2b = $nurse->followupSave(array_merge($base, ['visit_date' => $today, 'next_rdv' => $ahead(3), 'oedema' => '1']));
ok($f2b['replaced'] && $f2b['id'] === $f2['id'] && (int) $db->query("SELECT COUNT(*) FROM nut_followup WHERE enrolment_id = $eid")->fetchColumn() === 2, 'same day again: replaced, still 2 visits');
ok((int) $db->query("SELECT COUNT(*) FROM nut_anthro WHERE enrolment_id = $eid")->fetchColumn() === 2, 'the replaced visit\'s measurement row was removed with it');
$bad = $db->query("SELECT prod_id FROM products WHERE prod_id <> $rutf AND UPPER(description) NOT LIKE '%RUTF%' LIMIT 1")->fetchColumn();
ok($nurse->followupSave($base + ['visit_date' => $today, 'product_item' => $bad])['error'] === 'Product given must be a nutrition product of the host product list', 'a non-nutrition product is refused');

section('distribution ledger (§2.4, D6)');
$stockBefore = $db->query("SELECT qtty FROM products WHERE prod_id = $rutf")->fetchColumn();
$d = $nurse->dispensings(['patient_id' => $child]);
ok($d['ok'] && count($d['orders']) === 1 && (int) $d['orders'][0]['order_id'] === $o1, 'the child\'s live RUTF dispensing is offered; the cancelled one is not');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'criteria_code' => 3])['error'] === 'Purchased under is required', 'funder required');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 2])['error'] === 'Met criteria is required', 'criteria required');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => 99999999, 'funder' => 2, 'criteria_code' => 3])['ok'] === false, 'no such order refused');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o2, 'funder' => 2, 'criteria_code' => 3])['error'] === 'That dispensing is for another patient', 'another patient\'s order refused');
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o3, 'funder' => 2, 'criteria_code' => 3])['error'] === 'That dispensing was cancelled', 'cancelled order refused');
$nonNut = $db->query("SELECT order_id FROM orders WHERE type = 'med' AND item IN (SELECT prod_id FROM products WHERE UPPER(description) NOT REGEXP 'RUTF|PLUMPY|FBF|CSB|ONGERA|MNP|MILK|LAIT|F-?75|F-?100|RESOMAL|SOSOMA') LIMIT 1")->fetchColumn();
ok($nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $nonNut, 'funder' => 2, 'criteria_code' => 3])['ok'] === false, 'a dispensing of a non-nutrition product refused');
$r = $nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 2, 'criteria_code' => 3, 'tracnet' => 'TRAC-001']);
ok($r['ok'], 'RUTF distribution recorded (MCCH, Moderate acute malnutrition)');
$row = $db->query("SELECT * FROM nut_distribution WHERE order_id = $o1")->fetch();
ok((int) $row['product_id'] === $rutf && (float) $row['quantity'] === 14.0 && $row['dist_date'] === $today, 'product, quantity and date copied from the host order');
$r = $nurse->distributionSave(['enrolment_id' => $eid, 'order_id' => $o1, 'funder' => 1, 'criteria_code' => 2]);
ok($r['ok'] === false && $r['http'] === 409, 'the same hand-out a second time refused (409): one hand-out, one ledger row');
ok($db->query("SELECT qtty FROM products WHERE prod_id = $rutf")->fetchColumn() === $stockBefore, 'stock not moved by the ledger (the host dispensing is the only movement)');
$rec = $nurse->patientRecord(['patient_id' => $child]);
ok((int) $rec['distributions'][0]['dispensed'] === 1 && (int) $rec['distributions'][0]['invoiced'] === 0, 'dispensed / invoiced read live from the host order');

section('FBF Women (§2.5)');
ok($nurse->enrolmentSave(['patient_id' => $woman, 'entered_on' => $today, 'referred_from_service' => 2, 'arm' => 3, 'breastfed' => 2])['error'] === 'How many twins? is required', 'twins: how many required');
$w = $nurse->enrolmentSave(['patient_id' => $woman, 'entered_on' => $ago(30), 'referred_from_service' => 2, 'arm' => 3, 'breastfed' => 2, 'twins_count' => 2,
                            'guardian_name' => 'Test Husband', 'birth_order' => 3, 'delivery_date' => $ago(45), 'distance_hf_min' => 45]);
ok($w['ok'] && (int) $w['enrolment']['twins_count'] === 2, 'FBF Women episode opened');
$wid = $w['id'];
$month = date('Y-m');
$mb = ['enrolment_id' => $wid, 'month_label' => $month, 'visit_date' => $today, 'weight' => 52, 'height' => 160, 'muac' => 22, 'oedema' => '0'];
ok($nurse->fbfSave($mb + ['malnourished' => '1'])['error'] === 'Transferred? is required when malnourished', 'transferred required when malnourished');
ok($nurse->fbfSave($mb + ['anc1' => '1'])['error'] === 'ANC 1 date is required', 'ANC date required when ANC done');
ok($nurse->fbfSave($mb + ['fp_using' => '1', 'fp_method' => 'Something'])['error'] === 'Family planning method is required', 'FP method must be one of the list');
ok($nurse->fbfSave(['visit_date' => $ago(40)] + $mb)['ok'] === false, 'visit date outside the month refused');
$m1 = $nurse->fbfSave($mb + ['malnourished' => '0', 'anc1' => '1', 'anc1_date' => '2026-04-01', 'fp_using' => '1', 'fp_method' => 'Implant', 'fbf_packets' => 4, 'rutf_qty' => 0,
                            'mebendazole' => '1', 'foods_rutf' => 1]);
ok($m1['ok'] && $m1['assessment']['dx_bmi'] === 'Normal', 'month saved; BMI 20.3 Normal');
$row = $db->query("SELECT * FROM nut_fbf_month WHERE id = {$m1['id']}")->fetch();
ok($row['mebendazole'] === null && $row['foods_rutf'] === null && $row['anc1_date'] === '2026-04-01' && $row['fp_method'] === 'Implant', 'children-only fields stored NULL on the women arm');
$m2 = $nurse->fbfSave($mb + ['fbf_packets' => 5]);
ok($m2['replaced'] && (int) $db->query("SELECT COUNT(*) FROM nut_fbf_month WHERE enrolment_id = $wid")->fetchColumn() === 1, 'same month again: replaced (one row per month)');
ok($nurse->fbfSave(['enrolment_id' => $eid, 'month_label' => $month])['error'] === 'Monthly monitoring is for the FBF programmes', 'monthly form refused on the Malnutrition arm');

section('FBF Children (§2.6)');
$c2 = $nurse->enrolmentSave(['patient_id' => $child30, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 2, 'has_disability' => '1', 'distance_hf_min' => 20]);
ok($c2['ok'], 'FBF Children episode at 30 months with a disability (up to 59)');
$cm = $nurse->fbfSave(['enrolment_id' => $c2['id'], 'month_label' => $month, 'visit_date' => $today, 'weight' => 11, 'height' => 88, 'recumbent' => '0', 'head_circ' => 47,
                       'oedema' => '0', 'mebendazole' => '1', 'vitamin_a' => '1', 'vaccines_complete' => '0', 'foods_csb' => 1, 'foods_milk' => 0, 'fbf_packets' => 2, 'anc1' => '1']);
ok($cm['ok'] && $cm['assessment']['hcz'] !== null && $cm['assessment']['whz'] !== null, 'children month: W/H and HC/A computed');
$row = $db->query("SELECT * FROM nut_fbf_month WHERE id = {$cm['id']}")->fetch();
ok($row['anc1'] === null && (int) $row['foods_csb'] === 1 && (int) $row['foods_milk'] === 0 && (int) $row['vaccines_complete'] === 0, 'women-only fields NULL; foods and vaccines stored');

section('growth monitoring (§2.8)');
ok($nurse->growthSave(['patient_id' => $adult, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 3, 'birth_height' => 49])['error'] === 'Growth monitoring is for children under 5', 'adult refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 4])['ok'] === false, 'premature without gestational age refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 1])['error'] === 'GMFCS level is required for cerebral palsy', 'CP without GMFCS refused');
ok($nurse->growthSave(['patient_id' => $baby, 'mother' => 'M', 'father' => 'F', 'birth_weight' => 12, 'birth_height' => 44])['ok'] === false, 'birth weight 12 kg refused');
$g = $nurse->growthSave(['patient_id' => $baby, 'mother' => 'Test Mother', 'father' => 'Test Father', 'birth_weight' => 2.1, 'birth_height' => 44, 'special_condition' => 4, 'ga_weeks' => 34, 'gmfcs' => 3]);
ok($g['ok'] && (int) $g['growth']['ga_weeks'] === 34 && $g['growth']['gmfcs'] === null, 'premature child registered (GMFCS dropped: not CP)');
$gv = ['growth_id' => $g['id'], 'recumbent' => '1', 'oedema' => '0', 'breastfeeding' => '1', 'exclusive_bf' => '0', 'vita_deworm_6m' => '1', 'mnp_monthly' => '1', 'milk_substitute' => '0',
       'vitamin_a' => '0', 'mebendazole' => '0', 'mnp' => '1', 'foods_ongera' => 1];
ok($nurse->growthVisitSave($gv + ['visit_date' => $ago(120), 'weight' => 5, 'height' => 60])['error'] === 'Head circumference is required', 'head circumference required');
ok($nurse->growthVisitSave(array_diff_key($gv, ['mnp' => 1]) + ['visit_date' => $ago(120), 'weight' => 5, 'height' => 60, 'head_circ' => 40])['error'] === 'MNP/Ongera given is required', 'treatment yes/no required');
$okv = 0;
foreach ([[120, 5.4, 60.5, 40.5], [60, 6.6, 64.5, 42.0], [0, 7.4, 68.0, 43.5]] as [$d, $wt, $ht, $hc]) {
    $r = $nurse->growthVisitSave($gv + ['visit_date' => $ago($d), 'weight' => $wt, 'height' => $ht, 'head_circ' => $hc]);
    $okv += $r['ok'] && $r['assessment']['hcz'] !== null ? 1 : 0;
}
ok($okv === 3, 'three growth visits saved with HC/A computed');
$v = $db->query("SELECT corrected_age_days FROM nut_growth_visit WHERE growth_id = {$g['id']} AND visit_date = '$today'")->fetchColumn();
$age = NutritionRules::ageDays(NutritionRules::dob(date('Y-m-d', strtotime('-9 months'))), $today);
ok((int) $v === $age - 42, "corrected age = age - (40 - 34) weeks ($v days)");
$ch = $nurse->chart(['patient_id' => $baby, 'index' => 'wfa']);
ok($ch['ok'] && count($ch['points']) === 3 && count($ch['curves']) >= 24 && $ch['sex'] === 2, 'chart W/A: 3 points, WHO curves for a girl');
$ch = $nurse->chart(['patient_id' => $baby, 'index' => 'hcfa']);
ok($ch['ok'] && count($ch['points']) === 3, 'chart HC/A: 3 points');
$ch = $nurse->chart(['patient_id' => $child, 'index' => 'wfh']);
ok($ch['ok'] && $ch['x_label'] === 'Length (cm)' && count($ch['points']) >= 2, 'chart W/L for the under-2 child');
ok($nurse->chart(['patient_id' => $baby, 'index' => 'zzz'])['ok'] === false, 'unknown chart index refused');
ok(count($nurse->growthRegister()['growth']) === 1, 'growth register lists the child');

section('programme lists (due / overdue / defaulters)');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ago(20) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
$p = $nurse->programme();
$byPid = array_column($p['active'], null, 'patient_id');
ok($byPid[$child]['due'] === 'defaulter' && $byPid[$child]['days_overdue'] === 20, 'RDV 20 days ago (> 14): defaulter');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ago(3) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
ok(array_column($nurse->programme()['active'], null, 'patient_id')[$child]['due'] === 'overdue', 'RDV 3 days ago: overdue');
$db->exec("UPDATE nut_followup SET next_rdv = '" . $ahead(3) . "' WHERE enrolment_id = $eid AND visit_date = '$today'");
$p = $nurse->programme();
ok(array_column($p['active'], null, 'patient_id')[$child]['due'] === 'due' && $p['counts']['due'] >= 1, 'RDV in 3 days: due');
ok($p['counts']['arm']['1'] === 1 && $p['counts']['arm']['2'] === 1 && $p['counts']['arm']['3'] === 1 && $p['counts']['referred'] === 1, 'counts: one per arm, the adult still referred');
ok(array_column($p['active'], null, 'patient_id')[$child]['severe'] === true, 'oedema + at the last measurement: severe flag');
$x = $nurse->worklistExtra(['ids' => "$child,$adult,$woman"]);
$xp = (array) $x['patients'];
ok($xp[$child]['enrolled'] && $xp[$child]['arm'] === 1 && !empty($xp[$adult]['referred']) && $xp[$woman]['arm'] === 3, 'worklist chips data: arm, referred');

section('discharge and re-enrolment');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Best'])['ok'] === false, 'degree must be Severe / Moderate / Normal');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $ago(30), 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Normal'])['ok'] === false, 'discharge before entry refused');
$r = $nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'Median', 'discharge_degree' => 'Normal']);
ok($r['ok'] && !$nurse->patientRecord(['patient_id' => $child])['open'], 'discharged (phase out)');
ok($nurse->discharge(['id' => $eid, 'discharge_status' => 1, 'discharge_date' => $today, 'discharge_diagnosis' => 'x', 'discharge_degree' => 'Normal'])['http'] === 409, 'discharging twice refused');
ok($nurse->followupSave($base + ['visit_date' => $today])['http'] === 409, 'no visit on a discharged episode');
$re = $nurse->enrolmentSave(['patient_id' => $child, 'entered_on' => $today, 'referred_from_service' => 7, 'arm' => 1]);
ok($re['ok'] && $re['id'] !== $eid, 'a new episode after discharge');

section('reports');
$from = $ago(60);
$rd = $nurse->report(['kind' => 'distribution', 'from' => $from, 'to' => $today]);
ok($rd['ok'] && count($rd['summary']) === 1 && (float) $rd['summary'][0]['quantity'] === 14.0 && (int) $rd['summary'][0]['beneficiaries'] === 1 && (int) $rd['summary'][0]['funder'] === 2,
   'Distribution Report: product x funder x criteria, quantity 14, 1 beneficiary');
ok(count($nurse->report(['kind' => 'register', 'from' => $from, 'to' => $today])['rows']) === 4, 'register: 4 episodes entered or discharged in the period');
ok(count($nurse->report(['kind' => 'fbf', 'from' => $from, 'to' => $today])['rows']) === 2, 'FBF monthly: 2 months (women + children)');
ok(count($nurse->report(['kind' => 'growth', 'from' => $ago(200), 'to' => $today])['rows']) === 3, 'growth summary: 3 visits');
ok($nurse->report(['kind' => 'nope'])['ok'] === false, 'unknown report refused');
$rd = $nurse->report(['kind' => 'distribution', 'from' => $today, 'to' => $from]);
ok($rd['from'] === $from, 'period swapped when given backwards');

section('host tables and the selftest');
$after = $checksum();
foreach ($before as $t => $cs) ok($after[$t] === $cs, "host table $t unchanged by the module");
$hits = 0;
foreach (array_merge(glob($ROOT . '/app/*/nutrition/*.php'), glob($ROOT . '/app/api/nutrition/*.php'), [$ROOT . '/care/js/nut-modal.js', $ROOT . '/care/js/nut-app.js']) as $f) {
    $hits += preg_match('/appointement/i', (string) file_get_contents($f));
}
ok($hits === 0, 'no nutrition file mentions the host `appointement` table');
$st = (new NutritionSelftestModel($db))->run();
ok($st['summary']['FAIL'] === 0, "selftest on the scratch DB: {$st['summary']['PASS']} PASS, {$st['summary']['WARN']} WARN, {$st['summary']['FAIL']} FAIL");
foreach ($st['lines'] as $l) if ($l[0] !== 'PASS') echo "     {$l[0]} {$l[1]}\n";

done();
>>>>>>> 88d3f6f6214edafbe665001aa17c728128769b82
