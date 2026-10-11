/**
 * billing/js/rapid-entry-popups.js
 *
 * Rapid Entry: the FACTURE and IREMBO tabs open as popups instead of tab
 * panes. Presentation only.
 *
 * What stays exactly as it was:
 *   - The content. Facture is still detail/sections/bill.php and Irembo is
 *     still detail/sections/irembo.php, in the SAME <iframe id="nav-facture">
 *     / <iframe id="nav-irembo"> elements app/views/manage_reception.php
 *     renders, with the same src (client, date, insurance, service, cat).
 *     PAYER / PRINT / Irembo pay all run inside those pages, untouched.
 *   - The tab buttons (#nav-facture-tab / #nav-irembo-tab) and every click
 *     listener already on them - manage_reception.php's own "reload the
 *     iframe on click" and manage_orders_details.js's handler still fire.
 *
 * What changes:
 *   - On load the two iframes are moved from the tab strip's .tab-content
 *     into the #hzBlFactureModal / #hzBlIremboModal shells in
 *     billing/details.php (moving an iframe reloads it; both pages only read
 *     on load - their writes happen on their own buttons).
 *   - The two buttons drop data-bs-toggle="tab" (so Bootstrap no longer
 *     switches the strip to an empty pane) and get data-modal-open, which
 *     reception/js/reception-modals.js - Reception's modal controller, the
 *     same one its own popups use - turns into open / close / Escape /
 *     backdrop-click, focus restore and the body scroll lock.
 *
 * manage_reception.php itself is not edited: the legacy medisoft/reception.php
 * prototype includes it too and keeps its tabs.
 */
(function () {
  'use strict';

  var PAIRS = [
    { tab: 'nav-facture-tab', frame: 'nav-facture', modal: 'hzBlFactureModal' },
    { tab: 'nav-irembo-tab', frame: 'nav-irembo', modal: 'hzBlIremboModal' }
  ];

  function setUp(p) {
    var tab = document.getElementById(p.tab);
    var frame = document.getElementById(p.frame);
    var modal = document.getElementById(p.modal);
    var slot = modal && modal.querySelector('[data-hz-frame="' + p.frame + '"]');
    if (!tab || !frame || !slot) return;

    // the iframe leaves the tab strip: no longer a Bootstrap tab pane
    frame.classList.remove('tab-pane', 'fade', 'show', 'active', 'my-2');
    frame.removeAttribute('role');
    frame.removeAttribute('aria-labelledby');
    frame.setAttribute('title', tab.textContent.trim());
    slot.appendChild(frame);

    // the button now opens the popup (reception-modals.js handles the rest)
    tab.removeAttribute('data-bs-toggle');
    tab.removeAttribute('data-bs-target');
    tab.removeAttribute('role');
    tab.removeAttribute('aria-selected');
    tab.setAttribute('aria-controls', p.modal);
    tab.setAttribute('aria-haspopup', 'dialog');
    tab.setAttribute('data-modal-open', '#' + p.modal);
    tab.classList.add('hz-bl-popup-tab');

    /* Escape pressed while the focus is inside the iframe never reaches this
       document, so the iframe's own keydown forwards it to the same close
       button. Same origin (detail/sections/*), re-attached on every reload. */
    frame.addEventListener('load', function () {
      try {
        frame.contentWindow.document.addEventListener('keydown', function (e) {
          if (e.key !== 'Escape' && e.key !== 'Esc') return;
          var x = modal.querySelector('[data-modal-close]');
          if (!modal.hidden && x) x.click();
        });
      } catch (err) { /* not reachable: the x button and backdrop still close it */ }
    });
  }

  function init() { PAIRS.forEach(setUp); }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
