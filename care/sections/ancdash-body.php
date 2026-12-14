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
            <div class="search"><span data-ic="search"></span><input id="wl-search" placeholder="Search by name, phone, or ANC ID..."/></div>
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
            <div class="search"><span data-ic="search"></span><input id="wl-act-search" placeholder="Search by name, phone, or ANC ID..."/></div>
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
          <div class="search"><span data-ic="search"></span><input id="ap-search" placeholder="Search by name, phone, or ANC ID..."/></div>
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
      <div class="panel" style="margin-top:16px;">
        <div class="panel-header"><h2>TD vaccination appointments</h2><span class="sub">Vaccine dates scheduled from each ANC record</span><a class="btn" style="margin-left:auto;" href="anc-vaccinations.php">Manage vaccinations →</a></div>
        <div class="toolbar"><label>From <input type="date" id="ap-vax-from" class="filter-chip"></label><label>To <input type="date" id="ap-vax-to" class="filter-chip"></label></div>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Patient</th><th>Vaccine</th><th>Dosage</th><th>Date taken</th><th>Next appointment</th><th></th></tr></thead><tbody id="ap-vax-body"><tr><td colspan="6">Loading vaccination appointments…</td></tr></tbody></table></div>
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
          <section class="hm-analytics" aria-labelledby="hm-analytics-title">
            <div class="hm-analytics-head">
              <div class="hm-analytics-mark"><span>ANC</span></div>
              <div class="hm-analytics-heading"><div class="hm-analytics-overline">QUALITY &amp; COMPLETENESS</div><h2 id="hm-analytics-title">ANC HMIS Report Analytics</h2>
                <p>Review whether service indicators cover the same women counted in ANC New Registrations for the selected reporting period.</p></div>
              <div class="hm-analytics-period"><span>REPORTING PERIOD</span><b id="hm-analytics-period-label">—</b></div>
            </div>
            <div class="hm-analytics-guide"><div class="hm-analytics-guide-icon">i</div><div><b>How to read this report</b><span>MoH parity expects these indicators to align with Indicator 1. The coverage bar counts each First Visit client once. Amber cards have clients without matching evidence; click a card or blue HMIS number to review them.</span></div><div class="hm-analytics-legend"><i class="covered"></i>Covered <i class="gap"></i>Needs review</div></div>
            <div id="hm-analytics-summary" class="hm-analytics-grid"><span class="hm-analytics-loading">Calculating indicator coverage…</span></div>
            <p class="hm-analytics-footnote">Client coverage counts each First Visit client once. Indicators 21 and 32 count matching records, so repeated ultrasound or MMS entries can make those totals exceed unique client coverage.</p>
            <div id="hm-analytics-error" role="status"></div>
          </section>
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
            <div class="search"><span class="ic" data-ic="search"></span><input id="reg-search" placeholder="Search name, ANC ID, phone, national ID, village..."/></div>
            <select class="filter-chip" id="reg-tri"></select>
            <select class="filter-chip" id="reg-risk"></select>
            <select class="filter-chip" id="reg-age"></select>
            <select class="filter-chip" id="reg-visit-label"></select>
            <select class="filter-chip" id="reg-vat"></select>
            <select class="filter-chip" id="reg-ultrasound"></select>
            <select class="filter-chip" id="reg-mms"></select>
            <select class="filter-chip" id="reg-mosquito"></select>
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
                  <th>GA</th><th>Registered</th><th>Visit Label</th><th>Last visit</th><th>Next visit</th>
                  <th>Latest vitals</th><th>Screening</th><th>VAT Dosage</th><th>Ultrasound</th><th>Iron Folic</th><th>Mebendazole</th><th>MMS</th><th>Calcium</th><th>Mosquito Net</th><th>UTI Treatment</th><th>Risk</th>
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

