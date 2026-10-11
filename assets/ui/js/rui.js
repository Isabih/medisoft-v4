/* =============================================================================
   ui.js — interactive behaviours (window.UI)
   -----------------------------------------------------------------------------
   Everything is wired by data-attributes + event delegation, so JS-rendered
   markup works without re-binding:

     Tabs         .care-tab / .modal-tab / .seg-tab / .status-tab  [data-pane] [data-tabs="group"]
     Dropdowns    .filter-chip[data-dropdown="#id"]  → toggles .dropdown.open; item click → CustomEvent 'dropdown:select'
     Modals       [data-open="#overlayId"] / [data-close]   UI.openModal(id) / UI.closeModal(id)   Esc closes top-most
     Confirm      UI.confirm({title, text, ok, danger}) → Promise<boolean>
     Toast        UI.toast(title, text, {type:'success'|'warning'|'danger', ms})
     Validate     UI.validate(formEl) → boolean  (uses [required], [min], [max], [pattern], data-match)
     Vitals       .vital-field input[data-warn="130"][data-high="140"] → auto flag classes
     Table        UI.table(tableEl, {rows, columns, pageSize, empty})  sort / paginate / search
     Typeahead    UI.typeahead(inputEl, {source(q) → Promise<[{code,label}]>, onPick})
     Sidebar      [data-action="toggle-sidebar"]
   ============================================================================= */
