/*
 * reception/js/reception-nav.js
 *
 * Below 992px hearts.css hides the sidebar and nothing replaced it, so
 * Worklist / Billing / Settings could not be reached on a tablet or phone.
 * The topbar's menu button (#hzRecpNavBtn, reception/sections/topbar.php)
 * now opens that same sidebar (#hzRecpSidebar) as a drawer; reception.css
 * shows it and the backdrop only while body.hz-recp-nav-open is set.
 *
 * Overlay behaviour of docs/MEDISOFT_DESIGN_SYSTEM.md §3.17:
 *   - body class locks page scroll; backdrop click and Escape close it
 *   - focus moves to the first link on open, stays inside while open,
 *     and returns to what had it (normally the menu button) on close
 *   - following a link closes the drawer (the Worklist link is an in-page
 *     Bootstrap tab; Billing and Settings navigate away)
 *   - growing past 992px closes it, so the desktop sidebar is never stuck
 *     in drawer mode
 * Presentation only: no link, tab or page behaviour changes.
 */
(function () {
  'use strict';

  var btn = document.getElementById('hzRecpNavBtn');
  var side = document.getElementById('hzRecpSidebar');
  if (!btn || !side) return;

  var OPEN = 'hz-recp-nav-open';
  var back = document.createElement('div');
  back.className = 'hz-recp-navback';
  back.hidden = true;
  document.body.appendChild(back);

  var lastFocus = null;

  function isOpen() { return document.body.classList.contains(OPEN); }

  function focusables() {
    return Array.prototype.filter.call(
      side.querySelectorAll('a[href], button:not([disabled])'),
      function (el) { return el.offsetParent !== null; }
    );
  }

  function open() {
    var active = document.activeElement;
    lastFocus = (active && active !== document.body) ? active : btn;
    document.body.classList.add(OPEN);
    back.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    var first = focusables()[0];
    if (first) first.focus();
  }

  function close(restoreFocus) {
    if (!isOpen()) return;
    document.body.classList.remove(OPEN);
    back.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (restoreFocus !== false && lastFocus && lastFocus.focus) lastFocus.focus();
  }

  btn.addEventListener('click', function () { if (isOpen()) close(); else open(); });
  back.addEventListener('click', function () { close(); });

  document.addEventListener('keydown', function (e) {
    if (!isOpen()) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key !== 'Tab') return;
    var f = focusables();
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    else if (!side.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
  });

  side.addEventListener('click', function (e) {
    if (isOpen() && e.target.closest('a')) close(false);
  });

  var wide = window.matchMedia('(min-width: 993px)');
  var onWide = function (e) { if (e.matches) close(false); };
  if (wide.addEventListener) wide.addEventListener('change', onWide);
  else if (wide.addListener) wide.addListener(onWide);
})();
