<?php
/**
 * tools/collect_upids.php - UPID Collection (reorganised 8 Dec 2026 in the Settings layout, like the other Settings pages;
 * the previous RHIE-hub version: collect_upids.php.2026-12-08h.bak). Same content and behaviour: patients whose UPID is a
 * temporary UP- ID or has spaces / bad characters, collected from the HIE one by one or a page at a time through
 * tools/collect_upids_api.php (list / collect). Login required (tools/includes/bootstrap.php), as before.
 * Opened from Settings -> Database & maintenance -> UPID Collection; the other RHIE pages stay linked at the top.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../config/app_paths.php';

$apiBase = 'tools/collect_upids_api.php';   // relative to <base> (the Medisoft root)
$hz_settings_page  = 'collect-upids';
$hz_settings_crumb = 'UPID Collection';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>UPID Collection &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/../settings/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/../settings/css/deployments.css') ?: '1' ?>">
  <style>
    /* UPID Collection: what the shared Settings styles do not already cover */
    .hz-dep.upid-tool { max-width: none; }   /* use the whole width, like the worklists */
    .upid-tool .up-status .card-body { padding: 10px 14px; }
    .upid-tool .up-bar { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; }
    .upid-tool .up-bar h4 { font-size: 15px; white-space: nowrap; }
    .upid-tool .up-bar .acts { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }
    .upid-tool .up-stats { display: flex; flex-wrap: wrap; gap: 6px; }
    .upid-tool .up-stat { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid #dfe5ee; border-radius: 999px;
      background: #f8fafc; font-size: 12px; font-weight: 700; color: #64748b; white-space: nowrap; }
    .upid-tool .up-stat i { font-size: 11px; }
    .upid-tool .up-stat b { font-size: 14px; color: #0f2442; font-variant-numeric: tabular-nums; }
    .upid-tool .up-stat.is-ok { border-color: #bbf7d0; background: #f0fdf4; } .upid-tool .up-stat.is-ok b, .upid-tool .up-stat.is-ok i { color: #16a34a; }
    .upid-tool .up-stat.is-bad { border-color: #fecaca; background: #fef2f2; } .upid-tool .up-stat.is-bad b, .upid-tool .up-stat.is-bad i { color: #dc2626; }
    .upid-tool .issue-badge { margin: 0 4px 2px 0; display: inline-block; }
    .upid-tool .mono { font-family: Consolas, "SFMono-Regular", Menlo, monospace; font-size: 12.5px; }
    .upid-tool #patientsTable th, .upid-tool .up-res th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; white-space: nowrap; }
    .upid-tool #patientsTable td { vertical-align: middle; }
    .upid-tool .up-scroll { max-height: 62vh; overflow: auto; }
    .upid-tool .up-scroll thead th { position: sticky; top: 0; background: #f8fafc; z-index: 1; }
    .upid-tool #progressLog { max-height: 260px; min-height: 60px; overflow-y: auto; background: #0f2442; color: #e5e7eb;
      border-radius: 0 0 10px 10px; padding: 12px; font-size: 12px; font-family: Consolas, Menlo, monospace; }
    .upid-tool #progressLog .ok { color: #86efac; } .upid-tool #progressLog .err { color: #fca5a5; } .upid-tool #progressLog .info { color: #93c5fd; }
    .upid-tool .row-updated { background: #ecfdf5 !important; } .upid-tool .row-failed { background: #fef2f2 !important; }
    .upid-tool .before-after { font-size: 12px; }
    .upid-tool .up-res { max-height: 420px; overflow: auto; }
  </style>
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/../settings/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/../settings/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">UPID Collection</h1>
            <p class="hz-set-sub">Fix UP- temp IDs and spaced UPIDs &mdash; required before RHIE uploads succeed. Each patient's real UPID is collected from the HIE with their document (NID / NIDA).</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="tools/collect_upids_watch.php" title="Background UPID collector"><i class="fas fa-satellite-dish"></i> UPID Auto Watch</a>
            <a class="hz-btn hz-btn-sm" href="tools/index.php" title="RHIE Command Center: overview, uploaded, pending sync"><i class="fas fa-th-large"></i> RHIE Command Center</a>
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep upid-tool">

          <!-- ============ status + actions: one compact bar (8 Dec 2026) ============ -->
          <div class="card shadow mb-3 up-status">
            <div class="card-body">
              <div class="up-bar">
                <h4 class="mb-0"><i class="fas fa-id-card text-primary"></i> Invalid UPIDs</h4>
                <div class="up-stats">
                  <span class="up-stat" title="Invalid UPIDs in the whole database"><i class="fas fa-exclamation-circle"></i> Total <b id="statTotal">&mdash;</b></span>
                  <span class="up-stat" title="Rows loaded in the list below"><i class="fas fa-list"></i> On this page <b id="statPage">&mdash;</b></span>
                  <span class="up-stat is-ok" title="Collected in this session"><i class="fas fa-check-circle"></i> Collected <b id="statOk">0</b></span>
                  <span class="up-stat is-bad" title="Failed in this session"><i class="fas fa-times-circle"></i> Failed <b id="statFail">0</b></span>
                </div>
                <div class="acts">
                  <button type="button" class="btn btn-sm btn-outline-secondary" id="btnReload"><i class="fas fa-sync-alt"></i> Reload list</button>
                  <button type="button" class="btn btn-sm btn-primary" id="btnCollectSelected" disabled><i class="fas fa-check-square"></i> Collect selected</button>
                  <button type="button" class="btn btn-sm btn-warning" id="btnCollectAll" disabled><i class="fas fa-layer-group"></i> Collect all on page</button>
                </div>
              </div>

              <div class="mt-2" id="progressWrap" style="display:none;">
                <div class="d-flex justify-content-between small mb-1">
                  <span id="progressLabel">Collecting&hellip;</span>
                  <span id="progressCount">0 / 0</span>
                </div>
                <div class="progress" style="height: 6px;">
                  <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" style="width:0%"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <!-- ============ patients ============ -->
            <div class="col-lg-8 mb-3">
              <div class="card shadow h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                  <h5 class="mb-0"><i class="fas fa-users"></i> Patients with invalid UPIDs</h5>
                  <span class="small text-muted" id="loadedAt"></span>
                </div>
                <div class="card-body p-0 up-scroll">
                  <table class="table table-sm table-hover mb-0" id="patientsTable">
                    <thead>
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
                      <tr><td colspan="7" class="text-center text-muted py-4">Loading&hellip;</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="col-lg-4 mb-3">
              <!-- ============ progress ============ -->
              <div class="card shadow mb-3">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-stream"></i> Collection progress</h5></div>
                <div class="card-body p-0">
                  <div id="progressLog" class="mono">Waiting to start&hellip;</div>
                </div>
              </div>

              <!-- ============ results ============ -->
              <div class="card shadow">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-exchange-alt"></i> Before / After results</h5></div>
                <div class="card-body p-0 up-res">
                  <table class="table table-sm mb-0">
                    <thead>
                      <tr>
                        <th>Patient</th>
                        <th>Before &rarr; After</th>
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
      </main>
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
        system_temp: ['hz-badge-warning', 'System UP-'],
        has_spaces: ['hz-badge-danger', 'Spaces'],
        needs_trim: ['hz-badge-muted', 'Trim'],
        invalid_chars: ['hz-badge-info', 'Bad chars'],
        empty: ['hz-badge-light', 'Empty'],
      };
      return (issues || []).map((i) => {
        const [cls, label] = map[i] || ['hz-badge-muted', i];
        return `<span class="hz-badge ${cls} issue-badge">${esc(label)}</span>`;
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
</body>
</html>
