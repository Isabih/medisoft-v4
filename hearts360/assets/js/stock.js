/* =============================================================================
   stock.js — Stock Visibility page (live data)
   -----------------------------------------------------------------------------
   Replaces the previously hard-coded inventory register with LIVE figures from:
     • api/medication-stock.php           → NCD medicines        (type "medicine")
     • api/consumables.php?categories=...  → lab reagents/sampling (type "lab")

   It renders the inventory table, KPI tiles, priority-risk alerts and the header
   chips from the merged dataset, then hands off to the existing settings.js
   filter helpers (refreshStockRequests / refreshStockTable) for the Request
   column and the search/status/type filters.

   on_hand, minimum (reorder_level), batch and expiry are always LIVE from the
   ledger. The per-item PLANNING factors below (HEARTS daily factor / average
   monthly consumption / pack) are clinical/forecast constants that mirror the
   Medications formulary; they only drive the read-only "Request Qty" column.
   ----------------------------------------------------------------------------- */
(function () {
  'use strict';

  // --- Clinical planning constants (mirror the Medications formulary) --------
  // HEARTS HTN medicines forecast from registered patients (factor = average
  // tablets per patient per day). Everything else forecasts from average monthly
  // consumption (amc). Keyed by catalog CODE so it survives display-name edits.
  var PLAN = {
    AMLO:         { factor: 1.40 },          // Amlodipine 5 mg
    LISI:         { factor: 0.13 },          // Lisinopril
    LOSA:         { factor: 0.13 },          // Losartan
    HCTZ:         { factor: 0.05 },          // Hydrochlorothiazide
    METF:         { amc: 12000 },            // Metformin
    GLIB:         { amc: 12000 },            // Glibenclamide
    ATOR:         { amc: 80 },               // Atorvastatin
    ASPI:         { amc: 150 },              // Aspirin
    INSU:         { amc: 10,  pack: 10 },    // Insulin NPH (vials)
    'HBA1C-KIT':  { amc: 8,   pack: 10 },    // HbA1c reagent kit
    'GLUC-STRIP': { amc: 60,  pack: 50 },    // Glucose test strip
    LANCET:       { amc: 60,  pack: 50 },    // Lancet
    TUBE:         { amc: 80,  pack: 50 },    // Blood collection tube
    'URINE-CUP':  { amc: 40,  pack: 30 }     // Urine container
  };
  var DEFAULT_BUFFER = 1.25;   // 25% safety buffer for consumption forecast
  var EXPIRY_SOON_DAYS = 90;   // "expiring" window for KPI + alerts
  var LAB_CATEGORIES = ['reagent', 'sampling'];

  var STATUS_LABEL = { ok: 'Healthy', low: 'Low', critical: 'Critical', out: 'Out', unknown: 'Unknown' };

  // ---------------------------------------------------------------- helpers ---
  function planFor(code) { return (code && PLAN[code]) ? PLAN[code] : {}; }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
  function ym(d) { return d ? String(d).slice(0, 7) : '—'; }

  function daysUntil(dateStr) {
    if (!dateStr) return Infinity;
    var d = new Date(dateStr);
    if (isNaN(d.getTime())) return Infinity;
    return Math.ceil((d.getTime() - Date.now()) / 86400000);
  }
  function isExpiringSoon(item) {
    if (!item.expiry) return false;
    var d = daysUntil(item.expiry);
    return d <= EXPIRY_SOON_DAYS; // includes already-expired (negative)
  }

  // Map backend status + on_hand to the page's status vocabulary (adds "out").
  function pageStatus(onHand, backendStatus) {
    if (onHand <= 0) return 'out';
    if (backendStatus === 'critical') return 'critical';
    if (backendStatus === 'low') return 'low';
    if (backendStatus === 'healthy') return 'ok';
    return 'ok'; // "unknown" (no reorder level) but in stock
  }

  // ------------------------------------------------------------ normalise ---
  function normMed(r) {
    var onHand = Number(r.on_hand || 0);
    var min = (r.reorder_level != null && r.reorder_level !== '') ? Number(r.reorder_level) : null;
    var p = planFor(r.code);
    var item = {
      type: 'medicine',
      code: r.code || '',
      name: r.medication_name || 'Medicine',
      onHand: onHand,
      min: min,
      status: pageStatus(onHand, r.status),
      batch: r.batch_no || '',
      expiry: r.expiry_date || '',
      pack: Number(p.pack || r.pack_size || 1) || 1,
      factor: p.factor || null,
      amc: p.amc || null,
      unit: ''
    };
    item.meta = item.factor
      ? 'HTN · HEARTS · factor ' + item.factor.toFixed(2) + '/day'
      : (item.amc ? 'Medicine · AMC ~' + fmt(item.amc) + '/month' : 'Medicine');
    return item;
  }

  function normLab(r) {
    var onHand = Number(r.on_hand || 0);
    var min = (r.reorder_level != null && r.reorder_level !== '') ? Number(r.reorder_level) : null;
    var p = planFor(r.code);
    var unit = r.unit || 'unit';
    var item = {
      type: 'lab',
      code: r.code || '',
      name: r.consumable_name || 'Lab item',
      onHand: onHand,
      min: min,
      status: pageStatus(onHand, r.status),
      batch: '',          // consumable ledger does not carry batch/expiry
      expiry: '',
      pack: Number(p.pack || 10) || 10,
      factor: null,
      amc: p.amc || null,
      unit: unit
    };
    item.meta = 'Lab · ' + unit + (item.amc ? ' · AMC ~' + fmt(item.amc) + '/month' : '');
    return item;
  }

  // -------------------------------------------------------------- rendering ---
  function coverageCell(item, patients) {
    if (item.factor) {
      var dailyUse = patients * item.factor;
      var days = dailyUse > 0 ? Math.round(item.onHand / dailyUse) : 0;
      var cls = item.status === 'ok' ? 'good' : (item.status === 'low' ? 'warn' : 'bad');
      return '<div class="stock-coverage-compact ' + cls + '"><b>' + fmt(days) + ' days</b><span>coverage</span></div>';
    }
    if (item.min && item.min > 0) {
      var ratio = item.onHand / item.min;
      if (ratio >= 1) {
        return '<div class="stock-coverage-compact good"><b>' + ratio.toFixed(1) + '×</b><span>above min</span></div>';
      }
      var c = ratio <= 0.5 ? 'bad' : 'warn';
      return '<div class="stock-coverage-compact ' + c + '"><b>' + Math.round(ratio * 100) + '%</b><span>of min</span></div>';
    }
    return '<div class="stock-coverage-compact"><b>—</b><span>no min</span></div>';
  }

  function rowHtml(item, patients) {
    var search = [item.name, item.meta, item.type, STATUS_LABEL[item.status], item.batch, item.code]
      .filter(Boolean).join(' ').toLowerCase();
    var minTxt = (item.min != null) ? 'min ' + fmt(item.min) : 'no min';
    var attrs =
      ' data-search="' + esc(search) + '"' +
      ' data-status="' + item.status + '"' +
      ' data-type="' + item.type + '"' +
      ' data-available="' + item.onHand + '"' +
      ' data-pack="' + item.pack + '"' +
      (item.factor ? ' data-factor="' + item.factor + '"' : '') +
      (item.amc ? ' data-monthly-consumption="' + item.amc + '" data-buffer="' + DEFAULT_BUFFER + '"' : '');
    return '<tr' + attrs + '>' +
      '<td><div class="stock-item-title">' + esc(item.name) + '</div>' +
          '<div class="stock-item-meta">' + esc(item.meta) + '</div></td>' +
      '<td><span class="stock-pill ' + item.status + '">' + STATUS_LABEL[item.status] + '</span></td>' +
      '<td><b>' + fmt(item.onHand) + '</b><span class="stock-cell-muted">' + minTxt + '</span></td>' +
      '<td>' + coverageCell(item, patients) + '</td>' +
      '<td>' + (item.batch ? esc(item.batch) : '—') + ' · ' + esc(ym(item.expiry)) + '</td>' +
      '<td class="stock-request-cell" data-request-cell>—</td>' +
      '</tr>';
  }

  function renderRows(body, items, patients) {
    body.innerHTML = items.map(function (it) { return rowHtml(it, patients); }).join('');
  }

  function renderKpis(items) {
    var k = { tracked: items.length, ok: 0, low: 0, critOut: 0, expiring: 0 };
    items.forEach(function (it) {
      if (it.status === 'ok') k.ok++;
      else if (it.status === 'low') k.low++;
      else if (it.status === 'critical' || it.status === 'out') k.critOut++;
      if (isExpiringSoon(it)) k.expiring++;
    });
    setText('stock-kpi-tracked', k.tracked);
    setText('stock-kpi-healthy', k.ok);
    setText('stock-kpi-low', k.low);
    setText('stock-kpi-critical', k.critOut);
    setText('stock-kpi-expiring', k.expiring);
    return k;
  }

  function renderHeader(k) {
    var sync = document.getElementById('stock-sync-chip');
    if (sync) {
      var now = new Date();
      sync.textContent = 'Last sync: ' + now.toLocaleString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
      });
    }
    var crit = document.getElementById('stock-critical-chip');
    if (crit) {
      crit.textContent = k.critOut + ' critical / out';
      crit.classList.toggle('danger', k.critOut > 0);
    }
  }

  function renderAlerts(items) {
    var urgent = items.filter(function (it) { return it.status === 'out' || it.status === 'critical'; });
    var expiring = items.filter(isExpiringSoon);

    // Severity order: out → critical (lowest coverage first) → soonest expiry.
    var sevRank = { out: 0, critical: 1 };
    urgent.sort(function (a, b) {
      if (sevRank[a.status] !== sevRank[b.status]) return sevRank[a.status] - sevRank[b.status];
      var ra = a.min ? a.onHand / a.min : 0, rb = b.min ? b.onHand / b.min : 0;
      return ra - rb;
    });
    expiring.sort(function (a, b) { return daysUntil(a.expiry) - daysUntil(b.expiry); });

    var alerts = [];
    urgent.slice(0, 3).forEach(function (it) {
      var detail = it.status === 'out'
        ? 'Out of stock · review alternatives before dispensing'
        : fmt(it.onHand) + (it.unit ? ' ' + it.unit : '') + ' on hand vs minimum ' + fmt(it.min || 0);
      alerts.push({ cls: 'danger', ico: '!', name: it.name, detail: detail,
                    tag: it.status === 'out' ? 'Immediate' : 'Critical', tagCls: '' });
    });
    expiring.slice(0, 2).forEach(function (it) {
      var d = daysUntil(it.expiry);
      var detail = (d < 0 ? 'Expired ' : 'Expires ') + ym(it.expiry) +
                   (d >= 0 ? ' · ' + d + ' day' + (d === 1 ? '' : 's') + ' left' : '');
      alerts.push({ cls: 'warn', ico: '△', name: it.name, detail: detail,
                    tag: 'Expiry watch', tagCls: ' warn' });
    });

    var list = document.getElementById('stock-alert-list');
    if (list) {
      list.innerHTML = alerts.length
        ? alerts.map(function (a) {
            return '<div class="stock-alert ' + a.cls + '"><div class="ico">' + a.ico + '</div>' +
              '<div class="copy"><b>' + esc(a.name) + '</b><span>' + esc(a.detail) + '</span></div>' +
              '<div class="stock-risk-tag' + a.tagCls + '">' + esc(a.tag) + '</div></div>';
          }).join('')
        : '<div class="stock-alert ok"><div class="ico">✓</div><div class="copy"><b>No priority stock risks</b>' +
          '<span>All tracked items are above minimum and none expire within ' + EXPIRY_SOON_DAYS + ' days.</span></div>' +
          '<div class="stock-risk-tag">Clear</div></div>';
    }

    var summary = document.getElementById('stock-flag-summary');
    if (summary) {
      summary.innerHTML =
        '<span class="flag-summary-pill danger"><b>' + urgent.length + '</b> urgent</span>' +
        '<span class="flag-summary-pill warn"><b>' + expiring.length + '</b> expiry</span>' +
        '<span class="flag-summary-pill info">Read-only</span>';
    }
  }

  function setText(id, val) {
    var el = document.getElementById(id);
    if (el) el.textContent = val;
  }

  // ------------------------------------------------------------- main load ---
  var loading = false;

  function loadStockVisibility() {
    var body = document.getElementById('stock-table-body');
    if (!body || loading) return Promise.resolve();
    loading = true;

    var patients = Number(
      (document.getElementById('stock-planning-strip') || {}).dataset
        ? document.getElementById('stock-planning-strip').dataset.htnPatients
        : 100
    ) || 100;

    var medsP = (typeof fetchMedicationStock === 'function') ? fetchMedicationStock() : Promise.resolve([]);
    var labsP = (typeof fetchConsumableStock === 'function') ? fetchConsumableStock(LAB_CATEGORIES) : Promise.resolve([]);

    return Promise.all([medsP, labsP]).then(function (res) {
      var meds = (res[0] || []).map(normMed);
      var labs = (res[1] || []).map(normLab);

      // Show items the facility actually plans/stocks: a reorder level is set OR
      // there is stock on hand. Hides never-stocked catalog noise.
      var items = meds.concat(labs).filter(function (it) {
        return it.min != null || it.onHand > 0;
      });

      // Medicines first, then labs; within each, worst status first then name.
      var rank = { out: 0, critical: 1, low: 2, ok: 3, unknown: 4 };
      items.sort(function (a, b) {
        if (a.type !== b.type) return a.type === 'medicine' ? -1 : 1;
        if (rank[a.status] !== rank[b.status]) return rank[a.status] - rank[b.status];
        return a.name.localeCompare(b.name);
      });

      renderRows(body, items, patients);
      var k = renderKpis(items);
      renderHeader(k);
      renderAlerts(items);

      // Hand off to the existing filter/Request-calculation helpers.
      if (typeof refreshStockRequests === 'function') refreshStockRequests();
      if (typeof refreshStockTable === 'function') refreshStockTable();
    }).catch(function (err) {
      if (window.console) console.warn('[stock] live load failed:', err);
    }).then(function () {
      loading = false;
    });
  }

  // Expose for navigation.js and manual refresh.
  window.loadStockVisibility = loadStockVisibility;
  window.refreshStockData = loadStockVisibility;

  // If the Stock page is already visible at startup (deep link), populate it.
  document.addEventListener('DOMContentLoaded', function () {
    var page = document.getElementById('page-stock');
    if (page && !page.classList.contains('hidden')) loadStockVisibility();
  });
})();
