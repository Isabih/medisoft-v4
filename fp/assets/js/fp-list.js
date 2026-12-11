/* =============================================================================
   fp-list.js -- FP List page (client registry + method summary cards)
   =============================================================================
   Renders:
     1. Clickable summary card per method (All clients, Pills, Injectables,
        Implants, IUD, Condoms, Natural Methods, Permanent) with active counts.
     2. A full client registry table with search, method+status filters,
        sort, pagination, and a View action button per row.
   ============================================================================= */

var FPL_STATE = {
  method:   'all',
  search:   '',
  status:   'all',
  sort:     'name',
  page:     1,
  pageSize: 10
};

function renderFpListPage() {
  if (typeof FP_CLIENTS === 'undefined' || !Array.isArray(FP_CLIENTS)) {
    var body = document.getElementById('fpl-body');
    if (body) body.innerHTML = '<tr><td colspan="7" style="padding:30px;text-align:center;color:var(--danger);">Client data not loaded. Check that assets/js/data.js loaded successfully.</td></tr>';
    return;
  }
  /* php mode: the register is the live fp_enrollments JOIN patients list.
     Replace the demo dataset in place so every renderer below reads it. */
  if (window.FP_API && FP_API.mode === 'php' && !FPL_STATE.liveLoading) {
    FPL_STATE.liveLoading = true;
    FP_API.getClients({ limit: 5000 }).then(function (rows) {   /* 11 Dec 2026: was 200 - All Clients stopped there */
      window.FP_CLIENTS = (rows || []).map(function (c) {
        c.method = c.method || 'unassigned';
        c.methodLabel = c.methodLabel || 'Not yet assigned';
        c.status = c.status || 'Active';
        return c;
      });
      FPL_STATE.liveLoading = false;
      renderFpListSections();
    }).catch(function (err) {
      /* Reporting integrity: in live mode the demo array from data.js is still
         sitting in FP_CLIENTS. Rendering it here would put seven invented
         patients in front of a nurse as if they were her register. Show the
         failure instead and leave the table empty. */
      FPL_STATE.liveLoading = false;
      window.FP_CLIENTS = [];
      renderFpListSections();
      var b = document.getElementById('fpl-body');
      if (b) b.innerHTML = '<tr><td colspan="7" style="padding:30px;text-align:center;color:var(--danger);">' +
        'Could not load the FP register: ' + fpEsc(err && err.message ? err.message : 'unknown error') +
        '<br><span style="color:var(--muted);font-weight:400;">No client is shown rather than showing sample data. Reload once the connection is back.</span></td></tr>';
    });
    return;
  }
  renderFpListSections();
}

function renderFpListSections() {
  renderMethodCards();
  /* 11 Dec 2026: asked EVERY time the list is opened (it was once per page load, so a client who completed her
     consultation or got a method stayed in the old count until the page was reloaded). The first time shows
     "Reading..."; later times keep the old figures on screen until the new ones arrive. */
  if (window.FP_API && FP_API.mode === 'php') {
    if (FPL_UNFINISHED === null) loadUnfinished(); else fplRefreshPanels();
    if (FPL_NOMETHOD === null) {
      FP_API.getNoMethod().then(function (res) { FPL_NOMETHOD = (res && res.clients) || []; renderMethodCards(); applyActiveCard(); }).catch(function () {});
    }
  }
  populateMethodFilter();
  wireFpListControls();
  wireNewClientModal();
  renderClientTable();
}

/* ----------------------------------------------------------------------------
   Summary cards
---------------------------------------------------------------------------- */
/* Chip counts.
   A chip is a shortcut for "set the Method filter to X", so its number has to
   agree with what the table shows once it is clicked. Clicking a chip changes
   only the method - the Status filter stays where the user put it - so the
   counts honour Status and ignore the free-text search.

   "All Clients" counts every row in that set, which INCLUDES clients who are
   enrolled but have no method yet ("Not yet assigned"). Those have no chip of
   their own, so the method chips will legitimately add up to less than the All
   Clients figure. Deriving the total by summing the method chips - as this did
   before - silently dropped exactly those clients and made the chip disagree
   with the table's "Showing 1-N of N clients". */
function fplCountsByMethod() {
  var counts = { all: 0 };
  FP_REF.methods.forEach(function (m) { counts[m.key] = 0; });
  FP_CLIENTS.forEach(function (c) {
    if (FPL_STATE.status !== 'all' && c.status !== FPL_STATE.status) return;
    counts.all++;
    if (counts[c.method] != null) counts[c.method]++;
  });
  return counts;
}

function renderMethodCards() {
  var grid = document.getElementById('fpl-cards');
  if (!grid) return;
  grid.innerHTML = '';

  var counts = fplCountsByMethod();

  /* "All clients" card first */
  grid.appendChild(buildMethodCard({
    key: 'all', name: 'All Clients', iconKey: 'users', color: ''
  }, counts.all));

  /* Per-method cards */
  FP_REF.methods.forEach(function(m){
    grid.appendChild(buildMethodCard(m, counts[m.key] || 0));
  });

  /* Started, not finished. Not a method - a different QUESTION - so it is set
     apart and switches the panel below rather than filtering the register. */
  grid.appendChild(buildNoMethodChip());
  grid.appendChild(buildUnfinishedChip());

  applyActiveCard();
}

function buildMethodCard(m, count) {
  var card = document.createElement('button');
  card.type = 'button';
  card.className = 'mstrip-chip';
  card.setAttribute('data-method', m.key);
  card.innerHTML =
    '<span class="mstrip-icon">' + fpIcon(m.iconKey || 'users', 15) + '</span>' +
    '<span class="mstrip-name">' + m.name + '</span>' +
    '<span class="mstrip-count">' + count + '</span>';
  card.addEventListener('click', function(){
    FPL_STATE.method = m.key;
    FPL_STATE.page = 1;
    showUnfinishedPanel(false);
    /* Keep the method-filter dropdown in sync with the chip click */
    var sel = document.getElementById('fpl-method');
    if (sel) sel.value = m.key;
    applyActiveCard();
    renderClientTable();
  });
  return card;
}

