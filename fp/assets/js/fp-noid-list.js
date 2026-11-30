/* =============================================================================
   fp-noid-list.js - "FP List (No ID)" page
   -----------------------------------------------------------------------------
   The FP List counterpart for clients registered WITHOUT an ID document
   (table fp_no_id_clients, api/noid.php): summary cards, search, reason / status
   filters, sort, pagination, and per-client Edit, Start consultation (api/noid.php action=start) and, for a
   discharged client, Reactivate.
   Markup: #page-fp-noid in index.html; navigation.js calls renderFpNoIdPage().
   Uses fpnApi / FPN_REASONS / fpNoIdForm from fp-noid.js.
   ============================================================================= */

var FPNL = { rows: [], card: 'all', method: 'all', search: '', reason: 'all', status: 'all', sort: 'name', page: 1, pageSize: 10, loaded: false };

function fpnlAge(r) { return r.age == null ? -1 : r.age; }

function renderFpNoIdPage() {
  fpnlWire();
  fpnlLoad();
}

function fpnlLoad() {
  var body = document.getElementById('fpnl-body');
  if (!body) return;
  fpnApi('GET', 'noid.php').then(function (d) {
    FPNL.rows = d.rows || []; FPNL.loaded = true;
    fpnlRender();
  }).catch(function (ex) {
    body.innerHTML = '<tr><td colspan="10" style="padding:20px;text-align:center;color:var(--muted);">' + fpEsc(ex.message) + '</td></tr>';
  });
}

function fpnlWire() {
  function once(id, ev, fn) {
    var n = document.getElementById(id);
    if (!n || n.dataset.bound === '1') return;
    n.addEventListener(ev, fn); n.dataset.bound = '1';
  }
  var sel = document.getElementById('fpnl-reason');
  if (sel && !sel.options.length) {
    sel.innerHTML = '<option value="all">Why no ID: All</option>' + FPN_REASONS.map(function (r) {
      return '<option value="' + r[0] + '">' + fpEsc(r[1].split(' - ')[0]) + '</option>';
    }).join('');
  }
  once('fpnl-search', 'input', function (e) { FPNL.search = e.target.value; FPNL.page = 1; fpnlRender(); });
  once('fpnl-reason', 'change', function (e) { FPNL.reason = e.target.value; FPNL.page = 1; fpnlRender(); });
  once('fpnl-status', 'change', function (e) { FPNL.status = e.target.value; FPNL.page = 1; fpnlRender(); });
  once('fpnl-sort', 'change', function (e) { FPNL.sort = e.target.value; fpnlRender(); });
  once('fpnl-pagesize', 'change', function (e) { FPNL.pageSize = parseInt(e.target.value, 10) || 10; FPNL.page = 1; fpnlRender(); });
  once('fpnl-new', 'click', function () { fpNoIdForm(); });
}

function fpnlNorm(s) {
  return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '');
}

function fpnlCardMatch(r) {
  var today = new Date().toISOString().slice(0, 10), month = today.slice(0, 7);
  switch (FPNL.card) {
    case 'today': return r.registered === today;
    case 'month': return String(r.registered).slice(0, 7) === month;
    case 'Female': case 'Male': return r.sex === FPNL.card;
    case 'Active': case 'Discharged': return r.status === FPNL.card;
    default: return true;
  }
}

function fpnlMethodName(key) {
  var m = fpnMethods().filter(function (x) { return x.key === key; })[0];
  return m ? m.name : (key || '');
}

/* Second row of tags: the FP methods, like the FP List (counts ignore the search and filters) */
function fpnlRenderMethods() {
  var host = document.getElementById('fpnl-method-cards');
  if (!host) return;
  var counts = {}, none = 0;
  FPNL.rows.forEach(function (r) { if (r.method) counts[r.method] = (counts[r.method] || 0) + 1; else none++; });
  var tags = [['all', 'All Clients', FPNL.rows.length, 'users']];
  fpnMethods().forEach(function (m) { tags.push([m.key, m.name, counts[m.key] || 0, m.iconKey || 'users']); });
  tags.push(['__none', 'No method yet', none, 'clock']);
  host.innerHTML = '';
  tags.forEach(function (c) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'mstrip-chip' + (c[0] === '__none' ? ' mstrip-nomethod' : '') + (FPNL.method === c[0] ? ' active' : '');
    b.innerHTML = (typeof fpIcon === 'function' ? '<span class="mstrip-icon">' + fpIcon(c[3], 15) + '</span>' : '') +
      '<span class="mstrip-name">' + fpEsc(c[1]) + '</span><span class="mstrip-count">' + c[2] + '</span>';
    b.addEventListener('click', function () { FPNL.method = c[0]; FPNL.page = 1; fpnlRender(); });
    host.appendChild(b);
  });
}

