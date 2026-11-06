/* =============================================================================
   appointments.js - the Eye-care Appointments page (the appointment book)
   -----------------------------------------------------------------------------
   Same page as the Family planning one (fp/assets/js/appointments.js): a month calendar on the left, the selected day's
   bookings on the right, insight chips above, and per-row Reschedule / Attended / Cancel actions. Where FP keys its rows on
   the contraceptive method, Eye-care keys them on the APPOINTMENT TYPE (Follow-up, Eyewear review, ...).

   Data: api/appointments.php returns the visible month + every overdue booking + the next 7 days, plus counts over the
   WHOLE book, so the chips stay stable while the nurse filters. Bookings are made in the consultation (Treatment step,
   "Next visit"); this page moves them and closes them. When migration 003 has not been applied the page says so.
   ============================================================================= */

var AP_STATE = {
  month:  null,     /* 'YYYY-MM' currently shown */
  sel:    null,     /* 'YYYY-MM-DD' | 'overdue' | 'week' */
  search: '',
  type:   'all',
  page:   1,
  perPage: 5,
  data:   null,     /* last API payload */
  loading: false
};

var AP_BUSY_THRESHOLD = 20;   /* "highly busy" day, same as ANC */

/* ---------------------------------------------------------------- helpers */
/* The server's date wins - it is the one the register was written with. */
function apToday() { return (AP_STATE.data && AP_STATE.data.today) || eyLocalISO(); }
function apEsc(v) { return (typeof eyEsc === 'function') ? eyEsc(v) : String(v == null ? '' : v); }

function apMonthLabel(ym) {
  var p = String(ym || '').split('-');
  return new Date(+p[0], +p[1] - 1, 1)
    .toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
}
function apISO(y, m, d) {
  return y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0');
}
function apDaysBetween(fromISO, toISO) {
  return Math.round((Date.parse(toISO + 'T00:00:00') - Date.parse(fromISO + 'T00:00:00')) / 86400000);
}
function apShiftMonth(ym, delta) {
  var p = String(ym).split('-'), d = new Date(+p[0], +p[1] - 1 + delta, 1);
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
}

/** "Friday, 4 September - today" / "... - 3 days overdue" / "... - in 5 days" */
function apDayLabel(iso, dte) {
  var d = new Date(iso + 'T00:00:00');
  var base = d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
  if (dte === 0) return base + ' · today';
  if (dte < 0)   return base + ' · ' + Math.abs(dte) + ' day' + (Math.abs(dte) === 1 ? '' : 's') + ' ago';
  return base + ' · in ' + dte + ' day' + (dte === 1 ? '' : 's');
}

/* ---------------------------------------------------------------- entry */
function renderAppointmentsPage() {
  var page = document.getElementById('page-appointments');
  if (!page) return;

  if (!AP_STATE.month) AP_STATE.month = eyLocalISO().slice(0, 7);
  if (!AP_STATE.sel)   AP_STATE.sel   = eyLocalISO();

  apWireOnce();

  apLoad();
}
window.renderAppointmentsPage = renderAppointmentsPage;

function apLoad() {
  if (AP_STATE.loading) return;
  AP_STATE.loading = true;
  var sub = document.getElementById('ap-sub');
  if (sub) sub.textContent = 'loading...';

  EYE_API.appointments(AP_STATE.month).then(function (d) {
    AP_STATE.loading = false;
    AP_STATE.data = d;
    apRender();
  }).catch(function (err) {
    /* Reporting integrity: show nothing rather than a stale or invented book. */
    AP_STATE.loading = false;
    AP_STATE.data = null;
    document.getElementById('ap-stats').innerHTML = '';
    document.getElementById('ap-cal').innerHTML = (err && err.code === 'not_installed')
      ? '<div class="ap-empty">The appointment book is not installed on this database yet.<br>' +
        '<span style="color:var(--muted);">Open <b>eye/db/migrate.php</b> on the Medisoft server and apply migration 003.</span></div>'
      : '<div class="ap-empty" style="color:var(--danger);">Could not load the appointment book: ' +
        apEsc(err && err.message ? err.message : 'unknown error') +
        '<br><span style="color:var(--muted);">No appointments are shown rather than showing stale data.</span></div>';
    document.getElementById('ap-list').innerHTML = '';
    document.getElementById('ap-day-title').textContent = '';
    if (sub) sub.textContent = '';
  });
}

