/* js/lab-notify.js - "the laboratory has answered" notice on the consultation pages (3 Dec 2026).
   Loaded by care/sections/sidebar.php:
     <script src=".../js/lab-notify.js" data-api="../app/api/lab/notify.php" data-service="11" data-user="1"></script>
   Every 30 s (2 min while the tab is in the background) it asks app/api/lab/notify.php for laboratory
   events after the last one seen: a visit the lab completed (results sent back) or an examination it
   rejected, for patients this clinician ordered tests for or who are in this service's queue.
   Each event shows once (remembered in this browser), as a card at the top right with Open / dismiss.
   Plain ASCII on purpose (some host pages are not UTF-8). */
(function () {
  'use strict';
  var me = document.currentScript;
  if (!me || window.__msLabNotify) return;
  window.__msLabNotify = true;
  var API = me.getAttribute('data-api') || '../app/api/lab/notify.php';
  var SERVICE = me.getAttribute('data-service') || '0';
  var KEY = 'msLabNotify:' + (me.getAttribute('data-user') || '0');
  var state = { last: 0, seen: [] };
  try { var s = JSON.parse(localStorage.getItem(KEY) || '{}'); state.last = +s.last || 0; state.seen = Array.isArray(s.seen) ? s.seen : []; } catch (e) { /* storage off: still works for this page */ }
  function save() { try { state.seen = state.seen.slice(-300); localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) { /* ignore */ } }
  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  var css = document.createElement('style');
  css.textContent =
    '.ms-ln-wrap{position:fixed;top:14px;right:14px;z-index:2147483000;display:flex;flex-direction:column;gap:10px;width:340px;max-width:calc(100vw - 28px);pointer-events:none;font-family:Inter,"Segoe UI",Arial,sans-serif}' +
    '.ms-ln{pointer-events:auto;display:flex;gap:10px;align-items:flex-start;background:#fff;border:1px solid #d8dee8;border-left:4px solid #16a34a;border-radius:10px;padding:10px 12px;box-shadow:0 8px 24px rgba(15,23,42,.18);animation:msLnIn .25s ease-out}' +
    '.ms-ln.is-rej{border-left-color:#dc2626}' +
    '.ms-ln-ic{flex:none;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#e7f6ec;color:#16a34a;font-weight:700;font-size:15px}' +
    '.ms-ln.is-rej .ms-ln-ic{background:#fdecec;color:#dc2626}' +
    '.ms-ln-b{flex:1;min-width:0;font-size:12.5px;color:#334155;line-height:1.35}' +
    '.ms-ln-t{font-size:13px;font-weight:700;color:#0f172a;margin-bottom:2px}' +
    '.ms-ln-n{font-weight:600;color:#1f3b70}' +
    '.ms-ln-m{color:#64748b;font-size:11.5px;margin-top:2px}' +
    '.ms-ln-a{display:flex;gap:6px;margin-top:8px}' +
    '.ms-ln-a a,.ms-ln-a button{font:inherit;font-size:12px;font-weight:600;border-radius:6px;padding:4px 10px;cursor:pointer;text-decoration:none;border:1px solid #d8dee8;background:#fff;color:#334155}' +
    '.ms-ln-a a{background:#1f3b70;border-color:#1f3b70;color:#fff}' +
    '.ms-ln-x{flex:none;border:0;background:none;color:#94a3b8;font-size:18px;line-height:1;cursor:pointer;padding:0 2px}' +
    '@keyframes msLnIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}' +
    '@media print{.ms-ln-wrap{display:none}}';
  document.head.appendChild(css);
  var wrap = null;
  function box() { if (!wrap) { wrap = document.createElement('div'); wrap.className = 'ms-ln-wrap'; wrap.setAttribute('aria-live', 'polite'); document.body.appendChild(wrap); } return wrap; }

  var baseTitle = document.title;
  function retitle() { var n = wrap ? wrap.children.length : 0; document.title = (n ? '(' + n + ') ' : '') + baseTitle.replace(/^\(\d+\) /, ''); }

  function openUrl(it) {
    var u = new URL(window.location.href);
    if (u.searchParams.has('client_id')) {
      u.searchParams.set('client_id', it.client); u.searchParams.set('date', it.date);
      return u.pathname + '?' + u.searchParams.toString();
    }
    return '../care/worklist.php?service=' + encodeURIComponent(SERVICE) + '&date=' + encodeURIComponent(it.date);
  }
  function beep() {
    try {
      var A = window.AudioContext || window.webkitAudioContext; if (!A) return;
      var c = new A(), o = c.createOscillator(), g = c.createGain();
      o.type = 'sine'; o.frequency.value = 880; g.gain.value = 0.06;
      o.connect(g); g.connect(c.destination); o.start(); o.stop(c.currentTime + 0.18);
      setTimeout(function () { try { c.close(); } catch (e) { /* ignore */ } }, 400);
    } catch (e) { /* no sound: the card is enough */ }
  }
  function show(it) {
    var rej = it.kind === 'rejected';
    var el = document.createElement('div');
    el.className = 'ms-ln' + (rej ? ' is-rej' : '');
    el.setAttribute('role', 'status');
    var detail = rej
      ? (it.exam ? esc(it.exam) + ' rejected' : 'Examination rejected') + (it.reason ? ' - ' + esc(it.reason) : '')
      : it.results + ' / ' + it.ordered + ' result' + (it.ordered === 1 ? '' : 's') + ' sent back';
    el.innerHTML =
      '<div class="ms-ln-ic">' + (rej ? '!' : '&#10003;') + '</div>' +
      '<div class="ms-ln-b"><div class="ms-ln-t">' + (rej ? 'Laboratory: examination rejected' : 'Laboratory results ready') + '</div>' +
      '<span class="ms-ln-n">' + esc(it.name) + '</span> &middot; #' + esc(it.client) +
      '<div>' + detail + '</div>' +
      '<div class="ms-ln-m">' + esc(it.at) + (it.by ? ' &middot; ' + esc(it.by) : '') + (it.date ? ' &middot; visit ' + esc(it.date) : '') + '</div>' +
      '<div class="ms-ln-a"><a href="' + esc(openUrl(it)) + '">Open patient</a><button type="button" data-ln-close>Dismiss</button></div></div>' +
      '<button type="button" class="ms-ln-x" aria-label="Dismiss" data-ln-close>&times;</button>';
    el.addEventListener('click', function (e) { if (e.target.closest('[data-ln-close]')) { el.remove(); retitle(); } });
    var w = box();
    w.insertBefore(el, w.firstChild);
    while (w.children.length > 5) w.removeChild(w.lastChild);
    retitle();
  }

  var busy = false;
  function poll() {
    if (busy) return; busy = true;
    fetch(API + '?service=' + encodeURIComponent(SERVICE) + '&since=' + encodeURIComponent(state.last), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok) return;
        var fresh = (d.items || []).filter(function (it) { return state.seen.indexOf(it.id) === -1; });
        fresh.forEach(function (it) { state.seen.push(it.id); show(it); });
        if (fresh.length) beep();
        if (d.last > state.last) state.last = d.last;
        save();
      })
      .catch(function () { /* offline or signed out: try again later */ })
      .then(function () { busy = false; schedule(); });
  }
  var timer = null;
  function schedule() { clearTimeout(timer); timer = setTimeout(poll, document.hidden ? 120000 : 30000); }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { clearTimeout(timer); poll(); } });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', poll); else setTimeout(poll, 1500);
})();
