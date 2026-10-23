/* =============================================================================
   list.js - the Eye-care List (api/list.php)
   -----------------------------------------------------------------------------
   Every client seen in Eye-care on any date, with paging, search, sort and clickable summary cards that filter the list
   (same page as the FP Client List). Paging, search and sorting are done on the server; the cards describe the whole list
   whatever the filter or the search says. "Start consultation" puts the client in today's Eye-care queue when needed
   (after asking) and opens the consultation (eyStartConsultation, picker.js).
   ============================================================================= */

var EYL = { filter: 'all', q: '', sort: 'lastVisit', dir: 'desc', page: 1, size: 10, data: null, loading: false, error: null, seq: 0 };

var EYL_CARDS = [
  ['all', 'All clients', 'total', 'users'], ['month', 'Seen this month', 'month', 'calendar'], ['new', 'New this month', 'new', 'user-plus'],
  ['booked', 'Next appointment booked', 'booked', 'clock'], ['overdue', 'Appointment overdue', 'overdue', 'alert'], ['campaign', 'Seen in a campaign', 'campaign', 'eye']
];

function eylCtx(c) { return c === 1 ? 'Campaign' : (c === 2 ? 'Regular' : null); }

function eylPaintCards() {
  var host = document.getElementById('eyl-cards'); if (!host) return;
  var c = (EYL.data && EYL.data.cards) || {};
  host.innerHTML = EYL_CARDS.map(function (k) {
    var v = EYL.data ? eyNum(c[k[2]]) : '–';
    return '<button type="button" class="mstrip-chip' + (EYL.filter === k[0] ? ' active' : '') + (k[0] === 'overdue' ? ' ap-kpi danger' : '') + '" data-card="' + k[0] + '">' +
      '<span class="mstrip-icon">' + eyIcon(k[3], 15) + '</span><span class="mstrip-name">' + eyEsc(k[1]) + '</span><span class="mstrip-count">' + v + '</span></button>';
  }).join('');
}

