/* =============================================================================
   complaints.js - the consultation's Chief Complaint (Decision stage)
   -----------------------------------------------------------------------------
   Mirrors diagnoses.js: a small search box records straight into Medisoft's own
   model as api/complaints.php documents - the catalogue is `plaintes`, and a
   recorded complaint is a `vital_sign` row (vital_id 9) holding that
   plaintes.id. That is exactly how OPD's own chief-complaint widget
   (opd/plaintes.php -> app/api/plaintes/plaintes_api.php) and the referral
   workflow (PlainteModel::recordReferralComplaint) already record one - so a
   complaint entered here shows up in the patient's Medisoft file the same way
   a complaint entered at OPD does.

   Unlike a diagnosis, a chief complaint is not limited to a fixed catalogue: a
   nurse can type a new one. Typing text with no match and pressing Enter (or
   the "Add as a new complaint" result) records it as free text; the backend
   reuses an existing plaintes row case-insensitively or creates one - the
   catalogue's own create-if-not-exists rule.

   Removing one is a HARD delete of its vital_sign row (see api/complaints.php
   for why this differs from the diagnosis tab's soft delete).

   In static/demo mode the panel stands down, same as diagnoses.js.
   ============================================================================= */

var FP_COMPLAINTS = (function () {

  const MIN_QUERY = 2;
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
    const s = el('complaint-status');
    if (!s) return;
    s.textContent = text || '';
    s.className = 'diag-status' + (tone ? ' ' + tone : '');
  }

  function hideResults() { el('complaint-search-results')?.classList.add('hidden'); }

  /* ---- search (+ "add as new") -------------------------------------------- */

  function search(q) {
    const box = el('complaint-search-results');
    if (!box) return;
    q = String(q || '').trim();

    if (!live()) {
      box.innerHTML = '<div class="empty">The complaint list comes from Medisoft - not available in the demo copy.</div>';
      box.classList.remove('hidden');
      return;
    }
    if (q.length < MIN_QUERY) { hideResults(); return; }

    FP_API.searchComplaints(q)
      .then(data => {
        const rows = (data && data.results) || [];
        /* A chief complaint is free text, not only a fixed list - always offer
           to record exactly what was typed, even when matches exist. */
        const addNew = '<button data-new="1" type="button"><span>Add "' + esc(q) + '" as a new complaint</span></button>';
        box.innerHTML = (rows.length
          ? rows.map((r, i) =>
              '<button data-idx="' + i + '" type="button"><span>' + esc(r.label) + '</span></button>').join('')
          : '<div class="empty">No matching complaint on file.</div>') + addNew;
        box.dataset.items = JSON.stringify(rows);
        box.classList.remove('hidden');
      })
      .catch(err => {
        box.innerHTML = '<div class="empty">' + esc(err && err.message ? err.message : 'Search failed') + '</div>';
        box.classList.remove('hidden');
      });
  }

  /* ---- recorded list ----------------------------------------------------- */

  /* Scoped to the consultation DATE, same rule as diagnoses.js and vitals: the
     list is what was complained of at the visit being worked on, and it moves
     with the date picked on Client & Visit. */
  function renderRows(rows, visitDate) {
    const body = el('complaint-body');
    if (!body) return;
    rows = rows || [];

    const fmt = (typeof fmtDate === 'function') ? fmtDate : (x => x);
    const head = el('complaint-subhead');
    if (head) {
      head.textContent = 'Recorded complaints' +
        (patientId() && visitDate ? ' · ' + fmt(visitDate) : '');
    }

    if (!rows.length) {
      body.innerHTML = '<tr class="no-data"><td class="no-data" colspan="3">' +
        (patientId()
          ? 'No complaint recorded on ' + esc(fmt(visitDate)) + '.'
          : 'Select a client to see her complaints.') + '</td></tr>';
      return;
    }

    body.innerHTML = rows.map((r, i) =>
      '<tr data-complaint-row="' + r.id + '">' +
        '<td>' + (i + 1) + '</td>' +
        '<td>' + esc(r.label) + '</td>' +
        '<td><button class="rm-btn" data-remove-complaint="' + r.id + '" title="Remove this complaint" type="button">✕</button></td>' +
      '</tr>').join('');
  }

  /* Briefly mark a row so the eye lands on it after a record. */
  function flash(id) {
    if (!id) return;
    const tr = document.querySelector('#complaint-body [data-complaint-row="' + id + '"]');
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

    return FP_API.getComplaints(pid, date)
      .then(data => renderRows((data && data.rows) || [], date))
      .catch(err => {
        loadedKey = '';
        setStatus(err && err.message ? err.message : 'Could not read recorded complaints.', 'bad');
      });
  }

  /* ---- record / remove --------------------------------------------------- */

  function record(payload, label) {
    const pid = patientId();
    if (!pid) { setStatus('Select a client first.', 'warn'); return; }
    if (busy) return;
    busy = true;
    setStatus('Recording ' + label + '...');

    FP_API.recordComplaint(Object.assign({ patientId: pid, date: consultDate() }, payload))
      .then(res => {
        const shown = (res && res.label) || label;
        setStatus(res && res.created === false
          ? shown + ' was already recorded for this visit.'
          : shown + ' recorded.', 'ok');
        /* Point at the row, especially on a duplicate: "already recorded" is
           only reassuring if the nurse can see WHICH row it means. */
        return load(true).then(() => flash(res && res.id));
      })
      .catch(err => setStatus(err && err.message ? err.message : 'Could not record the complaint.', 'bad'))
      .then(() => { busy = false; });
  }

  function remove(id) {
    const pid = patientId();
    if (!pid || busy) return;
    busy = true;
    FP_API.removeComplaint(id, pid)
      .then(() => { setStatus('Complaint removed.', 'ok'); return load(true); })
      .catch(err => setStatus(err && err.message ? err.message : 'Could not remove it.', 'bad'))
      .then(() => { busy = false; });
  }

  /* ---- wiring ------------------------------------------------------------ */

  function wire() {
    const input = el('complaint-search');
    if (!input || input.dataset.complaintBound) return;
    input.dataset.complaintBound = '1';

    input.addEventListener('input', () => {
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(() => search(input.value), 220);
    });
    input.addEventListener('keydown', e => {
      if (e.key === 'Escape') { hideResults(); return; }
      /* Enter records exactly what was typed - the fast path for a complaint
         that is not on file yet, without hunting for an "Add" button. */
      if (e.key === 'Enter') {
        e.preventDefault();
        const text = input.value.trim();
        if (text.length < MIN_QUERY) return;
        input.value = '';
        hideResults();
        record({ text: text }, text);
      }
    });

    el('complaint-search-results')?.addEventListener('click', e => {
      const addBtn = e.target.closest('button[data-new]');
      if (addBtn) {
        const text = input.value.trim();
        input.value = '';
        hideResults();
        if (text) record({ text: text }, text);
        return;
      }
      const hit = e.target.closest('button[data-idx]');
      if (!hit) return;
      let items = [];
      try { items = JSON.parse(el('complaint-search-results').dataset.items || '[]'); } catch (err) {}
      const item = items[+hit.dataset.idx];
      if (!item) return;
      input.value = '';
      hideResults();
      record({ plainteId: item.plainteId }, item.label);
    });

    el('complaint-body')?.addEventListener('click', e => {
      const rm = e.target.closest('[data-remove-complaint]');
      if (rm) remove(+rm.getAttribute('data-remove-complaint'));
    });

    /* Clicking away closes the dropdown, as it does for diagnoses, labs and
       billing. */
    document.addEventListener('click', e => {
      if (!e.target.closest('#complaint-search-results') && e.target !== input) hideResults();
    });

    /* Complaints are keyed by (client, date), so a date change is a different
       set - the same rule diagnoses.js and the vitals stage follow. */
    el('consult-date')?.addEventListener('change', () => load(true));

    load(false);
  }

  /** The consultation switched client. */
  function reset() {
    loadedKey = '';
    setStatus('');
    hideResults();
    const input = el('complaint-search');
    if (input) input.value = '';
    load(false);
  }

  return { wire, load, reset, search };
})();

window.FP_COMPLAINTS = FP_COMPLAINTS;

document.addEventListener('DOMContentLoaded', function () { FP_COMPLAINTS.wire(); });
