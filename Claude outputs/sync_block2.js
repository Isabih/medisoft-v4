  /* ================================================== Data sync (RMS reporting) */
  /*  Four modes, one endpoint (rms_consumption.php):
        Consumption  — a period of dispensing, sent as a consumption report
        Stock levels — what is on hand right now, sent as a snapshot (period = today)
        Mapping      — Medisoft medicine ↔ RMS NPC code (one-time, with auto-mapping)
        History      — every submission and RMS's reply                              */
  var syBuilt = false, syInited = false, syMode = 'consumption';
  var syRows = [], syTable = null, syFilter = 'all';          // consumption
  var stRows = [], stTable = null;                            // stock levels
  var mpRows = [], mpTable = null, mpFilter = 'all';          // mapping
  var hiRows = [], hiTable = null, syLast = {};               // history

  function isoDay(d) { var p = function (n) { return ('0' + n).slice(-2); }; return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()); }
  function syPreset(kind) {
    var now = new Date(), from, to;
    if (kind === 'week') { var dow = (now.getDay() + 6) % 7, mon = new Date(now); mon.setDate(now.getDate() - dow); to = new Date(mon); to.setDate(mon.getDate() - 1); from = new Date(to); from.setDate(to.getDate() - 6); }
    else if (kind === 'month') { from = new Date(now.getFullYear(), now.getMonth() - 1, 1); to = new Date(now.getFullYear(), now.getMonth(), 0); }
    else if (kind === 'thismonth') { from = new Date(now.getFullYear(), now.getMonth(), 1); to = now; }
    else { from = new Date(now); from.setDate(now.getDate() - 6); to = now; }
    el('syFrom').value = isoDay(from); el('syTo').value = isoDay(to);
    document.querySelectorAll('#syPresets button').forEach(function (bt) { bt.classList.toggle('active', bt.dataset.range === kind); });
  }
  function statusBadgeSy(s) {
    var map = { ACCEPTED: 'b-done', PARTIALLY_ACCEPTED: 'b-waiting', DUPLICATE: 'b-neutral', REJECTED: 'b-danger', VALIDATION_ERROR: 'b-danger' };
    return '<span class="badge ' + (map[s] || 'b-danger') + '"><span class="dot"></span>' + esc(String(s || '?').replace(/_/g, ' ').toLowerCase()) + '</span>';
  }
  function kindBadge(k) { return k === 'stock' ? '<span class="badge b-neutral">stock levels</span>' : '<span class="badge b-neutral">consumption</span>'; }

  function buildSyncPanel() {
    if (syBuilt) return;
    var host = el('rmsView-sync'); if (!host) return;
    host.innerHTML =
      '<div class="sy-modes seg-tabs" data-tabs="syMode" id="syModes">' +
        '<div class="seg-tab active" data-value="consumption"><span class="h-icon" data-icon="activity"></span> Sync consumption</div>' +
        '<div class="seg-tab" data-value="stock"><span class="h-icon" data-icon="stock"></span> Sync stock levels</div>' +
        '<div class="seg-tab" data-value="mapping"><span class="h-icon" data-icon="transfer"></span> Mapping <span class="count hidden" id="syCntUnmapped" title="Unmapped medicines">0</span></div>' +
        '<div class="seg-tab" data-value="history"><span class="h-icon" data-icon="clock"></span> History</div>' +
      '</div>' +
      '<div class="grid-2">' +
        '<div>' +

          /* ---------------- consumption ---------------- */
          '<div class="sy-pane" id="syPane-consumption">' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Consumption report</h2><span class="sub">Units dispensed to patients per medicine over a reporting period, with opening/closing balances</span></div>' +
              '<div class="panel-body"><div class="mv-controls">' +
                '<div class="mv-period"><span class="mv-period-lbl">Reporting period</span>' +
                  '<div class="mv-presets" id="syPresets"><button type="button" data-range="week">Last week</button><button type="button" data-range="month">Last month</button><button type="button" data-range="thismonth">This month</button><button type="button" data-range="7">Last 7 days</button></div>' +
                  '<div class="pair mv-dates"><input type="date" id="syFrom" aria-label="From"><span class="sep">→</span><input type="date" id="syTo" aria-label="To"></div></div>' +
                '<button class="btn" data-sy-act="preview"><span class="h-icon" data-icon="refresh"></span> Calculate</button>' +
              '</div></div>' +
            '</div>' +
            '<div class="stats cols-4">' +
              '<div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div><div class="label">Medicines</div><div class="value" id="syKMeds">0</div><div class="stat-sub">with stock or movement</div></div>' +
              '<div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div><div class="label">Units dispensed</div><div class="value" id="syKCons">0</div><div class="stat-sub" id="syKConsSub">in the period</div></div>' +
              '<div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="check"></span></div><div class="label">Ready to send</div><div class="value" id="syKMapped">0</div><div class="stat-sub">mapped to an NPC</div></div>' +
              '<div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div><div class="label">Left out</div><div class="value" id="syKUnmapped">0</div><div class="stat-sub">unmapped — fix in Mapping</div></div>' +
            '</div>' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Lines</h2><span class="sub" id="syLinesSub"></span>' +
                '<div class="status-tabs ml-auto" data-tabs="syFilter" id="syTabs">' +
                  '<div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-sy-all">0</span></div>' +
                  '<div class="status-tab" data-value="moved">Dispensed <span class="pill-count" id="pc-sy-mv">0</span></div>' +
                  '<div class="status-tab warning" data-value="unmapped">Unmapped <span class="pill-count" id="pc-sy-un">0</span></div>' +
                '</div></div>' +
              '<div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="sySearch" placeholder="Search medicine or code"><button class="clear" aria-label="Clear">×</button></div></div>' +
              '<div class="empty-state" id="syEmpty"><span class="h-icon" data-icon="activity"></span><h4>Choose a period and calculate</h4><p>Figures come from the pharmacy’s dispensing records and the store ledger.</p></div>' +
              '<div class="po-lines hidden" id="syTableWrap"><table class="tbl compact" id="syTable"><thead><tr>' +
                '<th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th>RMS product</th>' +
                '<th class="num">Opening</th><th class="num">Received</th><th class="num" data-sort="consumed">Dispensed</th><th class="num">Losses</th><th class="num">Adj.</th><th class="num">Closing</th>' +
              '</tr></thead><tbody></tbody></table></div>' +
              '<div class="pagination" id="syPager"></div>' +
            '</div>' +
          '</div>' +

          /* ---------------- stock levels ---------------- */
          '<div class="sy-pane hidden" id="syPane-stock">' +
            '<div class="stats cols-4">' +
              '<div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div><div class="label">Medicines in stock</div><div class="value" id="stKMeds">0</div><div class="stat-sub">on hand today</div></div>' +
              '<div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="stock"></span></div><div class="label">Units on hand</div><div class="value" id="stKUnits">0</div><div class="stat-sub" id="stKSplit">store + counter</div></div>' +
              '<div class="stat s2"><div class="icon-pill"><span class="h-icon" data-icon="check"></span></div><div class="label">Ready to send</div><div class="value" id="stKMapped">0</div><div class="stat-sub">mapped to an NPC</div></div>' +
              '<div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div><div class="label">Left out</div><div class="value" id="stKUnmapped">0</div><div class="stat-sub">unmapped — fix in Mapping</div></div>' +
            '</div>' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Stock on hand</h2><span class="sub" id="stSub">As of today · store balance + distribution counter</span>' +
                '<button class="btn small ml-auto" data-sy-act="stock-refresh"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>' +
              '<div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="stSearch" placeholder="Search medicine or code"><button class="clear" aria-label="Clear">×</button></div></div>' +
              '<div class="po-lines" id="stTableWrap"><table class="tbl compact" id="stTable"><thead><tr>' +
                '<th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th>RMS product</th>' +
                '<th class="num">Store</th><th class="num">Counter</th><th class="num" data-sort="closing">On hand <span class="h-icon" data-icon="sort"></span></th><th>Last batch / expiry</th>' +
              '</tr></thead><tbody></tbody></table></div>' +
              '<div class="pagination" id="stPager"></div>' +
            '</div>' +
          '</div>' +

          /* ---------------- mapping ---------------- */
          '<div class="sy-pane hidden" id="syPane-mapping">' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Medicine ↔ RMS product mapping</h2><span class="sub">RMS only recognises its NPC codes. Map each medicine once; both syncs use it.</span>' +
                '<button class="btn btn-primary small ml-auto" data-sy-act="automap"><span class="h-icon" data-icon="transfer"></span> Auto-map</button></div>' +
              '<div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="mpSearchList" placeholder="Search medicine, code or NPC"><button class="clear" aria-label="Clear">×</button></div>' +
                '<div class="status-tabs ml-auto" data-tabs="mpFilter" id="mpTabs">' +
                  '<div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-mp-all">0</span></div>' +
                  '<div class="status-tab warning" data-value="unmapped">Unmapped <span class="pill-count" id="pc-mp-un">0</span></div>' +
                  '<div class="status-tab success" data-value="mapped">Mapped <span class="pill-count" id="pc-mp-ok">0</span></div>' +
                '</div></div>' +
              '<div class="po-lines" id="mpTableWrap"><table class="tbl compact" id="mpTable"><thead><tr>' +
                '<th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th>RMS product (NPC)</th><th class="num">Counter qty</th><th>Mapped</th><th class="no-print"></th>' +
              '</tr></thead><tbody></tbody></table></div>' +
              '<div class="pagination" id="mpPager"></div>' +
            '</div>' +
          '</div>' +

          /* ---------------- history ---------------- */
          '<div class="sy-pane hidden" id="syPane-history">' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Submissions</h2><span class="sub">Everything sent to RMS, with its reply. Click a row for the line results.</span>' +
                '<button class="btn small ml-auto" data-sy-act="history-refresh"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>' +
              '<div class="table-wrap"><table class="tbl compact clickable" id="hiTable"><thead><tr>' +
                '<th>Sent</th><th>Type</th><th>Period</th><th>RMS reference</th><th class="num">Lines</th><th class="num">OK</th><th class="num">Warn</th><th class="num">Rejected</th><th>Status</th><th>By</th>' +
              '</tr></thead><tbody></tbody></table></div>' +
              '<div class="pagination" id="hiPager"></div>' +
            '</div>' +
          '</div>' +
        '</div>' +

        /* ---------------- side card ---------------- */
        '<aside>' +
          '<div class="insight" id="syCardConsumption"><h3><span class="h-icon" data-icon="activity"></span> Consumption report</h3>' +
            '<div class="progress-row"><span>Period</span><b id="syPeriod">—</b></div>' +
            '<div class="progress-row"><span>Lines to send</span><b id="syToSend">0</b></div>' +
            '<div class="progress-row"><span>Units dispensed</span><b id="syUnits">0</b></div>' +
            '<div class="flex-col mt-3"><button class="btn btn-primary" data-sy-act="send" id="sySend" disabled><span class="h-icon" data-icon="send"></span> Send consumption to RMS</button></div>' +
            '<div class="muted small mt-2" id="syNote">Calculate a period first.</div>' +
            '<div class="sy-last mt-2" id="syLastCons"></div>' +
          '</div>' +
          '<div class="insight hidden" id="syCardStock"><h3><span class="h-icon" data-icon="stock"></span> Stock levels</h3>' +
            '<div class="progress-row"><span>As of</span><b id="stAsOf">today</b></div>' +
            '<div class="progress-row"><span>Lines to send</span><b id="stToSend">0</b></div>' +
            '<div class="progress-row"><span>Units on hand</span><b id="stUnits">0</b></div>' +
            '<div class="flex-col mt-3"><button class="btn btn-primary" data-sy-act="send-stock" id="stSend" disabled><span class="h-icon" data-icon="send"></span> Send stock levels to RMS</button></div>' +
            '<div class="muted small mt-2" id="stNote">Loading…</div>' +
            '<div class="sy-last mt-2" id="syLastStock"></div>' +
          '</div>' +
          '<div class="insight hidden" id="syCardMapping"><h3><span class="h-icon" data-icon="transfer"></span> Mapping health</h3>' +
            '<div class="progress-row"><span>Medicines</span><b id="mpKAll">0</b></div>' +
            '<div class="progress-row"><span>Mapped</span><b class="text-success" id="mpKOk">0</b></div>' +
            '<div class="progress-row"><span>Unmapped</span><b class="text-danger" id="mpKUn">0</b></div>' +
            '<div class="progress-bar mt-2"><div class="fill success" id="mpBar" style="width:0%"></div></div>' +
            '<div class="muted small mt-2">Unmapped medicines are silently left out of both syncs.</div>' +
          '</div>' +
          '<div class="insight hidden" id="syCardHistory"><h3><span class="h-icon" data-icon="clock"></span> Last accepted</h3><div id="syLastBoth"></div></div>' +
          '<div class="insight mt-3"><h3><span class="h-icon" data-icon="info"></span> Connection</h3>' +
            '<div class="progress-row"><span>Facility (FOSAID)</span><b class="mono" id="syFacility">—</b></div>' +
            '<div class="progress-row"><span>Source system</span><b id="sySource">—</b></div>' +
            '<div class="progress-row"><span>Environment</span><b id="syEnv">—</b></div>' +
            '<div class="muted small mt-2">Signs in as the RMS service account automatically.</div>' +
          '</div>' +
        '</aside>' +
      '</div>';
    if (global.Icons) Icons.hydrate(host);
    syBuilt = true;
    syPreset('week');

    el('syModes').addEventListener('tab:change', function (e) { setSyncMode(e.detail.value); });
    host.addEventListener('click', function (e) {
      var pr = e.target.closest('#syPresets button[data-range]'); if (pr) { syPreset(pr.dataset.range); loadSyncPreview(); return; }
      var b = e.target.closest('[data-sy-act]');
      if (b) {
        var a = b.dataset.syAct;
        if (a === 'preview') loadSyncPreview();
        else if (a === 'send') sendConsumption('consumption');
        else if (a === 'send-stock') sendConsumption('stock');
        else if (a === 'stock-refresh') loadStockLevels();
        else if (a === 'automap') openAutoMapModal();
        else if (a === 'history-refresh') loadSyncHistory();
        return;
      }
      var m = e.target.closest('[data-sy-map]'); if (m) { openMapModal(+m.dataset.syMap); return; }
      var u = e.target.closest('[data-sy-unmap]'); if (u) { unmapProduct(+u.dataset.syUnmap); return; }
      var h = e.target.closest('[data-sy-result]'); if (h) { e.preventDefault(); openResultModal(+h.dataset.syResult); return; }
      var tr = e.target.closest('#hiTable tr[data-log]'); if (tr) { openResultModal(+tr.dataset.log); return; }
    });
    ['syFrom', 'syTo'].forEach(function (id) { el(id).addEventListener('change', function () { document.querySelectorAll('#syPresets button').forEach(function (b) { b.classList.remove('active'); }); }); });
    el('syTabs').addEventListener('tab:change', function (e) { syFilter = e.detail.value; applySyFilter(); });
    el('mpTabs').addEventListener('tab:change', function (e) { mpFilter = e.detail.value; applyMpFilter(); });
    el('sySearch').addEventListener('input', H.debounce(function (e) { if (syTable) syTable.search(e.target.value); }, 200));
    el('stSearch').addEventListener('input', H.debounce(function (e) { if (stTable) stTable.search(e.target.value); }, 200));
    el('mpSearchList').addEventListener('input', H.debounce(function (e) { if (mpTable) mpTable.search(e.target.value); }, 200));

    var npcCell = function (r) { return r.npc_code ? '<span class="mono">' + esc(r.npc_code) + '</span><div class="muted small">' + esc(r.npc_name || '') + '</div>' : '<span class="badge b-waiting"><span class="dot"></span>Not mapped</span>'; };
    var medCell = function (r) { return '<b>' + esc(r.description) + '</b><div class="mono muted small">' + esc(r.code || '') + '</div>'; };
    syTable = UI.table(el('syTable'), { rows: [], pageSize: 25, pager: '#syPager', sort: 'consumed', dir: 'desc', empty: 'No medicine matches',
      rowAttrs: function (r) { return 'class="' + (r.npc_code ? '' : 'sy-unmapped') + '"'; },
      columns: [
        { key: 'description', render: medCell, search: function (r) { return r.description + ' ' + r.code; } },
        { key: 'npc_code', render: npcCell, search: function (r) { return (r.npc_code || '') + ' ' + (r.npc_name || ''); } },
        { key: 'opening', cls: 'num tnum', render: function (r) { return fmt(r.opening); } },
        { key: 'received', cls: 'num tnum', render: function (r) { return r.received ? '<span class="text-success">+' + fmt(r.received) + '</span>' : '<span class="muted">0</span>'; } },
        { key: 'consumed', cls: 'num tnum bold', render: function (r) { return r.consumed ? fmt(r.consumed) : '<span class="muted">0</span>'; } },
        { key: 'losses', cls: 'num tnum', render: function (r) { return r.losses ? '<span class="text-danger">−' + fmt(r.losses) + '</span>' : '<span class="muted">0</span>'; } },
        { key: 'adjustments', cls: 'num tnum', render: function (r) { return r.adjustments ? '<span class="text-warning" title="Reconciles ledger and counter count">' + (r.adjustments > 0 ? '+' : '') + fmt(r.adjustments) + '</span>' : '<span class="muted">0</span>'; } },
        { key: 'closing', cls: 'num tnum bold', render: function (r) { return fmt(r.closing); } }
      ] });
    stTable = UI.table(el('stTable'), { rows: [], pageSize: 25, pager: '#stPager', sort: 'description', empty: 'Nothing in stock',
      rowAttrs: function (r) { return 'class="' + (r.npc_code ? '' : 'sy-unmapped') + '"'; },
      columns: [
        { key: 'description', render: medCell, search: function (r) { return r.description + ' ' + r.code; } },
        { key: 'npc_code', render: npcCell, search: function (r) { return (r.npc_code || '') + ' ' + (r.npc_name || ''); } },
        { key: 'store_close', cls: 'num tnum', render: function (r) { return fmt(r.store_close); } },
        { key: 'counter_close', cls: 'num tnum', render: function (r) { return fmt(r.counter_close); } },
        { key: 'closing', cls: 'num tnum bold', render: function (r) { return fmt(r.closing); } },
        { key: 'batch', render: function (r) { return r.batch ? '<span class="mono">' + esc(r.batch) + '</span>' + (r.expiry ? ' · ' + esc(fdate(r.expiry)) : '') : '<span class="muted">—</span>'; } }
      ] });
    mpTable = UI.table(el('mpTable'), { rows: [], pageSize: 25, pager: '#mpPager', sort: 'description', empty: 'No medicine matches',
      rowAttrs: function (r) { return 'class="' + (r.npc_code ? '' : 'sy-unmapped') + '"'; },
      columns: [
        { key: 'description', render: medCell, search: function (r) { return r.description + ' ' + r.code; } },
        { key: 'npc_code', render: npcCell, search: function (r) { return (r.npc_code || '') + ' ' + (r.npc_name || ''); } },
        { key: 'qtty', cls: 'num tnum', render: function (r) { return fmt(r.qtty); } },
        { key: 'mapped_at', cls: 'muted small', render: function (r) { return r.mapped_at ? esc(String(r.mapped_at).slice(0, 10)) : ''; } },
        { key: 'a', cls: 'no-print', render: function (r) { return '<div class="row-actions">' + (r.npc_code ? '<button type="button" data-sy-map="' + r.prod_id + '" title="Change mapping">' + icon('edit') + '</button><button type="button" class="danger" data-sy-unmap="' + r.prod_id + '" title="Remove mapping">' + icon('close') + '</button>' : '<button class="care-btn" data-sy-map="' + r.prod_id + '">' + icon('transfer') + ' Map</button>') + '</div>'; } }
      ] });
    hiTable = UI.table(el('hiTable'), { rows: [], pageSize: 15, pager: '#hiPager', empty: 'Nothing sent yet',
      rowAttrs: function (h) { return 'data-log="' + h.id + '"'; },
      columns: [
        { key: 'sent_at', cls: 'nowrap', render: function (h) { return esc(String(h.sent_at).slice(0, 16)); } },
        { key: 'kind', render: function (h) { return kindBadge(h.kind); } },
        { key: 'period_start', cls: 'nowrap', render: function (h) { return h.kind === 'stock' ? esc(fdate(h.period_end)) : esc(fdate(h.period_start)) + ' → ' + esc(fdate(h.period_end)); } },
        { key: 'rms_reference', render: function (h) { return '<span class="mono">' + esc(h.rms_reference || h.submission_id) + '</span>'; } },
        { key: 'total_lines', cls: 'num tnum' }, { key: 'accepted_lines', cls: 'num tnum text-success' }, { key: 'warning_lines', cls: 'num tnum' },
        { key: 'rejected_lines', cls: 'num tnum', render: function (h) { return h.rejected_lines ? '<span class="text-danger bold">' + h.rejected_lines + '</span>' : '0'; } },
        { key: 'status', render: function (h) { return statusBadgeSy(h.status); } },
        { key: 'sent_by_name', cls: 'muted' }
      ] });
  }

  function setSyncMode(m) {
    syMode = m;
    ['consumption', 'stock', 'mapping', 'history'].forEach(function (k) {
      el('syPane-' + k).classList.toggle('hidden', k !== m);
      var card = el('syCard' + k.charAt(0).toUpperCase() + k.slice(1)); if (card) card.classList.toggle('hidden', k !== m);
    });
    if (m === 'stock' && !stRows.length) loadStockLevels();
    if (m === 'mapping' && !mpRows.length) loadMappings();
    if (m === 'history') loadSyncHistory();
    remember('sync-mode', m);
  }

  /* ---- consumption ---- */
  function loadSyncPreview() {
    var from = el('syFrom').value, to = el('syTo').value;
    if (!from || !to) { toast('Choose the period', '', 'warning'); return; }
    if (to < from) { toast('The period end is before its start', '', 'warning'); return; }
    Api.get('rms_consumption', { action: 'preview', from: from, to: to }).then(function (r) {
      if (!r.ok) { toast('Could not calculate', r.error || '', 'danger'); return; }
      syRows = r.data || []; applyMeta(r);
      el('syEmpty').classList.add('hidden'); el('syTableWrap').classList.remove('hidden');
      el('syPeriod').textContent = fdate(from) + ' → ' + fdate(to);
      refreshSyncStats(); applySyFilter();
    });
  }
  function applyMeta(r) {
    if (r.facility_id !== undefined) el('syFacility').textContent = r.facility_id || '—';
    if (r.source_system) el('sySource').textContent = r.source_system;
    if (r.environment) el('syEnv').textContent = r.environment;
  }
  function refreshSyncStats() {
    var mapped = 0, un = 0, cons = 0, moved = 0;
    syRows.forEach(function (r) { if (r.npc_code) mapped++; else un++; cons += r.consumed; if (r.consumed) moved++; });
    el('syKMeds').textContent = fmt(syRows.length); el('syKMapped').textContent = fmt(mapped); el('syKUnmapped').textContent = fmt(un); el('syKCons').textContent = fmt(cons);
    el('syKConsSub').textContent = moved + ' medicine' + (moved === 1 ? '' : 's') + ' dispensed';
    el('pc-sy-all').textContent = syRows.length; el('pc-sy-un').textContent = un; el('pc-sy-mv').textContent = moved;
    el('syToSend').textContent = fmt(mapped); el('syUnits').textContent = fmt(cons);
    el('sySend').disabled = !mapped;
    el('syNote').textContent = !syRows.length ? 'Nothing to report for this period.' : (un ? un + ' unmapped medicine' + (un === 1 ? '' : 's') + ' will be left out.' : 'All medicines are mapped.');
    el('syLinesSub').textContent = syRows.length ? syRows.length + ' medicines · ' + fmt(cons) + ' units dispensed' : '';
    setViewCount('syCntUnmapped', un);
  }
  function applySyFilter() {
    if (!syTable) return;
    syTable.setRows(syRows.filter(function (r) { return syFilter === 'unmapped' ? !r.npc_code : syFilter === 'moved' ? r.consumed > 0 : true; }));
  }

  /* ---- stock levels (snapshot = period of today) ---- */
  function loadStockLevels() {
    var today = isoDay(new Date());
    Api.get('rms_consumption', { action: 'preview', from: today, to: today }).then(function (r) {
      if (!r.ok) { toast('Could not read stock levels', r.error || '', 'danger'); return; }
      stRows = (r.data || []).filter(function (x) { return x.closing > 0; }); applyMeta(r);
      var mapped = 0, un = 0, units = 0, store = 0, counter = 0;
      stRows.forEach(function (x) { if (x.npc_code) mapped++; else un++; units += x.closing; store += x.store_close; counter += x.counter_close; });
      el('stKMeds').textContent = fmt(stRows.length); el('stKUnits').textContent = fmt(units); el('stKSplit').textContent = fmt(store) + ' store + ' + fmt(counter) + ' counter';
      el('stKMapped').textContent = fmt(mapped); el('stKUnmapped').textContent = fmt(un);
      el('stAsOf').textContent = fdate(today); el('stToSend').textContent = fmt(mapped); el('stUnits').textContent = fmt(units);
      el('stSend').disabled = !mapped;
      el('stNote').textContent = !stRows.length ? 'Nothing in stock.' : (un ? un + ' unmapped medicine' + (un === 1 ? '' : 's') + ' will be left out.' : 'All medicines in stock are mapped.');
      el('stSub').textContent = 'As of ' + fdate(today) + ' · store balance + distribution counter';
      stTable.setRows(stRows);
    });
  }

  /* ---- mapping list ---- */
  function loadMappings() {
    Api.get('rms_consumption', { action: 'mappings' }, { silent: true }).then(function (r) {
      if (!r.ok) { toast('Could not load mappings', r.error || '', 'danger'); return; }
      mpRows = r.data || [];
      var ok = mpRows.filter(function (x) { return x.npc_code; }).length, un = mpRows.length - ok;
      el('pc-mp-all').textContent = mpRows.length; el('pc-mp-ok').textContent = ok; el('pc-mp-un').textContent = un;
      el('mpKAll').textContent = fmt(mpRows.length); el('mpKOk').textContent = fmt(ok); el('mpKUn').textContent = fmt(un);
      el('mpBar').style.width = (mpRows.length ? Math.round(100 * ok / mpRows.length) : 0) + '%';
      setViewCount('syCntUnmapped', un);
      applyMpFilter();
    });
  }
  function applyMpFilter() { if (mpTable) mpTable.setRows(mpRows.filter(function (x) { return mpFilter === 'unmapped' ? !x.npc_code : mpFilter === 'mapped' ? !!x.npc_code : true; })); }
  /** after any mapping change: refresh whichever lists are loaded */
  function mappingChanged() { mpRows = []; if (syMode === 'mapping' || mpTable) loadMappings(); if (syRows.length) loadSyncPreview(); if (stRows.length) loadStockLevels(); }
  function rowForProd(prodId) { return (mpRows.concat(syRows, stRows)).filter(function (r) { return r.prod_id === prodId; })[0]; }

  function openMapModal(prodId) {
    var row = rowForProd(prodId); if (!row) return;
    var ov = document.createElement('div'); ov.className = 'modal-overlay'; ov.setAttribute('data-static', '');
    ov.innerHTML =
      '<div class="modal md"><div class="modal-header plain">' +
        '<img class="rms-logo" src="../assets/images/rms-logo.png" alt="RMS">' +
        '<div class="hd-body"><h2>Map to an RMS product</h2><div class="pat-sub"><b>' + esc(row.description) + '</b> · <span class="mono">' + esc(row.code || '') + '</span></div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<div class="modal-body"><div class="modal-content">' +
        '<div class="field typeahead"><label>Search the RMS catalogue (all programs)</label><input id="mpSearch" placeholder="Name or NPC code…" autocomplete="off"></div>' +
        '<div class="section-title mt-3">Suggestions</div><div id="mpSuggest"><span class="muted small">Looking for matches…</span></div>' +
      '</div></div>' +
      '<div class="modal-footer"><div class="left muted small" id="mpPicked">' + (row.npc_code ? 'Currently: <span class="mono">' + esc(row.npc_code) + '</span>' : 'Nothing selected') + '</div><button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="mpSave" disabled><span class="h-icon" data-icon="check"></span> Save mapping</button></div></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    var picked = null;
    function choose(npc, name) { picked = { npc: npc, name: name }; ov.querySelector('#mpPicked').innerHTML = 'Selected: <span class="mono">' + esc(npc) + '</span> · ' + esc(name); ov.querySelector('#mpSave').disabled = false; ov.querySelectorAll('#mpSuggest .mp-item').forEach(function (i) { i.classList.toggle('active', i.dataset.npc === npc); }); }
    UI.typeahead(ov.querySelector('#mpSearch'), {
      min: 2,
      source: function (q) { return Api.get('rms_products', { all: 1, q: q }, { silent: true }).then(function (r) { return (r.data || []).map(function (p) { return { code: p.npc_code, label: (p.material_description || p.npc_code) + (p.program ? '  · ' + p.program : ''), npc: p.npc_code, name: p.material_description || p.npc_code }; }); }); },
      fill: function (it) { return it.name; },
      onPick: function (it) { choose(it.npc, it.name); }
    });
    Api.get('rms_consumption', { action: 'suggest', prod_id: prodId }, { silent: true }).then(function (r) {
      var box = ov.querySelector('#mpSuggest'), list = r.ok ? (r.data || []) : [];
      box.innerHTML = list.length ? list.map(function (p) { return '<div class="mp-item' + (row.npc_code === p.npc_code ? ' active' : '') + '" data-npc="' + esc(p.npc_code) + '" data-name="' + esc(p.material_description || '') + '"><span class="mono">' + esc(p.npc_code) + '</span><span class="mp-name">' + esc(p.material_description || '') + '</span><span class="muted small">' + esc(p.program || '') + (+p.by_code ? ' · same code family' : '') + '</span></div>'; }).join('')
        : '<div class="muted small">No automatic match (code family ' + esc(r.prefix || '') + '). Use the search above.</div>';
      box.addEventListener('click', function (e) { var it = e.target.closest('.mp-item'); if (it) choose(it.dataset.npc, it.dataset.name); });
    });
    ov.querySelector('#mpSave').addEventListener('click', function () {
      if (!picked) return;
      var btn = this; btn.disabled = true; btn.classList.add('loading');
      Api.post('rms_consumption', { prod_id: prodId, npc_code: picked.npc }, { action: 'map' }).then(function (r) {
        btn.disabled = false; btn.classList.remove('loading');
        if (!r.ok) { toast('Not mapped', r.error || '', 'danger'); return; }
        toast('Mapped', row.description + ' → ' + r.data.npc_code, 'success');
        UI.closeModal(ov); mappingChanged();
      });
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov, { noFocus: true });
    setTimeout(function () { ov.querySelector('#mpSearch').focus(); }, 40);
  }
  function unmapProduct(prodId) {
    var row = rowForProd(prodId); if (!row) return;
    UI.confirm({ title: 'Remove the mapping?', text: row.description + ' will no longer be reported to RMS until it is mapped again.', ok: 'Remove', danger: true }).then(function (yes) {
      if (!yes) return;
      Api.post('rms_consumption', { prod_id: prodId }, { action: 'unmap' }).then(function (r) { if (!r.ok) { toast('Not removed', r.error || '', 'danger'); return; } mappingChanged(); });
    });
  }

  /* ---- auto-mapping: propose, review, apply in bulk ---- */
  function confBadge(c) { return c === 'high' ? '<span class="badge b-done"><span class="dot"></span>High</span>' : c === 'medium' ? '<span class="badge b-waiting"><span class="dot"></span>Medium</span>' : c === 'low' ? '<span class="badge b-neutral"><span class="dot"></span>Low</span>' : '<span class="badge b-danger">No match</span>'; }
  function openAutoMapModal() {
    var ov = document.createElement('div'); ov.className = 'modal-overlay'; ov.setAttribute('data-static', '');
    ov.innerHTML =
      '<div class="modal lg am-modal"><div class="modal-header plain">' +
        '<img class="rms-logo" src="../assets/images/rms-logo.png" alt="RMS">' +
        '<div class="hd-body"><h2>Auto-map medicines to RMS products</h2><div class="pat-sub">Matched by code family, then strength and form. High matches are pre-ticked; judge the rest.</div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<div class="am-bar"><div class="status-tabs" data-tabs="amFilter" id="amTabs">' +
          '<div class="status-tab active" data-value="all">All <span class="pill-count" id="am-all">0</span></div>' +
          '<div class="status-tab success" data-value="high">High <span class="pill-count" id="am-high">0</span></div>' +
          '<div class="status-tab warning" data-value="medium">Medium <span class="pill-count" id="am-med">0</span></div>' +
          '<div class="status-tab" data-value="low">Low <span class="pill-count" id="am-low">0</span></div>' +
          '<div class="status-tab danger" data-value="none">No match <span class="pill-count" id="am-none">0</span></div></div>' +
        '<label class="muted small am-all"><input type="checkbox" id="amToggle"> select all shown</label></div>' +
      '<div class="modal-body"><div id="amBody" class="modal-content"><div class="muted small">Scoring the catalogue…</div></div></div>' +
      '<div class="modal-footer"><div class="left muted small" id="amCount">0 selected</div><button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="amApply" disabled><span class="h-icon" data-icon="check"></span> Apply selected</button></div></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    var props = [], filter = 'all';
    function count() { var n = ov.querySelectorAll('.am-row input[type=checkbox]:checked').length; ov.querySelector('#amCount').textContent = n + ' selected'; ov.querySelector('#amApply').disabled = !n; }
    function render() {
      var list = props.filter(function (p) { return filter === 'all' || p.confidence === filter; });
      ov.querySelector('#amBody').innerHTML = list.length ? '<table class="lab-table am-table"><thead><tr><th></th><th>Medicine</th><th>Proposed RMS product</th><th>Why</th><th>Confidence</th></tr></thead><tbody>' +
        list.map(function (p) {
          var can = !!p.npc_code;
          return '<tr class="am-row' + (can ? '' : ' muted') + '"><td><input type="checkbox" data-prod="' + p.prod_id + '" data-npc="' + esc(p.npc_code || '') + '"' + (can ? '' : ' disabled') + (p.confidence === 'high' ? ' checked' : '') + '></td>' +
            '<td><b>' + esc(p.description) + '</b><div class="mono muted small">' + esc(p.code || '') + '</div></td>' +
            '<td>' + (can ? '<span class="mono">' + esc(p.npc_code) + '</span><div class="small">' + esc(p.npc_name || '') + (p.program ? ' <span class="muted">· ' + esc(p.program) + '</span>' : '') + '</div>' : '<span class="muted">—</span>') + '</td>' +
            '<td class="small muted">' + esc((p.reasons || []).join(', ')) + (p.ties ? ' · ' + p.ties + ' other candidate' + (p.ties === 1 ? '' : 's') + ' scored the same' : '') + '</td>' +
            '<td>' + confBadge(p.confidence) + '</td></tr>';
        }).join('') + '</tbody></table>' : '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> Nothing in this group</div>';
      if (global.Icons) Icons.hydrate(ov.querySelector('#amBody'));
      ov.querySelector('#amToggle').checked = false; count();
    }
    Api.get('rms_consumption', { action: 'automap' }).then(function (r) {
      if (!r.ok) { ov.querySelector('#amBody').innerHTML = '<div class="text-danger small">' + esc(r.error || 'Could not compute proposals') + '</div>'; return; }
      props = r.data || [];
      var c = { high: 0, medium: 0, low: 0, none: 0 }; props.forEach(function (p) { c[p.confidence] = (c[p.confidence] || 0) + 1; });
      ov.querySelector('#am-all').textContent = props.length; ov.querySelector('#am-high').textContent = c.high; ov.querySelector('#am-med').textContent = c.medium; ov.querySelector('#am-low').textContent = c.low; ov.querySelector('#am-none').textContent = c.none;
      if (!props.length) { ov.querySelector('#amBody').innerHTML = '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> Every medicine is already mapped</div>'; return; }
      render();
    });
    ov.querySelector('#amTabs').addEventListener('tab:change', function (e) { filter = e.detail.value; render(); });
    ov.querySelector('#amToggle').addEventListener('change', function () { var on = this.checked; ov.querySelectorAll('.am-row input[type=checkbox]:not(:disabled)').forEach(function (cb) { cb.checked = on; }); count(); });
    ov.addEventListener('change', function (e) { if (e.target.matches('.am-row input[type=checkbox]')) count(); });
    ov.querySelector('#amApply').addEventListener('click', function () {
      var items = Array.prototype.map.call(ov.querySelectorAll('.am-row input[type=checkbox]:checked'), function (cb) { return { prod_id: +cb.dataset.prod, npc_code: cb.dataset.npc }; });
      if (!items.length) return;
      var btn = this; btn.disabled = true; btn.classList.add('loading');
      Api.post('rms_consumption', { items: items }, { action: 'automap_apply' }).then(function (r) {
        btn.disabled = false; btn.classList.remove('loading');
        if (!r.ok) { toast('Not applied', r.error || '', 'danger'); return; }
        toast(r.message || 'Mapped', (r.data.skipped ? r.data.skipped + ' skipped' : ''), 'success');
        UI.closeModal(ov); mappingChanged();
      });
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov, { noFocus: true });
  }

  /* ---- send + history ---- */
  function sendConsumption(kind) {
    var isStock = kind === 'stock';
    var rows = isStock ? stRows : syRows, from = isStock ? isoDay(new Date()) : el('syFrom').value, to = isStock ? from : el('syTo').value;
    var mapped = rows.filter(function (r) { return r.npc_code; }), un = rows.length - mapped.length;
    if (!mapped.length) { toast('Nothing to send', 'Map at least one medicine.', 'warning'); return; }
    var units = mapped.reduce(function (s, r) { return s + (isStock ? r.closing : r.consumed); }, 0);
    UI.confirm({
      title: isStock ? 'Send today’s stock levels to RMS?' : 'Send the consumption report to RMS?',
      text: mapped.length + ' line(s) · ' + (isStock ? fmt(units) + ' units on hand as of ' + fdate(to) : fmt(units) + ' units dispensed, ' + fdate(from) + ' → ' + fdate(to)) + '.' + (un ? ' ' + un + ' unmapped medicine(s) are left out.' : '') + ' RMS keeps this submission on record.',
      ok: 'Send'
    }).then(function (yes) {
      if (!yes) return;
      var btn = el(isStock ? 'stSend' : 'sySend'); btn.disabled = true; btn.classList.add('loading');
      Api.post('rms_consumption', { from: from, to: to, kind: kind }, { action: 'send' }).then(function (r) {
        btn.disabled = false; btn.classList.remove('loading');
        if (!r.ok) { toast('Not sent', r.error || '', 'danger'); if (r.detail) console.warn('[RMS sync]', r.detail); loadSyncHistory(); return; }
        var d = r.data, s = d.summary || {};
        var type = d.status === 'ACCEPTED' ? 'success' : (d.status === 'PARTIALLY_ACCEPTED' || d.status === 'DUPLICATE') ? 'warning' : 'danger';
        toast(d.status.replace(/_/g, ' '), (d.reference ? d.reference + ' · ' : '') + fmt(s.acceptedLines || 0) + ' accepted' + (s.warningLines ? ', ' + s.warningLines + ' warning' : '') + (s.rejectedLines ? ', ' + s.rejectedLines + ' rejected' : ''), type);
        loadSyncHistory();
        if (d.log_id) openResultModal(d.log_id);
      });
    });
  }
  function lastLine(h, label) {
    if (!h) return '<div class="sy-last-row"><span class="muted small">' + esc(label) + '</span><span class="muted small">never sent</span></div>';
    var when = h.kind === 'stock' || label === 'Stock levels' ? fdate(h.period_end) : fdate(h.period_start) + ' → ' + fdate(h.period_end);
    return '<div class="sy-last-row"><span class="muted small">' + esc(label) + '</span><a href="#" data-sy-result="' + h.id + '"><span class="mono small">' + esc(h.rms_reference || '') + '</span></a></div><div class="muted small">' + esc(when) + ' · ' + h.total_lines + ' lines · sent ' + esc(String(h.sent_at).slice(0, 10)) + '</div>';
  }
  function loadSyncHistory() {
    Api.get('rms_consumption', { action: 'history' }, { silent: true }).then(function (r) {
      if (!r.ok) return;
      hiRows = r.data || []; syLast = r.last || {};
      if (hiTable) hiTable.setRows(hiRows);
      el('syLastCons').innerHTML = '<div class="section-title">Last accepted</div>' + lastLine(syLast.consumption, 'Consumption');
      el('syLastStock').innerHTML = '<div class="section-title">Last accepted</div>' + lastLine(syLast.stock, 'Stock levels');
      el('syLastBoth').innerHTML = lastLine(syLast.consumption, 'Consumption') + '<div class="mt-2"></div>' + lastLine(syLast.stock, 'Stock levels');
    });
  }
  function openResultModal(id) {
    Api.get('rms_consumption', { action: 'result', id: id }).then(function (r) {
      if (!r.ok) { toast('Could not open', r.error || '', 'danger'); return; }
      var d = r.data, resp = d.response || {}, req = d.request || {}, lines = resp.lineResults || [];
      var byLine = {}; (req.items || []).forEach(function (it) { byLine[it.lineId] = it; });
      var isStock = d.kind === 'stock';
      var ov = document.createElement('div'); ov.className = 'modal-overlay';
      ov.innerHTML =
        '<div class="modal lg"><div class="modal-header plain">' +
          '<img class="rms-logo" src="../assets/images/rms-logo.png" alt="RMS">' +
          '<div class="hd-body"><h2>' + esc(d.rms_reference || d.submission_id) + '</h2><div class="pat-sub">' + kindBadge(d.kind) + ' ' + (isStock ? 'as of ' + esc(fdate(d.period_end)) : esc(fdate(d.period_start)) + ' → ' + esc(fdate(d.period_end))) + ' · sent ' + esc(String(d.sent_at).slice(0, 16)) + ' · HTTP ' + esc(d.http_code) + '</div></div>' +
          '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
        '<div class="modal-body"><div class="modal-content">' +
          '<div class="flex" style="gap:10px;flex-wrap:wrap;margin-bottom:12px">' + statusBadgeSy(d.status) + '<span class="pill-item">' + d.total_lines + ' lines</span><span class="pill-item">Accepted <b class="text-success">' + d.accepted_lines + '</b></span><span class="pill-item">Warnings <b>' + d.warning_lines + '</b></span><span class="pill-item">Rejected <b class="text-danger">' + d.rejected_lines + '</b></span></div>' +
          (d.message ? '<div class="alert-box ' + (d.status === 'ACCEPTED' ? 'success' : 'warn') + '"><span class="h-icon" data-icon="info"></span><div>' + esc(d.message) + '</div></div>' : '') +
          (resp.errors && resp.errors.length ? '<div class="alert-box danger"><span class="h-icon" data-icon="alert"></span><div><b>Validation errors</b>' + resp.errors.map(function (e) { return esc((e.field || '') + ': ' + (e.message || '')); }).join('<br>') + '</div></div>' : '') +
          (lines.length ? '<table class="lab-table"><thead><tr><th>#</th><th>NPC</th><th>Item</th><th class="num">' + (isStock ? 'On hand' : 'Dispensed') + '</th><th class="num">Closing sent</th><th class="num">RMS expected</th><th class="num">Variance</th><th>Result</th></tr></thead><tbody>' +
            lines.map(function (l) { var it = byLine[l.lineId] || {}; var v = l.balanceVariance; return '<tr><td>' + esc(l.lineId) + '</td><td class="mono">' + esc(l.npcCode) + '</td><td>' + esc(it.itemDescription || '') + '</td><td class="num">' + fmt(isStock ? (it.closingBalance || 0) : (it.quantityConsumed || 0)) + '</td><td class="num">' + (it.closingBalance != null ? fmt(it.closingBalance) : '—') + '</td><td class="num">' + (l.expectedClosingBalance != null ? fmt(l.expectedClosingBalance) : '—') + '</td><td class="num ' + (v ? 'text-warning bold' : '') + '">' + (v != null ? fmt(v) : '—') + '</td><td>' + statusBadgeSy(l.status) + (l.message ? '<div class="muted small">' + esc(l.message) + '</div>' : '') + '</td></tr>'; }).join('') +
            '</tbody></table>' : '<div class="muted small">RMS returned no line results.</div>') +
        '</div></div>' +
        '<div class="modal-footer"><div class="left muted small">Submission ' + esc(d.submission_id) + '</div><button class="btn btn-primary" data-close>Close</button></div></div>';
      document.body.appendChild(ov);
      if (global.Icons) Icons.hydrate(ov);
      ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
      UI.openModal(ov, { noFocus: true });
    });
  }

  function ensureSync() {
    buildSyncPanel();
    if (syInited) return; syInited = true;
    loadSyncHistory();
    loadMappings();
    loadSyncPreview();
    var m = recall('sync-mode');
    if (m && m !== 'consumption') { var t = document.querySelector('#syModes .seg-tab[data-value="' + m + '"]'); if (t && global.UI) UI.activateTab(t); }
  }

