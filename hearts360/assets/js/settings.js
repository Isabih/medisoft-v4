/* -----------------------------------------------------------------------------
   API INTEGRATION POINTS
     • All form fields on the Settings page should POST to:
           api.js → saveSettings(payload)   →   api/settings.php
     • Holiday list and formulary should be PHP LOOP CANDIDATEs once the
       backend is in place.
   ----------------------------------------------------------------------------- */

/* =============================================================================
   settings.js — Settings page interactions
   -----------------------------------------------------------------------------
     • Internal left-nav (settings-item → settings-pane)
     • Working-day pills
     • Stock Management filter chips
   ----------------------------------------------------------------------------- */

  // ===== Settings internal navigation =====
  document.querySelectorAll('.settings-item').forEach(item => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.settings-item').forEach(i => i.classList.remove('active'));
      item.classList.add('active');
      const target = item.getAttribute('data-set');
      document.querySelectorAll('.settings-pane').forEach(pane => pane.classList.remove('active'));
      const pane = document.getElementById('set-' + target);
      if (pane) pane.classList.add('active');
    });
  });

  // ===== Working-day pills =====
  document.querySelectorAll('.day-pill input').forEach(box => {
    box.addEventListener('change', () => {
      box.closest('.day-pill').classList.toggle('on', box.checked);
    });
  });