/* ----------------------------------------------------------------------------
   Started, not finished
   ----------------------------------------------------------------------------
   Everything in the consultation form now saves as it is answered, so a visit
   that was abandoned leaves a real record behind - and that client is invisible
   in the register on purpose (see api/unfinished.php). This is where she is.
---------------------------------------------------------------------------- */
var FPL_UNFINISHED = null;      /* null = not asked yet */

function buildUnfinishedChip() {
  var chip = document.createElement('button');
  chip.type = 'button';
  chip.className = 'mstrip-chip mstrip-unfinished';
  chip.setAttribute('data-method', '__unfinished');
  var n = FPL_UNFINISHED ? FPL_UNFINISHED.length : 0;
  chip.innerHTML =
    '<span class="mstrip-icon">' + fpIcon('clock', 15) + '</span>' +
    '<span class="mstrip-name">Unfinished</span>' +
    '<span class="mstrip-count">' + (FPL_UNFINISHED === null ? '-' : n) + '</span>';
  chip.addEventListener('click', function () {
    FPL_STATE.method = '__unfinished';
    applyActiveCard();
    showUnfinishedPanel(true);
    loadUnfinished();
  });
  return chip;
}

function showUnfinishedPanel(on) {
  document.getElementById('fpl-unfinished-panel')?.classList.toggle('hidden', !on);
  document.getElementById('fpl-nomethod-panel')?.classList.add('hidden');
  document.getElementById('fpl-registry-panel')?.classList.toggle('hidden', !!on);
}

/* ----------------------------------------------------------------------------
   Sent to PF, no method yet
   ----------------------------------------------------------------------------
   Clients reception oriented to the PF service (clientts) who have no FP method.
   NOT the Unfinished list: any client that has a started-and-not-finished
   consultation is left out here and shown under Unfinished.
---------------------------------------------------------------------------- */
var FPL_NOMETHOD = null;      /* null = not asked yet */

function fplNoMethodRows() {
  var unf = {};
  (FPL_UNFINISHED || []).forEach(function (c) { unf[c.patientId] = true; });
  return (FPL_NOMETHOD || []).filter(function (c) { return !unf[c.patientId]; });
}

function buildNoMethodChip() {
  var chip = document.createElement('button');
  chip.type = 'button';
  chip.className = 'mstrip-chip mstrip-nomethod';
  chip.setAttribute('data-method', '__nomethod');
  chip.innerHTML =
    '<span class="mstrip-icon">' + fpIcon('users', 15) + '</span>' +
    '<span class="mstrip-name">No method yet</span>' +
    '<span class="mstrip-count">' + (FPL_NOMETHOD === null || FPL_UNFINISHED === null ? '-' : fplNoMethodRows().length) + '</span>';
  chip.addEventListener('click', function () {
    FPL_STATE.method = '__nomethod';
    applyActiveCard();
    document.getElementById('fpl-unfinished-panel')?.classList.add('hidden');
    document.getElementById('fpl-registry-panel')?.classList.add('hidden');
    document.getElementById('fpl-nomethod-panel')?.classList.remove('hidden');
    if (FPL_UNFINISHED === null) loadUnfinished();
    loadNoMethod(true);
  });
  return chip;
}

function loadNoMethod(force) {
  var body = document.getElementById('fpl-nomethod-body');
  if (!body) return;
  if (!window.FP_API || FP_API.mode === 'static') {
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">The demo copy has no database behind it.</td></tr>';
    return;
  }
  if (FPL_NOMETHOD && !force) { renderNoMethod(); return; }
  body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">Reading...</td></tr>';
  FP_API.getNoMethod().then(function (res) {
    FPL_NOMETHOD = (res && res.clients) || [];
    renderNoMethod();
    renderMethodCards();
    applyActiveCard();
  }).catch(function (err) {
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--danger);">Could not read the list: ' +
      fpEsc((err && err.message) || 'unknown error') + '</td></tr>';
  });
}

function renderNoMethod() {
  var body = document.getElementById('fpl-nomethod-body');
  var sum = document.getElementById('fpl-nomethod-summary');
  if (!body) return;
  fplWirePanelSearch('nomethod', renderNoMethod);
  var all = fplNoMethodRows();
  var q = FPL_PANEL_SEARCH.nomethod;
  var rows = all.filter(function (c) { return fplMatches(c, q); });
  if (sum) sum.textContent = all.length === 0 ? 'Nobody waiting'
    : (q ? rows.length + ' of ' + all.length : all.length) + (all.length === 1 ? ' client' : ' clients') + ' without a method';
  if (!all.length) {
    fplPanelPage('nomethod', [], renderNoMethod);
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">Every client sent to PF has a method or an unfinished consultation.</td></tr>';
    return;
  }
  rows = fplPanelPage('nomethod', rows, renderNoMethod);
  if (!rows.length) {
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">No client matches "' + fpEsc(q) + '".</td></tr>';
    return;
  }
  body.innerHTML = '';
  rows.forEach(function (c) {
    var tr = document.createElement('tr');
    tr.innerHTML =
      '<td><div class="pat"><div class="ava">' + initials(c.name) + '</div>' +
        '<div class="info"><div class="name">' + fpEsc(c.name) + '</div>' +
        '<div class="id">' + fpPidTag(c.patientId) + fpEsc(c.id) + '</div></div></div></td>' +
      '<td>' + fplCell(c.age) + '</td>' +
      '<td>' + fpEsc(typeof fmtDate === 'function' ? fmtDate(c.lastSent) : c.lastSent) +
        (c.timesSent > 1 ? '<div class="unf-visit">' + c.timesSent + ' times</div>' : '') + '</td>' +
      '<td>' + (c.consulted ? 'Consulted, no method' : 'Not seen yet') + '</td>' +
      '<td>' + fplCell(c.phone) + '</td>' +
      '<td><div class="row-actions-cell"><button class="btn btn-sm btn-blue row-start" type="button">Start consultation</button></div></td>';
    tr.querySelector('.row-start').addEventListener('click', function (e) {
      e.stopPropagation();
      if (typeof openConsultationFor === 'function') {
        openConsultationFor({ patientId: c.patientId, upid: c.id, name: c.name, age: c.age, sex: c.sex, contact: c.phone });
      }
    });
    body.appendChild(tr);
  });
}

