<?php
/** Models and controller against the scratch database only. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
require_once $ROOT . '/app/controllers/mental/MentalController.php';
require_once $ROOT . '/app/models/mental/ProgrammeModel.php';
require_once $ROOT . '/app/controllers/care/VisitHistoryController.php';

$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "backend_test on $name\n";
if (!preg_match('/_dntest$/', $name)) exit(2);

foreach (['mental', 'care'] as $mod) {
    $m = new ModuleMigrationModel($db, $mod, null, sys_get_temp_dir());
    if ($m->pending()) {
        $r = $m->up('test');
        if (!$r['ok']) { fwrite(STDERR, implode("\n", $r['log']) . "\n"); exit(1); }
    }
}

$NIDA = 'MHTEST-SYN-001';
$db->prepare('DELETE FROM clientts WHERE client_id IN (SELECT patient_id FROM patients WHERE nida = ?)')->execute([$NIDA]);
$old = $db->prepare('SELECT patient_id FROM patients WHERE nida = ?');
$old->execute([$NIDA]);
$oldId = (int) $old->fetchColumn();
if ($oldId) {
    $db->exec('DELETE FROM mh_phq9 WHERE visit_id IN (SELECT id FROM mh_visit WHERE patient_id = ' . $oldId . ')');
    $db->exec('DELETE FROM mh_mse WHERE visit_id IN (SELECT id FROM mh_visit WHERE patient_id = ' . $oldId . ')');
    $db->exec('DELETE FROM mh_relative WHERE enrolment_id IN (SELECT id FROM mh_enrolment WHERE patient_id = ' . $oldId . ')');
    $db->exec('DELETE FROM mh_visit WHERE patient_id = ' . $oldId);
    $db->exec('DELETE FROM mh_enrolment WHERE patient_id = ' . $oldId);
    $db->exec('DELETE FROM care_visit_history WHERE patient_id = ' . $oldId);
    $db->prepare('DELETE FROM patients WHERE patient_id = ?')->execute([$oldId]);
}
$db->prepare("INSERT INTO patients (district, section, sector, cellule, village, nida, insurance_id, department_aff, beneficiary, family_name, given_name, age, sex)
    VALUES (0,0,0,0,0, ?, 0, '', '', 'Mh', 'Synthetic', '1990-01-01', 2)")->execute([$NIDA]);
$P = (int) $db->lastInsertId();
$today = date('Y-m-d');
$D = date('Y-m-d', strtotime($today . ' -10 days'));
$D2 = date('Y-m-d', strtotime($today . ' -3 days'));
$missed = date('Y-m-d', strtotime($today . ' -12 days'));
$rdvPast = date('Y-m-d', strtotime($today . ' -1 day'));
$db->prepare('INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES (?,?,1,?,1), (?,?,1,?,1)')
   ->execute([$P, 11, $D, $P, 11, $D2]);

$host = function () use ($db, $P) {
    $out = [
        'orders' => $db->query('SELECT COUNT(*), COALESCE(SUM(order_id),0) FROM orders')->fetch(PDO::FETCH_NUM),
        'eval' => $db->query('SELECT COUNT(*) FROM evaluations_old')->fetchColumn(),
    ];
    $s = $db->prepare('SELECT discharge FROM clientts WHERE client_id = ? ORDER BY `date`');
    $s->execute([$P]);
    $out['discharge'] = $s->fetchAll(PDO::FETCH_COLUMN);
    $appt = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointement'")->fetchColumn();
    if ((int) $appt) $out['appt'] = $db->query('SELECT COUNT(*) FROM appointement')->fetchColumn();
    return $out;
};
$before = $host();

$doc = new MentalController($db, 7, 'nurse');
$no = new MentalController($db, 7, 'pharmacist');

echo "enrolment\n";
throws(fn() => $no->enrolmentOpen(['patient_id' => $P, 'date' => $D]), 'pharmacist cannot write', 'may not record');
$r = $doc->enrolmentOpen(['patient_id' => $P, 'date' => $D]);
ok((int) $r['enrolment']['patient_id'] === $P && (int) $r['enrolment']['programme_status'] === 1 && (int) $r['enrolment']['discharged'] === 0, 'episode opened');
$eid = (int) $r['enrolment']['id'];
throws(fn() => $doc->enrolmentOpen(['patient_id' => $P, 'date' => $D]), 'second open episode refused', 'already has an open');
throws(fn() => $doc->enrolmentSave(['patient_id' => $P, 'field' => 'referral_source', 'value' => 9]), 'bad referral code refused', 'Invalid value');
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'accompanied', 'value' => 1]);
ok((int) $r['enrolment']['accompanied'] === 1, 'accompanied saved');
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'accompanied_by', 'value' => 'Aline']);
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'accompanied', 'value' => '']);
ok($r['enrolment']['accompanied'] === null && $r['enrolment']['accompanied_by'] === null, 'clearing accompanied clears the name and persists');
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'married', 'value' => 1]);
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'marital_status', 'value' => 1]);
ok((int) $r['enrolment']['marital_status'] === 1, 'marital status saved');
$r = $doc->enrolmentSave(['patient_id' => $P, 'field' => 'married', 'value' => 2]);
ok($r['enrolment']['marital_status'] === null, 'spouse details clear when not married');

echo "relatives\n";
throws(fn() => $doc->relativeSave(['patient_id' => $P, 'relation' => 9]), 'bad relation refused', 'Invalid value');
$sib = $doc->relativeSave(['patient_id' => $P, 'relation' => 4, 'sex' => 1, 'alive' => 1, 'age' => 12]);
ok((int) $sib['relative']['age'] === 12 && (int) $sib['relative']['sex'] === 1, 'sibling saved');
throws(fn() => $doc->relativeSave(['patient_id' => $P, 'relation' => 3, 'sex' => 2]), 'a child needs a partner', 'linked to a partner');
$partner = $doc->relativeSave(['patient_id' => $P, 'relation' => 2, 'sex' => 2, 'alive' => 1, 'still_together' => 1]);
$child = $doc->relativeSave(['patient_id' => $P, 'relation' => 3, 'parent_relative_id' => $partner['relative']['id'], 'sex' => 1, 'alive' => 1]);
ok((int) $child['relative']['parent_relative_id'] === (int) $partner['relative']['id'], 'child linked to the partner');
throws(fn() => $doc->relativeDelete(['patient_id' => $P, 'id' => $partner['relative']['id']]), 'partner with a child is kept', 'children linked');
$doc->relativeDelete(['patient_id' => $P, 'id' => $child['relative']['id']]);
$left = $doc->relativeDelete(['patient_id' => $P, 'id' => $partner['relative']['id']]);
ok(count($left['relatives']) === 1, 'partner removed after the child; sibling remains');

echo "visit, MSE, PHQ-9\n";
throws(fn() => $doc->visitSave(['patient_id' => 99999999, 'date' => $D, 'field' => 'education', 'value' => 'x']), 'unknown patient refused', 'No such patient');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => '2026-01-01', 'field' => 'education', 'value' => 'x']), 'visit without a queue row refused', 'not in the Mental Health queue');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'classification', 'value' => 12]), 'bad classification refused', 'Invalid value');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'phq_total', 'value' => 9]), 'browser PHQ total refused', 'calculated by the server');
$v = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_action', 'value' => 'Counselled']);
ok($v['visit']['treatment_action'] === 'Counselled' && $v['visit']['follow_up'] === false, 'first visit is initial');
$v = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'treatment_action', 'value' => '']);
ok($v['visit']['treatment_action'] === null, 'clearing a visit field persists');
$v = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'programmed_visit', 'value' => 2]);
$v = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'missed_rdv_date', 'value' => $missed]);
ok($v['visit']['missed_rdv_date'] === $missed, 'missed appointment stored when the visit was not programmed');
$v = $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'next_rdv', 'value' => $rdvPast]);
ok($v['visit']['next_rdv'] === $rdvPast, 'next appointment stored on mh_visit');
throws(fn() => $doc->visitSave(['patient_id' => $P, 'date' => $D, 'field' => 'next_rdv', 'value' => $D]), 'next appointment on the visit day refused', 'after the visit');

$mse = $doc->mseSave(['patient_id' => $P, 'date' => $D, 'item_code' => 'hallucinations', 'response' => 'other', 'specify' => 'Music']);
ok($mse['items']['hallucinations']['response'] === 'other' && $mse['items']['hallucinations']['specify'] === 'Music', 'MSE Other keeps the specification');
$mse = $doc->mseSave(['patient_id' => $P, 'date' => $D, 'item_code' => 'hallucinations', 'response' => 'none', 'specify' => 'Music']);
ok($mse['items']['hallucinations']['response'] === 'none' && $mse['items']['hallucinations']['specify'] === null, 'specification is dropped unless the answer is Other');
$mse = $doc->mseSave(['patient_id' => $P, 'date' => $D, 'item_code' => 'hallucinations', 'response' => '']);
ok(!isset($mse['items']['hallucinations']), 'clearing an MSE answer removes it');
throws(fn() => $doc->mseSave(['patient_id' => $P, 'date' => $D, 'item_code' => 'mood', 'response' => 'other']), 'mood rejects Other', 'Invalid answer');

$flag = $doc->phqSave(['patient_id' => $P, 'date' => $D, 'item_no' => 9, 'score' => 1]);
ok($flag['item9_positive'] === 1 && $flag['total'] === null && $flag['flag_text'] === Phq9Rules::ITEM9_FLAG_TEXT && $flag['flag_approved'] === false, 'item 9 flags before the form is complete and does not invent a total');
for ($i = 1; $i <= 8; $i++) $doc->phqSave(['patient_id' => $P, 'date' => $D, 'item_no' => $i, 'score' => $i <= 5 ? 2 : 0]);
$phq = $doc->phqGet(['patient_id' => $P, 'date' => $D]);
ok($phq['total'] === 11 && $phq['severity'] === 3 && $phq['algorithm'] === 'mdd_possible' && $phq['rule_version'] === 'kroenke2001', 'server total 11, moderate, major depressive possible');
$phq = $doc->phqSave(['patient_id' => $P, 'date' => $D, 'item_no' => 9, 'score' => '']);
ok($phq['item9_positive'] === null && $phq['total'] === null && $phq['flag_text'] === null, 'clearing item 9 clears the flag and the total');

echo "follow-up and discharge\n";
$v2 = $doc->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'session_observations', 'value' => 'Calmer']);
ok($v2['visit']['follow_up'] === true && $v2['visit']['session_observations_required'] === true, 'second visit of the episode is a follow-up');
$qq = (new ProgrammeModel($db))->queue($D2);
$texts = array_column($qq['rows'][$P]['chips'] ?? [], 'text');
ok($qq['available'] === true && in_array('Follow-up', $texts, true), 'worklist chip is follow-up from the episode, not a stored flag');
$v2 = $doc->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'next_rdv', 'value' => $rdvPast]);
$over = $doc->programme(['view' => 'overdue']);
$def = $doc->programme(['view' => 'defaulters']);
ok($def['available'] === false && $def['count'] === null && $def['rows'] === null, 'defaulters are unavailable, not zero');
ok(in_array($P, array_map('intval', array_column($over['rows'], 'patient_id')), true), 'an appointment before today is overdue');
$doc->visitSave(['patient_id' => $P, 'date' => $D2, 'field' => 'next_rdv', 'value' => $today]);
$due = $doc->programme(['view' => 'due']);
$over = $doc->programme(['view' => 'overdue']);
ok($due['available'] === true && in_array($P, array_map('intval', array_column($due['rows'], 'patient_id')), true), 'an appointment today is due this week');
ok(!in_array($P, array_map('intval', array_column($over['rows'], 'patient_id')), true), 'an appointment today is not overdue');

$out = $doc->discharge(['patient_id' => $P, 'confirm' => 'yes', 'discharge_status' => 2, 'discharge_date' => $D2, 'clinical_summary' => 'Improved']);
ok((int) $out['enrolment']['discharged'] === 1 && (int) $out['enrolment']['discharge_status'] === 2, 'programme discharged');
$still = $doc->visitGet(['patient_id' => $P, 'date' => $D]);
ok($still['visit']['treatment_action'] === null, 'discharge did not rewrite the visit');
$after = $host();
ok($before == $after, 'discharge did not change orders, screening, the queue discharge flag, or appointement');
$again = $doc->enrolmentOpen(['patient_id' => $P, 'date' => $D2]);
ok((int) $again['enrolment']['id'] !== $eid && (int) $again['enrolment']['discharged'] === 0, 're-enrolment is a new episode');
$disc = $doc->programme(['view' => 'discharged']);
ok($disc['count'] >= 1, 'discharged view includes the closed episode');

echo "shared history\n";
$h = new VisitHistoryController($db, 7, 'nurse');
$hs = $h->save(['patient_id' => $P, 'date' => $D, 'service' => 11, 'field' => 'lifestyle', 'value' => 'Lives with a sister']);
ok(!empty($hs['ok']) && $hs['history']['lifestyle'] === 'Lives with a sister', 'service 11 can use the shared history');
$hs = $h->save(['patient_id' => $P, 'date' => $D, 'service' => 11, 'field' => 'lifestyle', 'value' => '']);
ok(!empty($hs['ok']) && $hs['history']['lifestyle'] === null, 'clearing history persists');
ok(!$h->save(['patient_id' => $P, 'date' => $D, 'service' => 1, 'field' => 'lifestyle', 'value' => 'x'])['ok'], 'a service outside the allow-list is refused');

$st = $doc->selftest();
ok($st['summary']['fail'] === 0, 'selftest failures: ' . $st['summary']['fail']);

$db->exec('DELETE FROM care_visit_history WHERE patient_id = ' . $P);
$db->exec('DELETE FROM mh_phq9 WHERE visit_id IN (SELECT id FROM mh_visit WHERE patient_id = ' . $P . ')');
$db->exec('DELETE FROM mh_mse WHERE visit_id IN (SELECT id FROM mh_visit WHERE patient_id = ' . $P . ')');
$db->exec('DELETE FROM mh_relative WHERE enrolment_id IN (SELECT id FROM mh_enrolment WHERE patient_id = ' . $P . ')');
$db->exec('DELETE FROM mh_visit WHERE patient_id = ' . $P);
$db->exec('DELETE FROM mh_enrolment WHERE patient_id = ' . $P);
$db->prepare('DELETE FROM clientts WHERE client_id = ?')->execute([$P]);
$db->prepare('DELETE FROM patients WHERE patient_id = ?')->execute([$P]);
done();
