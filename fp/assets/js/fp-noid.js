/* =============================================================================
   fp-noid.js - "Register new client": has an ID / has no ID
   -----------------------------------------------------------------------------
   FP Registrations > Register new client first asks whether the client has an ID.
     Has an ID -> the existing full registration (openEnrollPatientModal)
     No ID     -> the form below, saved to fp_no_id_clients (api/noid.php)
   The clients saved without an ID are listed in their own panel on the same page.
   ============================================================================= */

var FPN_STATE = { rows: [], stats: {}, q: '' };
var FPN_REASONS = [
  ['minor', 'Child / minor - too young for an ID'],
  ['lost', 'ID lost or stolen'],
  ['never_issued', 'ID never issued'],
  ['foreigner', 'Foreigner / refugee without a document'],
  ['refused', 'Client did not bring or declined to give it'],
  ['other', 'Other']
];

function fpnApi(method, path, body) {
  var opt = { method: method, credentials: 'same-origin', headers: {} };
  if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
  return fetch('api/' + path, opt).then(function (r) {
    return r.json().catch(function () { return {}; }).then(function (j) {
      if (!r.ok || j.ok === false) throw new Error((j && j.error) || ('Request failed (' + r.status + ')'));
      return j.data;
    });
  });
}

function fpnOverlay(id, html) {
  var o = document.getElementById(id);
  if (o) o.remove();
  o = document.createElement('div');
  o.className = 'modal-overlay';
  o.id = id;
  o.innerHTML = html;
  document.body.appendChild(o);
  o.addEventListener('click', function (e) {
    if (e.target === o || e.target.closest('[data-fpn-close]')) o.classList.remove('open');
  });
  return o;
}

/* ------------------------------------------------------------ step 1: choose */
function fpNoIdChoose(onHasId) {
  var o = fpnOverlay('fpnChooseModal',
    '<div class="modal">' +
    '<div class="modal-header"><div><div class="pat-name">Register new client</div>' +
    '<div class="pat-sub">Does the client have an ID?</div></div>' +
    '<button class="close-btn" type="button" data-fpn-close>✕</button></div>' +
    '<div class="modal-body"><div class="modal-content" style="display:grid;gap:12px;">' +
    '<button class="btn btn-blue" id="fpn-has" type="button" style="padding:16px;text-align:left;">' +
    '<b>Yes, the client has an ID</b><br><span style="font-weight:400;">National ID, passport or another ID document / UPID</span></button>' +
    '<button class="btn" id="fpn-no" type="button" style="padding:16px;text-align:left;border:1px solid var(--border,#cbd5e1);">' +
    '<b>No, the client has no ID</b><br><span style="font-weight:400;">Register with name, date of birth, phone and address</span></button>' +
    '</div></div></div>');
  o.classList.add('open');
  o.querySelector('#fpn-has').addEventListener('click', function () { o.classList.remove('open'); if (onHasId) onHasId(); });
  o.querySelector('#fpn-no').addEventListener('click', function () { o.classList.remove('open'); fpNoIdForm(); });
}

/* ------------------------------------------------------------ step 2: form */
function fpnOpt(rows, ph) {
  return '<option value="">' + ph + '</option>' + rows.map(function (r) {
    return '<option value="' + fpEsc(r.name) + '" data-id="' + r.id + '">' + fpEsc(r.name) + '</option>';
  }).join('');
}
function fpnLoc(sel, level, param, parentId, ph) {
  sel.innerHTML = '<option value="">' + ph + '</option>';
  if (level !== 'districts' && !parentId) return Promise.resolve();
  return fpnApi('GET', 'locations.php?level=' + level + (param ? '&' + param + '=' + encodeURIComponent(parentId) : ''))
    .then(function (rows) { sel.innerHTML = fpnOpt(rows || [], ph); })
    .catch(function () {});
}

