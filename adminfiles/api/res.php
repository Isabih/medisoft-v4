<?php
/**
 * Generic resource endpoint, driven by _resources.php.
 *
 *   GET  res.php?action=list&res=documents[&parent=ID]   rows (up to 1000), with the joined display columns
 *   GET  res.php?action=get&res=documents&id=N           one row
 *   GET  res.php?action=lookup                           options for the user / staff pickers
 *   GET  res.php?action=summary                          the overview figures for this role
 *   POST res.php?action=save&res=documents   {id?, parent_id?, ...fields}   insert or update
 *   POST res.php?action=delete&res=documents {id}                           soft delete (deleted = 1)
 * Files are handled by file.php. Every write is attributed to the session user and runs in a transaction.
 */
require __DIR__ . '/_bootstrap.php';

$R = adm_resources();
$action = (string) param('action', 'list');
$today = date('Y-m-d');

/* patient search for the Night duty picker: by patient code (id) or by name, 20 at most */
if ($action === 'patients') {
    require_editor();
    $q = trim((string) param('q', '')); if (mb_strlen($q) < 2 && !ctype_digit($q)) ok([]);
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    /* same sources as the care patient search: UPID code, given/family name, and the registered "beneficiary" name */
    $sql = "SELECT p.patient_id, u.upid, p.family_name, p.given_name, p.beneficiary FROM patients p LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
            WHERE u.upid LIKE ? OR p.given_name LIKE ? OR p.family_name LIKE ? OR p.beneficiary LIKE ? OR CONCAT_WS(' ', p.family_name, p.given_name) LIKE ? OR CONCAT_WS(' ', p.given_name, p.family_name) LIKE ?" . (ctype_digit($q) ? ' OR p.patient_id = ?' : '') . '
            ORDER BY p.family_name, p.given_name, p.beneficiary LIMIT 20';
    $args = [$like, $like, $like, $like, $like, $like]; if (ctype_digit($q)) $args[] = (int) $q;
    $out = []; foreach (rows($pdo, $sql, $args) as $p) $out[] = night_pt($p);
    ok($out);
}

if ($action === 'lookup') {
    $out = ['users' => [], 'staff' => []];
    try { foreach ($pdo->query('SELECT id, fullname, contact FROM users ORDER BY fullname')->fetchAll() as $u) $out['users'][] = ['v' => (int) $u['id'], 'l' => (string) $u['fullname'], 'c' => trim((string) $u['contact'])]; } catch (Exception $e) {}
    if (adm_can_hr($ME['role'])) foreach ($pdo->query('SELECT id, full_name FROM adm_staff WHERE deleted = 0 ORDER BY full_name')->fetchAll() as $s) $out['staff'][] = ['v' => (int) $s['id'], 'l' => $s['full_name']];
    ok($out);
}