(function (global) {
  'use strict';
  var UI = {};
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  /* ------------------------------------------------------------ tabs ---- */
  function activateTab(tab) {
    if (tab.classList.contains('is-locked')) { UI.toast(global.I18n ? I18n.t('care.locked') : 'Locked', '', { type: 'warning', ms: 2500 }); return; }
    var group = tab.closest('[data-tabs]') || tab.parentElement;
    group.querySelectorAll('.care-tab, .modal-tab, .seg-tab, .status-tab, .disease-tab').forEach(function (t) { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); });
    tab.classList.add('active'); tab.setAttribute('aria-selected', 'true');
    var pane = tab.getAttribute('data-pane');
    if (pane) {
      var scope = tab.closest('.modal, .panel, .page, body');
      scope.querySelectorAll('.tab-pane').forEach(function (p) { if (p.closest('.modal, .panel, .page, body') === scope) p.classList.remove('active'); });
      var target = document.getElementById('pane-' + pane) || document.getElementById(pane);
      if (target) target.classList.add('active');
    }
    tab.dispatchEvent(new CustomEvent('tab:change', { bubbles: true, detail: { tab: tab, pane: pane, value: tab.dataset.value || tab.dataset.cohort || tab.dataset.dx || pane } }));
  }
  UI.activateTab = activateTab;

  /* -------------------------------------------------------- dropdowns --- */
  function closeDropdowns(except) { document.querySelectorAll('.dropdown.open').forEach(function (d) { if (d !== except) { d.classList.remove('open'); var b = document.querySelector('[data-dropdown="#' + d.id + '"]'); if (b) b.setAttribute('aria-expanded', 'false'); } }); }

  /* ----------------------------------------------------------- modals --- */
  var modalStack = [];
  UI.openModal = function (id, opts) {
    var ov = typeof id === 'string' ? document.querySelector(id.charAt(0) === '#' ? id : '#' + id) : id;
    if (!ov) return;
    ov.classList.add('open'); ov.setAttribute('aria-hidden', 'false');
    if (modalStack.length) ov.classList.add('stack');
    modalStack.push(ov); document.body.classList.add('modal-open');
    var first = ov.querySelector('[autofocus], input:not([type=hidden]), select, textarea, button.btn-primary');
    if (first && !(opts && opts.noFocus)) setTimeout(function () { first.focus(); }, 30);
    if (global.Icons) Icons.hydrate(ov);
    ov.dispatchEvent(new CustomEvent('modal:open'));
  };
  UI.closeModal = function (id) {
    var ov = id ? (typeof id === 'string' ? document.querySelector(id.charAt(0) === '#' ? id : '#' + id) : id) : modalStack[modalStack.length - 1];
    if (!ov) return;
    ov.classList.remove('open', 'stack'); ov.setAttribute('aria-hidden', 'true');
    modalStack = modalStack.filter(function (m) { return m !== ov; });
    if (!modalStack.length) document.body.classList.remove('modal-open');
    ov.dispatchEvent(new CustomEvent('modal:close'));
  };

  /* ---------------------------------------------------------- confirm --- */
  UI.confirm = function (o) {
    o = o || {};
    return new Promise(function (resolve) {
      var ov = document.createElement('div');
      ov.className = 'modal-overlay' + (modalStack.length ? ' stack' : '');
      ov.innerHTML = '<div class="modal confirm ' + (o.danger ? 'danger' : o.info ? 'info' : '') + '" role="alertdialog" aria-modal="true">' +
        '<div class="modal-content"><div class="c-ico">' + (global.Icons ? Icons.svg(o.danger ? 'trash' : o.info ? 'info' : 'alert') : '!') + '</div>' +
        '<div><h3>' + esc(o.title || 'Are you sure?') + '</h3><p>' + esc(o.text || '') + '</p></div></div>' +
        '<div class="modal-footer"><button class="btn" data-x="0">' + esc(o.cancel || 'Cancel') + '</button>' +
        '<button class="btn ' + (o.danger ? 'btn-danger' : 'btn-primary') + '" data-x="1">' + esc(o.ok || 'Confirm') + '</button></div></div>';
      document.body.appendChild(ov);
      ov.addEventListener('click', function (e) { var b = e.target.closest('[data-x]'); if (b) done(b.dataset.x === '1'); else if (e.target === ov) done(false); });
      function done(v) { UI.closeModal(ov); ov.remove(); resolve(v); }
      UI.openModal(ov);
      ov.querySelector('[data-x="1"]').focus();
    });
  };

  /* ------------------------------------------------------------ toast --- */
  var stack;
  UI.toast = function (title, text, opts) {
    opts = opts || {};
    if (!stack) { stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack); }
    var ms = opts.ms || 6000;
    var t = document.createElement('div');
    t.className = 'toast ' + (opts.type || ''); t.style.setProperty('--toast-ms', ms + 'ms'); t.setAttribute('role', 'status');
    t.innerHTML = '<span class="toast-dot"></span><div class="toast-body"><b>' + esc(title) + '</b>' + (text ? '<span>' + esc(text) + '</span>' : '') + '</div><button class="toast-close" aria-label="Close">×</button><span class="toast-bar"></span>';
    t.querySelector('.toast-close').onclick = function () { t.remove(); };
    stack.appendChild(t);
    setTimeout(function () { if (t.parentNode) t.remove(); }, ms);
    return t;
  };

  /* --------------------------------------------------------- validate --- */
  UI.validate = function (form) {
    var ok = true, firstBad = null;
    form.querySelectorAll('input, select, textarea').forEach(function (inp) {
      var field = inp.closest('.field'); if (!field) return;
      var v = inp.value.trim(), bad = null;
      if (inp.required && !v) bad = 'Required';
      else if (v && inp.type === 'number') { var n = +v; if (inp.min !== '' && n < +inp.min) bad = 'Min ' + inp.min; if (inp.max !== '' && n > +inp.max) bad = 'Max ' + inp.max; }
      else if (v && inp.pattern && !(new RegExp('^' + inp.pattern + '$')).test(v)) bad = inp.title || 'Invalid format';
      if (v && inp.dataset.match) { var other = form.querySelector(inp.dataset.match); if (other && other.value !== inp.value) bad = 'Does not match'; }
      field.classList.toggle('is-invalid', !!bad);
      var err = field.querySelector('.error'); if (bad && err) err.textContent = err.dataset.msg || bad;
      if (bad) { ok = false; if (!firstBad) firstBad = inp; }
    });
    if (firstBad) firstBad.focus();
    return ok;
  };
  UI.serialize = function (form) { var o = {}; new FormData(form).forEach(function (v, k) { o[k] = v; }); return o; };

  /* ----------------------------------------------------------- vitals --- */
  function flagVital(inp) {
    var wrap = inp.closest('.vital-field'); if (!wrap) return;
    var v = parseFloat(inp.value), warn = parseFloat(inp.dataset.warn), high = parseFloat(inp.dataset.high), low = parseFloat(inp.dataset.low), lowWarn = parseFloat(inp.dataset.lowWarn);
    wrap.classList.remove('flag-warn', 'flag-high');
    var flag = wrap.querySelector('.flag');
    if (isNaN(v)) return;
    if ((!isNaN(high) && v >= high) || (!isNaN(low) && v <= low)) { wrap.classList.add('flag-high'); if (flag) flag.textContent = inp.dataset.highLabel || 'HIGH'; }
    else if ((!isNaN(warn) && v >= warn) || (!isNaN(lowWarn) && v <= lowWarn)) { wrap.classList.add('flag-warn'); if (flag) flag.textContent = inp.dataset.warnLabel || 'WATCH'; }
    wrap.dispatchEvent(new CustomEvent('vital:change', { bubbles: true, detail: { value: v, level: wrap.classList.contains('flag-high') ? 'high' : wrap.classList.contains('flag-warn') ? 'warn' : 'ok' } }));
  }
  UI.flagVital = flagVital;
  UI.requiredProgress = function (scope, el) {
    var req = scope.querySelectorAll('[required]'), done = 0;
    req.forEach(function (i) { if (i.value && i.value.trim()) done++; });
    if (el) { el.classList.toggle('done', done === req.length && req.length > 0); var b = el.querySelector('.bar i'); if (b) b.style.width = (req.length ? 100 * done / req.length : 0) + '%'; var t = el.querySelector('.txt'); if (t) t.textContent = done + ' of ' + req.length + ' required completed'; }
    return { done: done, total: req.length };
  };

  /* ------------------------------------------------------------ table --- */
  UI.table = function (table, cfg) {
    var state = { rows: cfg.rows || [], sort: cfg.sort || null, dir: cfg.dir || 'asc', page: 1, size: cfg.pageSize || 10, q: '' };
    var cols = cfg.columns, tbody = table.tBodies[0] || table.appendChild(document.createElement('tbody'));
    var pager = cfg.pager ? (typeof cfg.pager === 'string' ? document.querySelector(cfg.pager) : cfg.pager) : null;
    function view() {
      var rows = state.rows;
      if (state.q) { var q = state.q.toLowerCase(); rows = rows.filter(function (r) { return cols.some(function (c) { var v = c.search ? c.search(r) : r[c.key]; return v != null && String(v).toLowerCase().indexOf(q) > -1; }); }); }
      if (state.sort) rows = global.H ? H.sortBy(rows, state.sort, state.dir) : rows;
      return rows;
    }
    function render() {
      var rows = view(), total = rows.length, pages = Math.max(1, Math.ceil(total / state.size));
      state.page = Math.min(state.page, pages);
      var slice = rows.slice((state.page - 1) * state.size, state.page * state.size);
      if (!slice.length) tbody.innerHTML = '<tr><td colspan="' + cols.length + '"><div class="table-empty">' + (global.Icons ? Icons.svg('inbox') : '') + '<span>' + esc(cfg.empty || 'Nothing to show') + '</span></div></td></tr>';
      else tbody.innerHTML = slice.map(function (r, i) { return '<tr' + (cfg.rowAttrs ? ' ' + cfg.rowAttrs(r) : '') + '>' + cols.map(function (c) { return '<td class="' + (c.cls || '') + '">' + (c.render ? c.render(r, i) : esc(r[c.key])) + '</td>'; }).join('') + '</tr>'; }).join('');
      table.querySelectorAll('th[data-sort]').forEach(function (th) { th.classList.toggle('sorted', th.dataset.sort === state.sort); var ic = th.querySelector('.h-icon'); if (ic && th.dataset.sort === state.sort) ic.style.transform = state.dir === 'desc' ? 'rotate(180deg)' : ''; });
      if (pager) {
        var from = total ? (state.page - 1) * state.size + 1 : 0, to = Math.min(total, state.page * state.size), btns = '';
        for (var p = 1; p <= pages; p++) { if (pages > 7 && Math.abs(p - state.page) > 2 && p !== 1 && p !== pages) { if (btns.slice(-3) !== '…</') btns += '<span>…</span>'; continue; } btns += '<button class="' + (p === state.page ? 'active' : '') + '" data-page="' + p + '">' + p + '</button>'; }
        btns = btns.replace(/(<span>…<\/span>)+/g, '<span style="padding:0 4px">…</span>');
        pager.innerHTML = '<span>Showing <b>' + from + '–' + to + '</b> of <b>' + total + '</b></span><div class="pager"><button data-page="prev" ' + (state.page === 1 ? 'disabled' : '') + '>‹</button>' + btns + '<button data-page="next" ' + (state.page === pages ? 'disabled' : '') + '>›</button></div>';
      }
      if (global.Icons) Icons.hydrate(table);
      table.dispatchEvent(new CustomEvent('table:render', { detail: { total: total, page: state.page } }));
    }
    table.addEventListener('click', function (e) { var th = e.target.closest('th[data-sort]'); if (!th) return; if (state.sort === th.dataset.sort) state.dir = state.dir === 'asc' ? 'desc' : 'asc'; else { state.sort = th.dataset.sort; state.dir = 'asc'; } render(); });
    if (pager) pager.addEventListener('click', function (e) { var b = e.target.closest('[data-page]'); if (!b || b.disabled) return; var p = b.dataset.page; state.page = p === 'prev' ? state.page - 1 : p === 'next' ? state.page + 1 : +p; render(); });
    render();
    return { render: render, setRows: function (r) { state.rows = r; state.page = 1; render(); }, search: function (q) { state.q = q || ''; state.page = 1; render(); }, setPageSize: function (n) { state.size = n; state.page = 1; render(); }, state: state, view: view };
  };

  /* -------------------------------------------------------- typeahead --- */
  UI.typeahead = function (input, cfg) {
    var wrap = input.closest('.typeahead') || input.parentElement, box = wrap.querySelector('.ta-results') || wrap.appendChild(document.createElement('div'));
    box.className = 'ta-results'; var items = [], idx = -1;
    var run = (global.H ? H.debounce : function (f) { return f; })(function () {
      var q = input.value.trim(); if (q.length < (cfg.min || 2)) { wrap.classList.remove('open'); return; }
      box.innerHTML = '<div class="ta-status">Searching…</div>'; wrap.classList.add('open');
      Promise.resolve(cfg.source(q)).then(function (res) {
        items = res || []; idx = -1;
        box.innerHTML = items.length ? items.map(function (it, i) { return '<div class="ta-item" data-i="' + i + '">' + (it.code ? '<span class="code">' + esc(it.code) + '</span>' : '') + '<span>' + esc(it.label) + '</span></div>'; }).join('') : '<div class="ta-status">No match</div>';
      });
    }, 220);
    function pick(i) { if (!items[i]) return; input.value = cfg.fill ? cfg.fill(items[i]) : items[i].label; wrap.classList.remove('open'); if (cfg.onPick) cfg.onPick(items[i]); }
    input.addEventListener('input', run);
    input.addEventListener('keydown', function (e) { if (!wrap.classList.contains('open')) return; if (e.key === 'ArrowDown') { idx = Math.min(items.length - 1, idx + 1); } else if (e.key === 'ArrowUp') { idx = Math.max(0, idx - 1); } else if (e.key === 'Enter') { e.preventDefault(); pick(idx); return; } else if (e.key === 'Escape') { wrap.classList.remove('open'); return; } else return; box.querySelectorAll('.ta-item').forEach(function (el, i) { el.classList.toggle('active', i === idx); }); });
    box.addEventListener('mousedown', function (e) { var it = e.target.closest('.ta-item'); if (it) { e.preventDefault(); pick(+it.dataset.i); } });
    input.addEventListener('blur', function () { setTimeout(function () { wrap.classList.remove('open'); }, 150); });
  };

  /* -------------------------------------------------- global delegation - */
  document.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('.care-tab, .modal-tab, .seg-tab, .status-tab, .disease-tab'))) { activateTab(t); return; }
    if ((t = e.target.closest('[data-dropdown]'))) { e.stopPropagation(); var d = document.querySelector(t.dataset.dropdown); if (d) { var willOpen = !d.classList.contains('open'); closeDropdowns(d); d.classList.toggle('open', willOpen); t.setAttribute('aria-expanded', String(willOpen)); } return; }
    if ((t = e.target.closest('.dropdown-item'))) {
      var dd = t.closest('.dropdown'); dd.querySelectorAll('.dropdown-item').forEach(function (i) { i.classList.remove('selected'); }); t.classList.add('selected');
      var chip = document.querySelector('[data-dropdown="#' + dd.id + '"]'); if (chip) { var val = chip.querySelector('.chip-value'); if (val) val.textContent = t.dataset.chip || t.textContent.trim(); chip.classList.toggle('is-set', t.dataset.val !== 'All' && t.dataset.val !== ''); }
      dd.classList.remove('open'); dd.dispatchEvent(new CustomEvent('dropdown:select', { bubbles: true, detail: { value: t.dataset.val, item: t } })); return;
    }
    if (e.target.closest('.dropdown')) return;
    closeDropdowns();
    if ((t = e.target.closest('[data-open]'))) { e.preventDefault(); UI.openModal(t.dataset.open); return; }
    if ((t = e.target.closest('[data-close]'))) { e.preventDefault(); UI.closeModal(t.closest('.modal-overlay, .drawer-overlay') || t.dataset.close); return; }
    if ((t = e.target.closest('.modal-overlay, .drawer-overlay')) && e.target === t && t.dataset.static === undefined) { UI.closeModal(t); return; }
    if ((t = e.target.closest('[data-action="toggle-sidebar"]'))) { document.body.classList.toggle(window.innerWidth <= 900 ? 'sidebar-open' : 'sidebar-collapsed'); return; }
    if ((t = e.target.closest('.check-item'))) { var cb = t.querySelector('input[type=checkbox], input[type=radio]'); if (cb) setTimeout(function () { t.classList.toggle('checked', cb.checked); }, 0); }
    if ((t = e.target.closest('.pill-toggle button'))) { t.parentElement.querySelectorAll('button').forEach(function (b) { b.classList.remove('active'); }); t.classList.add('active'); t.dispatchEvent(new CustomEvent('toggle:change', { bubbles: true, detail: { value: t.dataset.value || t.textContent.trim() } })); }
    if ((t = e.target.closest('.slot:not(.taken)'))) { t.parentElement.querySelectorAll('.slot').forEach(function (s) { s.classList.remove('selected'); }); t.classList.add('selected'); }
    if ((t = e.target.closest('.s-chip'))) { t.parentElement.querySelectorAll('.s-chip').forEach(function (s) { s.classList.remove('active'); }); t.classList.add('active'); var target = t.closest('.field') && t.closest('.field').querySelector('input, textarea'); if (target && t.dataset.value !== undefined) target.value = t.dataset.value; }
    if ((t = e.target.closest('.alert-box .close'))) { t.closest('.alert-box').remove(); }
    if ((t = e.target.closest('.search .clear'))) { var inp = t.parentElement.querySelector('input'); inp.value = ''; inp.dispatchEvent(new Event('input', { bubbles: true })); inp.focus(); }
  });
  document.addEventListener('input', function (e) {
    if (e.target.matches('.vital-field input')) flagVital(e.target);
    if (e.target.matches('.search input')) e.target.closest('.search').classList.toggle('has-value', !!e.target.value);
    var f = e.target.closest('.field.is-invalid'); if (f) f.classList.remove('is-invalid');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (document.querySelector('.dropdown.open')) closeDropdowns(); else if (modalStack.length) UI.closeModal(); }
  });
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.vital-field input').forEach(flagVital);
    document.querySelectorAll('.check-item input:checked').forEach(function (i) { i.closest('.check-item').classList.add('checked'); });
  });
  global.UI = UI;
})(window);

