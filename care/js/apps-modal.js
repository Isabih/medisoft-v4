/* Clinical Services modal for the PCIME topbar.
 *
 * The grid icon used to navigate away to the applications page. It now opens a
 * modal instead, so a nurse can jump between services without losing the page
 * they were on.
 *
 * The tiles are READ FROM applications1x.php at open time rather than listed
 * here. That page already decides which services exist, where each one goes and
 * how many patients are waiting (its own SQL count). Duplicating any of that
 * here would drift the moment someone adds a service. Nothing is written and no
 * endpoint was added: this is the same page the icon used to open, parsed
 * instead of navigated to.
 */
(function () {
    'use strict';

    var SRC   = '../applications1x.php';
    var btn   = document.getElementById('hzAppsBtn');
    var modal = document.getElementById('hzApps');
    var body  = document.getElementById('hzAppsBody');
    var note  = document.getElementById('hzAppsNote');
    if (!btn || !modal || !body) return;

    var lastFocus = null;
    var lastGoodHtml = '';

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    /* Icons are taken from the page itself. applications1x.php now prints each
       service's mark as inline SVG, so that page is the single definition of the
       icon set and this file keeps no copy to drift.

       Only the `d` attributes are read and re-emitted -- never the scraped <svg>
       node. A cloned node could carry event handlers or a nested <script>; a list
       of path strings cannot. */
    var GENERIC = 'M10 3.6v12.8M3.6 10h12.8';

    function iconFrom(card) {
        var paths = [].slice.call(card.querySelectorAll('svg path'))
            .map(function (p) { return p.getAttribute('d'); })
            .filter(function (d) { return d && /^[-\d\s.,MmLlHhVvCcSsQqTtAaZz]+$/.test(d); });
        if (!paths.length) paths = [GENERIC];
        return '<svg class="hz-apps-ico" viewBox="0 0 20 20" aria-hidden="true">' +
               paths.map(function (d) { return '<path d="' + esc(d) + '"/>'; }).join('') +
               '</svg>';
    }

    /* Only same-origin, same-folder relative links are accepted. The source page
       is ours, but a link is still the one thing in scraped markup that can send
       someone somewhere unexpected, so it is validated rather than trusted. */
    function safeHref(raw) {
        if (!raw) return null;
        try {
            var u = new URL(raw, new URL(SRC, window.location.href));
            if (u.origin !== window.location.origin) return null;
            if (u.protocol !== 'http:' && u.protocol !== 'https:') return null;
            return u.pathname + u.search;
        } catch (e) { return null; }
    }

    /* Reads the redesigned launcher (.hzl-card) and also the markup it replaced
       (.modern-service-card), so a rolled-back page still fills the modal. */
    function tilesFrom(doc) {
        var cards = [].slice.call(doc.querySelectorAll('a.hzl-card, a.modern-service-card'));
        return cards.map(function (a) {
            var title = a.querySelector('.hzl-name, .service-title');
            var desc  = a.querySelector('.hzl-desc, .service-description');
            var wait  = a.querySelector('.hzl-wait, .notification-badge');
            /* "3 waiting" on the new page, a bare "3" on the old one */
            var n = wait ? (wait.textContent.match(/\d+/) || [])[0] : null;
            return {
                href:  safeHref(a.getAttribute('href')),
                title: title ? title.textContent.trim() : '',
                desc:  desc ? desc.textContent.trim() : '',
                /* a tile with nobody waiting carries no pill at all -- that is an
                   absence, not a zero, so nothing is printed for it */
                waiting: n || null,
                icon: iconFrom(a)
            };
        }).filter(function (t) { return t.href && t.title; });
    }

    function render(tiles) {
        var here = window.location.pathname;
        lastGoodHtml = '<div class="hz-apps-grid">' + tiles.map(function (t) {
            /* the tile of the queue this page shows: same ?service= as the page, else the PCIME pages */
            var qs = (window.location.search.match(/[?&]service=(\d+)/) || [])[1];
            var mine = qs ? new RegExp('[?&]service=' + qs + '(\\D|$)').test(t.href) : (here.indexOf('/pcmi/') > -1 && /pcmi/i.test(t.href));
            return '<a class="hz-apps-tile' + (mine ? ' is-here' : '') + '" href="' + esc(t.href) + '">' +
                       '<span class="hz-apps-chip">' + t.icon +
                           (t.waiting ? '<b class="hz-apps-badge" title="' +
                               esc(t.waiting + ' waiting now') + '">' + esc(t.waiting) + '</b>' : '') +
                       '</span>' +
                       '<span class="hz-apps-name">' + esc(t.title) + '</span>' +
                       '<span class="hz-apps-desc">' + esc(t.desc) + '</span>' +
                   '</a>';
        }).join('') + '</div>';
        body.innerHTML = lastGoodHtml;
        if (note) note.textContent = tiles.length + ' clinical services · counts as of ' +
            new Date().toTimeString().slice(0, 5);
    }

    function fail(msg) {
        /* Keep the last good grid on screen if there is one -- a blank panel reads
           as "there are no services", which is a different and wrong statement. */
        if (lastGoodHtml) {
            body.innerHTML = lastGoodHtml;
            if (note) note.textContent = msg + ' Showing the previous list.';
        } else {
            body.innerHTML = '<div class="hz-apps-msg is-err">' + esc(msg) +
                '</div>';
            if (note) note.textContent = '';
        }
    }

    function load() {
        if (!lastGoodHtml) body.innerHTML = '<div class="hz-apps-msg">Loading the clinical services&hellip;</div>';
        if (note) note.textContent = 'Refreshing…';
        return fetch(SRC, { credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('http ' + r.status);
                return r.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var tiles = tilesFrom(doc);
                if (!tiles.length) {
                    /* Most likely the session has lapsed and we were handed the
                       login page. Say that rather than showing an empty grid. */
                    throw new Error('empty');
                }
                render(tiles);
            })
            .catch(function (e) {
                fail(e && e.message === 'empty'
                    ? 'The clinical services list came back empty — your session may have ended. Open the full page to check.'
                    : 'The clinical services list could not be loaded.');
            });
    }

    function open() {
        /* fall back to the trigger: a keyboard or scripted open can leave
           document.activeElement on <body>, and returning focus there would
           drop the keyboard user at the top of the page */
        lastFocus = (document.activeElement && document.activeElement !== document.body)
            ? document.activeElement : btn;
        modal.hidden = false;
        document.body.classList.add('hz-apps-open');
        var first = modal.querySelector('[data-apps-close]');
        if (first) first.focus();
        load();
    }

    function close() {
        modal.hidden = true;
        document.body.classList.remove('hz-apps-open');
        if (note) note.textContent = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    btn.addEventListener('click', function (e) {
        /* let the browser handle the ways a person deliberately asks for a new tab */
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        open();
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-apps-close]')) close();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) close();
    });
})();
