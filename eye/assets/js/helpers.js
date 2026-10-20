/* =============================================================================
   helpers.js - small shared helpers of the Eye-care module (escape, dates, icons, toast, confirm)
   Same conventions as fp/assets/js/helpers.js. No alert()/confirm(): messages are toasts or dialogs.
   ============================================================================= */

function eyEsc(t) {
  return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}

function eyToday() {
  var d = new Date();
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

function eyFmtDate(iso) {
  var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso || ''));
  return m ? m[3] + '/' + m[2] + '/' + m[1] : (iso || '-');
}

function eyInitials(name) {
  var p = String(name || '').trim().split(/\s+/).filter(Boolean);
  if (!p.length) return '?';
  return (p[0][0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
}

/* ---- icons (the Lucide-style set the FP module uses; stroke = currentColor) ---- */
var EY_ICONS = {
  'search':   '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>',
  'clipboard':'<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
  'refresh':  '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
  'check':    '<path d="M20 6 9 17l-5-5"/>',
  'x':        '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
  'alert':    '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
  'info':     '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01"/><path d="M12 12v4"/>',
  'eye':      '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
  'download': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
  'printer':  '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
  'external': '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="m15 3 6 0 0 6"/><path d="M10 14 21 3"/>',
  'list':     '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
  'plus':     '<path d="M12 5v14"/><path d="M5 12h14"/>'
};
function eyIcon(name, size) {
  var s = size || 16;
  return '<svg class="fpi" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
    'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (EY_ICONS[name] || EY_ICONS.info) + '</svg>';
}
function eyHydrateIcons(root) {
  (root || document).querySelectorAll('.icon[data-icon]').forEach(function (n) {
    if (n.dataset.hydrated) return;
    n.innerHTML = eyIcon(n.dataset.icon, parseInt(n.dataset.size || '16', 10));
    n.dataset.hydrated = '1';
  });
}

/* ---- toast: non-blocking feedback. Tones: success | info | error ---- */
function eyToast(message, tone) {
  tone = tone || 'info';
  var host = document.getElementById('fp-toast-host');
  if (!host) {
    host = document.createElement('div');
    host.id = 'fp-toast-host';
    host.setAttribute('aria-live', 'polite');
    document.body.appendChild(host);
  }
  var t = document.createElement('div');
  t.className = 'fp-toast ' + tone;
  t.innerHTML = '<span class="icon">' + eyIcon(tone === 'success' ? 'check' : (tone === 'error' ? 'alert' : 'info')) + '</span><span>' + eyEsc(message) + '</span>';
  host.appendChild(t);
  window.setTimeout(function () { t.classList.add('leaving'); }, tone === 'error' ? 6000 : 3200);
  window.setTimeout(function () { t.remove(); }, tone === 'error' ? 6400 : 3600);
}

/* ---- confirmation dialog -> Promise<boolean> ---- */
function eyConfirm(opts) {
  opts = opts || {};
  return new Promise(function (resolve) {
    var overlay = document.createElement('div');
    overlay.className = 'modal-overlay open fp-confirm-overlay';
    overlay.innerHTML =
      '<div class="modal fp-confirm" role="dialog" aria-modal="true" aria-label="' + eyEsc(opts.title || 'Confirm') + '">' +
        '<div class="modal-header"><div><div class="pat-name">' + eyEsc(opts.title || 'Confirm') + '</div></div>' +
        '<button class="close-btn" data-confirm="no" type="button" aria-label="Close">&times;</button></div>' +
        '<div class="modal-body"><div class="modal-content fp-confirm-body">' + (opts.bodyHtml || '') + '</div></div>' +
        '<div class="modal-footer"><button class="btn" data-confirm="no" type="button">' + eyEsc(opts.cancelLabel || 'Cancel') + '</button>' +
        '<button class="btn btn-blue" data-confirm="yes" type="button">' + eyEsc(opts.confirmLabel || 'Confirm') + '</button></div></div>';
    function close(answer) { overlay.remove(); document.removeEventListener('keydown', onKey); resolve(answer); }
    function onKey(e) { if (e.key === 'Escape') close(false); }
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) close(false);
      var b = e.target.closest('[data-confirm]');
      if (b) close(b.dataset.confirm === 'yes');
    });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    var yes = overlay.querySelector('[data-confirm="yes"]'); if (yes) yes.focus();
  });
}
