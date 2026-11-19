<?php
/* =============================================================================
   GET /api/patients.php?q=<text>      (the search box of "New / search client")
   -----------------------------------------------------------------------------
   Searches the WHOLE Medisoft patient register (not only the Eye-care queue) by name, UPID, phone,
   National ID or patient id. READ ONLY. At least 2 characters; every word of the text must match
   (names, UPID, phone, national id). At most 15 rows, clients already in today's Eye-care queue first.

   Each row: patientId, upid, name, age, sex, phone, queuedToday (+ token), lastVisit (the last
   Eye-care visit date, any date) so the screen can say "new to Eye-care" or "last seen ...".
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$q = trim(preg_replace('/\s+/u', ' ', (string)($_GET['q'] ?? '')));
if (mb_strlen($q) < 2) json_ok(['q' => $q, 'rows' => [], 'more' => false]);
[$match, $matchArgs] = eye_patient_match($q);

$sql = "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex, p.tel,
               (SELECT u.upid FROM upid_patients u WHERE u.patient_id = p.patient_id LIMIT 1) AS upid,
               (SELECT c.token FROM clientts c WHERE c.client_id = p.patient_id AND c.service_id = ? AND c.`date` = ?
                   AND (c.deleted IS NULL OR c.deleted = 0) ORDER BY c.mouvement_id DESC LIMIT 1) AS token_today,
               (SELECT MAX(c2.`date`) FROM clientts c2 WHERE c2.client_id = p.patient_id AND c2.service_id = ?
                   AND (c2.deleted IS NULL OR c2.deleted = 0)) AS last_visit
        FROM patients p
        WHERE $match
        ORDER BY (token_today IS NULL), p.given_name, p.family_name
        LIMIT 16";
$st = db()->prepare($sql);
$st->execute(array_merge([EYE_SERVICE_ID, date('Y-m-d'), EYE_SERVICE_ID], $matchArgs));
$all = $st->fetchAll();

$rows = [];
foreach (array_slice($all, 0, 15) as $r) {
    $rows[] = [
        'patientId'   => (int)$r['patient_id'],
        'upid'        => $r['upid'] ?: ('PID-' . $r['patient_id']),
        'name'        => patient_name($r),
        'age'         => age_int($r['raw_age']),
        'sex'         => map_sex($r['raw_sex']),
        'phone'       => $r['tel'] ?: null,
        'queuedToday' => $r['token_today'] !== null,
        'token'       => $r['token_today'] !== null ? (int)$r['token_today'] : null,
        'lastVisit'   => $r['last_visit'],
    ];
}
json_ok(['q' => $q, 'rows' => $rows, 'more' => count($all) > 15]);
