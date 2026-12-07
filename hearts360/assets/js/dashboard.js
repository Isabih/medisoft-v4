/* =============================================================================
   dashboard.js — Dashboard page (LIVE data)
   -----------------------------------------------------------------------------
   Replaces the previously hard-coded NCD dashboard with live figures from:
     • api/dashboard.php          → HTN / Diabetes / Overdue aggregates + trend
     • api/medication-stock.php   → drug stock balances (same ledger as Stock page)

   renderDashboardCharts() is the entry point navigation.js calls when the
   Dashboard page is shown. It fetches once, paints all three sub-views, and is
   a no-op on later shows (reload the page for fresh numbers). Every DOM lookup
   is null-guarded so a partial/empty backend never blanks the page.

   Cohort definitions are computed server-side (see api/dashboard.php) and mirror
   the rest of the app (worklist-summary / patient-overview).
   ----------------------------------------------------------------------------- */
(function () {
  'use strict';

  var loaded = false, loading = false;
  var overdueAll = [];          // full overdue list for client-side chip filters
  var overdueFilter = 'all';

  /* ----------------------------------------------------------- helpers --- */
  function $(id) { return document.getElementById(id); }
  function setText(id, v) { var el = $(id); if (el) el.textContent = v; }
  function setHtml(id, html) { var el = $(id); if (el) el.innerHTML = html; }
  function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function ymLabel(ym) { // '2026-07' -> 'Jul-2026'
    var p = String(ym || '').split('-');
    if (p.length < 2) return ym || '';
    var m = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][+p[1]] || p[1];
    return m + '-' + p[0];
  }
  function deltaNote(delta, suffix) {
    if (delta == null) return '—';
    if (delta > 0) return '▲ ' + delta + (suffix || '');
    if (delta < 0) return '▼ ' + Math.abs(delta) + (suffix || '');
    return '▬ ' + delta + (suffix || '');
  }

  /* ---------------------------------------------------- entry point --- */
  async function renderDashboardCharts(force) {
    /* The HTN / Diabetes / Overdue sub-views this file painted were replaced by the
       facility dashboard (facility-dashboard.js, disease tabs). When their markup is gone
       there is nothing to paint, so skip the two heavy requests (dashboard.php scans the
       whole register) - the modal/keyboard glue below is all this file still provides. */
    if (!document.getElementById('kpi-htn-enrolled')) return;
    if (loading) return;
    if (loaded && !force) return;
    loading = true;
    try {
      var agg = (typeof fetchDashboard === 'function') ? await fetchDashboard(12) : null;
      var stock = [];
      if (typeof getBackend === 'function') {
        stock = await getBackend('medication-stock.php', []);
        if (!Array.isArray(stock)) stock = [];
      }
      if (agg) {
        var updated = agg.updated_at || '';
        document.querySelectorAll('#page-dashboard .ncd-updated').forEach(function (el) {
          el.textContent = 'Data last updated: ' + updated;
        });
        renderHtn(agg.htn || {}, agg.trend || {}, stock);
        renderDm(agg.dm || {}, stock);
        renderOverdue(agg.overdue || {});
        loaded = true;
      }
    } catch (e) {
      if (window.console && console.warn) console.warn('Dashboard load failed:', e);
    }
    loading = false;
  }

  /* ------------------------------------------------------------- HTN --- */
  function renderHtn(h, trend, stock) {
    var k = h.kpis || {}, c = h.cascade || {}, o = h.outcomes || {},
        uc = h.under_care || {}, l12 = h.ltfu12 || {};

    setText('kpi-htn-enrolled', fmt(k.enrolled));
    setText('kpi-htn-enrolled-note', '▲ ' + fmt(k.enrolled_new) + ' active clients enrolled this month');
    setText('kpi-htn-dm', fmt(k.enrolled_dm));
    setText('kpi-htn-control', (k.control_pct || 0) + '%');
    setText('kpi-htn-control-note', k.control_delta == null
      ? 'BP <140/90 at latest visit'
      : deltaNote(k.control_delta, '% vs last month among active clients'));
    setText('kpi-htn-missed', fmt(k.missed));
    setText('kpi-htn-missed-note', (k.missed_pct || 0) + '% of active clients');
    setText('kpi-htn-ltfu', fmt(k.ltfu));
    setText('kpi-htn-ltfu-note', (k.ltfu_pct || 0) + '% of active clients');
    setText('kpi-htn-visits', fmt(k.visits_month));
    setText('kpi-htn-visits-note', '▲ ' + fmt(k.enrolled_new) + ' active clients registered this month');

    // Hero "patients protected" headline + cascade.
    setText('htn-protected-count', fmt(h.protected) + ' patients');
    setText('casc-registered', fmt(c.registered));
    setText('casc-uc', fmt(c.under_care));
    setText('casc-uc-pct', (c.under_care_pct || 0) + '%');
    setText('casc-ctrl', fmt(c.controlled));
    setText('casc-ctrl-pct', (c.controlled_pct || 0) + '%');
    setBar('casc-bar-registered', 100);
    setBar('casc-bar-uc', c.under_care_pct || 0);
    setBar('casc-bar-ctrl', c.controlled_pct || 0);

    // Outcomes block.
    setText('htn-outcomes-sub', 'Outcomes for ' + fmt(c.registered) + ' registered HTN patients');
    setText('out-ctrl-pct', (o.controlled_pct || 0) + '%');
    setText('out-ctrl-meta', fmt(o.controlled) + ' patients with BP <140/90');
    setText('out-unctrl-pct', (o.uncontrolled_pct || 0) + '%');
    setText('out-unctrl-meta', fmt(o.uncontrolled) + ' patients with BP ≥140/90');
    setText('out-novisit-pct', (o.no_visit_pct || 0) + '%');
    setText('out-novisit-meta', fmt(o.no_visit) + ' patients with no visit');

    // Secondary panels.
    setText('uc-count', fmt(uc.count));
    setText('uc-new-line', fmt(uc.new_month) + ' patients registered in ' + (uc.month || ''));
    setText('uc-registered', fmt(uc.registered));
    setText('ltfu12-pct', (l12.pct || 0) + '%');
    setText('ltfu12-line', fmt(l12.count) + ' patients with no visit in past 12 months');
    setText('ltfu12-registered', fmt(l12.registered));
    setText('htn-overdue-count', fmt(h.overdue));

    // Comorbidity, age/sex, sectors tables.
    renderComorbidity(h.comorbidity || {});
    renderAgeSex(h.age_sex || []);
    renderSectors(h.sectors || []);

    // Drug stock (HTN protocol meds).
    setHtml('htn-drug-stock-body', stockRows(filterStock(stock, 'htn')));

    // Hero trend chart from the monthly controlled-encounter series.
    var series = (trend.control_rate || []).map(function (r) { return { ym: r.ym, v: +r.controlled || 0 }; });
    drawAreaTrend($('htn-protected-chart'), series);
    var months = $('htn-protected-months');
    if (months) {
      months.innerHTML = series.length
        ? series.map(function (s) { return '<span>' + esc(ymLabel(s.ym)) + '</span>'; }).join('')
        : months.innerHTML;
    }
  }

  function setBar(id, pctVal) {
    var el = $(id); if (!el) return;
    var max = 260; // px height that represents 100%
    var px = Math.max(2, Math.round(max * Math.min(100, Math.max(0, pctVal)) / 100));
    el.style.height = px + 'px';
  }

  function renderComorbidity(co) {
    var hOnly = co.htn_only || {}, dOnly = co.dm_only || {}, both = co.both || {};
    setHtml('comorbidity-body',
      row3('Hypertension only', hOnly.under_care, hOnly.registered) +
      row3('Diabetes only', dOnly.under_care, dOnly.registered) +
      row3('Hypertension + Diabetes', both.under_care, both.registered));
  }
  function row3(label, a, b) {
    return '<tr><td>' + esc(label) + '</td><td class="right">' + fmt(a) + '</td><td class="right">' + fmt(b) + '</td></tr>';
  }

  function renderAgeSex(rows) {
    if (!rows.length) return;
    setHtml('agesex-body', rows.map(function (r) {
      return '<tr><td>' + esc(r.group) + '</td><td class="right">' + fmt(r.female) +
        '</td><td class="right">' + fmt(r.male) + '</td><td class="right">' + fmt(r.total) + '</td></tr>';
    }).join(''));
  }

  function renderSectors(rows) {
    if (!rows.length) { setHtml('sectors-body', '<tr><td colspan="8" class="muted"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('users', {size: 28}) : '') + '<div>No sector data</div></div></td></tr>'); return; }
    setHtml('sectors-body', rows.map(function (s) {
      return '<tr><td><b>' + esc(s.sector) + '</b></td>' +
        '<td class="right purple">' + fmt(s.under_care) + '</td>' +
        '<td class="right">' + fmt(s.controlled) + '</td><td class="right green">' + (s.controlled_pct || 0) + '%</td>' +
        '<td class="right">' + fmt(s.uncontrolled) + '</td><td class="right amber">' + (s.uncontrolled_pct || 0) + '%</td>' +
        '<td class="right">' + fmt(s.no_visit) + '</td><td class="right orange">' + (s.no_visit_pct || 0) + '%</td></tr>';
    }).join(''));
  }

  /* -------------------------------------------------------- Diabetes --- */
  function renderDm(d, stock) {
    var k = d.kpis || {}, s = d.summary || {};
    setText('kpi-dm-enrolled', fmt(k.enrolled));
    setText('kpi-dm-enrolled-note', '▲ ' + fmt(k.enrolled_new) + ' active clients enrolled this month');
    setText('kpi-dm-uc', fmt(k.under_care));
    setText('kpi-dm-uc-note', '▲ ' + (k.under_care_pct || 0) + '% under active follow-up');
    setText('kpi-dm-control', (k.control_pct || 0) + '%');
    setText('kpi-dm-missed', fmt(k.missed));
    setText('kpi-dm-missed-note', (k.missed_pct || 0) + '% of active clients');
    setText('kpi-dm-ltfu', fmt(k.ltfu));
    setText('kpi-dm-ltfu-note', (k.ltfu_pct || 0) + '% of active clients');

    setText('dm-oral', fmt(s.on_oral));
    setText('dm-insulin', fmt(s.on_insulin));
    setText('dm-both', fmt(s.both_htn_dm));
    setText('dm-visits', fmt(s.visits_month));

    setHtml('dm-drug-stock-body', stockRows(filterStock(stock, 'dm')));

    var cp = d.care_priorities || [];
    if (cp.length) {
      setHtml('dm-care-priorities', cp.map(function (p) {
        return '<div class="priority-item"><b>' + fmt(p.count) + ' patients</b><span>' + esc(p.text) + '</span></div>';
      }).join(''));
    }
  }

  /* --------------------------------------------------------- Overdue --- */
  function renderOverdue(ov) {
    var s = ov.summary || {};
    setText('ov-total', fmt(s.total));
    setText('ov-over30', fmt(s.over_30d));
    setText('ov-nophone', fmt(s.no_phone));
    setText('ov-review', fmt(s.followup_review));
    overdueAll = ov.rows || [];
    paintOverdueRows();
    bindOverdueFilters();
    bindOverdueChart();
  }

  function overdueMatches(r) {
    switch (overdueFilter) {
      case 'htn': return /HTN/i.test(r.program);
      case 'dm': return /DM|Diabetes/i.test(r.program);
      case 'high': return r.status_key === 'danger';
      case 'callback': return r.status_key === 'warn' || r.phone === '—' || !r.phone;
      default: return true;
    }
  }

  function paintOverdueRows() {
    var rows = overdueAll.filter(overdueMatches);
    if (!rows.length) { setHtml('overdue-body', '<tr><td colspan="9" class="muted"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('users', {size: 28}) : '') + '<div>No overdue patients</div></div></td></tr>'); return; }
    setHtml('overdue-body', rows.map(function (r) {
      return '<tr data-code="' + esc(r.patient_code) + '" data-name="' + esc(r.full_name) +
        '" data-phone="' + esc(r.phone) + '" data-prog="' + esc(r.program) + '">' +
        '<td>' + esc(r.patient_code) + '</td><td>' + esc(r.full_name) + '</td><td>' + esc(r.program) +
        '</td><td>' + esc(r.sector) + '</td><td>' + esc(r.phone) + '</td><td>' + esc(r.last_visit) +
        '</td><td class="right">' + fmt(r.days_overdue) + '</td>' +
        '<td><span class="row-badge ' + esc(r.status_key) + '">' + esc(r.status_label) + '</span></td>' +
        '<td><button class="mini-action" type="button">Open chart</button></td></tr>';
    }).join(''));
  }

  // Delegated: "Open chart" opens the live care modal for that patient (by code).
  function bindOverdueChart() {
    var body = $('overdue-body');
    if (!body || body.dataset.chartBound === '1') return;
    body.dataset.chartBound = '1';
    body.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('.mini-action') : null;
      if (!btn) return;
      var tr = btn.closest('tr'); if (!tr) return;
      openOverdueChart({ code: tr.dataset.code, name: tr.dataset.name, phone: tr.dataset.phone, prog: tr.dataset.prog });
    });
  }
  function openOverdueChart(d) {
    if (typeof window.openCareModal !== 'function') return;
    var name = d.name || 'Patient', code = d.code || '', phone = d.phone || '', prog = d.prog || '';
    var init = (name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0] || ''; }).join('') || '?').toUpperCase();
    // Synthetic row in the layout openCareModal reads, carrying the backend code
    // so it loads the live patient overview (fetchPatientOverview by code).
    var row = document.createElement('tr');
    row.dataset.patientCode = code;
    row.innerHTML = '<td><span class="ava">' + esc(init) + '</span></td>' +
      '<td><span class="name">' + esc(name) + '</span> <span class="id">' + esc(code) + '</span></td>' +
      '<td>' + esc(phone) + '</td><td>' + esc(prog) + '</td><td></td><td></td><td></td>';
    window.openCareModal(row, 'c-overview');
  }

  function bindOverdueFilters() {
    var bar = $('overdue-filters');
    if (!bar || bar.dataset.bound === '1') return;
    bar.dataset.bound = '1';
    bar.addEventListener('click', function (e) {
      var chip = e.target.closest ? e.target.closest('.toolbar-chip') : null;
      if (!chip) return;
      overdueFilter = chip.getAttribute('data-ov-filter') || 'all';
      bar.querySelectorAll('.toolbar-chip').forEach(function (b) { b.classList.toggle('active', b === chip); });
      paintOverdueRows();
    });
  }

  /* ----------------------------------------------------- drug stock --- */
  function filterStock(stock, group) {
    return (stock || []).filter(function (it) { return drugClass(it) === group; });
  }
  function drugClass(it) {
    var s = ((it.code || '') + ' ' + (it.medication_name || it.name || '')).toLowerCase();
    if (/insulin|metformin|glib|gliclazide|glimepirid|sitaglipt/.test(s)) return 'dm';
    if (/amlodip|losartan|lisinopril|hydrochloro|hctz|nifedip|atenolol|captopril|enalapril|telmisartan|bisoprolol|thiazide|aspirin|atorva|statin|valsartan/.test(s)) return 'htn';
    return 'other';
  }
  function stockRows(items) {
    if (!items.length) return '<tr><td colspan="3" class="muted"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('stock', {size: 28}) : '') + '<div>No stock records</div></div></td></tr>';
    var STAT = { healthy: ['Healthy', ''], low: ['Low', 'amber'], critical: ['Critical', 'orange'], unknown: ['—', ''] };
    return items.map(function (it) {
      var meta = STAT[it.status] || ['—', ''];
      return '<tr><td>' + esc(it.medication_name || it.name) + '</td>' +
        '<td class="' + meta[1] + '">' + esc(meta[0]) + '</td>' +
        '<td class="right">' + fmt(it.on_hand) + '</td></tr>';
    }).join('');
  }

  /* ------------------------------------------------- SVG area trend --- */
  function drawAreaTrend(svg, series) {
    if (!svg) return;
    var ns = 'http://www.w3.org/2000/svg';
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var x0 = 50, x1 = 866, yTop = 18, yBase = 285;
    var n = series.length;
    var max = 0;
    series.forEach(function (s) { if (s.v > max) max = s.v; });
    if (max <= 0) max = 1;
    // Round the axis up to a "nice" top so labels are clean.
    var mag = Math.pow(10, Math.floor(Math.log10(max)));
    var niceTop = Math.ceil(max / mag) * mag;
    if (niceTop < 4) niceTop = 4;

    function gridLine(y) {
      var ln = document.createElementNS(ns, 'line');
      ln.setAttribute('x1', x0); ln.setAttribute('x2', x1);
      ln.setAttribute('y1', y); ln.setAttribute('y2', y);
      ln.setAttribute('stroke', '#E5E7EB'); ln.setAttribute('stroke-width', '1');
      svg.appendChild(ln);
    }
    function yLabel(y, val) {
      var t = document.createElementNS(ns, 'text');
      t.setAttribute('x', '0'); t.setAttribute('y', y + 4);
      t.setAttribute('fill', '#6B7280'); t.setAttribute('font-size', '12');
      t.textContent = fmt(val);
      svg.appendChild(t);
    }
    for (var g = 0; g <= 4; g++) {
      var y = yTop + (yBase - yTop) * g / 4;
      var val = Math.round(niceTop * (4 - g) / 4);
      gridLine(y); yLabel(y, val);
    }
    if (!n) return;

    function px(i) { return n === 1 ? (x0 + x1) / 2 : x0 + (x1 - x0) * i / (n - 1); }
    function py(v) { return yBase - (v / niceTop) * (yBase - yTop); }

    var pts = series.map(function (s, i) { return px(i).toFixed(1) + ',' + py(s.v).toFixed(1); });

    // Filled area under the line.
    var area = document.createElementNS(ns, 'path');
    area.setAttribute('d', 'M' + pts.join(' L') + ' L' + px(n - 1).toFixed(1) + ',' + yBase + ' L' + px(0).toFixed(1) + ',' + yBase + ' Z');
    area.setAttribute('fill', 'rgba(55,178,50,0.12)');
    svg.appendChild(area);

    // Trend line.
    var line = document.createElementNS(ns, 'polyline');
    line.setAttribute('fill', 'none');
    line.setAttribute('points', pts.join(' '));
    line.setAttribute('stroke', '#37B232'); line.setAttribute('stroke-width', '3');
    svg.appendChild(line);

    // Dots.
    series.forEach(function (s, i) {
      var c = document.createElementNS(ns, 'circle');
      c.setAttribute('cx', px(i)); c.setAttribute('cy', py(s.v)); c.setAttribute('r', '4');
      c.setAttribute('fill', '#fff'); c.setAttribute('stroke', '#37B232'); c.setAttribute('stroke-width', '3');
      var t = document.createElementNS(ns, 'title'); t.textContent = ymLabel(s.ym) + ': ' + fmt(s.v) + ' controlled';
      c.appendChild(t);
      svg.appendChild(c);
    });
  }

  /* ---------------------------------------------- modal/keyboard glue --- */
  document.getElementById('patientModal')?.addEventListener('click', function (e) {
    if (e.target.id === 'patientModal' && typeof closePatientModal === 'function') closePatientModal();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (typeof closePatientModal === 'function') closePatientModal();
      if (typeof closeCareModal === 'function') closeCareModal();
      var sd = document.getElementById('statusDropdown'); if (sd) sd.classList.remove('open');
    }
  });

  /* ------------------------------------------- Dashboard top-tab switch --- */
  function activateDashView(viewKey) {
    document.querySelectorAll('.ncd-top-tab[data-dash-view]').forEach(function (btn) {
      btn.classList.toggle('active', btn.dataset.dashView === viewKey);
    });
    document.querySelectorAll('#page-dashboard .dash-subview').forEach(function (panel) {
      panel.classList.toggle('active', panel.id === 'dash-view-' + viewKey);
    });
  }
  function bindDashboardTabs() {
    var tabs = document.querySelectorAll('.ncd-top-tab[data-dash-view]');
    if (!tabs.length) return;
    tabs.forEach(function (tab) {
      if (tab.dataset.dashBound === '1') return;
      tab.dataset.dashBound = '1';
      tab.addEventListener('click', function (event) {
        event.preventDefault();
        activateDashView(tab.dataset.dashView);
      });
    });
  }

  // Expose entry point for navigation.js + make available globally.
  window.renderDashboardCharts = renderDashboardCharts;
  window.activateDashView = activateDashView;

  bindDashboardTabs();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindDashboardTabs);
  }
})();
