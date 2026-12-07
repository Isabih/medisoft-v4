/* ───────────────────────────────────────────────────────────────────────────
   API INTEGRATION POINT
   The HMIS Section VI table is currently rendered statically in HTML.
   When the backend exists:
       const rows = await fetchHmisReport(yyyymm);  // see api.js
   …and PHP-loop / JS-loop the body rows instead of hard-coding them.
   ─────────────────────────────────────────────────────────────────────────── */

/* =============================================================================
   reports.js — HMIS Section VI Chronic report
   -----------------------------------------------------------------------------
   The report table itself is rendered in HTML. This file only contains the
   donut chart (new-vs-old / male-vs-female).
   ----------------------------------------------------------------------------- */

  let reportDonutRendered = false;
  function renderReportDonut() {
    if (reportDonutRendered) return;
    reportDonutRendered = true;
    const svg = document.getElementById('report-donut');
    if (!svg) return;
    svg.innerHTML = '';
    const ns = 'http://www.w3.org/2000/svg';
    const cx = 100, cy = 100, r = 70, sw = 24;
    const total = 62 + 80 + 847 + 1105;
    const segments = [
      { v: 62,   color: '#28A745' },  // New Male
      { v: 80,   color: '#87D29F' },  // New Female
      { v: 847,  color: '#2C7BE5' },  // Old Male
      { v: 1105, color: '#9DBEEF' },  // Old Female
    ];
    let cumulative = -90;
    segments.forEach(seg => {
      const len = (seg.v / total) * 360;
      const start = cumulative * Math.PI / 180;
      const end = (cumulative + len) * Math.PI / 180;
      const x1 = cx + r * Math.cos(start);
      const y1 = cy + r * Math.sin(start);
      const x2 = cx + r * Math.cos(end);
      const y2 = cy + r * Math.sin(end);
      const large = len > 180 ? 1 : 0;
      const path = document.createElementNS(ns, 'path');
      path.setAttribute('d', `M${x1},${y1} A${r},${r} 0 ${large} 1 ${x2},${y2}`);
      path.setAttribute('stroke', seg.color); path.setAttribute('fill', 'none');
      path.setAttribute('stroke-width', sw);
      svg.appendChild(path);
      cumulative += len;
    });
    const lbl1 = document.createElementNS(ns, 'text');
    lbl1.setAttribute('x', cx); lbl1.setAttribute('y', cy - 4);
    lbl1.setAttribute('text-anchor', 'middle'); lbl1.setAttribute('font-size', '22'); lbl1.setAttribute('font-weight', '700'); lbl1.setAttribute('fill', '#1F2A37');
    lbl1.textContent = '2,094';
    svg.appendChild(lbl1);
    const lbl2 = document.createElementNS(ns, 'text');
    lbl2.setAttribute('x', cx); lbl2.setAttribute('y', cy + 14);
    lbl2.setAttribute('text-anchor', 'middle'); lbl2.setAttribute('font-size', '11'); lbl2.setAttribute('fill', '#6B7280');
    lbl2.textContent = 'total';
    svg.appendChild(lbl2);
  }


/* =============================================================================
   Report PDF export
   -----------------------------------------------------------------------------
   Generates a clean HMIS PDF from the visible Reports page table. The Print button
   has been removed from the UI; this keeps one clear export action for users.
   ----------------------------------------------------------------------------- */
