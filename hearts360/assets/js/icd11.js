/* =============================================================================
   icd11.js — diagnosis search typeahead (care modal, Diagnosis pane)
   -----------------------------------------------------------------------------
   Source: the facility's Medisoft table `diags`, served by
       api/icd11/search.php  ->  {ok, total, results:[{code, title}]}
   code = diags.id (the value api/diagnoses.php stores), title = diags name.

   2026-09-25
     - The built-in demo list (BA00, BA01, BA02...) is gone. It was shown
       every time the endpoint failed, so the screen looked like it worked
       while nothing came from `diags`. A failure is now shown as an error.
     - The whole `diags` list is loaded once (on first focus) and filtered in
       the browser, so every diagnosis is listed: focus the box to see them
       all, type to narrow down (name in English/French or the id).
   ============================================================================= */

const ICD11_ENDPOINT = 'api/icd11/search.php';   // relative to /hearts360/
const ICD11_DEBOUNCE_MS = 150;

let _diagsCache = null;      // [{code, title, _s}] once loaded
let _diagsLoading = null;    // in-flight Promise

function _diagNorm(s) {
  return String(s || '')
    .toLowerCase()
    .normalize('NFD').replace(/[̀-ͯ]/g, '');   // "diabète" matches "diabete"
}

function _escHtml(s) {
  return String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

/** Load every row of `diags` once. Rejects with a readable message on failure. */
function loadDiags(force) {
  if (_diagsCache && !force) return Promise.resolve(_diagsCache);
  if (_diagsLoading && !force) return _diagsLoading;
  _diagsLoading = (async () => {
    let res, data;
    try {
      res = await fetch(ICD11_ENDPOINT, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    } catch (e) {
      throw new Error('cannot reach the server');
    }
    try { data = await res.json(); } catch (_) { data = null; }
    if (res.status === 401) throw new Error('session expired — please log in to Medisoft again');
    if (!res.ok || !data || data.ok === false || !Array.isArray(data.results)) {
      throw new Error((data && data.error) || ('HTTP ' + res.status));
    }
    _diagsCache = data.results.map((r) => ({
      code: String(r.code),
      title: String(r.title || ''),
      _s: _diagNorm(r.code + ' ' + r.title),
    }));
    return _diagsCache;
  })();
  _diagsLoading.catch(() => { _diagsLoading = null; });   // allow a retry after a failure
  return _diagsLoading;
}

/**
 * Search the diagnosis list — Promise<Array<{code, title}>>.
 * Empty query = the whole list. Every word typed must appear (any order).
 */
async function searchIcd11(query) {
  const all = await loadDiags();
  const words = _diagNorm(query).split(/\s+/).filter(Boolean);
  if (!words.length) return all;
  return all.filter((d) => words.every((w) => d._s.includes(w)));
}

/* -------------------------------------------------------------------------
   Typeahead wiring — every [data-icd11-search] block on the page.
   ------------------------------------------------------------------------- */
function _initIcd11Search(container) {
  const input   = container.querySelector('input[type="text"]');
  const list    = container.querySelector('.icd11-results');
  const status  = container.querySelector('.icd11-status');
  const codeIn  = container.querySelector('input[name="icd11_code"]');
  const titleIn = container.querySelector('input[name="icd11_title"]');
  if (!input || !list) return;

  /* the whole list can be long: keep it scrollable */
  list.style.maxHeight = list.style.maxHeight || '320px';
  list.style.overflowY = 'auto';
  input.placeholder = 'Type a diagnosis name or its number - click to see the full list';

  let timer = null;
  let activeIdx = -1;
  let seq = 0;

  function render(items) {
    activeIdx = -1;
    if (!items || items.length === 0) {
      list.innerHTML = '<li class="icd11-empty">No matches</li>';
    } else {
      list.innerHTML = items.map((e) =>
        `<li role="option" data-code="${_escHtml(e.code)}" data-title="${_escHtml(e.title)}">` +
        `<span class="icd11-code">${_escHtml(e.code)}</span> ` +
        `<span class="icd11-title">${_escHtml(e.title)}</span></li>`
      ).join('');
    }
    list.hidden = false;
  }

  /* one listener for all rows (the list can hold thousands) */
  list.addEventListener('mousedown', (e) => {
    const li = e.target.closest('li[data-code]');
    if (!li) return;
    e.preventDefault();   // before the input's blur hides the list
    pick({ code: li.dataset.code, title: li.dataset.title });
  });

  function pick(entry) {
    input.value = `${entry.code} — ${entry.title}`;
    if (codeIn)  codeIn.value  = entry.code;
    if (titleIn) titleIn.value = entry.title;
    container.classList.add('has-selection');
    list.hidden = true;
    if (status) status.textContent = `Selected ${entry.code} — ${entry.title}`;
    container.dispatchEvent(new CustomEvent('icd11:selected', { detail: entry, bubbles: true }));
  }

  function clearSelection() {
    const had = (codeIn && codeIn.value) || container.classList.contains('has-selection');
    if (codeIn)  codeIn.value  = '';
    if (titleIn) titleIn.value = '';
    container.classList.remove('has-selection');
    if (had) container.dispatchEvent(new CustomEvent('icd11:cleared', { bubbles: true }));
  }

  async function run(q) {
    const my = ++seq;
    if (status) status.textContent = _diagsCache ? 'Searching…' : 'Loading diagnosis list…';
    try {
      const items = await searchIcd11(q);
      if (my !== seq) return;   // a newer keystroke won
      render(items);
      const total = _diagsCache ? _diagsCache.length : items.length;
      if (status) {
        status.textContent = q.trim()
          ? `${items.length} of ${total} diagnoses`
          : `${total} diagnoses`;
      }
    } catch (err) {
      if (my !== seq) return;
      list.innerHTML = `<li class="icd11-error">Could not load the diagnosis list: ${_escHtml(err.message)}</li>`;
      list.hidden = false;
      if (status) status.textContent = '';
    }
  }

  input.addEventListener('input', () => {
    clearSelection();
    if (timer) clearTimeout(timer);
    const q = input.value;
    timer = setTimeout(() => run(q), ICD11_DEBOUNCE_MS);
  });

  input.addEventListener('keydown', (e) => {
    if (list.hidden && (e.key === 'ArrowDown') && !container.classList.contains('has-selection')) {
      run(input.value); return;
    }
    const items = list.querySelectorAll('li[data-code]');
    if (!items.length || list.hidden) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (activeIdx >= 0 && items[activeIdx]) items[activeIdx].setAttribute('aria-selected', 'false');
      activeIdx = e.key === 'ArrowDown'
        ? (activeIdx + 1) % items.length
        : (activeIdx - 1 + items.length) % items.length;
      items[activeIdx].setAttribute('aria-selected', 'true');
      items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter') {
      if (activeIdx >= 0) {
        e.preventDefault();
        const li = items[activeIdx];
        pick({ code: li.dataset.code, title: li.dataset.title });
      }
    } else if (e.key === 'Escape') {
      list.hidden = true;
    }
  });

  input.addEventListener('blur', () => { setTimeout(() => { list.hidden = true; }, 120); });

  /* focus / click: show the full list (or the current filter) */
  const openList = () => {
    if (container.classList.contains('has-selection')) return;
    run(input.value);
  };
  input.addEventListener('focus', openList);
  input.addEventListener('click', () => { if (list.hidden) openList(); });
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-icd11-search]').forEach(_initIcd11Search);
});
