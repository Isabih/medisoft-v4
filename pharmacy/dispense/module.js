/* =============================================================================
   module.js: Pharmacy > Dispensing pages (Queue, Dispense, History)
   Data via api/*.php (JSON). Rendering through UI.table / template strings, H.esc on
   everything from the backend. No inline onclick.
   ============================================================================= */
(function () {
  'use strict';
  var CAN = !!window.CAN_DISPENSE, OVERRIDE = !!window.CAN_OVERRIDE;
  var esc = H.esc, fmt = function (v, d) { if (v == null || v === '' || isNaN(v)) return '-'; return H.n(v, d); };

  /* ------------------------------------------------------------ helpers */
  function fail(res, fallback) { UI.toast(fallback || 'Something went wrong', (res && res.error) || '', { type: 'danger' }); }
  function alertRow(ico, cls, title, meta) { return '<div class="alert-row"><span class="ico ' + cls + '"><span class="h-icon" data-icon="' + ico + '"></span></span><div><strong>' + esc(title) + '</strong><span class="meta">' + meta + '</span></div></div>'; }
  function emptyRow(text) { return '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> ' + esc(text) + '</div>'; }
  function statusBadge(s) {
    return s === 'unpaid' ? '<span class="badge b-danger"><span class="dot"></span>Not paid</span>'
         : s === 'waiting' ? '<span class="badge b-waiting"><span class="dot"></span>Waiting</span>'
         : '<span class="badge b-done"><span class="dot"></span>Dispensed</span>';
  }
  function waitBadge(min) {
    if (min === null || min === undefined) return '';
    var cls = min >= 60 ? 'wait-long' : min >= 30 ? 'wait-mid' : 'wait-ok';
    var txt = min < 60 ? min + ' min' : Math.floor(min / 60) + ' h ' + (min % 60 ? (min % 60) + ' min' : '');
    return '<span class="wait-pill ' + cls + '">' + esc(txt.trim()) + '</span>';
  }
  function personCell(r, withStatus) {
    return '<div class="pat"><div class="ava' + (withStatus && r.status === 'unpaid' ? ' unpaid' : withStatus && r.status === 'dispensed' ? ' done' : '') + '">' + esc(H.initials(r.name)) + '</div><div class="info"><div class="name">' + esc(r.name) + (withStatus && r.status === 'unpaid' ? ' <span class="badge b-danger">Not paid</span>' : '') + '</div><div class="id">' + esc(r.client_id) + (r.sex || r.age ? ', ' + esc([r.sex, r.age].filter(Boolean).join(' ')) : '') + '</div></div></div>';
  }
  function gate() {
    if (CAN) return;
    document.querySelectorAll('[data-need-dispense]').forEach(function (b) { b.disabled = true; b.title = 'Your role can look but not dispense'; });
  }

  /* 2026-09-28: lazy trigger for the daily RMS auto-sync catch-up (consumption + stock levels).
     Pharmacists log in straight into Dispensing and may rarely open Stock's own RMS > Sync panel,
     which used to be the only place this ever fired from - see receive-rms.js's autoTick() for the
     Stock-side twin. Fires once per page load; self-throttled server side
     (rms_auto_tick() in _rms_sync_lib.php only actually runs a sync once an hour, and only when
     automatic sync is switched on), so this is safe and cheap to call unconditionally. */
  Api.get('rms_auto_tick', {}, { silent: true }).then(function (r) {
    if (r.ok && r.data && r.data.ran) UI.toast('RMS sync ran', r.data.summary || '', { type: r.data.errors ? 'warning' : 'success' });
  }).catch(function () {});

  /* ============================================================== Queue */
  var qLook = false, qTable = null, qRows = [], qFilter = 'diagnosed', qDate = H.today(), qTimer = null;
  Nav.register('Queue', loadQueue);
  function loadQueue(silent) {
    Api.get('queue', { date: qDate }, { silent: !!silent }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the queue');
      qRows = r.data || []; var s = r.stats;
      document.getElementById('qDateLabel').textContent = qDate === H.today() ? 'Today, ' + H.fmtDate(qDate) : H.fmtDate(qDate);
      document.getElementById('qStamp').textContent = 'updated ' + r.generated_at;
      var counts = { waiting: 0, unpaid: 0, dispensed: 0, diagnosed: 0 };
      qRows.forEach(function (x) { if (x.diagnosed) counts.diagnosed++; if (x.status === 'unpaid') { counts.unpaid++; counts.waiting++; } else if (x.status === 'waiting' || x.status === 'dispensed') counts[x.status]++; });
      document.getElementById('pc-diagnosed').textContent = counts.diagnosed;
      document.getElementById('pc-waiting').textContent = counts.waiting; document.getElementById('pc-unpaid').textContent = counts.unpaid; document.getElementById('pc-dispensed').textContent = counts.dispensed; document.getElementById('pc-all').textContent = qRows.length;
      var nw = document.getElementById('navWaiting'); nw.textContent = s.waiting; nw.classList.toggle('hidden', !s.waiting);
      renderNextUp(s);
      var ac = document.getElementById('alertCount'); ac.textContent = s.waiting; ac.classList.toggle('hidden', !s.waiting);
      if (!qTable) {
        qTable = UI.table(document.getElementById('qTable'), {
          rows: [], pageSize: 15, pager: '#qPager', empty: 'Nobody in this list',
          rowAttrs: function (x) { return 'data-client="' + esc(x.client_id) + '" data-date="' + esc(qDate) + '"'; },
          columns: [
            { key: 'since', cls: 'nowrap', render: function (x) { return (x.since ? '<b>' + esc(x.since) + '</b> ' : '') + (x.status === 'waiting' || x.status === 'unpaid' ? waitBadge(x.wait_minutes) : ''); } },
            { key: 'name', render: function (x) { return personCell(x, true); }, search: function (x) { return x.name + ' ' + x.client_id; } },
            { key: 'insurance_label', render: function (x) { return '<span class="ins-chip' + (x.is_musa ? ' musa' : '') + '">' + esc(x.insurance_label) + '</span>'; } },
            { key: 'service', cls: 'nowrap' },
            { key: 'lines', cls: 'num ordered', render: function (x) { if (x.status === 'token') return '<span class="small text-danger bold">No diagnosis yet</span>'; if (x.status === 'nomed') return '<span class="muted small">No medicine ordered</span>'; var l = x.status === 'dispensed' ? x.done_lines : x.waiting_lines, u = x.status === 'dispensed' ? x.done_units : x.waiting_units; return '<b>' + fmt(l) + '</b> medicine' + (l === 1 ? '' : 's') + ' <span class="muted small">, ' + fmt(u) + ' units</span>' + (x.cons_waiting ? '<div class="muted small">plus ' + x.cons_waiting + ' consumable' + (x.cons_waiting === 1 ? '' : 's') + '</div>' : ''); } },
            { key: 'a', cls: 'no-print', render: function (x) { return '<div class="row-actions"><button class="care-btn' + (x.status === 'dispensed' || x.status === 'nomed' || x.status === 'token' ? ' ghost' : x.status === 'unpaid' ? ' outline' : '') + '" data-open-visit="' + esc(x.client_id) + '" data-visit-date="' + esc(qDate) + '">' + (x.status === 'dispensed' || x.status === 'nomed' || x.status === 'token' ? 'View' : x.status === 'unpaid' ? 'Open' : 'Dispense') + '</button></div>'; } }
          ]
        });
        document.getElementById('qSearch').addEventListener('input', H.debounce(function (e) {
          var q = e.target.value.trim();
          qTable.search(e.target.value);
          /* the queue lists only diagnosed patients; typing here also looks for anyone who has a token on the selected day */
          if (q.length < 2) { if (qLook) { qLook = false; applyQFilter(); } return; }
          var asked = q;
          Api.get('patients', { q: q, date: qDate }, { silent: true }).then(function (r) {
            if (document.getElementById('qSearch').value.trim() !== asked) return;
            var list = r.data || [], inQ = {};
            qRows.forEach(function (x) { inQ[String(x.client_id)] = 1; });
            var extra = list.filter(function (p) { return !inQ[String(p.patient_id)]; });
            if (!extra.length) { if (qLook) { qLook = false; applyQFilter(); qTable.search(e.target.value); } return; }
            qLook = true;
            var rows = qRows.filter(function (x) { return inQ[String(x.client_id)] && list.some(function (p) { return String(p.patient_id) === String(x.client_id); }); }).concat(extra.map(function (p) {
              return { client_id: String(p.patient_id), name: p.name, sex: p.sex, age: p.age, insurance_label: p.insurance_label, is_musa: p.is_musa, service: p.token_service || '', status: 'token', since: p.token_time };
            }));
            qTable.setRows(rows); qTable.search('');
            Icons.hydrate(document.getElementById('page-Queue'));
          });
        }, 250));
        document.getElementById('qTabs').addEventListener('tab:change', function (e) { qFilter = e.detail.value; applyQFilter(); });
        document.getElementById('qTable').addEventListener('click', function (e) { if (e.target.closest('[data-open-visit]')) return; var tr = e.target.closest('tr[data-client]'); if (tr) openVisit(tr.dataset.client, tr.dataset.date); });
      }
      applyQFilter();
      Icons.hydrate(document.getElementById('page-Queue'));
    });
  }
  function applyQFilter() {
    qLook = false;
    qTable.setRows(qRows.filter(function (x) { return qFilter === 'all' ? true : qFilter === 'diagnosed' ? !!x.diagnosed : qFilter === 'waiting' ? (x.status === 'waiting' || x.status === 'unpaid') : x.status === qFilter; }));
    kbRow(-1);
  }
  /* the one patient to serve next: waiting, paid, oldest first (unpaid ones cannot be served yet) */
  function nextCandidates(rows, exceptClient) {
    return rows.filter(function (x) { return x.status === 'waiting' && x.client_id !== exceptClient; });
  }
  function renderNextUp(s) {
    var box = document.getElementById('qNext'), list = nextCandidates(qRows), n = list[0];
    var strip = '<div class="nu-strip">' +
      '<span><b>' + fmt(s.waiting) + '</b> waiting</span>' +
      (s.unpaid ? '<span class="text-danger"><b>' + fmt(s.unpaid) + '</b> not paid</span>' : '') +
      '<span class="text-success"><b>' + fmt(s.dispensed) + '</b> done' + (s.units_done ? ' (' + fmt(s.units_done) + ' units)' : '') + '</span>' +
      (s.longest_wait !== null && s.longest_wait !== undefined ? '<span>longest wait <b>' + waitText(s.longest_wait) + '</b></span>' : '') + '</div>';
    box.hidden = false;
    if (!n) {
      var unpaidOnly = s.waiting > 0;
      box.className = 'next-up quiet' + (unpaidOnly ? ' unpaid-only' : '');
      box.innerHTML = '<div class="nu-body"><div class="nu-ico"><span class="h-icon" data-icon="' + (unpaidOnly ? 'alert' : 'check') + '"></span></div><div><div class="nu-title">' +
        (unpaidOnly ? 'Nobody to serve right now. ' + s.waiting + ' patient' + (s.waiting === 1 ? ' is' : 's are') + ' still waiting to pay.' : (qDate === H.today() ? 'All caught up. Nobody is waiting.' : 'Nothing left to dispense for this day.')) + '</div>' +
        '<div class="nu-sub">' + (unpaidOnly ? 'They have to pay at reception first. This list checks again every minute.' : 'New prescriptions show up here on their own.') + '</div></div></div>' + strip;
    } else {
      box.className = 'next-up';
      box.innerHTML = '<div class="nu-body"><div class="nu-ava">' + esc(H.initials(n.name)) + '</div><div class="nu-info">' +
        '<div class="nu-kicker">Next up' + (list.length > 1 ? ' <span class="muted">(then ' + (list.length - 1) + ' more)</span>' : '') + '</div>' +
        '<div class="nu-name">' + esc(n.name) + '</div>' +
        '<div class="nu-meta"><span>Code <b>' + esc(n.client_id) + '</b></span>' + (n.sex || n.age ? '<span>' + esc([n.sex, n.age].filter(Boolean).join(' ')) + '</span>' : '') + '<span class="ins-chip' + (n.is_musa ? ' musa' : '') + '">' + esc(n.insurance_label) + '</span><span>' + esc(n.service) + '</span>' +
        '<span><b>' + n.waiting_lines + '</b> medicine' + (n.waiting_lines === 1 ? '' : 's') + ', ' + fmt(n.waiting_units) + ' units' + (n.cons_waiting ? ', plus ' + n.cons_waiting + ' consumable' + (n.cons_waiting === 1 ? '' : 's') : '') + '</span>' +
        (n.since ? '<span>since <b>' + esc(n.since) + '</b> ' + waitBadge(n.wait_minutes) + '</span>' : '') + '</div></div>' +
        '<button class="btn ' + (CAN ? 'btn-primary' : '') + ' btn-xl nu-btn" data-open-visit="' + esc(n.client_id) + '" data-visit-date="' + esc(qDate) + '">' + (CAN ? 'Dispense now' : 'Open') + ' <span class="h-icon" data-icon="arrow-right"></span><kbd>Enter</kbd></button></div>' + strip;
    }
    Icons.hydrate(box);
  }
  function waitText(min) { return min < 60 ? min + ' min' : Math.floor(min / 60) + ' h ' + (min % 60 ? (min % 60) + ' min' : ''); }
  /* keyboard row highlight in the queue table */
  var kbIndex = -1;
  function kbRow(i) {
    var rows = [].slice.call(document.querySelectorAll('#qTable tbody tr[data-client]'));
    rows.forEach(function (r) { r.classList.remove('kb-focus'); });
    kbIndex = rows.length ? Math.max(-1, Math.min(rows.length - 1, i)) : -1;
    if (kbIndex >= 0) { rows[kbIndex].classList.add('kb-focus'); rows[kbIndex].scrollIntoView({ block: 'nearest' }); }
  }
  function setQFilter(v) { var t = document.querySelector('#qTabs .status-tab[data-value="' + v + '"]'); if (t) UI.activateTab(t); }
  function scheduleAuto() {
    clearInterval(qTimer);
    if (document.getElementById('qAuto').checked) qTimer = setInterval(function () { if (Nav.current() === 'Queue' && qDate === H.today() && !document.hidden) loadQueue(true); }, 60000);
  }
  document.addEventListener('DOMContentLoaded', function () {
    var di = document.getElementById('qDate'); di.value = qDate;
    di.addEventListener('change', function () { if (di.value) { qDate = di.value; document.getElementById('qToday').disabled = qDate === H.today(); document.getElementById('qDateWrap').classList.toggle('is-on', qDate !== H.today()); loadQueue(); } });
    document.getElementById('qToday').addEventListener('click', function () { qDate = H.today(); di.value = qDate; di.dispatchEvent(new Event('change')); });
    document.getElementById('qAuto').addEventListener('change', scheduleAuto); scheduleAuto();

    /* patient finder */
    var ps = document.getElementById('pSearch'), pr = document.getElementById('pResult');
    ps.addEventListener('input', H.debounce(function () {
      var q = ps.value.trim(); if (q.length < 2) { pr.innerHTML = ''; return; }
      Api.get('patients', { q: q, date: qDate }, { silent: true }).then(function (r) {
        var list = r.data || [];
        pr.innerHTML = list.length ? list.map(function (p) {
          var when = p.waiting_date ? '<span class="text-warning bold">waiting since ' + esc(H.fmtDate(p.waiting_date)) + '</span>' : p.last_done ? 'last served ' + esc(H.fmtDate(p.last_done)) : 'no medicine orders';
          return '<div class="alert-row p-row" data-open-visit="' + esc(p.patient_id) + '" data-visit-date="' + esc(qDate) + '"><span class="ico ' + (p.waiting_date ? 'warning' : '') + '"><span class="h-icon" data-icon="user"></span></span><div><strong>' + esc(p.name) + ' <span class="muted">' + esc(p.patient_id) + '</span></strong><span class="meta">' + esc(p.insurance_label) + (p.age ? ', ' + esc(p.age) : '') + ', ' + when + '</span></div></div>';
        }).join('') : '<div class="empty-state-small"><span class="h-icon" data-icon="search"></span> No patient with a token on ' + esc(H.fmtDate(qDate)) + ' matches that name or code</div>';
        Icons.hydrate(pr);
      });
    }, 250));
  });

  /* =========================================================== Dispense */
  var cur = null;   // {client, date, data}
  var unpaidTimer = null;
  function watchUnpaid(on) {
    clearInterval(unpaidTimer); unpaidTimer = null;
    if (on) unpaidTimer = setInterval(function () { if (Nav.current() === 'Dispense' && cur && !document.hidden && !document.querySelector('.modal-overlay.open')) loadVisit(cur.client, cur.date); }, 45000);
  }
  var dayRows = { date: null, rows: [] };   // the queue of the open visit's day, for "Next patient"
  Nav.register('Dispense', function () { if (cur) loadVisit(cur.client, cur.date); });
  function nextAfter(client, date) {
    var rows = date === qDate ? qRows : (dayRows.date === date ? dayRows.rows : []);
    return nextCandidates(rows, client)[0] || null;
  }
  function updateNextButton() {
    if (!cur) return;
    var b = document.getElementById('dNext'), n = nextAfter(cur.client, cur.date);
    b.hidden = !n;
    if (n) { b.dataset.openVisit = n.client_id; b.dataset.visitDate = cur.date; document.getElementById('dNextLabel').textContent = 'Next: ' + n.name; b.title = 'Open the next waiting patient (or press N)'; }
  }
  function ensureDayRows(date) {
    if (date === qDate || dayRows.date === date) { updateNextButton(); return; }
    Api.get('queue', { date: date }, { silent: true }).then(function (r) { if (r.ok) { dayRows = { date: date, rows: r.data || [] }; updateNextButton(); } });
  }
  function openVisit(client, date) { cur = { client: client, date: date || H.today() }; try { sessionStorage.setItem('live:dispense-visit', JSON.stringify({ client: cur.client, date: cur.date })); } catch (e) {} Nav.show('Dispense'); }
  function loadVisit(client, date) {
    Api.get('visit', { client: client, date: date }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not open this visit');
      var v = r.data; cur = { client: client, date: date, data: v };
      var p = v.patient, pending = v.state === 'waiting', paid = v.payment.paid;
      document.getElementById('dEmpty').classList.add('hidden'); document.getElementById('dBody').classList.remove('hidden'); document.getElementById('dReload').hidden = false;
      document.getElementById('dTitle').textContent = p.name;
      document.getElementById('dSub').textContent = 'Visit of ' + H.fmtDate(date) + (v.service.name ? ', ' + v.service.name + '.' : '.') + ' ' + (pending ? 'Still to dispense.' : v.state === 'dispensed' ? 'Already dispensed.' : 'No medicine orders.');
      document.getElementById('dHero').innerHTML =
        /* the name is the page heading right above this card, so the card carries only the details */
        '<div class="vh-main"><div class="vh-ava" title="' + esc(p.name) + '">' + esc(H.initials(p.name)) + '</div><div>' +
        '<div class="vh-meta"><span>Code <b>' + esc(p.patient_id) + '</b></span>' + (p.sex || p.age ? '<span>' + esc([p.sex === 'M' ? 'Male' : p.sex === 'F' ? 'Female' : '', p.age].filter(Boolean).join(', ')) + '</span>' : '') + (p.tel ? '<span>Tel <b>' + esc(p.tel) + '</b></span>' : '') + (p.famille ? '<span>Family no. <b>' + esc(p.famille) + '</b></span>' : '') + '</div></div></div>' +
        '<div class="vh-side"><div class="vh-cell"><span>Insurance</span><b class="ins-chip' + (p.is_musa ? ' musa' : '') + '">' + esc(p.insurance_label) + '</b></div>' +
        '<div class="vh-cell"><span>Payment</span>' + (paid ? '<b class="text-success">Paid</b>' : '<b class="text-danger">Not paid (' + v.payment.unpaid_lines + ')</b>') + '</div>' +
        '<div class="vh-cell"><span>Diagnosis</span>' + (v.diagnosis.length ? '<b>' + esc(v.diagnosis.map(function (d) { return d.label; }).join('; ')) + '</b>' + (v.diagnosis[0].by ? '<i>by ' + esc(v.diagnosis[0].by) + '</i>' : '') : '<b class="muted">No diagnosis recorded</b>') + '</div></div>';

      document.getElementById('dUnpaid').classList.toggle('hidden', paid || !pending);
      watchUnpaid(!paid && pending);
      document.getElementById('dUnpaidText').textContent = (v.payment.unpaid_lines === 1 ? 'One line' : v.payment.unpaid_lines + ' lines') + ' of this visit still ' + (v.payment.unpaid_lines === 1 ? 'has' : 'have') + ' to be paid by the patient. Once reception has taken the payment, come back here. The page checks again on its own.';
      var doneBox = document.getElementById('dDone'); doneBox.classList.toggle('hidden', v.state !== 'dispensed');
      if (v.state === 'dispensed') {
        var nx = nextAfter(client, date);
        document.getElementById('dDoneText').textContent = 'These medicines were handed over.' + (nx ? ' Next in the queue is ' + nx.name + '.' : ' Nobody else is waiting.');
        document.getElementById('dDoneActions').innerHTML = (nx ? '<button class="btn btn-primary" data-open-visit="' + esc(nx.client_id) + '" data-visit-date="' + esc(date) + '">Next patient <span class="h-icon" data-icon="arrow-right"></span></button>' : '') + '<button class="btn" data-page-jump="Queue">Back to queue</button>';
      }
      document.getElementById('dFicheNote').classList.toggle('hidden', !(v.confirm_via_fiche && pending));

      var editable = pending && CAN && (paid || OVERRIDE) && !v.confirm_via_fiche;
      renderLines('dMeds', v.meds, editable, true);
      renderLines('dCons', v.cons, editable, false);
      /* 16 Dec 2026: section 3 = the lines that are not medicines or consumables (those are in 1 and 2), insured first */
      renderOthers(v.others || []);
      document.getElementById('dMedSub').textContent = v.meds.length ? v.meds.length + ' line' + (v.meds.length === 1 ? '' : 's') : 'none prescribed';
      document.getElementById('dConsSub').textContent = v.cons.length ? v.cons.length + ' line' + (v.cons.length === 1 ? '' : 's') : 'none prescribed';

      var cb = document.getElementById('dConfirm'); cb.hidden = !pending || v.confirm_via_fiche; cb.disabled = !CAN || !paid;
      document.getElementById('dConfirmHint').hidden = cb.hidden || cb.disabled;
      document.querySelector('#dCons').closest('.panel').classList.toggle('panel-collapsed', !v.cons.length);
      document.querySelector('#dMeds').closest('.panel').classList.toggle('panel-collapsed', !v.meds.length);
      var ob = document.getElementById('dOverride'); ob.classList.toggle('hidden', !(pending && !paid && OVERRIDE && !v.confirm_via_fiche));
      var fb = document.getElementById('dFiche'); fb.classList.toggle('hidden', !v.fiche.available); fb.innerHTML = '<span class="h-icon" data-icon="print"></span> ' + (v.fiche.printed ? 'Print the MUSA fiche again' : 'Print MUSA fiche'); fb.dataset.url = v.fiche.url;
      updateSummary();
      ensureDayRows(date);
      Icons.hydrate(document.getElementById('page-Dispense'));
      if (pending && !cb.hidden && !cb.disabled) setTimeout(function () { cb.focus(); }, 50);

      Api.get('patients', { client: client }, { silent: true }).then(function (r2) {
        var vs = (r2.data && r2.data.visits) || [];
        document.getElementById('dVisitsBody').innerHTML = vs.length ? vs.slice(0, 8).map(function (x) { return '<div class="alert-row p-row' + (x.date === date ? ' current' : '') + '" data-open-visit="' + esc(client) + '" data-visit-date="' + esc(x.date) + '"><span class="ico ' + (x.waiting ? 'warning' : 'success') + '"><span class="h-icon" data-icon="' + (x.waiting ? 'clock' : 'check') + '"></span></span><div><strong>' + esc(H.fmtDate(x.date)) + (x.date === date ? ' <span class="muted">(this visit)</span>' : '') + '</strong><span class="meta">' + x.lines + ' line' + (x.lines === 1 ? '' : 's') + ', ' + fmt(x.units) + ' units, ' + (x.waiting ? 'waiting' : 'dispensed') + '</span></div></div>'; }).join('') : emptyRow('No other visits');
        Icons.hydrate(document.getElementById('dVisitsBody'));
      });
    });
  }
  /* 16 Dec 2026: Insured / Not insured, from orders.insured (1 = the insurance covers the line, 0 = the patient pays) */
  function insBadge(l) {
    return l.insured === 1 ? ' <span class="badge b-done" title="Covered by the insurance">Insured</span>'
                           : ' <span class="badge b-waiting" title="Paid by the patient">Not insured</span>';
  }
  /* 16 Dec 2026: in each table the insured lines come first; otherwise the order stays as it was */
  function insuredFirst(rows) {
    return rows.map(function (r, i) { return [r, i]; })
      .sort(function (a, b) { return ((b[0].insured === 1) - (a[0].insured === 1)) || (a[1] - b[1]); })
      .map(function (x) { return x[0]; });
  }
  function renderOthers(rows) {
    rows = insuredFirst(rows);
    var tb = document.querySelector('#dOther tbody');
    var nIns = rows.filter(function (r) { return r.insured === 1; }).length;
    document.getElementById('dOtherSub').textContent = rows.length ? rows.length + ' line' + (rows.length === 1 ? '' : 's') + ' · ' + nIns + ' insured, ' + (rows.length - nIns) + ' not insured' : 'none';
    document.querySelector('#dOther').closest('.panel').classList.toggle('panel-collapsed', !rows.length);
    if (!rows.length) { tb.innerHTML = '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No other items on this visit</span></div></td></tr>'; return; }
    var lastGroup = null;
    tb.innerHTML = rows.map(function (r) {
      var g = r.insured === 1 ? 'Insured' : 'Not insured', head = '';
      if (g !== lastGroup) { lastGroup = g; head = '<tr><td colspan="5"><b>' + g + '</b> <span class="muted small">(' + rows.filter(function (x) { return (x.insured === 1) === (g === 'Insured'); }).length + ')</span></td></tr>'; }
      return head + '<tr><td>' + esc(r.type_label) + '</td><td><b>' + esc(r.description) + '</b></td>' +
        '<td class="num">' + fmt(r.quantity) + '</td><td class="num">' + fmt(r.unit_price) + '</td>' +
        '<td>' + insBadge(r).trim() + (r.insured !== 1 ? (r.paid ? ' <span class="muted small">paid</span>' : ' <span class="text-danger small bold">not paid</span>') : '') + '</td></tr>';
    }).join('');
  }
  function renderLines(tableId, lines, editable, withPosology) {
    var tb = document.querySelector('#' + tableId + ' tbody');
    if (!lines.length) { tb.innerHTML = '<tr><td colspan="' + (withPosology ? 5 : 4) + '"><div class="table-empty">' + Icons.svg('inbox') + '<span>Nothing prescribed</span></div></td></tr>'; return; }
    tb.innerHTML = insuredFirst(lines).map(function (l) {
      var done = l.done === 2, zero = l.quantity <= 0;
      /* 16 Dec 2026: a not-insured line cannot be changed here: it is handed over as prescribed */
      var give = done || !editable || zero || l.insured !== 1
        ? '<b' + (l.insured !== 1 && !done && !zero ? ' title="Not insured: handed over as prescribed"' : '') + '>' + fmt(l.quantity) + '</b>'
        : '<div class="stepper"><button type="button" class="step" data-step="-1" tabindex="-1" aria-label="Give one less">−</button><input class="give-qty" type="number" min="0" max="' + l.quantity + '" value="' + l.quantity + '" data-order="' + l.order_id + '" data-prescribed="' + l.quantity + '" inputmode="numeric"><button type="button" class="step" data-step="1" tabindex="-1" aria-label="Give one more">+</button></div>' +
          '<button type="button" class="link-btn give-all hidden" data-give-all>give all ' + fmt(l.quantity) + '</button>';
      var stock = l.stock <= 0 ? '<span class="text-danger bold" title="Nothing at the counter">' + fmt(l.stock) + '</span>' : l.stock < l.quantity ? '<span class="text-warning bold" title="Less at the counter than prescribed">' + fmt(l.stock) + ' <small>only</small></span>' : fmt(l.stock);
      return '<tr class="' + (done ? 'is-muted' : '') + (zero && !done ? ' is-muted' : '') + '"><td><b>' + esc(l.description) + '</b>' + (done ? ' <span class="badge b-done">done</span>' : zero ? ' <span class="badge b-neutral">nothing to give</span>' : '') + (l.excluded ? ' <span class="badge b-neutral" title="Item 288 is left out of the queue by Medisoft">left out</span>' : '') + insBadge(l) + '</td>' +
        (withPosology ? '<td>' + (l.posologie ? '<span class="poso">' + esc(l.posologie) + '</span>' + (l.duration ? ' <span class="muted small">' + esc(l.duration) + ' d</span>' : '') : '<span class="muted">not given</span>') + '</td>' : '') +
        '<td class="num">' + fmt(l.quantity) + '</td><td class="num">' + give + '</td><td class="num">' + stock + '</td></tr>';
    }).join('');
  }
  function collectLines() {
    return [].slice.call(document.querySelectorAll('#page-Dispense .give-qty')).map(function (i) { return { order_id: +i.dataset.order, quantity: Math.max(0, Math.min(+i.dataset.prescribed, parseInt(i.value, 10) || 0)), prescribed: +i.dataset.prescribed }; });
  }
  function updateSummary() {
    if (!cur || !cur.data) return;
    var v = cur.data, lines = collectLines();
    var reduced = lines.filter(function (l) { return l.quantity < l.prescribed; });
    var returned = reduced.reduce(function (s, l) { return s + (l.prescribed - l.quantity); }, 0);
    var pendMed = v.meds.filter(function (l) { return l.done !== 2 && l.quantity > 0; }), pendCons = v.cons.filter(function (l) { return l.done !== 2 && l.quantity > 0; });
    var units = pendMed.concat(pendCons).reduce(function (s, l) { return s + l.quantity; }, 0);
    document.getElementById('dSummaryBody').innerHTML =
      '<div class="progress-row"><span>Medicines to hand over</span><b>' + pendMed.length + '</b></div>' +
      '<div class="progress-row"><span>Consumables</span><b>' + pendCons.length + '</b></div>' +
      '<div class="progress-row"><span>Units prescribed</span><b>' + fmt(units) + '</b></div>' +
      (reduced.length ? '<div class="progress-row"><span>Given less</span><b class="text-warning">' + reduced.length + ' line' + (reduced.length === 1 ? '' : 's') + ', ' + fmt(returned) + ' unit' + (returned === 1 ? '' : 's') + ' stay' + (returned === 1 ? 's' : '') + ' at the counter</b></div>' : '') +
      (v.state === 'dispensed' ? '<div class="progress-row"><span>State</span><b class="text-success">Dispensed</b></div>' : '');
    var giving = units - returned;   // 16 Dec 2026: every pending line, the locked (not insured) ones included
    document.getElementById('dConfirmLabel').textContent = giving ? 'Confirm and hand over ' + fmt(giving) + ' unit' + (giving === 1 ? '' : 's') : 'Confirm with nothing handed over';
    updateNextButton();
  }
  function setQty(input, val) {
    var p = +input.dataset.prescribed; val = Math.max(0, Math.min(p, val));
    input.value = val; input.classList.toggle('reduced', val < p);
    var ga = input.closest('td').querySelector('[data-give-all]'); if (ga) ga.classList.toggle('hidden', val >= p);
    input.closest('tr').classList.toggle('row-reduced', val < p);
    updateSummary();
  }
  document.addEventListener('input', function (e) { if (e.target.matches('#page-Dispense .give-qty')) setQty(e.target, parseInt(e.target.value, 10) || 0); });
  document.addEventListener('change', function (e) { if (e.target.matches('#page-Dispense .give-qty')) setQty(e.target, parseInt(e.target.value, 10) || 0); });
  function confirmDispense(override) {
    if (!cur || !cur.data) return;
    var lines = collectLines(), reduced = lines.filter(function (l) { return l.quantity < l.prescribed; });
    var returned = reduced.reduce(function (s, l) { return s + (l.prescribed - l.quantity); }, 0);
    UI.confirm({
      title: 'Hand over the medicines to ' + cur.data.patient.name + '?',
      text: 'Every medicine and consumable line of ' + H.fmtDate(cur.date) + ' will be marked as handed over.' + (reduced.length ? ' You are giving less on ' + reduced.length + ' line' + (reduced.length === 1 ? '' : 's') + ', so ' + returned + ' unit' + (returned === 1 ? '' : 's') + ' stay' + (returned === 1 ? 's' : '') + ' at the counter.' : '') + (override ? ' This visit is not paid. You are overriding that as ' + (window.currentUser ? window.currentUser.display_role : 'admin') + '.' : ''),
      ok: override ? 'Dispense anyway' : 'Yes, hand over', danger: !!override
    }).then(function (yes) {
      if (!yes) return;
      var btn = document.getElementById(override ? 'dOverride' : 'dConfirm'); btn.classList.add('loading'); btn.disabled = true;
      Api.post('dispense', { client: cur.client, date: cur.date, lines: lines.map(function (l) { return { order_id: l.order_id, quantity: l.quantity }; }), override: !!override }, { action: 'confirm' }).then(function (r) {
        btn.classList.remove('loading'); btn.disabled = false;
        if (!r.ok) return fail(r, r.code === 'unpaid' ? 'Not paid' : 'Could not confirm');
        UI.toast('Handed over', cur.data.patient.name + (r.data.returned_units ? '. ' + r.data.returned_units + ' unit' + (r.data.returned_units === 1 ? '' : 's') + ' stayed at the counter.' : ''), { type: 'success' });
        var c = cur.client, d = cur.date;
        /* refresh the day's list first so the "Next patient" button knows who follows */
        Api.get('queue', { date: d }, { silent: true }).then(function (q) {
          if (q.ok) { if (d === qDate) { qRows = q.data || []; if (qTable) { applyQFilter(); renderNextUp(q.stats); } var nw = document.getElementById('navWaiting'); nw.textContent = q.stats.waiting; nw.classList.toggle('hidden', !q.stats.waiting); } else dayRows = { date: d, rows: q.data || [] }; }
          loadVisit(c, d);
          setTimeout(function () { var nb = document.querySelector('#dDoneActions .btn-primary'); if (nb) nb.focus(); }, 300);
        });
      });
    });
  }

  /* ============================================================ History */
  var hTable = null;
  Nav.register('History', loadHistory);
  function loadHistory() {
    var from = document.getElementById('hFrom').value || H.addDays(H.today(), -7), to = document.getElementById('hTo').value || H.today();
    Api.get('history', { from: from, to: to }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the history');
      var rows = r.data || [];
      var tv = r.total_visits != null ? r.total_visits : rows.length;
      document.getElementById('hCount').innerHTML = '<b>' + fmt(tv) + '</b> visit' + (tv === 1 ? '' : 's') + (r.total_units != null ? ', <b>' + fmt(r.total_units) + '</b> units' : '') + (rows.length < tv ? ' <span class="muted">(showing the latest ' + rows.length + ')</span>' : '');
      if (!hTable) {
        hTable = UI.table(document.getElementById('hTable'), {
          rows: [], pageSize: 20, pager: '#hPager', sort: 'date', dir: 'desc', empty: 'Nothing dispensed in this period',
          rowAttrs: function (x) { return 'data-client="' + esc(x.client_id) + '" data-date="' + esc(x.date) + '"'; },
          columns: [
            { key: 'date', cls: 'nowrap', render: function (x) { return esc(H.fmtDate(x.date)) + (x.time ? ' <span class="muted small">' + esc(String(x.time).slice(11, 16)) + '</span>' : ''); } },
            { key: 'name', render: personCell, search: function (x) { return x.name + ' ' + x.client_id; } },
            { key: 'insurance_label', render: function (x) { return '<span class="ins-chip">' + esc(x.insurance_label) + '</span>'; } },
            { key: 'service' },
            { key: 'lines', cls: 'num' },
            { key: 'units', cls: 'num', render: function (x) { return fmt(x.units); } },
            { key: 'value', cls: 'num', render: function (x) { return fmt(x.value); } },
            { key: 'printed', render: function (x) { return x.printed ? '<span class="badge b-done">printed</span>' : '<span class="muted">no</span>'; } }
          ]
        });
        document.getElementById('hSearch').addEventListener('input', H.debounce(function (e) { hTable.search(e.target.value); }, 200));
        document.getElementById('hTable').addEventListener('click', function (e) { var tr = e.target.closest('tr[data-client]'); if (tr) openVisit(tr.dataset.client, tr.dataset.date); });
      }
      hTable.setRows(rows);
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('hFrom').value = H.addDays(H.today(), -7); document.getElementById('hTo').value = H.today();
    document.getElementById('hApply').addEventListener('click', loadHistory);
  });

  /* ================================================== Stock count (initial-stock migration
     checklist; shared with the Stock module - same facility-wide tables, same in-progress count,
     whichever module you enter counts from). Any logged-in user can enter counts; only a
     store-manager (level 3) can Finalize, which writes them into the live stock ledger. Counting
     autosaves one field at a time - there is no page-wide submit, so it never blocks other work.
     Re-entering a product just edits its one row (the server enforces that with a unique key),
     never duplicates it. */
  var cntRows = [], cntTable = null, cntFilter = 'pending', cntSession = null, cntMigrated = false;
  var CAN_MANAGE = !!window.CAN_MANAGE;
  Nav.register('Count', loadCount);

  function gateManageCount() {
    if (CAN_MANAGE) return;
    document.querySelectorAll('#page-Count [data-need-manage], #page-DistCount [data-need-manage]').forEach(function (b) { b.disabled = true; b.title = 'Needs store-manager (level 3) access'; });
  }

  function cntStatusBadge(p) {
    if (p.applied) return '<span class="badge b-done"><span class="dot"></span>Applied</span>';
    if (p.counted_qty === null) return '<span class="badge b-neutral">Pending</span>';
    if (p.variance) return '<span class="badge b-waiting"><span class="dot"></span>Variance</span>';
    return '<span class="badge b-done"><span class="dot"></span>Counted</span>';
  }
  function cntVarianceCell(p) {
    if (p.counted_qty === null) return '<span class="muted">-</span>';
    var v = p.variance || 0;
    if (!v) return '<span class="muted">0</span>';
    return '<span class="' + (v > 0 ? 'text-warning' : 'text-danger') + ' bold">' + (v > 0 ? '+' : '') + fmt(v) + '</span>';
  }

  function loadCount() {
    var gateEl = document.getElementById('cntNoAccess'); if (gateEl) gateEl.classList.toggle('hidden', CAN_MANAGE);
    Api.get('stock_count').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the stock count');
      cntRows = r.data || []; cntSession = r.session || null; cntMigrated = !!r.migrated;
      var total = cntRows.length,
          counted = cntRows.filter(function (p) { return p.counted_qty !== null; }).length,
          pending = total - counted,
          variance = cntRows.filter(function (p) { return p.counted_qty !== null && p.variance; }).length;
      document.getElementById('cntTotal').textContent = fmt(total);
      document.getElementById('cntCounted').textContent = fmt(counted);
      document.getElementById('cntPending').textContent = fmt(pending);
      document.getElementById('cntVariance').textContent = fmt(variance);
      document.getElementById('cntc-all').textContent = total;
      document.getElementById('cntc-pending').textContent = pending;
      document.getElementById('cntc-counted').textContent = counted;
      document.getElementById('cntc-variance').textContent = variance;
      /* Until this facility finalizes its very first count, a pending item here means the
         one-time initial-stock migration still isn't done - pulse red to get it finished
         rather than treat it like routine housekeeping. Once migrated, a later recount's
         pending items get the plain, calm badge instead. */
      var urgent = !cntMigrated && pending > 0;
      var nc = document.getElementById('navCountPending');
      nc.textContent = pending;
      nc.classList.toggle('hidden', pending === 0);
      nc.classList.toggle('hot', urgent);
      nc.classList.toggle('pulse', urgent);
      var ncDot = document.getElementById('navCountDot');
      if (ncDot) ncDot.classList.toggle('hidden', !urgent);
      document.getElementById('cntSessionNote').textContent = cntSession
        ? ('Count in progress since ' + H.fmtDate(cntSession.started_at) + ', started by ' + (cntSession.started_by_name || '-'))
        : 'No count in progress - enter a quantity below to start one.';
      if (!cntTable) {
        cntTable = UI.table(document.getElementById('cntTable'), {
          rows: [], pageSize: 25, pager: '#cntPager', sort: 'description', empty: 'No medicine matches',
          rowAttrs: function (p) { return 'data-prod="' + p.prod_id + '"'; },
          columns: [
            { key: 'description', render: function (p) { return '<b>' + esc(p.description) + '</b>'; } },
            { key: 'rssb_npc_code', cls: 'mono muted', render: function (p) { return p.rssb_npc_code ? esc(p.rssb_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'rms_npc_code', cls: 'mono muted', render: function (p) { return p.rms_npc_code ? esc(p.rms_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'store_balance', cls: 'num tnum', render: function (p) { return p.store_balance === null ? '<span class="muted">-</span>' : fmt(p.store_balance); } },
            { key: 'counted_qty', cls: 'num', render: function (p) {
                if (p.counted_qty === null) return '<button type="button" class="btn small cnt-open">Count</button>';
                var n = (p.batches || []).length, label = fmt(p.counted_qty) + (n > 1 ? ' <span class="muted small">(' + n + ' batches)</span>' : '');
                return '<button type="button" class="btn small cnt-open">' + label + '</button>';
              } },
            { key: 'variance', cls: 'num tnum col-variance', render: cntVarianceCell },
            { key: 'counted_by', cls: 'muted col-countedby', render: function (p) { return p.counted_qty === null ? '<span class="muted">-</span>' : esc(p.counted_by || '-'); } },
            { key: 'status', render: cntStatusBadge }
          ]
        });
        document.getElementById('cntSearch').addEventListener('input', H.debounce(function (e) { cntTable.search(e.target.value); }, 200));
        document.getElementById('cntTabs').addEventListener('tab:change', function (e) { cntFilter = e.detail.value; applyCntFilter(); });
        document.getElementById('cntTable').addEventListener('click', function (e) {
          var btn = e.target.closest('.cnt-open'); if (!btn) return;
          var tr = btn.closest('tr[data-prod]'); if (!tr || !tr.dataset.prod) return;
          openCountModal(+tr.dataset.prod);
        });
      }
      applyCntFilter();
      if (cntModalProdId) {
        var cur = cntRows.filter(function (r) { return r.prod_id === cntModalProdId; })[0];
        if (cur) renderCountModal(cur);
      }
    });
  }

  function applyCntFilter() {
    var rows = cntRows.filter(function (p) {
      if (cntFilter === 'pending') return p.counted_qty === null;
      if (cntFilter === 'counted') return p.counted_qty !== null;
      if (cntFilter === 'variance') return p.counted_qty !== null && p.variance;
      return true;
    });
    cntTable.setRows(rows);
    document.getElementById('cntTable').classList.toggle('hide-pending-cols', cntFilter === 'pending');
  }

  /* Counting is per batch: opening a medicine's row shows every batch already counted this
     session (batch/expiry/qty/who) plus a small form to add one more. Re-submitting the same
     batch number edits that line instead of duplicating it (the server enforces the unique
     key); the modal just reflects whatever loadCount()'s next refresh comes back with. */
  var cntModalProdId = null;

  function openCountModal(prodId) {
    var p = cntRows.filter(function (r) { return r.prod_id === prodId; })[0];
    if (!p) return;
    cntModalProdId = prodId;
    renderCountModal(p);
    UI.openModal('#cntModal');
  }

  function renderCountModal(p) {
    document.getElementById('cntmTitle').textContent = p.description;
    document.getElementById('cntmSub').textContent = p.code + (p.program ? ' · ' + p.program : '');
    document.getElementById('cntmSystem').textContent = p.store_balance === null ? '-' : fmt(p.store_balance);
    document.getElementById('cntmTotal').textContent = p.counted_qty === null ? '-' : fmt(p.counted_qty);
    var batches = p.batches || [];
    document.querySelector('#cntmTable tbody').innerHTML = batches.length ? batches.map(function (b) {
      return '<tr data-line="' + b.id + '"><td>' + (b.batchno ? esc(b.batchno) : '<span class="muted">-</span>') + '</td>' +
        '<td>' + (b.expdate ? esc(H.fmtDate(b.expdate)) : '<span class="muted">-</span>') + '</td>' +
        '<td class="num">' + fmt(b.counted_qty) + '</td>' +
        '<td class="muted">' + esc(b.counted_by || '-') + '</td>' +
        '<td class="no-print">' + (b.applied ? '<span class="badge b-done">Applied</span>' : '<button type="button" class="btn small danger cntm-remove" data-line="' + b.id + '">Remove</button>') + '</td></tr>';
    }).join('') : '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No batches counted yet</span></div></td></tr>';
    document.getElementById('cntmAddForm').reset();
  }

  function saveBatchLine(form) {
    if (!cntModalProdId) return;
    if (!UI.validate(form)) return;
    var d = UI.serialize(form);
    var qty = d.counted_qty.trim();
    if (!/^\d+$/.test(qty)) { UI.toast('Enter a whole number, 0 or more', '', { type: 'warning' }); return; }
    var btn = form.querySelector('button[type="submit"]'); btn.classList.add('loading'); btn.disabled = true;
    Api.post('stock_count', { prod_id: cntModalProdId, batchno: d.batchno.trim(), expdate: d.expdate, counted_qty: +qty }, { action: 'save' }).then(function (r) {
      btn.classList.remove('loading'); btn.disabled = false;
      if (!r.ok) return fail(r, 'Not saved');
      UI.toast('Batch saved', '', { type: 'success', ms: 1500 });
      loadCount();
    });
  }

  function removeBatchLine(lineId) {
    Api.post('stock_count', { line_id: lineId }, { action: 'remove_line' }).then(function (r) {
      if (!r.ok) return fail(r, 'Not removed');
      loadCount();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('cntmAddForm').addEventListener('submit', function (e) { e.preventDefault(); saveBatchLine(e.target); });
    document.getElementById('cntmTable').addEventListener('click', function (e) {
      var b = e.target.closest('.cntm-remove'); if (!b) return;
      removeBatchLine(+b.dataset.line);
    });
    document.getElementById('cntModal').addEventListener('modal:close', function () { cntModalProdId = null; });
  });

  function finalizeCount() {
    if (!CAN_MANAGE) return UI.toast('View only', 'Finalizing needs store-manager (level 3) access', { type: 'warning' });
    var pendingCount = cntRows.filter(function (p) { return p.counted_qty !== null && !p.applied; }).length;
    if (!pendingCount) { UI.toast('Nothing to finalize', 'Enter at least one count first', { type: 'warning' }); return; }
    UI.confirm({
      title: 'Finalize this stock count?',
      text: pendingCount + ' counted product(s) will replace their live store balance. Products not counted yet are left untouched, and anything that changed since it was counted is skipped and flagged for a recount instead of being overwritten.',
      ok: 'Finalize', danger: true
    }).then(function (yes) {
      if (!yes) return;
      Api.post('stock_count', {}, { action: 'finalize' }).then(function (r) {
        if (!r.ok) return fail(r, 'Could not finalize');
        var d = r.data || {};
        UI.toast('Stock count finalized', (d.applied || 0) + ' product(s) updated' + (d.conflicts && d.conflicts.length ? ', ' + d.conflicts.length + ' need a recount (changed while counting)' : ''), { type: 'success', ms: 3500 });
        loadCount();
      });
    });
  }

  /* ---------------------------------------------------- distribution count

     A separate, independent count from the store-side one above: staged in its own
     dist_count_sessions / dist_count_lines tables, counted against the counter's own live
     quantity (products.qtty) instead of a stock-ledger balance, and never summed or combined
     with the store count - they answer different questions. Same one-time-migration nav alert
     convention, independent of the store count's own session/lifecycle/alert.

     Changed 2026-09-24 (Shema's request): reverted from the batch-entry modal back to a single
     inline "Counted qty" input per row - batch numbers and expiry dates aren't needed for this
     initial distribution count for now. Every save is written with a constant blank batchno
     ('', matching the store side's own "batch optional" precedent), so the
     UNIQUE(session_id, prod_id, batchno) upsert in dist_count.php naturally collapses every save
     for a product onto one line - no schema change needed. `dist_count.php`'s save action was
     relaxed at the same time so expdate is optional again (still saved as NULL rather than
     required). */
  var dcntRows = [], dcntTable = null, dcntFilter = 'pending', dcntSession = null, dcntMigrated = false;
  Nav.register('DistCount', loadDistCount);

  function dcntStatusBadge(p) {
    if (p.applied) return '<span class="badge b-done"><span class="dot"></span>Applied</span>';
    if (p.counted_qty === null) return '<span class="badge b-neutral">Pending</span>';
    if (p.variance) return '<span class="badge b-waiting"><span class="dot"></span>Variance</span>';
    return '<span class="badge b-done"><span class="dot"></span>Counted</span>';
  }
  function dcntVarianceCell(p) {
    if (p.counted_qty === null) return '<span class="muted">-</span>';
    var v = p.variance || 0;
    if (!v) return '<span class="muted">0</span>';
    return '<span class="' + (v > 0 ? 'text-warning' : 'text-danger') + ' bold">' + (v > 0 ? '+' : '') + fmt(v) + '</span>';
  }

  function loadDistCount() {
    var gate = document.getElementById('dcntNoAccess'); if (gate) gate.classList.toggle('hidden', CAN_MANAGE);
    Api.get('dist_count').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the distribution count');
      dcntRows = r.data || []; dcntSession = r.session || null; dcntMigrated = !!r.migrated;
      var total = dcntRows.length,
          counted = dcntRows.filter(function (p) { return p.counted_qty !== null; }).length,
          pending = total - counted,
          variance = dcntRows.filter(function (p) { return p.counted_qty !== null && p.variance; }).length;
      document.getElementById('dcntTotal').textContent = fmt(total);
      document.getElementById('dcntCounted').textContent = fmt(counted);
      document.getElementById('dcntPending').textContent = fmt(pending);
      document.getElementById('dcntVariance').textContent = fmt(variance);
      document.getElementById('dcntc-all').textContent = total;
      document.getElementById('dcntc-pending').textContent = pending;
      document.getElementById('dcntc-counted').textContent = counted;
      document.getElementById('dcntc-variance').textContent = variance;
      var urgent = !dcntMigrated && pending > 0;
      var nc = document.getElementById('navDistPending');
      nc.textContent = pending;
      nc.classList.toggle('hidden', pending === 0);
      nc.classList.toggle('hot', urgent);
      nc.classList.toggle('pulse', urgent);
      var ncDot = document.getElementById('navDistDot');
      if (ncDot) ncDot.classList.toggle('hidden', !urgent);
      document.getElementById('dcntSessionNote').textContent = dcntSession
        ? ('Count in progress since ' + H.fmtDate(dcntSession.started_at) + ', started by ' + (dcntSession.started_by_name || '-'))
        : 'No count in progress - enter a quantity below to start one.';
      if (!dcntTable) {
        dcntTable = UI.table(document.getElementById('dcntTable'), {
          rows: [], pageSize: 25, pager: '#dcntPager', sort: 'description', empty: 'No medicine matches',
          rowAttrs: function (p) { return 'data-prod="' + p.prod_id + '"'; },
          columns: [
            { key: 'description', render: function (p) { return '<b>' + esc(p.description) + '</b>'; } },
            { key: 'rssb_npc_code', cls: 'mono muted', render: function (p) { return p.rssb_npc_code ? esc(p.rssb_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'rms_npc_code', cls: 'mono muted', render: function (p) { return p.rms_npc_code ? esc(p.rms_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'dist_qty', cls: 'num tnum', render: function (p) { return fmt(p.dist_qty); } },
            { key: 'counted_qty', cls: 'num', render: function (p) {
                return '<input type="number" class="dcnt-qty-input" data-prod="' + p.prod_id + '" min="0" inputmode="numeric" placeholder="0" style="width:90px" value="' + (p.counted_qty === null ? '' : fmt(p.counted_qty)) + '">';
              } },
            { key: 'variance', cls: 'num tnum col-variance', render: dcntVarianceCell },
            { key: 'counted_by', cls: 'muted col-countedby', render: function (p) { return p.counted_qty === null ? '<span class="muted">-</span>' : esc(p.counted_by || '-'); } },
            { key: 'status', render: dcntStatusBadge }
          ]
        });
        document.getElementById('dcntSearch').addEventListener('input', H.debounce(function (e) { dcntTable.search(e.target.value); }, 200));
        document.getElementById('dcntTabs').addEventListener('tab:change', function (e) { dcntFilter = e.detail.value; applyDcntFilter(); });
        document.getElementById('dcntTable').addEventListener('change', function (e) {
          var input = e.target.closest('.dcnt-qty-input'); if (!input) return;
          saveDistCountQty(+input.dataset.prod, input);
        });
      }
      applyDcntFilter();
    });
  }

  function applyDcntFilter() {
    var rows = dcntRows.filter(function (p) {
      if (dcntFilter === 'pending') return p.counted_qty === null;
      if (dcntFilter === 'counted') return p.counted_qty !== null;
      if (dcntFilter === 'variance') return p.counted_qty !== null && p.variance;
      return true;
    });
    dcntTable.setRows(rows);
    document.getElementById('dcntTable').classList.toggle('hide-pending-cols', dcntFilter === 'pending');
  }

  function saveDistCountQty(prodId, input) {
    var qty = input.value.trim();
    if (!/^\d+$/.test(qty)) { UI.toast('Enter a whole number, 0 or more', '', { type: 'warning' }); input.focus(); return; }
    input.disabled = true;
    Api.post('dist_count', { prod_id: prodId, batchno: '', expdate: '', counted_qty: +qty }, { action: 'save' }).then(function (r) {
      input.disabled = false;
      if (!r.ok) return fail(r, 'Not saved');
      UI.toast('Count saved', '', { type: 'success', ms: 1500 });
      loadDistCount();
    });
  }

  function finalizeDistCount() {
    if (!CAN_MANAGE) return UI.toast('View only', 'Finalizing needs store-manager (level 3) access', { type: 'warning' });
    var pending = dcntRows.filter(function (p) { return p.counted_qty !== null && !p.applied; }).length;
    if (!pending) { UI.toast('Nothing to finalize', 'Enter at least one count first', { type: 'warning' }); return; }
    UI.confirm({
      title: 'Finalize this distribution count?',
      text: pending + ' counted product(s) will replace their live counter quantity. Products not counted yet are left untouched, and anything that changed since it was counted is skipped and flagged for a recount instead of being overwritten.',
      ok: 'Finalize', danger: true
    }).then(function (yes) {
      if (!yes) return;
      Api.post('dist_count', {}, { action: 'finalize' }).then(function (r) {
        if (!r.ok) return fail(r, 'Could not finalize');
        var d = r.data || {};
        UI.toast('Distribution count finalized', (d.applied || 0) + ' product(s) updated' + (d.conflicts && d.conflicts.length ? ', ' + d.conflicts.length + ' need a recount (changed while counting)' : ''), { type: 'success', ms: 3500 });
        loadDistCount();
      });
    });
  }

  /* ============================================================ Reports */
  var rMonth = H.today().slice(0, 7), rTab = 'overview', rFrom = H.today().slice(0, 8) + '01', rTo = H.today();
  var rTables = {}, rLoaded = {};
  Nav.register('Reports', function () { loadReport(rTab); });

  /* ============================================================== Dashboard */
  var dbDate = H.today();
  Nav.register('Dashboard', loadDashboard);
  function loadDashboard(silent) {
    Api.get('dashboard', { date: dbDate }, { silent: !!silent }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the dashboard');
      var d = r.data, t = d.today, isToday = dbDate === H.today();
      document.getElementById('dbDateLabel').textContent = isToday ? 'Today, ' + H.fmtDate(dbDate) : H.fmtDate(dbDate);
      document.getElementById('dbStamp').textContent = 'updated ' + d.generated_at;
      document.getElementById('dbKpis').innerHTML =
        tile('--primary', 'list', 'Diagnosed', fmt(t.diagnosed) + ' <small>patients</small>', '<b>' + fmt(t.no_medicine) + '</b> with no medicine ordered') +
        tile('--warning', 'clock', 'Waiting', fmt(t.waiting) + ' <small>patients</small>', '<b>' + fmt(t.unpaid) + '</b> still to pay at reception') +
        tile('--success', 'check', 'Dispensed', fmt(t.dispensed) + ' <small>patients</small>', '<b>' + fmt(t.units_handed) + '</b> units handed over') +
        tile('--purple', 'pill', 'Units ordered', fmt(t.units_ordered) + ' <small>units</small>', '<b>' + fmt(Math.max(0, t.units_ordered - t.units_handed)) + '</b> still to hand over') +
        tile('--danger', 'alert', 'Out of stock', fmt(d.stock_out) + ' <small>medicines</small>', d.stock_out ? 'at zero or below' : 'nothing at zero');
      var tr = d.trend || [], any = tr.some(function (x) { return x.diagnosed || x.medicine; });
      var tb = document.getElementById('dbTrend');
      tb.innerHTML = any ? '<div id="dbTrendChart"></div><div class="chart-legend"><span><i style="background:var(--primary)"></i> Diagnosed</span><span><i style="background:var(--success)"></i> With medicine</span></div>' : '<div class="empty-state-small"><span class="h-icon" data-icon="inbox"></span> No diagnosis or medicine in these 14 days</div>';
      if (any) Charts.line('#dbTrendChart', { labels: tr.map(function (x) { return x.date.slice(8); }), series: [{ name: 'Diagnosed', values: tr.map(function (x) { return x.diagnosed; }) }, { name: 'With medicine', values: tr.map(function (x) { return x.medicine; }), color: getComputedStyle(document.documentElement).getPropertyValue('--success').trim() }], height: 120 });
      var sv = document.getElementById('dbSvc');
      sv.innerHTML = d.services.length ? '' : '<div class="empty-state-small"><span class="h-icon" data-icon="inbox"></span> Nobody diagnosed this day</div>';
      if (d.services.length) Charts.hbars('#dbSvc', { rows: d.services.map(function (s) { return { label: s.service, value: s.patients }; }) });
      var sf = d.staff || [], sTot = sf.reduce(function (a, x) { return a + x.patients; }, 0);
      document.getElementById('dbStaffSub').textContent = sf.length ? sf.length + ' staff, ' + fmt(sTot) + ' diagnoses recorded' : '';
      document.querySelector('#dbStaff tbody').innerHTML = sf.length ? sf.map(function (x) { return '<tr><td><b>' + esc(x.name) + '</b></td><td>' + (x.post ? esc(x.post) : '<span class="muted">-</span>') + '</td><td class="num"><b>' + fmt(x.patients) + '</b></td><td class="num"><b>' + fmt(x.drug_patients) + '</b></td><td class="num">' + fmt(x.drug_lines) + '</td><td class="num">' + fmt(x.drug_units) + '</td></tr>'; }).join('')
        : '<tr><td colspan="6"><div class="table-empty">' + Icons.svg('inbox') + '<span>Nobody diagnosed this day</span></div></td></tr>';
      Icons.hydrate(document.getElementById('page-Dashboard'));
    });
  }
  (function () {
    var di = document.getElementById('dbDate'); if (!di) return;
    di.value = dbDate;
    di.addEventListener('change', function () { if (di.value) { dbDate = di.value; document.getElementById('dbToday').disabled = dbDate === H.today(); loadDashboard(); } });
    document.getElementById('dbToday').addEventListener('click', function () { dbDate = H.today(); di.value = dbDate; this.disabled = true; loadDashboard(); });
  })();
  function money(v) { v = +v || 0; return v >= 1e9 ? (v / 1e9).toFixed(2) + ' B' : v >= 1e6 ? (v / 1e6).toFixed(1) + ' M' : fmt(Math.round(v)); }
  function tile(tok, icon, label, value, desc) {
    return '<div class="kpi-card kpi-rich" style="--c:var(' + tok + ')"><span class="kpi-top"><span class="kpi-ico">' + Icons.svg(icon) + '</span></span>' +
      '<span class="kpi-name">' + esc(label) + '</span><span class="kpi-value">' + value + '</span><span class="kpi-desc" title="' + esc(desc.replace(/<[^>]+>/g, '')) + '">' + desc + '</span></div>';
  }
  function monthLabel(ym) { return new Date(ym + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }); }
  /* which controls each tab needs: month picker, date range, the old printable page, the old screen */
  var R = {
    overview:       { sub: 'The pharmacy dashboard for one month', month: true, classic: '../reporting/housing.php' },
    consumption:    { sub: 'Medicines ordered in a period, with the amount and what is left at the counter', range: true, classic: '../reporting/manage_consommables.php', print: { url: '../reporting/print_consommation.php', label: 'Print', data: function () { return { p1: rFrom, p2: rTo }; } } },
    daily:          { sub: 'Units of each medicine ordered per day of the month', month: true, classic: '../reporting/manage_daily.php' },
    inventory:      { sub: 'Every medicine at the counter with its quantity and value', classic: '../reporting/manage_inventory.php', print: { url: '../reporting/inv_print.php', label: 'Print inventory', data: function () { return { req_code: 7 }; } } },
    inventory_cons: { sub: 'Non-medical consumables with their quantity and value', classic: '../reporting/manage_inventory_cons.php', print: { url: '../reporting/inv_print_cons_rec.php', label: 'Print inventory', data: function () { return { req_code: 7 }; } } },
    requisitions:   { sub: 'Prepare the requisition to the store, then the ones already confirmed', classic: '../reporting/manage_req.php' },
    losses:         { sub: 'The last 200 losses recorded', classic: '../reporting/manage_test_report.php' }
  };
  function postTo(url, data) {
    var f = document.getElementById('printForm'); f.action = url; f.innerHTML = '';
    Object.keys(data).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = data[k]; f.appendChild(i); });
    f.submit();
  }
  function showTab(tab) {
    rTab = tab; var c = R[tab];
    document.querySelectorAll('#page-Reports .r-tab').forEach(function (el) { el.classList.toggle('hidden', el.id !== 'rt-' + tab); });
    document.getElementById('rMonthWrap').classList.toggle('hidden', !c.month);
    document.getElementById('rRangeWrap').classList.toggle('hidden', !c.range);
    var pb = document.getElementById('rPrintClassic'); pb.hidden = !c.print; if (c.print) document.getElementById('rPrintLabel').textContent = c.print.label;
    document.getElementById('rClassic').href = c.classic;
    document.getElementById('rSub').textContent = c.sub;
    loadReport(tab);
    if (tab === 'requisitions') loadRequisition();
  }
  function loadReport(tab) {
    var params = { tab: tab };
    if (R[tab].month) params.month = rMonth;
    if (R[tab].range) { params.from = rFrom; params.to = rTo; }
    var key = JSON.stringify(params);
    if (rLoaded[tab] === key) return;     // already showing this exact data
    Api.get('reports', params).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the report');
      rLoaded[tab] = key;
      ({ overview: renderOverview, consumption: renderConsumption, daily: renderDaily, inventory: renderInventory, inventory_cons: renderInventoryCons, requisitions: renderRequisitions, losses: renderLosses })[tab](r);
      Icons.hydrate(document.getElementById('page-Reports'));
    });
  }
  function bigTable(id, cfg) {
    if (rTables[id]) return rTables[id];
    cfg.rows = []; cfg.pageSize = 5000; cfg.empty = cfg.empty || 'Nothing to show';
    var t = rTables[id] = UI.table(document.getElementById(id), cfg);
    var box = document.getElementById(cfg.searchBox); if (box) box.addEventListener('input', H.debounce(function (e) { t.search(e.target.value); }, 200));
    return t;
  }
  function foot(id, cells) { document.getElementById(id).innerHTML = '<tr>' + cells.map(function (c) { return '<th class="' + (c.cls || '') + '">' + c.html + '</th>'; }).join('') + '</tr>'; }
  function rowNo(r, i) { return '<span class="muted">' + (i + 1) + '</span>'; }

  /* A sparkline of the period: the line is scaled from zero to the row's own busiest bucket, so it shows
     the shape of demand rather than how big the medicine is next to the others. The number beside it
     carries the size. The box is stretched to whatever width the column gets, so the stroke is drawn with
     a non-scaling vector-effect or it would come out thicker one way than the other. */
  function miniTrend(vals, labels, unitLabel) {
    if (!vals || !vals.length) return '';
    var n = vals.length, W = 100, h = 16, pad = 1.6;
    var mx = Math.max.apply(null, vals);
    var open = '<svg class="mini-trend" viewBox="0 0 ' + W + ' ' + h + '" preserveAspectRatio="none" width="100%" height="' + h + '"';
    var base = '<line x1="0" y1="' + (h - pad) + '" x2="' + W + '" y2="' + (h - pad) + '" class="base" vector-effect="non-scaling-stroke"/>';
    if (!mx) return open + ' aria-hidden="true">' + base + '</svg>';
    var px = function (i) { return n === 1 ? W / 2 : (W * i / (n - 1)).toFixed(2); };
    var py = function (v) { return (h - pad - (h - pad * 2) * v / mx).toFixed(2); };
    var pts = vals.map(function (v, i) { return px(i) + ',' + py(v); }).join(' ');
    var area = '<polygon class="ar" points="' + px(0) + ',' + (h - pad) + ' ' + pts + ' ' + px(n - 1) + ',' + (h - pad) + '"/>';
    var line = '<polyline class="ln" points="' + pts + '" vector-effect="non-scaling-stroke"/>';
    var peak = vals.indexOf(mx);
    var when = labels && labels[peak] ? labels[peak] : (unitLabel || 'day') + ' ' + (peak + 1);
    var tip = 'Busiest: ' + when + ', ' + fmt(mx) + ' units';
    return open + ' title="' + esc(tip) + '" aria-label="' + esc(tip) + '">' + base + area + line + '</svg>';
  }

  function renderOverview(r) {
    var d = r.data, cur = d.is_current, mLabel = monthLabel(d.month);
    document.getElementById('rSub').textContent = mLabel + (cur ? ', up to today' : '') + '. Stock values are as of now.';
    var dm = d.dispensed.month, dt = d.dispensed.today, pct = dm.ordered ? Math.round(100 * dm.handed_over / dm.ordered) : 0;
    document.getElementById('rKpis').innerHTML =
      tile('--primary', 'stock', 'Medicine stock value', money(d.stock.med_value) + ' <small>RWF</small>', '<b>' + fmt(d.stock.med_products) + '</b> products') +
      tile('--teal', 'clipboard', 'Consumables value', money(d.stock.cons_value) + ' <small>RWF</small>', '<b>' + fmt(d.stock.cons_items) + '</b> non-medical items') +
      (cur ? tile('--success', 'pill', 'Ordered today', fmt(dt.ordered) + ' <small>units</small>', '<b>' + fmt(dt.handed_over) + '</b> handed over so far')
           : tile('--success', 'pill', 'Average per day', fmt(dm.per_day) + ' <small>units</small>', 'over <b>' + fmt(dm.days) + '</b> days with orders')) +
      tile('--purple', 'activity', 'Ordered (month)', fmt(dm.ordered) + ' <small>units</small>', '<b>' + fmt(dm.handed_over) + '</b> handed over (' + pct + '%)') +
      tile('--warning', 'list', 'Requisitions', fmt(d.requisitions.meds) + ' <small>meds</small>' + (d.requisitions.consumables === null ? '' : ' <small>+ ' + fmt(d.requisitions.consumables) + ' cons.</small>'), '<b>' + fmt(d.requisitions.confirmed) + '</b> confirmed, <b>' + fmt(d.requisitions.pending) + '</b> pending') +
      tile('--danger', 'alert', 'Losses', money(d.losses.value) + ' <small>RWF</small>', '<b>' + fmt(d.losses.units) + '</b> units lost this month');
    document.getElementById('rTopSub').textContent = d.top.length ? 'units ordered in ' + mLabel : '';
    document.getElementById('rTop').innerHTML = d.top.length ? '' : '<div class="empty-state-small"><span class="h-icon" data-icon="inbox"></span> Nothing ordered in this month</div>';
    if (d.top.length) Charts.hbars('#rTop', { rows: d.top.map(function (t) { return { label: t.description, value: t.qty }; }) });
    document.getElementById('rTrendSub').textContent = d.trend.length ? 'ordered vs handed over' : '';
    var trendBox = document.getElementById('rTrend');
    trendBox.innerHTML = d.trend.length ? '<div id="rTrendChart"></div><div class="chart-legend"><span><i style="background:var(--primary)"></i> Ordered</span><span><i style="background:var(--success)"></i> Handed over</span></div>' : '<div class="empty-state-small"><span class="h-icon" data-icon="inbox"></span> Nothing ordered in this month</div>';
    if (d.trend.length) Charts.line('#rTrendChart', { labels: d.trend.map(function (t) { return t.date.slice(8); }), series: [{ name: 'Ordered', values: d.trend.map(function (t) { return t.qty; }) }, { name: 'Handed over', values: d.trend.map(function (t) { return t.handed; }), color: getComputedStyle(document.documentElement).getPropertyValue('--success').trim() }], height: 180 });
    document.querySelector('#rLosses tbody').innerHTML = d.recent_losses.length ? d.recent_losses.map(function (l) { return '<tr><td><b>' + esc(l.description) + '</b></td><td class="nowrap">' + esc(H.fmtDate(l.date)) + '</td><td class="num">' + fmt(l.qty) + '</td><td class="num">' + fmt(l.value) + '</td><td class="muted">' + esc(l.comment) + '</td></tr>'; }).join('')
      : '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No losses recorded</span></div></td></tr>';
    document.querySelector('#rLow tbody').innerHTML = d.lowest_stock.length ? d.lowest_stock.map(function (l) { return '<tr><td><b>' + esc(l.description) + '</b></td><td class="num' + (l.qty <= 0 ? ' text-danger bold' : '') + '">' + fmt(l.qty) + '</td><td class="num">' + fmt(l.unit_price) + '</td></tr>'; }).join('')
      : '<tr><td colspan="3"><div class="table-empty">' + Icons.svg('inbox') + '<span>No products</span></div></td></tr>';
  }
  function renderConsumption(r) {
    var rows = r.data || [];
    document.getElementById('rSub').textContent = 'Medicines ordered from ' + H.fmtDate(r.from) + ' to ' + H.fmtDate(r.to) + '. "At counter" is the quantity there now.';
    document.getElementById('rConsCount').innerHTML = '<b>' + rows.length + '</b> medicine' + (rows.length === 1 ? '' : 's') + ', <b>' + fmt(r.total_qty) + '</b> units';
    var cLabels = (r.buckets || []).map(function (b) { return r.by_day ? H.fmtDate(b) : monthLabel(b); });
    bigTable('rConsTable', { searchBox: 'rConsSearch', empty: 'Nothing ordered in this period', columns: [
      { key: 'n', render: rowNo }, { key: 'description', render: function (x) { return '<b>' + esc(x.description) + '</b>'; } },
      { key: 'series', cls: 'spark-cell', render: function (x) { return miniTrend(x.series, cLabels, r.by_day ? 'day' : 'month'); } },
      { key: 'qty', cls: 'num', render: function (x) { return '<b class="text-danger">' + fmt(x.qty) + '</b>'; } },
      { key: 'handed', cls: 'num', render: function (x) { return x.handed === x.qty ? fmt(x.handed) : '<span class="text-warning bold">' + fmt(x.handed) + '</span>'; } },
      { key: 'amount', cls: 'num', render: function (x) { return fmt(x.amount); } },
      { key: 'stock', cls: 'num', render: function (x) { return fmt(x.stock); } },
      { key: 'stock_value', cls: 'num', render: function (x) { return fmt(x.stock_value); } }
    ] }).setRows(rows);
    var cTotals = (r.buckets || []).map(function (_, i) { return rows.reduce(function (a, x) { return a + ((x.series && x.series[i]) || 0); }, 0); });
    foot('rConsFoot', [{ html: '' }, { html: 'Total' }, { html: miniTrend(cTotals, cLabels, r.by_day ? 'day' : 'month'), cls: 'spark-cell' }, { html: fmt(r.total_qty), cls: 'num' }, { html: '' }, { html: fmt(r.total_amount), cls: 'num' }, { html: '' }, { html: fmt(r.total_stock_value), cls: 'num' }]);
  }
  function renderDaily(r) {
    var rows = r.data || [], days = r.days;
    document.getElementById('rSub').textContent = 'Units of each medicine ordered per day in ' + monthLabel(r.month) + ', most used first.';
    document.getElementById('rDailyCount').innerHTML = '<b>' + rows.length + '</b> medicine' + (rows.length === 1 ? '' : 's') + ', <b>' + fmt(r.total) + '</b> units';
    var t = document.getElementById('rDailyTable'), head = '<tr><th class="sticky-1">#</th><th class="sticky-2">Medicine</th><th class="sticky-3">Month</th>';
    for (var d = 1; d <= days; d++) head += '<th class="num day">' + d + '</th>';
    t.tHead.innerHTML = head + '<th class="num tot">Total</th></tr>';
    var dLabels = []; for (var q = 1; q <= days; q++) dLabels.push('day ' + q);
    t.tFoot.innerHTML = '<tr><th class="sticky-1"></th><th class="sticky-2">Total</th><th class="sticky-3">' + miniTrend(r.day_totals, dLabels, 'day') + '</th>' + r.day_totals.map(function (v) { return '<th class="num day">' + (v ? fmt(v) : '') + '</th>'; }).join('') + '<th class="num tot">' + fmt(r.total) + '</th></tr>';
    var cols = [{ key: 'n', cls: 'sticky-1', render: rowNo }, { key: 'description', cls: 'sticky-2', render: function (x) { return '<b>' + esc(x.description) + '</b>'; } },
      { key: 'series', cls: 'sticky-3', render: function (x) { return miniTrend(x.days, dLabels, 'day'); } }];
    for (var i = 0; i < days; i++) (function (i) { cols.push({ key: 'd' + i, cls: 'num day', render: function (x) { return x.days[i] ? fmt(x.days[i]) : '<span class="zero"></span>'; } }); })(i);
    cols.push({ key: 'total', cls: 'num tot', render: function (x) { return '<b class="text-danger">' + fmt(x.total) + '</b>'; } });
    if (rTables.rDailyTable) { delete rTables.rDailyTable; }
    bigTable('rDailyTable', { searchBox: 'rDailySearch', empty: 'Nothing ordered in this month', columns: cols }).setRows(rows);
  }
  function invColumns(label) {
    return [{ key: 'n', render: rowNo }, { key: 'description', render: function (x) { return '<b>' + esc(x.description) + '</b>'; } },
      { key: 'unit_price', cls: 'num', render: function (x) { return fmt(x.unit_price, x.unit_price % 1 ? 2 : 0); } },
      { key: 'qty', cls: 'num', render: function (x) { return x.qty <= 0 ? '<span class="text-danger bold">' + fmt(x.qty) + '</span>' : fmt(x.qty); } },
      { key: 'value', cls: 'num', render: function (x) { return fmt(x.value); } }];
  }
  function renderInventory(r) {
    var rows = r.data || [];
    document.getElementById('rInvCount').innerHTML = '<b>' + rows.length + '</b> medicines, <b>' + fmt(r.total_value) + '</b> RWF';
    bigTable('rInvTable', { searchBox: 'rInvSearch', sort: 'description', columns: invColumns() }).setRows(rows);
    foot('rInvFoot', [{ html: '' }, { html: 'Total' }, { html: '' }, { html: '' }, { html: fmt(r.total_value), cls: 'num' }]);
  }
  function renderInventoryCons(r) {
    var rows = r.data || [];
    document.getElementById('rInvcCount').innerHTML = '<b>' + rows.length + '</b> items, <b>' + fmt(r.total_value) + '</b> RWF';
    bigTable('rInvcTable', { searchBox: 'rInvcSearch', sort: 'description', columns: invColumns() }).setRows(rows);
    foot('rInvcFoot', [{ html: '' }, { html: 'Total' }, { html: '' }, { html: '' }, { html: fmt(r.total_value), cls: 'num' }]);
  }
  /* ---- the requisition being prepared (counter -> store) ---- */
  var rq = null, rqProduct = null, rqLowRows = [], rqSent = { meds: [], cons: [] }, rqKind = 'meds', rqTable = null;
  function loadRequisition() {
    Api.get('requisition', { action: 'current' }, { silent: true }).then(function (r) { if (r.ok) renderRq(r.data); else fail(r, 'Could not load the requisition'); });
    Api.get('requisition', { action: 'low' }, { silent: true }).then(function (r) { if (r.ok) renderRqLow(r.data || [], r.count || 0); });
    Api.get('requisition', { action: 'pending' }, { silent: true }).then(function (r) { if (r.ok) renderRqWaiting(r.data || []); });
  }
  function rqOnIt(pid) { return !!(rq && rq.lines.some(function (l) { return l.prod_id === pid; })); }
  function renderRq(d) {
    rq = d;
    document.getElementById('rqCode').textContent = d.req_number;
    var di = document.getElementById('rqDate'); if (d.is_new) { if (!di.value) di.value = H.today(); } else di.value = d.date;
    var ci = document.getElementById('rqComment'); if (!d.is_new) ci.value = d.comment;
    var st = document.getElementById('rqState');
    st.className = 'badge ' + (d.sent ? 'b-waiting' : d.lines.length ? 'b-done' : 'b-neutral');
    st.textContent = d.sent ? 'sent, waiting for the store' : d.lines.length ? 'being prepared' : 'new';
    /* steps */
    document.getElementById('rqStep1').className = d.lines.length ? 'done' : 'on';
    document.getElementById('rqStep2').className = d.lines.length && !d.sent ? 'on' : d.sent ? 'done' : '';
    document.getElementById('rqStep3').className = d.sent ? 'done' : '';
    document.getElementById('rqPanel').classList.toggle('no-ledger', !d.ledger_in_use);
    var tb = document.querySelector('#rqLines tbody');
    tb.innerHTML = d.lines.length ? d.lines.map(function (l, i) {
      var qty = d.can_edit
        ? '<div class="stepper"><button type="button" class="step" data-rq-step="-1" tabindex="-1">−</button><input class="give-qty rq-line-qty" type="number" min="1" value="' + l.order_qtty + '" data-prod="' + l.prod_id + '" data-was="' + l.order_qtty + '"><button type="button" class="step" data-rq-step="1" tabindex="-1">+</button></div>'
        : '<b>' + fmt(l.order_qtty) + '</b>';
      return '<tr data-prod="' + l.prod_id + '"><td><span class="muted">' + (i + 1) + '</span></td><td><b>' + esc(l.description) + '</b></td><td class="num">' + fmt(l.counter_qty) + '</td><td class="num rq-store-col">' + (l.store_balance === null ? '<span class="muted">-</span>' : fmt(l.store_balance)) + '</td><td class="num">' + qty + '</td>' +
        '<td class="no-print"><div class="row-actions">' + (d.can_edit ? '<button class="care-btn ghost" data-rq-remove="' + l.prod_id + '" title="Take this line out">Remove</button>' : '') + '</div></td></tr>';
    }).join('') : '<tr><td colspan="6"><div class="table-empty">' + Icons.svg('inbox') + '<span>Nothing on it yet. Search a medicine above, or pick one from the list on the right.</span></div></td></tr>';
    /* summary */
    document.getElementById('rqSummaryBody').innerHTML =
      '<div class="progress-row"><span>Medicines</span><b>' + d.lines.length + '</b></div>' +
      '<div class="progress-row"><span>Units requested</span><b>' + fmt(d.units) + '</b></div>' +
      '<div class="progress-row"><span>Status</span><b class="' + (d.sent ? 'text-warning' : d.lines.length ? 'text-success' : 'muted') + '">' + (d.sent ? 'Sent, waiting for the store' : d.lines.length ? 'Ready to send' : 'Empty') + '</b></div>' +
      (d.sent ? '<div class="hint" style="margin-top:6px">It is in the waiting list below. You can still add or take out lines until the store confirms, then send again.</div>' : '');
    var sb = document.getElementById('rqSend'); sb.disabled = !d.can_edit || !d.lines.length; document.getElementById('rqSendLabel').textContent = d.sent ? 'Send again' : 'Send to the store';
    var pb = document.getElementById('rqPrint'); pb.hidden = !d.lines.length; pb.dataset.req = d.req_number;
    document.getElementById('rqAdd').disabled = !d.can_edit;
    renderRqLow(rqLowRows, rqLowRows.length);
    Icons.hydrate(document.getElementById('rt-requisitions'));
  }
  function renderRqLow(rows, count) {
    rqLowRows = rows;
    document.getElementById('rqLowCount').textContent = count;
    var box = document.getElementById('rqLow');
    box.innerHTML = rows.length ? rows.slice(0, 12).map(function (p) {
      var on = rqOnIt(p.prod_id);
      return '<div class="alert-row rq-low-row"><span class="ico ' + (p.counter_qty <= 0 ? 'danger' : 'warning') + '"><span class="h-icon" data-icon="pill"></span></span><div><strong>' + esc(p.description) + '</strong><span class="meta">' + (p.counter_qty <= 0 ? '<b class="text-danger">none left</b>' : '<b>' + fmt(p.counter_qty) + '</b> left') + ', alert at ' + p.threshold + (p.store_balance === null ? '' : ', store has ' + fmt(p.store_balance)) + '</span></div>' +
        (on ? '<span class="badge b-done">on it</span>' : p.suggest <= 0 ? '<span class="badge b-danger">store empty</span>' : (rq && rq.can_edit ? '<button class="care-btn" data-rq-quick="' + p.prod_id + '" data-qty="' + p.suggest + '" title="Add ' + fmt(p.suggest) + ' units">+ ' + fmt(p.suggest) + '</button>' : '')) + '</div>';
    }).join('') + (count > 12 ? '<div class="hint" style="margin-top:6px">' + (count - 12) + ' more in the Stock module</div>' : '')
      : '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> Nothing is low at the counter</div>';
    Icons.hydrate(box);
  }
  function renderRqWaiting(rows) {
    document.getElementById('rqWaitCount').textContent = rows.length;
    document.getElementById('rqWaitPanel').classList.toggle('none-waiting', !rows.length);
    document.getElementById('rqWaitSub').textContent = rows.length
      ? (rows.length === 1 ? 'One requisition is with the store' : rows.length + ' requisitions are with the store') + ', waiting to be confirmed'
      : 'nothing is with the store right now';
    document.querySelector('#rqWaitTable tbody').innerHTML = rows.length ? rows.map(function (x) {
      var age = x.days_waiting === null || x.days_waiting === undefined ? ''
        : x.days_waiting === 0 ? '<span class="wait-pill wait-ok">today</span>'
        : '<span class="wait-pill ' + (x.days_waiting >= 7 ? 'wait-long' : x.days_waiting >= 3 ? 'wait-mid' : 'wait-ok') + '">' + x.days_waiting + ' day' + (x.days_waiting === 1 ? '' : 's') + '</span>';
      return '<tr data-req="' + x.req_number + '"><td><b>' + x.req_number + '</b>' + (rq && x.req_number === rq.req_number ? ' <span class="muted small">(the one above)</span>' : '') + '</td>' +
        '<td class="nowrap">' + esc(H.fmtDate(x.date)) + ' ' + age + '</td>' +
        '<td class="num">' + fmt(x.lines) + '</td><td class="num"><b>' + fmt(x.units) + '</b></td>' +
        '<td>' + (x.comment ? esc(x.comment) : '<span class="muted">none</span>') + '</td><td>' + esc(x.by) + '</td>' +
        '<td class="no-print"><div class="row-actions"><button class="care-btn ghost" data-rq-view="' + x.req_number + '">View</button><button class="care-btn ghost" data-print-req="' + x.req_number + '">Print</button></div></td></tr>';
    }).join('') : '<tr><td colspan="7"><div class="table-empty">' + Icons.svg('check') + '<span>Nothing is waiting. What you send appears here until the store confirms it.</span></div></td></tr>';
    Icons.hydrate(document.getElementById('rqWaitPanel'));
  }
  function rqPost(action, data, okMsg) {
    return Api.post('requisition', Object.assign({ req_number: rq.req_number }, data), { action: action }).then(function (r) {
      if (!r.ok) { if (r.code === 'stale') loadRequisition(); fail(r, okMsg ? 'Not ' + okMsg : 'Not saved'); return null; }
      renderRq(r.data);
      Api.get('requisition', { action: 'pending' }, { silent: true }).then(function (p) { if (p.ok) renderRqWaiting(p.data || []); });
      return r;
    });
  }
  function rqAddLine(pid, qty, focusBack) {
    if (!rq) return;
    if (!pid) { UI.toast('Pick a medicine', 'Choose one from the list', { type: 'warning' }); document.getElementById('rqProduct').focus(); return; }
    if (qty <= 0) { UI.toast('Enter a quantity', 'How many units does the counter need?', { type: 'warning' }); document.getElementById('rqQty').focus(); return; }
    var btn = document.getElementById('rqAdd'); btn.disabled = true;
    rqPost('add', { date: document.getElementById('rqDate').value || H.today(), comment: document.getElementById('rqComment').value, product: pid, qtty: qty }, 'added').then(function (r) {
      btn.disabled = false;
      if (!r) return;
      document.getElementById('rqProduct').value = ''; document.getElementById('rqProductId').value = ''; document.getElementById('rqQty').value = ''; rqProduct = null;
      document.getElementById('rqProductHint').textContent = 'Added. Search the next one.';
      if (focusBack) document.getElementById('rqProduct').focus();
      var tr = document.querySelector('#rqLines tr[data-prod="' + pid + '"]'); if (tr) { tr.classList.add('flash'); setTimeout(function () { tr.classList.remove('flash'); }, 1200); }
    });
  }
  var rqSaveQty = H.debounce(function (input) {
    var qty = parseInt(input.value, 10) || 0, pid = +input.dataset.prod;
    if (qty <= 0) { input.value = input.dataset.was; return; }
    if (qty === +input.dataset.was) return;
    rqPost('update', { product: pid, qtty: qty }, 'changed').then(function (r) { if (!r) { input.value = input.dataset.was; } });
  }, 500);
  function rqSend() {
    if (!rq || !rq.lines.length) return;
    UI.confirm({ title: 'Send requisition ' + rq.req_number + ' to the store?', text: rq.lines.length + ' medicine' + (rq.lines.length === 1 ? '' : 's') + ', ' + fmt(rq.units) + ' units. The store will confirm it and move the stock to the counter.', ok: 'Yes, send' }).then(function (yes) {
      if (!yes) return;
      rqPost('send', {}, 'sent').then(function (r) { if (r) UI.toast('Sent', 'Requisition ' + rq.req_number + ' is with the store', { type: 'success' }); });
    });
  }
  function rqView(n) {
    Api.get('requisition', { action: 'lines', req_number: n }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not open it');
      var d = r.data;
      document.getElementById('rqvTitle').textContent = 'Requisition ' + d.req_number;
      document.getElementById('rqvSub').textContent = H.fmtDate(d.date) + (d.comment ? ', ' + d.comment : '') + (d.confirmed ? '. Confirmed by the store.' : d.sent ? '. Sent, waiting for the store.' : '. Not sent yet.');
      document.querySelector('#rqvTable tbody').innerHTML = d.lines.map(function (l, i) { return '<tr><td><span class="muted">' + (i + 1) + '</span></td><td><b>' + esc(l.description) + '</b></td><td class="num">' + fmt(l.prev_qtty) + '</td><td class="num"><b>' + fmt(l.order_qtty) + '</b></td></tr>'; }).join('') || '<tr><td colspan="4"><div class="table-empty"><span>No lines</span></div></td></tr>';
      document.getElementById('rqvPrint').dataset.req = d.req_number;
      UI.openModal('#rqViewModal');
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    UI.typeahead(document.getElementById('rqProduct'), {
      source: function (q) { return Api.get('requisition', { action: 'products', q: q }, { silent: true }).then(function (r) { return (r.data || []).map(function (p) { return { code: fmt(p.counter_qty), label: p.description + (rqOnIt(p.prod_id) ? '  (already on it)' : ''), p: p }; }); }); },
      onPick: function (it) { rqProduct = it.p; document.getElementById('rqProductId').value = it.p.prod_id; document.getElementById('rqProductHint').innerHTML = '<b>' + esc(it.p.description) + '</b>: ' + fmt(it.p.counter_qty) + ' at the counter now' + (it.p.store_balance === null ? '' : ', ' + fmt(it.p.store_balance) + ' in the store') + '. Type the quantity and press Enter.'; document.getElementById('rqQty').focus(); }
    });
    document.getElementById('rqProduct').addEventListener('input', function () { rqProduct = null; document.getElementById('rqProductId').value = ''; });
    document.getElementById('rqAdd').addEventListener('click', function () { rqAddLine(+document.getElementById('rqProductId').value, parseInt(document.getElementById('rqQty').value, 10) || 0, true); });
    document.getElementById('rqQty').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); rqAddLine(+document.getElementById('rqProductId').value, parseInt(document.getElementById('rqQty').value, 10) || 0, true); } });
    document.getElementById('rqSend').addEventListener('click', rqSend);
    document.getElementById('rqPrint').addEventListener('click', function () { postTo('../reporting/print_req.php', { req_code: this.dataset.req }); });
    document.getElementById('rqvPrint').addEventListener('click', function () { postTo('../reporting/print_req.php', { req_code: this.dataset.req }); });
    document.getElementById('rt-requisitions').addEventListener('click', function (e) {
      var b;
      if ((b = e.target.closest('[data-rq-remove]'))) { rqPost('remove', { product: +b.dataset.rqRemove }, 'removed'); return; }
      if ((b = e.target.closest('[data-rq-quick]'))) { rqAddLine(+b.dataset.rqQuick, +b.dataset.qty, false); return; }
      if ((b = e.target.closest('[data-rq-step]'))) { var inp = b.parentNode.querySelector('.rq-line-qty'); inp.value = Math.max(1, (parseInt(inp.value, 10) || 0) + (+b.dataset.rqStep)); rqSaveQty(inp); return; }
      if ((b = e.target.closest('[data-rq-view]'))) { rqView(+b.dataset.rqView); return; }
      if ((b = e.target.closest('tr[data-req]')) && !e.target.closest('button')) { rqView(+b.dataset.req); }
    });
    document.getElementById('rt-requisitions').addEventListener('input', function (e) { if (e.target.classList.contains('rq-line-qty')) rqSaveQty(e.target); });
    document.getElementById('rReqKind').addEventListener('tab:change', function (e) { rqKind = e.detail.value; renderSentList(); });
  });
  function renderSentList() {
    var rows = rqSent[rqKind] || [];
    document.getElementById('rReqSub').textContent = rows.length + ' requisition' + (rows.length === 1 ? '' : 's');
    if (!rqTable) rqTable = bigTable('rReqTable', { sort: 'req_number', dir: 'desc', empty: 'No confirmed requisition yet', rowAttrs: function (x) { return 'data-req="' + x.req_number + '"'; }, columns: [
      { key: 'req_number', render: function (x) { return '<b>' + x.req_number + '</b>'; } },
      { key: 'date', cls: 'nowrap', render: function (x) { return esc(H.fmtDate(x.date)); } },
      { key: 'comment', render: function (x) { return x.comment ? esc(x.comment) : '<span class="muted">none</span>'; } },
      { key: 'by' },
      { key: 'p', cls: 'no-print', render: function (x) { return '<div class="row-actions">' + (rqKind === 'meds' ? '<button class="care-btn ghost" data-rq-view="' + x.req_number + '">View</button><button class="care-btn ghost" data-print-req="' + x.req_number + '">Print</button>' : '') + '</div>'; } }
    ] });
    rqTable.setRows(rows);
  }
  function renderRequisitions(r) {
    loadRequisition();
    rqSent = { meds: r.data.meds || [], cons: r.data.cons || [] };
    document.getElementById('rReqMedN').textContent = rqSent.meds.length; document.getElementById('rReqConsN').textContent = rqSent.cons.length;
    renderSentList();
  }
  function renderLosses(r) {
    var rows = r.data || [];
    document.getElementById('rLossCount').innerHTML = '<b>' + rows.length + '</b> loss' + (rows.length === 1 ? '' : 'es') + ', <b>' + fmt(r.total_value) + '</b> RWF';
    bigTable('rLossTable', { searchBox: 'rLossSearch', empty: 'No losses recorded', columns: [
      { key: 'n', render: rowNo }, { key: 'description', render: function (x) { return '<b>' + esc(x.description) + '</b>'; } },
      { key: 'date', cls: 'nowrap', render: function (x) { return esc(H.fmtDate(x.date)); } },
      { key: 'comment', render: function (x) { return x.comment ? esc(x.comment) : '<span class="muted">none</span>'; }, search: function (x) { return x.comment; } },
      { key: 'qty', cls: 'num', render: function (x) { return fmt(x.qty); } },
      { key: 'unit_price', cls: 'num', render: function (x) { return fmt(x.unit_price, x.unit_price % 1 ? 2 : 0); } },
      { key: 'value', cls: 'num', render: function (x) { return fmt(x.value); } },
      { key: 'by', render: function (x) { return x.by ? esc(x.by) : '<span class="muted">-</span>'; }, search: function (x) { return x.by; } }
    ] }).setRows(rows);
    foot('rLossFoot', [{ html: '' }, { html: 'Total' }, { html: '' }, { html: '' }, { html: '' }, { html: '' }, { html: fmt(r.total_value), cls: 'num' }, { html: '' }]);
  }

  /* ---- Losses: Record losses / Losses historic ---- */
  var lsProduct = null, lsReady = false;
  function lsEl(id) { return document.getElementById(id); }
  function lsShow(which) {
    document.querySelectorAll('#rt-losses .ls-pane').forEach(function (el) { el.classList.toggle('hidden', el.id !== 'ls-' + which); });
    if (which === 'record') lsLoadReasons(); else loadReport('losses');
  }
  function lsLoadReasons() {
    if (lsReady) return;
    Api.get('losses', { action: 'products', q: '' }, { silent: true }).then(function (r) {
      if (!r.ok) return;
      lsReady = true;
      lsEl('lsReason').innerHTML = '<option value="">Select a reason</option>' + (r.reasons || []).map(function (x) { return '<option>' + esc(x) + '</option>'; }).join('');
    });
  }
  function lsUpdateSummary() {
    var qty = parseInt(lsEl('lsQty').value, 10) || 0, box = lsEl('lsSummary');
    if (!lsProduct || !qty) { box.innerHTML = ''; return; }
    var after = lsProduct.counter_qty - qty, value = qty * lsProduct.unit_price;
    box.innerHTML = '<div class="alert-box' + (after < 0 ? ' danger' : '') + '"><div><b>' + esc(lsProduct.description) + '</b>: ' + fmt(lsProduct.counter_qty) + ' at the counter now, ' +
      (after < 0 ? '<b>not enough stock for this loss.</b>' : '<b>' + fmt(after) + '</b> after the loss') + '<span>Value lost: ' + fmt(Math.round(value)) + ' RWF</span></div></div>';
  }
  /* the comment box only appears when the reason is Other; any other reason is explained by itself */
  function lsToggleComment() {
    var other = lsEl('lsReason').value === 'Other';
    lsEl('lsCommentWrap').classList.toggle('hidden', !other);
    if (!other) lsEl('lsComment').value = '';
  }
  function lsReset() {
    lsProduct = null;
    ['lsProduct', 'lsProductId', 'lsQty', 'lsComment'].forEach(function (id) { lsEl(id).value = ''; });
    lsEl('lsReason').value = ''; lsToggleComment(); lsEl('lsDate').value = H.today(); lsEl('lsDate').max = H.today();
    lsEl('lsProductHint').textContent = 'Search a medicine to see how much is at the counter.'; lsEl('lsSummary').innerHTML = '';
  }
  function lsSave() {
    var qty = parseInt(lsEl('lsQty').value, 10) || 0, reason = lsEl('lsReason').value, comment = lsEl('lsComment').value.trim();
    if (!lsProduct) { UI.toast('Pick a medicine', 'Choose one from the list', { type: 'warning' }); lsEl('lsProduct').focus(); return; }
    if (qty <= 0) { UI.toast('Enter the quantity lost', 'It must be greater than zero', { type: 'warning' }); lsEl('lsQty').focus(); return; }
    if (qty > lsProduct.counter_qty) { UI.toast('Not enough stock', 'Only ' + fmt(lsProduct.counter_qty) + ' at the counter', { type: 'warning' }); return; }
    if (!reason) { UI.toast('Choose a reason', '', { type: 'warning' }); lsEl('lsReason').focus(); return; }
    if (reason === 'Other' && !comment) { UI.toast('Write a comment', 'Explain the loss when the reason is Other', { type: 'warning' }); lsEl('lsComment').focus(); return; }
    var btn = lsEl('lsSave'); btn.disabled = true;
    Api.post('losses', { product: lsProduct.prod_id, qtty: qty, date: lsEl('lsDate').value, reason: reason, comment: comment }, { action: 'record' }).then(function (r) {
      btn.disabled = !CAN;
      if (!r.ok) return fail(r, 'Could not record the loss');
      UI.toast('Loss recorded', fmt(qty) + ' x ' + r.data.description + '. ' + fmt(r.data.counter_qty) + ' left at the counter.', { type: 'success', ms: 3500 });
      lsReset();
      delete rLoaded.losses; rLoaded.inventory = null; rLoaded.overview = null;   // the history, inventory and overview now differ
      lsEl('lsProduct').focus();
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    lsEl('lsTabs').addEventListener('tab:change', function (e) { e.stopPropagation(); lsShow(e.detail.value); });
    UI.typeahead(lsEl('lsProduct'), {
      source: function (q) { return Api.get('losses', { action: 'products', q: q }, { silent: true }).then(function (r) { return (r.data || []).map(function (p) { return { code: fmt(p.counter_qty), label: p.description, p: p }; }); }); },
      onPick: function (it) {
        lsProduct = it.p; lsEl('lsProductId').value = it.p.prod_id;
        lsEl('lsProductHint').innerHTML = '<b>' + esc(it.p.description) + '</b>: ' + fmt(it.p.counter_qty) + ' at the counter now. Type the quantity lost.';
        lsEl('lsQty').focus(); lsUpdateSummary();
      }
    });
    lsEl('lsProduct').addEventListener('input', function () { lsProduct = null; lsEl('lsProductId').value = ''; lsUpdateSummary(); });
    lsEl('lsQty').addEventListener('input', lsUpdateSummary);
    lsEl('lsReason').addEventListener('change', function () { lsToggleComment(); if (lsEl('lsReason').value === 'Other') lsEl('lsComment').focus(); });
    lsEl('lsSave').addEventListener('click', lsSave);
    lsEl('lsClear').addEventListener('click', lsReset);
    lsReset(); lsLoadReasons();
  });
  document.addEventListener('DOMContentLoaded', function () {
    var mi = document.getElementById('rMonth'); mi.value = rMonth; mi.max = rMonth;
    mi.addEventListener('change', function () { if (mi.value) { rMonth = mi.value; document.getElementById('rThisMonth').disabled = rMonth === H.today().slice(0, 7); loadReport(rTab); } });
    document.getElementById('rThisMonth').addEventListener('click', function () { mi.value = H.today().slice(0, 7); mi.dispatchEvent(new Event('change')); });
    document.getElementById('rFrom').value = rFrom; document.getElementById('rTo').value = rTo;
    document.getElementById('rApply').addEventListener('click', function () { var a = document.getElementById('rFrom').value, b = document.getElementById('rTo').value; if (a && b) { rFrom = a; rTo = b; loadReport(rTab); } });
    document.getElementById('rTabs').addEventListener('tab:change', function (e) { showTab(e.detail.value); });
    document.getElementById('rPrintClassic').addEventListener('click', function () { var c = R[rTab]; if (c.print) postTo(c.print.url, c.print.data()); });
    document.getElementById('page-Reports').addEventListener('click', function (e) { var b = e.target.closest('[data-print-req]'); if (b) postTo('../reporting/print_req.php', { req_code: b.dataset.printReq }); });
  });

  /* ================================================== global delegation */
  document.addEventListener('page:show', function () { document.querySelectorAll('.modal-overlay.open').forEach(function (m) { UI.closeModal(m); }); if (Nav.current() !== 'Dispense') watchUnpaid(false); });
  document.addEventListener('DOMContentLoaded', function () {
    gate();
    gateManageCount();
    if (window.OPEN_VISIT) { cur = { client: window.OPEN_VISIT.client, date: window.OPEN_VISIT.date }; setTimeout(function () { Nav.show('Dispense'); }, 0); }
    else { try { var s = JSON.parse(sessionStorage.getItem('live:dispense-visit') || 'null'); if (s && s.client) cur = s; } catch (e) {} }
    document.body.addEventListener('click', function (e) {
      var t;
      if ((t = e.target.closest('[data-page-jump]'))) { e.preventDefault(); if (!t.disabled) Nav.show(t.dataset.pageJump); return; }
      if ((t = e.target.closest('[data-open-visit]'))) { e.preventDefault(); openVisit(t.dataset.openVisit, t.dataset.visitDate); return; }
      if ((t = e.target.closest('#page-Dispense .step'))) { var inp = t.parentNode.querySelector('.give-qty'); setQty(inp, (parseInt(inp.value, 10) || 0) + (+t.dataset.step)); return; }
      if ((t = e.target.closest('[data-give-all]'))) { var inp2 = t.closest('td').querySelector('.give-qty'); setQty(inp2, +inp2.dataset.prescribed); return; }
      if (e.target.closest('#dConfirm')) { confirmDispense(false); return; }
      if (e.target.closest('#dOverride')) { confirmDispense(true); return; }
      if ((t = e.target.closest('#dFiche'))) {
        /* the legacy fiche page also receives code/date/pharmacy=2 by POST (pointage.php did the same) */
        var f = document.getElementById('ficheForm'); f.action = t.dataset.url; f.code.value = cur.client; f.date.value = cur.date; f.submit();
        setTimeout(function () { if (cur) loadVisit(cur.client, cur.date); }, 4000);
        return;
      }
      if ((t = e.target.closest('[data-action]'))) {
        switch (t.dataset.action) {
          case 'refresh-queue': loadQueue(); break;
          case 'refresh-dashboard': loadDashboard(); break;
          case 'reload-visit': if (cur) loadVisit(cur.client, cur.date); break;
          case 'print': window.print(); break;
          case 'refresh-count': loadCount(); break;
          case 'finalize-count': finalizeCount(); break;
          case 'refresh-distcount': loadDistCount(); break;
          case 'finalize-distcount': finalizeDistCount(); break;
        }
      }
    });
    document.addEventListener('keydown', function (e) {
      var tag = e.target && e.target.tagName, typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
      var page = Nav.current(), modalOpen = !!document.querySelector('.modal-overlay.open');
      if (modalOpen) return;
      /* Ctrl+Enter confirms from anywhere on the Dispense page (inputs included) */
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && page === 'Dispense') { var cb = document.getElementById('dConfirm'); if (!cb.hidden && !cb.disabled) { e.preventDefault(); confirmDispense(false); } return; }
      if (typing) {
        /* Enter in a quantity box moves to the next one, or to Confirm */
        if (e.key === 'Enter' && e.target.classList.contains('give-qty')) { e.preventDefault(); var all = [].slice.call(document.querySelectorAll('#page-Dispense .give-qty')), i = all.indexOf(e.target); if (i >= 0 && i < all.length - 1) all[i + 1].select(); else document.getElementById('dConfirm').focus(); }
        if (e.key === 'Escape') e.target.blur();
        return;
      }
      if (e.ctrlKey || e.metaKey || e.altKey) return;
      if (e.key === '/') { var box = { Queue: '#qSearch', History: '#hSearch', Count: '#cntSearch', DistCount: '#dcntSearch' }[page]; if (box) { e.preventDefault(); document.querySelector(box).focus(); } return; }
      if (page === 'Queue') {
        if (e.key === 'ArrowDown') { e.preventDefault(); kbRow(kbIndex + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); kbRow(kbIndex - 1); }
        else if (e.key === 'Enter') { var tr = document.querySelector('#qTable tbody tr.kb-focus'); if (tr) openVisit(tr.dataset.client, tr.dataset.date); else { var nb = document.querySelector('#qNext [data-open-visit]'); if (nb) openVisit(nb.dataset.openVisit, nb.dataset.visitDate); } }
      } else if (page === 'Dispense') {
        if (e.key === 'Escape') Nav.show('Queue');
        else if (e.key === 'n' || e.key === 'N') { var nx = document.getElementById('dNext'); if (!nx.hidden) openVisit(nx.dataset.openVisit, nx.dataset.visitDate); }
      }
    });
  });
})();
