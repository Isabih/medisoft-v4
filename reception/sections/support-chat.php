<?php
/* reception/sections/support-chat.php - 29 Nov 2026.
   "Online support" at the bottom of the Reception sidebar: a small chat panel whose messages are kept in
   support_messages and e-mailed to the support address (app/api/support/chat.php -> app/support/SupportMail.php).
   Paths are relative to the page's <base> (the Medisoft root); a page elsewhere sets $hz_sup_api first
   (care/sections/sidebar.php: '../app/api/support/chat.php'). Also used in the care module sidebar (29 Nov 2026). */
?>
<div class="hz-sup">
  <button type="button" class="hz-sup-btn" id="hzSupBtn" aria-haspopup="dialog" aria-controls="hzSupPanel" aria-expanded="false" aria-label="Online support" title="Online support">
    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 4.5h12a1.5 1.5 0 0 1 1.5 1.5v6.5A1.5 1.5 0 0 1 16 14H9l-3.5 3v-3H4A1.5 1.5 0 0 1 2.5 12.5V6A1.5 1.5 0 0 1 4 4.5Z"/><path d="M6.5 8.5h7M6.5 11h4.5"/></svg>
    <span class="hz-sup-label">Online support</span>
    <i class="hz-sup-dot" aria-hidden="true"></i>
  </button>
</div>

<div class="hz-sup-panel" id="hzSupPanel" role="dialog" aria-modal="false" aria-labelledby="hzSupTitle" hidden>
  <div class="hz-sup-head">
    <div>
      <div class="hz-sup-title" id="hzSupTitle">Online support</div>
      <div class="hz-sup-sub">Messages go to <b id="hzSupTo">medisoftmercy@gmail.com</b></div>
    </div>
    <button type="button" class="hz-sup-x" id="hzSupClose" aria-label="Close">&times;</button>
  </div>
  <div class="hz-sup-body" id="hzSupBody" aria-live="polite">
    <div class="hz-sup-hello">Hello! Describe your problem or question - the page you are on is sent with it. The Medisoft team will answer you.</div>
  </div>
  <div class="hz-sup-from" id="hzSupFrom" hidden></div>
  <div class="hz-sup-note" id="hzSupNote" hidden></div>
  <form class="hz-sup-form" id="hzSupForm">
    <textarea id="hzSupText" rows="2" maxlength="2000" placeholder="Type your message…" aria-label="Message" required></textarea>
    <button type="submit" class="hz-sup-send" id="hzSupSend" aria-label="Send">
      <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 10 17 3.5 13.5 17 10 11 3 10Z"/><path d="m10 11 7-7.5"/></svg>
    </button>
  </form>
</div>

