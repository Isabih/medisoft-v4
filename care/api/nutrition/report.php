<?php
/**
 * GET care/api/nutrition/report.php?kind=distribution|register|fbf|growth&from=YYYY-MM-DD&to=YYYY-MM-DD — read only.
 *   distribution  the ledger by product x funder x criteria: quantity and beneficiaries (requirements §2.4), and the rows
 *   register      episodes entered or discharged in the period, with entry and last measurement
 *   fbf           FBF monthly rows in the period (by month_label), women and children
 *   growth        growth-monitoring visits in the period, with the degree
 * HMIS sections are not built until their format is settled (D9).
 */
require_once __DIR__ . '/_init.php';

$from = nut_date($_GET['from'] ?? null) ?? date('Y-m-01');
$to = nut_date($_GET['to'] ?? null) ?? date('Y-m-d');
if ($from > $to) [$from, $to] = [$to, $from];
$kind = (string) ($_GET['kind'] ?? 'distribution');
$name = "TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, '')))";
$run = function (string $sql, array $args) use ($dbh) {
    $st = $dbh->prepare($sql);
    $st->execute($args);
    return $st->fetchAll(PDO::FETCH_ASSOC);
};

if ($kind === 'distribution') {
    $summary = $run('SELECT d.product_id, pr.description AS product, d.funder, d.criteria_code,
                            SUM(d.quantity) AS quantity, COUNT(DISTINCT d.patient_id) AS beneficiaries, COUNT(*) AS handouts
                     FROM nut_distribution d LEFT JOIN products pr ON pr.prod_id = d.product_id
                     WHERE d.dist_date BETWEEN ? AND ?
                     GROUP BY d.product_id, pr.description, d.funder, d.criteria_code
                     ORDER BY pr.description, d.funder, d.criteria_code', [$from, $to]);
    $rows = $run("SELECT d.*, pr.description AS product, $name AS name
                  FROM nut_distribution d LEFT JOIN products pr ON pr.prod_id = d.product_id
                  LEFT JOIN patients p ON p.patient_id = d.patient_id
                  WHERE d.dist_date BETWEEN ? AND ? ORDER BY d.dist_date, d.id", [$from, $to]);
    hz_ok(['kind' => $kind, 'from' => $from, 'to' => $to, 'summary' => $summary, 'rows' => $rows]);
}
if ($kind === 'register') {
    $rows = $run("SELECT e.*, $name AS name, p.sex, p.age AS dob, s.service AS from_service,
                         a.weight, a.height, a.muac, a.whz, a.waz, a.haz, a.bmi, a.deg_overall, a.dx_overall
                  FROM nut_enrolment e
                  LEFT JOIN patients p ON p.patient_id = e.patient_id
                  LEFT JOIN services s ON s.id = e.referred_from_service
                  LEFT JOIN nut_anthro a ON a.id = (SELECT MIN(x.id) FROM nut_anthro x WHERE x.enrolment_id = e.id)
                  WHERE e.entered_on BETWEEN ? AND ? OR e.discharge_date BETWEEN ? AND ?
                  ORDER BY e.entered_on, e.id", [$from, $to, $from, $to]);
    foreach ($rows as &$r) $r['age_days'] = hz_age_days($r['dob'], $r['entered_on']);
    hz_ok(['kind' => $kind, 'from' => $from, 'to' => $to, 'rows' => $rows]);
}
if ($kind === 'fbf') {
    $rows = $run("SELECT m.*, e.arm, e.patient_id, $name AS name, a.weight, a.height, a.muac, a.bmi, a.whz, a.waz, a.haz, a.deg_overall
                  FROM nut_fbf_month m JOIN nut_enrolment e ON e.id = m.enrolment_id
                  LEFT JOIN patients p ON p.patient_id = e.patient_id
                  LEFT JOIN nut_anthro a ON a.id = m.anthro_id
                  WHERE m.month_label BETWEEN ? AND ? ORDER BY m.month_label, e.arm, name", [substr($from, 0, 7), substr($to, 0, 7)]);
    hz_ok(['kind' => $kind, 'from' => $from, 'to' => $to, 'rows' => $rows]);
}
if ($kind === 'growth') {
    $rows = $run("SELECT v.*, g.patient_id, g.special_condition, $name AS name, p.sex,
                         a.age_days, a.weight, a.height, a.muac, a.head_circ, a.whz, a.waz, a.haz, a.hcz, a.bmiz, a.deg_overall, a.dx_overall
                  FROM nut_growth_visit v JOIN nut_growth g ON g.id = v.growth_id
                  LEFT JOIN patients p ON p.patient_id = g.patient_id
                  LEFT JOIN nut_anthro a ON a.id = v.anthro_id
                  WHERE v.visit_date BETWEEN ? AND ? ORDER BY v.visit_date, name", [$from, $to]);
    hz_ok(['kind' => $kind, 'from' => $from, 'to' => $to, 'rows' => $rows]);
}
hz_fail('Unknown report');