<div id="hm-client-analytics" class="hm-client-overlay" hidden>
  <section class="hm-client-dialog" role="dialog" aria-modal="true" aria-labelledby="hm-client-title">
    <header><div><h2 id="hm-client-title">Indicator client analysis</h2><p id="hm-client-subtitle"></p></div><button type="button" class="hm-client-close" data-hm-close aria-label="Close">×</button></header>
    <div class="hm-client-summary-cards" id="hm-client-summary"></div>
    <div class="hm-client-tools"><label class="hm-client-search"><span aria-hidden="true">⌕</span><input id="hm-client-query" type="search" aria-label="Search client list" placeholder="Search name, ID, phone, or finding"></label><div class="hm-client-filters" role="group" aria-label="Filter clients"><button type="button" class="active" data-hm-client-filter="all">All <i data-hm-filter-count="all">0</i></button><button type="button" data-hm-client-filter="missing">Missing <i data-hm-filter-count="missing">0</i></button><button type="button" data-hm-client-filter="matched">Met indicator <i data-hm-filter-count="matched">0</i></button></div></div>
    <div id="hm-client-result-count" class="hm-client-result-count" aria-live="polite"></div>
    <div class="hm-client-table-wrap"><table class="hm-client-table"><thead><tr><th>Client</th><th>Phone</th><th>First visit</th><th>Indicator analysis</th><th>Status</th><th>Record</th></tr></thead><tbody id="hm-client-body"></tbody></table></div>
  </section>
