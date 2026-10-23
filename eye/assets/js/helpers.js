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

/** "YYYY-MM-DD" of a Date (local time); today when none is given. */
function eyLocalISO(d) {
  d = d || new Date();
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
  'plus':     '<path d="M12 5v14"/><path d="M5 12h14"/>',
  'calendar': '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
  'clock':    '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  'users':    '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  'user-plus':'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>',
  'phone':    '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
  'chevron-right': '<path d="m9 18 6-6-6-6"/>'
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

/* ---- a small line chart (SVG): integer counts, never invents a range ---- */
function eyLineChart(svg, data, opts) {
  if (!svg) return;
  opts = opts || {};
  var ns = 'http://www.w3.org/2000/svg', w = 760, h = 220, padL = 36, padR = 14, padT = 14, padB = 26;
  var iw = w - padL - padR, ih = h - padT - padB, color = opts.color || '#2C7BE5', labels = opts.labels || data.map(function (_, i) { return String(i + 1); });
  svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
  svg.innerHTML = '';
  var max = Math.max.apply(null, data.concat([1]));
  var top = max <= 4 ? 4 : Math.ceil(max * 1.15 / 4) * 4, ticks = 4;
  function mk(tag, attrs, text) { var n = document.createElementNS(ns, tag); for (var k in attrs) n.setAttribute(k, attrs[k]); if (text != null) n.textContent = text; svg.appendChild(n); return n; }
  for (var i = 0; i <= ticks; i++) {
    var y = padT + ih * i / ticks;
    mk('line', { x1: padL, x2: w - padR, y1: y, y2: y, stroke: '#E5E7EB' });
    mk('text', { x: padL - 6, y: y + 4, 'text-anchor': 'end', 'font-size': 11, fill: '#6B7280' }, String(Math.round(top - top * i / ticks)));
  }
  var step = data.length > 1 ? iw / (data.length - 1) : 0;
  var pts = data.map(function (v, i) { return [padL + i * step, padT + ih - (v / top) * ih]; });
  labels.forEach(function (l, i) { mk('text', { x: padL + i * step, y: h - 8, 'text-anchor': 'middle', 'font-size': 11, fill: '#6B7280' }, l); });
  mk('path', { d: pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ',' + p[1].toFixed(1); }).join(' '), fill: 'none', stroke: color, 'stroke-width': 2.5, 'stroke-linejoin': 'round' });
  pts.forEach(function (p, i) {
    mk('circle', { cx: p[0], cy: p[1], r: 4, fill: '#fff', stroke: color, 'stroke-width': 2 });
    mk('text', { x: p[0], y: p[1] - 9, 'text-anchor': 'middle', 'font-size': 11, 'font-weight': 700, fill: '#1F2937' }, String(data[i]));
  });
}

/* ---- small utilities ---- */
function eyDebounce(fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; }
function eyNum(n) { return Number(n || 0).toLocaleString('en-GB'); }