if ($action === 'summary') {
    $o = [];
    $q = function ($sql, $a = []) use ($pdo) { return (int) scalar($pdo, $sql, $a); };
    $month = date('Y-m-01');
    $o['duty'] = [
        'month'      => $q('SELECT COUNT(*) FROM adm_night_duty WHERE deleted = 0 AND report_date >= ?', [$month]),
        'unreceived' => $q("SELECT COUNT(*) FROM adm_night_duty WHERE deleted = 0 AND status = 'Submitted'"),
        'cash'       => (float) scalar($pdo, 'SELECT COALESCE(SUM(total_collected), 0) FROM adm_night_duty WHERE deleted = 0 AND report_date >= ?', [$month]),
        'gap'        => $q('SELECT COUNT(*) FROM adm_night_duty WHERE deleted = 0 AND difference IS NOT NULL AND difference <> 0'),
    ];
    $o['documents'] = [
        'open'     => $q("SELECT COUNT(*) FROM adm_documents WHERE deleted = 0 AND status <> 'Closed'"),
        'overdue'  => $q("SELECT COUNT(*) FROM adm_documents WHERE deleted = 0 AND status <> 'Closed' AND due_date IS NOT NULL AND due_date < ?", [$today]),
        'in_month' => $q("SELECT COUNT(*) FROM adm_documents WHERE deleted = 0 AND direction = 'Incoming' AND doc_date >= ?", [date('Y-m-01')]),
        'out_month'=> $q("SELECT COUNT(*) FROM adm_documents WHERE deleted = 0 AND direction = 'Outgoing' AND doc_date >= ?", [date('Y-m-01')]),
    ];
    if (adm_can_hr($ME['role'])) {
        $o['hr'] = [
            'active'   => $q("SELECT COUNT(*) FROM adm_staff WHERE deleted = 0 AND status = 'Active'"),
            'ending'   => $q("SELECT COUNT(*) FROM adm_staff WHERE deleted = 0 AND status <> 'Left' AND contract_end IS NOT NULL AND contract_end BETWEEN ? AND ?", [$today, date('Y-m-d', strtotime('+60 days'))]),
            'expired'  => $q("SELECT COUNT(*) FROM adm_staff WHERE deleted = 0 AND status <> 'Left' AND contract_end IS NOT NULL AND contract_end < ?", [$today]),
            'pending'  => $q("SELECT COUNT(*) FROM adm_leave l JOIN adm_staff s ON s.id = l.staff_id AND s.deleted = 0 WHERE l.deleted = 0 AND l.status = 'Pending'"),
        ];
    }
    $o['meetings'] = [
        'upcoming' => $q("SELECT COUNT(*) FROM adm_meetings WHERE deleted = 0 AND status = 'Scheduled' AND meeting_date >= ?", [$today]),
        'open'     => $q("SELECT COUNT(*) FROM adm_meeting_actions a JOIN adm_meetings m ON m.id = a.parent_id AND m.deleted = 0 WHERE a.deleted = 0 AND a.status = 'Open'"),
        'overdue'  => $q("SELECT COUNT(*) FROM adm_meeting_actions a JOIN adm_meetings m ON m.id = a.parent_id AND m.deleted = 0 WHERE a.deleted = 0 AND a.status = 'Open' AND a.due_date IS NOT NULL AND a.due_date < ?", [$today]),
    ];
    $o['assets'] = [
        'in_use'   => $q("SELECT COUNT(*) FROM adm_assets WHERE deleted = 0 AND status = 'In use'"),
        'repair'   => $q("SELECT COUNT(*) FROM adm_assets WHERE deleted = 0 AND status <> 'Disposed' AND condition_status IN ('Needs repair','Out of service')"),
    ];
    $o['supplies'] = [
        'items'    => $q('SELECT COUNT(*) FROM adm_supplies WHERE deleted = 0'),
        'low'      => $q('SELECT COUNT(*) FROM adm_supplies WHERE deleted = 0 AND min_qty IS NOT NULL AND min_qty > 0 AND qty <= min_qty'),
    ];
    ok($o);
}

$key = (string) param('res', '');
if (!isset($R[$key])) fail('Unknown resource');
$r = $R[$key];
$t = $r['t'];
$isChild = !empty($r['parent']);

/* a row as the page needs it: dates and numbers stay as stored, joined display columns added */
function adm_select(array $r, $where, $args, $limit = 1000) {
    global $pdo;
    $extra = ''; foreach (($r['extra'] ?? []) as $alias => $expr) $extra .= ', ' . $expr . ' AS ' . $alias;
    $sql = 'SELECT t.*' . $extra . ' FROM ' . $r['t'] . ' t ' . ($r['join'] ?? '') . ' WHERE t.deleted = 0' . $where . ' ORDER BY ' . $r['order'] . ' LIMIT ' . (int) $limit;
    return rows($pdo, $sql, $args);
}