</div>
<style>
.hm-analytics{margin-top:16px;background:#fff;border:1px solid #e2e7ee;border-radius:12px;padding:16px}.hm-analytics-head h2{font-size:17px;margin:0;color:#20314a}.hm-analytics-head p{font-size:12px;color:#748198;margin:5px 0 14px}.hm-analytics-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px}.hm-analytics-loading{font-size:13px;color:#718096}.hm-analytics-card{border:1px solid #e3e9f0;background:#fbfcfe;border-radius:10px;padding:12px;text-align:left;cursor:pointer;color:#22334b}.hm-analytics-card:hover{border-color:#6ba1d8;background:#f5faff}.hm-analytics-card.needs-review{border-left:4px solid #de9c35}.hm-analytics-card.is-covered{border-left:4px solid #37a17d}.hm-analytics-card b,.hm-analytics-card span,.hm-analytics-card small{display:block}.hm-analytics-card span{font-size:12px;min-height:32px}.hm-analytics-card b{font-size:20px;margin:5px 0}.hm-analytics-card small{font-size:11px;color:#6c7a90}.hm-analytics-error{color:#b42318}.hm-client-overlay{position:fixed;inset:0;z-index:1100;background:#10223ab8;display:flex;align-items:center;justify-content:center;padding:22px}.hm-client-overlay[hidden]{display:none}.hm-client-dialog{background:white;border-radius:14px;width:min(1180px,96vw);max-height:90vh;display:flex;flex-direction:column;box-shadow:0 22px 70px #07172c55}.hm-client-dialog header{padding:18px 22px;border-bottom:1px solid #e6eaf0;display:flex;justify-content:space-between;align-items:start}.hm-client-dialog header h2{font-size:19px;margin:0}.hm-client-dialog header p{font-size:12px;color:#718096;margin:5px 0 0}.hm-client-close{border:0;background:#f0f3f7;border-radius:50%;width:32px;height:32px;font-size:22px}.hm-client-tools{padding:12px 22px;display:flex;justify-content:space-between;align-items:center;gap:12px}.hm-client-filters{display:flex;gap:6px}.hm-client-filters button{border:1px solid #dce3eb;background:white;border-radius:18px;padding:6px 11px;font-size:12px}.hm-client-filters button.active{background:#1c5e99;color:white;border-color:#1c5e99}.hm-client-table-wrap{overflow:auto;padding:0 22px 20px}.hm-client-table{width:100%;border-collapse:collapse;min-width:850px}.hm-client-table th{font-size:11px;color:#617087;text-transform:uppercase;text-align:left;padding:10px;background:#f5f8fb;position:sticky;top:0}.hm-client-table td{padding:10px;border-bottom:1px solid #edf0f4;font-size:12px}.hm-client-status{display:inline-block;padding:4px 8px;border-radius:15px;font-size:11px;font-weight:700}.hm-client-status.met{color:#176448;background:#e6f5ee}.hm-client-status.missing{color:#8a5510;background:#fff2d9}.hm-client-open{color:#1768aa;font-weight:600}.hm-indicator-open{border:0;background:none;color:#125f9c;text-decoration:underline;font-weight:700;cursor:pointer}.hm-analytics-error{color:#b42318;font-size:12px;margin-top:8px}
</style>
<style>
.hm-analytics{border:1px solid #dfe7ef;border-radius:18px;padding:0;overflow:hidden;background:linear-gradient(135deg,#f9fcff 0%,#fff 60%);box-shadow:0 12px 30px #1d41600b}
.hm-client-dialog{border:1px solid #dce6f0;overflow:hidden}.hm-client-dialog header{background:linear-gradient(110deg,#f2f8fd,#fff);padding:20px 24px}.hm-client-tools{padding:11px 24px;justify-content:space-between;flex-wrap:wrap}.hm-client-summary-cards{padding:15px 24px 9px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;background:#fff}.hm-client-stat{border:1px solid #e6edf3;background:#fbfdff;border-radius:11px;padding:11px 13px}.hm-client-stat span,.hm-client-stat b,.hm-client-stat small{display:block}.hm-client-stat span{font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:#75859a;font-weight:700}.hm-client-stat b{font-size:22px;color:#203c5a;margin:3px 0}.hm-client-stat small{font-size:10px;color:#8290a0}.hm-client-stat.stat-gap b{color:#aa6b18}.hm-client-search{height:34px;min-width:230px;border:1px solid #dce4ec;border-radius:8px;display:flex;align-items:center;padding:0 9px;color:#8997a8}.hm-client-search input{border:0;outline:0;background:transparent;width:100%;font:inherit;font-size:12px;color:#23364e}.hm-client-filters button{display:flex;align-items:center;gap:5px}.hm-client-filters i{font-style:normal;border-radius:12px;background:#eef2f6;padding:1px 6px;font-size:10px}.hm-client-filters button.active i{background:#ffffff37;color:white}.hm-client-table tbody tr:hover{background:#f7fbff}.hm-client-name{font-weight:700;color:#243b56}.hm-client-id{display:inline-block;border-radius:5px;background:#f0f4f8;color:#60738a;padding:2px 5px;font-size:10px;margin-top:3px}.hm-client-evidence{color:#536a80;line-height:1.5}.hm-client-date{white-space:nowrap;color:#596e83}.hm-client-status{white-space:nowrap}.hm-client-open{display:inline-block;margin-left:7px;text-decoration:none;border:1px solid #d9e7f3;border-radius:7px;padding:4px 7px;background:#f5faff}.hm-client-open:hover{background:#e8f4ff}
.hm-analytics-head{display:flex;align-items:center;gap:15px;padding:21px 23px 18px;background:linear-gradient(110deg,#f0f7ff,#fff 76%);border-bottom:1px solid #e8eef5}
.hm-analytics-mark{width:46px;height:46px;flex:0 0 46px;border-radius:14px;display:grid;place-items:center;color:#fff;font-weight:800;letter-spacing:.04em;background:linear-gradient(145deg,#246daa,#42a7a3);box-shadow:0 5px 12px #246daa2c}
.hm-analytics-heading{flex:1}.hm-analytics-overline{font-size:9px;letter-spacing:.13em;font-weight:800;color:#39817e;margin-bottom:3px}.hm-analytics-head h2{font-size:20px!important;font-weight:750;letter-spacing:-.025em}.hm-analytics-head p{font-size:12px!important;line-height:1.5;margin:5px 0 0!important;max-width:690px}
.hm-analytics-period{min-width:130px;border-left:1px solid #dfe7ef;padding-left:16px}.hm-analytics-period span{display:block;font-size:9px;letter-spacing:.09em;color:#78879b;font-weight:700}.hm-analytics-period b{display:block;font-size:12px;color:#263f5b;margin-top:5px}
.hm-analytics-guide{margin:15px 20px 12px;padding:13px 14px;border:1px solid #dcebf1;border-radius:12px;background:#f5fbfc;display:flex;align-items:center;gap:11px}.hm-analytics-guide-icon{width:23px;height:23px;flex:0 0 23px;border-radius:50%;display:grid;place-items:center;background:#d9f0ef;color:#187c78;font-weight:800;font-family:serif}.hm-analytics-guide>div:nth-child(2){flex:1}.hm-analytics-guide b,.hm-analytics-guide span{display:block}.hm-analytics-guide b{font-size:12px;color:#26435b;margin-bottom:3px}.hm-analytics-guide span{font-size:11px;line-height:1.5;color:#64788d}.hm-analytics-legend{white-space:nowrap;font-size:10px;color:#708097;display:flex;align-items:center;gap:5px}.hm-analytics-legend i{width:8px;height:8px;border-radius:50%;display:inline-block;margin-left:7px}.hm-analytics-legend i.covered{background:#21a37a}.hm-analytics-legend i.gap{background:#df9a36}
.hm-analytics-grid{padding:0 20px 8px;grid-template-columns:repeat(auto-fit,minmax(235px,1fr));gap:11px}.hm-analytics-card{position:relative;min-height:151px;padding:14px 15px 13px 17px;border:1px solid #e4eaf1;background:#fff;border-radius:13px;box-shadow:0 4px 13px #29466008;transition:transform .15s ease,border-color .15s ease,box-shadow .15s ease}.hm-analytics-card:hover{transform:translateY(-2px);box-shadow:0 9px 20px #29466014;border-color:#88b8dd}.hm-analytics-card.needs-review{border-left:3px solid #dfa044}.hm-analytics-card.is-covered{border-left:3px solid #2aa17d}.hm-analytics-card .hm-a-kicker{font-size:9px;letter-spacing:.11em;font-weight:800;color:#69839a;min-height:0}.hm-analytics-card .hm-a-label{font-size:12px;font-weight:650;line-height:1.35;min-height:33px;color:#263a50;margin-top:5px}.hm-analytics-card .hm-a-counts{display:flex;align-items:baseline;gap:5px;margin:8px 0 7px}.hm-analytics-card .hm-a-counts b{font-size:22px;line-height:1;color:#203b59;margin:0}.hm-analytics-card .hm-a-counts em{font-size:10px;font-style:normal;color:#8592a2}.hm-analytics-card .hm-a-track{height:5px;background:#edf1f5;border-radius:9px;overflow:hidden}.hm-analytics-card .hm-a-track i{display:block;height:100%;background:linear-gradient(90deg,#38a987,#5bbca1);border-radius:9px}.hm-analytics-card.needs-review .hm-a-track i{background:linear-gradient(90deg,#e3a13f,#f0c36b)}.hm-analytics-card .hm-a-meta{display:flex;justify-content:space-between;gap:6px;margin-top:7px;font-size:10px;color:#6c7d91}.hm-analytics-card .hm-a-gap{color:#a66b18;font-weight:700}.hm-analytics-footnote{padding:8px 22px 15px!important;margin:0!important;color:#8491a0!important;font-size:10px!important}
@media(max-width:720px){.hm-analytics-head{align-items:flex-start;flex-wrap:wrap}.hm-analytics-period{border-left:0;padding-left:61px;margin-top:-10px}.hm-analytics-guide{align-items:flex-start}.hm-analytics-legend{display:none}.hm-analytics-grid{grid-template-columns:1fr}.hm-analytics-card{min-height:0}}
.hm-client-result-count{padding:0 24px 8px;color:#8290a0;font-size:10px}.hm-client-table{min-width:940px}.hm-client-table th:last-child,.hm-client-table td:last-child{width:105px}.hm-client-table td{vertical-align:middle}.hm-client-phone a{color:#3f6688;text-decoration:none}.hm-client-phone a:hover{text-decoration:underline}.hm-client-name{display:block}.hm-client-empty{text-align:center!important;padding:28px 12px!important;color:#8290a0!important}
@media(max-width:720px){.hm-client-summary-cards{grid-template-columns:1fr;padding:12px 16px 8px}.hm-client-tools{padding:10px 16px;align-items:stretch}.hm-client-search{min-width:0;width:100%;box-sizing:border-box}.hm-client-filters{overflow-x:auto}.hm-client-filters button{white-space:nowrap}.hm-client-result-count{padding:0 16px 8px}.hm-client-table-wrap{padding:0 12px 16px}}
</style>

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
