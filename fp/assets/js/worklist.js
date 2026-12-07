/* =============================================================================
   worklist.js -- FP Worklist page
   -----------------------------------------------------------------------------
   Sections:
     1. Calendar-month selector
     2. Monthly KPI cards (Postpartum uptake + Missed appt rate)
     3. Four actionable worklist tabs:
        a. Postpartum mothers not using FP
        b. Upcoming FP appointments (next 14 days)
        c. Missed FP appointments (this month)
        d. Contraceptive stock & stockouts
     4. Filters: search, age range, FP method (per tab as relevant)
   ============================================================================= */

var WL_STATE = {
  month:  '2026-05',
  tab:    'postpartum',   /* monitoring tabs only - Today's queue is always visible */
  search: '',
  age:    'all',     /* 'all' | '<25' | '25-34' | '35-44' | '45+' */
  method: 'all'
};

/* ---- php mode: live cache for the monitoring tabs + KPIs -------------------
   Filled by refreshWorklistData(); the render functions below read through
   the wl*() helpers so static mode keeps using the demo arrays unchanged. */
var WL_LIVE = null;

function wlPhpMode() { return window.FP_API && FP_API.mode === 'php'; }

function refreshWorklistData() {
  if (!wlPhpMode()) return;
  var month = WL_STATE.month;
  Promise.all([
    FP_API.getKpis(month),
    FP_API.getDeliveries(month),   /* postpartum view: fp_status = 'none' rows */
    FP_API.getUpcoming(),
    FP_API.getMissed(month),
    FP_API.getStock()
  ]).then(function (r) {
    if (WL_STATE.month !== month) return;   /* the month moved on mid-flight */
    WL_LIVE = {
      kpis: r[0] || null,
      postpartum: r[1] || [],
      upcoming: r[2] || [],
      missed: r[3] || [],
      stock: r[4] || []
    };
    renderWorklistKpis();
    renderActiveWorklistTab();
  }).catch(function () {
    /* backend unreachable: leave whatever is on screen */
  });
}

function wlUpcoming() {
  if (wlPhpMode()) return (WL_LIVE && WL_LIVE.upcoming) || [];
  return fpUpcomingAppointments();
}
function wlStock() {
  if (wlPhpMode()) return (WL_LIVE && WL_LIVE.stock) || [];
  return FP_STOCK;
}

function renderWorklist() {
  if (typeof FP_CLIENTS === 'undefined') return;
  if (wlPhpMode() && !WL_STATE.liveMonthSet) {
    /* Live mode reports on the real calendar, not the demo month */
    WL_STATE.month = new Date().toISOString().slice(0, 7);
    WL_STATE.liveMonthSet = true;
    var mIn = document.getElementById('wl-month');
    if (mIn) mIn.value = WL_STATE.month;
  }
  wireWorklistControls();
  renderMonthLabels();
  renderWorklistKpis();
  populateWorklistMethodFilter();
  switchWorklistTab(WL_STATE.tab);
  refreshWorklistData();
}

function wireWorklistControls() {
  var month = document.getElementById('wl-month');
  if (month && !month.dataset.bound) {
    month.value = WL_STATE.month;
    month.addEventListener('change', function(e){
      WL_STATE.month = e.target.value || (wlPhpMode() ? new Date().toISOString().slice(0, 7) : '2026-05');
      renderMonthLabels();
      renderWorklistKpis();
      renderActiveWorklistTab();
      refreshWorklistData();
    });
    month.dataset.bound = '1';
  }
  document.querySelectorAll('#wl-tabs .section-tab').forEach(function(t){
    if (t.dataset.bound) return;
    t.addEventListener('click', function(){ switchWorklistTab(t.dataset.tab); });
    t.dataset.bound = '1';
  });
  bindOnceWL('wl-search', 'input',  function(e){ WL_STATE.search = e.target.value; renderActiveWorklistTab(); });
  bindOnceWL('wl-age',    'change', function(e){ WL_STATE.age = e.target.value; renderActiveWorklistTab(); });
  bindOnceWL('wl-method', 'change', function(e){ WL_STATE.method = e.target.value; renderActiveWorklistTab(); });
  var reset = document.getElementById('wl-reset');
  if (reset && !reset.dataset.bound) {
    reset.addEventListener('click', function(){
      WL_STATE.search = ''; WL_STATE.age = 'all'; WL_STATE.method = 'all';
      var s = document.getElementById('wl-search'); if (s) s.value = '';
      var a = document.getElementById('wl-age');    if (a) a.value = 'all';
      var m = document.getElementById('wl-method'); if (m) m.value = 'all';
      renderActiveWorklistTab();
    });
    reset.dataset.bound = '1';
  }
}

