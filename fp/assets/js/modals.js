/* =============================================================================
   modals.js - Client peek drawer (shared by Worklist and FP List rows)
   -----------------------------------------------------------------------------
   openPeekDrawer(data)  - data: { id, patientId, upid, name, age, sex, phone,
                                   address, method, methodLabel, status,
                                   enrolled, lastVisit, nextVisit, insurance,
                                   isEnrolled, extraLabel, extraValue }
                           Fills the cards from the row at once; in live mode
                           (inside Medisoft) it then loads api/overview.php and
                           adds the "today" strip, FP history (with a print
                           button per consultation -> paper-form.js), today's
                           invoice, laboratory and profile sections.
   openClientModal(id)   - legacy entry point: looks the client up in
                           FP_CLIENTS and opens the drawer (name kept so
                           existing hooks keep working).
   openWorklistPeek(row) - drawer for a worklist row of any shape.
   closeClientModal()    - closes the drawer.
   openGiveCareFromModal() - "Start consultation" (hands the merged client,
                           incl. the Medisoft patient id, to openConsultationFor).
   ============================================================================= */

var FP_DEMO_TODAY = '2026-05-17';

/* "Today" is the demo date in the standalone copy and the real date inside
   Medisoft - otherwise every live appointment read as months overdue. */
function fpDrawerToday() {
  if (window.FP_API && FP_API.mode !== 'static' && typeof fpTodayISO === 'function') return fpTodayISO();
  return FP_DEMO_TODAY;
}

function fpDaysFromToday(iso) {
  if (!iso || iso === '-') return null;
  var d = Math.round((new Date(iso) - new Date(fpDrawerToday())) / 86400000);
  return isNaN(d) ? null : d;
}

function fpApptHint(iso) {
  var d = fpDaysFromToday(iso);
  if (d === null) return { text: '', cls: '' };
  if (d < 0)  return { text: Math.abs(d) + ' d overdue', cls: 'overdue' };
  if (d === 0) return { text: 'today', cls: 'today' };
  return { text: 'in ' + d + ' d', cls: d <= 7 ? 'soon' : '' };
}

function fpMethodBadgeClass(key) {
  return ({
    pill: 'b-m-pill', inject: 'b-m-inject', implant: 'b-m-implant',
    iud: 'b-m-iud', condom: 'b-m-condom', natural: 'b-m-perm', perm: 'b-m-perm'
  })[key] || 'b-m-neutral';
}

/* ---- shared drawer helpers -------------------------------------------- */
var fpPeekSeq = 0;                                   /* guards against a slow fetch filling a newer drawer */
function fpPeekEsc(v) { return (typeof fpEsc === 'function') ? fpEsc(v) : String(v == null ? '' : v); }
function fpPeekMoney(n) { return (typeof fmtFr === 'function') ? fmtFr(n) : 'Frw ' + Math.round(n || 0).toLocaleString(); }
function fpPeekDate(x) { return (typeof fmtDate === 'function') ? fmtDate(x) : x; }
function fpPeekLive() { return !!(window.FP_API && FP_API.mode !== 'static'); }

/* Write a value into a drawer card; an empty value shows the "missing"
   wording in grey italics instead of a dash. */
function fpPeekSet(id, val, missing) {
  var n = document.getElementById(id);
  if (!n) return;
  var empty = (val == null || val === '' || val === '-');
  n.textContent = empty ? (missing || 'Not recorded') : val;
  n.classList.toggle('pd-missing', empty);
}

/* Fill the header, status/method chips and the six cards from a client
   object. Used first with the row the user clicked (instant), then again
   with the merged host record once api/overview.php answers. */
