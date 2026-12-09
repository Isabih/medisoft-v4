/* users/js/user-privileges.js - User Control -> User Privileges (9 Dec 2026, moved from Settings -> User privileges).
   Per user: modules they can open, actions they can do, clinical services. Rules: config/user_privileges.php;
   data: users/api/privileges.php. Started the first time the tab is shown. */
window.initUserPrivileges = function () {
  if (window.__upStarted) return; window.__upStarted = true;

  var API = 'users/api/privileges.php';
  var users = [], cur = null, dirty = false;
  var listEl = document.getElementById('upList'), ed = document.getElementById('upEditor');
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function initials(n) { var p = String(n || '').trim().split(/\s+/); return ((p[0] || '')[0] || '') + ((p[1] || '')[0] || ''); }
  function getJSON(u) { return fetch(u, {cache: 'no-store', credentials: 'same-origin'}).then(function (r) { return r.json(); }); }

  function loadUsers(selectId) {
    getJSON(API + '?action=users').then(function (d) {
      if (!d.ok) { listEl.innerHTML = '<div class="up-empty text-danger">' + esc(d.error) + '</div>'; return; }
      document.getElementById('upNotReady').classList.toggle('d-none', !!d.ready);
      users = d.users; drawUsers();
      if (selectId) openUser(selectId, true);
    });
  }
  function drawUsers() {
    var q = document.getElementById('upSearch').value.trim().toLowerCase(), f = document.getElementById('upFilter').value;
    var rows = users.filter(function (u) {
      if (f === 'cust' && !u.saved) return false;
      if (f === 'active' && !u.is_active) return false;
      return !q || (u.fullname || '').toLowerCase().indexOf(q) > -1 || (u.post || '').toLowerCase().indexOf(q) > -1;
    });
    document.getElementById('upCount').textContent = rows.length + ' of ' + users.length;
    listEl.innerHTML = rows.length ? rows.map(function (u) {
      return '<div class="up-u' + (cur && cur.user.id === u.id ? ' on' : '') + '" data-id="' + u.id + '">' +
        '<div class="av">' + esc(initials(u.fullname).toUpperCase()) + '</div>' +
        '<div><div class="nm">' + esc(u.fullname || ('User #' + u.id)) + '</div><div class="rl">' + esc(u.post || 'no role') + '</div></div>' +
        '<div class="tg">' + (u.unrestricted ? '<span class="up-tag adm">Full access</span>' : (u.saved ? '<span class="up-tag cust">Customised</span>' : '')) +
        (u.is_active ? '' : '<span class="up-tag off">Inactive</span>') + '</div></div>';
    }).join('') : '<div class="up-empty">No user matches.</div>';
  }
  document.getElementById('upSearch').addEventListener('input', drawUsers);
  document.getElementById('upFilter').addEventListener('change', drawUsers);
  listEl.addEventListener('click', function (e) {
    var r = e.target.closest('.up-u'); if (!r) return;
    if (dirty && !confirm('Your changes for ' + cur.user.fullname + ' are not saved. Leave them?')) return;
    openUser(parseInt(r.dataset.id, 10));
  });

  function openUser(id, keepTab) {
    var tab = keepTab && ed.querySelector('.up-tabs button.on') ? ed.querySelector('.up-tabs button.on').dataset.t : 'mod';
    ed.innerHTML = '<div class="up-empty">Loading&hellip;</div>';
    getJSON(API + '?action=get&user_id=' + id).then(function (d) {
      if (!d.ok) { ed.innerHTML = '<div class="up-empty text-danger">' + esc(d.error) + '</div>'; return; }
      cur = d; dirty = false; drawUsers(); drawEditor(tab);
    });
  }

  function row(item, kind, locked) {
    var chg = item.allowed !== item.default;
    return '<div class="up-row' + (chg ? ' chg' : '') + '" data-k="' + esc(item.key) + '">' +
      '<label class="up-sw sw"><input type="checkbox" data-kind="' + kind + '" data-k="' + esc(item.key) + '"' + (item.allowed ? ' checked' : '') + (locked ? ' disabled' : '') + '><span></span></label>' +
      '<div class="tx"><b>' + esc(item.label) + '</b><div>' + esc(item.desc) + '</div></div>' +
      '<div class="df">' + (chg ? 'Changed &middot; role: ' : 'Role default: ') + (item.default ? 'yes' : 'no') + '</div></div>';
  }

  function drawEditor(tab) {
    var u = cur.user, locked = u.unrestricted || u.self;
    var nMod = cur.modules.filter(function (m) { return m.allowed; }).length;
    var nAct = cur.actions.filter(function (a) { return a.allowed; }).length;
    var byMod = {};
    cur.actions.forEach(function (a) { (byMod[a.module_label] = byMod[a.module_label] || []).push(a); });
    var svcGroups = {};
    cur.services.catalogue.forEach(function (s) { (svcGroups[s.group] = svcGroups[s.group] || []).push(s); });
    var sel = cur.services.scope === 'selected', granted = {};
    cur.services.granted.forEach(function (k) { granted[k] = true; });

    ed.innerHTML =
      '<div class="up-head"><div class="av" style="width:42px;height:42px;border-radius:50%;background:#e8f0fe;color:#1f4fbf;font-weight:800;display:flex;align-items:center;justify-content:center">' + esc(initials(u.fullname).toUpperCase()) + '</div>' +
        '<div><h4>' + esc(u.fullname) + '</h4><div class="small text-muted">Role: <b>' + esc(u.post || '-') + '</b> &middot; ' +
        (u.unrestricted ? 'administrator: always full access' : u.self ? 'your own account' : (u.governed ? '<span style="color:#b45309;font-weight:700">customised privileges</span>' : 'role access (never customised)')) +
        (u.is_active ? '' : ' &middot; <span class="text-danger">inactive account</span>') + '</div></div>' +
        '<div class="acts">' + (locked ? '' :
          '<button type="button" class="btn btn-sm btn-outline-secondary" id="upReset"' + (u.governed ? '' : ' disabled') + ' title="Forget the saved privileges: back to what the role gives"><i class="bi bi-arrow-counterclockwise"></i> Use role defaults</button>' +
          '<button type="button" class="btn btn-sm btn-primary" id="upSave"><i class="bi bi-save"></i> Save privileges</button>') + '</div></div>' +
      (u.self && !u.unrestricted ? '<div class="up-note mt-3"><i class="bi bi-shield-lock"></i> This is your own account: your privileges can only be changed by another user manager or an administrator.</div>' :
       locked ? '<div class="up-note mt-3"><i class="bi bi-shield-lock"></i> Administrators always keep full access, so nobody can be locked out of managing users and privileges.</div>'
              : (!u.governed ? '<div class="up-note mt-3"><i class="bi bi-info-circle"></i> This user has their role\'s usual access. Change any switch and save: from then on this list decides what they can open and do (an unticked module is hidden and its pages are blocked).</div>' : '')) +
      '<div class="up-tabs">' +
        '<button type="button" data-t="mod">Modules<span class="ct">' + nMod + '/' + cur.modules.length + '</span></button>' +
        '<button type="button" data-t="act">Actions<span class="ct">' + nAct + '/' + cur.actions.length + '</span></button>' +
        '<button type="button" data-t="svc">Clinical services<span class="ct">' + (sel ? cur.services.granted.length + ' selected' : 'all') + '</span></button>' +
        '<button type="button" data-t="log">History</button></div>' +

      '<div class="up-pane" data-p="mod">' +
        (locked ? '' : '<div class="d-flex mb-1" style="gap:6px"><button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="mod:1">Allow all</button><button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="mod:0">Deny all</button><button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="mod:d">Role defaults</button></div>') +
        cur.modules.map(function (m) { return row(m, 'modules', locked); }).join('') + '</div>' +

      '<div class="up-pane" data-p="act">' +
        Object.keys(byMod).map(function (ml) { return '<div class="up-mod-label">' + esc(ml) + '</div>' + byMod[ml].map(function (a) { return row(a, 'actions', locked); }).join(''); }).join('') +
        '<div class="up-note mt-3"><i class="bi bi-info-circle"></i> An action is refused by the server when it is off, even if a button is still on screen.</div></div>' +

      '<div class="up-pane" data-p="svc">' +
        '<div class="mb-2"><label class="me-3"><input type="radio" name="upScope" value="all"' + (sel ? '' : ' checked') + (locked ? ' disabled' : '') + '> <b>All services</b> &mdash; normal access</label>' +
        '<label><input type="radio" name="upScope" value="selected"' + (sel ? ' checked' : '') + (locked ? ' disabled' : '') + '> <b>Selected services only</b> &mdash; only the ticked services below</label></div>' +
        '<div class="up-note mb-2">Selected-only hides the other services from Clinical services, blocks their worklists and the HIV Care entry. Same setting as User Control &rarr; Service Access.</div>' +
        Object.keys(svcGroups).map(function (g) {
          return '<div class="up-mod-label">' + esc(g) + '</div><div class="up-svc-grid">' + svcGroups[g].map(function (s) {
            var dis = locked || !sel;
            return '<label class="' + (dis ? 'dis' : '') + '"><input type="checkbox" class="upSvc" value="' + esc(s.key) + '"' + (granted[s.key] ? ' checked' : '') + (dis ? ' disabled' : '') + '> ' + esc(s.label) + '</label>';
          }).join('') + '</div>';
        }).join('') + '</div>' +

      '<div class="up-pane" data-p="log">' + (cur.log.length ?
        '<table class="table table-sm up-log mb-0"><thead><tr><th style="width:150px">When</th><th style="width:170px">By</th><th>What changed</th></tr></thead><tbody>' +
        cur.log.map(function (l) { return '<tr><td>' + esc(l.changed_at) + '</td><td>' + esc(l.changed_by_name || '-') + '</td><td>' + esc(l.summary) + '</td></tr>'; }).join('') + '</tbody></table>'
        : '<div class="up-empty">No change recorded for this user yet.</div>') + '</div>' +
      (locked ? '' : '<div class="up-foot"><span class="msg text-muted" id="upMsg"></span></div>');

    selectTab(tab || 'mod');
  }

  function selectTab(t) {
    ed.querySelectorAll('.up-tabs button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === t); });
    ed.querySelectorAll('.up-pane').forEach(function (p) { p.classList.toggle('on', p.dataset.p === t); });
  }
  function markDirty() {
    dirty = true;
    var m = document.getElementById('upMsg'); if (m) { m.className = 'msg text-warning'; m.innerHTML = '<i class="bi bi-circle-fill" style="font-size:8px"></i> Not saved yet'; }
  }

  ed.addEventListener('click', function (e) {
    var t = e.target.closest('.up-tabs button'); if (t) { selectTab(t.dataset.t); return; }
    var b = e.target.closest('[data-bulk]');
    if (b) {
      var p = b.dataset.bulk.split(':');
      ed.querySelectorAll('input[data-kind="modules"]').forEach(function (i) {
        var it = cur.modules.find(function (m) { return m.key === i.dataset.k; });
        i.checked = p[1] === 'd' ? it.default : p[1] === '1';
        i.closest('.up-row').classList.toggle('chg', i.checked !== it.default);
        i.closest('.up-row').querySelector('.df').innerHTML = (i.checked !== it.default ? 'Changed &middot; role: ' : 'Role default: ') + (it.default ? 'yes' : 'no');
      });
      markDirty(); return;
    }
    if (e.target.id === 'upSave' || e.target.closest('#upSave')) save();
    if (e.target.id === 'upReset' || e.target.closest('#upReset')) reset();
  });
  ed.addEventListener('change', function (e) {
    var i = e.target;
    if (i.dataset && i.dataset.kind) {
      var list = cur[i.dataset.kind], it = list.find(function (x) { return x.key === i.dataset.k; });
      var r = i.closest('.up-row'); r.classList.toggle('chg', i.checked !== it.default);
      r.querySelector('.df').innerHTML = (i.checked !== it.default ? 'Changed &middot; role: ' : 'Role default: ') + (it.default ? 'yes' : 'no');
      markDirty();
    } else if (i.name === 'upScope') {
      var sel = i.value === 'selected';
      ed.querySelectorAll('.upSvc').forEach(function (c) { c.disabled = !sel; c.closest('label').classList.toggle('dis', !sel); });
      markDirty();
    } else if (i.classList.contains('upSvc')) markDirty();
  });

  function post(action, body) {
    return fetch(API + '?action=' + action, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)})
      .then(function (r) { return r.json(); });
  }
  function save() {
    var body = {user_id: cur.user.id, modules: {}, actions: {}, services: {scope: (ed.querySelector('input[name="upScope"]:checked') || {}).value || 'all', modules: []}};
    ed.querySelectorAll('input[data-kind]').forEach(function (i) { body[i.dataset.kind][i.dataset.k] = i.checked; });
    ed.querySelectorAll('.upSvc:checked').forEach(function (c) { body.services.modules.push(c.value); });
    if (body.services.scope === 'selected' && !body.services.modules.length && !confirm('No clinical service is ticked: this user will not see any service. Save anyway?')) return;
    var btn = document.getElementById('upSave'); btn.disabled = true;
    post('save', body).then(function (d) {
      btn.disabled = false;
      var m = document.getElementById('upMsg');
      if (!d.ok) { m.className = 'msg text-danger'; m.textContent = d.error; return; }
      dirty = false; loadUsers(cur.user.id);
      setTimeout(function () { var m2 = document.getElementById('upMsg'); if (m2) { m2.className = 'msg text-success'; m2.innerHTML = '<i class="bi bi-check-circle"></i> ' + esc(d.message) + ' ' + esc(d.summary); } }, 400);
    }).catch(function (e) { btn.disabled = false; document.getElementById('upMsg').textContent = 'Not saved: ' + e.message; });
  }
  function reset() {
    if (!confirm('Forget the saved privileges of ' + cur.user.fullname + '? They get the usual access of the role "' + cur.user.post + '" again. (Clinical services are not changed.)')) return;
    post('reset', {user_id: cur.user.id}).then(function (d) {
      if (!d.ok) { alert(d.error); return; }
      dirty = false; loadUsers(cur.user.id);
    });
  }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  loadUsers(parseInt(new URLSearchParams(location.search).get('user') || '0', 10) || null);   // ?user=N opens that user
};
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('tab-privileges-btn'); if (!btn) return;
  btn.addEventListener('shown.bs.tab', function () { window.initUserPrivileges(); if (history.replaceState) history.replaceState(null, '', '#privileges'); });
  if (location.hash === '#privileges' || new URLSearchParams(location.search).get('user')) { bootstrap.Tab.getOrCreateInstance(btn).show(); }
});
