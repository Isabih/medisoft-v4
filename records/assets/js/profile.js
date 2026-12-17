/* =============================================================================
   profile.js - Patient profile modal (view + edit) for clientsx.php
   Opens from any [data-profile="<patient id>"] (the old "Update client" link,
   whose href to nu1.php stays as the no-JS fallback).
   Data: records/api/profile.php. Only changed fields are sent.
   ============================================================================= */
(function () {
  'use strict';

  var API = 'records/api/profile.php';
  var modal, el = {}, state = null;   /* state: {id, data, original, values, editing, busy} */

  /* ---------------------------------------------------------- helpers -- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function csrf() { var m = document.querySelector('meta[name="rec-csrf"]'); return m ? m.content : ''; }
  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function fmtDate(iso) {
    if (!iso) return '';
    var p = String(iso).slice(0, 10).split('-');
    return p.length === 3 ? (+p[2]) + ' ' + MONTHS[+p[1] - 1] + ' ' + p[0] : iso;
  }
  function ageFrom(iso) {
    var p = String(iso).split('-'), b = new Date(+p[0], +p[1] - 1, +p[2]), n = new Date();
    var y = n.getFullYear() - b.getFullYear() - ((n.getMonth() < b.getMonth() || (n.getMonth() === b.getMonth() && n.getDate() < b.getDate())) ? 1 : 0);
    if (y >= 2) return y + ' years';
    var m = (n.getFullYear() - b.getFullYear()) * 12 + n.getMonth() - b.getMonth() - (n.getDate() < b.getDate() ? 1 : 0);
    return Math.max(0, m) + ' months';
  }
  function todayISO() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function initials(name) {
    var p = String(name || '').trim().split(/\s+/).filter(Boolean);
    return ((p[0] || '?').charAt(0) + (p[1] ? p[1].charAt(0) : '')).toUpperCase();
  }
  function insLabel(o) {
    if (!o) return '';
    var s = o.name || 'Insurance #' + o.id;
    if (o.cat !== null && o.cat !== undefined && String(o.cat) !== '0' && String(o.cat) !== '') s += ' · cat ' + o.cat;
    if (+o.pct > 0) s += ' · ' + o.pct + '%';
    return s;
  }
  function nameOf(p) {
    var n = ((p.given_name || '') + ' ' + (p.family_name || '')).trim();
    return n || p.beneficiary || 'Patient #' + p.patient_id;
  }
  function icon() { if (window.Icons && Icons.hydrate) Icons.hydrate(modal); }

  /* ------------------------------------------------------------ fields -- */
  /* key, label, type, section, extra */
  var SECTIONS = [
    { id: 'identity', title: 'Identity', icon: 'user', fields: [
      ['given_name', 'Given name', 'text'],
      ['family_name', 'Family name', 'text'],
      ['beneficiary', 'Name on insurance card', 'text', { req: true, span: 2 }],
      ['sex', 'Sex', 'sex'],
      ['age', 'Date of birth', 'dob'],
      ['tel', 'Phone', 'tel'],
      ['nida', 'National ID (NID)', 'text']
    ]},
    { id: 'insurance', title: 'Insurance', icon: 'clipboard', fields: [
      ['insurance_id', 'Scheme and category', 'insurance', { span: 2 }],
      ['insurance_code', 'Insurance number', 'text', { mono: true }],
      ['num_affiliation', 'Affiliation number', 'text', { mono: true }],
      ['adherent', 'Main member (adhérent)', 'text'],
      ['serie', 'Serie', 'text'],
      ['chef', 'Head of household', 'text'],
      ['famille', 'Household number', 'text', { mono: true }]
    ]},
    { id: 'address', title: 'Address', icon: 'home', fields: [
      ['department_aff', 'Zone', 'zone'],
      ['district', 'District', 'geo', { level: 0 }],
      ['sector', 'Sector', 'geo', { level: 1 }],
      ['cell', 'Cell', 'geo', { level: 2 }],
      ['village', 'Village', 'geo', { level: 3 }]
    ]},
    { id: 'family', title: 'Family and status', icon: 'users', fields: [
      ['father_name', 'Father', 'text'],
      ['mother_name', 'Mother', 'text'],
      ['spouse_name', 'Spouse', 'text'],
      ['disability', 'Living with a disability', 'flag'],
      ['prisoner', 'Prisoner', 'flag']
    ]}
  ];
  var GEO = ['district', 'sector', 'cell', 'village'];
  var GEO_LIST = { district: 'districts', sector: 'sectors', cell: 'cells', village: 'villages' };
  var GEO_CHILD = { district: 'sectors', sector: 'cells', cell: 'villages' };

  function editable(key) { return state.data.editable.indexOf(key) > -1; }

  /* Display value in view mode. */
  function show(key, type) {
    var p = state.data.profile, v = p[key], o = state.data.options;
    var dash = '<span class="muted">—</span>';
    switch (type) {
      case 'sex': return v === 1 ? 'Male' : v === 2 ? 'Female' : dash;
      case 'flag': return v === 1 ? 'Yes' : v === 0 ? 'No' : dash;
      case 'dob':
        if (p.dob.kind === 'date') return esc(fmtDate(p.dob.date)) + ' <span class="muted">· ' + ageFrom(p.dob.date) + '</span>';
        if (p.dob.kind === 'years') return esc(p.dob.years) + ' years <span class="muted">(no date recorded)</span>';
        return p.age ? esc(p.age) : dash;
      case 'insurance':
        return p.ins_name ? esc(insLabel({ id: v, name: p.ins_name, cat: p.ins_cat, pct: p.ins_pct })) : (v ? 'Unknown (#' + esc(v) + ')' : dash);
      case 'zone':
        var z = (o.zones || []).filter(function (x) { return x[0] === v; })[0];
        return v ? esc(z ? z[1] : v) : dash;
      case 'geo':
        var n = p[key + '_name'];
        return n ? esc(n) : (v ? '<span class="muted">Unknown (#' + esc(v) + ')</span>' : dash);
      default:
        return v === null || v === undefined || v === '' ? dash : '<span' + (type === 'tel' ? ' class="mono"' : '') + '>' + esc(v) + '</span>';
    }
  }

  /* Input in edit mode. */
  function input(key, type, label, x) {
    var v = state.values[key], id = 'pf_' + key, o = state.data.options;
    var dis = editable(key) ? '' : ' disabled';
    switch (type) {
      case 'sex':
        return '<div class="pf-seg" role="radiogroup" aria-label="' + esc(label) + '">'
          + [[2, 'Female'], [1, 'Male']].map(function (s) {
            return '<label><input type="radio" name="' + id + '" data-k="' + key + '" value="' + s[0] + '"' + (v === s[0] ? ' checked' : '') + dis + '><span>' + s[1] + '</span></label>';
          }).join('') + '</div>';
      case 'flag':
        return '<div class="pf-seg" role="radiogroup" aria-label="' + esc(label) + '">'
          + [[0, 'No'], [1, 'Yes']].map(function (s) {
            return '<label><input type="radio" name="' + id + '" data-k="' + key + '" value="' + s[0] + '"' + (v === s[0] ? ' checked' : '') + dis + '><span>' + s[1] + '</span></label>';
          }).join('') + '</div>';
      case 'dob':
        var d = state.data.profile.dob;
        var hint = d.kind === 'years' ? 'Recorded as ' + d.years + ' years without a date. Enter the date of birth to replace it.'
          : d.kind === 'raw' ? 'Current value “' + esc(state.data.profile.age) + '” is not a date.' : '';
        return '<input type="date" id="' + id + '" data-k="' + key + '" value="' + esc(v || '') + '" max="' + todayISO() + '"' + dis + '>'
          + (hint ? '<span class="hint">' + hint + '</span>' : '');
      case 'insurance':
        var groups = {}, order = [];
        (o.insurances || []).forEach(function (i) { var g = i.name || 'Other'; if (!groups[g]) { groups[g] = []; order.push(g); } groups[g].push(i); });
        var opts = '<option value="">Choose…</option>' + order.map(function (g) {
          return '<optgroup label="' + esc(g) + '">' + groups[g].map(function (i) {
            return '<option value="' + i.id + '"' + (+v === +i.id ? ' selected' : '') + '>' + esc(insLabel(i)) + '</option>';
          }).join('') + '</optgroup>';
        }).join('');
        return '<select id="' + id + '" data-k="' + key + '"' + dis + '>' + opts + '</select>';
      case 'zone':
        var zs = (o.zones || []).slice();
        if (v && !zs.some(function (z) { return z[0] === v; })) zs.push([v, v + ' (current)']);
        return '<select id="' + id + '" data-k="' + key + '"' + dis + '><option value="">—</option>'
          + zs.map(function (z) { return '<option value="' + esc(z[0]) + '"' + (z[0] === v ? ' selected' : '') + '>' + esc(z[1]) + '</option>'; }).join('') + '</select>';
      case 'geo':
        var list = state.geo[GEO_LIST[key]] || [];
        var has = list.some(function (g) { return +g.id === +v; });
        var ph = x.level > 0 && !state.values[GEO[x.level - 1]] ? 'Choose the ' + GEO[x.level - 1] + ' first' : 'Choose…';
        return '<select id="' + id + '" data-k="' + key + '"' + (list.length ? '' : ' disabled') + dis + '><option value="">' + ph + '</option>'
          + (!has && v ? '<option value="' + esc(v) + '" selected>' + esc(state.data.profile[key + '_name'] || 'Unknown #' + v) + '</option>' : '')
          + list.map(function (g) { return '<option value="' + g.id + '"' + (+g.id === +v ? ' selected' : '') + '>' + esc(g.name) + '</option>'; }).join('') + '</select>';
      case 'tel':
        return '<input type="tel" id="' + id + '" data-k="' + key + '" value="' + esc(v || '') + '" inputmode="tel" autocomplete="off"' + dis + '>';
      default:
        return '<input type="text" id="' + id + '" data-k="' + key + '" value="' + esc(v || '') + '" autocomplete="off"' + (x && x.mono ? ' class="mono"' : '') + dis + '>';
    }
  }

  /* ----------------------------------------------------------- render -- */
  function renderHead() {
    var p = state.data.profile, sub = ['#' + p.patient_id];
    if (p.ins_name) sub.push(insLabel({ name: p.ins_name, cat: p.ins_cat, pct: p.ins_pct }));
    if (p.sex) sub.push(p.sex === 2 ? 'Female' : 'Male');
    if (p.dob.kind === 'date') sub.push(ageFrom(p.dob.date)); else if (p.dob.kind === 'years') sub.push(p.dob.years + ' years');
    el.ava.textContent = initials(nameOf(p));
    el.name.textContent = nameOf(p);
    el.sub.textContent = sub.join(' · ');
    el.edit.classList.toggle('hidden', state.editing);
  }

  function render() {
    renderHead();
    var p = state.data.profile;
    var html = '<div class="pf-grid">' + SECTIONS.map(function (s) {
      return '<section class="pf-sec" aria-labelledby="pfs_' + s.id + '"><h3 id="pfs_' + s.id + '"><span class="h-icon" data-icon="' + s.icon + '"></span>' + s.title + '</h3>'
        + '<div class="' + (state.editing ? 'form-grid pf-form' : 'pf-dl') + '">' + s.fields.map(function (f) {
          var key = f[0], label = f[1], type = f[2], x = f[3] || {};
          if (!state.editing) {
            return '<div class="pf-row' + (x.span ? ' span-2' : '') + '"><div class="lbl">' + esc(label) + '</div><div class="val' + (x.mono ? ' mono' : '') + '">' + show(key, type) + '</div></div>';
          }
          return '<div class="field' + (x.span ? ' span-2' : '') + '" data-field="' + key + '">'
            + '<label for="pf_' + key + '">' + esc(label) + (x.req ? ' <span class="req">*</span>' : '') + '</label>'
            + input(key, type, label, x) + '<span class="error" data-err="' + key + '"></span></div>';
        }).join('') + '</div></section>';
    }).join('') + '</div>';
    html += '<div class="pf-meta muted small">'
      + (p.upid ? 'UPID <span class="mono">' + esc(p.upid) + '</span> · ' : '')
      + (p.created_at && p.created_at > '1970' ? 'Registered ' + esc(fmtDate(p.created_at)) : '')
      + (state.data.version && state.data.version > '1970' ? ' · Last updated ' + esc(fmtDate(state.data.version)) + ' ' + esc(String(state.data.version).slice(11, 16)) : '')
      + '</div>';
    el.body.innerHTML = html;
    el.foot.classList.toggle('hidden', !state.editing);
    icon();
    if (state.editing) { markDirty(); }
  }

  /* ------------------------------------------------------------ dirty -- */
  function norm(key, v) {
    if (v === null || v === undefined) return '';
    return String(v).trim();
  }
  function changes() {
    var c = {};
    Object.keys(state.values).forEach(function (k) {
      if (!editable(k)) return;
      if (norm(k, state.values[k]) !== norm(k, state.original[k])) c[k] = state.values[k];
    });
    /* Address goes as one unit. */
    if (GEO.some(function (g) { return g in c; })) GEO.forEach(function (g) { c[g] = state.values[g]; });
    return c;
  }
  function markDirty() {
    var c = changes(), n = Object.keys(c).filter(function (k) { return GEO.indexOf(k) === -1 || norm(k, state.values[k]) !== norm(k, state.original[k]); }).length;
    el.body.querySelectorAll('.field[data-field]').forEach(function (f) {
      var k = f.dataset.field;
      f.classList.toggle('is-changed', norm(k, state.values[k]) !== norm(k, state.original[k]));
    });
    el.count.textContent = n ? n + (n === 1 ? ' change' : ' changes') : 'No changes yet';
    el.save.disabled = !n || state.busy;
    el.save.querySelector('span:last-child').textContent = n ? 'Save ' + n + (n === 1 ? ' change' : ' changes') : 'Save changes';
    return n;
  }
  function dirty() { return state && state.editing && Object.keys(changes()).length > 0; }

  function clearErrors() {
    el.body.querySelectorAll('.field.is-invalid').forEach(function (f) { f.classList.remove('is-invalid'); });
  }
  function showErrors(errs) {
    clearErrors();
    var first = null;
    Object.keys(errs || {}).forEach(function (k) {
      var f = el.body.querySelector('.field[data-field="' + k + '"]');
      if (!f) return;
      f.classList.add('is-invalid');
      f.querySelector('[data-err]').textContent = errs[k];
      if (!first) first = f;
    });
    if (first) { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); var i = first.querySelector('input, select'); if (i) i.focus({ preventScroll: true }); }
  }

  /* ------------------------------------------------------------- data -- */
  function load(id) {
    state = { id: id, data: null, editing: false, busy: false };
    el.body.innerHTML = '<div class="pf-grid">' + [1, 2, 3, 4].map(function () {
      return '<section class="pf-sec"><div class="skel line" style="width:40%"></div><div class="skel line"></div><div class="skel line" style="width:70%"></div><div class="skel line" style="width:55%"></div></section>';
    }).join('') + '</div>';
    el.foot.classList.add('hidden'); el.edit.classList.add('hidden');
    el.name.textContent = 'Patient profile'; el.sub.textContent = '#' + id; el.ava.textContent = '';
    return fetch(API + '?id=' + encodeURIComponent(id), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Unexpected answer from the server (HTTP ' + r.status + ').' }; }); })
      .then(function (j) {
        if (!state || state.id !== id) return;
        if (j.code === 'auth') { location.href = 'login.php'; return; }
        if (!j.ok) throw new Error(j.error || 'Could not load the profile.');
        setData(j.data);
        render();
      })
      .catch(function (e) {
        el.body.innerHTML = '<div class="alert-box danger"><span class="h-icon" data-icon="alert"></span><div><b>Could not load this profile</b>' + esc(e.message)
          + ' <button type="button" class="btn small" data-pf-retry>Retry</button></div></div>';
        icon();
      });
  }

  function setData(d) {
    var keep = state.data ? state.data.options : null;
    if (!d.options && keep) d.options = keep;
    if (!d.editable && state.data) d.editable = state.data.editable;
    state.data = d;
    var p = d.profile;
    state.original = {};
    SECTIONS.forEach(function (s) { s.fields.forEach(function (f) {
      var k = f[0];
      state.original[k] = k === 'age' ? (p.dob.kind === 'date' ? p.dob.date : '') : (p[k] === undefined ? null : p[k]);
    }); });
    state.values = Object.assign({}, state.original);
    state.geo = { districts: d.options.districts || [], sectors: d.options.sectors || [], cells: d.options.cells || [], villages: d.options.villages || [] };
  }

  function loadChildren(key) {
    var list = GEO_CHILD[key];
    if (!list) return Promise.resolve();
    var parent = state.values[key];
    if (!parent) { state.geo[list] = []; return Promise.resolve(); }
    return fetch(API + '?geo=' + list + '&parent=' + encodeURIComponent(parent), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { state.geo[list] = j.ok ? j.data : []; });
  }

  function save() {
    var c = changes();
    if (!Object.keys(c).length || state.busy) return;
    state.busy = true; el.save.classList.add('loading'); el.save.disabled = true; clearErrors();
    fetch(API + '?id=' + encodeURIComponent(state.id), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf() },
      body: JSON.stringify({ version: state.data.version, changes: c })
    })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Unexpected answer from the server (HTTP ' + r.status + ').' }; }); })
      .then(function (j) {
        state.busy = false; el.save.classList.remove('loading');
        if (j.code === 'auth') { location.href = 'login.php'; return; }
        if (j.ok) {
          var n = j.data.saved.filter(function (k) { return GEO.indexOf(k) === -1; }).length + (j.data.saved.some(function (k) { return GEO.indexOf(k) > -1; }) ? 1 : 0);
          setData(j.data); state.editing = false; render();
          UI.toast('Profile saved', n + (n === 1 ? ' change' : ' changes') + ' to ' + nameOf(j.data.profile) + '.', { type: 'success', ms: 4000 });
          document.dispatchEvent(new CustomEvent('profile:saved', { detail: { id: state.id, profile: j.data.profile } }));
          return;
        }
        markDirty();
        if (j.code === 'invalid') { showErrors(j.errors); UI.toast('Not saved', j.error, { type: 'warning' }); return; }
        if (j.code === 'conflict') {
          UI.confirm({ title: 'Changed by someone else', text: j.error, ok: 'Reload profile', cancel: 'Keep editing' })
            .then(function (yes) { if (yes) load(state.id).then(function () { if (state.data) { state.editing = true; render(); } }); });
          return;
        }
        UI.toast('Not saved', j.error || 'Unknown error.', { type: 'danger' });
      })
      .catch(function () {
        state.busy = false; el.save.classList.remove('loading'); markDirty();
        UI.toast('Not saved', 'The server did not answer. Your changes are still in the form.', { type: 'danger' });
      });
  }

  /* ------------------------------------------------------ open / close -- */
  /* 17 Dec 2026: edit=true opens the profile straight in edit mode ("Update profile" button) */
  function open(id, edit) {
    lastFocus = document.activeElement;
    UI.openModal(modal, { noFocus: true });
    var p = load(String(id));
    if (edit && p && p.then) p.then(function () {
      if (!state || state.id !== String(id) || !state.data || !(state.data.editable || []).length) return;
      state.editing = true; render();
      var f = el.body.querySelector('input:not([disabled]), select:not([disabled])'); if (f) f.focus();
    });
  }
  var lastFocus = null;

  function tryClose() {
    if (!dirty()) { UI.closeModal(modal); return; }
    UI.confirm({ title: 'Discard your changes?', text: 'The changes you made to this profile have not been saved.', ok: 'Discard', cancel: 'Keep editing', danger: true })
      .then(function (yes) { if (yes) { state.editing = false; UI.closeModal(modal); } });
  }
  function cancelEdit() {
    if (!dirty()) { state.editing = false; render(); return; }
    UI.confirm({ title: 'Discard your changes?', text: 'The profile will go back to how it was.', ok: 'Discard', cancel: 'Keep editing', danger: true })
      .then(function (yes) { if (yes) { state.values = Object.assign({}, state.original); state.editing = false; render(); } });
  }

  /* ------------------------------------------------------------ setup -- */
  document.addEventListener('DOMContentLoaded', function () {
    modal = document.getElementById('profileModal');
    if (!modal || !window.UI) return;
    if (modal.parentNode !== document.body) document.body.appendChild(modal);
    el = {
      body: modal.querySelector('[data-pf-body]'), foot: modal.querySelector('[data-pf-foot]'),
      name: modal.querySelector('[data-pf-name]'), sub: modal.querySelector('[data-pf-sub]'), ava: modal.querySelector('[data-pf-ava]'),
      edit: modal.querySelector('[data-pf-edit]'), save: modal.querySelector('[data-pf-save]'), count: modal.querySelector('[data-pf-count]')
    };

    /* Any "Patient profile" link opens the modal; its href stays as the no-JS fallback. */
    document.addEventListener('click', function (e) {
      var a = e.target.closest('[data-profile], [data-profile-edit]');
      if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;
      e.preventDefault();
      if (a.dataset.profileEdit) open(a.dataset.profileEdit, true); else open(a.dataset.profile);
    });

    modal.addEventListener('click', function (e) {
      if (e.target.closest('[data-pf-edit]')) { state.editing = true; render(); var f = el.body.querySelector('input:not([disabled]), select:not([disabled])'); if (f) f.focus(); return; }
      if (e.target.closest('[data-pf-cancel]')) { cancelEdit(); return; }
      if (e.target.closest('[data-pf-save]')) { save(); return; }
      if (e.target.closest('[data-pf-retry]')) { load(state.id); return; }
      if (e.target.closest('[data-pf-close]')) { tryClose(); }
    });

    modal.addEventListener('input', onInput);
    modal.addEventListener('change', onInput);
    function onInput(e) {
      var t = e.target, k = t.dataset && t.dataset.k;
      if (!k || !state || !state.editing) return;
      if (GEO.indexOf(k) > -1 && e.type !== 'change') return;   /* address cascades on change only */
      var v = t.value;
      if (t.type === 'radio') { if (!t.checked) return; v = +v; }
      else if (['insurance_id', 'district', 'sector', 'cell', 'village'].indexOf(k) > -1) v = v === '' ? null : +v;
      if (state.values[k] === v) return;
      state.values[k] = v;
      var f = t.closest('.field'); if (f) f.classList.remove('is-invalid');
      var lvl = GEO.indexOf(k);
      if (lvl > -1) {
        /* Changing a level clears everything below it, then loads the next list. */
        for (var i = lvl + 1; i < GEO.length; i++) { state.values[GEO[i]] = null; if (i > lvl + 1) state.geo[GEO_LIST[GEO[i]]] = []; }
        var scroll = el.body.scrollTop;
        loadChildren(k).then(function () {
          render(); el.body.scrollTop = scroll;
          var next = el.body.querySelector('#pf_' + (GEO[lvl + 1] || k)); if (next) next.focus();
        });
        return;
      }
      markDirty();
    }

    /* Esc and the × ask before throwing away edits. */
    window.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape' || !modal.classList.contains('open')) return;
      if (document.querySelector('.modal-overlay.open .modal.confirm')) return;
      e.stopPropagation(); e.preventDefault();
      tryClose();
    }, true);
    window.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 's' && modal.classList.contains('open') && state && state.editing) { e.preventDefault(); save(); }
    });
    modal.addEventListener('modal:close', function () { if (lastFocus && lastFocus.focus) lastFocus.focus(); });
    window.addEventListener('beforeunload', function (e) { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });
  });

  window.PatientProfile = { open: open };
})();
