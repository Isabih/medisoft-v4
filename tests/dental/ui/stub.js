/* In-page fake of the dental endpoints for the headless UI test (mirrors DentalController's rules). */
(function () {
  window.__errs=[];window.addEventListener('error',function(e){window.__errs.push(e.message+' @'+String(e.filename||'').split('/').pop()+':'+e.lineno)});window.addEventListener('unhandledrejection',function(e){window.__errs.push('rej '+(e.reason&&(e.reason.stack||e.reason.message)))});
  var visit = null, history = null, px = [], calls = [];
  var lines = [
    { order_id: 101, act_id: 5, act: 'Extraction adult', quantity: 2, unit: 'tooth', takes_surface: false, items: [], note: null, live: true, over: false },
    { order_id: 102, act_id: 9, act: 'Gross scaling and polishing per quadrant', quantity: 2, unit: 'quadrant', takes_surface: false, items: [], note: null, live: true, over: false },
    { order_id: 103, act_id: 10, act: 'Temporary filling with zoe', quantity: 1, unit: 'tooth', takes_surface: true, items: [], note: null, live: true, over: false },
    { order_id: 104, act_id: 3, act: 'External bleaching - full tray per arch', quantity: null, unit: 'arch', takes_surface: false, items: [{ tooth: null, quadrant: null, arch: 1, surface: null }], note: 'shade A2', live: false, over: false },
    { order_id: 105, act_id: 5, act: 'Extraction adult', quantity: 1, unit: 'tooth', takes_surface: false, items: [{ tooth: 18, quadrant: null, arch: null, surface: null }, { tooth: 28, quadrant: null, arch: null, surface: null }], note: null, live: true, over: true }
  ];
  window.__calls = calls; window.__failNext = false;
  var J = function (o, s) { return Promise.resolve(new Response(JSON.stringify(o), { status: s || 200, headers: { 'Content-Type': 'application/json' } })); };
  var real = window.fetch;
  window.fetch = function (url, opt) {
    url = String(url); var body = opt && opt.body ? JSON.parse(opt.body) : null;
    if (/app\/api\/dental\/|app\/api\/care\/history|get_diagnostic|make_receipt/.test(url)) calls.push((body ? 'POST ' : 'GET ') + url.replace(/^.*\/(app|care)\//, '') + (body ? ' ' + JSON.stringify(body) : ''));
    if (window.__failNext && body) { window.__failNext = false; return J({ ok: false, error: 'simulated failure' }, 500); }
    if (/dental\/visit\.php/.test(url)) {
      if (!body) return J({ ok: true, visit: visit, presumptive: px, return_visit: true, previous_visit: '2026-02-18', can_write: true, queued: true });
      visit = visit || { programmed_visit: null, general_exam_status: null, general_exam_note: null, hiv_detail: null, tpt: null, tpt_year: null, treatment_action: null, education: null, conclusion_of_exam: null, next_rdv: null };
      if (body.field === 'next_rdv' && body.value && body.value <= '2026-10-14') return J({ ok: false, error: 'The next appointment must be after the visit date (2026-10-14)' }, 400);
      visit[body.field] = body.value === '' ? null : (/^\d+$/.test(String(body.value)) && body.field !== 'next_rdv' ? Number(body.value) : body.value);
      if (body.field === 'hiv_detail' && visit.hiv_detail !== 1) { visit.tpt = null; visit.tpt_year = null; }
      return J({ ok: true, visit: visit });
    }
    if (/care\/history\.php/.test(url)) {
      if (!body) return J({ ok: true, history: history, can_write: true });
      history = history || {}; history[body.field] = body.value === '' ? null : (body.field === 'allergy' ? Number(body.value) : body.value);
      if (body.field === 'allergy' && history.allergy !== 1) history.allergy_specify = null;
      return J({ ok: true, history: history });
    }
    if (/dental\/presumptive\.php\?action=add/.test(url)) { if (!px.some(function (p) { return p.diag_id === body.diag_id; })) px.push({ diag_id: body.diag_id, name: 'Dental caries' }); return J({ ok: true, presumptive: px }); }
    if (/dental\/presumptive\.php\?action=remove/.test(url)) { px = px.filter(function (p) { return p.diag_id !== body.diag_id; }); return J({ ok: true, presumptive: px }); }
    if (/dental\/teeth\.php\?action=note/.test(url)) { var l0 = lines.filter(function (l) { return l.order_id === body.order_id; })[0]; l0.note = body.note.trim() || null; return J({ ok: true, order_id: body.order_id, note: l0.note }); }
    if (/dental\/teeth\.php/.test(url)) {
      if (!body) return J({ ok: true, lines: JSON.parse(JSON.stringify(lines)), can_write: true });
      var l = lines.filter(function (x) { return x.order_id === body.order_id; })[0];
      var stored = l.items.map(function (i) { return i[l.unit]; });
      var keys = body.items.map(function (i) { return i[l.unit]; });
      var onlyRemoves = body.items.length < stored.length && keys.every(function (k) { return stored.indexOf(k) !== -1; });
      if (body.items.length > l.quantity && !onlyRemoves) return J({ ok: false, error: 'This line is for ' + l.quantity + '; ' + body.items.length + ' were chosen.' }, 400);
      l.items = body.items.map(function (i) { return { tooth: i.tooth || null, quadrant: i.quadrant || null, arch: i.arch || null, surface: i.surface || null }; });
      return J({ ok: true, order_id: l.order_id, items: l.items, label: '', quantity: l.quantity, over: l.items.length > l.quantity });
    }
    if (/get_diagnostic\.php/.test(url)) return J([{ id: 77, english: 'Dental caries', french: 'Carie dentaire' }]);
    if (/make_receipt\.php/.test(url)) return J({ status: 'success', orders_insured: [{ order_id: 101, item: '5', type: 'soins', quantity: 2, unityp: 11081, insured: 1, item_name: 'Extraction adult', amount: 22162, insurance: 0, patient: 22162 }], orders_not_insured: [], orders_ambulance: [], paid: false, total_global: 22162, total_insured: 22162, total_not_insured: 0, tm_ambulance: 0 });
    return real.apply(this, arguments);
  };
})();
