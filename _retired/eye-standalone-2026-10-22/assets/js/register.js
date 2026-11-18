/* =============================================================================
   register.js - the Eye Register (api/register.php), READ ONLY
   One row per Eye-care visit of the period with the eye record of that visit. A visit with no eye
   record - or an item that was not assessed - shows a dash, never a zero or "normal". The KPI line
   counts only what was recorded. There is no HMIS part (requirements decision D6).
   ============================================================================= */

var RGS = { from: null, to: null, rows: [], available: true, loading: false, error: null, q: '', ready: false };

function rgDash() { return '<span class="ey-dash">-</span>'; }
function rgPair(p) {
  if (!p || (!p.right && !p.left)) return rgDash();
  var r = p.right ? eyEsc(p.right.short) : '-', l = p.left ? eyEsc(p.left.short) : '-';
  return '<span title="Right eye / Left eye">' + r + ' / ' + l + '</span>';
}
function rgPairText(p) {
  if (!p || (!p.right && !p.left)) return '';
  return (p.right ? p.right.label : '-') + ' / ' + (p.left ? p.left.label : '-');
}
function rgComplaintText(r) {
  if (!r.complaints) return '';
  var parts = r.complaints.map(function (c) { return c.label + (c.eye ? ' (' + c.eye + ')' : ''); });
  if (r.otherSymptoms) parts.push('Other: ' + r.otherSymptoms);
  return parts.join('; ');
}
function rgRecordBadge(r) {
  if (r.record === 'completed') return '<span class="badge b-done">Completed</span>';
  if (r.record === 'draft') return '<span class="badge b-waiting">In progress</span>';
  return '<span class="badge b-discont">No eye record</span>';
}
function rgVisible() {
  var q = RGS.q.trim().toLowerCase();
  if (!q) return RGS.rows;
  return RGS.rows.filter(function (r) {
    return [r.name, r.upid, String(r.patientId), (r.diagnoses || []).join(' '), rgComplaintText(r)].join(' ').toLowerCase().indexOf(q) !== -1;
  });
}

function rgKpis(rows) {
  var withRec = rows.filter(function (r) { return r.record !== 'none'; });
  var done = rows.filter(function (r) { return r.record === 'completed'; });
  var camp = withRec.filter(function (r) { return r.contextCode === 1; }).length;
  var reg = withRec.filter(function (r) { return r.contextCode === 2; }).length;
  var has = function (r, code) {
    return r.distance && ((r.distance.right && r.distance.right.code === code) || (r.distance.left && r.distance.left.code === code));
  };
  var d60 = withRec.filter(function (r) { return has(r, 1); }).length;
  var d12 = withRec.filter(function (r) { return has(r, 2); }).length;
  var assessedDist = withRec.filter(function (r) { return r.distance && (r.distance.right || r.distance.left); }).length;
  var k = function (label, val, sub) { return '<div class="ey-kpi"><span>' + label + '</span><b>' + val + '</b>' + (sub ? '<small>' + sub + '</small>' : '') + '</div>'; };
  if (!rows.length) return '';
  return k('Eye-care visits', rows.length) +
    k('With an eye record', RGS.available ? withRec.length : '-', RGS.available ? 'of which completed: ' + done.length : 'tables not installed') +
    k('Campaign / Regular', RGS.available ? camp + ' / ' + reg : '-', 'where the context was recorded') +
    k('Cannot see 6/60', RGS.available ? d60 : '-', 'at least one eye - of ' + (RGS.available ? assessedDist : '-') + ' with distance vision recorded') +
    k('Cannot see 6/12', RGS.available ? d12 : '-', 'at least one eye, not counting 6/60');
}

