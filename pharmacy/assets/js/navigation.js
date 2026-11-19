/* =============================================================================
   navigation.js — sidebar page switching (window.Nav)
   -----------------------------------------------------------------------------
   Contract:  <div class="nav-item" data-page="Worklist">  ↔  <section class="page" id="page-Worklist">
   • Nav.register('Worklist', initFn)  — initFn runs on every visit (fetch + render).
     Use `once:true` to run only on first visit (lazy registers), e.g. Nav.register('Patients', fn, {once:true}).
   • URL hash keeps the page (#Worklist) so refresh and deep links work.
   • Breadcrumb <span id="crumbPage"> is updated from the nav item's text.
   • Emits 'page:show' on document with {page}.
   ============================================================================= */
(function (global) {
  'use strict';
  var inits = {}, current = null;
  function pages() { return Array.prototype.slice.call(document.querySelectorAll('.page[id^="page-"]')); }
  function show(key, opts) {
    var target = document.getElementById('page-' + key);
    if (!target) { key = (pages()[0] || {}).id; if (!key) return; key = key.replace(/^page-/, ''); target = document.getElementById('page-' + key); }
    pages().forEach(function (p) { p.classList.add('hidden'); });
    target.classList.remove('hidden');
    document.querySelectorAll('.sidebar .nav-item').forEach(function (n) { n.classList.toggle('active', n.dataset.page === key); });
    var crumb = document.getElementById('crumbPage'), item = document.querySelector('.nav-item[data-page="' + key + '"]');
    if (crumb && item) crumb.textContent = (item.querySelector('.nav-label') || item).textContent.trim();
    if (!(opts && opts.silentHash)) { try { history.replaceState(null, '', '#' + key); } catch (e) {} }
    if (global.AppLoader) AppLoader.pageStart(crumb ? crumb.textContent : key);
    var reg = inits[key];
    if (reg && (!reg.once || !reg.ran)) { reg.ran = true; try { reg.fn(); } catch (e) { console.error('[Nav] init failed for ' + key, e); } }
    else if (global.AppLoader) AppLoader.done();
    document.body.classList.remove('sidebar-open');
    current = key;
    document.dispatchEvent(new CustomEvent('page:show', { detail: { page: key } }));
    window.scrollTo(0, 0);
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.sidebar .nav-item[data-page]').forEach(function (el) { el.setAttribute('role', 'button'); el.setAttribute('tabindex', '0'); el.addEventListener('click', function () { show(el.dataset.page); }); el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(el.dataset.page); } }); });
    var start = (location.hash || '').replace('#', '') || (document.querySelector('.sidebar .nav-item.active') || {}).dataset && document.querySelector('.sidebar .nav-item.active').dataset.page;
    show(start || (document.querySelector('.sidebar .nav-item[data-page]') || { dataset: {} }).dataset.page);
  });
  window.addEventListener('hashchange', function () { var k = location.hash.replace('#', ''); if (k && k !== current) show(k, { silentHash: true }); });
  global.Nav = { show: show, register: function (key, fn, opts) { inits[key] = { fn: fn, once: !!(opts && opts.once) }; }, current: function () { return current; } };
})(window);
