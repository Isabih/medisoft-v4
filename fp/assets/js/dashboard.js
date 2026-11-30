/* =============================================================================
   dashboard.js - FP dashboard KPI cards, method-mix bars, monthly trend SVG
   -----------------------------------------------------------------------------
   Static mode renders the demo FP_DASHBOARD dataset. In php mode everything
   comes live from api/dashboard.php (+ the worklist KPI endpoints for the
   postpartum card), for the real current month.
   ============================================================================= */

var FP_METHOD_COLORS = {
  pill: '#0E9F8B', inject: '#7C3AED', implant: '#F59E0B', iud: '#2563EB',
  condom: '#EF4444', natural: '#10B981', perm: '#64748B'
};

function dashPhpMode() { return window.FP_API && FP_API.mode === 'php'; }

function renderDashboard() {
  if (dashPhpMode()) {
    var month = new Date().toISOString().slice(0, 7);
    FP_API.getDashboard(month).then(function (d) {
      setText('kpi-new',    d.newThisMonth);
      setText('kpi-remove', d.removalsThisMonth);
      setText('kpi-visits', d.monthlyVisits);
      renderMethodMixRows(d.methodMix.map(function (m) {
        return { method: m.label, count: m.count, color: FP_METHOD_COLORS[m.key] || '#94A3B8' };
      }));
      renderTrendSvgs(d.trendNew, d.trendVisits, d.monthLabels);
      renderDashboardLiveExtras(d);
    }).catch(function (err) {
      /* Reporting integrity.
         index.html ships the demo dashboard as static markup - "1,211 active
         clients", "87 new this month", "57 clients have a Depo re-injection
         due within 7 days". Those numbers are in the HTML before any fetch
         runs. Swallowing the error here (as this used to) left them on screen
         with nothing to say they were stale sample figures, so a failed
         request rendered a confident, entirely fictional facility report.
         Blank every live figure and say what went wrong instead. */
      blankDashboardFigures(err);
    });
    renderDashboardPostpartumLive(month);
    return;
  }

  var d = FP_DASHBOARD;
  setText('kpi-new',    d.newThisMonth);
  setText('kpi-remove', d.removalsThisMonth);
  setText('kpi-visits', d.monthlyVisits);
  renderMethodMixRows(d.modernMix);
  renderTrendSvgs(d.outcomesByMonth, d.visitsByMonth, FP_MONTH_LABELS);
  renderDashboardPostpartum();
}

/* ---- Postpartum contraception card ---------------------------------------- */

/* Static demo: fixed demo month, sync datasets */
function renderDashboardPostpartum() {
  if (typeof fpMonthlyKpis !== 'function') return;
  const month = '2026-05'; /* demo reporting month */
  const k = fpMonthlyKpis(month).postpartum;
  const gap = (typeof fpDeliveriesInMonth === 'function')
    ? fpDeliveriesInMonth(month).filter(m => m.fpStatus === 'none').length
    : 0;
  applyDashboardPostpartum(k, gap);
}

