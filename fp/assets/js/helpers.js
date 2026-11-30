/* =============================================================================
   helpers.js - Small pure helpers (initials, formatters, SVG line draw)
   ----------------------------------------------------------------------------- */

function initials(name) {
  if (!name) return '?';
  return name.trim().split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase();
}

/* Money, in Rwandan francs.
   Host price columns in `acts` are FLOAT, so a stored 49.20 comes back as
   49.20000076293945 and a total as 4200.200000762939. Formatting that raw
   printed "Frw 4,200.2" - a broken-looking figure that also disagreed with
   the invoice. Round to the centime first to drop the float noise, then show
   decimals only when the amount actually has them: whole francs stay
   "Frw 4,151", a real 49.20 stays "Frw 49.20". */
function fmtFr(n) {
  const v = Math.round((Number(n) || 0) * 100) / 100;
  const frac = Math.abs(v % 1) > 0.0001;
  return 'Frw ' + v.toLocaleString(undefined, {
    minimumFractionDigits: frac ? 2 : 0,
    maximumFractionDigits: frac ? 2 : 0
  });
}

function el(tag, attrs = {}, text) {
  const node = document.createElement(tag);
  Object.entries(attrs).forEach(([k, v]) => {
    if (k === 'class')  node.className = v;
    else if (k === 'html') node.innerHTML = v;
    else node.setAttribute(k, v);
  });
  if (text != null) node.textContent = text;
  return node;
}

function svgLine(svgEl, data, opts = {}) {
  if (!svgEl) return;
  const ns   = 'http://www.w3.org/2000/svg';
  const w    = 760, h = 220;
  const padL = 36, padR = 12, padT = 12, padB = 26;
  const innerW = w - padL - padR, innerH = h - padT - padB;
  svgEl.setAttribute('viewBox', `0 0 ${w} ${h}`);
  svgEl.innerHTML = '';

  const min = opts.min ?? Math.min(...data) * 0.9;
  const max = opts.max ?? Math.max(...data) * 1.05;
  const color = opts.color || '#0E9F8B';

  /* grid */
  const ticks = 4;
  for (let i = 0; i <= ticks; i++) {
    const y = padT + (innerH * i / ticks);
    const val = max - (max - min) * (i / ticks);
    const ln = document.createElementNS(ns, 'line');
    ln.setAttribute('x1', padL); ln.setAttribute('x2', w - padR);
    ln.setAttribute('y1', y); ln.setAttribute('y2', y);
    ln.setAttribute('stroke', '#E5E7EB');
    svgEl.appendChild(ln);
    const tx = document.createElementNS(ns, 'text');
    tx.setAttribute('x', padL - 6); tx.setAttribute('y', y + 4);
    tx.setAttribute('text-anchor', 'end');
    tx.setAttribute('font-size', '10'); tx.setAttribute('fill', '#6B7280');
    tx.textContent = Math.round(val);
    svgEl.appendChild(tx);
  }

  /* X labels */
  const labels = opts.labels || data.map((_, i) => i + 1);
  const step = innerW / (data.length - 1);
  labels.forEach((lbl, i) => {
    const tx = document.createElementNS(ns, 'text');
    tx.setAttribute('x', padL + i * step);
    tx.setAttribute('y', h - 8);
    tx.setAttribute('text-anchor', 'middle');
    tx.setAttribute('font-size', '10'); tx.setAttribute('fill', '#6B7280');
    tx.textContent = lbl;
    svgEl.appendChild(tx);
  });

  /* path */
  const pts = data.map((v, i) => {
    const x = padL + i * step;
    const y = padT + innerH - ((v - min) / (max - min)) * innerH;
    return [x, y];
  });
  const dPath = pts.map((p, i) => (i === 0 ? 'M' : 'L') + p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ');

  /* area fill */
  const last = pts[pts.length - 1][0];
  const first = pts[0][0];
  const area = document.createElementNS(ns, 'path');
  area.setAttribute('d', dPath + ` L${last},${padT + innerH} L${first},${padT + innerH} Z`);
  area.setAttribute('fill', color); area.setAttribute('opacity', '0.10');
  svgEl.appendChild(area);

  /* line */
  const line = document.createElementNS(ns, 'path');
  line.setAttribute('d', dPath);
  line.setAttribute('fill', 'none');
  line.setAttribute('stroke', color);
  line.setAttribute('stroke-width', '2.4');
  line.setAttribute('stroke-linejoin', 'round');
  svgEl.appendChild(line);

  /* circles */
  pts.forEach((p, i) => {
    const c = document.createElementNS(ns, 'circle');
    c.setAttribute('cx', p[0]); c.setAttribute('cy', p[1]);
    c.setAttribute('r', '3'); c.setAttribute('fill', '#fff');
    c.setAttribute('stroke', color); c.setAttribute('stroke-width', '2');
    const t = document.createElementNS(ns, 'title');
    t.textContent = data[i];
    c.appendChild(t);
    svgEl.appendChild(c);
  });
}

/* Default month labels for the demo data */
const FP_MONTH_LABELS = ['Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar','Apr','May'];

/* =============================================================================
   Date display - Rwanda convention dd/mm/yyyy.
   Storage stays ISO (yyyy-mm-dd); this is display-only.
   ============================================================================= */
/* Local calendar date as YYYY-MM-DD.
   NEVER use toISOString() for a calendar date: it converts to UTC first, so at
   UTC+2 (Kigali) a date built from local components comes back a day early -
   wrong after 22:00, and wrong for any "+N days" arithmetic.
   fpLocalISO()      -> today
   fpLocalISO(date)  -> that Date's local calendar day */
function fpLocalISO(d) {
  d = d || new Date();
  return d.getFullYear() + '-' +
    String(d.getMonth() + 1).padStart(2, '0') + '-' +
    String(d.getDate()).padStart(2, '0');
}

function fmtDate(iso) {
  if (!iso || iso === '-' || iso === '-') return iso || '-';
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso).trim());
  if (!m) return iso;
  return m[3] + '/' + m[2] + '/' + m[1];
}