/* Date of birth as three lists (day / month / year); the hidden #fpnDob carries the YYYY-MM-DD value. */
function fpnDobSelects() {
  var st = 'style="flex:1;min-width:0;"', d = '<option value="">Day</option>', m = '<option value="">Month</option>', y = '<option value="">Year</option>';
  var names = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  for (var i = 1; i <= 31; i++) d += '<option value="' + (i < 10 ? '0' : '') + i + '">' + i + '</option>';
  names.forEach(function (n, k) { m += '<option value="' + (k < 9 ? '0' : '') + (k + 1) + '">' + n + '</option>'; });
  for (var yr = new Date().getFullYear(); yr >= 1920; yr--) y += '<option value="' + yr + '">' + yr + '</option>';
  return '<div style="display:flex;gap:8px;"><select id="fpnDay" ' + st + '>' + d + '</select><select id="fpnMon" ' + st + '>' + m + '</select><select id="fpnYear" ' + st + '>' + y + '</select></div><input type="hidden" id="fpnDob"/>';
}

/* edit = an existing client row (from api/noid.php) to change; onDone() runs after a successful save */
/* FP methods (same list as the FP List cards) for the form and the list */
function fpnMethods() { return (window.FP_REF && FP_REF.methods) ? FP_REF.methods : []; }
function fpnMethodSelect() {
  return '<select id="fpnMethod"><option value="">None yet</option>' + fpnMethods().map(function (m) {
    return '<option value="' + fpEsc(m.key) + '">' + fpEsc(m.name) + '</option>';
  }).join('') + '</select>';
}

