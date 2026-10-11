/* =============================================================================
   calendar.js — Month grid + day-detail panel + quick-add scheduler
   -----------------------------------------------------------------------------
   Wired to api.js → fetchCalendar(yyyymm), which returns a normalized view:
       { month, counts:{day:{ncd,lab,bp,rx,urg}}, appointments:{day:[appt]}, kpis }
   Appointments are created via api.js → createAppointment().
   Falls back to demo data (calData/dayAppointments) only when the backend is off.
   ----------------------------------------------------------------------------- */
(function () {
  'use strict';

  const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June',
                  'July', 'August', 'September', 'October', 'November', 'December'];
  const DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  let calState = null;   // { year, month0 (0-based), selDay }
  let calView = null;    // last fetched normalized view
  let schedTimer = null;

  /* ----------------------------------------------------------- date utils --- */
  function pad2(n) { return String(n).padStart(2, '0'); }
  function ymStr(y, m0) { return y + '-' + pad2(m0 + 1); }
  function ymd(y, m0, d) { return y + '-' + pad2(m0 + 1) + '-' + pad2(d); }
  function daysInMonth(y, m0) { return new Date(y, m0 + 1, 0).getDate(); }
  function firstDow(y, m0) { return new Date(y, m0, 1).getDay(); } // 0=Sun … 6=Sat
  function todayParts() { const t = new Date(); return { y: t.getFullYear(), m0: t.getMonth(), d: t.getDate() }; }
  function todayYmd() { const t = todayParts(); return ymd(t.y, t.m0, t.d); }

  function ensureState() {
    if (!calState) { const t = todayParts(); calState = { year: t.y, month0: t.m0, selDay: t.d }; }
  }
  function isCurrentMonth() {
    const t = todayParts();
    return calState.year === t.y && calState.month0 === t.m0;
  }
  function todayDayIfCurrent() { return isCurrentMonth() ? todayParts().d : null; }

  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g,
      c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  /* ------------------------------------------------------------ rendering --- */
  // Entry point used by navigation.js (and re-callable after a booking).
  async function renderCalendar() {
    ensureState();
    wireCalendarControls();
    wireScheduler();
    await loadCalendar();
  }

  async function loadCalendar() {
    ensureState();
    const grid = document.getElementById('calGrid');
    const label = document.getElementById('calMonthLabel');
    if (label) label.textContent = MONTHS[calState.month0] + ' ' + calState.year;
    if (grid) grid.innerHTML = '<div style="grid-column:1/-1;padding:34px;text-align:center;color:var(--muted);font-size:13px;">Loading appointments…</div>';

    let view;
    try {
      view = await fetchCalendar(ymStr(calState.year, calState.month0));
    } catch (e) {
      view = { counts: {}, appointments: {}, kpis: null, demo: false, error: true };
    }
    calView = view || { counts: {}, appointments: {}, kpis: null };

    // Closed-day map (working days + facility off periods) for this month.
    try {
      const cz = await fetchClosures(ymStr(calState.year, calState.month0));
      calView.closures = (cz && cz.closures) || {};
    } catch (e) { calView.closures = {}; }

    // Clamp / default the selected day for this month.
    const dim = daysInMonth(calState.year, calState.month0);
    if (calState.selDay != null && calState.selDay > dim) calState.selDay = dim;
    if (calState.selDay == null) {
      calState.selDay = todayDayIfCurrent() || firstDayWithAppts(calView) || 1;
    }

    renderGrid(calView);
    updateKpis(calView);
    renderDayDetails(calState.selDay);
  }

  function firstDayWithAppts(view) {
    const days = Object.keys((view && view.appointments) || {}).map(Number).filter(Boolean).sort((a, b) => a - b);
    return days.length ? days[0] : null;
  }

  function renderGrid(view) {
    const grid = document.getElementById('calGrid');
    if (!grid) return;
    grid.innerHTML = '';
    const counts = (view && view.counts) || {};
    const lead = firstDow(calState.year, calState.month0);
    const dim = daysInMonth(calState.year, calState.month0);
    const todayD = todayDayIfCurrent();
    const tp = todayParts();
    const todayMid = new Date(tp.y, tp.m0, tp.d).getTime();   // midnight today, for past-day muting

    // Capacity heat: find the month's busiest day so each cell can be shaded by
    // its share of that peak (purely visual — the page stays read-only).
    let peak = 0;
    for (let d = 1; d <= dim; d++) {
      const c = counts[d]; if (!c) continue;
      const t = (c.ncd || 0) + (c.lab || 0) + (c.bp || 0) + (c.rx || 0) + (c.urg || 0);
      if (t > peak) peak = t;
    }

    for (let i = 0; i < lead; i++) {
      const blank = document.createElement('div');
      blank.className = 'cal-cell outside';
      grid.appendChild(blank);
    }
    for (let d = 1; d <= dim; d++) {
      const cell = document.createElement('div');
      const data = counts[d] || {};
      const total = (data.ncd || 0) + (data.lab || 0) + (data.bp || 0) + (data.rx || 0) + (data.urg || 0);
      const isTod = (d === todayD), isSel = (d === calState.selDay);
      const isPast = new Date(calState.year, calState.month0, d).getTime() < todayMid;
      // Past days are muted ("done"); only today + upcoming days carry the load heat.
      let loadCls = '';
      if (total > 0 && peak > 0 && !isTod && !isSel && !isPast) {
        const frac = total / peak;
        loadCls = ' cal-load-' + (frac > 0.85 ? 4 : frac > 0.6 ? 3 : frac > 0.35 ? 2 : 1);
      }
      if (isPast && !isSel) loadCls += ' cal-past';
      const closedReason = ((view && view.closures) || {})[d];
      cell.className = 'cal-cell' + loadCls + (isTod ? ' today' : '') + (isSel ? ' selected' : '') + (closedReason ? ' cal-closed' : '');
      cell.dataset.day = d;
      if (closedReason) cell.title = 'Closed — ' + closedReason + (total ? (' · ' + total + ' already booked') : '');
      else if (total) cell.title = total + ' appointment' + (total > 1 ? 's' : '') + ' booked';
      const dayNumRow = '<div style="display:flex; align-items:center;"><span class="cal-day-num">' + d + '</span>' +
        (total ? '<span class="cal-day-total">' + total + ' visit' + (total > 1 ? 's' : '') + '</span>' : '') + '</div>';
      let bars = '';
      if (closedReason) bars += '<div class="cal-bar closed" title="' + escapeHtml(closedReason) + '">🚫 Closed</div>';
      if (data.ncd) bars += '<div class="cal-bar ncd">●' + data.ncd + ' NCD</div>';
      if (data.lab) bars += '<div class="cal-bar lab">●' + data.lab + ' Lab</div>';
      if (data.bp)  bars += '<div class="cal-bar bp">●' + data.bp + ' BP confirm</div>';
      if (data.rx)  bars += '<div class="cal-bar rx">●' + data.rx + ' Refill</div>';
      if (data.urg) bars += '<div class="cal-bar urg">●' + data.urg + ' Urgent</div>';
      cell.innerHTML = dayNumRow + (bars ? '<div class="cal-day-bars">' + bars + '</div>' : '<div class="extras">—</div>');
      cell.addEventListener('click', () => {
        calState.selDay = d;
        renderGrid(calView);   // re-render so heat shading + selection stay consistent
        renderDayDetails(d);
      });
      grid.appendChild(cell);
    }
  }

  function updateKpis(view) {
    // Only reflect "today / this week" while the current month is in view; when
    // browsing other months we leave the live values the current month last set.
    if (!view || !view.kpis || !isCurrentMonth()) return;
    const k = view.kpis;
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('kpiToday', k.today);
    set('kpiWeek', k.week);
    set('kpiMissed', k.missed);
    const delta = document.getElementById('kpiTodayDelta');
    if (delta) delta.textContent = (k.arrivedToday != null) ? (k.arrivedToday + ' arrived · ' + (k.todayTypes || 0) + ' visit types') : ' ';
  }

  function renderDayDetails(day) {
    const view = calView || { counts: {}, appointments: {} };
    const data = (view.counts || {})[day] || {};
    const total = (data.ncd || 0) + (data.lab || 0) + (data.bp || 0) + (data.rx || 0) + (data.urg || 0);
    const dowIdx = new Date(calState.year, calState.month0, day).getDay();
    const titleEl = document.getElementById('calDayTitle');
    const subEl = document.getElementById('calDaySub');
    const isToday = day === todayDayIfCurrent();
    if (titleEl) titleEl.textContent = isToday ? 'Today' : (DOW[dowIdx] + ', ' + MONTHS[calState.month0] + ' ' + day);

    const appts = (view.appointments || {})[day] || [];
    const arrived = appts.filter(a => a.status === 'arrived').length;
    if (subEl) {
      subEl.textContent = total
        ? (total + ' appointment' + (total > 1 ? 's' : '') + (arrived ? (' · ' + arrived + ' arrived') : ''))
        : 'No appointments scheduled';
    }

    const closedReason = (view.closures || {})[day];
    // Disable the header "+ Schedule" button on closed days (can't book then).
    const headBtn = document.getElementById('calScheduleBtn');
    if (headBtn) {
      headBtn.disabled = !!closedReason;
      headBtn.style.opacity = closedReason ? '.5' : '';
      headBtn.style.cursor = closedReason ? 'not-allowed' : '';
      headBtn.title = closedReason ? ('Clinic closed — ' + closedReason) : '';
    }

    const hours = document.getElementById('calHours');
    if (!hours) return;
    const closedBanner = closedReason
      ? '<div class="cal-closed-banner">🚫 Clinic closed this day — ' + escapeHtml(closedReason) + '</div>'
      : '';

    if (!appts.length) {
      const empty = closedReason
        ? '<div class="cal-empty"><span class="ico">🚫</span>Clinic is closed on this day.<br><span style="font-size:12px;opacity:.85">' + escapeHtml(closedReason) + '</span></div>'
        : '<div class="cal-empty"><span class="ico">📭</span>No appointments scheduled.<br><br><button class="btn btn-blue" id="calEmptySchedule" type="button">＋ Schedule appointment</button></div>';
      hours.innerHTML = closedBanner + empty;
      const b = document.getElementById('calEmptySchedule');
      if (b) b.addEventListener('click', () => openScheduler(day));
      return;
    }

    // Visit-type mix chips (only the buckets present).
    const chipDefs = [['ncd', '#2563EB', 'NCD'], ['lab', 'var(--warning)', 'Lab'], ['bp', '#7C3AED', 'BP'], ['rx', 'var(--success)', 'Refill'], ['urg', 'var(--danger)', 'Urgent']];
    const chips = chipDefs.filter(c => data[c[0]]).map(c =>
      '<span class="cal-chip"><i style="background:' + c[1] + '"></i>' + data[c[0]] + ' ' + c[2] + '</span>').join('');
    const summary = chips ? '<div class="cal-summary">' + chips + '</div>' : '';

    const card = a =>
      '<div class="cal-appt ' + (a.slotCls || '') + '" title="' + escapeHtml(a.name + ' · ' + a.meta) + '">' +
        '<div class="ava">' + escapeHtml(a.initials) + '</div>' +
        '<div class="info">' +
          '<div class="name">' + escapeHtml(a.name) + '</div>' +
          '<div class="meta">' + escapeHtml(a.typeLabel) + '</div>' +
        '</div>' +
        '<span class="status-badge ' + (a.badgeCls || '') + '">' + escapeHtml(a.badgeTxt || '') + '</span>' +
      '</div>';

    // Flat list — no time headers (the hour isn't a real, respected slot).
    hours.innerHTML = closedBanner + summary + '<div class="cal-tg-list">' + appts.map(card).join('') + '</div>';
  }

  /* --------------------------------------------------------- nav controls --- */
  function wireCalendarControls() {
    const prev = document.getElementById('calPrev');
    const next = document.getElementById('calNext');
    const today = document.getElementById('calToday');
    const schedBtn = document.getElementById('calScheduleBtn');
    if (prev && !prev._wired) { prev._wired = 1; prev.addEventListener('click', () => shiftMonth(-1)); }
    if (next && !next._wired) { next._wired = 1; next.addEventListener('click', () => shiftMonth(1)); }
    if (today && !today._wired) { today._wired = 1; today.addEventListener('click', goToday); }
    if (schedBtn && !schedBtn._wired) { schedBtn._wired = 1; schedBtn.addEventListener('click', () => openScheduler(calState ? calState.selDay : null)); }
  }

  function shiftMonth(delta) {
    ensureState();
    let m = calState.month0 + delta, y = calState.year;
    if (m < 0) { m = 11; y--; } else if (m > 11) { m = 0; y++; }
    calState.year = y; calState.month0 = m;
    calState.selDay = null;   // re-pick (today if landing on current month, else first/1)
    loadCalendar();
  }

  function goToday() {
    const t = todayParts();
    calState = { year: t.y, month0: t.m0, selDay: t.d };
    loadCalendar();
  }

  /* ----------------------------------------------------- quick scheduler --- */
  function openScheduler(day) {
    ensureState();
    const modal = document.getElementById('schedApptModal');
    if (!modal) return;
    const form = document.getElementById('schedApptForm');
    if (form) form.reset();
    const err = document.getElementById('schedApptError');
    if (err) { err.style.display = 'none'; err.textContent = ''; }
    setVal('sched-patient', ''); setVal('sched-patient-id', ''); setVal('sched-patient-code', '');
    const sel = document.getElementById('sched-patient-sel'); if (sel) sel.textContent = '';
    const results = document.getElementById('sched-patient-results'); if (results) { results.innerHTML = ''; results.style.display = 'none'; }

    const dd = day || todayDayIfCurrent() || 1;
    const dateInput = document.getElementById('sched-date');
    if (dateInput) {
      const want = ymd(calState.year, calState.month0, dd);
      const min = todayYmd();
      dateInput.min = min;
      dateInput.value = (want < min) ? min : want;
    }
    const typeInput = document.getElementById('sched-type'); if (typeInput) typeInput.value = 'ncd_followup';

    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    setTimeout(() => { const p = document.getElementById('sched-patient'); if (p) p.focus(); }, 40);
  }

  function closeScheduler() {
    const modal = document.getElementById('schedApptModal');
    if (modal) { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); }
  }

  function setVal(id, v) { const el = document.getElementById(id); if (el) el.value = v; }

  function wireScheduler() {
    const modal = document.getElementById('schedApptModal');
    if (!modal || modal._wired) return;
    modal._wired = 1;

    on('schedApptClose', 'click', closeScheduler);
    on('schedApptCancel', 'click', closeScheduler);
    modal.addEventListener('click', e => { if (e.target === modal) closeScheduler(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) closeScheduler(); });

    const input = document.getElementById('sched-patient');
    const results = document.getElementById('sched-patient-results');
    if (input && results) {
      input.addEventListener('input', () => {
        const q = input.value.trim();
        setVal('sched-patient-id', ''); setVal('sched-patient-code', '');
        const sel = document.getElementById('sched-patient-sel'); if (sel) sel.textContent = '';
        clearTimeout(schedTimer);
        if (q.length < 2) { results.innerHTML = ''; results.style.display = 'none'; return; }
        schedTimer = setTimeout(() => runPatientSearch(q, input, results), 250);
      });
    }
    on('schedApptForm', 'submit', submitScheduler);
  }

  async function runPatientSearch(q, input, results) {
    let rows = [];
    try { rows = await fetchPatientsSearch('all', q); } catch (e) { rows = []; }
    if (!rows || !rows.length) {
      results.innerHTML = '<div class="sched-result-item" style="color:var(--muted);cursor:default;">No matching patients</div>';
      results.style.display = 'block';
      return;
    }
    // mapPatientListRow → [0 initials,1 full_name,2 "sex·age",3 phone,4 dx,5,6,7 lastVisit,8 patient_code,9 facility,10 control,11 care_status]
    // Patients who have left the NCD cohort can't be scheduled — show them tagged
    // and non-selectable rather than hiding them (so the nurse knows why).
    const LEFT_COHORT = { deceased: 'deceased', transferred: 'transferred', dropped_out: 'left care' };
    results.innerHTML = rows.slice(0, 10).map(r => {
      const name = r[1] || 'Patient', code = r[8] || '', meta = r[2] || '', care = r[11] || '';
      const tag = LEFT_COHORT[care];
      const label = '<strong>' + escapeHtml(name) + '</strong> <span style="color:var(--muted)">· ' + escapeHtml(code) + (meta ? (' · ' + escapeHtml(meta)) : '') + '</span>';
      if (tag) {
        return '<div class="sched-result-item sched-blocked" title="This patient is ' + escapeHtml(tag) + ' — cannot be scheduled.">' +
          label + ' <span class="sched-tag">' + escapeHtml(tag) + '</span></div>';
      }
      return '<div class="sched-result-item" data-code="' + escapeHtml(code) + '" data-name="' + escapeHtml(name) + '">' + label + '</div>';
    }).join('');
    results.style.display = 'block';
    results.querySelectorAll('.sched-result-item[data-code]').forEach(it => {
      it.addEventListener('click', () => {
        input.value = it.dataset.name;
        setVal('sched-patient-code', it.dataset.code);
        const sel = document.getElementById('sched-patient-sel');
        if (sel) sel.textContent = 'Selected: ' + it.dataset.name + (it.dataset.code ? (' (' + it.dataset.code + ')') : '');
        results.innerHTML = ''; results.style.display = 'none';
      });
    });
  }

  async function submitScheduler(e) {
    e.preventDefault();
    const err = document.getElementById('schedApptError');
    const showErr = m => { if (err) { err.textContent = m; err.style.display = 'block'; } };
    const code = (document.getElementById('sched-patient-code') || {}).value || '';
    const date = (document.getElementById('sched-date') || {}).value || '';
    const type = (document.getElementById('sched-type') || {}).value || 'ncd_followup';
    const reason = (document.getElementById('sched-reason') || {}).value || '';

    if (!code) return showErr('Search for and select a patient first.');
    if (!date) return showErr('Choose an appointment date.');
    if (date < todayYmd()) return showErr('Appointment date cannot be in the past.');
    // Instant feedback when the chosen day is closed in the current month view
    // (the backend re-checks every date regardless of month).
    const dp = date.split('-').map(Number);
    if (calView && calView.closures && dp[0] === calState.year && (dp[1] - 1) === calState.month0 && calView.closures[dp[2]]) {
      return showErr('Clinic is closed on ' + date + ' — ' + calView.closures[dp[2]] + '. Pick another day.');
    }

    const saveBtn = document.getElementById('schedApptSave');
    const old = saveBtn ? saveBtn.textContent : '';
    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Booking…'; }

    let res;
    try {
      res = await createAppointment({
        patient_code: code,
        appointment_date: date,
        visit_type: type,
        reason: reason || null,
      });
    } catch (ex) { res = { ok: false, error: ex && ex.message }; }

    if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = old; }

    if (res && res.ok) {
      closeScheduler();
      const parts = date.split('-').map(Number);
      calState.year = parts[0]; calState.month0 = parts[1] - 1; calState.selDay = parts[2];
      await loadCalendar();
      calToast('Appointment booked for ' + date);
    } else {
      showErr((res && res.error) ? res.error : 'Could not book the appointment. Please try again.');
    }
  }

  /* --------------------------------------------------------------- utils --- */
  function on(id, evt, fn) { const el = document.getElementById(id); if (el) el.addEventListener(evt, fn); }

  function calToast(msg) {
    let t = document.getElementById('calToast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'calToast';
      t.style.cssText = 'position:fixed;left:50%;bottom:28px;transform:translateX(-50%);background:#0f172a;color:#fff;' +
        'padding:10px 18px;border-radius:8px;font-size:13px;font-weight:600;z-index:9999;box-shadow:0 6px 24px rgba(0,0,0,.25);opacity:0;transition:opacity .2s;';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.opacity = '1';
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.style.opacity = '0'; }, 2600);
  }

  // Wire controls as soon as the DOM is ready (elements exist even while the
  // page is hidden), so the first navigation render is instant.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { wireCalendarControls(); wireScheduler(); });
  } else {
    wireCalendarControls(); wireScheduler();
  }

  // Expose the entry point navigation.js calls.
  window.renderCalendar = renderCalendar;
})();