/* =============================================================================
   Inline SVG icon set (Lucide-style, stroke = currentColor).
   Usage:  fpIcon('search')  -> svg string
           <span class="icon" data-icon="search"></span>  -> hydrated on load
   ============================================================================= */
const FP_ICONS = {
  'phone':       '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
  'home':        '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
  'plus':        '<path d="M12 5v14"/><path d="M5 12h14"/>',
  'search':      '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>',
  'calendar':    '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
  'clipboard':   '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
  'alert':       '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
  'package':     '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="M3.3 7 12 12l8.7-5"/><path d="M12 22V12"/>',
  'refresh':     '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
  'message':     '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
  'clock':       '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  'zap':         '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
  'user':        '<circle cx="12" cy="8" r="4"/><path d="M6 21v-1a6 6 0 0 1 12 0v1"/>',
  'users':       '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a6 6 0 0 1 12 0v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M22 21v-2a5.5 5.5 0 0 0-4-5.29"/>',
  'pill':        '<path d="M10.5 20.5a5.5 5.5 0 0 1-7.78-7.78l9-9a5.5 5.5 0 1 1 7.78 7.78l-9 9z"/><path d="M8.5 8.5l7 7"/>',
  'syringe':     '<path d="m18 2 4 4"/><path d="m17 7 3-3"/><path d="M19 9 9.7 18.3a2.4 2.4 0 0 1-3.4 0L5 17a2.4 2.4 0 0 1 0-3.4L14.3 4.3"/><path d="m9 11 4 4"/><path d="m5 19-3 3"/>',
  'implant':     '<rect x="4" y="9" width="16" height="2.6" rx="1.3"/><rect x="4" y="13.4" width="16" height="2.6" rx="1.3"/>',
  'target':      '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/>',
  'shield':      '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
  'leaf':        '<path d="M6 21c0-7 4-13 14-15-1 9-6 14-14 15z"/><path d="M6 21c2.5-5.5 6-9.5 11-12"/>',
  'scissors':    '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.12 15.88"/><path d="M14.47 14.48 20 20"/><path d="M8.12 8.12 12 12"/>',
  'info':        '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01"/><path d="M12 12v4"/>',
  'check':       '<path d="M20 6 9 17l-5-5"/>',
  'x':           '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
  'chevron-right':'<path d="m9 6 6 6-6 6"/>',
  'chevron-down':'<path d="m6 9 6 6 6-6"/>',
  'printer':     '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
  'download':    '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
  'file-text':   '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/>',
  'female':      '<circle cx="12" cy="8" r="5"/><path d="M12 13v8"/><path d="M9 18h6"/>',
  'send':        '<path d="m22 2-7 20-4-9-9-4 20-7z"/><path d="M22 2 11 13"/>'
};