function eylPaint() {
  eylPaintCards();
  var body = document.getElementById('eyl-body'), d = EYL.data;
  var sum = document.getElementById('eyl-summary');
  var notice = document.getElementById('eyl-notice');
  var msgs = [];
  if (EYL.error) msgs.push(['is-err', 'The list could not be loaded: ' + eyEsc(EYL.error) + '.']);
  if (d && !d.appointments) msgs.push(['', 'The appointment book is not installed on this database yet, so the appointment columns stay empty. Open <b>eye/db/migrate.php</b> and apply migration 003.']);
  if (d && !d.installed) msgs.push(['', 'The Eye-care eye record tables are not installed on this database yet.']);
  notice.className = 'ey-notice' + (msgs.length ? ' ' + msgs[0][0] : ' hidden');
  notice.innerHTML = msgs.map(function (m) { return m[1]; }).join('<br>');

  if (EYL.loading && !d) { body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-title">Loading the list...</div></div></td></tr>'; return; }
  if (EYL.error || !d) { body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-title">Nothing to show</div><div class="empty-hint">Press Refresh to try again.</div></div></td></tr>'; sum.textContent = '-'; document.getElementById('eyl-pager').innerHTML = ''; return; }

  sum.textContent = d.total + ' client(s)' + (EYL.filter !== 'all' || EYL.q ? ' match' : '');
  var today = eyToday();
  if (!d.rows.length) {
    body.innerHTML = '<tr class="empty-row"><td colspan="8"><div class="empty-state"><div class="empty-icon"><span class="icon" data-icon="users" data-size="22"></span></div>' +
      '<div class="empty-title">' + (d.cards.total ? 'No client matches' : 'No client has been seen in Eye-care yet') + '</div>' +
      '<div class="empty-hint">' + (d.cards.total ? 'Change the card, the search or the filter.' : 'Use "New / search client" to register or find a client.') + '</div></div></td></tr>';
    eyHydrateIcons(body);
  } else {
    body.innerHTML = d.rows.map(function (r) {
      var ctx = eylCtx(r.lastContext);
      var rec = r.lastRecord === 'completed' ? '<span class="badge b-done">Completed</span>' : (r.lastRecord === 'draft' ? '<span class="badge b-waiting">In progress</span>' : '<span class="ey-dash">no eye record</span>');
      var appt = r.overdueSince ? '<span class="badge b-overdue" title="Missed appointment of ' + eyEsc(eyFmtDate(r.overdueSince)) + '">Overdue since ' + eyEsc(eyFmtDate(r.overdueSince)) + '</span>'
        : (r.nextAppt ? '<span class="badge ' + (r.nextAppt === today ? 'b-active' : 'b-neutral') + '">' + eyEsc(eyFmtDate(r.nextAppt)) + '</span>' : '<span class="ey-dash">-</span>');
      return '<tr data-pid="' + r.patientId + '">' +
        '<td><div class="pat"><div class="ava">' + eyEsc(eyInitials(r.name)) + '</div><div class="info"><div class="name">' + eyEsc(r.name) + '</div><div class="id">' + eyEsc(r.upid) + ' · ID ' + r.patientId + '</div></div></div></td>' +
        '<td>' + (r.age == null ? '-' : r.age + ' y') + ' · ' + eyEsc(r.sex) + '</td>' +
        '<td><b>' + r.visits + '</b> <span class="ey-muted">since ' + eyEsc(eyFmtDate(r.firstVisit)) + '</span></td>' +
        '<td>' + eyEsc(eyFmtDate(r.lastVisit)) + '</td>' +
        '<td>' + (ctx ? '<span class="badge ' + (r.lastContext === 1 ? 'b-counsel' : 'b-arrived') + '">' + ctx + '</span> ' : '') + rec + '</td>' +
        '<td>' + appt + '</td>' +
        '<td>' + eyEsc(r.phone || '-') + '</td>' +
        '<td><button class="btn btn-sm btn-blue" type="button" data-start="' + r.patientId + '">Start consultation</button></td></tr>';
    }).join('');
  }
  eylPager(d);
}

function eylPager(d) {
  var pager = document.getElementById('eyl-pager'); pager.innerHTML = '';
  function mk(label, page, disabled, active) {
    var b = document.createElement('button'); b.type = 'button'; b.textContent = label;
    if (active) b.classList.add('active'); if (disabled) b.disabled = true;
    b.addEventListener('click', function () { EYL.page = page; eylLoad(); });
    pager.appendChild(b);
  }
  mk('‹', Math.max(1, d.page - 1), d.page === 1);
  var shown = [];
  for (var i = 1; i <= d.pages; i++) { if (i === 1 || i === d.pages || Math.abs(i - d.page) <= 2) shown.push(i); else if (shown[shown.length - 1] !== '...') shown.push('...'); }
  shown.forEach(function (i) { if (i === '...') { var g = document.createElement('button'); g.className = 'gap'; g.disabled = true; g.textContent = '...'; pager.appendChild(g); } else mk(String(i), i, false, i === d.page); });
  mk('›', Math.min(d.pages, d.page + 1), d.page === d.pages);
  var from = d.total ? (d.page - 1) * d.size + 1 : 0, to = Math.min(d.page * d.size, d.total);
  document.getElementById('eyl-pageinfo').textContent = d.total ? 'Showing ' + from + '-' + to + ' of ' + d.total : 'No results';
}

async function eylLoad() {
  var seq = ++EYL.seq;
  EYL.loading = true; EYL.error = null;
  if (!EYL.data) eylPaint();
  try {
    var d = await EYE_API.list({ q: EYL.q, filter: EYL.filter, sort: EYL.sort, dir: EYL.dir, page: EYL.page, size: EYL.size });
    if (seq !== EYL.seq) return;
    EYL.data = d; EYL.page = d.page;
  } catch (e) {
    if (seq !== EYL.seq) return;
    EYL.data = null; EYL.error = e.message;
  }
  EYL.loading = false;
  eylPaint();
}

function renderEyeList() {
  var s = document.getElementById('eyl-search'); if (s && s.value !== EYL.q) s.value = EYL.q;
  document.getElementById('eyl-sort').value = EYL.sort;
  eylLoad();
}

document.addEventListener('DOMContentLoaded', function () {
  var page = document.getElementById('page-eye-list'); if (!page) return;
  document.getElementById('eyl-cards').addEventListener('click', function (e) {
    var b = e.target.closest('[data-card]'); if (!b) return;
    EYL.filter = b.dataset.card; EYL.page = 1; eylLoad();
  });
  var search = eyDebounce(function () { EYL.page = 1; eylLoad(); }, 280);
  document.getElementById('eyl-search').addEventListener('input', function (e) { EYL.q = e.target.value.trim(); search(); });
  document.getElementById('eyl-sort').addEventListener('change', function (e) {
    EYL.sort = e.target.value; EYL.dir = (EYL.sort === 'name' || EYL.sort === 'nextAppt') ? 'asc' : 'desc'; EYL.page = 1; eylLoad();
  });
  document.getElementById('eyl-pagesize').addEventListener('change', function (e) { EYL.size = parseInt(e.target.value, 10) || 10; EYL.page = 1; eylLoad(); });
  document.getElementById('eyl-refresh').addEventListener('click', function () { eylLoad(); });
  document.getElementById('eyl-body').addEventListener('click', function (e) {
    var b = e.target.closest('[data-start]'); if (!b) return;
    b.disabled = true;
    eyStartConsultation(Number(b.dataset.start)).then(function () { b.disabled = false; }, function () { b.disabled = false; });
  });
});