/* ---------------------------------------------------------------- render */
function apFiltered(rows) {
  var q = String(AP_STATE.search || '').trim().toLowerCase();
  return rows.filter(function (r) {
    if (AP_STATE.type !== 'all' && r.apptType !== AP_STATE.type) return false;
    if (!q) return true;
    return String(r.name || '').toLowerCase().indexOf(q) > -1
        || String(r.upid || '').toLowerCase().indexOf(q) > -1
        || String(r.phone || '').toLowerCase().indexOf(q) > -1;
  });
}

function apRender() {
  var d = AP_STATE.data;
  if (!d) return;
  var today = d.today;

  document.getElementById('ap-date').textContent =
    new Date(today + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

  var all  = d.rows || [];
  var rows = apFiltered(all);

  /* index the FILTERED rows by date - the calendar reflects what the nurse
     is looking at; the chips above do not (see below). */
  var byDate = {};
  rows.forEach(function (r) { (byDate[r.apptDate] = byDate[r.apptDate] || []).push(r); });

  apRenderChips(d);
  apRenderTypeFilter(d);

  document.getElementById('ap-sub').textContent = rows.length === all.length
    ? (d.counts.total || 0) + ' booked appointment(s) · click a day or a card'
    : rows.length + ' of ' + all.length + ' loaded appointment(s) match the current filter';

  apRenderCalendar(byDate, today);
  apRenderDayList(rows, byDate, today);

  var nav = document.getElementById('nav-count-appts');
  if (nav) {
    var due = (d.counts.overdue || 0) + (d.counts.today || 0);
    nav.textContent = due ? String(due) : '';
  }
  if (typeof eyHydrateIcons === 'function') eyHydrateIcons(document.getElementById('page-appointments'));
}

/* ---- insight chips. Server-computed over the whole register, so the number a
   supervisor quotes does not move when the nurse types in the search box. ---- */
function apRenderChips(d) {
  var c = d.counts || {};
  var busiest = d.busiest;
  var sel = AP_STATE.sel;

  function chip(cls, icon, label, value, tip, go, active) {
    return '<div class="mstrip-chip ap-kpi' + (cls ? ' ' + cls : '') + (active ? ' active' : '') +
      '" data-apkpi="' + apEsc(go) + '" title="' + apEsc(tip) + '" role="button" tabindex="0">' +
      '<span class="mstrip-icon">' + (typeof eyIcon === 'function' ? eyIcon(icon, 15) : '') + '</span>' +
      '<span class="mstrip-name">' + apEsc(label) + '</span>' +
      '<span class="mstrip-count">' + apEsc(value) + '</span></div>';
  }

  document.getElementById('ap-stats').innerHTML =
    chip('', 'calendar', 'Booked in ' + apMonthLabel(AP_STATE.month).split(' ')[0], c.month || 0,
      (c.month ? 'Bookings in ' + apMonthLabel(AP_STATE.month) : 'Nothing booked this month'),
      'month', false) +
    chip('danger', 'alert', 'Overdue', c.overdue || 0,
      (c.overdue ? 'Longest wait is ' + (d.worstOverdue || 0) + ' days - trace these clients first'
                 : 'No missed appointments'),
      'overdue', sel === 'overdue') +
    chip('', 'clock', 'Next 7 days', c.week || 0,
      (c.week ? c.week + ' client(s) expected within a week' : 'Nothing booked in the next 7 days'),
      'week', sel === 'week') +
    chip('', 'users', busiest ? 'Busiest: ' + (typeof eyFmtDate === 'function' ? eyFmtDate(busiest.date) : busiest.date) : 'Busiest day',
      busiest ? busiest.n : '–',
      (busiest ? busiest.n + ' client(s) expected that day - plan staffing' : 'Nothing booked this month'),
      busiest ? 'day:' + busiest.date : 'month', !!(busiest && sel === busiest.date));

  var ov = document.querySelector('#ap-chip-overdue .pill-count');
  var td = document.querySelector('#ap-chip-today .pill-count');
  if (ov) ov.textContent = c.overdue || 0;
  if (td) td.textContent = c.today || 0;
  document.getElementById('ap-chip-overdue').classList.toggle('active', sel === 'overdue');
  document.getElementById('ap-chip-today').classList.toggle('active', sel === d.today);
}

/* Every appointment type, always (from the catalogue), not just the ones booked in the visible month: a filter that
   answers "none this month" is more useful than one that quietly forgets what was asked. */
function apRenderTypeFilter(d) {
  var sel = document.getElementById('ap-type');
  if (!sel || sel.dataset.built === '1') return;
  var types = d.types || [];
  sel.innerHTML = '<option value="all">Type: All</option>' +
    types.map(function (t) { return '<option value="' + apEsc(t) + '">' + apEsc(t) + '</option>'; }).join('');
  sel.dataset.built = '1';
  sel.value = AP_STATE.type;
}

/* ---- month grid, Monday first ---- */
function apRenderCalendar(byDate, today) {
  var parts = AP_STATE.month.split('-');
  var yy = +parts[0], mm = +parts[1];
  document.getElementById('ap-month-label').textContent = apMonthLabel(AP_STATE.month);

  var first = new Date(yy, mm - 1, 1);
  var dim   = new Date(yy, mm, 0).getDate();
  var lead  = (first.getDay() + 6) % 7;              /* Mon = 0 ... Sun = 6 */
  var weeks = Math.ceil((lead + dim) / 7);

  var grid = '<div class="ap-cal-grid">' +
    ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
      .map(function (x) { return '<div class="ap-dow">' + x + '</div>'; }).join('');

  for (var i = 0; i < weeks * 7; i++) {
    var dayNum = i - lead + 1;
    var weekend = (i % 7) >= 5;
    if (dayNum < 1 || dayNum > dim) {
      grid += '<div class="ap-cell-day out' + (weekend ? ' we' : '') + '"></div>';
      continue;
    }
    var iso  = apISO(yy, mm, dayNum);
    var list = byDate[iso] || [];
    var n    = list.length;
    var late = iso < today && n > 0;
    var busy = n > AP_BUSY_THRESHOLD;

    var cls = ['ap-cell-day'];
    if (weekend) cls.push('we');
    if (busy) cls.push('busy');
    if (iso === today) cls.push('today');
    if (iso === AP_STATE.sel) cls.push('sel');

    /* Tooltip names the clients and their appointment types - what the nurse needs to
       know before clicking, and what makes a busy day readable at a glance. */
    var tip = n
      ? (busy ? 'Highly busy: ' : '') + n + ' booked: ' +
        list.slice(0, 6).map(function (r) {
          return r.name + ' (' + r.apptType + ')';
        }).join(', ') + (n > 6 ? ' +' + (n - 6) + ' more' : '')
      : '';

    grid += '<div class="' + cls.join(' ') + '" data-apday="' + iso + '"' +
      (tip ? ' title="' + apEsc(tip) + '"' : '') + '>' +
      '<div class="ap-cell-top"><span class="dnum">' + dayNum + '</span>' +
      (n ? '<span class="ap-cnt ' + (late ? 'late' : iso === today ? 'now' : busy ? 'hot' : '') + '">' + n + '</span>' : '') +
      '</div></div>';
  }
  document.getElementById('ap-cal').innerHTML = grid + '</div>';
}

/* ---- the right-hand list: one day, all overdue, or the coming week ---- */
function apRenderDayList(rows, byDate, today) {
  var sel = AP_STATE.sel;
  var byUrgency = function (a, b) {
    return a.dte - b.dte || String(a.name).localeCompare(String(b.name));
  };

  var list, title, selDte;
  if (sel === 'overdue') {
    list = rows.filter(function (r) { return r.dte < 0; }).sort(byUrgency);
    title = 'All overdue appointments · ' + list.length + ', most overdue first';
    selDte = -1;
  } else if (sel === 'week') {
    list = rows.filter(function (r) { return r.dte >= 0 && r.dte <= 6; }).sort(byUrgency);
    title = 'Next 7 days · ' + list.length + ' appointment(s), soonest first';
    selDte = 1;
  } else {
    list = (byDate[sel] || []).slice().sort(function (a, b) {
      return String(a.name).localeCompare(String(b.name));
    });
    selDte = apDaysBetween(today, sel);
    title = apDayLabel(sel, selDte) + ' · ' + list.length + ' appointment(s)';
  }

  var head = document.getElementById('ap-day-title');
  head.textContent = title;
  head.className = 'ap-day-head ' + (selDte < 0 ? 'late' : selDte === 0 ? 'now' : '');

  var per = AP_STATE.perPage;
  var pages = Math.max(1, Math.ceil(list.length / per));
  if (AP_STATE.page > pages) AP_STATE.page = pages;
  if (AP_STATE.page < 1) AP_STATE.page = 1;
  var slice = list.slice((AP_STATE.page - 1) * per, AP_STATE.page * per);

  var aggregate = (sel === 'overdue' || sel === 'week');

  document.getElementById('ap-list').innerHTML = slice.length
    ? slice.map(function (r) { return apRowHtml(r, aggregate); }).join('')
    : '<div class="ap-empty">' + (
        sel === 'overdue' ? 'No overdue appointments - the register is up to date.'
        : sel === 'week'  ? 'Nothing booked in the next 7 days.'
        : selDte < 0      ? 'No appointments were booked for this day.'
        : 'No appointments booked yet - this day has free capacity.'
      ) + '</div>';

  document.getElementById('ap-pageinfo').textContent = list.length
    ? 'Showing ' + ((AP_STATE.page - 1) * per + 1) + '-' + Math.min(AP_STATE.page * per, list.length) + ' of ' + list.length
    : 'No results';

  var win = [];
  for (var i = 1; i <= pages; i++) {
    if (i === 1 || i === pages || Math.abs(i - AP_STATE.page) <= 2) win.push(i);
    else if (win[win.length - 1] !== '...') win.push('...');
  }
  document.getElementById('ap-pager').innerHTML =
    '<button ' + (AP_STATE.page === 1 ? 'disabled' : '') + ' data-appg="' + (AP_STATE.page - 1) + '">‹</button>' +
    win.map(function (i) {
      return i === '...' ? '<button class="gap" disabled>...</button>'
        : '<button class="' + (i === AP_STATE.page ? 'active' : '') + '" data-appg="' + i + '">' + i + '</button>';
    }).join('') +
    '<button ' + (AP_STATE.page === pages ? 'disabled' : '') + ' data-appg="' + (AP_STATE.page + 1) + '">›</button>';
}

function apRowHtml(r, aggregate) {
  var ini = eyInitials(r.name);
  var when = aggregate ? (eyFmtDate(r.apptDate) + ' · ') : '';
  var status = r.dte < 0
    ? '<span class="badge b-overdue">' + when + 'Overdue ' + (-r.dte) + 'd</span>'
    : r.dte === 0
      ? '<span class="badge b-active">' + when + 'Today</span>'
      : '<span class="badge b-neutral">' + when + 'in ' + r.dte + 'd</span>';
  var type = '<span class="b-method">' + apEsc(r.apptType) + '</span>';

  return '' +
    '<div class="ap-row" data-apid="' + r.id + '">' +
      '<div class="ap-row-top">' +
        '<div class="pat">' +
          '<div class="ava">' + apEsc(ini) + '</div>' +
          '<div class="info"><div class="name">' + apEsc(r.name) + '</div>' +
          '<div class="id">' + apEsc(r.upid) + ' · ' + apEsc(r.phone || 'no phone') + '</div></div>' +
        '</div>' +
        '<div class="ap-row-badges">' + type + status + '</div>' +
      '</div>' +
      '<div class="ap-row-sub">' + (r.age != null ? r.age + ' yrs' : 'age -') +
        (r.sourceDate ? ' · booked at the visit of ' + eyFmtDate(r.sourceDate) : '') +
        (r.note ? ' · ' + apEsc(r.note) : '') + '</div>' +
      '<div class="ap-resched" data-appt="' + r.id + '">' +
        '<button class="btn btn-sm btn-blue" data-apopen="' + r.patientId + '" type="button">' + eyIcon('eye', 12) + ' Open consultation</button>' +
        '<button class="btn btn-sm" data-apedit="' + r.id + '" type="button">' + eyIcon('calendar', 12) + ' Reschedule</button>' +
        '<button class="btn btn-sm" data-apstatus="attended" data-apid2="' + r.id + '" type="button">Attended</button>' +
        '<button class="btn btn-sm" data-apstatus="cancelled" data-apid2="' + r.id + '" type="button">Cancel booking</button>' +
      '</div>' +
    '</div>';
}

/* ---------------------------------------------------------------- editor */
/* Inline reschedule, like ANC: the row's action bar becomes a date picker with
   two rhythm-keeping suggestions (+1 week, +4 weeks from the current date) and
   a live hint about how busy the chosen day already is. */
function apOpenEditor(id) {
  var host = document.querySelector('#page-appointments .ap-resched[data-appt="' + id + '"]');
  if (!host) return;
  var row = (AP_STATE.data.rows || []).find(function (r) { return r.id === Number(id); });
  if (!row) return;

  var today = apToday();
  var base = row.apptDate > today ? row.apptDate : today;
  var plus = function (n) {
    var d = new Date(base + 'T00:00:00');
    d.setDate(d.getDate() + n);
    return eyLocalISO(d);
  };
  var s1 = plus(7), s2 = plus(28);

  host.innerHTML =
    '<input type="date" id="ap-newdate" value="' + row.apptDate + '" min="' + today + '"/>' +
    '<button class="btn btn-sm btn-blue" data-apsave="' + id + '" type="button">Save</button>' +
    '<button class="btn btn-sm" data-apcancel="1" type="button">Cancel</button>' +
    '<div class="ap-sugg"><span class="lbl">Suggest</span>' +
      '<button class="ap-chip" data-apset="' + s1 + '" type="button">+1 week</button>' +
      '<button class="ap-chip" data-apset="' + s2 + '" type="button">+4 weeks</button>' +
    '</div>' +
    '<div class="ap-loadhint" id="ap-loadhint"></div>';
  apHintFor(row.apptDate);
  document.getElementById('ap-newdate').focus();
}

/** How many other clients are already booked on that day. */
function apLoadOn(iso) {
  return (AP_STATE.data.rows || []).filter(function (r) { return r.apptDate === iso; }).length;
}

function apHintFor(iso) {
  var el = document.getElementById('ap-loadhint');
  if (!el) return;
  if (!iso) { el.textContent = ''; return; }
  var d = new Date(iso + 'T00:00:00');
  var sunday = d.getDay() === 0;
  var n = apLoadOn(iso);
  var day = d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'short' });
  var txt = day + ': ' + (n === 0 ? 'no other appointment - quiet day' : n + ' already booked that day');
  if (sunday) txt += ' · Sunday - is the clinic open?';
  el.textContent = txt;
  el.className = 'ap-loadhint' + ((sunday || n >= 5) ? ' warn' : '');
}

