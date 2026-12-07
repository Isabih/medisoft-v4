/* =============================================================================
   labs.js - "Requested investigations" (Clinical stage): lab requests that
   land on the laboratory's pending list, results fetched when the lab
   records them, and point-of-care (rapid) results entered by the nurse.
   -----------------------------------------------------------------------------
   Request  = an invoice line of type 'laboratoire' written through
              api/billing.php (priced for the insurance, dedupe, audit log).
              The lab's pending list is orders type='laboratoire' done=0.
   Results  = lab_results rows read through api/labs.php; polled every 20 s
              while a request is pending and the consultation page is open.
   POC      = acts.rapid = 1: the nurse picks Positive / Negative /
              Indeterminate inline; api/labs.php writes lab_results the way
              the host's RapidTestModel does and marks the order done.

   Demo copy (FP_API.mode === 'static'): the prototype checklist stays.
   Every backend string reaching innerHTML goes through fpEsc().
   ============================================================================= */

(function () {
  'use strict';

  let CATALOG = null;        /* {acts:[], quick:[]} for the current patient */
  let PICKED = {};           /* actId -> act (selected for request) */
  let TODAY = [];            /* today's lab lines with status/result */
  let LAST_KEY = '';
  let POLL = null;
  let SEARCH_TIMER = null;
  let BUSY = false;

  const $ = id => document.getElementById(id);
  const esc = v => (typeof fpEsc === 'function') ? fpEsc(v) : String(v == null ? '' : v);
  const money = n => (typeof fmtFr === 'function') ? fmtFr(n) : 'Frw ' + Math.round(n || 0).toLocaleString();
  const live = () => window.FP_API && FP_API.mode !== 'static';

  function ctx() {
    let upid = ($('consult-client-upid')?.textContent || '').trim();
    if (upid === 'HLC-PAT-2025-668644' || upid === '-') upid = '';
    return {
      patientId: window.FP_CURRENT_PATIENT_ID || null, upid,
      date: $('consult-date')?.value || (typeof fpTodayISO === 'function' ? fpTodayISO() : new Date().toISOString().slice(0, 10))
    };
  }
  const hasClient = c => !!(c.patientId || c.upid);
  const who = c => c.patientId || ('upid:' + c.upid);

  function setStatus(text, tone) {
    const s = $('lab-status'); if (!s) return;
    s.textContent = text || '';
    s.className = 'lab-status' + (tone ? ' ' + tone : '');
  }

  /* ---- quick picks + request bar ------------------------------------------ */
  function renderQuick() {
    const box = $('lab-quick'); if (!box) return;
    const todayIds = new Set(TODAY.map(t => t.actId));
    const quick = (CATALOG && CATALOG.quick) || [];
    const extra = Object.values(PICKED).filter(a => !quick.some(q => q.actId === a.actId));
    const all = quick.concat(extra);
    if (!all.length) { box.innerHTML = '<span class="text-muted">No lab tests found in the tarification.</span>'; return; }
    box.innerHTML = all.map(a => {
      const requested = todayIds.has(a.actId);
      const on = !!PICKED[a.actId];
      return '<label class="lab-chip' + (requested ? ' requested' : '') + (on ? ' on' : '') + '" title="' + esc(a.label) + (a.rapid ? ' - point-of-care' : '') + '">' +
        '<input type="checkbox" data-act="' + a.actId + '"' + (on ? ' checked' : '') + (requested ? ' disabled' : '') + '>' +
        '<span>' + esc(a.label) + '</span>' +
        (a.rapid ? '<em>POC</em>' : '') +
        '<small>' + (requested ? 'requested' : money(a.price)) + '</small></label>';
    }).join('');
    updateRequestBar();
  }

  function updateRequestBar() {
    const sel = Object.values(PICKED);
    const total = sel.reduce((s, a) => s + (a.price || 0), 0);
    const t = $('lab-total'); if (t) t.textContent = sel.length ? sel.length + ' test' + (sel.length > 1 ? 's' : '') + ' · ' + money(total) : '';
    const b = $('lab-request'); if (b) b.disabled = BUSY || !sel.length;
  }

  /* ---- today's requests / results ---------------------------------------- */
  function renderRows() {
    const box = $('lab-rows'); if (!box) return;
    if (!TODAY.length) { box.innerHTML = '<div class="billing-empty">No lab request today.</div>'; return; }
    box.innerHTML = TODAY.map(t => {
      let right;
      if (t.result) {
        right = '<span class="lab-result ' + esc(t.result.tone) + '">' + esc(t.result.label) + '</span>' +
          (t.result.comment ? '<span class="lab-meta">' + esc(t.result.comment) + '</span>' : '') +
          '<span class="lab-meta">' + esc(t.result.by ? 'by ' + t.result.by : '') + (t.result.at ? ' · ' + esc(t.result.at) : '') + '</span>' +
          (t.rapid ? '<button type="button" class="lab-edit" data-act="' + t.actId + '" title="Change the point-of-care result">edit</button>' : '');
      } else if (t.rapid) {
        right = '<span class="lab-poc" data-act="' + t.actId + '">' +
          '<select class="lab-poc-result" aria-label="Result"><option value="">Result...</option><option value="1">Positive</option><option value="3">Negative</option><option value="2">Indeterminate</option></select>' +
          '<input type="text" class="lab-poc-comment" placeholder="note (optional)" aria-label="Comment">' +
          '<button type="button" class="btn btn-sm btn-success lab-poc-save" data-act="' + t.actId + '">Save</button></span>';
      } else {
        right = '<span class="lab-result pending">' + (typeof fpIcon === 'function' ? fpIcon('clock', 11) : '') + ' Pending in lab</span>';
      }
      return '<div class="lab-row' + (t.result ? ' resulted' : '') + '" data-act="' + t.actId + '">' +
        '<div class="lab-name"><b>' + esc(t.label) + '</b>' + (t.rapid ? '<em class="lab-poc-tag">POC</em>' : '') +
          '<span class="lab-meta">requested ' + esc(String(t.requestedAt || '').slice(11, 16)) + ' · ' + money(t.price) + '</span></div>' +
        '<div class="lab-right">' + right + '</div>' +
      '</div>';
    }).join('');
  }

  function renderEarlier(list) {
    const box = $('lab-earlier'); const cnt = $('lab-earlier-count'); const wrap = $('lab-earlier-wrap');
    if (!box) return;
    if (cnt) cnt.textContent = list.length ? '(' + list.length + ')' : '';
    if (wrap) wrap.classList.toggle('hidden', !list.length);
    box.innerHTML = list.map(e => '<div class="lab-row small"><div class="lab-name"><b>' + esc(e.label) + '</b><span class="lab-meta">' + esc(e.date) + '</span></div>' +
      '<div class="lab-right"><span class="lab-result ' + esc(e.result.tone) + '">' + esc(e.result.label) + '</span></div></div>').join('');
  }

  /* ---- data ---------------------------------------------------------------- */
  async function loadCatalog(force) {
    const c = ctx();
    if (!hasClient(c)) return;
    const key = 'cat|' + who(c);
    if (!force && CATALOG && CATALOG._key === key) return;
    try {
      const data = await FP_API.getLabCatalog(who(c));
      CATALOG = data; CATALOG._key = key;
    } catch (e) { CATALOG = { acts: [], quick: [], _key: key }; }
    renderQuick();
  }

  async function loadOrders(force) {
    const c = ctx();
    if (!hasClient(c)) { TODAY = []; renderRows(); renderEarlier([]); stopPoll(); return; }
    const key = who(c) + '|' + c.date;
    if (!force && key === LAST_KEY) return;
    LAST_KEY = key;
    try {
      const data = await FP_API.getLabOrders(who(c), c.date);
      TODAY = data.today || [];
      renderRows(); renderQuick(); renderEarlier(data.earlier || []);
      const pending = TODAY.filter(t => !t.result).length;
      setStatus(TODAY.length
        ? (pending ? pending + ' pending in the laboratory - results appear here automatically' : 'All results in')
        : '', pending ? '' : 'ok');
      if (pending) startPoll(); else stopPoll();
    } catch (e) {
      setStatus('Could not load lab orders: ' + e.message, 'error');
    }
  }

  function startPoll() {
    if (POLL) return;
    POLL = window.setInterval(() => {
      const page = $('page-consultation');
      if (!page || page.classList.contains('hidden') || page.offsetParent === null) return;
      LAST_KEY = ''; loadOrders(true);
    }, 20000);
  }
  function stopPoll() { if (POLL) { window.clearInterval(POLL); POLL = null; } }

  /* ---- search any lab test ------------------------------------------------ */
  async function search(q) {
    const box = $('lab-search-results'); if (!box) return;
    const c = ctx();
    q = String(q || '').trim();
    if (!hasClient(c) || q.length < 2) { box.classList.add('hidden'); return; }
    try {
      const data = await FP_API.getLabCatalog(who(c), q);
      const acts = data.acts || [];
      box.innerHTML = acts.length ? acts.map((a, i) => '<button type="button" data-idx="' + i + '"' + (PICKED[a.actId] ? ' disabled' : '') + '><span>' + esc(a.label) +
        '<small>' + (a.rapid ? 'point-of-care' : 'laboratory') + '</small></span><b>' + money(a.price) + '</b></button>').join('')
        : '<div class="empty">No lab test matches "' + esc(q) + '".</div>';
      box.dataset.items = JSON.stringify(acts);
      box.classList.remove('hidden');
    } catch (e) { box.innerHTML = '<div class="empty">' + esc(e.message) + '</div>'; box.classList.remove('hidden'); }
  }

  /* ---- request & bill ---------------------------------------------------- */
  async function requestSelected() {
    const c = ctx();
    const sel = Object.values(PICKED);
    if (!sel.length || !hasClient(c)) return;
    const total = sel.reduce((s, a) => s + (a.price || 0), 0);
    let yes = true;
    if (typeof fpConfirm === 'function') {
      yes = await fpConfirm({
        title: 'Request lab tests',
        bodyHtml: 'These tests will be billed and sent to the laboratory for <b>' + esc(c.date) + '</b>.' +
          '<div class="confirm-summary">' + sel.map(a => '<div><span>' + esc(a.label) + (a.rapid ? ' <small>(point-of-care)</small>' : '') + '</span><b>' + money(a.price) + '</b></div>').join('') +
          '<div><span>Total</span><b>' + money(total) + '</b></div></div>',
        confirmLabel: 'Request ' + sel.length + ' test' + (sel.length > 1 ? 's' : ''), tone: 'success'
      });
    }
    if (!yes) return;
    BUSY = true; updateRequestBar(); setStatus('Sending to the laboratory...');
    try {
      const res = await FP_API.confirmBilling({
        patient_id: c.patientId || '', upid: c.upid, date: c.date,
        items: sel.map(a => ({ kind: 'act', id: a.actId, quantity: 1, source: 'manual' }))
      });
      if (typeof showToast === 'function') showToast((res.count || sel.length) + ' test' + ((res.count || sel.length) > 1 ? 's' : '') + ' requested and billed', 'success');
      PICKED = {};
      BUSY = false;
      LAST_KEY = ''; await loadOrders(true);
      if (window.FP_BILLING) FP_BILLING.refresh();
    } catch (e) {
      BUSY = false; updateRequestBar();
      setStatus('Request failed - nothing was written: ' + e.message, 'error');
      if (typeof showToast === 'function') showToast('Request failed: ' + e.message, 'error');
    }
  }

  /* ---- POC result ---------------------------------------------------------- */
  async function savePoc(actId, wrap) {
    const c = ctx();
    const result = wrap.querySelector('.lab-poc-result')?.value || '';
    const comment = wrap.querySelector('.lab-poc-comment')?.value || '';
    if (!result) { if (typeof showToast === 'function') showToast('Pick a result first', 'info'); return; }
    const btn = wrap.querySelector('.lab-poc-save'); if (btn) btn.disabled = true;
    try {
      const res = await FP_API.saveLabResult({ patient_id: c.patientId || '', upid: c.upid, date: c.date, act_id: actId, result, comment });
      if (typeof showToast === 'function') showToast(res.label + ': ' + res.result.label, 'success');
      LAST_KEY = ''; await loadOrders(true);
    } catch (e) {
      if (btn) btn.disabled = false;
      if (typeof showToast === 'function') showToast('Could not save: ' + e.message, 'error');
    }
  }

  /* ---- snapshot for the consultation payload ------------------------------ */
  function snapshotRows() {
    return TODAY.map(t => [t.label, t.result ? t.result.label : 'pending', t.result ? (t.result.by || '') : '', t.rapid ? 'POC' : 'lab', String(t.orderId)]);
  }

  /* ---- wiring -------------------------------------------------------------- */
  function wire() {
    const panel = $('lab-panel');
    if (!panel || panel.dataset.bound) return;
    panel.dataset.bound = '1';

    if (!live()) return;                       /* demo copy keeps the checklist */
    panel.classList.remove('hidden');
    $('lab-demo-checklist')?.classList.add('hidden');
    document.querySelector('#sec-investigations + .section-helper')?.classList.add('hidden');

    panel.addEventListener('change', e => {
      const cb = e.target.closest('#lab-quick input[type=checkbox]');
      if (cb) {
        const id = +cb.dataset.act;
        const a = (CATALOG?.quick || []).concat(CATALOG?.acts || []).find(x => x.actId === id) || PICKED[id];
        if (cb.checked && a) PICKED[id] = a; else delete PICKED[id];
        renderQuick();
      }
    });
    panel.addEventListener('click', e => {
      const hit = e.target.closest('#lab-search-results button[data-idx]');
      if (hit) {
        let items = []; try { items = JSON.parse($('lab-search-results').dataset.items || '[]'); } catch (err) {}
        const a = items[+hit.dataset.idx];
        if (a) { PICKED[a.actId] = a; renderQuick(); const inp = $('lab-search'); if (inp) inp.value = ''; $('lab-search-results')?.classList.add('hidden'); }
        return;
      }
      const save = e.target.closest('.lab-poc-save');
      if (save) { savePoc(+save.dataset.act, save.closest('.lab-poc')); return; }
      const edit = e.target.closest('.lab-edit');
      if (edit) {
        const t = TODAY.find(x => x.actId === +edit.dataset.act);
        if (t) { t.result = null; renderRows(); }
        return;
      }
    });
    $('lab-request')?.addEventListener('click', requestSelected);
    const input = $('lab-search');
    if (input) {
      input.addEventListener('input', () => { window.clearTimeout(SEARCH_TIMER); SEARCH_TIMER = window.setTimeout(() => search(input.value), 220); });
      input.addEventListener('keydown', e => { if (e.key === 'Escape') $('lab-search-results')?.classList.add('hidden'); });
    }
    document.addEventListener('click', e => { if (!e.target.closest('#lab-panel .billing-search-wrap')) $('lab-search-results')?.classList.add('hidden'); });
    $('consult-date')?.addEventListener('change', () => { LAST_KEY = ''; loadOrders(true); });

    if (typeof hydrateIcons === 'function') hydrateIcons(panel);
    refreshAll(false);
    window.setInterval(() => {
      const page = $('page-consultation');
      if (page && !page.classList.contains('hidden') && page.offsetParent !== null) refreshAll(false);
    }, 2000);
  }

  function refreshAll(force) { loadCatalog(force); loadOrders(force); }

  function hookClientChanges() {
    if (typeof window.setConsultationClient !== 'function' || window.setConsultationClient._labsHooked) return;
    const orig = window.setConsultationClient;
    const wrapped = function () {
      const out = orig.apply(this, arguments);
      PICKED = {}; TODAY = []; LAST_KEY = ''; CATALOG = null;
      window.setTimeout(() => refreshAll(true), 0);
      return out;
    };
    wrapped._labsHooked = true;
    window.setConsultationClient = wrapped;
  }

  document.addEventListener('DOMContentLoaded', () => { window.setTimeout(() => { hookClientChanges(); wire(); }, 0); });

  function summary() {
    return {
      pending: TODAY.filter(t => !t.result).length,
      resulted: TODAY.filter(t => !!t.result).length,
      picked: Object.keys(PICKED).length
    };
  }

  window.FP_LABS = { refresh: () => { LAST_KEY = ''; refreshAll(true); }, snapshotRows, summary };
})();
