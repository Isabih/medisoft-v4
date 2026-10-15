/* =============================================================================
   lang/i18n.js - Medisoft EN / FR / RW language layer (all pages)
   -----------------------------------------------------------------------------
   One switch, one dictionary, every page.

   - The switch (EN | FR | RW) is added to the page's top bar automatically
     (or to an element marked data-ms-lang-slot, or - if the page has no top
     bar - as a small floating pill in the top-right corner).
   - The choice is remembered in localStorage ('ms-lang') and in a cookie
     ('ms_lang') so it follows the user from page to page and module to module.
   - English is the source language. For FR / RW the page is translated by
     exact text match against lang/dictionary.js (a list of [en, fr, rw] rows).
     Text that is not in the dictionary simply stays in English.
   - Re-translates automatically when a page draws new content (tables, modals,
     tabs), without looping.
   - Open any page with ?i18n=report to see which texts on it are still
     untranslated; "Copy" gives a list that can be added to the dictionary.

   Dictionary rows:
     ['Save', 'Enregistrer', 'Bika']              exact text
     ['{0} waiting', '{0} en attente', '{0}...']  pattern: {0}..{3} match any text
   Kinyarwanda is a best-effort draft: have a native-speaking health worker
   review it before clinical use.
   ============================================================================= */
(function () {
  'use strict';
  if (window.MedisoftI18n) return;

  var LANGS = ['en', 'fr', 'rw'];
  var STORE = 'ms-lang', COOKIE = 'ms_lang';

  /* ---------- where this script lives (to find dictionary.js next to it) ---------- */
  var me = document.currentScript;
  var base = '';
  if (me && me.src) base = me.src.replace(/[^\/]*(\?.*)?$/, '');
  var ver = '';
  if (me && me.src && me.src.indexOf('?') > -1) ver = me.src.slice(me.src.indexOf('?'));

  /* ---------- state ---------- */
  var current = 'en';
  try { current = localStorage.getItem(STORE) || ''; } catch (e) {}
  if (!current) { try { current = localStorage.getItem('fp-lang') || ''; } catch (e) {} }   /* FP module's old key */
  if (!current) { var m = document.cookie.match(/(?:^|;\s*)ms_lang=(en|fr|rw)/); if (m) current = m[1]; }
  if (LANGS.indexOf(current) < 0) current = 'en';

  var exact = Object.create(null);     /* normalised English (lowercase) -> [en,fr,rw] */
  var anyLang = Object.create(null);   /* normalised FR / RW (lowercase) -> [en,fr,rw] */
  var patterns = [];                   /* {re, row} */
  var dictReady = false, dictLoading = false;
  var applying = false;
  var seenMissing = Object.create(null);
  var textOut = new WeakMap();         /* node -> text we last wrote */
  var textOrig = new WeakMap();        /* node -> English text before we touched it */
  var attrOrig = new WeakMap();        /* element -> {attr: original} */
  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];

  function norm(s) { return String(s).replace(/\s+/g, ' ').trim(); }
  function lc(s) { return norm(s).toLowerCase(); }

  /* ---------- dictionary ---------- */
  function addRows(rows) {
    for (var i = 0; i < rows.length; i++) {
      var r = rows[i];
      if (!r || r.length < 2 || typeof r[0] !== 'string') continue;
      if (!r[1]) r[1] = r[0];
      if (!r[2]) r[2] = r[1];
      if (/\{\d\}/.test(r[0])) {
        var src = r[0].replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\{\d\}/g, '(.+?)');
        patterns.push({ re: new RegExp('^' + src + '$', 'i'), row: r });
        continue;
      }
      var k = lc(r[0]);
      if (!(k in exact)) exact[k] = r;
      for (var j = 1; j < 3; j++) {
        var a = lc(r[j]);
        if (a && !(a in exact) && !(a in anyLang)) anyLang[a] = r;
      }
    }
  }
  function loadDictionary(cb) {
    if (dictReady) { cb(); return; }
    if (window.MS_I18N_ROWS) { addRows(window.MS_I18N_ROWS); dictReady = true; cb(); return; }
    if (dictLoading) { document.addEventListener('ms-i18n-ready', function f() { document.removeEventListener('ms-i18n-ready', f); cb(); }); return; }
    dictLoading = true;
    var s = document.createElement('script');
    s.src = base + 'dictionary.js' + ver;
    s.onload = function () {
      if (window.MS_I18N_ROWS) addRows(window.MS_I18N_ROWS);
      dictReady = true; dictLoading = false;
      document.dispatchEvent(new Event('ms-i18n-ready'));
      cb();
    };
    s.onerror = function () { dictLoading = false; if (window.console) console.warn('[ms-i18n] dictionary.js not found'); };
    document.head.appendChild(s);
  }

  /* ---------- translating one string ---------- */
  var TRAIL = /([\s:*.…!? ]+)$/;
  function isUpper(s) { return s === s.toUpperCase() && s !== s.toLowerCase(); }
  function shapeLike(orig, out) { return isUpper(orig.replace(/[^A-Za-zÀ-ÿ]/g, '')) && orig.replace(/[^A-Za-z]/g, '').length > 1 ? out.toUpperCase() : out; }

  function lookupRow(key) {
    var row = exact[key] || anyLang[key];
    if (row) return row;
    return null;
  }
  function translateCore(orig, lang) {
    /* orig: trimmed English text; returns translated text or null */
    if (lang === 'en') return orig;
    var idx = lang === 'fr' ? 1 : 2;
    var key = lc(orig);
    var row = lookupRow(key);
    var tail = '';
    if (!row) {
      var mt = orig.match(TRAIL);
      if (mt) { tail = mt[1]; row = lookupRow(lc(orig.slice(0, orig.length - tail.length))); if (row) orig = orig.slice(0, orig.length - tail.length); }
    }
    if (row) return shapeLike(orig, row[idx]) + tail;
    for (var i = 0; i < patterns.length; i++) {
      var pm = orig.match(patterns[i].re);
      if (pm) {
        var out = patterns[i].row[idx];
        for (var g = 1; g < pm.length; g++) out = out.split('{' + (g - 1) + '}').join(translateCore(pm[g], lang) || pm[g]);
        return out;
      }
    }
    return null;
  }
  function noteMissing(s) {
    var t = norm(s);
    if (t.length < 3 || t.length > 160) return;
    if (!/[A-Za-zÀ-ÿ]{2,}/.test(t)) return;
    if (/^(https?:|www\.)|@|\.(php|html|js|css)\b/i.test(t)) return;
    if (t in seenMissing) return;
    seenMissing[t] = 1;
  }

  function skipEl(p) {
    if (!p) return true;
    var tag = p.tagName;
    if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA' || tag === 'CODE' || tag === 'NOSCRIPT') return true;
    if (p.closest && p.closest('[data-no-i18n],[translate="no"],.notranslate,.ms-lang,.ms-i18n-report')) return true;
    return false;
  }

  function doText(node) {
    var raw = node.nodeValue;
    if (!raw || !raw.trim()) return;
    var p = node.parentElement;
    if (skipEl(p)) return;
    var out = textOut.get(node);
    var orig = textOrig.get(node);
    if (out !== undefined && raw === out) { /* still our output: translate from the stored English */ }
    else { orig = raw; textOrig.set(node, raw); out = undefined; }     /* new or changed by the page */
    var core = orig.trim();
    var lead = orig.match(/^\s*/)[0], trail = orig.match(/\s*$/)[0];
    var t = translateCore(core, current);
    if (t == null) { if (current !== 'en') noteMissing(core); t = core; }
    var next = lead + t + trail;
    if (next !== raw) { node.nodeValue = next; }
    textOut.set(node, next);
  }
  function doAttrs(el) {
    if (skipEl(el)) return;
    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i];
      if (!el.hasAttribute || !el.hasAttribute(a)) continue;
      var store = attrOrig.get(el); if (!store) { store = {}; attrOrig.set(el, store); }
      var cur = el.getAttribute(a);
      var rec = store[a];
      if (!rec || rec.out !== cur) rec = store[a] = { orig: cur, out: cur };   /* new or changed by the page */
      var t = translateCore(norm(rec.orig), current);
      if (t == null) { if (current !== 'en' && norm(rec.orig).length > 2) noteMissing(rec.orig); t = rec.orig; }
      if (t !== cur) el.setAttribute(a, t);
      rec.out = t;
    }
    if (el.tagName === 'INPUT' && /^(button|submit|reset)$/i.test(el.type || '') && el.hasAttribute('value')) {
      var st = attrOrig.get(el) || {}; attrOrig.set(el, st);
      var v = el.getAttribute('value'), r2 = st.value;
      if (!r2 || r2.out !== v) r2 = st.value = { orig: v, out: v };
      var tv = translateCore(norm(r2.orig), current); if (tv == null) tv = r2.orig;
      if (tv !== v) { el.setAttribute('value', tv); el.value = tv; }
      r2.out = tv;
    }
  }

  function walk(root) {
    if (!root) return;
    if (root.nodeType === 3) { doText(root); return; }
    if (root.nodeType !== 1 && root.nodeType !== 9 && root.nodeType !== 11) return;
    if (root.nodeType === 1) { if (skipEl(root)) return; doAttrs(root); }
    var tw = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, null);
    var nodes = [], n;
    while ((n = tw.nextNode())) nodes.push(n);
    for (var i = 0; i < nodes.length; i++) { n = nodes[i]; if (n.nodeType === 3) doText(n); else doAttrs(n); }
  }

  function applyAll() {
    applying = true;
    try {
      document.documentElement.setAttribute('lang', current);
      if (document.body) walk(document.body);
      translateTitle();
      syncSwitches();
    } finally { window.setTimeout(function () { applying = false; }, 0); }
  }
  var titleOrig = null, titleOut = null;
  function translateTitle() {
    var t = document.title; if (!t) return;
    if (titleOut === null || t !== titleOut) titleOrig = t;
    var out = translateCore(norm(titleOrig), current);
    if (out == null) {
      /* titles like "Settings · Medisoft": translate each part */
      var parts = titleOrig.split(/(\s[·|\-–—]\s)/), changed = false;
      for (var i = 0; i < parts.length; i += 2) { var tp = translateCore(norm(parts[i]), current); if (tp != null) { parts[i] = tp; changed = true; } }
      out = changed ? parts.join('') : titleOrig;
    }
    titleOut = out; if (out !== t) document.title = out;
  }

  /* ---------- language switch widget ---------- */
  var HOSTS = [
    /* [container selector, insert-before selector inside it] */
    ['.hz-topbar', '.hz-user, .hz-btn-primary:last-child'],
    ['.topbar', '.user-chip, .user'],
    ['.uc-topbar', '.uc-user, .uc-actions'],
    ['.hzl-topbar, .hzl-header', '.hzl-user'],
    ['header.sticky', 'button:last-child, .relative:last-child'],
    ['nav.navbar', '.navbar-nav:last-child, form:last-child']
  ];
  function makeSwitch(floating) {
    var d = document.createElement('div');
    d.className = 'ms-lang' + (floating ? ' ms-lang-float' : '');
    d.setAttribute('role', 'group'); d.setAttribute('aria-label', 'Language');
    d.innerHTML = '<button type="button" data-lang="en">EN</button><button type="button" data-lang="fr">FR</button><button type="button" data-lang="rw">RW</button>';
    d.addEventListener('click', function (ev) {
      var b = ev.target.closest && ev.target.closest('button[data-lang]');
      if (b) setLanguage(b.getAttribute('data-lang'));
    });
    return d;
  }
  function mountSwitch() {
    var own = document.getElementById('lang-switch');            /* a page's own switch (the FP module has one): wire it */
    if (own) {
      own.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('button[data-lang]');
        if (b) setLanguage(b.getAttribute('data-lang'));
      });
      return;
    }
    if (document.querySelector('.ms-lang')) return;
    var slot = document.querySelector('[data-ms-lang-slot]');
    if (slot) { slot.appendChild(makeSwitch(false)); return; }
    for (var i = 0; i < HOSTS.length; i++) {
      var host = document.querySelector(HOSTS[i][0]);
      if (!host) continue;
      var sw = makeSwitch(false), before = null;
      try { before = host.querySelector(HOSTS[i][1]); } catch (e) {}
      if (before && before.parentNode === host) host.insertBefore(sw, before); else host.appendChild(sw);
      return;
    }
    if (window.self !== window.top) return;     /* a framed page follows the main page's choice; no second pill */
    document.body.appendChild(makeSwitch(true));
  }
  function syncSwitches() {
    var all = document.querySelectorAll('.ms-lang button, #lang-switch button');
    for (var i = 0; i < all.length; i++) {
      var on = all[i].getAttribute('data-lang') === current;
      all[i].classList.toggle('active', on);
      all[i].setAttribute('aria-pressed', on ? 'true' : 'false');
    }
  }

  function setLanguage(l) {
    if (LANGS.indexOf(l) < 0) return;
    current = l;
    try { localStorage.setItem(STORE, l); localStorage.setItem('fp-lang', l); } catch (e) {}
    try { document.cookie = COOKIE + '=' + l + ';path=/;max-age=31536000;SameSite=Lax'; } catch (e) {}
    if (l === 'en') { applyAll(); notifyChange(); return; }
    loadDictionary(function () { applyAll(); notifyChange(); });
  }
  function notifyChange() { try { document.dispatchEvent(new CustomEvent('ms-lang-change', { detail: { lang: current } })); } catch (e) {} }

  /* ---------- report of untranslated text ---------- */
  function missingList() { return Object.keys(seenMissing).sort(); }
  function showReport() {
    var list = missingList();
    var box = document.createElement('div'); box.className = 'ms-i18n-report';
    var h = document.createElement('div'); h.className = 'ms-i18n-report-h';
    h.textContent = 'Untranslated on this page (' + current.toUpperCase() + '): ' + list.length;
    var ta = document.createElement('textarea'); ta.readOnly = true;
    ta.value = JSON.stringify({ page: location.pathname, lang: current, missing: list }, null, 1);
    var cp = document.createElement('button'); cp.type = 'button'; cp.textContent = 'Copy';
    cp.onclick = function () { ta.select(); try { document.execCommand('copy'); cp.textContent = 'Copied'; } catch (e) {} };
    var cl = document.createElement('button'); cl.type = 'button'; cl.textContent = 'Close'; cl.onclick = function () { box.remove(); };
    box.appendChild(h); box.appendChild(ta); box.appendChild(cp); box.appendChild(cl);
    document.body.appendChild(box);
  }

  /* ---------- boot ---------- */
  function boot() {
    mountSwitch();
    syncSwitches();
    var pending = null;
    var obs = new MutationObserver(function (recs) {
      if (applying || current === 'en') return;
      var targets = [];
      for (var i = 0; i < recs.length; i++) {
        var r = recs[i];
        if (r.type === 'characterData') targets.push(r.target);
        else for (var j = 0; j < r.addedNodes.length; j++) targets.push(r.addedNodes[j]);
      }
      if (!targets.length) return;
      window.clearTimeout(pending);
      pending = window.setTimeout(function () {
        applying = true;
        try { for (var k = 0; k < targets.length; k++) if (targets[k].isConnected !== false) walk(targets[k]); translateTitle(); }
        finally { window.setTimeout(function () { applying = false; }, 0); }
      }, 80);
    });
    obs.observe(document.body, { childList: true, subtree: true, characterData: true });
    if (current !== 'en') loadDictionary(applyAll);
    if (/[?&]i18n=report\b/.test(location.search)) window.setTimeout(function () { showReport(); }, 1200);
  }
  /* another tab or a framed page changed the language: follow it */
  window.addEventListener('storage', function (ev) {
    if (ev.key === STORE && ev.newValue && ev.newValue !== current && LANGS.indexOf(ev.newValue) > -1) {
      current = ev.newValue;
      if (current === 'en') applyAll(); else loadDictionary(applyAll);
    }
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();

  window.MedisoftI18n = { setLanguage: setLanguage, current: function () { return current; }, missing: missingList, report: showReport, addRows: addRows };
  window.fpSetLanguage = window.fpSetLanguage || setLanguage;
  window.fpCurrentLanguage = window.fpCurrentLanguage || function () { return current; };
})();