function apSave(id) {
  var input = document.getElementById('ap-newdate');
  if (!input || !input.value) return;
  var date = input.value;
  var btn = document.querySelector('[data-apsave="' + id + '"]');
  if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

  EYE_API.rescheduleAppointment(Number(id), date).then(function () {
    if (typeof eyToast === 'function') eyToast('Appointment moved to ' + (typeof eyFmtDate === 'function' ? eyFmtDate(date) : date) + '.', 'success');
    AP_STATE.sel = date;
    AP_STATE.month = date.slice(0, 7);
    apLoad();
  }).catch(function (e) {
    if (btn) { btn.disabled = false; btn.textContent = 'Save'; }
    if (typeof eyToast === 'function') eyToast('Could not reschedule: ' + e.message, 'error');
  });
}

function apSetStatus(id, status, btn) {
  var label = status === 'attended' ? 'attended' : 'cancelled';
  if (btn) btn.disabled = true;
  EYE_API.appointmentStatus(id, status).then(function () {
    eyToast('Appointment marked ' + label + '.', 'success');
    apLoad();
  }).catch(function (e) {
    if (btn) btn.disabled = false;
    eyToast('Could not update the appointment: ' + e.message, 'error');
  });
}

/** Light read for the sidebar badge (overdue + today); the page itself is not needed. */
function apRefreshBadge() {
  var nav = document.getElementById('nav-count-appts');
  if (!nav) return;
  EYE_API.appointments(eyLocalISO().slice(0, 7)).then(function (d) {
    var due = ((d.counts || {}).overdue || 0) + ((d.counts || {}).today || 0);
    nav.textContent = due ? String(due) : '';
  }).catch(function () { nav.textContent = ''; });
}
window.apRefreshBadge = apRefreshBadge;

