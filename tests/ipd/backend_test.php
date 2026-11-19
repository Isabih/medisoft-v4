<?php
/**
 * Isolated inpatient workflow. Synthetic patients only. No payment provider and no RHIE call.
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/ipd/AdmissionModel.php';
require_once $ROOT . '/app/models/ipd/BedModel.php';
require_once $ROOT . '/app/models/ipd/MarModel.php';
require_once $ROOT . '/app/models/ipd/ObservationModel.php';
require_once $ROOT . '/app/models/ipd/OxygenModel.php';
require_once $ROOT . '/app/models/ipd/CensusModel.php';
require_once $ROOT . '/app/models/ipd/IpdAccess.php';
require_once $ROOT . '/app/models/ipd/IpdSelftestModel.php';
require_once $ROOT . '/app/models/care/VisitHistoryModel.php';
require_once $ROOT . '/app/models/care/PhysicalExamModel.php';
require_once $ROOT . '/app/controllers/ipd/IpdController.php';
require_once $ROOT . '/settings/admin_guard.php';

$db = ipd_pdo();
echo "backend_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";
ipd_ensure_schema($db);
$today = date('Y-m-d');
$clock = $today . ' 07:00:00';

$db->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['ipd_mar_slot','ipd_mar_stop','ipd_observation','ipd_oxygen','ipd_therapy','ipd_transfer','ipd_admission','ipd_bed','ipd_room','care_visit_history','care_physical_exam','vital_sign','progress_note','posologies','orders','hospitals','receipts','diag_client','patients','clientts'] as $t) {
    $db->exec("TRUNCATE TABLE `$t`");
}
$db->exec('SET FOREIGN_KEY_CHECKS=1');
foreach (['services', 'users', 'acts', 'products', 'diags'] as $t) $db->exec("DELETE FROM `$t`");
$db->exec("INSERT INTO services (id, service) VALUES (1, 'OPD ADULTS'), (9, 'DENTISTRY')");
$db->exec("INSERT INTO users (id, fullname, post, username, password) VALUES (1, 'Test Nurse', 'nurse', 'ipd-test', 'not-a-real-password')");
$db->exec("INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te) VALUES
    (161, 'soins', 'Oxygen therapy [per hour]', 1200, 1200, 1200, 1200, 1200),
    (164, 'soins', 'MORGUE PER DAY', 100, 100, 100, 100, 100)");
$db->exec("INSERT INTO products (prod_id, description) VALUES (50, 'Paracetamol')");
$db->exec("INSERT INTO diags (id, english, french) VALUES (7, 'Malaria', 'Paludisme')");
foreach ([910001 => 'One', 910002 => 'Two', 910009 => 'Dental'] as $id => $name) {
    $db->prepare('INSERT INTO patients (patient_id, family_name, given_name, sex, age) VALUES (?,?,?,?,?)')->execute([$id, $name, 'Synthetic', 2, '1990-01-01']);
}

function add_stay(PDO $db, int $patient, int $quantity, string $today, string $clock): array
{
    $db->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, time, date, cache, deleted, user)
        VALUES (?,?, 'hospitalisation', ?, 1000, 1, ?, ?, 0, 0, '1')")->execute([(string) $patient, '1', $quantity, $clock, $today]);
    $order = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO hospitals (entry_date, exit_date, order_id, client_id, date, user, deleted) VALUES (?,?,?,?,?,1,0)')
        ->execute([$today, $today, $order, $patient, $today]);
    return ['order' => $order, 'hosp' => (int) $db->lastInsertId()];
}

echo "admission\n";
$adm = new AdmissionModel($db);
$beds = new BedModel($db);
$room = $beds->saveRoom(null, 'Ward A', 1, 1);
$bed1 = $beds->saveBed(null, (int) $room['id'], '1', 1);
$bed2 = $beds->saveBed(null, (int) $room['id'], '2', 1);
$a = add_stay($db, 910001, 3, $today, $clock);
$first = $adm->openFromHospital($a['hosp'], 1);
$second = $adm->openFromHospital($a['hosp'], 1);
ok((int) $first['id'] === (int) $second['id'], 'opening the same hospitalisation returns the same admission');
ok((int) $db->query('SELECT COUNT(*) FROM ipd_admission')->fetchColumn() === 1, 'one admission row per hospitals id');
$b = add_stay($db, 910002, 1, $today, $clock);
$other = $adm->openFromHospital($b['hosp'], 1);
$again = add_stay($db, 910001, 1, $today, $clock);
throws(fn() => $adm->openFromHospital($again['hosp'], 1), 'a patient cannot have two open admissions', 'open admission');
$adm->saveField((int) $first['id'], 'source', 1, 1);
$adm->saveField((int) $first['id'], 'referring_facility', 'District hospital', 1);
$adm->saveField((int) $first['id'], 'catchment', 1, 1);
throws(fn() => $adm->saveField((int) $first['id'], 'tpt', 1, 1), 'TPT is only for a known PLHIV status', 'PLHIV');
$adm->saveField((int) $first['id'], 'hiv_detail', 1, 1);
$adm->saveField((int) $first['id'], 'tpt', 1, 1);
ok((int) $adm->saveField((int) $first['id'], 'tpt_year', (int) date('Y'), 1)['tpt_year'] === (int) date('Y'), 'TPT year is stored for a known PLHIV status');
$adm->saveField((int) $other['id'], 'source', 2, 1);
$adm->saveField((int) $other['id'], 'admitted_from_service', 1, 1);
$adm->saveField((int) $other['id'], 'catchment', 2, 1);

echo "beds\n";
$adm->assignBed((int) $first['id'], (int) $room['id'], (int) $bed1['id'], 1);
throws(fn() => $adm->assignBed((int) $other['id'], (int) $room['id'], (int) $bed1['id'], 1), 'a second patient cannot take the same bed', 'bed');
$hold = ipd_pdo();
$hold->exec('SET innodb_lock_wait_timeout = 2');
$wait = ipd_pdo();
$wait->exec('SET innodb_lock_wait_timeout = 1');
$hold->beginTransaction();
$hold->prepare('SELECT id FROM ipd_bed WHERE id = ? FOR UPDATE')->execute([(int) $bed2['id']]);
$locked = false;
try { (new AdmissionModel($wait))->assignBed((int) $other['id'], (int) $room['id'], (int) $bed2['id'], 1); }
catch (Throwable $e) { $locked = stripos($e->getMessage(), 'lock') !== false || stripos($e->getMessage(), 'bed') !== false; }
$hold->rollBack();
ok($locked, 'a second connection cannot allocate a bed while the first holds it');
try {
    $db->prepare('UPDATE ipd_admission SET bed_id = ?, room_id = ?, waiting_room = 0 WHERE id = ?')->execute([(int) $bed1['id'], (int) $room['id'], (int) $other['id']]);
    ok(false, 'the open-bed unique key did not reject a duplicate');
} catch (PDOException $e) {
    ok((int) ($e->errorInfo[1] ?? 0) === 1062, 'the open-bed unique key rejects a duplicate [' . $e->getMessage() . ']');
}
$hospitalsBefore = (int) $db->query('SELECT COUNT(*) FROM hospitals')->fetchColumn();
$moved = $adm->transfer((int) $first['id'], (int) $room['id'], (int) $bed2['id'], 'Needs the window bed', 1);
ok((int) $moved['id'] === (int) $first['id'], 'a transfer keeps the same admission');
ok((int) $db->query('SELECT COUNT(*) FROM hospitals')->fetchColumn() === $hospitalsBefore, 'a transfer does not create a hospitalisation');
ok((int) $db->query('SELECT COUNT(*) FROM ipd_transfer')->fetchColumn() === 1, 'the transfer is recorded');

echo "medication\n";
$db->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, time, date, cache, deleted, user)
    VALUES ('910001', '50', 'med', 1, 100, 1, ?, ?, 0, 0, '1')")->execute([$clock, $today]);
$med = (int) $db->lastInsertId();
$db->prepare('INSERT INTO posologies (order_id, client_id, prod_id, item, posologie, duration, date, deleted) VALUES (?,?,?,?,?,?,?,0)')
    ->execute([$med, '910001', 50, '50', '1-0-1', '2', $today]);
$mar = new MarModel($db, $adm);
$day = $mar->day((int) $first['id'], $today);
$times = array_map(fn($r) => $r['scheduled_at'], $day['slots']);
ok(in_array($today . ' 08:00:00', $times, true) && in_array($today . ' 20:00:00', $times, true), '1-0-1 creates 08:00 and 20:00');
$slot = null;
foreach ($day['slots'] as $row) if ($row['scheduled_at'] === $today . ' 08:00:00') $slot = $row;
$mar->record((int) $first['id'], (int) $slot['id'], 910001, ['status' => 2, 'dosage' => '1', 'route' => 1, 'administered_at' => $today . ' 08:05:00'], 1);
$evening = null;
foreach ($day['slots'] as $row) if ($row['scheduled_at'] === $today . ' 20:00:00') $evening = $row;
$bare = $mar->record((int) $first['id'], (int) $evening['id'], 910001, ['status' => 2], 1);
ok($bare['route'] === null && $bare['dosage'] === '1', 'Administered can be recorded from the prescription dose without a route');
throws(fn() => $mar->record((int) $first['id'], (int) $slot['id'], 910002, ['status' => 4, 'not_given_reason' => 'no'], 1), 'a dose for another patient is rejected', 'not found');
$db->prepare('UPDATE posologies SET posologie = ? WHERE order_id = ?')->execute(['0-0-1', $med]);
$mar->regenerate((int) $first['id']);
$kept = $db->prepare('SELECT status FROM ipd_mar_slot WHERE id = ?');
$kept->execute([(int) $slot['id']]);
ok((int) $kept->fetchColumn() === 2, 'a recorded dose survives a prescription change');
$tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
$gone = $db->prepare('SELECT COUNT(*) FROM ipd_mar_slot WHERE order_id = ? AND scheduled_at = ?');
$gone->execute([$med, $tomorrow . ' 08:00:00']);
ok((int) $gone->fetchColumn() === 0, 'a future pending slot that left the schedule is removed');
$medQty = $db->prepare('SELECT quantity FROM orders WHERE order_id = ?');
$medQty->execute([$med]);
ok((int) $medQty->fetchColumn() === 1, 'the host prescription quantity was not rewritten');

echo "observations, history, progress\n";
$obs = new ObservationModel($db, $adm);
$saved = $obs->save((int) $first['id'], 910001, ['taken_at' => $today . ' 11:00:00', 'height' => 170, 'weight' => 70, 'temp' => 36.5, 'note' => 'Comfortable'], 1);
ok(isset($saved['vitals']['height'], $saved['vitals']['bmi']) && $saved['note'] === 'Comfortable', 'vitals are stored and BMI is calculated');
$vitalRows = (int) $db->query('SELECT COUNT(*) FROM vital_sign WHERE patient_id = 910001')->fetchColumn();
ok($vitalRows >= 4, 'the values are in vital_sign');
ok((int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ipd_vital'")->fetchColumn() === 0, 'there is no second vital table');
$history = new VisitHistoryModel($db);
$history->saveField(910001, $today, 1, 'history_present_illness', 'Fever for two days', 1);
throws(fn() => $history->saveField(910009, $today, 9, 'lifestyle', 'none', 1), 'dental history still requires a queue row', 'queue');
$db->prepare('INSERT INTO clientts (client_id, service_id, date, deleted) VALUES (910009, 9, ?, 0)')->execute([$today]);
$history->saveField(910009, $today, 9, 'lifestyle', 'none', 1);
ok((new VisitHistoryModel($db))->find(910009, $today, 9)['lifestyle'] === 'none', 'a queued dental visit can still save history');
$exam = new PhysicalExamModel($db);
$exam->save(910001, $today, 1, 1, 2, ['rashes'], 'Mild', 1);
$exam->save(910001, $today, 1, 1, '', [], null, 1);
ok($exam->forVisit(910001, $today, 1) === [], 'a blank examination status clears the row');
$db->prepare('INSERT INTO progress_note (patient_id, practitioner, consultation, date_time, subjective, objective, assessment, plan, user_id, created_at) VALUES (910001, 1, ?, ?, ?, ?, ?, ?, 1, NOW())')
    ->execute(['Review', $today . ' 12:00:00', 'Better', 'Afebrile', 'Improving', 'Continue']);
$db->prepare('INSERT INTO progress_note (patient_id, practitioner, consultation, date_time, subjective, objective, assessment, plan, user_id, created_at) VALUES (910001, 1, ?, ?, ?, ?, ?, ?, 1, NOW())')
    ->execute(['Old', $today . ' 01:00:00', 'Before', 'Before', 'Before', 'Before']);
$notes = $adm->progressNotes(910001, $first['admitted_at'], null);
ok(count($notes) === 1 && $notes[0]['subjective'] === 'Better', 'only notes inside the stay are returned');

echo "oxygen and discharge\n";
$oxy = new OxygenModel($db, $adm);
$oxy->save((int) $first['id'], 910001, ['start_at' => $today . ' 10:00:00', 'end_at' => $today . ' 11:30:00', 'flow_lpm' => 2, 'spo2_start' => 88, 'spo2_end' => 96, 'delivery' => 1], 1);
$offer = $oxy->offer((int) $first['id'], 910001);
ok($offer['exact_hours'] === 1.5 && (int) $offer['act']['act_id'] === 161, 'the per-hour catalogue act is offered');
throws(fn() => $oxy->bill((int) $first['id'], 910001, 161, 1, false), 'oxygen billing needs confirmation', 'confirm');
throws(fn() => $oxy->bill((int) $first['id'], 910001, 164, 1, true), 'a different act is refused', 'not the oxygen');
$db->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, date, cache, deleted) VALUES ('910001', '161', 'soins', 5, 1200, 1, ?, 1, 0)")->execute([$today]);
$paidLine = (int) $db->lastInsertId();
throws(fn() => $oxy->bill((int) $first['id'], 910001, 161, 1, true), 'an existing oxygen line is not changed', 'not changed');
$qty = $db->prepare('SELECT quantity, cache FROM orders WHERE order_id = ?');
$qty->execute([$paidLine]);
$paid = $qty->fetch(PDO::FETCH_ASSOC);
ok((int) $paid['quantity'] === 5 && (int) $paid['cache'] === 1, 'the paid oxygen line is untouched');
$db->prepare('DELETE FROM orders WHERE order_id = ?')->execute([$paidLine]);
$bill = $oxy->bill((int) $first['id'], 910001, 161, 1, true);
ok((int) $bill['quantity'] === 2, 'the bill uses the whole-hour quantity');
$oxy->save((int) $first['id'], 910001, ['start_at' => $today . ' 12:00:00', 'end_at' => $today . ' 13:00:00', 'delivery' => 1], 1);
throws(fn() => $oxy->bill((int) $first['id'], 910001, 161, 1, true), 'a second bill does not overwrite today', 'not changed');
$qty->execute([(int) $bill['order_id']]);
ok((int) $qty->fetchColumn() === 2, 'the first oxygen quantity stays 2');

$mar->stop((int) $first['id'], $med, 910001, 'Course finished', 1, $today . ' 21:00:00');
$db->prepare('INSERT INTO ipd_mar_slot (admission_id, order_id, scheduled_at, status, dosage) VALUES (?,?,?,1,?)')
    ->execute([(int) $first['id'], $med, $tomorrow . ' 21:00:00', '1']);
ok((new IpdSelftestModel($db))->run()['summary']['fail'] > 0, 'a pending dose after a stop fails the self-test');
$db->prepare('DELETE FROM ipd_mar_slot WHERE admission_id = ? AND scheduled_at = ?')->execute([(int) $first['id'], $tomorrow . ' 21:00:00']);

$db->prepare('UPDATE orders SET cache = 1 WHERE order_id = ?')->execute([$a['order']]);
$closed = $adm->discharge((int) $first['id'], ['discharge_status' => 2, 'discharged_at' => $today . ' 23:00:00', 'clinical_summary' => 'Went home', 'confirm' => 'yes'], 1);
$ward = $db->prepare('SELECT quantity, cache, deleted FROM orders WHERE order_id = ?');
$ward->execute([$a['order']]);
$wardRow = $ward->fetch(PDO::FETCH_ASSOC);
$exit = $db->prepare('SELECT exit_date FROM hospitals WHERE id_hosp = ?');
$exit->execute([$a['hosp']]);
ok($exit->fetchColumn() === $today, 'discharge writes hospitals.exit_date');
ok((int) $wardRow['quantity'] === 3 && (int) $wardRow['deleted'] === 0 && (int) $wardRow['cache'] === 1, 'the paid ward order is not edited');
ok((int) $closed['nights_spent'] === 1 && (int) $closed['nights_billed'] === 3 && !empty($closed['nights_differ']), 'nights spent and nights billed are both shown');
$ordersBefore = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$died = $adm->discharge((int) $other['id'], ['discharge_status' => 4, 'discharged_at' => $today . ' 23:00:00', 'autopsy' => 2, 'clinical_summary' => 'Died on the ward'], 1);
ok((int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $ordersBefore, 'death does not create a morgue order');
ok(count($died['morgue_acts']) >= 1, 'a catalogue morgue act is offered and not inserted');

echo "census, access, labels\n";
$chips = (new CensusModel($db))->bedChips();
ok($chips['available'] === true && !isset($chips['rows']['910001']), 'a discharged patient has no bed chip');
$check = (new IpdSelftestModel($db))->run();
ok((int) $check['summary']['fail'] === 0, 'self-test has no failures');
$db->prepare('UPDATE hospitals SET exit_date = DATE_SUB(exit_date, INTERVAL 2 DAY) WHERE id_hosp = ?')->execute([$a['hosp']]);
ok((new IpdSelftestModel($db))->run()['summary']['fail'] > 0, 'a discharged stay whose exit date is not the discharge day fails the self-test');
$db->prepare('UPDATE hospitals SET exit_date = ? WHERE id_hosp = ?')->execute([$today, $a['hosp']]);
throws(fn() => (new IpdController($db, 1, 'nurse'))->getAdmission(999999, 910001), 'an unknown admission is not found', 'not found');
throws(fn() => (new IpdController($db, 1, 'nurse'))->getAdmission(0, 910001), 'a missing admission id is rejected', 'required');
$ctl = new IpdController($db, 1, 'cashier');
$read = $ctl->getAdmission((int) $first['id'], 910001);
ok($read['can_write'] === false, 'a cashier can read and cannot write');
throws(fn() => $ctl->save(['admission_id' => $first['id'], 'patient_id' => 910001, 'field' => 'education', 'value' => 'x']), 'a cashier write is refused', 'role');
throws(fn() => (new IpdController($db, 1, 'nurse'))->getAdmission((int) $first['id'], 910002), 'another patient’s id does not open this admission', 'not found');
ok(IpdAccess::canWrite('nurse') && !IpdAccess::canWrite('cashier'), 'nurse may write and cashier may not');
$_SESSION['valid_user'] = 'harness';
$_SESSION['post'] = 'nurse';
ok(medisoft_is_admin() === false, 'a nurse is not the settings administrator');
$_SESSION['post'] = 'admin';
ok(medisoft_is_admin() === true, 'an admin is the settings administrator');

$adult = file_get_contents($ROOT . '/opd/opd-adult.php');
$profiles = file_get_contents($ROOT . '/care/js/care-profiles.js');
ok(str_contains($adult, "\$hz_ipd ? 'Inpatient'") && str_contains($adult, "'Screening'"), 'the inpatient label is conditional and Screening remains');
ok(str_contains($profiles, "assessRow:   'Screening'") && str_contains($profiles, "P.assessRow = 'Dental Records'") && str_contains($profiles, "P.assessRow = 'Inpatient'"), 'other profiles keep their labels');
$probe = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/auth_probe.php') . ' 2>/dev/null');
ok(is_string($probe) && str_contains($probe, 'Not logged in'), 'the census API refuses a missing session');
done();
