<?php
/* =============================================================================
   GET /api/register.php?from=YYYY-MM-DD&to=YYYY-MM-DD   (at most 92 days)
   -----------------------------------------------------------------------------
   The Eye-care register: one row per Eye-care visit (Medisoft's clientts, service 3), with the eye
   record of that visit and the diagnoses Medisoft recorded that day. READ ONLY.

   A visit with no eye record has record:'none' and every eye value null - unknown, never a zero or
   an empty list. When the eye_ tables are not installed, available:false and every eye value is null.
   There is no HMIS part: the eye-care HMIS section is not established (requirements, decision D6).
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$from = date_param('from', date('Y-m-d', strtotime('-6 days')));
$to   = date_param('to', date('Y-m-d'));
if ($from > $to) json_error('from must not be after to');
if ((strtotime($to) - strtotime($from)) / 86400 > 92) json_error('At most 92 days at a time');

$pdo = db();
$available = eye_tables_ready();

$q = $pdo->prepare(
    "SELECT c.client_id AS patientId, DATE(c.`date`) AS d, MIN(c.token) AS token,
            p.given_name, p.family_name, p.beneficiary, p.patient_id, p.age AS raw_age, p.sex AS raw_sex,
            up.upid AS upid
     FROM clientts c
     JOIN patients p ON p.patient_id = c.client_id
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     WHERE c.service_id = ? AND DATE(c.`date`) BETWEEN ? AND ? AND (c.deleted IS NULL OR c.deleted = 0)
     GROUP BY c.client_id, DATE(c.`date`), p.given_name, p.family_name, p.beneficiary, p.patient_id, p.age, p.sex, up.upid
     ORDER BY d DESC, token");
$q->execute([EYE_SERVICE_ID, $from, $to]);

$blank = ['record' => 'none', 'context' => null, 'complaints' => null, 'otherSymptoms' => null, 'assessed' => null,
          'distance' => null, 'pinhole' => null, 'glasses' => null, 'near' => null,
          'treatmentType' => null, 'action' => null, 'education' => null];
$rows = []; $index = [];
foreach ($q as $r) {
    $k = $r['patientId'] . '|' . $r['d'];
    $index[$k] = count($rows);
    $rows[] = ['patientId' => (int)$r['patientId'], 'date' => $r['d'], 'upid' => $r['upid'] ?: ('PID-' . $r['patientId']),
               'name' => patient_name($r), 'age' => age_int($r['raw_age']), 'sex' => map_sex($r['raw_sex']),
               'diagnoses' => null] + $blank;
}

if ($available && $rows) {
    try {
        $cat = EyeRules::catalogue();
        $lab = ['context' => [], 'treatment' => [], 'eye' => [], 'sym' => []];
        foreach ($cat['contexts'] as $c) $lab['context'][(int)$c['code']] = $c['label'];
        foreach ($cat['treatment_types'] as $c) $lab['treatment'][(int)$c['code']] = $c['label'];
        foreach ($cat['eyes'] as $c) $lab['eye'][(int)$c['code']] = $c['short'];
        foreach ($cat['symptom_groups'] as $g) foreach ($g['symptoms'] as $s) $lab['sym'][(int)$s['code']] = $s['label'];
        $keyed = ['distance' => (int)$cat['distance_item'], 'pinhole' => (int)$cat['pinhole_item'],
                  'near' => (int)$cat['near_item'], 'glasses' => (int)$cat['glasses_item']];
        $ans = function (int $item, $code) {
            if ($code === null) return null;
            foreach (EyeRules::item($item)['options'] ?? [] as $o) if ((int)$o['code'] === (int)$code) return ['code' => (int)$o['code'], 'label' => $o['label'], 'short' => $o['short']];
            return null;
        };

        $vs = $pdo->prepare("SELECT * FROM eye_visit WHERE service_id = ? AND visit_date BETWEEN ? AND ?");
        $vs->execute([EYE_SERVICE_ID, $from, $to]);
        $visitRow = [];
        foreach ($vs as $v) {
            $k = $v['patient_id'] . '|' . $v['visit_date'];
            if (!isset($index[$k])) continue;       // an eye record whose queue row is gone is not a visit of this register
            $i = $index[$k];
            $visitRow[(int)$v['id']] = $i;
            $rows[$i] = array_merge($rows[$i], [
                'record' => ($v['status'] ?? 'draft') === 'completed' ? 'completed' : 'draft',
                'context' => $v['context'] === null ? null : ($lab['context'][(int)$v['context']] ?? null),
                'contextCode' => $v['context'] === null ? null : (int)$v['context'],
                'complaints' => [], 'otherSymptoms' => $v['other_symptoms'], 'assessed' => 0,
                'distance' => ['right' => null, 'left' => null], 'pinhole' => ['right' => null, 'left' => null],
                'glasses' => ['right' => null, 'left' => null], 'near' => ['right' => null, 'left' => null],
                'treatmentType' => $v['treatment_type'] === null ? null : ($lab['treatment'][(int)$v['treatment_type']] ?? null),
                'action' => $v['treatment_action'], 'education' => $v['education'],
            ]);
        }
        if ($visitRow) {
            $ids = array_keys($visitRow);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $c = $pdo->prepare("SELECT visit_id, symptom_code, affected_eye FROM eye_complaint WHERE visit_id IN ($in) ORDER BY visit_id, symptom_code");
            $c->execute($ids);
            foreach ($c as $x) {
                $rows[$visitRow[(int)$x['visit_id']]]['complaints'][] = [
                    'code' => (int)$x['symptom_code'], 'label' => $lab['sym'][(int)$x['symptom_code']] ?? ('#' . $x['symptom_code']),
                    'eye' => $x['affected_eye'] === null ? null : ($lab['eye'][(int)$x['affected_eye']] ?? null)];
            }
            $a = $pdo->prepare("SELECT visit_id, item_no, right_code, left_code FROM eye_assessment WHERE visit_id IN ($in)");
            $a->execute($ids);
            foreach ($a as $x) {
                $i = $visitRow[(int)$x['visit_id']];
                $rows[$i]['assessed']++;
                foreach ($keyed as $name => $item) {
                    if ((int)$x['item_no'] !== $item) continue;
                    $rows[$i][$name] = ['right' => $ans($item, $x['right_code']), 'left' => $ans($item, $x['left_code'])];
                }
            }
        }
    } catch (Throwable $e) {
        error_log('[eye register] ' . $e->getMessage());
        $available = false;
        foreach ($rows as $i => $r) $rows[$i] = array_merge($r, $blank);
    }
}

/* What Medisoft's own consultation recorded those days (read only; null when it cannot be read). */
if ($rows) {
    try {
        $d = $pdo->prepare(
            "SELECT dc.client_id AS pid, DATE(dc.`date`) AS d, dg.english AS name
             FROM diag_client dc JOIN diags dg ON dg.id = dc.diag_id
             WHERE DATE(dc.`date`) BETWEEN ? AND ? AND (dc.deleted IS NULL OR dc.deleted = 0) ORDER BY dc.id");
        $d->execute([$from, $to]);
        $byKey = [];
        foreach ($d as $x) $byKey[$x['pid'] . '|' . $x['d']][] = (string)$x['name'];
        foreach ($index as $k => $i) $rows[$i]['diagnoses'] = $byKey[$k] ?? [];
    } catch (Throwable $e) { /* leave null: unknown */ }
}

json_ok(['from' => $from, 'to' => $to, 'available' => $available, 'rows' => $rows]);
