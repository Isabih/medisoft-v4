
(function (global) {
  'use strict';

  var RMS_BASE = '../../rms/';
  var TOKEN_KEY = 'jwt_token';
  var EXP_KEY = 'jwt_token_expiry';
  var VALIDITY_MS = 9 * 60 * 60 * 1000;
  var AUTH_API = 'api/rms_auth.php';
  var authListeners = [];

  function readLS(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function writeLS(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function delLS(k) { try { localStorage.removeItem(k); } catch (e) {} }

  var RMS = {
    base: RMS_BASE,

    token: function () {
      var t = readLS(TOKEN_KEY), exp = readLS(EXP_KEY);
      if (!t) return null;
      if (exp && Date.now() > parseInt(exp, 10)) { RMS.clear(); return null; }
      return t;
    },
    isConnected: function () { return !!RMS.token(); },
    expiresInMs: function () { var exp = readLS(EXP_KEY); return exp ? Math.max(0, parseInt(exp, 10) - Date.now()) : 0; },
    setToken: function (t, ms) { writeLS(TOKEN_KEY, t); writeLS(EXP_KEY, String(Date.now() + (ms || VALIDITY_MS))); fire(); },
    clear: function () { delLS(TOKEN_KEY); delLS(EXP_KEY); fire(); },
    onAuthChange: function (fn) { if (typeof fn === 'function') authListeners.push(fn); },
    url: function (file) { return RMS_BASE + file; },

    saved: null,
    status: function (force) {
      if (RMS.saved && !force) return Promise.resolve(RMS.saved);
      return fetch(AUTH_API + '?action=status', { credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (j) { RMS.saved = (j && j.ok) ? j.data : { saved: false, username: 'USER.MEDISOFT' }; return RMS.saved; })
        .catch(function () { RMS.saved = { saved: false, username: 'USER.MEDISOFT' }; return RMS.saved; });
    },
    _post: function (payload) {
      return fetch(AUTH_API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload) })
        .then(function (resp) { return resp.json().then(function (j) { return { http: resp.status, j: j }; }); })
        .then(function (x) {
          var j = x.j || {};
          if (j.ok && j.data && j.data.token) {
            RMS.setToken(j.data.token, j.data.expires_ms);
            RMS.saved = { saved: !!j.data.saved, username: j.data.username };
            return { ok: true, saved: !!j.data.saved };
          }
          if (j.code === 'no-saved' || (j.code === 'bad-credentials' && payload.action === 'auto')) RMS.saved = { saved: false, username: (RMS.saved || {}).username || 'USER.MEDISOFT' };
          return { ok: false, error: j.error || ('Unexpected response: ' + x.http), code: j.code || '' };
        })
        .catch(function (e) { return { ok: false, error: 'Network error: ' + (e.message || e) }; });
    },

    login: function (username, password, remember) {
      return RMS._post({ action: 'login', username: username, password: password, remember: remember ? 1 : 0 });
    },

    autoConnect: function () {
      if (RMS.isConnected()) return Promise.resolve({ ok: true });
      if (RMS._auto) return RMS._auto;
      RMS._auto = RMS.status().then(function (st) {
        if (!st.saved) return { ok: false, code: 'no-saved' };
        return RMS._post({ action: 'auto' });
      }).then(function (r) { RMS._auto = null; return r; });
      return RMS._auto;
    },

    forget: function () {
      return fetch(AUTH_API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify({ action: 'forget' }) })
        .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) RMS.saved = { saved: false, username: (RMS.saved || {}).username }; return !!j.ok; }).catch(function () { return false; });
    },

    authFetch: function (file, opts, _retried) {
      opts = opts || {};
      var t = RMS.token();
      if (!t) {
        if (_retried) return Promise.reject({ code: 'no-token', message: 'Not connected to RMS' });
        return RMS.autoConnect().then(function (r) {
          if (!r.ok) return Promise.reject({ code: 'no-token', message: 'Not connected to RMS' });
          return RMS.authFetch(file, opts, true);
        });
      }
      var headers = Object.assign({}, opts.headers || {}, { 'Authorization': 'Bearer ' + t });
      return fetch(RMS_BASE + file, Object.assign({}, opts, { headers: headers })).then(function (resp) {
        if (resp.status === 401) {
          RMS.clear();
          if (!_retried) return RMS.autoConnect().then(function (r) { return r.ok ? RMS.authFetch(file, opts, true) : resp; });
        }
        return resp;
      });
    },

    fetch: function (file, opts) { return fetch(RMS_BASE + file, opts || {}); }
  };
  function fire() { authListeners.forEach(function (fn) { try { fn(RMS.isConnected()); } catch (e) {} }); }
  global.RMS = RMS;

  function el(id) { return document.getElementById(id); }
  function icon(name) { return global.Icons ? Icons.svg(name) : ''; }
  function humanDuration(ms) {
    var m = Math.round(ms / 60000);
    if (m < 60) return m + ' min';
    var h = Math.floor(m / 60), r = m % 60;
    return r ? h + ' h ' + r + ' min' : h + ' h';
  }

  function renderConn() {
    var box = el('rmsConn'); if (!box) return;
    var on = RMS.isConnected();
    box.classList.toggle('is-on', on);
    box.classList.toggle('is-off', !on);
    if (on) {
      box.innerHTML =
        '<span class="rms-chip is-on" title="Connected to RMS - session valid for about ' + humanDuration(RMS.expiresInMs()) + '">' +
          '<img class="rms-mark" src="../assets/images/rms-mark.png?v=2" alt="">Connected<span class="rms-chip-sub">' + humanDuration(RMS.expiresInMs()) + '</span>' +
          '<button type="button" class="rms-chip-x" data-rms="disconnect" title="Disconnect from RMS" aria-label="Disconnect from RMS">' + icon('logout') + '</button>' +
        '</span>';
    } else {
      box.innerHTML =
        '<button type="button" class="rms-chip is-off" data-rms="show-login" title="Not connected - prices, sending orders and delivery confirmation need RMS">' +
          '<img class="rms-mark" src="../assets/images/rms-mark.png?v=2" alt="">Connect to RMS' + icon('chevron-right') +
        '</button>';
    }
    if (global.Icons) Icons.hydrate(box);
  }

  function openLoginModal() {
    RMS.status().then(buildLoginModal);
  }
  function buildLoginModal(st) {
    st = st || {};
    var ov = document.createElement('div'); ov.className = 'modal-overlay';
    ov.innerHTML =
      '<div class="modal sm"><div class="modal-header plain">' +
        '<img class="rms-logo" src="../assets/images/rms-logo.png" alt="Rwanda Medical Supply">' +
        '<div class="hd-body"><h2>Connect to RMS</h2><div class="pat-sub">Needed for prices, sending orders and confirming deliveries. The session lasts about 9 hours.</div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<form class="rms-login" autocomplete="off"><div class="modal-body"><div class="modal-content"><div class="form-grid cols-1">' +
        '<div class="field"><label>RMS username</label><input type="text" name="username" value="' + esc(st.username || 'USER.MEDISOFT') + '" required></div>' +
        '<div class="field"><label>RMS password</label><input type="password" name="password" placeholder="RMS password" required autofocus></div>' +
        (st.can_manage ? '<label class="rms-remember"><input type="checkbox" name="remember" value="1"' + (st.saved ? ' checked' : '') + '> <span>Remember on this server - reconnect automatically for everyone, no password needed</span></label>' : '') +
        (st.saved ? '<div class="rms-saved-note">A password is saved on this server' + (st.updated_by ? ' (by ' + esc(st.updated_by) + (st.updated_at ? ', ' + fdate(String(st.updated_at).slice(0, 10)) : '') + ')' : '') + '.' + (st.can_manage ? ' <button type="button" class="link-btn" data-rms="forget">Forget it</button>' : '') + '</div>' : '') +
      '</div></div></div>' +
      '<div class="modal-footer"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn btn-primary" data-rms="do-login">' + icon('send') + ' Sign in</button></div></form></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    ov.addEventListener('click', function (e) {
      var b = e.target.closest('[data-rms=forget]'); if (!b) return;
      UI.confirm({ title: 'Forget the saved RMS password?', text: 'Staff will have to type it again after the next expiry.', ok: 'Forget' }).then(function (yes) {
        if (!yes) return;
        RMS.forget().then(function (done) { if (done) { toast('Saved RMS password removed', '', 'warning'); UI.closeModal(ov); } else toast('Could not remove it', '', 'danger'); });
      });
    });
    ov.addEventListener('submit', function (e) {
      e.preventDefault();
      var form = e.target, u = form.username.value.trim(), p = form.password.value, rem = !!(form.remember && form.remember.checked);
      if (!u || !p) { toast('Enter the RMS username and password', '', 'warning'); return; }
      var btn = form.querySelector('[data-rms=do-login]'); btn.disabled = true; btn.classList.add('loading');
      RMS.login(u, p, rem).then(function (r) {
        btn.disabled = false; btn.classList.remove('loading');
        if (r.ok) { toast('Connected to RMS', rem ? 'Password saved on this server - it will reconnect automatically.' : '', 'success'); UI.closeModal(ov); }
        else { toast('Could not connect', r.error || '', 'danger'); form.password.select(); }
      });
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov);
    setTimeout(function () { var pw = ov.querySelector('input[name=password]'); if (pw) pw.focus(); }, 40);
  }

  function wireConn() {
    var box = el('rmsConn'); if (!box) return;
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-rms]'); if (!b) return;
      var act = b.dataset.rms;
      if (act === 'show-login') {
        b.disabled = true;
        RMS.autoConnect().then(function (r) {
          b.disabled = false;
          if (r.ok) toast('Connected to RMS', '', 'success');
          else if (r.code === 'no-saved') openLoginModal();
          else { toast('Automatic sign-in failed', r.error || '', 'warning'); openLoginModal(); }
        });
      }
      else if (act === 'disconnect') { UI.confirm({ title: 'Disconnect from RMS?', text: 'You will need the RMS password to connect again.', ok: 'Disconnect' }).then(function (yes) { if (yes) { RMS.clear(); toast('Disconnected from RMS', '', 'warning'); } }); }
    });
    RMS.onAuthChange(renderConn);
    setInterval(function () { if (RMS.isConnected()) renderConn(); }, 60000);
  }

  function toast(t, s, type) { if (global.UI) UI.toast(t, s, { type: type }); }

  var ordTable = null, ordRows = [], ordFilter = '', ordBuilt = false, ordLoaded = false, ordRole = '', ordFacility = '';
  var fmt = function (v) { return global.H ? H.n(v) : v; };
  var esc = function (v) { return global.H ? H.esc(v) : String(v == null ? '' : v); };
  function fdate(v) { return (v && v !== '0000-00-00' && global.H) ? H.fmtDate(v) : (v || '-'); }

  function ordStatusBadge(s) {
    var map = { 'draft': ['b-neutral', 'Draft'], 'pending approval': ['b-waiting', 'Pending approval'], 'submitted': ['b-done', 'Submitted'], 'delivered': ['b-done', 'Delivered'], 'cancelled': ['b-danger', 'Cancelled'] };
    var m = map[s] || ['b-neutral', s || '-'];
    return '<span class="badge ' + m[0] + '"><span class="dot"></span>' + esc(m[1]) + '</span>';
  }

  function buildOrdersPanel() {
    if (ordBuilt) return;
    var host = el('rmsView-orders'); if (!host) return;
    host.innerHTML =
      '<div class="panel">' +
        '<div class="panel-header"><h2>Purchase orders</h2><span class="sub" id="rmsOrdSub"></span>' +
          '<button class="btn btn-primary small" data-rms-act="new-order"><span class="h-icon" data-icon="plus"></span> New order</button>' +
          '<div class="status-tabs ml-auto" data-tabs="rmsOrdFilter" id="rmsOrdTabs">' +
            '<div class="status-tab active" data-value="">All <span class="pill-count" id="pc-ord-all">0</span></div>' +
            '<div class="status-tab warning" data-value="pending approval">Pending <span class="pill-count" id="pc-ord-pend">0</span></div>' +
            '<div class="status-tab" data-value="draft">Draft <span class="pill-count" id="pc-ord-draft">0</span></div>' +
            '<div class="status-tab success" data-value="submitted">Submitted <span class="pill-count" id="pc-ord-sub">0</span></div>' +
            '<div class="status-tab" data-value="delivered">Delivered <span class="pill-count" id="pc-ord-del">0</span></div>' +
          '</div>' +
        '</div>' +
        '<div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="rmsOrdSearch" placeholder="Search by number, program or person"><button class="clear" aria-label="Clear">×</button></div>' +
          '<button class="btn small ml-auto" data-rms-act="refresh-orders"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>' +
        '<div class="table-wrap"><table class="tbl clickable" id="rmsOrdTable"><thead><tr>' +
          '<th data-sort="order_number" class="sortable">No. <span class="h-icon" data-icon="sort"></span></th>' +
          '<th data-sort="order_date" class="sortable">Date <span class="h-icon" data-icon="sort"></span></th>' +
          '<th>Delivery</th><th>Program</th>' +
          '<th class="num">Lines</th><th class="num">Units</th><th class="num">Total (RWF)</th>' +
          '<th>Status</th><th class="no-print">Actions</th>' +
        '</tr></thead><tbody></tbody></table></div>' +
        '<div class="pagination" id="rmsOrdPager"></div>' +
      '</div>';
    if (global.Icons) Icons.hydrate(host);
    ordBuilt = true;

    ordTable = UI.table(el('rmsOrdTable'), {
      rows: [], pageSize: 15, pager: '#rmsOrdPager', sort: 'order_date', dir: 'desc', empty: 'No purchase order here',
      rowAttrs: function (o) { return 'data-ord="' + o.id + '"'; },
      columns: [
        { key: 'order_number', render: function (o) { return '<b>' + esc(o.order_number) + '</b>'; }, search: function (o) { return o.order_number; } },
        { key: 'order_date', cls: 'nowrap', render: function (o) { return esc(fdate(o.order_date)); } },
        { key: 'delivery_date', cls: 'nowrap', render: function (o) { return esc(fdate(o.delivery_date)); } },
        { key: 'program', search: function (o) { return o.program; } },
        { key: 'lines', cls: 'num tnum' },
        { key: 'units', cls: 'num tnum', render: function (o) { return fmt(o.units); } },
        { key: 'total_amount', cls: 'num tnum', render: function (o) { return fmt(o.total_amount); } },
        { key: 'status', render: function (o) { return ordStatusBadge(o.status); }, search: function (o) { return o.status; } },
        { key: 'a', cls: 'no-print', render: function (o) {
            var btns = '';
            if (o.status === 'draft') btns += '<button class="care-btn" data-ord-edit="' + o.id + '" title="Continue this draft">' + icon('edit') + ' Edit</button>';
            else if (ordRole === 'titulaire' && o.status === 'pending approval') btns += '<button class="care-btn" data-ord-approve="' + o.id + '" title="Review and send to RMS">' + icon('send') + ' Approve &amp; send</button>';
            else if (o.status === 'submitted') btns += '<button class="care-btn" data-ord-deliver="' + esc(o.order_number) + '" title="Confirm what RMS delivered">' + icon('download') + ' Confirm delivery</button>';
            btns += '<button type="button" data-ord-view="' + o.id + '" title="View lines">' + icon('eye') + '</button>';
            if (o.status === 'draft') btns += '<button type="button" class="danger" data-ord-del="' + o.id + '" data-ord-del-no="' + esc(o.order_number) + '" title="Delete draft">' + icon('trash') + '</button>';
            return '<div class="row-actions">' + btns + '</div>';
          }, search: function () { return ''; } }
      ]
    });
    el('rmsOrdSearch').addEventListener('input', H.debounce(function (e) { ordTable.search(e.target.value); }, 200));
    el('rmsOrdTabs').addEventListener('tab:change', function (e) { ordFilter = e.detail.value; applyOrdFilter(); });
    host.addEventListener('click', function (e) {
      var v;
      if ((v = e.target.closest('[data-ord-view]'))) { e.stopPropagation(); openOrder(+v.dataset.ordView); return; }
      if ((v = e.target.closest('[data-ord-approve]'))) { e.stopPropagation(); approveOrder(+v.dataset.ordApprove); return; }
      if ((v = e.target.closest('[data-ord-deliver]'))) { e.stopPropagation(); RMS.pendingDeliverOrder = v.dataset.ordDeliver; goToView('delivery'); return; }
      if ((v = e.target.closest('[data-ord-edit]'))) { e.stopPropagation(); RMS.pendingEditOrder = +v.dataset.ordEdit; goToView('po'); return; }
      if ((v = e.target.closest('[data-ord-del]'))) { e.stopPropagation(); deleteDraft(+v.dataset.ordDel, v.dataset.ordDelNo || ''); return; }
      if ((v = e.target.closest('[data-rms-act="refresh-orders"]'))) { loadOrders(); return; }
      if ((v = e.target.closest('[data-rms-act="new-order"]'))) { goToView('po'); return; }
      var tr = e.target.closest('tr[data-ord]'); if (tr) openOrder(+tr.dataset.ord);
    });
  }

  function applyOrdFilter() {
    if (!ordTable) return;
    ordTable.setRows(ordFilter ? ordRows.filter(function (o) { return o.status === ordFilter; }) : ordRows);
  }

  function setOrdCounts() {
    function c(id, n) { var x = el(id); if (x) x.textContent = n; }
    var by = { draft: 0, 'pending approval': 0, submitted: 0, delivered: 0 };
    ordRows.forEach(function (o) { if (by[o.status] !== undefined) by[o.status]++; });
    c('pc-ord-all', ordRows.length); c('pc-ord-pend', by['pending approval']); c('pc-ord-draft', by.draft); c('pc-ord-sub', by.submitted); c('pc-ord-del', by.delivered);
    var active = by.draft + by['pending approval'] + by.submitted;
    setViewCount('rmsCnt-orders', active);
    setViewCount('rmsCnt-delivery', by.submitted);
    var sub = el('rmsOrdSub'); if (sub) sub.textContent = active ? active + ' active · ' + by.submitted + ' awaiting delivery' : 'No active order';
  }
  function setViewCount(id, n) { var x = el(id); if (!x) return; x.textContent = n; x.classList.toggle('hidden', !n); }

  function goToView(v) {
    var tab = document.querySelector('#rmsViewTabs .seg-tab[data-value="' + v + '"]');
    if (tab && global.UI) UI.activateTab(tab);
    else switchPanes('rmsViewTabs', 'rmsView-', v);
  }

  function loadOrders() {
    if (!global.Api) return;
    Api.get('rms_orders').then(function (r) {
      if (!r.ok) { toast('Could not load orders', r.error || '', 'danger'); return; }
      ordRows = r.data || []; ordRole = r.role || ''; ordFacility = r.facility || '';
      ordLoaded = true;
      setOrdCounts();
      applyOrdFilter();
    });
  }

  function ensureOrders() { buildOrdersPanel(); if (!ordLoaded) loadOrders(); }

  function openOrder(id) {
    var o = null; for (var i = 0; i < ordRows.length; i++) { if (ordRows[i].id === id) { o = ordRows[i]; break; } }
    if (!o) return;
    var rowsHtml = (o.items || []).map(function (it, i) {
      return '<tr><td>' + (i + 1) + '</td><td class="mono">' + esc(it.npc_code) + '</td><td>' + esc(it.item_name) + '</td><td class="num">' + fmt(it.quantity) + '</td><td class="num">' + fmt(it.price) + '</td><td class="num">' + fmt(it.total) + '</td></tr>';
    }).join('') || '<tr><td colspan="6"><div class="table-empty">' + icon('inbox') + '<span>No items</span></div></td></tr>';
    var approve = (ordRole === 'titulaire' && o.status === 'pending approval')
      ? '<button class="btn btn-primary" data-ord-approve="' + o.id + '">' + icon('send') + ' Approve &amp; send</button>' : '';
    var ov = document.createElement('div');
    ov.className = 'modal-overlay';
    ov.innerHTML =
      '<div class="modal lg"><div class="modal-header plain">' +
        '<div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="clipboard" style="width:24px;height:24px"></span></div>' +
        '<div class="hd-body"><h2>Order ' + esc(o.order_number) + '</h2><div class="pat-sub">' + esc(fdate(o.order_date)) + ' · ' + esc(o.program || '') + (o.fullname ? ' · ' + esc(o.fullname) : '') + '</div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>' +
      '</div>' +
      '<div class="modal-body"><div class="modal-content">' +
        '<table class="lab-table"><thead><tr><th>#</th><th>NPC code</th><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody>' + rowsHtml + '</tbody>' +
        '<tfoot><tr><td colspan="5" class="num"><b>Total</b></td><td class="num"><b>' + fmt(o.total_amount) + ' RWF</b></td></tr></tfoot>' +
      '</table>' +
      '</div></div>' +
      '<div class="modal-footer"><div class="left">' + ordStatusBadge(o.status) + '</div>' +
        '<button class="btn" data-close>Close</button>' +
        '<button class="btn" data-ord-slip="' + o.id + '" title="Download this order as a PDF slip">' + icon('download') + ' Download slip</button>' + approve +
      '</div></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    ov.addEventListener('click', function (e) {
      var sl = e.target.closest('[data-ord-slip]');
      if (sl) { downloadOrderSlip(o, sl); return; }
      var a = e.target.closest('[data-ord-approve]');
      if (a) { UI.closeModal(ov); ov.remove(); approveOrder(+a.dataset.ordApprove); }
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov);
  }

  /* ---------- purchase-order slip (PDF download) ---------- */
  var pdfLibP = null;
  function loadScriptOnce(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script'); s.src = src; s.onload = resolve;
      s.onerror = function () { reject(new Error('Could not load ' + src)); };
      document.head.appendChild(s);
    });
  }
  /* jsPDF is only fetched the first time someone asks for a slip, so opening the page costs nothing extra */
  function loadPdfLib() {
    if (global.jspdf && global.jspdf.jsPDF && typeof global.jspdf.jsPDF.API.autoTable === 'function') return Promise.resolve();
    if (!pdfLibP) pdfLibP = loadScriptOnce('../assets/js/vendor/jspdf.umd.min.js').then(function () { return loadScriptOnce('../assets/js/vendor/jspdf.plugin.autotable.min.js'); })
      .catch(function (e) { pdfLibP = null; throw e; });
    return pdfLibP;
  }
  function pdfNum(v, dec) { v = Number(v); return isNaN(v) ? '-' : v.toLocaleString('en-US', { minimumFractionDigits: dec || 0, maximumFractionDigits: dec == null ? 2 : dec }); }
  function pdfDate(v) { return (v && v !== '0000-00-00') ? String(v).slice(0, 10) : '-'; }

  function buildOrderSlipPdf(JsPDF, o, facility) {
    var doc = new JsPDF({ unit: 'mm', format: 'a4' });
    var W = doc.internal.pageSize.getWidth(), H_ = doc.internal.pageSize.getHeight(), M = 14, y = 18;
    var ink = [33, 37, 41], mute = [108, 117, 125];

    doc.setTextColor(ink[0], ink[1], ink[2]);
    doc.setFont('helvetica', 'bold'); doc.setFontSize(15); doc.text(facility || 'Health facility', M, y);
    doc.setFont('helvetica', 'normal'); doc.setFontSize(10); doc.setTextColor(mute[0], mute[1], mute[2]);
    doc.text('Purchase order slip', M, y + 6);
    doc.setTextColor(ink[0], ink[1], ink[2]); doc.setFont('helvetica', 'bold'); doc.setFontSize(14);
    doc.text(String(o.order_number || ''), W - M, y, { align: 'right' });
    doc.setFont('helvetica', 'normal'); doc.setFontSize(9); doc.setTextColor(mute[0], mute[1], mute[2]);
    doc.text('Order number', W - M, y + 6, { align: 'right' });
    y += 11; doc.setDrawColor(200); doc.line(M, y, W - M, y); y += 6;

    var meta = [
      ['Order date', pdfDate(o.order_date)], ['Expected delivery', pdfDate(o.delivery_date)],
      ['Program', o.program || '-'], ['Status', o.status || '-'],
      ['Prepared by', o.fullname || '-'], ['Lines / units', (o.lines || 0) + ' / ' + pdfNum(o.units || 0)]
    ];
    doc.setFontSize(9);
    meta.forEach(function (m, i) {
      var x = M + (i % 2) * ((W - 2 * M) / 2), yy = y + Math.floor(i / 2) * 6;
      doc.setTextColor(mute[0], mute[1], mute[2]); doc.text(m[0], x, yy);
      doc.setTextColor(ink[0], ink[1], ink[2]); doc.setFont('helvetica', 'bold'); doc.text(String(m[1]), x + 32, yy); doc.setFont('helvetica', 'normal');
    });
    y += Math.ceil(meta.length / 2) * 6 + 2;

    var items = o.items || [];
    doc.autoTable({
      startY: y, margin: { left: M, right: M, bottom: 18 },
      head: [['#', 'NPC code', 'Item', 'Qty', 'Price (RWF)', 'Total (RWF)']],
      body: items.length ? items.map(function (it, i) { return [i + 1, it.npc_code || '', it.item_name || '', pdfNum(it.quantity), pdfNum(it.price, 2), pdfNum(it.total, 2)]; }) : [[{ content: 'No items', colSpan: 6, styles: { halign: 'center', textColor: mute } }]],
      foot: [[{ content: 'Total', colSpan: 5, styles: { halign: 'right' } }, pdfNum(o.total_amount, 2)]],
      showFoot: 'lastPage', theme: 'grid',
      styles: { font: 'helvetica', fontSize: 8.5, cellPadding: 1.8, lineColor: [210, 214, 218], lineWidth: 0.1, textColor: ink },
      headStyles: { fillColor: [241, 243, 245], textColor: ink, fontStyle: 'bold' },
      footStyles: { fillColor: [241, 243, 245], textColor: ink, fontStyle: 'bold' },
      columnStyles: { 0: { cellWidth: 9, halign: 'right' }, 1: { cellWidth: 32, font: 'courier' }, 3: { halign: 'right', cellWidth: 16 }, 4: { halign: 'right', cellWidth: 28 }, 5: { halign: 'right', cellWidth: 30 } }
    });

    var sy = doc.lastAutoTable.finalY + 22;
    if (sy > H_ - 30) { doc.addPage(); sy = 40; }
    doc.setDrawColor(120); doc.setFontSize(9); doc.setTextColor(mute[0], mute[1], mute[2]);
    doc.line(M, sy, M + 70, sy); doc.text('Prepared by (name, signature, date)', M, sy + 5);
    doc.line(W - M - 70, sy, W - M, sy); doc.text('Approved by (name, signature, date)', W - M - 70, sy + 5);

    var pages = doc.getNumberOfPages(), stamp = new Date().toISOString().slice(0, 16).replace('T', ' ');
    for (var p = 1; p <= pages; p++) {
      doc.setPage(p); doc.setFontSize(8); doc.setTextColor(mute[0], mute[1], mute[2]);
      doc.text('Generated ' + stamp + ' from Medisoft', M, H_ - 8);
      doc.text('Page ' + p + ' of ' + pages, W - M, H_ - 8, { align: 'right' });
    }
    return doc;
  }

  function downloadOrderSlip(o, btn) {
    if (btn) btn.disabled = true;
    loadPdfLib().then(function () {
      var doc = buildOrderSlipPdf(global.jspdf.jsPDF, o, ordFacility);
      doc.save('purchase-order-' + String(o.order_number || o.id).replace(/[^A-Za-z0-9_-]+/g, '_') + '.pdf');
    }).catch(function (e) { toast('Could not create the slip', (e && e.message) || '', 'danger'); })
      .then(function () { if (btn) btn.disabled = false; });
  }

  function approveOrder(id) { RMS.pendingApproveOrder = id; goToView('po'); }

  var poBuilt = false, poMeta = null, poLoadingMeta = false, poMode = 'new', poEditing = null;

  function buildPOPanel() {
    if (poBuilt) return;
    var host = el('rmsView-po'); if (!host) return;
    host.innerHTML =
      '<div class="alert-box info hidden" id="poBanner"><span class="h-icon" data-icon="info"></span><div><b id="poBannerTitle">Approving an order</b><span id="poBannerText"></span></div><button class="close" type="button" data-po-act="cancel-edit" title="Discard and start a new order">×</button></div>' +
      '<input type="hidden" id="poNumber"><input type="hidden" id="poFacility">' +
      '<div class="grid-2">' +
        '<div>' +
          '<div class="panel">' +
            '<div class="panel-header"><h2 id="poTitle">New purchase order</h2><span class="sub mono" id="poOrderNo">-</span><span class="ml-auto" id="poStatus"></span></div>' +
            '<div class="panel-body"><div class="form-grid cols-3">' +
              '<div class="field"><label>Program <span class="req">*</span></label><select id="poProgram"><option value="">Choose...</option></select><div class="hint" id="poProgHint">Items are searched within the chosen program.</div></div>' +
              '<div class="field"><label>Order date</label><input type="date" id="poDate"></div>' +
              '<div class="field"><label>Requested delivery <span class="req">*</span></label><input type="date" id="poDelivery"><div class="hint">When you need the goods at the facility.</div></div>' +
            '</div></div>' +
          '</div>' +
          '<div class="panel">' +
            '<div class="panel-header"><h2>Items</h2><span class="sub" id="poHint"></span><span class="muted small" id="poCount"></span>' +
              '<button class="btn btn-primary small ml-auto" data-po-act="open-items" id="poOpenItems"><span class="h-icon" data-icon="plus"></span> Add items</button></div>' +
            '<div class="alert-box warn hidden" id="poCatWarn"><span class="h-icon" data-icon="alert"></span><div><b>The drug catalogue is empty</b>Item search has nothing to search yet. Sync it from RMS, or load the bundled list to start right away.</div></div>' +
            '<div class="empty-state" id="poEmpty"><span class="h-icon" data-icon="search"></span><h4>Choose a program to start</h4><p>Item search and RMS prices depend on the program.</p></div>' +
            '<div id="poLinesHome">' +
              '<div class="empty-state-small hidden" id="poNoLines"><span class="h-icon" data-icon="plus"></span> No items yet - click <b>Add items</b> to start.</div>' +
              '<div class="po-lines hidden" id="poTableWrap"><table class="tbl rms-grid" id="poTable"><thead><tr>' +
                '<th class="po-no">#</th><th>Item</th><th class="num">Qty</th><th class="num">Unit price (RWF)</th><th class="num">Line total</th><th class="no-print"></th>' +
              '</tr></thead><tbody></tbody></table></div>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<aside>' +
          '<div class="insight"><h3><span class="h-icon" data-icon="clipboard"></span> Order summary</h3>' +
            '<div class="progress-row"><span>Facility</span><b id="poFacilityTxt">-</b></div>' +
            '<div class="progress-row"><span>Items</span><b id="poItemsTxt">0</b></div>' +
            '<div class="progress-row"><span>Units</span><b id="poUnitsTxt">0</b></div>' +
            '<div class="progress-row po-total-line"><span>Total</span><b><span id="poTotalAmount">0</span> RWF</b></div>' +
            '<div class="flex-col mt-3">' +
              '<button class="btn btn-primary" data-po-act="send"><span class="h-icon" data-icon="send"></span> <span id="poSendLbl">Send order</span></button>' +
              '<button class="btn" data-po-act="draft"><span class="h-icon" data-icon="save"></span> Save draft</button>' +
            '</div>' +
            '<div class="muted small mt-2" id="poNote"></div>' +
            '<div class="po-save-state mt-2" id="poSaveState"></div>' +
            '<button class="btn small po-del mt-2 hidden" data-po-act="delete-draft" id="poDeleteBtn"><span class="h-icon" data-icon="trash"></span> Delete this draft</button>' +
          '</div>' +
          '<div class="insight mt-3"><h3><span class="h-icon" data-icon="file"></span> My drafts</h3><div id="poDrafts"><span class="muted small">Loading...</span></div></div>' +
          '<div class="insight mt-3"><h3><span class="h-icon" data-icon="stock"></span> Drug catalogue</h3><div id="poCatBody"><span class="muted small">Loading...</span></div></div>' +
        '</aside>' +
      '</div>';
    if (global.Icons) Icons.hydrate(host);
    poBuilt = true;
    fillPrograms(['CA', 'CB', 'CP', 'OTHER']);

    el('poDate').value = global.H ? H.today() : '';
    el('poDelivery').value = global.H ? H.today() : '';
    ['poDate', 'poDelivery'].forEach(function (id) { el(id).addEventListener('change', markDirty); });
    el('poProgram').addEventListener('change', function () {
      markDirty();
      poRefreshState();
      if (this.value) openItemsModal();
    });
    buildItemsModal();
    bindLineHandlers(el('poItemsModal'));

    host.addEventListener('click', function (e) {
      var b = e.target.closest('[data-po-act]');
      if (b) {
        var a = b.dataset.poAct;
        if (a === 'open-items') { openItemsModal(); }
        else if (a === 'delete-draft') { if (poEditing) deleteDraft(poEditing, el('poNumber').value); }
        else if (a === 'draft') { savePO('draft'); }
        else if (a === 'send') { sendPO(); }
        else if (a === 'cancel-edit') { e.stopPropagation(); confirmDiscard().then(function (ok) { if (ok) resetPO(); }); }
        else if (a === 'cat-sync') { syncCatalogue(b); }
        else if (a === 'cat-import') { importCatalogue(b); }
        return;
      }
      var op = e.target.closest('[data-po-open]'); if (op) { e.preventDefault(); loadPOInto(+op.dataset.poOpen, 'edit'); return; }
      var dl = e.target.closest('[data-po-del]'); if (dl) { e.preventDefault(); deleteDraft(+dl.dataset.poDel, dl.dataset.poDelNo || ''); return; }
    });
    bindLineHandlers(host);
    document.addEventListener('keydown', function (e) {
      if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
      var tag = e.target && e.target.tagName; if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
      var view = el('rmsView-po'), pane = el('rcPane-rms');
      if (!view || view.classList.contains('hidden') || !pane || pane.classList.contains('hidden')) return;
      if (el('poProgram').value) { e.preventDefault(); e.stopImmediatePropagation(); if (itemsModalOpen()) focusEntry(); else openItemsModal(); }
    }, true);
  }

  function bindLineHandlers(root) {
    root.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-po-remove]');
      if (rm) { var tr = rm.closest('tr'); if (tr) { tr.remove(); renumberPO(); recomputeGrand(); poRefreshState(); focusEntry(); } }
    });
    root.addEventListener('input', function (e) {
      if (e.target.classList.contains('poQty')) { recomputeRow(e.target.closest('tr')); }
    });
    root.addEventListener('keydown', function (e) {
      var t = e.target;
      if (t.classList.contains('poQty') || t.classList.contains('poEntryQty')) {
        if (e.key === 'Enter' || e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); focusEntry(); }
      } else if (t.classList.contains('poEntry') && e.key === 'Escape') {
        if (t.closest('.typeahead').classList.contains('open')) e.stopPropagation();
      }
    });

    root.addEventListener('scroll', function () { placeEntryDropdown(); }, true);
  }
  function focusEntry() { var i = document.querySelector('#poTable .poEntry'); if (i && !i.disabled) { i.focus(); i.select(); } }

  function buildItemsModal() {
    if (el('poItemsModal')) return;
    var ov = document.createElement('div');
    ov.className = 'modal-overlay'; ov.id = 'poItemsModal'; ov.setAttribute('data-static', ''); ov.setAttribute('aria-hidden', 'true');
    ov.innerHTML =
      '<div class="modal lg po-modal" role="dialog" aria-modal="true">' +
        '<div class="modal-header plain">' +
          '<div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="plus" style="width:24px;height:24px"></span></div>' +
          '<div class="hd-body"><h2>Add items</h2><div class="pat-sub" id="pimSub">\u2014</div></div>' +
          '<button class="close-btn" data-close aria-label="Done"><span class="h-icon" data-icon="close"></span></button>' +
        '</div>' +
        '<div class="modal-body" id="pimBody"></div>' +
        '<div class="modal-footer"><div class="left"><span id="pimCount" class="muted">0 lines</span><span class="sep-dot">\u00b7</span><span class="muted small">Type in the last row to add \u00b7 <b>Enter</b> on a quantity jumps back to it</span></div>' +
          '<div class="pim-total"><span class="lbl">Order total</span><span class="val"><span id="pimTotal">0</span> <small>RWF</small></span></div>' +
          '<button class="btn btn-primary" data-close><span class="h-icon" data-icon="check"></span> Done</button></div>' +
      '</div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    window.addEventListener('resize', placeEntryDropdown);
    ov.addEventListener('modal:close', function () {
      var home = el('poLinesHome'); if (home) { home.appendChild(el('poNoLines')); home.appendChild(el('poTableWrap')); }
      poRefreshState();
    });
  }
  function itemsModalOpen() { var ov = el('poItemsModal'); return !!(ov && ov.classList.contains('open')); }
  function openItemsModal() {
    if (!el('poProgram').value) { toast('Choose a program first', '', 'warning'); el('poProgram').focus(); return; }
    var ov = el('poItemsModal'), body = el('pimBody'); if (!ov) return;
    if (!itemsModalOpen()) {
      body.appendChild(el('poNoLines')); body.appendChild(el('poTableWrap'));
      el('pimSub').textContent = 'Program ' + el('poProgram').value + ' \u00b7 ' + (el('poNumber').value || '');
      UI.openModal(ov, { noFocus: true });
    }
    poRefreshState();
    setTimeout(focusEntry, 40);
  }

  function ensureEntryRow() {
    var tb = el('poTable') && el('poTable').tBodies[0]; if (!tb) return null;
    var tr = tb.querySelector('tr.po-entry');
    if (!tr) {
      tr = document.createElement('tr'); tr.className = 'po-entry';
      tr.innerHTML =
        '<td class="po-no muted"><span class="h-icon" data-icon="plus"></span></td>' +
        '<td class="po-item"><div class="typeahead po-entry-ta"><input class="poEntry" placeholder="Type a name or NPC code to add an item..." autocomplete="off"></div></td>' +
        '<td class="po-num"><input type="number" class="poEntryQty" min="1" value="1" title="Quantity for the item you are adding"></td>' +
        '<td class="po-num"><input readonly tabindex="-1" placeholder="-"></td>' +
        '<td class="po-num"><input readonly tabindex="-1" placeholder="-"></td>' +
        '<td class="no-print"></td>';
      tb.appendChild(tr);
      if (global.Icons) Icons.hydrate(tr);
      wireEntryRow(tr);
    } else if (tr !== tb.lastElementChild) {
      tb.appendChild(tr);
    }
    return tr;
  }
  function wireEntryRow(tr) {
    var input = tr.querySelector('.poEntry'), wrap = tr.querySelector('.typeahead');
    UI.typeahead(input, {
      min: 2,
      source: function (q) {
        var program = el('poProgram').value.trim();
        if (!program) return Promise.resolve([]);
        placeEntryDropdown();
        return Api.get('rms_products', { program: program, q: q }, { silent: true })
          .then(function (r) { placeEntryDropdown(); return (r.data || []).map(function (p) { return { code: p.npc_code, label: p.material_description || p.npc_code, npc: p.npc_code, desc: p.material_description || p.npc_code }; }); })
          .catch(function () { return []; });
      },
      fill: function () { return ''; },
      onPick: function (it) {
        var qtyIn = tr.querySelector('.poEntryQty');
        var qty = Math.max(1, parseInt(qtyIn.value, 10) || 1);
        var dup = null;
        document.querySelectorAll('#poTable tr.po-row').forEach(function (r) { if (r.querySelector('.poNpc').value === it.npc) dup = r; });
        var line;
        if (dup) { var q = dup.querySelector('.poQty'); q.value = (parseInt(q.value, 10) || 0) + qty; recomputeRow(dup); line = dup; toast('Already on the order', 'Quantity increased to ' + q.value + '.', 'warning'); }
        else { line = addPORow({ npc: it.npc, desc: it.desc, qty: qty }); }
        qtyIn.value = 1; input.value = '';
        ensureEntryRow();
        line.classList.remove('flash'); void line.offsetWidth; line.classList.add('flash');
        var lq = line.querySelector('.poQty'); lq.focus(); lq.select();
        setTimeout(function () { lq.scrollIntoView({ block: 'nearest' }); }, 30);
      }
    });
    input.addEventListener('focus', function () { setTimeout(function () { tr.scrollIntoView({ block: 'nearest' }); placeEntryDropdown(); }, 20); });
    input.addEventListener('input', placeEntryDropdown);
  }

  function placeEntryDropdown() {
    var input = document.querySelector('#poTable .poEntry'); if (!input) return;
    var wrap = input.closest('.typeahead'), box = wrap && wrap.querySelector('.ta-results'); if (!box) return;
    var r = input.getBoundingClientRect(), vh = window.innerHeight, vw = window.innerWidth;
    var below = vh - r.bottom - 12, above = r.top - 12, down = below >= 220 || below >= above;
    var h = Math.max(140, Math.min(360, down ? below : above));
    var w = Math.min(Math.max(r.width, 560), vw - r.left - 12);
    box.style.position = 'fixed'; box.style.left = r.left + 'px'; box.style.width = w + 'px'; box.style.right = 'auto'; box.style.maxHeight = h + 'px';
    if (down) { box.style.top = (r.bottom + 4) + 'px'; box.style.bottom = 'auto'; } else { box.style.bottom = (vh - r.top + 4) + 'px'; box.style.top = 'auto'; }
  }

  function loadPOMeta(cb) {
    if (!global.Api) return;
    poLoadingMeta = true;
    Api.get('rms_meta').then(function (r) {
      poLoadingMeta = false;
      if (!r.ok) { toast('Could not load order details', r.error || '', 'danger'); if (el('poOrderNo')) el('poOrderNo').textContent = 'order details unavailable - check api/rms_meta.php'; return; }
      poMeta = r.data || {};
      if (poMeta.programs && poMeta.programs.length) fillPrograms(poMeta.programs);
      if (poMode === 'new') applyPOHeader(poMeta.order_number, poMeta.facility_id);
      if (el('poSendLbl')) el('poSendLbl').textContent = sendLabel();
      if (cb) cb();
    });
  }
  function fillPrograms(list) {
    var sel = el('poProgram'); if (!sel) return;
    var cur = sel.value;
    sel.innerHTML = '<option value="">Choose...</option>' + list.map(function (p) { return '<option value="' + esc(p) + '">' + esc(p) + '</option>'; }).join('');
    if (cur) sel.value = cur;
  }
  function sendLabel() { return (poMeta && poMeta.role === 'titulaire') ? (poMode === 'approve' ? 'Approve & send' : 'Send order') : 'Send for approval'; }
  function applyPOHeader(orderNo, facility) {
    if (el('poNumber')) el('poNumber').value = orderNo || '';
    if (el('poFacility')) el('poFacility').value = facility || '';
    if (el('poOrderNo')) el('poOrderNo').textContent = orderNo || '-';
    if (el('poFacilityTxt')) el('poFacilityTxt').textContent = facility || '-';
  }
  function setPOStatus(status) {
    var s = el('poStatus'); if (!s) return;
    s.innerHTML = status ? ordStatusBadge(status) : '<span class="badge b-neutral"><span class="dot"></span>New</span>';
  }

  function poRefreshState() {
    var sel = el('poProgram'); if (!sel) return;
    var program = sel.value, rows = document.querySelectorAll('#poTable tr.po-row');
    var has = rows.length > 0;
    sel.disabled = has;
    el('poEmpty').classList.toggle('hidden', !!program);
    el('poTableWrap').classList.toggle('hidden', !program);
    el('poNoLines').classList.add('hidden');
    var entry = ensureEntryRow();
    if (entry) { entry.querySelector('.poEntry').disabled = !program; entry.querySelector('.poEntryQty').disabled = !program; }
    if (el('poOpenItems')) el('poOpenItems').disabled = !program;
    var ph = el('poProgHint');
    if (ph) ph.textContent = has ? 'Locked while the order has items. Remove them all to change it.' : 'Items are searched within the chosen program.';
    var hint = el('poHint');
    if (hint) hint.textContent = !program ? '' : 'Prices come from RMS.';
    var cnt = el('poCount'); if (cnt) cnt.textContent = has ? rows.length + ' line' + (rows.length === 1 ? '' : 's') : '';
  }

  function addPORow(data) {
    buildPOPanel();
    var tb = el('poTable').tBodies[0];
    var tr = document.createElement('tr');
    tr.className = 'po-row';
    data = data || {};
    tr.innerHTML =
      '<td class="po-no muted tnum"></td>' +
      '<td class="po-item"><div class="po-name">' + esc(data.desc || '') + '</div><div class="po-code mono muted small">' + esc(data.npc || '') + '</div><input type="hidden" class="poNpc" value="' + esc(data.npc || '') + '"><input type="hidden" class="poDesc" value="' + esc(data.desc || '') + '"></td>' +
      '<td class="po-num"><input type="number" class="poQty" min="1" value="' + esc(data.qty != null ? data.qty : 1) + '"></td>' +
      '<td class="po-num"><input class="poPrice" readonly tabindex="-1" placeholder="-"></td>' +
      '<td class="po-num"><input class="poTotal" readonly tabindex="-1" placeholder="-"></td>' +
      '<td class="no-print"><button type="button" class="icon-btn ghost" data-po-remove title="Remove line"><span class="h-icon" data-icon="trash"></span></button></td>';
    var entryRow = tb.querySelector('tr.po-entry');
    if (entryRow) tb.insertBefore(tr, entryRow); else tb.appendChild(tr);
    if (global.Icons) Icons.hydrate(tr);
    if (data.price != null && data.price !== '') { setPOPrice(tr, data.price); }
    else if (data.npc) { fetchPOPrice(data.npc, tr); }
    renumberPO();
    poRefreshState();
    return tr;
  }
  function renumberPO() { document.querySelectorAll('#poTable tr.po-row .po-no').forEach(function (c, k) { c.textContent = k + 1; }); }

  function fetchPOPrice(npc, tr) {
    var facilityId = el('poFacility').value.trim(), program = el('poProgram').value.trim();
    if (!npc || !facilityId || !program) return;
    if (!RMS.token()) { setPOPrice(tr, ''); toast('Not connected to RMS', 'Connect at the top of this tab to load prices.', 'warning'); return; }
    var priceInput = tr.querySelector('.poPrice'); priceInput.value = 'loading...';
    RMS.authFetch('api_prices_proxy.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ facilityId: facilityId, program: program, npcCodes: [npc] })
    }).then(function (resp) { return resp.json().catch(function () { return null; }).then(function (b) { return { status: resp.status, body: b }; }); })
      .then(function (r) {
        if (r.status === 200 && r.body) {
          var m = r.body.matchedPrices || [];
          if (m.length) { setPOPrice(tr, m[0].sellingPrice); }
          else { setPOPrice(tr, ''); priceInput.value = 'no price'; toast('No price', r.body.message || 'RMS has no price for this item.', 'warning'); }
        } else if (r.status === 401) { setPOPrice(tr, ''); renderConn(); toast('RMS session expired', 'Reconnect to load prices.', 'warning'); }
        else { setPOPrice(tr, ''); toast('Could not load price', '', 'danger'); }
      })
      .catch(function (e) { setPOPrice(tr, ''); if (e && e.code === 'no-token') toast('Not connected to RMS', '', 'warning'); else toast('Network error loading price', '', 'danger'); });
  }

  function setPOPrice(tr, price) {
    var p = tr.querySelector('.poPrice');
    var num = (price === '' || price == null) ? '' : (parseFloat(String(price).replace(/,/g, '')) || 0);
    p.dataset.val = num === '' ? '' : num;
    p.value = num === '' ? '' : fmt(num);
    recomputeRow(tr);
  }
  function recomputeRow(tr) {
    var qty = parseInt(tr.querySelector('.poQty').value, 10) || 0;
    var price = parseFloat(tr.querySelector('.poPrice').dataset.val || '0') || 0;
    var total = qty * price;
    var t = tr.querySelector('.poTotal'); t.dataset.val = total; t.value = total ? fmt(total) : '';
    tr.querySelector('.poQty').classList.toggle('is-bad', qty < 1 && !!tr.querySelector('.poNpc').value);
    recomputeGrand();
  }
  function recomputeGrand() {
    var sum = 0, n = 0, units = 0, unpriced = 0;
    document.querySelectorAll('#poTable tr.po-row').forEach(function (tr) {
      if (!tr.querySelector('.poNpc').value.trim()) return;
      n++;
      var q = parseInt(tr.querySelector('.poQty').value, 10) || 0; units += q;
      var pv = tr.querySelector('.poPrice').dataset.val; if (pv === '' || pv == null) unpriced++;
      sum += parseFloat(tr.querySelector('.poTotal').dataset.val || '0') || 0;
    });
    var g = el('poTotalAmount'); if (g) g.textContent = fmt(sum);
    if (!poLoading) markDirty();
    if (el('pimTotal')) el('pimTotal').textContent = fmt(sum);
    if (el('pimCount')) el('pimCount').textContent = n + ' line' + (n === 1 ? '' : 's');
    if (el('poItemsTxt')) el('poItemsTxt').textContent = fmt(n);
    if (el('poUnitsTxt')) el('poUnitsTxt').textContent = fmt(units);
    ['[data-po-act="draft"]', '[data-po-act="send"]'].forEach(function (s) { var b = document.querySelector(s); if (b) b.disabled = n === 0; });
    var note = el('poNote');
    if (note) note.textContent = !n ? 'Add at least one item.' : (unpriced ? unpriced + ' item(s) without an RMS price - connect to RMS or remove them.' : (sendLabel() === 'Send for approval' ? 'Goes to the titulaire for approval before RMS.' : 'Transmitted straight to RMS.'));
    return sum;
  }

  function collectPODetails() {
    var delivery = el('poDelivery').value, program = el('poProgram').value.trim();
    var out = [];
    document.querySelectorAll('#poTable tr.po-row').forEach(function (tr) {
      var npc = tr.querySelector('.poNpc').value.trim();
      var desc = tr.querySelector('.poDesc').value.trim();
      var qty = parseInt(tr.querySelector('.poQty').value, 10) || 0;
      var price = parseFloat(tr.querySelector('.poPrice').dataset.val || '0') || 0;
      if (!npc || qty <= 0) return;
      var line = qty * price;
      out.push({ lineNumber: String(out.length + 1), requestDeliveryDate: delivery, requestQuantity: qty, unitPrice: price, totalAmount: line, lineAmount: line, itemName: npc, lnProgramName: program, itemDescription: desc });
    });
    return out;
  }

  function validatePO() {
    if (!el('poProgram').value.trim()) { toast('Choose a program', '', 'warning'); el('poProgram').focus(); return null; }
    if (!el('poDelivery').value) { toast('Enter the requested delivery date', '', 'warning'); el('poDelivery').focus(); return null; }
    if (el('poDate').value && el('poDelivery').value < el('poDate').value) { toast('Delivery date is before the order date', '', 'warning'); el('poDelivery').focus(); return null; }
    var details = collectPODetails();
    if (!details.length) { toast('Add at least one item with a quantity', '', 'warning'); return null; }
    var bad = document.querySelector('#poTable .poQty.is-bad'); if (bad) { toast('A quantity is missing', '', 'warning'); bad.focus(); return null; }
    return {
      orderNumber: el('poNumber').value.trim(),
      facilityId: el('poFacility').value.trim(),
      program: el('poProgram').value.trim(),
      date: el('poDate').value,
      deliveryDate: el('poDelivery').value,
      orderDetails: details,
      totalAmount: recomputeGrand()
    };
  }

  function saveOrderRequest(payload) {
    return RMS.fetch('save_order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
      .then(function (resp) { return resp.json().catch(function () { return null; }).then(function (b) { return { ok: resp.ok, body: b }; }); });
  }

  function savePO(status) {
    var p = validatePO(); if (!p) return Promise.resolve(false);
    p.status = status;
    var btnSel = status === 'draft' ? '[data-po-act="draft"]' : '[data-po-act="send"]';
    var btn = document.querySelector(btnSel); if (btn) { btn.disabled = true; btn.classList.add('loading'); }
    return saveOrderRequest(p).then(function (r) {
      if (btn) { btn.disabled = false; btn.classList.remove('loading'); }
      if (r.ok && r.body && r.body.success) {
        ordLoaded = false;
        if (status === 'draft') { toast('Draft saved', p.orderNumber + ' - continue any time from "My drafts".', 'success'); afterDraftSaved(r.body); }
        else { toast('Sent for approval', p.orderNumber + ' is waiting for the titulaire.', 'success'); resetPO(); }
        return true;
      }
      toast('Not saved', (r.body && r.body.error) || '', 'danger');
      return false;
    }).catch(function () { if (btn) { btn.disabled = false; btn.classList.remove('loading'); } toast('Network error', '', 'danger'); return false; });
  }

  function sendPO() {
    var titulaire = poMeta && poMeta.role === 'titulaire';
    if (!titulaire) { savePO('pending approval'); return; }

    var p = validatePO(); if (!p) return;
    if (!RMS.token()) { toast('Not connected to RMS', 'Connect at the top of this tab before sending.', 'warning'); return; }
    var units = p.orderDetails.reduce(function (s, d) { return s + d.requestQuantity; }, 0);
    UI.confirm({
      title: (poMode === 'approve' ? 'Approve and send ' : 'Send ') + p.orderNumber + ' to RMS?',
      text: p.orderDetails.length + ' item(s), ' + fmt(units) + ' units, program ' + p.program + ' · total ' + fmt(p.totalAmount) + ' RWF. The order is transmitted to RMS and can no longer be edited here.',
      ok: poMode === 'approve' ? 'Approve & send' : 'Send order'
    }).then(function (yes) { if (yes) transmitPO(p); });
  }

  function transmitPO(p) {
    p.status = 'submitted';
    var btn = document.querySelector('[data-po-act="send"]'); if (btn) { btn.disabled = true; btn.classList.add('loading'); }
    saveOrderRequest(p).then(function () {
      return RMS.authFetch('api_submit_order_proxy.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ orderNumber: p.orderNumber, facilityId: p.facilityId, orderDetails: p.orderDetails })
      });
    }).then(function (resp) {
      return resp.json().catch(function () { return null; }).then(function (b) { return { status: resp.status, body: b }; });
    }).then(function (r) {
      if (btn) { btn.disabled = false; btn.classList.remove('loading'); }
      if (r.status === 200) {
        toast('Order sent', p.orderNumber + ' received and transmitted to RMS.', 'success');
        RMS.fetch('save_order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'update_status', orderNumber: p.orderNumber, status: 'submitted' }) });
        ordLoaded = false; resetPO();
      } else if (r.status === 207) { toast('Saved, but not transmitted', 'Order saved locally; upstream transmission failed.', 'warning'); ordLoaded = false; resetPO(); }
      else if (r.status === 401) { renderConn(); toast('RMS session expired', 'Reconnect and send again.', 'warning'); }
      else if (r.status === 400) { toast('Rejected by RMS', (r.body && r.body.error) || 'Bad request', 'danger'); }
      else { toast('Send failed', (r.body && (r.body.message || r.body.error)) || ('Unexpected response: ' + r.status), 'danger'); }
    }).catch(function (e) { if (btn) { btn.disabled = false; btn.classList.remove('loading'); } if (e && e.code === 'no-token') toast('Not connected to RMS', '', 'warning'); else toast('Network error', '', 'danger'); });
  }

  function confirmDiscard() {
    var n = collectPODetails().length;
    if (!n || poMode === 'edit') return Promise.resolve(true);
    return UI.confirm({ title: 'Discard this order?', text: n + ' item(s) on the form will be lost. Save it as a draft first if you want to keep it.', ok: 'Discard', danger: true });
  }

  function resetPO() {
    clearTimeout(poSaveTimer); poDirty = false; poLoading = true;
    poMode = 'new'; poEditing = null; remember('po-editing', '');
    setSaveState('');
    var tb = el('poTable') && el('poTable').tBodies[0]; if (tb) tb.innerHTML = '';
    if (el('poProgram')) { el('poProgram').value = ''; el('poProgram').disabled = false; }
    if (el('poDate')) el('poDate').value = global.H ? H.today() : '';
    if (el('poDelivery')) el('poDelivery').value = global.H ? H.today() : '';
    if (el('poBanner')) el('poBanner').classList.add('hidden');
    if (el('poTitle')) el('poTitle').textContent = 'New purchase order';
    setPOStatus('');
    loadPOMeta();
    recomputeGrand();
    poRefreshState();
    loadDrafts();
    poLoading = false;
    if (el('poDeleteBtn')) el('poDeleteBtn').classList.add('hidden');
  }

  function loadPOInto(id, mode) {
    RMS.fetch('save_order.php?orderId=' + encodeURIComponent(id)).then(function (r) { return r.json(); }).then(function (data) {
      var o = data && data.order; if (!o) { toast('Order not found', '', 'danger'); return; }
      buildPOPanel();
      clearTimeout(poSaveTimer); poDirty = false; poLoading = true;
      poMode = mode; poEditing = +id;
      remember('po-editing', mode === 'edit' ? String(id) : '');
      var tb = el('poTable').tBodies[0]; tb.innerHTML = '';
      el('poProgram').value = o.program || ''; el('poProgram').disabled = false;
      applyPOHeader(o.orderNumber, o.facilityId);
      el('poDate').value = (o.date || '').slice(0, 10) || (global.H ? H.today() : '');
      el('poDelivery').value = (o.deliveryDate || '').slice(0, 10) || (global.H ? H.today() : '');
      (o.orderDetails || []).forEach(function (it) { addPORow({ npc: it.npcCode, desc: it.itemName, qty: it.quantity, price: it.price }); });
      setPOStatus(o.status);
      el('poTitle').textContent = mode === 'approve' ? 'Approve purchase order' : 'Edit draft';
      el('poBannerTitle').textContent = mode === 'approve' ? 'Approving an order' : 'Editing a draft';
      el('poBannerText').textContent = mode === 'approve'
        ? ' Order ' + (o.orderNumber || '') + ' is waiting for approval. Review the lines, then Approve & send to transmit it to RMS.'
        : ' Draft ' + (o.orderNumber || '') + '. Saving keeps it as a draft; sending moves it on.';
      el('poBanner').classList.remove('hidden');
      if (el('poSendLbl')) el('poSendLbl').textContent = sendLabel();
      poRefreshState(); recomputeGrand();
      poLoading = false;
      setSaveState(mode === 'edit' ? 'saved' : '');
      if (el('poDeleteBtn')) el('poDeleteBtn').classList.toggle('hidden', mode !== 'edit');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }).catch(function () { toast('Could not load the order', '', 'danger'); });
  }

  function loadDrafts() {
    var box = el('poDrafts'); if (!box) return;
    RMS.fetch('save_order.php').then(function (r) { return r.json(); }).catch(function () { return []; }).then(function (list) {
      var drafts = Array.isArray(list) ? list : [];
      box.innerHTML = drafts.length ? drafts.slice(0, 8).map(function (d) {
        var n = (d.orderDetails || []).length;
        return '<div class="alert-row po-draft"><span class="ico"><span class="h-icon" data-icon="file"></span></span><div><strong class="mono">' + esc(d.orderNumber) + '</strong><span class="meta">' + esc(d.program || '') + ' · ' + n + ' item' + (n === 1 ? '' : 's') + ' · ' + fmt(d.totalAmount) + ' RWF</span></div>' +
          '<div class="row-actions"><button type="button" data-po-open="' + d.id + '" title="Open this draft">' + icon('edit') + '</button><button type="button" class="danger" data-po-del="' + d.id + '" data-po-del-no="' + esc(d.orderNumber) + '" title="Delete this draft">' + icon('trash') + '</button></div></div>';
      }).join('') : '<div class="empty-state-small"><span class="h-icon" data-icon="check"></span> No draft waiting</div>';
      if (global.Icons) Icons.hydrate(box);
    });
  }

  var poCat = null;
  function loadCatalogue() {
    Api.get('rms_catalogue', {}, { silent: true }).then(function (r) {
      if (!r.ok) { var b = el('poCatBody'); if (b) b.innerHTML = '<span class="text-danger small">' + esc(r.error || 'Catalogue unavailable') + '</span>'; return; }
      poCat = r.data || { total: 0, programs: [] };
      renderCatalogue();
      if (poCat.programs && poCat.programs.length) fillPrograms(poCat.programs.map(function (p) { return p.program; }));
    });
  }
  function renderCatalogue() {
    var box = el('poCatBody'), warn = el('poCatWarn'); if (!box) return;
    var c = poCat || { total: 0, programs: [] }, empty = !c.total;
    if (warn) warn.classList.toggle('hidden', !empty);
    var chips = (c.programs || []).map(function (p) { return '<span class="pill-item">' + esc(p.program) + ' <b>' + fmt(p.count) + '</b></span>'; }).join('');
    box.innerHTML =
      '<div class="progress-row"><span>Items</span><b>' + fmt(c.total) + '</b></div>' +
      (chips ? '<div class="pill-list" style="margin:6px 0 8px">' + chips + '</div>' : '') +
      '<div class="progress-row"><span>Last sync</span><b>' + (c.last_sync ? esc(String(c.last_sync).slice(0, 16).replace('T', ' ')) : 'never') + '</b></div>' +
      '<div class="flex-col mt-2">' +
        '<button class="btn small ' + (empty ? 'btn-primary' : '') + '" data-po-act="cat-sync"><span class="h-icon" data-icon="refresh"></span> Sync from RMS</button>' +
        '<button class="btn small" data-po-act="cat-import" title="Load the product list shipped with Medisoft (no RMS connection needed)"><span class="h-icon" data-icon="upload"></span> Load bundled list</button>' +
      '</div>' +
      '<div class="muted small mt-2">' + (empty ? 'Sync needs the RMS connection above; the bundled list works offline.' : 'Sync keeps names and codes current with RMS.') + '</div>';
    if (global.Icons) Icons.hydrate(box);
  }
  function catDone(btn, r, what) {
    if (btn) { btn.disabled = false; btn.classList.remove('loading'); }
    if (!r.ok) { if (r.code === 'rms-auth') { RMS.clear(); renderConn(); } toast(what + ' failed', r.error || '', 'danger'); return; }
    var d = r.data || {};
    toast(r.message || what + ' done', fmt(d.seen || 0) + ' items read · ' + fmt(d.inserted || 0) + ' new · ' + fmt(d.updated || 0) + ' updated', 'success');
    loadCatalogue();
  }
  function syncCatalogue(btn) {
    var t = RMS.token();
    if (!t) { toast('Not connected to RMS', 'Connect at the top of this tab, or load the bundled list instead.', 'warning'); return; }
    if (btn) { btn.disabled = true; btn.classList.add('loading'); }
    if (global.AppLoader) AppLoader.begin();
    fetch('api/rms_catalogue.php?action=sync', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + t } })
      .then(function (resp) { return resp.text().then(function (tx) { var j; try { j = JSON.parse(tx); } catch (e) { j = { ok: false, error: 'Bad response from server' }; } return j; }); })
      .catch(function (e) { return { ok: false, error: e.message || 'Network error' }; })
      .then(function (r) { if (global.AppLoader) AppLoader.end(); catDone(btn, r, 'Sync'); });
  }
  function importCatalogue(btn) {
    UI.confirm({ title: 'Load the bundled catalogue?', text: 'Imports the product list shipped with Medisoft (about 4,500 items). Existing items are updated, nothing is deleted. You can sync from RMS later to refresh it.', ok: 'Load' })
      .then(function (yes) {
        if (!yes) return;
        if (btn) { btn.disabled = true; btn.classList.add('loading'); }
        Api.post('rms_catalogue', {}, { action: 'import_dump' }).then(function (r) { catDone(btn, r, 'Import'); });
      });
  }

  var poDirty = false, poSaving = false, poLoading = false, poSaveTimer = null;
  function setSaveState(state, extra) {
    var s = el('poSaveState'); if (!s) return;
    var map = { '': '', dirty: '<span class="dot warn"></span>Unsaved changes...', saving: '<span class="dot"></span>Saving draft...', saved: '<span class="dot ok"></span>Draft saved ' + (extra || nowHM()), error: '<span class="dot bad"></span>Autosave failed - use Save draft' };
    s.innerHTML = map[state] || '';
    s.dataset.state = state;
  }
  function nowHM() { var d = new Date(); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function autosaveEligible() {
    if (poMode === 'approve') return false;
    if (!el('poProgram') || !el('poProgram').value.trim()) return false;
    return collectPODetails().length > 0;
  }
  function markDirty() {
    if (poLoading) return;
    if (!autosaveEligible()) { if (!poEditing) setSaveState(''); return; }
    poDirty = true; setSaveState('dirty');
    clearTimeout(poSaveTimer); poSaveTimer = setTimeout(autosave, 1500);
  }
  function autosave() {
    if (!poDirty || poSaving || !autosaveEligible()) return;
    var p = validatePOQuiet(); if (!p) return;
    p.status = 'draft'; poSaving = true; setSaveState('saving');
    saveOrderRequest(p).then(function (r) {
      poSaving = false;
      if (r.ok && r.body && r.body.success) { poDirty = false; afterDraftSaved(r.body, true); }
      else { setSaveState('error'); }
      if (poDirty) { clearTimeout(poSaveTimer); poSaveTimer = setTimeout(autosave, 1500); }
    }).catch(function () { poSaving = false; setSaveState('error'); });
  }

  function validatePOQuiet() {
    var details = collectPODetails(); if (!details.length) return null;
    return { orderNumber: el('poNumber').value.trim(), facilityId: el('poFacility').value.trim(), program: el('poProgram').value.trim(),
             date: el('poDate').value, deliveryDate: el('poDelivery').value || el('poDate').value, orderDetails: details, totalAmount: recomputeGrandSilent() };
  }
  function recomputeGrandSilent() { var t = 0; document.querySelectorAll('#poTable .poTotal').forEach(function (x) { t += parseFloat(x.dataset.val || '0') || 0; }); return t; }
  function afterDraftSaved(body, quiet) {
    ordLoaded = false;
    if (poMode === 'new') poMode = 'edit';
    if (body && body.orderId) poEditing = +body.orderId;
    if (poEditing) remember('po-editing', String(poEditing));
    setPOStatus('draft'); setSaveState('saved');
    if (el('poDeleteBtn')) el('poDeleteBtn').classList.remove('hidden');
    if (!quiet || !draftsRefreshTimer) { clearTimeout(draftsRefreshTimer); draftsRefreshTimer = setTimeout(function () { draftsRefreshTimer = null; loadDrafts(); }, quiet ? 4000 : 0); }
  }
  var draftsRefreshTimer = null;

  window.addEventListener('pagehide', function () {
    if (!poDirty || !autosaveEligible()) return;
    var p = validatePOQuiet(); if (!p) return; p.status = 'draft';
    try { navigator.sendBeacon(RMS.url('save_order.php'), new Blob([JSON.stringify(p)], { type: 'application/json' })); } catch (e) {}
  });

  function deleteDraft(id, orderNo) {
    UI.confirm({ title: 'Delete draft ' + (orderNo || '') + '?', text: 'The draft and its lines are removed. This cannot be undone.', ok: 'Delete', danger: true }).then(function (yes) {
      if (!yes) return;
      Api.post('rms_order', { id: id }, { action: 'delete' }).then(function (r) {
        if (!r.ok) { toast('Not deleted', r.error || '', 'danger'); return; }
        toast('Draft deleted', orderNo || '', 'success');
        ordLoaded = false;
        if (poEditing === id) resetPO(); else loadDrafts();
        if (ordTable) loadOrders();
      });
    });
  }

  var poInited = false;
  function ensurePO() {
    buildPOPanel();
    if (!poInited) { poInited = true; loadPOMeta(); loadDrafts(); loadCatalogue(); poRefreshState(); }
    if (RMS.pendingApproveOrder) { var id = RMS.pendingApproveOrder; RMS.pendingApproveOrder = null; loadPOInto(id, 'approve'); }
    else if (RMS.pendingEditOrder) { var eid = RMS.pendingEditOrder; RMS.pendingEditOrder = null; loadPOInto(eid, 'edit'); }

  }
  var poResumed = false;

  function resumeDraft(id) {
    RMS.fetch('save_order.php?orderId=' + encodeURIComponent(id)).then(function (r) { return r.json(); }).then(function (data) {
      var o = data && data.order;
      if (o && o.status === 'draft') { loadPOInto(id, 'edit'); toast('Draft restored', 'Picked up ' + o.orderNumber + ' where you left off.', 'info'); }
      else remember('po-editing', '');
    }).catch(function () {});
  }

  var dvBuilt = false, dvPOs = [], dvInited = false, dvOrder = null;
  var DV_REASONS = [['DAMAGED', 'Damaged'], ['EXPIRED', 'Expired'], ['SHORT_EXPIRY', 'Short expiry'], ['INCORRECT', 'Incorrect'], ['TEMPERATURE_EXCURSION', 'Temperature excursion'], ['WRONG_ITEM', 'Wrong item'], ['OTHER', 'Other']];

  function ensureMeta(cb) {
    if (poMeta) return cb();
    if (poLoadingMeta) { setTimeout(function () { ensureMeta(cb); }, 150); return; }
    loadPOMeta(cb);
  }
  function reasonOptions(sel) { return '<option value="">-</option>' + DV_REASONS.map(function (r) { return '<option value="' + r[0] + '"' + (sel === r[0] ? ' selected' : '') + '>' + esc(r[1]) + '</option>'; }).join(''); }
  function reasonLabel(code) { for (var i = 0; i < DV_REASONS.length; i++) if (DV_REASONS[i][0] === code) return DV_REASONS[i][1]; return code; }

  function buildDeliveryPanel() {
    if (dvBuilt) return;
    var host = el('rmsView-delivery'); if (!host) return;
    host.innerHTML =
      '<div class="alert-box success hidden" id="dvDone"><span class="h-icon" data-icon="check"></span><div><b id="dvDoneTitle">Delivery confirmed</b><span id="dvDoneText"></span></div><button class="btn small" data-dv-act="another" style="margin-left:auto">Confirm another</button></div>' +
      '<input type="hidden" id="dvCustomer">' +
      '<div class="grid-2">' +
        '<div>' +
          '<div class="panel">' +
            '<div class="panel-header"><h2>Delivery from RMS</h2><span class="sub" id="dvOrderHint">Loading orders...</span>' +
              '<button class="btn small ml-auto" data-dv-act="reload" title="Reload the list of orders awaiting delivery"><span class="h-icon" data-icon="refresh"></span></button></div>' +
            '<div class="panel-body">' +
              '<div class="form-grid cols-4">' +
                '<div class="field span-2"><label>Purchase order <span class="req">*</span></label><select id="dvOrder"><option value="">- Select the order RMS delivered -</option></select></div>' +
                '<div class="field"><label>Delivery date <span class="req">*</span></label><input type="date" id="dvDate"></div>' +
                '<div class="field"><label>Delivery ID</label><input id="dvDeliveryId" placeholder="From RMS"><div class="hint">Filled by RMS when the order loads.</div></div>' +
              '</div>' +
              '<div class="pill-list hidden" id="dvOrderInfo"></div>' +
            '</div>' +
          '</div>' +
          '<div class="panel">' +
            '<div class="panel-header"><h2>Delivered lines</h2><span class="sub" id="dvLinesSub"></span>' +
              '<div class="ml-auto flex" style="gap:8px">' +
                '<button class="btn small" data-dv-act="accept-all" id="dvAcceptAll" disabled title="Set accepted = delivered on every line"><span class="h-icon" data-icon="check"></span> Accept all</button>' +
                '<button class="btn small" data-dv-act="add" id="dvAddBtn" disabled title="Add a line RMS did not list"><span class="h-icon" data-icon="plus"></span> Add line</button>' +
              '</div></div>' +
            '<div class="empty-state" id="dvEmpty"><span class="h-icon" data-icon="download"></span><h4>Pick a purchase order</h4><p>The lines RMS delivered load here, next to the quantities you ordered.</p></div>' +
            '<div class="po-lines hidden" id="dvTableWrap"><table class="tbl rms-grid" id="dvTable"><thead><tr>' +
              '<th class="po-no">#</th><th>Item</th><th class="num">Ordered</th><th class="num">Delivered</th><th class="num">Accepted</th><th class="num">Rejected</th><th>Rejection</th><th class="no-print"></th>' +
            '</tr></thead><tbody></tbody></table></div>' +
            '<div class="panel-body hidden" id="dvNotesWrap"><div class="field"><label>Overall notes</label><textarea id="dvNotes" rows="2" placeholder="e.g. partial rejection due to carton damage"></textarea></div></div>' +
          '</div>' +
        '</div>' +
        '<aside>' +
          '<div class="insight"><h3><span class="h-icon" data-icon="check"></span> Confirmation</h3>' +
            '<div class="progress-row"><span>Lines</span><b id="dvTLines">0</b></div>' +
            '<div class="progress-row"><span>Delivered</span><b id="dvTDel">0</b></div>' +
            '<div class="progress-row"><span>Accepted</span><b class="text-success" id="dvTAcc">0</b></div>' +
            '<div class="progress-row"><span>Rejected</span><b id="dvTRej">0</b></div>' +
            '<div class="section-title mt-3">Sign-off</div>' +
            '<div class="progress-row"><span>Received by</span><b id="dvName">-</b></div>' +
            '<div class="progress-row"><span>Role</span><b id="dvRole">-</b></div>' +
            '<div class="field mt-2"><label>Contact phone <span class="req">*</span></label><input type="tel" id="dvPhone" placeholder="+2507..."></div>' +
            '<div class="flex-col mt-3"><button class="btn btn-primary" data-dv-act="submit" id="dvSubmit" disabled><span class="h-icon" data-icon="send"></span> Submit confirmation</button></div>' +
            '<div class="muted small mt-2" id="dvNote">Pick an order to begin.</div>' +
          '</div>' +
        '</aside>' +
      '</div>';
    if (global.Icons) Icons.hydrate(host);
    dvBuilt = true;

    el('dvDate').value = global.H ? H.today() : '';
    try { var ph = localStorage.getItem('rms_contact_phone'); if (ph) el('dvPhone').value = ph; } catch (e) {}
    el('dvPhone').addEventListener('input', updateDvTotals);
    el('dvOrder').addEventListener('change', function () {
      var on = this.value;
      hideDvDone();
      if (!on) { dvOrder = null; clearDvLines(); el('dvDeliveryId').value = ''; el('dvOrderInfo').classList.add('hidden'); updateDvTotals(); return; }
      var opt = this.options[this.selectedIndex];
      dvOrder = dvPOs.filter(function (o) { return o.order_number === on; })[0] || { order_number: on, facility_id: opt.dataset.facility };
      renderDvOrderInfo();
      fetchDeliveryDetails(opt.dataset.facility, on);
    });
    host.addEventListener('click', function (e) {
      var b = e.target.closest('[data-dv-act]');
      if (b) {
        var a = b.dataset.dvAct;
        if (a === 'add') openAddLineModal();
        else if (a === 'submit') submitDelivery();
        else if (a === 'reload') loadDeliveryPOs(el('dvOrder').value);
        else if (a === 'accept-all') { document.querySelectorAll('#dvTable tr.dv-row').forEach(function (tr) { tr.querySelector('.dvAcc').value = tr.querySelector('.dvDel').value; tr.querySelector('.dvAcc').dataset.touched = '1'; recomputeDvRow(tr); }); toast('All lines accepted as delivered', '', 'success'); }
        else if (a === 'another') { resetDelivery(); }
        return;
      }
      var rj = e.target.closest('[data-dv-reason]'); if (rj) { openRejectModal(rj.closest('tr')); return; }
      var rm = e.target.closest('[data-dv-remove]'); if (rm) { var tr = rm.closest('tr'); if (tr) { tr.remove(); renumberDv(); updateDvTotals(); } }
    });
    host.addEventListener('input', function (e) {
      var t = e.target;
      if (t.classList.contains('dvAcc') || t.classList.contains('dvDel')) recomputeDvRow(t.closest('tr'), t.classList.contains('dvDel'));
    });

    host.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      var t = e.target, tr = t.closest('tr.dv-row'); if (!tr) return;
      if (t.classList.contains('dvDel')) { e.preventDefault(); var a = tr.querySelector('.dvAcc'); a.focus(); a.select(); }
      else if (t.classList.contains('dvAcc')) { e.preventDefault(); var n = tr.nextElementSibling; if (n) { var na = n.querySelector('.dvAcc'); na.focus(); na.select(); } else el('dvPhone').focus(); }
    });
  }

  function renderDvOrderInfo() {
    var box = el('dvOrderInfo'); if (!box || !dvOrder) return;
    var chips = [];
    if (dvOrder.program) chips.push('Program <b>' + esc(dvOrder.program) + '</b>');
    if (dvOrder.order_date) chips.push('Ordered <b>' + esc(fdate(dvOrder.order_date)) + '</b>');
    if (dvOrder.delivery_date) chips.push('Requested for <b>' + esc(fdate(dvOrder.delivery_date)) + '</b>');
    chips.push('Customer <b class="mono">' + esc(el('dvCustomer').value || '') + '</b>');
    box.innerHTML = chips.map(function (c) { return '<span class="pill-item">' + c + '</span>'; }).join('');
    box.classList.remove('hidden');
  }

  function loadDeliveryPOs(keep) {
    var sel = el('dvOrder'); if (!sel) return;
    RMS.fetch('get_purchase_orders.php').then(function (r) { return r.json(); }).catch(function () { return []; }).then(function (list) {
      dvPOs = Array.isArray(list) ? list : [];
      sel.innerHTML = '<option value="">- Select the order RMS delivered -</option>' + dvPOs.map(function (o) {
        return '<option value="' + esc(o.order_number) + '" data-facility="' + esc(o.facility_id) + '">' + esc(o.order_number) + (o.program ? ' · ' + esc(o.program) : '') + (o.order_date ? ' · ' + esc(fdate(o.order_date)) : '') + '</option>';
      }).join('');
      if (keep) sel.value = keep;
      var hint = el('dvOrderHint');
      if (hint) hint.innerHTML = dvPOs.length ? dvPOs.length + ' order' + (dvPOs.length === 1 ? '' : 's') + ' awaiting delivery' : 'No submitted order is awaiting delivery - <a href="#" data-rms-go="orders">see orders</a>';
      applyPendingDeliver();
    });
  }

  function applyPendingDeliver() {
    var on = RMS.pendingDeliverOrder; if (!on) return;
    var sel = el('dvOrder'); if (!sel || !dvPOs.length) return;
    RMS.pendingDeliverOrder = null;
    sel.value = on;
    if (sel.value === on) sel.dispatchEvent(new Event('change'));
    else toast('Order not awaiting delivery', on + ' is not in the submitted list.', 'warning');
  }

  function clearDvLines() {
    var tb = el('dvTable') && el('dvTable').tBodies[0]; if (tb) tb.innerHTML = '';
    var s = el('dvLinesSub'); if (s) s.textContent = '';
    updateDvTotals();
  }

  function fetchDeliveryDetails(facilityId, orderNumber) {
    if (!RMS.token()) { toast('Not connected to RMS', 'Connect (top right) to load what RMS delivered.', 'warning'); clearDvLines(); return; }
    var s = el('dvLinesSub'); if (s) s.textContent = 'Loading delivery details from RMS...';
    if (global.AppLoader) AppLoader.begin();
    Promise.all([
      RMS.authFetch('api_delivery_details_proxy.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ facility_id: facilityId, order_number: orderNumber }) })
        .then(function (resp) { return resp.json().catch(function () { return null; }).then(function (b) { return { status: resp.status, body: b }; }); }),
      RMS.fetch('get_order_items_qty.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ order_number: orderNumber }) })
        .then(function (r) { return r.json(); }).catch(function () { return []; })
    ]).then(function (res) {
      if (global.AppLoader) AppLoader.end();
      var d = res[0], qty = res[1];
      if (d.status === 401) { renderConn(); toast('RMS session expired', 'Reconnect to load delivery details.', 'warning'); clearDvLines(); return; }
      if (d.status !== 200 || !d.body || d.body.error) {
        toast(d.status === 404 ? 'Nothing delivered yet' : 'No delivery details', (d.body && d.body.error) || 'RMS returned ' + d.status, d.status === 404 ? 'warning' : 'danger');
        clearDvLines(); if (s) s.textContent = d.status === 404 ? 'RMS has no delivery on record for this order yet.' : ''; return;
      }
      var qmap = {}; (Array.isArray(qty) ? qty : []).forEach(function (q) { qmap[q.npc_code] = q.requested_quantity; });
      var items = d.body.items || [];
      var tb = el('dvTable').tBodies[0]; tb.innerHTML = '';
      items.forEach(function (it, i) {
        addDvRow({ no: it.itemNo || (i + 1), npc: it.npcCode, desc: it.description, batch: it.batch || '', requested: qmap[it.npcCode] || 0, delivered: it.deliveryQuantity, expiry: it.expiryDate ? String(it.expiryDate).split('T')[0] : '' }, true);
      });
      el('dvDeliveryId').value = d.body.deliveryId || '';
      if (d.body.deliveryDate) { var dd = String(d.body.deliveryDate).split('T')[0]; if (/^\d{4}-\d{2}-\d{2}$/.test(dd)) el('dvDate').value = dd; }
      if (s) s.textContent = items.length + ' line' + (items.length === 1 ? '' : 's') + ' from RMS · accepted defaults to delivered; lower it to reject';
      updateDvTotals();
      var first = document.querySelector('#dvTable .dvAcc'); if (first) { first.focus(); first.select(); }
    }).catch(function (e) { if (global.AppLoader) AppLoader.end(); clearDvLines(); if (e && e.code === 'no-token') toast('Not connected to RMS', '', 'warning'); else toast('Could not load delivery details', '', 'danger'); });
  }

  function addDvRow(data, fromRms) {
    buildDeliveryPanel();
    var tb = el('dvTable').tBodies[0];
    var tr = document.createElement('tr');
    tr.className = 'dv-row' + (fromRms ? '' : ' dv-manual');
    data = data || {};
    var delivered = data.delivered != null ? data.delivered : 0;
    var meta = [esc(data.npc || '')];
    if (data.batch) meta.push('batch <b>' + esc(data.batch) + '</b>');
    if (data.expiry) meta.push('exp <b>' + esc(fdate(data.expiry)) + '</b>');
    tr.innerHTML =
      '<td class="po-no muted tnum"></td>' +
      '<td class="dv-item"><div class="po-name">' + esc(data.desc || data.npc || '') + (fromRms ? '' : ' <span class="badge b-neutral">manual</span>') + '</div>' +
        '<div class="po-code mono muted small">' + meta.join(' · ') + '</div><div class="dv-flag small"></div>' +
        '<input type="hidden" class="dvNpc" value="' + esc(data.npc || '') + '"><input type="hidden" class="dvDesc" value="' + esc(data.desc || '') + '"><input type="hidden" class="dvBatch" value="' + esc(data.batch || '') + '"><input type="hidden" class="dvExp" value="' + esc(data.expiry || '') + '"><input type="hidden" class="dvReq" value="' + esc(data.requested || 0) + '"></td>' +
      '<td class="po-num tnum muted dvReqTxt">' + fmt(data.requested || 0) + '</td>' +
      '<td class="po-num"><input type="number" class="dvDel" min="0" value="' + esc(delivered) + '"></td>' +
      '<td class="po-num"><input type="number" class="dvAcc" min="0" value="' + esc(delivered) + '"></td>' +
      '<td class="po-num tnum"><span class="dvRejTxt">0</span><input type="hidden" class="dvRej" value="0"></td>' +
      '<td class="dv-reason"><input type="hidden" class="dvReason"><input type="hidden" class="dvNotes"><span class="dvReasonTxt muted small">-</span> <button type="button" class="care-btn hidden" data-dv-reason>Reason</button></td>' +
      '<td class="no-print"><button type="button" class="icon-btn ghost" data-dv-remove title="Remove line"><span class="h-icon" data-icon="trash"></span></button></td>';
    tb.appendChild(tr);
    if (global.Icons) Icons.hydrate(tr);
    renumberDv();
    recomputeDvRow(tr);
    return tr;
  }
  function renumberDv() { document.querySelectorAll('#dvTable tr.dv-row .po-no').forEach(function (c, k) { c.textContent = k + 1; }); }
  function recomputeDvRow(tr, fromDelivered) {
    if (!tr) return;
    var del = tr.querySelector('.dvDel'), acc = tr.querySelector('.dvAcc'), rej = tr.querySelector('.dvRej');
    var d = parseInt(del.value, 10) || 0, a = parseInt(acc.value, 10) || 0, req = parseInt(tr.querySelector('.dvReq').value, 10) || 0;
    if (fromDelivered && (a > d || acc.dataset.touched !== '1')) { a = d; acc.value = d; }
    if (a > d) { a = d; acc.value = d; }
    if (!fromDelivered) acc.dataset.touched = '1';
    var r = Math.max(0, d - a); rej.value = r;
    tr.querySelector('.dvRejTxt').textContent = fmt(r);
    tr.classList.toggle('dv-reject', r > 0);
    if (r === 0) { tr.querySelector('.dvReason').value = ''; tr.querySelector('.dvNotes').value = ''; }
    var flag = tr.querySelector('.dv-flag');
    if (req && d < req) flag.innerHTML = '<span class="badge b-waiting"><span class="dot"></span>short by ' + fmt(req - d) + '</span>';
    else if (req && d > req) flag.innerHTML = '<span class="badge b-neutral">over by ' + fmt(d - req) + '</span>';
    else flag.innerHTML = '';
    refreshReasonCell(tr);
    updateDvTotals();
  }
  function refreshReasonCell(tr) {
    var r = parseInt(tr.querySelector('.dvRej').value, 10) || 0, btn = tr.querySelector('[data-dv-reason]'), txt = tr.querySelector('.dvReasonTxt');
    var code = tr.querySelector('.dvReason').value, notes = tr.querySelector('.dvNotes').value;
    btn.classList.toggle('hidden', r === 0);
    if (r === 0) { txt.className = 'dvReasonTxt muted small'; txt.textContent = '-'; return; }
    if (code && notes) { txt.className = 'dvReasonTxt small'; txt.innerHTML = '<b>' + esc(reasonLabel(code)) + '</b> · ' + esc(notes.length > 36 ? notes.slice(0, 34) + '...' : notes); btn.textContent = 'Edit'; }
    else { txt.className = 'dvReasonTxt small text-danger bold'; txt.textContent = 'Reason required'; btn.textContent = 'Set reason'; }
  }
  function updateDvTotals() {
    if (!dvBuilt) return;
    var lines = 0, del = 0, acc = 0, rej = 0, missing = 0;
    document.querySelectorAll('#dvTable tr.dv-row').forEach(function (tr) {
      if (!tr.querySelector('.dvNpc').value.trim()) return;
      lines++; del += parseInt(tr.querySelector('.dvDel').value, 10) || 0; acc += parseInt(tr.querySelector('.dvAcc').value, 10) || 0;
      var r = parseInt(tr.querySelector('.dvRej').value, 10) || 0; rej += r;
      if (r > 0 && !(tr.querySelector('.dvReason').value && tr.querySelector('.dvNotes').value.trim())) missing++;
    });
    el('dvTLines').textContent = fmt(lines); el('dvTDel').textContent = fmt(del); el('dvTAcc').textContent = fmt(acc);
    var rj = el('dvTRej'); rj.textContent = fmt(rej); rj.className = rej ? 'text-danger' : '';
    var hasOrder = !!el('dvOrder').value, phone = el('dvPhone').value.trim();
    el('dvEmpty').classList.toggle('hidden', hasOrder && lines > 0);
    el('dvTableWrap').classList.toggle('hidden', !(hasOrder && lines > 0));
    el('dvNotesWrap').classList.toggle('hidden', !(hasOrder && lines > 0));
    el('dvAcceptAll').disabled = !lines; el('dvAddBtn').disabled = !hasOrder;
    var ok = hasOrder && lines > 0 && !!phone && !missing;
    el('dvSubmit').disabled = !ok;
    var note = el('dvNote');
    note.textContent = !hasOrder ? 'Pick an order to begin.' : !lines ? 'Waiting for the delivered lines.' : missing ? missing + ' rejected line' + (missing === 1 ? '' : 's') + ' still need a reason.' : !phone ? 'Enter a contact phone to submit.' : (rej ? fmt(rej) + ' unit(s) will be rejected.' : 'Everything delivered is accepted.');
    if (el('dvLinesSub') && lines && el('dvOrder').value && !el('dvLinesSub').textContent) el('dvLinesSub').textContent = lines + ' lines';
  }

  function openRejectModal(tr) {
    if (!tr) return;
    var desc = tr.querySelector('.dvDesc').value || tr.querySelector('.dvNpc').value, r = tr.querySelector('.dvRej').value, code = tr.querySelector('.dvReason').value, notes = tr.querySelector('.dvNotes').value;
    var ov = document.createElement('div'); ov.className = 'modal-overlay'; ov.setAttribute('data-static', '');
    ov.innerHTML =
      '<div class="modal sm"><div class="modal-header plain">' +
        '<div class="ava-lg" style="background:var(--danger-bg);color:var(--danger)"><span class="h-icon" data-icon="alert" style="width:24px;height:24px"></span></div>' +
        '<div class="hd-body"><h2>Rejected quantity</h2><div class="pat-sub">' + esc(desc) + ' · <b>' + esc(r) + '</b> unit(s) rejected</div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<div class="modal-body"><div class="modal-content"><div class="form-grid cols-1">' +
        '<div class="field"><label>Reason <span class="req">*</span></label><select id="rjReason">' + reasonOptions(code) + '</select></div>' +
        '<div class="field"><label>Notes <span class="req">*</span></label><textarea id="rjNotes" rows="3" placeholder="e.g. 10 units had damaged outer packaging">' + esc(notes) + '</textarea></div>' +
      '</div></div></div>' +
      '<div class="modal-footer"><button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="rjSave"><span class="h-icon" data-icon="check"></span> Save</button></div></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    ov.querySelector('#rjSave').addEventListener('click', function () {
      var c = ov.querySelector('#rjReason').value, n = ov.querySelector('#rjNotes').value.trim();
      if (!c) { toast('Choose a reason', '', 'warning'); return; }
      if (!n) { toast('Add a note', '', 'warning'); return; }
      tr.querySelector('.dvReason').value = c; tr.querySelector('.dvNotes').value = n;
      refreshReasonCell(tr); updateDvTotals();
      UI.closeModal(ov);
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov);
  }

  function openAddLineModal() {
    var ov = document.createElement('div'); ov.className = 'modal-overlay'; ov.setAttribute('data-static', '');
    ov.innerHTML =
      '<div class="modal sm"><div class="modal-header plain">' +
        '<div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="plus" style="width:24px;height:24px"></span></div>' +
        '<div class="hd-body"><h2>Add a delivered line</h2><div class="pat-sub">For an item RMS delivered but did not list in the delivery details.</div></div>' +
        '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<form id="alForm"><div class="modal-body"><div class="modal-content"><div class="form-grid cols-2">' +
        '<div class="field"><label>NPC code <span class="req">*</span></label><input name="npc" required class="mono"></div>' +
        '<div class="field"><label>Delivered qty <span class="req">*</span></label><input type="number" name="qty" min="1" value="1" required></div>' +
        '<div class="field span-2"><label>Item name <span class="req">*</span></label><input name="desc" required></div>' +
        '<div class="field"><label>Batch</label><input name="batch"></div>' +
        '<div class="field"><label>Expiry</label><input type="date" name="expiry"></div>' +
      '</div></div></div>' +
      '<div class="modal-footer"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn btn-primary"><span class="h-icon" data-icon="plus"></span> Add line</button></div></form></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    ov.querySelector('#alForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = e.target, npc = f.npc.value.trim(), desc = f.desc.value.trim(), qty = parseInt(f.qty.value, 10) || 0;
      if (!npc || !desc || qty < 1) { toast('NPC code, item name and quantity are required', '', 'warning'); return; }
      var tr = addDvRow({ npc: npc, desc: desc, batch: f.batch.value.trim(), expiry: f.expiry.value, requested: 0, delivered: qty }, false);
      UI.closeModal(ov);
      tr.classList.add('flash'); tr.scrollIntoView({ block: 'nearest' });
      var a = tr.querySelector('.dvAcc'); a.focus(); a.select();
    });
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov);
  }

  function hideDvDone() { var d = el('dvDone'); if (d) d.classList.add('hidden'); }
  function resetDelivery() {
    hideDvDone();
    dvOrder = null;
    el('dvOrder').value = ''; el('dvDeliveryId').value = ''; el('dvNotes').value = ''; el('dvOrderInfo').classList.add('hidden');
    el('dvDate').value = global.H ? H.today() : '';
    clearDvLines(); updateDvTotals();
    loadDeliveryPOs();
    el('dvOrder').focus();
  }

  /* Turns the server's {applied:[...], skipped:[...], alreadyApplied} into the one line shown
     next to "Delivery confirmed" - the confirmation itself always went through by this point,
     this is only reporting what happened to the stock ledger, good or incomplete. */
  function stockApplyMessage(ls) {
    if (!ls) return ' Record the accepted stock under Manual entry.';
    if (ls.alreadyApplied) return ' Stock for this delivery was already applied earlier - nothing more to do.';
    var applied = ls.applied || [], skipped = ls.skipped || [];
    if (applied.length && !skipped.length) {
      return ' Stock updated automatically for ' + applied.length + ' item(s) - no manual entry needed.';
    }
    if (applied.length && skipped.length) {
      var codes = skipped.map(function (s) { return s.npc_code; }).slice(0, 3).join(', ') + (skipped.length > 3 ? ', ...' : '');
      return ' Stock updated automatically for ' + applied.length + ' item(s); ' + skipped.length + ' still need manual entry (' + codes + ').';
    }
    if (skipped.length) {
      return ' Nothing was applied automatically - enter all ' + skipped.length + ' accepted item(s) under Manual entry (' + (skipped[0].reason || '') + (skipped.length > 1 ? ', among other reasons' : '') + ').';
    }
    return ' Record the accepted stock under Manual entry.';
  }

  function submitDelivery() {
    if (!dvBuilt) return;
    var orderNo = el('dvOrder').value, deliveryId = el('dvDeliveryId').value.trim(), customer = el('dvCustomer').value.trim(), date = el('dvDate').value;
    var name = el('dvName').textContent.trim(), role = el('dvRole').textContent.trim(), phone = el('dvPhone').value.trim();
    if (!orderNo) { toast('Select the purchase order', '', 'warning'); return; }
    if (!deliveryId) { toast('Delivery ID is missing', 'Reselect the order to load it from RMS, or type it.', 'warning'); el('dvDeliveryId').focus(); return; }
    if (!customer || !date || !name || name === '-') { toast('Sign-off details are incomplete', '', 'warning'); return; }
    if (!phone) { toast('Enter a contact phone', '', 'warning'); el('dvPhone').focus(); return; }
    if (!RMS.token()) { toast('Not connected to RMS', 'Connect (top right) before submitting.', 'warning'); return; }

    var bad = null, items = [];
    document.querySelectorAll('#dvTable tr.dv-row').forEach(function (tr) {
      if (bad) return;
      var npc = tr.querySelector('.dvNpc').value.trim(); if (!npc) return;
      var no = tr.querySelector('.po-no').textContent.trim();
      var d = parseInt(tr.querySelector('.dvDel').value, 10) || 0, a = parseInt(tr.querySelector('.dvAcc').value, 10) || 0, r = parseInt(tr.querySelector('.dvRej').value, 10) || 0;
      var reason = tr.querySelector('.dvReason').value, notes = tr.querySelector('.dvNotes').value.trim();
      if (r > 0 && (!reason || !notes)) { bad = 'Line ' + no + ': set the reason for the rejected quantity.'; return; }
      var item = { itemNo: no, npcCode: npc, batch: tr.querySelector('.dvBatch').value.trim() || null, deliveredQuantity: d, acceptedQuantity: a, rejectedQuantity: r, expiryDate: tr.querySelector('.dvExp').value || null, notes: notes || null };
      if (r > 0) item.rejection = { reasonCode: reason };
      items.push(item);
    });
    if (bad) { toast('Check the lines', bad, 'warning'); return; }
    if (!items.length) { toast('No lines to confirm', '', 'warning'); return; }

    var signedAt = new Date().toISOString();
    try { localStorage.setItem('rms_contact_phone', phone); } catch (e) {}
    var payload = { deliveryId: deliveryId, orderNo: orderNo, customerCode: customer, deliveryDate: date, deliveryTimestamp: signedAt, items: items,
      signoff: { receivedByName: name, receivedByRole: role, contactPhone: phone, signedAt: signedAt }, overallNotes: el('dvNotes').value.trim() || null };

    var accepted = items.reduce(function (s, i) { return s + i.acceptedQuantity; }, 0), rejected = items.reduce(function (s, i) { return s + i.rejectedQuantity; }, 0);
    UI.confirm({ title: 'Confirm delivery for ' + orderNo + '?', text: items.length + ' line(s) · ' + fmt(accepted) + ' accepted' + (rejected ? ', ' + fmt(rejected) + ' rejected' : '') + '. This is sent to RMS and the order is marked delivered.', ok: 'Submit' }).then(function (yes) {
      if (!yes) return;
      var btn = el('dvSubmit'); btn.disabled = true; btn.classList.add('loading');
      RMS.authFetch('api_delivery_confirmation_proxy.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
        .then(function (resp) { return resp.text().catch(function () { return ''; }).then(function (b) { return { status: resp.status, body: b }; }); })
        .then(function (r) {
          btn.classList.remove('loading');
          if (r.status === 200) {
            var parsed = null; try { parsed = JSON.parse(r.body); } catch (e) { parsed = null; }
            var stockMsg = stockApplyMessage(parsed && parsed.localStock);
            RMS.fetch('update_po_status.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ order_number: orderNo, status: 'delivered' }) })
              .then(function (x) { return x.json(); }).catch(function () { return null; })
              .then(function (po) {
                ordLoaded = false;
                el('dvDoneTitle').textContent = 'Delivery ' + (deliveryId || '') + ' confirmed';
                el('dvDoneText').textContent = ' ' + orderNo + ' · ' + fmt(accepted) + ' accepted' + (rejected ? ', ' + fmt(rejected) + ' rejected' : '') + (po && po.success ? ' · order marked delivered.' : ' · sent to RMS (status update pending).') + stockMsg;
                el('dvDone').classList.remove('hidden');
                dvOrder = null; el('dvOrder').value = ''; el('dvDeliveryId').value = ''; el('dvNotes').value = ''; el('dvOrderInfo').classList.add('hidden');
                clearDvLines(); loadDeliveryPOs();
                window.scrollTo({ top: 0, behavior: 'smooth' });
              });
          } else if (r.status === 401) { btn.disabled = false; renderConn(); toast('RMS session expired', 'Reconnect and submit again.', 'warning'); }
          else { btn.disabled = false; toast('Not accepted by RMS', r.body || ('Unexpected response: ' + r.status), 'danger'); }
        })
        .catch(function (e) { btn.disabled = false; btn.classList.remove('loading'); if (e && e.code === 'no-token') toast('Not connected to RMS', '', 'warning'); else toast('Network error', '', 'danger'); });
    });
  }

  function ensureDelivery() {
    buildDeliveryPanel();
    if (dvInited) { applyPendingDeliver(); return; }
    dvInited = true;
    ensureMeta(function () {
      el('dvCustomer').value = poMeta.facility_id || '';
      el('dvName').textContent = poMeta.user_name || '-';
      var r = poMeta.role || ''; el('dvRole').textContent = r ? r.charAt(0).toUpperCase() + r.slice(1) : '-';
      updateDvTotals();
    });
    loadDeliveryPOs();
  }
  document.addEventListener('click', function (e) { var g = e.target.closest('[data-rms-go]'); if (g) { e.preventDefault(); goToView(g.dataset.rmsGo); } });

  document.addEventListener('DOMContentLoaded', function () {
    var f = el('rcForm'); if (!f) return;
    var order = ['rcProduct', 'received', 'batchno', 'expdate', 'PA'];
    function fieldEl(k) { return k === 'rcProduct' ? el('rcProduct') : f[k]; }
    f.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      var t = e.target; if (!t || t.tagName !== 'INPUT') return;
      var key = t.id === 'rcProduct' ? 'rcProduct' : t.name;
      var i = order.indexOf(key);
      if (key === 'rcProduct') {
        var wrap = t.closest('.typeahead');
        if (wrap && wrap.classList.contains('open')) {
          setTimeout(function () { if (f.product.value) { f.received.focus(); f.received.select(); } }, 0);
          return;
        }
        e.preventDefault(); if (f.product.value) { f.received.focus(); f.received.select(); } return;
      }
      if (i === -1) { if (t.name === 'date' || t.name === 'from') { e.preventDefault(); el('rcProduct').focus(); } return; }
      if (i < order.length - 1) { e.preventDefault(); var n = fieldEl(order[i + 1]); n.focus(); if (n.select) n.select(); }

    });

    el('rcProduct').addEventListener('blur', function () { setTimeout(function () { if (f.product.value && document.activeElement === document.body) { f.received.focus(); } }, 160); });

    var supList = [];
    function fillSupplierList() {
      var dl = el('rcSuppliers'); if (!dl) return;
      var seen = {}, opts = [];
      supList.forEach(function (sp) { if (!seen[sp.name.toLowerCase()]) { seen[sp.name.toLowerCase()] = 1; opts.push(sp.name); } });

      Array.prototype.forEach.call(dl.querySelectorAll('option'), function (o) { var v = o.value.trim(); if (v && !seen[v.toLowerCase()]) { seen[v.toLowerCase()] = 1; opts.push(v); } });
      opts.sort(function (a, b) { return a.localeCompare(b); });
      dl.innerHTML = opts.map(function (n) { return '<option value="' + esc(n) + '">'; }).join('');
    }
    function loadSuppliers() { Api.get('suppliers', {}, { silent: true }).then(function (r) { if (r.ok) { supList = r.data || []; fillSupplierList(); } }); }
    f.from.addEventListener('focus', fillSupplierList);
    document.addEventListener('page:show', function (e) { if (e.detail && e.detail.page === 'Receive' && !supList.length) loadSuppliers(); });
    if (!global.Nav || Nav.current() === 'Receive') loadSuppliers();
    f.addEventListener('click', function (e) {
      var b = e.target.closest('[data-rc-act="new-supplier"]'); if (!b || b.disabled) return;
      openSupplierModal(f.from.value.trim());
    });
    function openSupplierModal(prefill) {
      var ov = document.createElement('div'); ov.className = 'modal-overlay'; ov.setAttribute('data-static', '');
      ov.innerHTML =
        '<div class="modal sm"><div class="modal-header plain">' +
          '<div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="stock" style="width:24px;height:24px"></span></div>' +
          '<div class="hd-body"><h2>New supplier</h2><div class="pat-sub">Registered once, then picked from the list on every delivery.</div></div>' +
          '<button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
        '<form id="spForm" autocomplete="off"><div class="modal-body"><div class="modal-content"><div class="form-grid cols-2">' +
          '<div class="field span-2"><label>Supplier name <span class="req">*</span></label><input name="name" required value="' + esc(prefill || '') + '" placeholder="e.g. Rwanda Medical Supply"><div class="error"></div></div>' +
          '<div class="field"><label>Phone</label><input name="phone" type="tel" placeholder="+2507..."></div>' +
          '<div class="field"><label>Contact person</label><input name="contact"></div>' +
          '<div class="field span-2"><label>Notes</label><input name="notes" placeholder="Address, account number, delivery days..."></div>' +
        '</div></div></div>' +
        '<div class="modal-footer"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn btn-primary"><span class="h-icon" data-icon="save"></span> Save supplier</button></div></form></div>';
      document.body.appendChild(ov);
      if (global.Icons) Icons.hydrate(ov);
      ov.querySelector('#spForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var fm = e.target, body = { name: fm.name.value.trim(), phone: fm.phone.value.trim(), contact: fm.contact.value.trim(), notes: fm.notes.value.trim() };
        if (!body.name) { toast('Enter the supplier name', '', 'warning'); fm.name.focus(); return; }
        var btn = fm.querySelector('[type=submit]'); btn.disabled = true; btn.classList.add('loading');
        Api.post('suppliers', body, { action: 'add' }).then(function (r) {
          btn.disabled = false; btn.classList.remove('loading');
          if (!r.ok) {
            if (r.code === 'duplicate' && r.existing) { toast('Already registered', r.existing.name + ' is in the list - using it.', 'warning'); f.from.value = r.existing.name; UI.closeModal(ov); el('rcProduct').focus(); return; }
            toast('Not saved', r.error || '', 'danger'); return;
          }
          supList.push(r.data); fillSupplierList();
          f.from.value = r.data.name;
          toast('Supplier saved', r.data.name, 'success');
          UI.closeModal(ov);
          el('rcProduct').focus();
        });
      });
      ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
      UI.openModal(ov);
      setTimeout(function () { var n = ov.querySelector('input[name=name]'); if (n) { n.focus(); n.select(); } }, 40);
    }

    var tb = document.querySelector('#rcTable tbody'); if (!tb) return;
    function summarise() {
      var rows = Array.prototype.filter.call(tb.querySelectorAll('tr'), function (tr) { return tr.children.length >= 7; });
      var units = 0, sup = {};
      rows.forEach(function (tr) {
        units += parseInt(String(tr.children[4].textContent).replace(/[^\d]/g, ''), 10) || 0;
        var s = tr.children[1].textContent.trim(); if (s) sup[s] = (sup[s] || 0) + 1;
      });
      var day = el('rcDay') ? el('rcDay').value : '';
      if (el('rcSumDay')) el('rcSumDay').textContent = day ? fdate(day) : '-';
      if (el('rcSumLines')) el('rcSumLines').textContent = fmt(rows.length);
      if (el('rcSumUnits')) el('rcSumUnits').textContent = fmt(units);
      var names = Object.keys(sup);
      if (el('rcSumSup')) el('rcSumSup').textContent = names.length ? names.join(', ') : '-';
      if (el('rcDaySub')) el('rcDaySub').textContent = rows.length ? rows.length + ' line' + (rows.length === 1 ? '' : 's') + ' · ' + fmt(units) + ' units' : 'Nothing received on this day yet';
    }
    new MutationObserver(summarise).observe(tb, { childList: true });
    if (el('rcDay')) el('rcDay').addEventListener('change', function () { setTimeout(summarise, 50); });
    summarise();
  });

  var syBuilt = false, syInited = false, syMode = 'consumption';
  var syRows = [], syTable = null, syFilter = 'all';
  var stRows = [], stTable = null, stFilter = 'all';
  var mpRows = [], mpTable = null, mpFilter = 'all';
  var hiRows = [], hiTable = null, syLast = {};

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
            '<div class="panel">' +
              '<div class="panel-header"><h2>Lines</h2><span class="sub" id="syLinesSub"></span>' +
                '<div class="status-tabs ml-auto" data-tabs="syFilter" id="syTabs">' +
                  '<div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-sy-all">0</span></div>' +
                  '<div class="status-tab" data-value="moved">Dispensed <span class="pill-count" id="pc-sy-mv">0</span></div>' +
                  '<div class="status-tab success" data-value="mapped">Ready <span class="pill-count" id="pc-sy-map">0</span></div>' +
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

          '<div class="sy-pane hidden" id="syPane-stock">' +
            '<div class="panel">' +
              '<div class="panel-header"><h2>Stock on hand</h2><span class="sub" id="stSub">As of today · store balance + distribution counter</span>' +
                '<div class="status-tabs ml-auto" data-tabs="stFilter" id="stTabs">' +
                  '<div class="status-tab active" data-value="all">All <span class="pill-count" id="pc-st-all">0</span></div>' +
                  '<div class="status-tab success" data-value="mapped">Ready <span class="pill-count" id="pc-st-map">0</span></div>' +
                  '<div class="status-tab warning" data-value="unmapped">Unmapped <span class="pill-count" id="pc-st-un">0</span></div>' +
                '</div>' +
                '<button class="btn small" data-sy-act="stock-refresh"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>' +
              '<div class="toolbar"><div class="search"><span class="h-icon" data-icon="search"></span><input id="stSearch" placeholder="Search medicine or code"><button class="clear" aria-label="Clear">×</button></div></div>' +
              '<div class="po-lines" id="stTableWrap"><table class="tbl compact" id="stTable"><thead><tr>' +
                '<th data-sort="description" class="sortable">Medicine <span class="h-icon" data-icon="sort"></span></th><th>RMS product</th>' +
                '<th class="num">Store</th><th class="num">Counter</th><th class="num" data-sort="closing">On hand <span class="h-icon" data-icon="sort"></span></th><th>Last batch / expiry</th>' +
              '</tr></thead><tbody></tbody></table></div>' +
              '<div class="pagination" id="stPager"></div>' +
            '</div>' +
          '</div>' +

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

        '<aside>' +
          '<div class="insight sy-auto" id="syCardAuto"><h3><span class="h-icon" data-icon="refresh"></span> Automatic sync <span class="badge b-neutral" id="auBadge"><span class="dot"></span>...</span></h3>' +
            '<div class="progress-row"><span>Last run</span><b id="auLast">-</b></div>' +
            '<div class="progress-row"><span>Result</span><b id="auResult">-</b></div>' +
            '<div class="progress-row"><span>Consumption reported through</span><b id="auThrough">-</b></div>' +
            '<div class="progress-row"><span>Stock snapshot</span><b id="auStock">-</b></div>' +
            '<div class="flex mt-3" style="gap:8px;flex-wrap:wrap"><button class="btn btn-primary small" data-sy-act="auto-run" id="auRun"><span class="h-icon" data-icon="send"></span> Run now</button><button class="btn small" data-sy-act="auto-toggle" id="auToggle">Switch off</button><button class="btn small" data-sy-act="auto-runs">Runs</button></div>' +
            '<div class="muted small mt-2" id="auNote">Sends each finished day\'s consumption and a stock snapshot whenever something changed.</div>' +
          '</div>' +
          '<div class="insight mt-3" id="syCardConsumption"><h3><span class="h-icon" data-icon="activity"></span> Consumption report</h3>' +
            '<div class="progress-row"><span>Period</span><b id="syPeriod">-</b></div>' +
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
            '<div class="muted small mt-2" id="stNote">Loading...</div>' +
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
          '<div class="insight mt-3 rms-conn-card"><h3><span class="h-icon" data-icon="info"></span> Connection</h3>' +
            '<img class="rms-logo" src="../assets/images/rms-logo.png?v=1" alt="Rwanda Medical Supply" width="128" height="42">' +
            '<div class="progress-row"><span>Facility (FOSAID)</span><b class="mono" id="syFacility">-</b></div>' +
            '<div class="progress-row"><span>Source system</span><b id="sySource">-</b></div>' +
            '<div class="progress-row"><span>Environment</span><b id="syEnv">-</b></div>' +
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
        else if (a === 'auto-run') runAutoSync();
        else if (a === 'auto-toggle') toggleAutoSync();
        else if (a === 'auto-runs') openRunsModal();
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
    el('stTabs').addEventListener('tab:change', function (e) { stFilter = e.detail.value; applyStFilter(); });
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
        { key: 'batch', render: function (r) { return r.batch ? '<span class="mono">' + esc(r.batch) + '</span>' + (r.expiry ? ' · ' + esc(fdate(r.expiry)) : '') : '<span class="muted">-</span>'; } }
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
    if (r.facility_id !== undefined) el('syFacility').textContent = r.facility_id || '-';
    if (r.source_system) el('sySource').textContent = r.source_system;
    if (r.environment) el('syEnv').textContent = r.environment;
  }
  function setTxt(id, v) { var x = el(id); if (x) x.textContent = v; }
  function refreshSyncStats() {
    var mapped = 0, un = 0, cons = 0, moved = 0;
    syRows.forEach(function (r) { if (r.npc_code) mapped++; else un++; cons += r.consumed; if (r.consumed) moved++; });
    setTxt('pc-sy-all', syRows.length); setTxt('pc-sy-mv', moved); setTxt('pc-sy-map', mapped); setTxt('pc-sy-un', un);
    setTxt('syToSend', fmt(mapped)); setTxt('syUnits', fmt(cons));
    var sb = el('sySend'); if (sb) sb.disabled = !mapped;
    setTxt('syNote', !syRows.length ? 'Nothing to report for this period.' : (un ? un + ' unmapped medicine' + (un === 1 ? '' : 's') + ' will be left out.' : 'All medicines are mapped.'));
    setTxt('syLinesSub', syRows.length ? syRows.length + ' medicines · ' + fmt(cons) + ' units dispensed' : '');
    setViewCount('syCntUnmapped', un);
  }
  function applySyFilter() {
    if (!syTable) return;
    syTable.setRows(syRows.filter(function (r) { return syFilter === 'unmapped' ? !r.npc_code : syFilter === 'mapped' ? !!r.npc_code : syFilter === 'moved' ? r.consumed > 0 : true; }));
  }

  function loadStockLevels() {
    var today = isoDay(new Date());
    Api.get('rms_consumption', { action: 'preview', from: today, to: today }).then(function (r) {
      if (!r.ok) { toast('Could not read stock levels', r.error || '', 'danger'); return; }
      stRows = (r.data || []).filter(function (x) { return x.closing > 0; }); applyMeta(r);
      var mapped = 0, un = 0, units = 0, store = 0, counter = 0;
      stRows.forEach(function (x) { if (x.npc_code) mapped++; else un++; units += x.closing; store += x.store_close; counter += x.counter_close; });
      setTxt('pc-st-all', stRows.length); setTxt('pc-st-map', mapped); setTxt('pc-st-un', un);
      setTxt('stAsOf', fdate(today)); setTxt('stToSend', fmt(mapped)); setTxt('stUnits', fmt(units));
      var sb = el('stSend'); if (sb) sb.disabled = !mapped;
      setTxt('stNote', !stRows.length ? 'Nothing in stock.' : (un ? un + ' unmapped medicine' + (un === 1 ? '' : 's') + ' will be left out.' : 'All medicines in stock are mapped.'));
      setTxt('stSub', 'As of ' + fdate(today) + ' · ' + fmt(units) + ' units · ' + fmt(store) + ' store + ' + fmt(counter) + ' counter');
      applyStFilter();
    });
  }
  function applyStFilter() {
    if (!stTable) return;
    stTable.setRows(stRows.filter(function (x) { return stFilter === 'unmapped' ? !x.npc_code : stFilter === 'mapped' ? !!x.npc_code : true; }));
  }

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
        '<div class="field typeahead"><label>Search the RMS catalogue (all programs)</label><input id="mpSearch" placeholder="Name or NPC code..." autocomplete="off"></div>' +
        '<div class="section-title mt-3">Suggestions</div><div id="mpSuggest"><span class="muted small">Looking for matches...</span></div>' +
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
      '<div class="modal-body"><div id="amBody" class="modal-content"><div class="muted small">Scoring the catalogue...</div></div></div>' +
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
            '<td>' + (can ? '<span class="mono">' + esc(p.npc_code) + '</span><div class="small">' + esc(p.npc_name || '') + (p.program ? ' <span class="muted">· ' + esc(p.program) + '</span>' : '') + '</div>' : '<span class="muted">-</span>') + '</td>' +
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
      if (!el('syLastCons')) return;   // panel not built yet - e.g. called from the background autoTick() on page load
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
            lines.map(function (l) { var it = byLine[l.lineId] || {}; var v = l.balanceVariance; return '<tr><td>' + esc(l.lineId) + '</td><td class="mono">' + esc(l.npcCode) + '</td><td>' + esc(it.itemDescription || '') + '</td><td class="num">' + fmt(isStock ? (it.closingBalance || 0) : (it.quantityConsumed || 0)) + '</td><td class="num">' + (it.closingBalance != null ? fmt(it.closingBalance) : '-') + '</td><td class="num">' + (l.expectedClosingBalance != null ? fmt(l.expectedClosingBalance) : '-') + '</td><td class="num ' + (v ? 'text-warning bold' : '') + '">' + (v != null ? fmt(v) : '-') + '</td><td>' + statusBadgeSy(l.status) + (l.message ? '<div class="muted small">' + esc(l.message) + '</div>' : '') + '</td></tr>'; }).join('') +
            '</tbody></table>' : '<div class="muted small">RMS returned no line results.</div>') +
        '</div></div>' +
        '<div class="modal-footer"><div class="left muted small">Submission ' + esc(d.submission_id) + '</div><button class="btn btn-primary" data-close>Close</button></div></div>';
      document.body.appendChild(ov);
      if (global.Icons) Icons.hydrate(ov);
      ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
      UI.openModal(ov, { noFocus: true });
    });
  }

  var auStatus = null;
  function fmtWhen(ts) { if (!ts) return 'never'; var d = new Date(String(ts).replace(' ', 'T')); if (isNaN(d)) return String(ts); var m = Math.round((Date.now() - d) / 60000); if (m < 1) return 'just now'; if (m < 60) return m + ' min ago'; if (m < 48 * 60) return Math.round(m / 60) + ' h ago'; return fdate(String(ts).slice(0, 10)); }
  function renderAuto(st) {
    auStatus = st; if (!el('auBadge')) return;
    var on = !!st.enabled, lr = st.last_run;
    el('auBadge').className = 'badge ' + (on ? (lr && lr.errors > 0 ? 'b-waiting' : 'b-done') : 'b-neutral');
    el('auBadge').innerHTML = '<span class="dot"></span>' + (on ? 'On' : 'Off');
    el('auLast').textContent = lr ? fmtWhen(lr.finished_at || lr.started_at) + (lr.trigger_by === 'scheduler' ? '' : ' (' + (lr.trigger_by === 'page' ? 'from the page' : 'manual') + ')') : 'never';
    el('auResult').innerHTML = lr ? (lr.errors > 0 ? '<span class="text-danger">' + esc(lr.summary) + '</span>' : esc(lr.summary || '-')) : '-';
    el('auThrough').innerHTML = st.cons_through ? esc(fdate(st.cons_through)) + (st.days_pending > 0 ? ' <span class="text-warning">(' + st.days_pending + ' day' + (st.days_pending === 1 ? '' : 's') + ' waiting)</span>' : ' <span class="text-success">(up to date)</span>') : 'not started';
    el('auStock').innerHTML = st.stock_last_at ? esc(fmtWhen(st.stock_last_at)) + (st.stock_changed ? ' <span class="text-warning">(changed since)</span>' : ' <span class="text-success">(current)</span>') : 'never';
    el('auToggle').textContent = on ? 'Switch off' : 'Switch on';
    el('auRun').disabled = !!st.lock && (Date.now() / 1000 - parseInt(st.lock, 10)) < 600;
    el('auNote').textContent = on
      ? (lr && lr.trigger_by === 'scheduler' ? 'A scheduled task also runs the sync daily at 00:00.' : '')
      : 'Switched off: nothing is sent to RMS automatically.';
  }
  function loadAutoStatus() { return Api.get('rms_consumption', { action: 'auto_status' }, { silent: true }).then(function (r) { if (r.ok) renderAuto(r.data); return r; }); }
  function runAutoSync() {
    var b = el('auRun'); b.disabled = true; b.classList.add('loading');
    Api.post('rms_consumption', { action: 'auto_run' }).then(function (r) {
      b.disabled = false; b.classList.remove('loading');
      if (!r.ok) { toast('Sync did not run', r.error || '', 'danger'); return; }
      toast(r.data.errors ? 'Sync finished with errors' : 'Sync finished', r.data.summary, r.data.errors ? 'warning' : 'success');
      loadAutoStatus(); loadSyncHistory(); if (syMode === 'stock') loadStockLevels();
    });
  }
  function toggleAutoSync() {
    var on = !(auStatus && auStatus.enabled);
    var go = function () { Api.post('rms_consumption', { action: 'auto_toggle', enabled: on ? 1 : 0 }).then(function (r) { if (!r.ok) { toast('Could not change it', r.error || '', 'danger'); return; } toast(r.message || '', '', on ? 'success' : 'warning'); loadAutoStatus(); }); };
    if (on) go(); else UI.confirm({ title: 'Switch automatic sync off?', text: 'RMS will stop receiving daily consumption and stock levels until it is switched on again.', ok: 'Switch off' }).then(function (yes) { if (yes) go(); });
  }
  function openRunsModal() {
    var runs = (auStatus && auStatus.runs) || [], lr = auStatus && auStatus.last_run;
    var ov = document.createElement('div'); ov.className = 'modal-overlay';
    ov.innerHTML =
      '<div class="modal md"><div class="modal-header plain"><div class="hd-body"><h2>Automatic sync runs</h2><div class="pat-sub">Every run and what it decided to send.</div></div><button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button></div>' +
      '<div class="modal-body"><div class="modal-content">' +
        (lr && lr.actions && lr.actions.length ? '<div class="section-title">Last run - ' + esc(lr.summary || '') + '</div><table class="lab-table"><thead><tr><th>What</th><th>Day</th><th>Result</th><th>Details</th></tr></thead><tbody>' +
          lr.actions.map(function (a) { return '<tr><td>' + esc(a.kind) + '</td><td>' + esc(a.day || '') + '</td><td>' + esc(a.result) + (a.status ? ' · ' + esc(a.status) : '') + '</td><td class="small">' + esc((a.reference ? a.reference + ' · ' : '') + (a.lines ? a.lines + ' lines · ' : '') + (a.message || '')) + '</td></tr>'; }).join('') + '</tbody></table>' : '<div class="muted small">No run yet.</div>') +
        '<div class="section-title mt-3">Recent runs</div>' +
        (runs.length ? '<table class="lab-table"><thead><tr><th>Started</th><th>Trigger</th><th class="num">Sent</th><th class="num">Errors</th><th>Summary</th></tr></thead><tbody>' +
          runs.map(function (r) { return '<tr><td>' + esc(String(r.started_at).slice(0, 16)) + '</td><td>' + esc(r.trigger_by) + '</td><td class="num">' + r.sent + '</td><td class="num ' + (r.errors > 0 ? 'text-danger' : '') + '">' + r.errors + '</td><td class="small">' + esc(r.summary || (r.finished_at ? '' : 'running...')) + '</td></tr>'; }).join('') + '</tbody></table>' : '<div class="muted small">None.</div>') +
      '</div></div><div class="modal-footer"><button class="btn btn-primary" data-close>Close</button></div></div>';
    document.body.appendChild(ov);
    if (global.Icons) Icons.hydrate(ov);
    ov.addEventListener('modal:close', function () { setTimeout(function () { if (ov.parentNode) ov.remove(); }, 220); });
    UI.openModal(ov, { noFocus: true });
  }
  var ticked = false;

  function autoTick() {
    if (ticked) return; ticked = true;
    Api.get('rms_consumption', { action: 'auto_tick' }, { silent: true }).then(function (r) {
      if (r.ok && r.data && r.data.ran) { toast('RMS sync ran', r.data.summary || '', r.data.errors ? 'warning' : 'success'); loadAutoStatus(); loadSyncHistory(); }
    }).catch(function () {});
  }

  function ensureSync() {
    buildSyncPanel();
    if (syInited) return; syInited = true;
    loadSyncHistory();
    loadMappings();
    loadSyncPreview();
    loadAutoStatus().then(autoTick);
    var m = recall('sync-mode');
    if (m && m !== 'consumption') { var t = document.querySelector('#syModes .seg-tab[data-value="' + m + '"]'); if (t && global.UI) UI.activateTab(t); }
  }

  function switchPanes(groupId, prefix, value) {
    var group = el(groupId); if (!group) return;
    var panes = document.querySelectorAll('[id^="' + prefix + '"]');
    panes.forEach(function (p) { p.classList.toggle('hidden', p.id !== prefix + value); });
  }

  function remember(k, v) { try { localStorage.setItem('rc:' + k, v); } catch (e) {} }
  function recall(k) { try { return localStorage.getItem('rc:' + k); } catch (e) { return null; } }

  function wireTabs() {
    var src = el('rcSourceTabs');
    if (src) src.addEventListener('tab:change', function (e) {
      var v = e.detail.value;
      switchPanes('rcSourceTabs', 'rcPane-', v);
      var tb = el('rmsToolbar'); if (tb) tb.classList.toggle('hidden', v !== 'rms');
      remember('source', v);
      if (v === 'rms') { renderConn(); ensureOrders(); RMS.autoConnect(); autoTick(); }
    });
    var rv = el('rmsViewTabs');
    if (rv) rv.addEventListener('tab:change', function (e) {
      var v = e.detail.value;
      switchPanes('rmsViewTabs', 'rmsView-', v);
      remember('view', v);
      if (v === 'orders') ensureOrders();
      if (v === 'po') ensurePO();
      if (v === 'delivery') ensureDelivery();
      if (v === 'sync') ensureSync();
      document.dispatchEvent(new CustomEvent('rms:view', { detail: { view: v } }));
    });
  }

  var inited = false;
  function init() {
    if (inited) return; inited = true;
    wireTabs();
    wireConn();
    renderConn();
    /* 2026-09-28: run the daily RMS catch-up check once per page load, regardless of which tab is
       open - previously this only fired when someone opened Receive > RMS > Sync, so a day nobody
       visited that specific tab meant no automatic sync at all. auto_tick is self-throttled server
       side (see rms_auto_tick() in _rms_sync_lib.php), so calling it unconditionally here is safe. */
    autoTick();
  }

  var restored = false;
  function restoreOnce() {
    if (restored) return; restored = true;
    var v = recall('view'), s = recall('source');
    if (s !== 'rms') return;
    if (v && v !== 'orders') {
      var vt = document.querySelector('#rmsViewTabs .seg-tab[data-value="' + v + '"]');
      if (vt) { vt.parentElement.querySelectorAll('.seg-tab').forEach(function (t) { t.classList.toggle('active', t === vt); }); switchPanes('rmsViewTabs', 'rmsView-', v); }
    }
    var st = document.querySelector('#rcSourceTabs .seg-tab[data-value="rms"]');
    if (st && global.UI) UI.activateTab(st);
    if (v === 'po') ensurePO(); else if (v === 'delivery') ensureDelivery(); else if (v === 'sync') ensureSync();
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-rms-jump]'); if (!a) return;
    e.preventDefault(); remember('source', 'rms'); restored = false;
    if (global.Nav) Nav.show('Receive'); else location.hash = '#Receive';
    var st = document.querySelector('#rcSourceTabs .seg-tab[data-value="rms"]'); if (st && global.UI) UI.activateTab(st);
  });
  document.addEventListener('DOMContentLoaded', init);

  document.addEventListener('page:show', function (e) {
    if (e.detail && e.detail.page === 'Receive') { init(); renderConn(); restoreOnce(); }
  });
})(window);
