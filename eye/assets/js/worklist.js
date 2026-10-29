/* =============================================================================
   worklist.js - the Eye-care queue of a day (api/worklist.php)
   One row per client oriented to service 3. "Eye record" says where the consultation stands:
   Not started / In progress / Completed. The distance-vision chip is only what was recorded
   (the worse eye, with which eyes were assessed); it is never a judgement.
   ============================================================================= */

var WLS = { date: eyToday(), rows: [], counts: null, installed: true, filter: 'all', q: '', loading: false, error: null };

function wlRecordBadge(r) {
  if (r.record === 'completed') return '<span class="badge b-done">Completed</span>';
  if (r.record === 'draft') return '<span class="badge b-waiting">In progress</span>';
  return '<span class="badge b-discont">Not started</span>';
}

function wlVisible() {
  var q = WLS.q.trim().toLowerCase();
  return WLS.rows.filter(function (r) {
    if (WLS.filter !== 'all' && r.record !== WLS.filter) return false;
    if (!q) return true;
    return [r.name, r.upid, r.contact, r.visitCode, String(r.patientId), String(r.token)].join(' ').toLowerCase().indexOf(q) !== -1;
  });
}

function wlPaint() {
  var body = document.getElementById('wl-body');
  var notice = document.getElementById('wl-notice');
  var c = WLS.counts || { all: 0, none: 0, draft: 0, completed: 0 };
  ['all', 'none', 'draft', 'completed'].forEach(function (k) { var e = document.getElementById('wl-c-' + k); if (e) e.textContent = c[k]; });
  document.querySelectorAll('#wl-pills .queue-pill').forEach(function (p) { p.classList.toggle('active', p.dataset.filter === WLS.filter); });

  var msgs = [];
  if (WLS.error) msgs.push(['is-err', 'The worklist could not be loaded: ' + WLS.error + '.']);
  if (!WLS.installed) msgs.push(['', 'The Eye-care tables are not installed on this database yet, so no eye record can be saved. Open <b>eye/db/migrate.php</b> on the Medisoft server and apply the migrations.']);
  notice.classList.toggle('hidden', !msgs.length);
  notice.className = 'ey-notice' + (msgs.length ? ' ' + msgs[0][0] : ' hidden');
  notice.innerHTML = msgs.map(function (m) { return m[1]; }).join('<br>');

  if (WLS.loading) { body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-title">Loading the worklist...</div></div></td></tr>'; return; }
  if (WLS.error) { body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-title">Nothing to show</div><div class="empty-hint">Press Refresh to try again.</div></div></td></tr>'; return; }

  var rows = wlVisible();
  document.getElementById('wl-caption').textContent = WLS.rows.length
    ? rows.length + ' of ' + WLS.rows.length + ' client(s) · ' + eyFmtDate(WLS.date)
    : eyFmtDate(WLS.date);
  if (!rows.length) {
    body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-icon"><span class="icon" data-icon="clipboard" data-size="22"></span></div>' +
      '<div class="empty-title">' + (WLS.rows.length ? 'No client matches' : 'No client in the Eye-care queue') + '</div>' +
      '<div class="empty-hint">' + (WLS.rows.length ? 'Change the filter or the search.' : 'Reception orients clients to Eye-care; they appear here for ' + eyEsc(eyFmtDate(WLS.date)) + '.') + '</div></div></td></tr>';
    eyHydrateIcons(body);
    return;
  }
  body.innerHTML = rows.map(function (r) {
    var ctx = r.context === 1 ? '<span class="badge b-counsel">Campaign</span>' : (r.context === 2 ? '<span class="badge b-arrived">Regular</span>' : '<span class="ey-dash">-</span>');
    var vis = r.vision ? '<span class="ey-vis" title="Distance vision of the worse eye, ' + eyEsc(r.vision.eyes) + '">' + eyEsc(r.vision.label) + ' <small>' + eyEsc(r.vision.eyes) + '</small></span>' : '<span class="ey-dash">not recorded</span>';
    var act = r.record === 'completed' ? 'Review' : (r.record === 'draft' ? 'Continue' : 'Start');
    return '<tr data-pid="' + r.patientId + '" tabindex="0">' +
      '<td><b>' + r.token + '</b><div class="ey-muted">' + eyEsc(r.time || '') + '</div></td>' +
      '<td><div class="pat"><div class="ava">' + eyEsc(eyInitials(r.name)) + '</div><div class="info"><div class="name">' + eyEsc(r.name) + '</div>' +
        '<div class="id">' + eyEsc(r.upid) + ' · ID ' + r.patientId + (r.contact ? ' · ' + eyEsc(r.contact) : '') + '</div></div></div></td>' +
      '<td>' + (r.age == null ? '-' : r.age + ' y') + ' · ' + eyEsc(r.sex) + '</td>' +
      '<td>' + (r.triaged ? '<span class="badge b-done">Triaged</span>' : '<span class="badge b-waiting">Awaiting triage</span>') + '</td>' +
      '<td>' + ctx + '</td><td>' + vis + '</td><td>' + wlRecordBadge(r) + '</td>' +
      '<td><button class="btn btn-sm ' + (r.record === 'completed' ? '' : 'btn-blue') + '" type="button" data-open="' + r.patientId + '">' + act + '</button></td></tr>';
  }).join('');
}

async function renderWorklist() {
  var dateEl = document.getElementById('wl-date');
  if (dateEl && dateEl.value !== WLS.date) dateEl.value = WLS.date;
  WLS.loading = true; WLS.error = null; wlPaint();
  var date = WLS.date;
  try {
    var d = await EYE_API.worklist(date);
    if (date !== WLS.date) return;     // a newer request is in charge
    WLS.rows = d.rows; WLS.counts = d.counts; WLS.installed = d.installed;
  } catch (e) {
    WLS.rows = []; WLS.counts = null; WLS.error = e.message;
  }
  WLS.loading = false;
  wlPaint();
}

document.addEventListener('DOMContentLoaded', function () {
  var dateEl = document.getElementById('wl-date');
  dateEl.value = WLS.date;
  dateEl.addEventListener('change', function () { if (/^\d{4}-\d{2}-\d{2}$/.test(dateEl.value)) { WLS.date = dateEl.value; renderWorklist(); } });
  document.getElementById('wl-today').addEventListener('click', function () { WLS.date = eyToday(); renderWorklist(); });
  document.getElementById('wl-refresh').addEventListener('click', function () { renderWorklist(); });
  document.getElementById('wl-search').addEventListener('input', function (e) { WLS.q = e.target.value; wlPaint(); });
  document.getElementById('wl-pills').addEventListener('click', function (e) {
    var p = e.target.closest('.queue-pill'); if (!p) return;
    WLS.filter = p.dataset.filter; wlPaint();
  });
  var body = document.getElementById('wl-body');
  body.addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-pid]'); if (!tr) return;
    openConsultation(Number(tr.dataset.pid), WLS.date);
  });
  body.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    var tr = e.target.closest('tr[data-pid]'); if (tr) openConsultation(Number(tr.dataset.pid), WLS.date);
  });
});
