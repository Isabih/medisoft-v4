<?php
/**
 * Dentistry worklist chips (PLANS/08-dental §6 phase 4). READ ONLY. Merged client-side by
 * js/worklist.js when the profile has 'extra', so api/worklist.php stays untouched.
 *
 * GET ?service=9&date=YYYY-MM-DD → {status, date, available, rows: {client_id: {
 *     kind: 'new' | 'followup',            from the host queue: an earlier live Dentistry queue row
 *     previous_visit: 'YYYY-MM-DD' | null,
 *     rdv_expected: 'YYYY-MM-DD' | null,   the next RDV recorded at the patient's previous dental visit
 *     rdv_expected_state: 'on_time' | 'late' | 'early' | null,   that RDV against today's queue date
 *     rdv_set: 'YYYY-MM-DD' | null }}}     the next RDV recorded today
 * available = false when the dental tables are not installed: kind still comes from the host queue,
 * and every RDV is null (unknown), never a made-up value.
 */
require_once __DIR__ . '/lib/bootstrap.php';

$service = (int) ($_GET['service'] ?? 0);
$date = (string) ($_GET['date'] ?? '');
if (!hz_is_dental_service($service)) hz_fail('Not a dental service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) hz_fail('date must be YYYY-MM-DD');

try {
    $q = $dbh->prepare("SELECT c.client_id,
            (SELECT MAX(c2.`date`) FROM clientts c2 WHERE c2.client_id = c.client_id AND c2.service_id = c.service_id
               AND c2.`date` < c.`date` AND c2.`date` > '1970-01-01' AND (c2.deleted IS NULL OR c2.deleted = 0)) AS prev_visit
        FROM clientts c
        WHERE c.service_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
        GROUP BY c.client_id");
    $q->execute([$service, $date]);
    $rows = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[(int) $r['client_id']] = ['kind' => $r['prev_visit'] ? 'followup' : 'new', 'previous_visit' => $r['prev_visit'] ?: null,
                                        'rdv_expected' => null, 'rdv_expected_state' => null, 'rdv_set' => null];
    }
} catch (Throwable $e) {
    hz_fail('The queue could not be read', 500);
}

$available = true;
if ($rows) {
    try {
        $ids = array_keys($rows);
        $in = rd_in($ids);
        /* the RDV recorded today */
        $s = $dbh->prepare("SELECT patient_id, next_rdv FROM dn_visit WHERE service_id = ? AND visit_date = ? AND patient_id IN ($in)");
        $s->execute(array_merge([$service, $date], $ids));
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $v) $rows[(int) $v['patient_id']]['rdv_set'] = $v['next_rdv'] ?: null;
        /* the RDV recorded at the latest earlier dental visit */
        $s = $dbh->prepare("SELECT v.patient_id, v.next_rdv FROM dn_visit v
            JOIN (SELECT patient_id, MAX(visit_date) d FROM dn_visit WHERE service_id = ? AND visit_date < ? AND patient_id IN ($in) GROUP BY patient_id) last
              ON last.patient_id = v.patient_id AND last.d = v.visit_date
            WHERE v.service_id = ?");
        $s->execute(array_merge([$service, $date], $ids, [$service]));
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $rdv = $v['next_rdv'] ?: null;
            $rows[(int) $v['patient_id']]['rdv_expected'] = $rdv;
            $rows[(int) $v['patient_id']]['rdv_expected_state'] = $rdv === null ? null : ($rdv === $date ? 'on_time' : ($rdv < $date ? 'late' : 'early'));
        }
    } catch (Throwable $e) {
        $available = false;   // dental tables not installed (or unreadable): RDVs unknown, not empty
    }
}
hz_ok(['date' => $date, 'available' => $available, 'rows' => (object) $rows]);
