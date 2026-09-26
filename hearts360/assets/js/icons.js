/* =============================================================================
   icons.js — the one icon set
   -----------------------------------------------------------------------------
   House style, taken from the sidebar nav icons that were already here:

       viewBox="0 0 24 24"   fill: none   stroke: currentColor
       stroke-width: 1.9     linecap/linejoin: round

   Everything inherits colour from `currentColor`, so an icon takes the colour
   of the button or chip it sits in and needs no per-context styling.

   Two ways to use it:

     1. JS-rendered markup — `H360Icons.svg('save')` returns an <svg> string:
            html += '<button class="btn">' + H360Icons.svg('save') + ' Save</button>';

     2. Static markup — write a placeholder and let the hydrator fill it:
            <span class="h-icon" data-icon="save"></span>
        `H360Icons.hydrate(root)` runs on DOMContentLoaded and can be called
        again after you inject DOM.

   Static markup in index.html inlines its SVGs directly rather than using the
   placeholder, so close buttons and carets still render if this script fails
   to load. Keep the two in step: the definitions here are the reference.
   ----------------------------------------------------------------------------- */

(function (global) {
  'use strict';

  /* Inner markup only — the <svg> wrapper is added by svg() below. */
  var PATHS = {
    /* ---- direction & affordance ---- */
    'chevron-left':  '<path d="M14.5 6 9 12l5.5 6"/>',
    'chevron-right': '<path d="M9.5 6 15 12l-5.5 6"/>',
    'chevron-down':  '<path d="M6 9.5 12 15l6-5.5"/>',
    'arrow-right':   '<path d="M4.5 12h14"/><path d="M13 6.5 18.5 12 13 17.5"/>',
    'sort':          '<path d="M8 9.5 11 6l3 3.5"/><path d="M8 14.5 11 18l3-3.5"/>',
    'external':      '<path d="M13.5 4.5H19.5V10.5"/><path d="M19.5 4.5 11 13"/><path d="M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/>',

    /* ---- actions ---- */
    'save':     '<path d="M5 4.5h11L19.5 8v11.5a1 1 0 0 1-1 1h-13a1 1 0 0 1-1-1v-14a1 1 0 0 1 1-1Z"/><path d="M8 4.5v5h7v-5"/><path d="M8 20.5v-6h8v6"/>',
    'print':    '<path d="M7 9V4.5h10V9"/><path d="M7 17.5H5.5A1.5 1.5 0 0 1 4 16V11a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v5a1.5 1.5 0 0 1-1.5 1.5H17"/><rect x="7" y="14.5" width="10" height="5.5" rx="1"/>',
    'download': '<path d="M12 4.5v10"/><path d="M8 11l4 4 4-4"/><path d="M4.5 17.5v1a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-1"/>',
    'refresh':  '<path d="M20 8.5a8 8 0 1 0 1 7"/><path d="M20 4.5v4h-4"/>',
    'plus':     '<path d="M12 5.5v13"/><path d="M5.5 12h13"/>',
    'send':     '<path d="M20 4 3.5 10.2l6.6 2.6"/><path d="M20 4l-2.6 16-7.3-7.2"/><path d="M20 4 10.1 12.8"/>',
    'trash':    '<path d="M4.5 7h15"/><path d="M9.5 7V5.2a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1V7"/><path d="M6.5 7l.9 12a1.5 1.5 0 0 0 1.5 1.4h6.2a1.5 1.5 0 0 0 1.5-1.4L17.5 7"/><path d="M10.5 11v6"/><path d="M13.5 11v6"/>',
    'edit':     '<path d="M16.2 4.3a1.9 1.9 0 0 1 2.7 2.7L8.6 17.3l-3.6 1 1-3.6Z"/><path d="M14.5 6.2l3.3 3.3"/>',
    'search':   '<circle cx="10.8" cy="10.8" r="6.3"/><path d="M15.4 15.4 20 20"/>',
    'check':    '<path d="M5 12.5 10 17.5 19 6.5"/>',
    'close':    '<path d="M6.5 6.5 17.5 17.5"/><path d="M17.5 6.5 6.5 17.5"/>',
    'filter':   '<path d="M4.5 5.5h15l-5.8 6.9v5.8L10.3 20v-7.6Z"/>',

    /* ---- contact & outreach ---- */
    'phone':    '<path d="M20 16.4v2.4a1.6 1.6 0 0 1-1.8 1.6 16 16 0 0 1-7-2.5 15.7 15.7 0 0 1-4.8-4.8 16 16 0 0 1-2.5-7A1.6 1.6 0 0 1 5.5 4.5H8a1.6 1.6 0 0 1 1.6 1.4c.1.8.3 1.6.6 2.3a1.6 1.6 0 0 1-.4 1.7l-1 1a12.8 12.8 0 0 0 4.8 4.8l1-1a1.6 1.6 0 0 1 1.7-.4c.7.3 1.5.5 2.3.6a1.6 1.6 0 0 1 1.4 1.5Z"/>',
    'message':  '<path d="M20 13.5a2 2 0 0 1-2 2H8l-4 3.5v-13a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2Z"/>',
    'user-plus':'<path d="M15 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"/><circle cx="9" cy="7.5" r="3.2"/><path d="M18.5 8v5"/><path d="M16 10.5h5"/>',
    'users':    '<path d="M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"/><circle cx="9.5" cy="7.5" r="3.2"/><path d="M21 20v-1.2a3.3 3.3 0 0 0-2.6-3.2"/><path d="M16.8 4.8a3.1 3.1 0 0 1 0 5.4"/>',
    'user-x':   '<path d="M15 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"/><circle cx="9" cy="7.5" r="3.2"/><path d="M16.5 8.5 21 13"/><path d="M21 8.5 16.5 13"/>',

    /* ---- clinical ---- */
    'pill':     '<path d="M9.4 4.9a4.8 4.8 0 0 1 6.8 6.8l-4.5 4.5a4.8 4.8 0 0 1-6.8-6.8Z"/><path d="M7.6 6.7l6.8 6.8"/>',
    'flask':    '<path d="M10 4.5v5.2L5.2 17a1.6 1.6 0 0 0 1.4 2.5h10.8A1.6 1.6 0 0 0 18.8 17L14 9.7V4.5"/><path d="M9 4.5h6"/><path d="M7.6 14h8.8"/>',
    'heart':    '<path d="M20 9.2c0 4-8 10.3-8 10.3S4 13.2 4 9.2a4.2 4.2 0 0 1 8-1.8 4.2 4.2 0 0 1 8 1.8Z"/>',
    'activity': '<path d="M3.5 12.5h4L10 6l4 12 2.5-5.5h4"/>',
    'clipboard':'<rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M9 4.5v-1h6v1"/><path d="M8.5 10h7"/><path d="M8.5 14h5"/>',
    'calendar': '<rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M3.5 10h17"/>',
    'stock':    '<path d="M4.5 8.2 12 4l7.5 4.2v8.6L12 21l-7.5-4.2Z"/><path d="M12 21v-8.6"/><path d="M4.8 8.4 12 12.4l7.2-4"/>',

    /* ---- states ---- */
    'inbox':    '<path d="M4 13.5h4l1.5 2.5h5L16 13.5h4"/><path d="M5.7 5.3 4 13.5v4a1.5 1.5 0 0 0 1.5 1.5h13a1.5 1.5 0 0 0 1.5-1.5v-4l-1.7-8.2a1.5 1.5 0 0 0-1.5-1.1H7.2a1.5 1.5 0 0 0-1.5 1.1Z"/>',
    'alert':    '<path d="M10.7 4.6 3.4 17a1.5 1.5 0 0 0 1.3 2.3h14.6a1.5 1.5 0 0 0 1.3-2.3L13.3 4.6a1.5 1.5 0 0 0-2.6 0Z"/><path d="M12 9.5v4"/><path d="M12 16.8h.01"/>',
    'info':     '<circle cx="12" cy="12" r="8.2"/><path d="M12 11.5v5"/><path d="M12 8.2h.01"/>',
    'file':     '<path d="M14 3.5H7a1.5 1.5 0 0 0-1.5 1.5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8Z"/><path d="M14 3.5V8h4.5"/><path d="M8.5 12.5h7"/><path d="M8.5 16h5"/>'
  };

  function svg(name, opts) {
    var inner = PATHS[name];
    if (!inner) { return ''; }            // unknown name renders nothing, never "undefined"
    opts = opts || {};
    var size = opts.size || 16;
    var cls = 'h-icon' + (opts.className ? ' ' + opts.className : '');
    return '<svg class="' + cls + '" viewBox="0 0 24 24" width="' + size + '" height="' + size +
           '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"' +
           ' stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
  }

  /* Fill every <... data-icon="name"> under `root` that is not already filled.
     Safe to call repeatedly: an element keeps its icon once hydrated. */
  function hydrate(root) {
    var scope = root || document;
    var nodes = scope.querySelectorAll('[data-icon]:not([data-icon-done])');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      var markup = svg(el.getAttribute('data-icon'), { size: el.getAttribute('data-icon-size') || 16 });
      if (!markup) { continue; }
      el.innerHTML = markup;
      el.setAttribute('data-icon-done', '1');
    }
  }

  global.H360Icons = { svg: svg, hydrate: hydrate, names: Object.keys(PATHS) };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { hydrate(); });
  } else {
    hydrate();
  }
}(window));
