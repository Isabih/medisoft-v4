/**
 * reception/js/reception-modals.js
 *
 * Generic controller for Reception's .hz-modal overlays (Add New Patient,
 * Insurance cards, Get New Service, NCDS, ANC, Triage, Update UPID).
 *
 * Deliberately independent of Bootstrap/jQuery: this page loads two
 * different Bootstrap JS versions (a Bootstrap 4 build early in <head> and
 * a Bootstrap 5 bundle at the end of <body>) for reasons unrelated to these
 * modals, and both watch the same .modal/.show/.modal-backdrop classes -
 * that conflict is what made the previous Bootstrap-modal-based popups
 * unreliable. This mirrors care/js/apps-modal.js and care/js/account-modal.js
 * instead: a plain hidden-attribute + body-class toggle, with the same
 * focus save/restore and Escape/backdrop-close behavior those use, so
 * Reception's modals behave exactly like the rest of Medisoft's.
 *
 * Markup contract:
 *   <button data-modal-open="#someModal">...</button>
 *   <div class="hz-modal" id="someModal" hidden role="dialog" aria-modal="true">
 *     <div class="hz-modal-box">
 *       <div class="hz-modal-head"><h2>Title</h2><button data-modal-close class="hz-modal-x">&times;</button></div>
 *       <div class="hz-modal-body">...</div>
 *     </div>
 *   </div>
 */
(function () {
  'use strict';

  function openModal(modal) {
    if (!modal || !modal.hidden) return;
    modal.__hzLastFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('hz-modal-open');
    var focusTarget = modal.querySelector('[data-modal-close]') || modal.querySelector('.hz-modal-box');
    if (focusTarget && typeof focusTarget.focus === 'function') focusTarget.focus();
  }

  function anyModalOpen() {
    return !!document.querySelector('.hz-modal:not([hidden])');
  }

  function closeModal(modal) {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    if (!anyModalOpen()) {
      document.body.classList.remove('hz-modal-open');
    }
    var lastFocus = modal.__hzLastFocus;
    // A keyboard or scripted open can leave document.activeElement on body;
    // don't try to restore focus to that.
    if (lastFocus && lastFocus !== document.body && typeof lastFocus.focus === 'function') {
      lastFocus.focus();
    }
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      // Let ctrl/cmd/shift/alt-click and non-primary-button clicks behave
      // normally instead of hijacking them into an open.
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      e.preventDefault();
      var modal = document.querySelector(opener.getAttribute('data-modal-open'));
      openModal(modal);
      return;
    }

    var closer = e.target.closest('[data-modal-close]');
    if (closer) {
      e.preventDefault();
      closeModal(closer.closest('.hz-modal'));
      return;
    }

    // Backdrop click: only when the click lands on the overlay itself, not
    // on anything inside .hz-modal-box (so clicking inside the modal's
    // content never closes it).
    if (e.target.classList && e.target.classList.contains('hz-modal')) {
      closeModal(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' && e.key !== 'Esc') return;
    // A Bootstrap dialog (e.g. the client signature) open on top of a popup
    // takes this Escape itself; closing the popup underneath too would drop
    // both layers at once. Bootstrap handles the key on the dialog and drops
    // .show before it bubbles here, so also check the key came from inside a
    // dialog and body.modal-open (kept until Bootstrap finishes hiding).
    if ((e.target && e.target.closest && e.target.closest('.modal')) ||
        document.body.classList.contains('modal-open') ||
        document.querySelector('.modal.show')) return;
    var open = document.querySelector('.hz-modal:not([hidden])');
    if (open) closeModal(open);
  });
})();