function loadUnfinished(force) {
  var body = document.getElementById('fpl-unfinished-body');
  if (!body) return;
  if (!window.FP_API || FP_API.mode === 'static') {
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">' +
      'The demo copy has no database behind it.</td></tr>';
    return;
  }
  if (FPL_UNFINISHED && !force) { renderUnfinished(); return; }
  body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">Reading...</td></tr>';
  FP_API.getUnfinished()
    .then(function (res) {
      FPL_UNFINISHED = (res && res.clients) || [];
      FPL_UNFINISHED_MISSING = (res && res.tablesMissing) || [];
      renderUnfinished();
      renderMethodCards();          /* the chip's count */
      applyActiveCard();
    })
    .catch(function (err) {
      /* Same rule as the register: show the failure rather than an empty list
         that reads as "nothing to finish". */
      body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--danger);">' +
        'Could not read unfinished consultations: ' + fpEsc((err && err.message) || 'unknown error') +
        '<br><span style="color:var(--muted);font-weight:400;">This is not the same as none.</span></td></tr>';
    });
}
var FPL_UNFINISHED_MISSING = [];

function renderUnfinished() {
  var body = document.getElementById('fpl-unfinished-body');
  var sum  = document.getElementById('fpl-unfinished-summary');
  if (!body) return;
  fplWirePanelSearch('unfinished', renderUnfinished);
  var all = FPL_UNFINISHED || [];
  var q = FPL_PANEL_SEARCH.unfinished;
  var rows = all.filter(function (c) { return fplMatches(c, q); });
  if (sum) sum.textContent = all.length === 0 ? 'Nothing open'
         : (q ? rows.length + ' of ' + all.length : all.length) + (all.length === 1 ? ' client' : ' clients') + ' to finish';

  if (!all.length) {
    fplPanelPage('unfinished', [], renderUnfinished);
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">' +
      'Every consultation that was started has been completed.</td></tr>';
    return;
  }
  rows = fplPanelPage('unfinished', rows, renderUnfinished);
  if (!rows.length) {
    body.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--muted);">No client matches "' + fpEsc(q) + '".</td></tr>';
    return;
  }

  body.innerHTML = '';
  rows.forEach(function (c) {
    var tr = document.createElement('tr');
    var parts = (c.parts || []).map(function (p) {
      return '<span class="unf-part">' + fpEsc(p) + '</span>';
    }).join('');
    tr.innerHTML =
      '<td><div class="pat"><div class="ava">' + initials(c.name) + '</div>' +
        '<div class="info"><div class="name">' + fpEsc(c.name) + '</div>' +
        '<div class="id">' + fpPidTag(c.patientId) + fpEsc(c.id) + '</div></div></div></td>' +
      '<td>' + fplCell(c.age) + '</td>' +
      '<td><div class="unf-parts">' + (parts || '<span style="color:var(--muted);">&mdash;</span>') + '</div></td>' +
      '<td>' + fpEsc(fplWhen(c.lastActivity)) +
        (c.visitDate ? '<div class="unf-visit">visit ' +
           fpEsc(typeof fmtDate === 'function' ? fmtDate(c.visitDate) : c.visitDate) + '</div>' : '') +
      '</td>' +
      '<td>' + fplCell(c.phone) + '</td>' +
      '<td><div class="row-actions-cell">' +
        '<button class="btn btn-sm btn-blue row-resume" type="button">Continue consultation</button>' +
      '</div></td>';
    tr.querySelector('.row-resume').addEventListener('click', function (e) {
      e.stopPropagation();
      if (typeof openConsultationFor === 'function') {
        /* consultDate reopens the visit on ITS day - the vitals, diagnoses,
           lab request and the 33 eligibility answers are all stored against
           that date, and today's form would show none of them. */
        openConsultationFor({ patientId: c.patientId, upid: c.id, name: c.name,
                              age: c.age, sex: c.sex, contact: c.phone,
                              consultDate: c.visitDate || null });
      }
    });
    body.appendChild(tr);
  });
}

/* "2 hours ago" beats a timestamp here: the question this list answers is how
   stale the abandoned visit is, not exactly when it happened. */
function fplWhen(ts) {
  if (!ts) return '-';
  var t = String(ts).replace(' ', 'T');
  var then = new Date(t);
  if (isNaN(then.getTime())) return String(ts);
  var mins = Math.round((Date.now() - then.getTime()) / 60000);
  if (mins < 1)    return 'just now';
  if (mins < 60)   return mins + ' min ago';
  var hrs = Math.round(mins / 60);
  if (hrs < 24)    return hrs + (hrs === 1 ? ' hour ago' : ' hours ago');
  var days = Math.round(hrs / 24);
  if (days < 30)   return days + (days === 1 ? ' day ago' : ' days ago');
  return (typeof fmtDate === 'function') ? fmtDate(String(ts).slice(0, 10)) : String(ts).slice(0, 10);
}

function applyActiveCard() {
  var nodes = document.querySelectorAll('#fpl-cards .mstrip-chip');
  for (var i = 0; i < nodes.length; i++) {
    if (nodes[i].getAttribute('data-method') === FPL_STATE.method) {
      nodes[i].classList.add('active');
    } else {
      nodes[i].classList.remove('active');
    }
  }
}

/* ----------------------------------------------------------------------------
   Toolbar: search / status / method filter / sort / page-size
---------------------------------------------------------------------------- */
function populateMethodFilter() {
  var sel = document.getElementById('fpl-method');
  if (!sel) return;
  if (sel.dataset.populated === '1') return;
  sel.innerHTML = '<option value="all">Method: All</option>' +
    FP_REF.methods.map(function(m){
      return '<option value="' + m.key + '">' + m.name + '</option>';
    }).join('');
  sel.dataset.populated = '1';
}