(function () {
  const PDF_LIBS = [
    'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js'
  ];

  function loadScriptOnce(src) {
    return new Promise((resolve, reject) => {
      const existing = document.querySelector(`script[src="${src}"]`);
      if (existing) {
        if (existing.dataset.loaded === 'true') return resolve();
        existing.addEventListener('load', resolve, { once: true });
        existing.addEventListener('error', reject, { once: true });
        return;
      }
      const script = document.createElement('script');
      script.src = src;
      script.async = true;
      script.dataset.loaded = 'false';
      script.onload = () => { script.dataset.loaded = 'true'; resolve(); };
      script.onerror = () => reject(new Error(`Could not load ${src}`));
      document.head.appendChild(script);
    });
  }

  async function ensurePdfLibraries() {
    if (window.jspdf && window.jspdf.jsPDF && window.jspdf.jsPDF.API.autoTable) return;
    for (const src of PDF_LIBS) await loadScriptOnce(src);
  }

  function getCleanText(el) {
    return (el ? el.textContent : '').replace(/\s+/g, ' ').trim();
  }

  function parseReportTable() {
    const table = document.querySelector('#page-reports .hmis-table:nth-of-type(1)');
    if (!table) return { head: [], body: [] };
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const body = rows.map(row => Array.from(row.children).map(cell => getCleanText(cell)));
    return {
      head: [[
        'No', 'Medical condition', 'ICD-11',
        'New 0-29 M', 'New 0-29 F', 'New ≥30 M', 'New ≥30 F',
        'Old 0-29 M', 'Old 0-29 F', 'Old ≥30 M', 'Old ≥30 F'
      ]],
      body
    };
  }

  function parseReportTableB() {
    const table = document.querySelectorAll('#page-reports .hmis-table')[1];
    if (!table) return { head: [], body: [] };
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const body = rows.map(row => Array.from(row.children).map(cell => getCleanText(cell)));
    return { head: [['No', 'Indicator', 'Total']], body };
  }

  function parseReportTableC() {
    const table = document.querySelectorAll('#page-reports .hmis-table')[2];
    if (!table) return { head: [], body: [] };
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const body = rows.map(row => Array.from(row.children).map(cell => getCleanText(cell)));
    return {
      head: [['No', 'Indicator', 'Diabetes Type I', 'Diabetes Type II', 'Hypertension', 'Asthma', 'Cancer']],
      body
    };
  }

  function readKpis() {
    return Array.from(document.querySelectorAll('#page-reports .kpi-card')).map(card => ({
      label: getCleanText(card.querySelector('.kpi-label')),
      value: getCleanText(card.querySelector('.kpi-value'))
    })).filter(kpi => kpi.label && kpi.value);
  }

  function exportReportPdf() {
    const periodInput = document.getElementById('report-period');
    const yyyymm = periodInput ? periodInput.value : '';
    window.location.href = 'api/export-docx.php?month=' + encodeURIComponent(yyyymm);
  }

  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-action="export-report-pdf"]');
    if (!trigger) return;
    event.preventDefault();
    exportReportPdf();
  });
})();

/* Loading state of the report. Changing the month or a date refetches the whole report, which takes a moment;
   until now nothing on the page said so, and the old figures stayed on screen looking current. */
