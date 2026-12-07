<?php
/**
 * sections/matdash-body.php — the maternity dashboard/follow-up/register/reports markup
 * (reference app's app body, patched). Included by the four thin pages:
 *   maternity-dashboard.php ($hz_mat_view = 'dash')      — KPIs, care cascade, risk mix
 *   maternity-followup.php  ($hz_mat_view = 'followup')  — expected deliveries · postnatal checks due
 *   maternity-reports.php   ($hz_mat_view = 'report')    — Register · HMIS report · Indicators (tabs)
 * All four sections stay in the DOM (js/mat-dash.js renders into them); only the page's own
 * section is shown, and a jump to another section is a plain navigation (window.MAT_VIEW).
 * 6 Oct 2026, decision by Festus: one page per job, Follow-up is a tab of the Worklist.
 */
$hz_mat_view = $hz_mat_view ?? 'dash';
?>
<div id="matdash">
<div class="shell">
  <main class="main">

    <!-- ================= PAGE: DASHBOARD ================= -->
    <div class="page<?= $hz_mat_view === 'dash' ? ' active' : '' ?>" id="page-dash">
      <div class="page-header">
        <div class="page-title">
          <h1>Maternity Dashboard</h1>
        </div>
        <div class="actions">
          <span class="live-chip"><i></i> Live register</span>
          <select class="filter-chip" id="da-month" title="Reporting month"></select>
        </div>
      </div>

      <!-- Row 1: KPI cards -->
      <div class="stats kpi6" id="da-kpis"></div>

      <!-- Row 2: care cascade + risk mix, one line -->
      <div class="mat-grid2" style="grid-template-columns:2.2fr 1fr;align-items:stretch;margin-bottom:16px;">
        <div class="panel">
          <div class="panel-header">
            <h2><span class="ic hdr" data-ic="trend"></span>Monthly care cascade — expected · deliveries · PNC · FP</h2>
            <span class="sub" id="da-load-sub"></span>
          </div>
          <div id="da-load"></div>
          <div class="dlx-legend" id="da-load-legend"></div>
        </div>
        <div class="insight" style="margin-bottom:0;">
          <h3><span class="ic" data-ic="scale"></span>Risk mix — expected this month</h3>
          <div class="donut-wrap">
            <div class="donut" id="da-donut" data-center="–"></div>
            <div style="flex:1;" id="da-risk-legend"></div>
          </div>
        </div>
      </div>

      <!-- Row 3: indicators + side panels -->
      <div class="grid-2" style="align-items:start;">
        <div class="panel">
          <div class="panel-header">
            <h2><span class="ic hdr" data-ic="chart"></span>Monthly indicators</h2>
            <span class="sub" id="da-ind-sub"></span>
          </div>
          <div style="overflow-x:auto;">
            <table class="mat-ind-table">
              <thead>
                <tr><th>Code</th><th>Indicator</th><th style="text-align:right;">Num</th><th style="text-align:right;">Den</th><th style="text-align:right;">%</th></tr>
              </thead>
              <tbody id="da-ind-body"></tbody>
            </table>
          </div>
        </div>
        <aside class="dash-col">
          <div class="insight">
            <h3><span class="ic" data-ic="steth"></span>PNC touchpoints — active cohort</h3>
            <div id="da-pnc-bars"></div>
          </div>
          <div class="insight">
            <h3><span class="ic" data-ic="shield"></span>Family planning — postpartum</h3>
            <div id="da-fp"></div>
          </div>
        </aside>
      </div>

    </div>

    <!-- ================= PAGE: WORKLISTS ================= -->
    <div class="page<?= $hz_mat_view === 'followup' ? ' active' : '' ?>" id="page-worklist">
      <!-- 6 Oct: the page strip (Today's queue · Expected deliveries · Postnatal checks) is the header; the inner tabs stay for the JS but are hidden -->

      <div class="disease-tabs" id="wl-tabs" hidden>
        <div class="disease-tab active" data-wltab="expected"><span data-ic="baby"></span> Expected deliveries <span class="count" id="wlc-expected">0</span></div>
        <div class="disease-tab risk" data-wltab="pnc"><span data-ic="steth"></span> Postnatal checks due <span class="count" id="wlc-pnc">0</span></div>
      </div>

      <!-- ---- Worklist A: expected deliveries ---- -->
      <div id="wl-expected-view">
        <!-- 90-day outlook (ported from the ANC dashboard timeline): click a month to filter the list below -->
        <div class="panel">
          <div class="panel-header">
            <h2><span class="ic hdr" data-ic="baby"></span>Expected deliveries — next 90 days</h2>
            <span class="sub" id="wle-mo-sub"></span>
            <div class="status-tabs" id="wle-mo-legend" style="margin-left:auto;"></div>
          </div>
          <div class="toolbar" id="wle-months" style="gap:6px;padding:10px 16px;"></div>
          <div id="wle-timeline"></div>
        </div>

        <!-- risk cards: composition of the selected month, click to filter the list -->
        <div class="disease-tabs" id="wle-risk-cards" style="margin-bottom:12px;"></div>
        <div class="panel">
          <div class="toolbar">
            <div class="search"><span data-ic="search"></span><input id="wle-search" placeholder="Search by name, patient/client ID, UPID, phone, or village..."/></div>
            <select class="filter-chip" id="wle-month" title="Delivery month (EDD)"></select>
            <select class="filter-chip" id="wle-risk">
              <option value="all">Risk: All</option>
              <option value="high">High risk only</option>
              <option value="normal">Normal risk only</option>
            </select>
            <select class="filter-chip" id="wle-status">
              <option value="all">Status: All</option>
              <option value="pending">Awaiting delivery</option>
              <option value="referred">Referred</option>
              <option value="delivered">Delivered</option>
            </select>
            <button class="btn" id="wle-csv" style="margin-left:auto;"><span class="ic" data-ic="file"></span> Export CSV</button>
          </div>
          <div style="overflow-x:auto;">
            <table class="tbl-compact">
              <thead>
                <tr>
                  <th>UPID</th>
                  <th>Patient</th>
                  <th>G/P</th>
                  <th>Preg. weeks</th>
                  <th>EDD</th>
                  <th>Risk factors · score</th>
                  <th>Status</th>
                  <th>Contact</th>
                </tr>
              </thead>
              <tbody id="wle-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="wle-pageinfo">–</div>
            <div class="pager" id="wle-pager"></div>
          </div>
        </div>
      </div>

      <!-- ---- Worklist B: postnatal checks due ---- -->
      <div id="wl-pnc-view" style="display:none;">
        <!-- priority cards: composition of the active cohort, click to filter -->
        <div class="disease-tabs" id="wlp-risk-cards" style="margin-bottom:12px;"></div>
        <div class="panel">
          <div class="toolbar">
            <div class="search"><span data-ic="search"></span><input id="wlp-search" placeholder="Search by name, patient/client ID, UPID, phone, or village..."/></div>
            <select class="filter-chip" id="wlp-window">
              <option value="active">Cohort: Active (56 days)</option>
              <option value="month">Delivered this month</option>
            </select>
            <select class="filter-chip" id="wlp-risk">
              <option value="all">Risk: All</option>
              <option value="high">High risk only</option>
              <option value="normal">Normal risk only</option>
            </select>
            <select class="filter-chip" id="wlp-status">
              <option value="all">Due: All</option>
              <option value="overdue">Overdue</option>
              <option value="today">Due today</option>
              <option value="upcoming">Upcoming</option>
            </select>
            <button class="btn" id="wlp-csv" style="margin-left:auto;"><span class="ic" data-ic="file"></span> Export CSV</button>
          </div>
          <div style="overflow-x:auto;">
            <table class="tbl-compact">
              <thead>
                <tr>
                  <th>UPID</th>
                  <th>Patient</th>
                  <th>Delivered</th>
                  <th>PNC progress</th>
                  <th>Next check</th>
                  <th>Family planning</th>
                  <th>Risk</th>
                  <th>Contact</th>
                </tr>
              </thead>
              <tbody id="wlp-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="wlp-pageinfo">–</div>
            <div class="pager" id="wlp-pager"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ================= PAGE: MONTHLY REPORT ================= -->
    <div class="page<?= $hz_mat_view === 'report' ? ' active' : '' ?>" id="page-report">
      <div class="page-header">
        <div class="page-title">
          <h1>Register &amp; reports</h1>
          <p>The maternity register (one line per pregnancy), the HMIS report and the indicators (MAT_01–11)</p>
        </div>
      </div>
      <div class="disease-tabs" id="rr-tabs">
        <div class="disease-tab active" data-rrtab="register"><span class="ic" data-ic="list"></span> Register</div>
        <div class="disease-tab" data-rrtab="hmis"><span class="ic" data-ic="chart"></span> HMIS report</div>
        <div class="disease-tab" data-rrtab="ind"><span class="ic" data-ic="scale"></span> Indicators</div>
      </div>

      <div class="rr-pane" id="rrtab-hmis">
        <div class="panel">
          <div class="toolbar">
            <select class="filter-chip" id="hm-month"></select>
            <span class="hm-note"><span class="ic" data-ic="shield"></span> Every value is computed from the register — rows the register does not capture show “—” and are completed by hand</span>
            <div style="margin-left:auto;display:flex;gap:8px;">
              <button class="btn" id="hm-print"><span class="ic" data-ic="file"></span> Print</button>
              <button class="btn primary" id="hm-pdf"><span class="ic" data-ic="file"></span> Download PDF</button>
            </div>
          </div>
          <div id="hm-report" class="hm-report"></div>
        </div>
      </div>

      <div class="rr-pane active" id="rrtab-register">
        <div class="panel">
          <div class="panel-header">
            <h2><span class="ic hdr" data-ic="list"></span>Maternity Register</h2>
            <span class="sub" id="reg-count"></span>
            <div style="margin-left:auto;display:flex;gap:8px;">
              <button class="btn" id="reg-csv"><span class="ic" data-ic="file"></span> Export CSV</button>
              <button class="btn primary" id="reg-pdf"><span class="ic" data-ic="file"></span> Download PDF</button>
            </div>
          </div>
          <div class="toolbar">
            <div class="search"><span class="ic" data-ic="search"></span><input id="reg-search" placeholder="Search name, patient/client ID, UPID, phone, national ID, village..."/></div>
            <select class="filter-chip" id="reg-month"></select>
            <select class="filter-chip" id="reg-place"></select>
            <select class="filter-chip" id="reg-outcome"></select>
            <select class="filter-chip" id="reg-sort"></select>
            <select class="filter-chip" id="reg-per" title="Rows per page"></select>
          </div>
          <div class="reg-scroll">
            <table class="reg-table">
              <thead>
                <tr>
                  <th>Patient</th><th>Age</th><th>Phone</th><th>Insurance</th><th>Village / cell</th>
                  <th>G/P</th><th>EDD</th><th>Delivered</th><th>Place · mode</th><th>Outcome</th>
                  <th>Birth wt</th><th>PNC progress</th><th>Next PNC</th><th>Family planning</th><th>Referral</th><th>Risk</th>
                </tr>
              </thead>
              <tbody id="reg-body"></tbody>
            </table>
          </div>
          <div class="pagination">
            <div id="reg-pageinfo">–</div>
            <div class="pager" id="reg-pager"></div>
          </div>
        </div>
      </div>

      <div class="rr-pane" id="rrtab-ind">
        <div class="panel">
          <div class="toolbar">
            <select class="filter-chip" id="rp-month"></select>
            <span class="hm-note"><span class="ic" data-ic="shield"></span> Numerator / denominator logic is printed with every indicator</span>
            <div style="margin-left:auto;display:flex;gap:8px;">
              <button class="btn" id="rp-print"><span class="ic" data-ic="file"></span> Print</button>
              <button class="btn primary" id="rp-pdf"><span class="ic" data-ic="file"></span> Download PDF</button>
            </div>
          </div>
          <div id="rp-report" class="hm-report"></div>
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
      <div><h2 id="m-name">—</h2><div style="font-size:12px;color:var(--muted);" id="m-sub">—</div></div>
      <span id="m-risk"></span>
      <button class="close" id="m-close">✕</button>
    </div>
    <div class="modal-body" id="m-body"></div>
  </div>
</div>


</div><!-- /#matdash -->