/* ---------------------------------------------------------------- wiring */
function apWireOnce() {
  var page = document.getElementById('page-appointments');
  if (!page || page.dataset.apWired === '1') return;
  page.dataset.apWired = '1';

  page.addEventListener('click', function (e) {
    var t = e.target;

    var kpi = t.closest('[data-apkpi]');
    if (kpi) {
      var go = kpi.dataset.apkpi;
      AP_STATE.page = 1;
      if (go === 'month') { AP_STATE.sel = AP_STATE.month + '-01'; }
      else if (go.indexOf('day:') === 0) { AP_STATE.sel = go.slice(4); }
      else { AP_STATE.sel = go; }        /* 'overdue' | 'week' */
      return apRender();
    }

    if (t.closest('#ap-chip-overdue')) { AP_STATE.sel = 'overdue'; AP_STATE.page = 1; return apRender(); }
    if (t.closest('#ap-chip-today'))   { AP_STATE.sel = apToday(); AP_STATE.month = apToday().slice(0, 7); AP_STATE.page = 1; return apLoad(); }

    var day = t.closest('[data-apday]');
    if (day) { AP_STATE.sel = day.dataset.apday; AP_STATE.page = 1; return apRender(); }

    if (t.closest('#ap-prev')) { AP_STATE.month = apShiftMonth(AP_STATE.month, -1); AP_STATE.page = 1; return apLoad(); }
    if (t.closest('#ap-next')) { AP_STATE.month = apShiftMonth(AP_STATE.month, 1);  AP_STATE.page = 1; return apLoad(); }
    if (t.closest('#ap-today-btn')) {
      AP_STATE.month = apToday().slice(0, 7);
      AP_STATE.sel = apToday();
      AP_STATE.page = 1;
      return apLoad();
    }

    var pg = t.closest('[data-appg]');
    if (pg && !pg.disabled) { AP_STATE.page = Number(pg.dataset.appg); return apRender(); }

    var edit = t.closest('[data-apedit]');
    if (edit) return apOpenEditor(edit.dataset.apedit);

    var set = t.closest('[data-apset]');
    if (set) {
      var inp = document.getElementById('ap-newdate');
      if (inp) { inp.value = set.dataset.apset; apHintFor(inp.value); }
      return;
    }
    var save = t.closest('[data-apsave]');
    if (save) return apSave(save.dataset.apsave);
    if (t.closest('[data-apcancel]')) return apRender();

    var op = t.closest('[data-apopen]');
    if (op) { op.disabled = true; return eyStartConsultation(Number(op.dataset.apopen)).then(function () { op.disabled = false; }, function () { op.disabled = false; }); }
    var st = t.closest('[data-apstatus]');
    if (st) return apSetStatus(Number(st.dataset.apid2), st.dataset.apstatus, st);
  });

  page.addEventListener('change', function (e) {
    if (e.target.id === 'ap-type') { AP_STATE.type = e.target.value; AP_STATE.page = 1; apRender(); }
    if (e.target.id === 'ap-newdate') apHintFor(e.target.value);
  });
  page.addEventListener('input', function (e) {
    if (e.target.id === 'ap-search') { AP_STATE.search = e.target.value; AP_STATE.page = 1; apRender(); }
  });
  page.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    if (e.target.id === 'ap-chip-overdue' || e.target.id === 'ap-chip-today' || e.target.hasAttribute('data-apkpi')) {
      e.preventDefault();
      e.target.click();
    }
  });
}
