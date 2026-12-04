<?php
/**
 * sections/ancdash-body.php — the ANC dashboard / appointments / reports markup (reference app
 * localhost/anc index.html, patched). Included by the three thin pages:
 *   anc-dashboard.php    ($hz_anc_view = 'dash')   — KPIs, expected deliveries, risk mix, labs, follow-up status
 *   anc-appointments.php ($hz_anc_view = 'appts')  — calendar of next visits (rendezvous), overdue, reschedule
 *   anc-reports.php      ($hz_anc_view = 'hmis')   — HMIS report · ANC register · other reports (tabs)
 *   worklist.php?service=2   ($hz_anc_view = 'worklist', via sections/worklist-anc.php) — Today's queue · Needs attention
 * All sections stay in the DOM (js/anc-dash.js renders into them); only the page's own section is shown and a
 * jump to another section is a plain navigation (window.ANC_VIEW). 6 Oct 2026 — same split as the maternity pages.
 */
$hz_anc_view = $hz_anc_view ?? 'dash';
$hz_anc_tabs = [
    ['worklist', 'worklist.php?service=2',  'Worklist',           'nav-count-today',
     '<path d="M7.2 4.5H5.5A1.5 1.5 0 0 0 4 6v9.5A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5h-1.7"/><rect x="7.2" y="3" width="5.6" height="3" rx="1"/><path d="m6.9 10 1.2 1.2L10.6 8.7"/><path d="m6.9 13.8 1.2 1.2 2.5-2.5"/>'],
    ['dash',     'anc-dashboard.php',       'Dashboard',          'nav-count-risk',
     '<path d="M4.5 15.5V9M8.5 15.5V4.5M12.5 15.5v-4M16.5 15.5V7.5"/><path d="M3 17.2h14"/>'],
    ['appts',    'anc-appointments.php',    'Appointments',       'nav-count-appts',
     '<rect x="3.5" y="4.5" width="13" height="12" rx="1.5"/><path d="M3.5 8.5h13M7 3v3M13 3v3"/>'],
    ['hmis',     'anc-reports.php',         'Reports &amp; Register', null,
     '<path d="M5.5 3h6.2L16 7.3V17H5.5z"/><path d="M11.5 3v4.5H16"/><path d="M7.5 11h5M7.5 13.8h5"/>'],
];
?>
<div class="hz-pagetabs" id="hzAncTabs" role="tablist" aria-label="Antenatal care">
    <?php foreach ($hz_anc_tabs as [$k, $href, $label, $nid, $ico]): $on = $hz_anc_view === $k; ?>
    <a class="hz-pagetab<?= $on ? ' is-on' : '' ?>" data-page-link="<?= $k ?>" href="<?= $href ?>"<?= $on ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 20 20" aria-hidden="true"><?= $ico ?></svg> <?= $label ?><?php if ($nid): ?> <span class="hz-pagetab-n<?= $k === 'dash' ? ' is-hot' : '' ?>" id="<?= $nid ?>" title="<?= $k === 'dash' ? 'High-risk women' : ($k === 'appts' ? 'Due today or overdue' : "In today's queue") ?>"></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>
