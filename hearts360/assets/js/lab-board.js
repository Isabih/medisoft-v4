/* =============================================================================
   lab-board.js - the list behind the "Got lab results" card (2026-09-28)
   -----------------------------------------------------------------------------
   Clicking the card opens every patient with a lab order on the worklist's
   selected date, each test with its result when it is back (flag coloured),
   or "Waiting for result". "Open" on a patient opens their care modal on the
   Lab Tests tab when they are on the current worklist page.
   Data: api/lab-board.php?date=YYYY-MM-DD
   ========================================================================== */
(function () {
  'use strict';
  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function day() {
    var d = (typeof window.getWorklistDate === 'function') ? String(window.getWorklistDate() || '') : '';
    return /^\d{4}-\d{2}-\d{2}$/.test(d) ? d : new Date().toISOString().slice(0, 10);
  }
  function niceDate(iso) {
    var p = String(iso).split('-');
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return isNaN(d.getTime()) ? iso : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }
  function time(s) { var m = String(s || '').match(/(\d{2}:\d{2})/); return m ? m[1] : ''; }
  function flagStyle(f) {
    f = String(f || '').toLowerCase();
    if (f === 'critical') return 'color:#b91c1c;background:#fef2f2;border-color:#fecaca';
    if (f === 'high' || f === 'low' || f === 'abnormal') return 'color:#b45309;background:#fffbeb;border-color:#fde68a';
    return 'color:#047857;background:#ecfdf5;border-color:#a7f3d0';
  }

  var overlay, body, sub, filterBtns, current = 'all', lastData = [];

  function render() {
    var rows = lastData.filter(function (p) {
      return current === 'all' || (current === 'results' ? p.results > 0 : p.results < p.tests.length);
    });
    if (!rows.length) {
      body.innerHTML = '<div style="padding:28px;text-align:center;color:#64748b;">' +
        (lastData.length ? 'No patient in this group.' : 'No lab orders on this date.') + '</div>';
      return;
    }
    body.innerHTML = rows.map(function (p) {
      var done = p.results, total = p.tests.length;
      var badge = done === total && total
        ? '<span style="font-size:11px;font-weight:700;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 8px;border-radius:999px;">All results back</span>'
        : done
          ? '<span style="font-size:11px;font-weight:700;color:#6d28d9;background:#f5f3ff;border:1px solid #ddd6fe;padding:2px 8px;border-radius:999px;">' + done + ' of ' + total + ' results</span>'
          : '<span style="font-size:11px;font-weight:700;color:#475569;background:#f1f5f9;border:1px solid #e2e8f0;padding:2px 8px;border-radius:999px;">Waiting for lab</span>';
      var tests = p.tests.map(function (t) {
        var res = t.result !== null && t.result !== undefined && t.result !== ''
          ? '<span style="font-weight:700;padding:2px 8px;border:1px solid;border-radius:6px;' + flagStyle(t.flag) + '">' + esc(t.result) + (t.unit ? ' ' + esc(t.unit) : '') + '</span>' +
            (t.flag && String(t.flag).toLowerCase() !== 'normal' && String(t.flag).toLowerCase() !== 'unknown' ? ' <span style="font-size:11px;color:#b45309;text-transform:uppercase;font-weight:700;">' + esc(t.flag) + '</span>' : '') +
            (t.resulted_at ? ' <span style="font-size:11px;color:#94a3b8;">' + esc(time(t.resulted_at)) + '</span>' : '')
          : '<span style="font-size:12px;color:#94a3b8;font-style:italic;">Waiting for result</span>';
        return '<tr><td style="padding:6px 10px;color:#0f172a;">' + esc(t.test) + '</td><td style="padding:6px 10px;text-align:right;">' + res + '</td></tr>';
      }).join('');
      return '<div style="border:1px solid #e2e8f0;border-radius:10px;margin:0 0 12px;overflow:hidden;">' +
        '<div style="display:flex;align-items:center;gap:10px;padding:10px 12px;background:#f8fafc;border-bottom:1px solid #eef2f7;">' +
          '<div style="flex:1;"><b style="color:#0f172a;">' + esc(p.name || 'Patient') + '</b>' +
          ' <span style="font-size:12px;color:#64748b;">' + esc(p.medisoft_patient_id || p.patient_code || '') + '</span></div>' + badge +
          '<button type="button" class="btn btn-outline lab-board-open" data-pid="' + esc(p.patient_id) + '" style="padding:4px 10px;font-size:12px;">Open</button>' +
        '</div>' +
        '<table style="width:100%;border-collapse:collapse;font-size:13px;">' + (tests || '<tr><td style="padding:8px 10px;color:#94a3b8;">No test on this order</td></tr>') + '</table>' +
      '</div>';
    }).join('');
  }

  function load() {
    var d = day();
    sub.textContent = niceDate(d) + ' · loading…';
    body.innerHTML = '<div style="padding:28px;text-align:center;color:#64748b;">Loading…</div>';
    fetch('api/lab-board.php?date=' + encodeURIComponent(d), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        lastData = (j && j.ok && Array.isArray(j.data)) ? j.data : [];
        var withRes = lastData.filter(function (p) { return p.results > 0; }).length;
        sub.textContent = niceDate(d) + ' · ' + withRes + ' with results · ' + lastData.length + ' with lab orders';
        render();
      })
      .catch(function () {
        lastData = [];
        sub.textContent = niceDate(d);
        body.innerHTML = '<div style="padding:28px;text-align:center;color:#b91c1c;">Could not load the lab list. Try again in a moment.</div>';
      });
  }

  function open() { overlay.classList.add('open'); overlay.setAttribute('aria-hidden', 'false'); load(); }
  function close() { overlay.classList.remove('open'); overlay.setAttribute('aria-hidden', 'true'); }

  document.addEventListener('DOMContentLoaded', function () {
    var card = document.getElementById('stat-results-card');
    overlay = document.getElementById('labBoardModal');
    if (!card || !overlay) return;
    body = document.getElementById('labBoardBody');
    sub = document.getElementById('labBoardSub');
    filterBtns = overlay.querySelectorAll('[data-lab-filter]');
    card.addEventListener('click', open);
    card.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
    overlay.addEventListener('click', function (e) { if (e.target === overlay || e.target.closest('[data-lab-board-close]')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('open')) close(); });
    filterBtns.forEach(function (b) {
      b.addEventListener('click', function () {
        current = b.getAttribute('data-lab-filter');
        filterBtns.forEach(function (x) { x.classList.toggle('active', x === b); x.style.background = x === b ? '#1e40af' : '#fff'; x.style.color = x === b ? '#fff' : '#334155'; });
        render();
      });
    });
    body.addEventListener('click', function (e) {
      var btn = e.target.closest('.lab-board-open');
      if (!btn) return;
      var tr = document.querySelector('#worklistBody tr[data-patient-id="' + CSS.escape(btn.getAttribute('data-pid')) + '"]');
      if (tr && typeof window.openCareModal === 'function') { close(); window.openCareModal(tr, 'c-labs'); }
      else { btn.textContent = 'Not on this page'; btn.disabled = true; }
    });
  });
})();
