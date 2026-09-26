/* =============================================================================
   loader.js — page-switch loading indicator (window.AppLoader)
   -----------------------------------------------------------------------------
   navigation.js has called `window.AppLoader.pageStart()` on every page switch
   since the hook was added — this file is the implementation it was waiting
   for. api.js reports every backend call through begin()/end(), so the
   indicator knows when the new page's data has actually arrived.

   What the user sees: a slim animated bar along the top plus a
   "Loading <Page>…" pill centred in the viewport (user request 2026-09-02).
   Both are pointer-events:none — the app is never
   blocked, so even if something wedges, nothing is trapped behind an overlay.

   When it hides:
     • all backend calls started since the switch have settled (debounced), or
     • no backend call started at all within the grace window — the page
       rendered from cache and there is nothing to wait for, or
     • the 15 s safety timeout fires (a hung request must not pin the bar).

   MUST be loaded BEFORE api.js and navigation.js.
   ============================================================================= */
(function () {
  'use strict';

  var css = ''
    + '#appLoaderBar{position:fixed;top:0;left:0;height:3px;width:100%;z-index:99999;'
    + 'pointer-events:none;opacity:0;transition:opacity .18s ease;overflow:hidden;}'
    + '#appLoaderBar::before{content:"";position:absolute;top:0;left:-40%;height:100%;width:40%;'
    + 'border-radius:3px;background:linear-gradient(90deg,#2C7BE5,#7C3AED,#2C7BE5);'
    + 'animation:appLoaderSlide 1.1s linear infinite;}'
    + '#appLoaderPill{position:fixed;top:50%;left:50%;transform:translate(-50%,calc(-50% + 8px));z-index:99999;'
    + 'pointer-events:none;opacity:0;transition:opacity .18s ease,transform .18s ease;'
    + 'display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;'
    + 'background:#1B3B6F;color:#fff;font:600 13px/1 system-ui,Segoe UI,sans-serif;'
    + 'box-shadow:0 10px 28px rgba(16,24,40,.35);}'
    + '#appLoaderPill .spin{width:13px;height:13px;border-radius:50%;flex:0 0 13px;'
    + 'border:2px solid rgba(255,255,255,.35);border-top-color:#fff;'
    + 'animation:appLoaderSpin .7s linear infinite;}'
    + '.app-loading #appLoaderBar,.app-loading #appLoaderPill{opacity:1;}'
    + '.app-loading #appLoaderPill{transform:translate(-50%,-50%);}'
    + '@keyframes appLoaderSlide{from{left:-40%}to{left:100%}}'
    + '@keyframes appLoaderSpin{to{transform:rotate(360deg)}}';

  var style = document.createElement('style');
  style.textContent = css;
  document.head.appendChild(style);

  var bar = document.createElement('div');  bar.id = 'appLoaderBar';
  var pill = document.createElement('div'); pill.id = 'appLoaderPill';
  pill.innerHTML = '<span class="spin"></span><span id="appLoaderText">Loading…</span>';
  function mount() { document.body.appendChild(bar); document.body.appendChild(pill); }
  if (document.body) { mount(); } else { document.addEventListener('DOMContentLoaded', mount); }

  var pending = 0;        // backend calls in flight (api.js reports them)
  var active = false;     // a page switch is being covered
  var sawFetch = false;   // did any call start since pageStart?
  var graceT = null, settleT = null, safetyT = null;

  function clearTimers() {
    if (graceT)  { clearTimeout(graceT);  graceT = null; }
    if (settleT) { clearTimeout(settleT); settleT = null; }
    if (safetyT) { clearTimeout(safetyT); safetyT = null; }
  }

  function hide() {
    active = false;
    clearTimers();
    document.documentElement.classList.remove('app-loading');
  }

  function activePageLabel() {
    var el = document.querySelector('.sidebar .nav-item.active');
    var t = el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
    return t ? ('Loading ' + t + '…') : 'Loading…';
  }

  function pageStart(label) {
    clearTimers();
    active = true;
    sawFetch = false;
    var txt = document.getElementById('appLoaderText');
    if (txt) { txt.textContent = label || activePageLabel(); }
    document.documentElement.classList.add('app-loading');
    // Page served entirely from client cache: nothing fetches, nothing to wait for.
    graceT = setTimeout(function () {
      if (active && !sawFetch && pending <= 0) { hide(); }
    }, 800);
    // A hung request must never pin the indicator forever.
    safetyT = setTimeout(hide, 15000);
  }

  function begin() {
    pending += 1;
    if (!active) { return; }
    sawFetch = true;
    if (settleT) { clearTimeout(settleT); settleT = null; }
  }

  function end() {
    pending = Math.max(0, pending - 1);
    if (!active || pending > 0) { return; }
    if (settleT) { clearTimeout(settleT); }
    // Small debounce: page inits often fire a second request right after the
    // first resolves (list then summary); don't blink between them.
    settleT = setTimeout(function () {
      if (active && pending <= 0) { hide(); }
    }, 300);
  }

  window.AppLoader = { pageStart: pageStart, begin: begin, end: end, done: hide };
}());
