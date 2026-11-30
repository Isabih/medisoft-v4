/* =============================================================================
   fp-registrations.js - "FP Registrations" page
   -----------------------------------------------------------------------------
   Lists the clients registered from inside the FP module (FP List > New Client
   > Register new patient), the way the NCD module's Screenings page lists its
   screenings: clickable summary cards that filter the list, a search box,
   status / period filters and client-side pagination.

   Data: api/registry.php  ->  { stats: {...}, rows: [...] }  (fp_registry_clients)
         api/unfinished.php   ->  clients with a consultation started and not completed
   A second row of tags (Pills ... Permanent, Unfinished) counts the registered clients
   by the method their completed consultation chose, like the FP List's tags.
   Each row shows the Medisoft client code (patients.client_id), the client's insurance and a "Start consultation" button
   (fp-link.js): queues her for today (if she is not queued yet) and opens the
   consultation. Clients are created in Medisoft at registration, so there is
   nothing to link; only an older entry that never reached Medisoft shows a
   "Not in Medisoft" badge.
   Markup lives in index.html (#page-fp-registrations); navigation.js calls
   renderFpRegistrationsPage() when the page is shown.
   ============================================================================= */

var FPR_STATE = {
  rows: [], stats: {}, loading: false, error: '',
  card: 'all',        /* all | today | month | Female | Male | <method key> | __unfinished */
  unf: null,          /* patientId -> { visitDate, parts } of registered clients with an unfinished consultation; null = not read yet */
  search: '', status: 'all', days: '',
  page: 1, pageSize: 10
};

function fprNorm(s) {
  return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '');
}
function fprDate(v) {
  if (!v) return '—';
  var d = new Date(String(v).slice(0, 10) + 'T00:00:00');
  if (isNaN(d)) return fpEsc(String(v).slice(0, 10));
  return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}
function fprCell(v) {
  var s = String(v == null ? '' : v).trim();
  return s === '' ? '<span style="color:var(--muted);">&mdash;</span>' : fpEsc(s);
}

function renderFpRegistrationsPage() {
  fprWireControls();
  fprLoad();
  if (typeof fpnLoad === 'function') fpnLoad();
}

function fprLoad() {
  if (FPR_STATE.loading) return;
  if (window.FP_API && FP_API.mode === 'static') {
    FPR_STATE.error = 'This page needs the live Medisoft database - the demo copy has no registrations.';
    fprRender();
    return;
  }
  FPR_STATE.loading = true;
  var body = document.getElementById('fpr-body');
  if (body && !FPR_STATE.rows.length) {
    body.innerHTML = '<tr><td colspan="10" style="padding:26px;text-align:center;color:var(--muted);">Loading registrations…</td></tr>';
  }
  fetch('api/registry.php', { credentials: 'same-origin' })
    .then(function (r) {
      if (r.status === 401 && typeof window.fpSessionExpired === 'function') window.fpSessionExpired();
      return r.json().then(function (j) { return { ok: r.ok && j && j.ok !== false, body: j }; });
    })
    .then(function (res) {
      FPR_STATE.loading = false;
      if (!res.ok) throw new Error((res.body && res.body.error) || 'Could not load the registrations');
      FPR_STATE.rows = (res.body.data && res.body.data.rows) || [];
      FPR_STATE.stats = (res.body.data && res.body.data.stats) || {};
      FPR_STATE.error = '';
      fprRender();
      fprLoadUnfinished();
    })
    .catch(function (e) {
      FPR_STATE.loading = false;
      FPR_STATE.rows = []; FPR_STATE.stats = {};
      FPR_STATE.error = (e && e.message) || 'Could not load the registrations';
      fprRender();
    });
}

/* Registered clients with a consultation that was started and never completed.
   Same question the FP List's Unfinished tag answers (api/unfinished.php), narrowed to
   the clients on this page. */
function fprLoadUnfinished() {
  fetch('api/unfinished.php?limit=200', { credentials: 'same-origin' })
    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j && j.ok !== false, body: j }; }); })
    .then(function (res) {
      if (!res.ok) throw new Error('unfinished unavailable');
      var list = (res.body.data && res.body.data.clients) || [];
      var mine = {};
      FPR_STATE.rows.forEach(function (r) { if (r.patientId) mine[r.patientId] = true; });
      var map = {};
      list.forEach(function (c) {
        if (mine[c.patientId]) map[c.patientId] = { visitDate: c.visitDate || null, parts: c.parts || [] };
      });
      FPR_STATE.unf = map;
      fprRenderCards(); fprRenderTable();
    })
    .catch(function () { FPR_STATE.unf = null; fprRenderCards(); });
}

