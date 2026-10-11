(function () {
  var state = {
    rows: [],
    dispensed: [],
    health: {},
    startDate: '',
    endDate: ''
  };

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>'"]/g, function (ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[ch];
    });
  }

  function clean(value) {
    return String(value || '').replace(/\s+/g, ' ').trim();
  }

  function cleanCode(value) {
    var raw = clean(value);
    if (!raw) return '';
    var m = raw.match(/(\d{3,})$/);
    if (m) return m[1];
    return raw.replace(/^[^A-Za-z0-9]+/, '').replace(/^MS-/i, '');
  }

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  // The user's local calendar day, never the UTC one. toISOString() reports the
  // UTC date, which in Africa/Kigali (UTC+2) is still yesterday until 02:00 — so
  // a report opened early in the morning defaulted to the previous day.
  function isoDate(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function todayIso() {
    return isoDate(new Date());
  }

  function startOfWeek(d) {
    var date = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    var day = date.getDay();
    var diff = day === 0 ? -6 : 1 - day;
    date.setDate(date.getDate() + diff);
    return date;
  }

  function startOfMonth(d) {
    return new Date(d.getFullYear(), d.getMonth(), 1);
  }

  function sameYmd(a, b) {
    return String(a || '').slice(0, 10) === String(b || '').slice(0, 10);
  }

  function detectPreset(start, end) {
    var now = new Date();
    var today = isoDate(now);
    var yesterday = isoDate(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1));
    var weekStart = isoDate(startOfWeek(now));
    var monthStart = isoDate(startOfMonth(now));
    if (sameYmd(start, today) && sameYmd(end, today)) return 'today';
    if (sameYmd(start, yesterday) && sameYmd(end, yesterday)) return 'yesterday';
    if (sameYmd(start, weekStart) && sameYmd(end, today)) return 'week';
    if (sameYmd(start, monthStart) && sameYmd(end, today)) return 'month';
    return '';
  }

  function syncPresetButtons(preset) {
    var active = preset || '';
    document.querySelectorAll('[data-daily-activity-preset]').forEach(function (btn) {
      var isActive = active && btn.getAttribute('data-daily-activity-preset') === active;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
  }

  function applyPreset(preset) {
    var now = new Date();
    var start = now;
    var end = now;
    switch (preset) {
      case 'today':
        start = now;
        end = now;
        break;
      case 'yesterday':
        start = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
        end = start;
        break;
      case 'week':
        start = startOfWeek(now);
        end = now;
        break;
      case 'month':
        start = startOfMonth(now);
        end = now;
        break;
      default:
        return;
    }
    var startInput = document.getElementById('dailyActivityDateStart');
    var endInput = document.getElementById('dailyActivityDateEnd');
    if (startInput) startInput.value = isoDate(start);
    if (endInput) endInput.value = isoDate(end);
    loadReport().catch(function () {});
  }

  function normalizeDateRange() {
    var startInput = document.getElementById('dailyActivityDateStart');
    var endInput = document.getElementById('dailyActivityDateEnd');
    var start = clean(startInput && startInput.value) || todayIso();
    var end = clean(endInput && endInput.value) || start;
    if (end < start) end = start;
    if (startInput) startInput.value = start;
    if (endInput) endInput.value = end;
    state.startDate = start;
    state.endDate = end;
    syncPresetButtons(detectPreset(start, end));
    return { start: start, end: end };
  }

  function dateRangeLabel() {
    var start = state.startDate || todayIso();
    var end = state.endDate || start;
    return start === end ? niceDate(start) : (niceDate(start) + ' to ' + niceDate(end));
  }

  function niceDate(iso) {
    if (!iso) return '—';
    var raw = String(iso).slice(0, 10);
    var parts = raw.split('-');
    if (parts.length !== 3) return raw;
    var d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    if (Number.isNaN(d.getTime())) return raw;
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function statusBadge(status) {
    var s = clean(status).toLowerCase();
    var cls = 'info';
    if (s === 'completed' || s === 'result_ready') cls = 'good';
    else if (s === 'arrived' || s === 'in_lab') cls = 'info';
    else if (s === 'booked' || s === 'rescheduled') cls = 'warn';
    return '<span class="row-badge ' + cls + '">' + esc(status || 'pending') + '</span>';
  }

  function fmtNum(value, digits) {
    if (value == null || value === '') return '—';
    var n = Number(value);
    if (!Number.isFinite(n)) return '—';
    return n.toLocaleString(undefined, { maximumFractionDigits: digits == null ? 0 : digits, minimumFractionDigits: digits == null ? 0 : digits });
  }

  function renderSummary(summary) {
    summary = summary || {};
    setText('dailyActivityClientsReceived', fmtNum(summary.clients_received || 0));
    setText('dailyActivityServedClients', fmtNum(summary.served_clients || 0));
    setText('dailyActivityDispenseEvents', fmtNum(summary.dispense_events || 0));
    setText('dailyActivityDispenseUnits', fmtNum(summary.dispensed_units || 0));
    setText('dailyActivityLabResults', fmtNum(summary.lab_results_ready || 0));
  }


  function renderDispensedRows(rows) {
    state.dispensed = Array.isArray(rows) ? rows : [];
    var tbody = document.getElementById('dailyActivityDispensedRows');
    if (!tbody) return;
    if (!state.dispensed.length) {
      tbody.innerHTML = '<tr data-empty="true"><td colspan="3"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('pill', {size: 28}) : '') + '<div>No dispensing activity for this day.</div></div></td></tr>';
      return;
    }
    tbody.innerHTML = state.dispensed.map(function (r) {
      return '<tr>' +
        '<td>' + esc(r.medication_name || 'Unknown medication') + '</td>' +
        '<td class="right">' + fmtNum(r.dispense_events || 0) + '</td>' +
        '<td class="right">' + fmtNum(r.dispensed_units || 0) + '</td>' +
      '</tr>';
    }).join('');
  }

  function filteredRows() {
    var q = clean(document.getElementById('dailyActivitySearch') && document.getElementById('dailyActivitySearch').value).toLowerCase();
    if (!q) return state.rows.slice();
    return state.rows.filter(function (r) {
      return [
        r.full_name,
        cleanCode(r.patient_code),
        r.phone,
        r.conditions_text,
        r.facility_name,
        r.district,
        r.visit_type_label,
        r.appointment_status
      ].some(function (v) { return clean(v).toLowerCase().indexOf(q) >= 0; });
    });
  }

  function renderRows() {
    var tbody = document.getElementById('dailyActivityRows');
    if (!tbody) return;
    var rows = filteredRows();
    setText('dailyActivityVisible', rows.length + ' visible · ' + dateRangeLabel());
    if (!rows.length) {
      tbody.innerHTML = '<tr data-empty="true"><td colspan="7"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('users', {size: 28}) : '') + '<div>No clients received match the current search/filter.</div></div></td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (r) {
      var patient = '<b>' + esc(r.full_name || '') + '</b><br><small>' + esc([cleanCode(r.patient_code), r.sex, r.age ? (r.age + ' yrs') : '', r.national_id].filter(Boolean).join(' · ')) + '</small>';
      var facility = esc([r.facility_name || '', r.district || ''].filter(Boolean).join(' / '));
      var schedule = niceDate(r.appointment_date) + (r.appointment_time ? (' ' + String(r.appointment_time).slice(0, 5)) : '');
      return '<tr>' +
        '<td>' + patient + '</td>' +
        '<td>' + esc(r.phone || '') + '</td>' +
        '<td>' + esc(r.conditions_text || '') + '</td>' +
        '<td>' + facility + '</td>' +
        '<td>' + esc(r.visit_type_label || '') + '</td>' +
        '<td>' + esc(r.bp || '-') + '</td>' +
        '<td>' + esc(r.bs ? r.bs + ' mg/dL' : '-') + '</td>' +
        '<td>' + statusBadge(r.appointment_status || '') + '</td>' +
        '<td>' + esc(schedule) + '</td>' +
      '</tr>';
    }).join('');
  }

  function csvEscape(value) {
    var s = String(value == null ? '' : value);
    if (s.indexOf('"') >= 0 || s.indexOf(',') >= 0 || s.indexOf('\n') >= 0) {
      return '"' + s.replace(/"/g, '""') + '"';
    }
    return s;
  }

  function exportCsv() {
    var rows = filteredRows();
    if (!rows.length) return;
    var header = [
      'Patient code', 'Patient name', 'Sex', 'Age', 'Phone', 'Condition',
      'Facility', 'District', 'Visit type', 'Status', 'Appointment date', 'Appointment time'
    ];
    var body = rows.map(function (r) {
      return [
        r.patient_code,
        r.full_name,
        r.sex,
        r.age,
        r.phone,
        r.conditions_text,
        r.facility_name,
        r.district,
        r.visit_type_label,
        r.appointment_status,
        r.appointment_date,
        r.appointment_time
      ];
    });
    var csv = [header].concat(body).map(function (row) {
      return row.map(csvEscape).join(',');
    }).join('\n');

    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'daily-activity-report-' + (state.startDate || todayIso()) + (state.endDate && state.endDate !== state.startDate ? '_to_' + state.endDate : '') + '.csv';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () {
      URL.revokeObjectURL(a.href);
      a.remove();
    }, 500);
  }

  function fallbackPayload(date) {
    return {
      clients: [],
      summary: {
        clients_received: 0,
        served_clients: 0,
        dispense_events: 0,
        dispensed_units: 0,
        lab_results_ready: 0
      },
      vitals_overview: {
        patients_with_vitals: 0,
        high_bp_count: 0,
        high_sugar_count: 0,
        avg_systolic_bp: null,
        avg_diastolic_bp: null,
        avg_fbs_mg_dl: null,
        avg_rbs_mg_dl: null
      },
      labs_overview: {
        orders_created: 0,
        results_ready: 0,
        abnormal_or_critical: 0,
        in_progress: 0
      },
      top_dispensed_medications: [],
      health_records: {
        encounters_closed: 0,
        diagnoses_added: 0,
        followup_events_created: 0,
        complaints_captured: 0
      },
      filters: { date: date }
    };
  }

  async function loadReport() {
    var range = normalizeDateRange();
    var payload = null;
    if (typeof fetchDailyActivityReport === 'function') {
      payload = await fetchDailyActivityReport(range.start, range.end);
    } else {
      payload = await getBackend('daily-activity-report.php?start_date=' + encodeURIComponent(range.start) + '&end_date=' + encodeURIComponent(range.end), null);
    }
    payload = payload || fallbackPayload(range.start);

    state.rows = Array.isArray(payload.clients) ? payload.clients : [];
    renderSummary(payload.summary || {});
    renderDispensedRows(payload.top_dispensed_medications || []);
    renderRows();
  }

  window.initDailyActivityReportPage = function () {
    var startInput = document.getElementById('dailyActivityDateStart');
    var endInput = document.getElementById('dailyActivityDateEnd');
    if (startInput && !startInput.value) startInput.value = todayIso();
    if (endInput && !endInput.value) endInput.value = startInput ? startInput.value : todayIso();
    loadReport().catch(function () {
      var tbody = document.getElementById('dailyActivityRows');
      if (tbody) tbody.innerHTML = '<tr data-empty="true"><td colspan="7">Could not load daily activity report.</td></tr>';
    });
  };

  document.addEventListener('DOMContentLoaded', function () {
    var startInput = document.getElementById('dailyActivityDateStart');
    var endInput = document.getElementById('dailyActivityDateEnd');
    var searchInput = document.getElementById('dailyActivitySearch');
    var refreshBtn = document.getElementById('dailyActivityRefresh');
    var exportBtn = document.getElementById('dailyActivityExport');
    var presetButtons = document.querySelectorAll('[data-daily-activity-preset]');

    if (startInput) startInput.addEventListener('change', function () { loadReport().catch(function () {}); });
    if (endInput) endInput.addEventListener('change', function () { loadReport().catch(function () {}); });
    if (searchInput) searchInput.addEventListener('input', renderRows);
    if (refreshBtn) refreshBtn.addEventListener('click', function () { loadReport().catch(function () {}); });
    if (exportBtn) exportBtn.addEventListener('click', exportCsv);
    presetButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyPreset(btn.getAttribute('data-daily-activity-preset'));
      });
    });
  });
})();