function fpPeekFillCards(d) {
  fpPeekSet('pd-ava', initials(d.name));
  fpPeekSet('pd-name', d.name);
  var idText = d.upid || d.id || (d.patientId ? 'PID-' + d.patientId : '');
  fpPeekSet('pd-sub',
    (d.sex === 'F' ? 'Female' : (d.sex === 'M' ? 'Male' : '')) +
    (d.age ? ' · ' + d.age + ' yrs' : '') +
    (idText ? ' · ' + idText : ''));

  /* Status badge: enrollment status, or "Not enrolled" once the host
     record confirmed there is no enrollment (isEnrolled === false). */
  var statusMap = { Active: 'b-active', Overdue: 'b-overdue', Discharged: 'b-discont' };
  var statusEl = document.getElementById('pd-status');
  if (statusEl) {
    if (d.status) {
      statusEl.className = 'badge ' + (statusMap[d.status] || 'b-active');
      statusEl.textContent = d.status;
      statusEl.classList.remove('hidden');
    } else if (d.isEnrolled === false) {
      statusEl.className = 'badge b-counsel';
      statusEl.textContent = 'Not enrolled';
      statusEl.classList.remove('hidden');
    } else {
      statusEl.classList.add('hidden');
    }
  }

  /* Method chip */
  var methodEl = document.getElementById('pd-method');
  if (methodEl) {
    methodEl.className = 'b-method ' + fpMethodBadgeClass(d.method);
    methodEl.textContent = d.methodLabel || 'No method on file';
  }

  fpPeekSet('pd-next', fpPeekDate(d.nextVisit), 'None booked');
  var hint = fpApptHint(d.nextVisit);
  var hintEl = document.getElementById('pd-next-hint');
  if (hintEl) { hintEl.textContent = hint.text; hintEl.className = 'appt-hint ' + hint.cls; }

  fpPeekSet('pd-last', fpPeekDate(d.lastVisit), 'No FP visit yet');
  fpPeekSet('pd-enrolled', fpPeekDate(d.enrolled), d.isEnrolled === false ? 'Not enrolled in FP' : undefined);
  fpPeekSet('pd-insurance', d.insurance);
  document.getElementById('pd-insurance-wrap')?.classList.toggle('hidden', !fpPeekLive());   /* demo data has no insurance */
  fpPeekSet('pd-phone', d.phone, 'No phone');
  document.getElementById('pd-copy-phone')?.classList.toggle('hidden', !d.phone);
  fpPeekSet('pd-address', d.address);

  var extraWrap = document.getElementById('pd-extra-wrap');
  if (extraWrap) {
    if (d.extraLabel && d.extraValue) {
      extraWrap.classList.remove('hidden');
      fpPeekSet('pd-extra-label', d.extraLabel);
      fpPeekSet('pd-extra', d.extraValue);
    } else {
      extraWrap.classList.add('hidden');
    }
  }
}

function openPeekDrawer(data) {
  var drawer = document.getElementById('peekDrawer');
  if (!drawer || !data) return;

  fpPeekFillCards(data);
  window.lastFpClient = data.id || null;
  window.lastFpClientData = data;
  drawer.classList.add('open');
  if (typeof hydrateIcons === 'function') hydrateIcons(drawer);

  /* Live mode: one round-trip for everything Medisoft knows about the client */
  var todayEl = document.getElementById('pd-today');
  var liveEl = document.getElementById('pd-live');
  var ordersBtn = document.getElementById('pd-open-orders');
  var live = fpPeekLive();
  if (todayEl) todayEl.classList.add('hidden');
  if (ordersBtn) ordersBtn.classList.toggle('hidden', !live);
  if (!live || !liveEl) { if (liveEl) liveEl.innerHTML = ''; return; }
  liveEl.innerHTML = '<div class="pd-loading">Loading Medisoft record…</div>';
  var token = ++fpPeekSeq;
  FP_API.getClientOverview(data.patientId, data.upid || data.id).then(function (ov) {
    if (token !== fpPeekSeq || !ov) return;
    fpApplyOverview(ov, data);
  }).catch(function (e) {
    if (token !== fpPeekSeq) return;
    liveEl.innerHTML = '<div class="pd-loading pd-missing">Could not load the Medisoft record: ' + fpPeekEsc(e.message || e) + '</div>';
  });
}

/* Fill the drawer from api/overview.php: refresh the cards with the
   authoritative host row, then render the "today" strip and the live
   sections (history, invoice, labs, profile). */
