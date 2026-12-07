<?php
// care/patient-profile.php?client_id=   -- the patient's profile: everything on file, editable.
// Opened inside the overlay that care-modal.js builds when the patient's name in the care header is clicked
// (it also works as a page of its own). Saves through app/api/patient_profile_save.php.
session_start();
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo 'Your session expired. Sign in again.'; exit; }
require_once __DIR__ . '/../link2.php';

$id = (int) ($_GET['client_id'] ?? 0);
$p = null; $visits = []; $upid = '';
if ($id > 0) {
    $pdo = (new Database())->connect();
    $st = $pdo->prepare('SELECT * FROM patients WHERE patient_id = ? LIMIT 1'); $st->execute([$id]);
    $p = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($p) {
        $u = $pdo->prepare('SELECT MAX(upid) FROM upid_patients WHERE patient_id = ?'); $u->execute([$id]); $upid = (string) $u->fetchColumn();
        $v = $pdo->prepare("SELECT o.date, COALESCE(s.service,'') svc, COUNT(*) n
                              FROM orders o LEFT JOIN services s ON s.id = o.service
                             WHERE o.client_id = ? AND o.deleted = 0 GROUP BY o.date, o.service ORDER BY o.date DESC LIMIT 8");
        $v->execute([$id]); $visits = $v->fetchAll(PDO::FETCH_ASSOC);
    }
}
/* patients.insurance_id points at insurance_patients.id (the insurance PLUS its category / percentage), not at insurances.id */
$ins = [];
try {
    foreach ($pdo->query('SELECT ip.id, i.insurance, ip.categorie, ip.percentage FROM insurance_patients ip JOIN insurances i ON i.id = ip.insu_id ORDER BY i.insurance, ip.categorie, ip.percentage') as $r) {
        $ins[(int) $r['id']] = $r['insurance'] . ((int) $r['categorie'] > 0 ? ' · CAT ' . (int) $r['categorie'] : ((int) $r['percentage'] > 0 ? ' · ' . (int) $r['percentage'] . '%' : ''));
    }
} catch (Throwable $e) {}
// Given / family name left empty: suggest them from the full name (first word = given, the rest = family); saved only if the user saves.
$gn = trim((string) ($p['given_name'] ?? '')); $fn = trim((string) ($p['family_name'] ?? ''));
if ($p && $gn === '' && $fn === '') { $w = preg_split('/\s+/', trim((string) $p['beneficiary']), 2); $gn = $w[0] ?? ''; $fn = $w[1] ?? ''; }
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Patient profile</title>
<style>
:root{--navy:#0f2a5c;--blue:#2563eb;--line:#e2e8f0;--mut:#64748b;--bg:#f4f7fb}
*{box-sizing:border-box}body{margin:0;font:14px/1.4 system-ui,Segoe UI,Arial,sans-serif;color:#0f172a;background:var(--bg)}
.top{background:var(--navy);color:#fff;padding:14px 20px;display:flex;align-items:center;gap:14px}
.top h1{font-size:18px;margin:0}.top small{opacity:.75}
.wrap{padding:16px 20px 80px;display:grid;gap:14px;max-width:980px;margin:auto}
.card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px 16px}
.card h2{margin:0 0 10px;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:var(--navy)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px 14px}
label{display:block;font-size:11px;color:var(--mut);margin-bottom:3px;text-transform:uppercase;letter-spacing:.04em}
input,select{width:100%;padding:7px 9px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff}
input:focus,select:focus{outline:2px solid #bfdbfe;border-color:var(--blue)}
.ro{padding:7px 9px;background:#f1f5f9;border-radius:6px;min-height:33px}
.addr{grid-template-columns:repeat(4,minmax(0,1fr))}@media(max-width:560px){.addr{grid-template-columns:repeat(2,minmax(0,1fr))}}
.chk{display:flex;align-items:center;gap:8px;padding-top:20px}.chk input{width:auto}
table{width:100%;border-collapse:collapse}td,th{padding:6px 8px;border-bottom:1px solid var(--line);text-align:left;font-size:13px}th{color:var(--mut);font-size:11px;text-transform:uppercase}
.bar{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);padding:10px 20px;display:flex;gap:10px;align-items:center;justify-content:flex-end}
button{border:0;border-radius:7px;padding:9px 18px;font:inherit;font-weight:600;cursor:pointer;background:var(--blue);color:#fff}
button.g{background:#fff;color:#334155;border:1px solid #cbd5e1}button:disabled{opacity:.6;cursor:wait}
#msg{margin-right:auto;font-weight:600}.ok{color:#15803d}.er{color:#b91c1c}
</style></head><body>
<?php if (!$p): ?>
<div class="wrap"><div class="card">Patient not found.</div></div>
<?php else: ?>
<div class="top"><div><h1><?= h(strtoupper($p['beneficiary'])) ?></h1><small>Patient profile · code <?= (int) $p['patient_id'] ?> · registered <?= h(substr((string) $p['created_at'], 0, 10)) ?></small></div></div>
<form id="f" class="wrap" onsubmit="return false">
  <div class="card"><h2>Identity</h2><div class="grid">
    <div><label>Full name</label><input name="beneficiary" value="<?= h($p['beneficiary']) ?>" required></div>
    <div><label>Given name</label><input name="given_name" value="<?= h($gn) ?>"></div>
    <div><label>Family name</label><input name="family_name" value="<?= h($fn) ?>"></div>
    <div><label>Date of birth</label><input type="date" name="age" max="<?= date('Y-m-d') ?>" value="<?= h($p['age']) ?>"></div>
    <div><label>Sex</label><select name="sex"><option value="1"<?= (string) $p['sex'] === '1' ? ' selected' : '' ?>>Male</option><option value="2"<?= (string) $p['sex'] === '2' ? ' selected' : '' ?>>Female</option></select></div>
    <div><label>Phone</label><input name="tel" value="<?= h($p['tel']) ?>"></div>
    <div><label>NIDA</label><input name="nida" value="<?= h($p['nida']) ?>"></div>
    <div><label>UPID (read-only)</label><div class="ro"><?= h($upid ?: 'No UPID') ?></div></div>
  </div></div>
  <div class="card"><h2>Family</h2><div class="grid">
    <div><label>Head of family</label><input name="chef" value="<?= h($p['chef']) ?>"></div>
    <div><label>Father</label><input name="father_name" value="<?= h($p['father_name']) ?>"></div>
    <div><label>Mother</label><input name="mother_name" value="<?= h($p['mother_name']) ?>"></div>
    <div><label>Spouse</label><input name="spouse_name" value="<?= h($p['spouse_name']) ?>"></div>
  </div></div>
  <div class="card"><h2>Insurance &amp; status</h2><div class="grid">
    <div><label>Insurance</label><select name="insurance_id"><?php foreach ($ins as $iid => $iname): ?><option value="<?= (int) $iid ?>"<?= (int) $p['insurance_id'] === (int) $iid ? ' selected' : '' ?>><?= h($iname) ?></option><?php endforeach; ?></select></div>
    <div><label>Insurance number</label><input name="insurance_code" value="<?= h($p['insurance_code']) ?>"></div>
    <div><label>Affiliation number</label><input name="num_affiliation" value="<?= h($p['num_affiliation']) ?>"></div>
    <label class="chk"><input type="checkbox" name="disability" <?= !empty($p['disability']) ? 'checked' : '' ?>> Disability</label>
    <label class="chk"><input type="checkbox" name="prisoner" <?= !empty($p['prisoner']) ? 'checked' : '' ?>> Prisoner</label>
  </div></div>
  <div class="card"><h2>Address</h2><div class="grid addr">
    <div><label>District</label><select name="district" id="g_d"></select></div>
    <div><label>Sector</label><select name="sector" id="g_s"></select></div>
    <div><label>Cell</label><select name="cellule" id="g_c"></select></div>
    <div><label>Village</label><select name="village" id="g_v"></select></div>
  </div></div>
  <div class="card"><h2>Recent visits</h2>
    <?php if ($visits): ?><table><tr><th>Date</th><th>Service</th><th>Orders</th></tr>
    <?php foreach ($visits as $v): ?><tr><td><?= h($v['date']) ?></td><td><?= h($v['svc']) ?></td><td><?= (int) $v['n'] ?></td></tr><?php endforeach; ?></table>
    <?php else: ?><div class="ro">No visit yet.</div><?php endif; ?></div>
</form>
<div class="bar"><span id="msg"></span><button type="button" class="g" id="close">Close</button><button type="button" id="save">Save changes</button></div>
<script>
(function () {
  var id = <?= (int) $p['patient_id'] ?>, f = document.getElementById('f'), msg = document.getElementById('msg'), b = document.getElementById('save');
  var cur = { d: <?= (int) $p['district'] ?>, s: <?= (int) $p['sector'] ?>, c: <?= (int) $p['cellule'] ?>, v: <?= (int) $p['village'] ?> };
  var G = { d: document.getElementById('g_d'), s: document.getElementById('g_s'), c: document.getElementById('g_c'), v: document.getElementById('g_v') };
  function fill(sel, level, parent, want, next) {
    sel.innerHTML = '<option value="">Loading\u2026</option>';
    return fetch('../app/api/patient_geo.php?level=' + level + '&parent=' + (parent || 0), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (rows) {
      sel.innerHTML = '<option value="">Choose\u2026</option>' + rows.map(function (x) { return '<option value="' + x.id + '"' + (String(x.id) === String(want) ? ' selected' : '') + '>' + String(x.name).replace(/[&<>"]/g, '') + '</option>'; }).join('');
      if (next && sel.value) return next();
    }).catch(function () { sel.innerHTML = '<option value="">Unavailable</option>'; });
  }
  function loadV() { return fill(G.v, 'villages', G.c.value, cur.v); }
  function loadC() { return fill(G.c, 'cells', G.s.value, cur.c, loadV); }
  function loadS() { return fill(G.s, 'sectors', G.d.value, cur.s, loadC); }
  fill(G.d, 'districts', 0, cur.d, loadS);
  G.d.onchange = function () { cur.s = cur.c = cur.v = 0; G.c.innerHTML = G.v.innerHTML = ''; fill(G.s, 'sectors', G.d.value, 0); };
  G.s.onchange = function () { cur.c = cur.v = 0; G.v.innerHTML = ''; fill(G.c, 'cells', G.s.value, 0); };
  G.c.onchange = function () { cur.v = 0; fill(G.v, 'villages', G.c.value, 0); };
  document.getElementById('close').onclick = function () { if (parent !== window) parent.postMessage({ hzProfile: 'close' }, '*'); else history.back(); };
  b.onclick = function () {
    var body = { client_id: id };
    Array.prototype.forEach.call(f.elements, function (e) { if (!e.name) return; body[e.name] = e.type === 'checkbox' ? e.checked : e.value; });
    if (!G.v.value) { msg.className = 'er'; msg.textContent = 'Choose the district, sector, cell and village.'; return; }
    b.disabled = true; msg.className = ''; msg.textContent = 'Saving…';
    fetch('../app/api/patient_profile_save.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.status === 'ok') { msg.className = 'ok'; msg.textContent = 'Saved'; if (parent !== window) parent.postMessage({ hzProfile: 'saved' }, '*'); }
        else { msg.className = 'er'; msg.textContent = j.message || 'Not saved'; }
      }).catch(function () { msg.className = 'er'; msg.textContent = 'Network error, not saved'; })
      .then(function () { b.disabled = false; });
  };
})();
</script>
<?php endif; ?>
</body></html>
