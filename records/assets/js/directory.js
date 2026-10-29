/* =============================================================================
   directory.js - Client directory on clientsx.php
   Search-as-you-type over records/api/directory.php, insurance facets,
   pagination, URL state (?q=&ins=&page=&size=) so Back returns to the same
   view. Opening a card posts client_id to clientsx.php, as the old ID box did.
   ============================================================================= */
(function () {
  'use strict';

  var root = document.getElementById('dir');
  if (!root) return;

  var api = root.dataset.api;
  var el = {
    q: document.getElementById('dirQ'),
    count: document.getElementById('dirCount'),
    facets: document.getElementById('dirFacets'),
    grid: document.getElementById('dirGrid'),
    pager: document.getElementById('dirPager'),
    size: document.getElementById('dirSize'),
    foot: document.getElementById('dirFoot'),
    open: document.getElementById('dirOpen'),
    lead: document.getElementById('dirLead')
  };

  var params = new URLSearchParams(location.search);
  var state = {
    q: params.get('q') || '',
    ins: params.has('ins') ? params.get('ins') : '',
    page: Math.max(1, parseInt(params.get('page'), 10) || 1),
    size: parseInt(params.get('size'), 10) || 24
  };
  el.q.value = state.q;
  if ([12, 24, 48, 96].indexOf(state.size) === -1) state.size = 24;
  el.size.value = String(state.size);

  var seq = 0, timer = null, grandTotal = null, lastCache = {};

  /* ---------------------------------------------------------- helpers -- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function num(n) { return Number(n || 0).toLocaleString('en-US'); }
  function initials(name) {
    var p = String(name || '').trim().split(/\s+/).filter(Boolean);
    return ((p[0] || '?').charAt(0) + (p[1] ? p[1].charAt(0) : '')).toUpperCase();
  }
  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function localISO(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  function fmtDate(iso) {
    if (!iso) return '';
    var p = iso.split('-');
    return p.length === 3 ? (+p[2]) + ' ' + MONTHS[+p[1] - 1] + ' ' + p[0] : iso;
  }
  function ago(iso) {
    if (!iso) return null;
    var today = localISO(new Date());
    if (iso === today) return 'today';
    var d = Math.round((new Date(today) - new Date(iso)) / 864e5);
    if (d === 1) return 'yesterday';
    if (d > 1 && d < 31) return d + ' days ago';
    return fmtDate(iso);
  }
  /* Highlight the searched words inside already-escaped text. */
  function mark(text) {
    var out = esc(text);
    if (!state.q) return out;
    state.q.split(/\s+/).filter(function (t) { return t.length > 1; }).forEach(function (t) {
      var re = new RegExp('(' + esc(t).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      out = out.replace(re, '<mark>$1</mark>');
    });
    return out;
  }
  /* Scheme -> colour family. Unknown schemes stay neutral. */
  function scheme(name) {
    var n = String(name || '').toUpperCase();
    if (n === 'MUSA') return 'musa';
    if (n === 'RSSB') return 'rssb';
    if (n === 'MMI') return 'mmi';
    if (n === 'PRIVE') return 'prive';
    if (n === 'INDIGENT') return 'indigent';
    if (!n) return 'none';
    return 'other';
  }

  function syncUrl() {
    var p = new URLSearchParams();
    if (state.q) p.set('q', state.q);
    if (state.ins !== '') p.set('ins', state.ins);
    if (state.page > 1) p.set('page', state.page);
    if (state.size !== 24) p.set('size', state.size);
    var cur = new URLSearchParams(location.search).get('client');
    if (cur && modal && modal.classList.contains('open')) p.set('client', cur);
    var qs = p.toString();
    history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
    el.open.action = 'clientsx.php' + (qs ? '?' + qs : '');
  }

  /* ----------------------------------------------------------- render -- */
  function renderFacets(d) {
    var chips = ['<button type="button" class="dir-chip' + (state.ins === '' ? ' active' : '') + '" data-ins="" role="tab" aria-selected="' + (state.ins === '') + '">All <b>' + num(d.all) + '</b></button>'];
    d.facets.forEach(function (f) {
      var id = f.id === null ? '0' : String(f.id);
      var on = state.ins === id;
      chips.push('<button type="button" class="dir-chip" data-ins="' + esc(id) + '" data-s="' + scheme(f.id === null ? '' : f.name) + '" role="tab" aria-selected="' + on + '">'
        + '<i class="dot"></i>' + esc(f.id === null ? 'No insurance' : f.name) + ' <b>' + num(f.n) + '</b></button>');
    });
    el.facets.innerHTML = chips.join('');
    el.facets.querySelectorAll('.dir-chip').forEach(function (c) { c.classList.toggle('active', c.dataset.ins === state.ins); });
  }

  function card(r) {
    var s = scheme(r.insurance);
    var meta = [];
    if (r.sex) meta.push(r.sex === 'F' ? 'Female' : 'Male');
    if (r.age !== null && r.age !== undefined) meta.push(typeof r.age === 'number' ? r.age + ' y' : r.age);
    var known = lastCache.hasOwnProperty(r.id), lastIso = known ? lastCache[r.id] : null, last = ago(lastIso);
    return '<button type="button" class="ic" data-s="' + s + '" data-id="' + r.id + '" aria-label="Open record of ' + esc(r.name) + ', client ' + r.id + '">'
      + '<div class="ic-band"><span class="ic-scheme">' + esc(r.insurance || 'No insurance') + '</span>'
      + (r.ins_extra ? '<span class="ic-extra">' + esc(r.ins_extra) + '</span>' : '')
      + '<span class="ic-id">#' + mark(r.id) + '</span></div>'
      + '<div class="ic-body">'
      + '<div class="ic-ava">' + esc(initials(r.name)) + '</div>'
      + '<div class="ic-who"><div class="ic-name">' + mark(r.name) + '</div>'
      + '<div class="ic-meta">' + esc(meta.join(' · ') || '—') + '</div>'
      + '<div class="ic-no">' + (r.ins_no ? mark(r.ins_no) : '<span class="muted">no insurance number</span>') + '</div></div>'
      + '</div>'
      + '<div class="ic-foot">'
      + (r.tel ? '<span><span class="h-icon" data-icon="phone"></span>' + mark(r.tel) + '</span>' : '<span class="muted">No phone</span>')
      + '<span class="ic-last' + (known && last ? '' : ' muted') + '" data-last-for="' + r.id + '"' + (known ? ' title="' + esc(lastIso ? 'Last billed ' + fmtDate(lastIso) : 'Nothing billed') + '"' : '') + '><span class="h-icon" data-icon="clock"></span><span class="v">' + (known ? esc(last || 'never billed') : '…') + '</span></span>'
      + '</div></button>';
  }

  function renderPager(d) {
    if (d.pages <= 1) { el.pager.innerHTML = ''; return; }
    var p = d.page, n = d.pages, out = [];
    function btn(label, page, opts) {
      opts = opts || {};
      return '<button type="button" data-page="' + page + '"' + (opts.active ? ' class="active" aria-current="page"' : '') + (opts.disabled ? ' disabled' : '') + (opts.aria ? ' aria-label="' + opts.aria + '"' : '') + '>' + label + '</button>';
    }
    out.push(btn('‹', p - 1, { disabled: p === 1, aria: 'Previous page' }));
    var pages = [1];
    for (var i = Math.max(2, p - 2); i <= Math.min(n - 1, p + 2); i++) pages.push(i);
    if (n > 1) pages.push(n);
    var prev = 0;
    pages.forEach(function (x) {
      if (x - prev > 1) out.push('<span class="gap">…</span>');
      out.push(btn(num(x), x, { active: x === p }));
      prev = x;
    });
    out.push(btn('›', p + 1, { disabled: p === n, aria: 'Next page' }));
    el.pager.innerHTML = out.join('');
  }

  function render(d) {
    renderFacets(d);
    if (grandTotal === null && !state.q) grandTotal = d.all;
    if (grandTotal !== null && el.lead) el.lead.textContent = num(grandTotal) + ' registered clients. Search, filter by insurance, open a card to see what was billed.';
    var from = d.total ? (d.page - 1) * d.size + 1 : 0, to = Math.min(d.total, d.page * d.size);
    el.count.innerHTML = d.total
      ? 'Showing <b>' + num(from) + '–' + num(to) + '</b> of <b>' + num(d.total) + '</b>' + (state.q || state.ins !== '' ? ' matching' : '')
      : '';
    if (!d.rows.length) {
      el.grid.innerHTML = '<div class="empty-state dir-empty"><span class="h-icon" data-icon="user-x"></span><h4>No client found</h4><p>'
        + (state.q ? 'Nothing matches “' + esc(state.q) + '”' + (state.ins !== '' ? ' with this insurance' : '') + '. Try part of the name, or the insurance number.' : 'No client with this insurance.')
        + '</p>' + (state.q || state.ins !== '' ? '<button type="button" class="btn small" data-clear>Clear search</button>' : '') + '</div>';
    } else {
      el.grid.innerHTML = d.rows.map(card).join('');
    }
    el.grid.setAttribute('aria-busy', 'false');
    el.foot.classList.toggle('hidden', d.total <= 12 && d.pages <= 1);
    renderPager(d);
    if (window.Icons && Icons.hydrate) Icons.hydrate(root);
    loadLast(d.rows);
  }

  /* Last billed date: second, slower query, filled in when it arrives. */
  function loadLast(rows) {
    var ids = rows.map(function (r) { return r.id; }).filter(function (id) { return !lastCache.hasOwnProperty(id); });
    if (!ids.length) return;
    var my = seq;
    fetch(api + '?last=' + ids.join(','), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) throw new Error();
        ids.forEach(function (id) { lastCache[id] = j.data.last[id] || null; });
        if (my !== seq) return;
        ids.forEach(function (id) {
          var s = el.grid.querySelector('[data-last-for="' + id + '"]');
          if (!s) return;
          var iso = lastCache[id], txt = ago(iso);
          s.querySelector('.v').textContent = txt || 'never billed';
          s.classList.toggle('muted', !txt);
          s.title = iso ? 'Last billed ' + fmtDate(iso) : 'Nothing billed';
        });
      })
      .catch(function () {
        /* Leave "…" rather than claim "never billed". */
        el.grid.querySelectorAll('[data-last-for] .v').forEach(function (v) { if (v.textContent === '…') { v.textContent = '–'; v.parentNode.title = 'Last activity could not be loaded'; } });
      });
  }

  function fail(msg) {
    el.grid.setAttribute('aria-busy', 'false');
    el.count.innerHTML = '';
    el.pager.innerHTML = '';
    el.grid.innerHTML = '<div class="alert-box danger dir-empty"><span class="h-icon" data-icon="alert"></span><div><b>Could not load clients</b>' + esc(msg) + ' <button type="button" class="btn small" data-retry>Retry</button></div></div>';
    if (window.Icons && Icons.hydrate) Icons.hydrate(root);
  }

  /* ------------------------------------------------------------- load -- */
  function load() {
    var my = ++seq;
    syncUrl();
    root.classList.add('is-loading');
    var p = new URLSearchParams({ q: state.q, ins: state.ins, page: state.page, size: state.size });
    fetch(api + '?' + p.toString(), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) {
        return r.json().catch(function () { return { ok: false, error: 'Unexpected answer from the server (HTTP ' + r.status + ').' }; });
      })
      .then(function (j) {
        if (my !== seq) return;               /* a newer search already started */
        root.classList.remove('is-loading');
        if (j && j.ok) { state.page = j.data.page; syncUrl(); render(j.data); }
        else if (j && j.code === 'auth') { location.href = 'login.php'; }
        else fail((j && j.error) || 'Unknown error.');
      })
      .catch(function () {
        if (my !== seq) return;
        root.classList.remove('is-loading');
        fail('The server did not answer. Check that XAMPP is running.');
      });
  }

  /* ----------------------------------------------------------- events -- */
  el.q.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var v = el.q.value.trim().replace(/\s+/g, ' ');
      if (v === state.q) return;
      state.q = v; state.page = 1; load();
    }, 250);
  });
  el.q.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      /* Enter on an exact client ID opens it directly. */
      var first = el.grid.querySelector('.ic');
      var v = el.q.value.trim();
      if (first && /^\d+$/.test(v) && first.dataset.id === v) { openClient(v); return; }
      clearTimeout(timer); state.q = v.replace(/\s+/g, ' '); state.page = 1; load();
    } else if (e.key === 'Escape' && el.q.value) {
      el.q.value = ''; state.q = ''; state.page = 1; load();
    }
  });
  el.size.addEventListener('change', function () { state.size = parseInt(el.size.value, 10) || 24; state.page = 1; load(); });

  /* ------------------------------------------------ record modal -- */
  var modal = document.getElementById('recModal');
  /* Live at body level so printing can hide the page shell and keep the record. */
  if (modal && modal.parentNode !== document.body) document.body.appendChild(modal);
  var mBody = document.getElementById('recModalBody');
  var mTitle = document.getElementById('recModalTitle');
  var mSeq = 0, lastFocus = null;

  function setClientParam(id) {
    var p = new URLSearchParams(location.search);
    if (id) p.set('client', id); else p.delete('client');
    var qs = p.toString();
    history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
  }

  function openClient(id) {
    if (!modal || !window.UI || !window.RecordsUI) {        /* no modal support: old full-page way */
      el.open.querySelector('[name=client_id]').value = id;
      el.open.submit();
      return;
    }
    var my = ++mSeq;
    lastFocus = document.activeElement;
    mTitle.textContent = 'Client record · #' + id;
    mBody.innerHTML = '<div class="rec-modal-inner"><div class="panel" style="padding:18px"><div class="skel line" style="width:30%"></div><div class="skel line" style="width:55%"></div><div class="skel line"></div><div class="skel line"></div><div class="skel line" style="width:80%"></div></div></div>';
    if (!modal.classList.contains('open')) UI.openModal(modal, { noFocus: true });   /* refresh in place when already open */
    setClientParam(id);
    var body = new URLSearchParams({ client_id: id, partial: '1' });
    fetch('clientsx.php', { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) {
        if (r.redirected && /login\.php/.test(r.url)) { location.href = 'login.php'; throw new Error('auth'); }
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text();
      })
      .then(function (html) {
        if (my !== mSeq) return;
        mBody.innerHTML = '<div class="rec-modal-inner">' + html + '</div>';
        var name = mBody.querySelector('.rec-name');
        if (name) mTitle.textContent = name.textContent.trim() + ' · #' + id;
        if (window.Icons && Icons.hydrate) Icons.hydrate(mBody);
        RecordsUI.wire(mBody);
        var closeBtn = modal.querySelector('.close-btn'); if (closeBtn) closeBtn.focus();
      })
      .catch(function (err) {
        if (my !== mSeq || err.message === 'auth') return;
        mBody.innerHTML = '<div class="rec-modal-inner"><div class="alert-box danger"><span class="h-icon" data-icon="alert"></span><div><b>Could not load this record</b>'
          + esc(err.message) + ' <button type="button" class="btn small" data-rec-retry="' + esc(id) + '">Retry</button></div></div></div>';
        if (window.Icons && Icons.hydrate) Icons.hydrate(mBody);
      });
  }

  /* A saved profile can change the name, scheme or number: refresh what is on screen. */
  document.addEventListener('profile:saved', function (e) {
    load();
    var cur = new URLSearchParams(location.search).get('client');
    if (modal && modal.classList.contains('open') && cur === String(e.detail.id)) {
      var keepFocus = lastFocus; openClient(cur); lastFocus = keepFocus;
    }
  });

  if (modal) {
    modal.addEventListener('modal:close', function () {
      mSeq++; setClientParam(null);
      mBody.innerHTML = '';
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    });
    modal.addEventListener('click', function (e) {
      var r = e.target.closest('[data-rec-retry]');
      if (r) openClient(r.dataset.recRetry);
    });
  }

  root.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('.dir-chip'))) { state.ins = t.dataset.ins; state.page = 1; load(); return; }
    if ((t = e.target.closest('.pager button[data-page]'))) {
      if (t.disabled) return;
      state.page = parseInt(t.dataset.page, 10) || 1; load();
      root.scrollIntoView({ block: 'start', behavior: 'smooth' });
      return;
    }
    if ((t = e.target.closest('.ic[data-id]'))) { openClient(t.dataset.id); return; }
    if (e.target.closest('[data-clear]')) { el.q.value = ''; state.q = ''; state.ins = ''; state.page = 1; load(); el.q.focus(); return; }
    if (e.target.closest('[data-retry]')) { load(); }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement !== el.q && !/input|textarea|select/i.test((document.activeElement || {}).tagName || '')) {
      e.preventDefault(); el.q.focus(); el.q.select();
    }
  });

  load();
  var deep = parseInt(params.get('client'), 10);
  if (deep > 0) openClient(String(deep));
})();