/* "UPID - Names": the name is given + family, or the registered beneficiary name when those are empty; the UPID falls back to the id */
const NIGHT_PICK_KINDS = ['opd_start', 'opd_new', 'mat_start', 'mat_new'];
function night_pt(array $p) {
    $name = trim(trim((string) $p['given_name']) . ' ' . trim((string) $p['family_name']));
    if ($name === '') $name = trim((string) $p['beneficiary']);
    $code = (string) $p['patient_id'];   // shown and saved: the patient id (the UPID can still be typed to search)
    return ['v' => (int) $p['patient_id'], 'l' => $code . ($name !== '' ? ' - ' . $name : '')];
}
/* Night duty rows carry the patients picked for them: pts = {opd_start: [{v, l}], opd_new: [...]} */
function night_attach($key, array $rows) {
    global $pdo; if ($key !== 'night_duty' || !$rows) return $rows;
    $ids = array_map(function ($x) { return (int) $x['id']; }, $rows); $by = [];
    foreach (rows($pdo, 'SELECT n.parent_id, n.kind, n.patient_id, p.family_name, p.given_name, p.beneficiary, u.upid FROM adm_night_patients n LEFT JOIN patients p ON p.patient_id = n.patient_id LEFT JOIN upid_patients u ON u.patient_id = n.patient_id WHERE n.deleted = 0 AND n.parent_id IN (' . implode(',', $ids) . ') ORDER BY n.id') as $n)
        $by[$n['parent_id']][$n['kind']][] = night_pt($n);
    foreach ($rows as &$x) foreach (NIGHT_PICK_KINDS as $kd) $x['pts'][$kd] = $by[$x['id']][$kd] ?? [];
    return $rows;
}

if ($action === 'list') {
    gate_resource($r, false);
    $where = ''; $args = [];
    if ($isChild) { $parent = (int) param('parent', 0); if ($parent <= 0) fail('Missing parent'); $where = ' AND t.parent_id = ?'; $args[] = $parent; }
    ok(night_attach($key, adm_select($r, $where, $args)));
}

if ($action === 'get') {
    gate_resource($r, false);
    $rows = adm_select($r, ' AND t.id = ?', [(int) param('id', 0)], 1);
    if (!$rows) fail('Not found', 404);
    ok(night_attach($key, [$rows[0]])[0]);
}

/* ------------------------------------------------------------------ writes */
if (!in_array($action, ['save', 'delete'], true)) fail('Unknown action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);
gate_resource($r, true);
if (!$ME['id']) fail('Your session has no user. Sign in again.', 401, ['code' => 'auth']);

$id = (int) param('id', 0);

/* soft delete; a stock movement also gives its quantity back */
if ($action === 'delete') {
    if ($id <= 0) fail('Missing id');
    $pdo->beginTransaction();
    try {
        $row = rows($pdo, 'SELECT * FROM ' . $t . ' WHERE id = ? AND deleted = 0 FOR UPDATE', [$id]);
        if (!$row) { $pdo->rollBack(); fail('Not found', 404); }
        $row = $row[0];
        if ($key === 'supply_moves') {
            $delta = $row['kind'] === 'Received' ? -(float) $row['quantity'] : (float) $row['quantity'];
            $cur = rows($pdo, 'SELECT qty FROM adm_supplies WHERE id = ? FOR UPDATE', [$row['parent_id']]);
            if ($cur && (float) $cur[0]['qty'] + $delta < 0) { $pdo->rollBack(); fail('Removing this entry would take the stock below zero'); }
            $pdo->prepare('UPDATE adm_supplies SET qty = qty + ?, updated_by = ? WHERE id = ?')->execute([$delta, $ME['id'], $row['parent_id']]);
        }
        $pdo->prepare('UPDATE ' . $t . ' SET deleted = 1, updated_by = ? WHERE id = ?')->execute([$ME['id'], $id]);
        $pdo->commit();
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    ok(['id' => $id], ['message' => 'Deleted']);
}

/* save: validate every field against its definition, then insert or update */
if ($id > 0 && !empty($r['no_edit'])) fail('Entries of this kind cannot be edited. Delete it and add it again.');
$vals = [];
foreach ($r['f'] as $x) {
    if ($x['t'] === 'virtual' || $x['t'] === 'patients' || !empty($x['ro'])) continue;
    $k = $x['k']; $raw = param($k, null);
    $v = is_string($raw) ? trim($raw) : $raw;
    if ($v === null || $v === '') {
        if (!empty($x['req'])) fail($x['l'] . ' is required');
        $vals[$k] = null; continue;
    }
    switch ($x['t']) {
        case 'date':   if (!is_ymd($v)) fail($x['l'] . ' is not a valid date'); break;
        case 'time':   if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string) $v)) fail($x['l'] . ' is not a valid time'); break;
        case 'number': if (!is_numeric($v) || (float) $v < 0 || (float) $v > 99999999999) fail($x['l'] . ' must be a positive number'); $v = round((float) $v, 2); break;
        case 'select': if (!in_array($v, $x['o'], true)) fail($x['l'] . ': choose one of the listed values'); break;
        case 'count':  if (!is_numeric($v) || (float) $v < 0 || (float) $v > 1000000 || (float) $v != floor((float) $v)) fail($x['l'] . ' must be a whole number'); $v = (int) $v; break;
        case 'user': case 'staff': $v = (int) $v; break;
        default:
            if (is_array($v)) fail($x['l'] . ' is not valid');
            if (mb_strlen((string) $v) > ($x['max'] ?? 255)) fail($x['l'] . ' is too long (' . ($x['max'] ?? 255) . ' characters at most)');
    }
    $vals[$k] = $v;
}
foreach (($r['ranges'] ?? []) as $p) if (!empty($vals[$p[0]]) && !empty($vals[$p[1]]) && $vals[$p[1]] < $vals[$p[0]]) fail('The end date cannot be before the start date');
if (isset($vals['email']) && $vals['email'] !== null && !filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) fail('Email is not valid');