function fpIcon(name, size) {
  const inner = FP_ICONS[name] || FP_ICONS['info'];
  const s = size || 16;
  return '<svg class="fpi" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" ' +
    'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
    inner + '</svg>';
}

/* Replace every <span class="icon" data-icon="..."> with its inline SVG. */
function hydrateIcons(root) {
  (root || document).querySelectorAll('.icon[data-icon]').forEach(function(node){
    if (node.dataset.hydrated) return;
    node.innerHTML = fpIcon(node.dataset.icon, parseInt(node.dataset.size || '16', 10));
    node.dataset.hydrated = '1';
  });
}
document.addEventListener('DOMContentLoaded', function(){ hydrateIcons(document); });

/* =============================================================================
   Global toast - replaces native alert() for non-blocking feedback.
   Tones: 'success' | 'info' | 'error'
   ============================================================================= */
function showToast(message, tone) {
  tone = tone || 'info';
  let host = document.getElementById('fp-toast-host');
  if (!host) {
    host = document.createElement('div');
    host.id = 'fp-toast-host';
    host.setAttribute('aria-live', 'polite');
    document.body.appendChild(host);
  }
  const t = document.createElement('div');
  t.className = 'fp-toast ' + tone;
  const iconName = tone === 'success' ? 'check' : (tone === 'error' ? 'alert' : 'info');
  t.innerHTML = '<span class="icon">' + fpIcon(iconName) + '</span><span>' + fpEsc(message) + '</span>';
  host.appendChild(t);
  window.setTimeout(function(){ t.classList.add('leaving'); }, 3200);
  window.setTimeout(function(){ t.remove(); }, 3600);
}

/* =============================================================================
   Global confirmation dialog - replaces native confirm()/alert() flows.
   fpConfirm({ title, bodyHtml, confirmLabel, tone }) -> Promise<boolean>
   ============================================================================= */
function fpConfirm(opts) {
  opts = opts || {};
  return new Promise(function(resolve){
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay open fp-confirm-overlay';
    overlay.innerHTML =
      '<div class="modal fp-confirm" role="dialog" aria-modal="true" aria-label="' + (opts.title || 'Confirm') + '">' +
        '<div class="modal-header">' +
          '<div><div class="pat-name">' + (opts.title || 'Confirm') + '</div></div>' +
          '<button class="close-btn" data-confirm="no" type="button">✕</button>' +
        '</div>' +
        '<div class="modal-body"><div class="modal-content fp-confirm-body">' + (opts.bodyHtml || '') + '</div></div>' +
        '<div class="modal-footer">' +
          '<button class="btn" data-confirm="no" type="button">Cancel</button>' +
          '<button class="btn ' + (opts.tone === 'success' ? 'btn-success' : 'btn-blue') + '" data-confirm="yes" type="button">' +
            (opts.confirmLabel || 'Confirm') + '</button>' +
        '</div>' +
      '</div>';
    function close(answer) {
      overlay.remove();
      document.removeEventListener('keydown', onKey);
      resolve(answer);
    }
    function onKey(e) { if (e.key === 'Escape') close(false); }
    overlay.addEventListener('click', function(e){
      if (e.target === overlay) close(false);
      const b = e.target.closest('[data-confirm]');
      if (b) close(b.dataset.confirm === 'yes');
    });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    overlay.querySelector('[data-confirm="yes"]')?.focus();
  });
}

