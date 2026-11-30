/* =============================================================================
   orders-modal.js - one place for everything billable, without scrolling
   -----------------------------------------------------------------------------
   The Billable-items panel (billing.js) and the Lab panel (labs.js) are
   moved into a modal with two tabs, opened from the "Orders & billing"
   button in the consultation context bar - reachable from every stage.
   Where the panels used to sit, a one-line summary stays ("2 items proposed
   · Frw 8,554 · Open") so the nurse still sees, next to the method, that
   something is waiting to be confirmed. The panels keep their ids, so
   billing.js / labs.js work unchanged.
   ============================================================================= */

(function () {
  'use strict';

  const $ = id => document.getElementById(id);
  const money = n => (typeof fmtFr === 'function') ? fmtFr(n) : 'Frw ' + Math.round(n || 0).toLocaleString();
  const esc = v => (typeof fpEsc === 'function') ? fpEsc(v) : String(v == null ? '' : v);
  const live = () => window.FP_API && FP_API.mode !== 'static';

  let CURRENT_TAB = 'billing';
  let LAST_SIG = '';

  function movePanels() {
    const bp = $('billing-panel'), bt = $('orders-tab-billing');
    if (bp && bt && bp.parentElement !== bt) bt.appendChild(bp);
    const lp = $('lab-panel'), lt = $('orders-tab-labs');
    if (lp && lt && lp.parentElement !== lt) {
      lt.appendChild(lp);
      if (live()) { lp.classList.remove('hidden'); $('orders-labs-demo-note')?.classList.add('hidden'); }
    }
  }

  function showTab(key) {
    CURRENT_TAB = key;
    document.querySelectorAll('#orders-tabs .modal-tab').forEach(b => b.classList.toggle('active', b.dataset.ordersTab === key));
    $('orders-tab-billing')?.classList.toggle('hidden', key !== 'billing');
    $('orders-tab-labs')?.classList.toggle('hidden', key !== 'labs');
  }

  function open(tab) {
    movePanels();
    showTab(tab || CURRENT_TAB);
    const name = $('consult-client-name')?.textContent || '';
    const c = $('orders-modal-client'); if (c) c.textContent = name && name !== 'No client selected' ? '· ' + name : '';
    $('ordersModal')?.classList.add('open');
    if (window.FP_BILLING) FP_BILLING.refresh();
    if (window.FP_LABS && live()) FP_LABS.refresh();
    window.setTimeout(() => {
      const first = (tab === 'labs') ? $('lab-search') : $('billing-search');
      first?.focus({ preventScroll: true });
    }, 120);
  }
  function close() { $('ordersModal')?.classList.remove('open'); }

  /* ---- summaries: badge on the launcher + inline lines ------------------- */
  function summaries() {
    const b = (window.FP_BILLING && FP_BILLING.summary) ? FP_BILLING.summary() : { billed: 0, selected: 0, total: 0 };
    const l = (window.FP_LABS && FP_LABS.summary) ? FP_LABS.summary() : { pending: 0, resulted: 0, picked: 0 };
    return { b, l };
  }

  function render() {
    const { b, l } = summaries();
    const sig = JSON.stringify([b, l, live()]);
    if (sig === LAST_SIG) return;
    LAST_SIG = sig;

    /* launcher badge: what still needs the nurse's attention */
    const badge = $('orders-badge');
    if (badge) {
      const n = (b.selected || 0) + (l.picked || 0);
      const parts = [];
      if (n) parts.push(n + ' to confirm');
      if (l.pending) parts.push(l.pending + ' lab pending');
      badge.textContent = parts.join(' · ');
      badge.classList.toggle('hidden', !parts.length);
      badge.classList.toggle('warn', !!n);
    }
    const cb = $('orders-count-billing'); if (cb) cb.textContent = b.selected ? String(b.selected) : (b.billed ? '✓' : '');
    const cl = $('orders-count-labs');    if (cl) cl.textContent = l.pending ? String(l.pending) : (l.resulted ? '✓' : '');

    /* inline lines where the panels used to be */
    /* Billing summary.
       In the Decision stage this element is the whole Billing step (it carries
       .orders-inline-step), so it renders as a full-width call to action with a
       headline, a sub-line saying what happens next, and a large button - not
       the one-line footnote it used to be under the method fields. Everywhere
       else it stays the compact single line. */
    const bi = $('billing-inline');
    if (bi) {
      const step = bi.classList.contains('orders-inline-step');
      let txt, sub, state;
      if (!live()) {
        state = 'demo';
        txt = 'Billing is available inside Medisoft.';
        sub = 'This standalone copy has no tarification or insurance data.';
      } else if (b.selected) {
        state = 'ready';
        txt = '<b>' + b.selected + '</b> item' + (b.selected > 1 ? 's' : '') + ' proposed for this method · <b>' + esc(money(b.total)) + '</b> waiting to be confirmed';
        sub = 'Review the proposed acts and prices, then confirm to put them on the invoice.';
      } else if (b.billed) {
        state = 'done';
        txt = '<b>' + b.billed + '</b> item' + (b.billed > 1 ? 's' : '') + ' on today\'s invoice';
        sub = 'Open billing to add anything else this visit needs.';
      } else {
        state = 'empty';
        txt = 'No billable item proposed yet';
        sub = 'Pick a method above, or open billing to add any act, consumable or medication.';
      }

      const label = b.selected ? 'Review & bill' : (b.billed ? 'Open billing' : 'Open billing');
      const btnCls = b.selected ? 'btn-success' : 'btn-blue';

      if (step) {
        bi.innerHTML =
          '<div class="ois-main">' +
            '<span class="ois-icon icon" data-icon="' + (state === 'done' ? 'check' : 'clipboard') + '"></span>' +
            '<div class="ois-text"><div class="ois-line">' + txt + '</div>' +
            '<div class="ois-sub">' + esc(sub) + '</div></div>' +
          '</div>' +
          '<button type="button" class="btn ' + btnCls + ' ois-btn" data-open-orders="billing">' +
            '<span class="icon" data-icon="clipboard"></span> ' + label +
          '</button>';
      } else {
        bi.innerHTML = '<span class="icon" data-icon="clipboard"></span><span>' + txt + '</span>' +
          '<button type="button" class="btn btn-sm ' + btnCls + '" data-open-orders="billing">' + label + '</button>';
      }
      bi.classList.toggle('attention', !!b.selected);
      bi.classList.toggle('billed', state === 'done');
      if (typeof hydrateIcons === 'function') hydrateIcons(bi);
    }
    const li = $('lab-inline');
    if (li) {
      if (!live()) { li.classList.add('hidden'); }
      else {
        let txt;
        if (l.pending) txt = '<b>' + l.pending + '</b> test' + (l.pending > 1 ? 's' : '') + ' pending in the laboratory' + (l.resulted ? ' · ' + l.resulted + ' resulted' : '');
        else if (l.resulted) txt = '<b>' + l.resulted + '</b> result' + (l.resulted > 1 ? 's' : '') + ' in';
        else txt = 'No lab test requested today';
        li.innerHTML = '<span class="icon" data-icon="clock"></span><span>' + txt + '</span>' +
          '<button type="button" class="btn btn-sm btn-blue" data-open-orders="labs">Request / results</button>';
        li.classList.remove('hidden');
        if (typeof hydrateIcons === 'function') hydrateIcons(li);
      }
    }
  }

  function wire() {
    if (!$('ordersModal') || $('ordersModal').dataset.bound) return;
    $('ordersModal').dataset.bound = '1';
    movePanels();

    $('openOrdersModal')?.addEventListener('click', () => open(CURRENT_TAB));
    $('closeOrdersModal')?.addEventListener('click', close);
    $('closeOrdersModalFooter')?.addEventListener('click', close);
    $('ordersModal').addEventListener('click', e => { if (e.target === $('ordersModal')) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && $('ordersModal').classList.contains('open')) close(); });
    $('orders-tabs')?.addEventListener('click', e => { const b = e.target.closest('[data-orders-tab]'); if (b) showTab(b.dataset.ordersTab); });
    document.addEventListener('click', e => { const b = e.target.closest('[data-open-orders]'); if (b) open(b.dataset.openOrders); });

    if (typeof hydrateIcons === 'function') hydrateIcons($('openOrdersModal'));
    render();
    window.setInterval(() => {
      const page = $('page-consultation');
      if (page && !page.classList.contains('hidden') && page.offsetParent !== null) render();
    }, 1000);
  }

  document.addEventListener('DOMContentLoaded', () => { window.setTimeout(wire, 60); });
  window.FP_ORDERS = { open, close };
})();