function fpApplyOverview(ov, rowData) {
  var c = ov.client || {};
  var fd = fpPeekDate;
  var merged = Object.assign({}, rowData, {
    patientId: c.patientId, upid: c.upid || rowData.upid, name: c.name || rowData.name,
    age: c.age != null ? c.age : rowData.age, sex: c.sex || rowData.sex,
    phone: c.phone || rowData.phone, address: c.address || rowData.address,
    insurance: c.insurance, isEnrolled: c.isEnrolled,
    method: c.method || rowData.method, methodLabel: c.methodLabel || rowData.methodLabel,
    status: c.status || rowData.status, enrolled: c.enrolled || rowData.enrolled,
    lastVisit: c.lastVisit || rowData.lastVisit,
    nextVisit: (ov.appointments && ov.appointments.next && ov.appointments.next.date) || c.nextVisit || rowData.nextVisit
  });
  window.lastFpClientData = merged;
  fpPeekFillCards(merged);

  /* ---- today strip ---- */
  var todayEl = document.getElementById('pd-today');
  if (todayEl) {
    var q = ov.queue || {}, v = ov.vitals || {}, ct = ov.consultToday;
    var chips = [];
    if (q.inQueue) chips.push('<span class="pd-chip ' + (q.isFp ? 'ok' : 'info') + '">' + fpPeekEsc(q.isFp ? 'In FP queue' : 'In queue: ' + (q.service || 'other service')) + ' · #' + q.token + (q.time ? ' · ' + fpPeekEsc(q.time) : '') + '</span>');
    else chips.push('<span class="pd-chip muted">Not in today\'s queue</span>');
    if (v.hasVitals) {
      var parts = [];
      if (v.bpSys && v.bpDia) parts.push('BP ' + v.bpSys + '/' + v.bpDia);
      if (v.weight) parts.push(v.weight + ' kg');
      if (v.temp) parts.push(v.temp + ' °C');
      if (v.pulse) parts.push('HR ' + v.pulse);
      chips.push('<span class="pd-chip ok">Triage done' + (parts.length ? ' · ' + fpPeekEsc(parts.join(' · ')) : '') + '</span>');
    } else chips.push('<span class="pd-chip muted">No triage vitals today</span>');
    if (ct) chips.push('<span class="pd-chip ' + (ct.status === 'completed' ? 'ok' : 'warn') + '">FP consultation ' + fpPeekEsc(ct.status === 'completed' ? 'completed' : ct.status) + (ct.consultType ? ' · ' + fpPeekEsc(ct.consultType) : '') + '</span>');
    var o = ov.orders || {}, l = ov.labs || {};
    if (o.count) chips.push('<span class="pd-chip info">' + o.count + ' item' + (o.count > 1 ? 's' : '') + ' billed · ' + fpPeekEsc(fpPeekMoney(o.total)) + '</span>');
    if (l.pending && l.pending.length) chips.push('<span class="pd-chip warn">' + l.pending.length + ' lab test' + (l.pending.length > 1 ? 's' : '') + ' pending</span>');
    todayEl.innerHTML = '<div class="pd-section-title">Today · ' + fpPeekEsc(fd(ov.today)) + '</div><div class="pd-chips">' + chips.join('') + '</div>';
    todayEl.classList.remove('hidden');
  }

  /* ---- live sections ---- */
  var html = '';
  var sec = function (title, body, meta) {
    return '<div class="pd-section"><div class="pd-section-title">' + title + (meta ? '<span>' + meta + '</span>' : '') + '</div>' + body + '</div>';
  };

  var ap = ov.appointments || {};
  var cs = (ov.consultations && ov.consultations.rows) || [];
  var total = (ov.consultations && ov.consultations.total) || 0;
  var body;
  if (!cs.length) body = '<div class="pd-empty">No FP consultation recorded yet' + (merged.isEnrolled ? '' : ' - the first one enrolls the client') + '.</div>';
  else {
    body = '<ul class="pd-list">' + cs.map(function (x) {
      return '<li><b>' + fpPeekEsc(fd(x.date)) + '</b><span>' + fpPeekEsc(x.type || 'Visit') + (x.method ? ' · ' + fpPeekEsc(x.method) : '') + '</span>' +
        '<em class="' + (x.status === 'completed' ? 'ok' : 'warn') + '">' + fpPeekEsc(x.status) + '</em>' +
        '<button type="button" class="btn btn-sm pd-print" data-paper-form-id="' + x.id + '" title="Open the MoH consultation form for this visit (print / PDF)"><span class="icon" data-icon="printer"></span></button></li>';
    }).join('') + '</ul>';
  }
  var apMeta = [];
  if (ap.attended) apMeta.push(ap.attended + ' attended');
  if (ap.missed) apMeta.push('<i class="pd-bad">' + ap.missed + ' missed</i>');
  html += sec('FP history', body, (total ? total + ' visit' + (total > 1 ? 's' : '') : '') + (apMeta.length ? (total ? ' · ' : '') + apMeta.join(' · ') : ''));

  var o = ov.orders || {};
  if (o.count) {
    body = '<ul class="pd-list compact">' + (o.rows || []).map(function (x) {
      return '<li><span>' + fpPeekEsc(x.label) + (x.quantity > 1 ? ' ×' + x.quantity : '') + '</span><b>' + fpPeekEsc(fpPeekMoney(x.amount)) + '</b></li>';
    }).join('') + (o.count > (o.rows || []).length ? '<li class="pd-more">+ ' + (o.count - o.rows.length) + ' more</li>' : '') + '</ul>';
    html += sec('Today\'s invoice', body, fpPeekEsc(fpPeekMoney(o.total)));
  }

  var l = ov.labs || {};
  var labRows = [];
  (l.pending || []).forEach(function (t) { labRows.push('<li><span>' + fpPeekEsc(t) + '</span><em class="warn">Pending in lab</em></li>'); });
  /* x.result is the lab's own finding whenever the code says nothing by
     itself - api/overview.php has already put the comment there in place of
     "See comment". x.comment is only the leftover detail on a result that
     does speak for itself (a note under a Negative), and goes on its own line.

     Findings are usually short ("PH+++", "1.014") and sit on the right like
     any other result. A stool or urine panel runs to ~75 characters, though,
     and right-aligning that against the test name is unreadable - so past 28
     characters the row wraps and the finding takes a full line of its own,
     keeping its colour. 7,750 of the ~8,900 findings here are 20 chars or
     fewer, so the one-line form is the common case. */
  var labNote = function (x) { return x.comment ? '<div class="pd-note">' + fpPeekEsc(x.comment) + '</div>' : ''; };
  var labLi = function (x, head) {
    var cls = [];
    if (x.comment) cls.push('pd-has-note');
    if (String(x.result || '').length > 28) cls.push('pd-wide-result');
    return '<li' + (cls.length ? ' class="' + cls.join(' ') + '"' : '') + '><span>' + head + '</span>' +
           '<em class="' + x.tone + '">' + fpPeekEsc(x.result) + '</em>' + labNote(x) + '</li>';
  };
  (l.resulted || []).forEach(function (x) { labRows.push(labLi(x, fpPeekEsc(x.test))); });
  (l.earlier || []).forEach(function (x) { labRows.push(labLi(x, fpPeekEsc(x.test) + ' <small>' + fpPeekEsc(fd(x.date)) + '</small>')); });
  if (labRows.length) html += sec('Laboratory', '<ul class="pd-list compact">' + labRows.join('') + '</ul>');

  var prof = [];
  if (c.maritalStatus) prof.push(['Marital status', c.maritalStatus]);
  if (c.educationLevel) prof.push(['Education', c.educationLevel]);
  if (c.profession) prof.push(['Profession', c.profession]);
  if (c.catchment) prof.push(['Catchment area', c.catchment]);
  if (prof.length) html += sec('Profile', '<ul class="pd-list compact">' + prof.map(function (x) { return '<li><span>' + x[0] + '</span><b>' + fpPeekEsc(x[1]) + '</b></li>'; }).join('') + '</ul>');

  var liveEl = document.getElementById('pd-live');
  if (liveEl) { liveEl.innerHTML = html; if (typeof hydrateIcons === 'function') hydrateIcons(liveEl); }
}