function fprWireControls() {
  function once(id, ev, fn) {
    var n = document.getElementById(id);
    if (!n || n.dataset.bound === '1') return;
    n.addEventListener(ev, fn); n.dataset.bound = '1';
  }
  once('fpr-search', 'input', function (e) { FPR_STATE.search = e.target.value; FPR_STATE.page = 1; fprRenderTable(); });
  once('fpr-status', 'change', function (e) { FPR_STATE.status = e.target.value; FPR_STATE.page = 1; fprRenderTable(); });
  once('fpr-period', 'change', function (e) { FPR_STATE.days = e.target.value; FPR_STATE.page = 1; fprRenderTable(); });
  once('fpr-pagesize', 'change', function (e) { FPR_STATE.pageSize = parseInt(e.target.value, 10) || 10; FPR_STATE.page = 1; fprRenderTable(); });
  once('open-register-client', 'click', function () {
    var hasId = function () { if (typeof openEnrollPatientModal === 'function') openEnrollPatientModal({ register: true }); };
    if (typeof fpNoIdChoose === 'function') fpNoIdChoose(hasId); else hasId();
  });
}

function fprRender() {
  fprRenderCards();
  fprRenderTable();
}

function fprMethodKeys() {
  return (window.FP_REF && FP_REF.methods ? FP_REF.methods : []).map(function (m) { return m.key; });
}

function fprChip(key, label, count, iconKey, extraClass) {
  var b = document.createElement('button');
  b.type = 'button';
  b.className = 'mstrip-chip' + (extraClass ? ' ' + extraClass : '') + (FPR_STATE.card === key ? ' active' : '');
  b.setAttribute('data-card', key);
  b.innerHTML = (iconKey && typeof fpIcon === 'function' ? '<span class="mstrip-icon">' + fpIcon(iconKey, 15) + '</span>' : '') +
    '<span class="mstrip-name">' + fpEsc(label) + '</span><span class="mstrip-count">' + fpEsc(count) + '</span>';
  b.addEventListener('click', function () {
    FPR_STATE.card = key; FPR_STATE.page = 1;
    fprRenderCards(); fprRenderTable();
  });
  return b;
}

function fprRenderCards() {
  var host = document.getElementById('fpr-cards');
  if (!host) return;
  var s = FPR_STATE.stats || {};
  var cards = [
    ['all', 'All registered', s.total || 0],
    ['today', 'Today', s.today || 0],
    ['month', 'This month', s.this_month || 0],
    ['Female', 'Female', s.female || 0],
    ['Male', 'Male', s.male || 0]
  ];
  host.innerHTML = '';
  cards.forEach(function (c) { host.appendChild(fprChip(c[0], c[1], c[2])); });

  /* Second row: the same method tags as the FP List, counting the registered
     clients whose completed consultation put them on that method, plus the
     started-but-not-finished ones. Counts ignore the search and filters, like the
     cards above, and agree with the list once a tag is clicked. */
  var mh = document.getElementById('fpr-method-cards');
  if (!mh) return;
  var counts = {};
  fprMethodKeys().forEach(function (k) { counts[k] = 0; });
  FPR_STATE.rows.forEach(function (r) { if (counts[r.method] != null) counts[r.method]++; });
  mh.innerHTML = '';
  (window.FP_REF && FP_REF.methods ? FP_REF.methods : []).forEach(function (m) {
    mh.appendChild(fprChip(m.key, m.name, counts[m.key] || 0, m.iconKey || 'users'));
  });
  var unfN = FPR_STATE.unf === null ? '-' : Object.keys(FPR_STATE.unf).length;
  mh.appendChild(fprChip('__unfinished', 'Unfinished', unfN, 'clock', 'mstrip-unfinished'));
}