$parentId = 0;
if ($isChild) {
    $pr = $R[$r['parent']];
    $parentId = (int) param('parent_id', 0);
    if ($parentId <= 0 || !scalar($pdo, 'SELECT COUNT(*) FROM ' . $pr['t'] . ' WHERE id = ? AND deleted = 0', [$parentId])) fail('The record this belongs to no longer exists');
}
if ($key === 'leave') {
    if (!scalar($pdo, 'SELECT COUNT(*) FROM adm_staff WHERE id = ? AND deleted = 0', [$vals['staff_id']])) fail('Choose a staff member');
    $vals['days'] = (int) round((strtotime($vals['date_to']) - strtotime($vals['date_from'])) / 86400) + 1;   // calendar days, both ends included
}
if ($key === 'night_duty') {
    $vals['mat_total'] = ($vals['mat_start'] === null && $vals['mat_new'] === null) ? null : (int) $vals['mat_start'] + (int) $vals['mat_new'];
    $vals['opd_total'] = ($vals['opd_start'] === null && $vals['opd_new'] === null) ? null : (int) $vals['opd_start'] + (int) $vals['opd_new'];   // always start + new
    $vals['difference'] = ($vals['total_collected'] !== null && $vals['amount_handed'] !== null) ? round($vals['total_collected'] - $vals['amount_handed'], 2) : null;
    if ($vals['shift_to'] !== null && $vals['shift_from'] !== null && $vals['shift_from'] === $vals['shift_to']) fail('The shift cannot start and end at the same time');
}
if ($key === 'staff' && !empty($vals['user_id']) && !scalar($pdo, 'SELECT COUNT(*) FROM users WHERE id = ?', [$vals['user_id']])) fail('That Medisoft user does not exist');

