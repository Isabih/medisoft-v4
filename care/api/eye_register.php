<?php
/**
 * Eye-care register, the eye half (PLANS/03-eye-care §6 phase 5). READ ONLY.
 * The visit, patient, age/sex, catchment, final diagnosis, medicines and outcome come from
 * api/report_register.php unchanged; js/reports.js merges this answer into those rows on
 * "client_id|date". No HMIS here (decision D6: the eye-care HMIS section and its campaign
 * indicators are not established).
 *
 * GET ?service=3&date_from&date_to (≤ 92 days) → {status, available, rows: {"<client_id>|<date>": {
 *     recorded: bool,                       an eye_visit row exists for that visit
 *     context: 'Campaign'|'Regular consultation'|null,
 *     complaints: [{code, label, eye: 'RE'|'LE'|'BE'|'None'|null}]|null,   null = no eye record
 *     other_symptoms: text|null,
 *     assessed: n|null,                     how many of the 11 questions have an answer
 *     distance|pinhole|glasses|near: {right: {code,label}|null, left: {code,label}|null}|null,   (distance / pinhole / glasses / near = items 8 / 9 / 10 / 11)
 *     treatment_type: label|null, action: text|null, education: text|null }}}
 * available = false when the eye_ tables are not installed: every eye value is null (unknown), never an
 * empty list or a zero. A visit with no eye record is {recorded:false} with every value null.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/eye/EyeRules.php';

$service = (int) ($_GET['service'] ?? 0);
$from = (string) ($_GET['date_from'] ?? '');
$to = (string) ($_GET['date_to'] ?? '');
if (!hz_is_eye_service($service)) hz_fail('Not an eye-care service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) hz_fail('date_from and date_to must be YYYY-MM-DD, in order');
if ((strtotime($to) - strtotime($from)) / 86400 > 92) hz_fail('At most 92 days at a time');

$blank = ['recorded' => false, 'context' => null, 'complaints' => null, 'other_symptoms' => null, 'assessed' => null,
          'distance' => null, 'pinhole' => null, 'glasses' => null, 'near' => null, 'treatment_type' => null, 'action' => null, 'education' => null];
$rows = [];
try {
    /* the visits: the same queue rows report_register.php lists */
    $q = $dbh->prepare("SELECT c.client_id, DATE(c.`date`) d FROM clientts c
        WHERE c.service_id = ? AND DATE(c.`date`) BETWEEN ? AND ? AND (c.deleted IS NULL OR c.deleted = 0)
        GROUP BY c.client_id, DATE(c.`date`)");
    $q->execute([$service, $from, $to]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[$r['client_id'] . '|' . $r['d']] = $blank;
} catch (Throwable $e) {
    hz_fail('The register could not be read', 500);
}

$available = true;
try {
    $cat = EyeRules::catalogue();
    $label = ['context' => [], 'treatment' => [], 'eye' => [], 'sym' => []];
    foreach ($cat['contexts'] as $c) $label['context'][(int) $c['code']] = $c['label'];
    foreach ($cat['treatment_types'] as $c) $label['treatment'][(int) $c['code']] = $c['label'];
    foreach ($cat['eyes'] as $c) $label['eye'][(int) $c['code']] = $c['short'];
    foreach ($cat['symptom_groups'] as $g) foreach ($g['symptoms'] as $s) $label['sym'][(int) $s['code']] = $s['label'];
    $keyed = ['distance' => (int) $cat['distance_item'], 'pinhole' => (int) $cat['pinhole_item'], 'near' => (int) $cat['near_item'], 'glasses' => (int) $cat['glasses_item']];
    $ans = function (int $item, $code) {
        if ($code === null) return null;
        foreach (EyeRules::item($item)['options'] ?? [] as $o) if ((int) $o['code'] === (int) $code) return ['code' => (int) $o['code'], 'label' => $o['label']];
        return null;
    };

    $vs = $dbh->prepare("SELECT v.id, v.patient_id, v.visit_date, v.context, v.other_symptoms, v.treatment_type, v.treatment_action, v.education
        FROM eye_visit v WHERE v.service_id = ? AND v.visit_date BETWEEN ? AND ?");
    $vs->execute([$service, $from, $to]);
    $visitKey = [];
    foreach ($vs->fetchAll(PDO::FETCH_ASSOC) as $v) {
        $k = $v['patient_id'] . '|' . $v['visit_date'];
        if (!isset($rows[$k])) continue;   // an eye record whose queue row is gone: not a visit of this register
        $visitKey[(int) $v['id']] = $k;
        $rows[$k] = ['recorded' => true,
            'context' => $v['context'] === null ? null : ($label['context'][(int) $v['context']] ?? null),
            'complaints' => [], 'other_symptoms' => $v['other_symptoms'], 'assessed' => 0,
            'distance' => ['right' => null, 'left' => null], 'pinhole' => ['right' => null, 'left' => null],
            'glasses' => ['right' => null, 'left' => null], 'near' => ['right' => null, 'left' => null],
            'treatment_type' => $v['treatment_type'] === null ? null : ($label['treatment'][(int) $v['treatment_type']] ?? null),
            'action' => $v['treatment_action'], 'education' => $v['education']];
    }
    if ($visitKey) {
        $ids = array_keys($visitKey);
        $c = $dbh->prepare("SELECT visit_id, symptom_code, affected_eye FROM eye_complaint WHERE visit_id IN (" . rd_in($ids) . ") ORDER BY visit_id, symptom_code");
        $c->execute($ids);
        foreach ($c->fetchAll(PDO::FETCH_ASSOC) as $x) {
            $rows[$visitKey[(int) $x['visit_id']]]['complaints'][] = ['code' => (int) $x['symptom_code'], 'label' => $label['sym'][(int) $x['symptom_code']] ?? ('#' . $x['symptom_code']),
                'eye' => $x['affected_eye'] === null ? null : ($label['eye'][(int) $x['affected_eye']] ?? null)];
        }
        $a = $dbh->prepare("SELECT visit_id, item_no, right_code, left_code FROM eye_assessment WHERE visit_id IN (" . rd_in($ids) . ")");
        $a->execute($ids);
        foreach ($a->fetchAll(PDO::FETCH_ASSOC) as $x) {
            $k = $visitKey[(int) $x['visit_id']];
            $rows[$k]['assessed']++;
            foreach ($keyed as $name => $item) {
                if ((int) $x['item_no'] !== $item) continue;
                $rows[$k][$name] = ['right' => $ans($item, $x['right_code']), 'left' => $ans($item, $x['left_code'])];
            }
        }
    }
} catch (Throwable $e) {
    $available = false;   // eye_ tables missing / unreadable: everything they hold is unknown (null), never partial
    foreach ($rows as $k => $r) $rows[$k] = $blank;
}
hz_ok(['available' => $available, 'rows' => (object) $rows]);