function rgPaint() {
  var body = document.getElementById('rg-body');
  var notice = document.getElementById('rg-notice');
  var msgs = [];
  if (RGS.error) msgs.push(['is-err', 'The register could not be loaded: ' + eyEsc(RGS.error) + '.']);
  if (!RGS.available && !RGS.error) msgs.push(['', 'The Eye-care tables are not installed (or could not be read), so every eye value shows a dash. Apply the migrations from <b>eye/db/migrate.php</b>.']);
  notice.className = 'ey-notice' + (msgs.length ? ' ' + msgs[0][0] : ' hidden');
  notice.innerHTML = msgs.map(function (m) { return m[1]; }).join('<br>');

  var rows = rgVisible();
  document.getElementById('rg-kpis').innerHTML = RGS.error ? '' : rgKpis(rows);
  if (RGS.loading) { body.innerHTML = '<tr class="empty-row"><td colspan="11"><div class="empty-state"><div class="empty-title">Loading the register...</div></div></td></tr>'; return; }
  if (RGS.error) { body.innerHTML = '<tr class="empty-row"><td colspan="11"><div class="empty-state"><div class="empty-title">Nothing to show</div><div class="empty-hint">Press Show to try again.</div></div></td></tr>'; return; }
  if (!rows.length) {
    body.innerHTML = '<tr class="empty-row"><td colspan="11"><div class="empty-state"><div class="empty-title">' + (RGS.rows.length ? 'No visit matches the search' : 'No Eye-care visit in this period') + '</div></div></td></tr>';
    return;
  }
  body.innerHTML = rows.map(function (r) {
    var comp = r.complaints === null ? rgDash()
      : (r.complaints.length || r.otherSymptoms
        ? r.complaints.map(function (c) { return eyEsc(c.label) + (c.eye ? ' <small>(' + eyEsc(c.eye) + ')</small>' : ' <small>(eye not stated)</small>'); }).join('<br>') +
          (r.otherSymptoms ? (r.complaints.length ? '<br>' : '') + 'Other: ' + eyEsc(r.otherSymptoms) : '')
        : '<span class="ey-dash">none ticked</span>');
    var dx = r.diagnoses === null ? rgDash() : (r.diagnoses.length ? r.diagnoses.map(eyEsc).join('<br>') : '<span class="ey-dash">none recorded</span>');
    return '<tr>' +
      '<td>' + eyEsc(eyFmtDate(r.date)) + '</td>' +
      '<td><div class="name"><b>' + eyEsc(r.name) + '</b></div><div class="ey-muted">' + eyEsc(r.upid) + '</div></td>' +
      '<td>' + (r.age == null ? '-' : r.age) + ' / ' + eyEsc(r.sex || '-') + '</td>' +
      '<td>' + (r.context ? eyEsc(r.context) : rgDash()) + '</td>' +
      '<td>' + comp + '</td>' +
      '<td>' + rgPair(r.distance) + '</td><td>' + rgPair(r.pinhole) + '</td><td>' + rgPair(r.near) + '</td>' +
      '<td>' + (r.treatmentType ? eyEsc(r.treatmentType) : rgDash()) + '</td>' +
      '<td>' + dx + '</td>' +
      '<td>' + rgRecordBadge(r) + '</td></tr>';
  }).join('');
}

async function rgLoad() {
  var from = document.getElementById('rg-from').value, to = document.getElementById('rg-to').value;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(from) || !/^\d{4}-\d{2}-\d{2}$/.test(to)) { eyToast('Choose a start and an end date', 'error'); return; }
  if (from > to) { eyToast('The start date is after the end date', 'error'); return; }
  RGS.from = from; RGS.to = to; RGS.loading = true; RGS.error = null; rgPaint();
  try {
    var d = await EYE_API.register(from, to);
    RGS.rows = d.rows || []; RGS.available = d.available !== false;
  } catch (e) { RGS.rows = []; RGS.error = e.message || 'unknown error'; }
  RGS.loading = false; rgPaint();
}

function rgQuick(days) {
  var end = new Date(), start = new Date();
  start.setDate(end.getDate() - (days - 1));
  var f = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  document.getElementById('rg-from').value = f(start);
  document.getElementById('rg-to').value = f(end);
}

function renderRegister() {
  if (!RGS.ready) {
    RGS.ready = true;
    document.getElementById('rg-quick').value = '7';
    rgQuick(7);
    rgLoad();
  } else { rgPaint(); }
}

function rgCsv() {
  var rows = rgVisible();
  if (!rows.length) { eyToast('Nothing to export', 'info'); return; }
  var head = ['Date', 'UPID', 'Patient ID', 'Client', 'Age', 'Sex', 'Context', 'Eye record', 'Presenting complaint',
    'Distance RE / LE', 'Pinhole RE / LE', 'Adjustable glasses RE / LE', 'Near RE / LE', 'Prescribed to', 'Treatment / action taken', 'Education', 'Diagnosis (Medisoft)'];
  var q = function (v) { v = v == null ? '' : String(v); return /[",;\n\r]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
  var lines = [head.map(q).join(',')];
  rows.forEach(function (r) {
    lines.push([r.date, r.upid, r.patientId, r.name, r.age, r.sex, r.context, r.record === 'none' ? 'none' : r.record, rgComplaintText(r),
      rgPairText(r.distance), rgPairText(r.pinhole), rgPairText(r.glasses), rgPairText(r.near), r.treatmentType, r.action, r.education,
      r.diagnoses ? r.diagnoses.join('; ') : ''].map(q).join(','));
  });
  var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
  var a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'eye-care-register_' + RGS.from + '_' + RGS.to + '.csv';
  document.body.appendChild(a); a.click(); a.remove();
  window.setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
}

document.addEventListener('DOMContentLoaded', function () {
  document.getElementById('rg-run').addEventListener('click', rgLoad);
  document.getElementById('rg-csv').addEventListener('click', rgCsv);
  document.getElementById('rg-print').addEventListener('click', function () { window.print(); });
  document.getElementById('rg-find').addEventListener('input', function (e) { RGS.q = e.target.value; rgPaint(); });
  document.getElementById('rg-quick').addEventListener('change', function (e) {
    if (e.target.value !== 'custom') { rgQuick(parseInt(e.target.value, 10)); rgLoad(); }
  });
  ['rg-from', 'rg-to'].forEach(function (id) {
    document.getElementById(id).addEventListener('change', function () { document.getElementById('rg-quick').value = 'custom'; });
  });
});
