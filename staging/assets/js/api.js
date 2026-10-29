/* =============================================================================
   api.js — the single seam between the UI and its data (window.Api)
   -----------------------------------------------------------------------------
   Two modes (same pattern as the FP and NCD modules):
     'php'    → real backend:  GET/POST  api/<file>.php?…   (JSON {ok, data})
     'static' → demo/offline:  answers come from demo-data/fixtures.json,
                               writes are kept in memory for the session.
   Mode selection: window.API_MODE, then localStorage '<prefix>api-mode',
   then default = 'php' when served from inside Medisoft (/hie/ path),
   otherwise 'static'. Switch from DevTools:
        localStorage.setItem('demo:api-mode','php'); location.reload();

   Usage:
     const r = await Api.get('worklist', {date:'2026-09-06'});   // → r.data
     await Api.post('vitals', {patient_id: 12, systolic_bp: 150});
   Every call wraps AppLoader.begin/end and normalises errors to {ok:false,error}.
   Add endpoints to demo-data/fixtures.json under "<file>.php?<sorted params>".
   ============================================================================= */
(function (global) {
  'use strict';
  /* Live copy = the page asks for the PHP backend (window.API_MODE = 'php'), sets window.MEDISOFT_LIVE, or carries
     <meta name="medisoft-app" content="live">. Previously guessed from a "/hie/" URL prefix, which depended on the install path. */
  var LIVE = global.MEDISOFT_LIVE === true || global.API_MODE === 'php' || !!document.querySelector('meta[name="medisoft-app"][content="live"]');
  var PREFIX = LIVE ? 'live:' : 'demo:';
  var BASE = global.API_BASE || 'api';
  var mode = global.API_MODE || (function () { try { return localStorage.getItem(PREFIX + 'api-mode'); } catch (e) { return null; } })() || (PREFIX === 'live:' ? 'php' : 'static');

  /* ------------------------------------------------ static fixtures ---- */
  var FIX = null, loadP = null, nextId = 90000;
  function sortedKey(file, params) {
    var ks = Object.keys(params || {}).filter(function (k) { return params[k] !== undefined && params[k] !== null && params[k] !== '' && k !== 't' && k !== '_'; }).sort();
    return file + '.php' + (ks.length ? '?' + ks.map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&') : '');
  }
  function loadFixtures() {
    if (loadP) return loadP;
    if (global.__FIXTURES) { FIX = global.__FIXTURES; return (loadP = Promise.resolve(FIX)); }
    var url = (global.FIXTURES_URL || 'demo-data/fixtures.json') + '?v=' + Date.now();
    loadP = fetch(url, { cache: 'no-store' }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (j) { FIX = j; return j; })
      .catch(function (e) { console.warn('[Api] fixtures unavailable (' + e.message + '); running empty'); FIX = {}; return FIX; });
    return loadP;
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function staticGet(file, params) {
    return loadFixtures().then(function () {
      var key = sortedKey(file, params);
      if (FIX[key]) return clone(FIX[key]);
      // fallback 1: same file, ignore date-ish params; fallback 2: bare file
      var bare = Object.keys(FIX).filter(function (k) { return k.split('?')[0] === file + '.php'; });
      if (bare.length) {
        var q = params && params.q ? String(params.q).toLowerCase() : '';
        var body = clone(FIX[bare[0]]);
        if (q && Array.isArray(body.data)) body.data = body.data.filter(function (row) { return JSON.stringify(row).toLowerCase().indexOf(q) > -1; });
        return body;
      }
      console.debug('[Api] no fixture for ' + key + ' → empty');
      return { ok: true, data: [] };
    });
  }
  /* Write simulation: register per-file handlers to mutate the in-memory fixtures. */
  var writers = {};
  function staticWrite(file, params, body) {
    return loadFixtures().then(function () {
      var id = ++nextId, resp = { ok: true, id: id, data: { id: id }, message: 'Saved (demo mode — nothing is persisted)' };
      try { if (writers[file]) Object.assign(resp, writers[file](FIX, params, body, id) || {}); } catch (e) { console.warn('[Api] write simulation failed', e); }
      return resp;
    });
  }

  /* ------------------------------------------------- php transport ----- */
  function phpCall(method, file, params, body) {
    var qs = Object.keys(params || {}).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
    var url = BASE + '/' + file + '.php' + (qs ? '?' + qs : '');
    var init = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
    if (body !== undefined && method !== 'GET') { init.headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(body); }
    return fetch(url, init).then(function (r) {
      return r.text().then(function (txt) {
        var j; try { j = txt ? JSON.parse(txt) : {}; } catch (e) { j = { ok: false, error: 'Bad JSON from ' + file, raw: txt.slice(0, 200) }; }
        if (r.status === 401) { document.dispatchEvent(new CustomEvent('api:unauthorized')); }
        if (!r.ok && j.ok === undefined) j = { ok: false, error: 'HTTP ' + r.status, data: j };
        if (j.ok === undefined) j = { ok: true, data: j };
        return j;
      });
    }).catch(function (e) { return { ok: false, error: e.message || 'Network error' }; });
  }

  /* --------------------------------------------------- public API ------ */
  function call(method, file, params, body, opts) {
    opts = opts || {};
    if (!opts.silent && global.AppLoader) AppLoader.begin();
    var p = mode === 'static' ? (method === 'GET' ? staticGet(file, params) : staticWrite(file, params, body)) : phpCall(method, file, params, body);
    return p.finally(function () { if (!opts.silent && global.AppLoader) AppLoader.end(); });
  }
  global.Api = {
    get mode() { return mode; },
    setMode: function (m) { mode = m; try { localStorage.setItem(PREFIX + 'api-mode', m); } catch (e) {} },
    isStatic: function () { return mode === 'static'; },
    get:   function (file, params, opts) { return call('GET', file, params, undefined, opts); },
    post:  function (file, body, params, opts) { return call('POST', file, params, body, opts); },
    put:   function (file, body, params, opts) { return call('PUT', file, params, body, opts); },
    patch: function (file, body, params, opts) { return call('PATCH', file, params, body, opts); },
    del:   function (file, params, opts) { return call('DELETE', file, params, undefined, opts); },
    /** Register a demo-mode write handler: Api.onStaticWrite('vitals', (FIX, params, body, id) => {...}) */
    onStaticWrite: function (file, fn) { writers[file] = fn; },
    fixtures: function () { return FIX; },
    ready: loadFixtures
  };
  console.debug('[Api] mode=' + mode + ' base=' + BASE);
})(window);
