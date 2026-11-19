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
 *   - On every load, a screen-only stylesheet (theme() below) gives both
 *     pages the Medisoft page background and button recipe - look only.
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

    // Keep the legacy Irembo iframe for existing Billing scripts.
    // Display cashier payment review in a separate iframe.
    if (p.frame === 'nav-irembo') {
      var reviewFrame = document.createElement('iframe');
      reviewFrame.id = 'hzBlCashierReviewFrame';
      reviewFrame.title = 'Patient payment options and receipt history';
      reviewFrame.style.cssText =
        'display:none;width:100%;height:72vh;min-height:540px;' +
        'border:0;background:#f3f6fa;border-radius:10px;';

      slot.appendChild(reviewFrame);

      tab.addEventListener('click', function () {
        // Run after existing Billing click listeners update their iframe.
        window.setTimeout(function () {
          var original = new URL(frame.src, window.location.href);
          var current = new URL(window.location.href);

          var frameClient = original.searchParams.get('code') ||
                            original.searchParams.get('client_id');

          var pageClient = current.searchParams.get('client_id');
          var clientId = frameClient || pageClient;

          var visitDate = original.searchParams.get('date') ||
                          current.searchParams.get('date');

          var validClient = /^[1-9][0-9]*$/.test(clientId || '');
          var validDate = /^\d{4}-\d{2}-\d{2}$/.test(visitDate || '');

          if (
            !validClient ||
            !validDate ||
            (frameClient && pageClient && frameClient !== pageClient)
          ) {
            reviewFrame.style.display = 'none';
            frame.style.display = 'none';

            var message = slot.querySelector('.cashier-modal-error');

            if (!message) {
              message = document.createElement('p');
              message.className = 'cashier-modal-error';
              message.style.cssText =
                'padding:24px;color:#b42318;background:#fff;';
              slot.appendChild(message);
            }

            message.textContent =
              'Cannot identify the selected patient or visit. ' +
              'Close this window and reopen the patient Billing page.';
            message.style.display = 'block';
            return;
          }

          var oldMessage = slot.querySelector('.cashier-modal-error');
          if (oldMessage) oldMessage.style.display = 'none';

          var target = new URL(
            '../cashiers/payment-review.php',
            window.location.href
          );

          target.searchParams.set('client_id', clientId);
          target.searchParams.set('date', visitDate);
          target.searchParams.set('embed', '1');

          frame.style.display = 'none';
          reviewFrame.style.display = 'block';

          // Avoid unnecessary reloads when reopening the same visit.
          if (reviewFrame.src !== target.href) {
            reviewFrame.src = target.href;
          }
        }, 0);
      });
    }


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
      try { theme(frame.contentWindow.document); } catch (err) { /* look only */ }
      try {
        frame.contentWindow.document.addEventListener('keydown', function (e) {
          if (e.key !== 'Escape' && e.key !== 'Esc') return;
          var x = modal.querySelector('[data-modal-close]');
          if (!modal.hidden && x) x.click();
        });
      } catch (err) { /* not reachable: the x button and backdrop still close it */ }
    });
  }

  /* Screen-only look of the two pages inside the popups, so Facture and
     Irembo sit on the same surface with the same buttons as the rest of
     Medisoft (docs/MEDISOFT_DESIGN_SYSTEM.md: --hz-bg page, §3.6 buttons -
     the iframes do not load care/css/hearts.css, so its token values are
     written out). Only colours, type and shape of #payerBtn / #printBtn:
     no position, no display (manage_orders_bill.js still decides which
     button shows), and nothing inside @media print, so the printed receipt
     is unchanged. detail/sections/bill.php and irembo.php are not edited. */
  var FRAME_CSS = '@media screen {' +
    'html, body { background: #F5F7FA !important; }' +
    '#payerBtn, #printBtn { font-family: "Segoe UI", system-ui, -apple-system, Roboto, sans-serif !important;' +
    ' font-size: 13px !important; font-weight: 600 !important; line-height: 1.2 !important; letter-spacing: 0 !important;' +
    ' padding: 7px 12px !important; border-radius: 8px !important; box-shadow: none !important; cursor: pointer;' +
    ' transition: background .12s, border-color .12s, color .12s; }' +
    '#payerBtn { background: #2C7BE5 !important; border: 1px solid #2C7BE5 !important; color: #fff !important; }' +
    '#payerBtn:hover { background: #1B5DB8 !important; border-color: #1B5DB8 !important; }' +
    '#printBtn { background: #fff !important; border: 1px solid #E4E7EC !important; color: #1F2A37 !important; }' +
    '#printBtn:hover { background: #F1F3F6 !important; }' +
    '#payerBtn:focus-visible, #printBtn:focus-visible { outline: 2px solid #2C7BE5; outline-offset: 2px; }' +
    '#payerBtn:disabled, #printBtn:disabled { opacity: .45; cursor: default; }' +
    '}';
  function theme(doc) {
    if (!doc || !doc.head || doc.getElementById('hzBlFrameTheme')) return;
    var st = doc.createElement('style');
    st.id = 'hzBlFrameTheme';
    st.textContent = FRAME_CSS;
    doc.head.appendChild(st);
  }

  function init() { PAIRS.forEach(setUp); }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
