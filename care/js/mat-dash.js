/* mat-dash.js — the reference Maternity Dashboard's app.js (localhost/maternity), ported to the HEARTS
   shell on 6 Oct 2026. Rendering is the reference's; the differences are marked "MEDISOFT":
     - data comes from mat-api.js (care/api/maternity_register.php), never written here;
     - the patient modal's Follow-up tab (ANC-shared CHW/SMS log) is dropped — Medisoft has no such log;
     - the Record tab is a set of deep links into the woman's maternity record, one per fact;
     - the reference's own sidebar is a tab strip; its topbar is the Medisoft navbar.
   Regenerate from the reference file + this patch list rather than editing by hand. */
/* =============================================================================
   Maternity Dashboard — app.js
   Rendering + interaction layer. All numbers are COMPUTED at load time by
   MATLogic over MATData — nothing on screen is hardcoded.

   Pages
     dash      monthly KPIs (fixed calendar month) + risk mix + PNC + referrals
     worklist  A: expected deliveries (month, risk filter)
               B: postnatal checks due (window, risk filter)
     report    printable monthly indicator sheet (print + PDF)

   Same design system, icon set and interaction grammar as the ANC module.
   ========================================================================== */

(() => {
  const L = MATLogic;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const TODAY = L.todayISO();
  const THIS_MONTH = TODAY.slice(0, 7);
  const esc = (s) => String(s ?? '—').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  /* ---- SVG icon system (subset of the ANC set + the maternity mark) ---- */
  const ICON_PATHS = {
    alert: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    baby: '<circle cx="12" cy="12" r="9"/><path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M12 3c-1.2 1.4-1.2 2.8 0 4"/>',
    calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    scale: '<line x1="12" y1="3" x2="12" y2="21"/><path d="M5 7h14"/><path d="M5 7 2 13a3.5 3.5 0 0 0 6 0Z"/><path d="M19 7l-3 6a3.5 3.5 0 0 0 6 0Z"/>',
    check: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    list: '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    chart: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    clock: '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    send: '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
    trend: '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
    bp: '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    anemia: '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
    glycemia: '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
    muac: '<path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/>',
    missed: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="10" y1="14" x2="14" y2="18"/><line x1="14" y1="14" x2="10" y2="18"/>',
    activity: '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    phone: '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
    home: '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    clipboard: '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
    shield: '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M12 1v4m0 14v4M4.22 4.22l2.83 2.83m9.9 9.9 2.83 2.83M1 12h4m14 0h4M4.22 19.78l2.83-2.83m9.9-9.9 2.83-2.83"/>',
    search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    steth: '<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6 6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6 6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/>',
    file: '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8"/><path d="M8 17h8"/>',
    sprout: '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
    user: '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    sms: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    pin: '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    plus: '<path d="M5 12h14"/><path d="M12 5v14"/>',
    danger: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    // Maternity brand mark — filled mother-with-infant silhouette
    mat: '<circle cx="10.6" cy="4.3" r="2.5"/><path d="M10.4 7.9c-2.2 0-3.7 1.7-3.7 4.2v3.2h1.5V22h2.3v-6.6h.9V22h2.3v-5.9c1.9-.6 3-2 3-3.7 0-2.6-2.7-4.5-6.3-4.5z"/><circle cx="17.6" cy="13.8" r="1.6"/>',
  };
  const FILLED_ICONS = new Set(['mat']);
  const icAttrs = (name) => FILLED_ICONS.has(name)
    ? 'fill="currentColor" stroke="none"'
    : 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
  function icSVG(name) {
    const p = ICON_PATHS[name];
    return p ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" ${icAttrs(name)}>${p}</svg>` : '';
  }
  function injectIcons(root) {
    $$('[data-ic]', root || document).forEach((el) => {
      const svg = icSVG(el.dataset.ic);
      if (svg) { el.classList.add('ic'); el.innerHTML = svg; }
    });
  }
  const svgIcon = (key, size = 15) => {
    const p = ICON_PATHS[key];
    return p ? `<svg width="${size}" height="${size}" viewBox="0 0 24 24" ${icAttrs(key)} style="vertical-align:-2px;">${p}</svg>` : '';
  };

  /* ================= state ================= */
  let FACILITY = '';
  let USER = { name: '—', role: '' };

  const state = {
    page: 'dash',
    month: THIS_MONTH,          // dashboard + report month
    wlTab: 'expected',
    // worklist A
    wleMonth: THIS_MONTH, wleRisk: 'all', wleStatus: 'all', wleSearch: '', wlePage: 1,
    wleTlOpen: false,   // the day timeline shows only when a month card is clicked
    wleDay: null,       // set to TODAY when the TODAY card is active — day-level filter
    wleFactor: 'all',   // risk-card filter (anemia / BP / glycemia / ...)
    // worklist B
    wlpWindow: 'active', wlpRisk: 'all', wlpStatus: 'all', wlpSearch: '', wlpPage: 1,
    wlpCard: 'all',      // priority-card filter (overdue / missed / high risk / ...)
    // reports & register
    hmMonth: null,       // HMIS reporting month
    regSearch: '', regMonth: 'all', regPlace: 'all', regOutcome: 'all',
    regSort: 'date', regPer: '15', regPage: 1,
  };
  const PER_PAGE = 12;

  /* ================= shared helpers ================= */
  const fmtDate = (isoStr) => isoStr ? new Date(isoStr + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
  const fmtShort = (isoStr) => isoStr ? new Date(isoStr + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) : '—';
  const monthLabel = (mk) => new Date(mk + '-01T00:00:00').toLocaleDateString(undefined, { month: 'long', year: 'numeric' });

  const riskBadge = (risk) =>
    risk.high ? '<span class="badge danger">High risk</span>' :
    risk.level === 'moderate' ? '<span class="badge warning">Moderate</span>' :
      '<span class="badge success">Low</span>';

  const placeBadge = (place) =>
    place === 'Facility' ? '<span class="badge success">Facility</span>' :
    place === 'Hospital' ? '<span class="badge info">Hospital</span>' :
    place === 'Home' ? '<span class="badge danger">Home</span>' :
      '<span class="badge gray">Other</span>';

  const initials = (name) => name.split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase();

  const contactCell = (p) => {
    const parts = [];
    if (p.phone) parts.push(`${svgIcon('phone', 11)} ${esc(p.phone)}`);
    const vill = p.location && (p.location.village || p.location.cell);
    if (vill) parts.push(`${svgIcon('home', 11)} ${esc(vill)}`);
    if (p.partner && p.partner.phone) parts.push(`${svgIcon('user', 11)} ${esc(p.partner.phone)}`);
    return parts.length
      ? `<div style="font-size:11px;color:var(--muted);display:flex;flex-wrap:wrap;gap:2px 10px;">${parts.map((x) => `<span style="white-space:nowrap;">${x}</span>`).join('')}</div>`
      : '—';
  };

  const patientCell = (p) => {
    const a = L.age(p.dob, TODAY);
    return `<div class="pat" data-pid="${esc(p.id)}" style="cursor:pointer;display:flex;gap:8px;align-items:center;">
      <div class="avatar">${initials(p.name)}</div>
      <div><b>${esc(p.name)}</b><div style="font-size:11px;color:var(--muted);">${a != null ? a + ' yrs' : '—'}${p.insurance ? ' · ' + esc(p.insurance) : ''}</div></div>
    </div>`;
  };

  // Risk profiles are pure functions of the register — compute once per boot.
  const profiles = new Map();
  const profileOf = (p) => {
    if (!profiles.has(p.id)) profiles.set(p.id, L.riskProfile(p, TODAY));
    return profiles.get(p.id);
  };

  /** Months worth offering in pickers: every month an EDD or a delivery touches. */
  function monthOptions() {
    const set = new Set([THIS_MONTH]);
    MATData.patients.forEach((p) => {
      const edd = L.derivedEdd(p.pregnancy);
      if (edd) set.add(L.monthKey(edd));
      const d = p.maternity && p.maternity.delivery;
      if (d) set.add(L.monthKey(d.date));
    });
    return [...set].sort();
  }

  function fillMonthSelect(sel, value) {
    sel.innerHTML = monthOptions()
      .map((mk) => `<option value="${mk}" ${mk === value ? 'selected' : ''}>${monthLabel(mk)}${mk === THIS_MONTH ? ' · current' : ''}</option>`)
      .join('');
  }

  function pager(el, infoEl, page, total, onPage, per = PER_PAGE) {
    const pages = Math.max(1, Math.ceil(total / per));
    const cur = Math.min(page, pages);
    infoEl.textContent = total
      ? `Showing ${(cur - 1) * per + 1}–${Math.min(cur * per, total)} of ${total}`
      : 'No rows match the current filters';
    let html = `<button class="btn" data-pg="${cur - 1}" ${cur <= 1 ? 'disabled' : ''}>‹</button>`;
    for (let i = 1; i <= pages && i <= 7; i++) {
      html += `<button class="btn ${i === cur ? 'primary' : ''}" data-pg="${i}">${i}</button>`;
    }
    if (pages > 7) html += `<span style="color:var(--muted);padding:0 4px;">… ${pages}</span>`;
    html += `<button class="btn" data-pg="${cur + 1}" ${cur >= pages ? 'disabled' : ''}>›</button>`;
    el.innerHTML = html;
    $$('button[data-pg]', el).forEach((b) => b.addEventListener('click', () => {
      const n = Number(b.dataset.pg);
      if (n >= 1 && n <= pages) onPage(n);
    }));
    return cur;
  }

  function downloadCSV(filename, headers, rows) {
    const q = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
    const csv = [headers.map(q).join(','), ...rows.map((r) => r.map(q).join(','))].join('\r\n');
    const blob = new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  /* ================= DASHBOARD ================= */
  const prevMonthKey = (mk) => {
    const [y, m] = mk.split('-').map(Number);
    const d = new Date(y, m - 2, 1);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  };
  const nextMonthKey = (mk) => {
    const [y, m] = mk.split('-').map(Number);
    const d = new Date(y, m, 1);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  };

  /** Signed change badge vs the previous month (pct-points or counts). */
  function deltaVs(cur, prev, unit) {
    const a = unit === 'pp' ? cur.pct : cur.num;
    const b = unit === 'pp' ? prev.pct : prev.num;
    if (a == null || b == null) return '';
    const d = Math.round((a - b) * 10) / 10;
    if (!d) return ' · = prev mo';
    const up = d > 0;
    return ` · <b class="${up ? 'up' : 'down'}">${up ? '▲' : '▼'} ${Math.abs(d)}${unit === 'pp' ? ' pp' : ''}</b> vs prev`;
  }

  function renderDash() {
    const month = state.month;
    const kpis = L.computeKPIs(MATData.patients, month, TODAY);
    const prev = L.computeKPIs(MATData.patients, prevMonthKey(month), TODAY);
    const byCode = Object.fromEntries(kpis.indicators.map((i) => [i.code, i]));
    const byPrev = Object.fromEntries(prev.indicators.map((i) => [i.code, i]));
    const pncRows = L.pncDue(MATData.patients, 'all', TODAY);
    const overdueNow = pncRows.filter((r) => r.next.status === 'overdue').length;

    $('#da-ind-sub').textContent = `${monthLabel(month)} · ${kpis.rows.length} women in the register`;

    const frac = (i) => i.den == null ? String(i.num) : `${i.num}<span class="kpi-frac">/ ${i.den}</span>`;
    const pct = (i) => i.pct == null ? '—' : i.pct + '%';

    const kpi = (cls, ic, label, value, delta, go) => `
      <div class="stat kpi ${cls}" data-kpi="${go}">
        <div class="icon-pill"><span class="ic" data-ic="${ic}"></span></div>
        <div class="label">${label}</div><div class="value">${value}</div><div class="delta">${delta}</div>
      </div>`;

    $('#da-kpis').innerHTML =
      kpi('s1', 'baby', 'Expected deliveries', byCode.MAT_01.num, `EDD in ${monthLabel(month)}`, 'expected') +
      kpi('s5', 'alert', 'High-risk expected', frac(byCode.MAT_02), `${pct(byCode.MAT_02)} of expected`, 'expected-high') +
      kpi('s2', 'home', 'Facility deliveries', frac(byCode.MAT_04), `${byCode.MAT_03.num} total this month${deltaVs(byCode.MAT_04, byPrev.MAT_04, 'n')}`, 'worklist') +
      kpi(byCode.MAT_05.pct == null ? 's1' : byCode.MAT_05.pct >= 80 ? 's2' : byCode.MAT_05.pct >= 50 ? 's3' : 's5',
        'shield', 'High-risk managed', frac(byCode.MAT_05), `${pct(byCode.MAT_05)} of expected${deltaVs(byCode.MAT_05, byPrev.MAT_05, 'pp')}`, 'expected-high') +
      kpi(byCode.MAT_06.pct == null ? 's1' : byCode.MAT_06.pct >= 80 ? 's2' : byCode.MAT_06.pct >= 50 ? 's3' : 's5',
        'steth', 'Immediate PNC (24 h)', frac(byCode.MAT_06), `${pct(byCode.MAT_06)} of facility deliveries${deltaVs(byCode.MAT_06, byPrev.MAT_06, 'pp')}`, 'pnc') +
      kpi(overdueNow ? 's5' : 's2', 'clock', 'PNC checks overdue', overdueNow, 'in the active 56-day cohort', 'pnc');

    /* ---- indicator table (meter fill = status; track = lighter step of the ramp) ---- */
    const meter = (i) => {
      if (i.pct == null) return '';
      let color, bg;
      if (i.dir === 'up') {
        color = i.pct >= 80 ? 'var(--success)' : i.pct >= 50 ? 'var(--warning)' : 'var(--danger)';
        bg = i.pct >= 80 ? 'var(--success-bg)' : i.pct >= 50 ? 'var(--warning-bg)' : 'var(--danger-bg)';
      } else if (i.dir === 'down') {
        color = i.pct <= 5 ? 'var(--success)' : i.pct <= 15 ? 'var(--warning)' : 'var(--danger)';
        bg = i.pct <= 5 ? 'var(--success-bg)' : i.pct <= 15 ? 'var(--warning-bg)' : 'var(--danger-bg)';
      } else {
        color = 'var(--info)'; bg = 'var(--info-bg)';
      }
      return `<div class="ind-meter" style="background:${bg};"><i style="width:${Math.min(100, i.pct)}%;background:${color};"></i></div>`;
    };
    $('#da-ind-body').innerHTML = kpis.indicators.map((i) => `
      <tr class="${i.headline ? 'headline' : ''}" title="${esc(i.note)}">
        <td><span class="badge ${i.headline ? 'info' : 'gray'}">${i.code}</span></td>
        <td>${esc(i.name)}${i.headline ? ' ★' : ''}</td>
        <td class="num">${i.num}</td>
        <td class="num">${i.den == null ? '—' : i.den}</td>
        <td class="num" style="min-width:72px;">${i.pct == null ? '—' : i.pct + '%'}${meter(i)}</td>
      </tr>`).join('');

    /* ---- risk mix donut (expected this month) ---- */
    const expected = kpis.rows.filter((r) => r.expected);
    const hi = expected.filter((r) => r.risk.high).length;
    const md = expected.filter((r) => !r.risk.high && r.risk.level === 'moderate').length;
    const lo = expected.length - hi - md;
    const donut = $('#da-donut');
    if (expected.length) {
      const a1 = (hi / expected.length) * 360;
      const a2 = a1 + (md / expected.length) * 360;
      donut.style.background = `conic-gradient(var(--danger) 0 ${a1}deg, var(--warning) ${a1}deg ${a2}deg, var(--success) ${a2}deg 360deg)`;
      donut.dataset.center = String(expected.length);
    } else {
      donut.style.background = 'var(--border)';
      donut.dataset.center = '0';
    }
    $('#da-risk-legend').innerHTML = [
      ['danger', 'High risk', hi], ['warning', 'Moderate', md], ['success', 'Low', lo],
    ].map(([cls, name, n]) => `
      <div class="legend-row" style="display:flex;justify-content:space-between;align-items:center;padding:4px 0;font-size:12px;">
        <span><span class="badge ${cls}">${name}</span></span><b>${n}</b>
      </div>`).join('')
      + `<div style="font-size:11px;color:var(--muted);margin-top:6px;">High = any severe factor or score ≥ 4</div>`;

    /* ---- PNC touchpoint completion (active cohort: delivered ≤ 56 days) ---- */
    const cohort = MATData.patients.filter((p) => {
      const d = p.maternity && p.maternity.delivery;
      return d && L.daysBetween(L.parseDate(d.date), L.parseDate(TODAY)) <= L.PNC_COHORT_DAYS
        && d.outcome !== 'maternal_death';
    });
    $('#da-pnc-bars').innerHTML = L.PNC_SCHEDULE.map((tp) => {
      const eligible = cohort.filter((p) =>
        L.daysBetween(L.parseDate(p.maternity.delivery.date), L.parseDate(TODAY)) >= tp.due);
      const done = eligible.filter((p) =>
        L.pncStatus(p.maternity.delivery, p.maternity.pncVisits).find((t) => t.key === tp.key).done);
      const pctV = eligible.length ? Math.round((done.length / eligible.length) * 100) : null;
      return `
        <div style="margin:8px 0;">
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;">
            <span>${tp.label}</span><b>${done.length}/${eligible.length}${pctV != null ? ' · ' + pctV + '%' : ''}</b>
          </div>
          <div class="lab-track" style="height:8px;background:var(--border);border-radius:4px;overflow:hidden;">
            <div style="height:100%;width:${pctV || 0}%;background:${pctV == null ? 'var(--border)' : pctV >= 80 ? 'var(--success)' : pctV >= 50 ? 'var(--warning)' : 'var(--danger)'};"></div>
          </div>
        </div>`;
    }).join('') + `<div style="font-size:11px;color:var(--muted);margin-top:4px;">${cohort.length} women in the 56-day postpartum cohort · denominators are women whose touchpoint is already due</div>`;

    /* ---- family planning: uptake + method mix in the active cohort ---- */
    const fpEnrolled = cohort.filter((p) => {
      const fp = p.maternity.delivery.fp;
      return fp && fp.method && fp.method !== 'declined';
    });
    const fpDeclined = cohort.filter((p) => {
      const fp = p.maternity.delivery.fp;
      return fp && fp.method === 'declined';
    });
    const fpWithout = cohort.length - fpEnrolled.length - fpDeclined.length;
    const fpPct = cohort.length ? Math.round((fpEnrolled.length / cohort.length) * 100) : null;
    const byMethod = {};
    fpEnrolled.forEach((p) => {
      const m = p.maternity.delivery.fp.method;
      byMethod[m] = (byMethod[m] || 0) + 1;
    });
    const maxM = Math.max(1, ...Object.values(byMethod));
    $('#da-fp').innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:baseline;font-size:12px;margin-bottom:3px;">
        <span>Enrolled on a method</span><b>${fpEnrolled.length}/${cohort.length}${fpPct != null ? ' · ' + fpPct + '%' : ''}</b>
      </div>
      <div class="ind-meter" style="background:${fpPct == null ? 'var(--gray-bg)' : fpPct >= 80 ? 'var(--success-bg)' : fpPct >= 50 ? 'var(--warning-bg)' : 'var(--danger-bg)'};margin-bottom:10px;">
        <i style="width:${fpPct || 0}%;background:${fpPct == null ? 'var(--border)' : fpPct >= 80 ? 'var(--success)' : fpPct >= 50 ? 'var(--warning)' : 'var(--danger)'};"></i>
      </div>
      ${Object.entries(byMethod).sort((a, b) => b[1] - a[1]).map(([m, n]) => `
        <div style="display:flex;justify-content:space-between;font-size:11px;margin:5px 0 2px;">
          <span>${esc(L.FP_METHODS[m] || m)}</span><b>${n} <span style="color:var(--muted);font-weight:600;">· ${Math.round((n / fpEnrolled.length) * 100)}%</span></b>
        </div>
        <div style="height:5px;background:var(--gray-bg);border-radius:3px;overflow:hidden;">
          <div style="height:100%;width:${(n / maxM) * 100}%;background:var(--info);border-radius:3px;"></div>
        </div>`).join('') || '<div style="font-size:12px;color:var(--muted);">No enrollments yet in the cohort.</div>'}
      <div style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap;">
        <span class="badge ${fpWithout ? 'danger' : 'success'}" data-nago="pnc-nofp" style="cursor:pointer;" title="Open the Without FP worklist">${fpWithout} without FP →</span>
        ${fpDeclined.length ? `<span class="badge gray">${fpDeclined.length} declined</span>` : ''}
      </div>
      <div style="font-size:11px;color:var(--muted);margin-top:6px;">Women in the 56-day postpartum cohort</div>`;

    renderDelTrend(month);
    injectIcons($('#page-dash'));
  }

  /* ---- monthly care cascade: 3 bars per month over 12 months ----
     Bar 1: deliveries completed (stacked normal blue / high-risk red).
     Bar 2: of those deliveries, women with an immediate (24 h) PNC contact.
     Bar 3: of those deliveries, women enrolled on a family-planning method.
     Bars 2 and 3 are subsets of bar 1, so each month reads as a cascade:
     delivered → PNC'd → FP-enrolled. All counts share one axis. The 4-slot
     palette passes the CVD validator; the orange's contrast warning is
     covered by direct value labels + the table view. */
  function renderDelTrend(month) {
    // window: 3 months back, the selected month, 3 months ahead — future
    // months naturally show only the gray Expected bar (EDDs are known,
    // outcomes are not), so the chart doubles as a planning view.
    const months = [];
    let mk = month;
    for (let i = 0; i < 3; i++) mk = prevMonthKey(mk);
    for (let i = 0; i < 7; i++) { months.push(mk); mk = nextMonthKey(mk); }
    const selIdx = 3;

    const series = months.map((k) => {
      let exp = 0, hi = 0, no = 0, pnc = 0, fp = 0;
      MATData.patients.forEach((p) => {
        if (L.inMonth(L.derivedEdd(p.pregnancy), k)) exp++;
        const d = p.maternity && p.maternity.delivery;
        if (!d || !L.inMonth(d.date, k)) return;
        if (profileOf(p).high) hi++; else no++;
        if (L.pncStatus(d, p.maternity.pncVisits)[0].done) pnc++;
        if (d.fp && d.fp.method && d.fp.method !== 'declined') fp++;
      });
      return { mk: k, exp, hi, no, del: hi + no, pnc, fp };
    });
    const total = series.reduce((s, m) => s + m.del, 0);
    const yMax = Math.max(4, Math.ceil(Math.max(1, ...series.map((s) => Math.max(s.exp, s.del))) / 2) * 2);

    const W = 840, H = 172, PL = 30, PR = 12, PT = 14, PB = 24;   // compact, sized for the 2/3-width panel beside the risk mix
    const groupW = (W - PL - PR) / months.length;
    const barW = Math.min(22, (groupW - 40) / 4);
    const x0 = (i) => PL + i * groupW + (groupW - (barW * 4 + 6)) / 2;   // 2px gaps between bars
    const y = (v) => PT + (H - PT - PB) * (1 - v / yMax);
    const hPx = (v) => (H - PT - PB) * (v / yMax);
    const mShort = (k) => new Date(k + '-01T00:00:00').toLocaleDateString(undefined, { month: 'short' });

    const bar = (bx, v, hue, tip, rounded) =>
      v ? `<rect x="${bx}" y="${y(v)}" width="${barW}" height="${Math.max(hPx(v), 2)}" ${rounded ? 'rx="3"' : ''} fill="${hue}"><title>${tip}</title></rect>` : '';

    const groups = series.map((s, i) => {
      const bx = x0(i);
      const label = monthLabel(s.mk);
      // bar 0: expected deliveries (EDD in month) — gray context baseline
      const d0 = bar(bx, s.exp, '#C0C7D1', `${label} — expected deliveries (EDD): ${s.exp}`, true);
      // bar 1: stacked deliveries — normal at the base, high-risk on top, 2px surface gap
      const b1 = bx + barW + 2;
      const d1 =
        bar(b1, s.no, '#2C7BE5', `${label} — deliveries, normal risk: ${s.no}`) +
        (s.hi ? `<rect x="${b1}" y="${y(s.del)}" width="${barW}" height="${Math.max(hPx(s.hi) - (s.no ? 2 : 0), 2)}" rx="3" fill="#E63946"><title>${label} — deliveries, high risk: ${s.hi}</title></rect>` : '');
      const d2 = bar(bx + (barW + 2) * 2, s.pnc, '#7C3AED', `${label} — immediate PNC (24 h): ${s.pnc} of ${s.del}`, true);
      const d3 = bar(bx + (barW + 2) * 3, s.fp, '#F39200', `${label} — FP enrolled: ${s.fp} of ${s.del}`, true);
      // value labels on the latest month only (selective direct labels)
      const lbl = (off, v) => v ? `<text x="${bx + off + barW / 2}" y="${Math.max(10, y(v) - 4)}" text-anchor="middle" font-size="10" font-weight="600" fill="var(--text)">${v}</text>` : '';
      // every Expected bar carries its number; the other bars only on the
      // selected month, so the chart stays readable. The deliveries stack
      // also carries its high-risk count in red (matching the red segment).
      const delX = bx + barW + 2 + barW / 2;
      const delY = Math.max(10, y(s.del) - 4);
      const delLbl = s.del
        ? (i === selIdx
            ? `<text x="${delX}" y="${delY}" text-anchor="middle" font-size="10" font-weight="600" fill="var(--text)">${s.del}${s.hi ? `<tspan fill="#E63946" font-weight="700">·${s.hi}</tspan>` : ''}<title>${label} — ${s.del} deliveries, of which ${s.hi} high risk</title></text>`
            : (s.hi ? `<text x="${delX}" y="${delY}" text-anchor="middle" font-size="10" font-weight="700" fill="#E63946">${s.hi}<title>${label} — high-risk deliveries: ${s.hi}</title></text>` : ''))
        : '';
      const labels = lbl(0, s.exp) + delLbl + (i === selIdx
        ? lbl((barW + 2) * 2, s.pnc) + lbl((barW + 2) * 3, s.fp)
        : '');
      return d0 + d1 + d2 + d3 + labels;
    }).join('');

    $('#da-load').innerHTML = `
      <div style="padding:8px 16px 0;">
      <svg viewBox="0 0 ${W} ${H}" style="width:100%;display:block;">
        <rect x="${PL + selIdx * groupW + 2}" y="${PT - 8}" width="${groupW - 4}" height="${H - PT - PB + 14}" rx="8" fill="var(--info-bg)" opacity="0.55"/>
        ${[0, yMax / 2, yMax].map((g) => `
          <line x1="${PL - 6}" y1="${y(g)}" x2="${W - 6}" y2="${y(g)}" stroke="var(--border)" stroke-width="1"/>
          <text x="${PL - 10}" y="${y(g) + 3}" text-anchor="end" font-size="10" fill="var(--muted)" font-variant-numeric="tabular-nums">${g}</text>`).join('')}
        ${groups}
        ${series.map((s, i) => `<text x="${PL + i * groupW + groupW / 2}" y="${H - 8}" text-anchor="middle" font-size="10" ${i === selIdx ? 'font-weight="700" fill="var(--primary)"' : 'fill="var(--muted)"'}>${mShort(s.mk)} '${s.mk.slice(2, 4)}</text>`).join('')}
      </svg>
      </div>
      <details class="trend-table" style="padding:0 16px 4px;"><summary style="cursor:pointer;font-size:11px;color:var(--muted);">Table view</summary>
        <table>
          <tr><th>Month</th>${series.map((s) => `<th>${mShort(s.mk)}</th>`).join('')}</tr>
          <tr><td>Expected (EDD)</td>${series.map((s) => `<td>${s.exp}</td>`).join('')}</tr>
          <tr><td>Deliveries — normal</td>${series.map((s) => `<td>${s.no}</td>`).join('')}</tr>
          <tr><td>Deliveries — high risk</td>${series.map((s) => `<td>${s.hi}</td>`).join('')}</tr>
          <tr><td>Immediate PNC (24 h)</td>${series.map((s) => `<td>${s.pnc}</td>`).join('')}</tr>
          <tr><td>FP enrolled</td>${series.map((s) => `<td>${s.fp}</td>`).join('')}</tr>
        </table>
      </details>`;

    $('#da-load-sub').textContent = '';
    $('#da-load-legend').innerHTML = `
      <span><i style="background:#C0C7D1;"></i>Expected (EDD)</span>
      <span><i style="background:#2C7BE5;"></i>Deliveries — normal</span>
      <span><i style="background:#E63946;"></i>Deliveries — high risk</span>
      <span><i style="background:#7C3AED;"></i>Immediate PNC (24 h)</span>
      <span><i style="background:#F39200;"></i>FP enrolled</span>
      <span style="margin-left:auto;">Recent months still accrue PNC & FP · hover a bar for its value</span>`;
  }

  /* ---- delivery load: one column per day of the month, stacked high/normal ---- */
  let dlxTip = null, dlxTipTimer = null;
  function hideDlxTip() { clearTimeout(dlxTipTimer); if (dlxTip) { dlxTip.remove(); dlxTip = null; } }
  function scheduleDlxHide() { clearTimeout(dlxTipTimer); dlxTipTimer = setTimeout(hideDlxTip, 180); }

  function renderDelTimeline(month) {
    const rows = L.expectedDeliveries(MATData.patients, month, 'all', TODAY);
    const [y, m] = month.split('-').map(Number);
    const dim = new Date(y, m, 0).getDate();

    const byDay = new Map();
    rows.forEach((r) => {
      const d = Number(r.edd.slice(8, 10));
      if (!byDay.has(d)) byDay.set(d, []);
      byDay.get(d).push(r);
    });
    const max = Math.max(1, ...[...byDay.values()].map((l) => l.length));
    const maxDay = [...byDay.entries()].sort((a, b) => b[1].length - a[1].length)[0]?.[0];
    const H = 88; // px available for the tallest stack

    const cells = [];
    for (let d = 1; d <= dim; d++) {
      const iso = `${month}-${String(d).padStart(2, '0')}`;
      const list = byDay.get(d) || [];
      const hi = list.filter((r) => r.risk.high).length;
      const no = list.length - hi;
      const dow = new Date(y, m - 1, d).getDay();
      const cls = ['dlx-day', (dow === 0 || dow === 6) ? 'we' : '', iso === TODAY ? 'today' : '', iso < TODAY ? 'past' : ''].join(' ');
      const px = (n) => Math.max(n ? 3 : 0, Math.round((n / max) * H));
      // stack: high-risk on top (status red), normal below (blue); 2px surface gap via flex gap
      const segs =
        (hi ? `<div class="dlx-seg hi top" style="height:${px(hi)}px;"></div>` : '') +
        (no ? `<div class="dlx-seg no ${hi ? '' : 'top'}" style="height:${px(no)}px;"></div>` : '');
      const label = (d === maxDay || iso === TODAY) && list.length ? `<div class="dlx-count">${list.length}</div>` : '';
      cells.push(`<div class="${cls}" data-dlxday="${d}"><div class="dlx-bars">${label}${segs}</div><div class="dlx-num">${d}</div></div>`);
    }

    $('#da-load').innerHTML = `<div class="dlx">${cells.join('')}</div>`;
    const hiTotal = rows.filter((r) => r.risk.high).length;
    $('#da-load-sub').textContent = `${rows.length} EDDs in ${monthLabel(month)} · busiest day: ${maxDay ? fmtShort(`${month}-${String(maxDay).padStart(2, '0')}`) + ` (${byDay.get(maxDay).length})` : '—'}`;
    $('#da-load-legend').innerHTML = `
      <span><i style="background:var(--danger);"></i>High risk (${hiTotal})</span>
      <span><i style="background:var(--info);"></i>Normal risk (${rows.length - hiTotal})</span>
      <span><i style="background:var(--gray-bg);border:1px solid var(--border);"></i>Weekend date</span>
      <span style="margin-left:auto;">Past days dimmed · hover a day for names, click a name to open her record</span>`;

    // hover tooltip: the list of women expected that day (names clickable)
    $$('#da-load .dlx-day').forEach((cell) => {
      const list = byDay.get(Number(cell.dataset.dlxday));
      if (!list || !list.length) return;
      cell.addEventListener('mouseenter', () => {
        hideDlxTip();
        const d = Number(cell.dataset.dlxday);
        const iso = `${month}-${String(d).padStart(2, '0')}`;
        dlxTip = document.createElement('div');
        dlxTip.className = 'dlx-tip';
        dlxTip.innerHTML = `
          <div class="h">${new Date(iso + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' })} · ${list.length} expected</div>
          ${[...list].sort((a, b) => b.risk.score - a.risk.score).map((r) => `
            <div class="r" data-pid="${esc(r.patient.id)}">
              <b>${esc(r.patient.name)}</b>
              <span>${r.status === 'delivered' ? '<span class="badge success">Delivered</span>'
                : r.status === 'referred' ? '<span class="badge purple">Referred</span>'
                : riskBadge(r.risk)}</span>
            </div>`).join('')}`;
        document.body.appendChild(dlxTip);
        dlxTip.addEventListener('mouseenter', () => clearTimeout(dlxTipTimer));
        dlxTip.addEventListener('mouseleave', scheduleDlxHide);
        dlxTip.addEventListener('click', hideDlxTip); // a name click opens the modal via the global handler
        const r = cell.getBoundingClientRect();
        const x = Math.max(8, Math.min(r.left + r.width / 2 - 130, window.innerWidth - 268));
        let ty = r.top - dlxTip.offsetHeight - 8;
        if (ty < 8) ty = r.bottom + 8;
        dlxTip.style.left = x + 'px';
        dlxTip.style.top = ty + 'px';
      });
      cell.addEventListener('mouseleave', scheduleDlxHide);
    });
  }

  /* ================= WORKLIST A — expected deliveries ================= */
  /**
   * The risk cards above the list: one per condition group, counted over the
   * selected month (and TODAY filter when active), clickable as a filter.
   * `match` reads the woman's weighted risk factors from riskProfile().
   */
  const WLE_FACTOR_CARDS = [
    { key: 'all',      ic: 'list',    name: 'All',            match: () => true },
    { key: 'high',     ic: 'alert',   name: 'High risk',      cls: 'risk', match: (r) => r.risk.high },
    { key: 'bp',       ic: 'bp',      name: 'BP / pre-eclampsia', match: (r) => r.risk.factors.some((f) => ['htn', 'htn_severe', 'preeclampsia'].includes(f.code)) },
    { key: 'anemia',   ic: 'anemia',  name: 'Anemia',         match: (r) => r.risk.factors.some((f) => f.code.startsWith('anemia')) },
    { key: 'glycemia', ic: 'glycemia', name: 'Glycemia',      match: (r) => r.risk.factors.some((f) => ['gdm', 'overt_dm', 'rbs_elevated'].includes(f.code)) },
    { key: 'muac',     ic: 'muac',    name: 'Undernutrition', match: (r) => r.risk.factors.some((f) => f.code.startsWith('muac')) },
    { key: 'scar',     ic: 'steth',   name: 'Prev. C-section', match: (r) => r.risk.factors.some((f) => f.code === 'previous_scar') },
    { key: 'danger',   ic: 'danger',  name: 'Danger signs',   cls: 'risk', match: (r) => r.risk.factors.some((f) => f.code === 'danger_signs') },
  ];
  const wleFactorCard = () => WLE_FACTOR_CARDS.find((c) => c.key === state.wleFactor) || WLE_FACTOR_CARDS[0];

  /** Month (+ TODAY) scope only — the base the risk-card counts are drawn from. */
  function wleScopedRows() {
    let rows = L.expectedDeliveries(MATData.patients, state.wleMonth, 'all', TODAY);
    if (state.wleDay) rows = rows.filter((r) => r.edd === state.wleDay);
    return rows;
  }

  function wleRows() {
    let rows = L.expectedDeliveries(MATData.patients, state.wleMonth, state.wleRisk, TODAY);
    if (state.wleDay) rows = rows.filter((r) => r.edd === state.wleDay);
    rows = rows.filter(wleFactorCard().match);
    if (state.wleStatus !== 'all') rows = rows.filter((r) => r.status === state.wleStatus);
    const q = state.wleSearch.trim().toLowerCase();
    if (q) {
      rows = rows.filter((r) => {
        const p = r.patient;
        return [p.name, p.registeredName, p.id, p.upid, p.nid, p.phone, p.location && p.location.village]
          .some((v) => v && String(v).toLowerCase().includes(q));
      });
    }
    return rows;
  }

  /**
   * The 90-day outlook, ported from the ANC dashboard's delivery timeline:
   * one card per calendar month inside today+90d — EDD count, high-risk
   * bubble, and a normal/at-risk/high strip. Clicking a card drives the
   * month filter of the worklist below it.
   */
  function renderWleMonths() {
    const todayD = L.parseDate(TODAY);
    const horizon = L.addDays(todayD, 90);

    const rows = [];
    MATData.patients.forEach((p) => {
      const edd = L.derivedEdd(p.pregnancy);
      if (!edd) return;
      rows.push({
        p, edd,
        dte: L.daysBetween(todayD, L.parseDate(edd)),
        risk: profileOf(p),
        delivered: !!(p.maternity && p.maternity.delivery),
      });
    });

    const in90 = rows.filter((r) => r.dte >= 0 && r.dte <= 90);
    const pastNoOutcome = rows.filter((r) => r.dte < 0 && !r.delivered);
    const hiN = in90.filter((r) => r.risk.high).length;
    const mdN = in90.filter((r) => !r.risk.high && r.risk.level === 'moderate').length;

    $('#wle-mo-sub').textContent =
      `${in90.length} EDDs within 90 days${pastNoOutcome.length ? ` · ${pastNoOutcome.length} past, no outcome — verify` : ''}`;
    $('#wle-mo-legend').innerHTML = `
      <span class="badge success">${in90.length - hiN - mdN} normal</span>
      <span class="badge warning">${mdN} at risk</span>
      <span class="badge danger">${hiN} high risk</span>`;

    const months = [];
    for (let mc = new Date(todayD.getFullYear(), todayD.getMonth(), 1); mc <= horizon;
      mc = new Date(mc.getFullYear(), mc.getMonth() + 1, 1)) {
      months.push(`${mc.getFullYear()}-${String(mc.getMonth() + 1).padStart(2, '0')}`);
    }

    // TODAY card first: women whose EDD is exactly today
    const todayL = rows.filter((r) => r.edd === TODAY);
    const tHi = todayL.filter((r) => r.risk.high).length;
    const tMd = todayL.filter((r) => !r.risk.high && r.risk.level === 'moderate').length;
    const todayCard = `<div class="mtab ${state.wleDay ? 'active' : ''}" data-wletoday="1" title="Women expected to deliver today — click to show only them below">
      ${tHi ? `<span class="mtab-alert">${tHi}</span>` : ''}
      <div class="mtab-top"><span>TODAY</span><span class="mtab-now">${new Date().toLocaleDateString(undefined, { weekday: 'short' }).toUpperCase()} ${Number(TODAY.slice(8, 10))}</span></div>
      <div class="mtab-count">${todayL.length} <small>EDDs</small></div>
      <div class="mtab-strip">${todayL.length ? `<i class="normal" style="flex:${todayL.length - tHi - tMd};"></i><i class="risk" style="flex:${tMd};"></i><i class="high" style="flex:${tHi};"></i>` : ''}</div>
    </div>`;

    $('#wle-months').innerHTML = todayCard + months.map((mk) => {
      const mdel = rows.filter((r) => r.edd.slice(0, 7) === mk);
      const hi = mdel.filter((r) => r.risk.high).length;
      const md = mdel.filter((r) => !r.risk.high && r.risk.level === 'moderate').length;
      const lo = mdel.length - hi - md;
      const name = monthLabel(mk).split(' ')[0] + (mk.slice(0, 4) !== TODAY.slice(0, 4) ? ` ${mk.slice(0, 4)}` : '');
      return `<div class="mtab ${mk === state.wleMonth && state.wleTlOpen && !state.wleDay ? 'active' : ''}" data-wlemonth="${mk}" title="${monthLabel(mk)} — click to open the day timeline and filter the list below">
        ${hi ? `<span class="mtab-alert">${hi}</span>` : ''}
        <div class="mtab-top"><span>${name.toUpperCase()}</span>${mk === THIS_MONTH ? '<span class="mtab-now">NOW</span>' : ''}</div>
        <div class="mtab-count">${mdel.length} <small>EDDs</small></div>
        <div class="mtab-strip">${mdel.length ? `<i class="normal" style="flex:${lo};"></i><i class="risk" style="flex:${md};"></i><i class="high" style="flex:${hi};"></i>` : ''}</div>
      </div>`;
    }).join('');

    $$('#wle-months .mtab').forEach((tab) => tab.addEventListener('click', () => {
      if (tab.dataset.wletoday) {
        // TODAY toggles a day-level filter on the current month
        if (state.wleDay) {
          state.wleDay = null;
          state.wleTlOpen = false;
        } else {
          state.wleDay = TODAY;
          state.wleMonth = THIS_MONTH;
          state.wleTlOpen = true;                  // timeline opens with the TODAY pill in view
          state.wlePage = 1;
          $('#wle-month').value = THIS_MONTH;
        }
        renderWLE();
        return;
      }
      const mk = tab.dataset.wlemonth;
      if (mk === state.wleMonth && state.wleTlOpen && !state.wleDay) {
        state.wleTlOpen = false;                   // same month again → fold the timeline
      } else {
        state.wleDay = null;                       // a month click always clears the day filter
        state.wleTlOpen = true;
        state.wleMonth = mk;
        state.wlePage = 1;
        const sel = $('#wle-month');
        if (![...sel.options].some((o) => o.value === mk)) {
          sel.add(new Option(monthLabel(mk), mk)); // horizon month with no EDDs yet
        }
        sel.value = mk;
      }
      renderWLE();
    }));

    // the day timeline is click-to-open, exactly like the ANC dashboard
    hideDlxTip();
    if (state.wleTlOpen) {
      const monthRows = rows.filter((r) => r.edd.slice(0, 7) === state.wleMonth);
      $('#wle-timeline').innerHTML = wleTimelineHTML(monthRows, state.wleMonth);
      bindWleTimeline(state.wleMonth);
    } else {
      $('#wle-timeline').innerHTML = '';
    }
  }

  /**
   * The day-by-day lollipop timeline for the selected month, ported from the
   * ANC dashboard (same .tlx- design system classes). One marker per day
   * with EDDs: color = worst risk that day, dark bubble = how many, dashed
   * outline = past EDD with no recorded outcome, pulse = due within 7 days.
   */
  function wleTimelineHTML(list, mk) {
    const [yy, mm] = mk.split('-').map(Number);
    const dim = new Date(yy, mm, 0).getDate();
    const xOf = (day) => 3 + ((day - 1) / (dim - 1)) * 93;   // 3% .. 96%
    const todayD = L.parseDate(TODAY);
    const isCur = mk === THIS_MONTH;
    const horizonD = L.addDays(todayD, 90);
    const riskCls = (r) => r.risk.high ? 'high' : (r.risk.level === 'moderate' ? 'risk' : 'normal');
    const worstCls = (l) => l.some((r) => r.risk.high) ? 'high'
      : (l.some((r) => r.risk.level === 'moderate') ? 'risk' : 'normal');

    const byDay = new Map();
    list.forEach((r) => {
      const day = Number(r.edd.slice(8, 10));
      if (!byDay.has(day)) byDay.set(day, []);
      byDay.get(day).push(r);
    });
    wleDayGroups = byDay;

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
      const anyPastNoOutcome = l.some((r) => r.dte < 0 && !r.delivered);
      const anySoon = l.some((r) => r.dte >= 0 && r.dte <= 7 && !r.delivered);
      const extra = (anyPastNoOutcome ? ' past' : '') + (anySoon ? ' soon' : '');
      const anchor = l.length === 1 ? `data-pid="${esc(l[0].p.id)}"` : '';
      return `<i class="tlx-stem" style="left:${px}%;height:${lane * 29 + 10}px;"></i>
        <div class="tlx-dot ${worstCls(l)}${extra}" style="left:${px}%;bottom:${52 + lane * 29}px;" ${anchor} data-tipday="${day}">${day}${l.length > 1 ? `<b class="tlx-cnt">${l.length}</b>` : ''}</div>`;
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

    return `<div class="tlx-wrap" style="height:${h}px;margin-bottom:14px;">
        ${zones}
        <div class="tlx-axis"></div>
        ${ticks}${dots}
      </div>`;
  }

  let wleDayGroups = new Map();

  function bindWleTimeline(mk) {
    $$('#wle-timeline .tlx-dot').forEach((dot) => {
      const showTip = () => {
        hideDlxTip();
        const day = Number(dot.dataset.tipday);
        const l = wleDayGroups.get(day);
        if (!l || !l.length) return;
        const iso = `${mk}-${String(day).padStart(2, '0')}`;
        dlxTip = document.createElement('div');
        dlxTip.className = 'dlx-tip';
        dlxTip.innerHTML = `
          <div class="h">${new Date(iso + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' })} · ${l.length} expected</div>
          ${[...l].sort((a, b) => b.risk.score - a.risk.score).map((r) => `
            <div class="r" data-pid="${esc(r.p.id)}">
              <b>${esc(r.p.name)}</b>
              <span>${r.delivered ? '<span class="badge success">Delivered</span>' : riskBadge(r.risk)}</span>
            </div>`).join('')}`;
        document.body.appendChild(dlxTip);
        dlxTip.addEventListener('mouseenter', () => clearTimeout(dlxTipTimer));
        dlxTip.addEventListener('mouseleave', scheduleDlxHide);
        dlxTip.addEventListener('click', hideDlxTip);
        const r = dot.getBoundingClientRect();
        const x = Math.max(8, Math.min(r.left + r.width / 2 - 130, window.innerWidth - 268));
        let ty = r.top - dlxTip.offsetHeight - 10;
        if (ty < 8) ty = r.bottom + 10;
        dlxTip.style.left = x + 'px';
        dlxTip.style.top = ty + 'px';
      };
      dot.addEventListener('mouseenter', showTip);
      dot.addEventListener('mouseleave', scheduleDlxHide);
      // click also opens the day list (touch screens have no hover); a
      // single-woman marker instead opens her record via its data-pid.
      if (!dot.dataset.pid) dot.addEventListener('click', showTip);
    });
  }

  function renderWLE() {
    renderWleMonths();

    // risk cards: counts over the month/TODAY scope, click to filter, click again to clear
    const scoped = wleScopedRows();
    $('#wle-risk-cards').innerHTML = WLE_FACTOR_CARDS.map((c) => {
      const n = c.key === 'all' ? scoped.length : scoped.filter(c.match).length;
      return `<div class="disease-tab ${c.cls || ''} ${state.wleFactor === c.key ? 'active' : ''}" data-wlefactor="${c.key}">
        ${svgIcon(c.ic, 14)} ${c.name} <span class="count">${n}</span>
      </div>`;
    }).join('');
    $$('#wle-risk-cards .disease-tab').forEach((t) => t.addEventListener('click', () => {
      state.wleFactor = state.wleFactor === t.dataset.wlefactor ? 'all' : t.dataset.wlefactor;
      state.wlePage = 1;
      renderWLE();
    }));

    const rows = wleRows();

    const WLE_PER = 5;   // compact list: five women per page
    const cur = pager($('#wle-pager'), $('#wle-pageinfo'), state.wlePage, rows.length, (n) => { state.wlePage = n; renderWLE(); }, WLE_PER);
    state.wlePage = cur;
    const slice = rows.slice((cur - 1) * WLE_PER, cur * WLE_PER);

    const statusBadge = (r) =>
      r.status === 'delivered' ? placeBadge(r.delivery.place).replace('</span>', ' · delivered</span>') :
      r.status === 'referred' ? `<span class="badge purple">Referred → ${esc(r.referrals[r.referrals.length - 1].to)}</span>` :
        '<span class="badge outline">Awaiting delivery</span>';

    $('#wle-body').innerHTML = slice.length ? slice.map((r) => {
      const p = r.patient;
      const top = [...r.risk.factors].sort((a, b) => b.weight - a.weight).slice(0, 2);
      return `<tr>
        <td><span class="badge gray">${esc(p.id)}</span></td>
        <td>${patientCell(p)}</td>
        <td>G${p.pregnancy.gravida ?? '?'}P${p.pregnancy.para ?? '?'}</td>
        <td style="white-space:nowrap;"><b>${r.ga && !r.ga.invalid ? r.ga.weeks : '—'}</b>${r.ga && !r.ga.invalid ? ` wks <span class="cell-sub">${r.ga.remDays}d</span>` : ''}</td>
        <td style="white-space:nowrap;"><b>${fmtShort(r.edd)}</b> <span class="cell-sub">· ${eddCountdown(r.edd)}</span></td>
        <td>
          <div class="risk-line">${riskBadge(r.risk)}<span class="cell-sub">score ${r.risk.score}</span>
          ${top.map((f) => `<span class="badge ${f.weight >= 3 ? 'danger' : f.weight >= 2 ? 'warning' : 'info'}">${esc(f.label)}</span>`).join('')}</div>
        </td>
        <td>${statusBadge(r)}${r.status !== 'delivered'
          ? `<div style="margin-top:4px;"><button class="btn primary" data-confirmdel="${esc(p.id)}" style="padding:3px 9px;font-size:11px;" title="Record her delivery">${svgIcon('check', 11)} Confirm delivery</button></div>`
          : ''}</td>
        <td>${contactCell(p)}</td>
      </tr>`;
    }).join('') : '<tr><td colspan="8" class="empty-row" style="text-align:center;color:var(--muted);padding:24px;">No expected deliveries match the current filters.</td></tr>';

    $('#wlc-expected').textContent = L.expectedDeliveries(MATData.patients, state.wleMonth, 'all', TODAY).length;
    const se = $('#hzWlTabs [data-wln="expected"]'); if (se) se.textContent = $('#wlc-expected').textContent;
    injectIcons($('#wl-expected-view'));
  }

  function eddCountdown(edd) {
    if (!edd) return '';
    const d = L.daysBetween(L.parseDate(TODAY), L.parseDate(edd));
    if (d > 0) return `in ${d} day${d > 1 ? 's' : ''}`;
    if (d === 0) return 'today';
    return `${-d} day${d < -1 ? 's' : ''} ago`;
  }

  /* ================= WORKLIST B — postnatal checks due ================= */
  /**
   * Priority cards above the PNC list — the situations a postnatal focal
   * person triages by. Counted over the active cohort/window, clickable.
   */
  const WLP_CARDS = [
    { key: 'all',     ic: 'list',    name: 'All',            match: () => true },
    { key: 'overdue', ic: 'clock',   name: 'Overdue',        cls: 'risk', match: (r) => r.next.status === 'overdue' },
    { key: 'today',   ic: 'calendar', name: 'Due today',     match: (r) => r.next.status === 'today' },
    { key: 'missed',  ic: 'missed',  name: 'Missed check',   cls: 'risk', match: (r) => r.next.missed > 0 },
    { key: 'high',    ic: 'alert',   name: 'High risk',      cls: 'risk', match: (r) => r.risk.high },
    { key: 'no24',    ic: 'steth',   name: 'No 24 h check',  match: (r) => !r.next.schedule[0].done },
    { key: 'nofp',    ic: 'shield',  name: 'Without FP',     cls: 'risk', match: (r) => !(r.delivery.fp && r.delivery.fp.method) },
    { key: 'home',    ic: 'home',    name: 'Home delivery',  match: (r) => r.delivery.place === 'Home' },
    { key: 'compl',   ic: 'danger',  name: 'Complication',   cls: 'risk', match: (r) => ((r.patient.maternity && r.patient.maternity.pncVisits) || []).some((v) => !v.motherOk || !v.babyOk) },
  ];
  const wlpCard = () => WLP_CARDS.find((c) => c.key === state.wlpCard) || WLP_CARDS[0];

  /** Window scope only — the base the priority-card counts are drawn from. */
  function wlpScopedRows() {
    let rows = L.pncDue(MATData.patients, 'all', TODAY);
    if (state.wlpWindow === 'month') {
      rows = rows.filter((r) => L.inMonth(r.delivery.date, THIS_MONTH));
    }
    return rows;
  }

  function wlpRows() {
    let rows = L.pncDue(MATData.patients, state.wlpRisk, TODAY);
    if (state.wlpWindow === 'month') {
      rows = rows.filter((r) => L.inMonth(r.delivery.date, THIS_MONTH));
    }
    rows = rows.filter(wlpCard().match);
    if (state.wlpStatus !== 'all') rows = rows.filter((r) => r.next.status === state.wlpStatus);
    const q = state.wlpSearch.trim().toLowerCase();
    if (q) {
      rows = rows.filter((r) => {
        const p = r.patient;
        return [p.name, p.registeredName, p.id, p.upid, p.nid, p.phone, p.location && p.location.village]
          .some((v) => v && String(v).toLowerCase().includes(q));
      });
    }
    return rows;
  }

  function renderWLP() {
    // priority cards: counts over the cohort/window scope, click to filter
    const scoped = wlpScopedRows();
    $('#wlp-risk-cards').innerHTML = WLP_CARDS.map((c) => {
      const n = c.key === 'all' ? scoped.length : scoped.filter(c.match).length;
      // the FP card carries its share of the cohort, so the gap reads as a rate
      const pct = c.key === 'nofp' && scoped.length
        ? ` · ${Math.round((n / scoped.length) * 100)}%` : '';
      return `<div class="disease-tab ${c.cls || ''} ${state.wlpCard === c.key ? 'active' : ''}" data-wlpcard="${c.key}">
        ${svgIcon(c.ic, 14)} ${c.name} <span class="count">${n}${pct}</span>
      </div>`;
    }).join('');
    $$('#wlp-risk-cards .disease-tab').forEach((t) => t.addEventListener('click', () => {
      state.wlpCard = state.wlpCard === t.dataset.wlpcard ? 'all' : t.dataset.wlpcard;
      state.wlpPage = 1;
      renderWLP();
    }));

    const rows = wlpRows();

    const WLP_PER = 10;  // ten postpartum women per page
    const cur = pager($('#wlp-pager'), $('#wlp-pageinfo'), state.wlpPage, rows.length, (n) => { state.wlpPage = n; renderWLP(); }, WLP_PER);
    state.wlpPage = cur;
    const slice = rows.slice((cur - 1) * WLP_PER, cur * WLP_PER);

    const dueBadge = (n) =>
      n.status === 'overdue' ? `<span class="badge danger">${n.overdueDays} day${n.overdueDays > 1 ? 's' : ''} overdue</span>` :
      n.status === 'today' ? '<span class="badge warning">Due today</span>' :
        `<span class="badge info">in ${-n.overdueDays} day${n.overdueDays < -1 ? 's' : ''}</span>`;

    $('#wlp-body').innerHTML = slice.length ? slice.map((r) => {
      const p = r.patient;
      const track = r.next.schedule.map((tp) =>
        `<span class="pnc-step ${tp.done ? 'done' : tp.missed ? 'miss' : (tp.key === r.next.touchpoint.key ? 'due' : '')}" title="${tp.label} · due ${fmtShort(tp.dueDate)}${tp.done ? ' · done' : tp.missed ? ' · MISSED' : ''}">${tp.short}</span>`).join('');
      const rowCls = r.next.status === 'overdue' ? 'r-ovd' : r.next.status === 'today' ? 'r-tdy' : '';
      return `<tr class="${rowCls}">
        <td><span class="badge gray">${esc(p.id)}</span></td>
        <td>${patientCell(p)}</td>
        <td style="white-space:nowrap;">${placeBadge(r.delivery.place)} <b>${fmtShort(r.delivery.date)}</b> <span class="cell-sub">· ${r.next.daysPP} d ago</span></td>
        <td><div class="pnc-line"><span class="pnc-track">${track}</span><span class="cell-sub">${r.next.done}/${r.next.total}${r.next.missed ? ` · <span style="color:var(--danger);">${r.next.missed} missed</span>` : ''}</span></div></td>
        <td style="white-space:nowrap;"><div class="pnc-line"><b>${esc(r.next.touchpoint.label)}</b>${dueBadge(r.next)}</div>
          <div class="cell-sub">appt ${fmtShort(r.next.appointment)} · ${r.delivery.nextPncDate ? 'booked' : 'per schedule'}</div></td>
        <td>${r.delivery.fp && r.delivery.fp.method
          ? (r.delivery.fp.method === 'declined'
            ? '<span class="badge gray">Declined</span>'
            : `<span class="badge success">${esc(L.FP_METHODS[r.delivery.fp.method] || r.delivery.fp.method)}</span><div class="cell-sub">${fmtShort(r.delivery.fp.date)}</div>`)
          : '<span class="badge danger">No FP</span>'}</td>
        <td>${riskBadge(r.risk)}</td>
        <td>${contactCell(p)}</td>
      </tr>`;
    }).join('') : '<tr><td colspan="8" class="empty-row" style="text-align:center;color:var(--muted);padding:24px;">No postnatal checks due for the current filters. 🎉</td></tr>';

    $('#wlc-pnc').textContent = L.pncDue(MATData.patients, 'all', TODAY).length;
    const sp = $('#hzWlTabs [data-wln="pnc"]'); if (sp) sp.textContent = $('#wlc-pnc').textContent;
    injectIcons($('#wl-pnc-view'));
  }

  /* ---- CSV exports (the required worklist fields, one row per woman) ---- */
  function exportWLE() {
    const rows = wleRows();
    downloadCSV(`expected-deliveries-${state.wleMonth}.csv`,
      ['UPID', 'Name', 'Age', 'Gravida', 'Para', 'Pregnancy weeks', 'EDD', 'Risk level', 'Risk score', 'Risk factors', 'Status', 'Phone', 'Partner phone', 'Village'],
      rows.map((r) => {
        const p = r.patient;
        return [
          p.id, p.name, L.age(p.dob, TODAY) ?? '', p.pregnancy.gravida ?? '', p.pregnancy.para ?? '',
          r.ga && !r.ga.invalid ? r.ga.weeks : '', r.edd, r.risk.label, r.risk.score,
          r.risk.factors.map((f) => f.label).join('; '), r.status,
          p.phone ?? '', (p.partner && p.partner.phone) || '', (p.location && p.location.village) || '',
        ];
      }));
  }

  function exportWLP() {
    const rows = wlpRows();
    downloadCSV(`pnc-due-${TODAY}.csv`,
      ['UPID', 'Name', 'Delivery date', 'Place', 'Days postpartum', 'Next check', 'Due date', 'PNC appointment date', 'Status', 'FP method', 'FP date', 'Risk level', 'Risk score', 'Phone', 'Partner phone', 'Village'],
      rows.map((r) => {
        const p = r.patient;
        const fp = r.delivery.fp;
        return [
          p.id, p.name, r.delivery.date, r.delivery.place, r.next.daysPP,
          r.next.touchpoint.label, r.next.dueDate, r.next.appointment, r.next.status,
          fp ? (L.FP_METHODS[fp.method] || fp.method) : 'None', fp ? fp.date : '',
          r.risk.label, r.risk.score,
          p.phone ?? '', (p.partner && p.partner.phone) || '', (p.location && p.location.village) || '',
        ];
      }));
  }

  /* ================= MONTHLY REPORT ================= */
  function renderReport() {
    const month = state.month;
    const kpis = L.computeKPIs(MATData.patients, month, TODAY);
    $('#rp-report').innerHTML = `
      <div class="hm-sheet">
        <div class="hm-head">
          <div class="hm-title">
            <h3>Maternity — Monthly Report</h3>
            <div class="hm-meta">${esc(FACILITY)} · ${monthLabel(month)} · generated ${fmtDate(TODAY)} by ${esc(USER.name)}</div>
          </div>
          <span class="hm-tag">Fixed calendar month</span>
        </div>
        <table class="hm-table">
          <thead><tr><th>Code</th><th>Indicator</th><th>Numerator / Denominator definition</th><th style="text-align:right;">Num</th><th style="text-align:right;">Den</th><th style="text-align:right;">%</th></tr></thead>
          <tbody>
            ${kpis.indicators.map((i) => `
              <tr>
                <td><b>${i.code}</b>${i.headline ? ' ★' : ''}</td>
                <td>${esc(i.name)}</td>
                <td style="font-size:11px;color:var(--muted);">${esc(i.note)}</td>
                <td style="text-align:right;" class="ind-value">${i.num}</td>
                <td style="text-align:right;">${i.den == null ? '—' : i.den}</td>
                <td style="text-align:right;" class="ind-pct">${i.pct == null ? '—' : i.pct + '%'}</td>
              </tr>`).join('')}
          </tbody>
        </table>
        <div class="hm-foot">
          ★ headline indicators · Women are deduplicated by UPID inside every numerator and denominator.
          Risk profile: HIGH = any severe clinical factor (severe anemia, severe HTN / pre-eclampsia risk,
          overt diabetes, severe undernutrition, danger signs) or weighted score ≥ 4 across clinical,
          obstetric and demographic factors. Immediate postpartum care = documented PNC contact within
          24 hours of a facility delivery.
        </div>
      </div>`;
  }

  function reportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const month = state.month;
    const kpis = L.computeKPIs(MATData.patients, month, TODAY);
    doc.setFontSize(14);
    doc.text('Maternity — Monthly Report', 14, 16);
    doc.setFontSize(10);
    doc.text(`${FACILITY} · ${monthLabel(month)} · generated ${TODAY}`, 14, 23);
    doc.autoTable({
      startY: 28,
      head: [['Code', 'Indicator', 'Num', 'Den', '%']],
      body: kpis.indicators.map((i) => [
        i.code + (i.headline ? ' ★' : ''), i.name, String(i.num),
        i.den == null ? '—' : String(i.den), i.pct == null ? '—' : i.pct + '%',
      ]),
      styles: { fontSize: 8 },
      headStyles: { fillColor: [37, 99, 235] },
    });
    doc.autoTable({
      startY: doc.lastAutoTable.finalY + 6,
      head: [['Code', 'Numerator / denominator definition']],
      body: kpis.indicators.map((i) => [i.code, i.note]),
      styles: { fontSize: 7 },
      headStyles: { fillColor: [100, 116, 139] },
    });
    doc.save(`maternity-report-${month}.pdf`);
  }


  /* ================= HMIS MONTHLY REPORT — Rwanda HMIS, Maternité sections =================
     Data elements follow the "Health Center HMIS Monthly Report / CPN_Maternité" form:
       XIV. Deliveries at health facility / Accouchement à la formation sanitaire
       XV.  Postnatal care
     Rows with a calc() are computed live from the register; rows the register does not
     capture (perineal tears, AMTSL, breastfeeding, depression screening, …) render “—”
     and are completed by hand on the printed form. */

  /* XIII — two value columns (Received cases / Deaths). ca/de are calc functions or absent.
     Severe pre-eclampsia and severe anemia are read from the ANC contacts dated in the
     month (BP + proteinuria + Hb are captured); the other complications are hand-filled. */
  const HMIS_XIII = [
    { n: 1,  en: 'Total number of abortions', fr: '' },
    { n: 2,  en: 'Spontaneous abortions', fr: '' },
    { n: 3,  en: 'Threatened abortion', fr: 'Menace d’avortement' },
    { n: 4,  en: 'Antepartum Haemorrhage (APH)', fr: 'Hémorragie prénatale' },
    { n: 5,  en: 'Post-partum hemorrhage (PPH)', fr: 'Hémorragie du post-partum (PPH)' },
    { n: 6,  en: 'Other postpartum infection', fr: 'Infection puerpérale (après accouchement par voie basse)' },
    { n: 7,  en: 'Prolonged or obstructed labor', fr: 'Travail prolongé (ou dystocie mécanique)' },
    { n: 8,  en: 'Eclampsia', fr: 'Eclampsie' },
    { n: 9,  en: 'Severe Pre-Eclampsia / Eclampsia', fr: 'Pré-éclampsie sévère',
      ca: (c) => c.rows.filter((r) => r.sPE).length },
    { n: 10, en: 'Other direct obstetrical complications', fr: 'Autres complications obstétricales directes' },
    { n: 11, en: 'Anemia severe (<7 g/dl)', fr: 'Anémie sévère (<7 g/dl)',
      ca: (c) => c.rows.filter((r) => r.sAn).length },
    { n: 12, en: 'HIV / opportunistic infections', fr: 'VIH infections opportunistes' },
    { n: 13, en: 'Other indirect obstetrical complications', fr: 'Autres complications obstétricales indirectes' },
  ];

  /* B — Emergency Obstetric and Neonatal Care interventions (Basic). One Total column.
     None of these interventions are captured by the register yet — hand-filled.
     Row C (referrals for emergency care) IS computed: referrals dated after her delivery. */
  const HMIS_B = [
    { n: 1, en: 'Intravenous antibiotics to manage obstetrical infections', fr: 'Cas ayant reçu les antibiotiques intraveineux' },
    { n: 2, en: 'Mother received parenteral uterotonic drugs (oxytocin) to manage PPH', fr: 'Femmes ayant reçu l’ocytocine pour traiter la PPH' },
    { n: 3, en: 'Manual removal of placenta', fr: 'Délivrance manuelle du placenta' },
    { n: 4, en: 'Post-abortion care (manual vacuum aspiration or curettage)', fr: 'Soins post-abortum' },
    { n: 5, en: 'Delivery by vacuum extraction', fr: 'Accouchement par ventouse obstétricale' },
    { n: 6, en: 'Pre- and eclampsia cases receiving magnesium sulfate', fr: 'Cas de (pré-)éclampsie ayant reçu le sulfate de magnésium' },
  ];

  const HMIS_XIV = [
    { n: 1,  en: 'Deliveries at health facility, total', fr: 'Accouchements, total',
      calc: (c) => c.fac.length },
    { n: 2,  en: 'Delivery complicated by perineal tear (second-, third-, fourth degree)', fr: 'Accouchement compliqué par déchirure périnéale' },
    { n: 3,  en: 'Cleft palate or cleft lip', fr: 'Bec de lièvre ou fente palatine' },
    { n: 4,  en: 'Other congenital malformation', fr: 'Autre malformation congénitale' },
    { n: 5,  en: 'Deliveries under 14 years', fr: 'Accouchement, femmes moins de 15 ans',
      calc: (c) => c.fac.filter((r) => r.ageAtDel != null && r.ageAtDel < 14).length },
    { n: 6,  en: 'Deliveries 14 – 17 years', fr: '',
      calc: (c) => c.fac.filter((r) => r.ageAtDel >= 14 && r.ageAtDel <= 17).length },
    { n: 7,  en: 'Deliveries 18 – 19 years', fr: '',
      calc: (c) => c.fac.filter((r) => r.ageAtDel >= 18 && r.ageAtDel <= 19).length },
    { n: 8,  en: 'Multiple pregnancies (women who delivered twins, triplets, etc.)', fr: 'Grossesses multiples (jumeaux, triplés…)' },
    { n: 9,  en: 'Women consulted for risk of premature delivery between 24–34 weeks', fr: 'Femmes consultées pour risque d’accouchement prématuré (24–34 SA)' },
    { n: 10, en: 'Women consulted for risk of premature delivery before 34 weeks who received corticosteroids', fr: '' },
    { n: 11, en: 'Women consulted with preterm premature rupture of membranes (PPROM)', fr: '' },
    { n: 12, en: 'Women with PPROM who received prophylactic antibiotics', fr: '' },
    { n: 13, en: 'Women who received oxytocin immediately after birth (AMTSL)', fr: 'Femmes ayant reçu l’ocytocine immédiatement après la naissance (GATPA)' },
    { n: 14, en: 'Maternal deaths during labor, delivery and 24 hours after delivery', fr: 'Décès maternel pendant le travail, l’accouchement et 24 h après',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'maternal_death').length },
    { n: 15, en: 'Mothers in labor referred to higher level for delivery', fr: 'Femmes en travail transférées au niveau supérieur',
      calc: (c) => c.rows.filter((r) => r.refsPre.length > 0).length },
    { n: 16, en: 'Births, live', fr: 'Naissances vivantes',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'live_birth').length },
    { n: 17, en: 'Birth weight <2500 g (alive)', fr: 'Poids à la naissance < 2500 g (nouveau-nés vivants)',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'live_birth' && r.bw != null && r.bw < 2500).length },
    { n: 18, en: 'Premature newborn (alive, 22–37 weeks)', fr: 'Nouveau-nés vivants prématurés (22–37 SA)',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'live_birth' && r.gaWeeks != null && r.gaWeeks >= 22 && r.gaWeeks < 37).length },
    { n: 19, en: 'Birth weight ≤2000 g (alive newborns)', fr: 'Poids à la naissance ≤ 2000 g (nouveau-nés vivants)',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'live_birth' && r.bw != null && r.bw <= 2000).length },
    { n: 20, en: 'Stillbirths (≥28 weeks or ≥1000 g), all', fr: 'Morts-nés (≥ 28 SA ou ≥ 1000 g), tous',
      calc: (c) => c.fac.filter((r) => r.del.outcome === 'stillbirth').length },
    { n: 21, en: 'Stillbirths macerated (≥28 weeks or ≥1000 g)', fr: 'Morts-nés macérés' },
    { n: 22, en: 'Stillbirths fresh (≥2500 g)', fr: 'Morts-nés frais pesant 2500 g au moins' },
    { n: 23, en: 'Deaths at birth of live-born babies (within 30 minutes)', fr: 'Décès à la naissance (endéans 30 minutes)' },
    { n: 24, en: 'Newborns breastfed within 1 hour of delivery', fr: 'Nouveau-nés mis au sein endéans la première heure' },
    { n: 25, en: 'Live newborns who didn’t cry/breathe at birth', fr: 'Nouveau-nés vivants qui n’ont pas crié à la naissance' },
    { n: 26, en: 'Newborns who didn’t cry/breathe at birth, resuscitated successfully', fr: '' },
    { n: 27, en: 'Women accompanied by their partners during delivery at health facility', fr: '' },
    { n: 28, en: 'Person with disabilities', fr: '',
      calc: (c) => c.fac.filter((r) => r.p.disability).length },
  ];

  /* XV — two value columns (Mother / Newborn). mo/nb are calc functions or absent. */
  const HMIS_XV = [
    { n: 1,  en: 'PNC1 visit at 24th hour of birth', fr: 'CPoN1 endéans 24 heures',
      mo: (c) => c.pncByTiming('within_24h'), nb: (c) => c.pncByTiming('within_24h') },
    { n: 2,  en: 'Mothers screened for anemia during PNC1 visit', fr: 'Mères dépistées pour anémie pendant la CPoN1' },
    { n: 3,  en: 'Mothers received Iron/Folic Acid during PNC1 visit', fr: 'Mères ayant reçu le fer/acide folique pendant la CPoN1' },
    { n: 4,  en: 'PNC2 visit at 3rd day after birth', fr: 'CPoN2 au 3ème jour après la naissance',
      mo: (c) => c.pncByTiming('day3'), nb: (c) => c.pncByTiming('day3') },
    { n: 5,  en: 'PNC3 visit between 7th and 14th day after birth', fr: 'CPoN3 entre le 7ème et le 14ème jour',
      mo: (c) => c.pncByTiming('day7'), nb: (c) => c.pncByTiming('day7') },
    { n: 6,  en: 'PNC4 visit at 6 weeks (42 days) after birth', fr: 'CPoN4 à 6 semaines (42ème jour)',
      mo: (c) => c.pncByTiming('week6'), nb: (c) => c.pncByTiming('week6') },
    { n: 7,  en: 'Mothers screened by MUAC for malnutrition during PNC4 visit', fr: 'Mères dépistées pour malnutrition (MUAC) pendant la CPoN4' },
    { n: 8,  en: 'Mothers malnourished (MUAC < 21 cm) during PNC4 visit', fr: '' },
    { n: 9,  en: 'Mothers screened for anemia during PNC4 visit', fr: '' },
    { n: 10, en: 'Mothers with anemia (Hb < 9.5 g/dl) detected during PNC visits (PNC1 and PNC4)', fr: '' },
    { n: 11, en: 'Mothers screened for depression at PNC1 visit', fr: '' },
    { n: 12, en: 'Mothers screened with moderate and severe depression (PHQ9) at PNC1 visit', fr: '' },
  ];

  /** Month cohort for the HMIS form: deliveries, referrals and PNC contacts dated in the month. */
  function hmisMatCohort(month) {
    const inM = (d) => !!d && String(d).slice(0, 7) === month;
    const rows = MATData.patients.map((p) => {
      const m = p.maternity || {};
      const anyDel = m.delivery || null;                            // her delivery, whatever the month
      const del = anyDel && inM(anyDel.date) ? anyDel : null;       // delivery inside the reporting month
      const ga = del ? L.gestationalAge(p.pregnancy, del.date) : null;
      const refs = (m.referrals || []).filter((r) => inM(r.date));
      // complication screening from her ANC contacts dated in the month
      const vis = (p.visits || []).filter((v) => inM(v.date));
      const sPE = vis.some((v) => v.sbp != null
        && ((v.sbp >= 160 || v.dbp >= 110) || ((v.sbp >= 140 || v.dbp >= 90) && v.proteinuria)));
      const sAn = vis.some((v) => { const h = L.normalizeHb(v.hb); return h && h.value < 7; });
      return {
        p, del, sPE, sAn,
        bw: del ? (del.birthWeightG ?? null) : null,
        ageAtDel: del && p.dob ? Math.floor((new Date(del.date) - new Date(p.dob)) / (365.25 * 86400000)) : null,
        gaWeeks: ga && !ga.invalid ? ga.weeks : null,
        refs,
        // referred BEFORE her delivery (or not yet delivered) = in labor / for delivery;
        // referred AFTER her delivery = emergency care for a complication (row C)
        refsPre: refs.filter((r) => !anyDel || r.date <= anyDel.date),
        refsPost: refs.filter((r) => anyDel && r.date > anyDel.date),
        pnc: (m.pncVisits || []).filter((v) => inM(v.date)),
      };
    });
    return {
      rows,
      fac: rows.filter((r) => r.del && r.del.place === 'Facility'),
      inM, month,
      pncByTiming: (t) => rows.reduce((s, r) => s + r.pnc.filter((v) => v.timing === t).length, 0),
    };
  }

  const hmVal = (v) => v == null
    ? '<span style="color:var(--muted);" title="Not captured by this register — complete by hand">—</span>'
    : `<b>${v}</b>`;

  function hmisMonths() {
    // every month with a maternity event, newest first; always include the current month
    const set = new Set([THIS_MONTH]);
    MATData.patients.forEach((p) => {
      const m = p.maternity || {};
      if (m.delivery) set.add(m.delivery.date.slice(0, 7));
      (m.referrals || []).forEach((r) => set.add(r.date.slice(0, 7)));
      (m.pncVisits || []).forEach((v) => set.add(v.date.slice(0, 7)));
    });
    return [...set].sort().reverse();
  }

  function renderHMISReport() {
    const rep = $('#hm-report');
    if (!rep) return;
    const months = hmisMonths();
    if (!state.hmMonth || !months.includes(state.hmMonth)) state.hmMonth = months[0];
    $('#hm-month').innerHTML = months.map((m) =>
      `<option value="${m}" ${m === state.hmMonth ? 'selected' : ''}>${monthLabel(m)}</option>`).join('');

    const c = hmisMatCohort(state.hmMonth);
    const xiii = HMIS_XIII.map((r) => ({ ...r, caVal: r.ca ? r.ca(c) : null, deVal: r.de ? r.de(c) : null }));
    const refsC = c.rows.filter((r) => r.refsPost.length > 0).length;
    const xiv = HMIS_XIV.map((r) => ({ ...r, value: r.calc ? r.calc(c) : null }));
    const xv = HMIS_XV.map((r) => ({ ...r, mVal: r.mo ? r.mo(c) : null, nVal: r.nb ? r.nb(c) : null }));

    rep.innerHTML = `
      <div class="hm-sheet">
        <div class="hm-head">
          <span>HMIS</span>
          <b>Health Center HMIS Monthly Report — Maternité</b>
          <span>${new Date().toLocaleDateString('en-GB')}</span>
        </div>
        <div class="hm-title">XIII. Obstetrical Complications / Complications Obstétricales</div>
        <div class="hm-meta">
          <span><b>Facility:</b> ${esc(FACILITY)}</span>
          <span><b>Reporting period:</b> ${monthLabel(state.hmMonth)}</span>
          <span><b>Prepared by:</b> ${esc(USER.name)}${USER.role ? ' — ' + esc(USER.role) : ''}</span>
        </div>
        <table class="hm-table">
          <thead><tr><th style="width:34px;">a</th><th>Cases and Deaths / Cas et Décès</th><th style="width:100px;">Received cases</th><th style="width:100px;">Deaths / Décès</th></tr></thead>
          <tbody>
            ${xiii.map((r) => `
              <tr>
                <td class="hm-n">${r.n}</td>
                <td class="hm-el">${esc(r.en)}${r.fr ? ` / <i>${esc(r.fr)}</i>` : ''}</td>
                <td class="hm-val">${hmVal(r.caVal)}</td>
                <td class="hm-val">${hmVal(r.deVal)}</td>
              </tr>`).join('')}
          </tbody>
        </table>

        <div class="hm-title" style="margin-top:22px;">B. Emergency Obstetric and Neonatal Care Interventions (Basic) / Soins obstétricaux et néonatals d’urgence</div>
        <table class="hm-table">
          <thead><tr><th style="width:34px;">#</th><th>Intervention</th><th style="width:110px;">Total</th></tr></thead>
          <tbody>
            ${HMIS_B.map((r) => `
              <tr>
                <td class="hm-n">${r.n}</td>
                <td class="hm-el">${esc(r.en)}${r.fr ? ` / <i>${esc(r.fr)}</i>` : ''}</td>
                <td class="hm-val">${hmVal(null)}</td>
              </tr>`).join('')}
            <tr>
              <td class="hm-n"><b>C</b></td>
              <td class="hm-el">Women with obstetrical complications during labor or after delivery referred to higher level for emergency care / <i>Femmes avec complications obstétricales transférées au niveau supérieur pour soins d’urgence</i></td>
              <td class="hm-val">${hmVal(refsC)}</td>
            </tr>
          </tbody>
        </table>

        <div class="hm-title" style="margin-top:22px;">XIV. Deliveries at health facility / Accouchement à la formation sanitaire</div>
        <table class="hm-table">
          <thead><tr><th style="width:34px;">#</th><th>Data element</th><th style="width:110px;">Number</th></tr></thead>
          <tbody>
            ${xiv.map((r) => `
              <tr>
                <td class="hm-n">${r.n}</td>
                <td class="hm-el">${esc(r.en)}${r.fr ? ` / <i>${esc(r.fr)}</i>` : ''}</td>
                <td class="hm-val">${hmVal(r.value)}</td>
              </tr>`).join('')}
          </tbody>
        </table>

        <div class="hm-title" style="margin-top:22px;">XV. Postnatal care</div>
        <table class="hm-table">
          <thead><tr><th style="width:34px;">#</th><th>Data element</th><th style="width:90px;">Mother</th><th style="width:90px;">Newborn</th></tr></thead>
          <tbody>
            ${xv.map((r) => `
              <tr>
                <td class="hm-n">${r.n}</td>
                <td class="hm-el">${esc(r.en)}${r.fr ? ` / <i>${esc(r.fr)}</i>` : ''}</td>
                <td class="hm-val">${hmVal(r.mVal)}</td>
                <td class="hm-val">${hmVal(r.nVal)}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>`;
    injectIcons(rep);
  }

  function hmisPdf() {
    const jsPDFctor = window.jspdf && window.jspdf.jsPDF;
    if (!jsPDFctor || typeof jsPDFctor.API.autoTable !== 'function') { window.print(); return; }
    const c = hmisMatCohort(state.hmMonth);
    const period = monthLabel(state.hmMonth);
    const doc = new jsPDFctor({ unit: 'pt', format: 'a4' });
    const W = doc.internal.pageSize.getWidth();
    const v = (x) => x == null ? '' : String(x);

    const style = {
      styles: { fontSize: 7.5, cellPadding: 3, lineColor: [0, 0, 0], lineWidth: 0.4, textColor: [0, 0, 0] },
      headStyles: { fillColor: [27, 59, 111], textColor: 255, fontStyle: 'bold', halign: 'left' },
      theme: 'grid', margin: { left: 40, right: 40 },
    };
    const section = (title) => {
      let y = doc.lastAutoTable ? doc.lastAutoTable.finalY + 24 : 80;
      if (y > doc.internal.pageSize.getHeight() - 120) { doc.addPage(); y = 40; }
      doc.setFontSize(11); doc.setTextColor(0); doc.setFont(undefined, 'bold');
      doc.text(title, 40, y);
      doc.setFont(undefined, 'normal');
      return y + 8;
    };

    doc.setFontSize(8); doc.setTextColor(110);
    doc.text('HMIS', 40, 32);
    doc.text('Health Center HMIS Monthly Report — Maternité', W / 2, 32, { align: 'center' });
    doc.text(new Date().toLocaleDateString('en-GB'), W - 40, 32, { align: 'right' });
    doc.setFontSize(11); doc.setTextColor(0); doc.setFont(undefined, 'bold');
    doc.text('XIII. Obstetrical Complications / Complications Obstétricales', 40, 54);
    doc.setFont(undefined, 'normal'); doc.setFontSize(9);
    const preparedBy = USER.name + (USER.role ? ' — ' + USER.role : '');
    doc.text(`Facility: ${FACILITY}     Reporting period: ${period}     Prepared by: ${preparedBy}`, 40, 70);

    doc.autoTable({
      startY: 80,
      head: [['a', 'Cases and Deaths / Cas et Décès', 'Received cases', 'Deaths']],
      body: HMIS_XIII.map((r) => [r.n, r.en + (r.fr ? ' / ' + r.fr : ''), v(r.ca ? r.ca(c) : null), v(r.de ? r.de(c) : null)]),
      columnStyles: { 0: { cellWidth: 22, halign: 'center' }, 2: { cellWidth: 62, halign: 'center', fontStyle: 'bold' }, 3: { cellWidth: 62, halign: 'center', fontStyle: 'bold' } },
      ...style,
    });

    doc.autoTable({
      startY: section('B. Emergency Obstetric and Neonatal Care Interventions (Basic)'),
      head: [['#', 'Intervention', 'Total']],
      body: HMIS_B.map((r) => [r.n, r.en + (r.fr ? ' / ' + r.fr : ''), ''])
        .concat([['C', 'Women with obstetrical complications during labor or after delivery referred to higher level for emergency care', v(c.rows.filter((r) => r.refsPost.length > 0).length)]]),
      columnStyles: { 0: { cellWidth: 22, halign: 'center' }, 2: { cellWidth: 70, halign: 'center', fontStyle: 'bold' } },
      ...style,
    });

    doc.autoTable({
      startY: section('XIV. Deliveries at health facility / Accouchement à la formation sanitaire'),
      head: [['#', 'Data element', 'Number']],
      body: HMIS_XIV.map((r) => [r.n, r.en + (r.fr ? ' / ' + r.fr : ''), v(r.calc ? r.calc(c) : null)]),
      columnStyles: { 0: { cellWidth: 22, halign: 'center' }, 2: { cellWidth: 70, halign: 'center', fontStyle: 'bold' } },
      ...style,
    });

    doc.autoTable({
      startY: section('XV. Postnatal care'),
      head: [['#', 'Data element', 'Mother', 'Newborn']],
      body: HMIS_XV.map((r) => [r.n, r.en + (r.fr ? ' / ' + r.fr : ''), v(r.mo ? r.mo(c) : null), v(r.nb ? r.nb(c) : null)]),
      styles: { fontSize: 7.5, cellPadding: 3, lineColor: [0, 0, 0], lineWidth: 0.4, textColor: [0, 0, 0] },
      headStyles: { fillColor: [27, 59, 111], textColor: 255, fontStyle: 'bold', halign: 'left' },
      columnStyles: { 0: { cellWidth: 22, halign: 'center' }, 2: { cellWidth: 56, halign: 'center', fontStyle: 'bold' }, 3: { cellWidth: 56, halign: 'center', fontStyle: 'bold' } },
      theme: 'grid', margin: { left: 40, right: 40 },
      didDrawPage: () => {
        doc.setFontSize(7.5); doc.setTextColor(110);
        doc.text(`Page ${doc.internal.getNumberOfPages()}`, W - 40, doc.internal.pageSize.getHeight() - 20, { align: 'right' });
        doc.setTextColor(0);
      },
    });
    doc.save(`HMIS_Maternite_${state.hmMonth}_${FACILITY.replace(/\s+/g, '-')}.pdf`);
  }

  /* ================= MATERNITY REGISTER — every recorded delivery ================= */

  function regAllRows() {
    return MATData.patients
      .filter((p) => p.maternity && p.maternity.delivery)
      .map((p) => {
        const del = p.maternity.delivery;
        const steps = L.pncStatus(del, p.maternity.pncVisits);
        const next = L.nextPnc(del, p.maternity.pncVisits, TODAY);
        const refs = p.maternity.referrals || [];
        return { patient: p, del, steps, next, refs, risk: profileOf(p), edd: L.derivedEdd(p.pregnancy) };
      });
  }

  const REG_SORTS = {
    date: (a, b) => b.del.date.localeCompare(a.del.date),
    name: (a, b) => a.patient.name.localeCompare(b.patient.name),
    id: (a, b) => a.patient.id.localeCompare(b.patient.id),
    risk: (a, b) => b.risk.score - a.risk.score,
  };

  function regFiltered() {
    let rows = regAllRows();
    if (state.regMonth !== 'all') rows = rows.filter((r) => r.del.date.slice(0, 7) === state.regMonth);
    if (state.regPlace !== 'all') rows = rows.filter((r) => r.del.place === state.regPlace);
    if (state.regOutcome !== 'all') rows = rows.filter((r) => r.del.outcome === state.regOutcome);
    if (state.regSearch) {
      const q = state.regSearch.toLowerCase().replace(/\s/g, '');
      rows = rows.filter((r) => {
        const p = r.patient, lo = p.location || {};
        return (p.name + (p.registeredName || '') + p.id + (p.upid || '') + (p.phone || '') + (p.nid || '') + [lo.sector, lo.cell, lo.village].join(' '))
          .toLowerCase().replace(/\s/g, '').includes(q);
      });
    }
    return rows.sort(REG_SORTS[state.regSort] || REG_SORTS.date);
  }

  function renderRegister() {
    const host = $('#reg-body');
    if (!host) return;
    const opt = (v, l, cur) => `<option value="${v}" ${String(cur) === String(v) ? 'selected' : ''}>${l}</option>`;

    const months = [...new Set(regAllRows().map((r) => r.del.date.slice(0, 7)))].sort().reverse();
    $('#reg-month').innerHTML = opt('all', 'Month: All', state.regMonth)
      + months.map((m) => opt(m, monthLabel(m), state.regMonth)).join('');
    $('#reg-place').innerHTML = opt('all', 'Place: All', state.regPlace)
      + ['Facility', 'Hospital', 'Home', 'Other'].map((pl) => opt(pl, pl, state.regPlace)).join('');
    $('#reg-outcome').innerHTML = opt('all', 'Outcome: All', state.regOutcome)
      + opt('live_birth', 'Live birth', state.regOutcome)
      + opt('stillbirth', 'Stillbirth', state.regOutcome)
      + opt('maternal_death', 'Maternal death', state.regOutcome);
    $('#reg-sort').innerHTML = opt('date', 'Sort: Newest delivery', state.regSort)
      + opt('name', 'Sort: Name A–Z', state.regSort) + opt('id', 'Sort: UPID', state.regSort)
      + opt('risk', 'Sort: Risk', state.regSort);
    $('#reg-per').innerHTML = ['10', '15', '25', '50', '100'].map((n) => opt(n, n + ' per page', state.regPer)).join('')
      + opt('all', 'Show all', state.regPer);

    const rows = regFiltered();
    const per = state.regPer === 'all' ? Math.max(1, rows.length) : Number(state.regPer);
    const pages = Math.max(1, Math.ceil(rows.length / per));
    if (state.regPage > pages) state.regPage = pages;
    if (state.regPage < 1) state.regPage = 1;
    const slice = rows.slice((state.regPage - 1) * per, state.regPage * per);

    const outcomeBadge = (o) =>
      o === 'live_birth' ? '<span class="badge success">Live birth</span>' :
      o === 'stillbirth' ? '<span class="badge danger">Stillbirth</span>' :
        '<span class="badge danger">Maternal death</span>';

    host.innerHTML = slice.length ? slice.map((r) => {
      const p = r.patient, lo = p.location || {};
      const ini = p.name.split(' ').map((w) => w[0]).slice(0, 2).join('');
      const sinceDel = L.daysBetween(L.parseDate(r.del.date), L.parseDate(TODAY));
      const track = r.steps.map((s) => {
        const missed = !s.done && sinceDel > s.win[1];
        const cls = s.done ? 'done' : (r.next && r.next.touchpoint.key === s.key && r.next.status !== 'upcoming' ? 'due' : (missed ? 'miss' : ''));
        return `<span class="pnc-step ${cls}" title="${esc(s.label)}${s.done ? ' — done' : missed ? ' — missed' : ''}">${esc(s.short)}</span>`;
      }).join('');
      const fp = r.del.fp && r.del.fp.method;
      const lastRef = r.refs.length ? r.refs[r.refs.length - 1] : null;
      return `<tr class="rowlink" data-pid="${p.id}">
        <td><div class="pat"><div class="ava">${ini}</div><div class="info">
          <div class="name">${esc(p.name)}</div><div class="id">${p.id}</div></div></div></td>
        <td>${L.age(p.dob, r.del.date) ?? '—'}</td>
        <td>${esc(p.phone || '—')}</td>
        <td>${esc(p.insurance || '—')}</td>
        <td>${esc(lo.village || '—')}<div class="rg-sub">${esc(lo.cell || '—')} · ${esc(lo.sector || '—')}</div></td>
        <td>G${p.pregnancy.gravida ?? '?'}P${p.pregnancy.para ?? '?'}</td>
        <td>${r.edd ? fmtShort(r.edd) : '—'}</td>
        <td><b>${fmtDate(r.del.date)}</b></td>
        <td>${placeBadge(r.del.place)}<div class="rg-sub">${esc(modeLabel(r.del.mode || '—'))}</div></td>
        <td>${outcomeBadge(r.del.outcome)}</td>
        <td>${r.del.birthWeightG != null ? r.del.birthWeightG + ' g' : '—'}</td>
        <td><div class="pnc-track">${track}</div></td>
        <td>${r.next ? `${fmtShort(r.next.appointment)}<div class="rg-sub">${esc(r.next.touchpoint.label)}${r.next.status === 'overdue' ? ` · <span style="color:var(--danger);font-weight:700;">${r.next.overdueDays}d late</span>` : ''}</div>` : '<span class="badge success">Complete</span>'}</td>
        <td>${fp ? esc(L.FP_METHODS[r.del.fp.method] || r.del.fp.method) : '<span class="badge outline">none</span>'}</td>
        <td>${lastRef ? `${esc(lastRef.to)}<div class="rg-sub">${fmtShort(lastRef.date)}</div>` : '—'}</td>
        <td>${riskBadge(r.risk)}</td>
      </tr>`;
    }).join('') : '<tr class="empty-row"><td colspan="16">No deliveries match these filters.</td></tr>';

    $('#reg-count').textContent = `${rows.length} of ${regAllRows().length} recorded deliveries`;
    $('#reg-pageinfo').innerHTML = rows.length
      ? `Showing <b>${(state.regPage - 1) * per + 1}–${Math.min(state.regPage * per, rows.length)}</b> of <b>${rows.length}</b> · page ${state.regPage} of ${pages}`
      : 'No results';
    const win = [];
    for (let i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - state.regPage) <= 2) win.push(i);
      else if (win[win.length - 1] !== '…') win.push('…');
    }
    const first = state.regPage === 1, lastP = state.regPage === pages;
    $('#reg-pager').innerHTML =
      `<button ${first ? 'disabled' : ''} data-regpg="1" title="First page">«</button>` +
      `<button ${first ? 'disabled' : ''} data-regpg="${state.regPage - 1}" title="Previous">‹</button>` +
      win.map((i) => i === '…' ? '<button class="gap" disabled>…</button>'
        : `<button class="${i === state.regPage ? 'active' : ''}" data-regpg="${i}">${i}</button>`).join('') +
      `<button ${lastP ? 'disabled' : ''} data-regpg="${state.regPage + 1}" title="Next">›</button>` +
      `<button ${lastP ? 'disabled' : ''} data-regpg="${pages}" title="Last page">»</button>`;
  }

  const REG_COLS = [
    ['UPID', (r) => r.patient.id], ['Name', (r) => r.patient.name],
    ['Age at delivery', (r) => L.age(r.patient.dob, r.del.date) ?? ''],
    ['Phone', (r) => r.patient.phone || ''], ['National ID', (r) => r.patient.nid || ''],
    ['Insurance', (r) => r.patient.insurance || ''],
    ['Sector', (r) => (r.patient.location || {}).sector || ''],
    ['Cell', (r) => (r.patient.location || {}).cell || ''],
    ['Village', (r) => (r.patient.location || {}).village || ''],
    ['Gravida', (r) => r.patient.pregnancy.gravida ?? ''], ['Para', (r) => r.patient.pregnancy.para ?? ''],
    ['EDD', (r) => r.edd || ''],
    ['Delivery date', (r) => r.del.date], ['Place', (r) => r.del.place],
    ['Mode', (r) => modeLabel(r.del.mode || '')], ['Outcome', (r) => r.del.outcome],
    ['Birth weight (g)', (r) => r.del.birthWeightG ?? ''],
    ['PNC done', (r) => r.steps.filter((s) => s.done).map((s) => s.short).join('; ')],
    ['Next PNC', (r) => r.next ? r.next.appointment : 'complete'],
    ['FP method', (r) => r.del.fp && r.del.fp.method ? (L.FP_METHODS[r.del.fp.method] || r.del.fp.method) : ''],
    ['Referred to', (r) => r.refs.map((x) => `${x.to} (${x.date})`).join('; ')],
    ['Risk', (r) => r.risk.label], ['Risk score', (r) => r.risk.score],
  ];

  function regExportCsv() {
    const rows = regFiltered();
    const q = (s) => `"${String(s ?? '').replace(/"/g, '""')}"`;
    const csv = [REG_COLS.map((c) => q(c[0])).join(',')]
      .concat(rows.map((r) => REG_COLS.map((c) => q(c[1](r))).join(','))).join('\r\n');
    const url = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8;' }));
    const a = document.createElement('a');
    a.href = url; a.download = `Maternity_register_${TODAY}.csv`;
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
    doc.text('Maternity Register', 30, 32);
    doc.setFont(undefined, 'normal'); doc.setFontSize(8.5);
    doc.text(`${FACILITY} · ${rows.length} deliveries · printed ${new Date().toLocaleDateString('en-GB')}`, 30, 46);
    doc.autoTable({
      startY: 56,
      head: [['UPID', 'Name', 'Age', 'Village', 'G/P', 'EDD', 'Delivered', 'Place', 'Mode', 'Outcome', 'BW (g)', 'PNC done', 'Next PNC', 'FP', 'Referral', 'Risk']],
      body: rows.map((r) => [
        r.patient.id, r.patient.name, L.age(r.patient.dob, r.del.date) ?? '',
        (r.patient.location || {}).village || '',
        `G${r.patient.pregnancy.gravida ?? '?'}P${r.patient.pregnancy.para ?? '?'}`,
        r.edd || '', r.del.date, r.del.place, modeLabel(r.del.mode || ''), r.del.outcome,
        r.del.birthWeightG ?? '', r.steps.filter((s) => s.done).map((s) => s.short).join(' '),
        r.next ? r.next.appointment : 'complete',
        r.del.fp && r.del.fp.method ? (L.FP_METHODS[r.del.fp.method] || r.del.fp.method) : '',
        r.refs.map((x) => x.to).join('; '), r.risk.label,
      ]),
      styles: { fontSize: 6.5, cellPadding: 2.5, lineColor: [200, 205, 212], lineWidth: 0.3 },
      headStyles: { fillColor: [27, 59, 111], textColor: 255, fontSize: 6.5 },
      alternateRowStyles: { fillColor: [249, 250, 252] },
      margin: { left: 30, right: 30 },
      didDrawPage: () => {
        doc.setFontSize(7); doc.setTextColor(120);
        doc.text(`Page ${doc.internal.getNumberOfPages()}`, W - 30, doc.internal.pageSize.getHeight() - 16, { align: 'right' });
        doc.setTextColor(0);
      },
    });
    doc.save(`Maternity_register_${TODAY}.pdf`);
  }

  /** Render whichever Reports & Register tab is active. */
  function renderRR() {
    const active = $('#rr-tabs .disease-tab.active');
    const tab = active ? active.dataset.rrtab : 'hmis';
    if (tab === 'hmis') renderHMISReport();
    else if (tab === 'register') { renderRegister(); injectIcons($('#rrtab-register')); }
    else renderReport();
  }


  /* ================= PATIENT MODAL ================= */
  /* Same shell, tabs and interaction grammar as the ANC module's record modal:
     Overview · Timeline · Follow-up — plus a maternity-only Record tab. The
     follow-up log is read from and written to the ANC module's API, so both
     modules see one shared action history per woman. */

  let modalPid = null;

  const kv = (k, v) => `<div class="kv"><span class="k">${k}</span><span class="v">${v}</span></div>`;
  const TRI_LABEL = { 1: '1st trimester', 2: '2nd trimester', 3: '3rd trimester' };

  const sortedVisits = (p) => [...(p.visits || [])].sort((a, b) => String(a.date).localeCompare(String(b.date)));
  const EMPTY_VISIT = {
    date: null, contactNo: 0, sbp: null, dbp: null, hb: null, glucose: null,
    proteinuria: false, dangerSigns: [], muacCm: null, weightKg: null,
    provider: null, nextVisit: null, status: 'completed',
  };
  const lastVisitOf = (p) => sortedVisits(p).pop() || { ...EMPTY_VISIT, date: p.pregnancy.registrationDate };

  /* ---- ANC contact timeline (WHO 2016 8-contact schedule) — ported from ANC ---- */
  const ANC_SCHEDULE = [
    { no: 1, wk: 12, win: [0, 13],  target: '≤ 12 weeks', tasks: ['Register + full history', 'Baseline BP, weight, height', 'Hb + blood group / Rh', 'HIV · syphilis · hepatitis B tests', 'Urinalysis (protein, bacteriuria)', 'Start iron + folic acid', 'TT status / dose 1', 'Book dating ultrasound (<24w)'] },
    { no: 2, wk: 20, win: [13, 24], target: '~ 20 weeks', tasks: ['BP + weight', 'Fundal height + fetal heart', 'Ultrasound (18–22w) if not done', 'Deworming (mebendazole)', 'ITN use + danger-signs education', 'Iron / folate refill'] },
    { no: 3, wk: 26, win: [24, 28], target: '~ 26 weeks', tasks: ['BP + weight', 'Fundal height', 'GDM screen — FBG (24–28w)', 'Repeat Hb if anemic', 'Urine protein', 'Iron / folate refill'] },
    { no: 4, wk: 30, win: [28, 32], target: '~ 30 weeks', tasks: ['BP + weight', 'Fundal height + fetal movements', 'Repeat Hb', 'Repeat HIV / syphilis if indicated', 'TT dose 2 if due', 'Start birth-preparedness plan'] },
    { no: 5, wk: 34, win: [32, 35], target: '~ 34 weeks', tasks: ['BP + weight', 'Fundal height + presentation', 'Review danger signs', 'Confirm facility delivery plan'] },
    { no: 6, wk: 36, win: [36, 37], target: '~ 36 weeks', tasks: ['BP + weight', 'Presentation — refer if breech', 'Repeat Hb', 'Finalize birth plan + transport'] },
    { no: 7, wk: 38, win: [38, 39], target: '~ 38 weeks', tasks: ['BP + weight', 'Fetal movements + FHR', 'Delivery readiness check'] },
    { no: 8, wk: 40, win: [40, 42], target: '~ 40 weeks', tasks: ['BP + weight', 'Post-term plan if 41w+', 'Postpartum FP counselling', 'Verify outcome + register delivery'] },
  ];
  const STATUS_WORD = { booked: 'booked', arrived: 'arrived', in_lab: 'in lab', results: 'results ready', completed: 'completed' };

  /** Everything the modal needs about "her state today" — mirror of ANC's assessVisit. */
  function assessNow(p) {
    const last = lastVisitOf(p);
    const ga = L.gestationalAge(p.pregnancy, TODAY);
    const gaW = ga && !ga.invalid ? ga.weeks : null;
    const hb = L.normalizeHb(last.hb);
    const glucose = L.normalizeGlucose(last.glucose);
    return {
      last, ga, trimester: gaW != null ? L.trimester(gaW) : null, hb, glucose,
      risks: {
        anemia: L.anemiaRisk(hb ? hb.value : null),
        bp: L.bpRisk(last.sbp, last.dbp, gaW, last.proteinuria),
        glycemia: L.glycemiaRisk(glucose),
        muac: L.muacRisk(last.muacCm),
      },
    };
  }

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
        if (v.dangerSigns && v.dangerSigns.length) bits.push(`<span class="bad">⚠ ${esc(v.dangerSigns.join(', '))}</span>`);
        meta = bits.join(' · ');
      } else if (gaW == null) {
        state = 'upcoming';
        status = '<span class="badge outline">Not schedulable — GA unknown</span>';
        meta = 'Record LMP or EDD to project this contact.';
      } else if (gaW > s.win[1]) {
        state = 'missed';
        dot = '✕';
        status = '<span class="badge danger">Missed</span>';
        meta = `Window (${s.target}) passed — carry pending items into the next contact.`;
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
        <h4>🗓️ ANC contact timeline — WHO 8-contact schedule <span style="float:right;font-weight:600;">${doneCount}/8 attended${missedCount ? ` · <span style="color:var(--danger);">${missedCount} missed</span>` : ''}</span></h4>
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
    const byNo = new Set((p.visits || []).map((v) => v.contactNo));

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
        <h4>📈 Journey & compliance</h4>
        <div class="js-grid">
          <div>${compHtml}</div>
          <div>${jourHtml}</div>
        </div>
      </div>`;
  }

  /* ---- follow-up action log — shared with the ANC module via its API ---- */
  const FU_TYPES = [
    ['call', 'Phone call', 'phone'],
    ['chw', 'CHW reach-out', 'users'],
    ['sms', 'SMS reminder', 'sms'],
    ['home', 'Home visit', 'home'],
    ['ref', 'Facility referral', 'send'],
  ];
  const FU_OUTCOMES = [
    ['Reached — will attend', 'success'],
    ['Traced — will attend', 'success'],
    ['Message sent', 'success'],
    ['No answer', 'warning'],
    ['Phone off / wrong number', 'warning'],
    ['Reached — refused', 'danger'],
    ['Not found', 'danger'],
    ['Referred onward', 'info'],
    ['Assigned to CHW', 'info'],
    ['Assignment closed', 'gray'],
  ];
  const followupLog = new Map();   // patient id -> actions, newest first
  const fuAssign = new Map();      // patient id -> the open CHW assignment

  function hydrateFollowups(data) {
    followupLog.clear();
    fuAssign.clear();
    Object.entries((data && data.followups) || {}).forEach(([pid, list]) => followupLog.set(pid, list));
    Object.entries((data && data.chwAssignments) || {}).forEach(([pid, a]) => fuAssign.set(pid, a));
  }

  /** Record an action returned by the API against the patient's local log. */
  function recordAction(pid, action) {
    if (!action) return;
    if (!followupLog.has(pid)) followupLog.set(pid, []);
    followupLog.get(pid).unshift(action);
  }

  /* ---- transient message strip (save failures, lost connection) ---- */
  let notifyTimer = null;
  function notify(message, kind) {
    let el = $('#mat-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'mat-toast';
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

  /** Run an API write behind a button; only settles on success (like the ANC module). */
  function submit(button, action) {
    if (button.dataset.busy === '1') return new Promise(() => {});
    button.dataset.busy = '1';
    button.disabled = true;
    const label = button.innerHTML;
    button.innerHTML = 'Saving…';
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

  const SMS_TPLS = {
    custom: () => '',
    reminder: (p) => {
      const nv = lastVisitOf(p).nextVisit;
      return `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your next visit is due ${nv ? 'on ' + fmtDate(nv) : 'soon'}. Please bring your ANC book. Reply 1 to confirm.`;
    },
    missed: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. You missed your scheduled visit. Please come this week for your check-up — your care matters.`,
    pastedd: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your expected delivery date has passed. Please contact us or come today so we can confirm you and your baby are well.`,
    pnc: (p) => `Hello ${p.name.split(' ')[0]}, this is ${p.facility}. Your postnatal check is due. Please come with your baby for your check-up.`,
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
    }).join('') : '<div class="fu-none">No follow-up actions recorded yet — log the first one above.</div>';
  }

  function renderChwCard(pid) {
    const el = $('#mfu-chw-body');
    if (!el) return;
    const p = MATData.patients.find((x) => x.id === pid);
    const a = fuAssign.get(pid);
    if (a) {
      el.innerHTML = `<div class="fu-assigned">
        ${svgIcon('users', 14)} <span>Assigned to <b>${esc(a.chw)}</b> · ${fmtDate(a.ts.slice(0, 10))}${a.note ? ` · “${esc(a.note)}”` : ''}</span>
        <button class="btn" id="mfu-chw-close" data-fupid="${pid}">Close assignment</button>
      </div>`;
    } else {
      const loc = p.location || {};
      const chws = [
        `Josephine Mukamana — ${loc.village || loc.sector || 'village'}`,
        `Pierre Nsabimana — ${loc.sector || 'sector'}`,
        `Claudine Uwera — ${loc.cell || loc.sector || 'cell'}`,
      ];
      el.innerHTML = `<div class="fu-form">
        <select class="filter-chip" id="mfu-chw-sel">${chws.map((c) => `<option>${c}</option>`).join('')}</select>
        <input id="mfu-chw-note" maxlength="120" placeholder="Instruction — e.g. trace and refer, verify outcome"/>
        <button class="btn primary" id="mfu-chw-assign" data-fupid="${pid}">${svgIcon('users', 12)} Assign</button>
      </div>`;
    }
  }

  /* ---- maternity events card (Timeline tab, below the ANC contacts) ---- */
  function matTimelineCard(p) {
    const m = p.maternity || {};
    const del = m.delivery;
    const next = del ? L.nextPnc(del, m.pncVisits, TODAY) : null;

    const timeline = [];
    (m.referrals || []).forEach((r) => timeline.push({ date: r.date, html: `${svgIcon('send', 12)} Referred to <b>${esc(r.to)}</b> — ${esc(r.reason)}` }));
    if (del) timeline.push({ date: del.date, html: `${svgIcon('baby', 12)} Delivered · ${esc(del.place)}${del.mode ? ' · ' + esc(modeLabel(del.mode)) : ''}${del.outcome !== 'live_birth' ? ` · <span class="badge danger">${esc(del.outcome)}</span>` : ''}` });
    (m.pncVisits || []).forEach((v) => timeline.push({ date: v.date, html: `${svgIcon('steth', 12)} PNC contact (${esc(timingLabel(v.timing))})${v.motherOk && v.babyOk ? '' : ' · <span class="badge danger">complication flagged</span>'}` }));
    if (del && del.fp && del.fp.method) timeline.push({ date: del.fp.date, html: `${svgIcon('shield', 12)} FP enrollment · <b>${esc(L.FP_METHODS[del.fp.method] || del.fp.method)}</b>` });
    timeline.sort((a, b) => (a.date || '').localeCompare(b.date || ''));

    return `
      <div class="field-card full">
        <h4>${svgIcon('activity', 13)} Maternity events — delivery · referrals · PNC · FP</h4>
        ${timeline.length ? timeline.map((t) => `
          <div style="display:flex;gap:8px;padding:5px 0;border-bottom:1px dashed var(--border);font-size:12px;">
            <span style="color:var(--muted);white-space:nowrap;">${fmtShort(t.date)}</span><span>${t.html}</span>
          </div>`).join('') : '<div style="font-size:12px;color:var(--muted);">No maternity events yet — she is still antenatal.</div>'}
        ${next ? `<div class="mat-msg" style="background:var(--info-bg);color:var(--info);margin-top:10px;">
            Next check: <b>${esc(next.touchpoint.label)}</b> · appointment ${fmtShort(next.appointment)}
            (${next.status === 'overdue' ? next.overdueDays + ' days overdue' : next.status})</div>` : ''}
      </div>`;
  }

  function openModal(pid, startTab) {
    const p = MATData.patients.find((x) => x.id === pid);
    if (!p) return;
    modalPid = pid;
    const risk = profileOf(p);
    const a = assessNow(p);
    const last = a.last;

    $('#m-ava').textContent = initials(p.name);
    $('#m-name').textContent = p.name;
    $('#m-sub').textContent = `${p.id} · ${L.age(p.dob, TODAY) ?? '—'} yrs · ${p.insurance || '—'}`;

    // HIV status — always visible in the header, on every tab
    const hiv = p.pregnancy.hivTest;
    const hivBadge = hiv == null
      ? '<span class="badge warning" title="No HIV test on record — offer testing">HIV not tested</span>'
      : hiv.positive
        ? `<span class="badge" style="background:var(--danger);color:#fff;font-weight:800;letter-spacing:.4px;box-shadow:0 0 0 2px var(--danger-bg);" title="Tested positive · ${fmtDate(hiv.date)} — ensure ART / PMTCT follow-up">HIV&nbsp;+</span>`
        : `<span class="badge success" title="Tested negative · ${fmtDate(hiv.date)}">HIV −</span>`;
    $('#m-risk').innerHTML = riskBadge(risk) + ' ' + hivBadge;

    const gaBlock = a.ga
      ? (a.ga.invalid
          ? kv('Gestational age', '<span class="badge danger">Invalid — future LMP</span>')
          : kv('Gestational age', `${a.ga.label} <small>(${a.ga.method})</small>`)
            + kv('Trimester', TRI_LABEL[a.trimester] || '—')
            + kv('EDD', `${a.ga.edd} <small>(${fmtDate(a.ga.edd)})</small>`))
      : kv('Gestational age', '<span class="badge warning">Not computable — no LMP/EDD</span>');

    const hbRow = a.hb
      ? kv('Hemoglobin', `${a.hb.value} g/dL ${a.hb.converted ? `<small>↺ normalized from ${esc(a.hb.original)}</small>` : ''}`)
      : kv('Hemoglobin', '—');
    const gluRow = a.glucose
      ? kv(`Glucose (${a.glucose.type})`, `${a.glucose.value} mg/dL ${a.glucose.converted ? `<small>↺ normalized from ${esc(a.glucose.original)}</small>` : ''}`)
      : kv('Glucose', '—');

    // count timeline states for the tab badge
    const _byNo = new Set((p.visits || []).map((v) => v.contactNo));
    const _gaW = a.ga && !a.ga.invalid ? a.ga.weeks : null;
    const _done = ANC_SCHEDULE.filter((s) => _byNo.has(s.no)).length;
    const _missed = _gaW == null ? 0 : ANC_SCHEDULE.filter((s) => !_byNo.has(s.no) && _gaW > s.win[1]).length;

    const del = p.maternity && p.maternity.delivery;

    const mBody = $('#m-body');
    mBody.classList.add('tabbed');
    mBody.innerHTML = `
      <div class="pmtabs">
        <button class="pmtab active" data-pmtab="overview">${svgIcon('list', 12)} Overview</button>
        <button class="pmtab" data-pmtab="timeline">${svgIcon('calendar', 12)} Timeline
          <span class="pmtab-badge">${_done}/8</span>
          ${_missed ? `<span class="pmtab-badge warn">${_missed} missed</span>` : ''}
        </button>
        <button class="pmtab" data-pmtab="record">${svgIcon('plus', 12)} Record</button>
      </div>
      <div class="pmtab-pane active" id="pmtab-overview">
      ${journeyStatsCard(p, a)}
      <div class="field-card">
        <h4>${svgIcon('user', 13)} Patient</h4>
        ${kv('National ID', p.nid || '—')}${kv('Phone', p.phone || '—')}${kv('Date of birth', p.dob || '—')}${kv('Insurance', p.insurance || '—')}
        ${kv('Partner', p.partner ? esc(p.partner.name) : '<span class="badge outline">not recorded</span>')}
        ${kv('Partner contact', p.partner ? p.partner.phone : '—')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('mat', 13)} Pregnancy</h4>
        ${kv('Gravida / Para', `G${p.pregnancy.gravida ?? '?'} P${p.pregnancy.para ?? '?'}`)}
        ${kv('LMP', p.pregnancy.lmp || '<span class="badge warning">missing</span>')}
        ${gaBlock}
        ${kv('Registered', p.pregnancy.registrationDate || '—')}
      </div>
      <div class="field-card">
        <h4>${svgIcon('steth', 13)} Last contact — ${fmtDate(last.date)} (contact #${last.contactNo})</h4>
        ${kv('Blood pressure', last.sbp != null ? `${last.sbp}/${last.dbp} mmHg` : '—')}
        ${hbRow}${gluRow}
        ${kv('MUAC', last.muacCm != null ? last.muacCm + ' cm' : '—')}
        ${kv('Weight', last.weightKg != null ? last.weightKg + ' kg' : '—')}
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
        ${kv('HIV status', hivBadge + (hiv ? ` <small>tested ${fmtDate(hiv.date)}</small>` : ''))}
        ${kv('Overall', riskBadge(risk) + ` <small>score ${risk.score}</small>`)}
      </div>
      <div class="field-card">
        <h4>${svgIcon('steth', 13)} Provider</h4>
        ${kv('Provider', last.provider ? `${esc(last.provider.name)} <small>(${esc(last.provider.cadre)})</small>` : '<span class="badge warning">not recorded</span>')}
        ${kv('Next visit', last.nextVisit || '—')}
        ${kv('Delivery status', del ? `<span class="badge success">Delivered · ${fmtDate(del.date)}</span>` : `<span class="badge gray">Antenatal · EDD ${fmtShort(L.derivedEdd(p.pregnancy))}</span>`)}
      </div>
      <div class="field-card">
        <h4>${svgIcon('pin', 13)} Location (cleaned)</h4>
        ${kv('Province', esc((p.location || {}).province || '—'))}${kv('District', esc((p.location || {}).district || '—'))}${kv('Sector', esc((p.location || {}).sector || '—'))}
        ${kv('Cell', (p.location || {}).cell ? esc(p.location.cell) : '<span class="badge warning">missing</span>')}
        ${kv('Village', (p.location || {}).village ? esc(p.location.village) : '<span class="badge warning">missing</span>')}
      </div></div>
      <div class="pmtab-pane" id="pmtab-timeline">
        ${contactTimelineCard(p, a)}
        ${matTimelineCard(p)}
      </div>
      <div class="pmtab-pane" id="pmtab-record">
        <div class="field-card full">
          <h4>${svgIcon('plus', 13)} Record in her maternity record</h4>
          <p style="font-size:12.5px;color:var(--muted);margin:4px 0 10px;">The dashboard reads the record; nothing is typed here twice. Each button opens the right tab of her record${del ? '' : ' — she has no delivery on record yet'}.</p>
          <div class="status-tabs" id="m-actions">
            <a class="status-tab" href="${MATApi.recordUrl(p.id, 'delivery')}">Delivery${del ? ' ✓' : ''}</a>
            <a class="status-tab" href="${MATApi.recordUrl(p.id, 'referral')}">Transfer out</a>
            <a class="status-tab" href="${MATApi.recordUrl(p.id, 'pnc')}">Postnatal checks (CPoN)</a>
            <a class="status-tab" href="${MATApi.recordUrl(p.id, 'fp')}">Family planning</a>
          </div>
          <div id="m-form-area"></div>
          <div id="m-form-msg"></div>
        </div>
      </div>`;

    mBody.querySelectorAll('.pmtab').forEach((btn) => btn.addEventListener('click', () => {
      mBody.querySelectorAll('.pmtab').forEach((b) => b.classList.toggle('active', b === btn));
      mBody.querySelectorAll('.pmtab-pane').forEach((pane) =>
        pane.classList.toggle('active', pane.id === 'pmtab-' + btn.dataset.pmtab));
    }));
    if (startTab) {
      mBody.querySelectorAll('.pmtab').forEach((b) => b.classList.toggle('active', b.dataset.pmtab === startTab));
      mBody.querySelectorAll('.pmtab-pane').forEach((pane) => pane.classList.toggle('active', pane.id === 'pmtab-' + startTab));
    }
    /* MEDISOFT: no forms to wire, no follow-up log to render */
    $('#modal').classList.add('open');
  }

  function closeModal() {
    $('#modal').classList.remove('open');
    modalPid = null;
  }

  const modeLabel = (m) => ({ svd: 'Spontaneous vaginal', assisted: 'Assisted', c_section: 'C-section' }[m] || m);
  const timingLabel = (t) => (L.PNC_SCHEDULE.find((x) => x.key === t) || { label: t }).label;

  function wireModalForms(p) {
    const area = $('#m-form-area');
    const d0 = (p.maternity && p.maternity.delivery) || null;   // prefill when she already delivered
    const selIf = (v, cur) => v === cur ? ' selected' : '';
    const forms = {
      delivery: `
        ${d0 ? '<div class="mat-msg" style="background:var(--info-bg);color:var(--info);">A delivery is already on record — saving updates it in place.</div>' : ''}
        <div class="mat-form">
          <div><label>Date</label><input type="date" id="mf-date" value="${d0 ? d0.date : TODAY}" max="${TODAY}"/></div>
          <div><label>Place</label><select id="mf-place">${['Facility', 'Hospital', 'Home', 'Other'].map((pl) => `<option${selIf(pl, d0 && d0.place)}>${pl}</option>`).join('')}</select></div>
          <div><label>Mode</label><select id="mf-mode"><option value="svd"${selIf('svd', d0 && d0.mode)}>Spontaneous vaginal</option><option value="assisted"${selIf('assisted', d0 && d0.mode)}>Assisted</option><option value="c_section"${selIf('c_section', d0 && d0.mode)}>C-section</option></select></div>
          <div><label>Outcome</label><select id="mf-outcome"><option value="live_birth"${selIf('live_birth', d0 && d0.outcome)}>Live birth</option><option value="stillbirth"${selIf('stillbirth', d0 && d0.outcome)}>Stillbirth</option><option value="maternal_death"${selIf('maternal_death', d0 && d0.outcome)}>Maternal death</option></select></div>
          <div class="full"><label>Booked PNC appointment (optional)</label><input type="date" id="mf-next" value="${d0 && d0.nextPncDate ? d0.nextPncDate : ''}"/></div>
          <div class="mat-form-actions"><button class="btn primary" id="mf-save">${d0 ? 'Update delivery' : 'Save delivery'}</button></div>
        </div>`,
      referral: `
        <div class="mat-form">
          <div><label>Date</label><input type="date" id="mf-date" value="${TODAY}" max="${TODAY}"/></div>
          <div><label>Level</label><select id="mf-level"><option value="district_hospital">District hospital</option><option value="referral_hospital">Referral hospital</option></select></div>
          <div class="full"><label>Referred to</label><input id="mf-to" placeholder="e.g. Kacyiru District Hospital"/></div>
          <div class="full"><label>Reason</label><input id="mf-reason" placeholder="e.g. Severe pre-eclampsia — planned higher-level delivery"/></div>
          <div class="mat-form-actions"><button class="btn primary" id="mf-save">Save referral</button></div>
        </div>`,
      pnc: `
        <div class="mat-form">
          <div><label>Date</label><input type="date" id="mf-date" value="${TODAY}" max="${TODAY}"/></div>
          <div><label>Touchpoint</label><select id="mf-timing">${L.PNC_SCHEDULE.map((t) => `<option value="${t.key}">${t.label}</option>`).join('')}<option value="other">Other</option></select></div>
          <div><label>Mother</label><select id="mf-mok"><option value="1">Well</option><option value="0">Complication</option></select></div>
          <div><label>Baby</label><select id="mf-bok"><option value="1">Well</option><option value="0">Complication</option></select></div>
          <div class="mat-form-actions"><button class="btn primary" id="mf-save">Save PNC visit</button></div>
        </div>`,
      appt: `
        <div class="mat-form">
          <div class="full"><label>Postnatal appointment date</label><input type="date" id="mf-date" value="${TODAY}"/></div>
          <div class="mat-form-actions"><button class="btn primary" id="mf-save">Save appointment</button></div>
        </div>`,
      fp: `
        <div class="mat-form">
          <div><label>Enrollment date</label><input type="date" id="mf-date" value="${TODAY}" max="${TODAY}"/></div>
          <div><label>Method</label><select id="mf-method">${Object.entries(L.FP_METHODS).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select></div>
          <div class="mat-form-actions"><button class="btn primary" id="mf-save">Save FP enrollment</button></div>
        </div>`,
    };

    $$('#m-actions .status-tab').forEach((tab) => tab.addEventListener('click', () => {
      $$('#m-actions .status-tab').forEach((t) => t.classList.toggle('active', t === tab));
      area.innerHTML = forms[tab.dataset.mform] || '';
      const save = $('#mf-save');
      if (save) save.addEventListener('click', () => submitForm(p, tab.dataset.mform));
    }));
  }

  async function submitForm(p, kind) {
    const msg = $('#m-form-msg');
    const val = (id) => { const el = $(id); return el ? el.value : ''; };
    msg.innerHTML = '<div class="mat-msg">Saving…</div>';
    try {
      if (kind === 'delivery') {
        await MATApi.recordDelivery(p.id, val('#mf-date'), val('#mf-place'), val('#mf-mode'), val('#mf-outcome'), val('#mf-next') || null, '');
      } else if (kind === 'referral') {
        await MATApi.recordReferral(p.id, val('#mf-date'), val('#mf-to'), val('#mf-level'), val('#mf-reason'));
      } else if (kind === 'pnc') {
        await MATApi.recordPncVisit(p.id, val('#mf-date'), val('#mf-timing'), val('#mf-mok') === '1', val('#mf-bok') === '1', '');
      } else if (kind === 'appt') {
        await MATApi.setPncAppointment(p.id, val('#mf-date'));
      } else if (kind === 'fp') {
        await MATApi.setFpEnrollment(p.id, val('#mf-method'), val('#mf-date'));
      }
      msg.innerHTML = '<div class="mat-msg ok">Saved. Refreshing register…</div>';
      await reload();
      openModal(p.id, 'record');
    } catch (e) {
      msg.innerHTML = `<div class="mat-msg err">${esc(e.message)}</div>`;
    }
  }

  /* ================= navigation & events ================= */
  /* MEDISOFT 6 Oct: one page per job. window.MAT_VIEW names the section this page owns
     (dash · followup · register · report); any other section is a navigation, with the
     sub-tab / filter hint carried in the #hash (see goHash in boot). */
  const VIEW = window.MAT_VIEW || 'dash';
  const HOME_PAGE = VIEW === 'followup' ? 'worklist' : VIEW === 'report' ? 'report' : 'dash';
  const PAGE_URL = { dash: 'maternity-dashboard.php', worklist: 'maternity-followup.php', report: 'maternity-reports.php' };
  function goTo(page, hint) {
    window.location.href = PAGE_URL[page] + (hint ? '#' + hint : '');
  }
  function showPage(page) {
    hideDlxTip();
    if (page !== HOME_PAGE) { goTo(page); return; }
    state.page = page;
    $$('.page').forEach((el) => el.classList.toggle('active', el.id === 'page-' + page));
    const crumb = $('#crumb-page'); if (crumb) crumb.textContent = VIEW;
    if (page === 'dash') renderDash();
    if (page === 'worklist') { renderWLE(); renderWLP(); }
    if (page === 'report') renderRR();
  }

  function wireEvents() {
    $$('.nav-item[data-page]').forEach((el) => el.addEventListener('click', () => showPage(el.dataset.page)));
    const ancLink = $('#nav-anc-link');   /* MEDISOFT: the ANC register is the CPN worklist */
    if (ancLink) ancLink.addEventListener('click', () => { window.location.href = 'worklist.php?service=2'; });
    document.body.addEventListener('click', (ev) => {
      /* ---- follow-up writes (ANC-shared log): server is the source of truth ---- */
      const mfuSave = ev.target.closest('#mfu-save');
      if (mfuSave) {
        const pid = mfuSave.dataset.fupid;
        const note = $('#mfu-note').value.trim();
        submit(mfuSave, () => MATApi.addFollowup(pid, $('#mfu-type').value, $('#mfu-outcome').value, note))
          .then((res) => {
            recordAction(pid, res.action);
            $('#mfu-note').value = '';
            renderFuLog(pid);
          });
        return;
      }
      const chwAssign = ev.target.closest('#mfu-chw-assign');
      if (chwAssign) {
        const pid = chwAssign.dataset.fupid;
        const chw = $('#mfu-chw-sel').value, note = $('#mfu-chw-note').value.trim();
        submit(chwAssign, () => MATApi.assignChw(pid, chw, note))
          .then((res) => {
            fuAssign.set(pid, res.assignment);
            recordAction(pid, res.action);
            renderChwCard(pid);
            renderFuLog(pid);
          });
        return;
      }
      const chwClose = ev.target.closest('#mfu-chw-close');
      if (chwClose) {
        const pid = chwClose.dataset.fupid;
        submit(chwClose, () => MATApi.closeChw(pid))
          .then((res) => {
            fuAssign.delete(pid);
            recordAction(pid, res.action);
            renderChwCard(pid);
            renderFuLog(pid);
          });
        return;
      }
      const msmsSend = ev.target.closest('#msms-send');
      if (msmsSend) {
        const pid = msmsSend.dataset.fupid;
        const text = $('#msms-text').value.trim();
        if (!text) return;
        const to = $('#msms-to').selectedOptions[0].textContent.trim();
        const phone = to.split('—').pop().trim();
        submit(msmsSend, () => MATApi.queueSms(pid, to, phone, text))
          .then((res) => {
            recordAction(pid, res.action);
            $('#msms-text').value = '';
            $('#msms-count').textContent = '0 chars · 0 SMS';
            $('#msms-tpl').value = 'custom';
            renderFuLog(pid);
          });
        return;
      }

      /* ---- register pager ---- */
      const rpg = ev.target.closest('#reg-pager button[data-regpg]');
      if (rpg && !rpg.disabled) { state.regPage = Number(rpg.dataset.regpg); renderRegister(); return; }

      /* ---- worklist: confirm-delivery button → Record tab, delivery form open ---- */
      const cd = ev.target.closest('[data-confirmdel]');
      if (cd) {
        openModal(cd.dataset.confirmdel, 'record');
        const t = $('#m-actions .status-tab[data-mform="delivery"]');
        if (t) t.click();
        return;
      }

      const go = ev.target.closest('[data-goto]');
      if (go) showPage(go.dataset.goto);
      const na = ev.target.closest('[data-nago]');
      if (na) {
        const k = na.dataset.nago;
        if (HOME_PAGE !== 'worklist') { goTo('worklist', k === 'pnc-nofp' ? 'pnc-nofp' : k === 'pnc' ? 'pnc-overdue' : 'expected-high-pending'); return; }
        if (k === 'pnc-nofp') { state.wlpCard = 'nofp'; state.wlpStatus = 'all'; switchWlTab('pnc'); renderWLP(); }
        else if (k === 'pnc') { state.wlpStatus = 'overdue'; switchWlTab('pnc'); $('#wlp-status').value = 'overdue'; renderWLP(); }
        else { state.wleRisk = 'high'; state.wleStatus = 'pending'; switchWlTab('expected'); $('#wle-risk').value = 'high'; $('#wle-status').value = 'pending'; renderWLE(); }
        return;
      }
      const kpiCard = ev.target.closest('.stat.kpi[data-kpi]');
      if (kpiCard) {
        const k = kpiCard.dataset.kpi;
        if (HOME_PAGE !== 'worklist') { goTo('worklist', k === 'pnc' ? 'pnc' : k === 'expected-high' ? 'expected-high' : 'expected'); return; }
        if (k === 'pnc') { state.wlTab = 'pnc'; switchWlTab('pnc'); }
        else if (k === 'expected' || k === 'worklist') { state.wlTab = 'expected'; state.wleRisk = 'all'; switchWlTab('expected'); }
        else if (k === 'expected-high') { state.wlTab = 'expected'; state.wleRisk = 'high'; $('#wle-risk').value = 'high'; switchWlTab('expected'); }
      }
      const pat = ev.target.closest('[data-pid]');
      if (pat) openModal(pat.dataset.pid);
    });

    // dashboard / report month pickers stay in sync
    $('#da-month').addEventListener('change', (e) => { state.month = e.target.value; $('#rp-month').value = state.month; renderDash(); });
    $('#rp-month').addEventListener('change', (e) => { state.month = e.target.value; $('#da-month').value = state.month; renderReport(); });

    // worklist tabs
    $$('#wl-tabs .disease-tab').forEach((tab) => tab.addEventListener('click', () => switchWlTab(tab.dataset.wltab)));

    // worklist A filters
    $('#wle-search').addEventListener('input', (e) => { state.wleSearch = e.target.value; state.wlePage = 1; renderWLE(); });
    $('#wle-month').addEventListener('change', (e) => { state.wleMonth = e.target.value; state.wleDay = null; state.wlePage = 1; renderWLE(); });
    $('#wle-risk').addEventListener('change', (e) => { state.wleRisk = e.target.value; state.wlePage = 1; renderWLE(); });
    $('#wle-status').addEventListener('change', (e) => { state.wleStatus = e.target.value; state.wlePage = 1; renderWLE(); });
    $('#wle-csv').addEventListener('click', exportWLE);

    // worklist B filters
    $('#wlp-search').addEventListener('input', (e) => { state.wlpSearch = e.target.value; state.wlpPage = 1; renderWLP(); });
    $('#wlp-window').addEventListener('change', (e) => { state.wlpWindow = e.target.value; state.wlpPage = 1; renderWLP(); });
    $('#wlp-risk').addEventListener('change', (e) => { state.wlpRisk = e.target.value; state.wlpPage = 1; renderWLP(); });
    $('#wlp-status').addEventListener('change', (e) => { state.wlpStatus = e.target.value; state.wlpPage = 1; renderWLP(); });
    $('#wlp-csv').addEventListener('click', exportWLP);

    // reports & register
    $$('#rr-tabs .disease-tab').forEach((t) => t.addEventListener('click', () => {
      $$('#rr-tabs .disease-tab').forEach((x) => x.classList.toggle('active', x === t));
      $$('.rr-pane').forEach((pane) => pane.classList.toggle('active', pane.id === 'rrtab-' + t.dataset.rrtab));
      renderRR();
    }));
    $('#hm-month').addEventListener('change', (e) => { state.hmMonth = e.target.value; renderHMISReport(); });
    $('#hm-print').addEventListener('click', () => window.print());
    $('#hm-pdf').addEventListener('click', hmisPdf);
    $('#reg-search').addEventListener('input', (e) => { state.regSearch = e.target.value; state.regPage = 1; renderRegister(); });
    [['reg-month', 'regMonth'], ['reg-place', 'regPlace'], ['reg-outcome', 'regOutcome'], ['reg-sort', 'regSort'], ['reg-per', 'regPer']]
      .forEach(([id, key]) => $('#' + id).addEventListener('change', (e) => { state[key] = e.target.value; state.regPage = 1; renderRegister(); }));
    $('#reg-csv').addEventListener('click', regExportCsv);
    $('#reg-pdf').addEventListener('click', regExportPdf);

    // report actions (indicators tab)
    $('#rp-print').addEventListener('click', () => window.print());
    $('#rp-pdf').addEventListener('click', reportPDF);

    // modal
    $('#m-close').addEventListener('click', closeModal);
    $('#modal').addEventListener('click', (e) => { if (e.target.id === 'modal') closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

    // modal SMS composer: template fill + live counter (delegated — modal DOM is rebuilt per open)
    document.addEventListener('change', (e) => {
      if (e.target.id === 'msms-tpl' && modalPid) {
        const p = MATData.patients.find((x) => x.id === modalPid);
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
  }

  function switchWlTab(tab) {
    state.wlTab = tab;
    $$('#wl-tabs .disease-tab').forEach((t) => t.classList.toggle('active', t.dataset.wltab === tab));
    /* MEDISOFT 6 Oct: the page strip above the content is the real tab bar */
    $$('#hzWlTabs .hz-pagetab[data-wl]').forEach((a) => { const on = a.dataset.wl === tab; a.classList.toggle('is-on', on); if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    $('#wl-expected-view').style.display = tab === 'expected' ? '' : 'none';
    $('#wl-pnc-view').style.display = tab === 'pnc' ? '' : 'none';
    if (tab === 'expected') renderWLE(); else renderWLP();
  }

  /* ================= boot ================= */
  let LOADED = false;

  /**
   * A load failure must be unmissable and survive page switches — an error
   * that only lives inside one page's KPI row disappears on the first nav
   * click and leaves an all-zeros dashboard with no explanation.
   */
  function showBootError(message) {
    let bar = $('#mat-boot-error');
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'mat-boot-error';
      bar.style.cssText = 'margin:0 0 14px;padding:12px 16px;border:1px solid var(--danger);'
        + 'background:var(--danger-bg);color:var(--danger);border-radius:10px;font-size:13px;'
        + 'display:flex;gap:12px;align-items:center;flex-wrap:wrap;';
      $('.main').prepend(bar);
    }
    bar.innerHTML = `
      <b>The register could not be loaded — everything below shows zero.</b>
      <span style="flex:1;min-width:200px;">${esc(message)}</span>
      <button class="btn" id="mat-boot-retry">Retry</button>`;
    $('#mat-boot-retry').addEventListener('click', async () => {
      bar.textContent = 'Retrying…';
      try { await reload(); } catch (e) { showBootError(e.message); }
    });
  }

  function clearBootError() {
    const bar = $('#mat-boot-error');
    if (bar) bar.remove();
  }

  async function reload() {
    const boot = await MATApi.bootstrap();
    MATData.patients = boot.patients || [];
    MATData.facility = boot.facility || '';
    MATData.facilities = boot.facilities || [];
    FACILITY = boot.facility || '';
    USER = boot.user || USER;
    profiles.clear();

    const cf = $('#crumb-facility'); if (cf) cf.textContent = FACILITY || '—';
    fillMonthSelect($('#da-month'), state.month);
    fillMonthSelect($('#rp-month'), state.month);
    fillMonthSelect($('#wle-month'), state.wleMonth);

    // sidebar badges: high-risk expected this month + PNC due now
    const highExpected = L.expectedDeliveries(MATData.patients, THIS_MONTH, 'high', TODAY).length;
    const pncNow = L.pncDue(MATData.patients, 'all', TODAY)
      .filter((r) => r.next.status !== 'upcoming').length;
    const nh = $('#nav-count-high'); if (nh) nh.textContent = highExpected;
    const nd = $('#nav-count-due'); if (nd) nd.textContent = pncNow;

    LOADED = true;
    clearBootError();

    // render this page's own section
    showPage(HOME_PAGE);
  }

  async function boot() {
    injectIcons();
    wireEvents();
    // shared follow-up log lives in the ANC module — load it in the background;
    // if the ANC API is unreachable the modal simply starts with an empty log
    MATApi.fuBootstrap().then(hydrateFollowups).catch(() => {});
    try {
      await reload();
      /* MEDISOFT 6 Oct: the #hash is a hint inside this page —
         follow-up: expected · expected-high · expected-high-pending · pnc · pnc-overdue · pnc-nofp
         register & reports: register · hmis · ind */
      const goHash = () => {
        const h = (location.hash || '').slice(1);
        if (!h) return;
        if (HOME_PAGE === 'worklist') {
          if (h.indexOf('pnc') === 0) {
            if (h === 'pnc-nofp') { state.wlpCard = 'nofp'; state.wlpStatus = 'all'; }
            if (h === 'pnc-overdue') { state.wlpStatus = 'overdue'; const s = $('#wlp-status'); if (s) s.value = 'overdue'; }
            switchWlTab('pnc');
          } else {
            if (h.indexOf('expected-high') === 0) { state.wleRisk = 'high'; const r = $('#wle-risk'); if (r) r.value = 'high'; }
            if (h === 'expected-high-pending') { state.wleStatus = 'pending'; const s = $('#wle-status'); if (s) s.value = 'pending'; }
            switchWlTab('expected');
          }
        } else if (VIEW === 'report') {
          const t = $('#rr-tabs .disease-tab[data-rrtab="' + (h === 'ind' || h === 'hmis' ? h : 'register') + '"]'); if (t) t.click();
        }
      };
      goHash();
      window.addEventListener('hashchange', goHash);
      $$('#wl-tabs .disease-tab').forEach((el) => el.addEventListener('click', () => { history.replaceState(null, '', '#' + el.dataset.wltab); }));
      $$('#hzWlTabs .hz-pagetab[data-wl="expected"], #hzWlTabs .hz-pagetab[data-wl="pnc"]').forEach((a) => a.addEventListener('click', (ev) => {
        if (HOME_PAGE !== 'worklist') return;            /* from the queue page it is a plain link */
        ev.preventDefault(); history.replaceState(null, '', '#' + a.dataset.wl); switchWlTab(a.dataset.wl);
      }));
      $$('#rr-tabs .disease-tab').forEach((el) => el.addEventListener('click', () => { history.replaceState(null, '', '#' + el.dataset.rrtab); }));
    } catch (e) {
      showBootError(e.message);   /* MEDISOFT */
    }
  }

  document.addEventListener('DOMContentLoaded', boot);
})();