// ===== Care protocol tabs =====
document.querySelectorAll('.protocol-pill[data-protocol-target]').forEach((pill) => {
  pill.addEventListener('click', () => {
    const targetId = pill.getAttribute('data-protocol-target');

    document.querySelectorAll('.protocol-pill[data-protocol-target]').forEach((item) => {
      const isActive = item === pill;
      item.classList.toggle('active', isActive);
      item.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    document.querySelectorAll('.protocol-pane').forEach((pane) => {
      pane.classList.toggle('active', pane.id === targetId);
    });
  });
});



  // ===== Stock Management filters =====
  function roundUpToPack(value, packSize = 100) {
    const size = Math.max(1, Number(packSize) || 100);
    return Math.ceil(Math.max(0, Number(value) || 0) / size) * size;
  }

  function formatStockQty(value) {
    return Number(value || 0).toLocaleString('en-US');
  }

  function refreshStockRequests() {
    const patients = Number(document.getElementById('stock-planning-strip')?.dataset.htnPatients || 100);
    const periodDays = 90;
    const planningMonths = 3;

    document.querySelectorAll('#stock-table-body tr[data-request-cell], #stock-table-body tr').forEach((row) => {
      const cell = row.querySelector('[data-request-cell]');
      if (!cell) return;

      const available = Number(row.dataset.available || 0);
      const packSize = Number(row.dataset.pack || 100);
      let required = 0;
      let formulaLabel = '';

      if (row.dataset.factor) {
        const factor = Number(row.dataset.factor || 0);
        required = patients * factor * periodDays;
        formulaLabel = 'HEARTS: patients × factor × 90 days';
      } else if (row.dataset.monthlyConsumption) {
        const monthlyConsumption = Number(row.dataset.monthlyConsumption || 0);
        const buffer = Number(row.dataset.buffer || 1.25);
        required = monthlyConsumption * planningMonths * buffer;
        formulaLabel = `Consumption: average monthly use × ${planningMonths} months × ${Math.round((buffer - 1) * 100)}% buffer`;
      } else {
        cell.textContent = 'Review';
        cell.title = 'No request formula has been defined for this item.';
        return;
      }

      const request = roundUpToPack(required - available, packSize);
      cell.classList.toggle('has-request', request > 0);
      cell.classList.toggle('no-request', request === 0);
      cell.innerHTML = request > 0 ? `<span class="request-qty">${formatStockQty(request)}</span>` : '<span class="request-none">—</span>';
      cell.title = request > 0
        ? `Request quantity: ${formatStockQty(request)}. Required: ${formatStockQty(Math.ceil(required))}; Available: ${formatStockQty(available)}; Formula: ${formulaLabel}; rounded up to pack size ${formatStockQty(packSize)}.`
        : `No additional quantity needed. Required: ${formatStockQty(Math.ceil(required))}; Available: ${formatStockQty(available)}; Formula: ${formulaLabel}.`;
    });
  }

  function refreshStockTable() {
    const query = (document.getElementById('stock-search-input')?.value || '').trim().toLowerCase();
    const status = document.getElementById('stock-status-filter')?.value || 'all';
    const type = document.getElementById('stock-type-filter')?.value || 'all';
    const rows = [...document.querySelectorAll('#stock-table-body tr')];
    let visible = 0;

    rows.forEach((row) => {
      const matchesQuery = !query || (row.dataset.search || row.textContent || '').toLowerCase().includes(query);
      const matchesStatus = status === 'all' || row.dataset.status === status;
      const matchesType = type === 'all' || row.dataset.type === type;
      const show = matchesQuery && matchesStatus && matchesType;
      row.style.display = show ? '' : 'none';
      if (show) visible += 1;
    });

    const empty = document.getElementById('stock-empty-state');
    if (empty) empty.classList.toggle('show', visible === 0);
    const count = document.getElementById('stock-visible-count');
    if (count) count.textContent = `Showing ${visible} stock item${visible === 1 ? '' : 's'}`;
  }

  ['stock-search-input', 'stock-status-filter', 'stock-type-filter'].forEach((id) => {
    document.getElementById(id)?.addEventListener(id === 'stock-search-input' ? 'input' : 'change', refreshStockTable);
  });
  refreshStockRequests();
  refreshStockTable();

  // Read-only stock forecast: summarizes upcoming appointment workload using the same calendar data.
  function refreshStockForecast() {
    if (typeof calData === 'undefined') return;
    const today = 13; // Mirrors the stock sync date shown on the page: 13-May-2026.
    const horizonDays = 7;
    const totals = { ncd: 0, lab: 0, rx: 0, bp: 0 };
    for (let d = today; d < today + horizonDays; d++) {
      const day = calData[d] || {};
      totals.ncd += day.ncd || 0;
      totals.lab += day.lab || 0;
      totals.rx += day.rx || 0;
      totals.bp += day.bp || 0;
    }
    const set = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = value;
    };
    set('forecast-lab-demand', totals.lab);
    set('forecast-rx-demand', totals.rx);
  }
  refreshStockForecast();


/* =============================================================================
   Settings page — live load / render / save  (added 2026-06-27)
   -----------------------------------------------------------------------------
   Hydrates the Working schedule, Holidays, Languages controls from app_settings
   and renders the Diseases / Medications formulary / Lab tests catalog tables
   from their live catalog tables (api/settings.php). Collects every control on
   "Save changes" and POSTs it back. Wrapped in its own IIFE so its helpers do
   not leak; only initSettingsPage / saveSettingsPage are exposed on window.
   ----------------------------------------------------------------------------- */
(function () {
  'use strict';

  const esc = s => String(s || '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  const slug = s => String(s || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
  const byId = id => document.getElementById(id);
  const valId = id => (byId(id) ? byId(id).value : '');
  const cell = (tr, sel) => tr.querySelector(sel);
  const cellVal = (tr, sel) => { const el = tr.querySelector(sel); return el ? el.value : ''; };
  const isOn = (tr, sel) => { const el = tr.querySelector(sel); return el && el.checked ? 1 : 0; };

  let STATE = { settings: {}, conditions: [], medications: [], lab_tests: [] };
  let MEDISOFT_ACTS = [];
  let loading = false;

  /* ---------- one-time styles + toast ---------- */
  function ensureStyles() {
    if (byId('settings-inline-css')) return;
    const css = document.createElement('style');
    css.id = 'settings-inline-css';
    css.textContent =
      '.set-inline{width:100%;padding:5px 7px;border:1px solid var(--border,#d6dae1);border-radius:6px;font:inherit;background:#fff;color:inherit;box-sizing:border-box}' +
      '.set-inline-sm{max-width:96px}' +
      '.set-inline-row{display:flex;gap:6px;align-items:center;flex-wrap:wrap}' +
      '.settings-toast{position:fixed;right:22px;bottom:22px;background:#16794d;color:#fff;padding:10px 16px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,.18);font-weight:600;z-index:9999;opacity:0;transform:translateY(8px);transition:opacity .25s,transform .25s}' +
      '.settings-toast.show{opacity:1;transform:none}.settings-toast.err{background:#b42318}';
    document.head.appendChild(css);
  }
  function toast(msg, isErr) {
    ensureStyles();
    let t = byId('settings-toast');
    if (!t) { t = document.createElement('div'); t.id = 'settings-toast'; t.className = 'settings-toast'; document.body.appendChild(t); }
    t.textContent = msg; t.classList.toggle('err', !!isErr); t.classList.add('show');
    clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('show'), 2600);
  }

  /* ---------- hydrate simple controls ---------- */
  function hydrateSchedule(s) {
    const days = (s.schedule_days != null && s.schedule_days !== '' ? String(s.schedule_days) : '1,2,3,4,5')
      .split(',').map(x => x.trim()).filter(Boolean);
    document.querySelectorAll('.day-pill input[data-day]').forEach(box => {
      const on = days.includes(box.dataset.day);
      box.checked = on;
      const pill = box.closest('.day-pill'); if (pill) pill.classList.toggle('on', on);
    });
  }

  /* ---------- render public holidays (live, from facility_holidays) ---------- */
  function holTypeSelect(val) {
    const opts = ['National', 'Religious', 'Manual'];
    return '<select class="set-inline" data-hol-type>' +
      opts.map(o => '<option' + (o === (val || 'National') ? ' selected' : '') + '>' + o + '</option>').join('') + '</select>';
  }
  function renderHolidays(list) {
    const table = document.querySelector('#set-holidays table'); if (!table) return;
    table.innerHTML =
      '<thead><tr><th style="width:40px;">On</th><th style="width:160px;">Date</th><th>Holiday</th><th style="width:130px;">Type</th><th style="width:44px;"></th></tr></thead><tbody>' +
      (list || []).map(rowHoliday).join('') + '</tbody>';
    wireHolidayRows(table);
  }
  function rowHoliday(h) {
    h = h || {};
    const id = h.id || '';
    const tent = (h.is_tentative == 1)
      ? ' <span class="micro-note" style="display:inline;padding:1px 6px;border-radius:4px;background:var(--warning-bg,#FEF3C7);color:var(--warning,#92400E);font-size:10px;font-weight:600;">tentative</span>'
      : '';
    return '<tr data-hol-id="' + id + '" data-hol-tentative="' + (h.is_tentative == 1 ? '1' : '0') + '">' +
      '<td><label class="switch"><input type="checkbox" data-hol-observed ' + (h.is_observed == 0 ? '' : 'checked') + '><span></span></label></td>' +
      '<td><input type="date" class="set-inline set-inline-sm" data-hol-date value="' + esc(h.holiday_date || '') + '"></td>' +
      '<td><div class="set-inline-row"><input class="set-inline" data-hol-name value="' + esc(h.name || '') + '" placeholder="Holiday name">' +
        '<input class="set-inline set-inline-sm" data-hol-local value="' + esc(h.name_local || '') + '" placeholder="local name">' + tent + '</div></td>' +
      '<td>' + holTypeSelect(h.holiday_type) + '</td>' +
      '<td><button type="button" class="rm-btn" data-hol-remove title="Remove">✕</button></td></tr>';
  }
  function wireHolidayRows(scope) {
    scope.querySelectorAll('[data-hol-remove]').forEach(btn => {
      if (btn._wired) return; btn._wired = true;
      btn.addEventListener('click', () => { const tr = btn.closest('tr'); if (tr) tr.remove(); });
    });
  }

  function hydrateLanguages(s) {
    if (byId('ui-language') && s.ui_language) byId('ui-language').value = s.ui_language;
    if (byId('sms-language') && s.sms_language) byId('sms-language').value = s.sms_language;
  }

  /* ---------- render diseases ---------- */
  function renderDiseases(list) {
    const table = document.querySelector('#set-diseases table'); if (!table) return;
    table.innerHTML =
      '<thead><tr><th style="width:40px;">On</th><th>Disease</th><th>ICD-11</th><th>Target / threshold</th><th>Follow-up (days)</th></tr></thead><tbody>' +
      list.map(c => rowDisease(c)).join('') + '</tbody>';
  }
  function rowDisease(c, isNew) {
    const id = c.id || '';
    const name = isNew ? '<input class="set-inline" data-cond-name placeholder="Disease name">' : '<b>' + esc(c.display_name) + '</b>';
    const icd = isNew ? '<input class="set-inline set-inline-sm" data-cond-icd placeholder="ICD-11">' : esc(c.icd11_code || '');
    return '<tr data-cond-id="' + id + '">' +
      '<td><label class="switch"><input type="checkbox" data-cond-active ' + (c.is_active == 0 ? '' : 'checked') + '><span></span></label></td>' +
      '<td>' + name + '</td><td>' + icd + '</td>' +
      '<td><input class="set-inline" data-cond-target value="' + esc(c.control_target || '') + '" placeholder="e.g. BP &lt; 140/90"></td>' +
      '<td><input type="number" min="1" class="set-inline set-inline-sm" data-cond-days value="' + esc(c.default_followup_days || 90) + '"></td></tr>';
  }

  /* ---------- render medications formulary ---------- */
  function formulaSelect(val) {
    const opts = [['hearts_factor', 'HEARTS factor'], ['monthly_consumption', 'Monthly consumption'], ['manual', 'Manual / equipment']];
    return '<select class="set-inline" data-med-formula>' +
      opts.map(o => '<option value="' + o[0] + '"' + (o[0] === (val || 'manual') ? ' selected' : '') + '>' + o[1] + '</option>').join('') + '</select>';
  }
  function renderMeds(list) {
    const table = document.querySelector('#set-meds .formulary-table'); if (!table) return;
      table.innerHTML =
        '<thead><tr><th style="width:36px;">On</th><th>Medication</th><th>Medisoft Mapping</th><th>Clinical use</th><th>Default use</th><th>Planning rule</th><th>Pack</th><th>In stock</th></tr></thead><tbody>' +
      list.map(m => rowMed(m)).join('') + '</tbody>';
    wireFormulaToggles(table);
  }
  function rowMed(m, isNew) {
    const id = m.id || '';
    const f = m.stock_formula || 'manual';
    const name = isNew
      ? '<input class="set-inline" data-med-name placeholder="Medication name"><input class="set-inline set-inline-sm" data-med-dose placeholder="dose">'
      : '<b>' + esc(m.medication_name) + '</b>' + (m.default_dose ? '<small>' + esc(m.default_dose) + '</small>' : '');
      return '<tr data-med-id="' + id + '">' +
        '<td><label class="switch"><input type="checkbox" data-med-active ' + (m.is_active == 0 ? '' : 'checked') + '><span></span></label></td>' +
        '<td>' + name + '</td>' +
        '<td><input type="hidden" data-med-prod-id value="' + esc(m.prod_id || '') + '"><input type="hidden" data-med-medisoft-mapping value="' + esc(m.medisoft_mapping || 'No') + '">' +
        '<input type="text" class="set-inline med-autocomplete" style="width:200px" placeholder="' + (m.prod_id ? ('Mapped: ID ' + m.prod_id) : 'Search product...') + '" data-med-medisoft-search value=""></td>' +
        '<td><input class="set-inline" data-med-clinical value="' + esc(m.clinical_use || '') + '"></td>' +
      '<td><input class="set-inline" data-med-default value="' + esc(m.default_use || '') + '"></td>' +
      '<td><div class="set-inline-row">' + formulaSelect(f) +
        '<input class="set-inline set-inline-sm" data-med-factor placeholder="factor" value="' + esc(m.hearts_factor == null ? '' : m.hearts_factor) + '" style="' + (f === 'hearts_factor' ? '' : 'display:none') + '">' +
        '<input class="set-inline set-inline-sm" data-med-monthly placeholder="monthly use" value="' + esc(m.monthly_consumption == null ? '' : m.monthly_consumption) + '" style="' + (f === 'monthly_consumption' ? '' : 'display:none') + '">' +
      '</div></td>' +
      '<td><input type="number" min="1" class="set-inline set-inline-sm" data-med-pack value="' + esc(m.pack_size || 1) + '"></td>' +
      '<td><label class="switch"><input type="checkbox" data-med-visible ' + (m.visible_in_stock == 0 ? '' : 'checked') + '><span></span></label></td></tr>';
  }
    function wireFormulaToggles(scope) {
      scope.querySelectorAll('[data-med-formula]').forEach(function (sel) {
        if (!sel._wired) {
          sel._wired = true;
          sel.addEventListener('change', function () {
            const p = sel.closest('td');
            p.querySelector('[data-med-factor]').style.display = (sel.value === 'hearts_factor') ? '' : 'none';
            p.querySelector('[data-med-monthly]').style.display = (sel.value === 'monthly_consumption') ? '' : 'none';
          });
        }
      });
      // Wire autocomplete
      scope.querySelectorAll('.med-autocomplete').forEach(input => attachMedisoftProductAutocomplete(input));
    }
    
    let acTimer = null;
    function attachMedisoftProductAutocomplete(input) {
      if (input._ac_wired) return;
      input._ac_wired = true;
      const wrap = document.createElement('div');
      wrap.style.position = 'relative'; wrap.style.display = 'inline-block';
      input.parentNode.insertBefore(wrap, input); wrap.appendChild(input);

      const list = document.createElement('div');
      list.style.cssText = 'display:none; position:absolute; z-index:9999; top:100%; left:0; width:100%; min-width:250px; background:#fff; border:1px solid #ccc; max-height:200px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1); font-size:12px;';
      wrap.appendChild(list);

      input.addEventListener('input', () => {
        clearTimeout(acTimer);
        const q = input.value.trim();
        if (q.length < 2) { list.style.display = 'none'; return; }
        acTimer = setTimeout(async () => {
          try {
            const res = await fetch('api/medisoft-products.php?q=' + encodeURIComponent(q)).then(r => r.json());
            if (!res.ok || !res.data || res.data.length === 0) { list.style.display = 'none'; return; }
            list.innerHTML = res.data.map(p => `<div class="ms-ac-item" style="padding:6px; cursor:pointer; border-bottom:1px solid #eee;" data-id="${p.prod_id}">${esc(p.name)} <span style="color:#aaa;">(ID: ${p.prod_id})</span></div>`).join('');
            list.querySelectorAll('.ms-ac-item').forEach(el => {
              el.addEventListener('click', () => {
                const tr = input.closest('tr');
                tr.querySelector('[data-med-prod-id]').value = el.dataset.id;
                tr.querySelector('[data-med-medisoft-mapping]').value = 'Yes';
                input.value = el.textContent;
                list.style.display = 'none';
              });
            });
            list.style.display = 'block';
          } catch(e) {}
        }, 300);
      });
      document.addEventListener('click', e => { if (!wrap.contains(e.target)) list.style.display = 'none'; });
    }/* ---------- render labs ---------- */
  function availSelect(val) {
    const opts = ['In-house', 'Sent to district lab', 'By referral'];
    return '<select class="set-inline" data-lab-avail>' +
      opts.map(o => '<option' + (o === (val || 'In-house') ? ' selected' : '') + '>' + o + '</option>').join('') + '</select>';
  }
  function medisoftActSelect(val) {
    let html = '';
    if (val) {
      html += '<span style="color:#059669; font-weight:bold; font-size:12px; display:inline-block; margin-bottom:4px;">Yes</span><br>';
    }
    html += '<select class="set-inline" style="max-width:200px" data-lab-medisoft><option value="">(None)</option>';
    MEDISOFT_ACTS.forEach(act => {
      let sel = (act.act_id == val) ? ' selected' : '';
      html += '<option value="' + act.act_id + '" data-name="' + esc(act.act) + '"' + sel + '>' + esc(act.act) + '</option>';
    });
    html += '</select>';
    return html;
  }
  function renderLabs(list) {
    const table = document.querySelector('#set-labs table'); if (!table) return;
    table.innerHTML =
      '<thead><tr><th style="width:36px;">On</th><th>Test</th><th>Medisoft Mapping</th><th>Sample</th><th>Reference range</th><th>Units</th><th>Available</th><th>Used for</th></tr></thead><tbody>' +
      list.map(l => rowLab(l)).join('') + '</tbody>';
  }
  function rowLab(l, isNew) {
    const id = l.id || '';
    const name = isNew ? '<input class="set-inline" data-lab-name placeholder="Test name">' : '<b>' + esc(l.display_name) + '</b>';
    return '<tr data-lab-id="' + id + '">' +
      '<td><label class="switch"><input type="checkbox" data-lab-active ' + (l.is_active == 0 ? '' : 'checked') + '><span></span></label></td>' +
      '<td>' + name + '</td>' +
      '<td>' + medisoftActSelect(l.medisoft_act_id) + '</td>' +
      '<td>' + esc(l.sample_type || '—') + '</td>' +
      '<td><input class="set-inline" data-lab-ref value="' + esc(l.ref_text || '') + '"></td>' +
      '<td><input class="set-inline set-inline-sm" data-lab-unit value="' + esc(l.unit || '') + '"></td>' +
      '<td>' + availSelect(l.availability) + '</td>' +
      '<td><input class="set-inline" data-lab-used value="' + esc(l.used_for || '') + '"></td></tr>';
  }

  /* ---------- render CHW directory ---------- */
  function renderChws(list) {
    const table = document.querySelector('#set-chws table'); if (!table) return;
    table.innerHTML =
      '<thead><tr><th style="width:40px;">On</th><th>Name</th><th style="width:160px;">Phone</th><th>Area / zone</th></tr></thead><tbody>' +
      (list || []).map(c => rowChw(c)).join('') + '</tbody>';
  }
  function rowChw(c, isNew) {
    const id = c.id || '';
    return '<tr data-chw-id="' + id + '">' +
      '<td><label class="switch"><input type="checkbox" data-chw-active ' + (c.is_active == 0 ? '' : 'checked') + '><span></span></label></td>' +
      '<td><input class="set-inline" data-chw-name value="' + esc(c.full_name || '') + '" placeholder="CHW name"></td>' +
      '<td><input class="set-inline set-inline-sm" data-chw-phone value="' + esc(c.phone || '') + '" placeholder="07…"></td>' +
      '<td><input class="set-inline" data-chw-area value="' + esc(c.area || '') + '" placeholder="Village / cell / zone"></td></tr>';
  }

  /* ---------- render off days / closure periods ---------- */
  function offWhenControls(p) {
    const t = p.period_type || 'once';
    const once = '<span class="off-when off-when-once" style="' + (t === 'once' ? '' : 'display:none') + '">' +
      '<input type="date" class="set-inline set-inline-sm" data-off-start value="' + esc(p.start_date || '') + '">' +
      '<span style="color:var(--muted)"> → </span>' +
      '<input type="date" class="set-inline set-inline-sm" data-off-end value="' + esc(p.end_date || '') + '"></span>';
    const monthly = '<span class="off-when off-when-monthly" style="' + (t === 'monthly' ? '' : 'display:none') + '">Day ' +
      '<input type="number" min="1" max="31" class="set-inline set-inline-sm" data-off-mds value="' + esc(p.month_day_start == null ? '' : p.month_day_start) + '">' +
      '<span style="color:var(--muted)"> → </span>' +
      '<input type="number" min="1" max="31" class="set-inline set-inline-sm" data-off-mde value="' + esc(p.month_day_end == null ? '' : p.month_day_end) + '"> each month</span>';
    return once + monthly;
  }
  function rowOff(p) {
    p = p || {};
    const id = p.id || '';
    const t = p.period_type || 'once';
    const typeSel = '<select class="set-inline" data-off-type>' +
      '<option value="once"' + (t === 'once' ? ' selected' : '') + '>One-off (date range)</option>' +
      '<option value="monthly"' + (t === 'monthly' ? ' selected' : '') + '>Recurring monthly</option></select>';
    return '<tr data-off-id="' + id + '">' +
      '<td><label class="switch"><input type="checkbox" data-off-active ' + (p.is_active == 0 ? '' : 'checked') + '><span></span></label></td>' +
      '<td><input class="set-inline" data-off-label value="' + esc(p.label || '') + '" placeholder="e.g. Monthly reporting period"></td>' +
      '<td>' + typeSel + '</td>' +
      '<td><div class="set-inline-row">' + offWhenControls(p) + '</div></td>' +
      '<td><button type="button" class="rm-btn" data-off-remove title="Remove">✕</button></td></tr>';
  }
  function renderOffPeriods(list) {
    const tb = document.querySelector('#off-periods-table tbody'); if (!tb) return;
    tb.innerHTML = (list || []).map(rowOff).join('');
    wireOffRows(tb);
  }
  function wireOffRows(scope) {
    scope.querySelectorAll('[data-off-type]').forEach(sel => {
      if (sel._wired) return; sel._wired = true;
      sel.addEventListener('change', () => {
        const tr = sel.closest('tr');
        const once = tr.querySelector('.off-when-once');
        const monthly = tr.querySelector('.off-when-monthly');
        if (once) once.style.display = sel.value === 'once' ? '' : 'none';
        if (monthly) monthly.style.display = sel.value === 'monthly' ? '' : 'none';
      });
    });
    scope.querySelectorAll('[data-off-remove]').forEach(btn => {
      if (btn._wired) return; btn._wired = true;
      btn.addEventListener('click', () => { const tr = btn.closest('tr'); if (tr) tr.remove(); });
    });
  }

  /* ---------- Add buttons (append a blank editable row) ---------- */
  function findBtn(scope, re) { return Array.from(document.querySelectorAll(scope + ' .btn, ' + scope + ' .add-link')).find(b => re.test(b.textContent)); }
  function wireAddButtons() {
    const dz = document.querySelector('#set-diseases .add-link');
    if (dz && !dz._wired) { dz._wired = true; dz.addEventListener('click', () => {
      const tb = document.querySelector('#set-diseases table tbody');
      if (tb) tb.insertAdjacentHTML('beforeend', rowDisease({ is_active: 1, default_followup_days: 90 }, true));
    }); }
    const am = findBtn('#set-meds', /add medication/i);
    if (am && !am._wired) { am._wired = true; am.addEventListener('click', () => {
      const tb = document.querySelector('#set-meds .formulary-table tbody');
      if (tb) { tb.insertAdjacentHTML('beforeend', rowMed({ is_active: 1, visible_in_stock: 1, pack_size: 1, stock_formula: 'manual' }, true)); wireFormulaToggles(document.querySelector('#set-meds .formulary-table')); }
    }); }
    const al = findBtn('#set-labs', /add lab test/i);
    if (al && !al._wired) { al._wired = true; al.addEventListener('click', () => {
      const tb = document.querySelector('#set-labs table tbody');
      if (tb) tb.insertAdjacentHTML('beforeend', rowLab({ is_active: 1, availability: 'In-house' }, true));
    }); }
    const ao = document.querySelector('[data-action="add-off-period"]');
    if (ao && !ao._wired) { ao._wired = true; ao.addEventListener('click', () => {
      const tb = document.querySelector('#off-periods-table tbody');
      if (tb) { tb.insertAdjacentHTML('beforeend', rowOff({ is_active: 1, period_type: 'once' })); wireOffRows(tb); }
    }); }
    const ac = document.querySelector('[data-action="add-chw"]');
    if (ac && !ac._wired) { ac._wired = true; ac.addEventListener('click', () => {
      const tb = document.querySelector('#set-chws table tbody');
      if (tb) tb.insertAdjacentHTML('beforeend', rowChw({ is_active: 1 }, true));
    }); }
    const ah = document.querySelector('[data-action="add-holiday"]');
    if (ah && !ah._wired) { ah._wired = true; ah.addEventListener('click', () => {
      const tb = document.querySelector('#set-holidays table tbody');
      if (tb) { tb.insertAdjacentHTML('beforeend', rowHoliday({ is_observed: 1, holiday_type: 'National' })); wireHolidayRows(document.querySelector('#set-holidays table')); }
    }); }
  }

  /* ---------- collect payload ---------- */
  function collect() {
    const days = Array.from(document.querySelectorAll('.day-pill input[data-day]')).filter(b => b.checked).map(b => b.dataset.day);
    const settings = {
      schedule_days: days.join(','),
      ui_language: valId('ui-language'),
      sms_language: valId('sms-language')
    };

    const holidays = Array.from(document.querySelectorAll('#set-holidays table tbody tr')).map(tr => ({
      id: tr.dataset.holId || '',
      is_observed: isOn(tr, '[data-hol-observed]'),
      holiday_date: cellVal(tr, '[data-hol-date]'),
      name: cellVal(tr, '[data-hol-name]'),
      name_local: cellVal(tr, '[data-hol-local]'),
      holiday_type: cellVal(tr, '[data-hol-type]'),
      is_tentative: tr.dataset.holTentative === '1' ? 1 : 0
    })).filter(o => o.id || (o.holiday_date && o.name));

    const conditions = Array.from(document.querySelectorAll('#set-diseases tbody tr')).map(tr => {
      const id = tr.dataset.condId || '';
      const o = { id: id, is_active: isOn(tr, '[data-cond-active]'), control_target: cellVal(tr, '[data-cond-target]'), default_followup_days: cellVal(tr, '[data-cond-days]') };
      if (!id) { o.display_name = cellVal(tr, '[data-cond-name]'); o.icd11_code = cellVal(tr, '[data-cond-icd]'); }
      return o;
    }).filter(o => o.id || o.display_name);

    const medications = Array.from(document.querySelectorAll('#set-meds .formulary-table tbody tr')).map(tr => {
      const id = tr.dataset.medId || '';
      const o = { id: id, is_active: isOn(tr, '[data-med-active]'), clinical_use: cellVal(tr, '[data-med-clinical]'), default_use: cellVal(tr, '[data-med-default]'),
        stock_formula: cellVal(tr, '[data-med-formula]'), hearts_factor: cellVal(tr, '[data-med-factor]'), monthly_consumption: cellVal(tr, '[data-med-monthly]'),
        pack_size: cellVal(tr, '[data-med-pack]'), visible_in_stock: isOn(tr, '[data-med-visible]'),
        prod_id: cellVal(tr, '[data-med-prod-id]'), medisoft_mapping: cellVal(tr, '[data-med-medisoft-mapping]') };
      if (!id) { o.medication_name = cellVal(tr, '[data-med-name]'); o.default_dose = cellVal(tr, '[data-med-dose]'); }
      return o;
    }).filter(o => o.id || o.medication_name);

    const lab_tests = Array.from(document.querySelectorAll('#set-labs tbody tr')).map(tr => {
      const id = tr.dataset.labId || '';
      const msSel = tr.querySelector('[data-lab-medisoft]');
      const msId = msSel ? msSel.value : '';
      const msName = (msSel && msSel.options[msSel.selectedIndex] && msId) ? msSel.options[msSel.selectedIndex].getAttribute('data-name') : '';
      const o = { id: id, is_active: isOn(tr, '[data-lab-active]'), ref_text: cellVal(tr, '[data-lab-ref]'), unit: cellVal(tr, '[data-lab-unit]'),
        availability: cellVal(tr, '[data-lab-avail]'), used_for: cellVal(tr, '[data-lab-used]'),
        medisoft_act_id: msId, medisoft_act_name: msName };
      if (!id) o.display_name = cellVal(tr, '[data-lab-name]');
      return o;
    }).filter(o => o.id || o.display_name);

    const off_periods = Array.from(document.querySelectorAll('#off-periods-table tbody tr')).map(tr => {
      const id = tr.dataset.offId || '';
      const type = cellVal(tr, '[data-off-type]') || 'once';
      const o = { id: id, is_active: isOn(tr, '[data-off-active]'), label: cellVal(tr, '[data-off-label]'), period_type: type };
      if (type === 'monthly') {
        o.month_day_start = cellVal(tr, '[data-off-mds]');
        o.month_day_end = cellVal(tr, '[data-off-mde]');
      } else {
        o.start_date = cellVal(tr, '[data-off-start]');
        o.end_date = cellVal(tr, '[data-off-end]');
      }
      return o;
    }).filter(o => o.id || o.label || o.start_date || o.month_day_start);

    const chws = Array.from(document.querySelectorAll('#set-chws tbody tr')).map(tr => ({
      id: tr.dataset.chwId || '',
      is_active: isOn(tr, '[data-chw-active]'),
      full_name: cellVal(tr, '[data-chw-name]'),
      phone: cellVal(tr, '[data-chw-phone]'),
      area: cellVal(tr, '[data-chw-area]')
    })).filter(o => o.id || o.full_name);

    return { group: 'facility', settings: settings, conditions: conditions, medications: medications, lab_tests: lab_tests, off_periods: off_periods, holidays: holidays, chws: chws };
  }

  /* ---------- default active pane ----------
     The markup ships an `active=""` attribute on the first item/pane, but the
     stylesheet shows panes via the `.active` CLASS — so without this nothing is
     visible until a nav item is clicked. Activate the first pane on load. */
  function ensureActivePane() {
    if (document.querySelector('#page-settings .settings-pane.active')) return;
    const firstItem = document.querySelector('#page-settings .settings-item');
    const firstPane = document.getElementById('set-schedule') || document.querySelector('#page-settings .settings-pane');
    if (firstItem) firstItem.classList.add('active');
    if (firstPane) firstPane.classList.add('active');
  }

  /* ---------- load / save ---------- */
  async function loadMedisoftActs() {
    if (typeof apiCall !== 'function') return [];
    var res = await apiCall('GET', API_BASE + '/medisoft-acts.php?t=' + Date.now());
    if (!res || !res.ok) { return []; }
    // apiCall already wraps the response, and this endpoint returns its own
    // {ok, data} envelope, so res.data is that envelope rather than the list.
    // Taking it as the list left MEDISOFT_ACTS an object: renderLabs threw
    // "MEDISOFT_ACTS.forEach is not a function" part-way through
    // initSettingsPage, so the lab catalog, the off-periods, the CHW list and
    // every Add button below it never rendered.
    var list = Array.isArray(res.data) ? res.data
             : (res.data && Array.isArray(res.data.data) ? res.data.data : []);
    return list;
  }

  async function initSettingsPage() {
    if (typeof loadSettings !== 'function' || loading) return;
    loading = true; ensureStyles();
    try {
      const actsP = loadMedisoftActs();
      const dataP = loadSettings();
      MEDISOFT_ACTS = await actsP;
      const data = await dataP;
      STATE = data || STATE;
      const s = STATE.settings || {};
      hydrateSchedule(s); hydrateLanguages(s);
      renderHolidays(STATE.holidays || []);
      renderDiseases(STATE.conditions || []);
      renderMeds(STATE.medications || []);
      renderLabs(STATE.lab_tests || []);
      renderOffPeriods(STATE.off_periods || []);
      renderChws(STATE.chws || []);
      wireAddButtons();
      ensureActivePane();
    } catch (e) {
      console.error('[settings] load failed', e);
      toast('Could not load settings', true);
    } finally { loading = false; }
  }

  async function saveSettingsPage() {
    if (typeof saveSettings !== 'function') return;
    const btn = document.querySelector('[data-action="save-settings"]');
    const old = btn ? btn.textContent : '';
    const payload = collect();
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
    try {
      const res = await saveSettings(payload);
      if (res && res.ok === false) throw new Error(res.error || 'save failed');
      toast('Settings saved ✓');
      if (btn) btn.textContent = '✓ Saved';
      setTimeout(initSettingsPage, 350); // re-sync so new rows get their DB ids
    } catch (e) {
      console.error('[settings] save failed', e);
      toast('Save failed — see console', true);
    } finally {
      setTimeout(() => { if (btn) { btn.disabled = false; btn.textContent = old || '💾 Save changes'; } }, 1200);
    }
  }

  window.initSettingsPage = initSettingsPage;
  window.saveSettingsPage = saveSettingsPage;

  // Hydrate immediately if the Settings page is already visible at load.
  const sp = byId('page-settings');
  if (sp && !sp.classList.contains('hidden')) initSettingsPage();
})();