function fpNoIdForm(edit, onDone) {
  var f = function (id, label, input, wide) {
    return '<div class="field' + (wide ? ' field-wide' : '') + '" style="' + (wide ? 'grid-column:1/-1;' : '') + '">' +
      '<label for="' + id + '">' + label + '</label>' + input + '</div>';
  };
  var reasons = FPN_REASONS.map(function (r) { return '<option value="' + r[0] + '">' + r[1] + '</option>'; }).join('');
  var o = fpnOverlay('fpnFormModal',
    '<div class="modal wide">' +
    '<div class="modal-header"><div><div class="pat-name">Register client without ID</div>' +
    '<div class="pat-sub">Saved in the "clients without ID" register of Family Planning.</div></div>' +
    '<button class="close-btn" type="button" data-fpn-close>✕</button></div>' +
    '<div class="modal-body"><div class="modal-content">' +
    '<form id="fpnForm" autocomplete="off"><div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">' +
    f('fpnGiven', 'Given name <span style="color:#dc2626;">*</span>', '<input id="fpnGiven" required type="text"/>') +
    f('fpnFamily', 'Family name <span style="color:#dc2626;">*</span>', '<input id="fpnFamily" required type="text"/>') +
    f('fpnSex', 'Sex <span style="color:#dc2626;">*</span>', '<select id="fpnSex" required><option value="">— select —</option><option>Female</option><option>Male</option></select>') +
    f('fpnDob', 'Date of birth <span style="color:#dc2626;">*</span>', fpnDobSelects() + ' <span id="fpnAge" style="color:var(--muted);"></span>') +
    f('fpnPhone', 'Phone', '<input id="fpnPhone" type="tel" placeholder="07xxxxxxxx"/>') +
    f('fpnMethod', 'Current FP method', fpnMethodSelect()) +
    f('fpnReason', 'Why no ID? <span style="color:#dc2626;">*</span>', '<select id="fpnReason" required><option value="">— select —</option>' + reasons + '</select>') +
    /* Guardian fields hidden on request (the table and API still keep the columns):
    f('fpnGName', 'Parent / guardian name <span id="fpnGReq"></span>', '<input id="fpnGName" type="text"/>') +
    f('fpnGPhone', 'Guardian phone', '<input id="fpnGPhone" type="tel"/>') +
    f('fpnGId', 'Guardian ID number', '<input id="fpnGId" type="text"/>', true) +
    */
    '<div style="grid-column:1/-1;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;">' +
    f('fpnDistrict', 'District', '<select id="fpnDistrict"></select>') +
    f('fpnSector', 'Sector', '<select id="fpnSector"></select>') +
    f('fpnCell', 'Cell', '<select id="fpnCell"></select>') +
    f('fpnVillage', 'Village', '<select id="fpnVillage"></select>') +
    '</div>' +
    /* Notes hidden on request:
    f('fpnNotes', 'Notes', '<textarea id="fpnNotes" rows="2"></textarea>', true) +
    */
    '</div><div id="fpnErr" style="color:#b91c1c;margin-top:10px;"></div>' +
    '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px;">' +
    '<button class="btn" type="button" data-fpn-close>Cancel</button>' +
    '<button class="btn btn-blue" id="fpnSave" type="submit">Save client</button></div>' +
    '</form></div></div></div>');
  o.classList.add('open');

  var $ = function (id) { return o.querySelector('#' + id); };
  function dobChange() {
    var d = $('fpnDay').value, m = $('fpnMon').value, y = $('fpnYear').value, v = '';
    if (d && m && y) {
      var t = new Date(+y, +m - 1, +d);
      if (t.getMonth() === +m - 1 && t.getDate() === +d && t <= new Date()) v = y + '-' + m + '-' + d;
    }
    $('fpnDob').value = v;
    var age = v ? Math.floor((Date.now() - new Date(v).getTime()) / 3.15576e10) : null;
    $('fpnAge').textContent = age != null && !isNaN(age) ? age + ' yrs' : '';
    return age;
  }
  ['fpnDay', 'fpnMon', 'fpnYear'].forEach(function (id) { $(id).addEventListener('change', dobChange); });
  var idOf = function (sel) { var op = sel.options[sel.selectedIndex]; return op && op.getAttribute('data-id'); };
  var pick = function (sel, name) {
    for (var i = 0; i < sel.options.length; i++) if (sel.options[i].value === name) { sel.selectedIndex = i; return true; }
    return false;
  };
  fpnLoc($('fpnDistrict'), 'districts', null, null, '— select —').then(function () {
    if (!edit || !edit.district || !pick($('fpnDistrict'), edit.district)) return;
    return fpnLoc($('fpnSector'), 'sectors', 'district_id', idOf($('fpnDistrict')), '— select —').then(function () {
      if (!edit.sector || !pick($('fpnSector'), edit.sector)) return;
      return fpnLoc($('fpnCell'), 'cells', 'sector_id', idOf($('fpnSector')), '— select —').then(function () {
        if (!edit.cell || !pick($('fpnCell'), edit.cell)) return;
        return fpnLoc($('fpnVillage'), 'villages', 'cell_id', idOf($('fpnCell')), '— select —').then(function () {
          if (edit.village) pick($('fpnVillage'), edit.village);
        });
      });
    });
  });
  fpnLoc($('fpnSector'), 'sectors', 'district_id', null, '— select district first —');
  fpnLoc($('fpnCell'), 'cells', 'sector_id', null, '— select sector first —');
  fpnLoc($('fpnVillage'), 'villages', 'cell_id', null, '— select cell first —');
  if (edit) {
    $('fpnGiven').value = edit.givenName || ''; $('fpnFamily').value = edit.familyName || '';
    $('fpnSex').value = edit.sex || ''; $('fpnPhone').value = edit.phone || ''; $('fpnReason').value = edit.reason || ''; $('fpnMethod').value = edit.method || '';
    var p = String(edit.dob || '').split('-');
    if (p.length === 3) { $('fpnYear').value = p[0]; $('fpnMon').value = p[1]; $('fpnDay').value = p[2]; dobChange(); }
    o.querySelector('.pat-name').textContent = 'Edit client without ID (' + edit.clientCode + ')';
    $('fpnSave').textContent = 'Save changes';
  }
  $('fpnDistrict').addEventListener('change', function () {
    fpnLoc($('fpnSector'), 'sectors', 'district_id', idOf(this), '— select —');
    fpnLoc($('fpnCell'), 'cells', 'sector_id', null, '— select sector first —');
    fpnLoc($('fpnVillage'), 'villages', 'cell_id', null, '— select cell first —');
  });
  $('fpnSector').addEventListener('change', function () {
    fpnLoc($('fpnCell'), 'cells', 'sector_id', idOf(this), '— select —');
    fpnLoc($('fpnVillage'), 'villages', 'cell_id', null, '— select cell first —');
  });
  $('fpnCell').addEventListener('change', function () { fpnLoc($('fpnVillage'), 'villages', 'cell_id', idOf(this), '— select —'); });

  $('fpnForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var err = $('fpnErr'); err.textContent = '';
    var age = dobChange();
    if (!$('fpnDob').value) { err.textContent = 'Choose a valid date of birth (day, month and year).'; return; }
    var btn = $('fpnSave'); btn.disabled = true;
    fpnApi('POST', 'noid.php', {
      action: edit ? 'update' : 'create', id: edit ? edit.id : undefined,
      givenName: $('fpnGiven').value, familyName: $('fpnFamily').value, sex: $('fpnSex').value,
      dateOfBirth: $('fpnDob').value, phone: $('fpnPhone').value, reason: $('fpnReason').value, method: $('fpnMethod').value,
      district: $('fpnDistrict').value, sector: $('fpnSector').value, cell: $('fpnCell').value,
      village: $('fpnVillage').value
    }).then(function (res) {
      o.classList.remove('open');
      if (typeof showToast === 'function') showToast(res.client.name + (edit ? ' updated.' : ' registered without ID (' + res.client.clientCode + ').'), 'success');
      fpnLoad();
      if (typeof fpnlLoad === 'function') fpnlLoad();
      if (onDone) onDone(res.client);
    }).catch(function (ex) { btn.disabled = false; err.textContent = ex.message; });
  });
  setTimeout(function () { $('fpnGiven').focus(); }, 30);
}

