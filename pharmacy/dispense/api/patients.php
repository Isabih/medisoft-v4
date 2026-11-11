<?php
/**
 * GET patients.php?q=text&date=YYYY-MM-DD: with a date, only patients who have a token (clientts) on that day are searched.
 * GET patients.php?q=text: find a patient by name, patient id or insurance code (host find1_search.php rule), max 20,
 *                              each with the dates of their medicine orders still waiting and their last dispensing.
 * GET patients.php?client=ID: that patient's visits with medicine orders, newest first (max 30).
 */
require __DIR__ . '/_bootstrap.php';
$q = trim((string) param('q', ''));
$client = trim((string) param('client', ''));
if ($client !== '') {
    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $client)) fail('Bad patient id');
    $p = patient_row($pdo, $client); if (!$p) fail('Patient not found', 404);
    $v = $pdo->prepare('SELECT date, COUNT(*) AS line_count, SUM(quantity) AS units, SUM(CASE WHEN done <> 2 AND quantity > 0 THEN 1 ELSE 0 END) AS waiting, MAX(time) AS last_time
                        FROM orders WHERE client_id = ? AND type = \'med\' AND deleted = 0 GROUP BY date ORDER BY date DESC LIMIT 30');
    $v->execute([$client]);
    ok(['patient' => $p, 'visits' => array_map(function ($r) { return ['date' => $r['date'], 'lines' => (int) $r['line_count'], 'units' => (int) $r['units'], 'waiting' => (int) $r['waiting'] > 0, 'time' => $r['last_time']]; }, $v->fetchAll())]);
}
if (mb_strlen($q) < 2) ok([]);
$like = '%' . $q . '%';
$dateQ = (string) param('date', '');
$tokenSql = ''; $tokenArgs = [];
if ($dateQ !== '') {
    if (!is_ymd($dateQ)) fail('Bad date');
    /* the lookup finds patients who took a token on the selected day, whatever the service, diagnosis or medicine */
    $tokenSql = ' AND EXISTS (SELECT 1 FROM clientts t WHERE t.client_id = p.patient_id AND t.date = ? AND t.deleted = 0)';
    $tokenArgs = [$dateQ];
}
$st = $pdo->prepare('SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age, p.sex, p.tel, p.famille, p.insurance_code, p.insurance_id, ip.categorie, ip.percentage, i.id AS insu_id, i.insurance
                     FROM patients p LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id LEFT JOIN insurances i ON i.id = ip.insu_id
                     WHERE (p.patient_id = ? OR p.insurance_code = ? OR p.beneficiary LIKE ? OR CONCAT(p.given_name, \' \', p.family_name) LIKE ? OR p.tel = ?)' . $tokenSql . '
                     ORDER BY (p.patient_id = ?) DESC, p.beneficiary LIMIT 20');
$st->execute(array_merge([$q, $q, $like, $like, $q], $tokenArgs, [$q]));
$out = [];
$w = $pdo->prepare('SELECT MAX(CASE WHEN done <> 2 AND quantity > 0 THEN date END) AS waiting_date, MAX(CASE WHEN done = 2 THEN date END) AS last_done FROM orders WHERE client_id = ? AND type = \'med\' AND deleted = 0');
foreach ($st->fetchAll() as $r) {
    $p = shape_patient($r);
    if ($dateQ !== '') {   /* the token that put this patient on the selected day */
        $tk = $pdo->prepare('SELECT time, service_id FROM clientts WHERE client_id = ? AND date = ? AND deleted = 0 ORDER BY mouvement_id DESC LIMIT 1');
        $tk->execute([$p['patient_id'], $dateQ]); $tr = $tk->fetch();
        $sn = service_names($pdo);
        $p['token_time'] = $tr && $tr['time'] ? substr((string) $tr['time'], 11, 5) : null;
        $p['token_service'] = $tr ? ($sn[(int) $tr['service_id']] ?? ('Service ' . $tr['service_id'])) : null;
    }
    $w->execute([$p['patient_id']]); $x = $w->fetch();
    $p['waiting_date'] = $x['waiting_date']; $p['last_done'] = $x['last_done'];
    $out[] = $p;
}
ok($out);
