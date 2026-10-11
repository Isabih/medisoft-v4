/* =============================================================================
   screenings-page.js — Screenings register page (live data)
   -----------------------------------------------------------------------------
   Lists every screening session from api/screenings.php?list=1 with:
     • clickable smart cards (Total / Today / Awaiting / Confirmed / Ruled out /
       Referred) that apply the matching filter to the list,
     • logic filters (search, source, result, outcome, period),
     • per-row "Screen again" action reusing the screening modal
       (data-action="open-screening-modal" + data-patient-* attributes),
     • client-side pagination (10 rows/page) over the already-fetched result set,
     • an "Export Excel" button that downloads every currently-filtered row
       (not just the visible page) as an .xls file.
   Page markup lives in index.html (#page-screenings); navigation.js calls
   window.initScreeningsPage() when the page is shown.
   ============================================================================= */
(function () {
  'use strict';

  var state = { filters: {}, loading: false, loaded: false, rows: [] };
  var SCN_PER_PAGE = 10;   // rows per page
  var scnPage = 1;

  function el(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  }
  function ageOf(dob) {
    if (!dob) return '?';
    var d = new Date(dob);
    return isNaN(d) ? '?' : Math.floor((Date.now() - d.getTime()) / 3.15576e10);
  }
  function initials(name) {
    return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2)
      .map(function (w) { return w[0].toUpperCase(); }).join('') || '–';
  }
  function shortDate(v) {
    if (!v) return '—';
    var d = new Date(String(v).replace(' ', 'T'));
    if (isNaN(d)) return String(v).slice(0, 10);
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
  }
  function chip(text, tone) {
    if (!text) return '';
    var bg = { good: '#dcfce7;color:#166534', warn: '#fef3c7;color:#92400e',
               bad: '#fee2e2;color:#991b1b', crit: '#991b1b;color:#fff', mute: '#f1f5f9;color:#475569' }[tone || 'mute'];
    return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:' + bg + ';white-space:nowrap;">' + esc(text) + '</span>';
  }
  function toneOf(st) {
    if (!st) return 'mute';
    if (/emergency|critical/i.test(st)) return 'crit';
    if (/hypertension|diabetes|abnormal|obesity|underweight|hypoglycemia|hypotension|high risk/i.test(st) && !/pre/i.test(st)) return 'bad';
    if (/pre|refer/i.test(st)) return 'warn';
    return 'good';
  }
  var SOURCE_LABEL = { opd: 'OPD', ncd: 'NCD clinic', anc: 'ANC', fp: 'Family Planning', nutrition: 'Nutrition', community: 'Community', outreach: 'Outreach', dhis2: 'DHIS2' };

  /* ------------------------------------------------------------------ fetch */
  function fetchList() {
    if (state.loading) return;
    state.loading = true;
    var body = el('scnBody');
    if (body) body.innerHTML = '<tr><td colspan="12" style="text-align:center;color:#64748b;padding:26px;">Loading screenings and vital signs…</td></tr>';
    var f = state.filters;
    var qs = 'screenings.php?list=1' +
      (f.q ? '&q=' + encodeURIComponent(f.q) : '') +
      (f.source ? '&source=' + encodeURIComponent(f.source) : '') +
      (f.result ? '&result=' + encodeURIComponent(f.result) : '') +
      (f.outcome ? '&outcome=' + encodeURIComponent(f.outcome) : '') +
      (f.days && f.days !== 'custom' ? '&days=' + encodeURIComponent(f.days) : '') +
      (f.from ? '&from=' + encodeURIComponent(f.from) : '') +
      (f.to ? '&to=' + encodeURIComponent(f.to) : '');
    // Raw fetch (not getBackend): the payload carries BOTH stats and data.
    fetch('api/' + qs, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        state.loading = false;
        if (!j || j.ok === false || j.source === 'empty-backend-placeholder') {
          renderError('Unable to load screenings. Please try again.');
          return;
        }
        renderStats(j.stats || {});
        state.rows = Array.isArray(j.data) ? j.data : [];
        scnPage = 1; // fresh data (new filters/search) starts back on page 1
        renderRows();
        if (j.medisoft && j.medisoft.ok === false) {
          renderError(j.medisoft.error || 'Medisoft vital signs are temporarily unavailable.');
        }
      })
      .catch(function () {
        state.loading = false;
        renderError('Unable to load screenings. Please check the connection and try again.');
      });
  }

  /* ----------------------------------------------------------------- render */
  function renderStats(s) {
    var set = function (id, v) { var e = el(id); if (e) e.textContent = (v == null ? '0' : v); };
    set('scn-total', s.total); set('scn-today', s.today);
    set('scn-awaiting', s.awaiting); set('scn-confirmed', s.confirmed);
    set('scn-ruled', s.ruled); set('scn-referred', s.referred);
    var sum = el('scnHeaderSummary');
    if (sum) sum.textContent = (s.total || 0) + ' screening sessions · ' + (s.awaiting || 0) + ' awaiting confirmation · ' + (s.confirmed || 0) + ' cases confirmed';
  }

  function outcomeCell(r) {
    var parts = [];
    if (r.bp_conf === 'awaiting' || r.bs_conf === 'awaiting') parts.push(chip('Awaiting confirmation', 'bad'));
    if (r.bp_conf === 'confirmed') parts.push(chip('HTN confirmed', 'warn'));
    if (r.bs_conf === 'confirmed') parts.push(chip('DM confirmed', 'warn'));
    if (!parts.length && (r.bp_conf === 'ruled_out' || r.bs_conf === 'ruled_out')) parts.push(chip('Ruled out / normal', 'good'));
    if (Number(r.referred) === 1) parts.push(chip('Referred' + (r.referred_to ? ': ' + r.referred_to : ''), 'warn'));
    return parts.join(' ') || chip('—', 'mute');
  }

  function renderRows() {
    var body = el('scnBody');
    if (!body) return;
    var rows = state.rows || [];
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="12" style="text-align:center;color:#64748b;padding:26px;">No screenings match the selected filters.</td></tr>';
      el('scnSummary').textContent = 'Showing 0 screenings';
      renderScnPager(1);
      return;
    }
    // Paginate client-side: all matching rows were already fetched in one call.
    var pages = Math.max(1, Math.ceil(rows.length / SCN_PER_PAGE));
    if (scnPage > pages) scnPage = pages;
    if (scnPage < 1) scnPage = 1;
    var start = (scnPage - 1) * SCN_PER_PAGE;
    var pageRows = rows.slice(start, start + SCN_PER_PAGE);
    body.innerHTML = pageRows.map(function (r) {
      var bp = (r.systolic_bp != null && r.diastolic_bp != null)
        ? Math.round(r.systolic_bp) + '/' + Math.round(r.diastolic_bp) + ' ' + chip(r.bp_status, toneOf(r.bp_status)) : '—';
      var bs = (r.blood_sugar_mg_dl != null)
        ? Math.round(r.blood_sugar_mg_dl) + ' ' + chip(r.bs_status, toneOf(r.bs_status)) : '—';
      var bmi = (r.bmi != null) ? Number(r.bmi).toFixed(1) + ' ' + chip(r.bmi_status, toneOf(r.bmi_status)) : '—';
      var vitals = [];
      if (r.weight_kg != null) vitals.push('Wt ' + Number(r.weight_kg).toFixed(1) + ' kg');
      if (r.height_cm != null) vitals.push('Ht ' + Number(r.height_cm).toFixed(1) + ' cm');
      if (r.spo2 != null) vitals.push('SpO2 ' + Number(r.spo2).toFixed(0) + '%');
      if (r.pulse != null) vitals.push('Pulse ' + Number(r.pulse).toFixed(0));
      if (r.temperature != null) vitals.push('Temp ' + Number(r.temperature).toFixed(1));
      if (r.respiratory_rate != null) vitals.push('RR ' + Number(r.respiratory_rate).toFixed(0));
      if (r.muac != null) vitals.push('MUAC ' + Number(r.muac).toFixed(1) + ' cm');
      var otherVitals = vitals.length ? vitals.map(esc).join('<br>') : '—';
      var nextVisit = r.next_visit
        ? shortDate(r.next_visit) + (r.next_visit_status === 'cancelled' ? ' ' + chip('cancelled', 'mute') : '')
        : '—';
      return '<tr>' +
        '<td style="white-space:nowrap;">' + shortDate(r.screened_at) + '</td>' +
        '<td><div style="display:flex;align-items:center;gap:8px;">' +
          '<span class="ava">' + esc(initials(r.full_name)) + '</span>' +
          '<div><div class="name">' + esc(r.full_name || 'Unnamed client') + '</div>' +
          '<div class="id" style="font-size:11px;color:#64748b;">Client ID: ' + esc(r.client_id == null ? '—' : r.client_id) + ' · UPID: ' + esc(r.upid || '—') + '</div></div>' +
        '</div></td>' +
        '<td>' + esc(r.age == null ? '—' : r.age) + '</td>' +
        '<td>' + esc(r.sex === 1 || r.sex === '1' ? 'Male' : (r.sex === 2 || r.sex === '2' ? 'Female' : (r.sex == null ? '—' : r.sex))) + '</td>' +
        '<td>' + chip(SOURCE_LABEL[r.source] || r.source, 'mute') + '</td>' +
        '<td style="white-space:nowrap;">' + bp + '</td>' +
        '<td style="white-space:nowrap;">' + bs + '</td>' +
        '<td style="white-space:nowrap;">' + bmi + '</td>' +
        '<td style="font-size:11px;line-height:1.5;white-space:nowrap;">' + otherVitals + '</td>' +
        '<td>' + outcomeCell(r) + '</td>' +
        '<td style="white-space:nowrap;">' + nextVisit + '</td>' +
        '<td><button class="btn" style="padding:5px 10px;font-size:12px;" data-action="open-screening-modal" ' +
          'data-patient-code="' + esc(r.patient_code) + '" data-patient-name="' + esc(r.full_name) + '" ' +
          'data-patient-sex="' + esc(r.sex || '') + '" type="button">🩺 Screen again</button></td>' +
      '</tr>';
    }).join('');
    var cappedNote = rows.length === 300 ? ' (most recent 300 loaded)' : '';
    el('scnSummary').textContent = 'Showing ' + (start + 1) + '–' + (start + pageRows.length) + ' of ' + rows.length + cappedNote;
    renderScnPager(pages);
  }

  // Numbered pager (same look and behavior as the Appointment Report / Patients pager).
  function renderScnPager(pages) {
    var pager = el('scnPager');
    if (!pager) return;
    if (pages <= 1) { pager.innerHTML = ''; return; }
    var win = 5;
    var from = Math.max(1, scnPage - Math.floor(win / 2));
    var to = Math.min(pages, from + win - 1);
    from = Math.max(1, Math.min(from, to - win + 1));
    var html = '<button data-scn-page="prev"' + (scnPage === 1 ? ' disabled' : '') + '>‹</button>';
    for (var p = from; p <= to; p++) {
      html += '<button data-scn-page="' + p + '"' + (p === scnPage ? ' class="active"' : '') + '>' + p + '</button>';
    }
    html += '<button data-scn-page="next"' + (scnPage === pages ? ' disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    pager.querySelectorAll('button[data-scn-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var v = btn.getAttribute('data-scn-page');
        if (v === 'prev') scnPage -= 1;
        else if (v === 'next') scnPage += 1;
        else scnPage = parseInt(v, 10);
        renderRows();
      });
    });
  }

  /* -------------------------------------------------------------- export */
  function todayIsoScn() {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  function plainSex(r) {
    return r.sex === 1 || r.sex === '1' ? 'Male' : (r.sex === 2 || r.sex === '2' ? 'Female' : (r.sex == null ? '' : r.sex));
  }
  function plainOutcome(r) {
    var parts = [];
    if (r.bp_conf === 'awaiting' || r.bs_conf === 'awaiting') parts.push('Awaiting confirmation');
    if (r.bp_conf === 'confirmed') parts.push('HTN confirmed');
    if (r.bs_conf === 'confirmed') parts.push('DM confirmed');
    if (!parts.length && (r.bp_conf === 'ruled_out' || r.bs_conf === 'ruled_out')) parts.push('Ruled out / normal');
    if (Number(r.referred) === 1) parts.push('Referred' + (r.referred_to ? ': ' + r.referred_to : ''));
    return parts.join('; ') || '—';
  }
  // Exports every screening currently matching the active filters (not just the
  // visible page) as an .xls file — same Blob/HTML-table trick already used by
  // the Appointment Report page's "Export Excel" button.
  function exportScnExcel() {
    var rows = state.rows || [];
    if (!rows.length) return;
    var headers = ['Date', 'Patient', 'Client ID', 'UPID', 'Age', 'Sex', 'Source',
      'Systolic BP', 'Diastolic BP', 'BP status', 'Blood sugar (mg/dL)', 'Blood sugar status',
      'BMI', 'BMI status', 'Weight (kg)', 'Height (cm)', 'SpO2 (%)', 'Pulse', 'Temperature (°C)',
      'Respiratory rate', 'Outcome', 'Next visit'];
    var tableRows = [headers].concat(rows.map(function (r) {
      return [
        shortDate(r.screened_at), r.full_name || 'Unnamed client', r.client_id == null ? '' : r.client_id, r.upid || '',
        r.age == null ? '' : r.age, plainSex(r), SOURCE_LABEL[r.source] || r.source || '',
        r.systolic_bp == null ? '' : r.systolic_bp, r.diastolic_bp == null ? '' : r.diastolic_bp, r.bp_status || '',
        r.blood_sugar_mg_dl == null ? '' : r.blood_sugar_mg_dl, r.bs_status || '',
        r.bmi == null ? '' : r.bmi, r.bmi_status || '',
        r.weight_kg == null ? '' : r.weight_kg, r.height_cm == null ? '' : r.height_cm,
        r.spo2 == null ? '' : r.spo2, r.pulse == null ? '' : r.pulse, r.temperature == null ? '' : r.temperature,
        r.respiratory_rate == null ? '' : r.respiratory_rate,
        plainOutcome(r), r.next_visit ? shortDate(r.next_visit) : ''
      ];
    })).map(function (row) {
      return '<tr>' + row.map(function (cell) {
        return '<td>' + esc(cell == null ? '' : cell) + '</td>';
      }).join('') + '</tr>';
    }).join('');
    var html = '<html><head><meta charset="UTF-8"></head><body><table border="1">' + tableRows + '</table></body></html>';
    var blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'screenings-' + todayIsoScn() + '.xls';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }

  function renderError(message) {
    var body = el('scnBody');
    if (!body) return;
    var row = document.createElement('tr');
    row.innerHTML = '<td colspan="12" style="text-align:center;color:#b45309;background:#fffbeb;padding:12px;">' + esc(message) + '</td>';
    body.insertBefore(row, body.firstChild);
  }

  /* ------------------------------------------------------------ card filters */
  var CARD_TITLES = {
    all: 'All screenings', today: "Today's screenings", awaiting: 'Awaiting confirmation',
    confirmed: 'Confirmed cases', ruled: 'Ruled out / normal', referred: 'Referred elsewhere'
  };
  function applyCard(key) {
    // Card → filter mapping (clears the others so cards behave like presets).
    state.filters.q = el('scnSearch').value.trim();
    state.filters.source = '';
    state.filters.result = '';
    el('scnSource').value = '';
    el('scnResult').value = '';
    if (key === 'all')            { state.filters.outcome = ''; state.filters.days = ''; }
    else if (key === 'today')     { state.filters.outcome = ''; state.filters.days = '1'; }
    else if (key === 'awaiting')  { state.filters.outcome = 'awaiting'; state.filters.days = ''; }
    else if (key === 'confirmed') { state.filters.outcome = 'confirmed'; state.filters.days = ''; }
    else if (key === 'ruled')     { state.filters.outcome = 'ruled_out'; state.filters.days = ''; }
    else if (key === 'referred')  { state.filters.outcome = 'referred'; state.filters.days = ''; }
    el('scnOutcome').value = (key === 'ruled') ? 'ruled_out' : (['awaiting', 'confirmed', 'referred'].indexOf(key) >= 0 ? key : '');
    el('scnDays').value = key === 'today' ? '1' : '';
    el('scnPanelTitle').textContent = CARD_TITLES[key] || 'All screenings';
    document.querySelectorAll('#scnCards .kpi-card').forEach(function (c) {
      c.style.outline = c.getAttribute('data-scn-filter') === key ? '2px solid #2563eb' : '';
    });
    fetchList();
  }

  function readFilters() {
    var custom = el('scnDays').value === 'custom';
    el('scnRangeWrap').style.display = custom ? 'flex' : 'none';
    state.filters = {
      q: el('scnSearch').value.trim(),
      source: el('scnSource').value,
      result: el('scnResult').value,
      outcome: el('scnOutcome').value,
      days: el('scnDays').value,
      from: custom ? el('scnFrom').value : '',
      to: custom ? el('scnTo').value : ''
    };
    el('scnPanelTitle').textContent = 'Screenings';
    document.querySelectorAll('#scnCards .kpi-card').forEach(function (c) { c.style.outline = ''; });
    // With "Custom range…" chosen but no date yet, wait for a date pick.
    if (custom && !state.filters.from && !state.filters.to) return;
    fetchList();
  }

  /* ------------------------------------------------------------------- init */
  function bind() {
    document.querySelectorAll('#scnCards .kpi-card').forEach(function (c) {
      c.addEventListener('click', function () { applyCard(c.getAttribute('data-scn-filter')); });
    });
    var t = null;
    el('scnSearch').addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(readFilters, 350);
    });
    ['scnSource', 'scnResult', 'scnOutcome', 'scnDays', 'scnFrom', 'scnTo'].forEach(function (id) {
      el(id).addEventListener('change', readFilters);
    });
    if (el('scnExport')) el('scnExport').addEventListener('click', exportScnExcel);
  }

  window.initScreeningsPage = function () {
    if (!el('scnBody')) return;
    if (!state.loaded) { bind(); state.loaded = true; }
    fetchList();
  };
})();
