/* =============================================================================
   fp-hiv-report.js - "HIV Positive FP Clients" tab on the Reports page
   -----------------------------------------------------------------------------
   Reads the same month/year selectors as the HMIS report, fetches
   api/hiv-positive.php and renders the integration register: FP clients whose
   HIV status is established in the HIV Care module (matched on NIDA or on the
   Medisoft patient id - see the API header).

   Tab mechanics: the HMIS panels are the page's original children; they are
   tagged at init (data-hmis-panel) and toggled against the HIV panel, so the
   original markup needs no restructuring. The shared Generate button refreshes
   whichever report is visible.
   ============================================================================= */

(function () {
  var loaded = { month: null };      /* iso of the month currently rendered */
  var lastRows = [];
  var lastPayload = null;

  function $(id) { return document.getElementById(id); }

  function live() { return !!document.querySelector('body[data-fp-live], body.fp-live'); }

  function monthIso() {
    var monthSel = $('fp-report-month');
    var yearSel = $('fp-report-year');
    var mi = monthSel ? parseInt(monthSel.value, 10) : (new Date()).getMonth();
    var y = yearSel ? parseInt(yearSel.value, 10) : (new Date()).getFullYear();
    if (isNaN(mi)) mi = (new Date()).getMonth();
    if (isNaN(y)) y = (new Date()).getFullYear();
    return y + '-' + String(mi + 1).padStart(2, '0');
  }

  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function fmtDate(d) {
    if (!d) return '-';
    var parts = String(d).split('-');
    return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : d;
  }

  /* ---- tab switching ------------------------------------------------------ */
  function activate(tab) {
    var page = $('page-reports');
    if (!page) return;
    var tabs = document.querySelectorAll('#fp-report-tabs .fp-report-tab');
    tabs.forEach(function (b) { b.classList.toggle('active', b.dataset.reportTab === tab); });

    var hivPanel = $('fp-hiv-report-panel');
    page.classList.toggle('fp-hiv-active', tab === 'hiv');
    if (hivPanel) hivPanel.classList.toggle('hidden', tab !== 'hiv');

    if (tab === 'hiv' && loaded.month !== monthIso()) generate();
  }

  function tagHmisPanels() {
    var page = $('page-reports');
    if (!page) return;
    Array.prototype.forEach.call(page.children, function (el) {
      if (el.id === 'fp-report-tabs' || el.id === 'fp-hiv-report-panel') return;
      if (el.classList && el.classList.contains('page-header')) return;
      el.dataset.hmisPanel = '1';
    });
  }

  /* ---- data --------------------------------------------------------------- */
  function generate() {
    var iso = monthIso();
    var body = $('fp-hiv-report-body');
    var note = $('fp-hiv-report-note');
    if (body) body.innerHTML = '<tr><td colspan="9" style="text-align:center;color:#64748b;">Loading…</td></tr>';

    window.FP_API.hivPositive(iso).then(function (payload) {
      var data = payload && payload.data ? payload.data : payload;
      lastPayload = data || null;
      lastRows = (data && data.rows) || [];
      loaded.month = iso;

      var caption = $('fp-hiv-report-period-caption');
      if (caption) caption.textContent = (data && data.monthLabel) || iso;
      if (note) note.classList.add('hidden');

      renderSummary(data && data.summary);
      renderRows();
    }).catch(function (err) {
      if (body) body.innerHTML = '<tr><td colspan="9" style="text-align:center;color:#b91c1c;">' + esc(err && err.message || 'Could not load the report') + '</td></tr>';
    });
  }

  function renderSummary(summary) {
    var host = $('fp-hiv-summary');
    if (!host) return;
    if (!summary || !summary.totalClients) { host.innerHTML = ''; return; }

    var chips = [
      '<div class="hiv-chip">' + summary.totalClients + '<small>HIV+ FP clients this month</small></div>',
      '<div class="hiv-chip">' + summary.totalConsultations + '<small>FP consultations</small></div>'
    ];
    Object.keys(summary.byMethod || {}).forEach(function (label) {
      chips.push('<div class="hiv-chip">' + summary.byMethod[label] + '<small>' + esc(label) + '</small></div>');
    });
    host.innerHTML = chips.join('');
  }

  function renderRows() {
    var body = $('fp-hiv-report-body');
    if (!body) return;
    if (!lastRows.length) {
      body.innerHTML = '<tr><td colspan="9" style="text-align:center;color:#64748b;">No HIV positive client had a family planning consultation this month.</td></tr>';
      return;
    }
    body.innerHTML = lastRows.map(function (r) {
      var idents = [];
      if (r.upid) idents.push('UPID ' + r.upid);
      if (r.nida) idents.push('NIDA ' + r.nida);
      if (r.hivCode) idents.push('HIV ' + r.hivCode);
      var visits = (r.visits || []).map(function (v) {
        return fmtDate(v.date) + ' · ' + esc(v.methodLabel || '-') + (v.categoryLabel && v.categoryLabel !== 'Not recorded' ? ' (' + esc(v.categoryLabel) + ')' : '');
      }).join('<br>');
      return '<tr>' +
        '<td><strong>' + esc(r.name) + '</strong><span class="sub">' + esc(r.hivStatus || '') + '</span></td>' +
        '<td>' + esc(idents.join(' · ') || '-') + '</td>' +
        '<td>' + esc(r.sex || '-') + ' / ' + esc(r.age != null ? r.age : '-') + '</td>' +
        '<td>' + esc(r.phone || '-') + '</td>' +
        '<td>' + esc(r.address || '-') + '</td>' +
        '<td>' + esc((r.methods || []).join(', ') || '-') + '</td>' +
        '<td>' + (visits || '-') + '</td>' +
        '<td>' + esc(r.regimen || '-') + '</td>' +
        '<td>' + fmtDate(r.hivEnrollmentDate) + '</td>' +
        '</tr>';
    }).join('');
  }

  /* ---- export -------------------------------------------------------------- */
  function exportCsv() {
    if (!lastRows.length) { alert('Generate the report first.'); return; }
    var header = ['Name', 'Sex', 'Age', 'UPID', 'NIDA', 'HIV code', 'Phone', 'Address',
                  'FP methods (month)', 'Visits (month)', 'ART regimen', 'In HIV care since'];
    var rows = lastRows.map(function (r) {
      var visits = (r.visits || []).map(function (v) {
        return fmtDate(v.date) + ' ' + (v.methodLabel || '-') + (v.categoryLabel && v.categoryLabel !== 'Not recorded' ? ' (' + v.categoryLabel + ')' : '');
      }).join(' | ');
      return [r.name, r.sex, r.age, r.upid, r.nida, r.hivCode, r.phone, r.address,
              (r.methods || []).join(' + '), visits, r.regimen, fmtDate(r.hivEnrollmentDate)];
    });
    var csv = [header].concat(rows).map(function (cols) {
      return cols.map(function (c) {
        var v = String(c == null ? '' : c);
        return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
      }).join(';');
    }).join('\r\n');
    var blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'hiv_positive_fp_clients_' + (loaded.month || monthIso()) + '.csv';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 400);
  }

  /* ---- wiring --------------------------------------------------------------- */
  function init() {
    if (!$('fp-report-tabs')) return;
    tagHmisPanels();

    document.querySelectorAll('#fp-report-tabs .fp-report-tab').forEach(function (btn) {
      btn.addEventListener('click', function () { activate(btn.dataset.reportTab); });
    });

    var gen = $('fp-report-generate');
    if (gen) {
      gen.addEventListener('click', function () {
        var active = document.querySelector('#fp-report-tabs .fp-report-tab.active');
        if (active && active.dataset.reportTab === 'hiv') generate();
      });
    }
    ['fp-report-month', 'fp-report-year'].forEach(function (id) {
      var el = $(id);
      if (el) el.addEventListener('change', function () {
        var active = document.querySelector('#fp-report-tabs .fp-report-tab.active');
        if (active && active.dataset.reportTab === 'hiv') generate();
      });
    });
    var ex = $('fp-hiv-export-excel');
    if (ex) ex.addEventListener('click', exportCsv);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