/* ------------------------------------------------------------ list panel */
function fpnLoad() {
  var body = document.getElementById('fpn-body');
  if (!body) return;
  fpnApi('GET', 'noid.php' + (FPN_STATE.q ? '?q=' + encodeURIComponent(FPN_STATE.q) : '')).then(function (d) {
    FPN_STATE.rows = d.rows || []; FPN_STATE.stats = d.stats || {};
    fpnRender();
  }).catch(function (ex) {
    body.innerHTML = '<tr><td colspan="7" style="padding:20px;text-align:center;color:var(--muted);">' + fpEsc(ex.message) + '</td></tr>';
  });
}

function fpnRender() {
  var body = document.getElementById('fpn-body');
  if (!body) return;
  var reason = {};
  FPN_REASONS.forEach(function (r) { reason[r[0]] = r[1].split(' - ')[0]; });
  var s = document.getElementById('fpn-summary');
  if (s) s.textContent = (FPN_STATE.stats.total || 0) + ' client(s)';
  if (!FPN_STATE.rows.length) {
    body.innerHTML = '<tr><td colspan="7" style="padding:20px;text-align:center;color:var(--muted);">No clients registered without ID.</td></tr>';
    return;
  }
  body.innerHTML = FPN_STATE.rows.map(function (r) {
    return '<tr><td>' + fprDate(r.registered) + '</td>' +
      '<td><b>' + fpEsc(r.name) + '</b><div style="color:var(--muted);font-size:12px;">' + fpEsc(r.clientCode) + '</div></td>' +
      '<td>' + fprCell(r.age) + '</td><td>' + fpEsc(r.sex) + '</td>' +
      '<td>' + fprCell(r.phone) + '</td>' +
      '<td>' + fpEsc(reason[r.reason] || r.reason) + '</td>' +
      '<td>' + fprCell(r.address) + '</td></tr>';
  }).join('');
}

document.addEventListener('DOMContentLoaded', function () {
  var q = document.getElementById('fpn-search');
  if (q) {
    var t;
    q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { FPN_STATE.q = q.value.trim(); fpnLoad(); }, 300); });
  }
});

window.fpNoIdChoose = fpNoIdChoose;
window.fpNoIdForm = fpNoIdForm;
window.fpnLoad = fpnLoad;
