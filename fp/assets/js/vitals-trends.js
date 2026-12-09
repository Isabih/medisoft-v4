/* =============================================================================
   vitals-trends.js - the consultation's "Vitals & Trends" stage
   -----------------------------------------------------------------------------
   Ported from hearts360 (assets/js/modals.js "Record Vitals" + the shared SVG
   trend renderer, api/vitals-trends.php), adapted to the FP module:

     - The entry grid is FP's OWN vital-signs fields (vs-weight, vs-bp-sys, ...).
       They were not re-created here: the section was MOVED out of the Clinical
       stage into this one, ids intact, so BMI, the vital-range flags, the
       eligibility prefill, the consultation autosave and the printed MoH form
       all keep reading exactly the elements they always read. There is one set
       of vitals in this module, not two that can disagree.

     - Trends come from api/vitals-trends.php: blood pressure from Medisoft's
       `vital_sign` (12 months), blood sugar from `ncds` (6 months).

     - Saving writes to Medisoft's `vital_sign` under the PF service via
       api/vitals.php, so the reading lands in the patient's Medisoft file too.

   Everything degrades quietly: with no patient loaded, or in static/demo mode,
   the charts show their empty state and nothing is fetched.
   ============================================================================= */

/* -----------------------------------------------------------------------------
   Shared trend renderer (lightweight SVG).
   Smooth curves, gradient area fill, healthy-range band, out-of-range points in
   red, soft gridlines, emphasised latest point, hover tooltips.
   cfg: { min, max, unit, target:{value,label}|null, band:{lo,hi}|null,
          labels:[str], series:[{ values:[num|null], color, name, danger:fn }] }
   -------------------------------------------------------------------------- */
