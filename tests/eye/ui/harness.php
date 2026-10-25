<?php
/**
 * Eye-care UI harness. No login and no database. The fetch stub stands in for the API
 * so the shared modal pieces can be clicked. Open /hie/medisoft/tests/eye/ui/harness.php
 */
$hz_eye_catalogue = json_decode((string) file_get_contents(__DIR__ . '/../../../care/config/eye-catalogue.json'), true);
if (!is_array($hz_eye_catalogue)) { http_response_code(500); exit('catalogue'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Eye-care UI harness</title>
<link rel="stylesheet" href="../../../care/css/hearts.css?v=1">
<link rel="stylesheet" href="../../../care/css/eye.css?v=1">
<style>
  body { margin: 16px; font-family: sans-serif; }
  #nav-tab { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
  .tab-pane { display: none; } .tab-pane.is-on { display: block; }
  #__results { white-space: pre-wrap; background: #f4f7fb; padding: 12px; }
</style>
</head>
<body>
<div id="nav-tab"></div>
<div id="nav-tabContent">
  <div id="nav-triage" class="tab-pane is-on"></div>
  <div id="nav-consult" class="tab-pane"></div>
  <div id="nav-diag" class="tab-pane"></div>
  <div id="nav-treat" class="tab-pane"></div>
  <div id="nav-imci" class="tab-pane"></div>
</div>
<button type="button" id="nav-imci-tab">Screening</button>
<div id="v-GroupName3Div" class="tab-pane fade hz-scr-retired" hidden>
  <label><input type="radio" name="eye_selection" id="pcm42" value="42"> YES</label>
  <label><input type="radio" name="eye_selection" id="pcm43" value="43"> NO</label>
  <label><input type="radio" name="eye_selection" id="pcm44" value="44"> Pas fait</label>
</div>
<div id="overview"></div>
<?php require __DIR__ . '/../../../opd/sections/eye.php'; ?>
<pre id="__results">running</pre>
<script>window.HZ_EYE_CATALOGUE = <?= json_encode($hz_eye_catalogue, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script>
window.HZ_CARE = { profile: 'eye', clientId: 910001, date: '2026-10-20', service: 3, serviceName: 'Eye-care' };
window.__eye = { posts: [], visit: null, complaints: [], other: null, items: [], screening: null };
window.fetch = function (url, opt) {
  var store = window.__eye;
  var body = opt && opt.body ? JSON.parse(opt.body) : null;
  if (body) store.posts.push({ url: String(url), body: body });
  if (body && String(url).indexOf('complaints.php') !== -1) {
    store.complaints = body.complaints;
    store.other = body.other_symptoms;
    store.visit = store.visit || { context: null, treatment_type: null, treatment_action: null, education: null };
    if (store.visit.context == null && body.complaints.length) store.visit.context = 2;
  }
  if (body && String(url).indexOf('assessment.php') !== -1) {
    body.items.forEach(function (it) {
      var i = store.items.findIndex(function (x) { return x.item_no === it.item_no; });
      if (i >= 0) store.items[i] = it; else store.items.push(it);
    });
    store.visit = store.visit || { context: null };
    if (store.visit.context == null) store.visit.context = 2;
  }
  if (body && String(url).indexOf('visit.php') !== -1) {
    store.visit = store.visit || {};
    store.visit[body.field] = body.value === '' ? null : body.value;
  }
  var payload = { status: 'success', can_write: true, visit: store.visit, complaints: store.complaints, other_symptoms: store.other, items: store.items };
  return Promise.resolve({ status: 200, json: function () { return Promise.resolve(payload); } });
};
</script>
<script src="../../../care/js/eye-modal.js?v=1"></script>
<script>
(function () {
  var nav = document.getElementById('nav-tab');
  ['nav-overview-tab','nav-vital-sign-tab','nav-triage-tab','nav-consult-tab','nav-exam-tab','nav-diag-tab','nav-treat-tab'].forEach(function (id) {
    var b = document.createElement('button'); b.id = id; b.className = 'nav-link'; b.textContent = id; nav.appendChild(b);
  });
  document.getElementById('nav-tab').appendChild(document.getElementById('nav-imci-tab'));
  window.HZ_EYE_UI.extend({ nav: nav, content: document.getElementById('nav-tabContent') });
  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function clickLabel(input) {
    var lab = input.closest('label');
    lab.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    lab.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
  }
  function lastPost(part) {
    var rows = window.__eye.posts.filter(function (p) { return p.url.indexOf(part) !== -1; });
    return rows.length ? rows[rows.length - 1].body : null;
  }
  setTimeout(function () { run().catch(function (e) { document.getElementById('__results').textContent = 'ERROR ' + e.message; }); }, 60);
  async function run() {
    var out = [], pass = 0, fail = 0;
    function ok(c, m) { if (c) pass++; else fail++; out.push((c ? 'PASS ' : 'FAIL ') + m); }
    var boxes = document.querySelectorAll('[data-eye-symptom]');
    ok(boxes.length === 24, '24 symptom leaves');
    ok(!document.querySelector('legend [data-eye-symptom]'), 'group headings are not symptoms');
    ok(!document.querySelector('#eyeAssess input:checked'), 'assessment starts with nothing selected');
    ok(document.querySelector('input[name="eye_context"][value="2"]').checked, 'regular consultation is shown before a save');
    var ov = window.HZ_EYE_UI.overviewRows(function (a, b) { return a + ': ' + b + '\n'; }, function (t) { return t; });
    ok(ov.indexOf('not recorded') !== -1, 'overview does not invent a stored context');
    var itch = document.querySelector('[data-eye-symptom="5"]');
    itch.click();
    await sleep(420);
    ok(document.getElementById('eyeComplaintState').textContent.indexOf('NOT saved') !== -1, 'a ticked symptom without an eye is not saved');
    ok(lastPost('complaints.php') === null, 'no complaint post yet');
    document.querySelector('input[name="eye_aff_5"][value="1"]').click();
    await sleep(420);
    ok(lastPost('complaints.php').complaints.length === 1 && lastPost('complaints.php').complaints[0].affected_eye === 1, 'itchiness RE is posted');
    ok(getComputedStyle(itch.closest('.hz-eye-row').querySelector('.hz-eye-aff')).display === 'flex', 'the affected-eye selector is shown');
    var other = document.querySelector('[data-eye-symptom="24"]');
    other.click();
    await sleep(420);
    ok(document.getElementById('eyeComplaintState').textContent.indexOf('NOT saved') !== -1, 'other symptoms without text is not saved');
    ok(lastPost('complaints.php').complaints.length === 1, 'the incomplete other-symptoms tick does not replace the saved set');
    document.querySelector('[data-eye-symptom="9"]').click();
    document.querySelector('input[name="eye_aff_9"][value="2"]').click();
    document.querySelector('input[name="eye_aff_24"][value="3"]').click();
    document.getElementById('eyeOtherText').value = 'Sees halos at night';
    document.getElementById('eyeOtherText').dispatchEvent(new Event('input', { bubbles: true }));
    await sleep(500);
    var c = lastPost('complaints.php');
    var codes = (c.complaints || []).map(function (r) { return r.symptom_code + ':' + r.affected_eye; }).join(',');
    ok(codes === '5:1,9:2,24:3' && c.other_symptoms === 'Sees halos at night', 'three complaints, including other symptoms, are posted (' + codes + ')');
    var both = document.querySelector('input[name="eye_both_3"][value="1"]');
    clickLabel(both);
    await sleep(40);
    var a = lastPost('assessment.php');
    ok(a && a.items[0].item_no === 3 && a.items[0].right_code === 1 && a.items[0].left_code === 1, 'item 3 is one answer for both eyes');
    ok(!document.querySelector('input[name="eye_re_3"]') && !document.querySelector('input[name="eye_le_4"]'), 'items 3 and 4 are not asked twice');
    clickLabel(both);
    await sleep(40);
    a = lastPost('assessment.php');
    ok(a.items[0].right_code === null && a.items[0].left_code === null, 'a second click clears the answer');
    clickLabel(document.querySelector('input[name="eye_re_8"][value="1"]'));
    clickLabel(document.querySelector('input[name="eye_le_8"][value="3"]'));
    await sleep(40);
    a = lastPost('assessment.php');
    ok(a.items[0].right_code === 1 && a.items[0].left_code === 3, 'distance vision can differ by eye');
    ok(document.querySelector('[data-eye-item="8"] .hz-eye-na').offsetParent === null || getComputedStyle(document.querySelector('[data-eye-item="8"] .hz-eye-na')).display === 'none', 'answered item hides Not assessed');
    ok(getComputedStyle(document.querySelector('[data-eye-item="11"] .hz-eye-na')).display !== 'none', 'unanswered near vision stays Not assessed');
    var tx = document.querySelector('[data-eye-tx="1"]');
    tx.click();
    await sleep(20);
    ok(tx.getAttribute('aria-pressed') === 'true' && lastPost('visit.php').field === 'treatment_type' && lastPost('visit.php').value === 1, 'eyewear is posted');
    tx.click();
    await sleep(20);
    ok(tx.getAttribute('aria-pressed') === 'false' && lastPost('visit.php').value === null, 'eyewear can be cleared');
    document.querySelector('input[name="eye_context"][value="1"]').click();
    await sleep(20);
    ok(lastPost('visit.php').field === 'context' && lastPost('visit.php').value === 1, 'campaign is posted');
    ok(!document.querySelector('input[name="eye_selection"]:checked'), 'Dépistage Œil was not marked by the assessment');
    var slot = document.getElementById('eyeScreenSlot');
    ok(slot && slot.contains(document.getElementById('v-GroupName3Div')) && !document.getElementById('v-GroupName3Div').hidden, 'the host screening radios sit in the eye step');
    var sides = getComputedStyle(document.querySelector('.hz-eye-sides')).gridTemplateColumns;
    ok(sides.split(' ').length >= 2, 'desktop assessment is two columns (' + sides + ')');
    document.getElementById('__results').textContent = out.join('\n') + '\n' + pass + ' passed, ' + fail + ' failed\ncolumns ' + sides;
  }
})();
</script>
</body>
</html>