/* =============================================================================
   rui.js — Pricing page build of the Medisoft UI kit (2026-10-11)
   -----------------------------------------------------------------------------
   Everything above is the shared kit script (window.UI), unchanged.
   Below: the small `window.RUI` facade that pricingx.php calls:
       RUI.toast(title, text, {type, ms})
       RUI.modal.open('#id', {focus: 'selector'}) / .close('#id') / .top() / .isOpen(el)
   ============================================================================= */
(function (global) {
  'use strict';
  var UI = global.UI; if (!UI) return;
  function el(x) { return typeof x === 'string' ? document.querySelector(x.charAt(0) === '#' || x.charAt(0) === '.' || x.charAt(0) === '[' ? x : '#' + x) : x; }
  function openOnes() { return Array.prototype.slice.call(document.querySelectorAll('.modal-overlay.open, .drawer-overlay.open')); }
  var modal = {
    open: function (id, opts) {
      var ov = el(id); if (!ov) return;
      UI.openModal(ov, { noFocus: !!(opts && opts.focus) });
      if (opts && opts.focus) { setTimeout(function () { var f = ov.querySelector(opts.focus); if (f) f.focus(); }, 30); }
    },
    close: function (id) { UI.closeModal(id ? el(id) : undefined); },
    top: function () { var o = openOnes(); return o.length ? o[o.length - 1] : null; },
    isOpen: function (node) { var ov = node && node.nodeType ? node : el(node); return !!(ov && ov.classList.contains('open')); }
  };
  global.RUI = { toast: UI.toast, modal: modal, confirm: UI.confirm, UI: UI };
})(window);
