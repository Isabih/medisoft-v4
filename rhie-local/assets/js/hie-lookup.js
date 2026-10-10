/**
 * RHIE HIE Resource Lookup — developer diagnostic UI (GET only).
 */
(function () {
  'use strict';

  const API = 'api/hie_lookup_api.php';
  let lastResult = null;
  let lastRequestUrl = null;

  document.querySelectorAll('.hl-tab').forEach((tab) => {
    tab.addEventListener('click', () => activateTab(tab.dataset.tab));
  });

  document.querySelectorAll('.hl-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      runLookup(form);
    });
    const modeSelect = form.querySelector('.hl-mode');
    if (modeSelect) {
      modeSelect.addEventListener('change', () => toggleFormFields(form));
      toggleFormFields(form);
    }
  });

  document.getElementById('btnCopyJson')?.addEventListener('click', () => {
    if (!lastResult) return;
    copyText(JSON.stringify(lastResult.raw ?? lastResult, null, 2), 'JSON copied');
  });

  document.getElementById('btnCopyRequest')?.addEventListener('click', () => {
    if (!lastRequestUrl) return;
    copyText(lastRequestUrl, 'Request URL copied');
  });

  function activateTab(name) {
    document.querySelectorAll('.hl-tab').forEach((t) => t.classList.toggle('active', t.dataset.tab === name));
    document.querySelectorAll('.hl-panel').forEach((p) => p.classList.toggle('active', p.id === 'panel-' + name));
  }

  function toggleFormFields(form) {
    const mode = form.querySelector('.hl-mode')?.value || '';
    form.querySelectorAll('.hl-field-value').forEach((el) => {
      el.classList.toggle('hidden', mode === 'demographics' || mode === 'page' || mode === 'service_request_page');
    });
    form.querySelectorAll('.hl-field-demo').forEach((el) => {
      el.classList.toggle('hidden', mode !== 'demographics');
    });
    form.querySelectorAll('.hl-field-search').forEach((el) => {
      el.classList.toggle('hidden', mode !== 'search' && mode !== 'patient_upid');
    });
    form.querySelectorAll('.hl-field-page').forEach((el) => {
      el.classList.toggle('hidden', mode !== 'page' && mode !== 'service_request_page');
    });
  }

  async function runLookup(form) {
    const resource = form.dataset.resource;
    const fd = new FormData(form);
    const params = new URLSearchParams();
    params.set('resource', resource);
    params.set('mode', fd.get('mode') || '');

    ['value', 'given', 'family', 'birthdate', 'fromDate', 'toDate', 'searchSet', 'page', 'size'].forEach((key) => {
      const val = fd.get(key);
      if (val !== null && String(val).trim() !== '') params.set(key, String(val).trim());
    });

    const requestUrl = API + '?' + params.toString();
    lastRequestUrl = new URL(requestUrl, window.location.href).href;

    const btn = form.querySelector('.hl-btn[type=submit]');
    if (btn) btn.disabled = true;

    try {
      const res = await fetch(requestUrl);
      const json = await res.json();
      if (!json.ok) throw new Error(json.error || 'Lookup failed');
      lastResult = json.data;
      renderResult(json.data);
    } catch (err) {
      renderError(err.message);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function renderResult(data) {
    const panel = document.getElementById('hlResults');
    if (panel) panel.hidden = false;

    setText('resStatus', String(data.http_status ?? '—'), statusClass(data.http_status));
    setText('resExists', formatExists(data.exists), existsClass(data.exists));
    setText('resTiming', data.processing_ms != null ? data.processing_ms + ' ms' : '—');
    setText('resUrl', data.endpoint || '—');
    setText('resSummary', JSON.stringify(data.summary ?? {}, null, 2));
    setText('resHeaders', JSON.stringify(data.response_headers ?? {}, null, 2));
    setText('resJson', JSON.stringify(data.raw ?? null, null, 2));

    const errEl = document.getElementById('resError');
    if (errEl) {
      const parts = [];
      if (data.curl_error) parts.push('cURL: ' + data.curl_error);
      if (data.operation_outcome?.summary) parts.push(data.operation_outcome.summary);
      if (parts.length) {
        errEl.hidden = false;
        errEl.textContent = parts.join('\n');
      } else {
        errEl.hidden = true;
        errEl.textContent = '';
      }
    }
  }

  function renderError(message) {
    const panel = document.getElementById('hlResults');
    if (panel) panel.hidden = false;
    setText('resStatus', '—');
    setText('resExists', '—');
    setText('resTiming', '—');
    setText('resUrl', lastRequestUrl || '—');
    setText('resSummary', '');
    setText('resHeaders', '');
    setText('resJson', '');
    const errEl = document.getElementById('resError');
    if (errEl) {
      errEl.hidden = false;
      errEl.textContent = message;
    }
  }

  function formatExists(val) {
    if (val === true) return 'Yes';
    if (val === false) return 'No';
    return 'Unknown';
  }

  function statusClass(code) {
    const c = Number(code);
    if (c >= 200 && c < 300) return 'status-ok';
    if (c >= 400) return 'status-bad';
    return 'status-warn';
  }

  function existsClass(val) {
    if (val === true) return 'status-ok';
    if (val === false) return 'status-bad';
    return 'status-warn';
  }

  function setText(id, val, cls) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = val;
    if (cls) el.className = cls;
  }

  function copyText(text, toast) {
    navigator.clipboard.writeText(text).then(() => {
      const btn = document.getElementById('btnCopyJson');
      if (btn) {
        const orig = btn.textContent;
        btn.textContent = toast;
        setTimeout(() => { btn.textContent = orig; }, 1200);
      }
    }).catch(() => alert('Copy failed'));
  }
})();