function wireFpListControls() {
  bindOnce('fpl-search', 'input', function(e){
    FPL_STATE.search = e.target.value;
    FPL_STATE.page = 1;
    fplSyncSearchClear();
    renderClientTable();
  });
  /* Esc empties the search; the x button does the same */
  (function () {   /* bindOnce marks the node as bound after its first listener, so this one is added by hand */
    var i = document.getElementById('fpl-search');
    if (!i || i.dataset.escBound === '1') return;
    i.dataset.escBound = '1';
    i.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && e.target.value) { e.target.value = ''; e.target.dispatchEvent(new Event('input', { bubbles: true })); }
    });
  })();
  bindOnce('fpl-search-clear', 'click', function(){
    var i = document.getElementById('fpl-search');
    if (!i) return;
    i.value = ''; i.dispatchEvent(new Event('input', { bubbles: true })); i.focus();
  });
  fplSyncSearchClear();
  bindOnce('fpl-status', 'change', function(e){
    FPL_STATE.status = e.target.value;
    FPL_STATE.page = 1;
    /* Chip counts are scoped to the Status filter - recount them too, or the
       chips would keep advertising figures the table no longer shows. */
    renderMethodCards();
    renderClientTable();
  });
  bindOnce('fpl-method', 'change', function(e){
    FPL_STATE.method = e.target.value;
    showUnfinishedPanel(false);
    FPL_STATE.page = 1;
    applyActiveCard();
    renderClientTable();
  });
  bindOnce('fpl-sort', 'change', function(e){
    FPL_STATE.sort = e.target.value;
    renderClientTable();
  });
  bindOnce('fpl-pagesize', 'change', function(e){
    FPL_STATE.pageSize = parseInt(e.target.value, 10) || 10;
    FPL_STATE.page = 1;
    renderClientTable();
  });
}

function bindOnce(id, event, handler) {
  var node = document.getElementById(id);
  if (!node || node.dataset.bound === '1') return;
  node.addEventListener(event, handler);
  node.dataset.bound = '1';
}

/* ----------------------------------------------------------------------------
   Table render
---------------------------------------------------------------------------- */
function fplNorm(str) {
  return String(str || '')
    .toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[\s\---]/g, '');
}

/* "" for anything the register does not hold (null, blank, or the placeholder
   dash the demo dataset uses); otherwise the trimmed value. */
function fplSortable(v) {
  var s = String(v == null ? '' : v).trim();
  return (s === '' || s === '-') ? '' : s;
}
function fplByName(a, b) {
  return String(a.name || '').localeCompare(String(b.name || ''));
}