function bindOnceWL(id, ev, h) {
  var n = document.getElementById(id);
  if (!n || n.dataset.bound) return;
  n.addEventListener(ev, h);
  n.dataset.bound = '1';
}

function populateWorklistMethodFilter() {
  var sel = document.getElementById('wl-method');
  if (!sel || sel.dataset.populated) return;
  sel.innerHTML = '<option value="all">Method: All</option>' +
    FP_REF.methods.map(function(m){
      return '<option value="' + m.key + '">' + m.name + '</option>';
    }).join('');
  sel.dataset.populated = '1';
}

function renderMonthLabels() {
  var label = formatMonthLong(WL_STATE.month);
  document.querySelectorAll('[data-wl-month-label]').forEach(function(n){
    n.textContent = label;
  });
}

function formatMonthLong(yyyyMm) {
  var parts = yyyyMm.split('-');
  var names = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  return names[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
}

/* ============================================================
   KPI cards
   ============================================================ */
function renderWorklistKpis() {
  var k;
  if (wlPhpMode()) {
    k = (WL_LIVE && WL_LIVE.kpis) || {
      postpartum: { numerator: 0, denominator: 0, percent: 0, hasData: false },
      missed:     { numerator: 0, denominator: 0, percent: 0 }
    };
  } else {
    k = fpMonthlyKpis(WL_STATE.month);
  }
  setT('kpi-pp-num',    k.postpartum.numerator);
  setT('kpi-pp-denom',  k.postpartum.denominator);
  /* No delivery data -> show "-" instead of a misleading 0% */
  setT('kpi-pp-pct',    k.postpartum.hasData ? (k.postpartum.percent + '%') : '-');
  setW('kpi-pp-bar',    k.postpartum.hasData ? k.postpartum.percent : 0);

  setT('kpi-ma-num',    k.missed.numerator);
  setT('kpi-ma-denom',  k.missed.denominator);
  setT('kpi-ma-pct',    k.missed.percent + '%');
  setW('kpi-ma-bar',    k.missed.percent);

  /* Tab badges */
  setT('wl-tab-pp-count',     postpartumNoFp().length);
  setT('wl-tab-upcoming-count', wlUpcoming().length);
  setT('wl-tab-missed-count',  missedInMonth().length);
  var stockoutCount = wlStock().filter(function(s){ return s.status === 'stockout' || s.status === 'low'; }).length;
  setT('wl-tab-stock-count', stockoutCount);
}

function setT(id, val) { var n = document.getElementById(id); if (n) n.textContent = val; }
function setW(id, pct) { var n = document.getElementById(id); if (n) n.style.width = Math.min(100, pct) + '%'; }

/* ============================================================
   Helpers for the underlying datasets (scoped by month)
   ============================================================ */
function postpartumNoFp() {
  /* php mode: the API's postpartum view already returns only this month's
     fp_status='none' rows (fp_v_deliveries - the maternity seam). */
  if (wlPhpMode()) return (WL_LIVE && WL_LIVE.postpartum) || [];
  /* Deliveries come from fpDeliveriesInMonth() - the maternity integration
     point in data.js. Do not read FP_POSTPARTUM directly here. */
  return fpDeliveriesInMonth(WL_STATE.month).filter(function(m){
    return m.fpStatus === 'none';
  });
}
function missedInMonth() {
  if (wlPhpMode()) return (WL_LIVE && WL_LIVE.missed) || [];
  return FP_MISSED_APPTS.filter(function(m){ return m.missedDate.indexOf(WL_STATE.month) === 0; });
}

function ageInRange(age) {
  switch (WL_STATE.age) {
    case '<25':   return age < 25;
    case '25-34': return age >= 25 && age <= 34;
    case '35-44': return age >= 35 && age <= 44;
    case '45+':   return age >= 45;
    default:      return true;
  }
}
function matchSearch(text) {
  if (!WL_STATE.search) return true;
  return text.toLowerCase().indexOf(WL_STATE.search.toLowerCase()) > -1;
}

/* ============================================================
   Tab switching + per-tab renderers
   ============================================================ */
function switchWorklistTab(tabKey) {
  WL_STATE.tab = tabKey;
  document.querySelectorAll('#wl-tabs .section-tab').forEach(function(t){
    t.classList.toggle('active', t.dataset.tab === tabKey);
  });
  document.querySelectorAll('.wl-pane').forEach(function(p){
    p.classList.toggle('hidden', p.dataset.pane !== tabKey);
  });
  /* Show/hide the method/age filters depending on the tab */
  var methodWrap = document.getElementById('wl-method-wrap');
  if (methodWrap) methodWrap.style.display = (tabKey === 'postpartum' || tabKey === 'stock') ? 'none' : 'inline-block';
  var ageWrap = document.getElementById('wl-age-wrap');
  if (ageWrap) ageWrap.style.display = (tabKey === 'stock') ? 'none' : 'inline-block';
  renderActiveWorklistTab();
}

function renderActiveWorklistTab() {
  switch (WL_STATE.tab) {
    case 'postpartum': renderPostpartumTable(); break;
    case 'upcoming':   renderUpcomingTable(); break;
    case 'missed':     renderMissedTable(); break;
    case 'stock':      renderStockTable(); break;
  }
}

/* ---- A. Postpartum mothers not using FP ---- */
function renderPostpartumTable() {
  var tbody = document.getElementById('wl-postpartum-body');
  if (!tbody) return;
  var rows = postpartumNoFp().filter(function(m){
    return ageInRange(m.age) && matchSearch(m.name + ' ' + m.upid + ' ' + m.contact);
  });
  tbody.innerHTML = '';
  if (rows.length === 0) {
    /* Distinguish "no delivery data for this month" from "full FP coverage".
       Delivery records will flow from the Maternity module once linked.
       php mode: the KPI denominator counts ALL of the month's deliveries. */
    var deliveryCount = wlPhpMode()
      ? ((WL_LIVE && WL_LIVE.kpis) ? WL_LIVE.kpis.postpartum.denominator : 0)
      : fpDeliveriesInMonth(WL_STATE.month).length;
    if (deliveryCount === 0) {
      tbody.innerHTML = fpEmptyRow(5, 'clipboard',
        'No deliveries recorded for ' + formatMonthLong(WL_STATE.month),
        'Delivery records for this month are not available yet - they will come from the Maternity module once linked.');
    } else {
      tbody.innerHTML = fpEmptyRow(5, 'check', 'All postpartum mothers have started FP', 'No outreach needed for this month - great coverage.');
    }
  } else {
    rows.forEach(function(m){
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td class="wl-upid">' + fpEsc(m.upid) + '</td>' +
        '<td><div class="wl-person"><b>' + fpEsc(m.name) + '</b><span>' + fpEsc(m.age) + ' yrs · ' + fpEsc(m.contact) + '</span></div></td>' +
        '<td class="wl-date">' + fmtDate(m.deliveryDate) + '</td>' +
        '<td><span class="badge b-pregnant">Not started</span></td>' +
        '<td><div class="row-actions-cell">' +
        '<button class="btn btn-sm btn-blue row-counsel" title="Counsel and start FP">Counsel</button>' +
        '<button class="btn btn-sm row-followup" title="Follow-up actions">' + fpIcon('phone', 12) +
          ((typeof fuActionsFor === 'function' && fuActionsFor(m.upid).length) ? '<span class="fu-count">' + fuActionsFor(m.upid).length + '</span>' : '') +
        '</button></div></td>';
      tr.querySelector('.row-counsel').addEventListener('click', function(e){
        e.stopPropagation();
        if (typeof openConsultationFor === 'function') openConsultationFor(m);
      });
      tr.querySelector('.row-followup').addEventListener('click', function(e){
        e.stopPropagation();
        if (typeof openFollowupModal === 'function') openFollowupModal(m);
      });
      tr.addEventListener('click', function(e){
        if (e.target.closest('button')) return;
        openWorklistPeek(Object.assign({}, m, { extraLabel: 'Delivery date', extraValue: fmtDate(m.deliveryDate) }));
      });
      tbody.appendChild(tr);
    });
  }
  setT('wl-postpartum-summary', 'Showing ' + rows.length + ' of ' + postpartumNoFp().length + ' postpartum mothers without FP');
}

/* ---- B. Upcoming FP appointments ---- */
function renderUpcomingTable() {
  var tbody = document.getElementById('wl-upcoming-body');
  if (!tbody) return;
  var all = wlUpcoming();
  var rows = all.filter(function(a){
    var methodOk = WL_STATE.method === 'all' || a.methodKey === WL_STATE.method;
    var ageOk    = ageInRange(a.age);
    var searchOk = matchSearch(a.name + ' ' + a.upid + ' ' + a.contact);
    return methodOk && ageOk && searchOk;
  });
  tbody.innerHTML = '';
  if (rows.length === 0) {
    tbody.innerHTML = fpEmptyRow(5, 'calendar', 'No upcoming appointments match', 'Try resetting the search, age, or method filters.');
  } else {
    rows.forEach(function(a){
      var badge = methodBadge(a.methodKey);
      var dueSoon = isDueSoon(a.nextVisit);
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td class="wl-upid">' + fpEsc(a.upid) + '</td>' +
        '<td><div class="wl-person"><b>' + fpEsc(a.name) + '</b><span>' + fpEsc(a.age) + ' yrs · ' + fpEsc(a.contact) + '</span></div></td>' +
        '<td class="wl-date">' + fmtDate(a.nextVisit) + (dueSoon ? ' <span class="urgent-flag">' + fpIcon('zap', 12) + ' soon</span>' : '') + '</td>' +
        '<td><span class="b-method ' + badge + '">' + fpEsc(a.methodLabel) + '</span></td>' +
        '<td><button class="btn btn-sm">Confirm</button></td>';
      tr.addEventListener('click', function(e){
        if (e.target.closest('button')) return;
        openWorklistPeek(a);
      });
      tbody.appendChild(tr);
    });
  }
  setT('wl-upcoming-summary', 'Showing ' + rows.length + ' of ' + all.length + ' upcoming appointments');
}

function isDueSoon(dateStr) {
  /* Static demo is frozen on its demo day; live mode uses the real today */
  var today = wlPhpMode() ? new Date() : new Date('2026-05-17');
  var d = new Date(dateStr);
  return (d - today) / 86400000 <= 3;
}

/* ---- C. Missed FP appointments ---- */
function renderMissedTable() {
  var tbody = document.getElementById('wl-missed-body');
  if (!tbody) return;
  var all = missedInMonth();
  var rows = all.filter(function(m){
    var methodOk = WL_STATE.method === 'all' || m.methodKey === WL_STATE.method;
    var ageOk    = ageInRange(m.age);
    var searchOk = matchSearch(m.name + ' ' + m.upid + ' ' + m.contact);
    return methodOk && ageOk && searchOk;
  });
  tbody.innerHTML = '';
  if (rows.length === 0) {
    tbody.innerHTML = fpEmptyRow(5, 'check', 'No missed appointments', 'Nothing to follow up - or adjust the filters to widen the search.');
  } else {
    rows.forEach(function(m){
      var badge = methodBadge(m.methodKey);
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td class="wl-upid">' + fpEsc(m.upid) + '</td>' +
        '<td><div class="wl-person"><b>' + fpEsc(m.name) + '</b><span>' + fpEsc(m.age) + ' yrs · ' + fpEsc(m.contact) + '</span></div></td>' +
        '<td class="wl-date"><span class="urgent-flag">' + fpIcon('alert', 12) + ' ' + fmtDate(m.missedDate) + '</span></td>' +
        '<td><span class="b-method ' + badge + '">' + fpEsc(m.methodLabel) + '</span></td>' +
        '<td><button class="btn btn-sm btn-blue row-followup">' + fpIcon('phone', 12) + ' Follow up' +
          ((typeof fuActionsFor === 'function' && fuActionsFor(m.upid).length) ? ' <span class="fu-count">' + fuActionsFor(m.upid).length + '</span>' : '') +
        '</button></td>';
      tr.querySelector('.row-followup').addEventListener('click', function(e){
        e.stopPropagation();
        if (typeof openFollowupModal === 'function') openFollowupModal(m);
      });
      tr.addEventListener('click', function(e){
        if (e.target.closest('button')) return;
        openWorklistPeek(Object.assign({}, m, { extraLabel: 'Missed appointment', extraValue: fmtDate(m.missedDate) }));
      });
      tbody.appendChild(tr);
    });
  }
  setT('wl-missed-summary', 'Showing ' + rows.length + ' of ' + all.length + ' missed appointments in ' + formatMonthLong(WL_STATE.month));
}

/* ---- D. Contraceptive stock & stockouts ---- */
function renderStockTable() {
  var tbody = document.getElementById('wl-stock-body');
  if (!tbody) return;
  var all = wlStock();
  var rows = all.filter(function(s){
    return matchSearch(s.code + ' ' + s.name);
  });
  tbody.innerHTML = '';
  if (rows.length === 0) {
    tbody.innerHTML = fpEmptyRow(6, 'package', 'No stock items match', 'Check the spelling of the method name or code.');
  } else {
    rows.forEach(function(s){
      var pill = ({
        available: '<span class="stock-pill ok">Available</span>',
        low:       '<span class="stock-pill warn">Low stock</span>',
        stockout:  '<span class="stock-pill bad">Stockout</span>'
      })[s.status] || '';
      var rowClass = s.status === 'stockout' ? 'row-urgent' : '';
      var tr = document.createElement('tr');
      if (rowClass) tr.className = rowClass;
      tr.innerHTML =
        '<td><code class="stock-code">' + fpEsc(s.code) + '</code></td>' +
        '<td><b>' + fpEsc(s.name) + '</b></td>' +
        '<td>' + Number(s.current).toLocaleString() + '</td>' +
        '<td>' + pill + '</td>' +
        '<td>' + fmtDate(s.lastRestock) + '</td>' +
        '<td><button class="btn btn-sm row-reorder">' + fpIcon('package', 14) + ' Reorder</button></td>';
      tr.querySelector('.row-reorder').addEventListener('click', function(e){
        e.stopPropagation();
        beginStockReorder(tr, s);
      });
      tbody.appendChild(tr);
    });
  }
  var stockouts = all.filter(function(s){ return s.status === 'stockout'; }).length;
  var lows      = all.filter(function(s){ return s.status === 'low'; }).length;
  setT('wl-stock-summary', stockouts + ' stockout, ' + lows + ' low-stock items · ' + rows.length + ' of ' + all.length + ' displayed');
}

/* Inline reorder editor: the action cell becomes qty + Add / Cancel. */
function beginStockReorder(tr, s) {
  var cell = tr.lastElementChild;
  cell.innerHTML =
    '<div class="row-actions-cell">' +
    '<input class="ro-qty" type="number" min="1" max="100000" value="100" style="width:76px" aria-label="Quantity received"/>' +
    '<button class="btn btn-sm btn-blue ro-ok" type="button">Add</button>' +
    '<button class="btn btn-sm ro-cancel" type="button">Cancel</button>' +
    '</div>';
  cell.querySelector('.ro-qty').focus();
  cell.querySelector('.ro-cancel').addEventListener('click', function(){ renderStockTable(); });
  cell.querySelector('.ro-ok').addEventListener('click', function(){
    var qty = parseInt(cell.querySelector('.ro-qty').value, 10);
    if (!qty || qty < 1) {
      if (typeof showToast === 'function') showToast('Enter the quantity received.', 'info');
      return;
    }
    if (wlPhpMode()) {
      FP_API.restock(s.code, qty).then(function(){
        if (typeof showToast === 'function') showToast('Recorded restock of ' + qty + ' for ' + s.code + '.', 'success');
        refreshWorklistData();
      }).catch(function(e){
        if (typeof showToast === 'function') showToast('Restock failed: ' + e.message, 'error');
        renderStockTable();
      });
    } else {
      /* Demo mode: update the in-memory dataset so the change is visible */
      s.current = Number(s.current) + qty;
      s.lastRestock = fpLocalISO();
      s.status = s.current <= 0 ? 'stockout' : (s.current < s.threshold ? 'low' : 'available');
      renderStockTable();
      renderWorklistKpis();
      if (typeof showToast === 'function') showToast('Recorded restock of ' + qty + ' for ' + s.code + '.', 'success');
    }
  });
}

function methodBadge(key) {
  return ({
    pill: 'b-m-pill', inject: 'b-m-inject', implant: 'b-m-implant',
    iud: 'b-m-iud',   condom: 'b-m-condom', natural: 'b-m-perm', perm: 'b-m-perm'
  })[key] || 'b-m-pill';
}

/* Deep-link entry point: open a tab, optionally pre-filtered by method. */
function wlGoto(tab, method) {
  if (method) {
    WL_STATE.method = method;
    var sel = document.getElementById('wl-method');
    if (sel) sel.value = method;
  }
  switchWorklistTab(tab);
}

/* Back-compat (other modules expect this hook) */
function wireWorklistFilters() { /* now wired by renderWorklist() */ }

window.renderWorklist = renderWorklist;
window.wireWorklistFilters = wireWorklistFilters;
window.wlGoto = wlGoto;

/* =============================================================================
   TODAY'S VISITS section (appended)
   -----------------------------------------------------------------------------
   Three categories instead of "walk-ins":
     - scheduled   : FP appointments due today
     - new_reg     : Clients newly registered today
     - catchup     : Existing clients here without a scheduled appointment
   ============================================================================= */

var TODAY_FILTER = 'all';   /* 'all' | 'scheduled' | 'new_reg' | 'catchup' */

/* Cache of today's queue rows: the demo array in static mode, the live
   Medisoft PF queue (clientts service 4) in php mode. */
var TODAY_ROWS = (typeof FP_TODAY_VISITS !== 'undefined') ? FP_TODAY_VISITS : [];

function renderTodayVisitsSection() {
  if (window.FP_API && FP_API.mode === 'php') {
    FP_API.getTodayVisits()
      .then(function (rows) { TODAY_ROWS = rows || []; renderTodaySectionFromRows(); })
      .catch(function () { TODAY_ROWS = []; renderTodaySectionFromRows(); });
    return;
  }
  TODAY_ROWS = (typeof FP_TODAY_VISITS !== 'undefined') ? FP_TODAY_VISITS : [];
  renderTodaySectionFromRows();
}

function renderTodaySectionFromRows() {
  var c = {
    all: TODAY_ROWS.length,
    scheduled: TODAY_ROWS.filter(function(v){ return v.type === 'scheduled'; }).length,
    new_reg:   TODAY_ROWS.filter(function(v){ return v.type === 'new_reg'; }).length,
    catchup:   TODAY_ROWS.filter(function(v){ return v.type === 'catchup'; }).length
  };
  setT('td-count-all',       c.all);
  setT('td-count-scheduled', c.scheduled);
  setT('td-count-newreg',    c.new_reg);
  setT('td-count-catchup',   c.catchup);
  setT('td-summary-total',   c.all);
  setT('td-summary-sched',   c.scheduled);
  setT('td-summary-newreg',  c.new_reg);
  setT('td-summary-catchup', c.catchup);
  renderTodayVisitsTable();
}

function wireTodayVisitsChips() {
  document.querySelectorAll('#td-chips .queue-pill').forEach(function(c){
    if (c.dataset.bound) return;
    c.addEventListener('click', function(){
      TODAY_FILTER = c.dataset.filter;
      document.querySelectorAll('#td-chips .queue-pill').forEach(function(x){
        x.classList.toggle('active', x.dataset.filter === TODAY_FILTER);
      });
      renderTodayVisitsTable();
    });
    c.dataset.bound = '1';
  });
}

function renderTodayVisitsTable() {
  var tbody = document.getElementById('td-body');
  if (!tbody) return;
  var rows = TODAY_ROWS.filter(function(v){
    return TODAY_FILTER === 'all' || v.type === TODAY_FILTER;
  });
  tbody.innerHTML = '';
  if (rows.length === 0) {
    tbody.innerHTML = fpEmptyRow(9, 'clipboard', 'No visits in this group', 'Switch to another visit group or check back later.');
    return;
  }
  rows.forEach(function(v){
    var visitBadge;
    var actionLabel;
    if (v.type === 'scheduled') {
      visitBadge = '<span class="badge b-arrived">Scheduled</span>';
      actionLabel = 'Start';
    } else if (v.type === 'new_reg') {
      visitBadge = '<span class="badge b-counsel">New</span>';
      actionLabel = 'Start';
    } else { /* catchup */
      visitBadge = '<span class="badge b-overdue">Catch-up</span>';
      actionLabel = 'Start';
    }
    var statusCls = ({ 'Serviced': 's-done', 'In service': 's-active', 'Waiting': 's-waiting' })[v.serviceStatus] || 's-waiting';
    var methodCell = v.methodKey
      ? '<span class="b-method ' + methodBadge(v.methodKey) + '">' + fpEsc(v.methodLabel) + '</span>'
      : '<span class="text-muted">- Not enrolled -</span>';

    var tr = document.createElement('tr');
    tr.innerHTML =
      '<td><div class="pat"><div class="ava">' + initials(v.name) + '</div>' +
        '<div class="info"><div class="name">' + fpEsc(v.name) + ' <span class="age-chip">' + fpEsc(v.age) + '</span></div>' +
        '<div class="id">' + fpPidTag(v.patientId) + fpEsc(v.upid) + ' · ' + fpEsc(v.contact) + '</div></div></div></td>' +
      '<td><div class="visit-cell">' + visitBadge +
        '<span class="time-status ' + statusCls + '">' + fpIcon('clock', 11) + ' ' + v.time + ' · ' + (v.serviceStatus || 'Waiting') + '</span></div></td>' +
      '<td>' + methodCell + '</td>' +
      '<td>' + fpEsc(v.reason) + '</td>' +
            '<td><div class="row-actions-cell">' +
        '<button class="btn btn-sm btn-blue row-start-consult">' + actionLabel + '</button>' +
        '<button class="btn btn-sm row-peek" title="View profile" type="button">' + fpIcon('user', 14) + '</button>' +
      '</div></td>';
    tr.querySelector('.row-start-consult').addEventListener('click', function(e){
      e.stopPropagation();
      if (typeof openConsultationFor === 'function') openConsultationFor(v);
    });
    tr.querySelector('.row-peek').addEventListener('click', function(e){
      e.stopPropagation();
      openWorklistPeek(v);
    });
    tr.addEventListener('click', function(e){
      if (e.target.closest('button')) return;
      openWorklistPeek(v);
    });
    tbody.appendChild(tr);
  });
}

/* Hook into the main worklist render */
var _origRenderWorklist = renderWorklist;
renderWorklist = function() {
  _origRenderWorklist();
  renderTodayVisitsSection();
  wireTodayVisitsChips();
};

window.renderTodayVisitsSection = renderTodayVisitsSection;
window.renderWorklist = renderWorklist;
