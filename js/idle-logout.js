/* js/idle-logout.js - sign out after 15 minutes without activity (13 Nov 2026).
 *
 * Added to every signed-in HTML page by config/idle_timeout.php (just before </body>). Watches the mouse, keyboard,
 * scroll and touch; the last moment of activity is shared by every open Medisoft tab and frame through localStorage,
 * so working in one tab keeps the others signed in. While the user is active it tells the server "still here" at most
 * once a minute (idle_ping.php), because the server also ends sessions that make no request for 15 minutes. After
 * 15 idle minutes the whole window goes to logout.php, even when no request is being made (a worklist left open).
 * Background refreshes of a page do not count as activity. */
(function () {
    'use strict';
    var me = document.currentScript;
    if (!me || window.__msIdle) return;
    window.__msIdle = true;

    var LIMIT = (parseInt(me.getAttribute('data-minutes'), 10) || 15) * 60000;
    var LOGOUT = me.getAttribute('data-logout') || 'logout.php?idle=1';
    var PING = me.getAttribute('data-ping') || 'idle_ping.php';
    var KEY = 'ms_last_activity';
    var PING_EVERY = 60000;
    var lastPing = 0, lastMark = 0, leaving = false;

    function now() { return Date.now(); }
    function read() {
        var v = 0;
        try { v = parseInt(window.localStorage.getItem(KEY), 10) || 0; } catch (e) { /* storage blocked */ }
        return Math.max(v, window.__msLast || 0);
    }
    function write(t) {
        window.__msLast = t;
        try { window.localStorage.setItem(KEY, String(t)); } catch (e) { /* storage blocked: this tab still works alone */ }
    }

    /* a page the server just served because the user navigated there counts as activity;
       a page that reloaded itself does not (it keeps whatever moment was already known) */
    if (me.getAttribute('data-fresh') === '1' || !read()) write(now());

    function ping(t) {
        lastPing = t;
        try {
            fetch(PING, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'idle-ping' } })
                .then(function (r) { if (r.status === 401) leave(); })
                .catch(function () { /* offline: the idle check below still runs */ });
        } catch (e) { /* very old browser: no ping, the page requests keep the session */ }
    }
    function activity() {
        var t = now();
        if (t - lastMark < 1000) return;           // at most once a second
        lastMark = t;
        write(t);
        if (t - lastPing >= PING_EVERY) ping(t);
    }
    function leave() {
        if (leaving) return;
        leaving = true;
        try { (window.top || window).location.href = LOGOUT; } catch (e) { window.location.href = LOGOUT; }
    }
    function check() {
        if (now() - read() >= LIMIT) leave();
    }

    ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'pointerdown', 'click'].forEach(function (ev) {
        window.addEventListener(ev, activity, { passive: true, capture: true });
    });
    window.addEventListener('scroll', activity, { passive: true, capture: true });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
    window.addEventListener('pageshow', check);
    window.addEventListener('focus', check);
    window.setInterval(check, 15000);
    check();
})();