<div id="ancdash">
<div class="shell">
  <main class="main">

    <!-- ================= PAGE: SMART DASHBOARD ================= -->
    <div class="page<?= $hz_anc_view === 'dash' ? ' active' : '' ?>" id="page-dash">
      <div class="page-header">
        <div class="page-title">
          <h1>ANC Dashboard</h1>
          <p><span id="dash-date">Today</span> · At-a-glance view of the active ANC register — Medisoft data, read only; every action opens the woman's record</p>
        </div>
        <div class="actions">
          <span class="live-chip"><i></i> Live register</span>
          <a class="btn primary" href="worklist.php?service=2">Open today's worklist →</a>
        </div>
      </div>

      <!-- Row 1: compact clickable KPI cards -->
      <div class="stats kpi6" id="da-kpis"></div>

      <!-- Row 2: expected deliveries (timeline appears on month click) -->
      <div class="panel" id="da-del-panel">
        <div class="panel-header">
          <h2><span class="ic hdr" data-ic="baby"></span>Expected deliveries - next 90 days</h2>
          <span class="sub" id="da-del-sub"></span>
          <div class="status-tabs" id="da-del-legend"></div>
          <div class="status-tabs" style="margin-left:auto;" id="da-del-toggle">
            <div class="status-tab active" data-delview="timeline"><span class="ic" data-ic="chart"></span> Timeline</div>
            <div class="status-tab" data-delview="list"><span class="ic" data-ic="list"></span> List</div>
          </div>
        </div>
        <div class="toolbar" id="da-del-months" style="gap:6px;padding:10px 16px;"></div>
        <div id="da-deliveries"></div>
      </div>

      <!-- Row 3: 4-up analytics -->
      <div class="dash-grid4">
        <div class="insight" id="da-risk-panel">
          <h3><span class="ic" data-ic="scale"></span>Risk stratification</h3>
          <div class="donut-wrap">
            <div class="donut" id="da-donut" data-center="-"></div>
            <div style="flex:1;" id="da-risk-legend"></div>
          </div>
          <div style="border-top:1px solid var(--border);margin-top:12px;padding-top:10px;" id="da-risk-axes"></div>
        </div>
        <div class="insight" id="da-lab-panel">
          <h3><span class="ic" data-ic="flask"></span>Required lab tests</h3>
          <div id="da-lab-bars"></div>
        </div>
        <div class="insight" id="da-reg">
          <h3><span class="ic" data-ic="trend"></span>Registrations &amp; completeness</h3>
          <div id="da-reg-body"></div>
        </div>
        <div class="dash-col">
          <div class="insight">
            <h3><span class="ic" data-ic="phone"></span>Follow-up status</h3>
            <div id="da-fustatus"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ================= PAGE: WORKLIST ================= -->
    <div class="page<?= $hz_anc_view === 'worklist' ? ' active' : '' ?>" id="page-worklist"><!-- MEDISOFT: shown by worklist.php?service=2 (sections/worklist-anc.php) -->
      <div class="page-header">
        <div class="page-title">
          <h1>ANC Worklist</h1>
          <p><span id="wl-date">Today</span></p>
        </div>
        <?php if ($hz_anc_view === 'worklist'): ?>
        <div class="hz-wl-tools anc-worklist-tools" aria-label="Worklist controls">
          <label class="hz-wl-date">
            <span>Date</span>
            <input type="date" id="hzWlDate" value="<?= htmlspecialchars($date ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
          </label>
          <div class="hz-wl-seg" id="hzWlSort" role="group" aria-label="Order">
            <button type="button" data-s="triage" class="is-on"><svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 5h12M5.6 10h8.8M8 15h4"/></svg><span>Sickest first</span></button>
            <button type="button" data-s="queue"><svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="M7 5.4h9.4M7 10h9.4M7 14.6h9.4M3.6 5.4h.01M3.6 10h.01M3.6 14.6h.01"/></svg><span>Queue order</span></button>
          </div>
          <button type="button" class="hz-btn" id="hzWlToday">Today</button>
          <button type="button" class="hz-btn hz-btn-primary" id="hzWlRefresh"><i class="fas fa-sync-alt"></i> Refresh</button>
        </div>
        <?php endif; ?>
      </div>

      <!-- Scope: today vs whole register -->
      <div class="disease-tabs" id="wl-scope-tabs">
        <div class="disease-tab active" data-wlscope="today"><span data-ic="clipboard"></span> <span id="wl-queue-label">Today's queue</span> <span class="count" id="wls-today">0</span></div>
        <div class="disease-tab risk" data-wlscope="actions"><span data-ic="alert"></span> Needs attention <span class="count" id="wls-actions">0</span></div>
      </div>

      <div id="wl-today-view">
      <!-- Today tabs: queue summary as simple filtering pills -->
      <div class="disease-tabs" id="wl-tri-tabs">
        <div class="disease-tab" data-tri="booked"><span data-ic="clock"></span> Awaited <span class="count">0</span></div>
        <div class="disease-tab" data-tri="inflow"><span data-ic="check"></span> Arrived / in flow <span class="count">0</span></div>
        <div class="disease-tab" data-tri="completed"><span data-ic="steth"></span> Visits completed <span class="count">0</span></div>
        <div class="disease-tab" data-tri="anc1"><span data-ic="userplus"></span> ANC 1st contacts <span class="count">0</span></div>
        <div class="disease-tab risk" data-tri="high"><span data-ic="alert"></span> High risk <span class="count">0</span></div>
      </div>

      <div class="grid-2">
        <!-- Worklist panel -->
        <div class="panel">
          <div class="panel-header">
            <h2 id="wl-queue-title">Today's queue</h2>
            <div class="status-tabs" style="margin-left:auto;" id="wl-cohorts">
              <div class="status-tab active" data-cohort="all">All <span class="pill-count">0</span></div>
              <div class="status-tab danger" data-cohort="anemia">Anemia <span class="pill-count">0</span></div>
              <div class="status-tab danger" data-cohort="htn">Raised BP <span class="pill-count">0</span></div>
              <div class="status-tab warning" data-cohort="glycemia">Glycemia <span class="pill-count">0</span></div>
              <div class="status-tab warning" data-cohort="muac">MUAC / nutrition <span class="pill-count">0</span></div>
              <div class="status-tab success" data-cohort="normal">No flags <span class="pill-count">0</span></div>
            </div>
          </div>
          <div class="toolbar">
            <div class="search"><span data-ic="search"></span><input id="wl-search" placeholder="Search by name, patient/client ID, UPID, or phone..."/></div>
            <select class="filter-chip" id="wl-status">
              <option value="all">Status: All</option>
              <option value="booked">Booked</option>
              <option value="arrived">Arrived</option>
              <option value="in_lab">In lab</option>
              <option value="results">Results ready</option>
              <option value="completed">Completed</option>
            </select>
            <select class="filter-chip" id="wl-risk">
              <option value="all">Risk: All</option>
              <option value="3">High only</option>
              <option value="2">Moderate +</option>
              <option value="0">Low only</option>
            </select>
          </div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>Patient</th>
                  <th>G/P</th>
                  <th>GA · Trimester</th>
                  <th>BP · Hb · Glu · MUAC</th>
                  <th>Risk flags</th>
                  <th>Status</th>
                  <th>Next visit</th>
                </tr>
              </thead>
              <tbody id="wl-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="wl-page-info">-</div>
            <div class="pager" id="wl-pager"></div>
          </div>
        </div>

        <!-- Right rail -->
        <aside>
          <div class="insight">
            <h3><span data-ic="bell"></span> Auto-flagged</h3>
            <div id="wl-flags"></div>
          </div>
        </aside>
      </div>
      </div><!-- /wl-today-view -->

      <!-- Whole-register action list -->
      <div id="wl-actions-view" style="display:none;">
        <div id="wl-risk-cards"></div>
        <div class="panel">
          <div class="panel-header">
            <h2>Needs attention - pending follow-up</h2>
            <span class="sub" id="wl-act-sub"></span>
            <div class="status-tabs" style="margin-left:auto;" id="wl-action-pills"></div>
          </div>
          <div class="toolbar">
            <div class="search"><span data-ic="search"></span><input id="wl-act-search" placeholder="Search by name, patient/client ID, UPID, or phone..."/></div>
            <select class="filter-chip" id="wl-act-tri"></select>
            <div class="drop-wrap" id="wl-act-risk-wrap">
              <button class="filter-chip" id="wl-act-risk-btn"><span data-ic="scale"></span> Risk: <b id="wl-act-risk-label">All</b> ▾</button>
              <div class="dropdown" id="wl-act-risk-dd"></div>
            </div>
            <select class="filter-chip" id="wl-act-edd"></select>
            <select class="filter-chip" id="wl-act-sort"></select>
          </div>
          <div class="act-active" id="wl-act-active" style="display:none;"></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>Patient</th>
                  <th>GA · Trimester</th>
                  <th>Risk</th>
                  <th>Pending actions</th>
                  <th>Overdue</th>
                  <th>Next visit</th>
                </tr>
              </thead>
              <tbody id="wl-act-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="wl-act-pageinfo">-</div>
            <div class="pager" id="wl-act-pager"></div>
          </div>
        </div>
      </div>

    </div>

    <!-- ================= PAGE: APPOINTMENTS ================= -->
    <div class="page<?= $hz_anc_view === 'appts' ? ' active' : '' ?>" id="page-appts">
      <div class="page-header">
        <div class="page-title">
          <h1>Appointments</h1>
          <p><span id="ap-date">Today</span> · Every booked next visit, straight from the register</p>
        </div>
        <div class="actions">
          <div class="status-tabs">
            <div class="status-tab danger" id="ap-chip-overdue">Overdue <span class="pill-count">0</span></div>
            <div class="status-tab success" id="ap-chip-today">Today <span class="pill-count">0</span></div>
          </div>
        </div>
      </div>

      <div class="disease-tabs ap-tabs" id="ap-stats"></div>

      <div class="panel">
        <div class="panel-header">
          <h2>Calendar</h2>
          <span class="sub" id="ap-sub"></span>
          <div class="ap-monthnav">
            <button class="btn" id="ap-prev" title="Previous month">‹</button>
            <span id="ap-month-label"></span>
            <button class="btn" id="ap-next" title="Next month">›</button>
            <button class="btn" id="ap-today-btn">Today</button>
          </div>
        </div>
        <div class="toolbar">
          <div class="search"><span data-ic="search"></span><input id="ap-search" placeholder="Search by name, patient/client ID, UPID, or phone..."/></div>
          <select class="filter-chip" id="ap-risk"></select>
        </div>
        <div class="ap-split">
          <div class="ap-left">
            <div id="ap-cal"></div>
            <div class="ap-legend">
              <span><i class="lg-cnt late"></i> Missed day</span>
              <span><i class="lg-cnt now"></i> Today</span>
              <span><i class="lg-cnt up"></i> Upcoming</span>
              <span><i class="lg-cnt hot"></i> Highly busy (20+)</span>
              <span><i class="lg-dot"></i> High-risk booked</span>
              <span><i class="lg-we"></i> Weekend</span>
            </div>
          </div>
          <div class="ap-right">
            <div class="ap-day-head" id="ap-day-title"></div>
            <div id="ap-list"></div>
            <div class="pagination">
              <div id="ap-pageinfo">-</div>
              <div class="pager" id="ap-pager"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ================= PAGE: HMIS ================= -->
    <div class="page<?= $hz_anc_view === 'hmis' ? ' active' : '' ?>" id="page-hmis">
      <div class="page-header">
        <div class="page-title">
          <h1>Reports &amp; Register</h1>
          <p>HMIS reporting, the ANC register, and other facility reports</p>
        </div>
      </div>

      <div class="disease-tabs" id="rr-tabs">
        <div class="disease-tab active" data-rrtab="hmis"><span class="ic" data-ic="chart"></span> HMIS report</div>
        <div class="disease-tab" data-rrtab="register"><span class="ic" data-ic="list"></span> Register</div>
        <div class="disease-tab" data-rrtab="other"><span class="ic" data-ic="file"></span> Other reports</div>
      </div>

      <div class="rr-pane active" id="rrtab-hmis">
        <div class="panel">
          <div class="toolbar">
            <select class="filter-chip" id="hm-period" title="Filter HMIS by period"></select>
            <select class="filter-chip" id="hm-month" title="HMIS month"></select>
            <input type="date" class="filter-chip" id="hm-from" title="HMIS from" style="width:135px;display:none;">
            <input type="date" class="filter-chip" id="hm-to" title="HMIS to" style="width:135px;display:none;">
            <button type="button" class="btn" id="hm-apply" style="display:none;">Apply</button>
            <span class="hm-note"><span class="ic" data-ic="shield"></span> Every value is computed from the ANC register</span>
            <div style="margin-left:auto;display:flex;gap:8px;">
              <button class="btn" id="hm-print"><span class="ic" data-ic="file"></span> Print</button>
              <button class="btn primary" id="hm-pdf"><span class="ic" data-ic="file"></span> Download PDF</button>
            </div>
          </div>
          <div id="hm-report" class="hm-report"></div>
        </div>
      </div>

      <div class="rr-pane" id="rrtab-register">
        <div class="panel">
          <div class="panel-header">
            <h2><span class="ic hdr" data-ic="list"></span>ANC Register</h2>
            <span class="sub" id="reg-count"></span>
            <div style="margin-left:auto;display:flex;gap:8px;">
              <button class="btn" id="reg-csv"><span class="ic" data-ic="file"></span> Export CSV</button>
              <button class="btn primary" id="reg-pdf"><span class="ic" data-ic="file"></span> Download PDF</button>
            </div>
          </div>
          <div class="toolbar">
            <div class="search"><span class="ic" data-ic="search"></span><input id="reg-search" placeholder="Search name, patient/client ID, UPID, phone, national ID, village..."/></div>
            <select class="filter-chip" id="reg-tri"></select>
            <select class="filter-chip" id="reg-risk"></select>
            <select class="filter-chip" id="reg-sort"></select>
            <select class="filter-chip" id="reg-per" title="Rows per page"></select>
            <select class="filter-chip" id="reg-period" title="Filter by registration period"></select>
            <input type="date" class="filter-chip" id="reg-from" title="Registered from" style="width:135px;display:none;">
            <input type="date" class="filter-chip" id="reg-to" title="Registered to" style="width:135px;display:none;">
            <button type="button" class="btn" id="reg-apply" style="display:none;">Apply</button>
          </div>
          <div class="reg-scroll">
            <table class="reg-table">
              <thead>
                <tr>
                  <th>Patient</th><th>Age</th><th>Phone</th><th>National ID</th><th>Insurance</th>
                  <th>Village / cell</th><th>G/P</th><th>LMP</th><th>EDD</th>
                  <th>GA</th><th>Registered</th><th>Contact</th><th>Last visit</th><th>Next visit</th>
                  <th>Latest vitals</th><th>Screening</th><th>Iron Folic</th><th>Mebendazole</th><th>MMS</th><th>Calcium</th><th>Mosquito Net</th><th>UTI Treatment</th><th>Risk</th>
                </tr>
              </thead>
              <tbody id="reg-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="reg-pageinfo">-</div>
            <div class="pager" id="reg-pager"></div>
          </div>
        </div>
      </div>

      <div class="panel rr-pane" id="rrtab-other">
        <div class="rr-empty">
          <div class="rr-empty-ico"><span class="ic" data-ic="file"></span></div>
          <h3>Other reports</h3>
          <p>Additional facility reports will be built here.</p>
        </div>
      </div>
    </div>

  </main>
</div>

<!-- ===== Patient modal ===== -->
<div class="modal-backdrop" id="modal">
  <div class="modal">
    <div class="modal-header">
      <div class="avatar" id="m-ava" style="width:38px;height:38px;font-size:14px;"></div>
      <div><h2 id="m-name">-</h2><div style="font-size:12px;color:var(--muted);" id="m-sub">-</div></div>
      <span id="m-risk"></span>
      <button class="close" id="m-close">✕</button>
    </div>
    <div class="modal-body" id="m-body"></div>
  </div>
</div>
</div>
