<?php
session_start();

if (empty($_SESSION['valid_user'])) {
  header('Location: ../login.php');
  exit;
}

$apiBase = 'collect_upids_api.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UPID Collection Tool</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    body { background: #f4f6f9; }
    .page-wrap { max-width: 1400px; margin: 0 auto; padding: 1.5rem; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.85rem; }
    .issue-badge { font-size: 0.72rem; margin-right: 0.25rem; }
    #progressLog {
      max-height: 320px;
      overflow-y: auto;
      background: #111827;
      color: #e5e7eb;
      border-radius: 8px;
      padding: 1rem;
      font-size: 0.82rem;
    }
    #progressLog .ok { color: #86efac; }
    #progressLog .err { color: #fca5a5; }
    #progressLog .info { color: #93c5fd; }
    .row-updated { background: #ecfdf5 !important; }
    .row-failed { background: #fef2f2 !important; }
    .before-after { font-size: 0.8rem; }
    .sticky-actions {
      position: sticky;
      top: 0;
      z-index: 20;
      background: rgba(244, 246, 249, 0.95);
      backdrop-filter: blur(4px);
      padding-bottom: 0.75rem;
      margin-bottom: 0.75rem;
      border-bottom: 1px solid #dee2e6;
    }
  </style>
</head>
<body>
  <div class="page-wrap">
    <div class="sticky-actions">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
          <h1 class="h4 mb-1">UPID Collection Tool</h1>
          <p class="text-muted mb-0 small">
            Finds patients with system <code>UP-…</code> UPIDs or UPIDs containing spaces, then collects real UPIDs from HIE.
          </p>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-outline-secondary btn-sm" id="btnReload">Reload list</button>
          <button type="button" class="btn btn-primary btn-sm" id="btnCollectSelected" disabled>Collect selected</button>
          <button type="button" class="btn btn-warning btn-sm" id="btnCollectAll" disabled>Collect all on page</button>
        </div>
      </div>

      <div class="row g-2">
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body py-2">
              <div class="text-muted small">Invalid UPIDs (total)</div>
              <div class="h5 mb-0" id="statTotal">—</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body py-2">
              <div class="text-muted small">On this page</div>
              <div class="h5 mb-0" id="statPage">—</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body py-2">
              <div class="text-muted small">Collected</div>
              <div class="h5 mb-0 text-success" id="statOk">0</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card shadow-sm">
            <div class="card-body py-2">
              <div class="text-muted small">Failed</div>
              <div class="h5 mb-0 text-danger" id="statFail">0</div>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-2" id="progressWrap" style="display:none;">
        <div class="d-flex justify-content-between small mb-1">
          <span id="progressLabel">Collecting…</span>
          <span id="progressCount">0 / 0</span>
        </div>
        <div class="progress" style="height: 8px;">
          <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" style="width:0%"></div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-lg-8">
        <div class="card shadow-sm">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span>Patients with invalid UPIDs</span>
            <span class="small text-muted" id="loadedAt"></span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle" id="patientsTable">
              <thead class="table-light">
                <tr>
                  <th style="width:36px;"><input type="checkbox" id="checkAll" title="Select all"></th>
                  <th>Patient</th>
                  <th>Current UPID</th>
                  <th>Issues</th>
                  <th>Document</th>
                  <th>Plan</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="patientsBody">
                <tr><td colspan="7" class="text-center text-muted py-4">Loading…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
          <div class="card-header">Collection progress</div>
          <div class="card-body p-0">
            <div id="progressLog" class="mono">Waiting to start…</div>
          </div>
        </div>

        <div class="card shadow-sm">
          <div class="card-header">Before / After results</div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Patient</th>
                    <th>Before → After</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="resultsBody">
                  <tr><td colspan="3" class="text-muted small p-3">Results will appear here.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    const API_URL = <?= json_encode($apiBase) ?>;
    let rows = [];
    let collecting = false;
    let okCount = 0;
    let failCount = 0;

    const patientsBody = document.getElementById('patientsBody');
    const resultsBody = document.getElementById('resultsBody');
    const progressLog = document.getElementById('progressLog');
    const btnCollectSelected = document.getElementById('btnCollectSelected');
    const btnCollectAll = document.getElementById('btnCollectAll');

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
      })[c]);
    }

    function issueBadges(issues) {
      const map = {
        system_temp: ['bg-warning text-dark', 'System UP-'],
        has_spaces: ['bg-danger', 'Spaces'],
        needs_trim: ['bg-secondary', 'Trim'],
        invalid_chars: ['bg-info text-dark', 'Bad chars'],
        empty: ['bg-dark', 'Empty'],
      };
      return (issues || []).map((i) => {
        const [cls, label] = map[i] || ['bg-secondary', i];
        return `<span class="badge ${cls} issue-badge">${esc(label)}</span>`;
      }).join('');
    }

    function logLine(text, type = 'info') {
      const line = document.createElement('div');
      line.className = type;
      line.textContent = `[${new Date().toLocaleTimeString()}] ${text}`;
      progressLog.appendChild(line);
      progressLog.scrollTop = progressLog.scrollHeight;
    }

    function updateSelectionState() {
      const checked = document.querySelectorAll('.row-check:checked').length;
      const disabled = collecting || checked === 0;
      btnCollectSelected.disabled = disabled;
      btnCollectAll.disabled = collecting || rows.length === 0;
    }

    function renderRows() {
      if (!rows.length) {
        patientsBody.innerHTML = '<tr><td colspan="7" class="text-center text-success py-4">No invalid UPIDs found.</td></tr>';
        updateSelectionState();
        return;
      }

      patientsBody.innerHTML = rows.map((r) => `
        <tr data-upid-id="${r.upid_id}" id="row-${r.upid_id}">
          <td><input type="checkbox" class="row-check" value="${r.upid_id}"></td>
          <td>
            <div><strong>${esc(r.beneficiary || '—')}</strong></div>
            <div class="small text-muted">ID ${esc(r.patient_id)} / client ${esc(r.client_id)}</div>
          </td>
          <td class="mono">${esc(r.upid)}</td>
          <td>${issueBadges(r.issues)}</td>
          <td class="small">
            <div>${esc(r.document_type || '—')}</div>
            <div class="mono text-muted">${esc(r.document_number || '—')}</div>
            ${r.patient_nida ? `<div class="text-muted">NIDA: ${esc(r.patient_nida)}</div>` : ''}
          </td>
          <td class="small">${esc(r.collect_plan)}</td>
          <td>
            <button type="button" class="btn btn-sm btn-outline-primary btn-collect-one" data-id="${r.upid_id}">Collect</button>
          </td>
        </tr>
      `).join('');

      document.querySelectorAll('.row-check').forEach((el) => {
        el.addEventListener('change', updateSelectionState);
      });
      document.querySelectorAll('.btn-collect-one').forEach((btn) => {
        btn.addEventListener('click', () => runCollection([parseInt(btn.dataset.id, 10)]));
      });
      updateSelectionState();
    }

    async function loadList() {
      patientsBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Loading…</td></tr>';
      const res = await fetch(`${API_URL}?action=list&limit=500`);
      const data = await res.json();
      if (!data.success) {
        patientsBody.innerHTML = `<tr><td colspan="7" class="text-danger p-3">${esc(data.message)}</td></tr>`;
        return;
      }
      rows = data.rows || [];
      document.getElementById('statTotal').textContent = data.total ?? 0;
      document.getElementById('statPage').textContent = rows.length;
      document.getElementById('loadedAt').textContent = 'Loaded ' + new Date().toLocaleString();
      renderRows();
    }

    function appendResult(row, result) {
      if (resultsBody.querySelector('td[colspan]')) {
        resultsBody.innerHTML = '';
      }

      const beforeUpid = result.before?.upid ?? row.upid;
      const afterUpid = result.after?.upid ?? '—';
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="small">${esc(row.beneficiary || row.patient_id)}</td>
        <td class="before-after mono">
          <div class="text-danger">${esc(beforeUpid)}</div>
          <div class="text-success">→ ${esc(afterUpid)}</div>
        </td>
        <td class="small ${result.success ? 'text-success' : 'text-danger'}">
          ${result.success ? 'Updated' : esc(result.message)}
        </td>
      `;
      resultsBody.prepend(tr);
    }

    function setProgress(current, total, label) {
      const wrap = document.getElementById('progressWrap');
      wrap.style.display = total > 0 ? 'block' : 'none';
      document.getElementById('progressLabel').textContent = label;
      document.getElementById('progressCount').textContent = `${current} / ${total}`;
      const pct = total > 0 ? Math.round((current / total) * 100) : 0;
      document.getElementById('progressBar').style.width = pct + '%';
    }

    async function collectOne(upidId) {
      const res = await fetch(`${API_URL}?action=collect`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ upid_id: upidId }),
      });
      return res.json();
    }

    async function runCollection(ids) {
      if (collecting || !ids.length) return;
      collecting = true;
      updateSelectionState();
      okCount = 0;
      failCount = 0;
      document.getElementById('statOk').textContent = '0';
      document.getElementById('statFail').textContent = '0';
      progressLog.innerHTML = '';
      logLine(`Starting collection for ${ids.length} patient(s)…`);

      let done = 0;
      setProgress(0, ids.length, 'Collecting UPIDs from HIE…');

      for (const id of ids) {
        const row = rows.find((r) => parseInt(r.upid_id, 10) === id) || { upid_id: id, upid: '?' };
        const tr = document.getElementById(`row-${id}`);
        logLine(`Collecting patient ${row.beneficiary || row.patient_id} (upid_id ${id})…`, 'info');

        try {
          const result = await collectOne(id);
          appendResult(row, result);

          if (result.success) {
            okCount++;
            logLine(`OK: ${result.before?.upid} → ${result.after?.upid}`, 'ok');
            if (tr) {
              tr.classList.add('row-updated');
              tr.querySelector('.mono').textContent = result.after.upid;
            }
            rows = rows.filter((r) => parseInt(r.upid_id, 10) !== id);
          } else {
            failCount++;
            logLine(`FAIL: ${result.message}`, 'err');
            if (tr) tr.classList.add('row-failed');
          }
        } catch (e) {
          failCount++;
          logLine(`FAIL: ${e.message}`, 'err');
          if (tr) tr.classList.add('row-failed');
        }

        done++;
        document.getElementById('statOk').textContent = String(okCount);
        document.getElementById('statFail').textContent = String(failCount);
        setProgress(done, ids.length, done === ids.length ? 'Finished' : 'Collecting UPIDs from HIE…');
      }

      logLine(`Done. ${okCount} updated, ${failCount} failed.`, okCount > 0 ? 'ok' : 'info');
      collecting = false;
      renderRows();
      document.getElementById('statPage').textContent = rows.length;
      document.getElementById('statTotal').textContent = Math.max(0, (parseInt(document.getElementById('statTotal').textContent, 10) || 0) - okCount);
    }

    document.getElementById('btnReload').addEventListener('click', loadList);
    document.getElementById('checkAll').addEventListener('change', (e) => {
      document.querySelectorAll('.row-check').forEach((cb) => { cb.checked = e.target.checked; });
      updateSelectionState();
    });
    btnCollectSelected.addEventListener('click', () => {
      const ids = [...document.querySelectorAll('.row-check:checked')].map((el) => parseInt(el.value, 10));
      runCollection(ids);
    });
    btnCollectAll.addEventListener('click', () => {
      runCollection(rows.map((r) => parseInt(r.upid_id, 10)));
    });

    loadList();
  </script>
  <p class="text-center text-muted small mt-3">
    Auto mode (every 5 min):
    <a href="collect_upids_watch.php">collect_upids_watch.php</a>
  </p>
</body>
</html>