function renderClientTable() {
  var tbody = document.getElementById('fpl-body');
  if (!tbody) return;

  var search = fplNorm(FPL_STATE.search);
  /* 28 Nov 2026: the patient code (#6834 under the name) is searchable too - "6834" or "#6834".
     A code search matches the code from its start, so "68" finds #6834 and #68 but not #1680. */
  var codeQ = search.replace(/^#/, '');
  var codeOnly = /^#?\d+$/.test(search);
  search = search.replace(/^#/, '');
  var rows = FP_CLIENTS.filter(function(c){
    /* '__unfinished' is a panel switch, not a method - the register behind it
       stays on "all" so it is correct the moment the panel closes again. */
    var methodOk = FPL_STATE.method === 'all' || FPL_STATE.method === '__unfinished' || FPL_STATE.method === '__nomethod' ||
                   c.method === FPL_STATE.method;
    var statusOk = FPL_STATE.status === 'all' || c.status === FPL_STATE.status;
    var searchOk = !search ||
      (codeOnly && c.patientId != null && String(c.patientId).indexOf(codeQ) === 0) ||
      fplNorm(c.name).indexOf(search) > -1 ||
      fplNorm(c.id).indexOf(search) > -1 ||
      fplNorm(c.phone).indexOf(search) > -1 ||
      fplNorm(c.address).indexOf(search) > -1;
    return methodOk && statusOk && searchOk;
  });

  /* Sort.
     The live API returns null for anything the register does not hold yet - no
     phone, no next appointment, unknown age. Those must sort LAST: the old
     comparator compared them as the string "-", which sorts before "2026-..",
     so "Sort: Next appointment" put every client without an appointment at the
     top of the list. Ties fall back to name so the order is stable. */
  var sortKey = FPL_STATE.sort;
  rows.sort(function (a, b) {
    var byName = fplByName(a, b);
    if (sortKey === 'name') return byName;

    if (sortKey === 'age') {
      var an = parseInt(a.age, 10), bn = parseInt(b.age, 10);
      var aBlank = isNaN(an), bBlank = isNaN(bn);
      if (aBlank || bBlank) return (aBlank && bBlank) ? byName : (aBlank ? 1 : -1);
      return (an - bn) || byName;
    }

    var av = fplSortable(a[sortKey]), bv = fplSortable(b[sortKey]);
    if (!av || !bv) return (!av && !bv) ? byName : (!av ? 1 : -1);
    return av.localeCompare(bv) || byName;
  });

  /* Paginate */
  var total = rows.length;
  var pages = Math.max(1, Math.ceil(total / FPL_STATE.pageSize));
  if (FPL_STATE.page > pages) FPL_STATE.page = pages;
  var start = (FPL_STATE.page - 1) * FPL_STATE.pageSize;
  var slice = rows.slice(start, start + FPL_STATE.pageSize);

  tbody.innerHTML = '';
  if (slice.length === 0) {
    tbody.innerHTML = fpEmptyRow(7, 'users', 'No clients match the current filters', 'Reset the search or choose a different method / status.');
  } else {
    slice.forEach(function(c){ tbody.appendChild(buildClientRow(c)); });
  }

  var sum = document.getElementById('fpl-summary');
  if (sum) {
    sum.textContent = total === 0
      ? 'Showing 0 of 0 clients'
      : 'Showing ' + (start + 1) + '-' + (start + slice.length) + ' of ' + total + ' clients';
  }
  renderPager(pages);
}

/* A visible dash beats an empty cell: it reads as "the register has nothing
   here", not as a rendering fault. */
function fplCell(v) {
  var s = String(v == null ? '' : v).trim();
  return s === '' ? '<span style="color:var(--muted);">&mdash;</span>' : fpEsc(s);
}

function buildClientRow(c) {
  var tr = document.createElement('tr');
  tr.setAttribute('data-id', c.id);

  var methodBadgeMap = {
    pill: 'b-m-pill', inject: 'b-m-inject', implant: 'b-m-implant',
    iud: 'b-m-iud',   condom: 'b-m-condom', natural: 'b-m-perm',
    perm: 'b-m-perm', unassigned: 'b-m-neutral'
  };
  var statusBadgeMap = {
    Active: 'b-active', Overdue: 'b-overdue', Discharged: 'b-discont'
  };
  var methodBadge = methodBadgeMap[c.method] || 'b-m-neutral';
  var statusBadge = statusBadgeMap[c.status] || 'b-active';

  var hint = (typeof fpApptHint === 'function') ? fpApptHint(c.nextVisit) : { text: '', cls: '' };
  var nextCell = fmtDate(c.nextVisit) +
    (hint.text ? ' <span class="appt-hint ' + hint.cls + '">' + hint.text + '</span>' : '');

  tr.innerHTML =
    '<td>' +
      '<div class="pat">' +
        '<div class="ava">' + initials(c.name) + '</div>' +
        '<div class="info">' +
          '<div class="name">' + fpEsc(c.name) + '</div>' +
          '<div class="id">' + fpPidTag(c.patientId) + fpEsc(c.id) + '</div>' +
        '</div>' +
      '</div>' +
    '</td>' +
    '<td>' + fplCell(c.age) + '</td>' +
    '<td><span class="b-method ' + methodBadge + '">' + fpEsc(c.methodLabel) + '</span></td>' +
    '<td>' + nextCell + '</td>' +
    '<td><span class="badge ' + statusBadge + '">' + fpEsc(c.status) + '</span></td>' +
    '<td>' + fplCell(c.phone) + '</td>' +
    '<td><div class="row-actions-cell">' +
      '<button class="btn btn-sm btn-blue row-start-consult" data-client-id="' + c.id + '">Start consultation</button>' +
      '<button class="btn btn-sm row-peek" data-action="view-client" data-id="' + c.id + '" title="View profile" type="button">' + fpIcon('user', 14) + '</button>' +
    '</div></td>';

  tr.querySelector('.row-start-consult').addEventListener('click', function(e){
    e.stopPropagation();
    if (typeof openConsultationFor === 'function') {
      /* patientId matters: FP_CURRENT_PATIENT_ID is what every autosave in the
         consultation is keyed by, and what loads her record. Without it the
         form opens looking normal and saves nothing. */
      openConsultationFor({ patientId: c.patientId, upid: c.id, name: c.name,
                            age: c.age, sex: c.sex, contact: c.phone,
                            residence: c.residence || null });
    }
  });
  tr.addEventListener('click', function(e){
    if (e.target.closest('button')) return;
    if (typeof openClientModal === 'function') openClientModal(c.id);
  });
  return tr;
}

function renderPager(pages) {
  var pager = document.getElementById('fpl-pager');
  if (!pager) return;
  pager.innerHTML = '';
  function mk(label, page, disabled, active) {
    var b = document.createElement('button');
    b.textContent = label;
    if (active) b.classList.add('active');
    if (disabled) b.disabled = true;
    b.addEventListener('click', function(){
      FPL_STATE.page = page;
      renderClientTable();
    });
    return b;
  }
  pager.appendChild(mk('‹', Math.max(1, FPL_STATE.page - 1), FPL_STATE.page === 1));
  for (var i = 1; i <= pages; i++) {
    pager.appendChild(mk(String(i), i, false, i === FPL_STATE.page));
  }
  pager.appendChild(mk('›', Math.min(pages, FPL_STATE.page + 1), FPL_STATE.page === pages));
}

window.renderFpListPage = renderFpListPage;

/* 11 Dec 2026: keep the chip numbers (All Clients, each method, No method yet, Unfinished) current while the
   list is on screen - a consultation completed in another tab or by another nurse, a method given, a client
   enrolled. Re-read quietly: when the window comes back into view, and every 60 seconds while the list is open.
   The table / panel on screen is redrawn with the same search, filter and page. */
var FPL_REFRESHING = false;
function fplListVisible() {
  var p = document.getElementById('page-fp-list');
  return !!p && !p.classList.contains('hidden') && document.visibilityState !== 'hidden';
}
function fplRefreshPanels() {
  if (!window.FP_API || FP_API.mode !== 'php') return Promise.resolve();
  return Promise.all([
    FP_API.getUnfinished().then(function (res) {
      FPL_UNFINISHED = (res && res.clients) || [];
      FPL_UNFINISHED_MISSING = (res && res.tablesMissing) || [];
    }).catch(function () {}),
    FP_API.getNoMethod().then(function (res) { FPL_NOMETHOD = (res && res.clients) || []; }).catch(function () {})
  ]).then(function () {
    renderMethodCards();
    applyActiveCard();
    var up = document.getElementById('fpl-unfinished-panel');
    var np = document.getElementById('fpl-nomethod-panel');
    if (up && !up.classList.contains('hidden')) renderUnfinished();
    if (np && !np.classList.contains('hidden')) renderNoMethod();
  });
}
function fplRefreshCounts() {
  if (FPL_REFRESHING || !fplListVisible() || !window.FP_API || FP_API.mode !== 'php' || FPL_STATE.liveLoading) return;
  FPL_REFRESHING = true;
  var clients = FP_API.getClients({ limit: 5000 }).then(function (rows) {
    window.FP_CLIENTS = (rows || []).map(function (c) {
      c.method = c.method || 'unassigned';
      c.methodLabel = c.methodLabel || 'Not yet assigned';
      c.status = c.status || 'Active';
      return c;
    });
  }).catch(function () {});
  Promise.all([clients, fplRefreshPanels()]).then(function () {
    renderMethodCards();
    applyActiveCard();
    var rp = document.getElementById('fpl-registry-panel');
    if (!rp || !rp.classList.contains('hidden')) renderClientTable();
  }).finally(function () { FPL_REFRESHING = false; });
}
document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') fplRefreshCounts(); });
window.addEventListener('focus', fplRefreshCounts);
setInterval(fplRefreshCounts, 60000);
window.fplRefreshCounts = fplRefreshCounts;


/* ----------------------------------------------------------------------------
   New Client registration modal
---------------------------------------------------------------------------- */
function wireNewClientModal() {
  var openBtn = document.getElementById('open-new-client-modal');
  var closeBtn = document.getElementById('close-new-client-modal');
  var cancelBtn = document.getElementById('cancel-new-client-modal');
  var modal = document.getElementById('newClientModal');
  var form = document.getElementById('new-client-form');

  if (!modal || !form) return;

  if (openBtn && !openBtn.dataset.bound) {
    openBtn.addEventListener('click', openNewClientModal);
    openBtn.dataset.bound = '1';
  }
  if (closeBtn && !closeBtn.dataset.bound) {
    closeBtn.addEventListener('click', closeNewClientModal);
    closeBtn.dataset.bound = '1';
  }
  if (cancelBtn && !cancelBtn.dataset.bound) {
    cancelBtn.addEventListener('click', closeNewClientModal);
    cancelBtn.dataset.bound = '1';
  }
  if (!modal.dataset.boundOverlay) {
    modal.addEventListener('click', function(e){
      if (e.target === modal) closeNewClientModal();
    });
    modal.dataset.boundOverlay = '1';
  }
  if (!form.dataset.boundSubmit) {
    form.addEventListener('submit', function(e){
      e.preventDefault();
      saveNewClientFromModal();
    });
    form.dataset.boundSubmit = '1';
  }
  if (!modal.dataset.boundEsc) {
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.classList.contains('open')) closeNewClientModal();
    });
    modal.dataset.boundEsc = '1';
  }
}