$pdo->beginTransaction();
try {
    if ($key === 'documents' && $id <= 0 && empty($vals['ref_no'])) {
        $pre = ['Incoming' => 'IN', 'Outgoing' => 'OUT', 'Internal' => 'INT'][$vals['direction']] . '-' . substr($vals['doc_date'], 0, 4) . '-';
        $n = (int) scalar($pdo, 'SELECT COUNT(*) FROM adm_documents WHERE ref_no LIKE ?', [$pre . '%']) + 1;
        while (scalar($pdo, 'SELECT COUNT(*) FROM adm_documents WHERE ref_no = ?', [$pre . sprintf('%04d', $n)])) $n++;
        $vals['ref_no'] = $pre . sprintf('%04d', $n);
    }
    if ($key === 'documents' && !empty($vals['ref_no']) && scalar($pdo, 'SELECT COUNT(*) FROM adm_documents WHERE ref_no = ? AND deleted = 0 AND id <> ?', [$vals['ref_no'], $id]))
        { $pdo->rollBack(); fail('Reference ' . $vals['ref_no'] . ' is already used by another document'); }

    if ($key === 'supply_moves') {
        if ($vals['quantity'] <= 0) { $pdo->rollBack(); fail('Quantity must be greater than zero'); }
        $cur = rows($pdo, 'SELECT qty FROM adm_supplies WHERE id = ? FOR UPDATE', [$parentId]);
        $delta = $vals['kind'] === 'Received' ? $vals['quantity'] : -$vals['quantity'];
        if ((float) $cur[0]['qty'] + $delta < 0) { $pdo->rollBack(); fail('Only ' . (float) $cur[0]['qty'] . ' in stock, you cannot use ' . $vals['quantity']); }
        $pdo->prepare('UPDATE adm_supplies SET qty = qty + ?, updated_by = ? WHERE id = ?')->execute([$delta, $ME['id'], $parentId]);
    }

    $cols = array_keys($vals);
    if ($id > 0) {
        if (!scalar($pdo, 'SELECT COUNT(*) FROM ' . $t . ' WHERE id = ? AND deleted = 0', [$id])) { $pdo->rollBack(); fail('Not found', 404); }
        $set = implode(', ', array_map(function ($c) { return '`' . $c . '` = ?'; }, $cols)) . ', updated_by = ?';
        $pdo->prepare('UPDATE ' . $t . ' SET ' . $set . ' WHERE id = ?')->execute(array_merge(array_values($vals), [$ME['id'], $id]));
    } else {
        if ($key === 'supplies') { $cols[] = 'qty'; $vals['qty'] = 0; }
        $names = array_map(function ($c) { return '`' . $c . '`'; }, $cols);
        $args = array_values(array_map(function ($c) use ($vals) { return $vals[$c]; }, $cols));
        if ($isChild) { $names[] = 'parent_id'; $args[] = $parentId; }
        $names[] = 'created_by'; $args[] = $ME['id']; $names[] = 'updated_by'; $args[] = $ME['id'];
        $pdo->prepare('INSERT INTO ' . $t . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')')->execute($args);
        $id = (int) $pdo->lastInsertId();
    }
    if ($key === 'night_duty' && is_array(param('pts'))) {   // replace the picked patients of each list that was sent
        foreach (param('pts') as $kind => $list) {
            if (!in_array($kind, NIGHT_PICK_KINDS, true) || !is_array($list)) continue;
            $pids = array_values(array_unique(array_filter(array_map('intval', $list), function ($n) { return $n > 0; })));
            if ($pids) $pids = array_map('intval', array_column(rows($pdo, 'SELECT patient_id FROM patients WHERE patient_id IN (' . implode(',', $pids) . ')'), 'patient_id'));
            $pdo->prepare('DELETE FROM adm_night_patients WHERE parent_id = ? AND kind = ?')->execute([$id, $kind]);
            foreach ($pids as $pid) $pdo->prepare('INSERT INTO adm_night_patients (parent_id, kind, patient_id, created_by, updated_by) VALUES (?, ?, ?, ?, ?)')->execute([$id, $kind, $pid, $ME['id'], $ME['id']]);
        }
    }
    $pdo->commit();
} catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }

$saved = adm_select($r, ' AND t.id = ?', [$id], 1);
ok($saved ? night_attach($key, $saved)[0] : ['id' => $id], ['message' => 'Saved']);
