/* revenues.js - Reports / Revenues by service. Presentation only. */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };

  /* Month picker */
  var sel = $('monthSelect');
  if (sel) sel.addEventListener('change', function () { location.href = '?m=' + encodeURIComponent(sel.value) + location.hash; });
  /* Keep the active tab when moving between months */
  document.querySelectorAll('.period-picker a.pp-btn').forEach(function (a) { a.addEventListener('click', function () { a.href = a.getAttribute('href').split('#')[0] + location.hash; }); });

  /* Tabs */
  function show(key) {
    if (key !== 'service') key = 'type';
    document.querySelectorAll('#revTabs [data-tab]').forEach(function (b) { var on = b.dataset.tab === key; b.classList.toggle('active', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
    ['type', 'service'].forEach(function (k) { var p = $('pane-' + k); if (p) p.classList.toggle('hidden', k !== key); });
    try { history.replaceState(null, '', location.pathname + location.search + (key === 'service' ? '#service' : '')); } catch (e) {}
  }
  var tabs = $('revTabs');
  if (tabs) tabs.addEventListener('click', function (e) { var b = e.target.closest('[data-tab]'); if (b) show(b.dataset.tab); });
  show(location.hash === '#service' ? 'service' : 'type');

  /* CSV of the visible table */
  var csv = $('revCsv');
  if (csv) csv.addEventListener('click', function () {
    var pane = document.querySelector('.rev-pane:not(.hidden)'); if (!pane) return;
    var q = function (s) { s = String(s).replace(/\s+/g, ' ').trim(); return /[",\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [];
    pane.querySelectorAll('tr').forEach(function (tr) {
      lines.push(Array.prototype.map.call(tr.cells, function (c) {
        var t = c.innerText.trim();
        return q(/^[\d,.\s-]+%?$/.test(t) && /\d/.test(t) ? t.replace(/[,\s]/g, '') : t);
      }).join(','));
    });
    var view = pane.id === 'pane-service' ? 'by-service' : 'by-cost-type';
    var m = sel ? sel.value : '';
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'revenues_' + view + '_' + m + '.csv';
    document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
  });
})();