function openNewClientModal() {
  /* Integrated mode: patients are registered at reception (homex.php).
     "New Client" becomes "enroll an existing Medisoft patient into FP". */
  if (window.FP_API && FP_API.mode === 'php') { openEnrollPatientModal(); return; }
  var modal = document.getElementById('newClientModal');
  if (!modal) return;
  resetNewClientForm();
  modal.classList.add('open');
  var first = document.getElementById('nc-full-name');
  if (first) setTimeout(function(){ first.focus(); }, 30);
}

/* ----------------------------------------------------------------------------
   Enroll-existing-patient modal (php mode only; built once, on demand)
---------------------------------------------------------------------------- */
function openEnrollPatientModal(opts) {
  var overlay = document.getElementById('enrollPatientModal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.id = 'enrollPatientModal';
    overlay.innerHTML =
      '<div class="modal wide">' +
      '<div class="modal-header">' +
      '<div class="ava-lg">' + (typeof fpIcon === 'function' ? fpIcon('users', 20) : '') + '</div>' +
      '<div><div class="pat-name" id="ep-title">Enroll a patient into Family Planning</div>' +
      '<div class="pat-sub" id="ep-sub">Search the Medisoft register and enroll, or register a new client.</div></div>' +
      '<button class="close-btn" id="ep-close" type="button">✕</button>' +
      '</div>' +
      '<div class="modal-body"><div class="modal-content">' +
      '<div class="ep-switch"><span></span>' +
      '<button class="ep-link" id="ep-toggle" type="button">➕ Register new patient</button></div>' +
      '<div id="ep-search-wrap">' +
      '<div class="field field-wide"><label>Search by name, UPID or phone</label>' +
      '<input id="ep-search" autocomplete="off" placeholder="Type at least 2 characters..." type="text"/></div>' +
      '<div id="ep-results" style="margin-top:10px;max-height:340px;overflow-y:auto;"></div>' +
      '</div>' +
      '<div id="ep-reg-host" style="display:none;"></div>' +
      '</div></div>' +
      '</div>';
    document.body.appendChild(overlay);

    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target.closest('#ep-close')) overlay.classList.remove('open');
      if (e.target.closest('#ep-toggle')) {
        setEnrollMode(overlay.dataset.mode === 'register' ? 'search' : 'register');
      }
    });

    var timer = null;
    overlay.querySelector('#ep-search').addEventListener('input', function (e) {
      var q = e.target.value.trim();
      if (timer) clearTimeout(timer);
      if (q.length < 2) { renderEnrollResults([], ''); return; }
      timer = setTimeout(function () {
        FP_API.searchAllPatients(q).then(function (rows) {
          renderEnrollResults(rows || [], q);
        }).catch(function (err) {
          renderEnrollResults(null, q, err);
        });
      }, 300);
    });
  }
  renderEnrollResults([], '');
  overlay.classList.add('open');
  var s = overlay.querySelector('#ep-search');
  s.value = '';
  setEnrollMode(opts && opts.register ? 'register' : 'search');
}

/* The popup has two faces: search the Medisoft register and enroll, or
   register a brand-new client (fp-register.js - the NCD registration mechanism).
   Registered clients are listed on the "FP Registrations" page. */