let reportLoadSeq = 0;   // only the newest request may paint: an earlier, slower answer must not overwrite it
function setReportLoading(on, outcome) {
    const page = document.getElementById('page-reports');
    const status = document.getElementById('report-status');
    const text = document.getElementById('report-status-text');
    const spin = document.getElementById('report-status-spin');
    if (page) page.classList.toggle('report-loading', !!on);
    if (page) page.setAttribute('aria-busy', on ? 'true' : 'false');
    /* the PDF / Submit buttons act on the figures on screen: hold them until those are the new ones */
    document.querySelectorAll('#page-reports [data-action="export-report-pdf"], #page-reports [data-action="submit-hmis"]').forEach(function (b) { b.disabled = !!on; });
    if (!status || !text) return;
    status.classList.toggle('is-loading', !!on);
    status.classList.toggle('is-error', outcome === 'error');
    if (spin) spin.hidden = !on;
    if (on) text.textContent = 'Loading report...';
    else if (outcome === 'error') text.textContent = 'Could not load the report. Check the connection and change the date again to retry.';
    else {
        const d = new Date();
        text.textContent = 'Auto-populated from clinical data - Last refreshed ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }
}

function setReportPeriodText(from, to) {
    const textEl = document.getElementById('report-period-text');
    if (!textEl || !from || !to) return;
    const a = new Date(from + 'T00:00:00'), b = new Date(to + 'T00:00:00');
    if (isNaN(a) || isNaN(b)) return;
    const wholeMonth = a.getDate() === 1 && a.getMonth() === b.getMonth() && a.getFullYear() === b.getFullYear()
        && new Date(b.getFullYear(), b.getMonth() + 1, 0).getDate() === b.getDate();
    const day = { day: 'numeric', month: 'short', year: 'numeric' };
    textEl.textContent = wholeMonth ? a.toLocaleString('en-US', { month: 'long', year: 'numeric' })
        : a.toLocaleDateString('en-GB', day) + ' - ' + b.toLocaleDateString('en-GB', day);
}

window.loadHmisReport = async function(yyyymm) {
    const seq = ++reportLoadSeq;
    let outcome = 'ok';
    const tbody = document.getElementById('hmis-table-body');
    const tbodyB = document.getElementById('hmis-table-b-body');
    const tbodyC = document.getElementById('hmis-table-c-body');
    if (!tbody) return;
    setReportLoading(true);
    
    try {
        const fromInput = document.getElementById('report-from');
        const toInput = document.getElementById('report-to');
        const res = await window.fetchHmisReport(yyyymm, fromInput ? fromInput.value : '', toInput ? toInput.value : '');
        if (seq !== reportLoadSeq) return;                 // the month or dates changed again: that request owns the page
        if (res && res.from && res.to) setReportPeriodText(res.from, res.to);
        if (!res || !res.table_vi) outcome = 'error';       // unreachable backend: say so instead of leaving old figures looking current
        if (res && res.table_vi) {
            tbody.innerHTML = '';
            let tNewM=0, tNewF=0, tNew40M=0, tNew40F=0;
            let tOldM=0, tOldF=0, tOld40M=0, tOld40F=0;
            
            res.table_vi.forEach((r, idx) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="col-a">${idx+1}</td>
                    <td class="col-name">${r.condition}</td>
                    <td class="col-icd">${r.icd}</td>
                    <td>${reportLink(r.new_0_39_m, 'vi', r.condition)}</td><td>${reportLink(r.new_0_39_f, 'vi', r.condition)}</td><td>${reportLink(r.new_40_m, 'vi', r.condition)}</td><td>${reportLink(r.new_40_f, 'vi', r.condition)}</td>
                    <td>${reportLink(r.old_0_39_m, 'vi', r.condition)}</td><td>${reportLink(r.old_0_39_f, 'vi', r.condition)}</td><td>${reportLink(r.old_40_m, 'vi', r.condition)}</td><td>${reportLink(r.old_40_f, 'vi', r.condition)}</td>
                `;
                tbody.appendChild(tr);
                tNewM += r.new_0_39_m; tNewF += r.new_0_39_f; tNew40M += r.new_40_m; tNew40F += r.new_40_f;
                tOldM += r.old_0_39_m; tOldF += r.old_0_39_f; tOld40M += r.old_40_m; tOld40F += r.old_40_f;
            });
            
            const trTotal = document.createElement('tr');
            trTotal.className = 'totals';
            trTotal.innerHTML = `
                <td class="col-name" colspan="3"><b>TOTAL - Chronic conditions</b></td>
                <td>${tNewM}</td><td>${tNewF}</td><td>${tNew40M}</td><td>${tNew40F}</td>
                <td>${tOldM}</td><td>${tOldF}</td><td>${tOld40M}</td><td>${tOld40F}</td>
            `;
            tbody.appendChild(trTotal);
            
            if (res.kpis) {
                const kpiVals = document.querySelectorAll('#page-reports .kpi-value');
                const kpiMap = [
                    res.kpis.total,
                    res.kpis.new,
                    res.kpis.old,
                    res.kpis.male,
                    res.kpis.female,
                    res.kpis.age_0_39  !== undefined ? res.kpis.age_0_39   : (res.kpis['0_39']   || ''),
                    res.kpis.age_40_plus !== undefined ? res.kpis.age_40_plus : (res.kpis['40_plus'] || '')
                ];
                kpiMap.forEach(function (val, i) {
                    if (kpiVals[i] !== undefined && val !== undefined && val !== '') {
                        kpiVals[i].textContent = val;
                    }
                });
            }
            
            if (res.table_b && tbodyB) {
                tbodyB.innerHTML = `
                    <tr><td class="col-a">1</td><td class="col-name" style="text-align:left;">Total number of people who consulted for annual medical checkup during the reporting period</td><td>${reportLink(res.table_b.total_checkup, 'b', 'Total checkup')}</td></tr>
                    <tr><td class="col-a">2</td><td class="col-name" style="text-align:left;">Total for Diabetes</td><td>${reportLink(res.table_b.diabetes, 'b', 'Diabetes')}</td></tr>
                    <tr><td class="col-a">3</td><td class="col-name" style="text-align:left;">Total for Hypertension</td><td>${reportLink(res.table_b.hypertension, 'b', 'Hypertension')}</td></tr>
                    <tr><td class="col-a">4</td><td class="col-name" style="text-align:left;">Total suspected positive during community check-up NCD in general</td><td>${reportLink(res.table_b.suspected_ncd, 'b', 'Suspected NCD')}</td></tr>
                    <tr><td class="col-a">5</td><td class="col-name" style="text-align:left;">Total suspected positive during community check-up referred in NCD program</td><td>${reportLink(res.table_b.suspected_referred, 'b', 'Suspected referred')}</td></tr>
                `;
            }
            
            if (res.table_c && tbodyC) {
                const labels = [
                    "Total number of active patients at the end of last month",
                    "New cases initiated on treatment in this month",
                    "Patients transferred in this month",
                    "Total number of patients retraced (returned in the program this month)",
                    "Patients under with patient who died this month",
                    "Patients dropped out this month",
                    "Patients transferred out this month",
                    "Total number of active patients in this month",
                    "Patients lost follow up in this month",
                    "Number of patients controlled (normal measurement in last consecutive three months)"
                ];
                
                tbodyC.innerHTML = '';
                for (let i = 1; i <= 10; i++) {
                    const row = res.table_c[i] || {'Diabetes Type I':0, 'Diabetes Type II':0, 'Hypertension':0, 'Asthma':0, 'Cancer':0};
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="col-a">${i}</td>
                        <td class="col-name" style="text-align:left;">${labels[i-1]}</td>
                        <td>${reportLink(row['Diabetes Type I'] || 0, 'c', 'Diabetes Type I')}</td>
                        <td>${reportLink(row['Diabetes Type II'] || 0, 'c', 'Diabetes Type II')}</td>
                        <td>${reportLink(row['Hypertension'] || 0, 'c', 'Hypertension')}</td>
                        <td>${reportLink(row['Asthma'] || 0, 'c', 'Asthma')}</td>
                        <td>${reportLink(row['Cancer'] || 0, 'c', 'Cancer')}</td>
                    `;
                    tbodyC.appendChild(tr);
                }
            }
        }
    } catch (err) {
        console.error("Error fetching HMIS report:", err);
        if (seq !== reportLoadSeq) return;
        outcome = 'error';
        const targets = ['hmis-table-body', 'hmis-table-b-body', 'hmis-table-c-body'];
        targets.forEach(function (id) {
            const target = document.getElementById(id);
            if (target && !target.children.length) {
                target.innerHTML = '<tr><td colspan="11" style="padding:16px;text-align:center;color:#b45309;">Unable to load live report data. Please refresh and try again.</td></tr>';
            }
        });
    } finally {
        if (seq === reportLoadSeq) setReportLoading(false, outcome);
    }
};

