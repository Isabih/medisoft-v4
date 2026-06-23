<?php
session_start();

if (empty($_SESSION['valid_user'])) {
  header('Location: ../login.php');
  exit;
}

$apiBase = 'collect_upids_api.php';
$intervalMinutes = max(1, min(60, (int) ($_GET['minutes'] ?? 5)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UPID Auto Collector</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    body {
      background: #0f172a;
      color: #e2e8f0;
      min-height: 100vh;
    }
    .wrap { max-width: 900px; margin: 0 auto; padding: 1.25rem; }
    .status-card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 1.25rem;
    }
    .pulse {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: #22c55e;
      display: inline-block;
      animation: pulse 2s infinite;
    }
    .pulse.paused { background: #94a3b8; animation: none; }
    @keyframes pulse {
      0%, 100% { opacity: 1; box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.5); }
      50% { opacity: 0.7; box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
    }
    #log {
      background: #020617;
      border: 1px solid #334155;
      border-radius: 8px;
      padding: 1rem;
      max-height: 420px;
      overflow-y: auto;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 0.8rem;
    }
    #log .ok { color: #86efac; }
    #log .err { color: #fca5a5; }
    #log .info { color: #93c5fd; }
    #log .dim { color: #64748b; }
    .countdown {
      font-size: 2rem;
      font-weight: 700;
      letter-spacing: 0.05em;
      color: #38bdf8;
    }
    .stat-num { font-size: 1.75rem; font-weight: 700; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h1 class="h4 mb-1">UPID Auto Collector</h1>
        <p class="text-secondary small mb-0">
          Leave this tab open — checks every <?= (int) $intervalMinutes ?> min for invalid UPIDs and collects from HIE.
        </p>
      </div>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-light" id="btnRunNow">Run now</button>
        <button type="button" class="btn btn-sm btn-warning" id="btnTogglePause">Pause</button>
      </div>
    </div>

    <div class="status-card mb-3">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="pulse" id="statusDot"></span>
        <strong id="statusText">Running</strong>
        <span class="text-secondary small ms-2" id="lastRun">Last run: never</span>
      </div>

      <div class="row g-3 text-center">
        <div class="col-4">
          <div class="text-secondary small">Next check in</div>
          <div class="countdown" id="countdown">--:--</div>
        </div>
        <div class="col-4">
          <div class="text-secondary small">Pending invalid UPIDs</div>
          <div class="stat-num text-warning" id="pendingCount">—</div>
        </div>
        <div class="col-4">
          <div class="text-secondary small">Collected this session</div>
          <div class="stat-num text-success" id="sessionOk">0</div>
        </div>
      </div>
    </div>

    <div class="status-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <strong>Activity log</strong>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearLog">Clear</button>
      </div>
      <div id="log">
        <div class="dim">Auto collector ready. First run starting…</div>
      </div>
    </div>

    <p class="text-secondary small mt-3 mb-0">
      URL for bookmark:
      <code class="text-info">tools/collect_upids_watch.php</code>
      · Interval:
      <code class="text-info">?minutes=5</code>
      · Manual tool:
      <a href="collect_upids.php" class="text-info">collect_upids.php</a>
      · Server cron:
      <code class="text-info">tools/collect_upids_cron.php</code>
    </p>
  </div>

  <script>
    const API_URL = <?= json_encode($apiBase) ?>;
    const INTERVAL_MS = <?= (int) $intervalMinutes ?> * 60 * 1000;
    const BATCH_LIMIT = 25;

    let paused = false;
    let running = false;
    let nextRunAt = 0;
    let countdownTimer = null;
    let scheduleTimer = null;
    let sessionOk = 0;

    const logEl = document.getElementById('log');
    const pendingCount = document.getElementById('pendingCount');
    const countdownEl = document.getElementById('countdown');
    const statusDot = document.getElementById('statusDot');
    const statusText = document.getElementById('statusText');
    const lastRunEl = document.getElementById('lastRun');

    function log(msg, type = 'info') {
      const line = document.createElement('div');
      line.className = type;
      line.textContent = `[${new Date().toLocaleTimeString()}] ${msg}`;
      logEl.appendChild(line);
      logEl.scrollTop = logEl.scrollHeight;
      while (logEl.children.length > 200) {
        logEl.removeChild(logEl.firstChild);
      }
    }

    function formatCountdown(ms) {
      if (ms <= 0) return '00:00';
      const totalSec = Math.ceil(ms / 1000);
      const m = String(Math.floor(totalSec / 60)).padStart(2, '0');
      const s = String(totalSec % 60).padStart(2, '0');
      return `${m}:${s}`;
    }

    function updateCountdown() {
      if (paused) {
        countdownEl.textContent = 'PAUSED';
        return;
      }
      countdownEl.textContent = formatCountdown(nextRunAt - Date.now());
    }

    function scheduleNext() {
      clearTimeout(scheduleTimer);
      if (paused) return;
      nextRunAt = Date.now() + INTERVAL_MS;
      scheduleTimer = setTimeout(runCycle, INTERVAL_MS);
    }

    async function fetchStatus() {
      const res = await fetch(`${API_URL}?action=status`);
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Status check failed');
      pendingCount.textContent = data.pending ?? '—';
      return data;
    }

    async function runCycle() {
      if (running || paused) return;
      running = true;
      statusText.textContent = 'Collecting…';
      statusDot.classList.remove('paused');

      try {
        const status = await fetchStatus();
        log(`Check started — ${status.pending} invalid UPID(s) pending.`, 'info');

        if ((status.pending ?? 0) === 0) {
          log('Nothing to collect. Waiting for next interval.', 'dim');
          lastRunEl.textContent = `Last run: ${new Date().toLocaleString()} (idle)`;
        } else {
          const res = await fetch(`${API_URL}?action=collect_pending`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ limit: BATCH_LIMIT }),
          });
          const data = await res.json();

          if (!data.success) {
            log(`Batch failed: ${data.message}`, 'err');
          } else {
            sessionOk += data.updated || 0;
            document.getElementById('sessionOk').textContent = String(sessionOk);
            pendingCount.textContent = data.remaining ?? '—';

            log(
              `Batch done — ${data.updated} updated, ${data.failed} failed, ${data.remaining} still pending.`,
              data.updated > 0 ? 'ok' : 'info'
            );

            (data.results || []).forEach((r) => {
              const label = r.patient_label || `upid_id ${r.upid_id}`;
              if (r.success) {
                log(`  ✓ ${label}: ${r.before?.upid} → ${r.after?.upid}`, 'ok');
              } else {
                log(`  ✗ ${label}: ${r.message}`, 'err');
              }
            });

            lastRunEl.textContent = `Last run: ${new Date().toLocaleString()}`;
          }
        }
      } catch (e) {
        log(`Error: ${e.message}`, 'err');
        if (String(e.message).includes('401') || String(e.message).includes('Unauthorized')) {
          log('Session expired — please log in again and reload this tab.', 'err');
          pause();
        }
      } finally {
        running = false;
        if (!paused) {
          statusText.textContent = 'Running';
          scheduleNext();
        }
      }
    }

    function pause() {
      paused = true;
      clearTimeout(scheduleTimer);
      statusDot.classList.add('paused');
      statusText.textContent = 'Paused';
      document.getElementById('btnTogglePause').textContent = 'Resume';
      countdownEl.textContent = 'PAUSED';
      log('Auto collector paused.', 'dim');
    }

    function resume() {
      paused = false;
      statusDot.classList.remove('paused');
      statusText.textContent = 'Running';
      document.getElementById('btnTogglePause').textContent = 'Pause';
      log('Auto collector resumed.', 'info');
      runCycle();
    }

    document.getElementById('btnTogglePause').addEventListener('click', () => {
      if (paused) resume();
      else pause();
    });

    document.getElementById('btnRunNow').addEventListener('click', () => {
      if (running) return;
      clearTimeout(scheduleTimer);
      log('Manual run triggered.', 'info');
      runCycle();
    });

    document.getElementById('btnClearLog').addEventListener('click', () => {
      logEl.innerHTML = '<div class="dim">Log cleared.</div>';
    });

    countdownTimer = setInterval(updateCountdown, 1000);

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden && !paused && !running) {
        fetchStatus().catch(() => {});
      }
    });

    fetchStatus()
      .then(() => runCycle())
      .catch((e) => log(`Startup error: ${e.message}`, 'err'));
  </script>
</body>
</html>