function setEnrollMode(mode) {
  var overlay = document.getElementById('enrollPatientModal');
  if (!overlay) return;
  var reg = mode === 'register' && window.FPRegister;
  overlay.dataset.mode = reg ? 'register' : 'search';
  overlay.querySelector('#ep-search-wrap').style.display = reg ? 'none' : '';
  overlay.querySelector('#ep-reg-host').style.display = reg ? '' : 'none';
  overlay.querySelector('#ep-toggle').textContent = reg ? '🔍 Search instead' : '➕ Register new patient';
  overlay.querySelector('#ep-title').textContent = reg ? 'Register new FP client' : 'Enroll a patient into Family Planning';
  overlay.querySelector('#ep-sub').textContent = reg
    ? 'Capture identity, ID document and address. The client is added to FP Registrations.'
    : 'Search the Medisoft register and enroll, or register a new client.';
  var box = overlay.querySelector('.modal');
  if (box) box.classList.toggle('ep-register-mode', !!reg);
  if (reg) {
    FPRegister.mount(overlay.querySelector('#ep-reg-host'), {
      onRegistered: function (c, res) {
        overlay.classList.remove('open');
        /* The full Medisoft registration: the client is now in Medisoft, the FP tables and today's FP queue. */
        var q = res && res.queue;
        var msg = c.name + ' registered (' + c.clientCode + '): added to Medisoft, FP Registrations' +
          (q && q.token ? ' and today\'s FP queue (#' + q.token + ').' : '.');
        if (typeof showToast === 'function') showToast(msg, 'success');
        if (typeof showFpPage === 'function') showFpPage('FpRegistrations');
      },
      onShowRegistered: function (c) {
        overlay.classList.remove('open');
        if (typeof FPR_STATE !== 'undefined') { FPR_STATE.search = c.clientCode || ''; FPR_STATE.card = 'all'; FPR_STATE.status = 'all'; FPR_STATE.days = ''; FPR_STATE.page = 1; }
        if (typeof showFpPage === 'function') showFpPage('FpRegistrations');
        var si = document.getElementById('fpr-search'); if (si) si.value = c.clientCode || '';
        var ss = document.getElementById('fpr-status'); if (ss) ss.value = 'all';
        var sp = document.getElementById('fpr-period'); if (sp) sp.value = '';
      },
      onUseMedisoft: function (p) {
        setEnrollMode('search');
        var inp = overlay.querySelector('#ep-search');
        inp.value = p.upid || p.name || '';
        inp.dispatchEvent(new Event('input', { bubbles: true }));
      },
      onBack: function () { setEnrollMode('search'); }
    });
  } else {
    var s = overlay.querySelector('#ep-search');
    setTimeout(function () { s.focus(); }, 30);
  }
}

function renderEnrollResults(rows, q, err) {
  var host = document.getElementById('ep-results');
  if (!host) return;
  if (err) { host.innerHTML = '<div class="fu-none">Search failed: ' + fpEsc(err.message) + '</div>'; return; }
  if (!q) { host.innerHTML = '<div class="fu-none">Results appear here. Enrolled patients show a check.</div>'; return; }
  if (!rows.length) { host.innerHTML = '<div class="fu-none">No patient matches "' + fpEsc(q) + '". Use "Register new patient" above to add them.</div>'; return; }
  host.innerHTML = rows.map(function (c, i) {
    var enrolled = !!c.enrolled;
    return '<div class="fu-row" style="align-items:center;">' +
      '<div class="fu-row-main">' +
      '<div><b>' + fpEsc(c.name) + '</b> <span class="wl-upid">' + fpEsc(c.upid || c.id) + '</span></div>' +
      '<div class="meta">' + (c.age != null ? fpEsc(c.age) + ' yrs' : 'age -') + ' · ' + fpEsc(c.sex || '-') +
      (c.phone ? ' · ' + fpEsc(c.phone) : '') +
      (enrolled ? ' · enrolled since ' + fpEsc(c.enrolled) : '') + '</div>' +
      '</div>' +
      (enrolled
        ? '<span class="badge b-active">In FP register</span>'
        : '<button class="btn btn-sm btn-blue ep-enroll" data-i="' + i + '" type="button">Enroll</button>') +
      '</div>';
  }).join('');
  host.querySelectorAll('.ep-enroll').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var c = rows[parseInt(btn.dataset.i, 10)];
      btn.disabled = true;
      FP_API.createClient({ patientId: c.patientId }).then(function () {
        if (typeof showToast === 'function') showToast(c.name + ' enrolled into the FP register.', 'success');
        document.getElementById('enrollPatientModal').classList.remove('open');
        FPL_STATE.liveLoading = false;
        renderFpListPage();
      }).catch(function (e2) {
        btn.disabled = false;
        if (typeof showToast === 'function') showToast('Enrollment failed: ' + e2.message, 'error');
      });
    });
  });
}

function closeNewClientModal() {
  var modal = document.getElementById('newClientModal');
  if (modal) modal.classList.remove('open');
}

function resetNewClientForm() {
  var form = document.getElementById('new-client-form');
  if (!form) return;
  form.reset();
  var gender = document.getElementById('nc-gender');
  if (gender) gender.value = 'F';
}

function saveNewClientFromModal() {
  var fullName = valOf('nc-full-name');
  var upid = valOf('nc-upid');
  var gender = valOf('nc-gender');
  var ageVal = valOf('nc-age');
  var dob = valOf('nc-dob');
  var phone = valOf('nc-phone');
  var addressLine = valOf('nc-address');
  var district = valOf('nc-district');
  var sector = valOf('nc-sector');
  var cell = valOf('nc-cell');
  var village = valOf('nc-village');
  var maritalStatus = valOf('nc-marital-status');
  var educationLevel = valOf('nc-education-level');
  var profession = valOf('nc-profession');

  if (!fullName) {
    showToast('Please enter the full name.', 'error');
    var fullNameEl = document.getElementById('nc-full-name');
    if (fullNameEl) fullNameEl.focus();
    return;
  }
  if (!upid) {
    showToast('Please enter the UPID or patient ID.', 'error');
    var upidEl = document.getElementById('nc-upid');
    if (upidEl) upidEl.focus();
    return;
  }
  if (typeof FP_CLIENTS !== 'undefined' && FP_CLIENTS.some(function(c){ return String(c.id).toLowerCase() === upid.toLowerCase(); })) {
    showToast('This UPID / patient ID already exists in the FP List.', 'error');
    var upidEl = document.getElementById('nc-upid');
    if (upidEl) upidEl.focus();
    return;
  }

  var age = '';
  if (ageVal) age = parseInt(ageVal, 10);
  if ((!age || isNaN(age)) && dob) age = computeAgeFromDob(dob);
  if (!age || isNaN(age)) age = '-';

  var composedAddress = [addressLine, district, sector, cell, village].filter(Boolean).join(', ');
  var today = fpLocalISO();

  var newClient = {
    id: upid,
    name: fullName,
    age: age,
    sex: gender || '',
    phone: phone || '-',
    address: composedAddress || '-',
    method: 'unassigned',
    methodLabel: 'Not yet assigned',
    enrolled: today,
    lastVisit: '-',
    nextVisit: '-',
    status: 'Active',
    dob: dob || '',
    addressLine: addressLine || '',
    district: district || '',
    sector: sector || '',
    cell: cell || '',
    village: village || '',
    maritalStatus: maritalStatus || '',
    educationLevel: educationLevel || '',
    profession: profession || ''
  };

  FP_CLIENTS.unshift(newClient);

  // Reset the table view so the just-added client is immediately visible
  FPL_STATE.method = 'all';
  FPL_STATE.status = 'all';
  FPL_STATE.sort = 'name';
  FPL_STATE.search = upid;
  FPL_STATE.page = 1;

  syncFpListControlsFromState();
  renderFpListPage();
  syncFpListControlsFromState();
  closeNewClientModal();
  showToast('Client ' + fullName + ' registered and added to the FP List.', 'success');
}