<style>
.hz-sup{margin-top:auto;padding:0 12px 4px}
.hz-sidebar .hz-sup ~ .hz-sidebar-foot{margin-top:0}
.hz-sup-btn{width:44px;height:44px;display:flex;align-items:center;justify-content:center;padding:0;border:1px solid rgba(255,255,255,.18);border-radius:50%;
  background:rgba(255,255,255,.08);color:#fff;cursor:pointer;position:relative}
/* 29 Nov 2026: icon only - the words stay for screen readers and the tooltip */
.hz-sup-btn .hz-sup-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.hz-sup-btn:hover,.hz-sup-btn[aria-expanded="true"]{background:rgba(255,255,255,.16)}
.hz-sup-btn svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
.hz-sup-dot{position:absolute;top:2px;right:2px;width:9px;height:9px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 2px #1e3a6e}
.hz-sup-panel{position:fixed;left:calc(var(--hz-sidebar-w, 230px) + 16px);bottom:16px;z-index:1080;width:340px;max-width:calc(100vw - 32px);height:440px;max-height:calc(100vh - 32px);
  display:flex;flex-direction:column;background:#fff;border-radius:14px;box-shadow:0 18px 48px rgba(15,23,42,.28);overflow:hidden;font-size:13px;color:#0f172a}
.hz-sup-panel[hidden]{display:none}
.hz-sup-head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:12px 14px;background:#1e3a6e;color:#fff}
.hz-sup-title{font-weight:700;font-size:14px}
.hz-sup-sub{font-size:11px;opacity:.85;margin-top:2px}
.hz-sup-x{border:0;background:none;color:#fff;font-size:22px;line-height:1;cursor:pointer;padding:0 2px}
.hz-sup-body{flex:1;overflow-y:auto;padding:12px;background:#f4f6fa;display:flex;flex-direction:column;gap:8px}
.hz-sup-hello{align-self:flex-start;max-width:85%;background:#fff;border:1px solid #e3e8ef;border-radius:10px 10px 10px 2px;padding:8px 10px;color:#334155}
.hz-sup-msg{align-self:flex-end;max-width:85%;background:#2563eb;color:#fff;border-radius:10px 10px 2px 10px;padding:8px 10px;white-space:pre-wrap;word-wrap:break-word}
.hz-sup-meta{display:block;margin-top:3px;font-size:10.5px;opacity:.8;text-align:right}
.hz-sup-msg.pending{background:#64748b}
.hz-sup-from{padding:5px 12px;font-size:11px;color:#475569;background:#fff;border-top:1px solid #e3e8ef;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hz-sup-from b{color:#0f172a}
.hz-sup-note{padding:6px 12px;font-size:11.5px;color:#92400e;background:#fef3c7;border-top:1px solid #fde68a}
.hz-sup-note.err{color:#b91c1c;background:#fde8e8;border-color:#fecaca}
.hz-sup-form{display:flex;gap:8px;padding:10px;border-top:1px solid #e3e8ef;background:#fff}
.hz-sup-form textarea{flex:1;resize:none;border:1px solid #d6dbe3;border-radius:8px;padding:7px 9px;font:inherit;max-height:110px}
.hz-sup-form textarea:focus{outline:2px solid #93c5fd;border-color:#2563eb}
.hz-sup-send{width:40px;border:0;border-radius:8px;background:#2563eb;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center}
.hz-sup-send:disabled{opacity:.5;cursor:default}
.hz-sup-send svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linejoin:round}
@media (max-width: 991px){.hz-sup-panel{left:16px}}
@media print{.hz-sup,.hz-sup-panel{display:none !important}}
</style>

<script>
(function () {
  var API = <?= json_encode($hz_sup_api ?? 'app/api/support/chat.php') ?>;
  var btn = document.getElementById('hzSupBtn'), panel = document.getElementById('hzSupPanel');
  var body = document.getElementById('hzSupBody'), note = document.getElementById('hzSupNote');
  var form = document.getElementById('hzSupForm'), text = document.getElementById('hzSupText'), send = document.getElementById('hzSupSend');
  document.body.appendChild(panel);   // out of the sidebar, so the drawer's transform does not move it
  var hello = body.innerHTML, loaded = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  function when(s) { var d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString([], { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }); }
  function setNote(t, err) { note.hidden = !t; note.textContent = t || ''; note.classList.toggle('err', !!err); }
  function show(d) {
    if (d.to) document.getElementById('hzSupTo').textContent = d.to;
    var s = d.sender || {}, from = document.getElementById('hzSupFrom');
    if (s.name) {
      from.hidden = false;
      from.innerHTML = 'Sent as <b>' + esc(s.name) + '</b>' + (s.email ? ' (' + esc(s.email) + ')' : ' <i>(no e-mail in your account)</i>') +
        (s.facility ? ' &middot; ' + esc(s.facility) : '') + (s.fosaid ? ' &middot; FOSA ID ' + esc(s.fosaid) : '');
      from.title = from.textContent;
    }
    body.innerHTML = hello + (d.messages || []).map(function (m) {
      var ok = m.status === 'sent';
      return '<div class="hz-sup-msg' + (ok ? '' : ' pending') + '">' + esc(m.message) +
        '<span class="hz-sup-meta">' + esc(when(m.created_at)) + ' · ' + (ok ? '&#10003;&#10003; sent' : '&#9203; waiting to send') + '</span></div>';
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
    panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); text.focus();
    if (!loaded) { loaded = true; call().then(show).catch(function (e) { setNote(e.message, true); }); }
  }
  function close() { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
  btn.addEventListener('click', function () { panel.hidden ? open() : close(); });
  document.getElementById('hzSupClose').addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) close(); });
  text.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit')); } });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var msg = text.value.trim(); if (!msg) return;
    send.disabled = true;
    var fd = new FormData(); fd.append('action', 'send'); fd.append('message', msg); fd.append('page', location.pathname + location.hash);
    call({ method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (d) { text.value = ''; show(d); })
      .catch(function (err) { setNote(err.message, true); })
      .then(function () { send.disabled = false; text.focus(); });
  });
})();
</script>
