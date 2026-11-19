
(function () {
  'use strict';
  var CAN = !!window.CAN_MANAGE;
  var fmt = function (v, d) { return H.n(v, d); };
  var rwf = function (v) { return H.n(v) + ' RWF'; };

  function money(v) { v = +v || 0; var a = Math.abs(v); if (a >= 1e9) return H.n(v / 1e9, 2) + '<small> B RWF</small>'; if (a >= 1e6) return H.n(v / 1e6, 1) + '<small> M RWF</small>'; return H.n(v) + '<small> RWF</small>'; }

  function barSeries(list) {
    var mx = 0; list.forEach(function (s) { s.values = s.values.map(function (v) { v = Math.max(0, +v || 0); if (v > mx) mx = v; return v; }); });
    var k = mx >= 10000 ? 1000 : 1;
    if (k > 1) list.forEach(function (s) { s.values = s.values.map(function (v) { return Math.round(v / k); }); });
    return { series: list, unit: k > 1 ? '× 1,000 units' : 'units' };
  }
  function cssVar(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }
  function monthLabel(ym) { var p = String(ym).split('-'); return new Date(+p[0], +p[1] - 1, 1).toLocaleDateString(undefined, { month: 'short' }); }
  var esc = H.esc;

  function qtyCls(status) { return status === 'out' ? 'qty-out' : status === 'low' ? 'qty-low' : 'qty-ok'; }
  function statusBadge(p) {
    if (p.store_status === 'out' || p.dist_status === 'out') return '<span class="badge b-danger"><span class="dot"></span>Out</span>';
    if (p.store_status === 'low' || p.dist_status === 'low') return '<span class="badge b-waiting"><span class="dot"></span>Low</span>';
    if (p.store_status === 'none') return '<span class="badge b-neutral">No ledger</span>';
    return '<span class="badge b-done"><span class="dot"></span>OK</span>';
  }
  function kindChip(k) {
    var lbl = { receipt: 'Received', issue: 'Issued', loss: 'Loss', other: 'Other' }[k] || k;
    var ic = { receipt: 'download', issue: 'transfer', loss: 'alert', other: 'file' }[k] || 'file';
    return '<span class="mv-chip ' + esc(k) + '">' + Icons.svg(ic) + esc(lbl) + '</span>';
  }
  function kindOf(r) { return r.from_to === 'Distribution' ? 'issue' : r.from_to === 'Loss' ? 'loss' : (+r.received > 0 ? 'receipt' : 'other'); }
  function expiryCell(d) {
    if (!d || d === '0000-00-00') return '<span class="muted">-</span>';
    var days = H.daysBetween(H.today(), d);
    var cls = days < 0 ? 'text-danger bold' : days <= 90 ? 'text-warning bold' : '';
    return '<span class="' + cls + '" title="' + (days < 0 ? 'Expired' : 'in ' + days + ' days') + '">' + esc(H.fmtDate(d)) + '</span>';
  }
  function fail(res, fallback) { UI.toast(fallback || 'Something went wrong', (res && res.error) || '', { type: 'danger' }); }
  function alertRow(ico, cls, title, meta) { return '<div class="alert-row"><span class="ico ' + cls + '"><span class="h-icon" data-icon="' + ico + '"></span></span><div><strong>' + esc(title) + '</strong><span class="meta">' + meta + '</span></div></div>'; }
  function emptyRow(text) { return '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> ' + esc(text) + '</div>'; }
  function productTypeahead(input, onPick) {
    UI.typeahead(input, {
      min: 2,
      source: function (q) { return Api.get('products', { q: q }, { silent: true }).then(function (r) { return (r.data || []).map(function (p) { return { code: p.code || '', label: p.description, p: p }; }); }); },
      onPick: function (it) { onPick(it.p); }
    });
  }
  function gateManage() {
    if (CAN) return;
    document.querySelectorAll('[data-need-manage]').forEach(function (b) { b.disabled = true; b.title = 'Needs store-manager (level 3) access'; });
    document.querySelectorAll('#rcNoAccess, #lsNoAccess, #cnNoAccess').forEach(function (a) { a.classList.remove('hidden'); });
    /* the consumables strip is nothing but the two write operations, so it goes away entirely */
    var strip = document.getElementById('cnEntry'); if (strip) strip.classList.add('hidden');
  }

  var attData = null;
  var ovFresh = false;   /* the Refresh button asks for figures recomputed now, not the cached ones */
  Nav.register('Overview', loadOverview);
  function loadOverview() {
    Api.get('overview', ovFresh ? { fresh: 1 } : {}).then(function (r) {
      ovFresh = false;
      if (!r.ok) return fail(r, 'Could not load the overview');
      var d = r.data, k = d.kpi, h = d.health, c = d.cover;
      document.getElementById('ovDate').textContent = H.fmtDate(d.today);
      document.getElementById('ovStamp').textContent = 'updated ' + d.generated_at;
      if (window.currentUser && window.currentUser.facility_name) document.getElementById('ovFacility').textContent = window.currentUser.facility_name;
      var alerts = k.counter_zero + k.counter_low, worstCover = d.low_cover[0] || null;

      /* ---- four tiles ---- */
      document.getElementById('ovKpis').innerHTML = [
        card('--purple', 'pill', 'Counter value', money(k.counter_value), 'Inventory',
          pill(fmt(k.products) + ' medicines', ''),
          '',
          '<b>' + fmt(k.active_products) + '</b> dispensed in the last 90 days &middot; ' + fmt(k.products - k.active_products) + ' idle'),
        card('--primary', 'activity', 'Dispensed, last 30 days', fmt(k.disp30_units) + '<small> units</small>', 'Inventory',
          '<span class="kpi-spark" id="kpiSpark" title="Units dispensed per month, last 12 months"></span>',
          '',
          k.disp30_units ? '<b>' + fmt(k.disp30_patients) + '</b> patients &middot; ' + rwf(k.disp30_value) + ' &middot; ' + trend(k.disp30_units, k.disp_prev30_units) + ' vs previous 30 d'
                         : (k.last_dispense ? 'No dispensing since <b>' + esc(H.fmtDate(k.last_dispense)) + '</b> (' + H.daysBetween(k.last_dispense, H.today()) + ' days) &middot; previous 30 d: ' + fmt(k.disp_prev30_units) : 'No dispensing recorded yet')),
        card(alerts ? '--danger' : '--success', 'alert', 'Counter alerts', fmt(alerts) + '<small> medicines</small>', 'low',
          alerts ? pill(k.counter_zero + ' at zero', k.counter_zero ? 'danger' : 'warn') : pill('healthy', 'ok'),
          '<span class="kpi-seg" title="At zero / low / healthy">' + seg(h.zero, k.products, 'var(--danger)') + seg(h.low, k.products, 'var(--warning)') + seg(h.ok, k.products, 'var(--success)') + '</span>',
          alerts ? '<b class="text-danger">' + h.zero + '</b> at zero &middot; <b class="text-warning">' + h.low + '</b> below threshold' : 'Every medicine is above its counter threshold'),
        card(c.critical ? '--danger' : c.short ? '--accent' : '--teal', 'clock', 'Days of cover', fmt(c.critical) + '<small> under 30 days</small>', 'Inventory',
          c.critical ? pill(c.critical + ' critical', 'danger') : c.short ? pill(c.short + ' under 90 d', 'warn') : pill('all covered', 'ok'),
          '<span class="kpi-seg" title="< 30 d / 30–90 d / > 90 d / no dispensing">' + seg(c.critical, k.products, 'var(--danger)') + seg(c.short, k.products, 'var(--warning)') + seg(c.ok, k.products, 'var(--success)') + seg(c.idle, k.products, 'var(--muted-2)') + '</span>',
          worstCover ? 'Lowest: ' + esc(shortName(worstCover.description)) + ' &middot; <b>' + fmt(worstCover.days) + ' d</b> (' + fmt(worstCover.qty) + ' left, ' + worstCover.daily + '/day)' : 'Nothing runs out within 90 days at the current pace')
      ].join('');
      Charts.spark('#kpiSpark', { values: d.series.dispensed.map(function (v) { return Math.max(0, +v || 0); }), color: cssVar('--primary') });

      /* ---- chart: dispensed (+ received when the store ledger is in use) ---- */
      var list = [{ name: 'Dispensed', values: d.series.dispensed, color: cssVar('--primary') }];
      if (k.store_in_use) list.push({ name: 'Received into store', values: d.series.received, color: cssVar('--teal') });
      var ovS = barSeries(list);
      /* the figure above each bar, but only with one series: two sets of twelve labels collide */
      Charts.bars('#ovChart', { labels: d.series.labels, series: ovS.series, height: 200, values: ovS.series.length === 1 });
      document.getElementById('ovChartSub').textContent = (k.store_in_use ? 'Dispensed to patients vs received into the store, ' : 'Units dispensed to patients per month, ') + 'last 12 months (' + ovS.unit + ')';
      document.getElementById('ovLegend').innerHTML = '<span><i class="swatch" style="background:var(--primary)"></i>Dispensed</span>' + (k.store_in_use ? '<span><i class="swatch" style="background:var(--teal)"></i>Received</span>' : '');

      /* ---- cover donut + store ledger status ---- */
      Charts.donut('#ovCover', { size: 120, center: fmt(k.products), slices: [
        { label: 'Under 30 days', value: c.critical, color: cssVar('--danger') },
        { label: '30 to 90 days', value: c.short, color: cssVar('--warning') },
        { label: 'Over 90 days', value: c.ok, color: cssVar('--success') },
        { label: 'No dispensing (90 d)', value: c.idle, color: cssVar('--muted-2') }
      ] });
      document.getElementById('ovStore').innerHTML = k.store_in_use
        ? prog('Store value', k.store_value, k.store_value + k.counter_value, '', k.ledgered + ' of ' + k.products + ' with a ledger') +
          '<div class="progress-row"><span>Low / out in store</span><b><span class="text-warning">' + fmt(k.store_low - k.store_out) + '</span> / <span class="text-danger">' + fmt(k.store_out) + '</span></b></div>' +
          '<div class="progress-row"><span>Expiring within 90 days</span><b>' + fmt(k.expiring) + (k.expired ? ' <span class="text-danger">(' + k.expired + ' expired)</span>' : '') + '</b></div>'
        : '<div class="empty-state-small"><span class="h-icon" data-icon="info"></span> Not in use here. Every quantity is tracked at the counter. <a href="#Receive" data-page-jump="Receive">Receive stock</a> to start a ledger.</div>';

      /* ---- detail tables ---- */
      document.querySelector('#ovTop tbody').innerHTML = d.top.length ? d.top.map(function (t) {
        var dc = t.days === null ? '<span class="muted">-</span>' : '<span class="' + (t.days < 30 ? 'text-danger bold' : t.days < 90 ? 'text-warning bold' : '') + '">' + fmt(t.days) + ' d</span>';
        return '<tr><td><a href="#Movement" data-open-product="' + t.prod_id + '">' + esc(t.description) + '</a></td><td class="num bold">' + fmt(t.units) + '</td><td class="num">' + fmt(t.patients) + '</td><td class="num">' + fmt(t.value) + '</td><td class="num">' + fmt(t.qty) + '</td><td class="num">' + dc + '</td></tr>';
      }).join('') : '<tr><td colspan="6"><div class="table-empty">' + Icons.svg('inbox') + '<span>Nothing dispensed in the last 30 days</span></div></td></tr>';
      document.querySelector('#ovDays tbody').innerHTML = d.recent.length ? d.recent.map(function (x) {
        return '<tr><td class="nowrap">' + esc(H.fmtDate(x.date)) + ' <span class="muted small">' + esc(H.relDay(x.date)) + '</span></td><td class="num bold">' + fmt(x.units) + '</td><td class="num">' + fmt(x.patients) + '</td><td class="num">' + fmt(x.medicines) + '</td><td class="num">' + fmt(x.value) + '</td></tr>';
      }).join('') : '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No dispensing recorded yet</span></div></td></tr>';

      /* ---- attention rail ---- */
      attData = d;
      document.getElementById('att-cover').textContent = c.critical + c.short;
      document.getElementById('att-counter').textContent = alerts;
      document.getElementById('att-store').textContent = k.store_low;
      document.getElementById('att-expiry').textContent = k.expiring;
      document.querySelectorAll('#attTabs [data-value="store"], #attTabs [data-value="expiry"]').forEach(function (t) { t.classList.toggle('hidden', !k.store_in_use); });
      renderAttention();

      var na = document.getElementById('navAlerts'); na.textContent = alerts + c.critical; na.classList.toggle('hidden', !(alerts + c.critical));
      var ac = document.getElementById('alertCount'); ac.textContent = alerts + c.critical; ac.classList.toggle('hidden', !(alerts + c.critical));
      var nr = document.getElementById('navReq'); nr.textContent = k.pending_req; nr.classList.toggle('hidden', !k.pending_req);
      document.getElementById('navProducts').textContent = k.products;
      Icons.hydrate(document.getElementById('page-Overview'));
    });
    Api.get('requisitions', {}, { silent: true }).then(function (r) {
      var list = (r.data || []).filter(function (x) { return +x.confirmed === 0; });
      document.getElementById('att-req').textContent = list.length;
      document.getElementById('att-pane-req').innerHTML = list.length ? list.slice(0, 8).map(function (q) { return alertRow('transfer', 'warning', 'No. ' + q.req_number + ' · ' + q.fullname, esc(H.fmtDate(q.date)) + ' · ' + q.line_count + ' lines, ' + fmt(q.units) + ' units · <a href="#Requisitions" data-open-req="' + q.req_number + '" data-req-user="' + q.user_id + '">review</a>'); }).join('') : emptyRow('No requisition waiting');
      Icons.hydrate(document.getElementById('att-pane-req'));
    });
  }
  document.addEventListener('user:ready', function (e) { if (e.detail && e.detail.facility_name) document.getElementById('ovFacility').textContent = e.detail.facility_name; });
  function renderAttention() {
    var d = attData; if (!d) return;
    document.getElementById('att-pane-cover').innerHTML = d.low_cover.length ? d.low_cover.map(function (p) { return alertRow('clock', p.days < 30 ? 'danger' : 'warning', p.description, '<a href="#Movement" data-open-product="' + p.prod_id + '">' + fmt(p.days) + ' days left</a> · ' + fmt(p.qty) + ' at counter · ' + p.daily + '/day'); }).join('') : emptyRow('Every dispensed medicine has more than 90 days of cover');
    document.getElementById('att-pane-counter').innerHTML = d.counter_low.length ? d.counter_low.map(function (p) { return alertRow('pill', p.qty <= 0 ? 'danger' : 'warning', p.description, (p.qty <= 0 ? 'At zero' : fmt(p.qty) + ' at the counter') + ' · threshold ' + fmt(p.threshold)); }).join('') : emptyRow('The counter is above threshold everywhere');
    document.getElementById('att-pane-store').innerHTML = d.store_low.length ? d.store_low.map(function (p) { return alertRow('alert', p.qty <= 0 ? 'danger' : 'warning', p.description, '<a href="#Movement" data-open-product="' + p.prod_id + '">' + (p.qty <= 0 ? 'Out of stock' : fmt(p.qty) + ' left') + '</a> · threshold ' + fmt(p.threshold)); }).join('') : emptyRow('Nothing is low in the store');
    document.getElementById('att-pane-expiry').innerHTML = d.expiring.length ? d.expiring.map(function (p) { return alertRow('clock', p.expired ? 'danger' : 'warning', p.description, (p.expired ? 'Expired ' : 'Expires ') + esc(H.fmtDate(p.expdate)) + ' · ' + fmt(p.qty) + ' in store'); }).join('') : emptyRow('Nothing expiring within 90 days');
    Icons.hydrate(document.getElementById('ovAttention'));
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('attTabs').addEventListener('tab:change', function (e) {
      var v = e.detail.value;
      document.querySelectorAll('#ovAttention .att-pane').forEach(function (p) { p.classList.toggle('hidden', p.id !== 'att-pane-' + v); });
      var foot = document.querySelector('#ovAttention .att-foot a');
      if (v === 'req') { foot.textContent = 'Open requisitions →'; foot.setAttribute('href', '#Requisitions'); foot.removeAttribute('data-inv-filter'); }
      else { foot.textContent = 'View all in Inventory →'; foot.setAttribute('href', '#Inventory'); foot.setAttribute('data-inv-filter', v === 'expiry' ? 'expiring' : 'low'); }
    });
    document.getElementById('ovDetailTabs').addEventListener('tab:change', function (e) {
      document.getElementById('ovTopWrap').classList.toggle('hidden', e.detail.value !== 'top');
      document.getElementById('ovDaysWrap').classList.toggle('hidden', e.detail.value !== 'days');
    });
  });
  function card(tok, icon, label, value, target, top, bar, desc) {
    var jump = target === 'Inventory' ? ' data-page-jump="Inventory"' : target === 'low' ? ' data-inv-filter="low"' : target === 'req' ? ' data-page-jump="Requisitions"' : '';
    return '<div class="kpi-card kpi-rich" role="button" tabindex="0" style="--c:var(' + tok + ')"' + jump + '>' +
      '<span class="kpi-top"><span class="kpi-ico">' + Icons.svg(icon) + '</span>' + (top || '') + '</span>' +
      '<span class="kpi-name">' + esc(label) + '</span>' +
      '<span class="kpi-value">' + value + '</span>' + (bar || '') +
      '<span class="kpi-desc" title="' + esc(desc.replace(/<[^>]+>/g, '')) + '">' + desc + '</span></div>';
  }
  function pill(text, tone) { return '<span class="kpi-pill ' + (tone || '') + '"><i></i>' + esc(text) + '</span>'; }
  function seg(n, total, color) { var w = total ? Math.max(n ? 2 : 0, 100 * n / total) : 0; return '<i style="width:' + w + '%;background:' + color + '"></i>'; }
  function trend(now, prev) {
    if (!prev && !now) return '<span class="kpi-trend flat">-</span>';
    if (!prev) return '<span class="kpi-trend up">&#9650;</span>';
    var pct = Math.round(100 * (now - prev) / prev);
    return '<span class="kpi-trend ' + (pct > 0 ? 'up' : pct < 0 ? 'down' : 'flat') + '">' + (pct > 0 ? '&#9650; ' : pct < 0 ? '&#9660; ' : '') + Math.abs(pct) + '%</span>';
  }
  function shortName(s) { s = String(s || ''); return s.length > 26 ? s.slice(0, 24) + '…' : s; }
  function prog(label, v, max, cls, extra) {
    return '<div class="progress-row"><span>' + esc(label) + '</span><b>' + fmt(v) + (extra ? ' <span class="muted">· ' + esc(extra) + '</span>' : '') + '</b></div><div class="progress-bar"><div class="fill ' + cls + '" style="width:' + Math.round(100 * v / (max || 1)) + '%"></div></div>';
  }

  var invTable = null, invRows = [], invFilter = 'all';
  Nav.register('Inventory', loadInventory);
  function loadInventory() {
    Api.get('products').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the inventory');
      invRows = r.data || [];
      ensureInvChrome();
      var sv = 0, dv = 0, low = 0, out = 0, exp = 0, none = 0, okc = 0, storeUnits = 0, counterUnits = 0, inStore = 0, atCounter = 0, worst = null;
      invRows.forEach(function (p) {
        sv += p.store_value; dv += p.dist_value;
        var st = (p.store_status === 'out' || p.dist_status === 'out') ? 'out' : (p.store_status === 'low' || p.dist_status === 'low') ? 'low' : (p.store_status === 'none') ? 'none' : 'ok';
        if (st === 'out') out++; else if (st === 'low') low++; else if (st === 'none') none++; else okc++;
        if (isExpiring(p)) exp++;
        storeUnits += (+p.store_balance || 0); counterUnits += (+p.dist_qty || 0);
        if (p.store_balance > 0) inStore++; if (p.dist_qty > 0) atCounter++;
        if (st === 'low' || st === 'out') { var q = p.store_balance == null ? 0 : +p.store_balance; if (!worst || q < worst.q) worst = { q: q, name: p.description }; }
      });
      var total = invRows.length, below = low + out, withLedger = total - none;
      var valTot = sv + dv, storeShare = valTot ? Math.round(100 * sv / valTot) : 0, counterShare = valTot ? 100 - storeShare : 0;
      document.getElementById('pc-exp').textContent = exp;
      document.getElementById('pc-all').textContent = total; document.getElementById('pc-low').textContent = low; document.getElementById('pc-out').textContent = out;
      document.getElementById('navProducts').textContent = total;
      renderInvKpis({ total: total, sv: sv, dv: dv, out: out, low: low, none: none, okc: okc, exp: exp, below: below, withLedger: withLedger, storeShare: storeShare, counterShare: counterShare, counterUnits: counterUnits, inStore: inStore, atCounter: atCounter, worst: worst });
      if (!invTable) {
        invTable = UI.table(document.getElementById('invTable'), {
          rows: [], pageSize: 25, pager: '#invPager', sort: 'description', empty: 'No medicine matches',
          rowAttrs: function (p) { return 'data-prod="' + p.prod_id + '"'; },
          columns: [
            { key: 'description', render: function (p) { return '<b>' + esc(p.description) + '</b>'; } },
            { key: 'code', cls: 'mono muted', search: function (p) { return p.code; } },
            { key: 'unit_price', cls: 'num tnum', render: function (p) { return fmt(p.unit_price); } },
            { key: 'store_balance', cls: 'num tnum', render: function (p) { return p.store_balance === null ? '<span class="muted">-</span>' : '<span class="' + qtyCls(p.store_status) + '">' + fmt(p.store_balance) + '</span>'; } },
            { key: 'dist_qty', cls: 'num tnum', render: function (p) { return '<span class="' + qtyCls(p.dist_status) + '">' + fmt(p.dist_qty) + '</span>'; } },
            { key: 'store_value', cls: 'num tnum', render: function (p) { return fmt(p.store_value); } },
            { key: 'last_batch', render: function (p) { return p.last_batch ? '<span class="mono">' + esc(p.last_batch) + '</span> · ' + expiryCell(p.last_expiry) : '<span class="muted">-</span>'; } },
            { key: 'status', render: statusBadge, search: function (p) { return p.store_status + ' ' + p.dist_status; } }
          ]
        });
        document.getElementById('invSearch').addEventListener('input', H.debounce(function (e) { invTable.search(e.target.value); }, 200));
        document.getElementById('invPageSize').addEventListener('change', function (e) { invTable.setPageSize(+e.target.value); });
        document.getElementById('invTabs').addEventListener('tab:change', function (e) { invFilter = e.detail.value; applyInvFilter(); });
        document.getElementById('invTable').addEventListener('click', function (e) { var tr = e.target.closest('tr[data-prod]'); if (tr) openProduct(+tr.dataset.prod); });
        document.getElementById('invTable').addEventListener('table:render', updateInvTotals);
      }
      applyInvFilter();
    });
  }

  function updateInvTotals() {
    if (!invTable) return;
    var rows = invTable.view(), su = 0, cu = 0, sv = 0, t;
    rows.forEach(function (p) { su += (+p.store_balance || 0); cu += (+p.dist_qty || 0); sv += (+p.store_value || 0); });
    var label = fmt(rows.length) + (rows.length === 1 ? ' medicine' : ' medicines');
    if ((t = document.getElementById('invFootCount')))   t.textContent = label;
    if ((t = document.getElementById('invFootStore')))   t.textContent = fmt(su);
    if ((t = document.getElementById('invFootCounter'))) t.textContent = fmt(cu);
    if ((t = document.getElementById('invFootValue')))   t.textContent = fmt(sv);
    if ((t = document.getElementById('invShown')))       t.textContent = label;
  }

  function bar(inner) { return '<div class="mini-track">' + inner + '</div>'; }
  function invStat(cls, icon, label, value, viz, foot, pill, attrs) {
    return '<div class="stat ' + cls + '"' + (attrs || '') + '>' +
      '<div class="inv-top"><span class="inv-ico"><span class="h-icon" data-icon="' + icon + '"></span></span>' + (pill || '') + '</div>' +
      '<div class="value">' + value + '</div><div class="label">' + esc(label) + '</div>' + (viz || '') +
      (foot ? '<div class="kpi-foot">' + foot + '</div>' : '') + '</div>';
  }
  function renderInvKpis(m) {
    var wrap = document.querySelector('#page-Inventory .stats'); if (!wrap) return;
    wrap.classList.add('cols-4'); wrap.id = 'invKpis';
    wrap.innerHTML =
      invStat('s1', 'pill', 'Medicines', fmt(m.total),
        bar(seg(m.out, m.total, 'var(--danger)') + seg(m.low, m.total, 'var(--warning)') + seg(m.okc, m.total, 'var(--success)') + seg(m.none, m.total, 'var(--muted-2)')),
        '<span><b>' + fmt(m.withLedger) + '</b> with a ledger</span><span>' + (m.none ? '<b>' + fmt(m.none) + '</b> not counted' : 'all counted') + '</span>',
        m.exp ? '<span class="inv-pill warn"><i></i>' + fmt(m.exp) + ' expiring</span>' : '') +
      invStat('s2', 'stock', 'Store value', money(m.sv),
        bar('<i style="width:' + m.storeShare + '%;background:var(--success)"></i>'),
        '<span><b>' + m.storeShare + '%</b> of stock value</span><span><b>' + fmt(m.inStore) + '</b> in the store</span>') +
      invStat('s4', 'clipboard', 'Counter value', money(m.dv),
        bar('<i style="width:' + m.counterShare + '%;background:var(--purple)"></i>'),
        '<span><b>' + fmt(m.counterUnits) + '</b> units at counter</span><span><b>' + fmt(m.atCounter) + '</b> medicines</span>') +
      invStat(m.below ? 's6 clickable' : 's2', 'alert', 'Below threshold', fmt(m.below),
        bar(seg(m.out, m.total, 'var(--danger)') + seg(m.low, m.total, 'var(--warning)')),
        '<span><b class="text-danger">' + fmt(m.out) + '</b> out &middot; <b class="text-warning">' + fmt(m.low) + '</b> low</span><span>' +
          (m.below && m.worst ? 'worst: ' + esc(shortName(m.worst.name)) : 'all above threshold') + '</span>',
        m.below ? '<span class="inv-pill"><i></i>review</span>' : '',
        m.below ? ' data-inv-filter="low" role="button" tabindex="0" title="Show low &amp; out-of-stock medicines"' : '');
    Icons.hydrate(wrap);
  }

  function ensureInvChrome() {
    var tbl = document.getElementById('invTable');
    if (tbl && !tbl.tFoot) {
      var tf = tbl.createTFoot();
      tf.innerHTML = '<tr>' +
        '<td colspan="3"><span class="foot-label">Totals &middot;</span> <span class="foot-value" id="invFootCount">-</span></td>' +
        '<td class="num" id="invFootStore"></td><td class="num" id="invFootCounter"></td>' +
        '<td class="num" id="invFootValue"></td><td colspan="2"></td></tr>';
    }
    if (!document.getElementById('invShown')) {
      var h = document.querySelector('#page-Inventory .panel-header h2');
      if (h) { var s = document.createElement('span'); s.className = 'inv-count'; s.id = 'invShown'; h.insertAdjacentElement('afterend', s); }
    }
  }
  function isExpiring(p) { return p.store_balance > 0 && p.last_expiry && p.last_expiry !== '0000-00-00' && H.daysBetween(H.today(), p.last_expiry) <= 90; }
  function setInvFilter(v) { invFilter = v; var t = document.querySelector('#invTabs .status-tab[data-value="' + v + '"]'); if (t) UI.activateTab(t); else if (invTable) applyInvFilter(); }
  function applyInvFilter() {
    var rows = invRows.filter(function (p) {
      if (invFilter === 'low') return p.store_status === 'low' || p.dist_status === 'low';
      if (invFilter === 'out') return p.store_status === 'out' || p.dist_status === 'out';
      if (invFilter === 'expiring') return isExpiring(p);
      return true;
    });
    invTable.setRows(rows);
  }
  function exportInventory() {
    var head = ['Medicine', 'Code', 'Unit price', 'Store balance', 'Counter qty', 'Store value', 'Counter value', 'Last batch', 'Last expiry'];
    var lines = [head.join(',')].concat(invTable.view().map(function (p) { return [p.description, p.code, p.unit_price, p.store_balance === null ? '' : p.store_balance, p.dist_qty, p.store_value, p.dist_value, p.last_batch || '', p.last_expiry || ''].map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }));
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'inventory-' + H.today() + '.csv'; document.body.appendChild(a); a.click(); a.remove();
  }

  var mvTable = null, mvProduct = null, mvAllRows = [], mvKind = 'all';
  /* ---------------------------------------------------------- stock count

     A physical count is staged in stock_count_sessions / stock_count_lines (server side),
     never written straight to products/stock — so pausing, resuming, and several people
     counting different shelves at once never risks the numbers dispensing/billing actually
     use. Each field autosaves on change (same convention as the rest of Medisoft); nothing
     here is a page-wide submit, so it never blocks other work. Re-entering a product just
     edits its one row (the server enforces that with a unique key), never duplicates it.
     Only "Finalize" (store-manager only) writes the counted numbers into the live ledger. */
  var cntRows = [], cntTable = null, cntFilter = 'pending', cntSession = null, cntMigrated = false;
  Nav.register('Count', loadCount);

  function cntStatusBadge(p) {
    if (p.applied) return '<span class="badge b-done"><span class="dot"></span>Applied</span>';
    if (p.counted_qty === null) return '<span class="badge b-neutral">Pending</span>';
    if (p.variance) return '<span class="badge b-waiting"><span class="dot"></span>Variance</span>';
    return '<span class="badge b-done"><span class="dot"></span>Counted</span>';
  }
  function cntVarianceCell(p) {
    if (p.counted_qty === null) return '<span class="muted">-</span>';
    var v = p.variance || 0;
    if (!v) return '<span class="muted">0</span>';
    return '<span class="' + (v > 0 ? 'text-warning' : 'text-danger') + ' bold">' + (v > 0 ? '+' : '') + fmt(v) + '</span>';
  }

  function loadCount() {
    var gate = document.getElementById('cntNoAccess'); if (gate) gate.classList.toggle('hidden', CAN);
    Api.get('stock_count').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the stock count');
      cntRows = r.data || []; cntSession = r.session || null; cntMigrated = !!r.migrated;
      var total = cntRows.length,
          counted = cntRows.filter(function (p) { return p.counted_qty !== null; }).length,
          pending = total - counted,
          variance = cntRows.filter(function (p) { return p.counted_qty !== null && p.variance; }).length;
      document.getElementById('cntTotal').textContent = fmt(total);
      document.getElementById('cntCounted').textContent = fmt(counted);
      document.getElementById('cntPending').textContent = fmt(pending);
      document.getElementById('cntVariance').textContent = fmt(variance);
      document.getElementById('cntc-all').textContent = total;
      document.getElementById('cntc-pending').textContent = pending;
      document.getElementById('cntc-counted').textContent = counted;
      document.getElementById('cntc-variance').textContent = variance;
      /* Until this facility finalizes its very first count, a pending item here means the
         one-time initial-stock migration still isn't done - pulse red to get it finished
         rather than treat it like routine housekeeping. Once migrated, a later recount's
         pending items get the plain, calm badge instead. */
      var urgent = !cntMigrated && pending > 0;
      var nc = document.getElementById('navCountPending');
      nc.textContent = pending;
      nc.classList.toggle('hidden', pending === 0);
      nc.classList.toggle('hot', urgent);
      nc.classList.toggle('pulse', urgent);
      var ncDot = document.getElementById('navCountDot');
      if (ncDot) ncDot.classList.toggle('hidden', !urgent);
      document.getElementById('cntSessionNote').textContent = cntSession
        ? ('Count in progress since ' + H.fmtDate(cntSession.started_at) + ', started by ' + (cntSession.started_by_name || '-'))
        : 'No count in progress - enter a quantity below to start one.';
      if (!cntTable) {
        cntTable = UI.table(document.getElementById('cntTable'), {
          rows: [], pageSize: 25, pager: '#cntPager', sort: 'description', empty: 'No medicine matches',
          rowAttrs: function (p) { return 'data-prod="' + p.prod_id + '"'; },
          columns: [
            { key: 'description', render: function (p) { return '<b>' + esc(p.description) + '</b>'; } },
            { key: 'rssb_npc_code', cls: 'mono muted', render: function (p) { return p.rssb_npc_code ? esc(p.rssb_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'rms_npc_code', cls: 'mono muted', render: function (p) { return p.rms_npc_code ? esc(p.rms_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'store_balance', cls: 'num tnum', render: function (p) { return p.store_balance === null ? '<span class="muted">-</span>' : fmt(p.store_balance); } },
            { key: 'counted_qty', cls: 'num', render: function (p) {
                if (p.counted_qty === null) return '<button type="button" class="btn small cnt-open">Count</button>';
                var n = (p.batches || []).length, label = fmt(p.counted_qty) + (n > 1 ? ' <span class="muted small">(' + n + ' batches)</span>' : '');
                return '<button type="button" class="btn small cnt-open">' + label + '</button>';
              } },
            { key: 'variance', cls: 'num tnum col-variance', render: cntVarianceCell },
            { key: 'counted_by', cls: 'muted col-countedby', render: function (p) { return p.counted_qty === null ? '<span class="muted">-</span>' : esc(p.counted_by || '-'); } },
            { key: 'status', render: cntStatusBadge }
          ]
        });
        document.getElementById('cntSearch').addEventListener('input', H.debounce(function (e) { cntTable.search(e.target.value); }, 200));
        document.getElementById('cntTabs').addEventListener('tab:change', function (e) { cntFilter = e.detail.value; applyCntFilter(); });
        document.getElementById('cntTable').addEventListener('click', function (e) {
          var btn = e.target.closest('.cnt-open'); if (!btn) return;
          var tr = btn.closest('tr[data-prod]'); if (!tr || !tr.dataset.prod) return;
          openCountModal(+tr.dataset.prod);
        });
      }
      applyCntFilter();
      if (cntModalProdId) {
        var cur = cntRows.filter(function (r) { return r.prod_id === cntModalProdId; })[0];
        if (cur) renderCountModal(cur);
      }
    });
  }

  function applyCntFilter() {
    var rows = cntRows.filter(function (p) {
      if (cntFilter === 'pending') return p.counted_qty === null;
      if (cntFilter === 'counted') return p.counted_qty !== null;
      if (cntFilter === 'variance') return p.counted_qty !== null && p.variance;
      return true;
    });
    cntTable.setRows(rows);
    document.getElementById('cntTable').classList.toggle('hide-pending-cols', cntFilter === 'pending');
  }

  /* Counting is per batch: opening a medicine's row shows every batch already counted this
     session (batch/expiry/qty/who) plus a small form to add one more. Re-submitting the same
     batch number edits that line instead of duplicating it (the server enforces the unique
     key); the modal just reflects whatever loadCount()'s next refresh comes back with. */
  var cntModalProdId = null;

  function openCountModal(prodId) {
    var p = cntRows.filter(function (r) { return r.prod_id === prodId; })[0];
    if (!p) return;
    cntModalProdId = prodId;
    renderCountModal(p);
    UI.openModal('#cntModal');
  }

  function renderCountModal(p) {
    document.getElementById('cntmTitle').textContent = p.description;
    document.getElementById('cntmSub').textContent = p.code + (p.program ? ' · ' + p.program : '');
    document.getElementById('cntmSystem').textContent = p.store_balance === null ? '-' : fmt(p.store_balance);
    document.getElementById('cntmTotal').textContent = p.counted_qty === null ? '-' : fmt(p.counted_qty);
    var batches = p.batches || [];
    document.querySelector('#cntmTable tbody').innerHTML = batches.length ? batches.map(function (b) {
      return '<tr data-line="' + b.id + '"><td>' + (b.batchno ? esc(b.batchno) : '<span class="muted">-</span>') + '</td>' +
        '<td>' + (b.expdate ? esc(H.fmtDate(b.expdate)) : '<span class="muted">-</span>') + '</td>' +
        '<td class="num">' + fmt(b.counted_qty) + '</td>' +
        '<td class="muted">' + esc(b.counted_by || '-') + '</td>' +
        '<td class="no-print">' + (b.applied ? '<span class="badge b-done">Applied</span>' : '<button type="button" class="btn small danger cntm-remove" data-line="' + b.id + '">Remove</button>') + '</td></tr>';
    }).join('') : '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No batches counted yet</span></div></td></tr>';
    document.getElementById('cntmAddForm').reset();
  }

  function saveBatchLine(form) {
    if (!cntModalProdId) return;
    if (!UI.validate(form)) return;
    var d = UI.serialize(form);
    var qty = d.counted_qty.trim();
    if (!/^\d+$/.test(qty)) { UI.toast('Enter a whole number, 0 or more', '', { type: 'warning' }); return; }
    var btn = form.querySelector('button[type="submit"]'); btn.classList.add('loading'); btn.disabled = true;
    Api.post('stock_count', { prod_id: cntModalProdId, batchno: d.batchno.trim(), expdate: d.expdate, counted_qty: +qty }, { action: 'save' }).then(function (r) {
      btn.classList.remove('loading'); btn.disabled = false;
      if (!r.ok) return fail(r, 'Not saved');
      UI.toast('Batch saved', '', { type: 'success', ms: 1500 });
      loadCount();
    });
  }

  function removeBatchLine(lineId) {
    Api.post('stock_count', { line_id: lineId }, { action: 'remove_line' }).then(function (r) {
      if (!r.ok) return fail(r, 'Not removed');
      loadCount();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('cntmAddForm').addEventListener('submit', function (e) { e.preventDefault(); saveBatchLine(e.target); });
    document.getElementById('cntmTable').addEventListener('click', function (e) {
      var b = e.target.closest('.cntm-remove'); if (!b) return;
      removeBatchLine(+b.dataset.line);
    });
    document.getElementById('cntModal').addEventListener('modal:close', function () { cntModalProdId = null; });
  });

  function finalizeCount() {
    if (!CAN) return UI.toast('View only', 'Finalizing needs store-manager (level 3) access', { type: 'warning' });
    var pending = cntRows.filter(function (p) { return p.counted_qty !== null && !p.applied; }).length;
    if (!pending) { UI.toast('Nothing to finalize', 'Enter at least one count first', { type: 'warning' }); return; }
    UI.confirm({
      title: 'Finalize this stock count?',
      text: pending + ' counted product(s) will replace their live store balance. Products not counted yet are left untouched, and anything that changed since it was counted is skipped and flagged for a recount instead of being overwritten.',
      ok: 'Finalize', danger: true
    }).then(function (yes) {
      if (!yes) return;
      Api.post('stock_count', {}, { action: 'finalize' }).then(function (r) {
        if (!r.ok) return fail(r, 'Could not finalize');
        var d = r.data || {};
        UI.toast('Stock count finalized', (d.applied || 0) + ' product(s) updated' + (d.conflicts && d.conflicts.length ? ', ' + d.conflicts.length + ' need a recount (changed while counting)' : ''), { type: 'success', ms: 3500 });
        loadCount();
      });
    });
  }

  /* ---------------------------------------------------- distribution count

     A separate, independent count from the store-side one above: staged in its own
     dist_count_sessions / dist_count_lines tables, counted against the counter's own live
     quantity (products.qtty) instead of a stock-ledger balance, and never summed or combined
     with the store count - they answer different questions. Same batch-per-line model, same
     autosave-per-batch UX, same one-time-migration nav alert convention, all independent of the
     store count's own session/lifecycle/alert. */
  var dcntRows = [], dcntTable = null, dcntFilter = 'pending', dcntSession = null, dcntMigrated = false;
  var dcntModalProdId = null;
  Nav.register('DistCount', loadDistCount);

  function dcntStatusBadge(p) {
    if (p.applied) return '<span class="badge b-done"><span class="dot"></span>Applied</span>';
    if (p.counted_qty === null) return '<span class="badge b-neutral">Pending</span>';
    if (p.variance) return '<span class="badge b-waiting"><span class="dot"></span>Variance</span>';
    return '<span class="badge b-done"><span class="dot"></span>Counted</span>';
  }
  function dcntVarianceCell(p) {
    if (p.counted_qty === null) return '<span class="muted">-</span>';
    var v = p.variance || 0;
    if (!v) return '<span class="muted">0</span>';
    return '<span class="' + (v > 0 ? 'text-warning' : 'text-danger') + ' bold">' + (v > 0 ? '+' : '') + fmt(v) + '</span>';
  }

  function loadDistCount() {
    var gate = document.getElementById('dcntNoAccess'); if (gate) gate.classList.toggle('hidden', CAN);
    Api.get('dist_count').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the distribution count');
      dcntRows = r.data || []; dcntSession = r.session || null; dcntMigrated = !!r.migrated;
      var total = dcntRows.length,
          counted = dcntRows.filter(function (p) { return p.counted_qty !== null; }).length,
          pending = total - counted,
          variance = dcntRows.filter(function (p) { return p.counted_qty !== null && p.variance; }).length;
      document.getElementById('dcntTotal').textContent = fmt(total);
      document.getElementById('dcntCounted').textContent = fmt(counted);
      document.getElementById('dcntPending').textContent = fmt(pending);
      document.getElementById('dcntVariance').textContent = fmt(variance);
      document.getElementById('dcntc-all').textContent = total;
      document.getElementById('dcntc-pending').textContent = pending;
      document.getElementById('dcntc-counted').textContent = counted;
      document.getElementById('dcntc-variance').textContent = variance;
      var urgent = !dcntMigrated && pending > 0;
      var nc = document.getElementById('navDistPending');
      nc.textContent = pending;
      nc.classList.toggle('hidden', pending === 0);
      nc.classList.toggle('hot', urgent);
      nc.classList.toggle('pulse', urgent);
      var ncDot = document.getElementById('navDistDot');
      if (ncDot) ncDot.classList.toggle('hidden', !urgent);
      document.getElementById('dcntSessionNote').textContent = dcntSession
        ? ('Count in progress since ' + H.fmtDate(dcntSession.started_at) + ', started by ' + (dcntSession.started_by_name || '-'))
        : 'No count in progress - enter a quantity below to start one.';
      if (!dcntTable) {
        dcntTable = UI.table(document.getElementById('dcntTable'), {
          rows: [], pageSize: 25, pager: '#dcntPager', sort: 'description', empty: 'No medicine matches',
          rowAttrs: function (p) { return 'data-prod="' + p.prod_id + '"'; },
          columns: [
            { key: 'description', render: function (p) { return '<b>' + esc(p.description) + '</b>'; } },
            { key: 'rssb_npc_code', cls: 'mono muted', render: function (p) { return p.rssb_npc_code ? esc(p.rssb_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'rms_npc_code', cls: 'mono muted', render: function (p) { return p.rms_npc_code ? esc(p.rms_npc_code) : '<span class="muted">-</span>'; } },
            { key: 'dist_qty', cls: 'num tnum', render: function (p) { return fmt(p.dist_qty); } },
            { key: 'counted_qty', cls: 'num', render: function (p) {
                if (p.counted_qty === null) return '<button type="button" class="btn small dcnt-open">Count</button>';
                var n = (p.batches || []).length, label = fmt(p.counted_qty) + (n > 1 ? ' <span class="muted small">(' + n + ' batches)</span>' : '');
                return '<button type="button" class="btn small dcnt-open">' + label + '</button>';
              } },
            { key: 'variance', cls: 'num tnum col-variance', render: dcntVarianceCell },
            { key: 'counted_by', cls: 'muted col-countedby', render: function (p) { return p.counted_qty === null ? '<span class="muted">-</span>' : esc(p.counted_by || '-'); } },
            { key: 'status', render: dcntStatusBadge }
          ]
        });
        document.getElementById('dcntSearch').addEventListener('input', H.debounce(function (e) { dcntTable.search(e.target.value); }, 200));
        document.getElementById('dcntTabs').addEventListener('tab:change', function (e) { dcntFilter = e.detail.value; applyDcntFilter(); });
        document.getElementById('dcntTable').addEventListener('click', function (e) {
          var btn = e.target.closest('.dcnt-open'); if (!btn) return;
          var tr = btn.closest('tr[data-prod]'); if (!tr || !tr.dataset.prod) return;
          openDistCountModal(+tr.dataset.prod);
        });
      }
      applyDcntFilter();
      if (dcntModalProdId) {
        var cur = dcntRows.filter(function (r) { return r.prod_id === dcntModalProdId; })[0];
        if (cur) renderDistCountModal(cur);
      }
    });
  }

  function applyDcntFilter() {
    var rows = dcntRows.filter(function (p) {
      if (dcntFilter === 'pending') return p.counted_qty === null;
      if (dcntFilter === 'counted') return p.counted_qty !== null;
      if (dcntFilter === 'variance') return p.counted_qty !== null && p.variance;
      return true;
    });
    dcntTable.setRows(rows);
    document.getElementById('dcntTable').classList.toggle('hide-pending-cols', dcntFilter === 'pending');
  }

  function openDistCountModal(prodId) {
    var p = dcntRows.filter(function (r) { return r.prod_id === prodId; })[0];
    if (!p) return;
    dcntModalProdId = prodId;
    renderDistCountModal(p);
    UI.openModal('#dcntModal');
  }

  function renderDistCountModal(p) {
    document.getElementById('dcntmTitle').textContent = p.description;
    document.getElementById('dcntmSub').textContent = p.code + (p.program ? ' · ' + p.program : '');
    document.getElementById('dcntmSystem').textContent = fmt(p.dist_qty);
    document.getElementById('dcntmTotal').textContent = p.counted_qty === null ? '-' : fmt(p.counted_qty);
    var batches = p.batches || [];
    document.querySelector('#dcntmTable tbody').innerHTML = batches.length ? batches.map(function (b) {
      return '<tr data-line="' + b.id + '"><td>' + (b.batchno ? esc(b.batchno) : '<span class="muted">-</span>') + '</td>' +
        '<td>' + (b.expdate ? esc(H.fmtDate(b.expdate)) : '<span class="muted">-</span>') + '</td>' +
        '<td class="num">' + fmt(b.counted_qty) + '</td>' +
        '<td class="muted">' + esc(b.counted_by || '-') + '</td>' +
        '<td class="no-print">' + (b.applied ? '<span class="badge b-done">Applied</span>' : '<button type="button" class="btn small danger dcntm-remove" data-line="' + b.id + '">Remove</button>') + '</td></tr>';
    }).join('') : '<tr><td colspan="5"><div class="table-empty">' + Icons.svg('inbox') + '<span>No batches counted yet</span></div></td></tr>';
    document.getElementById('dcntmAddForm').reset();
  }

  function saveDistBatchLine(form) {
    if (!dcntModalProdId) return;
    if (!UI.validate(form)) return;
    var d = UI.serialize(form);
    var qty = d.counted_qty.trim();
    if (!/^\d+$/.test(qty)) { UI.toast('Enter a whole number, 0 or more', '', { type: 'warning' }); return; }
    var btn = form.querySelector('button[type="submit"]'); btn.classList.add('loading'); btn.disabled = true;
    Api.post('dist_count', { prod_id: dcntModalProdId, batchno: d.batchno.trim(), expdate: d.expdate, counted_qty: +qty }, { action: 'save' }).then(function (r) {
      btn.classList.remove('loading'); btn.disabled = false;
      if (!r.ok) return fail(r, 'Not saved');
      UI.toast('Batch saved', '', { type: 'success', ms: 1500 });
      loadDistCount();
    });
  }

  function removeDistBatchLine(lineId) {
    Api.post('dist_count', { line_id: lineId }, { action: 'remove_line' }).then(function (r) {
      if (!r.ok) return fail(r, 'Not removed');
      loadDistCount();
    });
  }

  function finalizeDistCount() {
    if (!CAN) return UI.toast('View only', 'Finalizing needs store-manager (level 3) access', { type: 'warning' });
    var pending = dcntRows.filter(function (p) { return p.counted_qty !== null && !p.applied; }).length;
    if (!pending) { UI.toast('Nothing to finalize', 'Enter at least one count first', { type: 'warning' }); return; }
    UI.confirm({
      title: 'Finalize this distribution count?',
      text: pending + ' counted product(s) will replace their live counter quantity. Products not counted yet are left untouched, and anything that changed since it was counted is skipped and flagged for a recount instead of being overwritten.',
      ok: 'Finalize', danger: true
    }).then(function (yes) {
      if (!yes) return;
      Api.post('dist_count', {}, { action: 'finalize' }).then(function (r) {
        if (!r.ok) return fail(r, 'Could not finalize');
        var d = r.data || {};
        UI.toast('Distribution count finalized', (d.applied || 0) + ' product(s) updated' + (d.conflicts && d.conflicts.length ? ', ' + d.conflicts.length + ' need a recount (changed while counting)' : ''), { type: 'success', ms: 3500 });
        loadDistCount();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('dcntmAddForm').addEventListener('submit', function (e) { e.preventDefault(); saveDistBatchLine(e.target); });
    document.getElementById('dcntmTable').addEventListener('click', function (e) {
      var b = e.target.closest('.dcntm-remove'); if (!b) return;
      removeDistBatchLine(+b.dataset.line);
    });
    document.getElementById('dcntModal').addEventListener('modal:close', function () { dcntModalProdId = null; });
  });

  Nav.register('Movement', function () { if (mvProduct) loadMovement(mvProduct); }, { once: false });
  function openProduct(id) { mvProduct = id; Nav.show('Movement'); }
  function isoDate(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function mvPresetActive(range) { document.querySelectorAll('#mvPresets button').forEach(function (b) { b.classList.toggle('active', b.dataset.range === range); }); }
  function setMvPreset(range) {
    var from = '', to = '';
    if (range !== 'all') {
      var now = new Date(); to = isoDate(now); var f = new Date();
      if (range === '30') { f.setDate(f.getDate() - 30); from = isoDate(f); }
      else if (range === '90') { f.setDate(f.getDate() - 90); from = isoDate(f); }
      else if (range === 'ytd') { from = isoDate(new Date(now.getFullYear(), 0, 1)); }
    }
    document.getElementById('mvFrom').value = from;
    document.getElementById('mvTo').value = to;
    mvPresetActive(range);
    if (mvProduct) loadMovement(mvProduct);
  }
  function applyMvFilter() {
    if (!mvTable) return;
    mvTable.setRows(mvKind === 'all' ? mvAllRows : mvAllRows.filter(function (m) { return m.kind === mvKind; }));
  }
  document.addEventListener('DOMContentLoaded', function () {
    productTypeahead(document.getElementById('mvSearch'), function (p) { mvProduct = p.prod_id; loadMovement(p.prod_id); });
    ['mvFrom', 'mvTo'].forEach(function (id) { document.getElementById(id).addEventListener('change', function () { mvPresetActive(''); if (mvProduct) loadMovement(mvProduct); }); });
    document.getElementById('mvPresets').addEventListener('click', function (e) { var b = e.target.closest('button[data-range]'); if (b) setMvPreset(b.dataset.range); });
    document.getElementById('mvKindTabs').addEventListener('tab:change', function (e) { mvKind = e.detail.value; applyMvFilter(); });
  });
  function loadMovement(id) {
    Api.get('movement', { product: id, from: document.getElementById('mvFrom').value, to: document.getElementById('mvTo').value }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the stock card');
      var p = r.data.product, L = r.data.ledger;
      document.getElementById('mvEmpty').classList.add('hidden'); document.getElementById('mvBody').classList.remove('hidden');
      document.getElementById('mvSearch').value = p.description;
      document.getElementById('mvFicheBtn').disabled = false; document.getElementById('mvFicheBtn').dataset.prod = p.prod_id;
      document.getElementById('mvTitle').textContent = 'Ledger';
      document.getElementById('mvSub').textContent = L.length + ' movement' + (L.length === 1 ? '' : 's') + (L.length === 500 ? ' (latest 500)' : '');
      var storeSt = p.store_balance === null ? 'none' : p.store_balance <= 0 ? 'out' : p.store_balance <= p.store_threshold ? 'low' : 'ok';
      var distSt = p.dist_qty <= 0 ? 'out' : p.dist_qty <= p.dist_threshold ? 'low' : 'ok';

      document.getElementById('mvInfo').innerHTML = mvHero(p, storeSt, distSt);

      var sums = { received: 0, issued: 0, loss: 0 };
      L.forEach(function (m) { sums.received += +m.received || 0; if (m.kind === 'loss') sums.loss += +m.issued || 0; else if (m.kind === 'issue') sums.issued += +m.issued || 0; });
      document.getElementById('mvSummary').innerHTML = mvSummary(sums);

      var counts = { receipt: 0, issue: 0, loss: 0 };
      L.forEach(function (m) { if (counts[m.kind] !== undefined) counts[m.kind]++; });
      document.getElementById('pc-mv-all').textContent = fmt(L.length);
      document.getElementById('pc-mv-rec').textContent = fmt(counts.receipt);
      document.getElementById('pc-mv-iss').textContent = fmt(counts.issue);
      document.getElementById('pc-mv-loss').textContent = fmt(counts.loss);

      if (!mvTable) {
        mvTable = UI.table(document.getElementById('mvTable'), {
          rows: [], pageSize: 15, pager: '#mvPager', empty: 'No movements in this period',
          columns: [
            { key: 'date', cls: 'nowrap', render: function (m) { return esc(H.fmtDate(m.date)); } },
            { key: 'kind', render: function (m) { return kindChip(m.kind) + (m.from_to && m.kind !== 'issue' && m.kind !== 'loss' ? ' <span class="muted small">' + esc(m.from_to) + '</span>' : ''); } },
            { key: 'batchno', cls: 'mono' },
            { key: 'expdate', render: function (m) { return expiryCell(m.expdate); } },
            { key: 'received', cls: 'num tnum', render: function (m) { return +m.received > 0 ? '<span class="text-success bold">+' + fmt(m.received) + '</span>' : ''; } },
            { key: 'issued', cls: 'num tnum', render: function (m) { return +m.issued > 0 ? '<span class="' + (m.kind === 'loss' ? 'text-danger' : 'text-warning') + ' bold">−' + fmt(m.issued) + '</span>' : ''; } },
            { key: 'balance', cls: 'num tnum bold', render: function (m) { return fmt(m.balance); } },
            { key: 'fullname', render: function (m) { return esc(m.fullname || '') + (m.observation ? '<div class="muted small">' + esc(m.observation) + '</div>' : ''); } }
          ]
        });
      }
      mvAllRows = L;
      applyMvFilter();

      var byYm = {}; r.data.monthly.forEach(function (x) { byYm[x.ym] = x; });
      var months = []; for (var i = 11; i >= 0; i--) { var dt = new Date(); dt.setDate(1); dt.setMonth(dt.getMonth() - i); months.push(dt.getFullYear() + '-' + ('0' + (dt.getMonth() + 1)).slice(-2)); }
      var mo = months.map(function (ym) { return byYm[ym] || { ym: ym, received: 0, issued: 0, losses: 0 }; });
      var mvS = barSeries([{ name: 'Received', values: mo.map(function (x) { return +x.received; }), color: cssVar('--teal') }, { name: 'Issued', values: mo.map(function (x) { return +x.issued; }), color: cssVar('--purple') }, { name: 'Losses', values: mo.map(function (x) { return +x.losses; }), color: cssVar('--danger') }]);
      Charts.bars('#mvChart', { width: 320, height: 180, labels: mo.map(function (x) { return monthLabel(x.ym); }), series: mvS.series });
      document.querySelector('#page-Movement .dash-card-head p').textContent = 'Last 12 months (' + mvS.unit + ')';
      Icons.hydrate(document.getElementById('mvBody'));
    });
  }
  function mvStoreBadge(st) {
    return st === 'none' ? '<span class="badge b-neutral">No ledger</span>'
      : st === 'out' ? '<span class="badge b-danger"><span class="dot"></span>Out of stock</span>'
      : st === 'low' ? '<span class="badge b-waiting"><span class="dot"></span>Low stock</span>'
      : '<span class="badge b-done"><span class="dot"></span>In stock</span>';
  }
  function mvCounterBadge(st) {
    return st === 'out' ? '<span class="badge b-danger"><span class="dot"></span>Out</span>'
      : st === 'low' ? '<span class="badge b-waiting"><span class="dot"></span>Low</span>'
      : '<span class="badge b-done"><span class="dot"></span>OK</span>';
  }
  function mvHero(p, storeSt, distSt) {
    var meta = [
      'Code <b class="mono">' + esc(p.code || '-') + '</b>',
      'Selling price <b>' + rwf(p.unit_price) + '</b>',
      'Last batch <b class="mono">' + esc(p.last_batch || '-') + '</b>',
      'Last expiry <b>' + (p.last_expiry && p.last_expiry !== '0000-00-00' ? esc(H.fmtDate(p.last_expiry)) : '-') + '</b>'
    ];
    return '<div class="mv-hero-main">' +
        '<div class="mv-hero-name">' + esc(p.description) + '</div>' +
        '<div class="mv-hero-meta">' + meta.map(function (x) { return '<span>' + x + '</span>'; }).join('') + '</div>' +
      '</div>' +
      '<div class="mv-hero-levels">' +
        '<div class="mv-level ' + storeSt + '"><span class="mv-l-lbl">Store balance</span><span class="mv-l-val">' + (p.store_balance === null ? '-' : fmt(p.store_balance)) + '</span>' + mvStoreBadge(storeSt) + '</div>' +
        '<div class="mv-level ' + distSt + '"><span class="mv-l-lbl">Counter quantity</span><span class="mv-l-val">' + fmt(p.dist_qty) + '</span>' + mvCounterBadge(distSt) + '</div>' +
      '</div>';
  }
  function mvSummary(s) {
    function tile(cls, icon, label, val, sub) {
      return '<div class="stat ' + cls + '"><div class="icon-pill"><span class="h-icon" data-icon="' + icon + '"></span></div><div class="label">' + label + '</div><div class="value">' + val + '</div><div class="stat-sub">' + sub + '</div></div>';
    }
    return tile('s2', 'download', 'Received', fmt(s.received), 'units into the store, this period') +
      tile('s4', 'transfer', 'Issued to counter', fmt(s.issued), 'units moved out, this period') +
      tile('s6', 'alert', 'Losses', fmt(s.loss), 'units written off, this period');
  }
  function info(l, v, cls) { return '<div class="info-item"><div class="lbl">' + esc(l) + '</div><div class="val ' + (cls || '') + '">' + v + '</div></div>'; }

  var rcDay = H.today(), rcProduct = null;
  Nav.register('Receive', function () { loadDay(rcDay); loadDays(); });
  document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('rcForm');
    f.date.value = H.today(); f.expdate.value = '';
    document.getElementById('rcDay').value = rcDay;
    productTypeahead(document.getElementById('rcProduct'), function (p) {
      rcProduct = p; f.product.value = p.prod_id;
      document.getElementById('rcProductHint').innerHTML = 'Store: <b>' + (p.store_balance === null ? '-' : fmt(p.store_balance)) + '</b> · Counter: <b>' + fmt(p.dist_qty) + '</b> · Current price <b>' + fmt(p.unit_price) + '</b> RWF' + (p.last_batch ? ' · last batch <span class="mono">' + esc(p.last_batch) + '</span>' : '');
      if (!f.PA.value && p.buying_price > 0) { f.PA.value = p.buying_price; }
      updatePV();
    });
    document.getElementById('rcProduct').addEventListener('input', function () { rcProduct = null; f.product.value = ''; });
    f.PA.addEventListener('input', updatePV);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!CAN) return UI.toast('View only', 'Recording stock needs level-3 access', { type: 'warning' });
      if (!f.product.value) { UI.toast('Pick a medicine from the list', '', { type: 'warning' }); document.getElementById('rcProduct').focus(); return; }
      if (!UI.validate(f)) return;
      var body = UI.serialize(f);
      var btn = f.querySelector('button[type=submit]'); btn.classList.add('loading'); btn.disabled = true;
      Api.post('stock', body, { action: 'receive' }).then(function (r) {
        btn.classList.remove('loading'); btn.disabled = false;
        if (!r.ok) return fail(r, 'Not saved');
        UI.toast('Stock received', rcProduct.description + ' +' + fmt(body.received) + ' → store balance ' + fmt(r.data.balance) + ' · price ' + fmt(r.data.unit_price) + ' RWF', { type: 'success' });
        ['received', 'batchno', 'expdate', 'PA'].forEach(function (k) { f[k].value = ''; });
        document.getElementById('rcProduct').value = ''; f.product.value = ''; rcProduct = null; updatePV();
        document.getElementById('rcProductHint').textContent = 'Saved. Add the next line or change the supplier.';
        if (body.date !== rcDay) { rcDay = body.date; document.getElementById('rcDay').value = rcDay; }
        loadDay(rcDay); loadDays();
        document.getElementById('rcProduct').focus();
      });
    });
    document.getElementById('rcDay').addEventListener('change', function (e) { rcDay = e.target.value; loadDay(rcDay); });
    document.getElementById('rcDayToday').addEventListener('click', function () { rcDay = H.today(); document.getElementById('rcDay').value = rcDay; loadDay(rcDay); });
    document.getElementById('rcTable').addEventListener('click', function (e) {
      var b = e.target.closest('[data-del]'); if (!b) return;
      UI.confirm({ title: 'Remove this delivery line?', text: b.dataset.label + ' - the store balance goes back to what it was before this line.', ok: 'Remove', danger: true }).then(function (yes) {
        if (!yes) return;
        Api.post('stock', { stock_id: +b.dataset.del }, { action: 'delete' }).then(function (r) { if (!r.ok) return fail(r, 'Not removed'); UI.toast('Line removed', '', { type: 'success' }); loadDay(rcDay); loadDays(); });
      });
    });
    document.getElementById('rcDays').addEventListener('click', function (e) { var p = e.target.closest('[data-day]'); if (!p) return; rcDay = p.dataset.day; document.getElementById('rcDay').value = rcDay; loadDay(rcDay); });
    function updatePV() { var pa = parseFloat(f.PA.value); document.getElementById('rcPV').textContent = pa > 0 ? fmt(pa + pa * 0.2, 2) : '-'; }
  });
  function loadDay(date) {
    Api.get('stock', { date: date }).then(function (r) {
      var tb = document.querySelector('#rcTable tbody');
      if (!r.ok) { tb.innerHTML = ''; return fail(r, 'Could not load deliveries'); }
      var rows = r.data || [];
      tb.innerHTML = rows.length ? rows.map(function (m) {
        var canDel = CAN && +m.is_latest === 1;
        return '<tr><td><b>' + esc(m.description) + '</b></td><td>' + esc(m.from_to) + '</td><td class="mono">' + esc(m.batchno) + '</td><td>' + expiryCell(m.expdate) + '</td><td class="num text-success bold">+' + fmt(m.received) + '</td><td class="num bold">' + fmt(m.balance) + '</td><td class="muted">' + esc(m.fullname || '') + '</td>' +
          '<td class="no-print"><div class="row-actions">' + (canDel ? '<button data-del="' + m.stock_id + '" data-label="' + esc(m.description + ' +' + m.received) + '" title="Remove"><span class="h-icon" data-icon="trash"></span></button>' : '<span class="muted small" title="Later movements exist">locked</span>') + '</div></td></tr>';
      }).join('') : '<tr><td colspan="8"><div class="table-empty">' + Icons.svg('inbox') + '<span>No deliveries on ' + esc(H.fmtDate(date)) + '</span></div></td></tr>';
      Icons.hydrate(tb);
      document.querySelectorAll('#rcDays .pill-item').forEach(function (p) { p.classList.toggle('active', p.dataset.day === date); });
    });
  }
  function loadDays() {
    Api.get('stock', { days: 1 }, { silent: true }).then(function (r) {
      var days = r.data || [];
      document.getElementById('rcDays').innerHTML = days.slice(0, 12).map(function (d) { return '<span class="pill-item clickable' + (d.date === rcDay ? ' active' : '') + '" data-day="' + esc(d.date) + '" title="' + esc(d.fullname || '') + '">' + esc(H.fmtDate(d.date)) + ' <span class="muted">· ' + d.line_count + '</span></span>'; }).join('') || '<span class="muted small">No deliveries recorded yet</span>';
      var sup = {}; days.forEach(function (d) { String(d.suppliers || '').split(', ').forEach(function (s) { if (s) sup[s] = 1; }); });
      document.getElementById('rcSuppliers').innerHTML = Object.keys(sup).sort().map(function (s) { return '<option value="' + esc(s) + '">'; }).join('');
    });
  }

  var reqTable = null, reqRows = [], reqFilter = 'pending', rqCur = null;
  Nav.register('Requisitions', loadRequisitions);
  function loadRequisitions() {
    Api.get('requisitions').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load requisitions');
      reqRows = r.data || [];
      var pend = reqRows.filter(function (x) { return +x.confirmed === 0; }).length;
      document.getElementById('pc-req-pending').textContent = pend; document.getElementById('pc-req-done').textContent = reqRows.length - pend; document.getElementById('pc-req-all').textContent = reqRows.length;
      var nr = document.getElementById('navReq'); nr.textContent = pend; nr.classList.toggle('hidden', !pend);
      if (!reqTable) {
        reqTable = UI.table(document.getElementById('reqTable'), {
          rows: [], pageSize: 15, pager: '#reqPager', sort: 'req_number', dir: 'desc', empty: 'No requisition here',
          rowAttrs: function (q) { return 'data-req="' + q.req_number + '" data-user="' + q.user_id + '"'; },
          columns: [
            { key: 'req_number', render: function (q) { return '<b>No. ' + esc(q.req_number) + '</b>'; } },
            { key: 'date', cls: 'nowrap', render: function (q) { return esc(H.fmtDate(q.date)); } },
            { key: 'fullname', render: function (q) { return esc(q.fullname) + (q.location ? '<div class="muted small">' + esc(q.location) + '</div>' : ''); } },
            { key: 'comment', cls: 'muted', render: function (q) { return esc(q.comment === 'none' ? '' : q.comment); } },
            { key: 'line_count', cls: 'num tnum' },
            { key: 'units', cls: 'num tnum', render: function (q) { return fmt(q.units); } },
            { key: 'confirmed', render: function (q) { return +q.confirmed ? '<span class="badge b-done"><span class="dot"></span>Confirmed</span>' : '<span class="badge b-waiting"><span class="dot"></span>Waiting</span>'; } },
            { key: 'a', cls: 'no-print', render: function (q) { return '<div class="row-actions"><button class="care-btn" data-open-req="' + q.req_number + '" data-req-user="' + q.user_id + '">' + (+q.confirmed ? 'View' : 'Review') + '</button><button data-print-req="' + q.req_number + '" title="Print"><span class="h-icon" data-icon="print"></span></button></div>'; } }
          ]
        });
        document.getElementById('reqSearch').addEventListener('input', H.debounce(function (e) { reqTable.search(e.target.value); }, 200));
        document.getElementById('reqTabs').addEventListener('tab:change', function (e) { reqFilter = e.detail.value; applyReqFilter(); });
        document.getElementById('reqTable').addEventListener('click', function (e) {
          if (e.target.closest('[data-open-req], [data-print-req]')) return;
          var tr = e.target.closest('tr[data-req]'); if (tr) openReq(+tr.dataset.req, +tr.dataset.user);
        });
      }
      applyReqFilter();
    });
  }
  function applyReqFilter() {
    reqTable.setRows(reqRows.filter(function (q) { return reqFilter === 'all' ? true : reqFilter === 'done' ? +q.confirmed === 1 : +q.confirmed === 0; }));
  }
  function openReq(no, userId) {
    Api.get('requisitions', { req_number: no, user_id: userId }).then(function (r) {
      if (!r.ok) return fail(r, 'Could not open the requisition');
      rqCur = r.data; var h = r.data.header, lines = r.data.lines, pending = +h.confirmed === 0;
      document.getElementById('rqTitle').textContent = 'Requisition No. ' + h.req_number;
      document.getElementById('rqSub').textContent = H.fmtDate(h.date) + ' · ' + (h.fullname || '') + (h.location ? ' · ' + h.location : '') + (h.comment && h.comment !== 'none' ? ' · “' + h.comment + '”' : '') + (pending ? '' : ' · confirmed');
      var shorts = lines.filter(function (l) { return l.short; });
      document.getElementById('rqShort').classList.toggle('hidden', !(pending && shorts.length));
      document.getElementById('rqShortText').textContent = shorts.map(function (l) { return l.description + ' (' + fmt(l.store_balance) + ' in store, ' + fmt(l.order_qtty) + ' requested)'; }).join('; ') + '. Reduce the quantity or receive stock first.';
      document.querySelector('#rqTable tbody').innerHTML = lines.map(function (l) {
        var editable = pending && CAN;
        return '<tr class="' + (pending && l.short ? 'rq-row-short' : '') + '" data-prod="' + l.prod_id + '"><td><b>' + esc(l.description) + '</b></td><td class="num">' + fmt(l.prev_qtty) + '</td>' +
          '<td class="num">' + (editable ? '<input class="rq-qty" type="number" min="0" value="' + esc(l.order_qtty) + '" data-orig="' + esc(l.order_qtty) + '">' : '<b>' + fmt(l.order_qtty) + '</b>') + '</td>' +
          '<td class="num">' + (!pending ? '<span class="muted">-</span>' : l.store_balance === null ? '<span class="muted">no ledger</span>' : fmt(l.store_balance)) + '</td>' +
          '<td class="num ' + (pending && l.after !== null && l.after < 0 ? 'text-danger bold' : '') + '">' + (!pending || l.after === null ? '<span class="muted">-</span>' : fmt(l.after)) + '</td>' +
          '<td class="no-print">' + (editable ? '<button class="btn small" data-save-qty="' + l.prod_id + '" hidden>Save</button>' : '') + '</td></tr>';
      }).join('') || '<tr><td colspan="6"><div class="table-empty">' + Icons.svg('inbox') + '<span>No lines</span></div></td></tr>';
      var cb = document.getElementById('rqConfirm'); cb.hidden = !pending; cb.disabled = !CAN;
      UI.openModal('#reqModal', { noFocus: true });
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    var tbl = document.getElementById('rqTable');
    tbl.addEventListener('input', function (e) { var i = e.target.closest('.rq-qty'); if (!i) return; var b = i.closest('tr').querySelector('[data-save-qty]'); if (b) b.hidden = i.value === i.dataset.orig; });
    tbl.addEventListener('click', function (e) {
      var b = e.target.closest('[data-save-qty]'); if (!b) return;
      var tr = b.closest('tr'), i = tr.querySelector('.rq-qty'), qty = parseInt(i.value, 10);
      if (isNaN(qty) || qty < 0) return UI.toast('Quantity must be zero or more', '', { type: 'warning' });
      Api.post('requisitions', { req_number: rqCur.header.req_number, prod_id: +b.dataset.saveQty, qty: qty }, { action: 'update_qty' }).then(function (r) {
        if (!r.ok) return fail(r, 'Not updated');
        UI.toast('Quantity updated', '', { type: 'success', ms: 2500 });
        openReq(+rqCur.header.req_number, +rqCur.user_id);
      });
    });
    document.getElementById('rqConfirm').addEventListener('click', function () {
      if (!rqCur) return;
      var shorts = rqCur.lines.filter(function (l) { return l.short; });
      var units = rqCur.lines.reduce(function (s, l) { return s + (+l.order_qtty); }, 0);
      UI.confirm({
        title: 'Confirm requisition No. ' + rqCur.header.req_number + '?',
        text: fmt(units) + ' units across ' + rqCur.lines.length + ' medicines move from the store to the distribution counter.' + (shorts.length ? ' WARNING: ' + shorts.length + ' line(s) exceed the store balance and will leave it negative.' : ''),
        ok: shorts.length ? 'Confirm anyway' : 'Confirm', danger: !!shorts.length
      }).then(function (yes) {
        if (!yes) return;
        var btn = document.getElementById('rqConfirm'); btn.classList.add('loading'); btn.disabled = true;
        Api.post('requisitions', { req_number: rqCur.header.req_number, user_id: rqCur.user_id }, { action: 'confirm' }).then(function (r) {
          btn.classList.remove('loading'); btn.disabled = false;
          if (!r.ok) return fail(r, 'Not confirmed');
          UI.toast('Requisition confirmed', r.data.moved + ' line(s) moved to the counter' + (r.data.skipped ? ', ' + r.data.skipped + ' skipped (no ledger or duplicate)' : ''), { type: 'success' });
          UI.closeModal('#reqModal'); loadRequisitions();
        });
      });
    });
  });

  var lsTable = null, lsProduct = null;
  Nav.register('Losses', loadLosses);
  document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('lsForm'); f.date.value = H.today();
    productTypeahead(document.getElementById('lsProduct'), function (p) {
      lsProduct = p; f.product.value = p.prod_id;
      var sel = f.batchno; sel.disabled = true; sel.innerHTML = '<option value="">Loading batches...</option>';
      Api.get('losses', { product: p.prod_id }, { silent: true }).then(function (r) {
        var b = r.data || [];
        sel.innerHTML = b.length ? '<option value="">Choose a batch</option>' + b.map(function (x) { return '<option value="' + esc(x.batchno) + '">' + esc(x.batchno || '(no batch)') + ' - ' + fmt(x.balance) + ' left' + (x.expdate && x.expdate !== '0000-00-00' ? ', exp ' + H.fmtDate(x.expdate) : '') + '</option>'; }).join('') : '<option value="">No batch recorded for this medicine</option>';
        sel.disabled = !b.length;
        document.getElementById('lsBatchHint').textContent = b.length ? 'The loss is deducted from the running balance of the chosen batch.' : 'Receive stock for this medicine first.';
      });
    });
    document.getElementById('lsProduct').addEventListener('input', function () { lsProduct = null; f.product.value = ''; });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!CAN) return UI.toast('View only', 'Recording a loss needs level-3 access', { type: 'warning' });
      if (!f.product.value) { UI.toast('Pick a medicine from the list', '', { type: 'warning' }); return; }
      if (!UI.validate(f)) return;
      var body = UI.serialize(f);
      UI.confirm({ title: 'Record this loss?', text: lsProduct.description + ' - ' + fmt(body.issued) + ' unit(s) from batch ' + body.batchno + ' will be written off.', ok: 'Record loss', danger: true }).then(function (yes) {
        if (!yes) return;
        Api.post('losses', body, { action: 'record' }).then(function (r) {
          if (!r.ok) return fail(r, 'Not recorded');
          UI.toast('Loss recorded', 'Store balance for that batch is now ' + fmt(r.data.balance), { type: 'success' });
          f.issued.value = ''; f.observation.value = ''; f.batchno.innerHTML = '<option value="">Pick a medicine first</option>'; f.batchno.disabled = true; document.getElementById('lsProduct').value = ''; f.product.value = ''; lsProduct = null;
          loadLosses();
        });
      });
    });
  });
  function loadLosses() {
    Api.get('losses').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load losses');
      var rows = r.data || [];
      document.getElementById('lsTotal').textContent = rwf(r.total || 0); document.getElementById('lsCount').textContent = fmt(rows.length);
      if (!lsTable) {
        lsTable = UI.table(document.getElementById('lsTable'), {
          rows: [], pageSize: 15, pager: '#lsPager', sort: 'date', dir: 'desc', empty: 'No losses recorded',
          columns: [
            { key: 'date', cls: 'nowrap', render: function (m) { return esc(H.fmtDate(m.date)); } },
            { key: 'description', render: function (m) { return '<b>' + esc(m.description) + '</b>'; } },
            { key: 'batchno', cls: 'mono' },
            { key: 'observation', cls: 'muted' },
            { key: 'issued', cls: 'num tnum text-danger bold', render: function (m) { return '−' + fmt(m.issued); } },
            { key: 'unit_price', cls: 'num tnum', render: function (m) { return fmt(m.unit_price); } },
            { key: 'value', cls: 'num tnum bold', render: function (m) { return fmt(m.value); } },
            { key: 'fullname', cls: 'muted' }
          ]
        });
        document.getElementById('lsSearch').addEventListener('input', H.debounce(function (e) { lsTable.search(e.target.value); }, 200));
      }
      lsTable.setRows(rows);
    });
  }

  /* ---------------------------------------------------------- consumables

     Consumables are not handed over at a counter: they go out on the bill when the visit is billed, and
     that is what moves consommables.qtty. So the list is built around what gets used, and the only two
     operations there have ever been, a delivery and a loss, sit in one strip at the top of the page. */
  var cnRows = [], cnTable = null, cnFilter = 'all', cnMeta = null, cnItem = null, cnMode = 'receive';
  Nav.register('Consumables', loadConsumables);

  function loadConsumables() {
    Api.get('consumables').then(function (r) {
      if (!r.ok) return fail(r, 'Could not load the consumables');
      cnRows = r.data || []; cnMeta = r.meta || {};
      renderConsumKpis();
      if (!cnTable) {
        cnTable = UI.table(document.getElementById('cnTable'), {
          rows: [], pageSize: 60, pager: '#cnPager', sort: 'usedYear', dir: 'desc', empty: 'No consumables in the list',
          columns: [
            { key: 'name', cls: 'cn-td-name', render: function (m) { return '<span class="cn-name" title="' + esc(m.name) + '">' + esc(m.name) + '</span>' + (m.insured ? '' : '<span class="badge b-neutral">not insured</span>'); } },
            { key: 'type', render: function (m) { return '<span class="cn-type ' + (m.type === 'medical' ? 'med' : 'oth') + '">' + (m.type === 'medical' ? 'Medical' : 'Other') + '</span>'; } },
            { key: 'usedYear', cls: 'num tnum', render: function (m) { return m.usedYear ? '<b>' + fmt(m.usedYear) + '</b>' : '<span class="muted">not used</span>'; } },
            { key: 'value12', cls: 'num tnum muted', render: function (m) { return m.usedYear ? fmt(m.value12) : '-'; } },
            { key: 'series', cls: 'cn-td-trend', render: function (m) { return usageBars(m.series); } },
            { key: 'used30', cls: 'num tnum', render: function (m) { return m.used30 ? fmt(m.used30) : '<span class="muted">0</span>'; } },
            { key: 'unit_price', cls: 'num tnum muted', render: function (m) { return fmt(m.unit_price, m.unit_price % 1 ? 2 : 0); } },
            { key: 'qtty', cls: 'num tnum cn-td-counter', render: function (m) { return '<span' + (m.low ? ' class="qty-low"' : '') + '>' + fmt(m.qtty) + '</span>'; } },
            {
              key: 'id', cls: 'no-print nowrap cn-td-act', render: function (m) {
                if (!CAN) return '';
                return '<button class="care-btn" data-cn-pick="' + m.id + '" title="Record a delivery or a loss for this item">' + Icons.svg('plus') + 'Record</button>';
              }
            }
          ]
        });
        document.getElementById('cnSearch').addEventListener('input', H.debounce(function (e) { cnTable.search(e.target.value); }, 200));
        document.getElementById('cnTabs').addEventListener('tab:change', function (e) { cnFilter = e.detail.value; applyCnFilter(); });
      }
      applyCnFilter();
      if (cnItem) { cnItem = findConsum(cnItem.id) || cnItem; cnAfter(); }
      loadConsumEntries();
    });
  }

  /* Twelve little bars, one per month, each scaled against that item's own busiest month, so the cell
     shows the shape of the year rather than how big the item is next to the others. */
  function usageBars(series) {
    if (!series || !series.length) return '';
    var w = 5, gap = 2, h = 18, n = series.length, W = n * (w + gap) - gap;
    var mx = Math.max.apply(null, series);
    var labels = (cnMeta && cnMeta.months) || [];
    var tip = series.map(function (v, i) { return (labels[i] ? monthLabel(labels[i]) : '') + ' ' + fmt(v); }).join(', ');
    var base = '<rect x="0" y="' + (h - 1) + '" width="' + W + '" height="1" class="base"/>';
    var bars = mx ? series.map(function (v, i) {
      if (!v) return '';
      var bh = Math.max(2, Math.round((h - 2) * v / mx));
      return '<rect x="' + (i * (w + gap)) + '" y="' + (h - 1 - bh) + '" width="' + w + '" height="' + bh + '" rx="1" class="on"/>';
    }).join('') : '';
    return '<svg class="cn-spark" width="' + W + '" height="' + h + '" title="' + esc(tip) + '" aria-label="' + esc(tip) + '">' + base + bars + '</svg>';
  }

  function findConsum(id) {
    for (var i = 0; i < cnRows.length; i++) { if (cnRows[i].id === id) return cnRows[i]; }
    return null;
  }

  function renderConsumKpis() {
    var m = cnMeta || {}, n = cnRows.length;
    document.getElementById('cnInUse').textContent = fmt(m.inUse || 0);
    document.getElementById('cnInUseSub').textContent = 'of ' + fmt(n) + ' items, ' + fmt(m.notUsed || 0) + ' untouched in 12 months';
    document.getElementById('cnUsed12').textContent = fmt(m.units12 || 0);
    document.getElementById('cnUsed12Sub').textContent = 'units, worth ' + fmt(m.value12 || 0) + ' RWF';
    document.getElementById('cnUsed').textContent = fmt(m.units30 || 0);
    document.getElementById('cnUsedSub').textContent = 'units across ' + fmt(m.itemsUsed || 0) + ' items';
    document.getElementById('cnEntries').textContent = fmt((m.receives || 0) + (m.losses || 0));
    document.getElementById('cnEntriesSub').textContent = fmt(m.receives || 0) + ' deliveries, ' + fmt(m.losses || 0) + ' losses';
    var nav = document.getElementById('navConsum'); if (nav) nav.textContent = fmt(n);
    document.getElementById('pc-cn-all').textContent = fmt(n);
    document.getElementById('pc-cn-use').textContent = fmt(m.inUse || 0);
    document.getElementById('pc-cn-idle').textContent = fmt(m.notUsed || 0);
    document.getElementById('pc-cn-med').textContent = fmt(m.medical || 0);
    document.getElementById('pc-cn-oth').textContent = fmt(m.other || 0);

    /* The counter column is only worth a caveat while nothing has ever been received or written off.
       It sits next to the column rather than across the top of the page. */
    document.getElementById('cnCounterNote').classList.toggle('hidden', !!m.tracked);
    document.getElementById('cnEntriesPanel').classList.toggle('hidden', !((m.receives || 0) + (m.losses || 0)));
  }

  function applyCnFilter() {
    var rows = cnRows.filter(function (c) {
      if (cnFilter === 'medical') return c.type === 'medical';
      if (cnFilter === 'non-med') return c.type !== 'medical';
      if (cnFilter === 'inuse') return c.usedYear > 0;
      if (cnFilter === 'idle') return !c.usedYear;
      return true;
    });
    cnTable.setRows(rows);
  }

  function loadConsumEntries() {
    Api.get('consumables', { action: 'entries' }, { silent: true }).then(function (r) {
      var rows = (r && r.data) || [];
      var tb = document.querySelector('#cnEntryTable tbody');
      tb.innerHTML = rows.length ? rows.slice(0, 50).map(function (x) {
        return '<tr><td class="nowrap">' + esc(H.fmtDate(x.date)) + '</td>' +
          '<td>' + (x.kind === 'receive' ? '<span class="mv-chip receipt">' + Icons.svg('download') + 'Delivery' + (x.ref ? ' ' + esc(x.ref) : '') + '</span>' : '<span class="mv-chip loss">' + Icons.svg('alert') + 'Loss</span>') + '</td>' +
          '<td>' + esc(x.item) + '</td>' +
          '<td class="num tnum ' + (x.kind === 'receive' ? 'text-success' : 'text-danger') + ' bold">' + (x.kind === 'receive' ? '+' : '−') + fmt(x.qtty) + '</td>' +
          '<td class="num tnum">' + fmt(x.value) + '</td>' +
          '<td class="muted">' + esc(x.note || '') + '</td>' +
          '<td class="muted">' + esc(x.who || '') + '</td></tr>';
      }).join('') : '<tr><td colspan="7"><div class="table-empty">' + Icons.svg('inbox') + '<span>Nothing recorded here yet</span></div></td></tr>';
      Icons.hydrate(tb);
    });
  }

  /* ---- the entry strip ---- */

  function cnSetMode(mode) {
    cnMode = mode;
    var f = document.getElementById('cnForm');
    document.getElementById('cnEntry').classList.toggle('is-loss', mode === 'loss');
    document.getElementById('cnSaveLabel').textContent = mode === 'receive' ? 'Record delivery' : 'Record loss';
    document.getElementById('cnSave').className = 'btn ' + (mode === 'receive' ? 'btn-primary' : 'btn-danger');
    f.qtty.placeholder = mode === 'receive' ? 'How many' : 'How many lost';
    f.comment.placeholder = mode === 'receive' ? 'Delivery note number' : 'Expired, damaged, count difference';
    if (cnItem && mode === 'loss') { f.qtty.max = cnItem.qtty; } else { f.qtty.removeAttribute('max'); }
    cnAfter();
  }

  function cnPick(item) {
    cnItem = item;
    var f = document.getElementById('cnForm');
    f.id.value = item ? item.id : '';
    document.getElementById('cnItem').value = item ? item.name : '';
    if (cnMode === 'loss' && item) { f.qtty.max = item.qtty; } else { f.qtty.removeAttribute('max'); }
    cnAfter();
  }

  function cnAfter() {
    var box = document.getElementById('cnAfter');
    if (!cnItem) { box.classList.add('hidden'); box.innerHTML = ''; return; }
    var f = document.getElementById('cnForm');
    var q = parseInt(f.qtty.value, 10) || 0;
    var after = cnMode === 'receive' ? cnItem.qtty + q : cnItem.qtty - q;
    box.innerHTML =
      '<b>' + esc(cnItem.name) + '</b>' +
      '<span class="sep"></span>' +
      '<span>at the counter <b>' + fmt(cnItem.qtty) + '</b></span>' +
      (q ? '<span class="h-icon" data-icon="arrow-right"></span><span>after this <b class="' + (after < 0 ? 'text-danger' : cnMode === 'receive' ? 'text-success' : '') + '">' + fmt(after) + '</b></span>' : '') +
      '<span class="sep"></span>' +
      '<span class="muted">' + (cnItem.used30 ? fmt(cnItem.used30) + ' used in the last 30 days' : 'nothing used in the last 30 days') + '</span>' +
      '<button type="button" class="cn-clear" data-cn-clear title="Clear">' + Icons.svg('close') + '</button>';
    box.classList.remove('hidden');
    Icons.hydrate(box);
  }

  function saveConsum() {
    var f = document.getElementById('cnForm');
    if (!CAN) return UI.toast('View only', 'This needs level-3 access', { type: 'warning' });
    if (!cnItem || !f.id.value) { UI.toast('Pick an item first', 'Start typing its name in the box', { type: 'warning' }); document.getElementById('cnItem').focus(); return; }
    var q = parseInt(f.qtty.value, 10) || 0;
    if (q <= 0) { UI.toast('Enter a quantity', '', { type: 'warning' }); f.qtty.focus(); return; }
    if (cnMode === 'loss' && q > cnItem.qtty) return UI.toast('More than the counter holds', 'There are ' + fmt(cnItem.qtty) + ' of them', { type: 'warning' });
    var body = { id: cnItem.id, qtty: q, date: f.date.value || H.today(), comment: f.comment.value };
    var name = cnItem.name, mode = cnMode;
    UI.confirm({
      title: mode === 'receive' ? 'Record this delivery?' : 'Write this off?',
      text: name + ' - ' + fmt(q) + ' unit(s) ' + (mode === 'receive' ? 'added to the counter.' : 'taken off the counter.'),
      ok: mode === 'receive' ? 'Record delivery' : 'Write off', danger: mode === 'loss'
    }).then(function (yes) {
      if (!yes) return;
      Api.post('consumables', body, { action: mode }).then(function (r) {
        if (!r.ok) return fail(r, 'Nothing was saved');
        UI.toast(mode === 'receive' ? 'Delivery recorded' : 'Loss recorded', name + ' now stands at ' + fmt(r.data.qtty), { type: 'success' });
        f.qtty.value = ''; f.comment.value = '';
        cnPick(null);
        document.getElementById('cnItem').focus();
        loadConsumables();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('cnForm');
    if (!f) return;
    f.date.value = H.today();
    f.addEventListener('submit', function (e) { e.preventDefault(); saveConsum(); });
    f.qtty.addEventListener('input', function () { if (cnItem) cnAfter(); });
    var box = document.getElementById('cnItem');
    box.addEventListener('input', function () { if (f.id.value) { f.id.value = ''; cnItem = null; cnAfter(); } });
    UI.typeahead(box, {
      min: 1,
      source: function (q) {
        q = q.toLowerCase();
        return Promise.resolve(cnRows.filter(function (c) { return c.name.toLowerCase().indexOf(q) > -1; }).slice(0, 12)
          .map(function (c) { return { label: c.name, c: c }; }));
      },
      onPick: function (it) { cnPick(it.c); f.qtty.focus(); }
    });
    document.getElementById('cnModeTabs').addEventListener('tab:change', function (e) { cnSetMode(e.detail.value); });
  });

  document.addEventListener('page:show', function () { document.querySelectorAll('.modal-overlay.open').forEach(function (m) { UI.closeModal(m); }); });
  document.addEventListener('DOMContentLoaded', function () {
    gateManage();
    document.body.addEventListener('click', function (e) {
      var t;
      if ((t = e.target.closest('[data-page-jump]'))) { e.preventDefault(); if (t.disabled) return; Nav.show(t.dataset.pageJump); return; }
      if ((t = e.target.closest('[data-inv-filter]'))) { e.preventDefault(); var want = t.dataset.invFilter; Nav.show('Inventory'); setTimeout(function () { setInvFilter(want); }, 50); return; }
      if ((t = e.target.closest('[data-cn-pick]'))) {
        e.preventDefault(); e.stopPropagation();
        cnPick(findConsum(+t.dataset.cnPick));
        document.getElementById('cnEntry').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        document.getElementById('cnForm').qtty.focus();
        return;
      }
      if ((t = e.target.closest('[data-cn-clear]'))) { e.preventDefault(); cnPick(null); document.getElementById('cnItem').focus(); return; }
      if ((t = e.target.closest('[data-open-product]'))) { e.preventDefault(); openProduct(+t.dataset.openProduct); return; }
      if ((t = e.target.closest('[data-open-req]'))) { e.preventDefault(); if (Nav.current() !== 'Requisitions') Nav.show('Requisitions'); openReq(+t.dataset.openReq, +t.dataset.reqUser); return; }
      if ((t = e.target.closest('[data-print-req]'))) { e.preventDefault(); e.stopPropagation(); postPrint('pfReq', 'req_code', t.dataset.printReq); return; }
      if ((t = e.target.closest('[data-action]'))) {
        switch (t.dataset.action) {
          case 'refresh-overview': ovFresh = true; loadOverview(); break;
          case 'refresh-req': loadRequisitions(); break;
          case 'refresh-count': loadCount(); break;
          case 'finalize-count': finalizeCount(); break;
          case 'refresh-distcount': loadDistCount(); break;
          case 'finalize-distcount': finalizeDistCount(); break;
          case 'refresh-consum': loadConsumables(); break;
          case 'export-inventory': if (invTable) exportInventory(); break;
          case 'print-inv-dist': postPrint('pfInvDist'); break;
          case 'print-inv-store': postPrint('pfInvStore'); break;
          case 'print-day': postPrint('pfDay', 'newsdate', rcDay); break;
          case 'print-req': if (rqCur) postPrint('pfReq', 'req_code', rqCur.header.req_number); break;
          case 'open-fiche': if (t.dataset.prod) window.open('../../stockform/stock_form.php?product=' + encodeURIComponent(t.dataset.prod), '_blank'); break;
        }
      }
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    var tag = e.target && e.target.tagName; if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    var box = { Inventory: '#invSearch', Count: '#cntSearch', DistCount: '#dcntSearch', Requisitions: '#reqSearch', Losses: '#lsSearch', Movement: '#mvSearch', Receive: '#rcProduct', Consumables: '#cnSearch' }[Nav.current()];
    if (box) { e.preventDefault(); document.querySelector(box).focus(); }
  });
  function postPrint(formId, field, value) {
    var f = document.getElementById(formId); if (!f) return;
    if (field) f.querySelector('[name="' + field + '"]').value = value;
    f.submit();
  }
})();
