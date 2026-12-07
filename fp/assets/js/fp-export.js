/* fp/assets/js/fp-export.js - "Export Excel" on the FP List page (7 Dec 2026).
   Exports the list on screen, all pages, after the search box:
     - "No method yet" card  -> the clients sent to PF without a method;
     - "Unfinished" card     -> the consultations started and not finished;
     - any other card        -> the client registry with its method / status / search filters.
   CSV with BOM: opens in Excel with accents intact; numbers starting with 0 (phones) keep their 0.
   Plain ASCII on purpose. */
(function () {
  'use strict';
  function cell(v) {
    v = String(v == null ? '' : v).replace(/\s+/g, ' ').trim();
    if (/^0\d+$/.test(v)) v = '="' + v + '"';
    return '"' + v.replace(/"/g, '""') + '"';
  }
  function day(d) { return d ? (typeof fmtDate === 'function' ? fmtDate(d) : d) : ''; }
  function today() { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function search(key) { return (typeof FPL_PANEL_SEARCH !== 'undefined' && FPL_PANEL_SEARCH[key]) || ''; }
  /* 7 Dec 2026: the patient's address, one column per level */
  var ADDR_HEAD = ['District', 'Sector', 'Cell', 'Village'];
  function addr(c) { var r = c.residence || {}; return [r.district || '', r.sector || '', r.cell || '', r.village || '']; }
  function match(c, q) { return typeof fplMatches === 'function' ? fplMatches(c, q) : true; }

  function registryRows() {
    var st = FPL_STATE, q = (typeof fplNorm === 'function' ? fplNorm(st.search) : String(st.search || '').toLowerCase());
    var codeOnly = /^#?\d+$/.test(q), codeQ = q.replace(/^#/, ''); q = codeQ;
    var norm = typeof fplNorm === 'function' ? fplNorm : function (s) { return String(s || '').toLowerCase(); };
    var rows = (window.FP_CLIENTS || []).filter(function (c) {
      var methodOk = st.method === 'all' || st.method === '__unfinished' || st.method === '__nomethod' || c.method === st.method;
      var statusOk = st.status === 'all' || c.status === st.status;
      var searchOk = !q || (codeOnly && c.patientId != null && String(c.patientId).indexOf(codeQ) === 0) ||
        norm(c.name).indexOf(q) > -1 || norm(c.id).indexOf(q) > -1 || norm(c.phone).indexOf(q) > -1 || norm(c.address).indexOf(q) > -1;
      return methodOk && statusOk && searchOk;
    });
    rows.sort(typeof fplByName === 'function' ? fplByName : function (a, b) { return String(a.name).localeCompare(String(b.name)); });
    return rows;
  }

  function build() {
    var m = (typeof FPL_STATE !== 'undefined' && FPL_STATE.method) || 'all';
    if (m === '__nomethod') {
      var nm = (typeof fplNoMethodRows === 'function' ? fplNoMethodRows() : []).filter(function (c) { return match(c, search('nomethod')); });
      return { title: 'Sent to PF, no method yet', file: 'FP_no_method_yet', head: ['Code', 'UPID / ID', 'Client', 'Age', 'Sex', 'Phone'].concat(ADDR_HEAD, ['Last sent to PF', 'Times sent', 'Seen by FP']),
        rows: nm.map(function (c) { return [c.patientId, c.id, c.name, c.age, c.sex, c.phone].concat(addr(c), [day(c.lastSent), c.timesSent, c.consulted ? 'Consulted, no method' : 'Not seen yet']); }) };
    }
    if (m === '__unfinished') {
      var un = (window.FPL_UNFINISHED || (typeof FPL_UNFINISHED !== 'undefined' ? FPL_UNFINISHED : []) || []).filter(function (c) { return match(c, search('unfinished')); });
      return { title: 'Started, not finished', file: 'FP_unfinished', head: ['Code', 'UPID / ID', 'Client', 'Age', 'Sex', 'Phone'].concat(ADDR_HEAD, ['What was started', 'Last activity', 'Visit date']),
        rows: un.map(function (c) { return [c.patientId, c.id, c.name, c.age, c.sex, c.phone].concat(addr(c), [(c.parts || []).join('; '), c.lastActivity, day(c.visitDate)]); }) };
    }
    var label = m === 'all' ? 'All clients' : ((window.FP_REF && FP_REF.methods || []).filter(function (x) { return x.key === m; })[0] || {}).label || m;
    return { title: 'FP client registry - ' + label + (FPL_STATE.status !== 'all' ? ' - ' + FPL_STATE.status : ''), file: 'FP_clients_' + String(label).replace(/[^A-Za-z0-9]+/g, '_'),
      head: ['Code', 'UPID / ID', 'Client', 'Age', 'Sex', 'Phone'].concat(ADDR_HEAD, ['Method', 'Enrolled', 'Last visit', 'Next appointment', 'Status']),
      rows: registryRows().map(function (c) { return [c.patientId, c.id, c.name, c.age, c.sex, c.phone].concat(addr(c), [c.methodLabel, day(c.enrolled), day(c.lastVisit), day(c.nextVisit), c.status]); }) };
  }

  function exportNow() {
    var x = build();
    if (!x.rows.length) { alert('Nothing to export in this list.'); return; }
    var lines = [[x.title + ' - exported ' + today()], [], x.head].concat(x.rows);
    var csv = '﻿' + lines.map(function (l) { return l.map(cell).join(','); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    a.download = x.file + '_' + today() + '.csv';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('#fpl-export')) exportNow();
  });
})();
