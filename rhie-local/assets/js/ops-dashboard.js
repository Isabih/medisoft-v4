/**
 * RHIE Operations Dashboard — live data client
 */
(function () {
  'use strict';

  const API_BASE = 'api/dashboard_api.php';
  let refreshTimer = null;
  let livePollTimer = null;
  let charts = {};
  let lastData = null;
  let lastLive = null;
  let prevCounts = {};

  const els = {
    connectionBadge: document.getElementById('connectionBadge'),
    lastRefresh: document.getElementById('lastRefresh'),
    currentTime: document.getElementById('currentTime'),
    overviewGrid: document.getElementById('overviewGrid'),
    pipeline: document.getElementById('pipeline'),
    uploadQueue: document.getElementById('uploadQueueBody'),
    systemHealth: document.getElementById('systemHealth'),
    fhirTable: document.getElementById('fhirTableBody'),
    errorCenter: document.getElementById('errorCenter'),
    activityTimeline: document.getElementById('activityTimeline'),
    reconciliation: document.getElementById('reconciliation'),
    batchHistory: document.getElementById('batchHistoryBody'),
    servicesTable: document.getElementById('servicesTableBody'),
    serviceSummary: document.getElementById('serviceSummary'),
    facilityName: document.getElementById('facilityName'),
    environment: document.getElementById('environment'),
    modal: document.getElementById('detailModal'),
    modalTitle: document.getElementById('modalTitle'),
    modalBody: document.getElementById('modalBody'),
    toastContainer: document.getElementById('toastContainer'),
  };

  function init() {
    document.getElementById('btnRefresh')?.addEventListener('click', () => loadDashboard(true));
    document.getElementById('refreshInterval')?.addEventListener('change', setupAutoRefresh);
    document.querySelector('.modal-close')?.addEventListener('click', closeModal);
    els.modal?.addEventListener('click', (e) => { if (e.target === els.modal) closeModal(); });

    ['filterDate', 'filterUpid', 'filterResource', 'filterStatus'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', () => loadDashboard());
    });

    setupAutoRefresh();
    setupLivePoll();
    loadDashboard();
    loadLiveExecution();
    setInterval(updateClock, 1000);
    updateClock();
  }

  function setupLivePoll() {
    if (livePollTimer) clearInterval(livePollTimer);
    livePollTimer = setInterval(() => loadLiveExecution(), 3000);
  }

  async function loadLiveExecution() {
    try {
      const res = await fetch(API_BASE + '?section=live');
      const json = await res.json();
      if (!json.ok) return;
      lastLive = json.data?.live || json.data;
      renderLiveExecution(lastLive);
    } catch (e) {
      /* silent — full dashboard refresh will surface errors */
    }
  }

  function updateClock() {
    if (els.currentTime) {
      els.currentTime.textContent = new Date().toLocaleString();
    }
  }

  function setupAutoRefresh() {
    if (refreshTimer) clearInterval(refreshTimer);
    const sec = parseInt(document.getElementById('refreshInterval')?.value || '15', 10);
    if (sec > 0) {
      refreshTimer = setInterval(() => loadDashboard(), sec * 1000);
    }
  }

  function getFilters() {
    const params = new URLSearchParams();
    const date = document.getElementById('filterDate')?.value;
    const upid = document.getElementById('filterUpid')?.value;
    const resource = document.getElementById('filterResource')?.value;
    const status = document.getElementById('filterStatus')?.value;
    if (date) params.set('date', date);
    if (upid) params.set('upid', upid);
    if (resource) params.set('resource', resource);
    if (status) params.set('status', status);
    return params.toString();
  }

  async function loadDashboard(manual = false) {
    try {
      const qs = getFilters();
      const url = API_BASE + (qs ? '?' + qs : '');
      const res = await fetch(url);
      const json = await res.json();
      if (!json.ok) throw new Error(json.error || 'API error');

      const data = json.data;
      lastData = data;
      renderAll(data);

      if (els.lastRefresh) {
        els.lastRefresh.textContent = new Date().toLocaleTimeString();
      }
      if (manual) showToast('Dashboard refreshed', 'info');
    } catch (err) {
      showToast('Failed to load dashboard: ' + err.message, 'error');
      setConnectionStatus('offline');
    }
  }

  function renderAll(data) {
    const top = data.topbar || data.meta || {};
    if (els.facilityName) els.facilityName.textContent = top.facility || data.meta?.facility?.facility_name || '—';
    if (els.environment) els.environment.textContent = top.environment || '—';
    setConnectionStatus(top.connection_status || data.meta?.connection_status || 'offline', top.latency_ms);

    renderOverview(data.overview, data.batch_engine, data.hie_api);
    renderPipeline(data.pipeline);
    renderQueue(data.upload_queue);
    renderHealth(data.system_health);
    renderServices(data.services, data.alerts);
    if (data.live) renderLiveExecution(data.live);
    renderCharts(data.statistics);
    renderFhirTable(data.fhir_resources);
    renderErrors(data.errors);
    renderActivity(data.activity);
    renderReconciliation(data.reconciliation);
    renderBatchHistory(data.batch_history);
  }

  function setConnectionStatus(status, latency) {
    if (!els.connectionBadge) return;
    const labels = { connected: '🟢 Connected', slow: '🟡 Slow', offline: '🔴 Offline', auth_failed: '🔴 Auth Failed' };
    els.connectionBadge.className = 'connection-badge ' + (status || 'offline');
    els.connectionBadge.innerHTML = '<span class="status-dot"></span>' + (labels[status] || labels.offline)
      + (latency ? ` (${Math.round(latency)}ms)` : '');
  }

  function animateValue(key, el, newVal) {
    if (!el) return;
    const prev = prevCounts[key] ?? 0;
    prevCounts[key] = newVal;
    el.textContent = formatNum(newVal);
    if (newVal > prev) {
      el.style.transform = 'scale(1.1)';
      setTimeout(() => { el.style.transform = 'scale(1)'; }, 300);
    }
  }

  function formatNum(n) {
    return typeof n === 'number' ? n.toLocaleString() : (n ?? '—');
  }

  function renderOverview(overview, batch, hieApi) {
    if (!els.overviewGrid || !overview) return;

    const cards = [
      { title: '👤 Patients', icon: '👤', data: overview.patients, keys: ['uploaded', 'pending', 'errors', 'today'] },
      { title: '🏥 Visit Encounters', icon: '🏥', data: overview.visit_encounters, keys: ['uploaded', 'pending', 'errors', 'today'] },
      { title: '🔄 Transfer Encounters', icon: '🔄', data: overview.transfer_encounters, keys: ['uploaded', 'pending', 'errors'] },
      {
        title: '📊 Observations', icon: '📊', data: overview.observations, custom: true,
        rows: [
          ['Complaint', overview.observations?.complaint?.pending],
          ['Vital', overview.observations?.vital?.pending],
          ['Diagnosis', overview.observations?.diagnosis?.pending],
          ['Lab', (overview.observations?.lab?.pending || 0) + (overview.observations?.lab?.lab_request || 0)],
          ['Medication', overview.observations?.medication?.pending],
        ],
      },
      {
        title: '⚙️ Batch Engine', icon: '⚙️', batch: true,
        data: { running: batch?.running, idle: batch?.idle, failed: batch?.failed, state: batch?.state },
      },
      {
        title: '🌐 HIE API', icon: '🌐', hie: true,
        data: hieApi || {},
      },
    ];

    els.overviewGrid.innerHTML = cards.map((c, i) => {
      if (c.custom) {
        return `<div class="glass-card"><h3><span class="card-icon">${c.icon}</span>${c.title}</h3>
          ${c.rows.map(([l, v]) => `<div class="metric-row"><span>${l}</span><strong class="pending">${formatNum(v)} pending</strong></div>`).join('')}
        </div>`;
      }
      if (c.batch) {
        const state = c.data.state || 'idle';
        const stateColor = state === 'running' ? 'uploaded' : (state === 'failed' ? 'errors' : 'today');
        return `<div class="glass-card"><h3><span class="card-icon">${c.icon}</span>${c.title}</h3>
          <div class="card-metrics">
            <div class="metric"><label>Running</label><div class="value today">${formatNum(c.data.running)}</div></div>
            <div class="metric"><label>Idle</label><div class="value uploaded">${formatNum(c.data.idle)}</div></div>
            <div class="metric"><label>Failed</label><div class="value errors">${formatNum(c.data.failed)}</div></div>
            <div class="metric"><label>State</label><div class="value ${stateColor}">${state}</div></div>
          </div></div>`;
      }
      if (c.hie) {
        return `<div class="glass-card"><h3><span class="card-icon">${c.icon}</span>${c.title}</h3>
          <div class="card-metrics">
            <div class="metric"><label>Avg Response</label><div class="value today">${formatNum(c.data.avg_response_ms)}ms</div></div>
            <div class="metric"><label>Last Response</label><div class="value">${formatNum(c.data.last_response_ms)}ms</div></div>
            <div class="metric"><label>Latency</label><div class="value">${formatNum(c.data.current_latency)}ms</div></div>
            <div class="metric"><label>HTTP</label><div class="value uploaded">${c.data.http_status || '—'}</div></div>
          </div></div>`;
      }
      const labels = { uploaded: 'Uploaded', pending: 'Pending', errors: 'Errors', today: "Today's" };
      const classes = { uploaded: 'uploaded', pending: 'pending', errors: 'errors', today: 'today' };
      return `<div class="glass-card"><h3><span class="card-icon">${c.icon}</span>${c.title}</h3>
        <div class="card-metrics">${c.keys.map((k) =>
          `<div class="metric"><label>${labels[k]}</label><div class="value ${classes[k]}" data-metric="card${i}_${k}">${formatNum(c.data?.[k])}</div></div>`
        ).join('')}</div></div>`;
    }).join('');

    cards.forEach((c, i) => {
      if (c.data && c.keys) {
        c.keys.forEach((k) => {
          const el = els.overviewGrid.querySelector(`[data-metric="card${i}_${k}"]`);
          animateValue(`card${i}_${k}`, el, c.data[k]);
        });
      }
    });
  }

  function renderPipeline(stages) {
    if (!els.pipeline || !stages) return;
    els.pipeline.innerHTML = stages.map((s) => `
      <div class="pipeline-stage">
        <div class="stage-icon">${s.icon || '📦'}</div>
        <div class="stage-name">${s.label}</div>
        <div class="stage-counts">
          <span class="c-pending">${s.pending} pend</span>
          <span class="c-uploading">${s.uploading} up</span>
          <span class="c-completed">${s.completed} done</span>
          <span class="c-failed">${s.failed} fail</span>
        </div>
      </div>
    `).join('');
  }

  function renderQueue(rows) {
    if (!els.uploadQueue) return;
    if (!rows?.length) {
      els.uploadQueue.innerHTML = '<tr><td colspan="9" style="text-align:center;color:var(--text-muted)">No queue entries</td></tr>';
      return;
    }
    els.uploadQueue.innerHTML = rows.slice(0, 50).map((r) => {
      const time = r.time ? new Date(r.time).toLocaleTimeString() : '—';
      const pill = `<span class="status-pill ${r.status === 'success' ? 'success' : (r.status === 'failed' ? 'failed' : 'pending')}">${r.status || '—'}</span>`;
      const id = r.encount_id || r.upid || '';
      return `<tr data-id="${id}" data-key="${r.resource || ''}">
        <td>${time}</td><td>${esc(r.patient)}</td><td>${esc(r.upid)}</td><td>${esc(r.resource)}</td>
        <td>${esc(r.batch)}</td><td>${pill}</td><td>${r.duration_ms ? r.duration_ms + 'ms' : '—'}</td>
        <td>${r.retry_count ?? 0}</td><td>${esc(r.error || '')}</td></tr>`;
    }).join('');

    els.uploadQueue.querySelectorAll('tr[data-id]').forEach((tr) => {
      tr.addEventListener('click', () => openDetail(tr.dataset.id, tr.dataset.key));
    });
  }

  function renderHealth(health) {
    if (!els.systemHealth || !health) return;
    const items = [
      { key: 'api_reachable', label: 'API Reachable' },
      { key: 'authentication', label: 'Authentication' },
      { key: 'database', label: 'Database' },
      { key: 'worker_status', label: 'Worker Status' },
      { key: 'cron_status', label: 'Cron Status' },
      { key: 'disk_space', label: 'Disk Space' },
      { key: 'memory', label: 'Memory' },
      { key: 'cpu', label: 'CPU' },
      { key: 'network', label: 'Network' },
    ];
    els.systemHealth.innerHTML = items.map(({ key, label }) => {
      const h = health[key] || {};
      const status = h.status || (h.value === 'OK' ? 'green' : 'yellow');
      const value = h.value || h.label || '—';
      return `<div class="health-card ${status}"><div class="h-label">${label}</div><div class="h-value">${esc(value)}</div></div>`;
    }).join('');
  }

  function renderServices(panel, alerts) {
    if (!panel) return;
    const services = panel.services || [];
    const summary = panel.summary || {};

    if (els.serviceSummary) {
      els.serviceSummary.innerHTML = [
        ['running', summary.running || 0],
        ['stopped', summary.stopped || 0],
        ['failed', summary.failed || 0],
      ].map(([state, n]) => `<span class="service-badge ${state}">${state}: ${n}</span>`).join('')
        + (alerts?.alert_count ? `<span class="service-badge failed">alerts: ${alerts.alert_count}</span>` : '');
    }

    if (!els.servicesTable) return;
    if (!services.length) {
      els.servicesTable.innerHTML = '<tr><td colspan="8">No service status (install systemd units)</td></tr>';
      return;
    }

    els.servicesTable.innerHTML = services.map((s) => {
      const state = (s.state || 'stopped').toLowerCase();
      const uptime = s.uptime_seconds != null ? formatDuration(s.uptime_seconds) : '—';
      const mem = s.memory_mb != null ? s.memory_mb + ' MB' : '—';
      return `<tr>
        <td>${esc(s.service || '—')}</td>
        <td><span class="state-pill ${esc(state)}">${esc(state)}</span></td>
        <td>${esc(s.pid ?? '—')}</td>
        <td>${esc(uptime)}</td>
        <td>${esc(formatTs(s.last_execution))}</td>
        <td>${esc(formatTs(s.next_execution))}</td>
        <td>${esc(mem)}</td>
        <td>${esc(s.message || '—')}</td>
      </tr>`;
    }).join('');
  }

  function formatTs(v) {
    if (!v) return '—';
    try { return new Date(v).toLocaleString(); } catch (e) { return v; }
  }

  function formatDuration(sec) {
    if (sec < 60) return sec + 's';
    if (sec < 3600) return Math.round(sec / 60) + 'm';
    return (sec / 3600).toFixed(1) + 'h';
  }

  function renderLiveExecution(panel) {
    if (!panel) return;
    const ex = panel.live_execution || panel;
    const state = (ex.sync_state || 'waiting').toLowerCase();

    const statusEl = document.getElementById('liveDisplayStatus');
    if (statusEl) {
      statusEl.textContent = ex.display_status || 'Waiting for new records';
      statusEl.className = 'live-status-pill ' + esc(state);
    }

    const hb = document.getElementById('liveHeartbeat');
    if (hb) {
      const age = panel.meta?.heartbeat_age_seconds;
      hb.textContent = ex.heartbeat_at
        ? (age != null ? `${age}s ago` : formatTs(ex.heartbeat_at))
        : '—';
    }

    const overall = ex.overall_percent_complete ?? 0;
    const overallBar = document.getElementById('liveOverallBar');
    const overallPct = document.getElementById('liveOverallPct');
    if (overallBar) overallBar.style.width = Math.min(100, overall) + '%';
    if (overallPct) overallPct.textContent = Math.round(overall) + '%';

    const batchPct = ex.percent_complete ?? 0;
    const batchBar = document.getElementById('liveBatchBar');
    const batchPctEl = document.getElementById('liveBatchPct');
    if (batchBar) batchBar.style.width = Math.min(100, batchPct) + '%';
    if (batchPctEl) batchPctEl.textContent = Math.round(batchPct) + '%';

    const stageLabel = document.getElementById('liveStageLabel');
    if (stageLabel) stageLabel.textContent = ex.display_status || ex.current_stage_label || '—';

    const batchName = document.getElementById('liveBatchName');
    if (batchName) {
      batchName.textContent = ex.current_batch
        ? `· ${ex.current_stage_label || ex.current_batch}`
        : '';
    }

    setText('liveCurrentRecord', ex.current_record || '—');
    setText('liveCurrentUpid', ex.current_upid || '—');
    setText('liveResourceType', ex.current_resource_type || '—');

    const proc = ex.processed_count ?? 0;
    const tot = ex.total_count ?? 0;
    setText('liveBatchProgress', tot > 0 ? `${proc} / ${tot} (${ex.percent_complete ?? 0}%)` : (state === 'running' ? 'Working…' : '—'));
    setText('liveQueueRemaining', ex.queue_remaining != null ? String(ex.queue_remaining) : '—');
    setText('liveSpeed', ex.records_per_second > 0 ? `${ex.records_per_second} rec/s` : '—');
    setText('liveEta', ex.eta_human || '—');

    const last = ex.last_successful_upload;
    setText('liveLastSuccess', last
      ? `${last.upid || last.record || 'OK'} @ ${formatTs(last.at)}`
      : '—');

    const stagesEl = document.getElementById('livePipelineStages');
    if (stagesEl && Array.isArray(ex.pipeline)) {
      stagesEl.innerHTML = ex.pipeline.map((p) => {
        const st = (p.state || 'pending').toLowerCase();
        const pct = p.percent ?? (st === 'done' ? 100 : 0);
        return `<div class="live-stage-chip ${esc(st)}">
          <span class="chip-label">${esc(p.label || p.name)}</span>
          <div class="chip-bar"><div class="chip-bar-fill" style="width:${pct}%"></div></div>
        </div>`;
      }).join('');
    }

    const workersEl = document.getElementById('liveWorkersRow');
    const workers = panel.workers || {};
    if (workersEl) {
      workersEl.innerHTML = Object.keys(workers).map((name) => {
        const w = workers[name];
        const active = (w.phase || '') !== 'sleep';
        return `<span class="live-worker-chip ${active ? 'active' : ''}">${esc(name)}: ${esc(w.display_status || w.phase || '—')}</span>`;
      }).join('') || '<span class="live-worker-chip">Workers idle — install systemd services</span>';
    }
  }

  function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
  }

  function renderCharts(stats) {
    if (!stats || typeof Chart === 'undefined') return;

    const hourly = stats.uploads_per_hour || [];
    const labels = hourly.map((_, i) => i + ':00');

    upsertChart('chartHourly', {
      type: 'bar',
      data: {
        labels,
        datasets: [{ label: 'Uploads', data: hourly, backgroundColor: 'rgba(56,189,248,0.6)', borderRadius: 4 }],
      },
      options: chartOpts('Uploads Per Hour'),
    });

    upsertChart('chartSuccess', {
      type: 'doughnut',
      data: {
        labels: ['Success', 'Failure'],
        datasets: [{ data: [stats.success_rate || 100, stats.failure_rate || 0], backgroundColor: ['#22c55e', '#ef4444'] }],
      },
      options: { ...chartOpts('Success Rate %'), cutout: '65%' },
    });

    const pvu = stats.pending_vs_uploaded || {};
    upsertChart('chartPending', {
      type: 'bar',
      data: {
        labels: ['Patients', 'Visits', 'Observations'],
        datasets: [
          { label: 'Uploaded', data: [pvu.patients?.uploaded, pvu.visits?.uploaded, pvu.observations?.uploaded], backgroundColor: '#22c55e' },
          { label: 'Pending', data: [pvu.patients?.pending, pvu.visits?.pending, pvu.observations?.pending], backgroundColor: '#eab308' },
        ],
      },
      options: { ...chartOpts('Pending vs Uploaded'), scales: { x: { stacked: false }, y: { stacked: false } } },
    });
  }

  function chartOpts(title) {
    return {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { labels: { color: '#94a3b8', font: { size: 11 } } },
        title: { display: true, text: title, color: '#94a3b8', font: { size: 12 } },
      },
      scales: {
        x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(148,163,184,0.08)' } },
        y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(148,163,184,0.08)' } },
      },
    };
  }

  function upsertChart(canvasId, config) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    if (charts[canvasId]) charts[canvasId].destroy();
    charts[canvasId] = new Chart(canvas, config);
  }

  function renderFhirTable(rows) {
    if (!els.fhirTable || !rows) return;
    els.fhirTable.innerHTML = rows.map((r) =>
      `<tr><td>${esc(r.resource)}</td><td class="uploaded">${formatNum(r.uploaded)}</td>
       <td class="pending">${formatNum(r.pending)}</td><td class="errors">${formatNum(r.failed)}</td></tr>`
    ).join('');
  }

  function renderErrors(errors) {
    if (!els.errorCenter) return;
    if (!errors?.length) {
      els.errorCenter.innerHTML = '<p style="color:var(--green)">✓ No errors recorded</p>';
      return;
    }
    els.errorCenter.innerHTML = errors.map((e) => `
      <div class="error-group">
        <div class="category">${esc(e.category)} ${e.count > 1 ? '(' + e.count + 'x)' : ''}</div>
        <div>${esc(e.message?.substring(0, 120))}</div>
        <div style="font-size:0.75rem;color:var(--text-muted);margin-top:4px">
          ${e.last_occurrence ? new Date(e.last_occurrence).toLocaleString() : ''} · ${esc(e.resource)}
        </div>
        <div class="error-actions">
          <button type="button" onclick="window.rhieOps.openDetail('${esc(e.resource)}')">View details</button>
        </div>
      </div>
    `).join('');
  }

  function renderActivity(items) {
    if (!els.activityTimeline) return;
    if (!items?.length) {
      els.activityTimeline.innerHTML = '<p style="color:var(--text-muted)">No recent activity</p>';
      return;
    }
    els.activityTimeline.innerHTML = items.map((a) => {
      const t = a.time ? new Date(a.time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '—';
      const dot = a.success === false ? 'failed' : 'success';
      return `<div class="timeline-item"><span class="timeline-time">${t}</span>
        <span class="timeline-dot ${dot}"></span><span>${esc(a.message)}</span></div>`;
    }).join('');
  }

  function renderReconciliation(recon) {
    if (!els.reconciliation || !recon) return;
    els.reconciliation.innerHTML = `
      <div class="recon-grid">
        <div class="recon-item"><div class="num">${formatNum(recon.local_uploaded?.visit_encounters)}</div><div class="lbl">Local Visits Uploaded</div></div>
        <div class="recon-item"><div class="num">${formatNum(recon.hie_verified ?? '—')}</div><div class="lbl">HIE Verified</div></div>
        <div class="recon-item"><div class="num">${formatNum(recon.pending_verification)}</div><div class="lbl">Pending Verification</div></div>
        <div class="recon-item"><div class="num">${formatNum(recon.missing_on_hie)}</div><div class="lbl">Missing on HIE</div></div>
        <div class="recon-item"><div class="num">${formatNum(recon.duplicate_uuids)}</div><div class="lbl">Duplicate UUIDs</div></div>
        <div class="recon-item"><div class="num" style="font-size:0.9rem">${esc(recon.last_reconciliation || 'Never')}</div><div class="lbl">Last Reconciliation</div></div>
      </div>`;
  }

  function renderBatchHistory(rows) {
    if (!els.batchHistory) return;
    if (!rows?.length) {
      els.batchHistory.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--text-muted)">No batch history</td></tr>';
      return;
    }
    els.batchHistory.innerHTML = rows.map((b) => {
      const start = b.start_time ? new Date(b.start_time).toLocaleString() : '—';
      const end = b.end_time ? new Date(b.end_time).toLocaleTimeString() : '—';
      return `<tr><td>${esc(b.batch)}</td><td>${start}</td><td>${end}</td><td>${esc(b.duration)}</td>
        <td>${b.records}</td><td class="uploaded">${b.success}</td><td class="errors">${b.failed}</td><td>${esc(b.operator)}</td></tr>`;
    }).join('');
  }

  async function openDetail(resourceId, resourceKey) {
    if (!resourceId) return;
    try {
      const params = new URLSearchParams({ section: 'detail', resource_id: resourceId });
      if (resourceKey) params.set('resource_key', resourceKey);
      const res = await fetch(API_BASE + '?' + params);
      const json = await res.json();
      if (!json.ok) throw new Error(json.error);
      const d = json.data;
      els.modalTitle.textContent = 'Resource: ' + resourceId;
      els.modalBody.innerHTML = `
        <p><strong>Type:</strong> ${esc(d.resource_type)} · <strong>HTTP:</strong> ${d.http_status || '—'}</p>
        <p><strong>DB Status:</strong> ${d.status_before ?? '—'} → ${d.status_after ?? '—'}</p>
        <h4 style="margin:12px 0 8px">Request Payload</h4>
        <pre>${esc(JSON.stringify(d.request_payload, null, 2) || 'N/A')}</pre>
        <h4 style="margin:12px 0 8px">Response Payload</h4>
        <pre>${esc(JSON.stringify(d.response_payload, null, 2) || 'N/A')}</pre>
        <h4 style="margin:12px 0 8px">OperationOutcome</h4>
        <pre>${esc(JSON.stringify(d.operation_outcome, null, 2) || 'N/A')}</pre>
        <h4 style="margin:12px 0 8px">Database Record</h4>
        <pre>${esc(JSON.stringify(d.database, null, 2) || 'N/A')}</pre>`;
      els.modal.classList.add('open');
    } catch (err) {
      showToast('Detail load failed: ' + err.message, 'error');
    }
  }

  function closeModal() {
    els.modal?.classList.remove('open');
  }

  function showToast(message, type = 'info') {
    if (!els.toastContainer) return;
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = message;
    els.toastContainer.appendChild(t);
    setTimeout(() => t.remove(), 5000);
  }

  function esc(s) {
    if (s == null) return '';
    const d = document.createElement('div');
    d.textContent = String(s);
    return d.innerHTML;
  }

  window.rhieOps = { openDetail, loadDashboard, showToast };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
