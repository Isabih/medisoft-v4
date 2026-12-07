<?php
/* =============================================================================
   fiche/update_nurses.php - correct the nurse and diagnostic of past visits
   -----------------------------------------------------------------------------
   Opened from the MUSA FORMS sidebar ("Update Nurses", under Signatures).

   Lists every patient seen between two dates (non-deleted consultation orders)
   with the diagnostic(s) and the nurse who recorded the visit. Both can then be
   changed by SEARCHING what the database already holds:
     - nurse      : users.fullname  -> orders.user of that patient's consultation
                    orders on that day (what the MUSA form prints as the nurse,
                    see fishe-musa.php)
     - diagnostic : diags.english / diags.french -> diag_client.diag_id of that
                    visit's diagnostic row
   ============================================================================= */
session_start();
if (empty($_SESSION['name'])) {
    header('Location: ../login.php');
    exit;
}
include(__DIR__ . '/../link.php');
mysqli_set_charset($link, 'utf8mb4');

function un_json($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function un_valid_date($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* ---------------------------------------------------------- SEARCH (AJAX) */
if (isset($_GET['search'])) {
    $q    = trim((string) ($_GET['q'] ?? ''));
    $like = '%' . $q . '%';
    $out  = [];
    if ($_GET['search'] === 'nurse') {
        $st = mysqli_prepare($link, "SELECT id, fullname, post FROM users
                                      WHERE fullname LIKE ? ORDER BY fullname LIMIT 20");
        mysqli_stmt_bind_param($st, 's', $like);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($res)) {
            $out[] = ['id' => (int) $r['id'], 'label' => $r['fullname'], 'sub' => (string) $r['post']];
        }
        mysqli_stmt_close($st);
    } elseif ($_GET['search'] === 'diag') {
        $st = mysqli_prepare($link, "SELECT id, english, french FROM diags
                                      WHERE english LIKE ? OR french LIKE ? ORDER BY english LIMIT 20");
        mysqli_stmt_bind_param($st, 'ss', $like, $like);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($res)) {
            $out[] = ['id' => (int) $r['id'], 'label' => $r['english'], 'sub' => (string) $r['french']];
        }
        mysqli_stmt_close($st);
    }
    un_json($out);
}

/* ----------------------------------------------------------- SAVE (AJAX) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $client = (int) ($_POST['client_id'] ?? 0);
    $date   = (string) ($_POST['date'] ?? '');
    if ($client <= 0 || !un_valid_date($date)) {
        un_json(['ok' => false, 'error' => 'Missing patient or date.'], 400);
    }
    $changed = [];

    /* nurses: nurse_map[<current nurse id>] = <new nurse id> (a visit can have several nurses) */
    $map = $_POST['nurse_map'] ?? [];
    if (is_array($map)) {
        $n = 0;
        foreach ($map as $old => $new) {
            $old = (int) $old;
            $new = (int) $new;
            if ($old <= 0 || $new <= 0 || $old === $new) continue;
            $c = mysqli_prepare($link, "SELECT 1 FROM users WHERE id = ?");
            mysqli_stmt_bind_param($c, 'i', $new);
            mysqli_stmt_execute($c);
            mysqli_stmt_store_result($c);
            $exists = mysqli_stmt_num_rows($c) > 0;
            mysqli_stmt_close($c);
            if (!$exists) un_json(['ok' => false, 'error' => 'That nurse does not exist.'], 400);

            $cs = (string) $client;
            $olds = (string) $old;
            $news = (string) $new;
            $st = mysqli_prepare($link, "UPDATE orders SET `user` = ?
                                          WHERE client_id = ? AND `date` = ? AND type = 'consultation' AND deleted = 0 AND `user` = ?");
            mysqli_stmt_bind_param($st, 'ssss', $news, $cs, $date, $olds);
            mysqli_stmt_execute($st);
            $n += mysqli_stmt_affected_rows($st);
            mysqli_stmt_close($st);
        }
        $changed['nurse_rows'] = $n;
    }

    /* diagnostics: diag[<diag_client.id>] = <diags.id> */
    $diag = $_POST['diag'] ?? [];
    if (is_array($diag)) {
        $n = 0;
        foreach ($diag as $rowId => $diagId) {
            $rowId = (int) $rowId;
            $diagId = (int) $diagId;
            if ($rowId <= 0 || $diagId <= 0) continue;
            $c = mysqli_prepare($link, "SELECT 1 FROM diags WHERE id = ?");
            mysqli_stmt_bind_param($c, 'i', $diagId);
            mysqli_stmt_execute($c);
            mysqli_stmt_store_result($c);
            $exists = mysqli_stmt_num_rows($c) > 0;
            mysqli_stmt_close($c);
            if (!$exists) un_json(['ok' => false, 'error' => 'That diagnostic does not exist.'], 400);

            /* only a row that belongs to this patient and day */
            $st = mysqli_prepare($link, "UPDATE diag_client SET diag_id = ?
                                          WHERE id = ? AND client_id = ? AND `date` = ? AND deleted = 0");
            mysqli_stmt_bind_param($st, 'iiis', $diagId, $rowId, $client, $date);
            mysqli_stmt_execute($st);
            $n += mysqli_stmt_affected_rows($st);
            mysqli_stmt_close($st);
        }
        $changed['diag_rows'] = $n;
    }
    /* nurse of each diagnostic: diag_nurse[<diag_client.id>] = <users.id> */
    $dn = $_POST['diag_nurse'] ?? [];
    if (is_array($dn)) {
        $n = 0;
        foreach ($dn as $rowId => $uid) {
            $rowId = (int) $rowId;
            $uid = (int) $uid;
            if ($rowId <= 0 || $uid <= 0) continue;
            $c = mysqli_prepare($link, "SELECT 1 FROM users WHERE id = ?");
            mysqli_stmt_bind_param($c, 'i', $uid);
            mysqli_stmt_execute($c);
            mysqli_stmt_store_result($c);
            $exists = mysqli_stmt_num_rows($c) > 0;
            mysqli_stmt_close($c);
            if (!$exists) un_json(['ok' => false, 'error' => 'That nurse does not exist.'], 400);
            $us = (string) $uid;
            $st = mysqli_prepare($link, "UPDATE diag_client SET `user` = ?
                                          WHERE id = ? AND client_id = ? AND `date` = ? AND deleted = 0");
            mysqli_stmt_bind_param($st, 'siis', $us, $rowId, $client, $date);
            mysqli_stmt_execute($st);
            $n += mysqli_stmt_affected_rows($st);
            mysqli_stmt_close($st);
        }
        $changed['diag_nurse_rows'] = $n;
    }
    un_json(['ok' => true] + $changed);
}

/* -------------------------------------------------------- LIST (AJAX) */
if (isset($_GET['list'])) {
    $from = (string) ($_GET['from'] ?? '');
    $to   = (string) ($_GET['to'] ?? '');
    if (!un_valid_date($from) || !un_valid_date($to)) un_json(['ok' => false, 'error' => 'Choose two valid dates.'], 400);
    if ($from > $to) { $t = $from; $from = $to; $to = $t; }

    $visits = [];
    $st = mysqli_prepare($link, "SELECT o.client_id, o.`date`, GROUP_CONCAT(DISTINCT o.`user` ORDER BY o.order_id) AS nurse_ids,
               COALESCE(NULLIF(TRIM(p.beneficiary), ''), NULLIF(TRIM(CONCAT(IFNULL(p.given_name,''), ' ', IFNULL(p.family_name,''))), ''), CONCAT('Patient #', o.client_id)) AS name
          FROM orders o
          LEFT JOIN patients p ON p.patient_id = o.client_id
         WHERE o.`date` BETWEEN ? AND ? AND o.type = 'consultation' AND o.deleted = 0
         GROUP BY o.client_id, o.`date`, name
         ORDER BY o.`date`, name
         LIMIT 2000");
    mysqli_stmt_bind_param($st, 'ss', $from, $to);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
        $visits[$r['client_id'] . '|' . $r['date']] = [
            'client_id' => (int) $r['client_id'], 'date' => $r['date'], 'name' => $r['name'],
            'nurse_ids' => array_values(array_filter(array_map('intval', explode(',', (string) $r['nurse_ids'])))), 'nurses' => [], 'diags' => [],
        ];
    }
    mysqli_stmt_close($st);

    $nurses = [];
    $res = mysqli_query($link, "SELECT id, fullname FROM users");
    while ($r = mysqli_fetch_assoc($res)) $nurses[(int) $r['id']] = $r['fullname'];

    $st = mysqli_prepare($link, "SELECT dc.id, dc.client_id, dc.`date`, dc.diag_id, dc.`user` AS nurse_id, d.english
          FROM diag_client dc LEFT JOIN diags d ON d.id = dc.diag_id
         WHERE dc.`date` BETWEEN ? AND ? AND dc.deleted = 0 ORDER BY dc.id");
    mysqli_stmt_bind_param($st, 'ss', $from, $to);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
        $k = $r['client_id'] . '|' . $r['date'];
        if (isset($visits[$k])) {
            $visits[$k]['diags'][] = ['row' => (int) $r['id'], 'diag_id' => (int) $r['diag_id'], 'label' => (string) $r['english'],
                'nurse_id' => (int) $r['nurse_id'], 'nurse' => (int) $r['nurse_id'] ? ($nurses[(int) $r['nurse_id']] ?? ('User #' . (int) $r['nurse_id'])) : ''];
        }
    }
    mysqli_stmt_close($st);

    foreach ($visits as &$v) {
        foreach ($v['nurse_ids'] as $nid) $v['nurses'][] = ['id' => $nid, 'name' => $nurses[$nid] ?? ('User #' . $nid)];
    }
    unset($v);
    un_json(['ok' => true, 'rows' => array_values($visits)]);
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Update nurses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { background: #f4f6f9; font-size: 14px; padding: 20px; }
    .card-box { background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); padding: 16px 20px; margin-bottom: 16px; }
    .pick { position: relative; }
    .pick-list { position: absolute; z-index: 2000; left: 0; right: 0; background: #fff; border: 1px solid #ccc;
                 border-radius: 6px; max-height: 220px; overflow-y: auto; display: none; box-shadow: 0 4px 12px rgba(0,0,0,.15); }
    .pick-list div { padding: 6px 10px; cursor: pointer; border-bottom: 1px solid #f0f0f0; }
    .pick-list div:hover { background: #eef6ff; }
    .pick-list small { color: #777; display: block; }
</style>
</head>
<body>

<div class="card-box">
    <h5 class="mb-3"><i class="bi bi-person-gear"></i> Update Nurses</h5>
    <div class="row g-2 align-items-end">
        <div class="col-auto"><label class="form-label mb-0">From</label>
            <input type="date" id="dFrom" class="form-control" value="<?= $today ?>"></div>
        <div class="col-auto"><label class="form-label mb-0">To</label>
            <input type="date" id="dTo" class="form-control" value="<?= $today ?>"></div>
        <div class="col-auto"><button class="btn btn-primary" onclick="loadList()"><i class="bi bi-search"></i> Display</button></div>
        <div class="col"><input type="text" id="flt" class="form-control" placeholder="Filter the list (id, name, diagnostic, nurse)..." oninput="applyFilter()"></div>
    </div>
</div>

<div class="card-box">
    <div id="msg" class="text-muted">Choose the dates and press Display.</div>
    <table class="table table-sm table-striped align-middle mb-0" id="tbl" style="display:none">
        <thead><tr><th>#</th><th>Date</th><th>Patient ID</th><th>Names</th><th>Diagnostic</th><th>Nurse</th><th></th></tr></thead>
        <tbody id="tb"></tbody>
    </table>
</div>

<!-- edit modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Update visit</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3 fw-bold" id="mWho"></div>
        <div id="mNurses"></div>
        <div id="mDiags"></div>
        <div class="text-danger small" id="mErr"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-success" onclick="saveEdit(this)">Save</button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </div>
  </div>
</div>

<script>
var ROWS = [], CUR = null, NURSE_NEW = {}, DIAG_NEW = {}, DIAG_NURSE_NEW = {}, modal;

function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

function loadList() {
    var f = document.getElementById('dFrom').value, t = document.getElementById('dTo').value;
    var msg = document.getElementById('msg');
    msg.style.display = ''; msg.textContent = 'Loading...';
    fetch('update_nurses.php?list=1&from=' + f + '&to=' + t).then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok) { msg.textContent = j.error || 'Could not load.'; return; }
        ROWS = j.rows; render();
    }).catch(function () { msg.textContent = 'Could not load the list.'; });
}

function render() {
    var tb = document.getElementById('tb'), h = '';
    ROWS.forEach(function (r, i) {
        var dg = r.diags.length ? r.diags.map(function (d) { return esc(d.label || '—') + (d.nurse ? ' <span class="text-muted">(' + esc(d.nurse) + ')</span>' : ''); }).join('<br>') : '<span class="text-muted">—</span>';
        h += '<tr data-i="' + i + '"><td>' + (i + 1) + '</td><td>' + esc(r.date) + '</td><td>' + r.client_id + '</td><td>' + esc(r.name) +
             '</td><td>' + dg + '</td><td>' + (r.nurses.length ? r.nurses.map(function (n) { return esc(n.name); }).join('<br>') : '<span class="text-muted">—</span>') +
             '</td><td><button class="btn btn-sm btn-primary" onclick="openEdit(' + i + ')"><i class="bi bi-pencil"></i> Edit</button></td></tr>';
    });
    tb.innerHTML = h;
    document.getElementById('tbl').style.display = ROWS.length ? '' : 'none';
    var msg = document.getElementById('msg');
    msg.style.display = ''; msg.textContent = ROWS.length ? ROWS.length + ' visit(s)' : 'No visits found for these dates.';
    applyFilter();
}

function applyFilter() {
    var t = document.getElementById('flt').value.toLowerCase();
    document.querySelectorAll('#tb tr').forEach(function (tr) { tr.style.display = tr.innerText.toLowerCase().indexOf(t) >= 0 ? '' : 'none'; });
}

/* type-ahead on the existing database rows */
function picker(input, list, kind, onPick) {
    var timer;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = input.value.trim();
        timer = setTimeout(function () {
            fetch('update_nurses.php?search=' + kind + '&q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (items) {
                list.innerHTML = '';
                items.forEach(function (it) {
                    var d = document.createElement('div');
                    d.innerHTML = esc(it.label) + (it.sub ? '<small>' + esc(it.sub) + '</small>' : '');
                    d.onmousedown = function (e) { e.preventDefault(); input.value = it.label; list.style.display = 'none'; onPick(it); };
                    list.appendChild(d);
                });
                list.style.display = items.length ? 'block' : 'none';
            });
        }, 200);
    });
    input.addEventListener('focus', function () { if (list.children.length) list.style.display = 'block'; });
    input.addEventListener('blur', function () { setTimeout(function () { list.style.display = 'none'; }, 150); });
}

function openEdit(i) {
    CUR = ROWS[i]; NURSE_NEW = {}; DIAG_NEW = {}; DIAG_NURSE_NEW = {};
    document.getElementById('mErr').textContent = '';
    document.getElementById('mWho').textContent = CUR.client_id + ' - ' + CUR.name + '  (' + CUR.date + ')';
    var nb = document.getElementById('mNurses'); nb.innerHTML = '';
    if (!CUR.nurses.length) nb.innerHTML = '<div class="text-muted mb-3">This visit has no nurse recorded.</div>';
    CUR.nurses.forEach(function (n, k) {
        var w = document.createElement('div'); w.className = 'mb-3 pick';
        w.innerHTML = '<label class="form-label">Nurse ' + (CUR.nurses.length > 1 ? (k + 1) : '') + ' <small class="text-muted">(type to search the users)</small></label>' +
                      '<input type="text" class="form-control" autocomplete="off" placeholder="Search nurse..."><div class="pick-list"></div>';
        var inp = w.querySelector('input'); inp.value = n.name;
        picker(inp, w.querySelector('.pick-list'), 'nurse', function (it) { NURSE_NEW[n.id] = it.id; });
        nb.appendChild(w);
    });
    var box = document.getElementById('mDiags'); box.innerHTML = '';
    if (!CUR.diags.length) box.innerHTML = '<div class="text-muted">This visit has no diagnostic recorded.</div>';
    CUR.diags.forEach(function (d, k) {
        var w = document.createElement('div'); w.className = 'mb-3 pick';
        w.innerHTML = '<label class="form-label">Diagnostic ' + (CUR.diags.length > 1 ? (k + 1) : '') + ' <small class="text-muted">(type to search)</small></label>' +
                      '<input type="text" class="form-control" autocomplete="off" placeholder="Search diagnostic..."><div class="pick-list"></div>';
        var inp = w.querySelector('input'); inp.value = d.label || '';
        picker(inp, w.querySelector('.pick-list'), 'diag', function (it) { DIAG_NEW[d.row] = it.id; });
        box.appendChild(w);
        var w2 = document.createElement('div'); w2.className = 'mb-3 pick ms-4';
        w2.innerHTML = '<label class="form-label">Nurse for this diagnostic <small class="text-muted">(type to search)</small></label>' +
                       '<input type="text" class="form-control" autocomplete="off" placeholder="Search nurse..."><div class="pick-list"></div>';
        var inp2 = w2.querySelector('input'); inp2.value = d.nurse || '';
        picker(inp2, w2.querySelector('.pick-list'), 'nurse', function (it) { DIAG_NURSE_NEW[d.row] = it.id; });
        box.appendChild(w2);
    });
    var m = document.getElementById('editModal');
    if (m.parentElement !== document.body) document.body.appendChild(m);
    modal = bootstrap.Modal.getOrCreateInstance(m); modal.show();
}

function saveEdit(btn) {
    var fd = new FormData();
    fd.append('action', 'save'); fd.append('client_id', CUR.client_id); fd.append('date', CUR.date);
    Object.keys(NURSE_NEW).forEach(function (o) { fd.append('nurse_map[' + o + ']', NURSE_NEW[o]); });
    Object.keys(DIAG_NEW).forEach(function (r) { fd.append('diag[' + r + ']', DIAG_NEW[r]); });
    Object.keys(DIAG_NURSE_NEW).forEach(function (r) { fd.append('diag_nurse[' + r + ']', DIAG_NURSE_NEW[r]); });
    if (!Object.keys(NURSE_NEW).length && !Object.keys(DIAG_NEW).length && !Object.keys(DIAG_NURSE_NEW).length) { document.getElementById('mErr').textContent = 'Nothing changed - pick a nurse or diagnostic from the search list.'; return; }
    btn.disabled = true;
    fetch('update_nurses.php', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (j) {
        btn.disabled = false;
        if (!j.ok) { document.getElementById('mErr').textContent = j.error || 'Could not save.'; return; }
        modal.hide(); loadList();
    }).catch(function () { btn.disabled = false; document.getElementById('mErr').textContent = 'Could not save.'; });
}

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