/* One search rule for the three lists (registry, No method yet, Unfinished): name, patient code (#6834 /
   6834, matched from its start), UPID, phone, address. */
function fplMatches(c, q) {
  var search = fplNorm(q);
  if (!search) return true;
  var codeOnly = /^#?\d+$/.test(search);
  search = search.replace(/^#/, '');
  if (codeOnly && c.patientId != null && String(c.patientId).indexOf(search) === 0) return true;
  return fplNorm(c.name).indexOf(search) > -1 || fplNorm(c.id).indexOf(search) > -1 ||
         fplNorm(c.phone).indexOf(search) > -1 || fplNorm(c.address).indexOf(search) > -1;
}

/* Search box of the No method yet / Unfinished panels: wired once, re-renders its panel */
var FPL_PANEL_SEARCH = { nomethod: '', unfinished: '' };
/* 28 Nov 2026: these two lists are paged like the registry (10 / 25 / 50 a page) instead of drawing every client */
var FPL_PANEL_PAGE = { nomethod: { page: 1, size: 10 }, unfinished: { page: 1, size: 10 } };
function fplWirePanelSearch(key, render) {
  var i = document.getElementById('fpl-' + key + '-search');
  var b = document.getElementById('fpl-' + key + '-search-clear');
  var ps = document.getElementById('fpl-' + key + '-pagesize');
  if (ps && ps.dataset.psBound !== '1') {
    ps.dataset.psBound = '1';
    ps.addEventListener('change', function () { FPL_PANEL_PAGE[key].size = parseInt(ps.value, 10) || 10; FPL_PANEL_PAGE[key].page = 1; render(); });
  }
  if (!i || i.dataset.psBound === '1') return;
  i.dataset.psBound = '1';
  var sync = function () { if (b) b.hidden = !i.value; };
  i.addEventListener('input', function () { FPL_PANEL_SEARCH[key] = i.value; FPL_PANEL_PAGE[key].page = 1; sync(); render(); });
  i.addEventListener('keydown', function (e) { if (e.key === 'Escape' && i.value) { i.value = ''; i.dispatchEvent(new Event('input')); } });
  if (b) b.addEventListener('click', function () { i.value = ''; i.dispatchEvent(new Event('input')); i.focus(); });
  sync();
}

/* The page of `rows` to draw, and the pager + "Showing a-b of n" under the panel */
function fplPanelPage(key, rows, render) {
  var st = FPL_PANEL_PAGE[key];
  var total = rows.length;
  var pages = Math.max(1, Math.ceil(total / st.size));
  if (st.page > pages) st.page = pages;
  var start = (st.page - 1) * st.size;
  var slice = rows.slice(start, start + st.size);
  var range = document.getElementById('fpl-' + key + '-range');
  if (range) range.textContent = total ? 'Showing ' + (start + 1) + '-' + (start + slice.length) + ' of ' + total : '';
  var pager = document.getElementById('fpl-' + key + '-pager');
  if (pager) {
    pager.innerHTML = '';
    var mk = function (label, page, disabled, active) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = label;
      if (active) b.classList.add('active');
      if (disabled) b.disabled = true; else b.addEventListener('click', function () { st.page = page; render(); });
      pager.appendChild(b);
    };
    var gap = function () { var sp = document.createElement('span'); sp.className = 'pager-gap'; sp.textContent = '...'; pager.appendChild(sp); };
    if (pages > 1) {
      mk('‹', Math.max(1, st.page - 1), st.page === 1);
      var shown = {};
      [1, pages, st.page - 1, st.page, st.page + 1].forEach(function (n) { if (n >= 1 && n <= pages) shown[n] = true; });
      var last = 0;
      Object.keys(shown).map(Number).sort(function (a, b) { return a - b; }).forEach(function (n) {
        if (last && n - last > 1) gap();
        mk(String(n), n, false, n === st.page);
        last = n;
      });
      mk('›', Math.min(pages, st.page + 1), st.page === pages);
    }
  }
  return slice;
}

function fplSyncSearchClear() {
  var i = document.getElementById('fpl-search');
  var b = document.getElementById('fpl-search-clear');
  if (i && b) b.hidden = !i.value;
}

function syncFpListControlsFromState() {
  var search = document.getElementById('fpl-search');
  var method = document.getElementById('fpl-method');
  var status = document.getElementById('fpl-status');
  if (search) search.value = FPL_STATE.search || '';
  fplSyncSearchClear();
  if (method) method.value = FPL_STATE.method || 'all';
  if (status) status.value = FPL_STATE.status || 'all';
  if (typeof applyActiveCard === 'function') applyActiveCard();
}

function valOf(id) {
  var el = document.getElementById(id);
  return el ? String(el.value || '').trim() : '';
}

function computeAgeFromDob(dob) {
  var birth = new Date(dob);
  if (String(birth) === 'Invalid Date') return '';
  var now = new Date();
  var age = now.getFullYear() - birth.getFullYear();
  var m = now.getMonth() - birth.getMonth();
  if (m < 0 || (m === 0 && now.getDate() < birth.getDate())) age--;
  return age > 0 ? age : '';
}


/* Deep-link entry point: open the registry pre-filtered on a method. */
function fplGoto(methodKey) {
  FPL_STATE.method = methodKey || 'all';
  FPL_STATE.page = 1;
  var sel = document.getElementById('fpl-method');
  if (sel) sel.value = FPL_STATE.method;
  if (typeof applyActiveCard === 'function') applyActiveCard();
  renderClientTable();
}
window.fplGoto = fplGoto;
