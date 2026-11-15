/* js/ms-account-popup.js - "My Account" popup for the top-bar user chip of the standalone modules (15 Nov 2026).
 *
 * The same page the HEARTS / OPD badge opens (care/myaccount.php?embed=1: profile, password, security questions),
 * shown in a modal iframe so staff keep the screen they are on. Used by the static module pages (hts, prep, pep,
 * disco, kpop, vmmc); the chip is the module's `.user-chip` (avatar + name/role). The Logout button inside the
 * chip keeps working. The account page is a plain <iframe>, so its own relative form posts keep resolving
 * against its own URL (same reason as care/js/account-modal.js). */
(function () {
    'use strict';
    var me = document.currentScript;
    var src = (me && me.getAttribute('data-src')) || '../care/myaccount.php';
    var chip = document.querySelector('.user-chip');
    if (!chip || window.__msAcct) return;
    window.__msAcct = true;

    var css = document.createElement('style');
    css.textContent =
        '.ms-acct-hit{cursor:pointer}.ms-acct-hit:hover{opacity:.88}' +
        '.ms-acct{position:fixed;inset:0;z-index:100000;background:rgba(15,23,42,.55);display:none;align-items:center;justify-content:center;padding:20px}' +
        '.ms-acct.open{display:flex}' +
        '.ms-acct-box{background:#fff;border-radius:12px;width:min(760px,100%);height:min(640px,92vh);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.35)}' +
        '.ms-acct-head{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;background:#1B3B6F;color:#fff}' +
        '.ms-acct-head h3{margin:0;font-size:15px;font-weight:700}.ms-acct-head p{margin:2px 0 0;font-size:12px;opacity:.75}' +
        '.ms-acct-x{appearance:none;border:0;background:transparent;color:#fff;font-size:26px;line-height:1;cursor:pointer;padding:0 4px}' +
        '.ms-acct iframe{flex:1;width:100%;border:0;background:#fff}';
    document.head.appendChild(css);

    var modal = document.createElement('div');
    modal.className = 'ms-acct';
    modal.innerHTML =
        '<div class="ms-acct-box" role="dialog" aria-modal="true" aria-label="My account">' +
        '<div class="ms-acct-head"><div><h3>My account</h3><p>Profile, password and security questions.</p></div>' +
        '<button type="button" class="ms-acct-x" aria-label="Close">&times;</button></div>' +
        '<iframe title="My account"></iframe></div>';
    document.body.appendChild(modal);
    var frame = modal.querySelector('iframe');

    function open() {
        frame.src = src + (src.indexOf('?') < 0 ? '?' : '&') + 'embed=1&_=' + Date.now();
        modal.classList.add('open');
    }
    function close() {
        modal.classList.remove('open');
        frame.removeAttribute('src');
    }
    chip.querySelectorAll('.avatar, .avatar + div').forEach(function (el) {
        el.classList.add('ms-acct-hit');
        el.setAttribute('title', 'My account');
        el.addEventListener('click', open);
    });
    modal.querySelector('.ms-acct-x').addEventListener('click', close);
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });
})();
