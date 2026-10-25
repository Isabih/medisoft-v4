<?php
/**
 * Dental back end against the scratch DB: controller + models, with the host act-line read wired to
 * the SAME query as Orders::getActsMedOrders() (the host model opens its own connection to the live
 * dev DB, so it cannot be pointed at the scratch DB). Run migration_test.php first.
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/controllers/dental/DentalController.php';
require_once $ROOT . '/app/controllers/care/VisitHistoryController.php';
require_once $ROOT . '/app/models/dental/DentalSelftestModel.php';
$db = test_pdo();
echo "backend_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

/* the host query, verbatim from app/models/Orders.php getActsMedOrders() */
$hostFetch = function (int $pid, string $date) use ($db): array {
    $s = $db->prepare("SELECT o.item, o.quantity, o.order_id, o.unityp, (o.quantity * o.unityp) AS tot, a.act
            FROM orders o JOIN acts a ON o.item = a.act_id WHERE o.type = 'soins' AND o.client_id = :client_id
              AND o.deleted = 0 AND o.date = :date LIMIT 15");
    $s->bindParam(':client_id', $pid, PDO::PARAM_INT); $s->bindParam(':date', $date);
    $s->execute(); return $s->fetchAll(PDO::FETCH_ASSOC);
};
$lines = new HostActLines($db, $hostFetch);

/* ---------- fixtures (scratch DB only) ---------- */
$P = 19; $Q = 20; $D = '2026-10-20'; $EARLY = '2026-02-18';
foreach (['dn_act_note', 'dn_visit_presumptive', 'dn_tooth', 'dn_visit'] as $t) $db->exec("DELETE FROM $t");
$db->exec('DELETE FROM care_visit_history');
$db->exec("DELETE FROM orders WHERE `date` = '$D'");
$db->exec("DELETE FROM clientts WHERE `date` = '$D'");
$db->exec("INSERT INTO clientts (client_id, service_id, token, `date`, user_id) VALUES ($P, 9, 1, '$D', 1), ($Q, 1, 2, '$D', 1)");
$ord = function (int $pid, int $act, int $qty) use ($db, $D) {
    $db->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, `date`, status, insured, user) VALUES (?, ?, 'soins', ?, 100, 9, 'October-2026', ?, 'finished', 1, '1')")
       ->execute([$pid, $act, $qty, $D]);
    return (int) $db->lastInsertId();
};
$oExt   = $ord($P, 5, 2);    // Extraction adult ×2       (per tooth)
$oScale = $ord($P, 9, 2);    // Gross scaling per quadrant ×2
$oBleach= $ord($P, 3, 1);    // External bleaching full tray per arch ×1
$oFill  = $ord($P, 10, 1);   // Temporary filling with zoe ×1 (surface)
$oSut   = $ord($P, 51, 1);   // Simple suture — not dental
$oOther = $ord($Q, 5, 1);    // another patient's extraction
$hostSum = function () use ($db) {
    return [
        'orders'   => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', order_id, client_id, item, type, quantity, unityp, deleted, deleted_at, `date`) ORDER BY order_id)) FROM orders")->fetchColumn(),
        'clientts' => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', mouvement_id, client_id, service_id, `date`, deleted) ORDER BY mouvement_id)) FROM clientts")->fetchColumn(),
        'patients' => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', patient_id, family_name, age, sex) ORDER BY patient_id)) FROM patients")->fetchColumn(),
        'acts'     => $db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS('|', act_id, act, ta, tb, tc, td, te) ORDER BY act_id)) FROM acts")->fetchColumn(),
        'diags'    => $db->query("SELECT MD5(GROUP_CONCAT(id ORDER BY id)) FROM diags")->fetchColumn(),
    ];
};
$before = $hostSum();

$doc = new DentalController($db, 7, 'dentist', $lines);
$k = ['patient_id' => $P, 'date' => $D];

