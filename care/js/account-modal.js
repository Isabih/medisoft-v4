/* "My Account" popup for the topbar user badge.
 *
 * The badge (care/sections/navbar.php's a.hz-user, id="hzAcctBtn") used to
 * navigate away to care/myaccount.php. Request: "Display the profile in pop
 * up" - it now opens a modal instead, so staff can check or update their
 * account without losing whatever page they were on.
 *
 * The modal's body is a plain <iframe>, not a fragment fetched and spliced
 * into this page the way js/apps-modal.js builds the services grid. That
 * matters here specifically because myaccount.php's HTML contains real
 * <form>s posting to a relative api/save_myaccount.php, and links to a
 * relative change-password.php: splice that markup into THIS page's DOM and
 * every one of those relative paths would resolve against THIS page's URL
 * instead of myaccount.php's, silently posting to (or linking to) the wrong
 * place. An iframe has its own document with its own base URL, so nothing
 * needs to be parsed or rewritten and nothing can quietly drift.
 *
 * The iframe's src is the badge's own href (already built server-side from
 * $hz_shell/$hz_pcmi, so it is correct whether this navbar renders from
 * care/, opd/, pcmi/, cpn/, etc.) plus "?embed=1". embed=1 tells
 * myaccount.php/change-password.php to skip their own sidebar/topbar include
 * (this modal already frames the content, so a second nested copy of the
 * whole HEARTS shell would just waste space) - see the $hz_embed comments in
 * those two files and in api/save_myaccount.php.
 */
(function () {
    'use strict';

    var btn   = document.getElementById('hzAcctBtn');
    var modal = document.getElementById('hzAcctModal');
    var frame = document.getElementById('hzAcctFrame');
    var msg   = document.getElementById('hzAcctMsg');
    if (!btn || !modal || !frame) return;

    var base = btn.getAttribute('href') || '';
    var lastFocus = null;
    var loaded = false;

    function frameUrl() {
        // Cache-bust on every open, so a reopen always reflects the current
        // DB state (a save made a moment ago, or an admin edit elsewhere)
        // rather than whatever the iframe happened to load last time.
        var sep = base.indexOf('?') > -1 ? '&' : '?';
        return base + sep + 'embed=1&_=' + Date.now();
    }

    function showMsg(text, isErr) {
        if (!msg) return;
        msg.hidden = false;
        msg.textContent = text;
        msg.classList.toggle('is-err', !!isErr);
    }

    function hideMsg() {
        if (msg) msg.hidden = true;
    }

    function open() {
        // Fall back to the trigger itself: a keyboard or scripted open can
        // leave document.activeElement on <body>, and returning focus there
        // on close would drop a keyboard user at the top of the page.
        lastFocus = (document.activeElement && document.activeElement !== document.body)
            ? document.activeElement : btn;
        showMsg('Loading your account…', false);
        modal.hidden = false;
        document.body.classList.add('hz-acctmodal-open');
        var closeBtn = modal.querySelector('[data-acct-close]');
        if (closeBtn) closeBtn.focus();
        loaded = false;
        frame.src = frameUrl();
    }

    function close() {
        modal.hidden = true;
        document.body.classList.remove('hz-acctmodal-open');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    frame.addEventListener('load', function () {
        loaded = true;
        hideMsg();
    });

    // A same-origin iframe that fails to load (network hiccup, DB error
    // page, etc.) does not always fire a DOM "error" event, so this is a
    // best-effort fallback rather than the only signal - the load handler
    // above is what normally clears the loading message.
    frame.addEventListener('error', function () {
        if (!loaded) showMsg('Your account could not be loaded.', true);
    });

    btn.addEventListener('click', function (e) {
        // Let the browser handle the ways a person deliberately asks for a
        // new tab/window instead of the popup.
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        open();
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-acct-close]')) close();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) close();
    });
})();
