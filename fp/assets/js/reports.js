/* =============================================================================
   reports.js - Family Planning HMIS Monthly Report page
   -----------------------------------------------------------------------------
   Live mode (inside Medisoft): every figure comes from api/hmis.php, which
   computes the HMIS "X. Family Planning" indicators from the fp_ tables for the
   selected calendar month. Demo mode (the standalone copy) keeps the generated
   sample figures so the layout can still be shown without a database.

   REPORTING INTEGRITY - why some cells show a dash instead of a number:

   The layout is HMIS form XVIII (version 2025_02, page 16): 14 numbered method
   rows, three families split by PRODUCT (injectables 3-5, implants 6-7,
   condoms 10-11). The consultation records the product in its own field
   (`method-product`), so those rows are real figures. A consultation saved
   without a product is counted on the family's first row and footnoted (*),
   so the family total stays right while the split stays honest.

   Row 2 (combined pills) has no PPFP cell on the form; it is shaded, not zero.
   Emergency contraception is not captured by the form; it prints "not
   captured", not 0. Any figure not yet loaded prints "-". A zero is a claim.
   ============================================================================= */

(function(){
  var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];

  /* The 14 rows of HMIS form XVIII (version 2025_02), in the form's order and
     numbering. `key` is the report key api/hmis.php returns - product-level
     for injectables (3-5), implants (6-7) and condoms (10-11), family-level
     elsewhere. `unknownOf` marks the first row of a split family: consultations
     saved without a product are counted there and footnoted. `noPpfp` shades
     the PPFP cell the official form shades (combined pills). */
  var METHOD_ROWS = [
    { n: 1,  label: 'Oral Contraceptives, progestative', fr: 'Contraceptifs oraux, progestatif', key: 'pp' },
    { n: 2,  label: 'Oral Contraceptives, combined',     fr: 'Contraceptifs oraux, combiné',     key: 'pc', noPpfp: true },
    { n: 3,  label: 'Injectables (Depo-Provera)',        fr: 'Injectables (Depo-Provera)',                                 key: 'inj_depo',     unknownOf: 'inj' },
    { n: 4,  label: 'Injectables_DMPA-SC',               fr: 'Injectables_DMPA SC',                                 key: 'inj_dmpasc' },
    { n: 5,  label: 'Injectables (noristerat)',          fr: '',                                 key: 'inj_nor' },
    { n: 6,  label: 'Implants/Implanon NXT',             fr: '',                                 key: 'imp_implanon', unknownOf: 'imp' },
    { n: 7,  label: 'Implants/Jadelle',                  fr: '',                                 key: 'imp_jadelle' },
    { n: 8,  label: 'IUD_Copper',                        fr: 'DIU',                              key: 'cu' },
    { n: 9,  label: 'IUD_Hormonal',                      fr: '',                                 key: 'lng' },
    { n: 10, label: 'Male condoms',                      fr: 'Préservatifs masculins',           key: 'bar_male',     unknownOf: 'bar' },
    { n: 11, label: 'Female condoms',                    fr: 'Préservatifs féminins',            key: 'bar_female' },
    { n: 12, label: 'Cycle beads',                       fr: 'MJF (Collier)',                    key: 'col' },
    { n: 13, label: 'Lactational amenorrhea (LAM)',      fr: 'MAMA',                             key: 'mama' },
    { n: 14, label: 'Auto-observation',                  fr: '',                                 key: 'mao' }
  ];

  /* Section B. `src` names the field in the API's age block; null = the form
     does not capture it, so the row prints "not captured". */
  var AGE_ROWS = [
    { n: 1, label: 'New Acceptors in the program by age group (All methods)', src: 'newAcceptors' },
    { n: 2, label: 'Received emergency contraceptives',                       src: 'emergencyContraceptives' },
    { n: 3, label: 'Received post abortion family planning',                  src: 'postAbortionFp' },
    { n: 4, label: 'Women accompanied by their partners during family planning service', src: 'partnerAccompanied' },
    { n: 5, label: 'Current active user of Modern contraceptive',             src: 'activeModernUsers' }
  ];

  var METRICS = ['newAcceptors', 'ppfp', 'newUsers', 'stopped', 'activeEnd'];
  var AGE_COLS = ['15-19', '20-24', '25+'];

  var LIVE_DATA = null;      /* last payload from api/hmis.php */
  var LIVE_ERROR = null;

  function live() { return window.FP_API && FP_API.mode !== 'static'; }

  function bind(id, ev, handler) {
    var el = document.getElementById(id);
    if (!el) return;
    var key = 'bound_' + ev;
    if (el.dataset[key]) return;
    el.addEventListener(ev, handler);
    el.dataset[key] = '1';
  }

  function setTxt(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function fmtNum(n) { return Number(n || 0).toLocaleString(); }
  function pad(n) { return String(n).padStart(2, '0'); }

  function csv(parts) {
    return parts.map(function(v){
      var s = String(v == null ? '' : v);
      if (/[,"\n]/.test(s)) s = '"' + s.replace(/"/g, '""') + '"';
      return s;
    }).join(',');
  }

  function ensureSelectors() {
    var monthSel = document.getElementById('fp-report-month');
    var yearSel = document.getElementById('fp-report-year');
    if (!monthSel || !yearSel) return;
    var now = new Date();

    if (!monthSel.dataset.populated) {
      monthSel.innerHTML = MONTHS.map(function(name, i){
        return '<option value="' + i + '">' + name + '</option>';
      }).join('');
      /* live: default to the month actually being reported (this one) */
      monthSel.value = String(live() ? now.getMonth() : 4);
      monthSel.dataset.populated = '1';
    }
    if (!yearSel.dataset.populated) {
      var thisYear = live() ? now.getFullYear() : 2026;
      var years = [];
      for (var y = thisYear - 2; y <= thisYear + 1; y++) years.push(y);
      yearSel.innerHTML = years.map(function(year){
        return '<option value="' + year + '">' + year + '</option>';
      }).join('');
      yearSel.value = String(thisYear);
      yearSel.dataset.populated = '1';
    }
  }

  function getPeriod() {
    ensureSelectors();
    var monthSel = document.getElementById('fp-report-month');
    var yearSel = document.getElementById('fp-report-year');
    var monthIndex = monthSel ? parseInt(monthSel.value, 10) : 4;
    var year = yearSel ? parseInt(yearSel.value, 10) : 2026;
    return {
      monthIndex: monthIndex,
      monthName: MONTHS[monthIndex] || 'May',
      year: year,
      iso: year + '-' + pad(monthIndex + 1)
    };
  }

  /* ---- demo figures (standalone copy only) --------------------------------- */
  function demoMethodValues(period) {
    var seed = (period.year % 100) * 12 + (period.monthIndex + 1);
    var out = {};
    METHOD_ROWS.forEach(function(row, i){
      var base = (seed + i * 7) % 19;
      out[row.key] = {
        newAcceptors: 4 + base,
        ppfp: (i % 4 === 0 ? 0 : 1 + ((seed + i * 3) % 7)),
        newUsers: 3 + ((seed + i * 5) % 18),
        stopped: (seed + i * 2) % 6,
        activeEnd: 18 + ((seed + i * 11) % 85)
      };
    });
    return out;
  }

  function demoAgeValues(period) {
    var seed = (period.year % 100) * 10 + (period.monthIndex + 1);
    var out = {};
    AGE_ROWS.forEach(function(row, i){
      var c1 = 1 + ((seed + i * 2) % 12);
      var c2 = 3 + ((seed + i * 4) % 18);
      var c3 = 8 + ((seed + i * 7) % 55);
      if (i === 4) { c1 += 18; c2 += 42; c3 += 120; }
      out[row.src] = { '15-19': c1, '20-24': c2, '25+': c3, unknown: 0 };
    });
    return out;
  }

  /* ---- the numbers currently on screen ------------------------------------- */
  function methodData(period) {
    if (live()) return (LIVE_DATA && (LIVE_DATA.products || LIVE_DATA.methods)) || {};
    return demoMethodValues(period);
  }
  function ageData(period) {
    if (live()) return (LIVE_DATA && LIVE_DATA.age) || {};
    return demoAgeValues(period);
  }

  /* A row's five indicators, or null when there is no figure to show:
     the form cannot evidence the row, or live mode has not loaded a month yet.
     Returning null prints dashes - a zero would claim a real count of none. */
  function methodCells(row, data) {
    if (!row.key) return null;
    if (live() && !LIVE_DATA) return null;
    var d = data[row.key];
    var u = row.unknownOf ? data[row.unknownOf + '_unknown'] : null;   /* saved without a product */
    return METRICS.map(function(m){ return (d ? Number(d[m] || 0) : 0) + (u ? Number(u[m] || 0) : 0); });
  }
  function unrecordedCount(row) {
    if (!row.unknownOf || !live() || !LIVE_DATA) return 0;
    return Number((LIVE_DATA.unrecordedProduct || {})[row.unknownOf] || 0);
  }

  function renderMethods(period) {
    var data = methodData(period);
    var body = document.getElementById('fp-report-methods-body');
    var foot = document.getElementById('fp-report-methods-foot');
    if (!body || !foot) return;

    var totals = [0, 0, 0, 0, 0];
    var noFigures = live() && !LIVE_DATA;   /* nothing loaded yet, or the load failed */
    var html = METHOD_ROWS.map(function(row){
      var cells = methodCells(row, data);
      var unrec = unrecordedCount(row);
      var label = '<span class="report-rownum">' + row.n + '</span> <b>' + esc(row.label) + '</b>' +
        (row.fr ? ' <span class="report-rowmark">/ ' + esc(row.fr) + '</span>' : '') +
        (unrec ? ' <span class="report-rowmark" title="' + unrec + ' client(s) have no product recorded; their figures are counted on this row">*</span>' : '');
      if (!cells) {
        return '<tr class="report-row-nodata">' +
          '<td class="method-col">' + label + '</td>' +
          METRICS.map(function(){ return '<td class="right">&ndash;</td>'; }).join('') +
        '</tr>';
      }
      cells.forEach(function(v, i){ if (!(row.noPpfp && METRICS[i] === 'ppfp')) totals[i] += v; });
      return '<tr><td class="method-col">' + label + '</td>' +
        cells.map(function(v, i){
          if (row.noPpfp && METRICS[i] === 'ppfp') return '<td class="right report-na" title="Not applicable - shaded on the official form"></td>';
          return '<td class="right">' + fmtNum(v) + '</td>';
        }).join('') +
      '</tr>';
    }).join('');

    /* CCV has no row in the HMIS X table - show it so the figure is not lost */
    var ccv = data.ccv;
    if (ccv && METRICS.some(function(m){ return Number(ccv[m] || 0) > 0; })) {
      html += '<tr class="report-row-extra"><td class="method-col"><b>Vasectomy / Tubal ligation (CCV)</b>' +
        ' <span class="report-rowmark">no row on form XVIII - report separately</span></td>' +
        METRICS.map(function(m){ return '<td class="right">' + fmtNum(ccv[m] || 0) + '</td>'; }).join('') +
      '</tr>';
    }

    body.innerHTML = html;
    foot.innerHTML = '<tr class="report-total-row">' +
      '<td class="method-col"><b>Total</b></td>' +
      totals.map(function(v){ return '<td class="right"><b>' + fmtNum(v) + '</b></td>'; }).join('') +
    '</tr>';
  }

  function renderAge(period) {
    var data = ageData(period);
    var body = document.getElementById('fp-report-age-body');
    var foot = document.getElementById('fp-report-age-foot');
    if (!body || !foot) return;

    var totals = [0, 0, 0];
    var noFigures = live() && !LIVE_DATA;
    body.innerHTML = AGE_ROWS.map(function(row){
      var d = noFigures ? null : data[row.src];
      if (!d) {
        return '<tr class="report-row-nodata">' +
          '<td class="method-col"><span class="report-rownum">' + row.n + '</span> <b>' + esc(row.label) + '</b>' +
            (noFigures ? '' : ' <span class="report-rowmark">not captured by the form</span>') + '</td>' +
          AGE_COLS.map(function(){ return '<td class="right">&ndash;</td>'; }).join('') +
        '</tr>';
      }
      var cells = AGE_COLS.map(function(c){ return Number(d[c] || 0); });
      cells.forEach(function(v, i){ totals[i] += v; });
      var unknown = Number(d.unknown || 0);
      return '<tr><td class="method-col"><span class="report-rownum">' + row.n + '</span> <b>' + esc(row.label) + '</b>' +
        (unknown ? ' <span class="report-rowmark">' + unknown + ' with no age on file</span>' : '') +
        '</td>' +
        cells.map(function(v){ return '<td class="right">' + fmtNum(v) + '</td>'; }).join('') +
      '</tr>';
    }).join('');

    foot.innerHTML = '<tr class="report-total-row">' +
      '<td class="method-col"><b>Total</b></td>' +
      totals.map(function(v){ return '<td class="right"><b>' + fmtNum(v) + '</b></td>'; }).join('') +
    '</tr>';
  }

  /* ---- header, provenance note and footnotes ------------------------------- */
  function renderLabels(period) {
    setTxt('fp-report-month-label', period.monthName);
    setTxt('fp-report-year-label', String(period.year));
    setTxt('fp-report-period-caption-a', period.monthName + ' ' + period.year);
    setTxt('fp-report-period-caption-b', period.monthName + ' ' + period.year);

    var fac = LIVE_DATA && LIVE_DATA.facility;
    if (!live()) {
      setTxt('fp-report-facility-name', 'Kinyinya Health Center');   /* demo copy */
    } else if (fac && fac.name) {
      setTxt('fp-report-facility-name', fac.name);
    } else {
      /* inside Medisoft the demo facility name must never be shown */
      setTxt('fp-report-facility-name', LIVE_DATA ? 'Not set in Medisoft' : '\u2014');
    }
  }

  function renderProvenance(period) {
    var note = document.querySelector('.report-ready-note');
    if (!note) return;
    var body = note.querySelector('div');
    if (!body) return;

    note.classList.remove('hidden');
    if (!live()) {
      body.innerHTML = 'Demonstration copy - the figures below are generated sample values for layout review. ' +
        'Inside Medisoft this report is computed from the month\'s family planning consultations.';
      note.classList.remove('is-live', 'is-error');
      return;
    }
    if (LIVE_ERROR) {
      body.innerHTML = '<b>Could not load the report:</b> ' + esc(LIVE_ERROR) +
        '<br>The figures shown may be out of date - press Generate Report to retry.';
      note.classList.add('is-error'); note.classList.remove('is-live');
      return;
    }
    if (!LIVE_DATA) {
      body.innerHTML = 'Choose a month and press <b>Generate Report</b> to compute it from this facility\'s family planning consultations.';
      note.classList.remove('is-live', 'is-error');
      return;
    }
    /* Loaded fine: no banner. The facility, month and generated-by already
       appear in the header cards; a green line repeating them was noise. The
       error and not-yet-loaded states above still show, because a report with
       no explanation of why it is blank is worse than a banner. */
    note.classList.add('hidden');
    note.classList.remove('is-live', 'is-error');
  }

  function renderFootnotes() {
    /* The "How these figures are counted" block was removed from the screen
       at Festus's request (2026-09-05). The explanations still travel with the
       CSV export and are printed under the tables on hmis-report.php, where a
       reader without the app needs them. */
    var host = document.getElementById('fp-report-notes');
    if (host) { host.innerHTML = ''; host.classList.add('hidden'); }
  }

  /* ---- export -------------------------------------------------------------- */
  function exportCsv() {
    var period = getPeriod();
    var mData = methodData(period), aData = ageData(period);
    var fac = (LIVE_DATA && LIVE_DATA.facility) || {};
    var lines = [];
    lines.push('Family Planning Monthly Report');
    lines.push(csv(['Facility', live() ? (fac.name || '') : 'Kinyinya Health Center']));
    if (live() && fac.district) lines.push(csv(['District', fac.district]));
    lines.push(csv(['Reporting Month', period.monthName]));
    lines.push(csv(['Reporting Year', period.year]));
    lines.push(csv(['Source', live() ? 'Computed from family planning consultations' : 'DEMONSTRATION FIGURES - not real data']));
    if (live() && LIVE_DATA) lines.push(csv(['Generated', LIVE_DATA.generatedAt || '', LIVE_DATA.generatedBy || '']));
    lines.push('');
    lines.push('XVIII. Family Planning / Planification familiale - Section A (form version 2025_02)');
    lines.push(csv(['Methods','New Acceptors in the Program','PPFP Uptake Before Discharge','New Users of FP Methods','Stopped FP Method','Active Users at End of Month']));
    METHOD_ROWS.forEach(function(row){
      var cells = methodCells(row, mData);
      if (cells && row.noPpfp) cells = cells.map(function(v, i){ return METRICS[i] === 'ppfp' ? 'N/A' : v; });
      lines.push(csv([row.n + '. ' + row.label + (unrecordedCount(row) ? ' *' : '')].concat(cells ? cells : ['-','-','-','-','-'])));
    });
    var ccv = (live() && LIVE_DATA ? LIVE_DATA.methods : mData).ccv;
    if (ccv) lines.push(csv(['Vasectomy / Tubal ligation (CCV) - no row on form XVIII'].concat(METRICS.map(function(m){ return Number(ccv[m] || 0); }))));
    lines.push('');
    lines.push('Section B: Summary by Age');
    lines.push(csv(['Summary by Age','15-19 Years','20-24 Years','25 Years and Above']));
    AGE_ROWS.forEach(function(row){
      var d = aData[row.src];
      lines.push(csv([row.n + '. ' + row.label].concat(d ? AGE_COLS.map(function(c){ return Number(d[c] || 0); }) : ['not captured by the form','',''])));
    });
    if (live() && LIVE_DATA && LIVE_DATA.notes) {
      lines.push('');
      lines.push('Notes');
      LIVE_DATA.notes.forEach(function(n){ lines.push(csv([n])); });
    }

    var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'family-planning-monthly-report-' + period.year + '-' + pad(period.monthIndex + 1) + '.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  /* ---- generate / submit --------------------------------------------------- */
  var REPORT_STATE = { generated: false, submittedPeriod: null };

  function setSubmitEnabled(enabled) {
    var btn = document.getElementById('fp-report-submit-hmis');
    if (!btn) return;
    btn.disabled = !enabled;
    btn.title = enabled ? 'Submit this report to HMIS' : 'Generate the report first';
  }

  function setBusy(busy) {
    var btn = document.getElementById('fp-report-generate');
    if (!btn) return;
    btn.disabled = busy;
    btn.textContent = busy ? 'Generating...' : 'Generate Report';
  }

  function totalsOf(period) {
    var data = methodData(period);
    var t = { newAcceptors: 0, ppfp: 0, newUsers: 0, stopped: 0, activeEnd: 0 };
    METHOD_ROWS.forEach(function(row){
      var cells = methodCells(row, data);
      if (!cells) return;
      METRICS.forEach(function(m, i){ if (!(row.noPpfp && m === 'ppfp')) t[m] += cells[i]; });
    });
    return t;
  }

  function markSubmitted(period) {
    REPORT_STATE.submittedPeriod = period.monthName + ' ' + period.year;
    var actions = document.querySelector('.reports-actions');
    if (!actions) return;
    var chip = document.getElementById('fp-report-submitted-chip');
    if (!chip) {
      chip = document.createElement('span');
      chip.id = 'fp-report-submitted-chip';
      chip.className = 'report-submitted-chip';
      actions.appendChild(chip);
    }
    var now = new Date();
    chip.innerHTML = (typeof fpIcon === 'function' ? fpIcon('check', 14) : '&#10003;') +
      ' Submitted · ' + esc(REPORT_STATE.submittedPeriod) + ' · ' + pad(now.getHours()) + ':' + pad(now.getMinutes());
  }

  function confirmAndSubmit() {
    var period = getPeriod();
    var t = totalsOf(period);
    var fac = (LIVE_DATA && LIVE_DATA.facility) || {};
    var body =
      'You are about to submit the Family Planning Monthly Report to HMIS. Please review the summary:' +
      '<div class="confirm-summary">' +
        '<div><span>Facility</span><b>' + esc(live() ? (fac.name || 'this facility') : 'Kinyinya Health Center') + '</b></div>' +
        '<div><span>Reporting period</span><b>' + esc(period.monthName + ' ' + period.year) + '</b></div>' +
        '<div><span>New acceptors (total)</span><b>' + fmtNum(t.newAcceptors) + '</b></div>' +
        '<div><span>PPFP before discharge</span><b>' + fmtNum(t.ppfp) + '</b></div>' +
        '<div><span>New users (total)</span><b>' + fmtNum(t.newUsers) + '</b></div>' +
        '<div><span>Stopped (total)</span><b>' + fmtNum(t.stopped) + '</b></div>' +
        '<div><span>Active users at end of month</span><b>' + fmtNum(t.activeEnd) + '</b></div>' +
      '</div>' +
      (live()
        ? '<p class="confirm-note">Rows the consultation form cannot split (injectable and implant products, condom type, emergency contraception) are submitted as blank, not zero - complete them from the commodity register.</p>'
        : '<p class="confirm-note"><b>Demonstration figures</b> - this copy is not connected to a database.</p>');

    if (typeof fpConfirm !== 'function') return;
    fpConfirm({ title: 'Submit to HMIS', bodyHtml: body, confirmLabel: 'Submit report', tone: 'success' })
      .then(function(yes){
        if (!yes) return;
        markSubmitted(period);
        if (typeof showToast === 'function') {
          showToast('Report for ' + period.monthName + ' ' + period.year + ' submitted to HMIS.', 'success');
        }
      });
  }

  /* Fetch the month, then repaint. */
  function generate() {
    var period = getPeriod();
    if (!live()) {
      renderReportsPage();
      REPORT_STATE.generated = true;
      setSubmitEnabled(true);
      if (typeof showToast === 'function') showToast('Report generated for ' + period.monthName + ' ' + period.year + '.', 'success');
      return;
    }
    setBusy(true);
    FP_API.getHmisReport(period.iso).then(function(data){
      LIVE_DATA = data; LIVE_ERROR = null;
      REPORT_STATE.generated = true;
      setSubmitEnabled(true);
      paint(period);
      var t = totalsOf(period);
      if (typeof showToast === 'function') {
        showToast('Report for ' + period.monthName + ' ' + period.year + ': ' +
          t.newAcceptors + ' new acceptor' + (t.newAcceptors === 1 ? '' : 's') + ', ' +
          t.activeEnd + ' active user' + (t.activeEnd === 1 ? '' : 's') + '.', 'success');
      }
    }).catch(function(e){
      LIVE_ERROR = e && e.message ? e.message : String(e);
      REPORT_STATE.generated = false;
      setSubmitEnabled(false);
      paint(period);
      if (typeof showToast === 'function') showToast('Could not generate the report: ' + LIVE_ERROR, 'error');
    }).then(function(){ setBusy(false); });
  }

  function paint(period) {
    renderLabels(period);
    renderMethods(period);
    renderAge(period);
    renderProvenance(period);
    renderFootnotes();
    if (typeof hydrateIcons === 'function') hydrateIcons(document.getElementById('page-reports'));
  }

  function closeExportMenu() {
    document.getElementById('fp-report-export-menu')?.classList.remove('open');
  }

  function wireReportsActions() {
    bind('fp-report-generate', 'click', generate);
    bind('fp-report-submit-hmis', 'click', confirmAndSubmit);
    bind('fp-report-print', 'click', function(){ closeExportMenu(); window.print(); });
    bind('fp-report-export-pdf', 'click', function(){ closeExportMenu(); window.print(); });
    bind('fp-report-export-excel', 'click', function(){ closeExportMenu(); exportCsv(); });
    bind('fp-report-export-toggle', 'click', function(e){
      e.stopPropagation();
      document.getElementById('fp-report-export-menu')?.classList.toggle('open');
    });
    if (!document.body.dataset.reportMenuBound) {
      document.addEventListener('click', function(e){
        if (!e.target.closest('.export-menu-wrap')) closeExportMenu();
      });
      document.body.dataset.reportMenuBound = '1';
    }
    /* Changing the period invalidates what is on screen - the numbers belong
       to the month that was generated, never to the month now selected. */
    ['fp-report-month', 'fp-report-year'].forEach(function(id){
      bind(id, 'change', function(){
        REPORT_STATE.generated = false;
        setSubmitEnabled(false);
        if (live()) { LIVE_DATA = null; LIVE_ERROR = null; paint(getPeriod()); }
      });
    });
  }

  function renderReportsPage() {
    ensureSelectors();
    wireReportsActions();
    var period = getPeriod();
    if (live() && !LIVE_DATA && !LIVE_ERROR) {
      /* first visit to the page: load this month straight away */
      generate();
      return;
    }
    paint(period);
  }

  window.renderReportsPage = renderReportsPage;
})();
