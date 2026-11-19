/* =============================================================================
   helpers.js — small pure utilities (window.H)
   -----------------------------------------------------------------------------
   Dates · numbers · clinical calculators (age, BMI, BP class, glucose class,
   gestational age) · DOM shortcuts · escaping · debounce
   ============================================================================= */
(function (global) {
  'use strict';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };

  var H = {
    /* ---- DOM ---- */
    $:  function (sel, root) { return (root || document).querySelector(sel); },
    $$: function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); },
    el: function (tag, attrs, html) {
      var e = document.createElement(tag);
      if (attrs) Object.keys(attrs).forEach(function (k) { if (k === 'class') e.className = attrs[k]; else e.setAttribute(k, attrs[k]); });
      if (html != null) e.innerHTML = html;
      return e;
    },
    esc: function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); },
    debounce: function (fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms || 250); }; },
    initials: function (name) { return String(name || '').trim().split(/\s+/).map(function (w) { return w[0]; }).join('').substring(0, 2).toUpperCase() || '--'; },

    /* ---- Dates (local, YYYY-MM-DD) ---- */
    today: function () { var d = new Date(); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); },
    parseYmd: function (s) { if (!s) return null; var p = String(s).slice(0, 10).split('-'); return new Date(+p[0], +p[1] - 1, +(p[2] || 1)); },
    ymd: function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); },
    addDays: function (s, n) { var d = H.parseYmd(s); d.setDate(d.getDate() + n); return H.ymd(d); },
    daysBetween: function (a, b) { return Math.round((H.parseYmd(b) - H.parseYmd(a)) / 864e5); },
    fmtDate: function (s, opts) { var d = H.parseYmd(s); if (!d) return '-'; return d.toLocaleDateString(undefined, opts || { day: 'numeric', month: 'short', year: 'numeric' }); },
    fmtMonth: function (ym) { var p = String(ym).split('-'); return new Date(+p[0], +p[1] - 1, 1).toLocaleDateString(undefined, { month: 'short', year: 'numeric' }); },
    relDay: function (s) { var n = H.daysBetween(H.today(), s); if (n === 0) return 'Today'; if (n === 1) return 'Tomorrow'; if (n === -1) return 'Yesterday'; return n < 0 ? (-n) + ' days ago' : 'in ' + n + ' days'; },
    timeHm: function (t) { return String(t || '').slice(0, 5); },

    /* ---- Numbers ---- */
    n: function (v, dec) { if (v == null || v === '' || isNaN(v)) return '-'; return Number(v).toLocaleString(undefined, { maximumFractionDigits: dec == null ? 0 : dec, minimumFractionDigits: dec == null ? 0 : dec }); },
    pct: function (num, den, dec) { if (!den) return '-'; return (100 * num / den).toFixed(dec == null ? 0 : dec) + '%'; },
    clamp: function (v, a, b) { return Math.max(a, Math.min(b, v)); },

    /* ---- Clinical calculators (thresholds match the NCD module / HEARTS) ---- */
    age: function (dob, at) { var d = H.parseYmd(dob); if (!d) return null; var t = at ? H.parseYmd(at) : new Date(); var a = t.getFullYear() - d.getFullYear(); var m = t.getMonth() - d.getMonth(); if (m < 0 || (m === 0 && t.getDate() < d.getDate())) a--; return a; },
    bmi: function (kg, cm) { if (!kg || !cm) return null; var m = cm / 100; return Math.round(kg / (m * m) * 10) / 10; },
    bmiClass: function (b) { if (b == null) return null; return b >= 30 ? 'Obesity' : b >= 25 ? 'Overweight' : b < 18.5 ? 'Underweight' : 'Normal'; },
    /** BP classification → {key, label, level:'ok'|'warn'|'high'} */
    bpClass: function (sys, dia) {
      sys = +sys; dia = +dia; if (!sys || !dia) return null;
      if (sys >= 180 || dia >= 110) return { key: 'severe', label: 'Severe (≥180/110)', level: 'high' };
      if (sys >= 160 || dia >= 100) return { key: 'stage2', label: 'Hypertension stage 2', level: 'high' };
      if (sys >= 140 || dia >= 90)  return { key: 'stage1', label: 'Hypertension stage 1', level: 'high' };
      if (sys >= 130 || dia >= 85)  return { key: 'pre', label: 'Pre-hypertension', level: 'warn' };
      return { key: 'normal', label: 'Normal', level: 'ok' };
    },
    /** Blood glucose classification, mg/dL; fasting=true for FBS */
    glucoseClass: function (mgdl, fasting) {
      var v = +mgdl; if (!v) return null;
      if (fasting) { if (v >= 126) return { key: 'dm', label: 'Diabetes range', level: 'high' }; if (v >= 100) return { key: 'pre', label: 'Pre-diabetes', level: 'warn' }; return { key: 'normal', label: 'Normal', level: 'ok' }; }
      if (v >= 200) return { key: 'dm', label: 'Diabetes range', level: 'high' }; if (v >= 140) return { key: 'pre', label: 'Pre-diabetes', level: 'warn' }; return { key: 'normal', label: 'Normal', level: 'ok' };
    },
    spo2Class: function (v) { v = +v; if (!v) return null; return v < 90 ? { level: 'high', label: 'Critical' } : v < 94 ? { level: 'warn', label: 'Low' } : { level: 'ok', label: 'Normal' }; },
    /** Gestational age from LMP (or EDD) at a date → {weeks, days, trimester, edd} */
    gestation: function (lmp, edd, at) {
      var ref = lmp ? H.parseYmd(lmp) : (edd ? H.parseYmd(H.addDays(edd, -280)) : null);
      if (!ref) return null;
      var t = at ? H.parseYmd(at) : new Date();
      var days = Math.floor((t - ref) / 864e5);
      var weeks = Math.floor(days / 7);
      return { weeks: weeks, days: days % 7, trimester: weeks < 13 ? 1 : weeks < 28 ? 2 : 3, edd: H.ymd(new Date(ref.getTime() + 280 * 864e5)), label: weeks + 'w' + (days % 7) + 'd' };
    },
    /** Hb anaemia class (g/dL) — WHO non-pregnant adult / pregnant thresholds */
    anaemiaClass: function (hb, pregnant) {
      var v = +hb; if (!v) return null; var t = pregnant ? [7, 10, 11] : [8, 11, 12];
      return v < t[0] ? { level: 'high', label: 'Severe anaemia' } : v < t[1] ? { level: 'high', label: 'Moderate anaemia' } : v < t[2] ? { level: 'warn', label: 'Mild anaemia' } : { level: 'ok', label: 'Normal' };
    },

    /* ---- Storage (safe) ---- */
    store: {
      get: function (k, d) { try { var v = localStorage.getItem(k); return v == null ? d : JSON.parse(v); } catch (e) { return d; } },
      set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
      del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
    },

    /* ---- Misc ---- */
    uid: function (p) { return (p || 'id') + '-' + Math.random().toString(36).slice(2, 8); },
    groupBy: function (arr, fn) { return arr.reduce(function (m, x) { var k = typeof fn === 'function' ? fn(x) : x[fn]; (m[k] = m[k] || []).push(x); return m; }, {}); },
    sortBy: function (arr, key, dir) { var d = dir === 'desc' ? -1 : 1; return arr.slice().sort(function (a, b) { var x = a[key], y = b[key]; if (x == null) return 1; if (y == null) return -1; if (typeof x === 'number' && typeof y === 'number') return (x - y) * d; return String(x).localeCompare(String(y), undefined, { numeric: true }) * d; }); }
  };
  global.H = H;
})(window);