function reportLink(value, section, indicator) {
    return '<button type="button" class="report-number-link" data-report-section="' + indicator + '" data-report-kind="' + section + '">' + (value || 0) + '</button>';
}

document.addEventListener('click', async function (event) {
    const link = event.target.closest('.report-number-link');
    if (!link) return;
    const period = document.getElementById('report-period');
    const from = document.getElementById('report-from');
    const to = document.getElementById('report-to');
    const qs = 'reports-hmis.php?details=1&section=' + encodeURIComponent(link.dataset.reportKind) +
        '&indicator=' + encodeURIComponent(link.dataset.reportSection) + '&month=' + encodeURIComponent(period ? period.value : '') +
        '&from=' + encodeURIComponent(from ? from.value : '') + '&to=' + encodeURIComponent(to ? to.value : '');
    try {
        const response = await fetch('api/' + qs, { credentials: 'same-origin' });
        const payload = await response.json();
        showReportDetails(payload);
    } catch (error) { console.error('Report detail load failed', error); }
});

function showReportDetails(payload) {
    let modal = document.getElementById('report-details-modal');
    if (!modal) {
        if (!document.getElementById('report-details-style')) {
            const style = document.createElement('style'); style.id = 'report-details-style';
            style.textContent = '.report-number-link{border:0;background:none;color:#0759b8;text-decoration:underline;cursor:pointer;font:inherit;font-weight:700}.report-details-modal{}#report-details-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:10000;display:flex;align-items:center;justify-content:center;padding:20px}.report-details-card{background:#fff;border-radius:12px;max-width:900px;width:100%;max-height:85vh;overflow:auto;padding:20px;position:relative}.report-details-close{position:absolute;right:12px;top:8px;border:0;background:none;font-size:24px;cursor:pointer}.report-details-actions{display:flex;gap:8px;margin:12px 0}.report-details-actions button{border:1px solid #2563eb;background:#2563eb;color:#fff;border-radius:6px;padding:6px 10px;cursor:pointer}.report-details-body table{width:100%;border-collapse:collapse}.report-details-body th,.report-details-body td{border:1px solid #dbe3ee;padding:7px;text-align:left}';
            document.head.appendChild(style);
        }
        modal = document.createElement('div'); modal.id = 'report-details-modal';
        modal.innerHTML = '<div class="report-details-card"><button type="button" class="report-details-close">×</button><h3></h3><div class="report-details-actions"><button type="button" data-report-download="csv">Excel (CSV)</button><button type="button" data-report-download="pdf">PDF</button></div><div class="report-details-body"></div></div>';
        document.body.appendChild(modal);
        modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('.report-details-close')) modal.remove(); });
        modal.addEventListener('click', function (e) { if (e.target.closest('[data-report-download]')) downloadReportDetails(payload, e.target.closest('[data-report-download]').dataset.reportDownload); });
    }
    modal.querySelector('h3').textContent = payload.indicator + ' — concerned clients (' + payload.data.length + ')';
    const body = modal.querySelector('.report-details-body');
    body.innerHTML = payload.data.length ? '<table><thead><tr><th>No.</th><th>Client</th><th>Patient ID</th><th>Phone</th><th>Sex/Age</th><th>Condition/service</th><th>Enrollment date</th><th>Current medication</th><th>BP</th><th>Blood sugar</th><th>Last visit</th></tr></thead><tbody>' +
        payload.data.map((r, index) => '<tr><td>' + (index + 1) + '</td><td>' + escReport(r.client_name) + '</td><td>' + escReport(r.patient_id) + '</td><td>' + escReport(r.phone) + '</td><td>' + escReport(reportSex(r.sex)) + ' / ' + escReport(r.age || r.dob || '') + '</td><td>' + escReport(r.condition_name || r.service || '') + '</td><td>' + escReport(r.enrollment_date || '—') + '</td><td>' + escReport(r.current_medication || '—') + '</td><td>' + escReport(r.systolic_bp != null ? r.systolic_bp + '/' + (r.diastolic_bp || '') : '') + '</td><td>' + escReport(r.blood_sugar) + '</td><td>' + escReport(r.visit_date) + '</td></tr>').join('') + '</tbody></table>' : '<p>No concerned clients found.</p>';
}