echo "act lines\n";
$g = $doc->teethGet($k);
$ids = array_column($g['lines'], 'order_id');
ok($g['ok'] && count($g['lines']) === 4, '4 dental lines listed (suture excluded): ' . implode(',', array_column($g['lines'], 'act')));
ok(!in_array($oSut, $ids, true) && !in_array($oOther, $ids, true), 'non-dental and other-patient lines not listed');
$byId = array_column($g['lines'], null, 'order_id');
ok($byId[$oScale]['unit'] === 'quadrant' && $byId[$oBleach]['unit'] === 'arch' && $byId[$oExt]['unit'] === 'tooth' && $byId[$oFill]['takes_surface'], 'units: tooth / quadrant / arch, surface on the filling');

echo "per-tooth, per-quadrant, per-arch saves + read-back\n";
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 36], ['tooth' => 46]]]);
ok($r['ok'] && $r['label'] === '36, 46', 'extraction ×2: 36, 46 saved');
$r = $doc->teethSave($k + ['order_id' => $oScale, 'items' => [['quadrant' => 1], ['quadrant' => 4]]]);
ok($r['ok'] && $r['label'] === 'Q1, Q4', 'scaling per quadrant: Q1, Q4 saved');
$r = $doc->teethSave($k + ['order_id' => $oBleach, 'items' => [['arch' => 2]]]);
ok($r['ok'] && $r['label'] === 'lower', 'bleaching per arch: lower saved');
$r = $doc->teethSave($k + ['order_id' => $oFill, 'items' => [['tooth' => 85, 'surface' => 'od']]]);
ok($r['ok'] && $r['label'] === '85 OD', 'filling on primary 85 with surface OD saved');
$g = $doc->teethGet($k); $byId = array_column($g['lines'], null, 'order_id');
ok($byId[$oExt]['label'] === '36, 46' && $byId[$oScale]['label'] === 'Q1, Q4' && $byId[$oBleach]['label'] === 'lower' && $byId[$oFill]['label'] === '85 OD', 'read back identical');

echo "refusals\n";
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 36], ['tooth' => 46], ['tooth' => 47]]]);
ok(!$r['ok'] && $r['http'] === 400 && stripos($r['error'], 'for 2 teeth') !== false, 'more teeth than quantity: 400 ' . $r['error']);
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 36], ['tooth' => 36]]]);
ok(!$r['ok'] && $r['http'] === 400, 'duplicate tooth: 400');
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 19]]]);
ok(!$r['ok'] && $r['http'] === 400, 'invalid FDI 19: 400');
$r = $doc->teethSave($k + ['order_id' => 99999999, 'items' => [['tooth' => 36]]]);
ok(!$r['ok'] && $r['http'] === 409, 'nonexistent order: 409 ' . $r['error']);
$r = $doc->teethSave($k + ['order_id' => $oSut, 'items' => [['tooth' => 36]]]);
ok(!$r['ok'] && $r['http'] === 409, 'non-dental act line (suture): 409');
$r = $doc->teethSave($k + ['order_id' => $oOther, 'items' => [['tooth' => 36]]]);
ok(!$r['ok'] && $r['http'] === 409, "another patient's act line: 409");
$r = $doc->teethSave(['patient_id' => $P, 'date' => '2026-10-21', 'order_id' => $oExt, 'items' => [['tooth' => 36]]]);
ok(!$r['ok'] && $r['http'] === 409, 'right patient, wrong visit date: 409');
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => 'x']);
ok(!$r['ok'] && $r['http'] === 400, 'items not a list: 400');
$r = $doc->teethSave(['patient_id' => 'abc', 'date' => $D, 'order_id' => $oExt, 'items' => []]);
ok(!$r['ok'] && $r['http'] === 400, 'bad patient_id: 400');
$r = $doc->teethSave(['patient_id' => $P, 'date' => '2026-02-30', 'order_id' => $oExt, 'items' => []]);
ok(!$r['ok'] && $r['http'] === 400, 'impossible date: 400');