/* Legacy entry point - look the client up by id in the registry. */
function openClientModal(patientId) {
  var p = (window.FP_CLIENTS || []).find(function (x) { return x.id === patientId; });
  if (!p) return;
  openPeekDrawer({
    id: p.id, patientId: p.patientId, upid: p.upid,
    name: p.name, age: p.age, sex: p.sex,
    phone: p.phone, address: p.address,
    method: p.method, methodLabel: p.methodLabel,
    status: p.status, enrolled: p.enrolled,
    lastVisit: p.lastVisit, nextVisit: p.nextVisit
  });
}

/* Open the drawer for a worklist row of any shape - merges registry data
   (matched by UPID-mapped id or by name) with what the row itself knows. */
function openWorklistPeek(row) {
  var clients = window.FP_CLIENTS || [];
  var mappedId = row.upid ? String(row.upid).replace('UPID-', 'FP-') : null;
  var p = clients.find(function (c) { return c.id === mappedId; }) ||
          clients.find(function (c) { return c.name === row.name; }) || {};
  openPeekDrawer({
    id: row.upid || p.id,
    patientId: row.patientId || p.patientId, upid: row.upid || p.upid, visitCode: row.visitCode,
    name: row.name || p.name,
    age: row.age != null ? row.age : p.age,
    sex: row.sex || p.sex,
    phone: row.contact || p.phone,
    address: p.address,
    method: row.methodKey || p.method,
    methodLabel: row.methodLabel && row.methodLabel !== '-' ? row.methodLabel : p.methodLabel,
    status: p.status,
    enrolled: p.enrolled,
    lastVisit: p.lastVisit,
    nextVisit: row.nextVisit || p.nextVisit,
    extraLabel: row.extraLabel, extraValue: row.extraValue
  });
}

