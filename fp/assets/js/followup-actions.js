/* =============================================================================
   followup-actions.js -- Follow-up workflow for missed FP appointments
   -----------------------------------------------------------------------------
   Opened from a missed-appointment row. One modal per client with four blocks:
     1. Log a follow-up action (type + outcome + note)
     2. Assign to CHW (or close the open assignment)
     3. Send text message (templates + char/SMS counter)
     4. Action history (newest first)

   Static mode: everything persists in localStorage so the demo survives
   reloads. Backend mode posts through FP_API to api/followups.php and the
   fp_followup_actions / fp_chw_assignments / fp_sms_queue tables.
   ============================================================================= */

var FU_TYPES = [
  ['call', 'Phone call', 'phone'],
  ['chw',  'CHW reach-out', 'users'],
  ['sms',  'SMS reminder', 'message'],
  ['home', 'Home visit', 'home'],
  ['ref',  'Facility referral', 'send']
];

var FU_OUTCOMES = [
  ['Reached - will attend', 'b-active'],
  ['Traced - will attend',  'b-active'],
  ['Message sent',          'b-active'],
  ['No answer',             'b-overdue'],
  ['Phone off / wrong number', 'b-overdue'],
  ['Reached - refused',     'b-discont'],
  ['Not found',             'b-discont'],
  ['Referred onward',       'b-counsel'],
  ['Assigned to CHW',       'b-counsel'],
  ['Assignment closed',     'b-neutral']
];

var FU_SMS_TPLS = {
  custom:   function () { return ''; },
  missed:   function (c) { return 'Hello ' + fuFirstName(c) + ', this is Kinyinya Health Center. You missed your family planning appointment. Please come this week for your follow-up. Your care matters.'; },
  reminder: function (c) { return 'Hello ' + fuFirstName(c) + ', this is Kinyinya Health Center. A reminder to come for your family planning follow-up visit. Bring your appointment card.'; },
  resupply: function (c) { return 'Hello ' + fuFirstName(c) + ', this is Kinyinya Health Center. Your contraceptive resupply is due. Please pass by the FP clinic any weekday before 4 PM.'; },
  postpartum: function (c) { return 'Hello ' + fuFirstName(c) + ', this is Kinyinya Health Center. Congratulations on your new baby. We invite you for family planning counseling at your next visit, so you can choose what is right for you.'; },
  injection: function (c) { return 'Hello ' + fuFirstName(c) + ', this is Kinyinya Health Center. Your next injection is due. Coming on time keeps you protected. See you soon.'; }
};

function fuFirstName(c) {
  var parts = String(c.name || '').trim().split(' ');
  return parts[parts.length - 1] || 'client';
}

/* ---- storage (static mode) ---- */
var FU_LOG_KEY = (window.fpStoreKey ? fpStoreKey('fp-followup-log') : 'fp-followup-log');
var FU_CHW_KEY = (window.fpStoreKey ? fpStoreKey('fp-chw-assignments') : 'fp-chw-assignments');
/* One-time migration from the old un-prefixed keys */
try {
  [['fp-followup-log', FU_LOG_KEY], ['fp-chw-assignments', FU_CHW_KEY]].forEach(function (pair) {
    if (window.fpStoreKey && !localStorage.getItem(pair[1]) && localStorage.getItem(pair[0])) {
      localStorage.setItem(pair[1], localStorage.getItem(pair[0]));
      localStorage.removeItem(pair[0]);
    }
  });
} catch (e) {}

function fuReadStore(key) {
  try { return JSON.parse(localStorage.getItem(key) || '{}'); } catch (e) { return {}; }
}
function fuWriteStore(key, obj) {
  try { localStorage.setItem(key, JSON.stringify(obj)); } catch (e) {}
}
function fuActionsFor(upid) {
  return fuReadStore(FU_LOG_KEY)[upid] || [];
}
function fuRecordAction(upid, action) {
  var all = fuReadStore(FU_LOG_KEY);
  if (!all[upid]) all[upid] = [];
  all[upid].unshift(action);
  fuWriteStore(FU_LOG_KEY, all);
  if (window.FP_API && typeof FP_API.saveFollowupAction === 'function') {
    FP_API.saveFollowupAction(upid, action);
  }
}
function fuAssignmentFor(upid) {
  return fuReadStore(FU_CHW_KEY)[upid] || null;
}
function fuSetAssignment(upid, a) {
  var all = fuReadStore(FU_CHW_KEY);
  if (a) all[upid] = a; else delete all[upid];
  fuWriteStore(FU_CHW_KEY, all);
}