function fpRenderTrendChart(svg, cfg) {
  if (typeof svg === 'string') svg = document.getElementById(svg);
  if (!svg) return;

  const vb = (svg.getAttribute('viewBox') || '0 0 760 170').split(/\s+/).map(Number);
  const W = vb[2] || 760, H = vb[3] || 170;
  const left = 40, right = W - 12, top = 18, bottom = H - 22;
  const plotW = right - left, plotH = bottom - top;
  const labels = cfg.labels || [], n = labels.length;
  const min = cfg.min, max = cfg.max, span = (max - min) || 1;
  const X = i => (n <= 1 ? left + plotW / 2 : left + i * (plotW / (n - 1)));
  const Y = v => bottom - Math.max(0, Math.min(1, (v - min) / span)) * plotH;

  /* Catmull-Rom -> cubic bezier, so a 12-point series reads as a curve. */
  function smooth(pts) {
    if (pts.length < 2) return pts.length ? `M${pts[0].x},${pts[0].y}` : '';
    let d = `M${pts[0].x.toFixed(1)},${pts[0].y.toFixed(1)}`;
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
      const c1x = p1.x + (p2.x - p0.x) / 6, c1y = p1.y + (p2.y - p0.y) / 6;
      const c2x = p2.x - (p3.x - p1.x) / 6, c2y = p2.y - (p3.y - p1.y) / 6;
      d += ` C${c1x.toFixed(1)},${c1y.toFixed(1)} ${c2x.toFixed(1)},${c2y.toFixed(1)} ${p2.x.toFixed(1)},${p2.y.toFixed(1)}`;
    }
    return d;
  }

  const uid = 'fpg' + Math.random().toString(36).slice(2, 8);
  let m = '<defs>';
  (cfg.series || []).forEach((s, si) => {
    m += `<linearGradient id="${uid}_${si}" x1="0" y1="0" x2="0" y2="1">` +
         `<stop offset="0%" stop-color="${s.color}" stop-opacity="0.26"/>` +
         `<stop offset="100%" stop-color="${s.color}" stop-opacity="0"/></linearGradient>`;
  });
  m += '</defs>';

  if (cfg.band) {
    const yHi = Y(cfg.band.hi), yLo = Y(cfg.band.lo);
    m += `<rect class="trend-band" x="${left}" y="${yHi.toFixed(1)}" width="${plotW}" height="${Math.max(0, yLo - yHi).toFixed(1)}"/>`;
  }

  /* Gridlines on ROUND numbers. Dividing the range into equal thirds gave
     ticks like 113 and 177, which a nurse has to decode before reading the
     chart; snapping the step to 5/10/20/25/50 costs nothing and the axis
     reads at a glance. */
  const rawStep = span / 4;
  const niceStep = [1, 2, 5, 10, 20, 25, 50, 100, 200].find(x => x >= rawStep) || rawStep;
  for (let v = Math.ceil(min / niceStep) * niceStep; v <= max + 0.001; v += niceStep) {
    const gy = Y(v);
    m += `<line class="trend-grid" x1="${left}" y1="${gy.toFixed(1)}" x2="${right}" y2="${gy.toFixed(1)}"/>`;
    m += `<text class="trend-ytick" x="${left - 5}" y="${(gy + 3).toFixed(1)}" text-anchor="end">${Math.round(v)}</text>`;
  }

  /* The target line carries no label of its own: at the right-hand edge it sat
     on top of the newest reading - exactly the number the nurse came to read.
     The threshold is named in the legend instead, where nothing overlaps it. */
  if (cfg.target && cfg.target.value != null) {
    const ty = Y(cfg.target.value);
    m += `<line class="trend-target" x1="${left}" y1="${ty.toFixed(1)}" x2="${right}" y2="${ty.toFixed(1)}"/>`;
  }

  (cfg.series || []).forEach((s, si) => {
    const pts = [];
    (s.values || []).forEach((v, i) => {
      if (v != null && !isNaN(v)) pts.push({ x: X(i), y: Y(v), v: v, i: i });
    });
    if (!pts.length) return;
    const line = smooth(pts);
    if (pts.length > 1) {
      m += `<path class="trend-area" d="${line} L${pts[pts.length - 1].x.toFixed(1)},${bottom} L${pts[0].x.toFixed(1)},${bottom} Z" fill="url(#${uid}_${si})"/>`;
    }
    m += `<path class="trend-line" d="${line}" stroke="${s.color}"/>`;
    pts.forEach(p => {
      const danger = s.danger ? s.danger(p.v) : false;
      const isLast = p.i === (s.values.length - 1);
      const fill = danger ? '#E63946' : s.color;
      m += `<circle class="trend-pt${isLast ? ' is-last' : ''}" cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="${isLast ? 4.2 : 3}" fill="${fill}"/>`;
      /* generous invisible hit area - 3px dots are not a hover target */
      m += `<circle class="trend-hit" cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="12" fill="transparent"` +
           ` data-v="${p.v}" data-unit="${cfg.unit || ''}" data-label="${labels[p.i] || ''}" data-name="${s.name || ''}"/>`;
    });
  });

  labels.forEach((lb, i) => {
    m += `<text class="trend-xlabel${i === n - 1 ? ' is-last' : ''}" x="${X(i).toFixed(1)}" y="${H - 5}" text-anchor="middle">${lb}</text>`;
  });

  svg.innerHTML = m;

  if (!svg.dataset.tipBound) {
    svg.dataset.tipBound = '1';
    let tip = document.getElementById('fpTrendTip');
    if (!tip) {
      tip = document.createElement('div');
      tip.id = 'fpTrendTip';
      tip.className = 'fp-trend-tip';
      document.body.appendChild(tip);
    }
    const place = e => { tip.style.left = (e.clientX + 12) + 'px'; tip.style.top = (e.clientY - 10) + 'px'; };
    svg.addEventListener('mouseover', e => {
      const el = e.target;
      if (!el.classList || !el.classList.contains('trend-hit')) return;
      const name = el.getAttribute('data-name');
      tip.innerHTML = `<b>${el.getAttribute('data-v')} ${el.getAttribute('data-unit')}</b>` +
                      `<span>${name ? name + ' · ' : ''}${el.getAttribute('data-label')}</span>`;
      tip.style.display = 'block';
      place(e);
    });
    svg.addEventListener('mousemove', e => { if (tip.style.display === 'block') place(e); });
    svg.addEventListener('mouseout', e => {
      if (e.target.classList && e.target.classList.contains('trend-hit')) tip.style.display = 'none';
    });
  }
}
window.fpRenderTrendChart = fpRenderTrendChart;

