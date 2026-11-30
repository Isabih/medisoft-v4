<?php
/* =============================================================================
   /api/no-method.php - clients sent to the PF service who have no FP method yet
   -----------------------------------------------------------------------------
   GET ?limit=..  -> every patient reception has oriented to the Family Planning
                     service (clientts.service_id = FP_SERVICE_ID, not deleted)
                     whose FP enrolment has no method: no fp_enrollments row, or
                     current_method empty / 'unassigned'.

   This is NOT the "Unfinished" list. Unfinished = consultations that were
   started and saved but never completed (api/unfinished.php). The page removes
   the unfinished clients from this list, so a client is in one or the other.
   ============================================================================= */
require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') json_error('Method not allowed', 405);
$limit = min(500, max(1, (int)($_GET['limit'] ?? 300)));

$st = db()->prepare(
    "SELECT c.client_id AS patientId, MAX(c.date) AS lastSent, COUNT(*) AS timesSent,
            p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex, p.tel,
            up.upid,
            EXISTS (SELECT 1 FROM fp_consultations fc
                    WHERE fc.patient_id = c.client_id AND fc.status = 'completed') AS consulted
       FROM clientts c
       JOIN patients p            ON p.patient_id = c.client_id
       LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
       LEFT JOIN fp_enrollments e ON e.patient_id = p.patient_id
      WHERE c.service_id = ? AND c.deleted = 0
        AND (e.patient_id IS NULL OR e.current_method IS NULL
             OR TRIM(e.current_method) = '' OR e.current_method = 'unassigned')
      GROUP BY c.client_id, p.given_name, p.family_name, p.beneficiary, p.age, p.sex, p.tel, up.upid
      ORDER BY lastSent DESC
      LIMIT $limit");
$st->execute([FP_SERVICE_ID]);

$out = [];
foreach ($st->fetchAll() as $r) {
    $pid = (int)$r['patientId'];
    $out[] = [
        'patientId' => $pid,
        'id'        => $r['upid'] ?: ('PID-' . $pid),
        'upid'      => $r['upid'] ?: null,
        'name'      => patient_name($r),
        'age'       => age_int($r['raw_age']),
        'sex'       => map_sex($r['raw_sex']),
        'phone'     => $r['tel'],
        'lastSent'  => $r['lastSent'],
        'timesSent' => (int)$r['timesSent'],
        'consulted' => (int)$r['consulted'] === 1,
    ];
}
json_ok(['clients' => $out, 'count' => count($out)]);
