/* =============================================================================
   worklist.js — Worklist cohort table
   -----------------------------------------------------------------------------
   Worklist rows now support:
     • cohort tab switching
     • Status dropdown filtering
     • search by patient name, phone, patient ID, BP/BS, or status
   ----------------------------------------------------------------------------- */

  let activeCohortKey = 'today';
  let activeStatusFilter = 'All';
  let activeWorklistSearch = '';
  let activeDiseaseFilter = 'all';
  // The day the queue is showing. Defaults to today but the toolbar date picker
  // can move it to any date; patient SEARCH is never limited by it.
  let activeWorklistDate = worklistToday();
  // When the backend is on, live cohorts replace the demo COHORTS global.
  let LIVE_COHORTS = null;
  function cohortStore() { return LIVE_COHORTS || COHORTS; }


  // 'YYYY-MM-DD' -> '05 Aug 2026'. Parsed as a LOCAL date on purpose:
  // new Date('YYYY-MM-DD') is parsed as UTC and renders the previous day here.
  function shortDateLabel(iso) {
    const parts = String(iso || '').split('-');
    if (parts.length !== 3) return String(iso || '');
    const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    if (isNaN(d.getTime())) return String(iso || '');
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  // Paint the toolbar day-selector blue for today, amber for any other day.
  function updateWorklistDateChrome() {
    const isToday = (activeWorklistDate === worklistToday());
    const wrap = document.getElementById('worklistDateWrap');
    if (wrap) wrap.classList.toggle('wl-date-other', !isToday);
    const btn = document.getElementById('worklistDateToday');
    if (btn) btn.disabled = isToday;
    const input = document.getElementById('worklistDate');
    if (input && input.value !== activeWorklistDate) input.value = activeWorklistDate;
  }

  function updateWorklistCurrentDate() {
    const dateEl = document.getElementById('worklist-current-date');
    if (!dateEl) return;

    // Parse as a local date (new Date('YYYY-MM-DD') is parsed as UTC and can
    // render the previous day in UTC+ timezones).
    const parts = String(activeWorklistDate || worklistToday()).split('-');
    const shown = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    const label = shown.toLocaleDateString('en-US', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
    const isToday = (activeWorklistDate === worklistToday());
    dateEl.innerHTML = label +
      '<span class="wl-date-pill' + (isToday ? '' : ' wl-date-other') + '">' +
      (isToday ? 'Today' : 'Selected date') + '</span>';
    updateWorklistDateChrome();
  }

  updateWorklistCurrentDate();

  function patientCondition(row) {
    // Data-driven: the backend mapping layer (api.js) attaches the real problem
    // list at row[9]. When present, use it. Otherwise fall back to a lightweight
    // heuristic for demo rows. (The former hardcoded name->diagnosis map has been
    // removed — diagnoses now come from patient_conditions via the API.)
    if (Array.isArray(row) && row[9]) return row[9];
    if (row && typeof row === 'object' && !Array.isArray(row) && row.condition) return row.condition;
    return String(row[5] || '').includes('BS') ? 'Diabetes' : 'Hypertension';
  }

  function rowHTML(r, queuePos) {
    const [ava, name, id, phone, vClass, vital, badgeCls, badgeTxt, next] = r;
    const condition = patientCondition(r);
    const patientId = r[10] || '';
    const patientCode = r[11] || '';
    const visitType = r[12] || '';
    const medisoftPatientId = r[16] || '';
    const vc = vClass ? ' ' + vClass : '';
    const sexAge = r[2] || '';
    const dataAttrs = (patientId ? ` data-patient-id="${patientId}"` : '') +
      (patientCode ? ` data-patient-code="${patientCode}"` : '') +
      (visitType ? ` data-visit-type="${visitType}"` : '') +
      (medisoftPatientId ? ` data-medisoft-patient-id="${medisoftPatientId}"` : '') +
      (sexAge ? ` data-patient-sexage="${sexAge}"` : '') +
      (phone ? ` data-patient-phone="${phone}"` : '') +
      (condition ? ` data-patient-condition="${condition}"` : '');
    // Rows found by the register-wide search that are not in this day's queue
    // carry their own date context (last seen / next booked) instead of an
    // arrival time, so staff can see WHEN the patient belongs.
    const offSchedule = !!r._offSchedule;
    const lastVisit = r[18] || r[20] || '';
    const nextAppt = r[19] || '';
    let whenCell = next || '';
    if (offSchedule) {
      whenCell = '<span class="badge" style="background:#fff7ed;color:#b45309;border:1px solid #fed7aa;">Not in this day\u2019s queue</span>';
    }

    // Date column: the day this row belongs to. Queue rows belong to the day
    // selected in the toolbar; register (any-date) hits carry their own date.
    let rowDateIso = offSchedule ? (nextAppt || lastVisit || '') : (activeWorklistDate || worklistToday());
    let rowDateSub = '';
    if (offSchedule) {
      rowDateSub = nextAppt ? 'Next appointment' : (lastVisit ? 'Last seen' : 'No visit recorded');
    }
    const dateCell = (rowDateIso ? shortDateLabel(rowDateIso) : '\u2014')
      + (rowDateSub ? '<span class="wl-row-date-sub">' + rowDateSub + '</span>' : '');
    var actionHtml = '';
    if (r[15]) {
        actionHtml = '<span class="status-pill ok">Arrived</span>';
    } else if (activeCohortKey === 'new') {
        actionHtml = '<button class="btn btn-sm btn-primary checkin-btn" style="background:#ef4444;color:white;border:none;">Enroll</button>';
    } else {
        actionHtml = '<button class="btn btn-sm btn-outline checkin-btn">Check In</button>';
    }
    return `
      <tr${dataAttrs}${offSchedule ? ' class="off-schedule-row"' : ''}>
        <td><input type="checkbox"></td>
        <td>
          <div class="pat">
            <div class="ava">${ava}</div>
            <div class="info">
              <div class="name">${name}${queuePos ? ` <span class="badge" style="margin-left:8px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe">No ${queuePos}</span>` : ''}</div>
              <div class="id">${id}</div>
            </div>
          </div>
        </td>
        <td class="wl-row-date">${dateCell}</td>
        <td>${whenCell}</td>
        <td>${phone}</td>
        <td><span class="condition-pill" style="cursor:pointer;" title="Confirm or change NCD condition">${condition}</span></td>
        <td><span class="vital${vc}">${vital}</span></td>
        <td><span class="badge ${badgeCls}">${badgeTxt}</span></td>
        <td>
          <div class="row-actions">
            ${actionHtml}
          </div>
        </td>
      </tr>`;
  }

  // Deep-link the Care modal to the most relevant tab for the visit type so a
  // lab-review row opens on Labs, a refill on Medication, etc.
  function paneForVisitType(vt) {
    switch (String(vt || '')) {
      case 'lab_review': return 'c-labs';
      case 'refill': return 'c-medication';
      case 'transfer_review': return 'c-transfer';
      default: return '';   // overview (default)
    }
  }

  function normalizeStatus(value) {
    return String(value || '')
      .toLowerCase()
      .replace(/[✓⏱🧪📑▲⚠⊘↗✝●]/g, '')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function clinicalStatus(row) {
    const [,,,, vClass, vital, , badgeTxt] = row;
    const enrolled = (row[17] === 1 || row[17] === '1' || row[17] === true);
    const flowText = normalizeStatus(badgeTxt);
    const vitalText = String(vital || '').toLowerCase();

    if (enrolled && flowText.includes('waiting') && vClass === 'high') {
      if (vitalText.includes('bs')) return 'raised bs awaiting confirmation';
      return 'raised bp awaiting confirmation';
    }

    const bpMatch = vitalText.match(/(\d+)\s*\/\s*(\d+)/);
    if (bpMatch) {
      const sys = Number(bpMatch[1]);
      const dia = Number(bpMatch[2]);
      return (sys >= 140 || dia >= 90) ? 'uncontrolled' : 'controlled';
    }

    const bsMatch = vitalText.match(/bs\s*(\d+)/);
    if (bsMatch) {
      const bs = Number(bsMatch[1]);
      return bs >= 130 ? 'uncontrolled' : 'controlled';
    }

    return '';
  }

  function rowMatchesStatus(row, filter) {
    if (!filter || filter === 'All') return true;

    const [,,,, vClass, vital, badgeCls, badgeTxt, next] = row;
    const flowText = normalizeStatus(badgeTxt);
    const clinicalText = normalizeStatus(clinicalStatus(row));
    const statusText = normalizeStatus([vClass, vital, badgeCls, flowText, clinicalText, next].join(' '));
    const selected = normalizeStatus(filter);

    const statusMap = {
      'waiting': ['waiting', 'awaiting confirm', 'awaiting confirmation'],
      'arrived': ['arrived'],
      'in lab': ['in lab', 'lab'],
      'results ready': ['got results', 'results ready', 'results'],
      'got results': ['got results', 'results ready', 'results'],
      'completed': ['visit completed', 'visits completed', 'completed'],
      'visit completed': ['visit completed', 'visits completed', 'completed'],
      'raised bp awaiting confirmation': ['raised bp', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bp — awaiting confirmation': ['raised bp', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bp — awaiting': ['raised bp', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bp - awaiting': ['raised bp', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bs awaiting confirmation': ['raised bs', 'bs', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bs — awaiting confirmation': ['raised bs', 'bs', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bs — awaiting': ['raised bs', 'bs', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'raised bs - awaiting': ['raised bs', 'bs', 'awaiting confirm', 'awaiting confirmation', 'waiting'],
      'controlled': ['controlled'],
      'uncontrolled': ['uncontrolled']
    };

    const needles = statusMap[selected] || [selected];

    if (selected.includes('raised bp')) {
      return clinicalText.includes('raised bp awaiting confirmation');
    }

    if (selected.includes('raised bs')) {
      return clinicalText.includes('raised bs awaiting confirmation');
    }

    if (selected === 'controlled') {
      return statusText.includes('controlled') && !statusText.includes('uncontrolled');
    }

    return needles.some(function (needle) {
      return statusText.includes(needle);
    });
  }

  function rowMatchesSearch(row, query) {
    if (!query) return true;
    const text = (row.join(' ') + ' ' + patientCondition(row)).toLowerCase();
    return text.includes(query.toLowerCase());
  }

  function rowMatchesDisease(row, diseaseKey) {
    if (!diseaseKey || diseaseKey === 'all') return true;
    const condition = patientCondition(row).toLowerCase();
    const map = {
      htn: ['hypertension', 'htn'],
      dm: ['diabetes', 't2dm'],
      asthma: ['asthma', 'copd'],
      hf: ['heart failure', 'hf']
    };
    const needles = map[diseaseKey] || [];
    return needles.some(function (needle) { return condition.includes(needle); });
  }

  function updateWorklistSummary(total, shown) {
    const summaryEl = document.querySelector('#page-worklist .pagination > div:first-child');
    if (!summaryEl) return;

    if (activeStatusFilter === 'All' && !activeWorklistSearch && activeDiseaseFilter === 'all') {
      const data = cohortStore()[activeCohortKey] || cohortStore().today;
      summaryEl.textContent = data.summary;
      return;
    }

    const parts = [];
    if (activeStatusFilter !== 'All') parts.push('status: ' + activeStatusFilter);
    if (activeDiseaseFilter !== 'all') parts.push('condition: ' + activeDiseaseFilter.toUpperCase());
    if (activeWorklistSearch) parts.push('search: "' + activeWorklistSearch + '"');

    summaryEl.textContent = 'Showing ' + shown + ' of ' + total + ' patients' +
      (parts.length ? ' · filtered by ' + parts.join(' · ') : '');
  }


  var WL_PER_PAGE = 5;
  var worklistPage = 1;

  // Public entry: changing cohort/filter/search resets to page 1.
  function renderCohort(key) {
    worklistPage = 1;
    renderCohortPage(key);
  }

  // Internal: renders the current page (worklistPage) without resetting.
  function renderCohortPage(key) {
    activeCohortKey = key || activeCohortKey || 'today';

    const data = cohortStore()[activeCohortKey] || cohortStore().today;
    const queueRows = data.rows.filter(function (row) {
      return rowMatchesDisease(row, activeDiseaseFilter) && rowMatchesStatus(row, activeStatusFilter) && rowMatchesSearch(row, activeWorklistSearch);
    });

    const body = document.getElementById('worklistBody');
    if (!body) return;

    // A search is a search of the PATIENT REGISTER, not of one day's queue. So
    // whenever a query is typed we also ask the backend for register matches
    // (any date) and merge them in, rather than only falling back when the
    // selected day happens to have no match.
    let extraRows = [];
    let searching = false;
    if (!activeWorklistSearch) {
      ensureRegisterSearch('');
    } else {
      ensureRegisterSearch(activeWorklistSearch);
      if (registerSearchQuery === activeWorklistSearch) {
        const seen = new Set(queueRows.map(rowKey));
        extraRows = registerSearchRows.filter(function (r) { return !seen.has(rowKey(r)); });
        extraRows.forEach(function (r) { r._offSchedule = true; });
      } else {
        searching = true;
      }
    }

    const rows = queueRows.concat(extraRows);
    const total = rows.length;

    if (searching && total === 0) {
      body.innerHTML = `<tr><td colspan="9" style="padding:22px; text-align:center; color:var(--muted);">
        Searching the patient register for \u201c${escapeHtml(activeWorklistSearch)}\u201d\u2026</td></tr>`;
      const summarySearching = document.querySelector('#page-worklist .pagination > div:first-child');
      if (summarySearching) summarySearching.textContent = 'Searching\u2026';
      renderWorklistPager(1);
      return;
    }

    const pages = Math.max(1, Math.ceil(total / WL_PER_PAGE));
    if (worklistPage > pages) worklistPage = pages;
    if (worklistPage < 1) worklistPage = 1;
    const start = (worklistPage - 1) * WL_PER_PAGE;
    const pageRows = rows.slice(start, start + WL_PER_PAGE);

    body.innerHTML = total
      ? pageRows.map(function (row, idx) { return rowHTML(row, start + idx + 1); }).join('')
      : `<tr><td colspan="9" style="padding:22px; text-align:center; color:var(--muted);">
           ${activeWorklistSearch
              ? 'No patient matches \u201c' + escapeHtml(activeWorklistSearch) + '\u201d \u2014 not on this date and not in the patient register.'
              : 'No patients match the selected filters.'}
         </td></tr>`;

    // Summary as a range. Register (any-date) matches are counted separately so
    // it is obvious which rows are not part of the selected day's queue.
    const summaryEl = document.querySelector('#page-worklist .pagination > div:first-child');
    if (summaryEl) {
      const extraNote = extraRows.length
        ? ' \u00b7 ' + extraRows.length + ' from the patient register (any date)'
        : '';
      summaryEl.textContent = total
        ? 'Showing ' + (start + 1) + '\u2013' + (start + pageRows.length) + ' of ' + total + ' patients' + extraNote
        : (activeWorklistSearch
            ? 'No patient matches \u201c' + activeWorklistSearch + '\u201d on this date or in the patient register.'
            : 'No patients match the selected filters.');
    }


    renderWorklistPager(pages);
    wireRowHandlers();
  }

  // ---- Register-wide patient search (date independent) ----------------------
  // The worklist table shows ONE day. Searching, however, must be able to find a
  // patient whatever date they were seen or booked, so the query always goes to
  // api/worklist.php?q=... (which is not scoped to any date) and the results are
  // merged into the table by renderCohortPage, flagged as off-schedule.
  let registerSearchToken = 0;
  let registerSearchQuery = null;   // the query registerSearchRows belongs to
  let registerSearchRows = [];
  let registerSearchTimer = null;

  // Stable identity for de-duplicating a register hit against a queue row.
  function rowKey(r) {
    return String((r && (r[10] || r[11] || r[16])) || (r && r[1]) || '');
  }

  function ensureRegisterSearch(query) {
    const q = String(query || '').trim();
    if (!q) {
      clearTimeout(registerSearchTimer);
      registerSearchToken++;                 // drop any in-flight response
      registerSearchQuery = '';
      registerSearchRows = [];
      return;
    }
    if (registerSearchQuery === q) return;                     // already fetched
    if (typeof backendEnabled !== 'function' || !backendEnabled()) {
      registerSearchQuery = q; registerSearchRows = []; return;
    }
    const token = ++registerSearchToken;
    clearTimeout(registerSearchTimer);
    // Debounced: one request per pause in typing, not one per keystroke.
    registerSearchTimer = setTimeout(async function () {
      let rows = [];
      try {
        rows = (typeof fetchWorklistWalkins === 'function') ? await fetchWorklistWalkins(q) : [];
      } catch (err) {
        rows = [];
      }
      if (token !== registerSearchToken) return;               // superseded
      registerSearchQuery = q;
      registerSearchRows = Array.isArray(rows) ? rows : [];
      renderCohortPage(activeCohortKey);
    }, 250);
  }

  // Minimal HTML-escape for echoing the search term back into the table.
  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  // Build the numbered pager (windowed around the current page).
  function renderWorklistPager(pages) {
    const pager = document.getElementById('worklistPager');
    if (!pager) return;
    if (pages <= 1) { pager.innerHTML = ''; return; }

    const win = 5;
    let from = Math.max(1, worklistPage - Math.floor(win / 2));
    let to = Math.min(pages, from + win - 1);
    from = Math.max(1, Math.min(from, to - win + 1));

    let html = '<button data-wl-page="prev"' + (worklistPage === 1 ? ' disabled' : '') + '>‹</button>';
    for (let p = from; p <= to; p++) {
      html += '<button data-wl-page="' + p + '"' + (p === worklistPage ? ' class="active"' : '') + '>' + p + '</button>';
    }
    html += '<button data-wl-page="next"' + (worklistPage === pages ? ' disabled' : '') + '>›</button>';
    pager.innerHTML = html;

    pager.querySelectorAll('button[data-wl-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const v = btn.getAttribute('data-wl-page');
        if (v === 'prev') worklistPage -= 1;
        else if (v === 'next') worklistPage += 1;
        else worklistPage = parseInt(v, 10);
        renderCohortPage(activeCohortKey);
      });
    });
  }

  function setStatusFilter(value) {
    activeStatusFilter = value || 'All';

    let chipLabel = activeStatusFilter;
    document.querySelectorAll('#statusDropdown .dropdown-item').forEach(function (item) {
      const isSelected = item.getAttribute('data-val') === activeStatusFilter;
      item.classList.toggle('selected', isSelected);
      if (isSelected) chipLabel = item.getAttribute('data-chip') || activeStatusFilter;
    });

    const chip = document.getElementById('statusChipValue');
    if (chip) chip.textContent = chipLabel;

    const selected = normalizeStatus(activeStatusFilter);
    const cohortMap = {
      'raised bp awaiting confirmation': 'raised',
      'raised bp — awaiting confirmation': 'raised',
      'raised bs awaiting confirmation': 'raisedBs',
      'raised bs — awaiting confirmation': 'raisedBs',
      'controlled': 'controlled',
      'uncontrolled': 'uncontrolled'
    };
    const targetCohort = cohortMap[selected] || activeCohortKey;

    if (targetCohort !== activeCohortKey) {
      document.querySelectorAll('.status-tab').forEach(function (tab) {
        tab.classList.toggle('active', tab.getAttribute('data-cohort') === targetCohort);
      });
      activeCohortKey = targetCohort;
    }

    renderCohort(activeCohortKey);
  }

  function setDiseaseFilter(value) {
    activeDiseaseFilter = value || 'all';
    renderCohort(activeCohortKey);
  }

  window.setWorklistDiseaseFilter = setDiseaseFilter;
  window.setWorklistStatusFilter = setStatusFilter;
  window.renderWorklistCohort = renderCohort;

  // Status-tab click → render the matching cohort
  document.querySelectorAll('.status-tab').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('.status-tab').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      activeStatusFilter = 'All';
      const chip = document.getElementById('statusChipValue');
      if (chip) chip.textContent = 'All';
      document.querySelectorAll('#statusDropdown .dropdown-item').forEach(i =>
        i.classList.toggle('selected', i.getAttribute('data-val') === 'All')
      );
      renderCohort(el.getAttribute('data-cohort'));
    });
  });

  // Search inside worklist. Filters the loaded day instantly and (debounced)
  // searches the whole patient register so any date can be found.
  const worklistSearchInput = document.querySelector('#page-worklist .toolbar .search input');
  if (worklistSearchInput) {
    worklistSearchInput.addEventListener('input', function () {
      activeWorklistSearch = this.value.trim();
      renderCohort(activeCohortKey);
    });
  }

  // Date picker: load the queue for any day. Search is never limited by it.
  const worklistDateInput = document.getElementById('worklistDate');
  const worklistDateTodayBtn = document.getElementById('worklistDateToday');
  function setWorklistDate(dateStr) {
    const next = dateStr || worklistToday();
    if (next === activeWorklistDate) return;
    activeWorklistDate = next;
    knownResultIds = null;         // different day: re-seed rather than announce
    hideLabResultToast();
    updateWorklistCurrentDate();   // also repaints the toolbar day-selector
    initWorklistData();
  }
  window.setWorklistDate = setWorklistDate;
  // Read access for other modules (the care modal shows which day it is
  // recording against, now that the queue is no longer always "today").
  window.getWorklistDate = function () { return activeWorklistDate || worklistToday(); };
  window.getWorklistToday = function () { return worklistToday(); };
  if (worklistDateInput) {
    worklistDateInput.value = activeWorklistDate;
    worklistDateInput.addEventListener('change', function () {
      setWorklistDate(this.value);
    });
  }
  if (worklistDateTodayBtn) {
    worklistDateTodayBtn.addEventListener('click', function () {
      setWorklistDate(worklistToday());
    });
  }
  updateWorklistDateChrome();

  function openNcdEnrollModal(patient) {
    if (!patient || (!patient.id && !patient.code)) return;
    window.currentCarePatient = Object.assign({}, window.currentCarePatient || {}, patient);
    var ncdModal = document.getElementById('ncdEnrollModal');
    if (!ncdModal) return;
    var dtp = document.getElementById('enroll-date');
    var typeSel = document.getElementById('enroll-type');
    if (dtp && !dtp.value) dtp.value = worklistToday();
    if (typeSel) Array.from(typeSel.options).forEach(function (opt) { opt.selected = false; });
    ncdModal.style.display = 'flex';
  }
  window.openNcdEnrollModal = openNcdEnrollModal;

  function parseConditions(text) {
    return String(text || '')
      .split(/\s*(?:,|\+|;|\/)\s*/)
      .map(function (s) { return String(s || '').trim(); })
      .filter(Boolean);
  }

  function optionForCondition(label) {
    var l = String(label || '').toLowerCase();
    if (l.includes('hypert')) return 'Hypertension';
    if (l.includes('diabet')) return 'Type 2 Diabetes';
    if (l.includes('asthma')) return 'Asthma';
    if (l.includes('heart failure')) return 'Heart Failure';
    if (l.includes('kidney') || l.includes('ckd')) return 'Chronic Kidney Disease';
    if (l.includes('stroke')) return 'Stroke (follow-up)';
    return null;
  }

  function buildConditionModal(patient, current) {
    var id = 'conditionConfirmModal';
    var existing = document.getElementById(id);
    if (existing) existing.remove();
    var overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.id = id;
    overlay.style.display = 'flex';
    overlay.innerHTML = '' +
      '<div class="modal" style="max-width:480px">' +
      '  <form id="conditionConfirmForm" autocomplete="off">' +
      '    <div class="modal-header"><div><div style="font-weight:600;font-size:16px;color:#0f172a">Confirm NCD Condition</div><div style="font-size:13px;color:#64748b">Patient: ' + escapeHtml(patient.full_name || patient.code || patient.id || '') + '</div></div>' +
      '      <button type="button" class="btn close" id="conditionConfirmClose" style="border:none;background:transparent;font-size:20px;cursor:pointer">&times;</button></div>' +
      '    <div class="modal-body" style="padding:20px">' +
      '      <div class="field"><label style="font-size:13px;color:#334155;">Current condition in worklist</label><div style="margin-top:6px;padding:10px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">' + escapeHtml(current || 'Not specified') + '</div></div>' +
      '      <div class="field" style="margin-top:12px"><label for="conditionConfirmSelect">If not correct, select true condition(s)</label>' +
      '      <select id="conditionConfirmSelect" multiple size="6" style="height:auto;padding:8px;width:100%;">' +
      '        <option value="Asthma">Asthma</option>' +
      '        <option value="Chronic Kidney Disease">Chronic Kidney Disease</option>' +
      '        <option value="Heart Failure">Heart Failure</option>' +
      '        <option value="Hypertension">Hypertension</option>' +
      '        <option value="Stroke (follow-up)">Stroke (follow-up)</option>' +
      '        <option value="Type 2 Diabetes">Type 2 Diabetes</option>' +
      '      </select><small style="color:#64748b;font-size:11px;">Hold Ctrl/Cmd to select more than one.</small></div>' +
      '    </div>' +
      '    <div class="modal-footer" style="display:flex;gap:8px"><button type="button" class="btn" id="conditionKeepBtn">Keep as is</button><button type="submit" class="btn primary" style="flex:1">Save Condition</button></div>' +
      '  </form>' +
      '</div>';
    document.body.appendChild(overlay);

    var known = parseConditions(current).map(optionForCondition).filter(Boolean);
    var sel = overlay.querySelector('#conditionConfirmSelect');
    if (sel) {
      Array.from(sel.options).forEach(function (opt) {
        opt.selected = known.indexOf(opt.value) >= 0;
      });
    }

    function closeModal() { overlay.remove(); }
    overlay.querySelector('#conditionConfirmClose').addEventListener('click', closeModal);
    overlay.querySelector('#conditionKeepBtn').addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });

    overlay.querySelector('#conditionConfirmForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      var values = Array.from((overlay.querySelector('#conditionConfirmSelect') || { selectedOptions: [] }).selectedOptions)
        .map(function (o) { return o.value; }).filter(Boolean);
      if (!values.length) {
        alert('Select at least one condition or use Keep as is.');
        return;
      }
      try {
        var res = await updateNcdConditions({
          patient_id: patient.id,
          enrollment_date: worklistToday(),
          disease_types: values
        });
        if (!res || res.ok === false || res.error) throw new Error((res && (res.error || res.message)) || 'Could not update condition');
        closeModal();
        if (typeof initWorklistData === 'function') await initWorklistData();
      } catch (err) {
        window.ncdSaveFailed ? ncdSaveFailed('update condition: ' + (err && err.message ? err.message : err)) : alert('Failed to update condition.');
      }
    });
  }

  function closeNcdEnrollModal() {
    var ncdModal = document.getElementById('ncdEnrollModal');
    if (ncdModal) ncdModal.style.display = 'none';
  }

  var ncdClose = document.getElementById('ncdEnrollClose');
  if (ncdClose) ncdClose.addEventListener('click', closeNcdEnrollModal);

  var ncdModalEl = document.getElementById('ncdEnrollModal');
  if (ncdModalEl) {
    ncdModalEl.addEventListener('click', function (e) {
      if (e.target === ncdModalEl) closeNcdEnrollModal();
    });
  }

  var careEnrollBtn = document.getElementById('btn-ncd-enroll');
  if (careEnrollBtn) {
    careEnrollBtn.addEventListener('click', function () {
      if (!window.currentCarePatient || (!window.currentCarePatient.id && !window.currentCarePatient.code)) return;
      openNcdEnrollModal(window.currentCarePatient);
    });
  }

  var ncdForm = document.getElementById('ncdEnrollForm');
  if (ncdForm) {
    ncdForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (!window.currentCarePatient || !window.currentCarePatient.id) {
        alert('No patient selected.');
        return;
      }
      var dateEl = document.getElementById('enroll-date');
      var typeEl = document.getElementById('enroll-type');
      var diseaseTypes = typeEl ? Array.from(typeEl.selectedOptions).map(function (opt) { return opt.value; }).filter(Boolean) : [];
      var payload = {
        patient_id: window.currentCarePatient.id,
        enrollment_date: dateEl ? dateEl.value : '',
        disease_types: diseaseTypes,
      };
      if (!payload.enrollment_date || diseaseTypes.length === 0) {
        alert('Enrollment date and at least one disease condition are required.');
        return;
      }
      var submitBtn = ncdForm.querySelector('button[type="submit"]');
      var original = submitBtn ? submitBtn.textContent : '';
      if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Enrolling...'; }
      try {
        var res = await fetch('api/ncd-enrollment.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        }).then(function (r) { return r.json(); });
        if (!res || res.ok === false || res.error) {
          throw new Error((res && (res.error || res.message)) || 'Enrollment failed');
        }
        closeNcdEnrollModal();
        if (window.currentCarePatient) window.currentCarePatient.is_medisoft_enrolled = 1;
        if (typeof initWorklistData === 'function') { await initWorklistData(); }
        else if (typeof fetchCohorts === 'function') {
          LIVE_COHORTS = await fetchCohorts(activeWorklistDate || worklistToday());
          renderCohort(activeCohortKey === 'new' ? 'today' : activeCohortKey);
          alignCountsWithTable(null);
        }
        if (typeof window.loadCareOverview === 'function' && window.currentCarePatient) {
          window.loadCareOverview(window.currentCarePatient);
        }
      } catch (err) {
        window.ncdSaveFailed ? ncdSaveFailed('enroll patient: ' + (err && err.message ? err.message : err)) : alert('Failed to enroll patient.');
      } finally {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = original || 'Enroll Patient'; }
      }
    });
  }

  // Bind row-level click handlers (re-runs after every render)
  function wireRowHandlers() {
    document.querySelectorAll('#worklistBody tr').forEach(tr => {
      if (tr.querySelector('td[colspan]')) return;
      tr.addEventListener('click', e => {
        const isBtn = e.target.closest('button');
        const condPill = e.target.closest('.condition-pill');
        if (isBtn && !isBtn.classList.contains('checkin-btn')) return;
        if (e.target.closest('input')) return;

        if (condPill) {
          var pt = {
            id: tr.dataset.patientId,
            code: tr.dataset.patientCode,
            full_name: tr.querySelector('.name') ? tr.querySelector('.name').textContent.trim() : ''
          };
          buildConditionModal(pt, tr.dataset.patientCondition || condPill.textContent || '');
          return;
        }
        
        if (activeCohortKey === 'new') {
            openNcdEnrollModal({
              id: tr.dataset.patientId,
              code: tr.dataset.patientCode,
              medisoft_patient_id: tr.dataset.medisoftPatientId,
              full_name: tr.querySelector('.name') ? tr.querySelector('.name').textContent.trim() : ''
            });
           return;
        }

        if (isBtn && isBtn.classList.contains('checkin-btn')) return; // Ignore Check In clicks if not 'new'

        if (typeof window.openCareModal === 'function') window.openCareModal(tr, paneForVisitType(tr.dataset.visitType));
      });
    });
  }

  // Populate KPI cards, cohort pills, and dropdown counts from live data.
  async function initWorklistSummary(today) {
    const s = await fetchWorklistSummary(today);
    if (!s) { alignCountsWithTable(null); return; }
    const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    const c = s.cards || {}, st = s.status || {}, dz = s.diseases || {};
    setText('stat-total', c.total); setText('stat-arrived', c.arrived);
    setText('stat-results', c.results); setText('stat-completed', c.completed);
    // Two numbers on one card: patients with results back (lab_results table)
    // out of patients with a lab order placed on this date (lab_orders table).
    const ordered = Number(c.ordered || 0);
    setText('stat-results-sub', 'of ' + ordered + ' with lab orders');
    setText('pc-today', st.today); setText('pc-new', st.new);
    setText('pc-raised', st.raised); setText('pc-raised-bs', st.raisedBs);
    setText('pc-controlled', st.controlled); setText('pc-uncontrolled', st.uncontrolled);
    // Dropdown count chips keyed by data-count-key.
    document.querySelectorAll('[data-count-key]').forEach(el => {
      const k = el.getAttribute('data-count-key');
      if (st[k] !== undefined) el.textContent = st[k];
    });
    // Disease tabs (top): match by data-disease or label text.
    const diseaseByKey = { all: st.today, htn: dz.htn, dm: dz.dm, asthma: dz.asthma, hf: dz.hf, ckd: dz.ckd };
    document.querySelectorAll('[data-disease]').forEach(el => {
      const k = el.getAttribute('data-disease');
      const badge = el.querySelector('.pill-count, .badge, span:last-child');
      if (badge && diseaseByKey[k] !== undefined) badge.textContent = diseaseByKey[k];
    });

    // Right-rail "Auto-flagged patients" (same source as the Follow-up issue tab).
    const fl = s.flags || {};
    setText('wl-flag-ltfu', (fl.ltfu || 0) + ' lost to follow-up');
    setText('wl-flag-missed', (fl.missed || 0) + ' missed appointments');
    setText('wl-flag-uncontrolled', (fl.uncontrolled || 0) + ' uncontrolled cases');

    // Right-rail "Today's clinic flow" progress bars.
    const flow = s.flow || {};
    const setFlow = (txtId, fillId, num, den) => {
      const n = Number(num || 0), d = Number(den || 0);
      const t = document.getElementById(txtId);
      if (t) t.textContent = n + ' / ' + d;
      const f = document.getElementById(fillId);
      if (f) f.style.width = (d > 0 ? Math.round((n / d) * 100) : 0) + '%';
    };
    setFlow('wl-flow-triaged', 'wl-flow-triaged-fill', flow.triaged, flow.triagedOf);
    setFlow('wl-flow-results', 'wl-flow-results-fill', flow.results, flow.resultsOf);
    setFlow('wl-flow-completed', 'wl-flow-completed-fill', flow.completed, flow.completedOf);

    alignCountsWithTable(s);
  }

  /* ---- One source for every number on the Worklist (2026-09-24) -------------
     The cards, cohort pills, status dropdown and disease tabs used to come from
     api/worklist-summary.php, while the table comes from api/worklist.php. The
     two endpoints build the day's queue differently (the table also lists new
     clients from the last 30 days still waiting for enrolment, and the summary
     is cached for 60 s), so "Total coming today 21" could sit above
     "Showing 1-5 of 22 patients".
     Rule now: each number is exactly the rows you get when you click it. They
     are counted here from the rows the table renders, with the same match
     functions the table uses to filter. Only what the rows cannot tell (lab
     orders / results, vitals-triaged, follow-up flags) still comes from the
     server. */
  function alignCountsWithTable(s) {
    const store = cohortStore() || {};
    const today = (store.today && Array.isArray(store.today.rows)) ? store.today.rows : null;
    if (!today) return;
    const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    const page = document.getElementById('page-worklist') || document;
    const total = today.length;
    const byStatus = (val) => today.filter(function (r) { return rowMatchesStatus(r, val); }).length;
    const arrived = today.filter(function (r) { return r[15] === true; }).length;
    const completed = byStatus('Completed');
    const cohortN = (k) => (store[k] && Array.isArray(store[k].rows)) ? store[k].rows.length : 0;

    // KPI cards
    setText('stat-total', total);
    setText('stat-arrived', arrived);
    setText('stat-completed', completed);

    // Cohort pills = rows shown when the pill is clicked
    setText('pc-today', total);
    setText('pc-new', cohortN('new'));
    setText('pc-raised', cohortN('raised'));
    setText('pc-raised-bs', cohortN('raisedBs'));
    setText('pc-controlled', cohortN('controlled'));
    setText('pc-uncontrolled', cohortN('uncontrolled'));

    // Status dropdown = rows shown when that status is picked
    page.querySelectorAll('[data-count-key]').forEach(function (el) {
      const item = el.closest('[data-val]');
      const val = item ? item.getAttribute('data-val') : null;
      if (!val) return;
      el.textContent = (val === 'All') ? total : byStatus(val);
    });

    // Disease tabs = rows shown when that tab is picked
    page.querySelectorAll('.disease-tab[data-disease], [data-disease]').forEach(function (el) {
      const k = el.getAttribute('data-disease');
      const badge = el.querySelector('.count, .pill-count, .badge');
      if (!badge) return;
      badge.textContent = (k === 'all') ? total : today.filter(function (r) { return rowMatchesDisease(r, k); }).length;
    });

    // Clinic flow: same denominators as the cards
    const flow = (s && s.flow) || {};
    const setFlow = (txtId, fillId, num, den) => {
      const n = Number(num || 0), d = Number(den || 0);
      const t = document.getElementById(txtId);
      if (t) t.textContent = n + ' / ' + d;
      const f = document.getElementById(fillId);
      if (f) f.style.width = (d > 0 ? Math.min(100, Math.round((n / d) * 100)) : 0) + '%';
    };
    if (s) {
      const triaged = Number(flow.triaged || 0);
      setFlow('wl-flow-triaged', 'wl-flow-triaged-fill', triaged, Math.max(arrived, triaged));
    }
    setFlow('wl-flow-completed', 'wl-flow-completed-fill', completed, total);

    // Auto-flagged: the SAME numbers as the Follow-up page tabs (followup.php,
    // same limit so the same cached queue is read).
    // At most once a minute: the worklist refreshes every 15 s and the queue
    // behind these two numbers only changes overnight.
    if (typeof fetchFollowUpQueue === 'function' && Date.now() - wlFlagsAt > 60000) {
      wlFlagsAt = Date.now();
      fetchFollowUpQueue('all', 600).then(function (fu) {
        const iss = fu && fu.counts && fu.counts.issues;
        if (!iss) return;
        wlFlags = iss;
        setText('wl-flag-ltfu', (iss.ltfu || 0) + ' lost to follow-up');
        setText('wl-flag-missed', (iss.missed || 0) + ' missed appointments');
      }).catch(function () { /* keep the summary's numbers */ });
    } else if (wlFlags) {
      setText('wl-flag-ltfu', (wlFlags.ltfu || 0) + ' lost to follow-up');
      setText('wl-flag-missed', (wlFlags.missed || 0) + ' missed appointments');
    }
  }
  var wlFlagsAt = 0, wlFlags = null;

  /* ---- New lab result notice ------------------------------------------------
     The worklist re-reads itself every 15s. Each pass compares who has results
     back against the previous pass, so a result arriving while the queue is open
     announces itself instead of waiting to be noticed.

     Seeded, not announced, on the first look: everything is "new" the first time
     we check, and a toast listing the whole queue on page open is noise. Only
     the day in progress is watched — moving the date picker elsewhere is a
     different question, not an arrival. */
  var LAB_TOAST_MS = 60000;          // visible for one minute
  var knownResultIds = null;         // null = not seeded yet
  var labToastTimer = null;

  function resultReadyPatients() {
    var data = (cohortStore() || {}).today;
    var found = new Map();
    if (data && Array.isArray(data.rows)) {
      data.rows.forEach(function (r) {
        if (normalizeStatus(r[7]).indexOf('results ready') >= 0) {
          found.set(String(r[10] || r[11] || r[1] || ''), String(r[1] || 'Patient'));
        }
      });
    }
    return found;
  }

  function checkNewLabResults() {
    if (activeWorklistDate !== worklistToday()) { knownResultIds = null; return; }
    var now = resultReadyPatients();
    if (knownResultIds === null) { knownResultIds = new Set(now.keys()); return; }
    var fresh = [];
    now.forEach(function (name, id) { if (!knownResultIds.has(id)) fresh.push(name); });
    knownResultIds = new Set(now.keys());
    if (fresh.length) { showLabResultToast(fresh); }
  }

  function showLabResultToast(names) {
    var el = document.getElementById('labResultToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'labResultToast';
      el.className = 'lab-toast';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      document.body.appendChild(el);
    }
    var headline = names.length === 1 ? 'Lab results ready' : names.length + ' lab results ready';
    var who = names.length <= 2
      ? names.join(' and ')
      : names.slice(0, 2).join(', ') + ' and ' + (names.length - 2) + ' more';

    el.innerHTML =
      '<span class="lab-toast-dot" aria-hidden="true"></span>' +
      '<div class="lab-toast-body"><b>' + escapeHtml(headline) + '</b>' +
      '<span>' + escapeHtml(who) + '</span></div>' +
      '<button type="button" class="lab-toast-close" aria-label="Dismiss">&times;</button>' +
      '<span class="lab-toast-bar"></span>';
    el.querySelector('.lab-toast-close').addEventListener('click', hideLabResultToast);

    el.classList.remove('show');
    void el.offsetWidth;               // restart the animation cleanly
    el.classList.add('show');
    clearTimeout(labToastTimer);
    labToastTimer = setTimeout(hideLabResultToast, LAB_TOAST_MS);
  }

  function hideLabResultToast() {
    clearTimeout(labToastTimer);
    var el = document.getElementById('labResultToast');
    if (el) { el.classList.remove('show'); }
  }

  // Local calendar date (YYYY-MM-DD) for "today". IMPORTANT: do NOT use
  // toISOString() here — that returns the UTC date, which is a day behind the
  // clinic's local date (Africa/Kigali, UTC+2) after ~22:00 local, so the
  // worklist would ask the server for the wrong day and show nothing. The PHP
  // backend uses the local timezone, so we must match it with the local date.
  function worklistToday() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
  }

  // When the backend is on, fetch today's worklist and render real data on load.
  let worklistLoading = false;
  async function initWorklistData() {
    if (typeof backendEnabled !== 'function' || !backendEnabled()) return;
    if (worklistLoading) return;            // guard against overlapping refreshes
    worklistLoading = true;
    const body = document.getElementById('worklistBody');
    if (body && !document.querySelector('#worklistBody tr[data-patient-id]')) {
      body.innerHTML = `<tr><td colspan="9" style="padding:22px; text-align:center; color:var(--muted);">Loading worklist…</td></tr>`;
    }
    try {
      const day = activeWorklistDate || worklistToday();
      LIVE_COHORTS = await fetchCohorts(day);
      renderCohortPage(activeCohortKey || 'today');
      checkNewLabResults();
      await initWorklistSummary(day);
    } catch (err) {
      if (body) {
        body.innerHTML = `<tr><td colspan="9" style="padding:22px; text-align:center; color:#dc2626;">Could not load the worklist. ${String(err && err.message || err)}</td></tr>`;
      }
    } finally {
      worklistLoading = false;
    }
  }
  window.initWorklistData = initWorklistData;

  // Background auto-refresh: only re-renders data that's already been synced.
  // Sync itself is triggered by user navigation (see navigation.js runPageInit).
  async function worklistAutoRefreshTick() {
    if (typeof backendEnabled !== 'function' || !backendEnabled()) return;
    if (document.hidden) return;
    const wl = document.getElementById('page-worklist');
    if (!wl || wl.classList.contains('hidden')) return;
    try { await initWorklistData(); } catch (e) { /* ignore */ }
  }
  setInterval(worklistAutoRefreshTick, 15000);

  // Kick off once the DOM is ready (no-op in demo mode).
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWorklistData);
  } else {
    initWorklistData();
  }
