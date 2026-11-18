/* =============================================================================
   charts.js — dependency-free SVG charts (window.Charts)
   -----------------------------------------------------------------------------
   Same visual language as the NCD/HEARTS360 dashboards. Each function returns
   an SVG string; pass a container to render in place.

     Charts.bars(el, {labels, series:[{name,values,color}], stacked, max, axisFmt, valueFmt, padLeft, labelStep})  ← axisFmt/valueFmt: reports copy
     Charts.line(el, {labels, series:[{name,values,color,dashed}], target, padLeft, fmt, tipFmt})
     Charts.donut(el, {slices:[{label,value,color}], center:'72%', legend:true})
     Charts.spark(el, {values, color})                     ← inline sparkline
     Charts.cascade(el, {steps:[{label,value}]})           ← HTN cascade funnel
     Charts.hbars(el, {rows:[{label,value,color}], max})   ← horizontal bars (.bar-row)
   Colours default to the palette below (CSS variables are resolved at call time).
   ============================================================================= */
(function (global) {
  'use strict';
  var css = function (v, fb) { try { return getComputedStyle(document.documentElement).getPropertyValue(v).trim() || fb; } catch (e) { return fb; } };
  var PALETTE = function () { return [css('--primary', '#2C7BE5'), css('--success', '#28A745'), css('--warning', '#D97706'), css('--danger', '#E63946'), css('--purple', '#7C3AED'), css('--teal', '#0EA5E9'), '#6B7280']; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  function out(el, svg) { if (el) { (typeof el === 'string' ? document.querySelector(el) : el).innerHTML = svg; } return svg; }
  function nice(max) { if (max <= 0) return 1; var p = Math.pow(10, Math.floor(Math.log10(max))), f = max / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * p; }

  function bars(el, o) {
    var W = o.width || 520, Hh = o.height || 220, pl = o.padLeft || 36, pb = 28, pt = 12, pr = 8;
    var fa = o.axisFmt || function (v) { return Math.round(v); }, fv = o.valueFmt || function (v) { return v; };
    var pal = PALETTE(), series = o.series, n = o.labels.length, muted = css('--muted', '#6B7280'), border = css('--border', '#E4E7EC');
    var max = o.max || nice(Math.max.apply(null, o.stacked ? o.labels.map(function (_, i) { return series.reduce(function (s, x) { return s + (x.values[i] || 0); }, 0); }) : series.map(function (s) { return Math.max.apply(null, s.values); })));
    var iw = W - pl - pr, ih = Hh - pt - pb, gw = iw / n, bw = o.stacked ? gw * .55 : gw * .7 / series.length, g = '';
    for (var t = 0; t <= 4; t++) { var y = pt + ih - ih * t / 4; g += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + y + '" y2="' + y + '" stroke="' + border + '"/><text x="' + (pl - 6) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10" fill="' + muted + '">' + fa(max * t / 4) + '</text>'; }
    o.labels.forEach(function (lab, i) {
      var x0 = pl + gw * i + gw * .15, acc = 0;
      series.forEach(function (s, k) {
        var v = s.values[i] || 0, h = ih * v / max, col = s.color || pal[k % pal.length];
        var x = o.stacked ? x0 + (gw * .7 - bw) / 2 : x0 + bw * k, y = o.stacked ? pt + ih - acc - h : pt + ih - h;
        g += '<rect x="' + x + '" y="' + y + '" width="' + bw + '" height="' + h + '" rx="2" fill="' + col + '"><title>' + esc(s.name || '') + ' ' + esc(lab) + ': ' + esc(fv(v)) + '</title></rect>';
        if (o.values && !o.stacked && v) g += '<text x="' + (x + bw / 2) + '" y="' + (y - 3) + '" text-anchor="middle" font-size="9" fill="' + muted + '">' + v + '</text>';
        acc += h;
      });
      if (!o.labelStep || (n - 1 - i) % o.labelStep === 0) g += '<text x="' + (pl + gw * i + gw / 2) + '" y="' + (Hh - 8) + '" text-anchor="middle" font-size="10" fill="' + muted + '">' + esc(lab) + '</text>';
    });
    return out(el, '<svg viewBox="0 0 ' + W + ' ' + Hh + '" width="100%" role="img" aria-label="' + esc(o.title || 'Bar chart') + '">' + g + '</svg>');
  }

  function line(el, o) {
    var W = o.width || 520, Hh = o.height || 220, pl = o.padLeft || 36, pb = 28, pt = 12, pr = 10;
    var af = o.fmt || function (v) { return Math.round(v); }, tf = o.tipFmt || function (v) { return v; };   // assets/ui copy: axis + tooltip formatters, padLeft
    var pal = PALETTE(), n = o.labels.length, muted = css('--muted', '#6B7280'), border = css('--border', '#E4E7EC');
    var all = [].concat.apply([], o.series.map(function (s) { return s.values.filter(function (v) { return v != null; }); }));
    var max = o.max || nice(Math.max.apply(null, all.concat(o.target || 0))), min = o.min || 0;
    var iw = W - pl - pr, ih = Hh - pt - pb, X = function (i) { return pl + iw * i / Math.max(1, n - 1); }, Y = function (v) { return pt + ih - ih * (v - min) / (max - min); }, g = '';
    for (var t = 0; t <= 4; t++) { var y = pt + ih - ih * t / 4; g += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + y + '" y2="' + y + '" stroke="' + border + '"/><text x="' + (pl - 6) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10" fill="' + muted + '">' + af(min + (max - min) * t / 4) + '</text>'; }
    if (o.target) g += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + Y(o.target) + '" y2="' + Y(o.target) + '" stroke="' + css('--danger', '#E63946') + '" stroke-dasharray="4 3"/><text x="' + (W - pr) + '" y="' + (Y(o.target) - 4) + '" text-anchor="end" font-size="9" fill="' + css('--danger', '#E63946') + '">' + esc(o.targetLabel || 'target ' + o.target) + '</text>';
    o.series.forEach(function (s, k) {
      var col = s.color || pal[k % pal.length], d = '', pts = '';
      s.values.forEach(function (v, i) { if (v == null) return; d += (d ? ' L' : 'M') + X(i) + ' ' + Y(v); pts += '<circle cx="' + X(i) + '" cy="' + Y(v) + '" r="3" fill="#fff" stroke="' + col + '" stroke-width="2"><title>' + esc(s.name || '') + ' ' + esc(o.labels[i]) + ': ' + esc(tf(v)) + '</title></circle>'; });
      if (s.area) g += '<path d="' + d + ' L' + X(n - 1) + ' ' + (pt + ih) + ' L' + X(0) + ' ' + (pt + ih) + 'Z" fill="' + col + '" opacity=".08"/>';
      g += '<path d="' + d + '" fill="none" stroke="' + col + '" stroke-width="2" ' + (s.dashed ? 'stroke-dasharray="5 4"' : '') + ' stroke-linejoin="round" stroke-linecap="round"/>' + pts;
    });
    var step = n > 8 ? Math.ceil(n / 6) : 1;
    o.labels.forEach(function (lab, i) { if (i % step && i !== n - 1) return; g += '<text x="' + X(i) + '" y="' + (Hh - 8) + '" text-anchor="middle" font-size="10" fill="' + muted + '">' + esc(lab) + '</text>'; });
    return out(el, '<svg viewBox="0 0 ' + W + ' ' + Hh + '" width="100%" role="img" aria-label="' + esc(o.title || 'Line chart') + '">' + g + '</svg>');
  }

  function donut(el, o) {
    var size = o.size || 140, r = size / 2 - 10, cx = size / 2, cy = size / 2, pal = PALETTE(), total = o.slices.reduce(function (s, x) { return s + x.value; }, 0) || 1, a = -Math.PI / 2, g = '';
    o.slices.forEach(function (s, k) {
      var frac = s.value / total, a2 = a + frac * 2 * Math.PI, col = s.color || pal[k % pal.length];
      if (frac >= .9999) { g += '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="none" stroke="' + col + '" stroke-width="18"/>'; }
      else if (frac > 0) { var x1 = cx + r * Math.cos(a), y1 = cy + r * Math.sin(a), x2 = cx + r * Math.cos(a2), y2 = cy + r * Math.sin(a2); g += '<path d="M' + x1 + ' ' + y1 + ' A' + r + ' ' + r + ' 0 ' + (frac > .5 ? 1 : 0) + ' 1 ' + x2 + ' ' + y2 + '" fill="none" stroke="' + col + '" stroke-width="18"><title>' + esc(s.label) + ': ' + s.value + '</title></path>'; }
      a = a2;
    });
    var center = o.center != null ? o.center : total;
    var svg = '<svg viewBox="0 0 ' + size + ' ' + size + '" width="' + size + '" height="' + size + '" role="img" aria-label="' + esc(o.title || 'Donut chart') + '">' + g + '<text x="' + cx + '" y="' + (cy + 1) + '" text-anchor="middle" font-size="20" font-weight="700" fill="' + css('--text', '#1F2A37') + '">' + esc(center) + '</text>' + (o.centerLabel ? '<text x="' + cx + '" y="' + (cy + 16) + '" text-anchor="middle" font-size="10" fill="' + css('--muted', '#6B7280') + '">' + esc(o.centerLabel) + '</text>' : '') + '</svg>';
    if (o.legend !== false) svg = '<div class="donut-wrap">' + svg + '<div class="donut-legend">' + o.slices.map(function (s, k) { return '<div class="dl-item"><span class="dot-sm" style="background:' + (s.color || pal[k % pal.length]) + '"></span><span class="dl-label">' + esc(s.label) + '</span><span class="dl-value">' + s.value + ' · ' + Math.round(100 * s.value / total) + '%</span></div>'; }).join('') + '</div></div>';
    return out(el, svg);
  }

  function spark(el, o) {
    var W = o.width || 70, Hh = o.height || 24, v = o.values, n = v.length, max = Math.max.apply(null, v), min = Math.min.apply(null, v), col = o.color || PALETTE()[0];
    var d = v.map(function (x, i) { return (i ? 'L' : 'M') + (W * i / (n - 1)) + ' ' + (Hh - 2 - (Hh - 4) * (x - min) / ((max - min) || 1)); }).join(' ');
    return out(el, '<svg viewBox="0 0 ' + W + ' ' + Hh + '" width="' + W + '" height="' + Hh + '" aria-hidden="true"><path d="' + d + '" fill="none" stroke="' + col + '" stroke-width="1.6" stroke-linejoin="round"/></svg>');
  }

  function cascade(el, o) {
    var max = o.steps[0].value || 1, pal = PALETTE();
    return out(el, '<div class="cascade">' + o.steps.map(function (s, i) { var pct = Math.round(100 * s.value / max); return '<div class="cs"><span>' + esc(s.label) + '</span><div><div class="bar" style="width:' + Math.max(pct, 4) + '%;background:' + (s.color || pal[Math.min(i, 3)]) + '">' + (pct >= 12 ? pct + '%' : '') + '</div></div><span class="n">' + s.value.toLocaleString() + '</span><span class="pct">' + pct + '%</span></div>'; }).join('') + '</div>');
  }

  function hbars(el, o) {
    var max = o.max || Math.max.apply(null, o.rows.map(function (r) { return r.value; })) || 1, pal = PALETTE();
    return out(el, o.rows.map(function (r, i) { return '<div class="bar-row"><span class="bar-label">' + esc(r.label) + '</span><div class="bar-track"><div class="bar-fill" style="width:' + (100 * r.value / max) + '%;background:' + (r.color || pal[i % pal.length]) + '"></div></div><span class="bar-val">' + (r.display != null ? esc(r.display) : r.value) + '</span></div>'; }).join(''));
  }

  global.Charts = { bars: bars, line: line, donut: donut, spark: spark, cascade: cascade, hbars: hbars, palette: PALETTE };
})(window);
