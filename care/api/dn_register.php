<?php
/**
 * Dental register, the dental half (PLANS/08-dental §6 phase 5). READ ONLY.
 * The visit, patient, age/sex, catchment, final diagnosis, medicines and outcome come from
 * api/report_register.php unchanged; js/reports.js merges this answer into those rows on
 * "client_id|date". No HMIS here (decision D8: the Dentistry HMIS section is not established).
 *
 * GET ?service=9&date_from&date_to (≤ 92 days) → {status, available, rows: {"<client_id>|<date>": {
 *     kind: 'new'|'followup', previous_visit,
 *     acts: [{order_id, act, quantity, removed, unit, items:[...]|null, label, note}],   dental act lines of that visit
 *     presumptive: [names]|null, next_rdv|null, conclusion|null, action|null, exam: 'Normal'|'Abnormal'|null }}}
 * available = false when the dn_ tables are not installed: acts still come from the host bill, but
 * teeth / presumptive / RDV are null (unknown), never empty lists or zeros.
 */
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/../../app/models/dental/DentalRules.php';
require_once __DIR__ . '/../../app/models/dental/ToothModel.php';

$service = (int) ($_GET['service'] ?? 0);
$from = (string) ($_GET['date_from'] ?? '');
$to = (string) ($_GET['date_to'] ?? '');
if (!hz_is_dental_service($service)) hz_fail('Not a dental service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) hz_fail('date_from and date_to must be YYYY-MM-DD, in order');
if ((strtotime($to) - strtotime($from)) / 86400 > 92) hz_fail('At most 92 days at a time');

$rows = [];
$byOrder = [];
try {
    /* the visits: the same queue rows report_register.php lists */
    $q = $dbh->prepare("SELECT c.client_id, DATE(c.`date`) d,
            (SELECT MAX(c2.`date`) FROM clientts c2 WHERE c2.client_id = c.client_id AND c2.service_id = c.service_id
               AND c2.`date` < c.`date` AND c2.`date` > '1970-01-01' AND (c2.deleted IS NULL OR c2.deleted = 0)) prev
        FROM clientts c WHERE c.service_id = ? AND DATE(c.`date`) BETWEEN ? AND ? AND (c.deleted IS NULL OR c.deleted = 0)
        GROUP BY c.client_id, DATE(c.`date`)");
    $q->execute([$service, $from, $to]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[$r['client_id'] . '|' . $r['d']] = ['kind' => $r['prev'] ? 'followup' : 'new', 'previous_visit' => $r['prev'] ?: null, 'acts' => [],
            'presumptive' => null, 'next_rdv' => null, 'conclusion' => null, 'action' => null, 'exam' => null];
    }
    if (!$rows) hz_ok(['available' => true, 'rows' => (object) []]);

    /* the dental act lines on those visits' bills (removed lines too: they are flagged, not hidden) */
    $clients = array_values(array_unique(array_map(fn($k) => (int) explode('|', $k)[0], array_keys($rows))));
    $s = $dbh->prepare("SELECT o.order_id, o.client_id, o.`date` d, o.quantity, o.deleted, a.act, a.speciality
        FROM orders o JOIN acts a ON a.act_id = o.item
        WHERE o.type = 'soins' AND o.`date` BETWEEN ? AND ? AND o.client_id IN (" . rd_in($clients) . ") ORDER BY o.order_id");
    $s->execute(array_merge([$from, $to], $clients));
    $byOrder = [];
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $o) {
        $k = $o['client_id'] . '|' . $o['d'];
        if (!isset($rows[$k]) || !DentalRules::isDentalAct((string) $o['act'], $o['speciality'])) continue;
        $byOrder[(int) $o['order_id']] = $k;
        $rows[$k]['acts'][] = ['order_id' => (int) $o['order_id'], 'act' => $o['act'], 'quantity' => (int) $o['quantity'], 'removed' => (int) $o['deleted'] === 1,
                               'unit' => DentalRules::unitOf((string) $o['act']), 'items' => null, 'label' => null, 'note' => null];
    }
} catch (Throwable $e) {
    hz_fail('The register could not be read', 500);
}

$available = true;
try {
    $vs = $dbh->prepare("SELECT v.id, v.patient_id, v.visit_date, v.next_rdv, v.conclusion_of_exam, v.treatment_action, v.general_exam_status
        FROM dn_visit v WHERE v.service_id = ? AND v.visit_date BETWEEN ? AND ?");
    $vs->execute([$service, $from, $to]);
    $visitKey = [];
    foreach ($rows as $k => $r) { $rows[$k]['presumptive'] = []; }   // tables readable: "none" is now a fact
    foreach ($vs->fetchAll(PDO::FETCH_ASSOC) as $v) {
        $k = $v['patient_id'] . '|' . $v['visit_date'];
        if (!isset($rows[$k])) continue;
        $visitKey[(int) $v['id']] = $k;
        $rows[$k]['next_rdv'] = $v['next_rdv'] ?: null;
        $rows[$k]['conclusion'] = $v['conclusion_of_exam'];
        $rows[$k]['action'] = $v['treatment_action'];
        $rows[$k]['exam'] = $v['general_exam_status'] === null ? null : ((int) $v['general_exam_status'] === 1 ? 'Normal' : 'Abnormal');
    }
    if ($visitKey) {
        $p = $dbh->prepare("SELECT p.visit_id, COALESCE(NULLIF(TRIM(d.english), ''), d.french, CONCAT('#', p.diag_id)) name
            FROM dn_visit_presumptive p LEFT JOIN diags d ON d.id = p.diag_id WHERE p.visit_id IN (" . rd_in(array_keys($visitKey)) . ") ORDER BY p.id");
        $p->execute(array_keys($visitKey));
        foreach ($p->fetchAll(PDO::FETCH_ASSOC) as $x) $rows[$visitKey[(int) $x['visit_id']]]['presumptive'][] = $x['name'];
    }
    if ($byOrder) {
        $t = $dbh->prepare("SELECT order_id, tooth, quadrant, arch, surface FROM dn_tooth WHERE order_id IN (" . rd_in(array_keys($byOrder)) . ") ORDER BY order_id, COALESCE(tooth, quadrant, arch)");
        $t->execute(array_keys($byOrder));
        $items = [];
        foreach ($t->fetchAll(PDO::FETCH_ASSOC) as $x) $items[(int) $x['order_id']][] = ToothModel::item($x);
        $n = $dbh->prepare("SELECT order_id, note FROM dn_act_note WHERE order_id IN (" . rd_in(array_keys($byOrder)) . ")");
        $n->execute(array_keys($byOrder));
        $notes = [];
        foreach ($n->fetchAll(PDO::FETCH_ASSOC) as $x) $notes[(int) $x['order_id']] = $x['note'];
        foreach ($rows as $k => &$r) foreach ($r['acts'] as &$a) {
            $a['items'] = $items[$a['order_id']] ?? [];
            $a['label'] = ToothModel::label($a['items']);
            $a['note'] = $notes[$a['order_id']] ?? null;
        }
        unset($r, $a);
    }
} catch (Throwable $e) {
    $available = false;   // dn_ tables missing / unreadable: everything they hold is unknown (null), never partial
    foreach ($rows as $k => $r) {
        foreach (['presumptive', 'next_rdv', 'conclusion', 'action', 'exam'] as $f) $rows[$k][$f] = null;
        foreach ($r['acts'] as $i => $a) { $rows[$k]['acts'][$i]['items'] = null; $rows[$k]['acts'][$i]['label'] = null; $rows[$k]['acts'][$i]['note'] = null; }
    }
}
hz_ok(['available' => $available, 'rows' => (object) $rows]);