function fuCurrentUser() {
  /* topbar: .user-chip > .avatar + <div> > <div>name</div><div>role</div> */
  var el = document.querySelector('.user-chip > div:not(.avatar) > div');
  var name = el ? el.textContent.trim() : '';
  return name || 'Nurse';
}

/* ---- CHW options for the client's area ----
   FP_CHWS is a prototype list of five invented community health workers in
   Kigali sectors. In the demo copy that is the point; in a live centre it is
   not a cosmetic placeholder but a real-world action - "Assign to CHW" files
   the client against whoever is picked, so the dropdown would hand a defaulting
   client to a health worker who does not exist.

   There is no CHW table in this database to read instead (nothing in api/ or
   api.js serves one), so live mode offers no list at all and renderFuChwBlock()
   asks for the name in free text. When a CHW register arrives, return its rows
   here and the select comes back on its own. */
function fuChwOptions(client) {
  if (window.FP_API && FP_API.mode !== 'static') return [];
  var area = client.catchment || client.address || '';
  var list = (window.FP_CHWS || []).slice();
  /* CHWs from the client's own catchment come first */
  list.sort(function (a, b) {
    var am = area && area.indexOf(a.area) > -1 ? 0 : 1;
    var bm = area && area.indexOf(b.area) > -1 ? 0 : 1;
    return am - bm;
  });
  return list.map(function (c) { return c.name + ' - ' + c.area; });
}

/* =============================================================================
   Modal
   ============================================================================= */
var FU_CLIENT = null;   // client currently open in the follow-up modal

function openFollowupModal(client) {
  FU_CLIENT = client;
  var overlay = document.getElementById('fuActionModal');
  if (!overlay) return;

  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (ch) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[ch];
  }); };

  document.getElementById('fua-m-ava').textContent = (typeof initials === 'function') ? initials(client.name) : '';
  document.getElementById('fua-m-name').textContent = client.name || '-';
  document.getElementById('fua-m-sub').textContent =
    (client.upid || '-') + ' · ' + (client.age != null ? client.age + ' yrs' : '-') +
    (client.methodLabel ? ' · ' + client.methodLabel : '');
  var missedEl = document.getElementById('fua-m-missed');
  if (missedEl) {
    var fd = (typeof fmtDate === 'function') ? fmtDate : function (x) { return x; };
    if (client.missedDate) {
      missedEl.className = 'badge b-overdue';
      missedEl.textContent = 'Missed RDV · ' + fd(client.missedDate);
    } else if (client.deliveryDate) {
      missedEl.className = 'badge b-counsel';
      missedEl.textContent = 'Delivered · ' + fd(client.deliveryDate) + ' · no FP yet';
    } else {
      missedEl.className = 'badge hidden';
      missedEl.textContent = '';
    }
  }

  /* Log-action block */
  document.getElementById('fua-type').innerHTML = FU_TYPES.map(function (t) {
    return '<option value="' + t[0] + '">' + t[1] + '</option>';
  }).join('');
  document.getElementById('fua-outcome').innerHTML = FU_OUTCOMES
    .filter(function (o) { return ['Assigned to CHW', 'Assignment closed'].indexOf(o[0]) === -1; })
    .map(function (o) { return '<option>' + o[0] + '</option>'; }).join('');
  document.getElementById('fua-note').value = '';

  /* SMS block */
  document.getElementById('fua-sms-to').innerHTML =
    '<option>Her - ' + esc(client.contact || 'no phone') + '</option>';
  document.getElementById('fua-sms-tpl').value = 'custom';
  document.getElementById('fua-sms-text').value = '';
  updateFuSmsCount();

  renderFuChwBlock();
  renderFuHistory();
  overlay.classList.add('open');
}

function closeFollowupModal() {
  document.getElementById('fuActionModal')?.classList.remove('open');
  FU_CLIENT = null;
  /* refresh the missed table so the followed-up indicator updates */
  if (typeof renderActiveWorklistTab === 'function') renderActiveWorklistTab();
}

