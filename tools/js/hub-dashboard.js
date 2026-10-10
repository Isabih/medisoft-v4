document.addEventListener('DOMContentLoaded', () => {
  const API = 'php/hie_stats_api.php';
  const refreshBtn = document.getElementById('btnRefresh');

  const fmt = (n) => Number(n || 0).toLocaleString();

  let chartUpload = null;
  let chartPipeline = null;
  let chartTrend = null;

  async function loadDashboard() {
    const root = document.getElementById('dashboardRoot');
    if (!root) return;

    try {
      const res = await fetch(API + '?' + Date.now());
      const text = await res.text();
      let json;
      try {
        json = JSON.parse(text);
      } catch (parseErr) {
        const preview = text.trim().slice(0, 200);
        throw new Error(
          'Server returned invalid JSON. ' +
          (preview.startsWith('Facility') || preview.startsWith('Central')
            ? 'Database connection messages are leaking into the API response — reload after deploy.'
            : 'Response preview: ' + preview)
        );
      }
      if (!json.success) throw new Error(json.message || 'Load failed');
      render(json.data);
    } catch (e) {
      root.innerHTML = `<div class="alert-box">Failed to load dashboard: ${e.message}</div>`;
    }
  }

  function render(data) {
    const root = document.getElementById('dashboardRoot');
    const t = data.totals;
    const batch = data.batch;

    root.innerHTML = `
      <div class="batch-meta">
        <div class="batch-chip"><span>Cron interval · </span><strong>${batch.recommended_cron_minutes} min</strong></div>
        <div class="batch-chip"><span>Facilities / run · </span><strong>${batch.max_facilities_per_run}</strong></div>
        <div class="batch-chip"><span>Records / batch · </span><strong>${batch.max_records_per_batch}</strong></div>
        <div class="batch-chip"><span>Transfer batch · </span><strong>${batch.transfer_batch_enabled ? 'ON' : 'OFF (realtime)'}</strong></div>
        <div class="batch-chip"><span>Updated · </span><strong>${data.generated_label}</strong></div>
      </div>

      <div class="kpi-grid">
        <div class="kpi-card accent-green">
          <div class="kpi-label">Visits uploaded to HIE</div>
          <div class="kpi-value">${fmt(t.visits_uploaded)}</div>
          <div class="kpi-sub">Network-wide · VISIT_ENCOUNTER · status 1</div>
          <div class="kpi-trend up">↑ ${fmt(t.visits_today)} today</div>
        </div>
        <div class="kpi-card accent-amber">
          <div class="kpi-label">Pending upload</div>
          <div class="kpi-value">${fmt(t.visits_pending + t.obs_pending)}</div>
          <div class="kpi-sub">${fmt(t.visits_pending)} visits · ${fmt(t.obs_pending)} observations</div>
        </div>
        <div class="kpi-card accent-red">
          <div class="kpi-label">Errors & invalid UPIDs</div>
          <div class="kpi-value">${fmt(t.visits_error + t.obs_error + t.invalid_upids)}</div>
          <div class="kpi-sub">${fmt(t.invalid_upids)} blocked UPIDs · ${fmt(t.retry_queue)} in retry queue</div>
        </div>
        <div class="kpi-card accent-indigo">
          <div class="kpi-label">Network sync rate</div>
          <div class="kpi-value">${t.sync_rate}%</div>
          <div class="kpi-sub">${t.healthy_facilities} / ${t.facility_count} facilities online</div>
        </div>
      </div>

      <div class="section-head">
        <div>
          <h2>Batch pipeline tracker</h2>
          <p>Stages from RHIE master batch (see RHIE_BATCH_OPERATIONS.md)</p>
        </div>
        <span class="badge badge-live"><span class="pulse-dot" style="width:6px;height:6px"></span> Live backlog</span>
      </div>
      <div class="pipeline-track" id="pipelineTrack"></div>

      <div class="charts-row">
        <div class="chart-panel">
          <h3>Upload status by facility</h3>
          <p class="chart-desc">Uploaded vs pending visit encounters per health center</p>
          <div class="chart-wrap"><canvas id="chartUpload"></canvas></div>
        </div>
        <div class="chart-panel">
          <h3>Pipeline backlog</h3>
          <p class="chart-desc">Central registry staged items awaiting HIE push</p>
          <div class="chart-wrap short"><canvas id="chartPipeline"></canvas></div>
        </div>
      </div>

      <div class="chart-panel" style="margin-bottom:28px">
        <h3>Upload velocity — visits synced to HIE</h3>
        <p class="chart-desc">Today · yesterday · this week · this month (uploaded only)</p>
        <div class="chart-wrap short"><canvas id="chartTrend"></canvas></div>
      </div>

      <div class="section-head">
        <div>
          <h2>Facility health</h2>
          <p>Per-facility sync progress and backlog indicators</p>
        </div>
      </div>
      <div class="facility-grid" id="facilityGrid"></div>
    `;

    renderPipeline(data.pipeline);
    renderFacilities(data.facilities);
    renderCharts(data);
  }

  function renderPipeline(stages) {
    const el = document.getElementById('pipelineTrack');
    if (!el) return;
    el.innerHTML = stages.map((s) => {
      const cls = s.count > 0 ? 'has-backlog' : '';
      const countCls = s.count > 50 ? 'alert' : s.count === 0 ? 'ok' : '';
      return `
        <div class="pipeline-step ${cls}">
          <div class="step-count ${countCls}">${fmt(s.count)}</div>
          <div class="step-label">${s.label}</div>
          <div class="step-desc">${s.description}</div>
        </div>`;
    }).join('');
  }

  function renderFacilities(facilities) {
    const el = document.getElementById('facilityGrid');
    if (!el) return;

    el.innerHTML = facilities.map((f) => {
      if (f.error) {
        return `
          <div class="facility-card error-card">
            <div class="card-top">
              <div>
                <div class="facility-name">FOSA ${f.fosaid}</div>
                <div class="facility-db">${f.db_name}</div>
              </div>
              <span class="status-pill err">Offline</span>
            </div>
            <div class="alert-box">${f.error}</div>
          </div>`;
      }

      const ringClass = f.sync_rate >= 80 ? '' : f.sync_rate >= 50 ? 'warn' : 'bad';

      return `
        <div class="facility-card">
          <div class="card-top">
            <div>
              <div class="facility-name">FOSA ${f.fosaid}</div>
              <div class="facility-db">${f.db_name}</div>
            </div>
            <div class="sync-ring ${ringClass}" style="--pct:${f.sync_rate}" data-label="${f.sync_rate}%"></div>
          </div>
          <div class="stat-row">
            <div class="mini-stat"><label>Today</label><strong class="green">${fmt(f.visits_today)}</strong></div>
            <div class="mini-stat"><label>Pending</label><strong class="amber">${fmt(f.visits_pending)}</strong></div>
            <div class="mini-stat"><label>Errors</label><strong class="red">${fmt(f.visits_error)}</strong></div>
          </div>
          <div class="stat-row">
            <div class="mini-stat"><label>Obs ↑</label><strong class="green">${fmt(f.obs_uploaded)}</strong></div>
            <div class="mini-stat"><label>Obs ⏳</label><strong class="amber">${fmt(f.obs_pending)}</strong></div>
            <div class="mini-stat"><label>UPIDs</label><strong class="${f.invalid_upids > 0 ? 'red' : 'green'}">${fmt(f.invalid_upids)}</strong></div>
          </div>
          <div class="card-divider"></div>
          <div class="card-footer-stats">
            <div><span>Uploaded visits · </span><strong>${fmt(f.visits_uploaded)}</strong></div>
            <div><span>Retry queue · </span><strong style="color:${f.retry_queue > 0 ? 'var(--warning)' : 'var(--success)'}">${fmt(f.retry_queue)}</strong></div>
          </div>
        </div>`;
    }).join('');
  }

  function renderCharts(data) {
    const facilities = data.facilities.filter((f) => !f.error);
    const labels = facilities.map((f) => 'FOSA ' + f.fosaid);

    if (chartUpload) chartUpload.destroy();
    if (chartPipeline) chartPipeline.destroy();
    if (chartTrend) chartTrend.destroy();

    const ctx1 = document.getElementById('chartUpload');
    if (ctx1) {
      chartUpload = new Chart(ctx1, {
        type: 'bar',
        data: {
          labels,
          datasets: [
            {
              label: 'Uploaded',
              data: facilities.map((f) => f.visits_uploaded),
              backgroundColor: 'rgba(16, 185, 129, 0.85)',
              borderRadius: 6,
            },
            {
              label: 'Pending',
              data: facilities.map((f) => f.visits_pending),
              backgroundColor: 'rgba(245, 158, 11, 0.85)',
              borderRadius: 6,
            },
          ],
        },
        options: chartBarOptions(),
      });
    }

    const ctx2 = document.getElementById('chartPipeline');
    if (ctx2) {
      const p = data.totals;
      chartPipeline = new Chart(ctx2, {
        type: 'doughnut',
        data: {
          labels: ['Visits', 'Observations', 'Referrals', 'Transfers', 'Registry', 'Retry'],
          datasets: [{
            data: [
              p.pipeline_visits,
              p.pipeline_observations,
              p.pipeline_referrals,
              p.pipeline_transfers,
              p.patients_pending,
              p.retry_queue,
            ],
            backgroundColor: [
              '#0ea5e9', '#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#ef4444',
            ],
            borderWidth: 0,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } },
          },
        },
      });
    }

    const ctx3 = document.getElementById('chartTrend');
    if (ctx3) {
      const t = data.totals;
      chartTrend = new Chart(ctx3, {
        type: 'line',
        data: {
          labels: ['Today', 'Yesterday', 'This week', 'This month'],
          datasets: [{
            label: 'Visits uploaded to HIE',
            data: [t.visits_today, t.visits_yesterday, t.visits_week, t.visits_month],
            borderColor: '#0ea5e9',
            backgroundColor: 'rgba(14, 165, 233, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 5,
            pointBackgroundColor: '#0ea5e9',
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } },
          },
        },
      });
    }
  }

  function chartBarOptions() {
    return {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8 } },
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' } },
      },
    };
  }

  if (refreshBtn) {
    refreshBtn.addEventListener('click', loadDashboard);
  }

  loadDashboard();
  setInterval(loadDashboard, 60000);
});
