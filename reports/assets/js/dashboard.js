/* =============================================================================
   dashboard.js - Reports / Insurance dashboard
   -----------------------------------------------------------------------------
   Data: GET window.INVOICE_REPORT_URL  (app/api/invoice/factures-data.php)
         -> {status:'success', data:[{period:'YYYY-MM', period_label, insurance, total_amount}]}
   Invoices tab: GET factures.php?partial=1  (html fragment, loaded once)
   Presentation only - no business rules live here.
   ============================================================================= */
(function () {
  'use strict';

  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var MONTHS_LONG = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var TOP_N = 5;
  var OTHER_COLOR = '#9AA4B2';
  var UNKNOWN = 'UNKNOWN';

  var state = { rows: null, months: [], insurers: [], colors: {}, range: '12m', insurer: 'All' };

  /* ---------------------------------------------------------------- utils */
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (v) { return Math.round(v || 0).toLocaleString('en-US'); };
  var compact = function (v) {
    var a = Math.abs(v);
    if (a >= 1e9) return (v / 1e9).toFixed(a >= 1e10 ? 0 : 1).replace(/\.0$/, '') + 'B';
    if (a >= 1e6) return (v / 1e6).toFixed(a >= 1e7 ? 0 : 1).replace(/\.0$/, '') + 'M';
    if (a >= 1e3) return (v / 1e3).toFixed(a >= 1e4 ? 0 : 1).replace(/\.0$/, '') + 'k';
    return String(Math.round(v));
  };
  var pct = function (part, whole) { return whole ? Math.round(1000 * part / whole) / 10 : 0; };
  var mShort = function (ym) { var p = ym.split('-'); return MONTHS[+p[1] - 1] + ' ' + p[0].slice(2); };
  var mLong = function (ym) { var p = ym.split('-'); return MONTHS_LONG[+p[1] - 1] + ' ' + p[0]; };
  var nextMonth = function (ym) { var p = ym.split('-').map(Number); p[1]++; if (p[1] > 12) { p[1] = 1; p[0]++; } return p[0] + '-' + String(p[1]).padStart(2, '0'); };
  var nowYm = (function () { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); })();
  var label = function (ins) { return ins === UNKNOWN ? 'No insurance linked' : ins; };
  var hydrate = function (el) { if (window.Icons && Icons.hydrate) Icons.hydrate(el || document); };

  /* ---------------------------------------------------------------- data */
  function load() {
    $('errorBox').classList.add('hidden');
    fetch(window.INVOICE_REPORT_URL, { credentials: 'same-origin' })
      .then(function (res) { if (res.status === 401) { location.href = '../login.php'; throw new Error('Session expired.'); } if (!res.ok) throw new Error('The server answered HTTP ' + res.status + '.'); return res.json().catch(function () { throw new Error('The server response is not valid JSON.'); }); })
      .then(function (json) {
        if (!json || json.status !== 'success' || !Array.isArray(json.data)) throw new Error('The report API returned an unexpected format.');
        prepare(json.data);
        buildInsurerMenu();
        render();
        $('exportCsv').disabled = !state.months.length;
      })
      .catch(function (err) {
        console.error('[dashboard]', err);
        state.months = []; state.insurers = []; state.cell = {};
        $('exportCsv').disabled = true;
        $('dqBox').classList.add('hidden');
        $('scopeLabel').textContent = '';
        $('insurerTable').tFoot.innerHTML = '';
        $('errorText').textContent = err.message || 'Network error.';
        $('errorBox').classList.remove('hidden');
        $('kpis').innerHTML = '';
        $('chartTrend').innerHTML = emptyState('Nothing to show');
        $('insurerBars').innerHTML = '';
        $('insurerTable').tBodies[0].innerHTML = '';
        hydrate();
      });
  }

  function prepare(data) {
    var byKey = {}, totals = {}, months = {}, skipped = 0, skippedRows = 0, future = 0, futureMonths = {};
    data.forEach(function (r) {
      var ym = String(r.period || '').slice(0, 7);
      var amt = parseFloat(r.total_amount) || 0;
      /* Only real calendar months go on the timeline: YYYY-MM, month 01-12, year 2000+. */
      if (!/^(20\d{2})-(0[1-9]|1[0-2])$/.test(ym)) { skipped += amt; skippedRows++; return; }
      /* Orders dated after the current month are data-entry errors: report them, keep them off the charts. */
      if (ym > nowYm) { future += amt; futureMonths[ym] = true; return; }
      var ins = String(r.insurance || UNKNOWN).trim() || UNKNOWN;
      byKey[ym + '|' + ins] = (byKey[ym + '|' + ins] || 0) + amt;
      totals[ins] = (totals[ins] || 0) + amt;
      months[ym] = true;
    });
    var list = Object.keys(months).sort(), full = [];
    /* Timeline runs from the first billed month up to the current month, so empty recent months show as zero. */
    if (list.length) { for (var m = list[0]; m <= nowYm; m = nextMonth(m)) full.push(m); }
    state.skipped = skipped; state.skippedRows = skippedRows;
    state.future = future; state.futureMonths = Object.keys(futureMonths).sort();
    state.cell = byKey;
    state.months = full;
    state.insurers = Object.keys(totals).sort(function (a, b) { return totals[b] - totals[a]; });
    var pal = Charts.palette().slice(0, 6), k = 0;
    state.insurers.forEach(function (ins) { state.colors[ins] = ins === UNKNOWN ? OTHER_COLOR : pal[k++ % pal.length]; });
    state.rows = data;
  }

  function val(ym, ins) { return state.cell[ym + '|' + ins] || 0; }
  function monthTotal(ym, insurers) { return insurers.reduce(function (s, i) { return s + val(ym, i); }, 0); }

  function rangeMonths() {
    var all = state.months; if (!all.length) return [];
    if (state.range === 'ytd') return all.filter(function (m) { return m.slice(0, 4) === nowYm.slice(0, 4); });
    if (state.range === '12m') return all.slice(-12);
    return all.slice();
  }

  /* -------------------------------------------------------------- render */
  function render() {
    var months = rangeMonths();
    var focus = state.insurer === 'All' ? null : state.insurer;
    var shown = focus ? [focus] : state.insurers;
    var scope = months.length ? mLong(months[0]) + ' - ' + mLong(months[months.length - 1]) : 'No data';
    $('scopeLabel').textContent = months.length ? months.length + ' month' + (months.length > 1 ? 's' : '') + ' · ' + scope : '';
    $('printScope').textContent = scope + (focus ? ' · ' + label(focus) : ' · all insurers');

    renderDq();
    if (!months.length) {
      $('kpis').innerHTML = '';
      $('chartTrend').innerHTML = emptyState('No billed orders yet');
      $('insurerBars').innerHTML = '';
      $('insurerTable').tBodies[0].innerHTML = '<tr><td colspan="7">' + emptyState('No billed orders yet') + '</td></tr>';
      $('insurerTable').tFoot.innerHTML = '';
      hydrate(); return;
    }
    renderKpis(months, shown, focus);
    renderTrend(months, focus);
    renderBars(months);
    renderTable(months);
    hydrate();
  }

  function renderDq() {
    var dq = $('dqBox'), parts = [], out = (state.skipped || 0) + (state.future || 0);
    var both = state.skipped > 0 && state.future > 0;
    if (state.skipped > 0) parts.push((both ? money(state.skipped) + ' RWF: ' : '') + state.skippedRows + ' row' + (state.skippedRows > 1 ? 's have' : ' has') + ' no readable month');
    if (state.future > 0) parts.push((both ? money(state.future) + ' RWF: ' : '') + 'dated in the future (' + state.futureMonths.map(mLong).join(', ') + ')');
    if (!parts.length) { dq.classList.add('hidden'); dq.innerHTML = ''; return; }
    dq.innerHTML = '<span class="h-icon" data-icon="alert"></span><div><b>' + money(out) + ' RWF is not in these figures</b>' +
      parts.join('; ') + '. These orders cannot be placed on the timeline. See <a href="#invoices" data-goto="invoices">Invoices by month</a> for the amounts as recorded.</div>';
    dq.classList.remove('hidden');
  }

  function renderKpis(months, shown, focus) {
    var perMonth = months.map(function (m) { return monthTotal(m, shown); });
    var total = perMonth.reduce(function (a, b) { return a + b; }, 0);
    var last = months[months.length - 1], partial = last === nowYm;
    var lastVal = perMonth[perMonth.length - 1], prevVal = perMonth.length > 1 ? perMonth[perMonth.length - 2] : null;
    var complete = partial ? perMonth.slice(0, -1) : perMonth;
    var avg = complete.length ? complete.reduce(function (a, b) { return a + b; }, 0) / complete.length : 0;
    var html = '';

    html += kpi('kpi-blue', 'file', focus ? 'Billed · ' + label(focus) : 'Billed in period', money(total), 'RWF',
      '<span class="kpi-delta">' + months.length + ' month' + (months.length > 1 ? 's' : '') + '</span>', sparkHtml(perMonth));

    var delta = '<span class="kpi-delta">No earlier month to compare</span>';
    if (prevVal !== null) {
      if (partial) delta = '<span class="kpi-delta">Month in progress · ' + mShort(months[months.length - 2]) + ': ' + compact(prevVal) + '</span>';
      else if (prevVal === 0) delta = '<span class="kpi-delta">Nothing billed in ' + mShort(months[months.length - 2]) + '</span>';
      else {
        var d = pct(lastVal - prevVal, prevVal);
        delta = '<span class="kpi-delta ' + (d >= 0 ? 'up' : 'down') + '">' + (d >= 0 ? '+' : '') + d + '% vs ' + mShort(months[months.length - 2]) + '</span>';
      }
    }
    html += kpi('kpi-teal', 'calendar', mLong(last) + (partial ? ' (so far)' : ''), money(lastVal), 'RWF', delta);

    html += kpi('kpi-purple', 'activity', 'Monthly average', money(avg), 'RWF',
      '<span class="kpi-delta">' + (complete.length ? complete.length + ' complete month' + (complete.length > 1 ? 's' : '') : 'No complete month yet') + '</span>');

    if (focus) {
      var all = months.reduce(function (s, m) { return s + monthTotal(m, state.insurers); }, 0);
      html += kpi('kpi-green', 'chart', 'Share of all billing', pct(total, all) + '%', '',
        '<span class="kpi-delta">of ' + compact(all) + ' RWF, all insurers</span>');
    } else {
      var unk = months.reduce(function (s, m) { return s + val(m, UNKNOWN); }, 0);
      html += unk > 0
        ? kpi('kpi-amber', 'alert', 'No insurance linked', money(unk), 'RWF',
            '<span class="kpi-delta down">' + (pct(unk, total) || '<0.1') + '% of the period · check patient insurance</span>', '', 'data-insurer="' + UNKNOWN + '" title="Show these orders"')
        : kpi('kpi-green', 'check', 'Insurance linked', '100%', '', '<span class="kpi-delta up">Every order in these months has an insurer</span>');
    }
    $('kpis').innerHTML = html;
  }

  function kpi(cls, icon, lbl, value, unit, sub, extra, attr) {
    return '<div class="kpi-card ' + cls + (attr ? ' clickable' : '') + '"' + (attr ? ' ' + attr : '') + '>' +
      '<span class="kpi-icon"><span class="h-icon" data-icon="' + icon + '"></span></span>' +
      '<div class="kpi-label">' + esc(lbl) + '</div>' +
      '<div class="kpi-value">' + value + (unit ? ' <small>' + unit + '</small>' : '') + '</div>' + sub + (extra || '') + '</div>';
  }

  function sparkHtml(values) {
    if (values.length < 3) return '';
    return '<div class="kpi-spark">' + Charts.spark(null, { values: values, color: getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#2C7BE5' }) + '</div>';
  }

  function renderTrend(months, focus) {
    var series, legend;
    if (focus) {
      series = [{ name: label(focus), values: months.map(function (m) { return val(m, focus); }), color: state.colors[focus] }];
    } else {
      var ranked = state.insurers.slice().sort(function (a, b) { return sumRange(months, b) - sumRange(months, a); })
        .filter(function (i) { return i !== UNKNOWN && sumRange(months, i) > 0; });
      var top = ranked.slice(0, TOP_N), rest = state.insurers.filter(function (i) { return top.indexOf(i) < 0; });
      series = top.map(function (ins) { return { name: ins, values: months.map(function (m) { return val(m, ins); }), color: state.colors[ins] }; });
      if (rest.some(function (i) { return sumRange(months, i) > 0; })) {
        series.push({ name: 'Other' + (rest.indexOf(UNKNOWN) >= 0 ? ' / not linked' : ''), values: months.map(function (m) { return monthTotal(m, rest); }), color: OTHER_COLOR });
      }
    }
    legend = series.map(function (s) { return '<span><i class="swatch" style="background:' + s.color + '"></i>' + esc(s.name) + '</span>'; }).join('');
    $('trendLegend').innerHTML = series.length > 1 ? legend : '';
    $('trendSub').textContent = 'RWF, gross order value' + (focus ? ' · ' + label(focus) : series.length > 1 ? ' · largest insurers stacked' : '');
    var peak = Math.max.apply(null, months.map(function (_, i) { return series.reduce(function (t, x) { return t + (x.values[i] || 0); }, 0); }));
    Charts.bars($('chartTrend'), {
      labels: months.map(mShort), series: series, stacked: true, height: 240, padLeft: 44, max: niceMax(peak),
      labelStep: months.length > 14 ? Math.ceil(months.length / 12) : 0,
      axisFmt: compact, valueFmt: function (v) { return money(v) + ' RWF'; }, title: 'Billed per month'
    });
  }

  function niceMax(v) {
    if (v <= 0) return 4;
    var step = v / 4, p = Math.pow(10, Math.floor(Math.log10(step))), f = step / p;
    f = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10;
    return f * p * 4;
  }

  function sumRange(months, ins) { return months.reduce(function (s, m) { return s + val(m, ins); }, 0); }

  function renderBars(months) {
    var rows = state.insurers.map(function (ins) { return { ins: ins, v: sumRange(months, ins) }; })
      .filter(function (r) { return r.v > 0; }).sort(function (a, b) { return b.v - a.v; });
    var total = rows.reduce(function (s, r) { return s + r.v; }, 0), max = rows.length ? rows[0].v : 1;
    $('insurerBars').innerHTML = rows.length ? rows.map(function (r) {
      var on = state.insurer === r.ins, dim = state.insurer !== 'All' && !on;
      return '<button type="button" class="bar-row rep-bar' + (on ? ' is-on' : '') + (dim ? ' is-dim' : '') + '" data-insurer="' + esc(r.ins) + '" title="' + esc(label(r.ins)) + ': ' + money(r.v) + ' RWF">' +
        '<span class="bar-label">' + esc(label(r.ins)) + '</span>' +
        '<span class="bar-track"><span class="bar-fill" style="width:' + Math.max(1, 100 * r.v / max) + '%;background:' + state.colors[r.ins] + '"></span></span>' +
        '<span class="bar-val">' + compact(r.v) + ' <small>' + pct(r.v, total) + '%</small></span></button>';
    }).join('') : emptyState('Nothing billed in this period');
  }

  function renderTable(months) {
    var n = months.length, last = months[n - 1], prev = n > 1 ? months[n - 2] : null;
    var partial = last === nowYm, spanMonths = months.slice(-12);
    /* Change compares the latest complete month with the month before it. */
    var cA = partial ? prev : last, cB = partial ? (n > 2 ? months[n - 3] : null) : prev;
    $('thLatest').textContent = mShort(last) + (partial ? ' (so far)' : '');
    $('thPrev').textContent = prev ? mShort(prev) : 'Previous';
    $('thChange').textContent = cA && cB ? mShort(cA).slice(0, 3) + ' vs ' + mShort(cB).slice(0, 3) : 'Change';
    var rows = state.insurers.map(function (ins) {
      return { ins: ins, last: val(last, ins), prev: prev ? val(prev, ins) : 0, a: cA ? val(cA, ins) : 0, b: cB ? val(cB, ins) : 0,
        total: sumRange(months, ins), trend: spanMonths.map(function (m) { return val(m, ins); }) };
    }).filter(function (r) { return r.total > 0 || r.last > 0; }).sort(function (a, b) { return b.total - a.total; });
    var grand = rows.reduce(function (s, r) { return s + r.total; }, 0);
    var sum = function (k) { return rows.reduce(function (s, r) { return s + r[k]; }, 0); };
    $('tableSub').textContent = rows.length + ' insurer' + (rows.length !== 1 ? 's' : '') + ' with billing · amounts in RWF (gross)';

    $('insurerTable').tBodies[0].innerHTML = rows.map(function (r) {
      var sel = state.insurer === r.ins;
      return '<tr class="' + (sel ? 'selected' : '') + (r.ins === UNKNOWN ? ' rep-unknown' : '') + '" data-insurer="' + esc(r.ins) + '" title="Show only ' + esc(label(r.ins)) + '">' +
        '<td><span class="rep-ins"><i class="dot-sm" style="background:' + state.colors[r.ins] + '"></i>' + esc(label(r.ins)) + '</span></td>' +
        '<td class="num">' + money(r.last) + '</td>' +
        '<td class="num muted">' + (prev ? money(r.prev) : '-') + '</td>' +
        '<td class="num">' + change(r.a, r.b, !!(cA && cB)) + '</td>' +
        '<td class="num"><b>' + money(r.total) + '</b></td>' +
        '<td class="num">' + pct(r.total, grand) + '%</td>' +
        '<td class="no-print rep-spark">' + (r.trend.length > 2 ? Charts.spark(null, { values: r.trend, color: state.colors[r.ins], width: 90, height: 22 }) : '') + '</td></tr>';
    }).join('');

    $('insurerTable').tFoot.innerHTML = '<tr><td>Total</td><td class="num">' + money(sum('last')) + '</td><td class="num">' + (prev ? money(sum('prev')) : '-') + '</td>' +
      '<td class="num">' + change(sum('a'), sum('b'), !!(cA && cB)) + '</td><td class="num">' + money(grand) + '</td><td class="num">100%</td><td class="no-print"></td></tr>';
  }

  function change(a, b, show) {
    if (!show) return '<span class="muted">-</span>';
    if (!b) return a ? '<span class="rate-pill ok">new</span>' : '<span class="muted">-</span>';
    var d = pct(a - b, b);
    return '<span class="rate-pill ' + (d >= 0 ? 'good' : d <= -20 ? 'bad' : 'warn') + '">' + (d >= 0 ? '+' : '') + d + '%</span>';
  }

  function emptyState(text) { return '<div class="empty-state"><span class="h-icon" data-icon="chart"></span><p>' + esc(text) + '</p></div>'; }

  /* ------------------------------------------------------- insurer menu */
  function buildInsurerMenu() {
    var dd = $('insurerDropdown');
    dd.querySelectorAll('.dropdown-item:not([data-val="All"])').forEach(function (n) { n.remove(); });
    state.insurers.forEach(function (ins) {
      var it = document.createElement('div');
      it.className = 'dropdown-item'; it.dataset.val = ins; it.dataset.chip = label(ins);
      it.innerHTML = '<span class="lead"><span class="ddot" style="background:' + state.colors[ins] + '"></span>' + esc(label(ins)) + '</span>';
      dd.appendChild(it);
    });
  }

  function setInsurer(ins) {
    state.insurer = (ins && ins !== state.insurer) ? ins : 'All';
    var dd = $('insurerDropdown'), chip = document.querySelector('[data-dropdown="#insurerDropdown"]');
    dd.querySelectorAll('.dropdown-item').forEach(function (i) { i.classList.toggle('selected', i.dataset.val === state.insurer); });
    chip.querySelector('.chip-value').textContent = state.insurer === 'All' ? 'All' : label(state.insurer);
    chip.classList.toggle('is-set', state.insurer !== 'All');
    render();
  }

  /* ---------------------------------------------------------------- CSV */
  function exportCsv() {
    var months = rangeMonths(); if (!months.length) return;
    var ins = state.insurer === 'All' ? state.insurers : [state.insurer];
    var q = function (s) { s = String(s); return /[",\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
    var lines = [['Month'].concat(ins.map(label)).concat(['Total']).map(q).join(',')];
    months.forEach(function (m) {
      var vals = ins.map(function (i) { return Math.round(val(m, i)); });
      lines.push([mLong(m)].concat(vals).concat([vals.reduce(function (a, b) { return a + b; }, 0)]).map(q).join(','));
    });
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'insurance-billing_' + months[0] + '_' + months[months.length - 1] + '.csv';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
  }

  /* ---------------------------------------------------------------- tabs */
  var invoicesLoaded = false;
  function showTab(key) {
    if (key !== 'invoices') key = 'overview';
    document.querySelectorAll('#repTabs [data-tab]').forEach(function (b) { var on = b.dataset.tab === key; b.classList.toggle('active', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
    $('tab-overview').classList.toggle('hidden', key !== 'overview');
    $('tab-invoices').classList.toggle('hidden', key !== 'invoices');
    $('exportCsv').classList.toggle('hidden', key !== 'overview');
    try { history.replaceState(null, '', key === 'invoices' ? '#invoices' : location.pathname + location.search); } catch (e) {}
    if (key === 'invoices') loadInvoices();
  }

  var invoicesLoading = false;
  function loadInvoices() {
    if (invoicesLoaded || invoicesLoading) return;
    invoicesLoading = true;
    var box = $('invoicesContent');
    fetch('factures.php?partial=1', { credentials: 'same-origin' })
      .then(function (res) { if (res.status === 401) { location.href = '../login.php'; throw new Error('Session expired.'); } if (!res.ok) throw new Error('HTTP ' + res.status); return res.text(); })
      .then(function (html) { box.innerHTML = html; invoicesLoaded = true; invoicesLoading = false; hydrate(box); })
      .catch(function (err) {
        console.error('[invoices]', err);
        invoicesLoading = false;
        box.innerHTML = '<div class="alert-box danger"><span class="h-icon" data-icon="alert"></span><div><b>Could not load the invoices</b>Refresh the page or open <a href="factures.php">Monthly invoices</a> directly.</div></div>';
        hydrate(box);
      });
  }

  /* -------------------------------------------------------------- wiring */
  document.addEventListener('tab:change', function (e) {
    if (!e.target.closest('#rangeTabs')) return;
    state.range = e.detail.value; if (state.months.length) render();
  });
  document.addEventListener('dropdown:select', function (e) {
    if (e.target.id !== 'insurerDropdown') return;
    state.insurer = 'x'; setInsurer(e.detail.value === 'All' ? null : e.detail.value);
  });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('#repTabs [data-tab]'); if (t) { showTab(t.dataset.tab); return; }
    t = e.target.closest('[data-goto]'); if (t) { e.preventDefault(); showTab(t.dataset.goto); window.scrollTo(0, 0); return; }
    t = e.target.closest('[data-insurer]');
    if (t && t.closest('#tab-overview')) { setInsurer(t.dataset.insurer); return; }
  });
  /* Keyboard: clickable non-button elements behave like buttons. */
  var KEYABLE = '#rangeTabs .seg-tab, #insurerDropdown .dropdown-item, #kpis .kpi-card.clickable, #insurerTable tbody tr[data-insurer]';
  function makeKeyable() {
    document.querySelectorAll(KEYABLE).forEach(function (el) {
      if (!el.hasAttribute('tabindex')) { el.setAttribute('tabindex', '0'); el.setAttribute('role', el.matches('.seg-tab') ? 'tab' : el.matches('.dropdown-item') ? 'option' : 'button'); }
    });
  }
  document.addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches(KEYABLE)) { e.preventDefault(); e.target.click(); }
  });
  new MutationObserver(makeKeyable).observe($('tab-overview'), { childList: true, subtree: true });
  makeKeyable();
  $('exportCsv').addEventListener('click', exportCsv);
  $('retryBtn').addEventListener('click', load);

  showTab(location.hash === '#invoices' ? 'invoices' : 'overview');
  load();
})();