/* php mode: real current month via the worklist KPI + postpartum endpoints */
function renderDashboardPostpartumLive(month) {
  const mLabel = new Date(month + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
  setText('pp-dash-month', mLabel);
  setText('dash-updated', 'Data last updated: ' + new Date().toLocaleString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
  Promise.all([FP_API.getKpis(month), FP_API.getDeliveries(month)]).then(function (r) {
    applyDashboardPostpartum(r[0].postpartum, (r[1] || []).length);
  }).catch(function () {
    /* Same rule as the KPI cards: show nothing rather than the demo figures. */
    ['pp-dash-num', 'pp-dash-denom', 'pp-dash-pct', 'pp-dash-gap'].forEach(function (id) { setText(id, '–'); });
    const fill = document.getElementById('pp-dash-fill');
    if (fill) { fill.style.width = '0%'; fill.classList.remove('below-target'); }
    setText('pp-dash-note', 'Postpartum data unavailable - reload once the connection is back.');
  });
}

function applyDashboardPostpartum(k, gap) {
  setText('pp-dash-num', k.numerator);
  setText('pp-dash-denom', k.denominator);
  setText('pp-dash-pct', k.hasData ? k.percent + '%' : '-');
  setText('pp-dash-gap', gap);

  const fill = document.getElementById('pp-dash-fill');
  if (fill) {
    fill.style.width = (k.hasData ? Math.min(100, k.percent) : 0) + '%';
    fill.classList.toggle('below-target', k.hasData && k.percent < 70);
  }
  const pct = document.getElementById('pp-dash-pct');
  if (pct) pct.classList.toggle('below-target', k.hasData && k.percent < 70);

  const note = document.getElementById('pp-dash-note');
  if (note) {
    if (!k.hasData) note.textContent = 'No deliveries recorded for this month - data will come from the Maternity module once linked.';
    else if (k.percent >= 70) note.textContent = 'On target - keep counseling every postpartum mother before discharge.';
    else note.textContent = (70 - k.percent) + ' percentage points below the 70% target.';
  }
}

function setText(id, val) {
  const n = document.getElementById(id);
  if (n) n.textContent = val;
}

/* ---- live mode: wipe every demo figure when the data does not arrive ------ */
function blankDashboardFigures(err) {
  ['kpi-active', 'kpi-new', 'kpi-remove', 'kpi-visits'].forEach(id => setText(id, '–'));
  ['kpi-active-note', 'kpi-new-note', 'kpi-remove-note', 'kpi-visits-note']
    .forEach(id => setText(id, 'not available'));

  const msg = (err && err.message) ? err.message : 'the dashboard data could not be loaded';
  const banner = '<div class="fu-none" style="color:var(--danger);">Live data unavailable: ' +
    ((typeof fpEsc === 'function') ? fpEsc(msg) : msg) +
    '<br><span style="color:var(--muted);">Figures are hidden rather than showing sample data. Reload once the connection is back.</span></div>';

  ['dash-priorities', 'dash-counseling'].forEach(id => {
    const n = document.getElementById(id);
    if (n) n.innerHTML = banner;
  });
  const sb = document.getElementById('dash-stock-body');
  if (sb) sb.innerHTML = '<tr><td colspan="3" style="text-align:center;color:var(--muted);">Not available</td></tr>';

  const mix = document.getElementById('method-mix');
  if (mix) mix.innerHTML = banner;
  ['trend-new-svg', 'trend-visits-svg'].forEach(id => {
    const s = document.getElementById(id);
    if (s) s.innerHTML = '';
  });
}

/* ---- method mix bars (rows: [{method, count, color}]) ---------------------- */
function renderMethodMixRows(rows) {
  const wrap = document.getElementById('method-mix');
  if (!wrap) return;
  wrap.innerHTML = '';
  const total = rows.reduce((a, b) => a + b.count, 0);
  if (!total) {
    wrap.innerHTML = '<div class="fu-none">No active clients with a method yet - the mix appears as consultations are completed.</div>';
    return;
  }
  rows.forEach(m => {
    const pct = Math.round((m.count / total) * 100);
    const row = el('div', { class: 'method-bar-row' });
    row.innerHTML = `
      <div class="label">
        <span class="swatch" style="background:${m.color}"></span>${m.method}
      </div>
      <div class="method-bar-track">
        <div class="method-bar-fill" style="width:${pct}%;background:${m.color};">${pct}%</div>
      </div>
      <div class="count">${m.count}</div>`;
    wrap.appendChild(row);
  });
}

/* ---- 6-month trend SVGs ---------------------------------------------------- */
function renderTrendSvgs(newSeries, visitSeries, labels) {
  const newSvg    = document.getElementById('trend-new-svg');
  const visitsSvg = document.getElementById('trend-visits-svg');
  if (newSvg)    svgLine(newSvg,    newSeries,   { color: '#0E9F8B', labels: labels });
  if (visitsSvg) svgLine(visitsSvg, visitSeries, { color: '#7C3AED', labels: labels });
}

window.renderDashboard = renderDashboard;

/* ---- php mode: replace the demo-only cards with live numbers ------------- */
function renderDashboardLiveExtras(d) {
  const esc = (typeof fpEsc === 'function') ? fpEsc : String;
  setText('kpi-active', Number(d.activeClients || 0).toLocaleString());
  setText('kpi-active-note', (d.newThisMonth || 0) + ' enrolled this month');
  setText('kpi-new-note', 'this month');
  setText('kpi-remove-note', 'removal consultations this month');
  setText('kpi-visits-note', 'avg ' + (Math.round(((d.monthlyVisits || 0) / (d.workDays || 1)) * 10) / 10) + '/working day');

  const pr = document.getElementById('dash-priorities');
  if (pr && Array.isArray(d.priorities)) {
    pr.innerHTML = d.priorities.map(p =>
      '<div class="priority-item linked" data-goto="' + esc(p.goto) + '"><b>' + Number(p.count || 0).toLocaleString() + '</b>' +
      '<span>' + esc(p.label) + '</span><span class="go icon" data-icon="chevron-right"></span></div>').join('');
    if (typeof hydrateIcons === 'function') hydrateIcons(pr);
  }
  const cs = document.getElementById('dash-counseling');
  if (cs && d.counseling) {
    const c = d.counseling;
    cs.innerHTML =
      '<div class="summary-pill"><span>Couples counseled</span><b>' + (c.couples || 0) + '</b></div>' +
      '<div class="summary-pill"><span>Adolescent FP visits</span><b>' + (c.adolescent || 0) + '</b></div>' +
      '<div class="summary-pill"><span>Post-partum FP</span><b>' + (c.postpartum || 0) + '</b></div>' +
      '<div class="summary-pill"><span>Counseling-only visits</span><b>' + (c.counselingOnly || 0) + '</b></div>';
  }
  /* Commodities.
     d.stockLive is false until FP has recorded an actual dispense. Until then
     the quantities are the opening values from the schema seed and nothing
     decrements them, so a "Stockout" badge would be an invented clinical
     signal - the API sends status: null and we render no badge and say why.
     See the comment block in api/dashboard.php. */
  const sb = document.getElementById('dash-stock-body');
  if (sb && Array.isArray(d.stock)) {
    const live = d.stockLive !== false;
    setText('dash-stock-col', live ? 'Status' : 'Not tracked');
    sb.innerHTML = d.stock.length ? d.stock.map(i => {
      const cls = i.status === 'Stockout' ? 'red' : (i.status === 'Low' ? 'amber' : 'green');
      const statusCell = (live && i.status)
        ? '<td class="right ' + cls + '">' + esc(i.status) + '</td>'
        : '<td class="right" style="color:var(--muted);">&mdash;</td>';
      return (live
          ? '<tr class="linked-row" data-goto="worklist:stock" title="Open stock worklist">'
          : '<tr>') +
        '<td>' + esc(i.name) + '</td>' +
        '<td class="right"' + (live ? '' : ' style="color:var(--muted);"') + '>' + Number(i.qty).toLocaleString() + '</td>' +
        statusCell + '</tr>';
    }).join('') : '<tr><td colspan="3" style="text-align:center;color:var(--muted)">No stock items</td></tr>';

    if (!live) {
      sb.insertAdjacentHTML('beforeend',
        '<tr><td colspan="3" style="color:var(--muted);font-size:14px;line-height:1.5;padding-top:10px;">' +
        'Stock tracking is not in use yet: these are the initial set-up quantities and nothing has been ' +
        'dispensed or counted against them, so no shortage alerts are shown.</td></tr>');
    }
  }
}