function closeClientModal() {
  document.getElementById('peekDrawer')?.classList.remove('open');
}

function openGiveCareFromModal() {
  closeClientModal();
  if (typeof openConsultationFor === 'function' && window.lastFpClientData) {
    openConsultationFor(window.lastFpClientData);
  } else if (typeof showFpPage === 'function') {
    showFpPage('Consultation');
  }
}

/* Copy-phone convenience */
document.addEventListener('DOMContentLoaded', function () {
  var overlay = document.getElementById('peekDrawer');
  overlay?.addEventListener('click', function (e) {
    if (e.target === overlay) closeClientModal();
  });
  document.getElementById('pd-open-orders')?.addEventListener('click', function () {
    var upid = (window.lastFpClientData || {}).upid || (window.lastFpClientData || {}).id;
    openGiveCareFromModal();
    /* the consultation may ask "Switch client?" first - only open the
       modal once this client is really the one loaded */
    var tries = 0;
    var t = setInterval(function () {
      var cur = document.getElementById('consult-client-upid')?.textContent || '';
      if (cur && upid && cur === upid && window.FP_ORDERS) { clearInterval(t); FP_ORDERS.open('billing'); }
      else if (++tries > 40) clearInterval(t);
    }, 150);
  });
  document.getElementById('pd-copy-phone')?.addEventListener('click', function () {
    var phone = document.getElementById('pd-phone')?.textContent || '';
    if (!phone || phone === '-') return;
    var done = function () { if (typeof showToast === 'function') showToast('Phone number copied: ' + phone, 'success'); };
    if (navigator.clipboard?.writeText) navigator.clipboard.writeText(phone).then(done, done);
    else done();
  });
});

window.openPeekDrawer = openPeekDrawer;
window.openClientModal = openClientModal;
window.openWorklistPeek = openWorklistPeek;
window.closeClientModal = closeClientModal;
window.openGiveCareFromModal = openGiveCareFromModal;