function fprFiltered() {
  var today = fpLocalISO();
  var monthStart = today.slice(0, 8) + '01';
  var search = fprNorm(FPR_STATE.search);
  var minDate = '';
  if (FPR_STATE.days) {
    var d = new Date(); d.setDate(d.getDate() - (parseInt(FPR_STATE.days, 10) - 1));
    minDate = fpLocalISO(d);
  }
  return FPR_STATE.rows.filter(function (r) {
    var en = String(r.enrolled || '').slice(0, 10);
    if (FPR_STATE.card === 'today' && en !== today) return false;
    if (FPR_STATE.card === 'month' && en < monthStart) return false;
    if ((FPR_STATE.card === 'Female' || FPR_STATE.card === 'Male') && r.sex !== FPR_STATE.card) return false;
    if (fprMethodKeys().indexOf(FPR_STATE.card) !== -1 && r.method !== FPR_STATE.card) return false;
    if (FPR_STATE.card === '__unfinished' && !(FPR_STATE.unf && r.patientId && FPR_STATE.unf[r.patientId])) return false;
    if (FPR_STATE.status !== 'all' && r.status !== FPR_STATE.status) return false;
    if (minDate && en < minDate) return false;
    if (search) {
      var hay = fprNorm([r.name, r.clientCode, r.patientClientId, r.phone, r.upid, r.nationalId, r.passportNo, r.otherId, r.address].join(' '));
      if (hay.indexOf(search) === -1) return false;
    }
    return true;
  });
}

function fprRenderTable() {
  var tbody = document.getElementById('fpr-body');
  if (!tbody) return;

  if (FPR_STATE.error) {
    tbody.innerHTML = '<tr><td colspan="10" style="padding:30px;text-align:center;color:var(--danger);">' +
      'Could not load the registrations: ' + fpEsc(FPR_STATE.error) + '</td></tr>';
    fprSummary(0, 0, 0); fprPager(1);
    return;
  }

  var rows = fprFiltered();
  var total = rows.length;
  var pages = Math.max(1, Math.ceil(total / FPR_STATE.pageSize));
  if (FPR_STATE.page > pages) FPR_STATE.page = pages;
  var start = (FPR_STATE.page - 1) * FPR_STATE.pageSize;
  var slice = rows.slice(start, start + FPR_STATE.pageSize);

  if (!slice.length) {
    tbody.innerHTML = (typeof fpEmptyRow === 'function')
      ? fpEmptyRow(10, 'users', FPR_STATE.rows.length ? 'No registrations match the current filters' : 'No clients registered yet',
          FPR_STATE.rows.length ? 'Reset the search or pick a different card.' : 'Use "Register new client" to add the first one.')
      : '<tr><td colspan="10" style="padding:26px;text-align:center;color:var(--muted);">No clients</td></tr>';
  } else {
    tbody.innerHTML = slice.map(fprRowHtml).join('');
    Array.prototype.forEach.call(tbody.querySelectorAll('.fpr-start'), function (btn) {
      btn.addEventListener('click', function () {
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var row = FPR_STATE.rows.filter(function (x) { return x.id === id; })[0];
        if (row && window.FPLink) FPLink.start(row, btn);
      });
    });
    /* "Continue consultation": reopen the abandoned visit on ITS day (the saved
       answers are stored against that date), as the FP List's Unfinished list does. */
    Array.prototype.forEach.call(tbody.querySelectorAll('.fpr-continue'), function (btn) {
      btn.addEventListener('click', function () {
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var row = FPR_STATE.rows.filter(function (x) { return x.id === id; })[0];
        var u = row && FPR_STATE.unf && FPR_STATE.unf[row.patientId];
        if (row && u && typeof openConsultationFor === 'function') {
          openConsultationFor({ patientId: row.patientId, upid: row.upid || ('PID-' + row.patientId), name: row.name,
                                age: row.age, sex: row.sex, contact: row.phone, consultDate: u.visitDate || null });
        }
      });
    });
  }
  fprSummary(start, slice.length, total);
  fprPager(pages);
}