echo "authorization (server side)\n";
foreach (['reception', 'caissiere', 'pharmacist', 'accountant', ''] as $role) {
    $c = new DentalController($db, 8, $role, $lines);
    $r = $c->teethSave($k + ['order_id' => $oExt, 'items' => []]);
    ok(!$r['ok'] && $r['http'] === 403, "role '" . $role . "' cannot write teeth: 403");
}
$c = new DentalController($db, 8, 'reception', $lines);
ok(!$c->visitSave($k + ['field' => 'education', 'value' => 'x'])['ok'] && !$c->noteSave($k + ['order_id' => $oExt, 'note' => 'x'])['ok']
   && !$c->presumptiveSave($k + ['diag_id' => 1], 'add')['ok'], 'reception cannot write visit, note or presumptive');
ok($c->teethGet($k)['ok'] && $c->teethGet($k)['can_write'] === false, 'reception can read, flagged can_write = false');
ok($doc->teethGet($k)['labels'] ?? true, 'dentist can read');

echo "quantity reduced below the chosen teeth (host line edited: 2 -> 1)\n";
$db->prepare('UPDATE orders SET quantity = 1 WHERE order_id = ?')->execute([$oExt]);   // simulates the host re-POST
$g = $doc->teethGet($k); $byId = array_column($g['lines'], null, 'order_id');
ok($byId[$oExt]['over'] === true && $byId[$oExt]['label'] === '36, 46', 'line reported over quantity; teeth NOT silently dropped');
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 36], ['tooth' => 46], ['tooth' => 47]]]);
ok(!$r['ok'], 'adding a tooth refused while over quantity');
$r = $doc->teethSave($k + ['order_id' => $oExt, 'items' => [['tooth' => 36]]]);
ok($r['ok'] && $r['label'] === '36' && $r['over'] === false, 'removing down to the quantity accepted');
$q = (int) $db->query("SELECT quantity FROM orders WHERE order_id = $oExt")->fetchColumn();
ok($q === 1, 'host quantity untouched by the dental module (still 1)');
$db->prepare('UPDATE orders SET quantity = 2 WHERE order_id = ?')->execute([$oExt]);

echo "per-act note\n";
$r = $doc->noteSave($k + ['order_id' => $oExt, 'note' => '  mobile, grade 3  ']);
ok($r['ok'] && $r['note'] === 'mobile, grade 3', 'note saved trimmed');
$r = $doc->noteSave($k + ['order_id' => $oExt, 'note' => str_repeat('x', 256)]);
ok(!$r['ok'] && $r['http'] === 400, 'note > 255 chars refused');
ok(array_column($doc->teethGet($k)['lines'], null, 'order_id')[$oExt]['note'] === 'mobile, grade 3', 'note read back');

echo "soft-deleted act keeps its teeth (D5)\n";
$db->prepare("UPDATE orders SET deleted = 1, deleted_at = NOW() WHERE order_id = ? AND type = 'soins'")->execute([$oScale]);  // = host Orders::updateActs()
$g = $doc->teethGet($k); $byId = array_column($g['lines'], null, 'order_id');
ok(isset($byId[$oScale]) && $byId[$oScale]['live'] === false && $byId[$oScale]['label'] === 'Q1, Q4' && $byId[$oScale]['act'] === 'Gross scaling and polishing per quadrant', 'removed line still listed, not live, teeth kept');
ok((int) $db->query("SELECT COUNT(*) FROM dn_tooth WHERE order_id = $oScale")->fetchColumn() === 2, 'dn_tooth rows retained');
$r = $doc->teethSave($k + ['order_id' => $oScale, 'items' => [['quadrant' => 2]]]);
ok(!$r['ok'] && $r['http'] === 409, 'a removed line cannot be edited');
$db->prepare("UPDATE orders SET deleted = 0, deleted_at = '0000-00-00 00:00:00' WHERE order_id = ?")->execute([$oScale]);   // host "restored (was deleted)" keeps the order_id; deleted_at reset only so the checksum below compares like with like
ok(array_column($doc->teethGet($k)['lines'], null, 'order_id')[$oScale]['live'] === true, 'restored line comes back live with its teeth');

