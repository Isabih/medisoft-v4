/* In-page fake of the eye-care endpoints for the headless UI test (mirrors EyeController's rules). */
(function () {
  window.__errs=[];window.addEventListener('error',function(e){window.__errs.push(e.message+' @'+String(e.filename||'').split('/').pop()+':'+e.lineno)});window.addEventListener('unhandledrejection',function(e){window.__errs.push('rej '+(e.reason&&(e.reason.stack||e.reason.message)))});
  var visit = null, comps = [], other = null, asm = {}, calls = [];
  var BOTH = { 3: 1, 4: 1 };
  window.__calls = calls; window.__failNext = false;
  var J = function (o, s) { return Promise.resolve(new Response(JSON.stringify(o), { status: s || 200, headers: { 'Content-Type': 'application/json' } })); };
  var real = window.fetch;
  window.fetch = function (url, opt) {
    url = String(url); var body = opt && opt.body ? JSON.parse(opt.body) : null;
    if (/app\/api\/eye\//.test(url)) calls.push((body ? 'POST ' : 'GET ') + url.replace(/^.*\/eye\//, '').replace(/\?.*$/, '') + (body ? ' ' + JSON.stringify(body) : ''));
    if (window.__failNext && body) { window.__failNext = false; return J({ ok: false, error: 'simulated failure' }, 500); }
    if (/eye\/visit\.php/.test(url)) {
      if (!body) return J({ ok: true, visit: visit, queued: true, can_write: true });
      visit = visit || { id: 1, context: 2, other_symptoms: null, treatment_type: null, treatment_action: null, education: null };
      visit[body.field] = body.value === '' ? null : (/^\d+$/.test(String(body.value)) && /^(context|treatment_type)$/.test(body.field) ? Number(body.value) : body.value);
      return J({ ok: true, visit: visit });
    }
    if (/eye\/complaints\.php/.test(url)) {
      if (!body) return J({ ok: true, complaints: comps.slice(), other_symptoms: other, can_write: true });
      var hasOther = body.complaints.some(function (c) { return c.symptom_code === 24; });
      if (hasOther && !(body.other_symptoms || '').trim()) return J({ ok: false, error: 'Other symptoms: please describe them' }, 400);
      comps = body.complaints.map(function (c) { return { symptom_code: c.symptom_code, affected_eye: c.affected_eye }; });
      other = hasOther ? body.other_symptoms.trim() : null;
      return J({ ok: true, complaints: comps.slice(), other_symptoms: other });
    }
    if (/eye\/assessment\.php/.test(url)) {
      if (!body) return J({ ok: true, items: JSON.parse(JSON.stringify(asm)), can_write: true });
      body.items.forEach(function (it) {
        var r = asm[it.item_no] || { right: null, left: null };
        if ('both' in it) { r.right = it.both; r.left = it.both; }
        if ('right' in it) r.right = it.right; if ('left' in it) r.left = it.left;
        if (r.right === null && r.left === null) delete asm[it.item_no]; else asm[it.item_no] = r;
      });
      return J({ ok: true, items: JSON.parse(JSON.stringify(asm)) });
    }
    return real.apply(this, arguments);
  };
})();
