/* anc-dash.js — the reference ANC app's app.js (localhost/anc), ported to the HEARTS shell on 6 Oct 2026.
   Rendering is the reference's; the differences are marked "MEDISOFT":
     - data comes from anc-api.js (care/api/anc_dashboard.php); the follow-up log from care/api/anc_followup.php;
     - the Worklist page IS the reference one (Festus, 6 Oct: "the same worklist as localhost/anc"), served by
       care/worklist.php?service=2 → sections/worklist-anc.php with ANC_VIEW = 'worklist'; today's queue rows
       get an "Open care" link into the consultation (cpn.php), action rows an "Open record" link;
     - one page per job (window.ANC_VIEW = dash · appts · hmis), like the maternity dashboard;
     - the patient modal gets an "Open ANC record" button (cpn.php deep link) and the register rows skip
       delivered / discharged women (pregnancy.active flag from the API);
     - the reference's own sidebar/topbar are the Medisoft sidebar/navbar.
   Regenerate from the reference file + this patch list rather than editing by hand. */
/* =============================================================================
   ANC Worklists - app.js
   Rendering + interaction layer. All numbers are COMPUTED at load time by
   ANCLogic over ANCData - nothing on screen is hardcoded.
   ========================================================================== */

(() => {
  const L = ANCLogic;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const TODAY = L.todayISO();
  const esc = (s) => String(s ?? '-').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  /* ---- SVG icon system: ICON_PATHS merged into ICONS, injected via [data-ic] ---- */
  const ICON_PATHS = {
    users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    alert: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    baby: '<circle cx="12" cy="12" r="9"/><path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M12 3c-1.2 1.4-1.2 2.8 0 4"/>',
    flask: '<path d="M10 2v7L4.5 19a2 2 0 0 0 1.8 3h11.4a2 2 0 0 0 1.8-3L14 9V2"/><line x1="8" y1="2" x2="16" y2="2"/><line x1="7" y1="15" x2="17" y2="15"/>',
    calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    trend: '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
    scale: '<line x1="12" y1="3" x2="12" y2="21"/><path d="M5 7h14"/><path d="M5 7 2 13a3.5 3.5 0 0 0 6 0Z"/><path d="M19 7l-3 6a3.5 3.5 0 0 0 6 0Z"/>',
    layers: '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/>',
    check: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    list: '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    chart: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    clock: '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    send: '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
    sms: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    drop: '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
    activity: '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    tag: '<path d="M20.59 13.41 12 22l-8-8 8.59-8.59A2 2 0 0 1 14 5h5a2 2 0 0 1 2 2v5a2 2 0 0 1-.41 1.41z"/><line x1="16" y1="8" x2="16.01" y2="8"/>',
    user: '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    phone: '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
    home: '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    clipboard: '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
    shield: '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M12 1v4m0 14v4M4.22 4.22l2.83 2.83m9.9 9.9 2.83 2.83M1 12h4m14 0h4M4.22 19.78l2.83-2.83m9.9-9.9 2.83-2.83"/>',
    bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    // ANC brand mark - filled pregnant-woman silhouette (rendered via FILLED_ICONS)
    anc: '<circle cx="10.6" cy="4.3" r="2.5"/><path d="M10.4 7.9c-2.2 0-3.7 1.7-3.7 4.2v3.2h1.5V22h2.3v-6.6h.9V22h2.3v-5.9c1.9-.6 3-2 3-3.7 0-2.6-2.7-4.5-6.3-4.5z"/>',
    search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    userplus: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>',
    steth: '<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6 6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6 6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/>',
    refresh: '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/>',
    eye: '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    xcircle: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
    question: '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
    pin: '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    plus: '<path d="M5 12h14"/><path d="M12 5v14"/>',
    file: '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8"/><path d="M8 17h8"/>',
    sprout: '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
    bp: '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    anemia: '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
    glycemia: '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
    muac: '<path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/>',
    danger: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    missed: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="10" y1="14" x2="14" y2="18"/><line x1="14" y1="14" x2="10" y2="18"/>',
    labs: '<path d="M10 2v7L4.5 19a2 2 0 0 0 1.8 3h11.4a2 2 0 0 0 1.8-3L14 9V2"/><line x1="8" y1="2" x2="16" y2="2"/><line x1="7" y1="15" x2="17" y2="15"/>',
  };
  const ICONS = Object.assign({}, ICON_PATHS);
  const FILLED_ICONS = new Set(['anc']);   // solid glyphs - drawn with fill, not stroke
  const icAttrs = (name) => FILLED_ICONS.has(name)
    ? 'fill="currentColor" stroke="none"'
    : 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
  function icSVG(name) {
    const p = ICONS[name];
    return p ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" ${icAttrs(name)}>${p}</svg>` : '';
  }
  function injectIcons(root) {
    $$('[data-ic]', root || document).forEach((el) => {
      const svg = icSVG(el.dataset.ic);
      if (svg) { el.classList.add('ic'); el.innerHTML = svg; }
    });
  }
  // sized inline icon for JS-built templates (badges, pills, list rows)
  const svgIcon = (key, size = 15) => {
    const p = ICONS[key];
    return p ? `<svg width="${size}" height="${size}" viewBox="0 0 24 24" ${icAttrs(key)} style="vertical-align:-2px;">${p}</svg>` : '';
  };

  // Both are filled by boot() from GET /api/bootstrap. Single-facility deployment.
  let FACILITY = '';
  let USER = { name: '-', role: '' };

  const state = {
    regSearch: '', regTri: 'all', regRisk: 'all', regAge: 'all', regVisitLabel: 'all', regVat: 'all', regUltrasound: 'all', regMms: 'all', regMosquito: 'all', regSort: 'name', regPage: 1, regPer: 15,
    regPeriod: 'all', regFrom: '', regTo: '',
    hmMonth: null, hmPeriod: 'month', hmFrom: '', hmTo: '',
    page: 'worklist',
    tri: 'all', cohort: 'all', search: '', status: 'all', risk: 'all',
    wlDate: (document.getElementById('hzWlDate') || {}).value || TODAY, wlSort: 'triage',
    pageNo: 1, perPage: 5,
    month: null, delView: 'timeline', delMonth: null,
    wlScope: 'today', actFilter: 'all', actSearch: '', actPage: 1,
    actTri: 'all', actRisk: 'all', actEdd: 'all', actSort: 'priority',
    apMonth: null, apSel: null, apSearch: '', apRisk: 'all', apPage: 1,
  };

  const ACT_DEFS = [
    ['all', 'All', ''],
    ['high_risk', `${svgIcon('danger', 12)} High-risk review`, 'danger'],
    ['past_edd', `${svgIcon('clock', 12)} Past EDD`, 'danger'],
    ['overdue', `${svgIcon('missed', 12)} Overdue contact`, 'warning'],
    ['edd_soon', `${svgIcon('baby', 12)} EDD ≤ 14d`, 'warning'],
    ['monitor', `${svgIcon('eye', 12)} Monitor`, ''],
    ['labs', `${svgIcon('labs', 12)} Missing labs`, ''],
    ['dating', `${svgIcon('question', 12)} Fix dating`, ''],
  ];
  const SEVERE_LABELS = { bp: 'Severe HTN / pre-eclampsia', anemia: 'Severe anemia', glycemia: 'Overt diabetes', muac: 'Severe undernutrition', danger: 'Danger signs' };
  function actRiskLabel(v) {
    if (v === 'all') return 'All';
    if (v === '3') return 'High risk';
    if (v === '2') return 'Moderate +';
    if (v === '0') return 'Low / watch';
    const k = v.slice(3);
    if (v.startsWith('sx_')) return SEVERE_LABELS[k] || k;
    const ax = RISK_AXES.find((x) => x.key === k);
    return ax ? ax.name : v;
  }
  const ACT_SORTERS = {
    priority: (a, b) => b.priority - a.priority,
    edd: (a, b) => ((a.dte ?? 1e9) - (b.dte ?? 1e9)),
    overdue: (a, b) => b.overdueDays - a.overdueDays,
    name: (a, b) => a.row.patient.name.localeCompare(b.row.patient.name),
  };

  // required ANC lab panel - shared by dashboard tiles and the action list
  const REQUIRED_TESTS = [
    { key: 'hb', name: 'Hemoglobin (Hb)', short: 'Hb', done: (r) => r.patient.visits.some((v) => v.hb) },
    { key: 'glu', name: 'Glycemia (FBG / RBS)', short: 'Glycemia', done: (r) => r.patient.visits.some((v) => v.glucose) },
    { key: 'hiv', name: 'HIV test', short: 'HIV', done: (r) => (r.patient.pregnancy.screen || []).includes('hiv') },
    { key: 'syp', name: 'Syphilis (RPR)', short: 'Syphilis', done: (r) => (r.patient.pregnancy.screen || []).includes('syphilis') },
  ];

  /* ================= derived data ================= */

  // The selected-date queue: one row per woman with a visit or appointment that day.
  function todayRows() {
    const rows = [];
    ANCData.patients.filter((p) => p.pregnancy.active !== false).forEach((p) => {   /* MEDISOFT: active register */
      const visitsThroughDate = sortedVisits(p).filter((visit) => visit.date <= state.wlDate);
      const v = visitsThroughDate.find((x) => x.date === state.wlDate);
      if (v) { rows.push({ patient: p, visit: v, assess: L.assessVisit(p, v, state.wlDate) }); return; }
      // Booked for the selected date but no contact recorded yet - she is
      // EXPECTED: shown in the queue under Awaited until reception opens a visit.
      const last = visitsThroughDate.pop();
      if (!last) return;
      if (last.nextVisit === state.wlDate && !(p.pregnancy.delivery && p.pregnancy.delivery.date)) {
        rows.push({
          patient: p,
          visit: { ...last, date: state.wlDate, contactNo: (last.contactNo || 0) + 1, status: 'booked', nextVisit: null },
          assess: L.assessVisit(p, last, state.wlDate),   // risk from her last recorded measurements
          expected: true,
        });
      }
    });
    return rows;
  }

  /* MEDISOFT: G/P unknown for most queue-only women — print "G?P?" rather than "GnullPnull" */
  const gp = (p) => (p.pregnancy.gravida == null && p.pregnancy.para == null) ? 'G?P?' : `G${p.pregnancy.gravida ?? '?'}P${p.pregnancy.para ?? '?'}`;
  function age(dob) {
    if (!dob) return '-';
    return Math.floor((Date.now() - new Date(dob)) / (365.25 * 86400000));
  }

  /* ---- visit access ----
     A woman can be registered before her first contact is recorded, so the
     register must survive an empty visit list. sortedVisits/lastVisitOf are the
     only sanctioned way to reach "her latest contact". */
  const EMPTY_VISIT = {
    date: null, contactNo: 0, status: 'booked', weightKg: null, muacCm: null,
    sbp: null, dbp: null, hb: null, glucose: null, proteinuria: false,
    dangerSigns: [], provider: null, facility: '', nextVisit: null, partnerPresent: false,
  };
  const sortedVisits = (p) =>
    [...(p.visits || [])].sort((a, b) => String(a.date).localeCompare(String(b.date)));
  const lastVisitOf = (p) =>
    sortedVisits(p).pop() || { ...EMPTY_VISIT, date: p.pregnancy.registrationDate };

  const STATUS = {
    booked:    { label: `${svgIcon('clock', 11)} Booked`,       cls: 'gray' },
    arrived:   { label: `${svgIcon('check', 11)} Arrived`,      cls: 'info' },
    in_lab:    { label: `${svgIcon('labs', 11)} In lab`,        cls: 'purple' },
    results:   { label: `${svgIcon('file', 11)} Results ready`, cls: 'warning' },
    completed: { label: `${svgIcon('steth', 11)} Completed`,    cls: 'success' },
  };
  const TRI_LABEL = { 1: '1st trimester', 2: '2nd trimester', 3: '3rd trimester' };
  const riskBadge = (lvl) =>
    lvl >= 3 ? '<span class="badge danger">High risk</span>' :
    lvl >= 2 ? '<span class="badge warning">Moderate</span>' :
    lvl >= 1 ? '<span class="badge info">Watch</span>' :
               '<span class="badge success">Low</span>';

  const fmtDate = (isoStr) => isoStr ? new Date(isoStr + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) : '-';
  const monthLabel = (mk) => new Date(mk + '-01T00:00:00').toLocaleDateString(undefined, { month: 'long', year: 'numeric' });

  /* ================= WORKLIST PAGE ================= */

  function cohortOf(row) {
    const r = row.assess.risks;
    return {
      anemia: r.anemia.level >= 1,
      htn: r.bp.level >= 2,
      glycemia: r.glycemia.level >= 2,
      muac: r.muac.level >= 2,
      normal: row.assess.riskLevel === 0,
    };
  }

  // today-tab predicates (queue summary pills - the clinic flow, not trimesters)
  const TRI_PRED = {
    all: () => true,
    booked: (r) => r.visit.status === 'booked',
    inflow: (r) => ['arrived', 'in_lab', 'results'].includes(r.visit.status),
    anc1: (r) => r.visit.contactNo === 1,
    completed: (r) => r.visit.status === 'completed',
    high: (r) => r.assess.riskLevel >= 3,
  };

  function filteredRows() {
    let rows = todayRows();
    rows = rows.filter(TRI_PRED[state.tri] || TRI_PRED.all);
    if (state.cohort !== 'all') rows = rows.filter((r) => cohortOf(r)[state.cohort]);
    if (state.status !== 'all') rows = rows.filter((r) => r.visit.status === state.status);
    if (state.risk !== 'all') {
      const n = Number(state.risk);
      rows = rows.filter((r) => n === 0 ? r.assess.riskLevel === 0 : r.assess.riskLevel >= n);
    }
    if (state.search) {
      const q = state.search.toLowerCase();
      rows = rows.filter((r) =>
        r.patient.name.toLowerCase().includes(q) ||
        r.patient.id.toLowerCase().includes(q) ||
        (r.patient.phone || '').replace(/\s/g, '').includes(q.replace(/\s/g, '')));
    }
    if (state.wlSort === 'queue') {
      rows.sort((a, b) => {
        const ap = Number(a.patient.queuePosition) || Number.MAX_SAFE_INTEGER;
        const bp = Number(b.patient.queuePosition) || Number.MAX_SAFE_INTEGER;
        return ap - bp || a.patient.name.localeCompare(b.patient.name);
      });
    } else {
      rows.sort((a, b) => b.assess.riskLevel - a.assess.riskLevel || a.patient.name.localeCompare(b.patient.name));
    }
    return rows;
  }

  function vitalsCell(row) {
    const { visit: v, assess: a } = row;
    const bpCls = a.risks.bp.level >= 3 ? 'bad' : a.risks.bp.level >= 2 ? 'warn' : '';
    const bp = v.sbp != null ? `<span class="${bpCls}">${v.sbp}/${v.dbp}</span>` : '<span style="color:var(--muted)">-</span>';
    let hb = '-';
    if (a.hb) {
      const cls = a.risks.anemia.level >= 3 ? 'bad' : a.risks.anemia.level >= 1 ? 'warn' : '';
      hb = `<span class="${cls}">${a.hb.value}</span>`;
      if (a.hb.converted) hb += ` <span class="lab-conv" title="Normalized from ${esc(a.hb.original)}">↺</span>`;
    }
    let glu = '-';
    if (a.glucose) {
      const cls = a.risks.glycemia.level >= 3 ? 'bad' : a.risks.glycemia.level >= 2 ? 'warn' : '';
      glu = `<span class="${cls}">${a.glucose.value}</span>`;
      if (a.glucose.converted) glu += ` <span class="lab-conv" title="Normalized from ${esc(a.glucose.original)}">↺</span>`;
    }
    const muacCls = a.risks.muac.level >= 3 ? 'bad' : a.risks.muac.level >= 2 ? 'warn' : '';
    const muac = v.muacCm != null ? `<span class="${muacCls}">${v.muacCm}</span>` : '-';
    return `<div class="vitals-cell">BP ${bp} · Hb ${hb} g/dL<br>Glu ${glu} mg/dL · MUAC ${muac} cm</div>`;
  }

  function flagBadges(a) {
    if (!a.flags.length) return '<span class="badge success">No flags</span>';
    return '<div class="flags">' + a.flags
      .sort((x, y) => y.level - x.level)
      .map((f) => `<span class="badge ${f.level >= 3 ? 'danger' : f.level >= 2 ? 'warning' : 'info'}">${esc(f.label)}</span>`)
      .join('') + '</div>';
  }

  // risk axes for the smart risk cards (whole-register clinical burden)
  const RISK_AXES = [
    { key: 'bp', icon: svgIcon('bp', 12), name: 'Blood pressure', bg: 'var(--danger-bg)', fg: 'var(--danger)', level: (r) => r.assess.risks.bp.level, label: (r) => r.assess.risks.bp.label },
    { key: 'anemia', icon: svgIcon('anemia', 12), name: 'Anemia', bg: '#FCE7F3', fg: '#DB2777', level: (r) => r.assess.risks.anemia.level, label: (r) => r.assess.risks.anemia.label },
    { key: 'glycemia', icon: svgIcon('glycemia', 12), name: 'Glycemia', bg: 'var(--purple-bg)', fg: 'var(--purple)', level: (r) => r.assess.risks.glycemia.level, label: (r) => r.assess.risks.glycemia.label },
    { key: 'muac', icon: svgIcon('muac', 12), name: 'Nutrition (MUAC)', bg: 'var(--success-bg)', fg: '#1B7A38', level: (r) => r.assess.risks.muac.level, label: (r) => r.assess.risks.muac.label },
    { key: 'danger', icon: svgIcon('alert', 12), name: 'Danger signs', bg: 'var(--danger)', fg: '#fff', level: (r) => (r.visit.dangerSigns || []).length ? 3 : 0, label: (r) => 'Danger signs: ' + (r.visit.dangerSigns || []).join(', ') },
  ];
  // pseudo-axis: important lab tests not done ("severe" = high-risk woman still untested)
  const LABS_AXIS = {
    key: 'labs', icon: svgIcon('flask', 12), name: 'Labs not done', bg: 'var(--info-bg)', fg: 'var(--info)',
    level: (r) => REQUIRED_TESTS.some((t) => !t.done(r)) ? (r.assess.riskLevel >= 3 ? 3 : 2) : 0,
    label: (r) => 'Needs ' + REQUIRED_TESTS.filter((t) => !t.done(r)).map((t) => t.short).join(' · '),
  };
  // pseudo-axis: missed appointments ("severe" = high-risk woman who missed)
  const MISSED_AXIS = {
    key: 'missed', icon: svgIcon('calendar', 12), name: 'Missed appointments', bg: 'var(--warning-bg)', fg: 'var(--warning)',
    level: (r) => {
      const missed = r.visit.nextVisit && r.visit.nextVisit < TODAY && !r.patient.visits.some((v) => v.date === TODAY);
      return missed ? (r.assess.riskLevel >= 3 ? 3 : 2) : 0;
    },
    label: (r) => `Missed by ${L.daysBetween(L.parseDate(r.visit.nextVisit), L.parseDate(TODAY))}d`,
  };
  // card order = clinical triage priority: emergencies -> obstetric killers ->
  // disengaged high-risk women -> metabolic/nutrition -> routine lab gaps
  const CARD_AXES = (() => {
    const byKey = Object.fromEntries(RISK_AXES.map((a) => [a.key, a]));
    return [byKey.danger, byKey.bp, byKey.anemia, MISSED_AXIS, byKey.glycemia, byKey.muac, LABS_AXIS];
  })();
  let riskCardGroups = new Map(); // axis key -> { axis, list } of affected action rows

  /* ---- whole-register action engine ---- */
  // For every woman: what still has to be done? High-risk work always floats up.
  function computeActions() {
    const out = [];
    registerRows().forEach((row) => {
      const { patient: p, visit: last, assess: a } = row;
      const acts = [];
      const inToday = p.visits.some((v) => v.date === TODAY);
      if (inToday) return; // today's queue owns her - no double-handling in the action list
      const ga = a.ga;
      const dte = ga && !ga.invalid ? L.daysBetween(L.parseDate(TODAY), L.parseDate(ga.edd)) : null;
      if (a.riskLevel >= 3) {
        const top = [...a.flags].sort((x, y) => y.level - x.level).slice(0, 2)
          .map((f) => f.label.replace(/\s*\(.*\)$/, '').replace(/:.*$/, ''));
        acts.push({ code: 'high_risk', sev: 3, label: 'High-risk review', detail: top.join(' · ') });
      }
      let overdueDays = 0;
      if (last.nextVisit && last.nextVisit < TODAY && !inToday) {
        overdueDays = L.daysBetween(L.parseDate(last.nextVisit), L.parseDate(TODAY));
        acts.push({ code: 'overdue', sev: 2, label: `Overdue contact · ${overdueDays}d`, detail: `was scheduled ${fmtDate(last.nextVisit)}` });
      }
      if (dte != null && dte >= 0 && dte <= 14)
        acts.push({ code: 'edd_soon', sev: 2, label: `EDD in ${dte}d`, detail: 'confirm birth-preparedness & referral transport' });
      if (dte != null && dte < 0)
        acts.push({ code: 'past_edd', sev: 3, label: `Past EDD · ${-dte}d`, detail: 'verify outcome / register the delivery' });
      if (a.riskLevel === 2) {
        const top = [...a.flags].sort((x, y) => y.level - x.level).slice(0, 2)
          .map((f) => f.label.replace(/\s*\(.*\)$/, '').replace(/:.*$/, ''));
        acts.push({ code: 'monitor', sev: 1, label: 'Monitor - moderate risk', detail: top.join(' · ') });
      }
      const missT = REQUIRED_TESTS.filter((t) => !t.done(row));
      if (missT.length)
        acts.push({ code: 'labs', sev: 1, label: 'Order labs', detail: 'missing: ' + missT.map((t) => t.short).join(', ') });
      if (!ga || ga.invalid)
        acts.push({ code: 'dating', sev: 2, label: 'Fix pregnancy dating', detail: 'LMP/EDD missing or invalid - GA not computable' });
      if (acts.length) out.push({
        row, acts, inToday, overdueDays, dte,
        priority: a.riskLevel * 100 + Math.max(...acts.map((x) => x.sev)) * 10 + Math.min(overdueDays, 9),
      });
    });
    return out.sort((x, y) => y.priority - x.priority);
  }

  // apply all action-list filters; `skip` excludes one facet (for smart facet counts)
  function actApplyFilters(rowsAll, skip) {
    let rows = rowsAll;
    if (skip !== 'filter' && state.actFilter !== 'all') {
      if (state.actFilter.startsWith('risk_')) {
        const ax = RISK_AXES.find((x) => x.key === state.actFilter.slice(5));
        if (ax) rows = rows.filter((r) => ax.level(r.row) >= 2);
      } else {
        rows = rows.filter((r) => r.acts.some((a) => a.code === state.actFilter));
      }
    }
    if (skip !== 'search' && state.actSearch) {
      const q = state.actSearch.toLowerCase();
      rows = rows.filter((r) =>
        r.row.patient.name.toLowerCase().includes(q) ||
        r.row.patient.id.toLowerCase().includes(q) ||
        (r.row.patient.phone || '').replace(/\s/g, '').includes(q.replace(/\s/g, '')));
    }
    if (skip !== 'tri' && state.actTri !== 'all')
      rows = rows.filter((r) => state.actTri === 'unknown'
        ? !(r.row.assess.ga && !r.row.assess.ga.invalid)
        : String(r.row.assess.trimester) === state.actTri);
    if (skip !== 'risk' && state.actRisk !== 'all') {
      const v = state.actRisk;
      if (v === '3' || v === '2' || v === '0') {
        const n = Number(v);
        rows = rows.filter((r) => n === 0 ? r.row.assess.riskLevel <= 1 : r.row.assess.riskLevel >= n);
      } else { // sx_<axis> = severe condition · ax_<axis> = any concern on that axis
        const ax = RISK_AXES.find((x) => x.key === v.slice(3));
        if (ax) rows = rows.filter((r) => ax.level(r.row) >= (v.startsWith('sx_') ? 3 : 2));
      }
    }
    if (skip !== 'edd' && state.actEdd !== 'all')
      rows = rows.filter((r) => state.actEdd === 'past'
        ? (r.dte != null && r.dte < 0)
        : (r.dte != null && r.dte >= 0 && r.dte <= Number(state.actEdd)));
    return rows;
  }

  function renderActions(rowsAll) {
    // smart risk cards
    riskCardGroups = new Map();
    $('#wl-risk-cards').innerHTML = '<div class="disease-tabs" style="margin-bottom:12px;">' +
      CARD_AXES.map((ax) => {
        const filterCode = ax.key === 'labs' ? 'labs' : ax.key === 'missed' ? 'overdue' : 'risk_' + ax.key;
        const affected = rowsAll.filter((r) => ax.level(r.row) >= 2)
          .sort((a, b) => ax.level(b.row) - ax.level(a.row) || b.overdueDays - a.overdueDays);
        riskCardGroups.set(ax.key, { axis: ax, list: affected });
        return `<div class="disease-tab ${state.actFilter === filterCode ? 'active' : ''}" data-actfilter="${filterCode}" data-tiprisk="${ax.key}">
          ${svgIcon(ax.key, 14)} ${ax.name} <span class="count">${affected.length}</span>
        </div>`;
      }).join('') + '</div>';

    $('#wl-action-pills').innerHTML = ACT_DEFS.map(([code, label, cls]) => {
      const n = code === 'all' ? rowsAll.length : rowsAll.filter((r) => r.acts.some((a) => a.code === code)).length;
      return `<div class="status-tab ${cls} ${state.actFilter === code ? 'active' : ''}" data-actfilter="${code}">${label} <span class="pill-count">${n}</span></div>`;
    }).join('');

    // smart facet filters - each select's counts reflect all OTHER active filters
    const opt = (v, l, cur, n) => `<option value="${v}" ${cur === v ? 'selected' : ''}>${l}${n != null ? ` (${n})` : ''}</option>`;
    const tB = actApplyFilters(rowsAll, 'tri'),
          rB = actApplyFilters(rowsAll, 'risk'), eB = actApplyFilters(rowsAll, 'edd');
    $('#wl-act-tri').innerHTML = opt('all', 'Trimester: All', state.actTri, tB.length) +
      [1, 2, 3].map((t) => opt(String(t), 'Trimester ' + t, state.actTri, tB.filter((r) => r.row.assess.trimester === t).length)).join('') +
      opt('unknown', 'GA unknown', state.actTri, tB.filter((r) => !(r.row.assess.ga && !r.row.assess.ga.invalid)).length);
    // very smart risk dropdown: every risk condition with live counts
    const rCnt = (fn) => rB.filter(fn).length;
    const rItem = (v, html, n) => `<div class="dropdown-item ${state.actRisk === v ? 'selected' : ''}" data-riskval="${v}"><span>${html}</span><span class="ddcount">${n}</span></div>`;
    $('#wl-act-risk-dd').innerHTML =
      `<div class="dropdown-header">Overall level</div>` +
      rItem('all', 'All risk levels', rB.length) +
      rItem('3', '<span class="ddot" style="background:var(--danger);"></span>High risk - any cause', rCnt((r) => r.row.assess.riskLevel >= 3)) +
      rItem('2', '<span class="ddot" style="background:var(--warning);"></span>Moderate and above', rCnt((r) => r.row.assess.riskLevel >= 2)) +
      rItem('0', '<span class="ddot" style="background:var(--success);"></span>Low / watch only', rCnt((r) => r.row.assess.riskLevel <= 1)) +
      `<div class="dropdown-header">Severe conditions</div>` +
      [['bp', 'Severe HTN / pre-eclampsia'], ['anemia', 'Severe anemia (Hb < 7)'], ['glycemia', 'Overt diabetes'], ['muac', 'Severe undernutrition'], ['danger', 'Danger signs reported']]
        .map(([k, l]) => {
          const ax = RISK_AXES.find((x) => x.key === k);
          return rItem('sx_' + k, `<span class="ddot" style="background:var(--danger);"></span>${svgIcon(k, 13)} ${l}`, rCnt((r) => ax.level(r.row) >= 3));
        }).join('') +
      `<div class="dropdown-header">Any concern (moderate +)</div>` +
      RISK_AXES.filter((a) => a.key !== 'danger')
        .map((ax) => rItem('ax_' + ax.key, `<span class="ddot" style="background:var(--warning);"></span>${svgIcon(ax.key, 13)} ${ax.name}`, rCnt((r) => ax.level(r.row) >= 2))).join('');
    $('#wl-act-risk-label').textContent = actRiskLabel(state.actRisk);
    $('#wl-act-edd').innerHTML = opt('all', 'EDD: Any', state.actEdd, eB.length) +
      opt('7', 'EDD ≤ 7 days', state.actEdd, eB.filter((r) => r.dte != null && r.dte >= 0 && r.dte <= 7).length) +
      opt('14', 'EDD ≤ 14 days', state.actEdd, eB.filter((r) => r.dte != null && r.dte >= 0 && r.dte <= 14).length) +
      opt('30', 'EDD ≤ 30 days', state.actEdd, eB.filter((r) => r.dte != null && r.dte >= 0 && r.dte <= 30).length) +
      opt('past', 'Past EDD', state.actEdd, eB.filter((r) => r.dte != null && r.dte < 0).length);
    $('#wl-act-sort').innerHTML =
      opt('priority', 'Sort: Priority', state.actSort) + opt('edd', 'Sort: EDD soonest', state.actSort) +
      opt('overdue', 'Sort: Most overdue', state.actSort) + opt('name', 'Sort: Name A-Z', state.actSort);

    const rows = actApplyFilters(rowsAll, null).slice().sort(ACT_SORTERS[state.actSort] || ACT_SORTERS.priority);

    // active-filter chips (click ✕ to remove)
    const chips = [];
    if (state.actFilter !== 'all') {
      const lbl = state.actFilter === 'labs' ? LABS_AXIS.name
        : state.actFilter.startsWith('risk_') ? (RISK_AXES.find((x) => x.key === state.actFilter.slice(5)) || {}).name
        : (ACT_DEFS.find((d) => d[0] === state.actFilter) || [])[1];
      chips.push(['filter', String(lbl || '').replace(/<svg[\s\S]*?<\/svg>\s*/g, '')]);
    }
    if (state.actSearch) chips.push(['search', `"${state.actSearch}"`]);
    if (state.actTri !== 'all') chips.push(['tri', state.actTri === 'unknown' ? 'GA unknown' : 'Trimester ' + state.actTri]);
    if (state.actRisk !== 'all') chips.push(['risk', actRiskLabel(state.actRisk)]);
    if (state.actEdd !== 'all') chips.push(['edd', state.actEdd === 'past' ? 'Past EDD' : 'EDD ≤ ' + state.actEdd + 'd']);
    if (state.actSort !== 'priority') chips.push(['sort', 'Sort: ' + { edd: 'EDD soonest', overdue: 'most overdue', name: 'name' }[state.actSort]]);
    const activeEl = $('#wl-act-active');
    activeEl.style.display = chips.length ? '' : 'none';
    activeEl.innerHTML = chips.map(([k, l]) => `<span class="act-chip" data-actclear="${k}" title="Remove this filter">${esc(l)} ✕</span>`).join('') +
      (chips.length > 1 ? '<span class="act-chip clear" data-actclear="all">Clear all</span>' : '');

    $('#wl-act-sub').textContent = `${rows.length} of ${rowsAll.length} women shown`;

    const per = 5;
    const pages = Math.max(1, Math.ceil(rows.length / per));
    if (state.actPage > pages) state.actPage = pages;
    const slice = rows.slice((state.actPage - 1) * per, state.actPage * per);

    $('#wl-act-body').innerHTML = slice.length ? slice.map((r) => {
      const { patient: p, assess: a } = r.row;
      const ini = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
      const gaCell = a.ga && !a.ga.invalid
        ? `<div class="ga-cell"><div class="ga">${a.ga.label}</div><div class="tri">${TRI_LABEL[a.trimester] || '-'} · EDD ${fmtDate(a.ga.edd)}</div></div>`
        : '<span class="badge warning">GA unknown</span>';
      return `<tr class="rowlink ${a.riskLevel >= 3 ? 'act-high' : ''}" data-pid="${p.id}">
        <td><div class="pat"><div class="ava">${ini}</div><div class="info"><div class="name">${esc(p.name)}</div>
          <div class="id">${p.upid || '#' + p.id}</div></div></div></td>
        <td>${gaCell}</td>
        <td>${riskBadge(a.riskLevel)}</td>
        <td><div class="flags">${r.acts.map((x) =>
          `<span class="badge ${x.sev >= 3 ? 'danger' : x.sev >= 2 ? 'warning' : 'info'}" title="${esc(x.detail)}">${esc(x.label)}</span>`).join('')}</div></td>
        <td>${r.overdueDays ? `<b style="color:var(--danger);">${r.overdueDays}d</b>` : '-'}</td>
        <td>${fmtDate(r.row.visit.nextVisit)}
          <a class="btn hz-open" href="${ANCApi.recordUrl(p.id, 'followup')}" title="Her ANC record (follow-up tab)">Open record →</a></td>
      </tr>`;   /* MEDISOFT: Open record */
    }).join('') : '<tr class="empty-row"><td colspan="6">No pending actions match the filters.</td></tr>';

    $('#wl-act-pageinfo').textContent = rows.length
      ? `Showing ${(state.actPage - 1) * per + 1}-${Math.min(state.actPage * per, rows.length)} of ${rows.length} women`
      : 'No results';
    $('#wl-act-pager').innerHTML =
      `<button ${state.actPage === 1 ? 'disabled' : ''} data-actpg="${state.actPage - 1}">‹</button>` +
      Array.from({ length: pages }, (_, i) =>
        `<button class="${i + 1 === state.actPage ? 'active' : ''}" data-actpg="${i + 1}">${i + 1}</button>`).join('') +
      `<button ${state.actPage === pages ? 'disabled' : ''} data-actpg="${state.actPage + 1}">›</button>`;
  }

  function renderWorklist() {
    const worklistDay = new Date(state.wlDate + 'T00:00:00');
    $('#wl-date').textContent = state.wlDate === TODAY ? 'Today · ' : '';
    $('#wl-date').textContent += worklistDay.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const queueLabel = state.wlDate === TODAY
      ? "Today's queue"
      : 'Queue · ' + worklistDay.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
    $('#wl-queue-label').textContent = queueLabel;
    $('#wl-queue-title').textContent = queueLabel;
    $$('#hzWlSort button').forEach((button) => button.classList.toggle('is-on', button.dataset.s === state.wlSort));
    const all = todayRows();
    const inFac = all;

    // today tabs (queue summary pills - click again to clear)
    const expectedN = inFac.filter((r) => r.expected).length;
    $$('#wl-tri-tabs .disease-tab').forEach((t) => {
      const k = t.dataset.tri;
      t.querySelector('.count').textContent = inFac.filter(TRI_PRED[k] || TRI_PRED.all).length;
      if (k === 'booked') t.title = expectedN
        ? `${expectedN} expected from booked appointments - no contact recorded yet`
        : '';
      t.classList.toggle('active', state.tri === k);
    });

    // cohort pills
    $$('#wl-cohorts .status-tab').forEach((t) => {
      const k = t.dataset.cohort;
      const n = k === 'all' ? inFac.length : inFac.filter((r) => cohortOf(r)[k]).length;
      t.querySelector('.pill-count').textContent = n;
      t.classList.toggle('active', state.cohort === k);
    });

    // table + pagination
    const rows = filteredRows();
    const pages = Math.max(1, Math.ceil(rows.length / state.perPage));
    if (state.pageNo > pages) state.pageNo = pages;
    const slice = rows.slice((state.pageNo - 1) * state.perPage, state.pageNo * state.perPage);

    $('#wl-body').innerHTML = slice.length ? slice.map((r) => {
      const a = r.assess, p = r.patient;
      const ini = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
      const ga = a.ga
        ? (a.ga.invalid ? '<span class="badge danger">Invalid LMP</span>'
           : `<div class="ga-cell"><div class="ga">${a.ga.label}</div><div class="tri">${TRI_LABEL[a.trimester] || '-'} · EDD ${fmtDate(a.ga.edd)}</div></div>`)
        : '<span class="badge warning">GA unknown</span>';
      const st = r.expected
        ? { label: `${svgIcon('calendar', 11)} Expected`, cls: 'gray' }
        : (STATUS[r.visit.status] || STATUS.booked);
      return `<tr class="rowlink" data-pid="${p.id}">
        <td><div class="pat"><div class="ava">${ini}</div><div class="info"><div class="name">${esc(p.name)}</div><div class="id">${p.upid || '#' + p.id} · ${age(p.dob)} yrs</div></div></div></td>
        <td>${gp(p)}</td>
        <td>${ga}</td>
        <td>${vitalsCell(r)}</td>
        <td>${flagBadges(a)}</td>
        <td><span class="badge ${st.cls}">${st.label}</span></td>
        <td>${fmtDate(r.visit.nextVisit)}
          <a class="btn primary hz-open" href="${ANCApi.careUrl(p.id, r.visit.date)}" title="Open her consultation (Medisoft)">${r.visit.status === 'completed' ? 'Review' : 'Open care'} →</a></td>
      </tr>`;   /* MEDISOFT: Open care */
    }).join('') : '<tr class="empty-row"><td colspan="7">No patients match the selected filters.</td></tr>';

    $('#wl-page-info').textContent = rows.length
      ? `Showing ${(state.pageNo - 1) * state.perPage + 1}-${Math.min(state.pageNo * state.perPage, rows.length)} of ${rows.length} women`
      : 'No results';
    $('#wl-pager').innerHTML =
      `<button ${state.pageNo === 1 ? 'disabled' : ''} data-pg="${state.pageNo - 1}">‹</button>` +
      Array.from({ length: pages }, (_, i) =>
        `<button class="${i + 1 === state.pageNo ? 'active' : ''}" data-pg="${i + 1}">${i + 1}</button>`).join('') +
      `<button ${state.pageNo === pages ? 'disabled' : ''} data-pg="${state.pageNo + 1}">›</button>`;

    renderRightRail(inFac);
    $('#nav-count-today').textContent = all.length;

    // scope switch: today's queue vs whole-register action list
    if (state.wlScope !== 'today' && state.wlScope !== 'actions') state.wlScope = 'today';
    const actRows = computeActions();
    $('#wls-today').textContent = all.length;
    $('#wls-actions').textContent = actRows.length;
    $$('#wl-scope-tabs .disease-tab').forEach((t) => t.classList.toggle('active', t.dataset.wlscope === state.wlScope));
    $('#wl-today-view').style.display = state.wlScope === 'today' ? '' : 'none';
    $('#wl-actions-view').style.display = state.wlScope === 'actions' ? '' : 'none';
    if (state.wlScope === 'actions') renderActions(actRows);
    injectIcons($('#page-worklist'));
  }

  function renderRightRail(todaySet) {
    // Auto-flagged cohorts computed across the WHOLE register
    const eddSoon = [], overdue = [], gaUnknown = [];
    ANCData.patients.forEach((p) => {
      const ga = L.gestationalAge(p.pregnancy, TODAY);
      if (!ga) gaUnknown.push(p);
      else if (!ga.invalid && ga.edd) {
        const d = L.daysBetween(new Date(), L.parseDate(ga.edd));
        if (d >= 0 && d <= 14) eddSoon.push(p);
      }
      const last = lastVisitOf(p);
      if (last && last.date !== TODAY && last.nextVisit && last.nextVisit < TODAY) overdue.push(p);
    });
    const severeToday = todaySet.filter((r) => r.assess.riskLevel >= 3);

    const rowsHtml = [
      { go: 'severe', n: severeToday.length, ico: svgIcon('danger', 15), bg: 'var(--danger-bg)', fg: 'var(--danger)', t: 'severe flags in today\'s queue', m: 'anemia / BP / glycemia / MUAC / danger signs' },
      { go: 'edd_soon', n: eddSoon.length, ico: svgIcon('baby', 15), bg: 'var(--purple-bg)', fg: 'var(--purple)', t: 'EDD within 14 days', m: 'confirm birth-preparedness plan' },
      { go: 'overdue', n: overdue.length, ico: svgIcon('missed', 15), bg: 'var(--warning-bg)', fg: 'var(--warning)', t: 'overdue for next contact', m: 'scheduled date passed, no visit yet' },
      { go: 'dating', n: gaUnknown.length, ico: svgIcon('question', 15), bg: 'var(--info-bg)', fg: 'var(--info)', t: 'GA not computable', m: 'missing LMP and EDD - update patient record' },
    ];
    $('#wl-flags').innerHTML = rowsHtml.map((r) => `
      <div class="alert-row" data-wlflag="${r.go}" title="Open this list">
        <div class="ico" style="background:${r.bg};color:${r.fg};">${r.ico}</div>
        <div><strong>${r.n} ${r.t}</strong><div class="meta">${r.m}</div></div>
      </div>`).join('');

    $('#notif-count') && ($('#notif-count').textContent = severeToday.length);
  }

  /* ================= HMIS PAGE ================= */

  function availableMonths() {
    const set = new Set();
    ANCData.patients.forEach((p) => p.visits.forEach((v) => set.add(L.monthKey(v.date))));
    return [...set].sort();
  }

  function renderHMIS() {
    if (!$('#hmis-body')) return; // page currently empty - kept for when the report is rebuilt
    const months = availableMonths();
    if (!state.month) state.month = months[months.length - 1];
    const sel = $('#hmis-month');
    sel.innerHTML = months.map((m) => `<option value="${m}" ${m === state.month ? 'selected' : ''}>${monthLabel(m)}</option>`).join('');

    const res = L.computeHMIS(ANCData.patients, state.month);
    const idx = months.indexOf(state.month);
    const prev = idx > 0 ? L.computeHMIS(ANCData.patients, months[idx - 1]) : null;
    const delta = (cur, pv) => pv == null ? '' : (cur - pv >= 0 ? `▲ +${cur - pv}` : `▼ ${cur - pv}`) + ' vs ' + monthLabel(months[idx - 1]).split(' ')[0];

    const anc1 = res.indicators.find((i) => i.code === 'ANC_01');
    const early = res.indicators.find((i) => i.code === 'ANC_02');
    const hrisk = res.indicators.find((i) => i.code === 'ANC_11');

    $('#hm-women').textContent = res.distinctWomen;
    $('#hm-women-d').textContent = delta(res.distinctWomen, prev && prev.distinctWomen);
    $('#hm-anc1').textContent = anc1.num;
    $('#hm-anc1-d').textContent = delta(anc1.num, prev && prev.indicators.find((i) => i.code === 'ANC_01').num);
    $('#hm-early').textContent = early.pct != null ? early.pct + '%' : '-';
    $('#hm-early-d').textContent = `${early.num}/${early.den} of ANC1 women booked in T1`;
    $('#hm-dedup').textContent = `${res.rawVisits} → ${res.distinctWomen}`;
    $('#hm-dedup-d').textContent = `${res.duplicatesRemoved} repeat visit(s) collapsed`;
    $('#hm-risk').textContent = hrisk.num;
    $('#hm-risk-d').textContent = 'severe flag at last in-month contact';

    $('#hmis-month-label').textContent = monthLabel(state.month) + ` · denominator = ${res.distinctWomen} distinct women`;
    $('#hmis-body').innerHTML = res.indicators.map((i) => `
      <tr>
        <td><span class="badge gray">${i.code}</span></td>
        <td>${esc(i.name)}</td>
        <td class="ind-value">${i.num}</td>
        <td>${i.den}</td>
        <td><span class="ind-value">${i.pct != null ? i.pct + '%' : '-'}</span></td>
        <td class="ind-pct">${esc(i.note)}</td>
      </tr>`).join('');

    // 3-month trend chart
    const last3 = months.slice(-3);
    const series = last3.map((m) => {
      const r = L.computeHMIS(ANCData.patients, m);
      return { m, women: r.distinctWomen, anc1: r.indicators.find((i) => i.code === 'ANC_01').num, risk: r.indicators.find((i) => i.code === 'ANC_11').num };
    });
    const maxV = Math.max(1, ...series.map((s) => s.women));
    $('#hmis-chart').innerHTML = series.map((s) => `
      <div class="bar-group">
        <div class="bars">
          <div class="bar b1" style="height:${(s.women / maxV) * 100}%;"><span>${s.women}</span></div>
          <div class="bar b2" style="height:${(s.anc1 / maxV) * 100}%;"><span>${s.anc1}</span></div>
          <div class="bar b3" style="height:${(s.risk / maxV) * 100}%;"><span>${s.risk}</span></div>
        </div>
        <div class="xlabel">${monthLabel(s.m).split(' ')[0].slice(0, 3)}</div>
      </div>`).join('');

    // dedup detail
    const multi = res.rows.filter((r) => r.rawVisitCount > 1);
    $('#hmis-dedup-detail').innerHTML = multi.length
      ? multi.map((r) => `
        <div class="alert-row" data-pid="${r.patient.id}">
          <div class="ico" style="background:var(--purple-bg);color:var(--purple);">${svgIcon('refresh', 14)}</div>
          <div><strong>${esc(r.patient.name)}</strong>
          <div class="meta">${r.rawVisitCount} visits this month -> counted once (last: ${fmtDate(r.visit.date)}, contact #${r.visit.contactNo})</div></div>
        </div>`).join('')
      : '<div class="meta" style="font-size:12px;color:var(--muted);">No woman had more than one visit this month.</div>';
  }

  /* ================= PATIENT MODAL ================= */

  function kv(k, v) { return `<div class="kv"><span class="k">${k}</span><span class="v">${v}</span></div>`; }

  /* ---- ANC contact timeline (WHO 2016 8-contact schedule) ---- */
  const ANC_SCHEDULE = [
    { no: 1, wk: 12, win: [0, 13],  target: '≤ 12 weeks', tasks: ['Register + full history', 'Baseline BP, weight, height', 'Hb + blood group / Rh', 'HIV · syphilis · hepatitis B tests', 'Urinalysis (protein, bacteriuria)', 'Start iron + folic acid', 'TT status / dose 1', 'Book dating ultrasound (<24w)'] },
    { no: 2, wk: 20, win: [13, 24], target: '~ 20 weeks', tasks: ['BP + weight', 'Fundal height + fetal heart', 'Ultrasound (18-22w) if not done', 'Deworming (mebendazole)', 'ITN use + danger-signs education', 'Iron / folate refill'] },
    { no: 3, wk: 26, win: [24, 28], target: '~ 26 weeks', tasks: ['BP + weight', 'Fundal height', 'GDM screen - FBG (24-28w)', 'Repeat Hb if anemic', 'Urine protein', 'Iron / folate refill'] },
    { no: 4, wk: 30, win: [28, 32], target: '~ 30 weeks', tasks: ['BP + weight', 'Fundal height + fetal movements', 'Repeat Hb', 'Repeat HIV / syphilis if indicated', 'TT dose 2 if due', 'Start birth-preparedness plan'] },
    { no: 5, wk: 34, win: [32, 35], target: '~ 34 weeks', tasks: ['BP + weight', 'Fundal height + presentation', 'Review danger signs', 'Confirm facility delivery plan'] },
    { no: 6, wk: 36, win: [36, 37], target: '~ 36 weeks', tasks: ['BP + weight', 'Presentation - refer if breech', 'Repeat Hb', 'Finalize birth plan + transport'] },
    { no: 7, wk: 38, win: [38, 39], target: '~ 38 weeks', tasks: ['BP + weight', 'Fetal movements + FHR', 'Delivery readiness check'] },
    { no: 8, wk: 40, win: [40, 42], target: '~ 40 weeks', tasks: ['BP + weight', 'Post-term plan if 41w+', 'Postpartum FP counselling', 'Verify outcome + register delivery'] },
  ];

  const WHO_WINDOWS = ANC_SCHEDULE.map((s) => ({ no: s.no, win: s.win, t: s.target }));

  const STATUS_WORD = { booked: 'booked', arrived: 'arrived', in_lab: 'in lab', results: 'results ready', completed: 'completed' };

  function contactTimelineCard(p, a) {
    const gaW = a.ga && !a.ga.invalid ? a.ga.weeks : null;
    let lmp = L.parseDate(p.pregnancy.lmp);
    if (!lmp && p.pregnancy.edd) lmp = L.addDays(L.parseDate(p.pregnancy.edd), -280);

    // latest recorded visit per contact number
    const byNo = new Map();
    sortedVisits(p).forEach((v) => byNo.set(v.contactNo, v));

    // the next contact she should attend = first one neither recorded nor already past its window
    const nextNo = ANC_SCHEDULE.find((s) => !byNo.has(s.no) && (gaW == null || gaW <= s.win[1]))?.no;

    const items = ANC_SCHEDULE.map((s) => {
      const v = byNo.get(s.no);
      let state, status, meta = '', dot = s.no;

      if (v) {
        const gv = L.gestationalAge(p.pregnancy, v.date);
        const isDone = !v.status || v.status === 'completed';
        state = isDone ? 'done' : 'now';
        dot = isDone ? '✓' : s.no;
        status = isDone
          ? `<span class="badge success">Completed · ${fmtDate(v.date)}</span>`
          : `<span class="badge info">Today · ${STATUS_WORD[v.status] || v.status}</span>`;
        const bpBad = v.sbp != null && (v.sbp >= 140 || v.dbp >= 90);
        const bits = [];
        if (gv && !gv.invalid) bits.push(`at ${gv.label}`);
        if (v.sbp != null) bits.push(`BP <span class="${bpBad ? 'bad' : ''}">${v.sbp}/${v.dbp}</span>`);
        const hbN = L.normalizeHb(v.hb);
        if (hbN) bits.push(`Hb ${hbN.value} g/dL`);
        if (v.weightKg != null) bits.push(`${v.weightKg} kg`);
        if (v.provider && v.provider.name) bits.push(esc(v.provider.name));
        if (v.dangerSigns && v.dangerSigns.length) bits.push(`<span class="bad">Danger: ${esc(v.dangerSigns.join(', '))}</span>`);
        meta = bits.join(' · ');
      } else if (gaW == null) {
        state = 'upcoming';
        status = '<span class="badge outline">Not schedulable - GA unknown</span>';
        meta = 'Record LMP or EDD to project this contact.';
      } else if (gaW > s.win[1]) {
        state = 'missed';
        dot = '✕';
        status = '<span class="badge danger">Missed</span>';
        meta = `Window (${s.target}) passed - carry pending items into the next contact.`;
      } else if (s.no === nextNo) {
        const est = lmp ? L.addDays(lmp, s.wk * 7) : null;
        const lastV = lastVisitOf(p);
        const booked = lastV && lastV.nextVisit ? lastV.nextVisit : null;
        if (gaW >= s.win[0]) {
          state = 'due';
          status = '<span class="badge warning">Due now</span>';
          meta = booked ? `Appointment: <b>${fmtDate(booked)}</b>` : (est ? `Target date ~ ${fmtDate(L.fmtISO(est))}` : '');
        } else {
          state = 'due';
          status = '<span class="badge warning">Next contact</span>';
          meta = (booked ? `Appointment: <b>${fmtDate(booked)}</b>` : (est ? `Expected ~ ${fmtDate(L.fmtISO(est))}` : '')) + ` (from ${s.win[0]}w)`;
        }
      } else {
        state = 'upcoming';
        const est = lmp ? L.addDays(lmp, s.wk * 7) : null;
        status = '<span class="badge gray">Upcoming</span>';
        meta = est ? `Expected ~ ${fmtDate(L.fmtISO(est))}` : '';
      }

      const tasks = s.tasks.map((t) => `<span class="tl-task">${t}</span>`).join('');
      return `
        <div class="tl-item ${state}">
          <div class="tl-dot">${dot}</div>
          <div class="tl-head"><b>Contact ${s.no}</b><span class="tl-target">${s.target}</span>${status}</div>
          ${meta ? `<div class="tl-meta">${meta}</div>` : ''}
          <div class="tl-tasks">${tasks}</div>
        </div>`;
    }).join('');

    const doneCount = ANC_SCHEDULE.filter((s) => byNo.has(s.no)).length;
    const missedCount = gaW == null ? 0 : ANC_SCHEDULE.filter((s) => !byNo.has(s.no) && gaW > s.win[1]).length;

    return `
      <div class="field-card full tl-card">
        <h4>${svgIcon('calendar', 13)} ANC contact timeline - WHO 8-contact schedule <span style="float:right;font-weight:600;">${doneCount}/8 attended${missedCount ? ` · <span style="color:var(--danger);">${missedCount} missed</span>` : ''}</span></h4>
        <div class="tl-legend">
          <span><i style="background:var(--success);"></i> Completed</span>
          <span><i style="background:var(--info);"></i> In progress today</span>
          <span><i style="background:var(--warning);"></i> Due / next</span>
          <span><i style="background:var(--danger);"></i> Missed</span>
          <span><i style="background:var(--border);"></i> Upcoming</span>
        </div>
        <div class="tl">${items}</div>
      </div>`;
  }

  /* ---- Overview: compliance + pregnancy-journey progress ---- */
  function journeyStatsCard(p, a) {
    const gaW = a.ga && !a.ga.invalid ? a.ga.weeks : null;
    const byNo = new Set(p.visits.map((v) => v.contactNo));

    /* Compliance: contacts attended out of contacts whose window has opened by now */
    let compHtml;
    if (gaW == null) {
      compHtml = '<div class="js-note"><span class="badge warning">GA unknown</span> Record LMP/EDD to compute compliance.</div>';
    } else {
      const dueContacts = ANC_SCHEDULE.filter((s) => gaW >= s.win[0]);
      const attended = dueContacts.filter((s) => byNo.has(s.no)).length;
      const expected = dueContacts.length;
      const rate = expected ? Math.round((attended / expected) * 100) : 100;
      const cls = rate >= 80 ? 'ok' : rate >= 50 ? 'mid' : 'low';
      compHtml = `
        <div class="js-row">
          <span class="js-label">Compliance rate</span>
          <span class="js-value ${cls}">${rate}%</span>
        </div>
        <div class="js-sub">${attended}/${expected} contacts due so far attended</div>
        <div class="js-bar"><i class="${cls}" style="width:${rate}%;"></i></div>`;
    }

    /* Journey: gestational progress toward 40 weeks */
    let jourHtml;
    if (gaW == null) {
      jourHtml = '<div class="js-note"><span class="badge warning">GA unknown</span> Journey progress not computable.</div>';
    } else {
      const pct = Math.min(100, Math.round((a.ga.days / 280) * 100));
      const left = Math.max(0, 280 - a.ga.days);
      const post = a.ga.days > 280;
      jourHtml = `
        <div class="js-row">
          <span class="js-label">Pregnancy journey</span>
          <span class="js-value ${post ? 'low' : 'ok'}">${pct}%</span>
        </div>
        <div class="js-sub">${a.ga.label} of 40w · ${post ? `<b style="color:var(--danger);">${a.ga.days - 280}d past EDD</b>` : `${Math.floor(left / 7)}w ${left % 7}d to EDD (${fmtDate(a.ga.edd)})`} · ${TRI_LABEL[a.trimester] || ''}</div>
        <div class="js-bar tri">
          <i class="fill ${post ? 'low' : ''}" style="width:${pct}%;"></i>
          <span class="tick" style="left:35%;" title="T2 starts (14w)"></span>
          <span class="tick" style="left:70%;" title="T3 starts (28w)"></span>
        </div>`;
    }

    return `
      <div class="field-card full js-card">
        <h4>${svgIcon('trend', 13)} Journey &amp; compliance</h4>
        <div class="js-grid">
          <div>${compHtml}</div>
          <div>${jourHtml}</div>
        </div>
      </div>`;
  }

  /* ---- follow-up action log (in-memory for the prototype; maps to a fu_actions table) ---- */
  const FU_TYPES = [
    ['call', 'Phone call', 'phone'],
    ['chw', 'CHW reach-out', 'users'],
    ['sms', 'SMS reminder', 'sms'],
    ['home', 'Home visit', 'home'],
    ['ref', 'Facility referral', 'send'],
  ];
  const FU_OUTCOMES = [
    ['Reached - will attend', 'success'],
    ['Traced - will attend', 'success'],
    ['Message sent', 'success'],
    ['No answer', 'warning'],
    ['Phone off / wrong number', 'warning'],
    ['Reached - refused', 'danger'],
    ['Not found', 'danger'],
    ['Referred onward', 'info'],
    ['Assigned to CHW', 'info'],
    ['Assignment closed', 'gray'],
  ];
  /* Client-side mirror of followup_actions and chw_assignments. Filled from
     GET /api/bootstrap and kept in step by the POST handlers, so the UI never
     refetches the whole register just to show one new action. */
  const followupLog = new Map();   // patient id -> actions, newest first
  const fuAssign = new Map();      // patient id -> the open CHW assignment

  function hydrateFollowups(data) {
    followupLog.clear();
    fuAssign.clear();
    Object.entries(data.followups || {}).forEach(([pid, list]) => followupLog.set(pid, list));
    Object.entries(data.chwAssignments || {}).forEach(([pid, a]) => fuAssign.set(pid, a));
    fuMissing = !!data.missing;   /* MEDISOFT: the follow-up tables are not installed yet */
  }
  let fuMissing = false;

  /** Record an action returned by the API against the patient's local log. */
  function recordAction(pid, action) {
    if (!action) return;
    if (!followupLog.has(pid)) followupLog.set(pid, []);
    followupLog.get(pid).unshift(action);
  }

  /* ---- transient message strip (save failures, lost connection) ---- */
  let notifyTimer = null;
  function notify(message, kind) {
    let el = $('#anc-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'anc-toast';
      el.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);'
        + 'z-index:9999;max-width:540px;padding:11px 16px;border-radius:8px;font-size:13px;'
        + 'font-weight:600;box-shadow:0 6px 24px rgba(0,0,0,.18);';
      document.body.appendChild(el);
    }
    const ok = kind === 'ok';
    el.style.background = ok ? 'var(--success-bg)' : 'var(--danger-bg)';
    el.style.color      = ok ? '#1B7A38' : '#B3252F';
    el.style.border     = '1px solid ' + (ok ? 'var(--success)' : 'var(--danger)');
    el.textContent = message;
    el.style.display = '';
    clearTimeout(notifyTimer);
    notifyTimer = setTimeout(() => { el.style.display = 'none'; }, 6000);
  }

  /**
   * Run an API write behind a button: disable it, await the server, restore it,
   * and surface the server's message if it failed.
   *
   * The returned promise only settles on success, so callers can update the UI
   * in .then() without re-checking - a failed write leaves the screen exactly
   * as it was, which is what you want when the record did not save.
   */
  function submit(button, action) {
    if (button.dataset.busy === '1') return new Promise(() => {});   // ignore double-click
    button.dataset.busy = '1';
    button.disabled = true;
    const label = button.innerHTML;
    button.innerHTML = 'Saving...';
    const restore = () => {
      button.dataset.busy = '';
      button.disabled = false;
      button.innerHTML = label;
    };

    return new Promise((resolve) => {
      action().then(
        (result) => { restore(); resolve(result); },
        (err) => { restore(); notify(err.message || 'The change could not be saved.'); }
      );
    });
  }

  let modalPid = null; // patient currently open in the modal
  const SMS_TPLS = {
    custom: () => '',
    reminder: (p) => {
      const nv = lastVisitOf(p).nextVisit;
      return `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your next ANC visit is due ${nv ? 'on ' + fmtDate(nv) : 'soon'}. Please bring your ANC book. Reply 1 to confirm.`;
    },
    missed: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. You missed your scheduled ANC visit. Please come this week for your check-up - your care matters.`,
    pastedd: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your expected delivery date has passed. Please contact us or come today so we can confirm you and your baby are well.`,
    results: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your test results are ready. Please come to collect them.`,
  };

  function renderFuLog(pid) {
    const el = $('#mfu-log');
    if (!el) return;
    const list = followupLog.get(pid) || [];
    const tb = $('#mfu-tab-badge'); if (tb) tb.textContent = list.length;
    const hc = $('#mfu-hist-count'); if (hc) hc.textContent = list.length;
    el.innerHTML = list.length ? list.map((e) => {
      const t = FU_TYPES.find((x) => x[0] === e.type) || FU_TYPES[0];
      const oc = FU_OUTCOMES.find((x) => x[0] === e.outcome);
      return `<div class="fu-row">
        <div class="ico" style="background:var(--info-bg);color:var(--info);">${svgIcon(t[2], 14)}</div>
        <div style="flex:1;min-width:0;">
          <div><b>${t[1]}</b> <span class="badge ${oc ? oc[1] : 'gray'}">${esc(e.outcome)}</span></div>
          ${e.note ? `<div class="fu-note">${esc(e.note)}</div>` : ''}
          <div class="meta">${new Date(e.ts).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })} · by ${esc(e.by)}</div>
        </div>
      </div>`;
    }).join('') : (fuMissing
      ? '<div class="fu-none" style="color:var(--danger);">The follow-up log is not installed on this Medisoft yet — run <code>anc/db/2026-10-anc-followup-log.sql</code> (3 new tables). Saving an action will fail until then.</div>'   /* MEDISOFT */
      : '<div class="fu-none">No follow-up actions recorded yet - log the first one above.</div>');
  }

  function renderChwCard(pid) {
    const el = $('#mfu-chw-body');
    if (!el) return;
    const p = ANCData.patients.find((x) => x.id === pid);
    const a = fuAssign.get(pid);
    if (a) {
      el.innerHTML = `<div class="fu-assigned">
        ${svgIcon('users', 14)} <span>Assigned to <b>${esc(a.chw)}</b> · ${fmtDate(a.ts.slice(0, 10))}${a.note ? ` · "${esc(a.note)}"` : ''}</span>
        <button class="btn" id="mfu-chw-close" data-fupid="${pid}">Close assignment</button>
      </div>`;
    } else {
      /* MEDISOFT: no CHW register in Medisoft — the reference's demo names are replaced by a free text (name · village) */
      const loc = p.location || {};
      el.innerHTML = `<div class="fu-form">
        <input class="filter-chip" id="mfu-chw-sel" maxlength="150" list="mfu-chw-recent" placeholder="CHW name${loc.village ? ' - ' + esc(loc.village) : ''}"/>
        <datalist id="mfu-chw-recent">${[...new Set([...fuAssign.values()].map((x) => x.chw))].map((c) => `<option value="${esc(c)}">`).join('')}</datalist>
        <input id="mfu-chw-note" maxlength="120" placeholder="Instruction - e.g. trace and refer, verify outcome"/>
        <button class="btn primary" id="mfu-chw-assign" data-fupid="${pid}">${svgIcon('users', 12)} Assign</button>
      </div>`;
    }
  }

  function openModal(pid) {
    const p = ANCData.patients.find((x) => x.id === pid);
    if (!p) return;
    const last = lastVisitOf(p);
    const a = L.assessVisit(p, last, TODAY);

    $('#m-ava').textContent = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
    $('#m-name').textContent = p.name;
    $('#m-sub').textContent = `${p.upid ? 'UPID ' + p.upid : 'Patient #' + p.id} · ${age(p.dob)} yrs · ${p.insurance || '-'}`;   /* MEDISOFT */
    $('#m-risk').innerHTML = riskBadge(a.riskLevel) +
      ` <a class="btn primary" style="margin-left:10px;" href="${ANCApi.recordUrl(p.id, 'patient')}" title="Her ANC record in Medisoft (CPN)">${svgIcon('file', 12)} Open ANC record</a>`;   /* MEDISOFT */

    const gaBlock = a.ga
      ? (a.ga.invalid
          ? kv('Gestational age', '<span class="badge danger">Invalid - future LMP</span>')
          : kv('Gestational age', `${a.ga.label} <small>(${a.ga.method})</small>`)
            + kv('Trimester', TRI_LABEL[a.trimester] || '-')
            + kv('EDD', `${a.ga.edd} <small>(${fmtDate(a.ga.edd)})</small>`))
      : kv('Gestational age', '<span class="badge warning">Not computable - no LMP/EDD</span>');

    const hbRow = a.hb
      ? kv('Hemoglobin', `${a.hb.value} g/dL ${a.hb.converted ? `<small>↺ normalized from ${esc(a.hb.original)}</small>` : ''}`)
      : kv('Hemoglobin', '-');
    const gluRow = a.glucose
      ? kv(`Glucose (${a.glucose.type})`, `${a.glucose.value} mg/dL ${a.glucose.converted ? `<small>↺ normalized from ${esc(a.glucose.original)}</small>` : ''}`)
      : kv('Glucose', '-');

    // count timeline states for the tab badge
    const _byNo = new Set(p.visits.map((v) => v.contactNo));
    const _gaW = a.ga && !a.ga.invalid ? a.ga.weeks : null;
    const _done = ANC_SCHEDULE.filter((s) => _byNo.has(s.no)).length;
    const _missed = _gaW == null ? 0 : ANC_SCHEDULE.filter((s) => !_byNo.has(s.no) && _gaW > s.win[1]).length;

    const mBody = $('#m-body');
    mBody.classList.add('tabbed');
    mBody.innerHTML = `
      <div class="pmtabs">
        <button class="pmtab active" data-pmtab="overview">${svgIcon('list', 12)} Overview</button>
        <button class="pmtab" data-pmtab="timeline">${svgIcon('calendar', 12)} Timeline
          <span class="pmtab-badge">${_done}/8</span>
          ${_missed ? `<span class="pmtab-badge warn">${_missed} missed</span>` : ''}
        </button>
        <button class="pmtab" data-pmtab="followup">${svgIcon('phone', 12)} Follow-up
          <span class="pmtab-badge" id="mfu-tab-badge">${(followupLog.get(p.id) || []).length}</span>
        </button>
      </div>
      <div class="pmtab-pane active" id="pmtab-overview">\n      ${journeyStatsCard(p, a)}
      <div class="field-card">
        <h4>${svgIcon('user', 13)} Patient</h4>
        ${kv('National ID', p.nid || '-')}${kv('Phone', p.phone || '-')}${kv('Date of birth', p.dob || '-')}${kv('Insurance', p.insurance || '-')}
        ${kv('Partner', p.partner ? esc(p.partner.name) + (p.partner.id ? ` <small>#${p.partner.id}${p.partner.upid ? ' · ' + esc(p.partner.upid) : ''}</small>` : ' <span class="badge outline" title="name only — not linked to his file">not linked</span>') : '<span class="badge outline">not recorded</span>')}   <!-- MEDISOFT: linked partner -->
        ${kv('Partner contact', (p.partner && p.partner.phone) || '-')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('anc', 13)} Pregnancy</h4>
        ${kv('Gravida / Para', gp(p))}
        ${kv('LMP', p.pregnancy.lmp || '<span class="badge warning">missing</span>')}
        ${gaBlock}
        ${kv('Registered', p.pregnancy.registrationDate || '-')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('steth', 13)} Last contact - ${fmtDate(last.date)} (contact #${last.contactNo})</h4>
        ${kv('Blood pressure', last.sbp != null ? `${last.sbp}/${last.dbp} mmHg` : '-')}
        ${hbRow}${gluRow}
        ${kv('MUAC', last.muacCm != null ? last.muacCm + ' cm' : '-')}
        ${kv('Weight', last.weightKg != null ? last.weightKg + ' kg' : '-')}
        ${kv('Proteinuria', last.proteinuria ? '<span class="badge danger">Positive</span>' : 'Negative')}
        ${kv('Danger signs', last.dangerSigns && last.dangerSigns.length ? esc(last.dangerSigns.join(', ')) : 'None')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('scale', 13)} Risk stratification</h4>
        ${['anemia', 'bp', 'glycemia', 'muac'].map((k) => {
          const r = a.risks[k];
          const cls = r.level >= 3 ? 'danger' : r.level >= 2 ? 'warning' : r.level >= 1 ? 'info' : (r.code === 'no_data' ? 'outline' : 'success');
          const name = { anemia: 'Anemia', bp: 'Blood pressure', glycemia: 'Glycemia', muac: 'Nutrition (MUAC)' }[k];
          return kv(name, `<span class="badge ${cls}">${esc(r.label)}</span>`);
        }).join('')}
        ${kv('Overall', riskBadge(a.riskLevel))}
      </div>
      <div class="field-card">
        <h4>${svgIcon('steth', 13)} Provider</h4>
        ${kv('Provider', last.provider ? `${esc(last.provider.name)} <small>(${esc(last.provider.cadre)})</small>` : '<span class="badge warning">not recorded</span>')}
        ${kv('Next visit', last.nextVisit || '-')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('pin', 13)} Location (cleaned)</h4>
        ${kv('Province', esc(p.location.province))}${kv('District', esc(p.location.district))}${kv('Sector', esc(p.location.sector))}
        ${kv('Cell', p.location.cell ? esc(p.location.cell) : '<span class="badge warning">missing</span>')}
        ${kv('Village', p.location.village ? esc(p.location.village) : '<span class="badge warning">missing</span>')}
        ${p.location.cleaned === false ? kv('Raw entry', `<small>"${esc(p.location.raw)}"</small>`) : ''}
      </div></div>
      <div class="pmtab-pane" id="pmtab-timeline">
        ${contactTimelineCard(p, a)}
      </div>
      <div class="pmtab-pane" id="pmtab-followup">
        <div class="field-card full">
          <h4>${svgIcon('phone', 13)} Log a follow-up action</h4>
          <div class="fu-form">
            <select class="filter-chip" id="mfu-type">${FU_TYPES.map((t) => `<option value="${t[0]}">${t[1]}</option>`).join('')}</select>
            <select class="filter-chip" id="mfu-outcome">${FU_OUTCOMES.filter((o) => !['Assigned to CHW', 'Assignment closed'].includes(o[0])).map((o) => `<option>${o[0]}</option>`).join('')}</select>
            <input id="mfu-note" maxlength="160" placeholder="Note - e.g. spoke to partner, promised to come Thursday"/>
            <button class="btn primary" id="mfu-save" data-fupid="${p.id}">${svgIcon('plus', 12)} Save action</button>
          </div>
        </div>
        <div class="field-card full">
          <h4>${svgIcon('users', 13)} Assign to CHW</h4>
          <div id="mfu-chw-body"></div>
        </div>
        <div class="field-card full">
          <h4>${svgIcon('sms', 13)} Send text message</h4>
          <div class="fu-form" style="margin-bottom:8px;">
            <select class="filter-chip" id="msms-to">
              <option>Her - ${p.phone || 'no phone'}</option>
              ${p.partner && p.partner.phone ? `<option>Partner ${esc(p.partner.name)} - ${p.partner.phone}</option>` : ''}
            </select>
            <select class="filter-chip" id="msms-tpl">
              <option value="custom">Template: custom</option>
              <option value="reminder">Appointment reminder</option>
              <option value="missed">Missed appointment</option>
              <option value="pastedd">Past EDD - check in</option>
              <option value="results">Results ready</option>
            </select>
          </div>
          <textarea id="msms-text" rows="3" placeholder="Pick a template or type the message..."></textarea>
          <div class="fu-smsrow"><span id="msms-count" style="font-size:11px;color:var(--muted);">0 chars · 0 SMS</span>
            <button class="btn primary" id="msms-send" data-fupid="${p.id}">${svgIcon('sms', 12)} Queue SMS</button></div>
        </div>
        <div class="field-card full">
          <h4>${svgIcon('clock', 13)} Action history <span class="pmtab-badge" id="mfu-hist-count">0</span></h4>
          <div id="mfu-log"></div>
        </div>
      </div>`;

    mBody.querySelectorAll('.pmtab').forEach((btn) => btn.addEventListener('click', () => {
      mBody.querySelectorAll('.pmtab').forEach((b) => b.classList.toggle('active', b === btn));
      mBody.querySelectorAll('.pmtab-pane').forEach((pane) =>
        pane.classList.toggle('active', pane.id === 'pmtab-' + btn.dataset.pmtab));
    }));
    modalPid = p.id;
    renderFuLog(p.id);
    renderChwCard(p.id);
    $('#modal').classList.add('open');
  }

  // open a woman's record directly on the Follow-up tab
  function openModalFU(pid) {
    openModal(pid);
    const mBody = $('#m-body');
    mBody.querySelectorAll('.pmtab').forEach((b) => b.classList.toggle('active', b.dataset.pmtab === 'followup'));
    mBody.querySelectorAll('.pmtab-pane').forEach((pane) => pane.classList.toggle('active', pane.id === 'pmtab-followup'));
  }

  /* ================= SMART DASHBOARD PAGE ================= */

  // One row per woman: her LATEST contact, assessed as of today
  function registerRows() {
    /* MEDISOFT (Festus, 6 Oct): the ACTIVE register only — pregnancy.active from the API: not delivered, not discharged,
       EDD not more than 42 days past (undated: an ANC contact within 280 days). Old pregnancies with no recorded
       outcome stay in the Register tab and HMIS, not here. */
    return ANCData.patients.filter((p) => p.pregnancy.active !== false).map((p) => {
      const last = lastVisitOf(p);
      return { patient: p, visit: last, assess: L.assessVisit(p, last, TODAY) };
    });
  }

  const RISK_COLORS = { 3: 'var(--danger)', 2: 'var(--warning)', 1: '#60A5FA', 0: 'var(--success)' };
  const delClass = (lvl) => lvl >= 3 ? 'high' : lvl >= 2 ? 'risk' : 'normal';
  let delDayGroups = new Map();   // day -> deliveries expected that day (for cards/popover)
  let delMonthGroups = new Map(); // 'YYYY-MM' -> all deliveries expected that month
  let labMissGroups = new Map();  // test key -> { name, total, list } of women missing it

  /* rich hover tooltip for day markers (interactive: names are clickable) */
  let tipEl = null, tipHideTimer = null;
  function hideTip() { clearTimeout(tipHideTimer); if (tipEl) { tipEl.remove(); tipEl = null; } }
  function scheduleHideTip() { clearTimeout(tipHideTimer); tipHideTimer = setTimeout(hideTip, 180); }
  function cancelHideTip() { clearTimeout(tipHideTimer); }
  // shared card body - used by the hover tooltip AND the pinned (clicked) card
  function dayCardHTML(list) {
    const d0 = list[0];
    const dateStr = L.parseDate(d0.assess.ga.edd).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
    const when = d0.dte < 0 ? `${-d0.dte} days overdue - verify outcome` : d0.dte === 0 ? 'today' : `in ${d0.dte} days`;
    const worst = Math.max(...list.map((d) => d.assess.riskLevel));
    return `
      <div class="tt-head ${delClass(worst)}"><b>${svgIcon('baby', 12)} ${dateStr}</b><span>${when} · ${list.length} expected deliver${list.length > 1 ? 'ies' : 'y'}</span></div>
      ${[...list].sort((a, b) => b.assess.riskLevel - a.assess.riskLevel).map((d) => `
        <div class="tt-row" data-pid="${d.patient.id}">
          <div><b>${esc(d.patient.name)}</b>
          <small>${gp(d.patient)} · GA ${d.assess.ga.label}</small></div>
          ${riskBadge(d.assess.riskLevel)}
        </div>
        ${d.assess.flags.length ? `<div class="tt-flags">${d.assess.flags
          .sort((x, y) => y.level - x.level).slice(0, 2)
          .map((f) => `<span class="badge ${f.level >= 3 ? 'danger' : f.level >= 2 ? 'warning' : 'info'}">${esc(f.label)}</span>`).join('')}</div>` : ''}
      `).join('')}
      <div class="tt-foot">Click a name to open her record</div>`;
  }

  function showTip(dot) {
    if (tipEl && tipEl.dataset.day === dot.dataset.tipday) return; // already showing this day
    if (document.querySelector(`.tlx-pinned[data-day="${dot.dataset.tipday}"]`)) return; // pinned card already open
    hideTip();
    const list = delDayGroups.get(Number(dot.dataset.tipday));
    if (!list || !list.length) return;
    tipEl = document.createElement('div');
    tipEl.className = 'tlx-tip';
    tipEl.dataset.day = dot.dataset.tipday;
    tipEl.innerHTML = dayCardHTML(list);
    document.body.appendChild(tipEl);
    const r = dot.getBoundingClientRect();
    const x = Math.max(8, Math.min(r.left + r.width / 2 - tipEl.offsetWidth / 2, window.innerWidth - tipEl.offsetWidth - 8));
    let y = r.top - tipEl.offsetHeight - 10;
    if (y < 8) y = r.bottom + 10;
    tipEl.style.left = x + 'px';
    tipEl.style.top = y + 'px';
  }
  // month-summary tooltip for the month tab cards
  function showMonthTip(tab) {
    const mk = tab.dataset.tipmonth;
    if (tipEl && tipEl.dataset.month === mk) return;
    hideTip();
    const list = delMonthGroups.get(mk) || [];
    if (!list.length) return;
    const hi = list.filter((d) => d.assess.riskLevel >= 3).sort((a, b) => a.dte - b.dte);
    const md = list.filter((d) => d.assess.riskLevel === 2).length;
    const lo = list.length - hi.length - md;
    const [yy, mm] = mk.split('-').map(Number);
    const dim = new Date(yy, mm, 0).getDate();
    const byDay = {};
    list.forEach((d) => { const day = L.parseDate(d.assess.ga.edd).getDate(); byDay[day] = (byDay[day] || 0) + 1; });
    let bDay = null, bN = 0;
    Object.entries(byDay).forEach(([day, n]) => { if (n > bN) { bN = n; bDay = day; } });
    const mName = monthLabel(mk).split(' ')[0];
    tipEl = document.createElement('div');
    tipEl.className = 'tlx-tip';
    tipEl.dataset.month = mk;
    tipEl.innerHTML = `
      <div class="tt-head ${hi.length ? 'high' : md ? 'risk' : 'normal'}">
        <b>${svgIcon('calendar', 12)} ${monthLabel(mk)}</b>
        <span>${list.length} EDDs · avg ${(list.length / dim).toFixed(1)}/day · busiest: ${mName} ${bDay} (${bN})</span>
      </div>
      <div class="tt-mix">
        <span class="badge success">${lo} normal</span>
        <span class="badge warning">${md} at risk</span>
        <span class="badge danger">${hi.length} high risk</span>
      </div>
      ${hi.length ? `<div class="tt-sub">High risk, review first</div>` +
        hi.slice(0, 4).map((d) => {
          const top = [...d.assess.flags].sort((x, y) => y.level - x.level)[0];
          const riskType = top ? top.label.replace(/\s*\(.*\)$/, '').replace(/:.*$/, '') : 'High risk';
          return `
          <div class="tt-item">
            <div class="tt-row" data-pid="${d.patient.id}">
              <b>${esc(d.patient.name)}</b>
              <span class="badge danger">${esc(riskType)}</span>
            </div>
          </div>`;
        }).join('') +
        (hi.length > 4 ? `<div class="tt-more">+ ${hi.length - 4} more high-risk - open the month</div>` : '')
      : '<div class="tt-sub" style="color:#1B7A38;">No high-risk deliveries flagged</div>'}
      <div class="tt-foot">Click the card to open ${mName} · click a name for her record</div>`;
    document.body.appendChild(tipEl);
    const r = tab.getBoundingClientRect();
    const x = Math.max(8, Math.min(r.left + r.width / 2 - tipEl.offsetWidth / 2, window.innerWidth - tipEl.offsetWidth - 8));
    let y = r.bottom + 8;
    if (y + tipEl.offsetHeight > window.innerHeight - 8) y = r.top - tipEl.offsetHeight - 8;
    tipEl.style.left = x + 'px';
    tipEl.style.top = y + 'px';
  }

  // lab-tile tooltip: who is missing this test, highest risk first
  function showLabTip(el) {
    const key = el.dataset.tiplab;
    if (tipEl && tipEl.dataset.lab === key) return;
    hideTip();
    const g = labMissGroups.get(key);
    if (!g) return;
    const miss = g.list;
    tipEl = document.createElement('div');
    tipEl.className = 'tlx-tip';
    tipEl.dataset.lab = key;
    tipEl.innerHTML = (miss.length
      ? `<div class="tt-head ${miss.length / g.total > 0.4 ? 'high' : 'risk'}">
           <b>${svgIcon('flask', 12)} ${g.name}</b><span>${miss.length} of ${g.total} women missing - order at next contact</span></div>
         <div class="tt-sub">Highest risk first</div>` +
        miss.slice(0, 6).map(({ r, chips }) => `
          <div class="tt-item"><div class="tt-row" data-pid="${r.patient.id}">
            <b>${esc(r.patient.name)}</b>
            ${chips ? `<span class="tt-chips">${chips.map((c) => `<span class="badge warning">${c}</span>`).join('')}</span>` : riskBadge(r.assess.riskLevel)}
          </div></div>`).join('') +
        (miss.length > 6 ? `<div class="tt-more">+ ${miss.length - 6} more...</div>` : '') +
        '<div class="tt-foot">Click a name to open her record</div>'
      : `<div class="tt-head normal"><b>${svgIcon('flask', 12)} ${g.name}</b><span>All ${g.total} women tested</span></div>`);
    document.body.appendChild(tipEl);
    const r = el.getBoundingClientRect();
    const x = Math.max(8, Math.min(r.left + r.width / 2 - tipEl.offsetWidth / 2, window.innerWidth - tipEl.offsetWidth - 8));
    let y = r.bottom + 8;
    if (y + tipEl.offsetHeight > window.innerHeight - 8) y = r.top - tipEl.offsetHeight - 8;
    tipEl.style.left = x + 'px';
    tipEl.style.top = y + 'px';
  }

  // risk-card tooltip: who has this condition, most severe first
  function showRiskTip(el) {
    const key = el.dataset.tiprisk;
    if (tipEl && tipEl.dataset.risk === key) return;
    hideTip();
    const g = riskCardGroups.get(key);
    if (!g) return;
    const { axis: ax, list } = g;
    const sev = list.filter((r) => ax.level(r.row) >= 3).length;
    tipEl = document.createElement('div');
    tipEl.className = 'tlx-tip';
    tipEl.dataset.risk = key;
    tipEl.innerHTML = (list.length
      ? `<div class="tt-head ${sev ? 'high' : 'risk'}">
           <b>${ax.icon} ${ax.name}</b><span>${list.length} women affected · ${sev} severe · ${list.length - sev} moderate</span></div>
         <div class="tt-sub">Most severe first</div>` +
        list.slice(0, 6).map((r) => {
          const lvl = ax.level(r.row);
          const short = ax.label(r.row).replace(/\s*\(.*\)$/, '').replace(/:.*$/, '');
          return `<div class="tt-item"><div class="tt-row" data-pid="${r.row.patient.id}">
            <b>${esc(r.row.patient.name)}</b>
            <span class="badge ${lvl >= 3 ? 'danger' : 'warning'}">${esc(short)}</span>
          </div></div>`;
        }).join('') +
        (list.length > 6 ? `<div class="tt-more">+ ${list.length - 6} more - click the card to filter</div>` : '') +
        '<div class="tt-foot">Click a name to open her record · click the card to filter the list</div>'
      : `<div class="tt-head normal"><b>${ax.icon} ${ax.name}</b><span>No women currently affected</span></div>`);
    document.body.appendChild(tipEl);
    const r = el.getBoundingClientRect();
    const x = Math.max(8, Math.min(r.left + r.width / 2 - tipEl.offsetWidth / 2, window.innerWidth - tipEl.offsetWidth - 8));
    let y = r.bottom + 8;
    if (y + tipEl.offsetHeight > window.innerHeight - 8) y = r.top - tipEl.offsetHeight - 8;
    tipEl.style.left = x + 'px';
    tipEl.style.top = y + 'px';
  }

  document.addEventListener('mouseover', (e) => {
    const dot = e.target.closest('[data-tipday]');
    const mt = e.target.closest('[data-tipmonth]');
    const lt = e.target.closest('[data-tiplab]');
    const rt = e.target.closest('[data-tiprisk]');
    if (dot) { cancelHideTip(); showTip(dot); }
    else if (mt) { cancelHideTip(); showMonthTip(mt); }
    else if (lt) { cancelHideTip(); showLabTip(lt); }
    else if (rt) { cancelHideTip(); showRiskTip(rt); }
    else if (e.target.closest('.tlx-tip')) cancelHideTip(); // mouse is inside the tooltip - keep it
    else scheduleHideTip();                                  // grace period to travel into the card
  });

  function closeDelPopover() { $$('.tlx-pinned').forEach((p) => p.remove()); }
  function showDelPopover(el) {
    closeDelPopover();
    const wrap = el.closest('.tlx-wrap');
    const list = delDayGroups.get(Number(el.dataset.dday)) || [];
    if (!wrap || !list.length) return;
    const px = Math.min(Math.max(parseFloat(el.style.left), 16), 84);
    const pop = document.createElement('div');
    pop.className = 'tlx-tip tlx-pinned'; // same card as the hover tooltip, pinned open
    pop.dataset.day = el.dataset.dday;
    pop.style.left = px + '%';
    pop.innerHTML = `<button class="tt-close" title="Close">✕</button>` + dayCardHTML(list);
    wrap.appendChild(pop);
  }
  const quarterOf = (isoStr) => {
    const d = L.parseDate(isoStr);
    return `Q${Math.floor(d.getMonth() / 3) + 1} ${d.getFullYear()}`;
  };

  // Single-month delivery line: day 1 -> end of month; one marker per day,
  // count badge when >1, colored by the worst risk among that day's EDDs.
  function delTimelineHTML(list, mk) {
    const [yy, mm] = mk.split('-').map(Number);
    const dim = new Date(yy, mm, 0).getDate();             // days in this month
    const xOf = (day) => 3 + ((day - 1) / (dim - 1)) * 93; // 3% .. 96%
    const todayD = L.parseDate(TODAY);
    const isCur = mk === TODAY.slice(0, 7);
    const horizonD = new Date(todayD.getTime() + 90 * 86400000);

    // ---- cluster this month's EDDs per day ----
    const byDay = new Map();
    list.forEach((d) => {
      const day = L.parseDate(d.assess.ga.edd).getDate();
      if (!byDay.has(day)) byDay.set(day, []);
      byDay.get(day).push(d);
    });
    delDayGroups = byDay;

    const all = [...byDay.entries()]
      .map(([day, l]) => ({ day, l, px: xOf(day) }))
      .sort((a, b) => a.px - b.px);

    // lane packing so neighbouring day-markers don't overlap
    const lanes = [];
    all.forEach((it) => {
      let lane = lanes.findIndex((lx) => it.px - lx >= 4.0);
      if (lane === -1) { lane = lanes.length; lanes.push(it.px); } else lanes[lane] = it.px;
      it.lane = lane;
    });
    const maxLane = Math.max(0, ...all.map((it) => it.lane));
    const h = 118 + maxLane * 29;

    const dots = all.map(({ day, l, px, lane }) => {
      const worst = Math.max(...l.map((d) => d.assess.riskLevel));
      const anyPast = l[0].dte < 0;
      const anySoon = l.some((d) => d.dte >= 0 && d.dte <= 7);
      const extra = (anyPast ? ' past' : '') + (anySoon ? ' soon' : '');
      const anchor = l.length === 1 ? `data-pid="${l[0].patient.id}"` : `data-dday="${day}"`;
      return `<i class="tlx-stem" style="left:${px}%;height:${lane * 29 + 10}px;"></i>
        <div class="tlx-dot ${delClass(worst)}${extra}" style="left:${px}%;bottom:${52 + lane * 29}px;" ${anchor} data-tipday="${day}">${day}${l.length > 1 ? `<b class="tlx-cnt">${l.length}</b>` : ''}</div>`;
    }).join('');

    // day ruler: tick per day, numeric labels on 1 / 5 / 10 / ... / last day
    let ticks = '';
    for (let day = 1; day <= dim; day++) {
      const lbl = (day === 1 || day % 5 === 0 || day === dim) && !(day % 5 === 0 && dim - day === 1);
      ticks += `<i class="tlx-tick${lbl ? ' month' : ''}" style="left:${xOf(day)}%;"></i>`;
      if (lbl) ticks += `<span class="tlx-dlab" style="left:${xOf(day)}%;">${day}</span>`;
    }

    // zones: elapsed days (current month) + beyond the 90-day horizon
    let zones = '';
    if (isCur) {
      const tDay = todayD.getDate();
      zones += `<div class="tlx-elapsed" style="width:${xOf(tDay)}%;"></div>
        <div class="tlx-today" style="left:${xOf(tDay)}%;"></div>
        <span class="tlx-today-pill" style="left:${xOf(tDay)}%;">TODAY · ${tDay}</span>`;
    }
    if (horizonD.getFullYear() === yy && horizonD.getMonth() === mm - 1) {
      const hDay = horizonD.getDate();
      zones += `<div class="tlx-fade" style="left:${xOf(hDay)}%;"></div>
        <span class="tlx-fade-label" style="left:${(xOf(hDay) + 100) / 2}%;">beyond +90d</span>`;
    }

    // busiest day note (upcoming EDDs only)
    let busiest = { n: 0, day: null };
    byDay.forEach((l, day) => {
      const n = l.filter((d) => d.dte >= 0).length;
      if (n > busiest.n) busiest = { n, day };
    });
    const mName = monthLabel(mk).split(' ')[0];
    const note = busiest.n >= 2
      ? `Busiest day: ${mName} ${busiest.day} with ${busiest.n} expected deliveries. Confirm birth plans & referral transport for high-risk women first.`
      : (list.length ? 'Hover a marker for details · click for that day\'s list.' : `No expected deliveries in ${mName}.`);

    return `<div class="tlx-wrap" style="height:${h}px;">
        ${zones}
        <div class="tlx-axis"></div>
        ${ticks}${dots}
      </div><div class="tl-note">${note}</div>`;
  }

  function renderDash() {
    $('#dash-date').textContent = new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    /* MEDISOFT 7 Oct: the register IS the active register (pregnancy.active from the API). The reference
       kept only GA-dated women ≤ 42 w as "active"; here most active women have no LMP/EDD yet, so
       risk, labs, compliance and KPIs run over the whole active register and only the EDD-based
       panel (expected deliveries) is limited to the dated women. */
    const rows = registerRows();
    const known = rows.filter((r) => r.assess.ga && !r.assess.ga.invalid);
    const dated = known.filter((r) => r.assess.ga.weeks <= 42);
    const stale = known.filter((r) => r.assess.ga.weeks > 42);
    const unknown = rows.filter((r) => !r.assess.ga || r.assess.ga.invalid);
    const active = rows;
    const N = active.length;

    /* ----- risk stratification: donut + severity-grouped conditions ----- */
    const byLevel = [0, 1, 2, 3].map((n) => active.filter((r) => r.assess.riskLevel === n).length);
    const high = byLevel[3];
    let acc = 0;
    const segs = [3, 2, 1, 0].filter((n) => byLevel[n]).map((n) => {
      const from = acc, to = acc + (byLevel[n] / N) * 360;
      acc = to;
      return `${RISK_COLORS[n]} ${from}deg ${to}deg`;
    });
    const donut = $('#da-donut');
    donut.style.background = segs.length ? `conic-gradient(${segs.join(',')})` : 'var(--gray-bg)';
    donut.dataset.center = `${N}\nactive`;
    $('#da-risk-legend').innerHTML = [3, 2, 1, 0].map((n) =>
      `<div class="legend-row"><i style="background:${RISK_COLORS[n]};"></i>${L.RISK_LABELS[n]}<b>${byLevel[n]}</b></div>`).join('');

    const GROUPS = [
      ['Severe - act today', 'var(--danger)', [
        ['Severe anemia (Hb < 7)', (r) => r.assess.risks.anemia.code === 'severe'],
        ['Severe HTN (≥160/110)', (r) => r.assess.risks.bp.code === 'severe'],
        ['Pre-eclampsia risk', (r) => r.assess.risks.bp.code === 'preeclampsia'],
        ['Overt diabetes', (r) => r.assess.risks.glycemia.code === 'overt_dm'],
        ['Severe undernutrition', (r) => r.assess.risks.muac.code === 'severe'],
        ['Danger signs reported', (r) => (r.visit.dangerSigns || []).length > 0],
      ]],
      ['Moderate - review this week', 'var(--warning)', [
        ['Moderate anemia (Hb 7-9.9)', (r) => r.assess.risks.anemia.code === 'moderate'],
        ['Raised BP (140-159/90-109)', (r) => r.assess.risks.bp.code === 'htn'],
        ['GDM range (FBG 92-125)', (r) => r.assess.risks.glycemia.code === 'gdm'],
        ['Undernutrition (MUAC 21-22.9)', (r) => r.assess.risks.muac.code === 'moderate'],
      ]],
      ['Watch', '#60A5FA', [
        ['Mild anemia (Hb 10-10.9)', (r) => r.assess.risks.anemia.code === 'mild'],
        ['Elevated RBS - order FBG', (r) => r.assess.risks.glycemia.code === 'elevated'],
      ]],
    ];
    $('#da-risk-axes').innerHTML = GROUPS.map(([title, col, defs]) => {
      const rowsH = defs.map(([name, fn]) => {
        const n = active.filter(fn).length;
        return `<div class="flow-row"><span>${name}</span><b>${n}</b></div>
                <div class="flow-bar"><div style="width:${(n / Math.max(1, N)) * 100}%;background:${n ? col : 'var(--gray-bg)'};"></div></div>`;
      }).join('');
      return `<div class="rg-head" style="color:${col};">${title}</div>` + rowsH;
    }).join('');

    /* ----- expected deliveries ----- */
    const todayD = L.parseDate(TODAY);
    const del = dated.map((r) => ({ ...r, dte: L.daysBetween(todayD, L.parseDate(r.assess.ga.edd)) }));   /* MEDISOFT: dated women only */
    const upcoming = del.filter((d) => d.dte >= 0).sort((a, b) => a.dte - b.dte);
    const in30 = upcoming.filter((d) => d.dte <= 30);
    const in90 = upcoming.filter((d) => d.dte <= 90);
    const pastEdd = del.filter((d) => d.dte < 0);

    const horizonD = new Date(todayD.getTime() + 90 * 86400000);
    const months = [];
    for (let mc = new Date(todayD.getFullYear(), todayD.getMonth(), 1); mc <= horizonD; mc = new Date(mc.getFullYear(), mc.getMonth() + 1, 1)) {
      months.push(`${mc.getFullYear()}-${String(mc.getMonth() + 1).padStart(2, '0')}`);
    }
    if (state.delMonth && !months.includes(state.delMonth)) state.delMonth = null;
    const monthOf = (d) => d.assess.ga.edd.slice(0, 7);

    delMonthGroups = new Map();
    $('#da-del-months').innerHTML = months.map((mk) => {
      const mdel = del.filter((d) => monthOf(d) === mk);
      delMonthGroups.set(mk, mdel);
      const now = mk === TODAY.slice(0, 7);
      const hi = mdel.filter((d) => d.assess.riskLevel >= 3).length;
      const md = mdel.filter((d) => d.assess.riskLevel === 2).length;
      const lo = mdel.length - hi - md;
      const name = monthLabel(mk).split(' ')[0] + (mk.slice(0, 4) !== TODAY.slice(0, 4) ? ` ${mk.slice(0, 4)}` : '');
      return `<div class="mtab ${mk === state.delMonth ? 'active' : ''}" data-delmonth="${mk}" data-tipmonth="${mk}">
        ${hi ? `<span class="mtab-alert">${hi}</span>` : ''}
        <div class="mtab-top"><span>${name.toUpperCase()}</span>${now ? '<span class="mtab-now">NOW</span>' : ''}</div>
        <div class="mtab-count">${mdel.length} <small>EDDs</small></div>
        <div class="mtab-strip">${mdel.length ? `<i class="normal" style="flex:${lo};"></i><i class="risk" style="flex:${md};"></i><i class="high" style="flex:${hi};"></i>` : ''}</div>
      </div>`;
    }).join('');

    const cnt = (list, cls) => list.filter((d) => delClass(d.assess.riskLevel) === cls).length;
    if (state.delMonth) {
      const monthDel = del.filter((d) => monthOf(d) === state.delMonth).sort((a, b) => a.dte - b.dte);
      const mUp = monthDel.filter((d) => d.dte >= 0), mPast = monthDel.filter((d) => d.dte < 0);
      $('#da-del-sub').textContent = `${monthLabel(state.delMonth)}: ${monthDel.length} EDDs · ${mUp.length} upcoming${mPast.length ? ` · ${mPast.length} past - verify outcome` : ''} · click the month again to hide`;
      $('#da-del-legend').innerHTML =
        `<span class="badge success">${cnt(monthDel, 'normal')} normal</span>
         <span class="badge warning">${cnt(monthDel, 'risk')} at risk</span>
         <span class="badge danger">${cnt(monthDel, 'high')} high risk</span>`;

      const badge = (d) => {
        const c = delClass(d.assess.riskLevel);
        return c === 'high' ? '<span class="badge danger">High risk</span>'
             : c === 'risk' ? '<span class="badge warning">At risk</span>'
             : '<span class="badge success">Normal</span>';
      };
      const rowHTML = (d) => `
        <div class="dl-row" data-pid="${d.patient.id}">
          <div class="edd">${fmtDate(d.assess.ga.edd)}</div>
          <div class="days">${d.dte < 0 ? `${-d.dte}d overdue` : `in ${d.dte}d`}</div>
          <div class="who">${esc(d.patient.name)} <span class="ga">· ${d.assess.ga.label} · ${gp(d.patient)}</span></div>
          ${badge(d)}
        </div>`;
      const delListHTML = (mPast.length ? `
        <div class="dl-month">
          <div class="dl-month-head" style="color:var(--danger);">${svgIcon('clock', 12)} Past EDD - verify outcome
            <span class="sub">${mPast.length} woman(s), no delivery recorded</span></div>
          ${mPast.map(rowHTML).join('')}
        </div>` : '') + (mUp.length ? `
        <div class="dl-month">
          <div class="dl-month-head">${monthLabel(state.delMonth)} <span class="sub">· ${mUp.length} upcoming</span>
            <div class="flags">
              ${cnt(mUp, 'high') ? `<span class="badge danger">${cnt(mUp, 'high')} high</span>` : ''}
              ${cnt(mUp, 'risk') ? `<span class="badge warning">${cnt(mUp, 'risk')} at risk</span>` : ''}
              ${cnt(mUp, 'normal') ? `<span class="badge success">${cnt(mUp, 'normal')} normal</span>` : ''}
            </div>
          </div>
          ${mUp.map(rowHTML).join('')}
        </div>` : (mPast.length ? '' : '<div class="dl-empty">No deliveries expected this month.</div>'));

      $$('#da-del-toggle .status-tab').forEach((t) => t.classList.toggle('active', t.dataset.delview === state.delView));
      $('#da-deliveries').innerHTML = state.delView === 'timeline'
        ? delTimelineHTML(monthDel, state.delMonth)
        : `<div class="dl-scroll">${delListHTML}</div>`;
    } else {
      $('#da-del-sub').textContent = `${in90.length} EDDs within 90 days${pastEdd.length ? ` · ${pastEdd.length} past - verify outcome` : ''} · ${dated.length} of ${N} women have an LMP/EDD`;   /* MEDISOFT */
      $('#da-del-legend').innerHTML =
        `<span class="badge success">${cnt(in90, 'normal')} normal</span>
         <span class="badge warning">${cnt(in90, 'risk')} at risk</span>
         <span class="badge danger">${cnt(in90, 'high')} high risk</span>`;
      $$('#da-del-toggle .status-tab').forEach((t) => t.classList.toggle('active', t.dataset.delview === state.delView));
      $('#da-deliveries').innerHTML = '<div class="dl-hint">Click a month above to open its day-by-day delivery timeline - click again to hide.</div>';
    }

    /* ----- required lab tests (stacked tiles) ----- */
    const TESTS = REQUIRED_TESTS;
    const fullPanel = active.filter((r) => TESTS.every((t) => t.done(r)));
    const missing = active
      .map((r) => ({ r, miss: TESTS.filter((t) => !t.done(r)) }))
      .filter((x) => x.miss.length)
      .sort((a, b) => b.r.assess.riskLevel - a.r.assess.riskLevel || b.miss.length - a.miss.length);

    labMissGroups = new Map();
    TESTS.forEach((t) => labMissGroups.set(t.key, {
      name: t.name, total: N,
      list: active.filter((r) => !t.done(r))
        .sort((a, b) => b.assess.riskLevel - a.assess.riskLevel)
        .map((r) => ({ r, chips: null })),
    }));
    labMissGroups.set('full', {
      name: 'Full ANC panel', total: N,
      list: missing.map(({ r, miss }) => ({ r, chips: miss.map((t) => t.short) })),
    });

    const labTile = (key, label, n, colOverride) => {
      const pct = Math.round((n / Math.max(1, N)) * 100);
      const col = colOverride || (pct >= 80 ? 'var(--success)' : pct >= 50 ? 'var(--warning)' : 'var(--danger)');
      return `<div class="lab-tile${colOverride ? ' full' : ''}" data-tiplab="${key}">
        <div class="lt-pct" style="color:${col};">${pct}%</div>
        <div class="lt-name">${label}</div>
        <div class="lab-track"><div style="width:${pct}%;background:${col};"></div></div>
        <div class="lt-n">${n}/${N}</div>
      </div>`;
    };
    $('#da-lab-bars').innerHTML = '<div class="lab-grid">' +
      TESTS.map((t) => labTile(t.key, t.short, active.filter(t.done).length)).join('') +
      labTile('full', 'Full panel', fullPanel.length, 'var(--primary)') + '</div>';

    /* ----- KPI cards (clickable drill-downs) ----- */
    const anc1Month = ANCData.patients.filter((p) => p.visits.some((v) => v.contactNo === 1 && v.date.slice(0, 7) === TODAY.slice(0, 7))).length;

    const kpi = (cls, ic, label, value, delta, go) => `
      <div class="stat kpi ${cls}" data-kpi="${go}">
        <div class="icon-pill"><span class="ic" data-ic="${ic}"></span></div>
        <div class="label">${label}</div><div class="value">${value}</div><div class="delta">${delta}</div>
      </div>`;
    // overall compliance - visible at first sight
    let dueSum = 0, attSum = 0;
    active.forEach((r) => {
      const c = complianceOf(r.patient, TODAY);
      if (c) { dueSum += c.due; attSum += c.att; }
    });
    const compRate = dueSum ? Math.round((attSum / dueSum) * 100) : null;

    $('#da-kpis').innerHTML =
      kpi('s1', 'users', 'Active pregnancies', N, `${dated.length} dated · ${unknown.length} no LMP/EDD${stale.length ? ` · ${stale.length} past term` : ''}`, 'register') +   /* MEDISOFT */
      kpi('s5', 'alert', 'High-risk women', high, `${byLevel[2]} moderate · ${byLevel[1]} watch`, 'highrisk') +
      kpi(compRate == null ? 's1' : compRate >= 80 ? 's2' : compRate >= 50 ? 's3' : 's5', 'check', 'Compliance rate', compRate == null ? '-' : compRate + '%', `${attSum}/${dueSum} due contacts attended`, 'compliance') +
      kpi('s3', 'baby', 'Deliveries ≤ 30 days', in30.length, pastEdd.length ? `${pastEdd.length} past EDD - verify` : `${in90.length} within 90 days · of ${dated.length} dated`, 'edd') +
      kpi('s1', 'tag', 'ANC1 this month', anc1Month, 'new registrations', 'anc1');

    $('#nav-count-risk').textContent = high;
    $('#nav-count-today').textContent = todayRows().length;

    renderDashExtras(active);
    renderFuStatus();
    injectIcons($('#page-dash'));
  }

  /* ---- dashboard: follow-up status card (fed by the modal log, CHW assignments & SMS queue) ---- */
  function renderFuStatus() {
    const el = $('#da-fustatus');
    if (!el) return;
    const needAttn = computeActions();
    const hasAction = (pid) => (followupLog.get(pid) || []).length > 0 || fuAssign.has(pid);

    // one row per task type: how many women need it vs how many already have a follow-up action logged
    const TASKS = [
      ['past_edd', 'Verify past-EDD outcome'],
      ['high_risk', 'High-risk review'],
      ['overdue', 'Trace overdue contact'],
      ['edd_soon', 'Birth plan (EDD ≤ 14d)'],
      ['dating', 'Fix pregnancy dating'],
      ['labs', 'Order missing labs'],
    ];
    const rows = TASKS.map(([code, name]) => {
      const women = needAttn.filter((r) => r.acts.some((a) => a.code === code));
      const done = women.filter((r) => hasAction(r.row.patient.id)).length;
      return { name, done, total: women.length };
    }).filter((r) => r.total);

    const totalW = new Set(needAttn.map((r) => r.row.patient.id));
    const doneW = [...totalW].filter(hasAction).length;
    const todo = totalW.size - doneW;
    const pct = totalW.size ? Math.round((doneW / totalW.size) * 100) : 0;

    el.innerHTML = `
      <div class="fu-split">
        <div class="fu-half todo"><b>${todo}</b><span>to do</span></div>
        <div class="fu-half done"><b>${doneW}</b><span>done</span></div>
      </div>
      <div class="fu-track"><i style="width:${pct}%;"></i></div>
      <div class="prog-note" style="margin:4px 0 8px;">${pct}% of ${totalW.size} women needing attention have a follow-up action logged</div>
      ${rows.map((r) => `
        <div class="flow-row"><span>${r.name}</span><b>${r.done}<span style="color:var(--muted);font-weight:600;">/${r.total}</span></b></div>
        <div class="flow-bar"><div style="width:${(r.done / r.total) * 100}%;background:${r.done === r.total ? 'var(--success)' : 'var(--primary)'};"></div></div>`).join('')}`;
  }

  /* ----- registrations & completeness trends + 8-contact buckets + compliance ----- */
  function lineSVG(vals, color, opts) {
    const o = opts || {};
    const w = 220, h = o.h || 64;
    const max = Math.max(1, ...vals);
    const pts = vals.map((v, i) => [
      7 + (i / Math.max(1, vals.length - 1)) * (w - 14),
      h - 10 - (v / max) * (h - 22),
    ]);
    return `<svg viewBox="0 0 ${w} ${h}" style="width:100%;display:block;margin:6px auto;">
      <polyline points="${pts.map((p) => p.map((x) => Math.round(x * 10) / 10).join(',')).join(' ')}"
        fill="none" stroke="${color}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
      ${pts.map((p, i) => `<circle cx="${p[0]}" cy="${p[1]}" r="2.4" fill="${color}"/>${i === pts.length - 1 ? `<text x="${Math.min(p[0], w - 12)}" y="${Math.max(10, p[1] - 6)}" font-size="9" font-weight="700" fill="${color}" text-anchor="middle">${vals[i]}${o.suffix || ''}</text>` : ''}`).join('')}
    </svg>`;
  }

  function complianceOf(patient, asOf) {
    const ga = L.gestationalAge(patient.pregnancy, asOf);
    if (!ga || ga.invalid) return null;
    const due = WHO_WINDOWS.filter((s) => ga.weeks >= s.win[0]);
    if (!due.length) return { due: 0, att: 0 };
    const byNo = new Set(patient.visits.filter((v) => v.date <= asOf).map((v) => v.contactNo));
    return { due: due.length, att: due.filter((s) => byNo.has(s.no)).length };
  }

  function renderDashExtras(active) {
    // last 6 calendar months
    const months = [];
    const t = L.parseDate(TODAY);
    for (let i = 5; i >= 0; i--) {
      const d = new Date(t.getFullYear(), t.getMonth() - i, 1);
      months.push(`${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`);
    }
    const short = (mk) => monthLabel(mk).split(' ')[0].slice(0, 3);
    const lastDay = (mk) => {
      const [y, m] = mk.split('-').map(Number);
      return L.fmtISO(new Date(y, m, 0));
    };

    // blue: monthly registrations
    const regs = months.map((mk) => ANCData.patients.filter((p) => (p.pregnancy.registrationDate || '').slice(0, 7) === mk).length);
    const regDelta = regs[5] - regs[4];

    // green: avg % of due 8-contact schedule attended, measured at each month end
    const compl = months.map((mk) => {
      const asOf = lastDay(mk) > TODAY ? TODAY : lastDay(mk);
      const vals = ANCData.patients
        .filter((p) => (p.pregnancy.registrationDate || '9999') <= asOf)
        .map((p) => complianceOf(p, asOf))
        .filter((c) => c && c.due > 0);
      if (!vals.length) return 0;
      return Math.round((vals.reduce((s, c) => s + c.att / c.due, 0) / vals.length) * 100);
    });
    const complDelta = compl[5] - compl[4];

    const labels = `<div style="display:flex;justify-content:space-between;font-size:9px;color:var(--muted);font-weight:700;padding:0 4px;">${months.map(short).map((s) => `<span>${s}</span>`).join('')}</div>`;
    $('#da-reg-body').innerHTML = `
      <div class="card-big">${regs[5]} <small>registrations in ${monthLabel(months[5]).split(' ')[0]}</small>
        <span class="card-delta ${regDelta >= 0 ? 'up' : 'down'}">${regDelta >= 0 ? '▲' : '▼'} ${Math.abs(regDelta)} vs last month</span></div>
      ${lineSVG(regs, 'var(--primary)')}${labels}
      <div class="card-big" style="margin-top:8px;">${compl[5]}% <small>avg of due contacts attended</small>
        <span class="card-delta ${complDelta >= 0 ? 'up' : 'down'}">${complDelta >= 0 ? '▲' : '▼'} ${Math.abs(complDelta)} pts</span></div>
      ${lineSVG(compl, 'var(--success)', { suffix: '%' })}${labels}`;

  }

  /* ================= FOLLOW-UP (all actions live in the patient modal's Follow-up tab) ================= */
  let fuQueued = []; // SMS queued this session - fed by the modal composer, shown on the dashboard

  // Register controls
  document.addEventListener('input', (e) => {
    if (e.target.id === 'reg-search') { state.regSearch = e.target.value; state.regPage = 1; renderRegister(); }
  });
  document.addEventListener('change', (e) => {
    const map = { 'reg-tri': 'regTri', 'reg-risk': 'regRisk', 'reg-age': 'regAge', 'reg-visit-label': 'regVisitLabel', 'reg-vat': 'regVat', 'reg-ultrasound': 'regUltrasound', 'reg-mms': 'regMms', 'reg-mosquito': 'regMosquito', 'reg-sort': 'regSort', 'reg-per': 'regPer', 'reg-period': 'regPeriod' };
    if (map[e.target.id]) { state[map[e.target.id]] = e.target.value; state.regPage = 1; renderRegister(); }
  });
  document.addEventListener('click', (e) => {
    const pg = e.target.closest('#reg-pager button[data-regpg]');
    if (pg && !pg.disabled) {
      state.regPage = Number(pg.dataset.regpg);
      renderRegister();
      const top = $('#rrtab-register .panel');
      if (top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }
    if (e.target.closest('#reg-apply')) {
      state.regPeriod = 'custom';
      state.regFrom = $('#reg-from').value || '';
      state.regTo = $('#reg-to').value || '';
      state.regPage = 1;
      renderRegister();
    }
    else if (e.target.closest('#reg-csv')) regExportCsv();
    else if (e.target.closest('#reg-pdf')) regExportPdf();
  });

  // HMIS report controls
  document.addEventListener('change', (e) => {
    if (e.target.id === 'hm-month') { state.hmMonth = e.target.value; renderHMISReport(); }
    if (e.target.id === 'hm-period') { state.hmPeriod = e.target.value; renderHMISReport(); }
  });
  document.addEventListener('click', (e) => {
    if (e.target.closest('#hm-apply')) {
      state.hmPeriod = 'custom';
      state.hmFrom = $('#hm-from').value || '';
      state.hmTo = $('#hm-to').value || '';
      renderHMISReport();
    }
    else if (e.target.closest('#hm-pdf')) hmisPdf();
    else if (e.target.closest('#hm-print')) window.print();
  });

  // Reports & Register tab switching
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-rrtab]');
    if (!t) return;
    $$('#rr-tabs .disease-tab').forEach((x) => x.classList.toggle('active', x === t));
    $$('.rr-pane').forEach((pane) => pane.classList.toggle('active', pane.id === 'rrtab-' + t.dataset.rrtab));
    if (t.dataset.rrtab === 'register') { renderRegister(); injectIcons($('#rrtab-register')); }
  });



  /* ================= ANC REGISTER - full patient list ================= */

  const REG_VISIT_LABELS = ['First Visit', 'Second Visit', 'Third Visit', 'Fourth Visit', 'Fifth Visit', 'Sixth Visit', 'Seventh Visit', 'Eighth Visit'];
  const regVisitLabel = (visit) => {
    const n = Number(visit && visit.contactNo);
    return n >= 1 && n <= REG_VISIT_LABELS.length ? REG_VISIT_LABELS[n - 1] : (visit && visit.visitLabel) || '';
  };

  function regAllRows() {
    return ANCData.patients.map((p) => {
      const visits = sortedVisits(p);
      const last = lastVisitOf(p);
      const first = visits[0] || last;
      const assess = L.assessVisit(p, last, TODAY);
      const ga = L.gestationalAge(p.pregnancy, TODAY);
      const hbs = visits.map((v) => L.normalizeHb(v.hb)).filter(Boolean);
      const glus = visits.map((v) => L.normalizeGlucose(v.glucose)).filter(Boolean);
      const scr = p.pregnancy.screen || [];
      return {
        patient: p, visits, visit: last, first, assess, ga,
        maxContact: Math.max(0, ...visits.map((v) => v.contactNo || 0)),
        visitLabel: regVisitLabel(last),
        vatDosage: p.pregnancy.vatDosage || '',
        ultrasoundAnswer: p.pregnancy.ultrasoundAnswer || 'No',
        hb: hbs.length ? hbs[hbs.length - 1].value : null,
        glu: glus.length ? glus[glus.length - 1].value : null,
        hiv: scr.includes('hiv'), syp: scr.includes('syphilis'),
        edd: ga && !ga.invalid ? ga.edd : null,
      };
    });
  }

  const REG_SORTS = {
    name: (a, b) => a.patient.name.localeCompare(b.patient.name),
    id: (a, b) => a.patient.id.localeCompare(b.patient.id),
    reg: (a, b) => (b.patient.pregnancy.registrationDate || '').localeCompare(a.patient.pregnancy.registrationDate || ''),
    edd: (a, b) => (a.edd || '9999').localeCompare(b.edd || '9999'),
    ga: (a, b) => ((b.ga && !b.ga.invalid ? b.ga.days : -1) - (a.ga && !a.ga.invalid ? a.ga.days : -1)),
    risk: (a, b) => b.assess.riskLevel - a.assess.riskLevel || a.patient.name.localeCompare(b.patient.name),
  };

  function regPeriodRange() {
    const todayD = L.parseDate(TODAY);
    if (state.regPeriod === 'today') return [TODAY, TODAY];
    if (state.regPeriod === 'week') {
      const mondayOffset = (todayD.getDay() + 6) % 7;
      return [L.fmtISO(L.addDays(todayD, -mondayOffset)), TODAY];
    }
    if (state.regPeriod === 'month') return [TODAY.slice(0, 8) + '01', TODAY];
    if (state.regPeriod === '30') return [L.fmtISO(L.addDays(todayD, -29)), TODAY];
    if (state.regPeriod === '90') return [L.fmtISO(L.addDays(todayD, -89)), TODAY];
    if (state.regPeriod === 'custom') {
      let a = state.regFrom || '', b = state.regTo || '';
      if (a && b && a > b) [a, b] = [b, a];
      return [a, b];
    }
    return ['', ''];
  }

  const REG_PREVENTION = [
    ['ironFolic', 'Iron Folic'],
    ['mebendazole', 'Mebendazole'],
    ['mms', 'MMS'],
    ['calcium', 'Calcium'],
    ['mosquitoNet', 'Mosquito Net'],
    ['utiTreatment', 'UTI Treatment'],
  ];
  function regPrev(r, key) {
    return ((r.patient.pregnancy.prevention || {})[key]) || { done: false, date: null, count: 0 };
  }
  function regPrevCell(r, key) {
    const m = regPrev(r, key);
    return `<span class="rg-chip ${m.done ? 'yes' : 'no'}">${m.done ? 'Yes' : 'No'}</span>`;
  }

  function regFiltered() {
    let rows = regAllRows();
    const rowAge = (r) => Number(age(r.patient.dob));
    if (state.regAge !== 'all') rows = rows.filter((r) => {
      const a = rowAge(r);
      if (!Number.isFinite(a)) return false;
      return state.regAge === 'under14' ? a < 14 : state.regAge === '15to17' ? a >= 15 && a <= 17 : a >= 18 && a <= 19;
    });
    if (state.regVisitLabel !== 'all') rows = rows.filter((r) => r.visitLabel === state.regVisitLabel);
    if (state.regVat !== 'all') rows = rows.filter((r) => r.vatDosage === state.regVat);
    if (state.regUltrasound !== 'all') rows = rows.filter((r) => String(r.ultrasoundAnswer).toLowerCase() === state.regUltrasound.toLowerCase());
    if (state.regMms !== 'all') rows = rows.filter((r) => regPrev(r, 'mms').done === (state.regMms === 'yes'));
    if (state.regMosquito !== 'all') rows = rows.filter((r) => regPrev(r, 'mosquitoNet').done === (state.regMosquito === 'yes'));
    if (state.regTri !== 'all') rows = rows.filter((r) => state.regTri === 'unknown'
      ? !(r.ga && !r.ga.invalid) : String(r.assess.trimester) === state.regTri);
    if (state.regRisk !== 'all') {
      const n = Number(state.regRisk);
      rows = rows.filter((r) => n === 0 ? r.assess.riskLevel <= 1 : r.assess.riskLevel >= n);
    }
    const [regFrom, regTo] = regPeriodRange();
    if (regFrom || regTo) {
      rows = rows.filter((r) => {
        const d = r.patient.pregnancy.registrationDate || '';
        return d && (!regFrom || d >= regFrom) && (!regTo || d <= regTo);
      });
    }
    if (state.regSearch) {
      const q = state.regSearch.toLowerCase().replace(/\s/g, '');
      rows = rows.filter((r) => {
        const p = r.patient;
        return (p.name + p.id + (p.phone || '') + (p.nid || '') + (p.location ? [p.location.sector, p.location.cell, p.location.village].join(' ') : ''))
          .toLowerCase().replace(/\s/g, '').includes(q);
      });
    }
    return rows.sort(REG_SORTS[state.regSort] || REG_SORTS.name);
  }

  function renderRegister() {
    const host = $('#reg-body');
    if (!host) return;
    const opt = (v, l, cur) => `<option value="${v}" ${cur === v ? 'selected' : ''}>${l}</option>`;
    $('#reg-tri').innerHTML = opt('all', 'Trimester: All', state.regTri) +
      [1, 2, 3].map((t) => opt(String(t), TRI_LABEL[t], state.regTri)).join('') + opt('unknown', 'GA unknown', state.regTri);
    $('#reg-risk').innerHTML = opt('all', 'Risk: All', state.regRisk) + opt('3', 'High only', state.regRisk) +
      opt('2', 'Moderate +', state.regRisk) + opt('0', 'Low / watch', state.regRisk);
    $('#reg-age').innerHTML = opt('all', 'Age group: All', state.regAge) + opt('under14', 'Less than 14 Years', state.regAge) +
      opt('15to17', '15-17 Years', state.regAge) + opt('18to19', '18-19 Years', state.regAge);
    const distinct = (fn) => [...new Set(ANCData.patients.map(fn).filter((v) => v != null && String(v).trim() !== ''))].sort((a, b) => String(a).localeCompare(String(b)));
    $('#reg-visit-label').innerHTML = opt('all', 'Visit Label: All', state.regVisitLabel) + REG_VISIT_LABELS.map((v) => opt(v, v, state.regVisitLabel)).join('');
    $('#reg-vat').innerHTML = opt('all', 'VAT Dosage: All', state.regVat) + distinct((p) => p.pregnancy.vatDosage).map((v) => opt(esc(v), esc(v), state.regVat)).join('');
    const yesNo = (id, title, value) => { $(id).innerHTML = opt('all', `${title}: All`, value) + opt('yes', 'Yes', value) + opt('no', 'No', value); };
    yesNo('#reg-ultrasound', 'Ultrasound', state.regUltrasound);
    yesNo('#reg-mms', 'MMS', state.regMms);
    yesNo('#reg-mosquito', 'Mosquito Net', state.regMosquito);
    $('#reg-per').innerHTML = ['10', '15', '25', '50', '100'].map((n) => opt(n, n + ' per page', String(state.regPer))).join('') +
      opt('all', 'Show all', String(state.regPer));
    $('#reg-sort').innerHTML = opt('name', 'Sort: Name A-Z', state.regSort) + opt('id', 'Sort: ANC ID', state.regSort) +
      opt('reg', 'Sort: Newest registration', state.regSort) + opt('edd', 'Sort: EDD soonest', state.regSort) +
      opt('ga', 'Sort: GA (most advanced)', state.regSort) + opt('risk', 'Sort: Risk', state.regSort);
    $('#reg-period').innerHTML = opt('all', 'Registered: All dates', state.regPeriod) +
      opt('today', 'Registered: Today', state.regPeriod) + opt('week', 'Registered: This week', state.regPeriod) +
      opt('month', 'Registered: This month', state.regPeriod) + opt('30', 'Registered: Last 30 days', state.regPeriod) +
      opt('90', 'Registered: Last 90 days', state.regPeriod) + opt('custom', 'Registered: Custom range', state.regPeriod);
    const customPeriod = state.regPeriod === 'custom';
    $('#reg-from').style.display = customPeriod ? '' : 'none';
    $('#reg-to').style.display = customPeriod ? '' : 'none';
    $('#reg-apply').style.display = customPeriod ? '' : 'none';
    if (customPeriod) {
      if ($('#reg-from').value !== state.regFrom) $('#reg-from').value = state.regFrom;
      if ($('#reg-to').value !== state.regTo) $('#reg-to').value = state.regTo;
    }

    const rows = regFiltered();
    const per = state.regPer === 'all' ? Math.max(1, rows.length) : Number(state.regPer);
    const pages = Math.max(1, Math.ceil(rows.length / per));
    if (state.regPage > pages) state.regPage = pages;
    if (state.regPage < 1) state.regPage = 1;
    const slice = rows.slice((state.regPage - 1) * per, state.regPage * per);

    host.innerHTML = slice.length ? slice.map((r) => {
      const p = r.patient, lo = p.location || {};
      const ini = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
      const gaTxt = r.ga && !r.ga.invalid
        ? `<b>${r.ga.label}</b><div class="rg-sub">${TRI_LABEL[r.assess.trimester] || '-'}</div>`
        : '<span class="badge warning">unknown</span>';
      const v = r.visit;
      const bpCls = r.assess.risks.bp.level >= 3 ? 'bad' : r.assess.risks.bp.level >= 2 ? 'warn' : '';
      const hbCls = r.assess.risks.anemia.level >= 3 ? 'bad' : r.assess.risks.anemia.level >= 1 ? 'warn' : '';
      const muCls = r.assess.risks.muac.level >= 3 ? 'bad' : r.assess.risks.muac.level >= 2 ? 'warn' : '';
      const chip = (ok, t) => `<span class="rg-chip ${ok ? 'yes' : 'no'}">${t}</span>`;
      return `<tr class="rowlink" data-pid="${p.id}">
        <td><div class="pat"><div class="ava">${ini}</div><div class="info">
          <div class="name">${esc(p.name)}</div><div class="id">${p.id}</div></div></div></td>
        <td>${age(p.dob)}<div class="rg-sub">${esc(p.dob || '-')}</div></td>
        <td>${esc(p.phone || '-')}</td>
        <td class="rg-mono">${esc(p.nid || '-')}</td>
        <td>${esc(p.insurance || '-')}</td>
        <td>${esc(lo.village || '-')}<div class="rg-sub">${esc(lo.cell || '-')} · ${esc(lo.sector || '-')}</div></td>
        <td>${gp(p)}</td>
        <td>${esc(p.pregnancy.lmp || '-')}</td>
        <td>${r.edd ? fmtDate(r.edd) : '-'}</td>
        <td>${gaTxt}</td>
        <td>${p.pregnancy.registrationDate ? fmtDate(p.pregnancy.registrationDate) : '-'}</td>
        <td>${esc(r.visitLabel || '-')}</td>
        <td>${fmtDate(v.date)}</td>
        <td>${v.nextVisit ? fmtDate(v.nextVisit) : '-'}</td>
        <td class="rg-vit">
          BP <span class="${bpCls}">${v.sbp != null ? v.sbp + '/' + v.dbp : '-'}</span> ·
          Hb <span class="${hbCls}">${r.hb != null ? r.hb : '-'}</span><br>
          Glu ${r.glu != null ? r.glu : '-'} · MUAC <span class="${muCls}">${v.muacCm != null ? v.muacCm : '-'}</span>
        </td>
        <td class="rg-scr">${chip(r.hiv, 'HIV')}${chip(r.syp, 'RPR')}</td>
        <td>${esc(r.vatDosage || '-')}</td>
        <td>${esc(r.ultrasoundAnswer || 'No')}</td>
        ${REG_PREVENTION.map(([key]) => `<td>${regPrevCell(r, key)}</td>`).join('')}
        <td>${riskBadge(r.assess.riskLevel)}</td>
      </tr>`;
    }).join('') : '<tr class="empty-row"><td colspan="25">No women match these filters.</td></tr>';

    $('#reg-count').textContent = `${rows.length} of ${ANCData.patients.length} women`;
    $('#reg-pageinfo').innerHTML = rows.length
      ? `Showing <b>${(state.regPage - 1) * per + 1}-${Math.min(state.regPage * per, rows.length)}</b> of <b>${rows.length}</b> women · page ${state.regPage} of ${pages}`
      : 'No results';
    const win = [];
    for (let i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - state.regPage) <= 2) win.push(i);
      else if (win[win.length - 1] !== '...') win.push('...');
    }
    const first = state.regPage === 1, lastP = state.regPage === pages;
    $('#reg-pager').innerHTML =
      `<button ${first ? 'disabled' : ''} data-regpg="1" title="First page">«</button>` +
      `<button ${first ? 'disabled' : ''} data-regpg="${state.regPage - 1}" title="Previous">‹</button>` +
      win.map((i) => i === '...' ? '<button class="gap" disabled>...</button>'
        : `<button class="${i === state.regPage ? 'active' : ''}" data-regpg="${i}">${i}</button>`).join('') +
      `<button ${lastP ? 'disabled' : ''} data-regpg="${state.regPage + 1}" title="Next">›</button>` +
      `<button ${lastP ? 'disabled' : ''} data-regpg="${pages}" title="Last page">»</button>`;
  }

  const REG_COLS = [
    ['ANC ID', (r) => r.patient.id], ['Name', (r) => r.patient.name],
    ['Age', (r) => age(r.patient.dob)], ['Date of birth', (r) => r.patient.dob || ''],
    ['Phone', (r) => r.patient.phone || ''], ['National ID', (r) => r.patient.nid || ''],
    ['Insurance', (r) => r.patient.insurance || ''],
    ['Sector', (r) => (r.patient.location || {}).sector || ''], ['Cell', (r) => (r.patient.location || {}).cell || ''],
    ['Village', (r) => (r.patient.location || {}).village || ''],
    ['Gravida', (r) => r.patient.pregnancy.gravida], ['Para', (r) => r.patient.pregnancy.para],
    ['LMP', (r) => r.patient.pregnancy.lmp || ''], ['EDD', (r) => r.edd || ''],
    ['GA', (r) => (r.ga && !r.ga.invalid ? r.ga.label : '')],
    ['Trimester', (r) => r.assess.trimester || ''],
    ['Registered', (r) => r.patient.pregnancy.registrationDate || ''],
    ['Visit Label', (r) => r.visitLabel], ['VAT Dosage', (r) => r.vatDosage], ['Ultrasound', (r) => r.ultrasoundAnswer],
    ['Visits recorded', (r) => r.visits.length],
    ['Last visit', (r) => r.visit.date], ['Next visit', (r) => r.visit.nextVisit || ''],
    ['SBP', (r) => r.visit.sbp ?? ''], ['DBP', (r) => r.visit.dbp ?? ''],
    ['Hb (g/dL)', (r) => r.hb ?? ''], ['Glucose (mg/dL)', (r) => r.glu ?? ''],
    ['MUAC (cm)', (r) => r.visit.muacCm ?? ''], ['Weight (kg)', (r) => r.visit.weightKg ?? ''],
    ['HIV tested', (r) => r.hiv ? 'Yes' : 'No'], ['Syphilis tested', (r) => r.syp ? 'Yes' : 'No'],
    ...REG_PREVENTION.map(([key, label]) => [label, (r) => regPrev(r, key).done ? 'Yes' : 'No']),
    ['Risk', (r) => L.RISK_LABELS[r.assess.riskLevel]],
    ['Risk flags', (r) => r.assess.flags.map((f) => f.label).join('; ')],
    ['Provider', (r) => (r.visit.provider && r.visit.provider.name) || ''],
  ];

  function regExportCsv() {
    const rows = regFiltered();
    const q = (s) => `"${String(s ?? '').replace(/"/g, '""')}"`;
    const csv = [REG_COLS.map((c) => q(c[0])).join(',')]
      .concat(rows.map((r) => REG_COLS.map((c) => q(c[1](r))).join(','))).join('\r\n');
    const url = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8;' }));
    const a = document.createElement('a');
    a.href = url; a.download = `ANC_register_${TODAY}.csv`;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function regExportPdf() {
    const rows = regFiltered();
    const ctor = window.jspdf && window.jspdf.jsPDF;
    if (!ctor || typeof ctor.API.autoTable !== 'function') { window.print(); return; }
    const doc = new ctor({ unit: 'pt', format: 'a4', orientation: 'landscape' });
    const W = doc.internal.pageSize.getWidth();
    doc.setFontSize(12); doc.setFont(undefined, 'bold');
    doc.text('ANC Register', 30, 32);
    doc.setFont(undefined, 'normal'); doc.setFontSize(8.5);
    doc.text(`${FACILITY} · ${rows.length} women · printed ${new Date().toLocaleDateString('en-GB')}`, 30, 46);
    const cols = ['ANC ID', 'Name', 'Age', 'Phone', 'Village', 'G/P', 'LMP', 'EDD', 'GA', 'Reg.', 'Visit label', 'Last', 'Next', 'BP', 'Hb', 'MUAC', 'VAT dosage', 'Ultrasound',
      'Iron/Folic', 'Mebend.', 'MMS', 'Calcium', 'Mosq. net', 'UTI', 'Risk'];
    doc.autoTable({
      startY: 56,
      head: [cols],
      body: rows.map((r) => [
        r.patient.id, r.patient.name, age(r.patient.dob), r.patient.phone || '',
        (r.patient.location || {}).village || '',
        gp(r.patient),
        r.patient.pregnancy.lmp || '', r.edd || '', (r.ga && !r.ga.invalid ? r.ga.label : '-'),
        r.patient.pregnancy.registrationDate || '', r.visitLabel || '',
        r.visit.date, r.visit.nextVisit || '',
        r.visit.sbp != null ? `${r.visit.sbp}/${r.visit.dbp}` : '', r.hb ?? '', r.visit.muacCm ?? '',
        r.vatDosage || '', r.ultrasoundAnswer || 'No',
        ...REG_PREVENTION.map(([key]) => regPrev(r, key).done ? 'Yes' : 'No'),
        L.RISK_LABELS[r.assess.riskLevel],
      ]),
      styles: { fontSize: 5.9, cellPadding: 2.1, lineColor: [200, 205, 212], lineWidth: 0.3 },
      headStyles: { fillColor: [27, 59, 111], textColor: 255, fontSize: 5.9 },
      alternateRowStyles: { fillColor: [249, 250, 252] },
      margin: { left: 30, right: 30 },
      didDrawPage: () => {
        doc.setFontSize(7); doc.setTextColor(120);
        doc.text(`Page ${doc.internal.getNumberOfPages()}`, W - 30, doc.internal.pageSize.getHeight() - 16, { align: 'right' });
        doc.setTextColor(0);
      },
    });
    doc.save(`ANC_register_${TODAY}.pdf`);
  }

  /* ================= HMIS MONTHLY REPORT - Rwanda HMIS section XII ================= */
  /* Data elements follow the Health Center HMIS Monthly Report form:
     "XII. Antenatal Consultations / Consultations pre-natales" (33 data elements).
     Rows 1–8 are calculated from ANC follow-up data; remaining rows use register calculations
     (the EMR does not yet capture TT, IFA, ITN, HBV, partner attendance, disability). */
  const HMIS_ROWS = [
    { n: 1,  en: 'ANC New Registrations', fr: 'CPN Nouvelles inscrites',
      calc: (c) => c.anc1.length },
    { n: 2,  en: 'ANC new registrations aged under 14 years', fr: 'CPN Grossesses chez les femmes de moins de 15 ans',
      calc: (c) => c.anc1.filter((e) => e.age != null && e.age < 14).length },
    { n: 3,  en: 'ANC new registrations aged 14-17 years', fr: 'CPN Grossesses chez les femmes de 15-17 ans',
      calc: (c) => c.anc1.filter((e) => e.age >= 14 && e.age <= 17).length },
    { n: 4,  en: 'ANC new registrations aged 18-19 years', fr: 'CPN Grossesses chez les femmes de 18-19 ans',
      calc: (c) => c.anc1.filter((e) => e.age >= 18 && e.age <= 19).length },
    { n: 5,  en: 'ANC First standard visit (Within 12 Weeks)', fr: 'CPN Première contact standard (endeans 12 semaines)',
      calc: (c) => c.anc1.filter((e) => e.gaDays != null && e.gaDays <= 84).length },
    { n: 6,  en: 'ANC 4 visit standards', fr: 'CPN femmes ayant fait 4 contacts standard',
      calc: (c) => c.seen.filter((e) => e.vs.some((v) => v.contactNo === 4)).length },
    { n: 7,  en: 'ANC 8 contacts', fr: 'CPN femmes ayant fait 8 contacts',
      calc: (c) => c.seen.filter((e) => e.vs.some((v) => v.contactNo === 8)).length },
    { n: 8,  en: 'ANC risk pregnancy detected', fr: 'CPN grossesses à haut risques dépistées',
      calc: (c) => c.seen.filter((e) => e.assess && e.assess.riskLevel >= 3).length },
    { n: 9,  en: 'Pregnant woman with previous scar referred to Hospital at last ANC (in last trimester)',
      fr: 'Femmes enceintes avec uterus cicatriciel transférées lors de la dernière CPN (dernier trimestre)',
      calc: (c) => c.pop.filter((e) => c.inM(e.preg.scarReferral)).length },
    { n: 10, en: 'ANC TT 1 given', fr: 'CPN VAT1',
      calc: (c) => c.pop.filter((e) => (e.preg.ttDoses || []).some((d) => d.no === 1 && c.inM(d.date))).length },
    { n: 11, en: 'ANC TT 2 to 5 given', fr: 'CPN VAT 2 à 5',
      calc: (c) => c.pop.filter((e) => (e.preg.ttDoses || []).some((d) => d.no >= 2 && c.inM(d.date))).length },
    { n: 12, en: 'ANC TT new registrations fully vaccinated', fr: 'CPN VAT Nouvelles inscrites complètement vaccinées',
      calc: (c) => c.pop.filter((e) => c.inM(e.preg.ttComplete)).length },
    { n: 13, en: 'ANC new registrations who received full course of Iron and Folic Acid supplements (90 tablets)',
      fr: 'CPN nouvelles inscrites qui ont reçu 90 Comprimés de Fer et Acide Folique',
      calc: (c) => c.pop.filter((e) => c.inM(e.preg.ifaFullCourse)).length },
    { n: 14, en: 'ANC Insecticide Treated Bed nets distributed', fr: "CPN Moustiquaires Imprégnées d'Insecticide distribuées",
      calc: (c) => c.pop.filter((e) => c.inM(e.preg.itnGiven)).length },
    { n: 15, en: 'ANC new registrations screened for malnutrition (MUAC)', fr: 'CPN nouvelles inscrites dépistées pour la malnutrition (MUAC)',
      calc: (c) => c.anc1.filter((e) => e.muac != null).length },
    { n: 16, en: 'ANC new registrations screened who were malnourished (MUAC < 21 cm)',
      fr: 'CPN nouvelles inscrites chez lesquelles la malnutrition est détectée (MUAC < 21 cm)',
      calc: (c) => c.anc1.filter((e) => e.muac != null && e.muac < 21).length },
    { n: 17, en: 'ANC new registrations tested for anemia', fr: "CPN nouvelles inscrites testées pour l'anémie",
      calc: (c) => c.anc1.filter((e) => e.hb != null).length },
    { n: 18, en: 'ANC new registrations with anemia (Moderate and Severe Hgb 7gr-9.9gr/dl and <7gm/dl)', fr: '',
      calc: (c) => c.anc1.filter((e) => e.hb != null && e.hb < 10).length },
    { n: 19, en: 'ANC new registrations syphilis tested', fr: 'CPN nouvelles inscrites testée pour la syphilis',
      calc: (c) => c.anc1.filter((e) => e.preg.syphilisTest && c.inM(e.preg.syphilisTest.date)).length },
    { n: 20, en: 'ANC new registrations syphilis tested positive', fr: 'CPN nouvelles inscrites testées positives pour la syphilis',
      calc: (c) => c.anc1.filter((e) => e.preg.syphilisTest && c.inM(e.preg.syphilisTest.date) && e.preg.syphilisTest.positive).length },
    { n: 21, en: 'ANC new registrations received ultrasound scan', fr: 'CPN nouvelles inscrites qui ont reçu ultrasound scan',
      calc: (c) => c.pop.filter((e) => c.inM(e.preg.ultrasound)).length },
    { n: 22, en: 'Number of pregnant women screened for HBV', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.screenDate)).length },
    { n: 23, en: 'Number of pregnant women with HBV infection defined by HBsAg-positive serological status', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.screenDate) && e.preg.hbv.positive).length },
    { n: 24, en: 'Number of HBsAg-positive pregnant women tested for confirmatory viral load', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.vlTestDate)).length },
    { n: 25, en: 'Number of HBsAg-positive pregnant women with detectable viral load', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.vlTestDate) && e.preg.hbv.vlDetectable).length },
    { n: 26, en: 'Number of pregnant women confirmed positive on viral load and eligible for antiviral treatment', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.vlTestDate) && e.preg.hbv.eligible).length },
    { n: 27, en: 'Number of pregnant women with high HBV viral loads who newly received antiviral treatment', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.hbv && c.inM(e.preg.hbv.treatStartDate)).length },
    { n: 28, en: 'Number of infants born to HBV-positive mothers', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.delivery && c.inM(e.preg.delivery.date) && e.preg.delivery.infant.hbvExposed).length },
    { n: 29, en: 'Number of infants born to HBV-positive mothers vaccinated within 24 hours', fr: '',
      calc: (c) => c.pop.filter((e) => e.preg.delivery && c.inM(e.preg.delivery.date) && e.preg.delivery.infant.hbvVaccinated24h).length },
    { n: 30, en: 'Women accompanied by their partners during antenatal consultation ANC fourth visit', fr: '',
      calc: (c) => c.seen.filter((e) => e.vs.some((v) => v.contactNo === 4 && v.partnerPresent)).length },
    { n: 31, en: 'Women accompanied by their partners during antenatal consultation ANC first visit', fr: '',
      calc: (c) => c.seen.filter((e) => e.vs.some((v) => v.contactNo === 1 && v.partnerPresent)).length },
    { n: 32, en: 'ANC new registrations who received MMS Supplement', fr: '',
      calc: (c) => c.anc1.filter((e) => c.inM(e.preg.mmsGiven)).length },
    { n: 33, en: 'Person with disabilities', fr: '',
      calc: (c) => c.seen.filter((e) => e.p.disability).length },
  ];

  let hmisDbIndicators = null;
  let hmisDbKey = '';
  const HMIS_SERVER_INDICATORS = new Set([...Array(23)].map((_, i) => i + 1).concat([30, 31, 32]));
  const HMIS_ANALYTICS_INDICATORS = new Set([1, 14, 15, 17, 19, 21, 22, 32]);
  let hmAnalyticsClients = [];
  let hmAnalyticsFilter = 'all';
  let hmAnalyticsQuery = '';
  async function loadHmisDbIndicators() {
    const [from, to] = hmisRange();
    const key = `${from}|${to}`;
    if (hmisDbIndicators && hmisDbKey === key) return hmisDbIndicators;
    const params = new URLSearchParams({ from, to });
    const res = await fetch(`api/anc_hmis_registrations.php?${params}`, { credentials: 'same-origin', cache: 'no-store' });
    const data = await res.json();
    if (!res.ok || data.status !== 'success') throw new Error(data.message || 'HMIS registration counts could not be loaded');
    hmisDbIndicators = data.indicators || {};
    hmisDbKey = key;
    return hmisDbIndicators;
  }

  function hmisRange() {
    const todayD = L.parseDate(TODAY);
    if (state.hmPeriod === 'today') return [TODAY, TODAY];
    if (state.hmPeriod === 'week') {
      const mondayOffset = (todayD.getDay() + 6) % 7;
      return [L.fmtISO(L.addDays(todayD, -mondayOffset)), TODAY];
    }
    if (state.hmPeriod === '30') return [L.fmtISO(L.addDays(todayD, -29)), TODAY];
    if (state.hmPeriod === '90') return [L.fmtISO(L.addDays(todayD, -89)), TODAY];
    if (state.hmPeriod === 'custom') {
      let a = state.hmFrom || '', b = state.hmTo || '';
      if (a && b && a > b) [a, b] = [b, a];
      return [a, b];
    }
    const m = state.hmMonth || TODAY.slice(0, 7);
    const [yy, mm] = m.split('-').map(Number);
    return [m + '-01', L.fmtISO(new Date(yy, mm, 0))];
  }
  const hmisRangeKey = () => hmisRange().join('|');
  function hmisPeriodLabel() {
    const [from, to] = hmisRange();
    const f = (iso) => iso ? new Date(iso + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '';
    if (from && to && from === to) return f(from);
    if (from && to) return `${f(from)} – ${f(to)}`;
    if (from) return 'From ' + f(from);
    if (to) return 'Until ' + f(to);
    return 'Custom range';
  }

  // Month cohort: every woman in the register, with her in-period contacts and
  // the dated service records the report counts.
  function hmisCohort(from, to) {
    const inM = (d) => !!d && (!from || String(d).slice(0, 10) >= from) && (!to || String(d).slice(0, 10) <= to);
    const pop = ANCData.patients
      .map((p) => {
        const vs = p.visits.filter((v) => inM(v.date)).sort((a, b) => a.date.localeCompare(b.date));
        const anc1 = vs.find((v) => v.contactNo === 1) || null;
        const last = vs[vs.length - 1] || null;
        const ga = anc1 ? L.gestationalAge(p.pregnancy, anc1.date) : null;
        const hbV = vs.map((v) => L.normalizeHb(v.hb)).filter(Boolean).map((h) => h.value);
        return {
          p, preg: p.pregnancy, vs, anc1,
          assess: last ? L.assessVisit(p, last, last.date) : null,
          age: anc1 && p.dob ? Math.floor((new Date(anc1.date) - new Date(p.dob)) / (365.25 * 86400000)) : null,
          gaDays: ga && !ga.invalid ? ga.days : null,
          muac: vs.map((v) => v.muacCm).find((x) => x != null) ?? null,
          hb: hbV.length ? Math.min(...hbV) : null,
        };
      });
    return { pop, seen: pop.filter((e) => e.vs.length), anc1: pop.filter((e) => e.anc1), inM, from, to };
  }

  function hmisRows() {
    const [from, to] = hmisRange();
    const c = hmisCohort(from, to);
    return HMIS_ROWS.map((r) => ({ ...r, value: HMIS_SERVER_INDICATORS.has(r.n)
      ? (hmisDbIndicators && hmisDbKey === `${from}|${to}` ? hmisIndicatorText(hmisDbIndicators[r.n]) : null)
      : r.calc(c) }));
  }
  function hmisIndicatorText(value) {
    if (value && typeof value === 'object') return `${Number(value.rows || 0)} rows / ${Number(value.patients || 0)} patients`;
    return Number(value || 0);
  }

  function renderHMISReport() {
    const rep = $('#hm-report');
    if (!rep) return;
    const opt = (v, l, cur) => `<option value="${v}" ${cur === v ? 'selected' : ''}>${l}</option>`;

    // month options - every month with recorded activity, newest first
    const months = availableMonths().slice().reverse();
    if (!state.hmMonth || !months.includes(state.hmMonth)) state.hmMonth = months[0] || TODAY.slice(0, 7);
    $('#hm-month').innerHTML = months.map((m) =>
      `<option value="${m}" ${m === state.hmMonth ? 'selected' : ''}>${monthLabel(m)}</option>`).join('');
    $('#hm-period').innerHTML = opt('month', 'Period: Monthly', state.hmPeriod) +
      opt('today', 'Period: Today', state.hmPeriod) + opt('week', 'Period: This week', state.hmPeriod) +
      opt('30', 'Period: Last 30 days', state.hmPeriod) + opt('90', 'Period: Last 90 days', state.hmPeriod) +
      opt('custom', 'Period: Custom range', state.hmPeriod);
    const customPeriod = state.hmPeriod === 'custom';
    $('#hm-month').style.display = state.hmPeriod === 'month' ? '' : 'none';
    $('#hm-from').style.display = customPeriod ? '' : 'none';
    $('#hm-to').style.display = customPeriod ? '' : 'none';
    $('#hm-apply').style.display = customPeriod ? '' : 'none';
    if (customPeriod) {
      if ($('#hm-from').value !== state.hmFrom) $('#hm-from').value = state.hmFrom;
      if ($('#hm-to').value !== state.hmTo) $('#hm-to').value = state.hmTo;
    }

    const rows = hmisRows();
    const periodLabel = hmisPeriodLabel();

    rep.innerHTML = `
      <div class="hm-sheet">
        <div class="hm-head">
          <span>HMIS</span>
          <b>Health Center HMIS Monthly Report</b>
          <span>${new Date().toLocaleDateString('en-GB')}</span>
        </div>
        <div class="hm-title">XII. Antenatal Consultations/ Consultations pre-natales</div>
        <div class="hm-meta">
          <span><b>Facility:</b> ${esc(FACILITY)}</span>
          <span><b>Reporting period:</b> ${periodLabel}</span>
          <span><b>Prepared by:</b> ${esc(USER.name)}${USER.role ? ' - ' + esc(USER.role) : ''}</span>
        </div>
        <table class="hm-table">
          <thead><tr><th style="width:34px;">#</th><th>Data element</th><th style="width:190px;">Number</th></tr></thead>
          <tbody>
            ${rows.map((r) => `
              <tr>
                <td class="hm-n">${r.n}</td>
                <td class="hm-el">${esc(r.en)}${r.fr ? ` / <i>${esc(r.fr)}</i>` : ''}</td>
                <td class="hm-val">${HMIS_ANALYTICS_INDICATORS.has(r.n)
                  ? `<button type="button" class="hm-indicator-open" data-hm-client-list="${r.n}" data-hmis-row="${r.n}" title="Open client analysis">${r.value == null ? '…' : r.value}</button>`
                  : `<b data-hmis-row="${r.n}">${r.value == null ? '…' : r.value}</b>`}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>`;
    injectIcons(rep);
    const requestedHmisKey = hmisRangeKey();
    loadHmisDbIndicators().then((indicators) => {
      if (hmisDbKey !== requestedHmisKey || hmisRangeKey() !== requestedHmisKey) return;
      HMIS_ROWS.filter((r) => HMIS_SERVER_INDICATORS.has(r.n)).forEach((r) => {
        const cell = rep.querySelector(`[data-hmis-row="${r.n}"]`);
        if (cell) cell.textContent = hmisIndicatorText(indicators[r.n]);
      });
    }).catch((err) => {
      console.error(err);
      if (hmisRangeKey() === requestedHmisKey && rep.isConnected) {
        HMIS_ROWS.filter((r) => HMIS_SERVER_INDICATORS.has(r.n)).forEach((r) => {
          const cell = rep.querySelector(`[data-hmis-row="${r.n}"]`);
          if (cell) cell.textContent = 'Unavailable';
        });
        rep.insertAdjacentHTML('beforeend', `<p class="hm-note">Registration indicators could not be loaded: ${esc(err.message)}</p>`);
      }
    });
    renderHmisAnalyticsSummary();
  }

  async function renderHmisAnalyticsSummary() {
    const host = $('#hm-analytics-summary');
    const errHost = $('#hm-analytics-error');
    if (!host) return;
    const [from, to] = hmisRange();
    const params = new URLSearchParams({ from, to, mode: 'summary' });
    try {
      const res = await fetch(`api/anc_hmis_analytics.php?${params}`, { credentials: 'same-origin', cache: 'no-store' });
      const data = await res.json();
      if (!res.ok || data.status !== 'success') throw new Error(data.message || 'Analytics could not be loaded');
      if (hmisRangeKey() !== `${data.from}|${data.to}`) return;
      errHost.textContent = '';
      $('#hm-analytics-period-label').textContent = hmisPeriodLabel();
      host.innerHTML = data.comparisons.map((c) => {
        const coverage = c.cohortClients ? Math.round(c.matchedClients / c.cohortClients * 100) : 0;
        return `<button type="button" class="hm-analytics-card ${c.missingClients ? 'needs-review' : 'is-covered'}" data-hm-client-list="${c.indicator}">
        <span class="hm-a-kicker">INDICATOR ${c.indicator}</span><span class="hm-a-label">${esc(c.label)}</span>
        <span class="hm-a-counts"><b>${c.indicatorCount}</b><em>vs Indicator 1</em><b>${c.indicator1Count}</b></span>
        <span class="hm-a-track" aria-label="${coverage}% of First Visit clients matched"><i style="width:${coverage}%"></i></span>
        <span class="hm-a-meta"><span>${c.matchedClients} / ${c.cohortClients} clients · ${coverage}%</span><span class="hm-a-gap">${c.missingClients} missing</span></span>
      </button>`;
      }).join('');
    } catch (err) {
      errHost.textContent = err.message;
      host.innerHTML = '<span class="hm-analytics-loading">Analytics unavailable.</span>';
    }
  }

  async function openHmisClientAnalysis(indicator) {
    const modal = $('#hm-client-analytics');
    const title = $('#hm-client-title');
    const subtitle = $('#hm-client-subtitle');
    const summary = $('#hm-client-summary');
    if (!modal) return;
    modal.hidden = false;
    $('#hm-client-body').innerHTML = '<tr><td colspan="6">Loading clients…</td></tr>';
    hmAnalyticsFilter = 'all';
    hmAnalyticsQuery = '';
    $('#hm-client-query').value = '';
    $$('#hm-client-analytics [data-hm-client-filter]').forEach((b) => b.classList.toggle('active', b.dataset.hmClientFilter === 'all'));
    try {
      const [from, to] = hmisRange();
      const params = new URLSearchParams({ from, to, indicator: String(indicator) });
      const res = await fetch(`api/anc_hmis_analytics.php?${params}`, { credentials: 'same-origin', cache: 'no-store' });
      const data = await res.json();
      if (!res.ok || data.status !== 'success') throw new Error(data.message || 'Client analysis could not be loaded');
      const comp = data.comparisons.find((c) => Number(c.indicator) === Number(indicator));
      title.textContent = indicator === 1 ? 'Indicator 1 · First Visit cohort' : `Indicator ${indicator} · ${comp ? comp.label : ''}`;
      subtitle.textContent = `Reporting period: ${hmisPeriodLabel()}`;
      hmAnalyticsClients = data.clients || [];
      const matched = hmAnalyticsClients.filter((c) => c.matched).length;
      const missing = hmAnalyticsClients.length - matched;
      const coverage = hmAnalyticsClients.length ? Math.round(matched / hmAnalyticsClients.length * 100) : 0;
      summary.innerHTML = `<div class="hm-client-stat"><span>First Visit cohort</span><b>${hmAnalyticsClients.length}</b><small>Unique clients · Indicator 1: ${data.indicator1Count}</small></div>
        <div class="hm-client-stat"><span>Indicator met</span><b>${matched}</b><small>${coverage}% client coverage</small></div>
        <div class="hm-client-stat stat-gap"><span>Needs review</span><b>${missing}</b><small>Clients without matching evidence</small></div>`;
      renderHmisClientRows();
    } catch (err) {
      $('#hm-client-body').innerHTML = `<tr><td colspan="6">${esc(err.message)}</td></tr>`;
    }
  }

  function renderHmisClientRows() {
    const query = hmAnalyticsQuery.trim().toLowerCase();
    const counts = {
      all: hmAnalyticsClients.length,
      missing: hmAnalyticsClients.filter((c) => !c.matched).length,
      matched: hmAnalyticsClients.filter((c) => c.matched).length,
    };
    Object.entries(counts).forEach(([key, n]) => {
      const el = $(`[data-hm-filter-count="${key}"]`); if (el) el.textContent = n;
    });
    const rows = hmAnalyticsClients.filter((c) => (hmAnalyticsFilter === 'all' || (hmAnalyticsFilter === 'missing' ? !c.matched : c.matched)) &&
      (!query || `${c.name} ${c.patientId} ${c.phone} ${c.detail}`.toLowerCase().includes(query)))
      .sort((a, b) => Number(a.matched) - Number(b.matched) || String(a.name || '').localeCompare(String(b.name || '')));
    const resultCount = $('#hm-client-result-count');
    if (resultCount) {
      const filterLabel = hmAnalyticsFilter === 'all' ? 'clients' : hmAnalyticsFilter === 'missing' ? 'clients needing review' : 'clients meeting the indicator';
      resultCount.textContent = query ? `Showing ${rows.length} of ${counts[hmAnalyticsFilter]} ${filterLabel}` : `Showing ${rows.length} ${filterLabel}`;
    }
    $('#hm-client-body').innerHTML = rows.length ? rows.map((c) => `<tr>
      <td><span class="hm-client-name">${esc(c.name || 'Unknown client')}</span><span class="hm-client-id">ID ${esc(c.patientId || '—')}</span></td>
      <td class="hm-client-phone">${c.phone ? `<a href="tel:${encodeURIComponent(c.phone)}">${esc(c.phone)}</a>` : '—'}</td>
      <td class="hm-client-date">${esc(c.followupDate || '—')}</td>
      <td class="hm-client-evidence">${esc(c.detail || 'No indicator detail available')}</td>
      <td><span class="hm-client-status ${c.matched ? 'met' : 'missing'}">${c.matched ? 'Met' : 'Needs review'}</span></td>
      <td><a class="hm-client-open" href="../cpn/cpn.php?service=2&amp;client_id=${encodeURIComponent(c.patientId)}">Open record</a></td></tr>`).join('')
      : `<tr><td class="hm-client-empty" colspan="6">${query ? 'No clients match your search. Try another name, ID, phone, or finding.' : 'No clients match this filter.'}</td></tr>`;
  }

  document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-hm-client-list]');
    if (open) { openHmisClientAnalysis(Number(open.dataset.hmClientList)); return; }
    const filter = e.target.closest('[data-hm-client-filter]');
    if (filter) {
      hmAnalyticsFilter = filter.dataset.hmClientFilter;
      $$('#hm-client-analytics [data-hm-client-filter]').forEach((b) => b.classList.toggle('active', b === filter));
      renderHmisClientRows(); return;
    }
    if (e.target.id === 'hm-client-query') return;
    if (e.target.closest('[data-hm-close]') || e.target.id === 'hm-client-analytics') $('#hm-client-analytics').hidden = true;
  });
  document.addEventListener('input', (e) => {
    if (e.target.id === 'hm-client-query') { hmAnalyticsQuery = e.target.value; renderHmisClientRows(); }
  });

  async function hmisPdf() {
    try { await loadHmisDbIndicators(); } catch (err) { notify(err.message, 'danger'); return; }
    const rows = hmisRows();
    const period = hmisPeriodLabel();
    const fac = FACILITY;
    const jsPDFctor = window.jspdf && window.jspdf.jsPDF;
    if (!jsPDFctor || typeof jsPDFctor.API.autoTable !== 'function') { window.print(); return; }

    const doc = new jsPDFctor({ unit: 'pt', format: 'a4' });
    const W = doc.internal.pageSize.getWidth();
    doc.setFontSize(8); doc.setTextColor(110);
    doc.text('HMIS', 40, 32);
    doc.text('Health Center HMIS Monthly Report', W / 2, 32, { align: 'center' });
    doc.text(new Date().toLocaleDateString('en-GB'), W - 40, 32, { align: 'right' });
    doc.setFontSize(11); doc.setTextColor(0);
    doc.setFont(undefined, 'bold');
    doc.text('XII. Antenatal Consultations/ Consultations pre-natales', 40, 54);
    doc.setFont(undefined, 'normal'); doc.setFontSize(9);
    const preparedBy = USER.name + (USER.role ? ' - ' + USER.role : '');
    doc.text(`Facility: ${fac}     Reporting period: ${period}     Prepared by: ${preparedBy}`, 40, 70);

    doc.autoTable({
      startY: 80,
      head: [['#', 'Data element', 'Number']],
      body: rows.map((r) => [r.n, r.en + (r.fr ? ' / ' + r.fr : ''), r.value == null ? '' : String(r.value)]),
      styles: { fontSize: 7.5, cellPadding: 3, lineColor: [0, 0, 0], lineWidth: 0.4, textColor: [0, 0, 0] },
      headStyles: { fillColor: [27, 59, 111], textColor: 255, fontStyle: 'bold', halign: 'left' },
      columnStyles: { 0: { cellWidth: 22, halign: 'center' }, 2: { cellWidth: 120, halign: 'center', fontStyle: 'bold' } },
      theme: 'grid',
      margin: { left: 40, right: 40 },
      didDrawPage: () => {
        const pg = doc.internal.getNumberOfPages();
        doc.setFontSize(7.5); doc.setTextColor(110);
        doc.text(`Page ${pg}`, W - 40, doc.internal.pageSize.getHeight() - 20, { align: 'right' });
      },
    });
    doc.save(`HMIS_ANC_${period.replace(/[^0-9A-Za-z]+/g, '-').replace(/^-+|-+$/g, '')}_${fac.replace(/\s+/g, '-')}.pdf`);
  }

  function kpiGo(target) {
    if (target === 'edd') { state.delMonth = state.delMonth || TODAY.slice(0, 7); renderDash(); $('#da-del-panel').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    if (target === 'compliance') {
      const el = $('#da-reg-body');   // compliance trend lives in Registrations & completeness
      if (el) el.closest('.insight').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (target === 'register') { state.wlScope = 'actions'; state.actFilter = 'all'; }
    if (target === 'highrisk') { state.wlScope = 'today'; state.tri = 'high'; }
    if (target === 'today') { state.wlScope = 'today'; state.tri = 'all'; }
    if (target === 'anc1') { state.wlScope = 'today'; state.tri = 'all'; }
    if (target === 'overdue') { state.wlScope = 'actions'; state.actFilter = 'overdue'; }
    if (target === 'labs') { state.wlScope = 'actions'; state.actFilter = 'labs'; }
    state.pageNo = 1; state.actPage = 1;
    show('worklist');
  }

  /* ================= APPOINTMENTS PAGE ================= */
  /* An appointment = the next_visit on a woman's latest contact. One row per
     woman with a booked date; rescheduling writes back through the API. */

  function apptRows() {
    return registerRows()
      .filter((r) => r.visit.nextVisit)
      .map((r) => ({ ...r, dte: L.daysBetween(L.parseDate(TODAY), L.parseDate(r.visit.nextVisit)) }))
      .sort((a, b) => a.visit.nextVisit.localeCompare(b.visit.nextVisit) ||
                      b.assess.riskLevel - a.assess.riskLevel ||
                      a.patient.name.localeCompare(b.patient.name));
  }

  function apFiltered(rows) {
    let out = rows;
    if (state.apRisk !== 'all') {
      const n = Number(state.apRisk);
      out = out.filter((r) => n === 0 ? r.assess.riskLevel <= 1 : r.assess.riskLevel >= n);
    }
    if (state.apSearch) {
      const q = state.apSearch.toLowerCase().replace(/\s/g, '');
      out = out.filter((r) =>
        (r.patient.name + r.patient.id + (r.patient.phone || ''))
          .toLowerCase().replace(/\s/g, '').includes(q));
    }
    return out;
  }

  const apDayLabel = (isoStr, dte) => {
    const d = L.parseDate(isoStr).toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
    if (dte < 0)  return `${d} · missed`;
    if (dte === 0) return `${d} · today`;
    if (dte === 1) return `${d} · tomorrow`;
    return `${d} · in ${dte} days`;
  };

  /** How many appointments are already booked on a date (whole register). */
  function apLoadOn(iso) {
    let n = 0;
    apptRows().forEach((r) => { if (r.visit.nextVisit === iso) n++; });
    return n;
  }

  function renderAppts() {
    if (!$('#page-appts')) return;
    $('#ap-date').textContent = new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

    if (!state.apMonth) state.apMonth = TODAY.slice(0, 7);
    if (!state.apSel) state.apSel = TODAY;

    const all = apptRows();
    const rows = apFiltered(all);

    // index by date
    const byDate = new Map();
    rows.forEach((r) => {
      if (!byDate.has(r.visit.nextVisit)) byDate.set(r.visit.nextVisit, []);
      byDate.get(r.visit.nextVisit).push(r);
    });
    const overdueAll = rows.filter((r) => r.dte < 0);
    const weekAll = rows.filter((r) => r.dte >= 0 && r.dte <= 6);
    const todayList = byDate.get(TODAY) || [];

    /* ---- insight cards. Whole register, untouched by search/filter, so the
       numbers a supervisor quotes stay stable while the nurse filters. ---- */
    const ovAll = all.filter((r) => r.dte < 0);
    const wkAll = all.filter((r) => r.dte >= 0 && r.dte <= 6);
    const wkHigh = wkAll.filter((r) => r.assess.riskLevel >= 3).length;
    const monthAppts = all.filter((r) => r.visit.nextVisit.slice(0, 7) === state.apMonth);
    let busyDay = null, busyN = 0;                        // rows are date-sorted -> first max = earliest
    const mCount = new Map();
    monthAppts.forEach((r) => mCount.set(r.visit.nextVisit, (mCount.get(r.visit.nextVisit) || 0) + 1));
    mCount.forEach((n, d) => { if (n > busyN) { busyN = n; busyDay = d; } });
    const worstOver = ovAll.length ? Math.max(...ovAll.map((r) => -r.dte)) : 0;

    const tab = (cls, ic, label, value, tipTxt, go, active) => `
      <div class="disease-tab${cls ? ' ' + cls : ''}${active ? ' active' : ''}" data-apkpi="${go}" title="${esc(tipTxt)}">
        <span data-ic="${ic}"></span> ${label} <span class="count">${value}</span>
      </div>`;
    $('#ap-stats').innerHTML =
      tab('', 'calendar', 'Booked in ' + monthLabel(state.apMonth).split(' ')[0], monthAppts.length,
        monthAppts.length ? `Booked across ${mCount.size} clinic days this month` : 'No appointments this month', 'month', false) +
      tab('risk', 'alert', 'Overdue', ovAll.length,
        ovAll.length ? `Longest wait is ${worstOver} days, trace these women first` : 'No missed appointments', 'overdue', state.apSel === 'overdue') +
      tab('', 'clock', 'Next 7 days', wkAll.length,
        wkHigh ? `${wkHigh} of them are high risk` : 'None of them high-risk', 'week', state.apSel === 'week') +
      tab('', 'trend', busyDay ? 'Busiest: ' + fmtDate(busyDay) : 'Busiest day', busyDay ? busyN : '-',
        busyDay ? `${busyN} women expected on ${fmtDate(busyDay)}, plan staffing` : 'Nothing booked this month', busyDay ? 'day:' + busyDay : 'month', busyDay && state.apSel === busyDay);

    // header chips
    $('#ap-chip-overdue .pill-count').textContent = overdueAll.length;
    $('#ap-chip-today .pill-count').textContent = todayList.length;
    $('#ap-chip-overdue').classList.toggle('active', state.apSel === 'overdue');
    $('#ap-chip-today').classList.toggle('active', state.apSel === TODAY);

    // risk select
    const opt = (v, l) => `<option value="${v}" ${state.apRisk === v ? 'selected' : ''}>${l}</option>`;
    $('#ap-risk').innerHTML = opt('all', 'Risk: All') + opt('3', 'High only') + opt('2', 'Moderate +') + opt('0', 'Low / watch');
    $('#ap-sub').textContent = rows.length === all.length
      ? `${all.length} booked appointment(s) · click a day or a card`
      : `${rows.length} of ${all.length} appointment(s) match the current filter`;

    /* ---- month grid, Monday first ---- */
    const [yy, mm] = state.apMonth.split('-').map(Number);
    $('#ap-month-label').textContent = monthLabel(state.apMonth);
    const first = new Date(yy, mm - 1, 1);
    const dim = new Date(yy, mm, 0).getDate();
    const lead = (first.getDay() + 6) % 7;              // Mon=0 ... Sun=6
    const weeks = Math.ceil((lead + dim) / 7);

    let grid = '<div class="ap-cal-grid">' +
      ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((d) => `<div class="ap-dow">${d}</div>`).join('');
    for (let i = 0; i < weeks * 7; i++) {
      const dayNum = i - lead + 1;
      const weekend = i % 7 >= 5;
      if (dayNum < 1 || dayNum > dim) { grid += `<div class="ap-cell-day out${weekend ? ' we' : ''}"></div>`; continue; }
      const iso = `${yy}-${String(mm).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;
      const list = byDate.get(iso) || [];
      const n = list.length;
      const late = iso < TODAY && n > 0;
      const busy = n > 20;                               // highly busy threshold
      const anyHigh = list.some((r) => r.assess.riskLevel >= 3);
      const cls = ['ap-cell-day'];
      if (weekend) cls.push('we');
      if (busy) cls.push('busy');
      if (iso === TODAY) cls.push('today');
      if (iso === state.apSel) cls.push('sel');
      const tip = n
        ? (busy ? 'Highly busy: ' : '') + `${n} booked: ` + list.slice(0, 6).map((r) => r.patient.name + (r.assess.riskLevel >= 3 ? ' (high risk)' : '')).join(', ') + (n > 6 ? ` +${n - 6} more` : '')
        : '';
      grid += `<div class="${cls.join(' ')}" data-apday="${iso}"${tip ? ` title="${esc(tip)}"` : ''}>
        <div class="ap-cell-top"><span class="dnum">${dayNum}</span>
          ${anyHigh ? '<span class="ap-hidot"></span>' : ''}
          ${n ? `<span class="ap-cnt ${late ? 'late' : iso === TODAY ? 'now' : busy ? 'hot' : ''}">${n}</span>` : ''}</div>
      </div>`;
    }
    grid += '</div>';
    $('#ap-cal').innerHTML = grid;

    /* ---- selected list: one day, all overdue, or the coming week ---- */
    const byUrgency = (a, b) => a.dte - b.dte || b.assess.riskLevel - a.assess.riskLevel || a.patient.name.localeCompare(b.patient.name);
    let list, title;
    if (state.apSel === 'overdue') {
      list = overdueAll.slice().sort(byUrgency);
      title = `All overdue appointments · ${list.length}, most overdue first`;
    } else if (state.apSel === 'week') {
      list = weekAll.slice().sort(byUrgency);
      title = `Next 7 days · ${list.length} appointment(s), soonest first`;
    } else {
      list = (byDate.get(state.apSel) || []).slice()
        .sort((a, b) => b.assess.riskLevel - a.assess.riskLevel || a.patient.name.localeCompare(b.patient.name));
      const dte = L.daysBetween(L.parseDate(TODAY), L.parseDate(state.apSel));
      title = apDayLabel(state.apSel, dte) + ` · ${list.length} appointment(s)`;
    }
    const selDte = state.apSel === 'overdue' ? -1
      : state.apSel === 'week' ? 1
      : L.daysBetween(L.parseDate(TODAY), L.parseDate(state.apSel));
    $('#ap-day-title').textContent = title;
    $('#ap-day-title').className = 'ap-day-head ' + (selDte < 0 ? 'late' : selDte === 0 ? 'now' : '');

    const per = 5;
    const pages = Math.max(1, Math.ceil(list.length / per));
    if (state.apPage > pages) state.apPage = pages;
    if (state.apPage < 1) state.apPage = 1;
    const slice = list.slice((state.apPage - 1) * per, state.apPage * per);

    const aggregate = state.apSel === 'overdue' || state.apSel === 'week';
    $('#ap-list').innerHTML = slice.length ? slice.map((r) => {
      const p = r.patient, v = r.visit, a = r.assess;
      const ini = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
      const when = aggregate ? fmtDate(v.nextVisit) + ' · ' : '';
      const status = r.dte < 0
        ? `<span class="badge danger">${when}Overdue ${-r.dte}d</span>`
        : r.dte === 0 ? `<span class="badge success">${when}Today</span>`
        : `<span class="badge gray">${when}in ${r.dte}d</span>`;
      const gaTxt = a.ga && !a.ga.invalid ? `${a.ga.label} · ${TRI_LABEL[a.trimester] || ''}` : 'GA unknown';
      return `
        <div class="ap-row" data-apid="${p.id}">
          <div class="ap-row-top">
            <div class="pat" data-pid="${p.id}" style="cursor:pointer;">
              <div class="ava">${ini}</div>
              <div class="info"><div class="name">${esc(p.name)}</div><div class="id">${p.id} · ${esc(p.phone || 'no phone')}</div></div>
            </div>
            <div class="ap-row-badges">${riskBadge(a.riskLevel)}${status}</div>
          </div>
          <div class="ap-row-sub">Contact ${(v.contactNo || 0) + 1} expected · ${gaTxt}</div>
          <div class="ap-resched" data-appt="${p.id}">
            <button class="btn" data-fuopen="${p.id}" title="Call, SMS, or CHW referral">${svgIcon('phone', 12)} Follow-up</button>
            <button class="btn" data-apedit="${p.id}">${svgIcon('calendar', 12)} Reschedule</button>
          </div>
        </div>`;
    }).join('') : `<div class="ap-empty">${
      state.apSel === 'overdue' ? 'No overdue appointments - the register is fully up to date.'
      : state.apSel === 'week' ? 'Nothing booked in the next 7 days.'
      : selDte < 0 ? 'No appointments were booked for this day.'
      : 'No appointments booked yet - this day has free capacity.'}</div>`;

    $('#ap-pageinfo').textContent = list.length
      ? `Showing ${(state.apPage - 1) * per + 1}-${Math.min(state.apPage * per, list.length)} of ${list.length}`
      : 'No results';
    const win = [];
    for (let i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - state.apPage) <= 2) win.push(i);
      else if (win[win.length - 1] !== '...') win.push('...');
    }
    $('#ap-pager').innerHTML =
      `<button ${state.apPage === 1 ? 'disabled' : ''} data-appg="${state.apPage - 1}">‹</button>` +
      win.map((i) => i === '...' ? '<button class="gap" disabled>...</button>'
        : `<button class="${i === state.apPage ? 'active' : ''}" data-appg="${i}">${i}</button>`).join('') +
      `<button ${state.apPage === pages ? 'disabled' : ''} data-appg="${state.apPage + 1}">›</button>`;

    const due = all.filter((r) => r.dte <= 0).length;
    $('#nav-count-appts') && ($('#nav-count-appts').textContent = due);
    injectIcons($('#page-appts'));
  }

  /** Live hint under the reschedule picker: that day's load + Sunday warning. */
  function apHintFor(iso) {
    const el = $('#ap-loadhint');
    if (!el) return;
    if (!iso) { el.textContent = ''; return; }
    const d = L.parseDate(iso);
    const sunday = d.getDay() === 0;
    const n = apLoadOn(iso);
    const day = d.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'short' });
    let txt = `${day}: ` + (n === 0 ? 'no other appointment - quiet day' : `${n} already booked that day`);
    if (sunday) txt += ' · Sunday - is the clinic open?';
    el.textContent = txt;
    el.className = 'ap-loadhint' + (sunday || n >= 5 ? ' warn' : '');
  }

  /** Swap a row's Reschedule button for a date picker with smart suggestions:
      +1w / +2w keep the contact rhythm; the third chip is the quietest
      non-Sunday in the coming 4 weeks, to spread clinic load. */
  function apOpenEditor(pid) {
    const host = $(`#page-appts .ap-resched[data-appt="${pid}"]`);
    if (!host) return;
    const row = apptRows().find((r) => r.patient.id === pid);
    const current = row ? row.visit.nextVisit : TODAY;

    const base = L.parseDate(current > TODAY ? current : TODAY);
    const cands = [L.fmtISO(L.addDays(base, 7)), L.fmtISO(L.addDays(base, 14))];
    let quiet = null, quietN = Infinity;
    for (let i = 1; i <= 28; i++) {
      const d = L.addDays(L.parseDate(TODAY), i);
      if (d.getDay() === 0) continue;                     // skip Sundays
      const iso = L.fmtISO(d);
      const n = apLoadOn(iso);
      if (n < quietN) { quietN = n; quiet = iso; }
      if (n === 0) break;                                 // an empty day can't be beaten
    }
    if (quiet && !cands.includes(quiet)) cands.push(quiet);

    const chips = [...new Set(cands)].map((iso) => {
      const n = apLoadOn(iso);
      const lbl = L.parseDate(iso).toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
      return `<button class="ap-chip" data-apdate="${iso}">${lbl} · ${n === 0 ? 'free' : n + ' booked'}${iso === quiet ? ' · quietest' : ''}</button>`;
    }).join('');

    host.innerHTML = `
      <input type="date" id="ap-newdate" value="${current}" min="${TODAY}" class="filter-chip" style="padding:6px 8px;"/>
      <button class="btn primary" data-apsave="${pid}">Save</button>
      <button class="btn" data-apcancel="1">Cancel</button>
      <div class="ap-sugg"><span class="lbl">Suggested</span>${chips}<span class="ap-loadhint" id="ap-loadhint"></span></div>`;
    $('#ap-newdate').addEventListener('input', (e) => apHintFor(e.target.value));
    apHintFor(current);
    $('#ap-newdate').focus();
  }

  /* ================= navigation & events ================= */

  /* MEDISOFT 6 Oct: one page per job. window.ANC_VIEW names the section this page owns (dash · appts · hmis);
     any other section is a navigation. The worklist is the native care/worklist.php?service=2 — the state the
     reference would have set (scope / pill / action filter) travels as a #hash hint it understands. */
  const VIEW = window.ANC_VIEW || 'dash';
  const PAGE_URL = { dash: 'anc-dashboard.php', appts: 'anc-appointments.php', hmis: 'anc-reports.php', worklist: 'worklist.php?service=2' };
  function worklistHint() {
    if (state.wlScope === 'actions') return 'attention' + (state.actFilter && state.actFilter !== 'all' ? '-' + state.actFilter : '');
    return 'queue' + (state.tri && state.tri !== 'all' ? '-' + state.tri : '');
  }
  function goTo(page, hint) { window.location.href = PAGE_URL[page] + (hint ? '#' + hint : ''); }
  function show(page) {
    if (page !== VIEW) { goTo(page, page === 'worklist' ? worklistHint() : ''); return; }
    state.page = page;
    $$('.page').forEach((p) => p.classList.toggle('active', p.id === 'page-' + page));
    const crumb = $('#crumb-page'); if (crumb) crumb.textContent = { dash: 'Dashboard', worklist: 'Worklist', hmis: 'Reports & Register', appts: 'Appointments' }[page];
    if (page === 'dash') renderDash();
    if (page === 'worklist') renderWorklist();
    if (page === 'hmis') { renderHMISReport(); injectIcons($('#page-hmis')); }
    if (page === 'appts') renderAppts();
  }

  document.addEventListener('click', (e) => {
    hideTip();
    if (e.target.closest('a[href]')) return;   /* MEDISOFT: Open care / Open record / Open ANC record are plain links */
    const nav = e.target.closest('.nav-item[data-page]');
    if (nav) return show(nav.dataset.page);
    const goto = e.target.closest('[data-goto]');
    if (goto) return show(goto.dataset.goto);

    const dv = e.target.closest('#da-del-toggle .status-tab');
    if (dv) { state.delView = dv.dataset.delview; return renderDash(); }

    const dm = e.target.closest('[data-delmonth]');
    if (dm) { state.delMonth = state.delMonth === dm.dataset.delmonth ? null : dm.dataset.delmonth; return renderDash(); }

    if (e.target.closest('.tt-close')) { closeDelPopover(); return; }
    const dday = e.target.closest('[data-dday]');
    if (dday) { showDelPopover(dday); return; }
    if (!e.target.closest('.tlx-pinned')) closeDelPopover();

    const wf = e.target.closest('[data-wlflag]');   // Auto-flagged rows drill into the matching list
    if (wf) {
      const k = wf.dataset.wlflag;
      if (k === 'severe') {
        state.wlScope = 'today'; state.tri = 'high'; state.cohort = 'all'; state.pageNo = 1;
      } else {
        state.wlScope = 'actions'; state.actFilter = k; state.actPage = 1;
      }
      return show('worklist');
    }
    const ws = e.target.closest('[data-wlscope]');
    if (ws) { state.wlScope = ws.dataset.wlscope; return renderWorklist(); }
    const af = e.target.closest('[data-actfilter]');
    if (af) {
      const f = af.dataset.actfilter;
      state.actFilter = (state.actFilter === f && (f.startsWith('risk_') || f === 'labs' || f === 'overdue')) ? 'all' : f; // re-click a card to clear
      state.actPage = 1;
      return renderWorklist();
    }
    const apg = e.target.closest('#wl-act-pager button[data-actpg]');
    if (apg && !apg.disabled) { state.actPage = Number(apg.dataset.actpg); return renderWorklist(); }
    if (e.target.closest('#wl-act-risk-btn')) { $('#wl-act-risk-dd').classList.toggle('open'); return; }
    const ri = e.target.closest('#wl-act-risk-dd .dropdown-item');
    if (ri) { state.actRisk = ri.dataset.riskval; state.actPage = 1; renderWorklist(); $('#wl-act-risk-dd').classList.remove('open'); return; }
    if (!e.target.closest('#wl-act-risk-wrap')) $('#wl-act-risk-dd') && $('#wl-act-risk-dd').classList.remove('open');

    const ac = e.target.closest('[data-actclear]');
    if (ac) {
      const k = ac.dataset.actclear;
      if (k === 'all') {
        Object.assign(state, { actFilter: 'all', actSearch: '', actTri: 'all', actRisk: 'all', actEdd: 'all', actSort: 'priority' });
        $('#wl-act-search').value = '';
      }
      else if (k === 'filter') state.actFilter = 'all';
      else if (k === 'search') { state.actSearch = ''; $('#wl-act-search').value = ''; }
      else if (k === 'tri') state.actTri = 'all';
      else if (k === 'risk') state.actRisk = 'all';
      else if (k === 'edd') state.actEdd = 'all';
      else if (k === 'sort') state.actSort = 'priority';
      state.actPage = 1;
      return renderWorklist();
    }

    const tri = e.target.closest('#wl-tri-tabs .disease-tab');
    if (tri) { state.tri = (state.tri === tri.dataset.tri) ? 'all' : tri.dataset.tri; state.pageNo = 1; return renderWorklist(); }
    const coh = e.target.closest('#wl-cohorts .status-tab');
    if (coh) { state.cohort = coh.dataset.cohort; state.pageNo = 1; return renderWorklist(); }
    const pg = e.target.closest('#wl-pager button[data-pg]');
    if (pg && !pg.disabled) { state.pageNo = Number(pg.dataset.pg); return renderWorklist(); }

    /* ---- follow-up writes: the server is the source of truth ----
       Each handler disables its button, awaits the API, then folds the action
       the server returns back into the local maps. Nothing is shown as saved
       until it actually is. */

    const mfuSave = e.target.closest('#mfu-save');
    if (mfuSave) {
      const pid = mfuSave.dataset.fupid;
      const note = $('#mfu-note').value.trim();
      submit(mfuSave, () => ANCApi.addFollowup(pid, $('#mfu-type').value, $('#mfu-outcome').value, note))
        .then((res) => {
          recordAction(pid, res.action);
          $('#mfu-note').value = '';
          renderFuLog(pid);
        });
      return;
    }
    const chwAssign = e.target.closest('#mfu-chw-assign');
    if (chwAssign) {
      const pid = chwAssign.dataset.fupid;
      const chw = $('#mfu-chw-sel').value.trim(), note = $('#mfu-chw-note').value.trim();
      if (!chw) { $('#mfu-chw-sel').focus(); return; }   /* MEDISOFT */
      submit(chwAssign, () => ANCApi.assignChw(pid, chw, note))
        .then((res) => {
          fuAssign.set(pid, res.assignment);
          recordAction(pid, res.action);
          renderChwCard(pid);
          renderFuLog(pid);
        });
      return;
    }
    const chwClose = e.target.closest('#mfu-chw-close');
    if (chwClose) {
      const pid = chwClose.dataset.fupid;
      submit(chwClose, () => ANCApi.closeChw(pid))
        .then((res) => {
          fuAssign.delete(pid);
          recordAction(pid, res.action);
          renderChwCard(pid);
          renderFuLog(pid);
        });
      return;
    }
    const msmsSend = e.target.closest('#msms-send');
    if (msmsSend) {
      const pid = msmsSend.dataset.fupid;
      const text = $('#msms-text').value.trim();
      if (!text) return;
      const to = $('#msms-to').selectedOptions[0].textContent.trim();
      const phone = to.split('-').pop().trim();
      const p = ANCData.patients.find((x) => x.id === pid);
      submit(msmsSend, () => ANCApi.queueSms(pid, to, phone, text))
        .then((res) => {
          fuQueued.unshift({
            id: res.smsId, name: p ? p.name : pid, phone,
            at: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
          });
          recordAction(pid, res.action);
          $('#msms-text').value = '';
          $('#msms-count').textContent = '0 chars · 0 SMS';
          $('#msms-tpl').value = 'custom';
          renderFuLog(pid);
        });
      return;
    }
    const fo = e.target.closest('[data-fuopen]'); // any element can deep-link to a woman's Follow-up tab
    if (fo) { openModalFU(fo.dataset.fuopen); return; }

    /* ---- appointments page (calendar) ---- */
    const apSug = e.target.closest('[data-apdate]');   // suggested-date chip -> fill the picker
    if (apSug) {
      const inp = $('#ap-newdate');
      if (inp) { inp.value = apSug.dataset.apdate; apHintFor(inp.value); }
      return;
    }
    const apk = e.target.closest('[data-apkpi]');      // insight cards drill down
    if (apk) {
      const k = apk.dataset.apkpi;
      if (k === 'month') { state.apMonth = TODAY.slice(0, 7); state.apSel = TODAY; }
      else if (k === 'overdue') state.apSel = 'overdue';
      else if (k === 'week') state.apSel = 'week';
      else if (k.startsWith('day:')) { const d = k.slice(4); state.apMonth = d.slice(0, 7); state.apSel = d; }
      state.apPage = 1;
      return renderAppts();
    }
    const apDay = e.target.closest('[data-apday]');
    if (apDay) { state.apSel = apDay.dataset.apday; state.apPage = 1; return renderAppts(); }
    if (e.target.closest('#ap-prev') || e.target.closest('#ap-next')) {
      const [y, m] = state.apMonth.split('-').map(Number);
      const shift = e.target.closest('#ap-prev') ? -1 : 1;
      const d = new Date(y, m - 1 + shift, 1);
      state.apMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
      return renderAppts();
    }
    if (e.target.closest('#ap-today-btn')) {
      state.apMonth = TODAY.slice(0, 7); state.apSel = TODAY; state.apPage = 1;
      return renderAppts();
    }
    if (e.target.closest('#ap-chip-overdue')) {
      state.apSel = state.apSel === 'overdue' ? TODAY : 'overdue'; state.apPage = 1;
      return renderAppts();
    }
    if (e.target.closest('#ap-chip-today')) {
      state.apMonth = TODAY.slice(0, 7); state.apSel = TODAY; state.apPage = 1;
      return renderAppts();
    }
    const appg = e.target.closest('#ap-pager button[data-appg]');
    if (appg && !appg.disabled) { state.apPage = Number(appg.dataset.appg); return renderAppts(); }
    const apEdit = e.target.closest('[data-apedit]');
    if (apEdit) { apOpenEditor(apEdit.dataset.apedit); return; }
    if (e.target.closest('[data-apcancel]')) { renderAppts(); return; }
    const apSave = e.target.closest('[data-apsave]');
    if (apSave) {
      const pid = apSave.dataset.apsave;
      const date = $('#ap-newdate') ? $('#ap-newdate').value : '';
      if (!date) return;
      submit(apSave, () => ANCApi.reschedule(pid, date))
        .then((res) => {
          // fold the server-confirmed date back into the loaded register
          const p = ANCData.patients.find((x) => x.id === pid);
          if (p) {
            const last = lastVisitOf(p);
            const real = (p.visits || []).find((v) => v.date === last.date && v.contactNo === last.contactNo);
            if (real) real.nextVisit = res.nextVisit;
          }
          notify('Appointment moved to ' + fmtDate(res.nextVisit) + ' for ' + (p ? p.name : pid) + '.', 'ok');
          renderAppts();
        });
      return;
    }

    const kpiEl = e.target.closest('[data-kpi]');
    if (kpiEl) { return kpiGo(kpiEl.dataset.kpi); }

    const row = e.target.closest('[data-pid]');
    if (row) return openModal(row.dataset.pid);

    if (e.target.id === 'm-close' || e.target.id === 'modal') $('#modal').classList.remove('open');
  });

  $('#wl-search').addEventListener('input', (e) => { state.search = e.target.value; state.pageNo = 1; renderWorklist(); });
  $('#wl-act-search').addEventListener('input', (e) => { state.actSearch = e.target.value; state.actPage = 1; renderWorklist(); });
  [['wl-act-tri', 'actTri'], ['wl-act-edd', 'actEdd'], ['wl-act-sort', 'actSort']]
    .forEach(([id, key]) => $('#' + id).addEventListener('change', (e) => { state[key] = e.target.value; state.actPage = 1; renderWorklist(); }));
  $('#ap-search').addEventListener('input', (e) => { state.apSearch = e.target.value; state.apPage = 1; renderAppts(); });
  $('#ap-risk').addEventListener('change', (e) => { state.apRisk = e.target.value; state.apPage = 1; renderAppts(); });
  $('#wl-status').addEventListener('change', (e) => { state.status = e.target.value; state.pageNo = 1; renderWorklist(); });
  $('#wl-risk').addEventListener('change', (e) => { state.risk = e.target.value; state.pageNo = 1; renderWorklist(); });
  $('#hmis-month') && $('#hmis-month').addEventListener('change', (e) => { state.month = e.target.value; renderHMIS(); });
  const wlDateInput = $('#hzWlDate');
  if (wlDateInput) {
    let worklistRequest = 0;
    const reloadSelectedWorklist = async () => {
      const request = ++worklistRequest;
      const refreshButton = $('#hzWlRefresh');
      if (refreshButton) refreshButton.disabled = true;
      try {
        const data = await ANCApi.bootstrap(state.wlDate);
        if (request !== worklistRequest) return;
        ANCData.patients = data.patients || [];
        ANCData.facility = data.facility || '';
        ANCData.facilities = data.facilities || [];
        FACILITY = ANCData.facility || ANCData.facilities[0] || '';
        hydrateFollowups(data);
        renderWorklist();
      } catch (err) {
        if (request === worklistRequest) notify(err.message || 'Unable to refresh the ANC worklist.');
      } finally {
        if (request === worklistRequest && refreshButton) refreshButton.disabled = false;
      }
    };
    const chooseWorklistDate = (date) => {
      if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) return;
      state.wlDate = date;
      wlDateInput.value = date;
      const url = new URL(window.location.href);
      if (date === TODAY) url.searchParams.delete('date');
      else url.searchParams.set('date', date);
      window.history.replaceState(null, '', url.pathname + url.search + url.hash);
      reloadSelectedWorklist();
    };
    wlDateInput.addEventListener('change', () => chooseWorklistDate(wlDateInput.value));
    $('#hzWlToday').addEventListener('click', () => chooseWorklistDate(TODAY));
    $('#hzWlRefresh').addEventListener('click', reloadSelectedWorklist);
    $$('#hzWlSort button').forEach((button) => button.addEventListener('click', () => {
      state.wlSort = button.dataset.s;
      state.pageNo = 1;
      renderWorklist();
    }));
  }
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') $('#modal').classList.remove('open'); });

  // modal SMS composer: template fill + live counter (delegated - modal DOM is rebuilt per open)
  document.addEventListener('change', (e) => {
    if (e.target.id === 'msms-tpl' && modalPid) {
      const p = ANCData.patients.find((x) => x.id === modalPid);
      const fn = SMS_TPLS[e.target.value];
      if (p && fn) {
        $('#msms-text').value = fn(p);
        const n = $('#msms-text').value.length;
        $('#msms-count').textContent = `${n} chars · ${Math.ceil(n / 160) || 0} SMS`;
      }
    }
  });
  document.addEventListener('input', (e) => {
    if (e.target.id === 'msms-text') {
      const n = e.target.value.length;
      $('#msms-count').textContent = `${n} chars · ${Math.ceil(n / 160) || 0} SMS`;
    }
  });

  /* ================= init ================= */

  /** Put the facility and the signed-in user into the chrome. */
  function applyIdentity(user) {
    USER = { name: (user && user.name) || '-', role: (user && user.role) || '' };
    const set = (sel, text) => { const el = $(sel); if (el) el.textContent = text; };
    set('#crumb-facility', FACILITY || 'ANC');
    set('#user-name', USER.name);
    set('#user-role', USER.role);
    set('#user-initials', USER.name.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase());
    /* MEDISOFT: the page sets its own <title> */
  }

  /** The register could not be loaded - say why, and how to fix it. */
  function showBootError(err) {
    const main = document.querySelector('.main');
    if (!main) return;
    const here = window.location.pathname.replace(/\/[^/]*$/, '/');
    main.innerHTML = `
      <div class="panel" style="max-width:660px;margin:40px auto;padding:26px;">
        <h2 style="margin:0 0 10px;font-size:17px;color:var(--danger);">The ANC register could not be loaded</h2>
        <p style="color:var(--muted);font-size:13px;margin:0 0 16px;">${esc(err && err.message)}</p>
        <ol style="font-size:13px;line-height:1.9;color:var(--text);padding-left:18px;margin:0 0 18px;">
          <li>If your Medisoft session expired, <a href="../login.php">log in again</a>.</li>
          <li>Otherwise open <code>${here}api/anc_dashboard.php</code> directly — the message names the failing stage.</li>
        </ol>   <!-- MEDISOFT -->
        <button class="btn primary" onclick="window.location.reload()">Try again</button>
      </div>`;
  }

  async function boot() {
    injectIcons();
    try {
      const data = await ANCApi.bootstrap(VIEW === 'worklist' ? state.wlDate : null);

      ANCData.patients   = data.patients || [];
      ANCData.facility   = data.facility || '';
      ANCData.facilities = data.facilities || [];
      FACILITY = ANCData.facility || ANCData.facilities[0] || '';

      hydrateFollowups(data);
      applyIdentity(data.user);

      const bootHigh = registerRows().filter((r) => r.assess.riskLevel >= 3).length;
      $('#notif-count') && ($('#notif-count').textContent = bootHigh);
      $('#nav-count-risk') && ($('#nav-count-risk').textContent = bootHigh);
      $('#nav-count-appts') && ($('#nav-count-appts').textContent = apptRows().filter((r) => r.dte <= 0).length);

      /* MEDISOFT: this page's own section; the #hash is a hint inside it
         (appointments: overdue · today · week · YYYY-MM-DD · reports: hmis · register) */
      const goHash = () => {
        const h = (location.hash || '').slice(1).toLowerCase();
        if (VIEW === 'worklist' && h) {   /* #queue[-pill] · #attention[-action] from the dashboard pages */
          const m = /^(queue|attention)(?:-([a-z0-9_]+))?$/.exec(h);
          if (m) {
            state.wlScope = m[1] === 'attention' ? 'actions' : 'today'; state.pageNo = 1; state.actPage = 1;
            if (m[1] === 'queue') { state.tri = m[2] || 'all'; state.cohort = 'all'; }
            else state.actFilter = m[2] || 'all';
          }
        }
        if (VIEW === 'appts' && h) {
          if (h === 'overdue' || h === 'week') state.apSel = h;
          else if (h === 'today') { state.apMonth = TODAY.slice(0, 7); state.apSel = TODAY; }
          else if (/^\d{4}-\d{2}-\d{2}$/.test(h)) { state.apMonth = h.slice(0, 7); state.apSel = h; }
          state.apPage = 1;
        }
        show(VIEW);
        if (VIEW === 'hmis' && (h === 'register' || h === 'hmis' || h === 'other')) {
          const t = $('#rr-tabs .disease-tab[data-rrtab="' + h + '"]'); if (t) t.click();
        }
      };
      goHash();
      window.addEventListener('hashchange', goHash);
      $$('#rr-tabs .disease-tab').forEach((el) => el.addEventListener('click', () => { history.replaceState(null, '', '#' + el.dataset.rrtab); }));
    } catch (err) {
      console.error('[ANC] boot failed', err);
      showBootError(err);
    }
  }

  boot();
})();
