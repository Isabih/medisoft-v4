<?php
/** The eye-care care-modal pieces on a stand-in page: the step strip and panes eye-modal.js attaches to, plus the real opd/sections/eye.php. */
$hz_eye_catalogue = json_decode(file_get_contents(__DIR__ . '/../../../care/config/eye-catalogue.json'), true);
$pid = (int) ($_GET['patient'] ?? 19); $date = $_GET['date'] ?? '2026-10-20';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/_staged/care/css/hearts.css">
<link rel="stylesheet" href="/care/css/eye.css">
<style>.tab-pane{display:none}.tab-pane.active{display:block}body{padding:16px;background:var(--hz-bg)}.nav-link{padding:4px 8px;margin:2px;border:1px solid #2C7BE5;background:#fff}.nav-link.active{background:#2C7BE5;color:#fff}#tabs{max-width:1180px}</style>
<script>const base_url = '/care/';</script></head><body class="hz-body">
<div id="tabs">
<div class="nav nav-tabs" id="nav-tab">
  <button class="nav-link active" id="nav-overview-tab" data-target="nav-overview">Overview</button>
  <button class="nav-link" id="nav-triage-tab" data-target="nav-triage">Complaints</button>
  <button class="nav-link" id="nav-imci-tab" data-target="nav-imci">Screening</button>
  <button class="nav-link" id="nav-consult-tab" data-target="nav-consult">Consultation</button>
  <button class="nav-link" id="nav-diag-tab" data-target="nav-diag">Diagnosis</button>
  <button class="nav-link" id="nav-treat-tab" data-target="nav-treat">Treatment</button>
</div>
<div class="tab-content" id="nav-tabContent">
  <div class="tab-pane active" id="nav-overview"><dl id="ovdl"></dl></div>
  <div class="tab-pane" id="nav-triage"><div class="hz-triage">(host complaint widget stays here)</div></div>
  <div class="tab-pane" id="nav-imci">(screening)</div>
  <div class="tab-pane" id="nav-consult"><div>(host consultation search)</div></div>
  <div class="tab-pane" id="nav-diag"><div>(host diagnosis)</div></div>
  <div class="tab-pane" id="nav-treat"><div>(host treatment)</div></div>
</div></div>
<?php require __DIR__ . '/../../../opd/sections/eye.php'; ?>
<script>
window.HZ_CARE = { profile: 'eye', clientId: <?= $pid ?>, date: <?= json_encode($date) ?>, service: 3, ageYears: 40 };
window.HZ_EYE_CATALOGUE = <?= json_encode($hz_eye_catalogue, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
document.addEventListener('click', function (e) {
  var b = e.target.closest('#nav-tab .nav-link'); if (!b) return;
  document.querySelectorAll('#nav-tab .nav-link').forEach(function (x) { x.classList.toggle('active', x === b); });
  document.querySelectorAll('#nav-tabContent > .tab-pane').forEach(function (p) { p.classList.toggle('active', p.id === (b.dataset.target || b.getAttribute('data-bs-target').slice(1))); });
});
</script>
<script src="/care/js/eye-modal.js"></script>
<script>
var nav = document.getElementById('nav-tab'), content = document.getElementById('nav-tabContent');
window.__err = [];
window.addEventListener('error', function (e) { window.__err.push(e.message); });
HZ_EYE_UI.extend({ nav: nav, content: content, esc: function (s) { return s; } });
window.__ov = function () { var out = ''; var dl = function (l, v, c) { return '<dt>' + l + '</dt><dd class="' + (c || '') + '">' + v + '</dd>'; }; var none = function (t) { return '<span class="hz-ov-none">' + t + '</span>'; }; return HZ_EYE_UI.overviewRows(dl, none); };
window.__todo = function () { var l = []; HZ_EYE_UI.todo(l); return l; };
</script></body></html>
