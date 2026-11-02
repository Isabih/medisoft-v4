<?php
/** SurgeryRules + SurgeryCatalogue, no database. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/surgery/SurgeryRules.php';
require_once $ROOT . '/app/models/surgery/SurgeryAccess.php';
echo "rules_test\n";
$D = '2026-11-02';

echo "catalogue\n";
$items = SurgeryCatalogue::checklistItems();
ok(count($items) === 12, '12 checklist items');
ok(array_keys(array_filter($items, fn($i) => $i['must_yes'])) === ['si_identity', 'si_consent', 'to_confirm'], 'must-be-Yes items: identity, consent, time-out confirm');
ok(SurgeryCatalogue::has('anaesthesia_type', 4) && !SurgeryCatalogue::has('anaesthesia_type', 5), 'anaesthesia codes 1-4 only (S4)');
ok(SurgeryCatalogue::all()['service_id'] === 8, 'catalogue names service 8');
foreach (SurgeryRules::FIELDS as $f => [$type, $arg]) {
    if ($type === 'code') ok(isset(SurgeryCatalogue::all()[$arg]), "field $f uses list '$arg' present in the catalogue");
}

echo "normalise\n";
ok(SurgeryRules::normalise('urgency', '2', $D) === 2, 'code stored as int');
ok(SurgeryRules::normalise('indication', '  abscess  ', $D) === 'abscess', 'text trimmed');
ok(SurgeryRules::normalise('indication', '   ', $D) === null, 'blank → NULL');
ok(SurgeryRules::normalise('started_at', '09:05:00', $D) === '09:05', 'time cut to HH:MM');
ok(SurgeryRules::normalise('blood_loss_ml', '0', $D) === 0, 'blood loss 0 accepted');
ok(SurgeryRules::normalise('follow_up_date', $D, $D) === $D, 'follow-up on the procedure day accepted');
throws(fn() => SurgeryRules::normalise('urgency', '9', $D), 'unknown code refused', 'Invalid value');
throws(fn() => SurgeryRules::normalise('urgency', 'Elective', $D), 'label instead of code refused', 'Invalid value');
throws(fn() => SurgeryRules::normalise('nope', '1', $D), 'unknown field refused', 'Unknown field');
throws(fn() => SurgeryRules::normalise('status', '2', $D), 'status not writable as a field', 'Unknown field');
throws(fn() => SurgeryRules::normalise('patient_id', '5', $D), 'patient_id not writable as a field', 'Unknown field');
throws(fn() => SurgeryRules::normalise('started_at', '25:00', $D), 'bad time refused', 'HH:MM');
throws(fn() => SurgeryRules::normalise('blood_loss_ml', '5001', $D), 'blood loss over 5000 refused', '0 to 5000');
throws(fn() => SurgeryRules::normalise('blood_loss_ml', '-3', $D), 'negative blood loss refused', '0 to 5000');
throws(fn() => SurgeryRules::normalise('follow_up_date', '2026-11-01', $D), 'follow-up before the procedure refused', 'before');
throws(fn() => SurgeryRules::normalise('follow_up_date', '2026-02-30', $D), 'impossible date refused', 'YYYY-MM-DD');
throws(fn() => SurgeryRules::normalise('site', str_repeat('x', 151), $D), 'site over 150 characters refused', 'longer');
throws(fn() => SurgeryRules::normalise('procedure_name', '', $D), 'empty procedure name refused', 'cannot be empty');
throws(fn() => SurgeryRules::normalise('indication', ['x'], $D), 'array value refused', 'Invalid');

echo "dependent fields\n";
ok(SurgeryRules::clears('consent', 2) === ['consent_by'], 'consent No clears consent_by');
ok(SurgeryRules::clears('consent', 1) === [], 'consent Yes clears nothing');
ok(SurgeryRules::clears('follow_up', 2) === ['follow_up_reason', 'follow_up_date'], 'follow-up No clears reason and date');
ok(SurgeryRules::clears('anaesthesia_type', 1) === ['anaesthesia_agent'], 'anaesthesia None clears the agent');
ok(SurgeryRules::clears('specimen', null) === ['specimen_detail'], 'clearing specimen clears its detail');
throws(fn() => SurgeryRules::check(['consent' => 2], 'consent_by', 1), 'consent_by refused while consent = No', 'only when consent');
SurgeryRules::check(['consent' => 1], 'consent_by', 1); ok(true, 'consent_by accepted while consent = Yes');
throws(fn() => SurgeryRules::check(['anaesthesia_type' => 1], 'anaesthesia_agent', 'lido'), 'agent refused with no anaesthesia', 'None');
throws(fn() => SurgeryRules::check(['started_at' => '10:00:00'], 'ended_at', '09:59'), 'end before start refused', 'before the start');
throws(fn() => SurgeryRules::check(['ended_at' => '09:00'], 'started_at', '09:30'), 'start after end refused', 'before the start');
SurgeryRules::check(['started_at' => '10:00'], 'ended_at', '10:00'); ok(true, 'end = start accepted');

echo "checklist answers\n";
ok(SurgeryRules::checklistResponse('si_site_marked', '3') === 3, 'N/A allowed where the item allows it');
throws(fn() => SurgeryRules::checklistResponse('si_identity', '3'), 'N/A refused on identity check', 'cannot be N/A');
throws(fn() => SurgeryRules::checklistResponse('si_bogus', '1'), 'unknown checklist item refused', 'Unknown');
throws(fn() => SurgeryRules::checklistResponse('si_identity', '4'), 'answer outside 1-3 refused', 'Yes, No or N/A');
ok(SurgeryRules::checklistResponse('si_identity', '') === null, 'blank answer clears');

echo "completion\n";
$full = ['procedure_name' => 'Incision and drainage', 'indication' => 'abscess', 'urgency' => 1, 'site' => 'left forearm', 'laterality' => 1,
         'consent' => 1, 'consent_by' => 1, 'anaesthesia_type' => 2, 'anaesthesia_agent' => 'lidocaine 1 % 5 ml', 'performed_by' => 'Nurse A',
         'started_at' => '09:00:00', 'ended_at' => '09:20:00', 'procedure_note' => 'incised, drained, packed', 'wound_class' => 4, 'closure' => 1,
         'specimen' => 2, 'complication' => 2, 'condition_end' => 1, 'follow_up' => 1, 'follow_up_reason' => 1, 'follow_up_date' => '2026-11-04'];
$check = array_map(fn() => 1, $items);
ok(SurgeryRules::missing($full, $check) === [], 'complete record has nothing missing');
ok(count(SurgeryRules::missing([], [])) === count(SurgeryRules::REQUIRED) + 12, 'empty record lists every required field and every checklist item');
$m = SurgeryRules::missing(['consent' => 2] + $full, $check);
ok(in_array('Consent must be Yes to record the procedure as done', $m, true), 'consent No blocks completion');
$m = SurgeryRules::missing(['anaesthesia_agent' => null] + $full, $check);
ok($m === ['Anaesthetic agent, concentration and volume'], 'missing agent named');
ok(SurgeryRules::missing(['anaesthesia_type' => 1, 'anaesthesia_agent' => null] + $full, $check) === [], 'no agent needed when Anaesthesia = None');
ok(SurgeryRules::missing(['follow_up' => 2, 'follow_up_reason' => null, 'follow_up_date' => null] + $full, $check) === [], 'no follow-up details when follow-up = No');
ok(SurgeryRules::missing(['follow_up_date' => null] + $full, $check) === ['Follow-up date'], 'missing follow-up date named');
ok(SurgeryRules::missing(['specimen' => 1] + $full, $check) === ['Which specimen was sent'], 'specimen Yes needs its detail');
ok(SurgeryRules::missing(['complication' => 1] + $full, $check) === ['Description of the complication'], 'complication Yes needs its description');
ok(SurgeryRules::missing(['ended_at' => '08:00'] + $full, $check) === ['The end time is before the start time'], 'end before start blocks completion');
$c2 = $check; $c2['si_identity'] = 2;
ok(SurgeryRules::missing($full, $c2) === ['Checklist (Sign in): "Patient identity, procedure and site confirmed with the patient" must be Yes'], 'identity check = No blocks completion');
$c3 = $check; $c3['so_counts'] = 3; $c3['to_antibiotic'] = 2;
ok(SurgeryRules::missing($full, $c3) === [], 'N/A and No accepted on items that are not †');
$c4 = $check; unset($c4['so_handover']);
ok(SurgeryRules::missing($full, $c4) === ['Checklist (Sign out): Concerns for recovery handed over'], 'unanswered checklist item named');

echo "access\n";
foreach (['doctor', 'nurse', 'midwife', 'admin', 'titulaire', 'Nurse '] as $r) ok(SurgeryAccess::canWrite($r), "$r may write");
foreach (['manager', 'accountant', 'pharmacist', 'cashier', ''] as $r) ok(!SurgeryAccess::canWrite($r), "'$r' may not write");
ok(SurgeryAccess::canMigrate('nurse', '127.0.0.1') && SurgeryAccess::canMigrate('admin', '10.0.0.5') && !SurgeryAccess::canMigrate('nurse', '10.0.0.5'), 'migrate: localhost or admin only');
done();
