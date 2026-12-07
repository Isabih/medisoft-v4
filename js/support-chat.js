/* js/support-chat.js - 29 Nov 2026. Online support chat on every signed-in page.
   Added before </body> of each HTML page by config/idle_timeout.php (same place as idle-logout.js).
   A round "Online support" button at the bottom right opens the chat; messages go to app/api/support/chat.php,
   which keeps them and e-mails them (with the user's name and e-mail, the facility and its FOSA ID) to the support team.
   Not shown inside frames (reports opened inside another page), on printouts, or where the page already has its own
   support button (Reception sidebar: #hzSupBtn). A page can opt out with <body data-support="off">. */
(function () {
  'use strict';
  try { if (window.top !== window.self) return; } catch (e) { return; }
  var me = document.currentScript;
  var API = (me && me.getAttribute('data-api')) || 'app/api/support/chat.php';

  function start() {
    if (document.getElementById('hzSupBtn') || document.getElementById('msSupFab')) return;
    if (document.body && document.body.getAttribute('data-support') === 'off') return;

    var css = document.createElement('style');
    css.textContent =
      '.ms-sup-fab{position:fixed;right:18px;bottom:18px;z-index:2147483000;display:flex;align-items:center;gap:8px;height:46px;padding:0 16px 0 13px;border:0;border-radius:23px;' +
      'background:#1e3a6e;color:#fff;font:600 13px/1 system-ui,-apple-system,"Segoe UI",Arial,sans-serif;box-shadow:0 8px 24px rgba(15,23,42,.28);cursor:pointer}' +
      '.ms-sup-fab:hover{background:#25488a}.ms-sup-fab svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}' +
      '.ms-sup-fab i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.3)}' +
      '.ms-sup-fab.min span{display:none}.ms-sup-fab.min{padding:0 13px}' +
      '.ms-sup-panel{position:fixed;right:18px;bottom:74px;z-index:2147483001;width:350px;max-width:calc(100vw - 24px);height:470px;max-height:calc(100vh - 96px);display:flex;flex-direction:column;' +
      'background:#fff;border-radius:14px;box-shadow:0 18px 48px rgba(15,23,42,.3);overflow:hidden;font:13px/1.4 system-ui,-apple-system,"Segoe UI",Arial,sans-serif;color:#0f172a;text-align:left}' +
      '.ms-sup-panel[hidden]{display:none}' +
      '.ms-sup-head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:12px 14px;background:#1e3a6e;color:#fff}' +
      '.ms-sup-title{font-weight:700;font-size:14px}.ms-sup-sub{font-size:11px;opacity:.85;margin-top:2px}' +
      '.ms-sup-x{border:0;background:none;color:#fff;font-size:22px;line-height:1;cursor:pointer;padding:0 2px}' +
      '.ms-sup-body{flex:1;overflow-y:auto;padding:12px;background:#f4f6fa;display:flex;flex-direction:column;gap:8px}' +
      '.ms-sup-hello{align-self:flex-start;max-width:85%;background:#fff;border:1px solid #e3e8ef;border-radius:10px 10px 10px 2px;padding:8px 10px;color:#334155}' +
      '.ms-sup-msg{align-self:flex-end;max-width:85%;background:#2563eb;color:#fff;border-radius:10px 10px 2px 10px;padding:8px 10px;white-space:pre-wrap;word-wrap:break-word}' +
      '.ms-sup-msg.pending{background:#64748b}.ms-sup-meta{display:block;margin-top:3px;font-size:10.5px;opacity:.85;text-align:right}' +
      '.ms-sup-from{padding:5px 12px;font-size:11px;color:#475569;background:#fff;border-top:1px solid #e3e8ef;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.ms-sup-from b{color:#0f172a}' +
      '.ms-sup-note{padding:6px 12px;font-size:11.5px;color:#92400e;background:#fef3c7;border-top:1px solid #fde68a}.ms-sup-note.err{color:#b91c1c;background:#fde8e8;border-color:#fecaca}' +
      '.ms-sup-form{display:flex;gap:8px;padding:10px;border-top:1px solid #e3e8ef;background:#fff;margin:0}' +
      '.ms-sup-form textarea{flex:1;resize:none;border:1px solid #d6dbe3;border-radius:8px;padding:7px 9px;font:inherit;max-height:110px;color:#0f172a;background:#fff}' +
      '.ms-sup-form textarea:focus{outline:2px solid #93c5fd;border-color:#2563eb}' +
      '.ms-sup-send{width:42px;border:0;border-radius:8px;background:#2563eb;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center}.ms-sup-send:disabled{opacity:.5;cursor:default}' +
      '.ms-sup-send svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linejoin:round}' +
      '@media print{.ms-sup-fab,.ms-sup-panel{display:none!important}}';
    document.head.appendChild(css);

    var fab = document.createElement('button');
    fab.type = 'button'; fab.id = 'msSupFab'; fab.className = 'ms-sup-fab';
    fab.setAttribute('aria-haspopup', 'dialog'); fab.setAttribute('aria-expanded', 'false'); fab.title = 'Online support';
    fab.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 4.5h12a1.5 1.5 0 0 1 1.5 1.5v6.5A1.5 1.5 0 0 1 16 14H9l-3.5 3v-3H4A1.5 1.5 0 0 1 2.5 12.5V6A1.5 1.5 0 0 1 4 4.5Z"/><path d="M6.5 8.5h7M6.5 11h4.5"/></svg><span>Online support</span><i aria-hidden="true"></i>';

    var panel = document.createElement('div');
    panel.className = 'ms-sup-panel'; panel.hidden = true;
    panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', 'Online support');
    panel.innerHTML =
      '<div class="ms-sup-head"><div><div class="ms-sup-title">Online support</div><div class="ms-sup-sub">Messages go to <b data-to>medisoftmercy@gmail.com</b></div></div>' +
      '<button type="button" class="ms-sup-x" aria-label="Close">&times;</button></div>' +
      '<div class="ms-sup-body" aria-live="polite"></div>' +
      '<div class="ms-sup-from" hidden></div><div class="ms-sup-note" hidden></div>' +
      '<form class="ms-sup-form"><textarea rows="2" maxlength="2000" placeholder="Type your message\u2026" aria-label="Message" required></textarea>' +
      '<button type="submit" class="ms-sup-send" aria-label="Send"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 10 17 3.5 13.5 17 10 11 3 10Z"/><path d="m10 11 7-7.5"/></svg></button></form>';
    document.body.appendChild(panel);
    document.body.appendChild(fab);

    var body = panel.querySelector('.ms-sup-body'), from = panel.querySelector('.ms-sup-from'), note = panel.querySelector('.ms-sup-note');
    var form = panel.querySelector('form'), text = form.querySelector('textarea'), send = form.querySelector('.ms-sup-send');
    var hello = '<div class="ms-sup-hello">Hello! Describe your problem or question - the page you are on is sent with it. The Medisoft team will answer you.</div>';
    body.innerHTML = hello;
    var loaded = false;
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    function when(s) { var d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString([], { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }); }
    function setNote(t, err) { note.hidden = !t; note.textContent = t || ''; note.classList.toggle('err', !!err); }
    function show(d) {
      if (d.to) panel.querySelector('[data-to]').textContent = d.to;
      var s = d.sender || {};
      if (s.name) {
        from.hidden = false;
        from.innerHTML = 'Sent as <b>' + esc(s.name) + '</b>' + (s.email ? ' (' + esc(s.email) + ')' : ' <i>(no e-mail in your account)</i>') +
          (s.facility ? ' &middot; ' + esc(s.facility) : '') + (s.fosaid ? ' &middot; FOSA ID ' + esc(s.fosaid) : '');
        from.title = from.textContent;
      }
      body.innerHTML = hello + (d.messages || []).map(function (m) {
        var ok = m.status === 'sent';
        return '<div class="ms-sup-msg' + (ok ? '' : ' pending') + '">' + esc(m.message) +
          '<span class="ms-sup-meta">' + esc(when(m.created_at)) + ' \u00b7 ' + (ok ? '&#10003;&#10003; sent' : '&#9203; waiting to send') + '</span></div>';
      }).join('');
      body.scrollTop = body.scrollHeight;
      setNote(d.note || '', false);
    }
    function call(opts) {
      return fetch(API + (opts ? '' : '?action=list'), opts || { credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { if (!j.ok) throw new Error(j.message || 'Error'); return j; }); },
              function () { throw new Error('Could not reach the support chat - check the connection and try again'); });
    }
    function open() {
      panel.hidden = false; fab.setAttribute('aria-expanded', 'true'); text.focus();
      if (!loaded) { loaded = true; call().then(show).catch(function (e) { loaded = false; setNote(e.message, true); }); }
    }
    function close() { panel.hidden = true; fab.setAttribute('aria-expanded', 'false'); fab.focus(); }
    fab.addEventListener('click', function () { panel.hidden ? open() : close(); });
    panel.querySelector('.ms-sup-x').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) close(); });
    text.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); if (form.requestSubmit) form.requestSubmit(); else form.dispatchEvent(new Event('submit', { cancelable: true })); }
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = text.value.trim(); if (!msg) return;
      send.disabled = true;
      var fd = new FormData(); fd.append('action', 'send'); fd.append('message', msg); fd.append('page', location.pathname + location.search + location.hash);
      call({ method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (d) { text.value = ''; show(d); })
        .catch(function (err) { setNote(err.message, true); })
        .then(function () { send.disabled = false; text.focus(); });
    });
    /* after the first minute only the round icon stays, so it covers less of the page */
    setTimeout(function () { if (panel.hidden) fab.classList.add('min'); }, 60000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