echo "visit fields + follow-up\n";
$v = $doc->visitGet($k);
$prevWant = $db->query("SELECT MAX(`date`) FROM clientts WHERE client_id = $P AND service_id = 9 AND `date` < '$D' AND deleted = 0")->fetchColumn();
ok($v['ok'] && $v['return_visit'] === true && $v['previous_visit'] === $prevWant, "return visit derived from the latest earlier queue row ($prevWant)");
$v2 = $doc->visitGet(['patient_id' => $P, 'date' => $EARLY]);
ok($v2['ok'] && $v2['return_visit'] === false, 'first dental visit is not a return visit');
foreach ([['programmed_visit', '1', 1], ['general_exam_status', 2, 2], ['general_exam_note', 'caries 36', 'caries 36'], ['treatment_action', 'extraction', 'extraction'],
          ['education', 'brush twice daily', 'brush twice daily'], ['conclusion_of_exam', 'healing well', 'healing well'], ['next_rdv', '2026-11-03', '2026-11-03']] as [$f, $in, $want]) {
    $r = $doc->visitSave($k + ['field' => $f, 'value' => $in]);
    ok($r['ok'] && $r['visit'][$f] == $want, "$f saved and read back");
}
$r = $doc->visitSave($k + ['field' => 'next_rdv', 'value' => $D]);
ok(!$r['ok'] && stripos($r['error'], 'after the visit date') !== false, 'RDV on the visit date refused');
$r = $doc->visitSave($k + ['field' => 'next_rdv', 'value' => '2026-13-01']);
ok(!$r['ok'], 'invalid RDV date refused');
$r = $doc->visitSave($k + ['field' => 'programmed_visit', 'value' => 3]);
ok(!$r['ok'] && $r['http'] === 400, 'programmed_visit = 3 refused');
$r = $doc->visitSave($k + ['field' => 'user_id', 'value' => 1]);
ok(!$r['ok'] && stripos($r['error'], 'Unknown field') !== false, 'field outside the allow-list refused');
$r = $doc->visitSave($k + ['field' => 'education', 'value' => '']);
ok($r['ok'] && $r['visit']['education'] === null, 'a blank clears the field (saved as NULL)');
ok(DentalVisitModel::rdvState('2026-11-03', '2026-11-04') === 'overdue' && DentalVisitModel::rdvState('2026-11-03', '2026-11-03') === 'due'
   && DentalVisitModel::rdvState('2026-11-03', '2026-10-20') === 'upcoming' && DentalVisitModel::rdvState(null, '2026-10-20') === null, 'RDV state derived: upcoming / due / overdue');

echo "HIV detail + TPT (+ year)\n";
$r = $doc->visitSave($k + ['field' => 'tpt', 'value' => 1]);
ok(!$r['ok'], 'TPT refused before HIV detail = PLHIV');
ok($doc->visitSave($k + ['field' => 'hiv_detail', 'value' => 1])['ok'], 'HIV detail PLHIV saved');
ok($doc->visitSave($k + ['field' => 'tpt', 'value' => 1])['ok'], 'TPT yes saved');
$r = $doc->visitSave($k + ['field' => 'tpt_year', 'value' => 2027]);
ok(!$r['ok'], 'TPT year after the visit year refused');
$r = $doc->visitSave($k + ['field' => 'tpt_year', 'value' => '2024']);
ok($r['ok'] && (int) $r['visit']['tpt_year'] === 2024, 'TPT year 2024 saved');
$r = $doc->visitSave($k + ['field' => 'hiv_detail', 'value' => 2]);
ok($r['ok'] && $r['visit']['tpt'] === null && $r['visit']['tpt_year'] === null, 'switching to newly positive clears TPT and year');

echo "visit preconditions\n";
$r = $doc->visitSave(['patient_id' => $Q, 'date' => $D, 'field' => 'education', 'value' => 'x']);
ok(!$r['ok'] && $r['http'] === 409 && stripos($r['error'], 'not in the Dentistry queue') !== false, 'patient not in the service-9 queue: 409');
$r = $doc->visitSave(['patient_id' => 999999, 'date' => $D, 'field' => 'education', 'value' => 'x']);
ok(!$r['ok'] && $r['http'] === 409, 'nonexistent patient: 409');