/* =============================================================================
   The stage itself
   ============================================================================= */
var FP_VITALS = (function () {

  /* FP field id -> the api/vitals.php payload key. One place, so the prefill,
     the save and the "unsaved" check can never drift apart. */
  const FIELDS = {
    'vs-height': 'height',
    'vs-weight': 'weight',
    'vs-muac':   'muac',
    'vs-pain':   'pain',
    'vs-temp':   'temp',
    'vs-spo2':   'spo2',
    'vs-bp-sys': 'bpSys',
    'vs-bp-dia': 'bpDia',
    'vs-pulse':  'pulse',
    'vs-rr':     'rr'
  };
  /* The routine set is mandatory: the record is only written once the nurse has
     taken all of it. Three fields in FIELDS are deliberately NOT here:
       - BMI      is not measured at all - computeBmi() derives it from weight
                  and height and the server recomputes it on save;
       - MUAC     is a nutrition screen, taken for children and pregnant women
                  rather than at every family-planning visit;
       - Pain     has no reading to record when there is no pain.
     Medisoft's own triage tab treats those last two the same way (its saved
     records leave them blank), and requiring a mid-upper-arm circumference
     before a contraception consultation can be filed would stop real visits
     for a measure the visit does not need. They are saved when entered. */
  const REQUIRED = ['vs-height', 'vs-weight', 'vs-temp', 'vs-spo2',
                    'vs-bp-sys', 'vs-bp-dia', 'vs-pulse', 'vs-rr'];

  let loadedFor = null;      /* patientId the pane currently reflects */
  let loadedDate = null;     /* consultation date those readings belong to */
  let dirty = false;         /* typed since the last successful save */

  function el(id) { return document.getElementById(id); }
  function num(id) {
    const v = String(el(id)?.value ?? '').trim().replace(',', '.');
    if (v === '') return null;
    const n = Number(v);
    return isFinite(n) ? n : null;
  }
  function live() { return window.FP_API && FP_API.mode !== 'static'; }
  function patientId() { return window.FP_CURRENT_PATIENT_ID || null; }
  function consultDate() {
    const d = el('consult-date')?.value;
    return /^\d{4}-\d{2}-\d{2}$/.test(d || '') ? d
         : (typeof consultDateValue === 'function' ? consultDateValue() : new Date().toISOString().slice(0, 10));
  }

  function setStatus(text, tone) {
    const s = el('vitals-save-status');
    if (!s) return;
    s.textContent = text;
    s.className = 'vitals-status' + (tone ? ' ' + tone : '');
  }
  function setChip(text) {
    const c = el('vitals-last-recorded');
    if (c) c.textContent = text;
  }

  /* ---- entry ------------------------------------------------------------- */

  function payload() {
    const out = { patientId: patientId(), date: consultDate() };
    Object.keys(FIELDS).forEach(id => {
      const n = num(id);
      if (n !== null) out[FIELDS[id]] = n;
    });
    return out;
  }

  function missingRequired() {
    return REQUIRED.filter(id => num(id) === null);
  }

  function labelFor(id) {
    return el(id)?.closest('.field')?.querySelector('label')?.textContent?.trim() || id;
  }

  /* Saving is EXPLICIT: nothing reaches the patient's Medisoft file until the
     nurse presses "Save vital signs". An earlier version debounced a write on
     every keystroke, which meant a half-typed reading could land in the record
     before anyone had decided it was right.

     The cost of dropping it is that typed-but-unsaved numbers can be walked
     away from, so unsaved state is made visible instead: the status chip goes
     amber here, and the stepper badge for this stage refuses to turn green
     while `dirty` is true (see updateConsultationTabCompletion in
     consultation.js). Nothing interrupts the nurse; the page just never claims
     the vitals are filed when they are not. */
  /* The button stays CLICKABLE even when the set is incomplete. Disabling it
     was worse than useless here: pressing it did nothing at all, so a nurse
     looking for the missing field got silence from the one control she was
     reaching for. It now answers instead - see flagMissing(). */
  function syncSaveButton() {
    const btn = el('vitals-save-btn');
    if (!btn) return;
    const missing = missingRequired();
    btn.disabled = false;
    btn.classList.toggle('is-incomplete', missing.length > 0);
    btn.title = missing.length
      ? 'Still missing: ' + missing.map(labelFor).join(', ')
      : "Save these vital signs to the client's Medisoft file";
  }

  function fieldOf(id) { return el(id)?.closest('.field') || null; }

  /* Paint the empty vitals red, name them, and jump to the first one. Uses the
     consultation's own error styling (.has-validation-error + the inline
     message that setConsultFieldError writes) so a missing vital looks exactly
     like a missing field anywhere else in this form. */
  function flagMissing(missing) {
    Object.keys(FIELDS).forEach(id => {
      const field = fieldOf(id);
      if (!field) return;
      const isMissing = missing.indexOf(id) > -1;
      if (isMissing) {
        if (typeof setConsultFieldError === 'function') setConsultFieldError(field, 'Required');
        else field.classList.add('has-validation-error');
      } else if (typeof clearConsultFieldError === 'function') {
        clearConsultFieldError(field);
      } else {
        field.classList.remove('has-validation-error');
      }
    });
    setStatus(missing.length + ' vital sign' + (missing.length === 1 ? '' : 's') +
              ' missing: ' + missing.map(labelFor).join(', '), 'bad');
    const first = el(missing[0]);
    if (first) {
      first.scrollIntoView({ block: 'center', behavior: 'smooth' });
      first.focus({ preventScroll: true });
    }
  }

  function clearMissingFlags() {
    Object.keys(FIELDS).forEach(id => {
      const field = fieldOf(id);
      if (!field) return;
      if (typeof clearConsultFieldError === 'function') clearConsultFieldError(field);
      else field.classList.remove('has-validation-error');
    });
  }

  function markDirty() {
    dirty = true;
    const missing = missingRequired();
    setStatus(missing.length
      ? missing.length + ' vital' + (missing.length === 1 ? '' : 's') + ' still to enter'
      : 'Not saved yet - press Save vital signs', 'warn');
    syncSaveButton();
    if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
  }

  function markClean(text, tone) {
    dirty = false;
    setStatus(text, tone);
    syncSaveButton();
    if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
  }

  function isDirty() { return dirty; }

  function save() {
    /* Show what is missing FIRST: an incomplete form is the nurse's problem to
       fix whether or not there is a client attached, and a "no client" message
       on top of empty fields explains nothing. */
    const missingFirst = missingRequired();
    if (missingFirst.length) { flagMissing(missingFirst); return Promise.resolve(); }

    if (!live())      { setStatus('Demo mode - not saved', 'warn'); return Promise.resolve(); }
    if (!patientId()) { setStatus('No client selected', 'warn'); return Promise.resolve(); }

    const missing = missingRequired();
    if (missing.length) { flagMissing(missing); return Promise.resolve(); }
    clearMissingFlags();

    const btn = el('vitals-save-btn');
    if (btn) { btn.disabled = true; }        /* re-enabled by syncSaveButton */
    setStatus('Saving...');

    return FP_API.saveVitals(payload())
      .then(res => {
        markClean('Saved to patient file' + (res && res.replaced ? ' (updated)' : ''), 'ok');
        /* 7 Dec 2026: opens the "Complete this patient" guide (consult-guide.js) */
        try { document.dispatchEvent(new CustomEvent('fp:vitals-saved', { detail: res || {} })); } catch (e) { /* old browser */ }
        /* Re-read the trends so today's reading appears as the newest point. */
        return loadTrends(patientId());
      })
      .catch(err => { setStatus(err.message || 'Could not save vitals', 'bad'); })
      .then(() => { syncSaveButton(); });
  }

  /* ---- prefill from triage ----------------------------------------------- */

  function applyRow(row, opts) {
    if (!row) return 0;
    const overwrite = !!(opts && opts.overwrite);
    let filled = 0;
    Object.keys(FIELDS).forEach(id => {
      const input = el(id);
      const v = row[FIELDS[id]];
      if (!input || v === null || v === undefined || v === '') return;
      if (!overwrite && String(input.value).trim() !== '') return;
      input.value = v;
      filled++;
    });
    if (filled) {
      syncSaveButton();
      if (typeof computeBmi === 'function') computeBmi();
      if (typeof refreshVitalFlags === 'function') refreshVitalFlags();
      if (typeof refreshEligibilityPrefill === 'function') refreshEligibilityPrefill();
      if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
    }
    return filled;
  }

  /** "Get latest vital signs" - pull today's triage reading into the form. */
  function pullTriage(opts) {
    const pid = patientId();
    if (!live() || !pid) { setStatus('No client selected', 'warn'); return Promise.resolve(); }
    setStatus('Loading triage vitals...');
    return FP_API.getTriageVitals(pid)
      .then(row => {
        if (!row || !row.hasVitals) { setStatus('No vitals recorded today', 'warn'); return; }
        const filled = applyRow(row, opts);
        /* These numbers came back OUT of vital_sign, so nothing is pending. */
        markClean(filled ? 'Prefilled from today\'s triage' : 'Form already has today\'s values', 'ok');
      })
      .catch(err => setStatus(err.message || 'Could not load vitals', 'bad'));
  }

  /* ---- trends ------------------------------------------------------------ */

  function shortDate(s) {
    const d = new Date(String(s || '').replace(' ', 'T'));
    return isNaN(d) ? String(s || '') : d.toLocaleDateString('en-GB', { month: 'short', day: 'numeric' });
  }

  function emptyChart(svgId, msg) {
    const svg = el(svgId);
    if (!svg) return;
    const vb = (svg.getAttribute('viewBox') || '0 0 760 170').split(/\s+/).map(Number);
    svg.innerHTML = `<text x="${(vb[2] || 760) / 2}" y="${(vb[3] || 170) / 2}" text-anchor="middle" ` +
                    `fill="#94a3b8" font-size="12">${msg}</text>`;
  }

  function setStat(hostId, html) {
    const h = el(hostId);
    if (h) h.innerHTML = html || '';
  }

  function delta(cur, prev) {
    if (cur == null || prev == null) return '';
    const d = Math.round((cur - prev) * 10) / 10;
    const dir = d > 0 ? 'up' : d < 0 ? 'down' : 'flat';
    const arrow = d > 0 ? '▲ +' : d < 0 ? '▼ ' : '■ ';
    return `<i class="trend-delta ${dir}">${arrow}${d}</i>`;
  }

  /* Axis bounds: a fixed clinical window, WIDENED (never narrowed) to hold
     whatever the patient actually recorded. A fixed 50-200 flattens a
     hypertensive crisis against the ceiling and reads as "no worse than
     before"; a purely data-driven axis does the opposite, magnifying normal
     wobble into a cliff. This keeps the familiar frame and only grows it. */
  function bounds(values, lo, hi, step) {
    const f = (values || []).filter(v => v != null && !isNaN(v));
    if (!f.length) return { min: lo, max: hi };
    const dataMin = Math.min.apply(null, f), dataMax = Math.max.apply(null, f);
    return {
      min: Math.min(lo, Math.floor(dataMin / step) * step),
      max: Math.max(hi, Math.ceil(dataMax / step) * step)
    };
  }

  function renderTrends(data) {
    /* The endpoint returns newest first; charts plot oldest -> newest. */
    const bp = (data && data.bp ? data.bp.slice(0, 12) : []).slice().reverse();
    const sugar = (data && data.sugar ? data.sugar.slice(0, 12) : []).slice().reverse();

    if (bp.length) {
      const sys = bp.map(r => (r.systolic_bp != null ? Number(r.systolic_bp) : null));
      const dia = bp.map(r => (r.diastolic_bp != null ? Number(r.diastolic_bp) : null));
      fpRenderTrendChart('fp-bp-chart', {
        min: bounds(sys.concat(dia), 50, 200, 20).min,
        max: bounds(sys.concat(dia), 50, 200, 20).max,
        unit: 'mmHg',
        target: { value: 140 },
        band: { lo: 90, hi: 140 },
        labels: bp.map(r => shortDate(r.visit_date)),
        series: [
          { values: sys, color: '#E63946', name: 'Systolic',  danger: v => v >= 140 },
          { values: dia, color: '#2C7BE5', name: 'Diastolic', danger: v => v >= 90 }
        ]
      });
      const last = a => { const f = a.filter(v => v != null); return [f[f.length - 1], f[f.length - 2]]; };
      const [cs, ps] = last(sys), [cd] = last(dia);
      const high = (cs != null && cs >= 140) || (cd != null && cd >= 90);
      setStat('fp-bp-stat',
        `<b class="${high ? 'is-high' : ''}">${cs != null ? cs : '-'}/${cd != null ? cd : '-'}<small>mmHg</small></b>` +
        delta(cs, ps));
    } else {
      emptyChart('fp-bp-chart', 'No blood pressure in the last 12 months');
      setStat('fp-bp-stat', '');
    }

    if (sugar.length) {
      const vals = sugar.map(r => Number(r.sugar_level));
      fpRenderTrendChart('fp-bs-chart', {
        min: bounds(vals, 40, 200, 50).min,
        max: bounds(vals, 40, 200, 50).max,
        unit: 'mg/dL',
        target: { value: 126 },
        band: { lo: 70, hi: 126 },
        labels: sugar.map(r => shortDate(r.visit_date)),
        series: [{ values: vals, color: '#7C3AED', name: 'Glucose', danger: v => v >= 126 || v < 70 }]
      });
      const f = vals.filter(v => v != null && !isNaN(v));
      const cv = f[f.length - 1], pv = f[f.length - 2];
      setStat('fp-bs-stat',
        `<b class="${cv >= 126 ? 'is-high' : ''}">${cv != null ? cv : '-'}<small>mg/dL</small></b>` + delta(cv, pv));
    } else {
      emptyChart('fp-bs-chart', 'No blood sugar in the last 6 months');
      setStat('fp-bs-stat', '');
    }

    /* Context chip: the most recent BP on record, whenever it was taken. */
    const newest = data && data.bp && data.bp.length ? data.bp[0] : null;
    setChip(newest
      ? `Last: ${newest.systolic_bp != null ? newest.systolic_bp : '-'}/${newest.diastolic_bp != null ? newest.diastolic_bp : '-'} mmHg · ${shortDate(newest.visit_date)}`
      : 'No previous vitals');
  }

  function loadTrends(pid) {
    if (!live() || !pid) {
      emptyChart('fp-bp-chart', 'Select a client to see their trends');
      emptyChart('fp-bs-chart', 'Select a client to see their trends');
      setChip('No client selected');
      return Promise.resolve();
    }
    return FP_API.getVitalsTrends(pid)
      .then(renderTrends)
      .catch(() => {
        emptyChart('fp-bp-chart', 'Trends unavailable');
        emptyChart('fp-bs-chart', 'Trends unavailable');
        setChip('Trends unavailable');
      });
  }

  /* ---- lifecycle --------------------------------------------------------- */

  /** Called when the stage is opened and whenever the consultation client changes. */
  function refresh(force) {
    const pid = patientId();
    if (!force && pid === loadedFor) return Promise.resolve();
    loadedFor = pid;
    if (!pid) {
      setStatus('No client selected', 'warn');
      return loadTrends(null);
    }
    setStatus('Ready');
    /* Opening the stage shows what is already on file for the day being
       worked on, so a revisited or back-dated consultation starts from the
       record rather than from an empty form.
       Triage prefill is NOT repeated here. integration.js already wraps
       openConsultationFor() and fills these same fields from today's
       vital_sign rows for every consultation that opens on a Medisoft
       patient; doing it again on stage entry would fetch twice and flash a
       status the nurse did not cause. The "Get latest vital signs" button is
       the deliberate, overwriting version of the same pull. */
    return Promise.all([loadTrends(pid), loadForDate(consultDate())]);
  }

  /* The consultation date is part of the vitals key: vital_sign rows are stored
     per (patient, date), and api/vitals.php reads the day it is given. Changing
     the date and leaving the fields showing another day's numbers would mean
     saving one visit's readings onto another - so the date change re-reads.

     Unsaved work is never discarded to do it. If the nurse has typed something
     that is not filed yet, the numbers stay put and the chip says which date
     they will be filed under; only a clean form is replaced. */
  function loadForDate(date, opts) {
    const pid = patientId();
    if (!live() || !pid || !date) return Promise.resolve();
    const announce = !!(opts && opts.announce);

    if (dirty) {
      setStatus('Not saved - these readings will be filed under ' + date, 'warn');
      loadedDate = date;
      return Promise.resolve();
    }

    return FP_API.getTriageVitals(pid, date)
      .then(row => {
        loadedDate = date;
        if (row && row.hasVitals) {
          applyRow(row, { overwrite: true });
          markClean(announce ? 'Showing vitals recorded on ' + date : 'Ready', 'ok');
        } else {
          /* No record that day - clear rather than leave another day's numbers
             sitting under the new date, which is how a reading gets filed to
             the wrong visit. */
          Object.keys(FIELDS).forEach(id => { const i = el(id); if (i) i.value = ''; });
          if (typeof computeBmi === 'function') computeBmi();
          if (typeof refreshVitalFlags === 'function') refreshVitalFlags();
          clearMissingFlags();
          markClean(announce ? 'No vitals recorded on ' + date : 'Ready');
        }
      })
      .catch(() => { loadedDate = date; });
  }

  /** The consultation switched client: drop the old client's history and load
      the new one's straight away.

      This used to only clear state and wait for the stage to be opened, on the
      assumption that a client switch is always followed by activateStage().
      It is not: opening a consultation for the client already on screen
      early-returns, and the stage is active from page load, so a nurse could
      end up typing into a form that showed "Select a client to see their
      trends" beside a named client. The load is cheap and idempotent, so it
      runs on the switch itself rather than depending on a navigation that may
      never happen. */
  function reset() {
    loadedFor = null;
    loadedDate = null;
    dirty = false;
    clearMissingFlags();
    setStatus('Ready');
    setChip('No previous vitals');
    syncSaveButton();
    return refresh(true);
  }

  function wire() {
    const pane = document.querySelector('#page-consultation .fp-form-pane[data-tab="vitals"]');
    if (!pane || pane.dataset.vitalsWired) return;
    pane.dataset.vitalsWired = '1';

    el('vitals-save-btn')?.addEventListener('click', () => save());
    el('vitals-pull-btn')?.addEventListener('click', () => pullTriage({ overwrite: true }));

    /* isTrusted separates a nurse typing from a programmatic fill: the triage
       prefill in integration.js sets these inputs and dispatches input/change
       events, and treating that as unsaved work would flag every consultation
       amber before anyone had touched it. Those values are already in
       vital_sign - they are not pending work. */
    Object.keys(FIELDS).forEach(id => {
      const input = el(id);
      if (!input) return;
      const onEdit = ev => {
        /* Clear this field's red as soon as it has a value, rather than making
           the nurse press Save again to find out it counted. */
        const field = input.closest('.field');
        if (field && String(input.value || '').trim() !== '') {
          if (typeof clearConsultFieldError === 'function') clearConsultFieldError(field);
          else field.classList.remove('has-validation-error');
        }
        if (ev.isTrusted) markDirty();
      };
      input.addEventListener('input', onEdit);
      input.addEventListener('change', onEdit);
    });

    /* The consultation date lives on another stage, so this listener is on the
       date input itself rather than on this pane. */
    const dateInput = el('consult-date');
    if (dateInput && !dateInput.dataset.vitalsDateBound) {
      dateInput.dataset.vitalsDateBound = '1';
      /* Guarded by the date itself, not by event.isTrusted: any move to a
         different day should show that day's record, however it was set. The
         date defaults applied at init set .value without dispatching, so this
         does not fire on load. */
      dateInput.addEventListener('change', () => {
        const d = consultDate();
        if (!d || d === loadedDate) return;
        loadForDate(d, { announce: true });
      });
    }

    syncSaveButton();
    emptyChart('fp-bp-chart', 'Select a client to see their trends');
    emptyChart('fp-bs-chart', 'Select a client to see their trends');
    /* A consultation can already have a client by the time this runs - a deep
       link, or a resumed draft - so do not wait for a stage change to load. */
    refresh();
  }

  return { wire, refresh, reset, save, isDirty, pullTriage, loadForDate, loadTrends, renderTrends };
})();

window.FP_VITALS = FP_VITALS;