function renderFuChwBlock() {
  var host = document.getElementById('fua-chw-body');
  if (!host || !FU_CLIENT) return;
  var a = fuAssignmentFor(FU_CLIENT.upid);
  if (a) {
    host.innerHTML =
      '<div class="fu-assigned">' + fpIcon('users', 14) +
      ' <span>Assigned to <b>' + fpEsc(a.chw) + '</b> · ' +
      (typeof fmtDate === 'function' ? fmtDate(a.ts.slice(0, 10)) : a.ts.slice(0, 10)) +
      (a.note ? ' · "' + fpEsc(a.note) + '"' : '') + '</span>' +
      '<button class="btn btn-sm" id="fua-chw-close" type="button">Close assignment</button></div>';
  } else {
    var chws = fuChwOptions(FU_CLIENT);
    host.innerHTML =
      '<div class="fu-form">' +
      /* No CHW register to choose from: ask for the name rather than offering
         invented ones. Same id, so the Assign handler is unchanged. */
      (chws.length
        ? '<select class="filter-chip" id="fua-chw-sel">' +
          chws.map(function (c) { return '<option>' + c + '</option>'; }).join('') +
          '</select>'
        : '<input id="fua-chw-sel" maxlength="80" placeholder="CHW name - e.g. Mukamana Josephine, Kabonero"/>') +
      '<input id="fua-chw-note" maxlength="120" placeholder="Instruction - e.g. trace and refer, verify outcome"/>' +
      '<button class="btn btn-blue btn-sm" id="fua-chw-assign" type="button">' + fpIcon('users', 12) + ' Assign</button>' +
      '</div>';
  }
}

function renderFuHistory() {
  var host = document.getElementById('fua-log');
  if (!host || !FU_CLIENT) return;
  renderFuHistoryList(fuActionsFor(FU_CLIENT.upid));

  /* Backend mode: the server log is the authoritative, cross-device history.
     Merge it over the local copy (dedupe by type+outcome+minute). */
  if (window.FP_API && FP_API.mode === 'php' && typeof FP_API.getFollowupActions === 'function') {
    var upid = FU_CLIENT.upid;
    FP_API.getFollowupActions(upid).then(function (server) {
      if (!FU_CLIENT || FU_CLIENT.upid !== upid) return;   /* modal moved on */
      var seen = {};
      var merged = [];
      (server || []).concat(fuActionsFor(upid)).forEach(function (e) {
        var key = e.type + '|' + e.outcome + '|' + String(e.ts || '').slice(0, 16);
        if (seen[key]) return;
        seen[key] = 1;
        merged.push(e);
      });
      merged.sort(function (a, b) { return new Date(b.ts) - new Date(a.ts); });
      renderFuHistoryList(merged);
    }).catch(function () { /* local list already shown */ });
  }
}

function renderFuHistoryList(list) {
  var host = document.getElementById('fua-log');
  if (!host) return;
  var count = document.getElementById('fua-hist-count');
  if (count) count.textContent = list.length;
  if (!list.length) {
    host.innerHTML = '<div class="fu-none">No follow-up actions recorded yet. Log the first one above.</div>';
    return;
  }
  host.innerHTML = list.map(function (e) {
    var t = FU_TYPES.filter(function (x) { return x[0] === e.type; })[0] || FU_TYPES[0];
    var oc = FU_OUTCOMES.filter(function (x) { return x[0] === e.outcome; })[0];
    var when = new Date(e.ts).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    return '<div class="fu-row">' +
      '<div class="ico">' + fpIcon(t[2], 14) + '</div>' +
      '<div class="fu-row-main">' +
        '<div><b>' + t[1] + '</b> <span class="badge ' + (oc ? oc[1] : 'b-neutral') + '">' + fpEsc(e.outcome) + '</span></div>' +
        (e.note ? '<div class="fua-note">' + fpEsc(e.note) + '</div>' : '') +
        '<div class="meta">' + when + ' · by ' + fpEsc(e.by) + '</div>' +
      '</div></div>';
  }).join('');
}

