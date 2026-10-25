/* =============================================================================
   records.js - Client records page (clientsx.php)
   Category chips + text filter over the server-rendered table, collapsible
   day groups, live per-day / grand totals. No requests, nothing stored.
   ============================================================================= */
(function () {
  'use strict';

  function fmt(n) {
    var d = Math.round(n * 100) % 100 === 0 ? 0 : 2;
    return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
  }

  function setOpen(group, open) {
    group.classList.toggle('collapsed', !open);
    var b = group.querySelector('.rec-day-btn');
    if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function wire(list) {
    var state = { t: 'all', q: '' };
    var total = list.querySelectorAll('tr.rec-row').length;
    var groups = list.querySelectorAll('tbody.rec-group');
    var showing = list.querySelector('[data-rec-showing]');
    var footSum = list.querySelector('[data-rec-foot-sum]');
    var note = list.querySelector('[data-rec-filter-note]');
    var nomatch = list.querySelector('[data-rec-nomatch]');
    var search = list.querySelector('[data-rec-search]');
    var toggleAll = list.querySelector('[data-rec-toggle-all]');

    function syncToggleAll() {
      if (!toggleAll) return;
      var allOpen = Array.prototype.every.call(groups, function (g) { return !g.classList.contains('collapsed'); });
      toggleAll.setAttribute('aria-pressed', allOpen ? 'true' : 'false');
      toggleAll.querySelector('span:last-child').textContent = allOpen ? 'Collapse all' : 'Expand all';
    }

    function apply() {
      var shown = 0, sum = 0;
      groups.forEach(function (g) {
        var n = 0, s = 0;
        g.querySelectorAll('tr.rec-row').forEach(function (r) {
          var ok = (state.t === 'all' || r.dataset.t === state.t) &&
                   (!state.q || r.dataset.q.indexOf(state.q) > -1);
          r.classList.toggle('hidden', !ok);
          if (ok) { n++; s += parseFloat(r.dataset.total) || 0; }
        });
        g.classList.toggle('hidden', n === 0);
        var dn = g.querySelector('[data-day-n]'); if (dn) dn.textContent = n + (n === 1 ? ' item' : ' items');
        var ds = g.querySelector('[data-day-sum]'); if (ds) ds.textContent = fmt(s);
        shown += n; sum += s;
      });
      var filtered = state.t !== 'all' || !!state.q;
      list.classList.toggle('is-filtered', filtered);
      if (showing) showing.textContent = filtered ? shown + ' of ' + total + ' items' : total + ' items';
      if (footSum) footSum.textContent = fmt(sum);
      if (note) note.textContent = filtered ? '(filtered)' : '';
      if (nomatch) nomatch.classList.toggle('hidden', shown > 0);
      if (toggleAll) toggleAll.disabled = filtered;
    }

    list.addEventListener('click', function (e) {
      var chip = e.target.closest('.rec-chip');
      if (chip) {
        list.querySelectorAll('.rec-chip').forEach(function (c) {
          var on = c === chip; c.classList.toggle('active', on); c.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        state.t = chip.dataset.value || 'all';
        apply();
        return;
      }
      var day = e.target.closest('.rec-day-btn');
      if (day && !list.classList.contains('is-filtered')) {
        var g = day.closest('tbody.rec-group');
        setOpen(g, g.classList.contains('collapsed'));
        syncToggleAll();
        return;
      }
      if (e.target.closest('[data-rec-toggle-all]')) {
        var open = toggleAll.getAttribute('aria-pressed') !== 'true';
        groups.forEach(function (g) { setOpen(g, open); });
        syncToggleAll();
      }
    });

    if (search) search.addEventListener('input', function () {
      state.q = search.value.trim().toLowerCase();
      apply();
    });
    syncToggleAll();
  }

  /* Also used by the directory modal after it injects a record. */
  window.RecordsUI = {
    wire: function (root) {
      (root || document).querySelectorAll('[data-rec-list]:not([data-wired])').forEach(function (l) { l.setAttribute('data-wired', '1'); wire(l); });
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    window.RecordsUI.wire(document);
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-rec-print]')) window.print();
    });
    /* Full record page: reflect a saved profile without re-posting the form. */
    document.addEventListener('profile:saved', function (e) {
      if (document.getElementById('dir')) return;   /* the directory refreshes itself */
      var p = e.detail.profile || {};
      var name = ((p.given_name || '') + ' ' + (p.family_name || '')).trim() || p.beneficiary;
      document.querySelectorAll('.rec-client').forEach(function (c) {
        var n = c.querySelector('.rec-name'); if (n && name) n.textContent = name;
        var ins = c.querySelector('.rec-ins'); if (ins && p.insurance_code !== undefined) ins.innerHTML = '<span class="lbl">Insurance no.</span> ' + String(p.insurance_code || '').replace(/[&<>"']/g, '');
      });
    });
    var id = document.getElementById('client_id');
    if (id && id.value) id.addEventListener('focus', function () { id.select(); });
  });
})();
