(function () {
  var state = { next: [], missed: [], dropout: [], rows: [] };
  var AR_PER_PAGE = 8;   // rows per page
  var arPage = 1;

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>'"]/g, function (ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[ch];
    });
  }
  function clean(value) { return String(value || '').replace(/\s+/g, ' ').trim(); }
  function cleanCode(value) {
    var raw = clean(value);
    if (!raw) return '';
    var m = raw.match(/(\d{3,})$/);
    if (m) return m[1];
    return raw.replace(/^[^A-Za-z0-9]+/, '').replace(/^MS-/i, '');
  }
  function setText(id, value) { var el = document.getElementById(id); if (el) el.textContent = value; }
  // Local calendar day. toISOString() would report the UTC day, which in
  // Africa/Kigali (UTC+2) is still yesterday until 02:00 - the report then
  // defaulted to the wrong day for anyone working late or early.
  function todayIso(offsetDays) {
    var d = new Date();
    d.setDate(d.getDate() + (offsetDays || 0));
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  function niceDate(iso) {
    if (!iso) return '';
    var parts = String(iso).slice(0, 10).split('-');
    if (parts.length !== 3) return iso;
    var d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    return Number.isNaN(d.getTime()) ? iso : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }
  function reportLabel(section) {
    return section === 'next' ? 'Next scheduled' : section === 'missed' ? 'Missed client' : 'No reading 3+ months';
  }
  function statusBadge(row) {
    var status = clean(row.appointment_status || row.care_status || '');
    var cls = status === 'dropout' || status === 'missed' ? 'warn' : status === 'completed' ? 'good' : 'info';
    return '<span class="row-badge ' + cls + '">' + esc(status || 'pending') + '</span>';
  }
  function flatten(data) {
    return ['next', 'missed', 'dropout'].flatMap(function (section) {
      return (data[section] || []).map(function (row) {
        row._section = section;
        return row;
      });
    });
  }
  async function loadReport() {
    var type = document.getElementById('appointmentReportType')?.value || 'all';
    var from = document.getElementById('appointmentReportFrom')?.value || todayIso(0);
    var to = document.getElementById('appointmentReportTo')?.value || todayIso(90);
    var qs = 'appointment-report.php?type=' + encodeURIComponent(type) + '&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to);
    var data = await getBackend(qs, { next: [], missed: [], dropout: [], counts: { next: 0, missed: 0, dropout: 0 } });
    state.next = data.next || [];
    state.missed = data.missed || [];
    state.dropout = data.dropout || [];
    state.rows = flatten(state);
    setText('appointmentReportNextCount', data.counts ? data.counts.next : state.next.length);
    setText('appointmentReportMissedCount', data.counts ? data.counts.missed : state.missed.length);
    setText('appointmentReportDropoutCount', data.counts ? data.counts.dropout : state.dropout.length);
    arPage = 1; // fresh data starts back on page 1
    renderRows();
  }
  function renderRows() {
    var tbody = document.getElementById('appointmentReportRows');
    if (!tbody) return;
    var q = clean(document.getElementById('appointmentReportSearch')?.value).toLowerCase();
    var rows = state.rows.filter(function (r) {
      if (!q) return true;
      return [r.full_name, cleanCode(r.patient_code), r.phone, r.conditions_text, r.planned_labs, r.facility_name, r.district]
        .some(function (v) { return clean(v).toLowerCase().indexOf(q) >= 0; });
    });
    setText('appointmentReportVisible', rows.length + ' visible');
    if (!rows.length) {
      tbody.innerHTML = '<tr data-empty="true"><td colspan="10"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('calendar', {size: 28}) : '') + '<div>No appointment report rows found.</div></div></td></tr>';
      setText('appointmentReportSummary', '');
      renderArPager(1);
      return;
    }
    // Paginate: 8 rows per page.
    var pages = Math.max(1, Math.ceil(rows.length / AR_PER_PAGE));
    if (arPage > pages) arPage = pages;
    if (arPage < 1) arPage = 1;
    var start = (arPage - 1) * AR_PER_PAGE;
    var pageRows = rows.slice(start, start + AR_PER_PAGE);
    setText('appointmentReportSummary', 'Showing ' + (start + 1) + '–' + (start + pageRows.length) + ' of ' + rows.length);
    renderArPager(pages);
    tbody.innerHTML = pageRows.map(function (r) {
      var appt = r.appointment_date ? (niceDate(r.appointment_date) + (r.appointment_time ? ' ' + String(r.appointment_time).slice(0, 5) : '')) : 'No scheduled date';
      var patient = '<b>' + esc(r.full_name || '') + '</b><br><small>' + esc([cleanCode(r.patient_code), r.sex, r.age ? r.age + ' yrs' : '', r.national_id].filter(Boolean).join(' · ')) + '</small>';
      var follow = clean(r.followup_status || '');
      var action = (r._section === 'missed' || r._section === 'dropout')
        ? '<button class="btn btn-blue appointment-followup-btn" data-patient-id="' + esc(r.patient_id) + '" data-appointment-id="' + esc(r.appointment_id || '') + '" data-section="' + esc(r._section) + '" type="button">Create follow-up</button>'
        : '';
      return '<tr data-report-section="' + esc(r._section) + '">' +
        '<td><span class="badge b-waiting">' + esc(reportLabel(r._section)) + '</span></td>' +
        '<td>' + patient + '</td>' +
        '<td>' + esc(r.phone || '') + '</td>' +
        '<td>' + esc(r.conditions_text || '') + '</td>' +
        '<td><b>' + esc(appt) + '</b><br><small>' + esc(r.visit_type_label || '') + '</small></td>' +
        '<td>' + statusBadge(r) + '</td>' +
        '<td>' + esc(r.planned_labs || '') + '</td>' +
        '<td>' + esc(r.last_attendance ? niceDate(r.last_attendance) : 'No attendance') + '</td>' +
        '<td>' + esc(follow || 'not started') + '</td>' +
        '<td>' + action + '</td>' +
      '</tr>';
    }).join('');
  }
  // Numbered pager (same look and behavior as the Patients page pager).
  function renderArPager(pages) {
    var pager = document.getElementById('appointmentReportPager');
    if (!pager) return;
    if (pages <= 1) { pager.innerHTML = ''; return; }
    var win = 5;
    var from = Math.max(1, arPage - Math.floor(win / 2));
    var to = Math.min(pages, from + win - 1);
    from = Math.max(1, Math.min(from, to - win + 1));
    var html = '<button data-ar-page="prev"' + (arPage === 1 ? ' disabled' : '') + '>‹</button>';
    for (var p = from; p <= to; p++) {
      html += '<button data-ar-page="' + p + '"' + (p === arPage ? ' class="active"' : '') + '>' + p + '</button>';
    }
    html += '<button data-ar-page="next"' + (arPage === pages ? ' disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    pager.querySelectorAll('button[data-ar-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var v = btn.getAttribute('data-ar-page');
        if (v === 'prev') arPage -= 1;
        else if (v === 'next') arPage += 1;
        else arPage = parseInt(v, 10);
        renderRows();
      });
    });
  }
  async function createFollowup(btn) {
    var patientId = btn.getAttribute('data-patient-id');
    var apptId = btn.getAttribute('data-appointment-id');
    var section = btn.getAttribute('data-section');
    btn.disabled = true;
    btn.textContent = 'Creating...';
    var payload = {
      patient_id: patientId,
      appointment_id: apptId || null,
      issue_type: section === 'dropout' ? 'no_reading' : 'missed',
      due_date: todayIso(0),
      feedback: 'Created from Appointment Report.'
    };
    var res = await postBackend('appointment-report.php', payload, { ok: true });
    if (res && res.ok === false) {
      btn.disabled = false;
      btn.textContent = 'Retry follow-up';
      return;
    }
    btn.textContent = 'Follow-up created';
    setTimeout(loadReport, 400);
  }
  function exportExcel() {
    var rows = state.rows;
    if (!rows.length) return;
    var headers = ['Report', 'Patient code', 'Patient name', 'Sex', 'Age', 'National ID', 'Phone', 'Condition', 'Facility', 'District', 'Appointment date', 'Appointment time', 'Visit type', 'Status', 'Planned labs', 'Last attendance', 'Follow-up status'];
    var tableRows = [headers].concat(rows.map(function (r) {
      return [
        reportLabel(r._section), cleanCode(r.patient_code), r.full_name, r.sex, r.age, r.national_id, r.phone,
        r.conditions_text, r.facility_name, r.district, r.appointment_date, r.appointment_time,
        r.visit_type_label, r.appointment_status, r.planned_labs, r.last_attendance, r.followup_status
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
    a.download = 'appointment-report-' + todayIso(0) + '.xls';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }
  window.initAppointmentReportPage = function () {
    var from = document.getElementById('appointmentReportFrom');
    var to = document.getElementById('appointmentReportTo');
    if (from && !from.value) from.value = todayIso(0);
    if (to && !to.value) to.value = todayIso(90);
    loadReport().catch(function () {
      var tbody = document.getElementById('appointmentReportRows');
      if (tbody) tbody.innerHTML = '<tr data-empty="true"><td colspan="10">Could not load appointment report.</td></tr>';
    });
  };
  document.addEventListener('DOMContentLoaded', function () {
    ['appointmentReportType', 'appointmentReportFrom', 'appointmentReportTo'].forEach(function (id) {
      document.getElementById(id)?.addEventListener('change', function () { loadReport().catch(function () {}); });
    });
    document.getElementById('appointmentReportSearch')?.addEventListener('input', function () { arPage = 1; renderRows(); });
    document.getElementById('appointmentReportRefresh')?.addEventListener('click', function () { loadReport().catch(function () {}); });
    document.getElementById('appointmentReportExport')?.addEventListener('click', exportExcel);
    document.getElementById('appointmentReportRows')?.addEventListener('click', function (event) {
      var btn = event.target.closest && event.target.closest('.appointment-followup-btn');
      if (btn) createFollowup(btn).catch(function () { btn.disabled = false; btn.textContent = 'Retry follow-up'; });
    });
  });
})();