function fpnlRenderCards() {
  var host = document.getElementById('fpnl-cards');
  if (!host) return;
  var today = new Date().toISOString().slice(0, 10), month = today.slice(0, 7), n = FPNL.rows;
  var cards = [
    ['all', 'All', n.length],
    ['today', 'Today', n.filter(function (r) { return r.registered === today; }).length],
    ['month', 'This month', n.filter(function (r) { return String(r.registered).slice(0, 7) === month; }).length],
    ['Female', 'Female', n.filter(function (r) { return r.sex === 'Female'; }).length],
    ['Male', 'Male', n.filter(function (r) { return r.sex === 'Male'; }).length],
    ['Active', 'Active', n.filter(function (r) { return r.status === 'Active'; }).length],
    ['Discharged', 'Discharged', n.filter(function (r) { return r.status === 'Discharged'; }).length]
  ];
  host.innerHTML = '';
  cards.forEach(function (c) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'mstrip-chip' + (FPNL.card === c[0] ? ' active' : '');
    b.innerHTML = '<span class="mstrip-name">' + fpEsc(c[1]) + '</span><span class="mstrip-count">' + c[2] + '</span>';
    b.addEventListener('click', function () { FPNL.card = c[0]; FPNL.page = 1; fpnlRender(); });
    host.appendChild(b);
  });
}

function fpnlRender() {
  fpnlRenderCards();
  fpnlRenderMethods();
  var body = document.getElementById('fpnl-body');
  if (!body) return;
  var reasonName = {};
  FPN_REASONS.forEach(function (r) { reasonName[r[0]] = r[1].split(' - ')[0]; });
  var q = fpnlNorm(FPNL.search);
  var rows = FPNL.rows.filter(function (r) {
    if (!fpnlCardMatch(r)) return false;
    if (FPNL.method === '__none' ? !!r.method : (FPNL.method !== 'all' && r.method !== FPNL.method)) return false;
    if (FPNL.reason !== 'all' && r.reason !== FPNL.reason) return false;
    if (FPNL.status !== 'all' && r.status !== FPNL.status) return false;
    if (q && fpnlNorm([r.name, r.clientCode, r.phone, r.address].join(' ')).indexOf(q) < 0) return false;
    return true;
  });
  rows.sort(function (a, b) {
    if (FPNL.sort === 'age') return fpnlAge(b) - fpnlAge(a);
    if (FPNL.sort === 'registered') return String(b.registered).localeCompare(String(a.registered)) || b.id - a.id;
    return String(a.name).localeCompare(String(b.name));
  });

  var pages = Math.max(1, Math.ceil(rows.length / FPNL.pageSize));
  if (FPNL.page > pages) FPNL.page = pages;
  var start = (FPNL.page - 1) * FPNL.pageSize, shown = rows.slice(start, start + FPNL.pageSize);
  var sum = document.getElementById('fpnl-summary');
  if (sum) sum.textContent = rows.length ? 'Showing ' + (start + 1) + '-' + (start + shown.length) + ' of ' + rows.length + ' clients' : 'Showing 0 of 0 clients';

  if (!shown.length) {
    body.innerHTML = '<tr><td colspan="10" style="padding:22px;text-align:center;color:var(--muted);">' +
      (FPNL.loaded ? 'No clients without ID match.' : 'Loading…') + '</td></tr>';
  } else {
    body.innerHTML = shown.map(function (r) {
      var disch = r.status === 'Discharged';
      return '<tr><td><b>' + fpEsc(r.name) + '</b><div style="color:var(--muted);font-size:12px;">' + fpEsc(r.clientCode) + '</div></td>' +
        '<td>' + fprCell(r.age) + '</td><td>' + fpEsc(r.sex) + '</td>' +
        '<td>' + (r.method ? '<span class="lk-badge info">' + fpEsc(fpnlMethodName(r.method)) + '</span>' : '<span style="color:var(--muted);">&mdash;</span>') + '</td>' +
        '<td>' + fprCell(r.phone) + '</td>' +
        '<td>' + fpEsc(reasonName[r.reason] || r.reason) + '</td><td>' + fprCell(r.address) + '</td>' +
        '<td>' + fprDate(r.registered) + '</td>' +
        '<td><span class="badge ' + (disch ? 'b-discont' : 'b-active') + '">' + fpEsc(r.status) + '</span></td>' +
        '<td style="white-space:nowrap;">' +
        '<button class="btn btn-sm btn-blue" data-fpnl-edit="' + r.id + '" type="button">Edit</button> ' +
        (disch
          ? '<button class="btn btn-sm" data-fpnl-status="' + r.id + '" data-to="Active" type="button">Reactivate</button>'
          : '<button class="btn btn-sm btn-blue" data-fpnl-start="' + r.id + '" type="button">Start consultation</button>') +
        '</td></tr>';
    }).join('');
  }

  var pager = document.getElementById('fpnl-pager');
  if (pager) {
    pager.innerHTML = '';
    var mk = function (label, page, disabled, active) {
      var b = document.createElement('button');
      b.textContent = label;
      if (active) b.classList.add('active');
      if (disabled) b.disabled = true;
      b.addEventListener('click', function () { FPNL.page = page; fpnlRender(); });
      pager.appendChild(b);
    };
    mk('‹', Math.max(1, FPNL.page - 1), FPNL.page === 1);
    for (var i = 1; i <= pages; i++) mk(String(i), i, false, i === FPNL.page);
    mk('›', Math.min(pages, FPNL.page + 1), FPNL.page === pages);
  }
}

