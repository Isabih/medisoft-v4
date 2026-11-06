/* =============================================================================
   dashboard.js - the Eye-care Dashboard (api/dashboard.php)
   -----------------------------------------------------------------------------
   Same page as the Family planning dashboard: KPI cards, bar rows, two six-month trend charts and the care priorities.
   Everything is counted from what was recorded. A figure that cannot be known is shown as a dash, never as a zero or a
   sample number, and when the data does not arrive every figure is blanked and the reason is shown.
   No result is called normal or abnormal (the bars of the distance vision are one neutral colour scale), no referral is
   derived, and nothing about stock or counselling appears because Eye-care does not record it.
   ============================================================================= */

var DASH = { month: null, data: null, loading: false };

function dashTxt(id, v) { var n = document.getElementById(id); if (n) n.textContent = v; }
function dashMonthLabel(ym) { var p = String(ym).split('-'); return new Date(+p[0], +p[1] - 1, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }); }

function dashBars(hostId, items, total, emptyText, shades) {
  var wrap = document.getElementById(hostId); if (!wrap) return;
  var sum = items.reduce(function (a, i) { return a + i.count; }, 0);
  if (!sum) { wrap.innerHTML = '<div class="fu-none">' + eyEsc(emptyText) + '</div>'; return; }
  var max = Math.max.apply(null, items.map(function (i) { return i.count; }));
  wrap.innerHTML = items.map(function (i, k) {
    var pct = total ? Math.round(i.count / total * 100) : 0;
    var width = Math.max(4, Math.round(i.count / max * 100));
    var color = shades[k % shades.length];
    return '<div class="method-bar-row"><div class="label"><span class="swatch" style="background:' + color + '"></span>' + eyEsc(i.label) + '</div>' +
      '<div class="method-bar-track"><div class="method-bar-fill" style="width:' + width + '%;background:' + color + ';">' + (total && i.count ? pct + '%' : '') + '</div></div>' +
      '<div class="count">' + eyNum(i.count) + '</div></div>';
  }).join('');
}

function dashBlank(err) {
  ['kpi-seen', 'kpi-visits', 'kpi-new', 'kpi-done'].forEach(function (id) { dashTxt(id, '–'); });
  ['kpi-seen-note', 'kpi-visits-note', 'kpi-new-note', 'kpi-done-note'].forEach(function (id) { dashTxt(id, 'not available'); });
  var banner = '<div class="fu-none" style="color:var(--danger);">Live data unavailable: ' + eyEsc(err && err.message ? err.message : 'the dashboard data could not be loaded') +
    '<br><span style="color:var(--muted);">Figures are hidden rather than showing sample data. Press Refresh once the connection is back.</span></div>';
  ['dash-distance', 'dash-complaints', 'dash-prescribed', 'dash-priorities', 'dash-context', 'dash-appts'].forEach(function (id) { var n = document.getElementById(id); if (n) n.innerHTML = banner; });
  ['trend-new-svg', 'trend-visits-svg'].forEach(function (id) { var s = document.getElementById(id); if (s) s.innerHTML = ''; });
}

