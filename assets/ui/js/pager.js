/* =============================================================================
   pager.js — page size + page buttons for the cashier report tables (window.Pager)
   -----------------------------------------------------------------------------
   Rebuilt 2026-10-11 from how journal/*.php call it (the original kit file was
   missing). Markup uses the kit classes .pagination · .page-size · .pager.

     var pager = Pager.create(el, { sizes: [15, 25, 50, 100, 0], size: 15,
                                    storeKey: 'debts.rows', onChange: render,
                                    scrollTo: '.tbl-wrap' });
     var pg = pager.slice(total);      // draws the bar → { from, to, offset, page, pages, size }
     list.slice(pg.from, pg.to) …      // rows of the current page; pg.offset + k + 1 = row number
     pager.reset();                    // back to page 1 (call before re-rendering after a filter)
     pager.all(true | false);          // show everything while printing, then restore
     pager.state() → { size, page }    pager.go(page)

   size 0 = "All". The chosen size is remembered per storeKey (localStorage, optional).
   ============================================================================= */
(function (global) {
  'use strict';
  var KEY = 'pager:';
  function recall(k) { try { return localStorage.getItem(KEY + k); } catch (e) { return null; } }
  function store(k, v) { try { localStorage.setItem(KEY + k, v); } catch (e) {} }

  function create(el, o) {
    o = o || {};
    var sizes = o.sizes && o.sizes.length ? o.sizes.slice() : [15, 25, 50, 100, 0];
    var size = o.size != null ? o.size : sizes[0];
    if (o.storeKey) { var s = recall(o.storeKey); if (s !== null && sizes.indexOf(+s) > -1) size = +s; }
    var page = 1, total = 0, printAll = false;

    function eff() { return printAll ? 0 : size; }
    function pagesOf(n) { var z = eff(); return z ? Math.max(1, Math.ceil(n / z)) : 1; }
    function changed() { if (typeof o.onChange === 'function') o.onChange(); }
    function esc(x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    function draw(n) {
      if (!el) return;
      var z = eff(), pages = pagesOf(n), minSize = Math.min.apply(null, sizes.filter(function (x) { return x > 0; }).concat([Infinity]));
      if (!n || printAll || n <= minSize) { el.innerHTML = ''; el.classList.remove('pagination'); el.hidden = true; return; }   // nothing to page through
      el.hidden = false; el.classList.add('pagination');
      var from = z ? (page - 1) * z + 1 : 1, to = z ? Math.min(n, page * z) : n, btns = '', last = 0;
      if (z && pages > 1) {
        for (var p = 1; p <= pages; p++) {
          if (pages > 7 && p !== 1 && p !== pages && Math.abs(p - page) > 1) continue;
          if (last && p - last > 1) btns += '<span class="gap">…</span>';
          btns += '<button type="button" data-page="' + p + '"' + (p === page ? ' class="active" aria-current="page"' : '') + '>' + p + '</button>'; last = p;
        }
        btns = '<div class="pager"><button type="button" data-page="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + ' aria-label="Previous page">‹</button>' + btns +
               '<button type="button" data-page="' + (page + 1) + '"' + (page === pages ? ' disabled' : '') + ' aria-label="Next page">›</button></div>';
      }
      var opts = sizes.map(function (x) { return '<option value="' + x + '"' + (x === size ? ' selected' : '') + '>' + (x ? x : 'All') + '</option>'; }).join('');
      el.innerHTML = '<span>Showing <b>' + from + '–' + to + '</b> of <b>' + n + '</b></span>' +
        '<label class="page-size">Rows <select aria-label="Rows per page">' + opts + '</select></label>' + btns;
    }

    if (el) {
      el.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('button[data-page]'); if (!b || b.disabled) return;
        var p = +b.dataset.page; if (!(p >= 1)) return;
        page = p; changed();
        if (o.scrollTo) { var t = document.querySelector(o.scrollTo); if (t && t.scrollIntoView) t.scrollIntoView({ block: 'nearest' }); }
      });
      el.addEventListener('change', function (e) {
        if (!e.target.matches || !e.target.matches('.page-size select')) return;
        size = +e.target.value; page = 1; if (o.storeKey) store(o.storeKey, size); changed();
      });
      el.addEventListener('keydown', function (e) {
        var pages = pagesOf(total);
        if (e.key === 'ArrowLeft' && page > 1) { page--; changed(); }
        else if (e.key === 'ArrowRight' && page < pages) { page++; changed(); }
      });
    }

    return {
      slice: function (n) {
        total = n || 0;
        var z = eff(), pages = pagesOf(total);
        if (page > pages) page = pages;
        if (page < 1) page = 1;
        draw(total);
        var from = z ? (page - 1) * z : 0, to = z ? Math.min(total, from + z) : total;
        return { from: from, to: to, offset: from, page: page, pages: pages, size: z };
      },
      reset: function () { page = 1; },
      all: function (on) { printAll = !!on; if (on) page = 1; },
      go: function (p) { page = Math.max(1, +p || 1); },
      state: function () { return { size: eff(), page: page }; }
    };
  }
  global.Pager = { create: create };
})(window);