window.initials = initials;
window.fmtFr    = fmtFr;
window.fpLocalISO = fpLocalISO;
window.el       = el;
window.svgLine  = svgLine;
window.FP_MONTH_LABELS = FP_MONTH_LABELS;
window.fmtDate  = fmtDate;
window.fpIcon   = fpIcon;
window.hydrateIcons = hydrateIcons;
window.showToast = showToast;
window.fpConfirm = fpConfirm;

/* =============================================================================
   PHASE 4 - Accessibility: modal dialogs (aria-modal, focus trap, return focus)
   ============================================================================= */
(function () {
  var lastFocus = null;

  function focusables(scope) {
    return [...scope.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')]
      .filter(function (x) { return !x.disabled && x.offsetParent !== null; });
  }

  function onOverlayClassChange(overlay) {
    var modal = overlay.querySelector('.modal');
    if (modal && !modal.getAttribute('role')) {
      modal.setAttribute('role', 'dialog');
      modal.setAttribute('aria-modal', 'true');
    }
    if (overlay.classList.contains('open')) {
      lastFocus = document.activeElement;
      window.setTimeout(function () {
        var f = focusables(overlay);
        if (f.length) f[0].focus();
      }, 40);
    } else if (lastFocus && document.body.contains(lastFocus)) {
      lastFocus.focus?.();
      lastFocus = null;
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var obs = new MutationObserver(function (muts) {
      muts.forEach(function (m) {
        if (m.attributeName === 'class' && m.target.classList?.contains('modal-overlay')) {
          onOverlayClassChange(m.target);
        }
      });
    });
    document.querySelectorAll('.modal-overlay').forEach(function (o) {
      obs.observe(o, { attributes: true });
    });
  });

  /* Focus trap: Tab cycles inside the open modal */
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Tab') return;
    var open = document.querySelector('.modal-overlay.open .modal, .fp-confirm-overlay.open .modal');
    if (!open) return;
    var f = focusables(open);
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });
})();

/* =============================================================================
   PHASE 4 - Designed empty states for tables
   fpEmptyRow(colspan, iconName, title, hint) -> '<tr>...</tr>'
   ============================================================================= */
function fpEmptyRow(colspan, iconName, title, hint) {
  return '<tr class="empty-row"><td colspan="' + colspan + '">' +
    '<div class="empty-state">' +
      '<div class="empty-icon">' + fpIcon(iconName || 'clipboard', 26) + '</div>' +
      '<div class="empty-title">' + (title || 'Nothing here') + '</div>' +
      (hint ? '<div class="empty-hint">' + hint + '</div>' : '') +
    '</div></td></tr>';
}
window.fpEmptyRow = fpEmptyRow;

/* =============================================================================
   PHASE 6 - shared HTML escaping for live database values.
   Every renderer that interpolates backend strings (names, phone numbers,
   notes, UPIDs) into innerHTML must pass them through fpEsc() first, so a
   name containing &, < or quotes can neither break the markup nor inject it.
   ============================================================================= */
function fpEsc(value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
  });
}
window.fpEsc = fpEsc;


/* =============================================================================
   Medisoft's patients.patient_id, shown wherever a client is listed.
   -----------------------------------------------------------------------------
   The lists identified clients by UPID - the card number a client carries -
   which is the right thing to READ OUT, and the wrong thing to look up with:
   every FP and Medisoft table (vital_sign, diag_client, fp_enrollments,
   fp_consultations, fp_appointments) joins on patient_id, and it appeared
   nowhere in the interface. Checking a screen against the database meant
   translating an identifier by hand first.

   Rendered as a tag rather than another dotted field so it reads as an
   internal reference and is never mistaken for the client's own number. The
   value is parsed to an integer, so it is safe to interpolate; a row that
   carries no id renders nothing at all rather than "#undefined".
   ============================================================================= */
function fpPidTag(patientId) {
  var n = parseInt(patientId, 10);
  if (!isFinite(n) || n <= 0) return '';
  return '<span class="pid-tag" title="Medisoft patient ID">#' + n + '</span> ';
}
window.fpPidTag = fpPidTag;