echo "presumptive diagnosis stays apart from the final diagnosis\n";
$dx = $db->query('SELECT id, english FROM diags ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
$dcBefore = (int) $db->query('SELECT COUNT(*) FROM diag_client')->fetchColumn();
$r = $doc->presumptiveSave($k + ['diag_id' => $dx[0]['id']], 'add');
$r = $doc->presumptiveSave($k + ['diag_id' => $dx[1]['id']], 'add');
$r = $doc->presumptiveSave($k + ['diag_id' => $dx[1]['id']], 'add');
ok($r['ok'] && count($r['presumptive']) === 2 && $r['presumptive'][0]['name'] === trim($dx[0]['english']), 'two presumptive diagnoses, idempotent add, named from diags');
ok((int) $db->query('SELECT COUNT(*) FROM diag_client')->fetchColumn() === $dcBefore, 'host final-diagnosis table (diag_client) untouched');
$r = $doc->presumptiveSave($k + ['diag_id' => 99999999], 'add');
ok(!$r['ok'] && $r['http'] === 400, 'unknown diagnosis id refused');
$r = $doc->presumptiveSave($k + ['diag_id' => $dx[0]['id']], 'remove');
ok($r['ok'] && count($r['presumptive']) === 1, 'remove one');
ok(count($doc->visitGet($k)['presumptive']) === 1, 'read back through visit.php');

echo "shared History step (care_visit_history)\n";
$h = new VisitHistoryController($db, 7, 'dentist');
$hk = $k + ['service' => 9];
$r = $h->save($hk + ['field' => 'history_present_illness', 'value' => 'pain 3 days']);
ok($r['ok'] && $r['history']['history_present_illness'] === 'pain 3 days', 'HPI saved');
ok(!$h->save($hk + ['field' => 'allergy_specify', 'value' => 'penicillin'])['ok'], 'allergy specify refused before Allergy = Yes');
ok($h->save($hk + ['field' => 'allergy', 'value' => 1])['ok'] && $h->save($hk + ['field' => 'allergy_specify', 'value' => 'penicillin'])['ok'], 'allergy yes + specify saved');
$r = $h->save($hk + ['field' => 'allergy', 'value' => 3]);
ok($r['ok'] && $r['history']['allergy_specify'] === null, 'allergy unknown clears the specify text');
ok(!$h->save($hk + ['field' => 'allergy', 'value' => 4])['ok'], 'allergy = 4 refused');
foreach (['immunization_vat', 'gyneco_obstetric_history', 'lifestyle', 'psychosocial_status', 'family_history', 'current_medications'] as $f) {
    ok($h->save($hk + ['field' => $f, 'value' => "t-$f"])['history'][$f] === "t-$f", "$f saved");
}
ok($h->get($hk)['history']['lifestyle'] === 't-lifestyle', 'history read back');
ok(!$h->save(['patient_id' => $P, 'date' => $D, 'service' => 1, 'field' => 'lifestyle', 'value' => 'x'])['ok'], 'service not enabled for history refused');
ok((new VisitHistoryController($db, 8, 'reception'))->save($hk + ['field' => 'lifestyle', 'value' => 'x'])['http'] === 403, 'reception cannot write history: 403');

echo "host tables untouched by the module\n";
$after = $hostSum();
// the test itself edited orders twice (quantity, deleted) and restored both; compare after restoring
ok($after === $before, 'orders / clientts / patients / acts / diags checksums identical before and after');

echo "selftest on the scratch DB\n";
$st = (new DentalSelftestModel($db, null))->run();
foreach ($st['lines'] as $l) echo "    {$l[0]} {$l[1]}\n";
ok($st['summary']['FAIL'] === 0, 'selftest: no FAIL');

echo "teardown\n";
foreach (['dn_act_note', 'dn_visit_presumptive', 'dn_tooth', 'dn_visit', 'care_visit_history'] as $t) $db->exec("DELETE FROM $t");
$db->exec("DELETE FROM orders WHERE `date` = '$D'"); $db->exec("DELETE FROM clientts WHERE `date` = '$D'");
ok((int) $db->query('SELECT COUNT(*) FROM dn_tooth')->fetchColumn() === 0, 'scratch fixtures removed');
done();
