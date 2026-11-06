/* =============================================================================
   module.js: Administrative files (night duty reports, staff files and leave, meetings, assets, supplies)
   Every page, table, form and detail dialog is built from window.ADM (the resources defined once in
   api/_resources.php). Data via api/res.php and api/file.php. H.esc on everything from the backend,
   no inline onclick.
   ============================================================================= */
(function () {
  'use strict';
  var A = window.ADM, esc = H.esc, R = A.res;
  var tables = {}, data = {}, lookups = null, fm = null, dm = null, pick = {};

  /* ------------------------------------------------------------ helpers */
  function fail(res, fallback) { UI.toast(fallback || 'Something went wrong', (res && res.error) || '', { type: 'danger' }); }
  function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
  function fieldOf(key, k) { return R[key].f.filter(function (x) { return x.k === k; })[0]; }
  function canWrite(key) { return A.canEdit && (!R[key].hr || A.canHr); }
  function statusClass(v) {
    return { 'Closed': 'b-done', 'Done': 'b-done', 'Approved': 'b-done', 'Active': 'b-done', 'Good': 'b-done', 'Held': 'b-done', 'In use': 'b-done', 'Received': 'b-done',
             'Open': 'b-waiting', 'In progress': 'b-waiting', 'Pending': 'b-waiting', 'Scheduled': 'b-waiting', 'On leave': 'b-waiting', 'Fair': 'b-waiting', 'In store': 'b-waiting',
             'Rejected': 'b-danger', 'Needs repair': 'b-danger', 'Out of service': 'b-danger' }[v] || 'b-neutral';
  }
  function num(v) { return H.n(v, v % 1 ? 2 : 0); }
  function lookupLabel(list, v) { var l = (lookups && lookups[list] || []).filter(function (o) { return +o.v === +v; })[0]; return l ? l.l : '#' + v; }
  /* a date that has passed while the work is still open */
  function overdue(key, row, x) {
    var v = row[x.k]; if (!v || v >= H.today()) return false;
    if (key === 'documents' && x.k === 'due_date') return row.status !== 'Closed';
    if (key === 'meeting_actions' && x.k === 'due_date') return row.status === 'Open';
    if (key === 'staff' && x.k === 'contract_end') return row.status !== 'Left';
    return false;
  }
  function cell(key, row, x) {
    var v = row[x.k];
    if (v == null || v === '') return '<span class="muted">-</span>';
    if (key === 'supplies' && x.k === 'qty') { var low = +row.min_qty > 0 && +v <= +row.min_qty; return low ? '<span class="badge b-danger"><span class="dot"></span>' + num(v) + ' low</span>' : '<b>' + num(v) + '</b>'; }
    switch (x.t) {
      case 'date':   return overdue(key, row, x) ? '<span class="adm-over" title="Overdue">' + esc(H.fmtDate(v)) + '</span>' : esc(H.fmtDate(v));
      case 'time':   return esc(String(v).slice(0, 5));
      case 'number': case 'count': return num(v);
      case 'user':   return esc(lookupLabel('users', v));
      case 'staff':  return esc(lookupLabel('staff', v));
      case 'select': return /^(status|condition_status|kind)$/.test(x.k) ? '<span class="badge ' + statusClass(v) + '"><span class="dot"></span>' + esc(v) + '</span>' : esc(v);
      default:       return esc(v);
    }
  }
  function plain(key, row, x) { var v = row[x.k]; if (v == null) return ''; return x.t === 'user' ? lookupLabel('users', v) : x.t === 'staff' ? lookupLabel('staff', v) : v; }
  function loadLookups(force) {
    if (lookups && !force) return Promise.resolve(lookups);
    return Api.get('res', { action: 'lookup' }, { silent: true }).then(function (r) { lookups = r.ok ? r.data : { users: [], staff: [] }; return lookups; });
  }
  function mainLabel(key, row) {
    if (key === 'night_duty') return 'Night duty ' + H.fmtDate(row.report_date) + (row.ward ? ' - ' + row.ward : ''); var f = R[key].f.filter(function (x) { return x.list && x.t !== 'select' && x.t !== 'date'; })[0] || R[key].f[0]; return String(row[f.k] || R[key].single); }

  /* ------------------------------------------------------------ list pages */
  function applyFilter(key) {
    var ff = R[key].filter, sel = document.getElementById('f-' + key), v = sel ? sel.value : '';
    var rows = (data[key] || []).filter(function (r) { return !v || r[ff] === v; });
    tables[key].setRows(rows);
    document.getElementById('c-' + key).innerHTML = '<b>' + rows.length + '</b> record' + (rows.length === 1 ? '' : 's') + (v ? ' (' + esc(v) + ')' : '');
  }
  function buildTable(key) {
    var r = R[key], cols = r.f.filter(function (x) { return x.list; }).map(function (x) {
      return { key: x.k, cls: x.t === 'number' || x.t === 'count' ? 'num' : (x.t === 'date' ? 'nowrap' : ''), render: function (row) { return cell(key, row, x); }, search: function (row) { return plain(key, row, x); } };
    });
    cols.push({ key: 'a', cls: 'no-print', render: function (row) {
      return '<div class="row-actions"><button class="care-btn ghost" data-act="view" data-key="' + key + '" data-id="' + row.id + '">Open</button>' +
        (canWrite(key) ? '<button class="icon-btn ghost" data-act="edit" data-key="' + key + '" data-id="' + row.id + '" title="Edit" aria-label="Edit"><span class="h-icon" data-icon="edit"></span></button>' +
        '<button class="icon-btn ghost" data-act="del" data-key="' + key + '" data-id="' + row.id + '" title="Delete" aria-label="Delete"><span class="h-icon" data-icon="trash"></span></button>' : '') + '</div>'; } });
    tables[key] = UI.table(document.getElementById('t-' + key), { rows: [], pageSize: 15, pager: '#p-' + key, empty: 'Nothing recorded yet', columns: cols, rowAttrs: function (row) { return 'data-act="view" data-key="' + key + '" data-id="' + row.id + '"'; } });
    document.getElementById('s-' + key).addEventListener('input', H.debounce(function (e) { tables[key].search(e.target.value); }, 200));
    if (r.filter) {
      var sel = document.getElementById('f-' + key), fd = fieldOf(key, r.filter);
      sel.innerHTML = '<option value="">All ' + esc(fd.l.toLowerCase()) + '</option>' + fd.o.map(function (o) { return '<option>' + esc(o) + '</option>'; }).join('');
      sel.addEventListener('change', function () { applyFilter(key); });
    }
  }
  function load(key) {
    return loadLookups().then(function () { return Api.get('res', { action: 'list', res: key }); }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load ' + R[key].title.toLowerCase());
      data[key] = r.data || [];
      if (!tables[key]) buildTable(key);
      applyFilter(key);
      Icons.hydrate(document.getElementById('t-' + key));
    });
  }

  /* ------------------------------------------------------------ overview */
  function loadOverview() {
    Api.get('res', { action: 'summary' }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the overview');
      var d = r.data, html = '';
      function group(t, tiles) { html += '<div class="adm-group">' + esc(t) + '</div><div class="adm-kpis">' + tiles.join('') + '</div>'; }
      /* tone: a count above zero turns the tile warning (3) or danger (6); a plain figure stays blue */
      function tile(label, v, sub, jump, tone) { return '<div class="stat ' + (v > 0 && tone ? (tone === 'bad' ? 's6' : 's3') : 's1') + '" data-jump="' + jump + '" role="button" tabindex="0"><div class="label">' + esc(label) + '</div><div class="value">' + num(v) + '</div><div class="sub">' + esc(sub) + '</div></div>'; }
      group('Night duty', [
        tile('Reports this month', d.duty.month, 'night duty reports filed', 'Night_duty'),
        tile('Waiting to be received', d.duty.unreceived, 'not yet received by the incoming staff', 'Night_duty', 'warn'),
        tile('Collected this month (RWF)', d.duty.cash, 'total amount collected at night', 'Night_duty'),
        tile('Cash differences', d.duty.gap, 'collected and handed over do not match', 'Night_duty', 'bad')]);
      if (d.hr) group('Staff', [
        tile('Active staff', d.hr.active, 'on the staff list', 'Staff'),
        tile('Contracts ending soon', d.hr.ending, 'within 60 days', 'Staff', 'warn'),
        tile('Contracts expired', d.hr.expired, 'end date has passed', 'Staff', 'bad'),
        tile('Leave to decide', d.hr.pending, 'requests waiting', 'Leave', 'warn')]);
      group('Meetings', [
        tile('Upcoming meetings', d.meetings.upcoming, 'scheduled from today', 'Meetings'),
        tile('Open action points', d.meetings.open, 'from meeting minutes', 'Meetings', 'warn'),
        tile('Actions overdue', d.meetings.overdue, 'due date has passed', 'Meetings', 'bad')]);
      group('Assets and supplies', [
        tile('Assets in use', d.assets.in_use, 'on the register', 'Assets'),
        tile('Assets needing repair', d.assets.repair, 'repair or out of service', 'Assets', 'bad'),
        tile('Supply items', d.supplies.items, 'tracked in stock', 'Supplies'),
        tile('Supplies running low', d.supplies.low, 'at or below the alert level', 'Supplies', 'bad')]);
      document.getElementById('ovKpis').innerHTML = html;
    });
  }

  /* ------------------------------------------------------------ add / edit dialog */
  function control(key, x, row, isNew) {
    var id = 'fm_' + x.k, v = row ? row[x.k] : null, req = x.req ? ' required' : '', max = x.max ? ' maxlength="' + x.max + '"' : '';
    if (v == null && isNew) v = x.def != null ? x.def : (x.t === 'date' && /^(doc_date|service_date|move_date|meeting_date)$/.test(x.k) ? H.today() : '');
    if (v == null) v = '';
    switch (x.t) {
      case 'textarea': return '<textarea id="' + id + '" rows="3"' + max + '>' + esc(v) + '</textarea>';
      case 'date':     return '<input type="date" id="' + id + '" value="' + esc(v) + '"' + req + '>';
      case 'time':     return '<input type="time" id="' + id + '" value="' + esc(String(v).slice(0, 5)) + '">';
      case 'count':    return '<input type="number" id="' + id + '" min="0" step="1" inputmode="numeric" value="' + esc(v) + '"' + req + (x.calc ? ' readonly tabindex="-1"' : '') + '>';
      case 'number':   return '<input type="number" id="' + id + '" min="0" step="any" inputmode="decimal" value="' + esc(v) + '"' + req + '>';
      case 'select':   return '<select id="' + id + '"' + req + '>' + (x.req && v ? '' : '<option value="">Select</option>') + x.o.map(function (o) { return '<option' + (o === v ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select>';
      case 'user': case 'staff': {
        var list = (lookups && lookups[x.t === 'user' ? 'users' : 'staff']) || [];
        return '<select id="' + id + '"' + req + '><option value="">' + (x.t === 'staff' ? 'Select a staff member' : 'None') + '</option>' + list.map(function (o) { return '<option value="' + o.v + '"' + (+o.v === +v ? ' selected' : '') + '>' + esc(o.l) + '</option>'; }).join('') + '</select>';
      }
      default:
        if (x.suggest) {   /* a text field that also offers the Medisoft users: type to search, or write any name */
          var us = (lookups && lookups.users) || [];
          return '<input type="text" id="' + id + '" value="' + esc(v) + '"' + max + req + ' list="dl_users" autocomplete="off" placeholder="Type to search a user, or write a name"><datalist id="dl_users">' + us.map(function (o) { return '<option value="' + esc(o.l) + '">'; }).join('') + '</datalist>';
        }
        return '<input type="text" id="' + id + '" value="' + esc(v) + '"' + max + req + '>';
    }
  }
  function openForm(key, row, parentId, done) {
    loadLookups().then(function () {
      pick = {};
      var r = R[key], isNew = !row, html = '', stepN = -1, steps = [], cols = null;
      /* fields with a side (x.col = "L:Title" or "R:Title") are gathered into two columns, left and right, side by side */
      function flushCols() {
        if (!cols) return;
        html += '<div class="adm-cols">' + ['L', 'R'].map(function (s) { return '<div class="adm-col"><h4>' + esc(cols.t[s] || '') + '</h4>' + cols[s] + '</div>'; }).join('') + '</div>';
        cols = null;
      }
      function put(x, s) {
        if (!x.col) { flushCols(); html += s; return; }
        cols = cols || { L: '', R: '', t: {} };
        var side = x.col.charAt(0); cols[side] += s; cols.t[side] = x.col.slice(2);
      }
      r.f.forEach(function (x) {
        if (x.t === 'virtual' || x.ro) return;
        if (x.sec) {
          flushCols();
          if (r.steps) { html += (stepN >= 0 ? '</div>' : '') + '<div class="adm-step" data-step="' + (++stepN) + '">'; steps.push(x.sec); }
          html += '<h3 class="adm-sec">' + esc(x.sec) + '</h3>';
        }
        if (x.t === 'patients') {   /* patients picked by code or name, saved by id */
          pick[x.k] = ((row && row.pts && row.pts[x.kind]) || []).slice();
          put(x, '<div class="field span-all"><label for="pkq_' + x.k + '">' + esc(x.l) + '</label><div class="adm-chips" id="pkc_' + x.k + '"></div><input type="text" class="pk-q" id="pkq_' + x.k + '" data-k="' + x.k + '" autocomplete="off" placeholder="Type a patient code or name"><div class="adm-pk-res hidden" id="pkr_' + x.k + '"></div></div>');
          return;
        }
        put(x, '<div class="field' + (x.t === 'textarea' ? ' span-all' : '') + '"><label for="fm_' + x.k + '">' + esc(x.l) + (x.req ? ' <span class="req">*</span>' : '') + '</label>' + control(key, x, row, isNew) + (x.help ? '<div class="hint">' + esc(x.help) + '</div>' : '') + '</div>');
      });
      if (r.file) {
        var need = isNew && key === 'staff_files';
        html += '<div class="field span-all"><label for="fm_file">' + (key === 'documents' ? 'Scan or attachment' : 'File') + (need ? ' <span class="req">*</span>' : '') + '</label><input type="file" id="fm_file" accept=".' + A.ext.join(',.') + '">' +
          '<div class="hint">' + (row && row.file_name ? 'Current file: ' + esc(row.file_name) + '. Choose a file only to replace it. ' : '') + A.ext.join(', ') + ', 8 MB at most.</div></div>';
      }
      flushCols();
      if (stepN >= 0) html += (isNew ? '<div class="field span-all hint">After saving, you can add the incidents (6), supply issues (7) and patients to follow up (8) to this report.</div>' : '') + '</div>';
      if (r.steps) html = stepper(steps) + html;
      document.getElementById('fmForm').innerHTML = html;
      r.f.forEach(function (x) { if (x.t === 'patients') renderPick(x.k); });
      var nc = document.getElementById('fm_nurse_contact'); if (nc) nc.addEventListener('input', function () { nc.dataset.auto = ''; });
      document.getElementById('fmTitle').textContent = (isNew ? 'New ' : 'Edit ') + r.single;
      document.getElementById('fmSub').textContent = isNew ? '' : mainLabel(key, row);
      fm = { key: key, id: row ? row.id : 0, parent: parentId || 0, done: done, needFile: isNew && key === 'staff_files', hadFile: !!(row && row.file_name) };
      fm.steps = r.steps ? steps.length : 0; fm.step = 0; fm.reached = 0;
      showStep(0); recalc();
      UI.openModal('#fm');
    });
  }
  /* patient picker: chips of the chosen patients, search results below the box; the count field follows the number chosen */
  /* fields worked out from others (x.calc = the fields to add up): shown read-only and refreshed as the others change */
  function recalc() {
    if (!fm) return;
    R[fm.key].f.forEach(function (x) {
      if (!x.calc) return;
      var el = document.getElementById('fm_' + x.k); if (!el) return;
      var sum = 0, any = false;
      x.calc.forEach(function (k) { var s = document.getElementById('fm_' + k); if (s && s.value !== '') { sum += +s.value || 0; any = true; } });
      el.value = any ? sum : '';
    });
  }
  /* "341 - Donatha Abijuru": the patient id in blue, then the names */
  function ptLabel(l) { var i = String(l).indexOf(' - '); return i < 0 ? esc(l) : '<b class="adm-pid">' + esc(String(l).slice(0, i)) + '</b>' + esc(String(l).slice(i)); }
  function renderPick(k) {
    var x = fieldOf('night_duty', k), box = document.getElementById('pkc_' + k); if (!box) return;
    box.innerHTML = pick[k].map(function (p) { return '<span class="adm-chip">' + ptLabel(p.l) + '<button type="button" data-pk-del="' + k + '" data-v="' + p.v + '" aria-label="Remove">×</button></span>'; }).join('');
    var c = document.getElementById('fm_' + x.count_to); if (c) c.value = pick[k].length || '';
    recalc();
  }
  function searchPick(k, q) {
    var res = document.getElementById('pkr_' + k);
    if (q.length < 2 && !/^\d+$/.test(q)) { res.classList.add('hidden'); return; }
    Api.get('res', { action: 'patients', q: q }, { silent: true }).then(function (r) {
      var have = pick[k].map(function (p) { return p.v; }), list = (r.ok ? r.data : []).filter(function (p) { return have.indexOf(p.v) < 0; });
      res.innerHTML = list.length ? list.map(function (p) { return '<button type="button" data-pk-add="' + k + '" data-v="' + p.v + '" data-l="' + esc(p.l) + '">' + ptLabel(p.l) + '</button>'; }).join('') : '<div class="muted">No patient found</div>';
      res.classList.remove('hidden');
    });
  }
  /* step by step form: one section per step, a stepper on top, Back / Next, Save on the last step (or on every step when editing) */
  function stepper(steps) {
    return '<div class="adm-steps span-all" id="fmSteps">' + steps.map(function (s, i) {
      return '<button type="button" class="adm-stp" data-stp="' + i + '"><span class="n">' + (i + 1) + '</span><span class="t">' + esc(s.replace(/^\d+\.\s*/, '')) + '</span></button>';
    }).join('') + '</div>';
  }
  function stepOk(i) {
    var box = document.querySelector('#fmForm .adm-step[data-step="' + i + '"]'), bad = null;
    if (!box) return true;
    Array.prototype.forEach.call(box.querySelectorAll('[required]'), function (el) {
      var f = el.closest('.field'); f.classList.remove('is-invalid');
      if (!el.value.trim()) { f.classList.add('is-invalid'); if (!bad) bad = el; }
    });
    if (bad) { UI.toast('Complete this step first', (bad.closest('.field').querySelector('label') || {}).textContent.replace(' *', '') + ' is required', { type: 'warning' }); bad.focus(); return false; }
    return true;
  }
  function showStep(i) {
    var n = fm.steps, back = document.getElementById('fmBack'), next = document.getElementById('fmNext'), save = document.getElementById('fmSave');
    if (!n) { back.classList.add('hidden'); next.classList.add('hidden'); save.classList.remove('hidden'); return; }
    fm.step = i; fm.reached = Math.max(fm.reached, i);
    Array.prototype.forEach.call(document.querySelectorAll('#fmForm .adm-step'), function (b) { b.classList.toggle('on', +b.dataset.step === i); });
    Array.prototype.forEach.call(document.querySelectorAll('#fmSteps .adm-stp'), function (b) {
      var k = +b.dataset.stp; b.classList.toggle('active', k === i); b.classList.toggle('done', k < i || (fm.id && k !== i));
    });
    back.classList.toggle('hidden', i === 0); next.classList.toggle('hidden', i === n - 1);
    save.classList.toggle('hidden', !(i === n - 1 || fm.id));
    var body = document.querySelector('#fm .modal-body'); if (body) body.scrollTop = 0;
  }
  function goStep(j) {
    if (!fm || !fm.steps || j < 0 || j >= fm.steps) return;
    for (var k = fm.step; k < j; k++) if (!stepOk(k)) { showStep(k); return; }
    showStep(j);
  }
  function checkFile(f) {
    if (!f) return null;
    var ext = f.name.split('.').pop().toLowerCase();
    if (A.ext.indexOf(ext) < 0) return 'Not an accepted file type. Use: ' + A.ext.join(', ');
    if (f.size > A.maxFile) return 'The file is too large (8 MB at most)';
    return null;
  }
  function upload(key, id, file) {
    var fd = new FormData(); fd.append('file', file);
    return fetch('api/file.php?res=' + key + '&id=' + id, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) {
      if (r.status === 401) document.dispatchEvent(new CustomEvent('api:unauthorized'));
      return r.json().catch(function () { return { ok: false, error: 'Bad answer from the server' }; });
    }).catch(function (e) { return { ok: false, error: e.message || 'Network error' }; });
  }
  function saveForm() {
    if (!fm) return;
    var key = fm.key, r = R[key], body = {}, first = null;
    r.f.forEach(function (x) {
      if (x.t === 'virtual' || x.t === 'patients' || x.ro) return;
      var el = document.getElementById('fm_' + x.k); body[x.k] = el.value.trim();
      el.closest('.field').classList.remove('is-invalid');
      if (x.req && !body[x.k]) { el.closest('.field').classList.add('is-invalid'); if (!first) first = x; }
    });
    if (first) { UI.toast(first.l + ' is required', '', { type: 'warning' }); var fe = document.getElementById('fm_' + first.k); if (fm.steps) showStep(+fe.closest('.adm-step').dataset.step); fe.focus(); return; }
    var fileEl = document.getElementById('fm_file'), file = fileEl && fileEl.files[0] ? fileEl.files[0] : null, bad = checkFile(file);
    if (bad) { UI.toast('Cannot attach this file', bad, { type: 'warning' }); return; }
    if (fm.needFile && !file) { UI.toast('Attach the file', 'Choose the document to file', { type: 'warning' }); return; }
    r.f.forEach(function (x) { if (x.t === 'patients') { body.pts = body.pts || {}; body.pts[x.kind] = pick[x.k].map(function (p) { return p.v; }); } });
    if (fm.id) body.id = fm.id; if (fm.parent) body.parent_id = fm.parent;
    var btn = document.getElementById('fmSave'), ctx = fm; btn.disabled = true;
    Api.post('res', body, { action: 'save', res: key }).then(function (res) {
      if (!res.ok) { btn.disabled = false; return fail(res, 'Could not save'); }
      var saved = res.data;
      return (file ? upload(key, saved.id, file) : Promise.resolve({ ok: true })).then(function (u) {
        btn.disabled = false;
        if (!u.ok) UI.toast('Saved, but the file was not attached', u.error || '', { type: 'warning', ms: 8000 });
        else UI.toast('Saved', mainLabel(key, saved), { type: 'success', ms: 2500 });
        UI.closeModal('#fm'); fm = null;
        if (key === 'staff') loadLookups(true);
        if (ctx.done) ctx.done(saved);
      });
    });
  }

  /* ------------------------------------------------------------ delete */
  function del(key, id, done) {
    var row = (data[key] || []).filter(function (x) { return +x.id === +id; })[0];
    UI.confirm({ title: 'Delete this ' + R[key].single + '?', text: (row ? mainLabel(key, row) + '. ' : '') + 'It leaves the lists; this cannot be undone from here.', danger: true, ok: 'Delete' }).then(function (yes) {
      if (!yes) return;
      Api.post('res', { id: id }, { action: 'delete', res: key }).then(function (r) {
        if (!r.ok) return fail(r, 'Could not delete');
        UI.toast('Deleted', '', { type: 'success', ms: 2500 });
        if (done) done(); else load(key);
      });
    });
  }

  /* ------------------------------------------------------------ detail dialog */
  function openDetail(key, id) {
    loadLookups().then(function () { return Api.get('res', { action: 'get', res: key, id: id }); }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not open the record');
      dm = { key: key, id: id, row: r.data };
      renderDetail();
      UI.openModal('#dm', { noFocus: true });
    });
  }
  function renderDetail() {
    var key = dm.key, row = dm.row, r = R[key], html = '<dl class="adm-dl">';
    r.f.forEach(function (x) {
      if (x.t === 'staff') return;
      var long = x.t === 'textarea', v = row[x.k];
      if (x.sec) html += '<h3 class="adm-sec">' + esc(x.sec) + '</h3>';
      if (x.t === 'patients') { var ps = (row.pts && row.pts[x.kind]) || []; html += '<div class="wide"><dt>' + esc(x.l.replace(/ \(search.*$/, '')) + '</dt><dd>' + (ps.length ? ps.map(function (p) { return '<span class="adm-chip">' + ptLabel(p.l) + '</span>'; }).join(' ') : '<span class="muted">-</span>') + '</dd></div>'; return; }
      if (long && (v == null || v === '')) return;
      html += '<div class="' + (long ? 'wide' : '') + '"><dt>' + esc(x.l) + '</dt><dd' + (long ? ' class="long"' : '') + '>' + (long ? esc(v) : cell(key, row, x)) + '</dd></div>';
    });
    html += '</dl>';
    if (r.file) {
      html += '<div class="adm-attach"><span class="h-icon" data-icon="file"></span><div class="grow">' + (row.file_name ? '<b>' + esc(row.file_name) + '</b>' : '<span class="muted">No file attached</span>') + '</div>' +
        (row.file_name ? '<a class="btn small" target="_blank" rel="noopener" href="api/file.php?res=' + key + '&id=' + row.id + '"><span class="h-icon" data-icon="download"></span> Open</a>' : '') +
        (canWrite(key) ? '<button class="btn small" data-act="attach"><span class="h-icon" data-icon="upload"></span> ' + (row.file_name ? 'Replace' : 'Attach') + '</button>' + (row.file_name ? '<button class="btn small" data-act="detach">Remove</button>' : '') + '<input type="file" id="dmFile" class="hidden" accept=".' + A.ext.join(',.') + '">' : '') + '</div>';
    }
    (r.children || []).forEach(function (ck) { if (R[ck]) html += '<div id="dmc-' + ck + '"></div>'; });
    document.getElementById('dmBody').innerHTML = html;
    document.getElementById('dmTitle').textContent = mainLabel(key, row);
    document.getElementById('dmSub').textContent = cap(r.single);
    document.getElementById('dmLeft').innerHTML = canWrite(key) ? '<button class="btn" data-act="dm-edit"><span class="h-icon" data-icon="edit"></span> Edit</button>' : '';
    Icons.hydrate(document.getElementById('dm'));
    (r.children || []).forEach(loadChild);
  }
  function loadChild(ck) {
    var c = R[ck], box = document.getElementById('dmc-' + ck); if (!c || !box) return;
    Api.get('res', { action: 'list', res: ck, parent: dm.id }, { silent: true }).then(function (r) {
      if (!r.ok) { box.innerHTML = '<div class="muted">Could not load ' + esc(c.title.toLowerCase()) + '</div>'; return; }
      var rows = r.data || [], cols = c.f.filter(function (x) { return x.list; }), w = canWrite(ck);
      data[ck] = rows;
      box.innerHTML = '<div class="adm-child-head"><h3>' + esc(c.title) + ' <span class="pill-count">' + rows.length + '</span></h3><div class="ml-auto">' + (w ? '<button class="btn small btn-primary" data-act="child-add" data-key="' + ck + '"><span class="h-icon" data-icon="plus"></span> Add</button>' : '') + '</div></div>' +
        '<div class="table-wrap"><table class="tbl"><thead><tr>' + cols.map(function (x) { return '<th' + (x.t === 'number' ? ' class="num"' : '') + '>' + esc(x.l) + '</th>'; }).join('') + '<th></th></tr></thead><tbody>' +
        (rows.length ? rows.map(function (row) {
          return '<tr>' + cols.map(function (x) { return '<td class="' + (x.t === 'number' ? 'num' : '') + '">' + cell(ck, row, x) + '</td>'; }).join('') + '<td><div class="row-actions">' +
            (c.file && row.file_name ? '<a class="care-btn ghost" target="_blank" rel="noopener" href="api/file.php?res=' + ck + '&id=' + row.id + '">Open file</a>' : '') +
            (w && !c.no_edit ? '<button class="icon-btn ghost" data-act="child-edit" data-key="' + ck + '" data-id="' + row.id + '" title="Edit" aria-label="Edit"><span class="h-icon" data-icon="edit"></span></button>' : '') +
            (w ? '<button class="icon-btn ghost" data-act="child-del" data-key="' + ck + '" data-id="' + row.id + '" title="Delete" aria-label="Delete"><span class="h-icon" data-icon="trash"></span></button>' : '') + '</div></td></tr>';
        }).join('') : '<tr><td colspan="' + (cols.length + 1) + '"><div class="table-empty"><span>Nothing recorded yet</span></div></td></tr>') + '</tbody></table></div>';
      Icons.hydrate(box);
    });
  }
  /* after something changed in the dialog: refresh the record (stock figures, attachment) and the page list behind it */
  function refreshDetail() {
    Api.get('res', { action: 'get', res: dm.key, id: dm.id }, { silent: true }).then(function (r) { if (r.ok) { dm.row = r.data; renderDetail(); } });
    if (tables[dm.key]) load(dm.key);
  }

  /* ------------------------------------------------------------ events */
  document.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-add]'))) { var k = t.dataset.add; openForm(k, null, 0, function (saved) { load(k).then(function () { if (R[k].children && R[k].children.length) openDetail(k, saved.id); }); }); return; }
    if ((t = e.target.closest('[data-jump]'))) { Nav.show(t.dataset.jump); return; }
    if ((t = e.target.closest('[data-act]'))) {
      var act = t.dataset.act, key = t.dataset.key, id = +t.dataset.id;
      if (t.tagName === 'TR' && e.target.closest('button, a')) return;
      if (act === 'view') { openDetail(key, id); return; }
      if (act === 'edit') { var row = (data[key] || []).filter(function (x) { return +x.id === id; })[0]; if (row) openForm(key, row, 0, function () { load(key); }); return; }
      if (act === 'del') { del(key, id); return; }
      if (act === 'dm-edit') { openForm(dm.key, dm.row, 0, function () { refreshDetail(); }); return; }
      if (act === 'child-add') { openForm(key, null, dm.id, function () { refreshDetail(); }); return; }
      if (act === 'child-edit') { var cr = (data[key] || []).filter(function (x) { return +x.id === id; })[0]; if (cr) openForm(key, cr, dm.id, function () { refreshDetail(); }); return; }
      if (act === 'child-del') { del(key, id, refreshDetail); return; }
      if (act === 'attach') { document.getElementById('dmFile').click(); return; }
      if (act === 'detach') {
        UI.confirm({ title: 'Remove the attachment?', text: dm.row.file_name, danger: true, ok: 'Remove' }).then(function (yes) {
          if (yes) Api.post('file', {}, { action: 'remove', res: dm.key, id: dm.id }).then(function (r) { if (!r.ok) return fail(r, 'Could not remove the file'); refreshDetail(); });
        });
        return;
      }
    }
  });
  document.addEventListener('keydown', function (e) {
    var t = e.target.closest && e.target.closest('[data-jump]'); if (t && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); Nav.show(t.dataset.jump); }
    if (e.key === 'Enter' && e.target.closest('#fmForm') && e.target.tagName === 'INPUT' && e.target.type !== 'file' && !e.target.classList.contains('pk-q')) { e.preventDefault(); if (fm && fm.steps && fm.step < fm.steps - 1) goStep(fm.step + 1); else saveForm(); }
  });
  document.addEventListener('input', function (e) { if (e.target.closest && e.target.closest('#fmForm')) recalc(); });
  document.addEventListener('input', H.debounce(function (e) { if (e.target.classList && e.target.classList.contains('pk-q')) searchPick(e.target.dataset.k, e.target.value.trim()); }, 250));
  document.addEventListener('click', function (e) {
    var s = e.target.closest('[data-stp]');
    if (s) { goStep(+s.dataset.stp); return; }
    if (e.target.closest('#fmNext')) { goStep(fm.step + 1); return; }
    if (e.target.closest('#fmBack')) { showStep(fm.step - 1); return; }
    var t = e.target.closest('[data-pk-add]'), d = e.target.closest('[data-pk-del]');
    if (t) { var k = t.dataset.pkAdd; pick[k].push({ v: +t.dataset.v, l: t.dataset.l }); renderPick(k); var q = document.getElementById('pkq_' + k); q.value = ''; document.getElementById('pkr_' + k).classList.add('hidden'); q.focus(); }
    if (d) { var k2 = d.dataset.pkDel; pick[k2] = pick[k2].filter(function (p) { return p.v !== +d.dataset.v; }); renderPick(k2); }
  });
  /* the night nurse picked from the user list: bring that user's contact into the contact field (never over a number typed by hand) */
  document.addEventListener('input', function (e) {
    if (e.target.id !== 'fm_nurse_name') return;
    var c = document.getElementById('fm_nurse_contact'); if (!c) return;
    var u = ((lookups && lookups.users) || []).filter(function (o) { return o.l === e.target.value; })[0];
    if (u) { if (!c.value || c.dataset.auto === '1') { c.value = u.c || ''; c.dataset.auto = '1'; } }
    else if (c.dataset.auto === '1') { c.value = ''; c.dataset.auto = ''; }
  });
  document.addEventListener('change', function (e) {
    if (e.target.id !== 'dmFile' || !e.target.files[0]) return;
    var f = e.target.files[0], bad = checkFile(f);
    if (bad) { UI.toast('Cannot attach this file', bad, { type: 'warning' }); e.target.value = ''; return; }
    upload(dm.key, dm.id, f).then(function (u) { if (!u.ok) return fail(u, 'Could not attach the file'); UI.toast('File attached', f.name, { type: 'success', ms: 2500 }); refreshDetail(); });
  });

  Nav.register('Overview', loadOverview);
  A.pages.forEach(function (k) { Nav.register(cap(k), function () { load(k); }); });
  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('fmSave').addEventListener('click', saveForm);
    document.getElementById('ovRefresh').addEventListener('click', loadOverview);
  });
})();