/* Start consultation - same rules as the other FP lists: the client gets a Medisoft patient on the first start,
   is put in today's FP queue if not queued yet, and the consultation opens (api/noid.php action=start). */
function fpnlStart(id, btn) {
  btn.disabled = true; var label = btn.textContent; btn.textContent = 'Opening…';
  var done = function () { btn.disabled = false; btn.textContent = label; };
  fpnApi('POST', 'noid.php', { action: 'start', id: id }).then(function (c) {
    done();
    var q = c.queue || {};
    if (typeof showToast === 'function') {
      showToast(c.name + (q.queued ? ' added to today\'s FP queue (#' + q.token + ').' : ' is already in today\'s FP queue (#' + q.token + ').'), 'success');
    }
    fpnlLoad();
    if (typeof openConsultationFor === 'function') {
      openConsultationFor({ patientId: c.patientId, upid: c.upid, name: c.name, age: c.age, sex: c.sex, contact: c.contact, visitCode: c.visitCode });
    }
  }).catch(function (ex) {
    done();
    if (typeof showToast === 'function') showToast(ex.message || 'Could not start the consultation.', 'error'); else window.alert(ex.message);
  });
}

document.addEventListener('click', function (e) {
  var sc = e.target.closest('[data-fpnl-start]');
  if (sc) { fpnlStart(parseInt(sc.getAttribute('data-fpnl-start'), 10), sc); return; }
  var ed = e.target.closest('[data-fpnl-edit]');
  if (ed) {
    var id = parseInt(ed.getAttribute('data-fpnl-edit'), 10);
    var row = FPNL.rows.filter(function (r) { return r.id === id; })[0];
    if (row) fpNoIdForm(row);
    return;
  }
  var st = e.target.closest('[data-fpnl-status]');
  if (st) {
    var sid = parseInt(st.getAttribute('data-fpnl-status'), 10), to = st.getAttribute('data-to');
    var who = (FPNL.rows.filter(function (r) { return r.id === sid; })[0] || {}).name || 'this client';
    if (!window.confirm((to === 'Discharged' ? 'Discharge ' : 'Reactivate ') + who + '?')) return;
    st.disabled = true;
    fpnApi('POST', 'noid.php', { action: 'status', id: sid, status: to }).then(function () {
      if (typeof showToast === 'function') showToast(who + (to === 'Discharged' ? ' discharged.' : ' reactivated.'), 'success');
      fpnlLoad();
      if (typeof fpnLoad === 'function') fpnLoad();
    }).catch(function (ex) { st.disabled = false; window.alert(ex.message); });
  }
});

window.renderFpNoIdPage = renderFpNoIdPage;
window.fpnlLoad = fpnlLoad;
