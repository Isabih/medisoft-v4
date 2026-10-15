<?php
/**
 * GET care/api/nutrition/programme.php — the programme page's lists (requirements Phase 3/4). Read only.
 *   active     open episodes: arm, entry date, last measurement and degree, next appointment, due/overdue
 *   referred   referrals not yet enrolled
 *   growth     the growth-monitoring register with each child's last visit
 *   counts     active per arm, referred, overdue, severe
 */
require_once __DIR__ . '/_init.php';

$today = date('Y-m-d');
$name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";

$active = $dbh->query("
    SELECT e.id, e.patient_id, e.arm, e.entered_on, $name AS name, p.sex, p.age AS dob, p.tel,
           a.measured_at AS last_measured, a.weight, a.height, a.muac, a.oedema, a.whz, a.waz, a.haz, a.bmi,
           a.deg_overall, a.dx_overall,
           GREATEST(COALESCE((SELECT MAX(f.next_rdv) FROM nut_followup f WHERE f.enrolment_id = e.id), '1000-01-01'),
                    COALESCE((SELECT MAX(m.next_rdv) FROM nut_fbf_month m WHERE m.enrolment_id = e.id), '1000-01-01')) AS next_rdv,
           GREATEST(COALESCE((SELECT MAX(f.visit_date) FROM nut_followup f WHERE f.enrolment_id = e.id), '1000-01-01'),
                    COALESCE((SELECT MAX(m.visit_date) FROM nut_fbf_month m WHERE m.enrolment_id = e.id), '1000-01-01')) AS last_visit,
           (SELECT COUNT(*) FROM nut_followup f WHERE f.enrolment_id = e.id)
             + (SELECT COUNT(*) FROM nut_fbf_month m WHERE m.enrolment_id = e.id) AS visits
    FROM nut_enrolment e
    LEFT JOIN patients p ON p.patient_id = e.patient_id
    LEFT JOIN nut_anthro a ON a.id = (SELECT MAX(x.id) FROM nut_anthro x WHERE x.enrolment_id = e.id)
    WHERE e.status = 1
    ORDER BY e.entered_on DESC, e.id DESC
    LIMIT 2000")->fetchAll(PDO::FETCH_ASSOC);

foreach ($active as &$r) {
    foreach (['next_rdv', 'last_visit'] as $k) if ($r[$k] === '1000-01-01') $r[$k] = null;
    $r['age_days'] = hz_age_days($r['dob'], $today);
    $r['due'] = $r['next_rdv'] === null ? null : ($r['next_rdv'] < $today ? 'overdue' : ($r['next_rdv'] === $today ? 'today' : 'later'));
    $r['days_overdue'] = $r['due'] === 'overdue' ? (int) date_diff(date_create($r['next_rdv']), date_create($today))->days : null;
}
unset($r);

$referred = $dbh->query("
    SELECT r.id, r.patient_id, r.referral_date, r.diagnosis, r.degree, r.notes, s.service AS from_service,
           $name AS name, p.sex, p.age AS dob
    FROM nut_referral r
    LEFT JOIN patients p ON p.patient_id = r.patient_id
    LEFT JOIN services s ON s.id = r.referred_from_service
    WHERE r.enrolment_id IS NULL
      AND NOT EXISTS (SELECT 1 FROM nut_enrolment e WHERE e.patient_id = r.patient_id AND e.status = 1)
    ORDER BY r.referral_date DESC, r.id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
foreach ($referred as &$r) $r['age_days'] = hz_age_days($r['dob'], $today);
unset($r);

$growth = $dbh->query("
    SELECT g.id, g.patient_id, g.special_condition, $name AS name, p.sex, p.age AS dob,
           (SELECT MAX(v.visit_date) FROM nut_growth_visit v WHERE v.growth_id = g.id) AS last_visit,
           (SELECT COUNT(*) FROM nut_growth_visit v WHERE v.growth_id = g.id) AS visits,
           a.deg_overall, a.dx_overall
    FROM nut_growth g
    LEFT JOIN patients p ON p.patient_id = g.patient_id
    LEFT JOIN nut_anthro a ON a.id = (SELECT MAX(x.id) FROM nut_anthro x WHERE x.growth_id = g.id)
    ORDER BY last_visit DESC, g.id DESC LIMIT 2000")->fetchAll(PDO::FETCH_ASSOC);
foreach ($growth as &$r) $r['age_days'] = hz_age_days($r['dob'], $today);
unset($r);

$counts = ['arm' => ['1' => 0, '2' => 0, '3' => 0], 'referred' => count($referred), 'overdue' => 0, 'severe' => 0, 'growth' => count($growth)];
foreach ($active as $r) {
    $counts['arm'][(string) $r['arm']]++;
    if ($r['due'] === 'overdue') $counts['overdue']++;
    if ($r['deg_overall'] === 'Severe' || (int) $r['oedema'] > 0) $counts['severe']++;
}

hz_ok(['date' => $today, 'active' => $active, 'referred' => $referred, 'growth' => $growth, 'counts' => $counts]);
