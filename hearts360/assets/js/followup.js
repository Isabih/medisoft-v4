/* ───────────────────────────────────────────────────────────────────────────

   API INTEGRATION  (live — wired to api/followup.php via assets/js/api.js)
     1.  Loading the queue:        rows = await fetchFollowUpList('all')
     2.  Per-patient action save:  await updateFollowUpEvent({ id, outreach_status, feedback })
     3.  Common SMS to a cohort:   await sendFollowUpSms({ patient_ids, issue, template })
   Rows are rendered from v_followup_queue (enriched: condition, last BP/BS,
   age/sex, last-visit gap, CHW, residence). If the backend is disabled or
   unreachable the page falls back to the static demo rows already in the HTML.
   ─────────────────────────────────────────────────────────────────────────── */

// Local calendar day, not UTC: toISOString() shifts UTC+2 back a day between
// midnight and 02:00, which set "no past dates" to yesterday and defaulted the
// follow-up appointment one day early.
function fuLocalDateIso(offsetDays) {
  var d = new Date();
  if (offsetDays) { d.setDate(d.getDate() + offsetDays); }
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

/* =============================================================================
   followup.js — Follow-up page
   -----------------------------------------------------------------------------
   Handles:
     • Loading + rendering the outreach queue from the backend
     • SMS template selection per follow-up cohort (Kinyarwanda templates)
     • Issue label mapping (UI text per cohort)
     • initFollowUpPage()          — render hook (called by nav)
     • applyFollowUpFilters()      — issue/status/search filtering of rows
     • updateFollowUpSelectionSummary() — keeps the selected-count badge live
   ----------------------------------------------------------------------------- */

  // ===== Live data loading + rendering =====================================

  // Display helpers ---------------------------------------------------------
  function fuEscape(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function fuSexLetter(sex) {
    const s = String(sex || '').toLowerCase();
    return s.startsWith('f') ? 'F' : s.startsWith('m') ? 'M' : '?';
  }
  function fuClientCode(value) {
    const raw = String(value || '').trim();
    if (!raw) return '';
    const m = raw.match(/(\d{3,})$/);
    if (m) return m[1];
    return raw.replace(/^[^A-Za-z0-9]+/, '').replace(/^MS-/i, '');
  }
  const fuConditionMap = {
    HTN: 'HTN', DM: 'T2DM', T2DM: 'T2DM', ASTHMA: 'Asthma/COPD', COPD: 'Asthma/COPD',
    CKD: 'CKD', HF: 'Heart failure', STROKE: 'Stroke',
    // Full names as Medisoft spells them, mapped onto the same short chips so
    // one condition never appears under two different labels in the table.
    HYPERTENSION: 'HTN', DIABETES: 'T2DM', 'DIABETES MELLITUS': 'T2DM',
    'ASTHMA/COPD': 'Asthma/COPD', 'HEART FAILURE': 'Heart failure',
    'CHRONIC KIDNEY DISEASE': 'CKD'
  };
  // Local problem lists arrive as codes joined with '+' (HTN+DM); the Medisoft
  // fallback arrives as full names joined with ',' (Hypertension, Diabetes).
  // Accept either separator, map both onto one vocabulary, then de-duplicate on
  // the RESULT so "HTN, Hypertension" renders as a single chip.
  function fuConditionLabel(raw) {
    if (!raw) return '—';
    const seen = new Set();
    return String(raw).split(/[+,]/).map(code => {
      const key = code.trim().toUpperCase();
      if (!key) return '';
      const label = fuConditionMap[key] || key[0] + key.slice(1).toLowerCase();
      if (seen.has(label)) return '';
      seen.add(label);
      return label;
    }).filter(Boolean).join(' + ') || '—';
  }
  const fuIssueMeta = {
    missed: { label: 'Missed appointment', badge: 'b-missed' },
    ltfu: { label: 'Lost to follow-up (12 mo)', badge: 'b-ltfu' },
    no_reading: { label: 'No reading 3+ months', badge: 'b-ltfu' },
    dropout: { label: 'Lost to follow-up (12 mo)', badge: 'b-ltfu' },
    transfer: { label: 'Transfer', badge: 'b-missed' },
    other: { label: 'Follow-up', badge: 'b-missed' }
  };
  function fuBpCell(r) {
    const sys = Number(r.systolic_bp) || 0, dia = Number(r.diastolic_bp) || 0;
    if (!sys || !dia) return '<div class="followup-vital vital-muted"><b>—</b><span>No reading</span></div>';
    const danger = sys >= 140 || dia >= 90;
    const note = (r.issue_type === 'ltfu' || r.issue_type === 'dropout' || r.issue_type === 'no_reading') ? 'Old reading'
      : 'Last visit';
    return `<div class="followup-vital ${danger ? 'vital-danger' : ''}"><b>${sys}/${dia} mmHg</b><span>${note}</span></div>`;
  }
  function fuBsCell(r) {
    const rbs = Number(r.rbs_mg_dl) || 0, fbs = Number(r.fbs_mg_dl) || 0;
    if (rbs) return `<div class="followup-vital ${rbs >= 200 ? 'vital-danger' : ''}"><b>${rbs} mg/dL</b><span>${rbs >= 200 ? 'High' : 'Last RBS'}</span></div>`;
    if (fbs) return `<div class="followup-vital ${fbs >= 126 ? 'vital-danger' : ''}"><b>${fbs} mg/dL</b><span>${fbs >= 126 ? 'High' : 'Last FBS'}</span></div>`;
    return '<div class="followup-vital vital-muted"><b>—</b><span>No reading</span></div>';
  }
  function fuIssueDetail(r) {
    if (r.issue_type === 'ltfu' || r.issue_type === 'dropout' || r.issue_type === 'no_reading') {
      const d = Number(r.days_since_visit);
      const base = r.issue_type === 'no_reading' ? 'No BP / glucose reading in 3 months' : 'No contact in 12 months';
      return d ? (r.issue_type === 'no_reading' ? `No reading in 3+ months · last contact ${d} days ago` : `No contact in ${d} days`) : base;
    }
    if (r.issue_type === 'missed') return 'Missed appointment';
    return fuIssueMeta[r.issue_type] ? fuIssueMeta[r.issue_type].label : 'Follow-up';
  }
  function fuSummary(r, condition) {
    const age = (r.age != null && r.age !== '') ? r.age : '?';
    const code = fuClientCode(r.patient_code) || '—';
    return `${fuSexLetter(r.sex)}·${age} · ${code} · ${condition} · ${fuIssueDetail(r)}`;
  }
  function fuChwDisplay(r) {
    if (!r.chw_name) return 'Unassigned';
    return r.chw_phone ? `${r.chw_name} ${r.chw_phone}` : r.chw_name;
  }
  function fuLocationDisplay(r) {
    return [r.village, r.address_line].filter(Boolean).join(' · ') || '—';
  }

  function followUpRowHtml(r) {
    const issue = r.issue_type || 'other';
    const meta = fuIssueMeta[issue] || fuIssueMeta.other;
    const condition = fuConditionLabel(r.condition_label);
    const summary = fuSummary(r, condition);
    const outreach = r.outreach_status || 'needs-human-action';
    const badgeCls = followUpStatusBadgeClasses[outreach] || 'info';
    const badgeLbl = followUpActionLabels[outreach] || outreach;
    const phoneDisplay = r.phone || '—';
    const data = {
      'data-id': r.id || '',
      'data-patient-id': r.patient_id || '',
      'data-patient-code': fuClientCode(r.patient_code) || '',
      'data-name': r.full_name || '',
      'data-condition': condition,
      'data-issue': issue,
      'data-outreach': outreach,
      'data-phone': r.phone || '',
      'data-phone-display': phoneDisplay,
      'data-chw-display': fuChwDisplay(r),
      'data-chw-name': r.chw_name || '',
      'data-location-display': fuLocationDisplay(r),
      'data-feedback': r.feedback || '',
      'data-summary': summary,
      'data-last-sms-note': r.last_sms_note || '',
      'data-days': r.days_since_visit || ''
    };
    const attrs = Object.entries(data).map(([k, v]) => `${k}="${fuEscape(v)}"`).join(' ');
    return `<tr ${attrs}>` +
      '<td><input class="followup-check" style="accent-color: var(--primary);" type="checkbox"/></td>' +
      `<td><div class="followup-row-top">${fuEscape(r.full_name || '—')}</div>` +
      `<div class="followup-row-sub">${fuEscape(summary)}</div></td>` +
      `<td><span class="condition-chip">${fuEscape(condition)}</span></td>` +
      `<td><span class="badge ${meta.badge}">${meta.label}</span></td>` +
      `<td>${fuBpCell(r)}</td>` +
      `<td>${fuBsCell(r)}</td>` +
      `<td><span class="row-badge ${badgeCls} followup-status-badge">${fuEscape(badgeLbl)}</span></td>` +
      '<td><button class="btn btn-blue followup-open-action-modal" type="button">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('arrow-right', {size: 14}) : '') + ' Open action</button></td>' +
      '</tr>';
  }

  function renderFollowUpRows(rows) {
    const tbody = document.getElementById('followupRows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr data-empty="1"><td colspan="8" style="text-align:center;padding:26px;color:#64748b;"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('inbox', {size: 28}) : '') + '<div>No patients currently need follow-up. The queue refreshes from missed appointments, lost-to-follow-up and dropouts.</div></div></td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(followUpRowHtml).join('');
  }

  async function loadFollowUpData(issue) {
    const activeIssue = issue || document.querySelector('#followupTabs .followup-tab.active')?.dataset.issue || 'all';
    if (typeof fetchFollowUpQueue !== 'function') { applyFollowUpFilters(); return; }
    let payload = null;
    try {
      payload = await fetchFollowUpQueue(activeIssue, 600);
    } catch (err) {
      console.error('[followup] load failed', err);
      applyFollowUpFilters();
      return; // keep whatever rows are already in the table (static fallback)
    }
    // null => backend disabled/unreachable: leave the static demo rows intact.
    if (payload && Array.isArray(payload.data)) {
      window._followUpLoaded = true;
      window._fuServerCounts = payload.counts || null;
      window._fuTotal = payload.total;
      window._fuReturned = payload.returned;
      window._fuLimit = payload.limit;
      resetFollowUpPage();
      renderFollowUpRows(payload.data);
    }
    applyFollowUpFilters();
  }

  // Load the active CHW directory (Settings → Community health workers) into a
  // datalist so "Assign CHW" picks a real person, resolving to a chws.id.
  async function loadFollowUpChws() {
    if (typeof getBackend !== 'function') return;
    let list = null;
    try { list = await getBackend('followup.php?chws=1', null); } catch (e) { return; }
    if (!Array.isArray(list)) return;
    window._fuChws = list;
    const input = document.getElementById('actionChwName');
    if (!input) return;
    let dl = document.getElementById('followupChwList');
    if (!dl) { dl = document.createElement('datalist'); dl.id = 'followupChwList'; document.body.appendChild(dl); }
    dl.innerHTML = list.map(c =>
      '<option value="' + fuEscape(c.full_name) + '">' + fuEscape([c.phone, c.area].filter(Boolean).join(' · ')) + '</option>'
    ).join('');
    input.setAttribute('list', 'followupChwList');
    input.setAttribute('placeholder', list.length ? 'Start typing a CHW name…' : 'Add CHWs in Settings → Community');
  }

  function resolveFollowUpChwId(name) {
    const n = String(name || '').trim().toLowerCase();
    if (!n) return null;
    const hit = (window._fuChws || []).find(c => String(c.full_name || '').trim().toLowerCase() === n);
    return hit ? hit.id : null;
  }

  // ===== Follow-up page =====
  /* The clinic named in these messages is this facility's own (Medisoft address table, via api/me.php).
     They used to say "Kinyinya" whichever facility sent them. Getters, so the name is read when the message
     is built, after the page has learned it. */
  const fuClinic = () => {
    const n = window.HEARTS_FACILITY && window.HEARTS_FACILITY.name;
    return n ? 'ivuriro rya ' + n : 'ivuriro';
  };
  const followUpTemplates = {
    get all() { return 'Muraho. Turabibutsa ko mufite ikibazo gisaba gukurikiranwa ku ' + fuClinic() + '. Mudusure vuba cyangwa muduhamagare kugira ngo duhuze gahunda.'; },
    get ltfu() { return 'Muraho. Mwarengeje igihe cyagenwe cyo kwisuzumisha / gufata imiti ku ' + fuClinic() + '. Mudusure vuba cyangwa muduhamagare kugira ngo dusubiremo gahunda.'; },
    get missed() { return 'Muraho. Mwacikanywe na rendez-vous yanyu yo ku ' + fuClinic() + '. Nyamuneka twandikire cyangwa mudusure kugira ngo tuyisubizeho vuba.'; },
    no_reading: 'Muraho. Hashize igihe mudapimwa umuvuduko w\'amaraso / isukari ku ivuriro. Mudusure vuba kugira ngo mupimwe kandi dukomeze kubakurikirana.',
    get dropout() { return 'Muraho. Twabonye ko mumaze igihe kirekire mutaje ku ' + fuClinic() + '. Turabasaba kugaruka vuba kugira ngo dukomeze kubakurikirana no kubaha imiti. Mudusure cyangwa muduhamagare.'; }
  };

  function followUpIssueLabel(issue) {
    return {
      all: 'All follow-up issues',
      missed: 'Missed appointments',
      ltfu: 'Lost to follow-up (12 mo)',
      no_reading: 'No reading 3+ months',
      dropout: 'Lost to follow-up (12 mo)'
    }[issue] || 'All follow-up issues';
  }

  function initFollowUpPage() {
    if (window._followUpBound) {
      // Already wired; refresh the queue + CHW directory (which may have been
      // edited in Settings since this page was first opened).
      loadFollowUpChws();
      loadFollowUpData();
      return;
    }
    window._followUpBound = true;

    document.querySelectorAll('#followupTabs .followup-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('#followupTabs .followup-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        setFollowUpCommonIssue(tab.dataset.issue || 'all', { selectMatching: false });
        resetFollowUpPage();
        // Load that cohort from the server (each tab is capped + complete), then filter.
        if (window._followUpLoaded) loadFollowUpData(tab.dataset.issue || 'all');
        else applyFollowUpFilters();
      });
    });

    document.getElementById('followupSearch')?.addEventListener('input', () => { resetFollowUpPage(); applyFollowUpFilters(); });
    document.getElementById('followupStatusFilter')?.addEventListener('change', () => { resetFollowUpPage(); applyFollowUpFilters(); });

    // Row-level handlers are delegated because rows are re-rendered from the API.
    const rowsBody = document.getElementById('followupRows');
    if (rowsBody) {
      rowsBody.addEventListener('change', (event) => {
        if (event.target.classList && event.target.classList.contains('followup-check')) {
          updateFollowUpSelectionSummary();
        }
      });
      rowsBody.addEventListener('click', (event) => {
        const btn = event.target.closest && event.target.closest('.followup-open-action-modal');
        if (btn) openFollowUpPatientActionModal(btn.closest('tr'));
      });
    }

    const selectAll = document.getElementById('followupSelectAllVisible');
    if (selectAll) {
      selectAll.addEventListener('change', () => {
        document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
          if (row.style.display !== 'none') {
            const cb = row.querySelector('.followup-check');
            if (cb) cb.checked = selectAll.checked;
          }
        });
        updateFollowUpSelectionSummary();
      });
    }

    const selectVisible = () => {
      document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
        if (row.style.display !== 'none') {
          const cb = row.querySelector('.followup-check');
          if (cb) cb.checked = true;
        }
      });
      const master = document.getElementById('followupSelectAllVisible');
      if (master) master.checked = true;
      updateFollowUpSelectionSummary();
    };

    document.getElementById('followupSelectVisibleTop')?.addEventListener('click', selectVisible);
    document.getElementById('followupSelectVisibleSide')?.addEventListener('click', selectVisible);

    const commonModal = document.getElementById('followupCommonMessageModal');
    const openCommonModal = () => {
      if (!commonModal) return;
      const activeIssue = document.querySelector('#followupTabs .followup-tab.active')?.dataset.issue || 'all';
      setFollowUpCommonIssue(activeIssue, { selectMatching: true });
      commonModal.classList.add('open');
      commonModal.setAttribute('aria-hidden', 'false');
      updateFollowUpSelectionSummary();
    };
    const closeCommonModal = () => {
      if (!commonModal) return;
      commonModal.classList.remove('open');
      commonModal.setAttribute('aria-hidden', 'true');
    };
    document.getElementById('openFollowupCommonModal')?.addEventListener('click', openCommonModal);
    document.getElementById('closeFollowupCommonModal')?.addEventListener('click', closeCommonModal);
    commonModal?.addEventListener('click', (event) => {
      if (event.target === commonModal) closeCommonModal();
    });
    document.getElementById('followupIssueGroupSelect')?.addEventListener('change', (event) => {
      setFollowUpCommonIssue(event.target.value || 'all', { selectMatching: true });
    });

    document.querySelectorAll('input[name="followupActionChoice"]').forEach(choice => {
      choice.addEventListener('change', updateFollowUpSmartActionView);
    });
    document.getElementById('applyFollowupPatientAction')?.addEventListener('click', applyFollowUpPatientAction);
    document.getElementById('closeFollowupPatientActionModal')?.addEventListener('click', closeFollowUpPatientActionModal);
    document.getElementById('cancelFollowupPatientAction')?.addEventListener('click', closeFollowUpPatientActionModal);
    document.getElementById('followupPatientActionModal')?.addEventListener('click', (event) => {
      if (event.target === document.getElementById('followupPatientActionModal')) closeFollowUpPatientActionModal();
    });

    const sendCommon = async () => {
      const issue = document.getElementById('followupIssueGroupSelect')?.value || document.querySelector('#followupTabs .followup-tab.active')?.dataset.issue || 'all';
      let selectedRows = [...document.querySelectorAll('#followupRows tr:not([data-empty])')].filter(row => {
        const matchesIssue = issue === 'all' || row.dataset.issue === issue;
        return matchesIssue && row.querySelector('.followup-check')?.checked;
      });
      if (!selectedRows.length) {
        selectedRows = selectFollowUpIssueRows(issue);
      }
      if (!selectedRows.length) {
        alert('No patient found for this issue group.');
        return;
      }

      const template = document.getElementById('followupCommonMessage')?.value || followUpTemplates[issue] || followUpTemplates.all;
      const sendBtn = document.getElementById('followupSendCommonBtn');
      if (sendBtn) { sendBtn.disabled = true; sendBtn.textContent = '⏳ Sending…'; }

      // Group selected patients by their own issue so each event is logged
      // against the right cohort (the "all" tab can mix issues).
      const byIssue = {};
      selectedRows.forEach(row => {
        const rowIssue = row.dataset.issue || 'other';
        const ref = row.dataset.patientId || row.dataset.patientCode;
        if (!ref) return;
        (byIssue[rowIssue] = byIssue[rowIssue] || []).push(ref);
      });

      let ok = true;
      if (typeof sendFollowUpSms === 'function') {
        try {
          for (const [rowIssue, ids] of Object.entries(byIssue)) {
            const res = await sendFollowUpSms({ patient_ids: ids, issue: rowIssue, template });
            if (res && res.ok === false) ok = false;
          }
        } catch (err) {
          console.error('[followup] common SMS failed', err);
          ok = false;
        }
      }

      selectedRows.forEach(row => setFollowUpRowActionStatus(row, 'texted-manually'));
      applyFollowUpFilters();
      if (sendBtn) { sendBtn.disabled = false; sendBtn.textContent = '✉ Send common SMS'; }

      const commonModalEl = document.getElementById('followupCommonMessageModal');
      if (commonModalEl) {
        commonModalEl.classList.remove('open');
        commonModalEl.setAttribute('aria-hidden', 'true');
      }
      alert(ok
        ? `Common SMS sent to ${selectedRows.length} patient(s) in ${followUpIssueLabel(issue)}. Human-action status updated to Texted manually.`
        : `Saved status for ${selectedRows.length} patient(s), but some SMS records may not have been logged. Check the connection and retry if needed.`);
    };
    document.getElementById('followupSendCommonBtn')?.addEventListener('click', sendCommon);


    setFollowUpCommonIssue('all', { selectMatching: false });
    loadFollowUpChws();
    loadFollowUpData();
  }

  // Pagination for the queue table: 8 rows per page over the FILTERED set.
  // Counters, tab chips and bulk-SMS selection still work on the whole
  // filtered cohort (they read row data, not visibility of a single page).
  let fuPage = 1;
  const FU_PER_PAGE = 5;
  function resetFollowUpPage() { fuPage = 1; }

  function renderFollowUpPager(pages) {
    const pager = document.getElementById('followupPager');
    if (!pager) return;
    if (pages <= 1) { pager.innerHTML = ''; return; }
    const win = 5;
    let from = Math.max(1, fuPage - Math.floor(win / 2));
    let to = Math.min(pages, from + win - 1);
    from = Math.max(1, Math.min(from, to - win + 1));
    let html = '<button data-fu-page="prev"' + (fuPage === 1 ? ' disabled' : '') + '>‹</button>';
    for (let p = from; p <= to; p++) {
      html += '<button data-fu-page="' + p + '"' + (p === fuPage ? ' class="active"' : '') + '>' + p + '</button>';
    }
    html += '<button data-fu-page="next"' + (fuPage === pages ? ' disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    pager.querySelectorAll('button[data-fu-page]').forEach(btn => {
      btn.addEventListener('click', () => {
        const v = btn.getAttribute('data-fu-page');
        if (v === 'prev') fuPage -= 1;
        else if (v === 'next') fuPage += 1;
        else fuPage = parseInt(v, 10);
        applyFollowUpFilters();
      });
    });
  }

  function applyFollowUpFilters() {
    const activeIssue = document.querySelector('#followupTabs .followup-tab.active')?.dataset.issue || 'all';
    const search = (document.getElementById('followupSearch')?.value || '').toLowerCase().trim();
    const status = document.getElementById('followupStatusFilter')?.value || 'all';

    const matched = [];
    document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
      const issueOk = activeIssue === 'all' || row.dataset.issue === activeIssue;
      const statusOk = status === 'all' || row.dataset.outreach === status;
      const searchOk = !search || row.textContent.toLowerCase().includes(search);
      if (issueOk && statusOk && searchOk) matched.push(row);
      else row.style.display = 'none';
    });

    // Show only the current page of the filtered set (8 per page).
    const pages = Math.max(1, Math.ceil(matched.length / FU_PER_PAGE));
    if (fuPage > pages) fuPage = pages;
    if (fuPage < 1) fuPage = 1;
    const start = (fuPage - 1) * FU_PER_PAGE;
    let shown = 0;
    matched.forEach((row, i) => {
      const onPage = i >= start && i < start + FU_PER_PAGE;
      row.style.display = onPage ? '' : 'none';
      if (onPage) shown += 1;
    });
    renderFollowUpPager(pages);

    const visible = matched.length;
    const activeTotal = (window._fuServerCounts && window._fuServerCounts.issues && window._fuServerCounts.issues[activeIssue] != null)
      ? window._fuServerCounts.issues[activeIssue] : null;
    const returned = window._fuReturned;
    let visibleText = `${visible} visible`;
    if (activeTotal != null && returned != null && returned < activeTotal) {
      visibleText += ` · top ${returned} of ${activeTotal}`;
    }
    const visibleCount = document.getElementById('followupVisibleCount');
    if (visibleCount) visibleCount.textContent = visibleText;
    const summary = document.getElementById('followupSummary');
    if (summary) {
      summary.textContent = visible
        ? `Showing ${start + 1}–${start + shown} of ${visible} patient${visible === 1 ? '' : 's'} for ${followUpIssueLabel(activeIssue).toLowerCase()}`
        : `Showing 0 patients for ${followUpIssueLabel(activeIssue).toLowerCase()}`;
    }

    const master = document.getElementById('followupSelectAllVisible');
    if (master) master.checked = false;
    updateFollowUpCounters();
    updateFollowUpSelectionSummary();
  }

  function rowMatchesFollowUpFilter(row, issue, search, status) {
    const issueOk = issue === 'all' || row.dataset.issue === issue;
    const statusOk = status === 'all' || row.dataset.outreach === status;
    const searchOk = !search || row.textContent.toLowerCase().includes(search);
    return issueOk && statusOk && searchOk;
  }

  function updateFollowUpCounters() {
    const activeIssue = document.querySelector('#followupTabs .followup-tab.active')?.dataset.issue || 'all';
    const search = (document.getElementById('followupSearch')?.value || '').toLowerCase().trim();
    const statusFilter = document.getElementById('followupStatusFilter')?.value || 'all';
    const server = window._fuServerCounts;

    const statusKeys = ['auto-texted', 'needs-human-action', 'texted-manually', 'called', 'chw-assigned', 'rescheduled', 'completed'];

    // Tab chips show TRUE cohort totals from the server (the rendered list is
    // capped, so DOM counts would understate the real queue). Fall back to DOM
    // counting only in static-demo mode (no server payload).
    if (server && server.issues) {
      document.querySelectorAll('#followupTabs .followup-tab').forEach(tab => {
        const count = tab.querySelector('.count');
        const issue = tab.dataset.issue || 'all';
        if (count && server.issues[issue] !== undefined) count.textContent = String(server.issues[issue]);
      });
      // Stat cards: true per-status totals for the active cohort when nothing is
      // being searched/filtered; otherwise reflect the filtered visible subset.
      if (server.statuses && !search && statusFilter === 'all') {
        statusKeys.forEach(s => {
          const target = document.querySelector('[data-followup-stat="' + s + '"]');
          if (target) target.textContent = String(server.statuses[s] || 0);
        });
        return;
      }
      const statusCounts = {};
      statusKeys.forEach(s => statusCounts[s] = 0);
      document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
        if (rowMatchesFollowUpFilter(row, activeIssue, search, statusFilter)) {
          const outreach = row.dataset.outreach || 'needs-human-action';
          if (statusCounts[outreach] !== undefined) statusCounts[outreach] += 1;
        }
      });
      statusKeys.forEach(s => {
        const target = document.querySelector('[data-followup-stat="' + s + '"]');
        if (target) target.textContent = String(statusCounts[s]);
      });
      return;
    }

    // ---- Static-demo fallback: derive every count from the DOM rows. ----
    const issueCounts = { all: 0, missed: 0, ltfu: 0, no_reading: 0, dropout: 0 };
    const statusCounts = {};
    statusKeys.forEach(s => statusCounts[s] = 0);

    document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
      const rowIssue = row.dataset.issue || 'all';
      if (rowMatchesFollowUpFilter(row, 'all', search, statusFilter)) {
        issueCounts.all += 1;
        if (issueCounts[rowIssue] !== undefined) issueCounts[rowIssue] += 1;
      }
      if (rowMatchesFollowUpFilter(row, activeIssue, search, statusFilter)) {
        const outreach = row.dataset.outreach || 'needs-human-action';
        if (statusCounts[outreach] !== undefined) statusCounts[outreach] += 1;
      }
    });

    document.querySelectorAll('#followupTabs .followup-tab').forEach(tab => {
      const count = tab.querySelector('.count');
      const issue = tab.dataset.issue || 'all';
      if (count && issueCounts[issue] !== undefined) count.textContent = String(issueCounts[issue]);
    });

    Object.entries(statusCounts).forEach(([status, count]) => {
      const target = document.querySelector('[data-followup-stat="' + status + '"]');
      if (target) target.textContent = String(count);
    });
  }

  function selectFollowUpIssueRows(issue) {
    const selectedRows = [];
    document.querySelectorAll('#followupRows tr:not([data-empty])').forEach(row => {
      const matchesIssue = issue === 'all' || row.dataset.issue === issue;
      const cb = row.querySelector('.followup-check');
      if (cb) cb.checked = matchesIssue;
      if (matchesIssue) selectedRows.push(row);
    });
    updateFollowUpSelectionSummary();
    return selectedRows;
  }

  function setFollowUpCommonIssue(issue, options = {}) {
    const normalizedIssue = followUpTemplates[issue] ? issue : 'all';
    const issueSelect = document.getElementById('followupIssueGroupSelect');
    if (issueSelect) issueSelect.value = normalizedIssue;
    const messageBox = document.getElementById('followupCommonMessage');
    if (messageBox) messageBox.value = followUpTemplates[normalizedIssue] || followUpTemplates.all;
    if (options.selectMatching) {
      selectFollowUpIssueRows(normalizedIssue);
    } else {
      updateFollowUpSelectionSummary();
    }
  }


  const followUpActionLabels = {
    'needs-human-action': 'Needs human action',
    'texted-manually': 'Texted manually',
    called: 'Called',
    'chw-assigned': 'CHW assigned',
    rescheduled: 'Rescheduled',
    completed: 'Completed'
  };

  const followUpActionButtonLabels = {
    'texted-manually': 'Send SMS',
    called: 'Mark called',
    'chw-assigned': 'Assign CHW',
    rescheduled: 'Reschedule patient',
    completed: 'Mark follow-up completed'
  };

  const followUpStatusBadgeClasses = {
    'needs-human-action': 'warn',
    'texted-manually': 'info',
    called: 'good',
    'chw-assigned': 'warn',
    rescheduled: 'info',
    completed: 'good'
  };

  function plainCellText(row, selector) {
    return row?.querySelector(selector)?.textContent.replace(/\s+/g, ' ').trim() || '—';
  }

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value || '—';
  }

  function deriveFollowUpRisk(bpText, bsText, issueText, priorityReason = '') {
    const issue = (issueText || '').toLowerCase();
    const reason = (priorityReason || '').toLowerCase();
    const bpMatch = (bpText || '').match(/(\d{2,3})\s*\/\s*(\d{2,3})/);
    const bsMatch = (bsText || '').match(/(\d{2,3})/);
    const systolic = bpMatch ? Number(bpMatch[1]) : 0;
    const diastolic = bpMatch ? Number(bpMatch[2]) : 0;
    const bs = bsMatch ? Number(bsMatch[1]) : 0;

    // Clinical review = severe clinical risk OR long follow-up gap OR failed contact after auto-SMS.
    const severeBp = systolic >= 180 || diastolic >= 110;
    const veryHighBp = systolic >= 160 || diastolic >= 100;
    const veryHighBs = bs >= 250;
    const hasDangerContext = reason.includes('danger') || reason.includes('headache') || reason.includes('breathing') || reason.includes('failed contact') || reason.includes('>90');
    const dualUncontrolled = reason.includes('both bp and bs') || reason.includes('dual condition');

    if (severeBp || veryHighBs || dualUncontrolled || (veryHighBp && hasDangerContext)) {
      return { label: 'Clinical review', cls: 'risk-high' };
    }
    if (issue.includes('lost') || issue.includes('dropout') || issue.includes('missed') || veryHighBp || systolic >= 140 || diastolic >= 90 || bs >= 160) {
      return { label: 'Needs review', cls: 'risk-medium' };
    }
    return { label: 'Stable follow-up', cls: 'risk-low' };
  }

  function updateFollowUpSmartActionView() {
    const action = selectedFollowUpAction();
    document.querySelectorAll('[data-action-panel]').forEach(panel => {
      panel.classList.toggle('active', panel.dataset.actionPanel === action);
    });
    updateFollowUpActionButtonText();
  }

  function buildFollowUpFeedback(action) {
    const get = id => document.getElementById(id)?.value?.trim() || '';
    if (action === 'texted-manually') {
      return 'Manual SMS sent; waiting for patient response.';
    }
    if (action === 'called') {
      const result = get('actionCallResult');
      const next = get('actionCallNextStep');
      const note = get('actionCallFeedback');
      return [result && `Call result: ${result}`, next && `Next step: ${next}`, note].filter(Boolean).join(' | ');
    }
    if (action === 'chw-assigned') {
      const chw = get('actionChwName');
      const task = get('actionChwTask');
      const note = get('actionChwFeedback');
      return [chw && `CHW: ${chw}`, task && `Task: ${task}`, note].filter(Boolean).join(' | ');
    }
    if (action === 'rescheduled') {
      const appt = get('actionAppointmentDate');
      const reason = get('actionAppointmentReason');
      const note = get('actionRescheduleFeedback');
      return [appt && `New appointment: ${appt}`, reason && `Reason: ${reason}`, note].filter(Boolean).join(' | ');
    }
    if (action === 'completed') {
      const outcome = get('actionCompletionOutcome');
      const note = get('actionCompletedFeedback');
      return [outcome && `Outcome: ${outcome}`, note].filter(Boolean).join(' | ');
    }
    return '';
  }

  function openFollowUpPatientActionModal(row) {
    if (!row) return;
    window._activeFollowUpActionRow = row;
    const modal = document.getElementById('followupPatientActionModal');
    const patientName = row.dataset.name || plainCellText(row, '.followup-row-top');
    const issue = plainCellText(row, 'td:nth-child(4)');
    const bp = plainCellText(row, 'td:nth-child(5)');
    const bs = plainCellText(row, 'td:nth-child(6)');
    const condition = row.dataset.condition || plainCellText(row, 'td:nth-child(3)');

    setText('followupPatientActionTitle', patientName);
    setText('followupPatientActionSub', row.dataset.summary || 'Follow-up summary and next action');
    setText('actionCondition', condition);
    setText('actionIssue', issue);
    setText('actionBp', bp);
    setText('actionBs', bs);
    setText('actionPhone', row.dataset.phoneDisplay || row.dataset.phone || '—');
    setText('actionChw', row.dataset.chwDisplay || '—');
    setText('actionLocation', row.dataset.locationDisplay || '—');
    /* The markup shipped this line hard-coded to "Sent", so every patient was
       told an automatic SMS had already gone out - including the whole queue
       while the Auto-texted counter reads 0. Report the row's real status. */
    setText('actionAutoSms', row.dataset.outreach === 'auto-texted' ? 'Sent' : 'Not sent');
    setText('actionHeaderIssue', `Issue: ${issue}`);
    setText('actionHeaderStatus', `Status: ${followUpActionLabels[row.dataset.outreach] || 'Needs human action'}`);

    const priorityReason = row.dataset.priorityReason || '';
    const risk = deriveFollowUpRisk(bp, bs, issue, priorityReason);
    const priorityLine = document.getElementById('actionPriorityReasonLine');
    const priorityReasonEl = document.getElementById('actionPriorityReason');
    if (priorityLine && priorityReasonEl) {
      const showReason = Boolean(priorityReason);
      priorityLine.style.display = showReason ? '' : 'none';
      priorityReasonEl.textContent = priorityReason || '—';
    }
    const riskEl = document.getElementById('actionRisk');
    if (riskEl) {
      riskEl.textContent = risk.label;
      riskEl.className = `risk-chip ${risk.cls}`;
    }

    const sms = document.getElementById('actionSmsNote');
    if (sms) sms.value = row.dataset.lastSmsNote || followUpTemplates[row.dataset.issue] || followUpTemplates.all;
    ['actionSmsFeedback','actionCallFeedback','actionChwFeedback','actionRescheduleFeedback','actionCompletedFeedback'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = row.dataset.feedback || '';
    });
    const chwName = document.getElementById('actionChwName');
    if (chwName) chwName.value = row.dataset.chwName || '';
    const appt = document.getElementById('actionAppointmentDate');
    if (appt) {
      appt.min = fuLocalDateIso(); // no past dates (local calendar day, not UTC)
      if (row.dataset.appointmentDate) {
        appt.value = row.dataset.appointmentDate;
      } else {
        appt.value = fuLocalDateIso(14); // sensible default: +2 weeks
      }
    }

    const currentAction = row.dataset.outreach && row.dataset.outreach !== 'needs-human-action' ? row.dataset.outreach : 'texted-manually';
    const currentChoice = document.querySelector(`input[name="followupActionChoice"][value="${currentAction}"]`) || document.querySelector('input[name="followupActionChoice"][value="texted-manually"]');
    if (currentChoice) currentChoice.checked = true;
    updateFollowUpSmartActionView();

    modal?.classList.add('open');
    modal?.setAttribute('aria-hidden', 'false');
  }

  function closeFollowUpPatientActionModal() {
    const modal = document.getElementById('followupPatientActionModal');
    modal?.classList.remove('open');
    modal?.setAttribute('aria-hidden', 'true');
    window._activeFollowUpActionRow = null;
  }

  function selectedFollowUpAction() {
    return document.querySelector('input[name="followupActionChoice"]:checked')?.value || 'texted-manually';
  }

  function updateFollowUpActionButtonText() {
    const btn = document.getElementById('applyFollowupPatientAction');
    const action = selectedFollowUpAction();
    if (btn) btn.textContent = followUpActionButtonLabels[action] || 'Apply action';
  }

  function setFollowUpRowActionStatus(row, status) {
    if (!row) return;
    row.dataset.outreach = status;
    const statusSelect = row.querySelector('.followup-status-select');
    if (statusSelect) statusSelect.value = status;
    const badge = row.querySelector('.followup-status-badge');
    if (badge) {
      badge.className = `row-badge ${followUpStatusBadgeClasses[status] || 'info'} followup-status-badge`;
      badge.textContent = followUpActionLabels[status] || status;
    }
  }

  // Maps the Reschedule "reason" dropdown to a real appointments.visit_type enum.
  const followUpReschedVisitType = {
    'NCD follow-up visit': 'ncd_followup',
    'Repeat BP check': 'bp_confirmation',
    'Blood sugar review': 'bs_confirmation',
    'Medication refill': 'refill',
    'Clinician review': 'urgent'
  };

  async function applyFollowUpPatientAction() {
    const row = window._activeFollowUpActionRow;
    if (!row) return;
    const action = selectedFollowUpAction();
    const feedback = buildFollowUpFeedback(action);
    const appointmentDate = document.getElementById('actionAppointmentDate')?.value || '';
    const smsNote = document.getElementById('actionSmsNote')?.value || '';
    const applyBtn = document.getElementById('applyFollowupPatientAction');
    const resetBtn = () => { if (applyBtn) { applyBtn.disabled = false; updateFollowUpActionButtonText(); } };

    // ---- Reschedule creates a REAL appointment first; abort on a bad date. ----
    let newAppointmentId = null;
    if (action === 'rescheduled') {
      if (!appointmentDate) { alert('Please choose a new appointment date.'); return; }
      const today = new Date(); today.setHours(0, 0, 0, 0);
      if (new Date(appointmentDate + 'T00:00:00') < today) { alert('The new appointment date cannot be in the past.'); return; }
      if (typeof createAppointment === 'function') {
        if (applyBtn) { applyBtn.disabled = true; applyBtn.textContent = 'Scheduling…'; }
        const reasonText = document.getElementById('actionAppointmentReason')?.value || 'NCD follow-up visit';
        try {
          const res = await createAppointment({
            patient_id: row.dataset.patientId ? Number(row.dataset.patientId) : undefined,
            patient_code: row.dataset.patientCode || undefined,
            appointment_date: appointmentDate,
            visit_type: followUpReschedVisitType[reasonText] || 'ncd_followup',
            reason: reasonText
          });
          if (!res || res.ok === false) {
            window.ncdSaveFailed ? ncdSaveFailed('create appointment: ' + ((res && (res.error || (res.data && res.data.error))) || 'failed')) : alert('Could not create the appointment.');
            resetBtn();
            return; // keep the modal open so the nurse can correct the date
          }
          newAppointmentId = (res.data && res.data.id != null) ? res.data.id : null;
        } catch (err) {
          console.error('[followup] reschedule appointment failed', err);
          window.ncdSaveFailed ? ncdSaveFailed('create appointment: network') : alert('Could not reach the server to create the appointment.');
          resetBtn();
          return;
        }
      }
    }

    // ---- Optimistic UI update. ----
    row.dataset.feedback = feedback;
    if (appointmentDate) row.dataset.appointmentDate = appointmentDate;
    if (smsNote) row.dataset.lastSmsNote = smsNote;
    setFollowUpRowActionStatus(row, action);
    applyFollowUpFilters();

    // ---- Persist the follow-up event (PATCH), with per-action side effects. ----
    if (applyBtn) applyBtn.disabled = true;
    if (typeof updateFollowUpEvent === 'function') {
      const payload = { outreach_status: action, feedback };
      if (row.dataset.id) payload.id = Number(row.dataset.id);
      else { payload.patient_id = row.dataset.patientId || undefined; payload.patient_code = row.dataset.patientCode || undefined; payload.issue_type = row.dataset.issue; }
      if (action === 'texted-manually') { payload.last_sms_note = smsNote; payload.channel = 'sms'; payload.message = smsNote || feedback; }
      if (action === 'called') { payload.channel = 'call'; payload.message = feedback; }
      if (action === 'rescheduled') { if (newAppointmentId) payload.appointment_id = newAppointmentId; payload.due_date = appointmentDate; }
      if (action === 'chw-assigned') {
        const chwField = document.getElementById('actionChwName');
        const chwId = resolveFollowUpChwId(chwField?.value);
        if (chwId) payload.assigned_chw_id = chwId;
        row.dataset.chwName = chwField?.value || row.dataset.chwName || '';
      }
      try {
        const res = await updateFollowUpEvent(payload);
        if (res && res.ok === false) {
          window.ncdSaveFailed ? ncdSaveFailed('follow-up action: server refused') : alert('Could not save this action to the server.');
        } else if (res && res.data && res.data.id && !row.dataset.id) {
          row.dataset.id = res.data.id; // capture the id created server-side
        }
      } catch (err) {
        console.error('[followup] save action failed', err);
        window.ncdSaveFailed ? ncdSaveFailed('follow-up action: network') : alert('Could not reach the server to save this action.');
      }
    }
    resetBtn();
    closeFollowUpPatientActionModal();

    if (action === 'rescheduled' && newAppointmentId) {
      alert(`New appointment booked for ${row.dataset.name || 'the patient'} on ${appointmentDate}.`);
    }
  }

  function updateFollowUpSelectionSummary() {
    const issue = document.getElementById('followupIssueGroupSelect')?.value || 'all';
    const selectedForIssue = [...document.querySelectorAll('#followupRows tr:not([data-empty])')].filter(row => {
      const matchesIssue = issue === 'all' || row.dataset.issue === issue;
      return matchesIssue && row.querySelector('.followup-check')?.checked;
    }).length;
    const target = document.getElementById('followupSelectedCount');
    if (target) target.textContent = String(selectedForIssue);
  }

  // followup.js — live-wired to api/followup.php (reads v_followup_queue,
  // saves via updateFollowUpEvent / sendFollowUpSms). 2026-06-26.