function dashPaint(d) {
  var rec = d.records;
  dashTxt('dash-month-label', dashMonthLabel(d.month));
  dashTxt('dash-updated', 'Data last updated: ' + new Date().toLocaleString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
  dashTxt('kpi-seen', eyNum(d.clientsSeen));
  dashTxt('kpi-seen-note', eyNum(d.totalClients) + ' client(s) in the Eye-care list');
  dashTxt('kpi-visits', eyNum(d.visits));
  dashTxt('kpi-visits-note', 'Eye-care queue entries this month');
  dashTxt('kpi-new', eyNum(d.newClients));
  dashTxt('kpi-new-note', 'first Eye-care visit this month');
  if (rec) {
    dashTxt('kpi-done', eyNum(rec.completed));
    dashTxt('kpi-done-note', eyNum(rec.inProgress) + ' started, not completed · ' + eyNum(rec.total) + ' eye record(s)');
  } else { dashTxt('kpi-done', '–'); dashTxt('kpi-done-note', 'eye tables not installed'); }

  /* distance vision: neutral blues, no good / bad colouring */
  var dist = document.getElementById('dash-distance');
  if (d.distance) {
    dist.innerHTML = '<div class="method-distribution" id="dash-distance-bars"></div>' +
      '<p class="sub" style="margin:10px 0 0">Distance vision of the worse eye, in ' + eyNum(d.distance.assessed) + ' of ' + eyNum(d.distance.records) +
      ' eye record(s). ' + eyNum(Math.max(0, d.distance.records - d.distance.assessed)) + ' without a distance-vision answer are not counted.</p>';
    dashBars('dash-distance-bars', d.distance.items, d.distance.assessed, 'No distance vision was recorded this month.', ['#1B5DB8', '#2C7BE5', '#8DB8F2']);
  } else dist.innerHTML = '<div class="fu-none">Eye records are not installed on this database.</div>';

  var comp = document.getElementById('dash-complaints');
  if (d.complaints) {
    comp.innerHTML = '<div class="method-distribution" id="dash-complaints-bars"></div>' +
      '<p class="sub" style="margin:10px 0 0">' + eyNum(d.complaints.recordsWithComplaint) + ' of ' + eyNum(d.complaints.records) + ' eye record(s) have a presenting complaint ticked. Each bar counts the records that ticked the symptom.</p>';
    dashBars('dash-complaints-bars', d.complaints.top, d.complaints.records, 'No presenting complaint was recorded this month.', ['#2C7BE5']);
  } else comp.innerHTML = '<div class="fu-none">Eye records are not installed on this database.</div>';

  var pre = document.getElementById('dash-prescribed');
  if (d.prescribed) {
    pre.innerHTML = '<div class="method-distribution" id="dash-prescribed-bars"></div>' +
      '<p class="sub" style="margin:10px 0 0">' + eyNum(d.prescribed.chosen) + ' of ' + eyNum(d.prescribed.records) + ' eye record(s) say what the client is prescribed to; ' + eyNum(Math.max(0, d.prescribed.records - d.prescribed.chosen)) + ' do not say yet.</p>';
    dashBars('dash-prescribed-bars', d.prescribed.items, d.prescribed.records, 'Nothing was recorded as prescribed this month.', ['#7C3AED', '#A78BFA', '#C4B5FD']);
  } else pre.innerHTML = '<div class="fu-none">Eye records are not installed on this database.</div>';

  document.getElementById('dash-context').innerHTML = rec
    ? '<div class="summary-pill"><span>Campaign visits</span><b>' + eyNum(rec.campaign) + '</b></div>' +
      '<div class="summary-pill"><span>Regular consultations</span><b>' + eyNum(rec.regular) + '</b></div>' +
      '<div class="summary-pill"><span>Records completed</span><b>' + eyNum(rec.completed) + '</b></div>' +
      '<div class="summary-pill"><span>Started, not completed</span><b>' + eyNum(rec.inProgress) + '</b></div>'
    : '<div class="fu-none">Eye records are not installed on this database.</div>';

  var ap = d.appointments;
  document.getElementById('dash-appts').innerHTML = ap
    ? '<div class="summary-pill"><span>Still to come</span><b>' + eyNum(ap.scheduled) + '</b></div>' +
      '<div class="summary-pill"><span>Attended</span><b>' + eyNum(ap.attended) + '</b></div>' +
      '<div class="summary-pill"><span>Missed</span><b>' + eyNum(ap.missed) + '</b></div>' +
      '<div class="summary-pill"><span>Cancelled</span><b>' + eyNum(ap.cancelled) + '</b></div>'
    : '<div class="fu-none">The appointment book is not installed on this database (migration 003).</div>';

  var pr = document.getElementById('dash-priorities');
  pr.innerHTML = d.priorities.length ? d.priorities.map(function (p) {
    return '<div class="priority-item linked" data-goto="' + eyEsc(p.goto) + '" role="button" tabindex="0"><b>' + eyNum(p.count) + '</b><span>' + eyEsc(p.label) + '</span><span class="go icon" data-icon="chevron-right"></span></div>';
  }).join('') : '<div class="fu-none">Nothing to show: the Eye-care tables are not installed.</div>';
  eyHydrateIcons(pr);

  eyLineChart(document.getElementById('trend-new-svg'), d.trendNew, { color: '#2C7BE5', labels: d.monthLabels });
  eyLineChart(document.getElementById('trend-visits-svg'), d.trendVisits, { color: '#7C3AED', labels: d.monthLabels });
}

async function renderDashboard() {
  if (!DASH.month) DASH.month = eyToday().slice(0, 7);
  var inp = document.getElementById('dash-month'); if (inp && inp.value !== DASH.month) inp.value = DASH.month;
  DASH.loading = true;
  var month = DASH.month;
  try {
    var d = await EYE_API.dashboard(month);
    if (month !== DASH.month) return;
    DASH.data = d; dashPaint(d);
  } catch (e) { DASH.data = null; dashBlank(e); }
  DASH.loading = false;
}

function dashGoto(key) {
  var parts = String(key).split(':');
  if (parts[0] === 'list') { if (window.EYL) { EYL.filter = parts[1] || 'all'; EYL.page = 1; } showEyePage('EyeList'); }
  else if (parts[0] === 'appointments') showEyePage('Appointments');
  else if (parts[0] === 'register') showEyePage('Register');
  else showEyePage('Worklist');
}

document.addEventListener('DOMContentLoaded', function () {
  var inp = document.getElementById('dash-month'); if (!inp) return;
  inp.value = DASH.month = eyToday().slice(0, 7);
  inp.addEventListener('change', function () { if (/^\d{4}-\d{2}$/.test(inp.value)) { DASH.month = inp.value; renderDashboard(); } });
  document.getElementById('dash-refresh').addEventListener('click', function () { renderDashboard(); });
  var pr = document.getElementById('dash-priorities');
  pr.addEventListener('click', function (e) { var p = e.target.closest('[data-goto]'); if (p) dashGoto(p.dataset.goto); });
  pr.addEventListener('keydown', function (e) { if (e.key !== 'Enter' && e.key !== ' ') return; var p = e.target.closest('[data-goto]'); if (p) { e.preventDefault(); dashGoto(p.dataset.goto); } });
});
