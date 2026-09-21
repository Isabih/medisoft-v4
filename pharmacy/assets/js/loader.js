/* =============================================================================
   loader.js — global loading UI (window.AppLoader)
   -----------------------------------------------------------------------------
   • Slim progress bar at the top while any foreground request is in flight
     (api.js calls AppLoader.begin()/end() around each call).
   • Translucent page overlay on page switches (navigation.js calls
     AppLoader.pageStart(label)); hides when the first request completes or
     after a safety timeout, whichever comes first.
   ============================================================================= */
(function (global) {
  'use strict';
  var bar, overlay, inflight = 0, pageTimer = null, safety = null;
  function mount() {
    if (bar) return;
    bar = document.createElement('div'); bar.id = 'appProgressBar'; bar.innerHTML = '<div class="app-progress-inner"></div>';
    overlay = document.createElement('div'); overlay.id = 'pageLoadOverlay';
    overlay.innerHTML = '<div class="page-load-spinner"></div><div class="page-load-text">Loading</div>';
    document.body.appendChild(bar); document.body.appendChild(overlay);
  }
  function begin() { mount(); inflight++; bar.classList.add('on'); }
  function end() { inflight = Math.max(0, inflight - 1); if (!inflight && bar) bar.classList.remove('on'); if (!inflight) hide(); }
  function hide() { clearTimeout(pageTimer); clearTimeout(safety); if (overlay) overlay.classList.remove('on'); }
  function pageStart(label) {
    mount();
    overlay.querySelector('.page-load-text').textContent = label ? 'Loading ' + label : 'Loading';
    clearTimeout(pageTimer); clearTimeout(safety);
    // Only show the overlay if the page takes longer than 120 ms, so fast switches don't flash.
    pageTimer = setTimeout(function () { if (inflight) overlay.classList.add('on'); }, 120);
    safety = setTimeout(hide, 4000);
  }
  global.AppLoader = { begin: begin, end: end, pageStart: pageStart, done: hide };
})(window);