function reportSex(value) {
    if (value === 1 || value === '1') return 'M';
    if (value === 2 || value === '2') return 'F';
    if (/^male$/i.test(String(value || ''))) return 'M';
    if (/^female$/i.test(String(value || ''))) return 'F';
    return value == null ? '' : value;
}
function escReport(value) { return String(value == null ? '' : value).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }
function downloadReportDetails(payload, type) {
    const rows = payload.data || [], header = ['No.', 'Client', 'Patient ID', 'Phone', 'Sex/Age', 'Condition/service', 'Enrollment date', 'Current medication', 'BP', 'Blood sugar', 'Last visit'];
    if (type === 'csv') {
        const csv = [header].concat(rows.map((r, index) => [index + 1, r.client_name || '', r.patient_id || '', r.phone || '', reportSex(r.sex) + ' / ' + (r.age || r.dob || ''), r.condition_name || r.service || '', r.enrollment_date || '', r.current_medication || '', r.systolic_bp != null ? r.systolic_bp + '/' + (r.diastolic_bp || '') : '', r.blood_sugar || '', r.visit_date || '']))
            .map(row => row.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(',')).join('\r\n');
        const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv;charset=utf-8'})); a.download = 'report-' + payload.section + '-details.csv'; a.click(); URL.revokeObjectURL(a.href);
    } else {
        const w = window.open('', '_blank'); w.document.write('<html><body><h2>' + escReport(payload.indicator) + '</h2><table border="1"><tr>' + header.map(h => '<th>' + h + '</th>').join('') + '</tr>' + rows.map((r, index) => '<tr><td>' + (index + 1) + '</td><td>' + escReport(r.client_name) + '</td><td>' + escReport(r.patient_id) + '</td><td>' + escReport(r.phone) + '</td><td>' + escReport(reportSex(r.sex) + ' / ' + (r.age || r.dob || '')) + '</td><td>' + escReport(r.condition_name || r.service || '') + '</td><td>' + escReport(r.enrollment_date || '—') + '</td><td>' + escReport(r.current_medication || '—') + '</td><td>' + escReport(r.systolic_bp != null ? r.systolic_bp + '/' + (r.diastolic_bp || '') : '') + '</td><td>' + escReport(r.blood_sugar) + '</td><td>' + escReport(r.visit_date) + '</td></tr>').join('') + '</table><script>window.print();</script></body></html>'); w.document.close();
    }
}

(function() {
    const periodInput = document.getElementById('report-period');
    if (periodInput) {
        const d = new Date();
        const curMonth = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2, '0');
        periodInput.value = curMonth;
        
        periodInput.addEventListener('change', function() {
            ['report-from', 'report-to'].forEach(function (id) { const i = document.getElementById(id); if (i) i.value = ''; });
            window.loadHmisReport(this.value);
            const textEl = document.getElementById('report-period-text');
            if (textEl) {
                const dateObj = new Date(this.value + '-01');
                textEl.textContent = dateObj.toLocaleString('en-US', { month: 'long', year: 'numeric' });
            }
        });
        ['report-from', 'report-to'].forEach(function (id) {
            const input = document.getElementById(id);
            if (input) input.addEventListener('change', function () { window.loadHmisReport(periodInput.value); });
        });
        
        // Initial load
        window.loadHmisReport(curMonth);
        const textEl = document.getElementById('report-period-text');
        if (textEl) {
            const dateObj = new Date(curMonth + '-01');
            textEl.textContent = dateObj.toLocaleString('en-US', { month: 'long', year: 'numeric' });
        }
    }
})();
