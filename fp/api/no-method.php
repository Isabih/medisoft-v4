<?php
/* =============================================================================
   /api/no-method.php - clients sent to the PF service who have no FP method yet
   -----------------------------------------------------------------------------
   GET ?limit=..  -> every patient reception has oriented to the Family Planning
                     service (clientts.service_id = FP_SERVICE_ID, not deleted)
                     whose FP enrolment has no method: no fp_enrollments row, or
                     current_method empty / 'unassigned'.

   11 Dec 2026: female clients only, and only referrals since the FP module started here.

   This is NOT the "Unfinished" list. Unfinished = consultations that were
   started and saved but never completed (api/unfinished.php). The page removes
   the unfinished clients from this list, so a client is in one or the other.
   ============================================================================= */
require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') json_error('Method not allowed', 405);
/* 11 Dec 2026: was capped at 500 (and asked for 300), so the No method yet chip stopped there whatever the real number. */
$limit = min(5000, max(1, (int)($_GET['limit'] ?? 300)));

$st = db()->prepare(
    "SELECT c.client_id AS patientId, MAX(c.date) AS lastSent, COUNT(*) AS timesSent,
            p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex, p.tel,
            up.upid, dc.district AS res_district, sc.sector AS res_sector, cc.cell AS res_cell, vg.village AS res_village,
            EXISTS (SELECT 1 FROM fp_consultations fc
                    WHERE fc.patient_id = c.client_id AND fc.status = 'completed') AS consulted
       FROM clientts c
       JOIN patients p            ON p.patient_id = c.client_id
       LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
       LEFT JOIN districts_client dc ON dc.district_id = p.district
       LEFT JOIN sectors_client sc   ON sc.sector_id   = p.sector
       LEFT JOIN cells_client cc     ON cc.cell_id     = p.cellule
       LEFT JOIN villages vg         ON vg.village_id  = p.village
       LEFT JOIN fp_enrollments e ON e.patient_id = p.patient_id
      WHERE c.service_id = ? AND c.deleted = 0
        /* 11 Dec 2026: male clients are not counted here (patients.sex 1 = male; text forms too) */
        AND COALESCE(TRIM(p.sex), '') NOT IN ('1', 'M', 'Male')
        /* 11 Dec 2026: only PF referrals since the FP module started at this centre (its first FP enrolment).
           Before that, PF visits were recorded in the old system, where the method was a billed item and not an
           FP enrolment - those women are not waiting for a method (626 of 995 had one billed). */
        AND c.date >= COALESCE((SELECT DATE(MIN(fe.created_at)) FROM fp_enrollments fe), '1970-01-01')
        AND (e.patient_id IS NULL OR e.current_method IS NULL
             OR TRIM(e.current_method) = '' OR e.current_method = 'unassigned')
      GROUP BY c.client_id, p.given_name, p.family_name, p.beneficiary, p.age, p.sex, p.tel, up.upid, dc.district, sc.sector, cc.cell, vg.village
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
        /* 7 Dec 2026: residence, for the FP List Excel export (same lookup tables as api/clients.php) */
        'residence' => [
            'district' => trim((string)($r['res_district'] ?? '')) ?: null,
            'sector'   => trim((string)($r['res_sector']   ?? '')) ?: null,
            'cell'     => trim((string)($r['res_cell']     ?? '')) ?: null,
            'village'  => trim((string)($r['res_village']  ?? '')) ?: null,
        ],
    ];
}
json_ok(['clients' => $out, 'count' => count($out)]);
