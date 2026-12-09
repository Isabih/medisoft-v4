<?php
/**
 * ProcedureModel + SurgicalRecordController + the shared History opt-in, on the scratch DB (fixture from
 * make_scratch_db.php: patient P queued in Surgery today with one billed act; patient Q queued in OPD only).
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/surgery/SurgicalRecordController.php';
require_once $ROOT . '/app/models/care/VisitHistoryModel.php';
$db = test_pdo();
echo 'backend_test on ' . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";
$db->exec('DELETE FROM sg_checklist'); $db->exec('DELETE FROM sg_procedure');
$D = date('Y-m-d');
$P = (int) $db->query("SELECT client_id FROM clientts WHERE service_id = 8 AND `date` = '$D' AND deleted = 0 LIMIT 1")->fetchColumn();
$Q = (int) $db->query("SELECT client_id FROM clientts WHERE service_id = 1 AND `date` = '$D' AND client_id <> $P LIMIT 1")->fetchColumn();
$ORDER = (int) $db->query("SELECT order_id FROM orders WHERE client_id = '$P' AND `date` = '$D' AND type = 'soins' AND deleted = 0 LIMIT 1")->fetchColumn();
if (!$P || !$Q || !$ORDER) { fwrite(STDERR, "fixture missing: run tests/surgery/make_scratch_db.php\n"); exit(2); }
$nurse = new SurgicalRecordController($db, 7, 'nurse');
$manager = new SurgicalRecordController($db, 9, 'manager');
$m = new ProcedureModel($db);

echo "read\n";
$v = $nurse->visit(['patient_id' => $P, 'date' => $D]);
ok($v['procedures'] === [] && $v['history'] === [] && $v['can_write'] === true, 'empty visit; nurse can write');
ok(count($v['acts']) === 1 && (int) $v['acts'][0]['order_id'] === $ORDER && $v['acts'][0]['procedure_id'] === null, 'the billed act is offered, not yet linked');
ok($manager->visit(['patient_id' => $P, 'date' => $D])['can_write'] === false, 'manager reads, can_write = false');
throws(fn() => $nurse->visit(['patient_id' => 0, 'date' => $D]), 'patient_id required', 'patient_id');
throws(fn() => $nurse->visit(['patient_id' => $P, 'date' => '02/11/2026']), 'bad date refused', 'Invalid visit date');

echo "create\n";
throws(fn() => $manager->write(['patient_id' => $P, 'date' => $D, 'order_id' => $ORDER], 'create'), 'manager may not create (403)', 'may not record');
try { $manager->write(['patient_id' => $P, 'date' => $D, 'order_id' => $ORDER], 'create'); } catch (SurgeryHttpException $e) { ok($e->status === 403, 'role refusal is HTTP 403'); }
throws(fn() => $nurse->write(['patient_id' => $Q, 'date' => $D, 'procedure_name' => 'Simple suture'], 'create'), 'patient not in the Surgery queue refused', 'not in the Surgery queue');
throws(fn() => $nurse->write(['patient_id' => 99999999, 'date' => $D, 'procedure_name' => 'x'], 'create'), 'unknown patient refused', 'No such patient');
$db->prepare("INSERT INTO clientts (client_id, service_id, `date`, `time`, token, user_id, deleted) VALUES (?, 8, ?, '09:00:00', 903, 1, 0)")->execute([$Q, $D]);
$qRow = (int) $db->lastInsertId();
throws(fn() => $nurse->write(['patient_id' => $Q, 'date' => $D, 'order_id' => $ORDER], 'create'), "another patient's billed act refused (Q queued in Surgery)", 'not billed for this patient');
$db->exec("DELETE FROM clientts WHERE mouvement_id = $qRow");
throws(fn() => $nurse->write(['patient_id' => $P, 'date' => $D, 'order_id' => 99999999], 'create'), 'unknown order refused', 'not billed');
$a = $nurse->write(['patient_id' => $P, 'date' => $D, 'order_id' => $ORDER], 'create')['procedure'];
ok((int) $a['patient_id'] === $P && $a['visit_date'] === $D && (int) $a['service_id'] === 8 && (int) $a['order_id'] === $ORDER, 'record keyed to patient, date, service 8 and the order');
ok(stripos($a['procedure_name'], 'Incision and drainage') === 0 && (int) $a['status'] === 1 && $a['checklist'] === [], 'name taken from the act; draft; empty checklist');
throws(fn() => $nurse->write(['patient_id' => $P, 'date' => $D, 'order_id' => $ORDER], 'create'), 'same act cannot get two records', 'already has');
$b = $nurse->write(['patient_id' => $P, 'date' => $D, 'procedure_name' => '  Wound exploration  '], 'create')['procedure'];
ok($b['procedure_name'] === 'Wound exploration' && $b['order_id'] === null, 'typed procedure (not billed) created');
throws(fn() => $nurse->write(['patient_id' => $P, 'date' => $D, 'procedure_name' => ''], 'create'), 'typed procedure needs a name', 'cannot be empty');
$v = $nurse->visit(['patient_id' => $P, 'date' => $D]);
ok(count($v['procedures']) === 2 && (int) $v['acts'][0]['procedure_id'] === (int) $a['id'], 'two procedures on the visit; the act shows its record');

echo "save + validation\n";
$save = fn($id, $f, $val, $pid = null, $c = null) => ($c ?: $nurse)->write(['patient_id' => $pid ?? $P, 'id' => $id, 'field' => $f, 'value' => $val], 'save')['procedure'];
$r = $save($a['id'], 'indication', 'Abscess left forearm, 4 cm');
ok($r['indication'] === 'Abscess left forearm, 4 cm', 'text saved and returned');
ok($m->get($P, (int) $a['id'])['indication'] === 'Abscess left forearm, 4 cm', 'persisted (re-read from the DB)');
throws(fn() => $save($a['id'], 'urgency', '9'), 'invalid code refused', 'Invalid value');
throws(fn() => $save($a['id'], 'procedure_name', 'Something else'), 'billed procedure name cannot be renamed', 'billed act');
ok($save($b['id'], 'procedure_name', 'Wound exploration and lavage')['procedure_name'] === 'Wound exploration and lavage', 'typed procedure can be renamed');
throws(fn() => $save($a['id'], 'consent_by', '1'), 'consent_by refused before consent = Yes', 'only when consent');
$save($a['id'], 'consent', '1'); $r = $save($a['id'], 'consent_by', '2');
ok((int) $r['consent_by'] === 2, 'consent_by saved after consent = Yes');
$r = $save($a['id'], 'consent', '2');
ok((int) $r['consent'] === 2 && $r['consent_by'] === null, 'consent No clears consent_by');
$save($a['id'], 'started_at', '09:00');
throws(fn() => $save($a['id'], 'ended_at', '08:30'), 'end before start refused', 'before the start');
ok($save($a['id'], 'ended_at', '09:25')['ended_at'] === '09:25', 'end time saved as HH:MM');
throws(fn() => $save($a['id'], 'follow_up_date', '2026-12-01'), 'follow-up date refused before follow-up = Yes', 'only when');
throws(fn() => $nurse->write(['patient_id' => $P, 'id' => $a['id'], 'field' => 'status', 'value' => 2], 'save'), 'status not settable through save', 'Unknown field');
throws(fn() => $nurse->write(['patient_id' => $P, 'id' => $a['id'], 'field' => 'patient_id', 'value' => $Q], 'save'), 'patient_id not settable through save', 'Unknown field');

echo "no cross-patient write\n";
throws(fn() => $save($a['id'], 'indication', 'hijack', $Q), "patient Q cannot write patient P's procedure", 'No such procedure for this patient');
throws(fn() => $nurse->write(['patient_id' => $Q, 'id' => $a['id'], 'item_code' => 'si_identity', 'response' => 1], 'checklist'), "nor its checklist", 'No such procedure');
throws(fn() => $nurse->write(['patient_id' => $Q, 'id' => $a['id']], 'complete'), "nor complete it", 'No such procedure');
throws(fn() => $nurse->write(['patient_id' => $Q, 'id' => $a['id']], 'delete'), "nor remove it", 'No such procedure');
ok($m->get($P, (int) $a['id'])['indication'] === 'Abscess left forearm, 4 cm', "P's record unchanged");
throws(fn() => $save($a['id'], 'indication', 'x', null, $manager), 'manager may not save', 'may not record');

echo "checklist\n";
$ck = fn($id, $code, $resp) => $nurse->write(['patient_id' => $P, 'id' => $id, 'item_code' => $code, 'response' => $resp], 'checklist')['procedure'];
ok($ck($a['id'], 'si_identity', 1)['checklist'] === ['si_identity' => 1], 'answer saved');
ok($ck($a['id'], 'si_identity', 2)['checklist'] === ['si_identity' => 2], 'answer changed (one row per item)');
ok($ck($a['id'], 'si_identity', '')['checklist'] === [], 'blank clears the answer');
throws(fn() => $ck($a['id'], 'si_consent', 3), 'N/A refused on consent check', 'cannot be N/A');
throws(fn() => $ck($a['id'], 'bogus', 1), 'unknown item refused', 'Unknown');

echo "complete\n";
try { $nurse->write(['patient_id' => $P, 'id' => $a['id']], 'complete'); ok(false, 'incomplete record refused'); }
catch (SurgeryIncomplete $e) { ok(count($e->missing) > 10 && in_array('Consent must be Yes to record the procedure as done', $e->missing, true), 'incomplete record refused with the missing list (' . count($e->missing) . ' items)'); }
$fields = ['urgency' => 1, 'site' => 'left forearm', 'laterality' => 1, 'consent' => 1, 'consent_by' => 1, 'anaesthesia_type' => 2,
           'anaesthesia_agent' => 'lidocaine 1 %, 5 ml', 'performed_by' => 'Nurse Test', 'procedure_note' => 'Incised, drained 20 ml pus, packed',
           'wound_class' => 4, 'closure' => 1, 'specimen' => 2, 'complication' => 2, 'condition_end' => 1, 'follow_up' => 1, 'follow_up_reason' => 1,
           'follow_up_date' => date('Y-m-d', strtotime($D . ' +2 days'))];
foreach ($fields as $f => $val) $save($a['id'], $f, $val);
foreach (SurgeryCatalogue::checklistItems() as $code => $it) $ck($a['id'], $code, 1);
$r = $nurse->write(['patient_id' => $P, 'id' => $a['id']], 'complete')['procedure'];
ok((int) $r['status'] === 2 && $r['completed_at'] && (int) $r['completed_by'] === 7, 'completed, with who and when');
throws(fn() => $save($a['id'], 'findings', 'late edit'), 'completed record is read-only', 'Reopen it');
throws(fn() => $ck($a['id'], 'si_identity', 2), 'completed checklist is read-only', 'Reopen it');
throws(fn() => $nurse->write(['patient_id' => $P, 'id' => $a['id']], 'delete'), 'completed record cannot be removed', 'Reopen it');

echo "reopen + edit\n";
throws(fn() => $nurse->write(['patient_id' => $P, 'id' => $a['id'], 'reason' => ' '], 'reopen'), 'reopen needs a reason', 'reason');
throws(fn() => $manager->write(['patient_id' => $P, 'id' => $a['id'], 'reason' => 'typo'], 'reopen'), 'manager may not reopen', 'may not record');
throws(fn() => $nurse->write(['patient_id' => $P, 'id' => $b['id'], 'reason' => 'x'], 'reopen'), 'a draft cannot be reopened', 'Only a completed');
$r = $nurse->write(['patient_id' => $P, 'id' => $a['id'], 'reason' => 'wrong site recorded'], 'reopen')['procedure'];
ok((int) $r['status'] === 1 && $r['reopen_reason'] === 'wrong site recorded' && (int) $r['reopened_by'] === 7 && $r['reopened_at'], 'reopened: draft again, reason and who kept');
ok($save($a['id'], 'site', 'right forearm')['site'] === 'right forearm', 'edit after reopen saved');
ok((int) $nurse->write(['patient_id' => $P, 'id' => $a['id']], 'complete')['procedure']['status'] === 2, 'completed again');

echo "remove (soft)\n";
$nurse->write(['patient_id' => $P, 'id' => $b['id']], 'delete');
$v = $nurse->visit(['patient_id' => $P, 'date' => $D]);
ok(count($v['procedures']) === 1 && (int) $v['procedures'][0]['id'] === (int) $a['id'], 'removed draft no longer listed');
$raw = $db->query('SELECT deleted, deleted_by FROM sg_procedure WHERE id = ' . (int) $b['id'])->fetch();
ok((int) $raw['deleted'] === 1 && (int) $raw['deleted_by'] === 7, 'row kept in the database as deleted, with who');
throws(fn() => $save($b['id'], 'findings', 'x'), 'a removed record cannot be written', 'No such procedure');

echo "history (earlier visits)\n";
$old = date('Y-m-d', strtotime($D . ' -30 days'));
$db->prepare("INSERT INTO sg_procedure (patient_id, visit_date, procedure_name, status, complication, complication_detail) VALUES (?, ?, 'Simple suture', 2, 1, 'minor bleeding')")->execute([$P, $old]);
$db->prepare("INSERT INTO sg_procedure (patient_id, visit_date, procedure_name) VALUES (?, ?, 'Other patient procedure')")->execute([$Q, $old]);
$v = $nurse->visit(['patient_id' => $P, 'date' => $D]);
ok(count($v['history']) === 1 && $v['history'][0]['visit_date'] === $old && $v['history'][0]['procedure_name'] === 'Simple suture', "earlier procedure listed in the patient's surgical history");
ok(count($v['procedures']) === 1, "today's list does not include the earlier visit");
$vq = $nurse->visit(['patient_id' => $Q, 'date' => $D]);
ok(count($vq['history']) === 1 && $vq['history'][0]['procedure_name'] === 'Other patient procedure', "each patient sees only their own history");

echo "shared clinical history (care_visit_history)\n";
ok(in_array(8, VisitHistoryModel::SERVICES, true), 'service 8 opted in to the shared History');
$h = new VisitHistoryModel($db);
$row = $h->saveField($P, $D, 8, 'allergy', '1', 7);
ok((int) $row['allergy'] === 1 && (int) $row['service_id'] === 8, 'surgery visit writes the shared History');
throws(fn() => $h->saveField($Q, $D, 8, 'allergy', '1', 7), 'not for a patient outside the Surgery queue', 'not in that queue');

echo "selftest\n";
$st = $nurse->selftest();
ok($st['summary']['fail'] === 0, 'selftest: ' . $st['summary']['pass'] . ' pass, ' . $st['summary']['warn'] . ' warn, ' . $st['summary']['fail'] . ' fail');
foreach ($st['lines'] as $l) if ($l[0] !== 'PASS') echo "      {$l[0]} {$l[1]}\n";
done();
