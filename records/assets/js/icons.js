/* =============================================================================
   icons.js — the one icon set (window.Icons)
   -----------------------------------------------------------------------------
   House style (from the NCD module): viewBox 0 0 24 24 · fill none ·
   stroke currentColor · stroke-width 1.9 · round caps/joins.
   Every icon inherits colour from `currentColor`.

   Use:
     1. JS markup:      el.innerHTML = Icons.svg('save') + ' Save';
     2. Static markup:  <span class="h-icon" data-icon="save"></span>
                        Icons.hydrate() fills placeholders (runs on DOMContentLoaded;
                        call again after injecting DOM).
   Add icons: one entry in PATHS (inner markup only).
   ============================================================================= */
(function (global) {
  'use strict';
  var PATHS = {
    /* direction & affordance */
    'chevron-left':  '<path d="M14.5 6 9 12l5.5 6"/>',
    'chevron-right': '<path d="M9.5 6 15 12l-5.5 6"/>',
    'chevron-down':  '<path d="M6 9.5 12 15l6-5.5"/>',
    'chevron-up':    '<path d="M6 14.5 12 9l6 5.5"/>',
    'arrow-right':   '<path d="M4.5 12h14"/><path d="M13 6.5 18.5 12 13 17.5"/>',
    'arrow-left':    '<path d="M19.5 12h-14"/><path d="M11 6.5 5.5 12 11 17.5"/>',
    'sort':          '<path d="M8 9.5 11 6l3 3.5"/><path d="M8 14.5 11 18l3-3.5"/>',
    'external':      '<path d="M13.5 4.5H19.5V10.5"/><path d="M19.5 4.5 11 13"/><path d="M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/>',
    'menu':          '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
    'more':          '<circle cx="6" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="18" cy="12" r="1.2"/>',
    /* actions */
    'save':     '<path d="M5 4.5h11l3.5 3.5v11.5a1 1 0 0 1-1 1h-13.5a1 1 0 0 1-1-1v-14a1 1 0 0 1 1-1z"/><path d="M8 4.5v5h7v-5"/><path d="M8 20.5v-6h8v6"/>',
    'print':    '<path d="M7 9V4.5h10V9"/><path d="M7 17.5H5a1.5 1.5 0 0 1-1.5-1.5v-5A1.5 1.5 0 0 1 5 9.5h14a1.5 1.5 0 0 1 1.5 1.5v5a1.5 1.5 0 0 1-1.5 1.5h-2"/><path d="M7 14.5h10v6H7z"/>',
    'download': '<path d="M12 4.5v11"/><path d="M7.5 11 12 15.5 16.5 11"/><path d="M4.5 19.5h15"/>',
    'upload':   '<path d="M12 15.5v-11"/><path d="M7.5 9 12 4.5 16.5 9"/><path d="M4.5 19.5h15"/>',
    'refresh':  '<path d="M19.5 12a7.5 7.5 0 0 1-13 5.2"/><path d="M4.5 12A7.5 7.5 0 0 1 17.5 6.8"/><path d="M17.5 3.5v3.5h-3.5"/><path d="M6.5 20.5V17h3.5"/>',
    'plus':     '<path d="M12 5.5v13"/><path d="M5.5 12h13"/>',
    'minus':    '<path d="M5.5 12h13"/>',
    'send':     '<path d="M20 4.5 4.5 10.5l7 2 2 7z"/><path d="M20 4.5 11.5 12.5"/>',
    'trash':    '<path d="M5 7h14"/><path d="M9.5 7V4.5h5V7"/><path d="M7 7l.8 12.5h8.4L17 7"/><path d="M10.2 10.5v6"/><path d="M13.8 10.5v6"/>',
    'edit':     '<path d="M4.5 19.5h4l10-10-4-4-10 10z"/><path d="M12.5 7.5l4 4"/>',
    'search':   '<circle cx="11" cy="11" r="6"/><path d="M19.5 19.5 15.5 15.5"/>',
    'check':    '<path d="M5 12.5 9.5 17 19 7.5"/>',
    'close':    '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
    'filter':   '<path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/>',
    'phone':    '<path d="M5.5 4.5h3l1.5 4-2 1.5a10 10 0 0 0 6 6l1.5-2 4 1.5v3a1.5 1.5 0 0 1-1.5 1.5A14 14 0 0 1 4 6a1.5 1.5 0 0 1 1.5-1.5z"/>',
    'message':  '<path d="M4.5 5.5h15v10h-9l-4 3.5v-3.5h-2z"/>',
    'settings': '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.5M12 18v2.5M3.5 12H6M18 12h2.5M6 6l1.8 1.8M16.2 16.2 18 18M6 18l1.8-1.8M16.2 7.8 18 6"/>',
    'logout':   '<path d="M9 4.5H5.5A1.5 1.5 0 0 0 4 6v12a1.5 1.5 0 0 0 1.5 1.5H9"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9.5"/>',
    'lock':     '<rect x="5.5" y="10.5" width="13" height="9.5" rx="1.5"/><path d="M8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3"/>',
    'eye':      '<path d="M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6z"/><circle cx="12" cy="12" r="2.5"/>',
    /* people */
    'user':      '<circle cx="12" cy="8" r="3.5"/><path d="M5 19.5a7 7 0 0 1 14 0"/>',
    'user-plus': '<circle cx="9" cy="7.5" r="3.2"/><path d="M3.5 19.5a5.5 5.5 0 0 1 11 0"/><path d="M18 8.5v6"/><path d="M15 11.5h6"/>',
    'users':     '<circle cx="9.5" cy="7.5" r="3.2"/><path d="M3.5 19.5a6 6 0 0 1 12 0"/><path d="M15.5 4.6a3.2 3.2 0 0 1 0 5.8"/><path d="M17 13.5a5.5 5.5 0 0 1 3.5 6"/>',
    'user-x':    '<circle cx="9.5" cy="7.5" r="3.2"/><path d="M3.5 19.5a6 6 0 0 1 12 0"/><path d="M16 9l4.5 4.5M20.5 9 16 13.5"/>',
    'baby':      '<circle cx="12" cy="8" r="4"/><path d="M7 20a5 5 0 0 1 10 0"/><path d="M10.5 8.5h.01M13.5 8.5h.01"/><path d="M10.5 10.5a2 2 0 0 0 3 0"/>',
    /* clinical */
    'pill':      '<rect x="3.5" y="9" width="17" height="6.5" rx="3.25" transform="rotate(-35 12 12.25)"/><path d="M9.6 15.7 14.4 8.8"/>',
    'flask':     '<path d="M9.5 3.5h5"/><path d="M10.5 3.5v6L5.5 18.5A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-2L13.5 9.5v-6"/><path d="M8 15.5h8"/>',
    'heart':     '<path d="M12 20s-7.5-4.6-7.5-10A4 4 0 0 1 12 7.4 4 4 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
    'activity':  '<path d="M3.5 12h4l2-5 4 10 3-7 2 2h2"/>',
    'stethoscope':'<path d="M6 4.5v6a4 4 0 0 0 8 0v-6"/><path d="M10 14.5v2a4 4 0 0 0 8 0v-2.5"/><circle cx="18" cy="12" r="2"/>',
    'thermometer':'<path d="M10 14V5.5a2 2 0 0 1 4 0V14a3.5 3.5 0 1 1-4 0z"/>',
    'clipboard': '<rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M9 4.5V3h6v1.5"/><path d="M8.5 10h7M8.5 13.5h7M8.5 17h4"/>',
    'calendar':  '<rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M3.5 9.5h17"/><path d="M8 3v4M16 3v4"/>',
    'clock':     '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'stock':     '<path d="M4 8.5 12 4.5l8 4v9l-8 4-8-4z"/><path d="M4 8.5l8 4 8-4"/><path d="M12 12.5v9"/>',
    'inbox':     '<path d="M4.5 13.5V19a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-5.5"/><path d="M4.5 13.5 7 5.5h10l2.5 8"/><path d="M4.5 13.5H9l1.5 2.5h3l1.5-2.5h4.5"/>',
    'alert':     '<path d="M12 4.5 3.5 19.5h17z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
    'info':      '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
    'file':      '<path d="M6 3.5h8l4.5 4.5v12.5H6z"/><path d="M14 3.5V8h4.5"/>',
    'chart':     '<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M7.5 16v-5M12 16V8M16.5 16v-3"/>',
    'dashboard': '<rect x="3.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.2"/>',
    'list':      '<rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M8.5 9h7M8.5 12.5h7M8.5 16h4"/>',
    'transfer':  '<path d="M4 8h13"/><path d="M13.5 4.5 17 8l-3.5 3.5"/><path d="M20 16H7"/><path d="M10.5 12.5 7 16l3.5 3.5"/>',
    'bed':       '<path d="M3.5 18.5v-9"/><path d="M3.5 14.5h17v4"/><path d="M8 11.5h12.5v3"/><circle cx="6.5" cy="9.5" r="1.8"/>',
    'home':      '<path d="M4 11 12 4.5l8 6.5"/><path d="M6 10v9.5h12V10"/><path d="M10 19.5v-5h4v5"/>',
    'globe':     '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.5 2.5 2.5 14.5 0 17"/><path d="M12 3.5c-2.5 2.5-2.5 14.5 0 17"/>',
    'bell':      '<path d="M6.5 16.5v-5a5.5 5.5 0 0 1 11 0v5l1.5 1.5H5z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>'
  };
  function svg(name, size) {
    var inner = PATHS[name];
    if (!inner) { console.warn('[Icons] unknown icon: ' + name); inner = PATHS.info; }
    var s = size ? ' width="' + size + '" height="' + size + '"' : '';
    return '<svg class="h-icon" viewBox="0 0 24 24"' + s + ' fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
  }
  function hydrate(root) {
    (root || document).querySelectorAll('[data-icon]').forEach(function (el) {
      if (el.dataset.hydrated) return;
      el.innerHTML = svg(el.dataset.icon);
      el.dataset.hydrated = '1';
    });
  }
  global.Icons = { svg: svg, hydrate: hydrate, names: function () { return Object.keys(PATHS); } };
  document.addEventListener('DOMContentLoaded', function () { hydrate(); });
})(window);
