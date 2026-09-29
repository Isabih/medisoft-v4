<?php
/**
 * reception/sections/waiting-list.php — THE Waiting List.
 *
 * One shared component, included by every page that offers it:
 *   - Reception -> BILLING -> Waiting List   (reception/index.php)
 *   - Billing   -> Waiting List              (billing/details.php)
 * It renders the whole popup (#waitingListModal, the shared .hz-modal opened
 * by reception/js/reception-modals.js) and runs it. Its button, with the live
 * count, is reception/sections/waiting-list-button.php; its column rules are
 * reception/css/waiting-list.css. Nothing about it is copied per page.
 *
 * Data: the EXISTING queue feed app/api/triage_status.php
 * (TriageStatusModel::getTriageStatusByDateRange) - every clientts token for
 * the date not yet closed (token_end IS NULL), with patient, UPID, service
 * and triage status. Nothing here queries the database or decides who is
 * waiting; search is that endpoint's own `search` parameter.
 *
 * Count (#hzWaitCount): distinct patients (client_id) in TODAY's feed with
 * no search - what this list's "All" chip shows when it opens. On Reception
 * it is read from the request the Triage badge already makes; on a page
 * without that request (Billing) the component asks for the same feed once.
 *
 * The Billing action is a plain link to the existing Billing Details route
 * exactly as Reception already builds it (app/views/new_service.php,
 * app/views/ncds_patients.php, app/views/js/list_patient.js):
 *   detail/details.php?client_id=…&service=…&date=…
 * (forwarded, query string intact, to billing/details.php). URLs are made
 * absolute from the Medisoft root below, because the including pages set
 * different <base> hrefs (Reception: the root; Billing: detail/).
 *
 * Layout: care/worklist.php's worklist (.hz-wl-*) in the shared
 * popup-worklist component (.hz-pwl, reception/css/popup-worklist.css).
 * All ids are prefixed hzWait.
 */

/* Medisoft root as a URL path ("/hie/medisoft/"), computed the same
   directory-independent way reception/index.php computes its <base>. */
$hz_wl_doc  = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$hz_wl_dir  = realpath(__DIR__ . '/../..');
if ($hz_wl_doc && $hz_wl_dir && strpos($hz_wl_dir, $hz_wl_doc) === 0) {
  $hz_wl_root = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', substr($hz_wl_dir, strlen($hz_wl_doc))), '/') . '/';
  if ($hz_wl_root === '//' || $hz_wl_root === '') $hz_wl_root = '/';
} else {
  /* both including pages (reception/index.php, billing/details.php) sit one
     folder below the root - the same fallback reception/index.php uses */
  $hz_wl_up   = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
  $hz_wl_root = ($hz_wl_up === '' || $hz_wl_up === '.') ? '/' : $hz_wl_up . '/';
}
if ($hz_wl_root[0] !== '/') $hz_wl_root = '/' . $hz_wl_root;
?>
<div class="hz-modal" id="waitingListModal" hidden role="dialog" aria-modal="true" aria-labelledby="waitingListModalLabel">
  <div class="hz-modal-box">
    <div class="hz-modal-head">
      <h2 id="waitingListModalLabel">Waiting List</h2>
      <button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
    </div>
    <div class="hz-modal-body hz-pwl-body">
<div class="hz-wait hz-pwl">
  <div class="hz-wl-head">
    <div>
      <div class="hz-wl-sub" id="hzWaitMeta">Patients whose visit is still open</div>
    </div>
    <div class="hz-wl-tools">
      <label class="hz-wl-date">
        <span>Date</span>
        <input type="date" id="hzWaitDate" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
      </label>
      <button type="button" class="hz-btn" id="hzWaitToday">Today</button>
      <button type="button" class="hz-btn hz-btn-primary" id="hzWaitRefresh"><i class="fas fa-sync-alt"></i> Refresh</button>
    </div>
  </div>

  <div class="hz-pwl-filter">
    <span class="hz-pwl-lbl" id="hzWaitSvcLbl">Service</span>
    <div class="hz-wl-bar hz-pwl-svcbar" id="hzWaitSvcBar" role="group" aria-labelledby="hzWaitSvcLbl"></div>
  </div>

  <div class="hz-wl-panel">
    <div class="hz-wl-listhead">
      <span id="hzWaitCaption">Loading&hellip;</span>
      <div class="hz-wl-searchwrap" id="hzWaitSearchWrap">
        <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
        <input type="search" id="hzWaitSearch" class="hz-wl-search" autocomplete="off" spellcheck="false"
               placeholder="Search by name or client code">
        <button type="button" class="hz-wl-clear" id="hzWaitClear" hidden aria-label="Clear search">&times;</button>
      </div>
    </div>
    <div class="hz-pwl-scroll">
      <table class="hz-wl-t hz-wait-t">
        <thead>
          <tr>
            <th class="hz-wl-tok" title="Arrival order for this date">#</th>
            <th>Patient</th>
            <th class="hz-wl-agec">Age</th>
            <th>Service</th>
            <th>Triage</th>
            <th class="hz-wl-waitc">Waiting</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="hzWaitBody">
          <tr><td colspan="7" class="hz-wl-msg">Loading the waiting list&hellip;</td></tr>
        </tbody>
      </table>
    </div>
    <div class="hz-wl-foot" id="hzWaitFoot" hidden></div>
  </div>
