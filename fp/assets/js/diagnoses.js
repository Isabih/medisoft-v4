/* =============================================================================
   diagnoses.js - the consultation's Diagnosis lookup (Decision stage)
   -----------------------------------------------------------------------------
   The prototype shipped a "Search diagnosis" box with no id and no JavaScript
   behind it, above a free-text ICD-11 repeater table. Nothing searched anything
   and nothing was ever saved: typing in it did exactly nothing.

   This replaces both with the host's own model, as api/diagnoses.php documents:
   the catalogue is `diags`, and a recorded diagnosis is a `diag_client` row
   holding that diags.id. Picking one records it immediately against the client
   and the consultation date - the same choice made for vitals, and for the same
   reason: it belongs in the patient's Medisoft file, not only in this module's
   own snapshot of the form.

   Removing one is a soft delete (`deleted = 1`), exactly as Medisoft does it;
   no row is ever destroyed.

   In static/demo mode the whole thing stands down - there is no catalogue to
   search - and the panel says so instead of looking broken.
   ============================================================================= */

var FP_DIAGNOSES = (function () {

  const MIN_QUERY = 2;              /* one letter matches half the catalogue */
  let searchTimer = null;
  let loadedKey = '';               /* patientId|date the list currently shows */
  let busy = false;

  function el(id) { return document.getElementById(id); }
  function live() { return window.FP_API && FP_API.mode !== 'static'; }
  function patientId() { return window.FP_CURRENT_PATIENT_ID || null; }

  function consultDate() {
    const d = el('consult-date')?.value;
    if (/^\d{4}-\d{2}-\d{2}$/.test(d || '')) return d;
    return (typeof consultDateValue === 'function') ? consultDateValue()
         : new Date().toISOString().slice(0, 10);
  }

  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"]/g, c => (
      { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  }

  function setStatus(text, tone) {
    const s = el('diag-status');
    if (!s) return;
    s.textContent = text || '';
    s.className = 'diag-status' + (tone ? ' ' + tone : '');
  }

  function hideResults() { el('diag-search-results')?.classList.add('hidden'); }

  /* ---- search ------------------------------------------------------------ */

  function search(q) {
    const box = el('diag-search-results');
    if (!box) return;
    q = String(q || '').trim();

    if (!live()) {
      box.innerHTML = '<div class="empty">The diagnosis list comes from Medisoft - not available in the demo copy.</div>';
      box.classList.remove('hidden');
      return;
    }
    if (q.length < MIN_QUERY) { hideResults(); return; }

    FP_API.searchDiagnoses(q)
      .then(data => {
        const rows = (data && data.results) || [];
        box.innerHTML = rows.length
          ? rows.map((r, i) =>
              '<button type="button" data-idx="' + i + '"><span>' + esc(r.label) +
              (r.french ? '<small>' + esc(r.french) + '</small>' : '') + '</span>' +
              (r.code ? '<b>' + esc(r.code) + '</b>' : '') + '</button>').join('')
          : '<div class="empty">No diagnosis matches "' + esc(q) + '".</div>';
        box.dataset.items = JSON.stringify(rows);
        box.classList.remove('hidden');
      })
      .catch(err => {
        box.innerHTML = '<div class="empty">' + esc(err && err.message ? err.message : 'Search failed') + '</div>';
        box.classList.remove('hidden');
      });
  }

  /* ---- recorded list ----------------------------------------------------- */

  /* The list is scoped to the consultation DATE, like the vitals stage: it
     shows what was diagnosed at the visit being worked on, not the client's
     whole history. The heading carries the date, so a short list never reads as
     "her record is nearly empty" when it means "nothing else was recorded that
     day" - and changing the date on Client & Visit moves the list with it. */
  function renderRows(rows, visitDate) {
    const body = el('diagnosis-body');
    if (!body) return;
    rows = rows || [];

    const fmt = (typeof fmtDate === 'function') ? fmtDate : (x => x);
    const head = el('diag-subhead');
    if (head) {
      head.textContent = 'Recorded diagnoses' +
        (patientId() && visitDate ? ' \u00b7 ' + fmt(visitDate) : '');
    }

    if (!rows.length) {
      body.innerHTML = '<tr class="no-data"><td class="no-data" colspan="5">' +
        (patientId()
          ? 'No diagnosis recorded on ' + esc(fmt(visitDate)) + '.'
          : 'Select a client to see her diagnoses.') + '</td></tr>';
      return;
    }

    body.innerHTML = rows.map((r, i) =>
      '<tr data-diag-row="' + r.id + '"' + (r.isFp ? '' : ' class="diag-past"') + '>' +
        '<td>' + (i + 1) + '</td>' +
        '<td>' + esc(r.label) + (r.code ? ' <span class="diag-code">' + esc(r.code) + '</span>' : '') + '</td>' +
        '<td>' + (r.french ? esc(r.french) : '<span class="text-muted">-</span>') + '</td>' +
        '<td>' + esc(fmt(r.date)) +
          (r.isFp ? '' : ' <span class="diag-other">other service</span>') + '</td>' +
        /* Only what THIS module recorded is removable: a row another service
           wrote is shown for context but is not ours to void. */
        '<td>' + (r.isFp
          ? '<button class="rm-btn" type="button" data-remove-diag="' + r.id + '" title="Remove this diagnosis">✕</button>'
          : '') + '</td>' +
      '</tr>').join('');
  }

  /* Briefly mark a row so the eye lands on it after a record. */
  function flash(id) {
    if (!id) return;
    const tr = document.querySelector('#diagnosis-body [data-diag-row="' + id + '"]');
    if (!tr) return;
    tr.classList.remove('diag-flash');
    void tr.offsetWidth;                       /* restart the animation */
    tr.classList.add('diag-flash');
    tr.scrollIntoView({ block: 'nearest' });
  }

  function load(force) {
    const pid = patientId();
    const date = consultDate();
    const key = pid + '|' + date;

    if (!live() || !pid) { renderRows([], date); loadedKey = ''; return Promise.resolve(); }
    if (!force && key === loadedKey) return Promise.resolve();
    loadedKey = key;

    return FP_API.getDiagnoses(pid, date)
      .then(data => renderRows((data && data.rows) || [], date))
      .catch(err => {
        loadedKey = '';
        setStatus(err && err.message ? err.message : 'Could not read recorded diagnoses.', 'bad');
      });
  }

  /* ---- record / remove --------------------------------------------------- */

  function record(diag) {
    const pid = patientId();
    if (!pid) { setStatus('Select a client first.', 'warn'); return; }
    if (busy) return;
    busy = true;
    setStatus('Recording ' + diag.label + '...');

    FP_API.recordDiagnosis({ patientId: pid, diagId: diag.diagId, date: consultDate() })
      .then(res => {
        setStatus(res && res.created === false
          ? diag.label + ' was already recorded for this visit.'
          : diag.label + ' recorded.', 'ok');
        /* Point at the row, especially on a duplicate: "already recorded" is
           only reassuring if the nurse can see WHICH row it means. */
        return load(true).then(() => flash(res && res.id));
      })
      .catch(err => setStatus(err && err.message ? err.message : 'Could not record the diagnosis.', 'bad'))
      .then(() => { busy = false; });
  }

  function remove(id) {
    const pid = patientId();
    if (!pid || busy) return;
    busy = true;
    FP_API.removeDiagnosis(id, pid)
      .then(() => { setStatus('Diagnosis removed.', 'ok'); return load(true); })
      .catch(err => setStatus(err && err.message ? err.message : 'Could not remove it.', 'bad'))
      .then(() => { busy = false; });
  }

  /* ---- wiring ------------------------------------------------------------ */

  function wire() {
    const input = el('diag-search');
    if (!input || input.dataset.diagBound) return;
    input.dataset.diagBound = '1';

    input.addEventListener('input', () => {
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(() => search(input.value), 220);
    });
    input.addEventListener('keydown', e => { if (e.key === 'Escape') hideResults(); });

    el('diag-search-results')?.addEventListener('click', e => {
      const hit = e.target.closest('button[data-idx]');
      if (!hit) return;
      let items = [];
      try { items = JSON.parse(el('diag-search-results').dataset.items || '[]'); } catch (err) {}
      const diag = items[+hit.dataset.idx];
      if (!diag) return;
      input.value = '';
      hideResults();
      record(diag);
    });

    el('diagnosis-body')?.addEventListener('click', e => {
      const rm = e.target.closest('[data-remove-diag]');
      if (rm) remove(+rm.getAttribute('data-remove-diag'));
    });

    /* Clicking away closes the dropdown, as it does for labs and billing. */
    document.addEventListener('click', e => {
      if (!e.target.closest('#diag-search-results') && e.target !== input) hideResults();
    });

    /* Diagnoses are keyed by (client, date), so a date change is a different
       set - the same rule the vitals stage follows. */
    el('consult-date')?.addEventListener('change', () => load(true));

    load(false);
  }

  /** The consultation switched client. */
  function reset() {
    loadedKey = '';
    setStatus('');
    hideResults();
    const input = el('diag-search');
    if (input) input.value = '';
    load(false);
  }

  return { wire, load, reset, search };
})();

window.FP_DIAGNOSES = FP_DIAGNOSES;

document.addEventListener('DOMContentLoaded', function () { FP_DIAGNOSES.wire(); });