/* ---- SMS char / segment counter ---- */
function updateFuSmsCount() {
  var box = document.getElementById('fua-sms-text');
  var out = document.getElementById('fua-sms-count');
  if (!box || !out) return;
  var n = box.value.length;
  var seg = n === 0 ? 0 : Math.ceil(n / 160);
  out.textContent = n + ' chars · ' + seg + ' SMS';
}

/* =============================================================================
   Wiring (bound once at load; the modal exists in index.html)
   ============================================================================= */
function wireFollowupModal() {
  var overlay = document.getElementById('fuActionModal');
  if (!overlay || overlay.dataset.bound) return;
  overlay.dataset.bound = '1';

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay || e.target.closest('#fua-m-close')) { closeFollowupModal(); return; }

    if (e.target.closest('#fua-save')) {
      var type = document.getElementById('fua-type').value;
      var outcome = document.getElementById('fua-outcome').value;
      var note = document.getElementById('fua-note').value.trim();
      fuRecordAction(FU_CLIENT.upid, { type: type, outcome: outcome, note: note, ts: new Date().toISOString(), by: fuCurrentUser() });
      document.getElementById('fua-note').value = '';
      renderFuHistory();
      if (typeof showToast === 'function') showToast('Follow-up action saved for ' + FU_CLIENT.name + '.', 'success');
      return;
    }

    if (e.target.closest('#fua-chw-assign')) {
      var chw = (document.getElementById('fua-chw-sel').value || '').trim();
      if (!chw) {
        document.getElementById('fua-chw-sel').focus();
        if (typeof showToast === 'function') showToast('Enter the CHW\'s name before assigning.', 'error');
        return;
      }
      var instr = document.getElementById('fua-chw-note').value.trim();
      fuSetAssignment(FU_CLIENT.upid, { chw: chw, note: instr, ts: new Date().toISOString() });
      fuRecordAction(FU_CLIENT.upid, { type: 'chw', outcome: 'Assigned to CHW', note: chw + (instr ? ' · ' + instr : ''), chw: chw, instruction: instr || null, ts: new Date().toISOString(), by: fuCurrentUser() });
      renderFuChwBlock();
      renderFuHistory();
      if (typeof showToast === 'function') showToast('Assigned to ' + chw + '.', 'success');
      return;
    }

    if (e.target.closest('#fua-chw-close')) {
      fuSetAssignment(FU_CLIENT.upid, null);
      fuRecordAction(FU_CLIENT.upid, { type: 'chw', outcome: 'Assignment closed', note: '', ts: new Date().toISOString(), by: fuCurrentUser() });
      renderFuChwBlock();
      renderFuHistory();
      return;
    }

    if (e.target.closest('#fua-sms-send')) {
      var text = document.getElementById('fua-sms-text').value.trim();
      if (!text) { if (typeof showToast === 'function') showToast('Type or pick a message first.', 'info'); return; }
      var to = document.getElementById('fua-sms-to').value;
      fuRecordAction(FU_CLIENT.upid, { type: 'sms', outcome: 'Message sent', note: text.slice(0, 120) + (text.length > 120 ? '...' : ''), recipient: to, phone: FU_CLIENT.contact || FU_CLIENT.phone || null, ts: new Date().toISOString(), by: fuCurrentUser() });
      document.getElementById('fua-sms-text').value = '';
      document.getElementById('fua-sms-tpl').value = 'custom';
      updateFuSmsCount();
      renderFuHistory();
      if (typeof showToast === 'function') showToast('SMS queued to ' + to + '.', 'success');
      return;
    }
  });

  document.getElementById('fua-sms-tpl')?.addEventListener('change', function (e) {
    var fn = FU_SMS_TPLS[e.target.value] || FU_SMS_TPLS.custom;
    document.getElementById('fua-sms-text').value = FU_CLIENT ? fn(FU_CLIENT) : '';
    updateFuSmsCount();
  });
  document.getElementById('fua-sms-text')?.addEventListener('input', updateFuSmsCount);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && document.getElementById('fuActionModal')?.classList.contains('open')) closeFollowupModal();
  });
}

document.addEventListener('DOMContentLoaded', wireFollowupModal);

window.openFollowupModal = openFollowupModal;
window.fuActionsFor = fuActionsFor;