function fprRowHtml(r) {
  var idLine = r.nationalId || r.passportNo || r.otherId || '';
  var idLabel = r.nationalId ? 'NID' : (r.passportNo ? 'Passport' : 'Other ID');
  var statusCls = r.status === 'Discharged' ? 'b-discont' : 'b-active';
  var unfinished = !!(FPR_STATE.unf && r.patientId && FPR_STATE.unf[r.patientId]);
  var ini = String(r.name || '').split(/\s+/).filter(Boolean).slice(0, 2)
    .map(function (w) { return w[0].toUpperCase(); }).join('') || '?';
  return '<tr>' +
    '<td>' + fprDate(r.enrolled) + '</td>' +
    '<td><div class="pat"><div class="ava">' + fpEsc(ini) + '</div><div class="info">' +
      '<div class="name">' + fpEsc(r.name) + '</div><div class="id">' + fpEsc(r.clientCode) + '</div></div></div></td>' +
    '<td>' + fprCell(r.patientClientId) + '</td>' +
    '<td>' + fprCell(r.age) + '</td>' +
    '<td>' + fprCell(r.sex) + '</td>' +
    '<td>' + (idLine ? fpEsc(idLabel) + ' ' + fpEsc(idLine) : '<span style="color:var(--muted);">&mdash;</span>') +
      '<div class="rgp-sub' + (r.upidTemporary ? ' rgp-upid-temp' : '') + '">UPID ' + fprCell(r.upid) + (r.upidTemporary ? ' (temporary)' : '') + '</div></td>' +
    '<td>' + fprCell(r.phone) + '</td>' +
    '<td>' + fprCell(r.address) + '</td>' +
    '<td><span class="badge ' + statusCls + '">' + fpEsc(r.status) + '</span> ' + fprLinkBadge(r) + fprMethodBadge(r) + '</td>' +
    '<td>' + (unfinished && FPR_STATE.card === '__unfinished'
      ? '<button type="button" class="btn btn-sm btn-blue fpr-continue" data-id="' + r.id + '">Continue consultation</button>'
      : '<button type="button" class="btn btn-sm btn-blue fpr-start" data-id="' + r.id + '">Start consultation</button>') + '</td>' +
  '</tr>';
}

/* insurance name under the status; an older entry that never reached Medisoft is flagged */
function fprLinkBadge(r) {
  if (!r.linked) return '<span class="lk-badge off" title="Registered before the full Medisoft registration existed - register the client again with the full form to complete it">Not in Medisoft</span>';
  if (r.insurance) return '<span class="lk-badge ok" title="Medisoft patient #' + fpEsc(r.patientId) + '">' + fpEsc(r.insurance) + '</span>';
  return '';
}

/* the client's method once a consultation has been completed, and a flag when one is still open */
function fprMethodBadge(r) {
  var out = '';
  if (r.method) {
    var m = (window.FP_REF && FP_REF.methods ? FP_REF.methods : []).filter(function (x) { return x.key === r.method; })[0];
    out += ' <span class="lk-badge info" title="Method from the last completed consultation">' + fpEsc(r.methodLabel || (m ? m.name : r.method)) + '</span>';
  }
  if (FPR_STATE.unf && r.patientId && FPR_STATE.unf[r.patientId]) {
    out += ' <span class="lk-badge warn" title="A consultation was started and not completed">Unfinished</span>';
  }
  return out;
}

function fprSummary(start, shown, total) {
  var s = document.getElementById('fpr-summary');
  if (!s) return;
  s.textContent = total === 0
    ? 'Showing 0 of 0 clients'
    : 'Showing ' + (start + 1) + '-' + (start + shown) + ' of ' + total + ' clients';
}

function fprPager(pages) {
  var pager = document.getElementById('fpr-pager');
  if (!pager) return;
  pager.innerHTML = '';
  function mk(label, page, disabled, active) {
    var b = document.createElement('button');
    b.textContent = label;
    if (active) b.classList.add('active');
    if (disabled) b.disabled = true;
    b.addEventListener('click', function () { FPR_STATE.page = page; fprRenderTable(); });
    return b;
  }
  pager.appendChild(mk('‹', Math.max(1, FPR_STATE.page - 1), FPR_STATE.page === 1));
  for (var i = 1; i <= pages; i++) pager.appendChild(mk(String(i), i, false, i === FPR_STATE.page));
  pager.appendChild(mk('›', Math.min(pages, FPR_STATE.page + 1), FPR_STATE.page === pages));
}

window.renderFpRegistrationsPage = renderFpRegistrationsPage;
