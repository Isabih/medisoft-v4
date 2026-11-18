<?php
/**
 * Mental Health register, the programme half. READ ONLY.
 * Patient, diagnosis, medicines and outcome stay on api/report_register.php.
 * This adds the programme columns. Missing values are null, never zero.
 * There is no Mental Health HMIS section (decision D12).
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/mental/MentalCatalogue.php';

$service = (int) ($_GET['service'] ?? 0);
$from = (string) ($_GET['date_from'] ?? '');
$to = (string) ($_GET['date_to'] ?? '');
if (!hz_is_mental_service($service)) hz_fail('Not a mental health service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) hz_fail('date_from and date_to must be YYYY-MM-DD, in order');
if ((strtotime($to) - strtotime($from)) / 86400 > 92) hz_fail('At most 92 days at a time');

$rows = [];
try {
    $q = $dbh->prepare("SELECT c.client_id, DATE(c.`date`) d
        FROM clientts c WHERE c.service_id = ? AND DATE(c.`date`) BETWEEN ? AND ? AND (c.deleted IS NULL OR c.deleted = 0)
        GROUP BY c.client_id, DATE(c.`date`)");
    $q->execute([$service, $from, $to]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[$r['client_id'] . '|' . $r['d']] = [
            'kind' => null, 'programme_status' => null, 'classification' => null,
            'phq_total' => null, 'phq_severity' => null, 'item9_positive' => null,
            'treatment_type' => null, 'treatment_action' => null, 'next_rdv' => null,
        ];
    }
} catch (Throwable $e) {
    hz_fail('The queue for this register could not be read', 500);
}

$available = true;
if ($rows) {
    try {
        $cat = MentalCatalogue::all();
        $v = $dbh->prepare("SELECT patient_id, visit_date, enrolment_id, classification, phq_total, phq_severity, phq_item9_positive, treatment_type, treatment_action, next_rdv
            FROM mh_visit WHERE service_id = ? AND visit_date BETWEEN ? AND ?");
        $v->execute([$service, $from, $to]);
        $found = $v->fetchAll(PDO::FETCH_ASSOC);
        $eids = array_values(array_unique(array_map(fn($r) => (int) $r['enrolment_id'], $found)));
        $status = [];
        $earlier = [];
        if ($eids) {
            $in = implode(',', array_fill(0, count($eids), '?'));
            $s = $dbh->prepare("SELECT id, programme_status FROM mh_enrolment WHERE id IN ($in)");
            $s->execute($eids);
            foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $e) $status[(int) $e['id']] = (int) $e['programme_status'];
            $s = $dbh->prepare("SELECT enrolment_id, visit_date FROM mh_visit WHERE enrolment_id IN ($in)");
            $s->execute($eids);
            foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $e) $earlier[(int) $e['enrolment_id']][] = $e['visit_date'];
        }
        foreach ($found as $r) {
            $key = $r['patient_id'] . '|' . $r['visit_date'];
            if (!isset($rows[$key])) continue;
            $before = 0;
            foreach ($earlier[(int) $r['enrolment_id']] ?? [] as $d) if ($d < $r['visit_date']) $before++;
            $st = $status[(int) $r['enrolment_id']] ?? null;
            $rows[$key] = [
                'kind' => $before ? 'followup' : 'initial',
                'programme_status' => $st ? ($cat['programme_status'][(string) $st] ?? null) : null,
                'classification' => $r['classification'] !== null ? ($cat['classification'][(string) $r['classification']] ?? null) : null,
                'phq_total' => $r['phq_total'] !== null ? (int) $r['phq_total'] : null,
                'phq_severity' => $r['phq_severity'] !== null ? ($cat['phq_severity'][(string) $r['phq_severity']] ?? null) : null,
                'item9_positive' => $r['phq_item9_positive'] !== null ? (int) $r['phq_item9_positive'] : null,
                'treatment_type' => $r['treatment_type'] !== null ? ($cat['treatment_type'][(string) $r['treatment_type']] ?? null) : null,
                'treatment_action' => $r['treatment_action'],
                'next_rdv' => ($r['next_rdv'] && $r['next_rdv'] > '1970-01-01') ? $r['next_rdv'] : null,
            ];
        }
    } catch (Throwable $e) {
        $available = false;
    }
}
hz_ok(['available' => $available, 'rows' => (object) $rows]);