</div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var ROOT = <?= json_encode($hz_wl_root) ?>;              // Medisoft root, whatever the page's <base>
  var dateEl = $('hzWaitDate'), search = $('hzWaitSearch'), body = $('hzWaitBody');
  var st = { rows: [], ok: true, svc: '', page: 1, per: 10, q: '', seq: 0 };
  var DASH = '<span class="hz-wl-none">&ndash;</span>';

  function esc(t) {
    return String(t === null || t === undefined ? '' : t).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function today() {
    var n = new Date();
    return n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0');
  }
  function many(n) { return n === 1 ? 'patient' : 'patients'; }
  function patients(list) {
    var seen = {}, n = 0;
    list.forEach(function (r) { var k = String(r.client_id); if (!seen[k]) { seen[k] = 1; n++; } });
    return n;
  }
  /* same display rule TriageStatusModel's sibling ClientController uses: 1 = M */
  function sexOf(s) {
    if (s === null || s === undefined || s === '') return '';
    if (/^[MF]$/i.test(String(s))) return String(s).toUpperCase();
    return String(s) === '1' ? 'M' : 'F';
  }
  /* token_start may be a full datetime or a bare time: read either */
  function startedAt(r) {
    var t = r.token_start ? String(r.token_start) : '';
    if (!t) return null;
    if (/^\d{2}:\d{2}/.test(t)) t = String(r.date).slice(0, 10) + 'T' + t;
    var d = new Date(t.replace(' ', 'T'));
    return isNaN(d.getTime()) ? null : d;
  }
  function svcKey(r) {
    return r.service_id !== null && r.service_id !== undefined && r.service_id !== '' ? 'id:' + r.service_id : 'name:' + (r.service || '');
  }

  /* ---- service chips: from the rows the endpoint returned, patients counted once ---- */
  function drawSvc() {
    var bar = $('hzWaitSvcBar');
    if (!st.ok || !st.rows.length) { bar.innerHTML = ''; return; }
    var by = {}, order = [];
    st.rows.forEach(function (r) {
      var k = svcKey(r);
      if (!by[k]) { by[k] = { k: k, label: r.service || 'No service', rows: [] }; order.push(k); }
      by[k].rows.push(r);
    });
    var list = order.map(function (k) { by[k].n = patients(by[k].rows); return by[k]; })
      .sort(function (a, b) { return b.n - a.n || a.label.localeCompare(b.label); });
    if (st.svc && !by[st.svc]) st.svc = '';
    bar.innerHTML = '<div class="hz-wl-fg" data-g="service">' +
      [{ k: '', label: 'All', n: patients(st.rows) }].concat(list).map(function (x) {
        return '<button type="button" data-svc="' + esc(x.k) + '"' + (st.svc === x.k ? ' class="is-on" aria-pressed="true"' : ' aria-pressed="false"') + '>' +
          (x.k ? '' : '<svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>') +
          '<span>' + esc(x.label) + '</span><b>' + x.n + '</b></button>';
      }).join('') + '</div>';
  }

  function waitCell(r) {
    var at = startedAt(r);
    var clock = at ? String(at.getHours()).padStart(2, '0') + ':' + String(at.getMinutes()).padStart(2, '0') : '';
    if (!at) return DASH;
    if (String(r.date).slice(0, 10) !== today()) return '<span class="hz-wl-time">' + clock + '</span>';
    var mins = Math.floor((Date.now() - at.getTime()) / 60000);
    if (mins < 0) return '<span class="hz-wl-time">' + clock + '</span>';
    var txt = mins < 60 ? mins + 'm' : Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm';
    return '<span class="hz-wl-wait' + (mins >= 120 ? ' is-long' : '') + '">' + txt + '</span><em class="hz-wl-time">' + clock + '</em>';
  }

  function row(r) {
    var done = r.triage_status === 'Completed';
    var sex = sexOf(r.sex);
    var date = String(r.date).slice(0, 10);
    /* the existing Billing Details route, exactly as new_service.php builds it */
    var href = ROOT + 'detail/details.php?client_id=' + encodeURIComponent(r.client_id) +
               '&service=' + encodeURIComponent(r.service_id == null ? '' : r.service_id) +
               '&date=' + encodeURIComponent(date);
    return '<tr class="hz-wl-r">' +
      '<td class="hz-wl-tok"><span class="hz-wl-qn">' + r.n + '</span></td>' +
      '<td class="hz-wl-p"><b>' + esc(r.beneficiary) + '</b><em><span class="hz-wl-code">Code ' + esc(r.client_id) + '</span>' +
        (r.upid ? ' · ' + esc(r.upid) : '') + (sex ? ' · ' + sex : '') + '</em></td>' +
      '<td class="hz-wl-agec">' + (r.age === null || r.age === undefined || r.age === '' ? DASH : esc(r.age) + ' yr') + '</td>' +
      '<td>' + (r.service ? esc(r.service) : DASH) + '</td>' +
      '<td>' + (done ? '<span class="hz-badge hz-badge-success">Completed</span>' : '<span class="hz-badge hz-badge-warning">Pending</span>') + '</td>' +
      '<td class="hz-wl-waitc">' + waitCell(r) + '</td>' +
      '<td class="hz-wl-go"><a class="hz-btn hz-btn-sm hz-btn-primary" href="' + esc(href) + '"' +
        ' aria-label="Billing for ' + esc(r.beneficiary) + '"><i class="fas fa-file-invoice-dollar"></i> Billing</a></td>' +
      '</tr>';
  }

  function drawPager(total, from, to, pages) {
    var foot = $('hzWaitFoot');
    foot.hidden = false;
    var multi = pages > 1 && st.per !== 0;
    var btn = function (p, label, dis, on) {
      return '<button type="button" class="hz-wl-pg' + (on ? ' is-on' : '') + '" data-p="' + p + '"' + (dis ? ' disabled' : '') + '>' + label + '</button>';
    };
    var nums = '', last = 0;
    if (multi) {
      for (var i = 1; i <= pages; i++) {
        if (!(i === 1 || i === pages || Math.abs(i - st.page) <= 1)) continue;
        if (last && i - last > 1) nums += '<span class="hz-wl-gap">…</span>';
        nums += btn(i, i, false, i === st.page);
        last = i;
      }
    }
    foot.innerHTML = '<div class="hz-wl-showing">Showing <b>' + from + '–' + to + '</b> of <b>' + total + '</b></div>' +
      '<div class="hz-wl-pages">' + (multi ? btn(st.page - 1, '← Prev', st.page <= 1) + nums + btn(st.page + 1, 'Next →', st.page >= pages) : '') + '</div>' +
      '<label class="hz-wl-per">Rows <select id="hzWaitPer">' +
      [10, 25, 50, 100].map(function (n) { return '<option value="' + n + '"' + (st.per === n ? ' selected' : '') + '>' + n + '</option>'; }).join('') +
      '<option value="0"' + (st.per === 0 ? ' selected' : '') + '>All</option></select></label>';
  }

  function draw() {
    drawSvc();
    var foot = $('hzWaitFoot'), cap = $('hzWaitCaption'), meta = $('hzWaitMeta');
    var np = patients(st.rows);
    var p = dateEl.value.split('-');
    var when = p.length === 3 ? new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : dateEl.value;
    meta.textContent = when + (st.ok ? ' · ' + (np ? np + ' ' + many(np) + ' waiting' : 'nobody waiting') : '');
    var all = st.rows.filter(function (r) { return !st.svc || svcKey(r) === st.svc; });
    var total = all.length, pShown = patients(all);
    cap.innerHTML = !st.ok ? '' : '<b>' + pShown + '</b> ' + many(pShown) + (total !== pShown ? ' · ' + total + ' visits' : '');
    var empty = !st.ok ? 'The waiting list could not be loaded. Check the connection and refresh. Do not assume nobody is waiting.'
      : !st.rows.length ? (st.q ? 'Nobody waiting matches “' + esc(st.q) + '”.' : 'Nobody is waiting on this date.')
      : !total ? 'Nobody waiting for this service.' : '';
    if (empty) {
      foot.hidden = true; foot.innerHTML = '';
      body.innerHTML = '<tr><td colspan="7" class="hz-wl-msg' + (st.ok ? '' : ' is-err') + '">' + empty + '</td></tr>';
      return;
    }
    var pages = st.per === 0 ? 1 : Math.max(1, Math.ceil(total / st.per));
    st.page = Math.min(Math.max(1, st.page), pages);
    var start = st.per === 0 ? 0 : (st.page - 1) * st.per;
    var shown = st.per === 0 ? all : all.slice(start, start + st.per);
    body.innerHTML = shown.map(row).join('');
    drawPager(total, start + 1, start + shown.length, pages);
  }

  function load() {
    var seq = ++st.seq, d = dateEl.value || today();
    body.innerHTML = '<tr><td colspan="7" class="hz-wl-msg">Loading the waiting list&hellip;</td></tr>';
    $('hzWaitCaption').textContent = 'Loading…';
    $('hzWaitFoot').hidden = true;
    var url = ROOT + 'app/api/triage_status.php?from=' + encodeURIComponent(d) + '&to=' + encodeURIComponent(d) +
              '&search=' + encodeURIComponent(st.q);
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (seq !== st.seq) return;                          // a newer request is on its way
        st.ok = Array.isArray(data);
        /* arrival order: first token first (the endpoint sorts by date only) */
        st.rows = (st.ok ? data : []).slice().sort(function (a, b) {
          var x = startedAt(a), y = startedAt(b);
          return (x ? x.getTime() : 9e15) - (y ? y.getTime() : 9e15);
        });
        st.rows.forEach(function (r, i) { r.n = i + 1; });
        st.page = 1;
        if (d === today() && !st.q) setCount(st.ok ? data : null);   // this IS today's queue: keep the button in step
        draw();
      })
      .catch(function () {
        if (seq !== st.seq) return;
        if (d === today() && !st.q) setCount(null);
        st.ok = false; st.rows = [];
        draw();
      });
  }

  /* ---- the Worklist button's count (#hzWaitCount) ----
     Distinct patients in today's unfiltered feed - the number this list's
     "All" chip shows when the popup opens on today with no search. Fed by:
       1. the page-load request reception/index.php already makes for the
          Triage badge (same endpoint, today, search "") - fromTodayFeed();
       2. this list's own reloads, but only when they ARE that feed (today's
          date, no search): a searched or other-day list is not the queue. */
  var countEl = $('hzWaitCount');
  function setCount(rows) {
    if (!countEl) return;
    if (!Array.isArray(rows)) {                             // never show a stale or invented number
      countEl.textContent = '\u2013';
      countEl.title = 'The waiting list could not be loaded';
      return;
    }
    var n = patients(rows);
    countEl.textContent = n;
    countEl.title = n + ' ' + many(n) + ' waiting today';
  }
  function fetchTodayCount() {
    fetch(ROOT + 'app/api/triage_status.php?from=' + today() + '&to=' + today() + '&search=', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(setCount, function () { setCount(null); });
  }
  /* Reception's Triage badge already requests today's feed (reception/index.php);
     anywhere else the component asks for it itself */
  function refreshCount() {
    if (typeof window.refreshTriagePendingBadge === 'function') window.refreshTriagePendingBadge();
    else fetchTodayCount();
  }
  window.hzWaitingList = {
    fromTodayFeed: function (data, date) {
      /* reception/index.php dates that request in UTC; only a feed for this
         list's (local) today is the same queue - otherwise ask for it once */
      if (date === today()) setCount(data); else fetchTodayCount();
    }
  };
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.refreshTriagePendingBadge !== 'function') fetchTodayCount();
  });

  var timer = null;
  search.addEventListener('input', function () {
    st.q = search.value.trim();
    $('hzWaitClear').hidden = !st.q;
    $('hzWaitSearchWrap').classList.toggle('is-live', !!st.q);
    clearTimeout(timer);
    timer = setTimeout(load, 300);                         // same debounce as the Triage list
  });
  $('hzWaitClear').addEventListener('click', function () { search.value = ''; search.dispatchEvent(new Event('input')); search.focus(); });
  dateEl.addEventListener('change', load);
  $('hzWaitRefresh').addEventListener('click', load);
  $('hzWaitToday').addEventListener('click', function () { dateEl.value = today(); load(); });
  $('hzWaitSvcBar').addEventListener('click', function (e) {
    var b = e.target.closest('button[data-svc]'); if (!b) return;
    st.svc = b.dataset.svc; st.page = 1; draw();
  });
  $('hzWaitFoot').addEventListener('click', function (e) {
    var b = e.target.closest('.hz-wl-pg'); if (!b || b.disabled) return;
    st.page = parseInt(b.dataset.p, 10) || 1; draw();
  });
  $('hzWaitFoot').addEventListener('change', function (e) {
    if (e.target.id !== 'hzWaitPer') return;
    st.per = parseInt(e.target.value, 10); st.page = 1; draw();
  });
  /* fresh list every time the popup is opened (reception-modals.js opens it) */
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-modal-open="#waitingListModal"]')) return;
    load();
    /* if the list reopens on another date or a search, that reload is not
       today's queue - refresh the count from today's feed instead */
    if (dateEl.value !== today() || st.q) refreshCount();
  });
})();
</script>
