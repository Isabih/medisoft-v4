/* =============================================================================
   facility-dashboard.js — the district HEARTS360 dashboard, live per facility.
   Replaces the HTN tab on page-dashboard (Diabetes/Overdue tabs untouched).
   -----------------------------------------------------------------------------
   INTEGRATION: include AFTER assets/js/dashboard.js:
       <script src="assets/js/dashboard.js"></script>
       <script src="assets/js/facility-dashboard.js"></script>
   Wraps window.renderDashboardCharts, so navigation.js needs no change.
   Data: api/facility-dashboard.php + api/medication-stock.php.
   ----------------------------------------------------------------------------- */
(function () {
  'use strict';

  var loaded = false, loading = false, DATA = null, RANGE = 12, DX = 'all';
  var DX_TITLE = { all: 'All NCD patients', htn: 'Hypertension', dm: 'Diabetes (T2DM)', asthma: 'Asthma / COPD', hf: 'Heart failure' };
  var C = { good: '#1baf7a', bad: '#e34948', warn: '#eda100', blue: '#0a72e8',
            goodInk: '#0e7a55', badInk: '#c1332f', warnInk: '#8a6100', track: '#e8e7e0' };

  function $(id) { return document.getElementById(id); }
  function setText(id, v) { var el = $(id); if (el) el.textContent = v; }
  function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function ymLabel(ym) {
    var p = String(ym || '').split('-');
    var m = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][+p[1]] || '';
    return m + ' ’' + String(p[0] || '').slice(2);
  }
  function slice(a) { return RANGE >= a.length ? a : a.slice(-RANGE); }

  /* ------------------------------------------------ tiny SVG helpers ----- */
  function lineSvg(hostId, seriesArr, opts) {
    var host = $(hostId); if (!host) return;
    opts = opts || {};
    /* Render at the card's REAL pixel width: the SVG's coordinate space then
       matches the screen 1:1, so text stays crisp and nothing is stretched
       (the old preserveAspectRatio=none approach distorted labels). */
    var W = host.clientWidth || opts.w || 900, H = opts.h || 240, mL = opts.pct ? 44 : 48, mR = 34, mT = 16, mB = 22;
    var series = seriesArr.map(function (s) { return Object.assign({}, s, { values: slice(s.values) }); });
    /* null = no data for that month (API sends null when the cohort is empty): the line
       breaks there instead of dropping to a fake 0. */
    var isNum = function (v) { return v !== null && v !== undefined && !isNaN(v); };
    var all = []; series.forEach(function (s) { all = all.concat(s.values.filter(isNum)); });
    var yMax = opts.yMax || Math.ceil(Math.max.apply(null, all.concat([1])) * 1.12);
    var n = series[0].values.length;
    var X = function (i) { return mL + (W - mL - mR) * (n === 1 ? 0.5 : i / (n - 1)); };
    var Y = function (v) { return mT + (H - mT - mB) * (1 - v / yMax); };
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '" style="max-width:100%">';
    for (var g = 0; g <= 4; g++) {
      var gy = mT + (H - mT - mB) * g / 4;
      svg += '<line x1="' + mL + '" x2="' + (W - mR) + '" y1="' + gy + '" y2="' + gy + '" stroke="#e1e0d9"/>';
      svg += '<text x="' + (mL - 8) + '" y="' + (gy + 4) + '" text-anchor="end" font-size="12" fill="#6b7280">'
           + (opts.pct ? Math.round(yMax * (4 - g) / 4) + '%' : fmt(Math.round(yMax * (4 - g) / 4))) + '</text>';
    }
    /* x labels inside the chart itself (crisp, evenly spaced) */
    if (opts.xlabels) {
      var xls = opts.xlabels, stepX = Math.ceil(xls.length / Math.max(3, Math.floor((W - mL - mR) / 86)));
      for (var xi = 0; xi < xls.length; xi += stepX) {
        svg += '<text x="' + X(xi) + '" y="' + (H - 5) + '" text-anchor="' + (xi === 0 ? 'start' : 'middle') + '" font-size="11.5" fill="#6b7280">' + esc(xls[xi]) + '</text>';
      }
    }
    var labelYs = [];   /* anti-collision: keep end labels from overlapping */
    series.forEach(function (s) {
      /* split into runs of consecutive numeric points; each run is its own line/area */
      var runs = [], run = [];
      s.values.forEach(function (v, i) {
        if (isNum(v)) { run.push({ i: i, v: v }); } else if (run.length) { runs.push(run); run = []; }
      });
      if (run.length) runs.push(run);
      runs.forEach(function (r) {
        var pts = r.map(function (p) { return X(p.i).toFixed(1) + ',' + Y(p.v).toFixed(1); });
        var x0 = X(r[0].i).toFixed(1), x1 = X(r[r.length - 1].i).toFixed(1);
        if (s.area) svg += '<path d="M' + pts.join(' L') + ' L' + x1 + ' ' + Y(0) + ' L' + x0 + ' ' + Y(0) + ' Z" fill="' + s.color + '" fill-opacity="0.10"/>';
        if (r.length === 1) svg += '<circle cx="' + x0 + '" cy="' + Y(r[0].v) + '" r="3.5" fill="' + s.color + '"/>';
        else svg += '<polyline fill="none" points="' + pts.join(' ') + '" stroke="' + s.color + '" stroke-width="' + (s.width || 3) + '" stroke-linejoin="round" stroke-linecap="round"/>';
      });
      if (s.markers) s.values.forEach(function (v, i) {
        if (isNum(v)) svg += '<circle cx="' + X(i) + '" cy="' + Y(v) + '" r="3.5" fill="#fff" stroke="' + s.color + '" stroke-width="2.2"/>';
      });
      var lastI = n - 1; while (lastI > 0 && !isNum(s.values[lastI])) lastI--;
      if (!isNum(s.values[lastI])) return;                     /* nothing numeric at all */
      var lx = X(lastI), ly = Y(s.values[lastI]);
      svg += '<circle cx="' + lx + '" cy="' + ly + '" r="5" fill="#fff" stroke="' + s.color + '" stroke-width="3"/>';
      if (s.label) {
        var lbl = opts.pct ? s.values[lastI] + '%' : fmt(s.values[lastI]);
        var ty = Math.max(mT + 12, ly - 12);
        var clash = function (y) { return labelYs.some(function (p) { return Math.abs(y - p) < 16; }); };
        if (clash(ty)) { ty = ly + 18; }                     /* flip below the point   */
        while (clash(ty)) { ty += 16; }                      /* still busy: step down  */
        labelYs.push(ty);
        svg += '<text x="' + (lx + 6) + '" y="' + (ty + 4) + '" text-anchor="start" font-size="15" font-weight="800" fill="' + s.color + '"'
             + ' stroke="#fcfcfb" stroke-width="4" paint-order="stroke">' + lbl + '</text>';
      }
    });
    host.innerHTML = svg + '</svg>';
  }

  function barSvg(hostId, values, color, opts) {
    var host = $(hostId); if (!host) return;
    opts = opts || {};
    var vals = slice(values);
    var W = host.clientWidth || 900, H = opts.h || 170, mL = 30, mR = 8, mT = 18, mB = opts.xlabels ? 22 : 6;
    var maxV = Math.max.apply(null, vals.concat([1]));
    /* One outlier month (e.g. a bulk enrolment) flattens every other bar.
       If the max dwarfs the runner-up, cap the scale just above the runner-up
       and draw the capped bar with a visible "break", keeping its true label. */
    var scaleMax = maxV, capped = false;
    if (opts.capOutlier) {
      var second = 0;
      vals.forEach(function (v) { if (v < maxV && v > second) second = v; });
      if (second > 0 && maxV > 3 * second) { scaleMax = Math.ceil(second * 1.35); capped = true; }
    }
    var n = vals.length, band = (W - mL - mR) / n, bw = Math.min(44, band * 0.6);
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '" style="max-width:100%">';
    svg += '<line x1="' + mL + '" x2="' + (W - mR) + '" y1="' + (H - mB) + '" y2="' + (H - mB) + '" stroke="#c3c2b7"/>';
    vals.forEach(function (v, i) {
      var isCap = capped && v > scaleMax;
      var h = Math.max(v > 0 ? 3 : 2, (H - mT - mB) * Math.min(v, scaleMax) / scaleMax);
      var x = mL + band * i + (band - bw) / 2, y = H - mB - h;
      svg += '<rect x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + h.toFixed(1)
           + '" rx="4" fill="' + color + '" fill-opacity="' + (i === n - 1 ? 0.45 : 0.9) + '"/>';
      if (isCap) {
        /* break mark: two slanted white slashes near the top of the capped bar */
        var by = y + 14;
        svg += '<path d="M' + (x - 3) + ' ' + (by + 5) + ' L' + (x + bw + 3) + ' ' + (by - 5) + '" stroke="#fcfcfb" stroke-width="3.6"/>'
             + '<path d="M' + (x - 3) + ' ' + (by + 11) + ' L' + (x + bw + 3) + ' ' + (by + 1) + '" stroke="#fcfcfb" stroke-width="3.6"/>';
      }
      var wantLabel = v > 0 && (opts.labelAll || v === maxV || i === n - 1);
      if (wantLabel) {
        var fs = opts.labelAll ? 11 : 12;
        svg += '<text x="' + (x + bw / 2) + '" y="' + (y - 5) + '" text-anchor="middle" font-size="' + fs + '" font-weight="700" fill="#52514e"'
             + ' stroke="#fcfcfb" stroke-width="3" paint-order="stroke">' + fmt(v) + '</text>';
      }
      if (opts.xlabels) {
        var stepX = Math.ceil(n / Math.max(3, Math.floor((W - mL - mR) / 86)));
        if (i % stepX === 0)
          svg += '<text x="' + (x + bw / 2) + '" y="' + (H - 5) + '" text-anchor="middle" font-size="11.5" fill="#6b7280">' + esc(opts.xlabels[i] || '') + '</text>';
      }
    });
    host.innerHTML = svg + '</svg>';
  }

  function sparkSvg(values, color) {
    var vals = slice(values);
    var W = 92, H = 30, n = vals.length;
    var num = vals.filter(function (v) { return v !== null && v !== undefined && !isNaN(v); });
    if (!num.length) return '';
    var min = Math.min.apply(null, num), max = Math.max.apply(null, num);
    var X = function (i) { return 3 + (W - 8) * (n === 1 ? 0.5 : i / (n - 1)); };
    var Y = function (v) { return max === min ? H / 2 : 4 + (H - 10) * (1 - (v - min) / (max - min)); };
    var segs = [], seg = [];
    vals.forEach(function (v, i) {
      if (v !== null && v !== undefined && !isNaN(v)) { seg.push(X(i).toFixed(1) + ',' + Y(v).toFixed(1)); }
      else if (seg.length) { segs.push(seg); seg = []; }
    });
    if (seg.length) segs.push(seg);
    var lastI = n - 1; while (lastI > 0 && (vals[lastI] === null || vals[lastI] === undefined)) lastI--;
    return '<svg width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '">'
      + segs.map(function (p) { return '<polyline fill="none" points="' + p.join(' ') + '" stroke="#c3c2b7" stroke-width="1.6" stroke-linejoin="round"/>'; }).join('')
      + '<circle cx="' + X(lastI) + '" cy="' + Y(vals[lastI]) + '" r="3" fill="' + color + '" stroke="#fff" stroke-width="1.5"/></svg>';
  }

  function months(hostId, labels) {
    var host = $(hostId); if (!host) return;
    var ls = slice(labels);
    host.innerHTML = ls.filter(function (_, i) { return i % (ls.length > 8 ? 2 : 1) === 0; })
      .map(function (l) { return '<span>' + ymLabel(l) + '</span>'; }).join('');
  }
  function splitBar(hostId, segs, total) {
    var host = $(hostId); if (!host || !(total > 0)) return;
    host.innerHTML = segs.map(function (g) {
      return '<span style="width:' + (100 * g[1] / total) + '%;background:' + g[2] + '" title="' + esc(g[0]) + ': ' + fmt(g[1]) + '"></span>';
    }).join('');
  }
  function keys(hostId, items) {
    var host = $(hostId); if (!host) return;
    host.innerHTML = items.map(function (g) {
      return '<span><span class="fd-dot" style="background:' + g[2] + '"></span>' + esc(g[0]) + ' <b>' + fmt(g[1]) + '</b></span>';
    }).join('');
  }

  /* ---------------------------------------------------------- painting --- */
  function paintCharts() {
    var d = DATA; if (!d) return;
    var s = d.series;
    var xls = slice(s.labels).map(ymLabel);
    lineSvg('fd-trend-chart', [
      { values: s.c, color: C.good, area: true, markers: true, label: true, width: 3.2 },
      { values: s.u, color: C.bad, markers: true, label: true, width: 3 }
    ], { h: 280, pct: true, yMax: 100, xlabels: xls });
    var tm0 = $('fd-trend-months'); if (tm0) tm0.innerHTML = '';

    lineSvg('fd-protected-chart', [{ values: s.protected, color: C.good, area: true, width: 3.2, label: true }], { h: 270, xlabels: xls });
    var pm0 = $('fd-protected-months'); if (pm0) pm0.innerHTML = '';

    lineSvg('fd-growth-chart', [
      { values: s.cum, color: C.blue, width: 3, label: true },
      { values: s.uc, color: '#eb6834', width: 2.8, label: true }
    ], { h: 220, xlabels: xls });
    var gm0 = $('fd-growth-months'); if (gm0) gm0.innerHTML = '';
    barSvg('fd-monthly-chart', s.newM, C.blue, { h: 150, labelAll: true, xlabels: xls });

    lineSvg('fd-out-c-chart', [{ values: s.c, color: C.good, area: true, label: true }], { w: 360, h: 160, pct: true, yMax: 100, xlabels: xls });
    lineSvg('fd-out-u-chart', [{ values: s.u, color: C.bad, area: true, label: true }], { w: 360, h: 160, pct: true, yMax: 100, xlabels: xls });
    lineSvg('fd-out-nv-chart', [{ values: s.nv, color: C.warn, area: true, label: true }], { w: 360, h: 160, pct: true, yMax: 100, xlabels: xls });

    paintTiles();
  }

  function paintTiles() {
    var d = DATA; if (!d) return;
    var k = d.kpis, s = d.series, host = $('fd-tiles');
    if (!host) return;
    var tiles = [
      [(d.dx === 'dm' ? 'Glucose controlled' : 'BP controlled'), k.ctrl_pct + '%', C.goodInk, fmt(k.ctrl_n) + ' patients', s.c, C.good],
      [(d.dx === 'dm' ? 'Glucose not controlled' : 'BP not controlled'), k.unc_pct + '%', C.badInk, fmt(k.unc_n) + ' patients', s.u, C.bad],
      ['Patients under care', fmt(k.uc), '#0b0b0b', 'of ' + fmt(k.registered) + ' registered', s.uc, '#eb6834'],
      k.target
        ? ['Target reached', k.target_pct + '%', '#1a6ee0', fmt(k.registered) + ' of ' + fmt(k.target) + ' target', s.cum, C.blue]
        : ['Ever registered', fmt(k.registered), '#0b0b0b', 'cumulative', s.cum, C.blue],
      ['No reading 3+ months', k.nv_pct + '%', C.warnInk, fmt(k.nv_n) + ' of ' + fmt(k.den) + ' patients', s.nv, C.warn],
      ['12-mo lost to follow-up', k.ltfu_pct + '%', '#b4522b', fmt(k.ltfu_n) + ' patients', null, null],
      ['Crisis BP alerts', String(k.crisis), C.badInk, 'latest reading ≥180/110', null, null]
    ];
    host.innerHTML = tiles.map(function (t) {
      return '<div class="fd-tile"><div class="tl">' + esc(t[0]) + '</div>'
        + '<div class="tv" style="color:' + t[2] + '">' + esc(t[1]) + '</div>'
        + '<div class="tf"><span class="ts">' + esc(t[3]) + '</span>'
        + (t[4] ? sparkSvg(t[4], t[5]) : '') + '</div></div>';
    }).join('');
  }

  function paint(d) {
    // Defensive (added 2026-09-20 by a parallel fix, kept on merge 2026-09-22):
    // every read below assumes d.kpis exists. The load path now screens
    // degraded payloads before calling paint(), so this is a second net.
    if (!d || !d.kpis) {
      fdBlankFigures();
      fdNote('Dashboard data is incomplete for this facility right now — please refresh in a moment.', true);
      return;
    }
    DATA = d;
    var CTRL_LABEL = (d.dx === 'dm') ? 'Glucose controlled' : 'BP controlled';
    document.querySelectorAll('#page-dashboard .fd-cap h3, #page-dashboard .fd-mini-meta').forEach(function (el) {
      if (/BP controlled|Glucose controlled/.test(el.textContent)) { el.innerHTML = el.innerHTML.replace(/BP controlled|Glucose controlled/g, CTRL_LABEL); }
    });
    var k = d.kpis, pr = d.protocol, t = d.today || {};
    var todayLine = '';
    if (t && (t.seen || t.bp_taken)) todayLine = ' · today: ' + (t.seen || 0) + ' patients seen, ' + (t.bp_taken || 0) + ' BP taken';
    else if (t && (t.booked != null)) todayLine = ' · today: ' + t.seen + ' seen, ' + t.arrived + ' waiting, ' + t.booked + ' expected';
    setText('fd-updated', 'Live from this facility’s EMR · queried ' + d.queried + todayLine);
    /* Say which cohort this page is: the Patients register's Hypertension tab, not "All patients". */
    (function () {
      var h = document.querySelector('#page-dashboard .ncd-main-title, .ncd-dash-header .ncd-main-title');
      if (!h) return;
      var sub = document.getElementById('fd-cohort-line');
      if (!sub) { sub = document.createElement('div'); sub.id = 'fd-cohort-line'; sub.style.cssText = 'font-size:12px;color:var(--fd-muted);margin-top:2px'; h.insertAdjacentElement('afterend', sub); }
      sub.textContent = (DX_TITLE[d.dx || DX] || 'This') + ' cohort = the Patients page › ' + (DX_TITLE[d.dx || DX] || '') + ' tab (' + fmt(k.registered) + ' registered). Every figure here is computed by the same rules as that tab' + ((d.dx || DX) === 'dm' ? ' · control = glucose < 126 mg/dL' : ' · control = BP < 140/90') + '.';
    })();

    /* hero */
    setText('fd-hero-pct', k.ctrl_pct);
    setText('fd-hero-sub', fmt(k.ctrl_n) + ' of ' + fmt(k.den)
      + (d.dx === 'dm' ? ' patients under care had glucose below 126 mg/dL at their latest reading.' : ' patients under care had blood pressure below 140/90 at their latest visit.'));
    document.querySelectorAll('#page-dashboard .fd-subtxt').forEach(function (el) {
      if (/140\/90|126 mg/.test(el.textContent)) { el.textContent = d.dx === 'dm' ? 'with glucose <126 mg/dL at their latest reading in the trailing 3 months' : 'with BP <140/90 at their latest visit in the trailing 3 months'; }
    });
    splitBar('fd-hero-split', [
      ['Controlled', k.ctrl_n, C.good], ['Not controlled', k.unc_n, C.bad], ['No reading 3+ mo', k.nv_n, C.warn]
    ], k.den);
    keys('fd-hero-keys', [
      ['Controlled', k.ctrl_n, C.good], ['Not controlled', k.unc_n, C.bad], ['No reading 3+ mo', k.nv_n, C.warn]
    ]);

    /* protocol mini (hero card) */
    setText('fd-proto-pct', pr.action_pct == null ? 'n/a' : pr.action_pct + '%');
    splitBar('fd-proto-split', [
      ['On time', pr.on_time, C.good], ['Late', pr.late, C.warn], ['Missed', pr.missed, C.bad]
    ], pr.episodes);
    keys('fd-proto-keys', [
      ['On time', pr.on_time, C.good], ['Late', pr.late, C.warn], ['Missed', pr.missed, C.bad]
    ]);

    /* cascade mini (hero card) */
    var casc = $('fd-casc');
    if (casc) {
      var st = [];
      if (d.cascade.target) st.push(['Catchment target', d.cascade.target, '#8e8e8e']);
      st.push(['Registered', d.cascade.registered, '#4e97f0']);
      st.push(['Under care', d.cascade.uc, '#1a6ee0']);
      st.push([CTRL_LABEL, d.cascade.ctrl, C.good]);
      var base = st[0][1] || 1;
      var steps = [null,
        d.cascade.target ? Math.round(100 * d.cascade.registered / d.cascade.target) + '% of the estimated burden reached' : null,
        Math.round(100 * d.cascade.uc / Math.max(1, d.cascade.registered)) + '% of registered remain in care',
        /* same denominator as the hero card and the register (under care, 3+ months enrolled),
           so the page never shows two different "controlled" percentages */
        (k.ctrl_pct == null ? Math.round(100 * d.cascade.ctrl / Math.max(1, d.cascade.uc)) : k.ctrl_pct) + '% of those under care 3+ months controlled'];
      if (!d.cascade.target) steps = [null, steps[2], steps[3]];
      casc.innerHTML = st.map(function (g, i) {
        var p = Math.round(1000 * g[1] / base) / 10; if (p >= 10) p = Math.round(p);
        var stepTxt = steps[i] ? '<div class="gc-step">↳ <b>' + esc(steps[i].split(' ')[0]) + '</b> ' + esc(steps[i].split(' ').slice(1).join(' ')) + '</div>' : '';
        return stepTxt + '<div class="gc-row"><span class="cl">' + esc(g[0]) + '</span>'
          + '<span class="cb"><i style="width:' + Math.max(2, p) + '%;background:' + g[2] + '"></i></span>'
          + '<span class="cv">' + fmt(g[1]) + '</span><span class="cp" style="color:' + g[2] + '">' + p + '%</span></div>';
      }).join('');
      setText('fd-casc-m', d.cascade.target ? 'catchment target ' + fmt(d.cascade.target) + ' people' : '% of registered');
    }

    /* follow-up card (middle column) */
    splitBar('fd-fu-split', [
      ['On time (≤45 d)', pr.on_time, C.good], ['Late (46–90 d)', pr.late, C.warn], ['Missed (>90 d)', pr.missed, C.bad]
    ], pr.episodes);
    keys('fd-fu-keys', [
      ['On time', pr.on_time, C.good], ['Late', pr.late, C.warn], ['Missed', pr.missed, C.bad]
    ]);
    var fi = $('fd-fu-inertia');
    if (fi) fi.innerHTML = 'Therapeutic inertia: <b>' + (pr.inertia_pct == null ? 'n/a' : pr.inertia_pct + '%')
      + '</b> — ' + fmt(pr.inertia) + ' of ' + fmt(pr.pairs) + ' repeat visits changed nothing despite uncontrolled BP';

    /* needs attention */
    var att = $('fd-att');
    if (att) {
      att.innerHTML = [
        [k.overdue_n == null ? '—' : k.overdue_n, 'missed appointments · booking passed, not seen since (3 mo)', C.bad],
        [k.ltfu_n, 'lost to follow-up (12 mo)', C.warn],
        [k.preltfu_n, 'not seen 6+ months · 6–12 months since last contact', '#ec835a'],
        [k.crisis, 'crisis-range latest reading (≥180/110)', C.bad]
      ].map(function (r) {
        return '<li><span class="d" style="background:' + r[2] + '"></span><b>' + (r[0] === '—' ? '—' : fmt(r[0])) + '</b><span>' + esc(r[1]) + '</span></li>';
      }).join('');
    }

    /* details */
    setText('fd-protected-count', fmt(k.ctrl_n) + ' patients');
    var gl = $('fd-growth-m');
    if (gl) gl.innerHTML =
      '<span style="margin-right:12px"><span class="fd-dot" style="background:' + C.blue + '"></span>Registered <b>' + fmt(k.registered) + '</b></span>' +
      '<span><span class="fd-dot" style="background:#eb6834"></span>Under care <b>' + fmt(k.uc) + '</b></span>';
    setText('fd-outcomes-sub', 'Cohort: ' + fmt(k.den) + ' patients under care, registered more than 3 months ago');
    setText('fd-out-c', k.ctrl_pct + '%'); setText('fd-out-c-meta', fmt(k.ctrl_n) + ' patients');
    setText('fd-out-u', k.unc_pct + '%'); setText('fd-out-u-meta', fmt(k.unc_n) + ' patients');
    setText('fd-out-nv', k.nv_pct + '%'); setText('fd-out-nv-meta', fmt(k.nv_n) + ' patients');

    /* quarterly cohorts */
    var qh = $('fd-cohorts');
    if (qh) {
      qh.innerHTML = (d.cohorts && d.cohorts.length) ? d.cohorts.map(function (q) {
        var seenP = q.n ? Math.round(100 * q.seen / q.n) : 0;
        var ctrlP = q.n ? Math.round(100 * q.ctrl / q.n) : 0;
        return '<div class="gc-row" style="grid-template-columns:70px minmax(0,1fr) 150px">'
          + '<span class="cl">' + esc(q.q) + '</span>'
          + '<span class="cb" style="height:16px"><i style="width:' + Math.max(2, ctrlP) + '%;background:' + C.good + '"></i></span>'
          + '<span class="ts" style="font-size:11px;color:#52514e">' + fmt(q.n) + ' registered · ' + seenP + '% seen · <b>' + ctrlP + '% controlled</b></span></div>';
      }).join('') : '<div class="fd-mini-meta">No complete enrolment quarters in the window yet.</div>';
    }

    /* retention row */
    setText('fd-ret-overdue', fmt(k.overdue_n));
    setText('fd-ret-preltfu', fmt(k.preltfu_n));
    setText('fd-ret-ltfu', k.ltfu_pct + '%');
    setText('fd-ret-ltfu-meta', fmt(k.ltfu_n) + ' of ' + fmt(k.registered) + ' registered, no visit in 12 months');

    /* protocol section */
    setText('fd-p5-pct', pr.action_pct == null ? 'n/a' : pr.action_pct + '%');
    splitBar('fd-p5-split', [
      ['On time (≤45 d)', pr.on_time, C.good], ['Late (46–90 d)', pr.late, C.warn], ['Missed (>90 d)', pr.missed, C.bad]
    ], pr.episodes);
    keys('fd-p5-keys', [
      ['On time', pr.on_time, C.good], ['Late', pr.late, C.warn], ['Missed', pr.missed, C.bad],
      ['Uncontrolled readings in 12 months (episodes, not patients)', pr.episodes, '#898781']
    ]);
    setText('fd-p5-inertia', pr.inertia_pct == null ? 'n/a' : pr.inertia_pct + '%');
    var im = $('fd-p5-inertia-meta');
    if (im) im.textContent = fmt(pr.inertia) + ' of ' + fmt(pr.pairs) + ' repeat visits changed nothing despite uncontrolled BP';
    var tr = d.triple || {};
    setText('fd-p5-triple', tr.any_rx ? Math.round(100 * tr.triple / tr.any_rx) + '%' : 'n/a');
    var tm = $('fd-p5-triple-meta');
    if (tm) tm.textContent = tr.any_rx
      ? fmt(tr.triple) + ' of ' + fmt(tr.any_rx) + ' patients ever prescribed anti-hypertensives'
      : 'prescription records not available';
    setText('fd-p5-crisis', k.crisis);

    /* comorbidity + pyramid */
    var cm = d.comorbid;
    setText('fd-com-both', cm ? fmt(cm.both) : '—');
    var cmeta = $('fd-com-meta');
    if (cmeta) cmeta.textContent = cm
      ? (cm.htn ? Math.round(100 * cm.both / cm.htn) : 0) + '% of the ' + fmt(cm.htn)
        + ' patients with a recorded HTN diagnosis also carry a diabetes diagnosis — tighter targets, closer follow-up'
      : 'diagnosis records not available in this database';
    var py = $('fd-pyramid');
    if (py && !d.pyramid) { py.innerHTML = '<div class="fd-mini-meta">Birth dates not recorded in this database.</div>'; py = null; }
    if (py) {
      var bands = ['18–29', '30–49', '50–69', '70+'];
      var f = [0, 0, 0, 0], m = [0, 0, 0, 0];
      (d.pyramid || []).forEach(function (r) { (r.sex === 'Female' ? f : m)[r.band] += r.n; });
      var mx = Math.max.apply(null, f.concat(m).concat([1]));
      py.innerHTML = bands.map(function (b, i) {
        return '<div style="display:grid;grid-template-columns:1fr 44px 1fr;gap:6px;align-items:center;padding:3px 0;font-size:11px;color:#52514e">'
          + '<div style="display:flex;justify-content:flex-end"><span title="Female ' + b + ': ' + f[i] + '" style="height:12px;border-radius:6px 0 0 6px;background:#e87ba4;width:' + (92 * f[i] / mx) + '%"></span></div>'
          + '<div style="text-align:center">' + b + '</div>'
          + '<div><span title="Male ' + b + ': ' + m[i] + '" style="display:block;height:12px;border-radius:0 6px 6px 0;background:#0a72e8;width:' + (92 * m[i] / mx) + '%"></span></div></div>';
      }).join('') + '<div class="fd-keys" style="justify-content:center"><span><span class="fd-dot" style="background:#e87ba4"></span>Female</span><span><span class="fd-dot" style="background:#0a72e8"></span>Male</span></div>';
    }

    paintCharts();
  }

  function paintStock(rows) {
    var host = $('fd-stock');
    if (!host) return;
    rows = Array.isArray(rows) ? rows : [];
    if (!rows.length) { host.innerHTML = '<li><span></span><b>—</b><span>no stock data in this module</span></li>'; return; }
    var withBal = rows.map(function (r) {
      return { name: r.name || r.medication_name || r.drug_name || 'Drug',
               bal: +(r.balance != null ? r.balance : (r.stock != null ? r.stock : (r.quantity != null ? r.quantity : (r.on_hand != null ? r.on_hand : 0)))),
               re: +(r.reorder_level != null ? r.reorder_level : (r.min_level != null ? r.min_level : 100)) };
    }).sort(function (a, b) { return (a.bal / Math.max(1, a.re)) - (b.bal / Math.max(1, b.re)); }).slice(0, 6);
    var mx = Math.max.apply(null, withBal.map(function (r) { return r.bal; }).concat([1]));
    host.innerHTML = withBal.map(function (r) {
      var col = r.bal <= 0 ? C.bad : (r.bal <= r.re ? C.warn : C.good);
      return '<li><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(r.name) + '</span>'
        + '<span class="sb"><i style="width:' + Math.max(3, 100 * r.bal / mx) + '%;background:' + col + '"></i></span>'
        + '<b style="color:' + (r.bal <= r.re ? col : '#0b0b0b') + '">' + fmt(r.bal) + '</b></li>';
    }).join('');
    var low = withBal.filter(function (r) { return r.bal <= r.re; }).length;
    setText('fd-stock-m', low ? low + ' at or below reorder level' : 'all above reorder level');
  }

  /* ------------------------------------------------------------- wiring -- */
  function wireDxTabs() {
    var grp = $('fd-dx-tabs');
    if (!grp || grp._wired) return;
    grp._wired = true;
    grp.addEventListener('click', function (e) {
      var tab = e.target.closest('.disease-tab'); if (!tab) return;
      var dx = tab.getAttribute('data-dx') || 'all';
      if (dx === DX) return;
      DX = dx;
      grp.querySelectorAll('.disease-tab').forEach(function (t) { t.classList.toggle('active', t === tab); });
      setText('fd-title', (DX_TITLE[DX] || 'NCD') + ' · this facility');
      loaded = false;
      loadFacilityDashboard(true);
    });
    /* tab counts = registered per cohort, from the register's own cohort_counts (one call,
       same rule, same numbers as the Patients page's tabs) */
    fetch('api/patients.php?summary=1&dx=all', { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (j) {
        var cc = j && j.cohort_counts;
        ['all', 'htn', 'dm', 'asthma', 'hf'].forEach(function (dx) {
          var el = grp.querySelector('[data-fd-count="' + dx + '"]'); if (!el) return;
          if (cc && cc[dx] != null) { el.textContent = fmt(cc[dx]); return; }
          if (dx === 'all' && j && j.data) { el.textContent = fmt(j.data.total || 0); return; }
          /* older server: fall back to one summary per cohort */
          fetch('api/patients.php?summary=1&dx=' + dx, { credentials: 'same-origin' }).then(function (r) { return r.json(); })
            .then(function (k) { if (k && k.data) el.textContent = fmt(k.data.total || 0); })
            .catch(function () { /* count stays – */ });
        });
      })
      .catch(function () { /* counts stay – */ });
  }

  function wireChips() {
    wireDxTabs();
    var grp = $('fd-chips');
    if (!grp || grp._wired) return;
    grp._wired = true;
    grp.addEventListener('click', function (e) {
      var btn = e.target.closest('.fd-chip'); if (!btn) return;
      RANGE = +btn.getAttribute('data-range') || 12;
      grp.querySelectorAll('.fd-chip').forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      paintCharts();
    });
  }

  /* Blank every live figure to an em dash and clear the bars/charts.
     Reporting rule: a figure that could not be computed must never render as
     0 or keep a stale value from a previous facility - a 0 is a claim. Called
     whenever the payload is degraded or paint() throws (2026-09-10). */
  function fdBlankFigures() {
    var DASH = '–';
    ['fd-casc-m','fd-com-both','fd-hero-pct','fd-hero-sub','fd-out-c','fd-out-c-meta',
     'fd-out-nv','fd-out-nv-meta','fd-out-u','fd-out-u-meta','fd-outcomes-sub',
     'fd-p5-crisis','fd-p5-inertia','fd-p5-inertia-meta','fd-p5-pct','fd-p5-triple',
     'fd-p5-triple-meta','fd-protected-count','fd-proto-pct','fd-proto-txt','fd-fu-inertia',
     'fd-ret-ltfu','fd-ret-ltfu-meta','fd-ret-overdue','fd-ret-preltfu',
     'fd-stock-m','fd-updated'].forEach(function (id) { setText(id, DASH); });
    ['fd-fu-split','fd-hero-split','fd-p5-split','fd-proto-split','fd-tiles',
     /* regions paint() writes as raw HTML - not reachable via setText */
     'fd-casc','fd-cohorts','fd-att','fd-com-meta','fd-hero-keys','fd-proto-keys','fd-fu-keys',
     'fd-p5-keys','fd-growth-m','fd-proto-m','fd-fu-m','fd-pyramid','fd-trend-months',
     'fd-protected-months','fd-growth-months'].forEach(function (id) {
      var el = $(id); if (el) { el.innerHTML = ''; }
    });
    // Trend charts must not keep the previous facility's line on screen.
    var host = $('dash-view-htn');
    if (host) {
      host.querySelectorAll('svg, canvas').forEach(function (c) {
        if (c.tagName === 'CANVAS') { var x = c.getContext && c.getContext('2d'); if (x) { x.clearRect(0, 0, c.width, c.height); } }
        else { c.innerHTML = ''; }
      });
    }
    DATA = null;
    try { fdBanner(''); } catch (e) { /* banner is cosmetic */ }
  }

  /* A non-destructive banner above the cards (fdNote() overwrites the
     "Needs attention" panel, which is fine for a hard error but wrong when
     there ARE figures worth reading). Used to explain data gaps. */
  function fdBanner(html) {
    var host = $('dash-view-htn'); if (!host) return;
    var el = $('fd-databanner');
    if (!html) { if (el) { el.remove(); } return; }
    if (!el) {
      el = document.createElement('div');
      el.id = 'fd-databanner';
      el.style.cssText = 'margin:0 0 14px;padding:10px 14px;border-radius:10px;'
        + 'background:#fff8e6;border:1px solid #f0dca8;color:#6b5312;font-size:12.5px;line-height:1.5';
      host.insertBefore(el, host.firstChild);
    }
    el.innerHTML = html;
  }

  /* Present what this facility genuinely cannot report as "–" plus a reason,
     never as 0. A 0% control rate at a facility with no blood-pressure
     readings is a false claim about patient care (2026-09-10). */
  function fdApplyDataGaps(d) {
    var DASH = '–';
    var notes = (d.notes || []).slice();

    if (d.has_data === false) {
      fdBlankFigures();
      setText('fd-updated', 'Live from this facility’s EMR · queried ' + (d.queried || DASH));
      fdBanner('<b>No NCD records found in this facility’s Medisoft database yet.</b> '
             + 'Nothing is shown rather than 0% — figures will appear once hypertension '
             + 'diagnoses and blood-pressure readings are recorded.');
      return;
    }

    if (d.has_bp === false) {
      /* EVERY measure below is derived from a blood-pressure reading, so with
         none in the window they are all unknowable - not zero. Left as printed
         numbers they read as real clinical results: "0% controlled",
         "100% lost to follow-up", "0 crisis alerts". Blank the lot. What stays
         is what `ncds` alone genuinely supports: the register count, the
         enrolment curve and the comorbidity count. */
      ['fd-hero-pct','fd-out-c','fd-out-c-meta','fd-out-u','fd-out-u-meta','fd-out-nv','fd-out-nv-meta',
       'fd-protected-count','fd-proto-pct','fd-proto-txt','fd-p5-pct','fd-p5-crisis','fd-p5-inertia',
       'fd-p5-inertia-meta','fd-p5-triple','fd-p5-triple-meta','fd-ret-overdue','fd-ret-preltfu',
       'fd-ret-ltfu','fd-ret-ltfu-meta','fd-fu-inertia'
      ].forEach(function (id) { setText(id, DASH); });
      setText('fd-hero-sub', fmt(d.kpis && d.kpis.registered) + ' patients on the hypertension register. '
            + 'No blood-pressure reading in the last 3 months, so no control measure can be calculated.');
      setText('fd-outcomes-sub', 'Awaiting blood-pressure readings.');
      /* legends, split bars, cohort table and every BP-derived chart */
      ['fd-hero-split','fd-hero-keys','fd-proto-split','fd-proto-keys','fd-p5-split','fd-p5-keys',
       'fd-fu-split','fd-fu-keys','fd-casc','fd-cohorts','fd-trend-chart','fd-trend-months',
       'fd-protected-chart','fd-protected-months','fd-out-c-chart','fd-out-u-chart','fd-out-nv-chart',
       'fd-monthly-chart'].forEach(function (id) { var el = $(id); if (el) el.innerHTML = ''; });
      setText('fd-casc-m', DASH);
      /* growth legend reads "Registered N · Under care M"; the second half is
         BP-derived, so keep only the register count. */
      var gm = $('fd-growth-m');
      if (gm) {
        gm.innerHTML = '<span style="margin-right:12px"><span class="fd-dot" style="background:' + C.blue
          + '"></span>Registered <b>' + fmt(d.kpis && d.kpis.registered) + '</b></span>';
      }
      /* "Needs attention" is written as raw HTML in paint(), so it cannot be
         blanked by id. Every one of its four counts is BP-derived - and with no
         readings the LTFU rule marks the ENTIRE register lost to follow-up,
         which is how a 267-patient facility was told "267 lost to follow-up". */
      var att = $('fd-att');
      if (att) {
        /* the panel's own <li> is display:grid (dot | number | label); a plain
           text item must opt out or it wraps one word per line. */
        att.innerHTML = '<li style="display:block;list-style:none;color:#6b7280;font-size:12.5px;line-height:1.5">'
          + 'Overdue, lost-to-follow-up and crisis counts all need a blood-pressure reading date. '
          + 'None recorded in this facility’s EMR, so none are shown.</li>';
      }
      /* Tiles: keep only the ones that do not need a reading. */
      var tiles = $('fd-tiles');
      if (tiles) {
        [].slice.call(tiles.children).forEach(function (c) {
          var lbl = (c.querySelector('.tl') || {}).textContent || '';
          if (!/ever registered|target reached/i.test(lbl)) { c.style.display = 'none'; }
        });
      }
      notes.unshift('<b>No blood-pressure reading in the last 3 months.</b> The register and enrolment '
                  + 'figures are real; every control, follow-up and crisis measure is hidden because it '
                  + 'cannot be calculated — not because it is zero.');
    }

    /* The stock panel falls back to api/medication-stock.php, which is THIS
       module's own NCD stock - correct for the facility the module is installed
       at, wrong for any other. If the facility's EMR has no stock table, say so
       rather than showing another facility's shelves. */
    if (d.capabilities && d.capabilities.stock === false) {
      var st = $('fd-stock'); if (st) { st.innerHTML = ''; }
      setText('fd-stock-m', 'not available from this facility’s EMR');
      notes.push('No `stock` table in this facility’s Medisoft schema, so drug stock is not shown.');
    }

    fdBanner(notes.length ? notes.map(function (n) { return '<div>' + n + '</div>'; }).join('') : '');
  }

  /* Step-by-step fix, chosen from the error text (2026-09-30). Shown only after
     the automatic retries and the server's own repair attempt have all failed. */
  function fdHelp(reason) {
    var r = String(reason || '').toLowerCase();
    var esc = function (t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
    var title, steps;
    if (/undefined function|failed opening required|no such file|failed to open stream|class .* not found/.test(r)) {
      title = 'Some HEARTS360 program files are missing on this computer.';
      steps = ['The update was copied without all its new files (for example <code>includes/cohort_rules.php</code>).',
               'On this computer, in the <code>hearts360</code> folder, run <code>git pull</code> - or copy the whole folder again from a working computer.',
               'Reload this page (Ctrl+F5).'];
    } else if (/1055|only_full_group_by|1114|is full|1163|blob\/text|1142|command denied/.test(r)) {
      title = 'This database server uses stricter settings than the one the module was built on.';
      steps = ['Reload this page (Ctrl+F5) - the module now adjusts its own connection for this.',
               'If this message stays, open <a href="db/errorlog.php" target="_blank">db/errorlog.php</a> and send the last line to Medisoft support.'];
    } else if (/2002|2003|refused|gone away|no route|getaddrinfo|database unavailable|connection/.test(r)) {
      title = 'The dashboard cannot reach the MySQL database.';
      steps = ['Open the <b>XAMPP Control Panel</b> on the server computer.',
               'Check that <b>MySQL</b> shows <b>Running</b> (green). If not, click <b>Start</b>.',
               'Wait 20 seconds, then reload this page (Ctrl+F5).'];
    } else if (/1045|access denied/.test(r)) {
      title = 'MySQL refused the database login.';
      steps = ['The database user or password in <code>medisoft\\link.php</code> no longer matches MySQL.',
               'Ask the system administrator to correct it (the same login the rest of Medisoft uses).',
               'Reload this page.'];
    } else if (/1049|unknown database/.test(r)) {
      title = 'The Medisoft database name is wrong.';
      steps = ['Open <code>hearts360\\.env</code> and check <b>MEDISOFT_DB</b> (for example <code>zaza_445</code>).',
               'Save, then reload this page.'];
    } else if (/1146|doesn.t exist|1449|definer|1356|view|unknown column|1054/.test(r)) {
      title = 'A table or view the dashboard reads is missing or broken.';
      steps = ['Open <a href="db/migrate.php?action=up" target="_blank">db/migrate.php?action=up</a> - it creates anything missing.',
               'Open <a href="db/host-views.php" target="_blank">db/host-views.php</a> - it repairs the Medisoft NCD views.',
               'Reload this page.'];
    } else if (/timeout|max_execution|lock wait|1205|deadlock|1213/.test(r)) {
      title = 'The database was busy (another job was using it).';
      steps = ['Wait one minute, then reload this page.',
               'If it keeps happening, run <code>bin\\run_recompute.bat</code> once outside working hours.'];
    } else {
      title = 'The dashboard could not build its figures.';
      steps = ['Reload this page (Ctrl+F5).',
               'Open <a href="db/sweep.php" target="_blank">db/sweep.php</a> and look for a <b>FAIL</b> line.',
               'Open <a href="db/errorlog.php" target="_blank">db/errorlog.php</a> - it shows the exact error.',
               'Send that error line to Medisoft support.'];
    }
    /* #fd-att is a <ul> whose <li> rows are a 3-column KPI grid - the help is built
       from plain block elements with its own spacing so that styling cannot squeeze it. */
    var html = '<div style="display:block;width:100%;color:#1f2a37;font-size:12.5px;line-height:1.45">'
      + '<div style="font-weight:700;font-size:13.5px;margin:2px 0 4px">' + title + '</div>'
      + '<div style="color:#b3261e;margin-bottom:8px">Figures are hidden rather than shown as zero.</div>'
      + steps.map(function (s, i) {
          return '<div style="display:flex;gap:8px;align-items:flex-start;padding:6px 0;border-top:1px solid #eee">'
               + '<span style="flex:none;width:20px;height:20px;border-radius:50%;background:#0a72e8;color:#fff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center">' + (i + 1) + '</span>'
               + '<span style="flex:1;min-width:0;overflow-wrap:anywhere">' + s + '</span></div>';
        }).join('')
      + (reason ? '<details style="margin-top:6px;color:#6b7280"><summary style="cursor:pointer">Technical detail</summary>'
               + '<code style="display:block;white-space:pre-wrap;overflow-wrap:anywhere;font-size:11px;margin-top:4px">' + esc(reason).slice(0, 400) + '</code></details>' : '')
      + '</div>';
    var host = document.getElementById('fd-att') || document.getElementById('fd-hero-sub');
    if (host) host.innerHTML = '<li style="display:block;border:none;padding:0">' + html + '</li>';
  }

  function fdNote(msg, isError) {
    var el = document.getElementById('fd-att') || document.getElementById('fd-hero-sub');
    if (el) el.innerHTML = '<div style="font-size:12px;color:' + (isError ? '#b3261e' : '#6b7280') + ';padding:4px 0">' + msg + '</div>';
  }

  /* -------- page loader: staged progress bar shown while the EMR queries run.
     A single PHP call gives no true progress, so the bar advances through
     labelled stages and eases toward ~92%, then snaps to 100% when data lands. */
  var ldT = null;
  function fdLoader(on) {
    var el = $('fd-loader');
    if (!on) {
      if (el) {
        clearInterval(ldT); ldT = null;
        var bar = $('fd-loader-bar'), pc = $('fd-loader-pc'), tx = $('fd-loader-tx');
        if (bar) bar.style.width = '100%';
        if (pc) pc.textContent = '100%';
        if (tx) tx.textContent = 'Drawing charts…';
        setTimeout(function () { var e2 = $('fd-loader'); if (e2 && e2.parentNode) e2.parentNode.removeChild(e2); }, 400);
      }
      return;
    }
    if (el) return;
    var host = $('dash-view-htn'); if (!host) return;
    el = document.createElement('div');
    el.id = 'fd-loader';
    el.innerHTML =
      '<style>@keyframes fdspin{to{transform:rotate(360deg)}}</style>' +
      '<div style="display:flex;align-items:center;gap:14px;padding:14px 16px;margin:0 0 14px;background:#fff;' +
        'border:1px solid #e1e0d9;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.05)">' +
        '<div style="width:26px;height:26px;border:3px solid #e8e7e0;border-top-color:#0a72e8;border-radius:50%;' +
          'animation:fdspin .8s linear infinite;flex:none"></div>' +
        '<div style="flex:1;min-width:0">' +
          '<div style="display:flex;justify-content:space-between;align-items:baseline;font-size:12.5px;color:#52514e;margin-bottom:6px">' +
            '<span id="fd-loader-tx">Connecting to the EMR database…</span>' +
            '<b id="fd-loader-pc" style="color:#0a72e8;font-size:13px">0%</b></div>' +
          '<div style="height:8px;background:#e8e7e0;border-radius:4px;overflow:hidden">' +
            '<div id="fd-loader-bar" style="height:100%;width:0%;background:linear-gradient(90deg,#0a72e8,#1baf7a);' +
              'border-radius:4px;transition:width .25s ease"></div></div>' +
        '</div></div>';
    host.insertBefore(el, host.firstChild);
    var p = 0;
    ldT = setInterval(function () {
      p += (92 - p) * 0.04;
      var bar = $('fd-loader-bar'), pc = $('fd-loader-pc'), tx = $('fd-loader-tx');
      if (bar) bar.style.width = p.toFixed(1) + '%';
      if (pc) pc.textContent = Math.round(p) + '%';
      if (tx) tx.textContent =
        p < 22 ? 'Connecting to the EMR database…' :
        p < 45 ? 'Reading the hypertension register…' :
        p < 65 ? 'Computing 12-month control trends…' :
        p < 80 ? 'Computing protocol adherence & cohorts…' :
                 'Almost there — finalising figures…';
    }, 200);
  }

  async function loadFacilityDashboard(force) {
    if (loading) return;
    if (loaded && !force) return;
    loading = true;
    wireChips();
    var hero = document.getElementById('fd-hero-pct');
    if (hero && !loaded) hero.textContent = '…';
    if (!loaded) fdLoader(true);
    try {
      /* SELF-RECOVERY (2026-09-30): a failed or degraded answer is retried before
         anything is shown - most failures are transient (MySQL still starting, a
         migration or the nightly job holding a table, a view the server repairs on
         the first failed call). Attempt 2 bypasses the 120 s cache; attempt 3 also
         asks the server to repair views / module tables first (?heal=1). Only when
         all three fail does the user see anything - a step-by-step fix, not a
         bare error. */
      var res = null, txt = '', d = null;
      for (var attempt = 1; attempt <= 3; attempt++) {
        if (attempt > 1) {
          var tx0 = $('fd-loader-tx'); if (tx0) tx0.textContent = 'Reconnecting to the EMR (attempt ' + attempt + ' of 3)…';
          await new Promise(function (r) { setTimeout(r, attempt === 2 ? 1500 : 3000); });
        }
        try {
          res = await fetch('api/facility-dashboard.php?dx=' + encodeURIComponent(DX)
                            + (attempt > 1 ? '&fresh=1' : '') + (attempt > 2 ? '&heal=1' : ''),
                            { credentials: 'same-origin' });
          txt = await res.text();
          try { d = JSON.parse(txt); } catch (pe) { d = null; }
        } catch (ne) { res = null; txt = String(ne.message || ne); d = null; }
        var good = d && d.ok && d.kpis && d.source !== 'empty-backend-placeholder';
        var authErr = d && d.context && d.context.code === 'auth';   /* not signed in: retrying won't help */
        if (good || authErr) break;
        console.warn('[facility-dashboard] attempt ' + attempt + ' failed:', res && res.status, d || txt.slice(0, 300));
      }
      if (!d) {
        console.error('[facility-dashboard] endpoint did not return JSON (HTTP ' + (res ? res.status : 'no response') + '):', txt.slice(0, 300));
        fdBlankFigures();
        fdHelp((res ? 'HTTP ' + res.status + ' - ' : '') + (txt.slice(0, 300) || 'empty response'));
        fdLoader(false); loading = false; return;
      }
      fdLoader(false);
      /* A degraded payload is NOT a success. safe_endpoint() turns any failed
         GET into {"ok":true,"data":[],"source":"empty-backend-placeholder"} with
         HTTP 200, so `d.ok` alone is not proof there are figures to paint. This
         is what produced "queried undefined" and "render error: Cannot read
         properties of undefined (reading 'ctrl_pct')" at facilities whose
         Medisoft schema is missing a table the dashboard reads (2026-09-10).
         Require the actual payload before painting; otherwise blank every live
         figure and name the reason. See claude/silent-get-failures.md. */
      var degraded = !d || !d.kpis || d.source === 'empty-backend-placeholder';
      if (d && d.ok && !degraded) {
        try { paint(d); fdApplyDataGaps(d); loaded = true; }
        catch (peErr) {
          console.error('[facility-dashboard] paint failed:', peErr);
          fdBlankFigures();
          fdNote('Dashboard render error: ' + String(peErr.message || peErr).replace(/</g, '&lt;'), true);
        }
      } else if (d && d.ok && degraded) {
        console.error('[facility-dashboard] degraded payload (endpoint query failed server-side):', d);
        fdBlankFigures();
        fdHelp(d.reason || d.degraded || d.message || '');
      } else {
        console.error('[facility-dashboard] endpoint error payload:', d);
        fdBlankFigures();
        if (d && d.context && d.context.code === 'auth') {
          fdNote('You are signed out of Medisoft. Sign in again, then reload this page.', true);
        } else {
          fdHelp(String((d && (d.error || d.message)) || 'unknown'));
        }
      }
      var facilityHasStock = !(d && d.capabilities && d.capabilities.stock === false);
      if (d && d.stock && d.stock.length) { paintStock(d.stock); }
      else if (!facilityHasStock) { /* handled in fdApplyDataGaps - no cross-facility fallback */ }
      else {
        try {
          var rs = await fetch('api/medication-stock.php', { credentials: 'same-origin' });
          var sj = await rs.json();
          paintStock(sj && (sj.items || sj.rows || sj.data || sj.stock || sj));
        } catch (e2) { paintStock([]); }
      }
    } catch (e) {
      console.error('[facility-dashboard] load failed:', e);
      fdBlankFigures();
      fdHelp(String(e.message || e));
      fdLoader(false);
    }
    loading = false;
  }

  var rsT = null;
  window.addEventListener('resize', function () {
    clearTimeout(rsT); rsT = setTimeout(function () { if (DATA) paintCharts(); }, 180);
  });

  var prev = window.renderDashboardCharts;
  window.renderDashboardCharts = function (force) {
    if (typeof prev === 'function') { try { prev(force); } catch (e) { /* other tabs */ } }
    loadFacilityDashboard(force);
  };
  /* Independent trigger: load the moment the Dashboard page becomes visible,
     even if renderDashboardCharts is never called (belt-and-braces wiring). */
  function fdArm() {
    var page = document.getElementById('page-dashboard');
    if (!page) return;
    if (!page.classList.contains('hidden')) loadFacilityDashboard(false);
    try {
      new MutationObserver(function () {
        if (page.classList.contains('hidden')) return;
        if (loaded && DATA) paintCharts();      /* re-render at real width */
        else loadFacilityDashboard(false);
      }).observe(page, { attributes: true, attributeFilter: ['class', 'style'] });
    } catch (e) { /* very old browser: renderDashboardCharts wrapper still covers us */ }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fdArm);
  else fdArm();
})();
