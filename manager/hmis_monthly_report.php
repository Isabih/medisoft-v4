<?php
include "../link2.php";

// Get health facility and district information from address table
$db = new Database();
$pdo = $db->connect();

$facilityInfo = ['hc' => '—', 'district' => '—'];
if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT hc, district FROM address WHERE address_id = 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $facilityInfo = $result;
        }
    } catch (PDOException $e) {
        // Keep default values if query fails
    }
}

// Set default date range to last 30 days from today
$toDate = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); // Today
$fromDate = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days')); // 30 days ago

// Format dates for display
$fromDateDisplay = date('d/m/Y', strtotime($fromDate));
$toDateDisplay = date('d/m/Y', strtotime($toDate));
$monthYearDisplay = date('F Y', strtotime($toDate)); // Use current month/year
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>HMIS Health Center Monthly Report</title>
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../js/jquery-3.6.0.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">
  
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url("../img/31.jpg");
      background-size: cover;
      background-attachment: fixed;
      font-family: "Arial", sans-serif;
    }
    
    .report-content {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 15px;
      padding: 20px;
      margin: 20px 0;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    :root {
      --brand: #0f766e;
      --brand-dark: #134e4a;
      --soft: #f4fbfa;
      --line: #d9ece8;
    }

    .report-header {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .report-header h1 {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 4px;
      color: #374151;
    }

    .report-header .text-uppercase {
      color: #6b7280;
      font-size: 0.75rem;
      font-weight: 500;
      margin-bottom: 4px;
    }

    .meta {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 12px;
      margin-top: 18px;
    }

    .meta-card {
      background: #f9fafb;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      padding: 12px;
    }

    .meta-card label {
      font-size: 0.75rem;
      color: #6b7280;
      font-weight: 500;
      display: block;
      margin-bottom: 4px;
    }

    .meta-card .meta-value {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 4px;
      padding: 8px 10px;
      color: #374151;
      font-size: 0.875rem;
      font-weight: 500;
    }

    .panel {
      background: #fff;
      border: 1px solid #e6edf5;
      border-radius: 18px;
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
    }

    .section-title {
      color: var(--brand-dark);
      font-weight: 700;
      letter-spacing: .2px;
    }

    .table thead th {
      background: var(--soft);
      color: var(--brand-dark);
      border-color: var(--line);
      font-size: .9rem;
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 1;
    }

    .table td, .table th {
      vertical-align: middle;
      font-size: .92rem;
    }

    .table tbody tr:hover {
      background: #fbfefd;
    }

    .subhead {
      background: #eef8f7 !important;
      color: #115e59;
      font-weight: 700;
    }

    .data-value {
      min-width: 90px;
      text-align: center;
      font-weight: 600;
      color: #334155;
    }

    .sticky-tools {
      position: sticky;
      top: 12px;
      z-index: 1030;
    }

    .nav-pills .nav-link {
      border-radius: 999px;
      color: #0f172a;
      background: #eef2f7;
      font-weight: 600;
      margin-right: 8px;
      margin-bottom: 8px;
    }

    .nav-pills .nav-link.active {
      background: var(--brand);
    }

    .table-responsive {
      max-height: 70vh;
      border-radius: 14px;
    }

    .muted-placeholder {
      color: #94a3b8;
      font-weight: 500;
    }

    .tab-pane-custom { display: none; }
    .tab-pane-custom.active { display: block; }

    @media print {
      .no-print, .nav, .sticky-tools { display: none !important; }
      body { background: #fff; }
      .panel, .report-header { box-shadow: none; }
      .table-responsive { max-height: none; overflow: visible !important; }
      .tab-pane-custom { display: block !important; }
    }
  </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  
  <div class="container-fluid">
    <div class="container">
      <!-- Header section -->
      <?php
      require "../php/reports-header.php";
      createHeaderDash('chart-bar', 'HMIS Monthly Report', 'ANC & Maternity Monthly Reporting');
      ?>
      <!-- Header section end -->
      
      <div class="report-content">
        <div class="row">
          <div class="col-12">
            <div class="report-header mb-4">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="text-uppercase">HMIS Report</div>
                  <h1>Monthly Health Center Report</h1>
                </div>
                <div class="text-end">
                  <div class="small text-muted">Version</div>
                  <div class="fw-semibold">2025_02</div>
                </div>
              </div>

              <div class="meta">
                <div class="meta-card">
                  <label>Health Facility</label>
                  <div class="meta-value"><?php echo htmlspecialchars($facilityInfo['hc']); ?></div>
                </div>
                <div class="meta-card">
                  <label>District</label>
                  <div class="meta-value"><?php echo htmlspecialchars($facilityInfo['district']); ?></div>
                </div>
                <div class="meta-card">
                  <label>Reporting Period</label>
                  <div class="meta-value">Last 30 Days (<?php echo $monthYearDisplay; ?>)</div>
                </div>
                <div class="meta-card">
                  <label>Date Range</label>
                  <div class="meta-value"><?php echo $fromDateDisplay . ' - ' . $toDateDisplay; ?></div>
                </div>
                <div class="meta-card">
                  <label>Date Prepared</label>
                  <div class="meta-value"><?php echo date('d/m/Y'); ?></div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="row g-4">
          <div class="col-12 col-xl-9">
            <div class="panel p-3 p-lg-4">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 no-print">
                <div>
                  <h4 class="section-title mb-1">Monthly Reporting Interface</h4>
                  <small class="text-muted">Showing data for last 30 days by default</small>
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                  <form method="GET" class="d-flex gap-2 align-items-center flex-wrap" id="dateRangeForm">
                    <div class="form-group mb-0">
                      <label class="form-label small mb-1 fw-bold">From Date:</label>
                      <input type="date" class="form-control form-control-sm" name="from_date" id="from_date" value="<?php echo $fromDate; ?>" style="min-width: 150px;" required>
                    </div>
                    <div class="form-group mb-0">
                      <label class="form-label small mb-1 fw-bold">To Date:</label>
                      <input type="date" class="form-control form-control-sm" name="to_date" id="to_date" value="<?php echo $toDate; ?>" style="min-width: 150px;" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm px-3" style="margin-top: 24px;">
                      <i class="fas fa-filter me-1"></i>Filter Data
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="resetDatesBtn" style="margin-top: 24px;">
                      <i class="fas fa-refresh me-1"></i>Reset
                    </button>
                    <a href="anc_appointments.php" class="btn btn-warning btn-sm px-3 ms-2" style="margin-top: 24px;">
                      <i class="fas fa-calendar-alt me-1"></i>ANC Appointments Management
                    </a>
                  </form>
                  <div class="vr" style="margin-top: 24px; height: 32px;"></div>
                  <input type="text" class="form-control form-control-sm" id="globalSearch" placeholder="🔍 Search data elements..." style="min-width: 220px; margin-top: 24px;">
                </div>
              </div>

          <ul class="nav nav-pills mb-3 no-print" id="reportTabs">
            <li class="nav-item">
              <button class="nav-link active" onclick="showTab('ancTab', this)" type="button">ANC</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" onclick="showTab('obstetricTab', this)" type="button">Obstetrical</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" onclick="showTab('deliveryTab', this)" type="button">Deliveries</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" onclick="showTab('postnatalTab', this)" type="button">Postnatal</button>
            </li>
          </ul>

          <div class="tab-content" id="reportTabsContent">
            <div id="ancTab" class="tab-pane-custom active">
              <div class="table-responsive border">
                <table class="table table-bordered table-hover align-middle mb-0 report-table" data-section="ANC">
                  <thead>
                    <tr>
                      <th style="width:70px;">#</th>
                      <th>Data element</th>
                      <th style="width:170px;">Number</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><td>1</td><td>ANC New Registrations</td><td class="data-value" id="anc_1"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>2</td><td>ANC new registrations under 14 years</td><td class="data-value" id="anc_2"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>3</td><td>ANC new registrations aged 14-17 years</td><td class="data-value" id="anc_3"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>4</td><td>ANC new registrations aged 18-19 years</td><td class="data-value" id="anc_4"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>5</td><td>ANC First standard visit (Within 12 Weeks)</td><td class="data-value" id="anc_5"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>6</td><td>ANC 4 visit standards</td><td class="data-value" id="anc_6"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>7</td><td>ANC 8 contacts</td><td class="data-value" id="anc_7"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>8</td><td>ANC risk pregnancy detected</td><td class="data-value" id="anc_8"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>9</td><td>Pregnant woman with previous scar referred to Hospital at last ANC (in last trimester)</td><td class="data-value" id="anc_9"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>10</td><td>ANC TT 1 given</td><td class="data-value" id="anc_10"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>11</td><td>ANC TT 2 to 5 given</td><td class="data-value" id="anc_11"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>12</td><td>ANC TT new registrations fully vaccinated</td><td class="data-value" id="anc_12"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>13</td><td>ANC new registrations who received full course of Iron and Folic Acid supplements (90 tablets)</td><td class="data-value" id="anc_13"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>14</td><td>ANC Insecticide Treated Bed nets distributed</td><td class="data-value" id="anc_14"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>15</td><td>ANC new registrations screened for malnutrition (MUAC)</td><td class="data-value" id="anc_15"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>16</td><td>ANC new registrations screened who were malnourished (MUAC &lt; 21 cm)</td><td class="data-value" id="anc_16"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>17</td><td>ANC new registrations tested for anemia</td><td class="data-value" id="anc_17"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>18</td><td>ANC new registrations with anemia (Moderate and Severe Hgb 7gr-9.9gr/dl and &lt;7gm/dl)</td><td class="data-value" id="anc_18"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>19</td><td>ANC new registrations syphilis tested</td><td class="data-value" id="anc_19"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>20</td><td>ANC new registrations syphilis tested positive</td><td class="data-value" id="anc_20"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>21</td><td>ANC new registrations received ultrasound scan</td><td class="data-value" id="anc_21"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>22</td><td>Number of pregnant women screened for HBV</td><td class="data-value" id="anc_22"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>23</td><td>Number of pregnant women with HBV infection defined by HBsAg-positive serological status</td><td class="data-value" id="anc_23"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>24</td><td>Number of HBsAg-positive pregnant women tested for confirmatory viral load</td><td class="data-value"><span class="muted-placeholder">N/A</span></td></tr>
                    <tr><td>25</td><td>Number of HBsAg-positive pregnant women with detectable viral load</td><td class="data-value"><span class="muted-placeholder">N/A</span></td></tr>
                    <tr><td>26</td><td>Number of pregnant women confirmed positive on viral load and eligible for antiviral treatment</td><td class="data-value"><span class="muted-placeholder">N/A</span></td></tr>
                    <tr><td>27</td><td>Number of pregnant women with high HBV viral loads who newly received antiviral treatment</td><td class="data-value"><span class="muted-placeholder">N/A</span></td></tr>
                    <tr><td>28</td><td>Number of infants born to HBV-positive mothers</td><td class="data-value" id="anc_28"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>29</td><td>Number of infants born to HBV-positive mothers vaccinated within 24 hours</td><td class="data-value"><span class="muted-placeholder">Pending</span></td></tr>
                    <tr><td>30</td><td>Women accompanied by their partners during antenatal consultation ANC fourth visit</td><td class="data-value" id="anc_30"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>31</td><td>Women accompanied by their partners during antenatal consultation ANC first visit</td><td class="data-value" id="anc_31"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>32</td><td>ANC new registrations who received MMS Supplement</td><td class="data-value" id="anc_32"><span class="muted-placeholder">—</span></td></tr>
                    <tr><td>33</td><td>Person with disabilities</td><td class="data-value" id="anc_33"><span class="muted-placeholder">—</span></td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div id="obstetricTab" class="tab-pane-custom">
              <div class="table-responsive border">
                <table class="table table-bordered table-hover align-middle mb-0 report-table" data-section="Obstetrical Complications">
                  <thead>
                    <tr>
                      <th style="width:70px;">#</th>
                      <th>Data element</th>
                      <th style="width:150px;">Received cases</th>
                      <th style="width:150px;">Deaths</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr class="subhead"><td colspan="4">A. Cases and Deaths</td></tr>
                    <tr><td>1</td><td>Total number of abortions</td><td class="data-value" id="obs_1_cases">—</td><td class="data-value" id="obs_1_deaths">—</td></tr>
                    <tr><td>2</td><td>Spontaneous abortions</td><td class="data-value" id="obs_2_cases">—</td><td class="data-value" id="obs_2_deaths">—</td></tr>
                    <tr><td>3</td><td>Threatened abortion</td><td class="data-value" id="obs_3_cases">—</td><td class="data-value" id="obs_3_deaths">—</td></tr>
                    <tr><td>4</td><td>Antepartum Haemorrhage (APH)</td><td class="data-value" id="obs_4_cases">—</td><td class="data-value" id="obs_4_deaths">—</td></tr>
                    <tr><td>5</td><td>Post-partum hemorrhage (PPH)</td><td class="data-value" id="obs_5_cases">—</td><td class="data-value" id="obs_5_deaths">—</td></tr>
                    <tr><td>6</td><td>Other Postpartum infection</td><td class="data-value" id="obs_6_cases">—</td><td class="data-value" id="obs_6_deaths">—</td></tr>
                    <tr><td>7</td><td>Prolonged or Obstructed labor</td><td class="data-value" id="obs_7_cases">—</td><td class="data-value" id="obs_7_deaths">—</td></tr>
                    <tr><td>8</td><td>Eclampsia</td><td class="data-value" id="obs_8_cases">—</td><td class="data-value" id="obs_8_deaths">—</td></tr>
                    <tr><td>9</td><td>Severe Pre-Eclampsia</td><td class="data-value" id="obs_9_cases">—</td><td class="data-value" id="obs_9_deaths">—</td></tr>
                    <tr><td>10</td><td>Other direct Obstetrical complications</td><td class="data-value" id="obs_10_cases">—</td><td class="data-value" id="obs_10_deaths">—</td></tr>
                    <tr><td>11</td><td>Anemia Severe (&lt;7gm/dl)</td><td class="data-value" id="obs_11_cases">—</td><td class="data-value" id="obs_11_deaths">—</td></tr>
                    <tr><td>12</td><td>HIV/Opportunistic Infections</td><td class="data-value" id="obs_12_cases">—</td><td class="data-value" id="obs_12_deaths">—</td></tr>
                    <tr><td>13</td><td>Other indirect Obstetrical complications</td><td class="data-value" id="obs_13_cases">—</td><td class="data-value" id="obs_13_deaths">—</td></tr>
                    <tr class="subhead"><td colspan="4">B. Emergency Obstetric and Neonatal Care Interventions (Basic)</td></tr>
                    <tr><td>1</td><td>Intravenous Antibiotics to manage Obstetrical Infections</td><td class="data-value" id="obs_b1" colspan="2">—</td></tr>
                    <tr><td>2</td><td>Mother received parenteral uterotonic drugs (oxytocin) to manage PPH</td><td class="data-value" id="obs_b2" colspan="2">—</td></tr>
                    <tr><td>3</td><td>Manual removal of placenta</td><td class="data-value" id="obs_b3" colspan="2">—</td></tr>
                    <tr><td>4</td><td>Post-Abortion Care (Manual vacuum aspiration or curettage)</td><td class="data-value" id="obs_b4" colspan="2">—</td></tr>
                    <tr><td>5</td><td>Delivery by Vacuum extraction</td><td class="data-value" id="obs_b5" colspan="2">—</td></tr>
                    <tr><td>6</td><td>Pre and eclampsia cases receiving magnesium sulfate</td><td class="data-value" id="obs_b6" colspan="2">—</td></tr>
                    <tr class="subhead"><td colspan="4">C. Referrals</td></tr>
                    <tr><td>C</td><td>Women with obstetrical complications during labor or after delivery referred to high level for emergency care</td><td class="data-value" id="obs_c" colspan="2">—</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div id="deliveryTab" class="tab-pane-custom">
              <div class="table-responsive border">
                <table class="table table-bordered table-hover align-middle mb-0 report-table" data-section="Deliveries">
                  <thead>
                    <tr>
                      <th style="width:70px;">#</th>
                      <th>Data element</th>
                      <th style="width:170px;">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><td>1</td><td>Deliveries at health facility</td><td class="data-value" id="del_1">—</td></tr>
                    <tr><td>2</td><td>Delivery complicated by perineal tear (second-, third-, fourth degree)</td><td class="data-value" id="del_2">—</td></tr>
                    <tr><td>3</td><td>Cleft palate or Cleft lip</td><td class="data-value" id="del_3">—</td></tr>
                    <tr><td>4</td><td>Other congenital malformation</td><td class="data-value" id="del_4">—</td></tr>
                    <tr><td>5</td><td>Deliveries under 14 years</td><td class="data-value" id="del_5">—</td></tr>
                    <tr><td>6</td><td>Deliveries 14–17 years</td><td class="data-value" id="del_6">—</td></tr>
                    <tr><td>7</td><td>Deliveries 18–19 years</td><td class="data-value" id="del_7">—</td></tr>
                    <tr><td>8</td><td>Multiple Pregnancies (twins, triplets, etc.)</td><td class="data-value" id="del_8">—</td></tr>
                    <tr><td>9</td><td>Women consulted for risk of premature delivery between 24–34 weeks</td><td class="data-value" id="del_9">—</td></tr>
                    <tr><td>10</td><td>Women consulted for risk of premature delivery before 34 weeks who received Corticosteroid</td><td class="data-value" id="del_10">—</td></tr>
                    <tr><td>11</td><td>Women consulted with Preterm Premature rupture membranes (PPROM)</td><td class="data-value" id="del_11">—</td></tr>
                    <tr><td>12</td><td>Women consulted with PPROM who received prophylactic antibiotics</td><td class="data-value" id="del_12">—</td></tr>
                    <tr><td>13</td><td>Women who received oxytocin immediately after birth for active management of third stage of labor</td><td class="data-value" id="del_13">—</td></tr>
                    <tr><td>14</td><td>Maternal deaths during labor, delivery and 24 hours after delivery</td><td class="data-value" id="del_14">—</td></tr>
                    <tr><td>15</td><td>Mothers in labor referred to higher level for delivery</td><td class="data-value" id="del_15">—</td></tr>
                    <tr><td>16</td><td>Births, live</td><td class="data-value" id="del_16">—</td></tr>
                    <tr><td>17</td><td>Birth weight &lt;2500gr (alive)</td><td class="data-value" id="del_17">—</td></tr>
                    <tr><td>18</td><td>Premature newborn (alive, 22–37 weeks)</td><td class="data-value" id="del_18">—</td></tr>
                    <tr><td>19</td><td>Birth Weight &lt;=2000gr (alive newborns)</td><td class="data-value" id="del_19">—</td></tr>
                    <tr><td>20</td><td>Still births fresh (&gt;=28 weeks or &gt;=1000 grams)</td><td class="data-value" id="del_20">—</td></tr>
                    <tr><td>21</td><td>Still births macerated (&gt;=28 weeks or &gt;=1000 grams)</td><td class="data-value" id="del_21">—</td></tr>
                    <tr><td>22</td><td>Stillbirths fresh (&gt;=2500 grams)</td><td class="data-value" id="del_22">—</td></tr>
                    <tr><td>23</td><td>Deaths at birth of live born babies (within 30 minutes)</td><td class="data-value" id="del_23">—</td></tr>
                    <tr><td>24</td><td>Newborns breastfed within 1 hour of delivery</td><td class="data-value" id="del_24">—</td></tr>
                    <tr><td>25</td><td>Live Newborns who didn't cry/breathe at birth</td><td class="data-value" id="del_25">—</td></tr>
                    <tr><td>26</td><td>Newborns alive who didn't cry/breathe at birth and were resuscitated successfully</td><td class="data-value" id="del_26">—</td></tr>
                    <tr><td>27</td><td>Women accompanied by their partners during delivery at Health facility</td><td class="data-value" id="del_27">—</td></tr>
                    <tr><td>28</td><td>Person with disabilities</td><td class="data-value" id="del_28">—</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div id="postnatalTab" class="tab-pane-custom">
              <div class="table-responsive border">
                <table class="table table-bordered table-hover align-middle mb-0 report-table" data-section="Postnatal Care">
                  <thead>
                    <tr>
                      <th style="width:70px;">#</th>
                      <th>Data element</th>
                      <th style="width:150px;">Mother</th>
                      <th style="width:150px;">Newborn</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><td>1</td><td>PNC1 visit at 24th Hour of birth</td><td class="data-value" id="pnc_1_mother">—</td><td class="data-value" id="pnc_1_newborn">—</td></tr>
                    <tr><td>2</td><td>Mothers screened for anemia during PNC 1 Visit</td><td class="data-value" id="pnc_2_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>3</td><td>Mothers received Iron/Folic Acid during PNC1 Visit</td><td class="data-value" id="pnc_3_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>4</td><td>PNC 2 visits at 3rd Day after birth</td><td class="data-value" id="pnc_4_mother">—</td><td class="data-value" id="pnc_4_newborn">—</td></tr>
                    <tr><td>5</td><td>PNC 3 visits between 7th and 14th Day after birth</td><td class="data-value" id="pnc_5_mother">—</td><td class="data-value" id="pnc_5_newborn">—</td></tr>
                    <tr><td>6</td><td>PNC 4 Visit at 6 weeks (42 days) after birth</td><td class="data-value" id="pnc_6_mother">—</td><td class="data-value" id="pnc_6_newborn">—</td></tr>
                    <tr><td>7</td><td>Mothers screened by MUAC for malnutrition during PNC4 Visit</td><td class="data-value" id="pnc_7_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>8</td><td>Mothers malnourished (MUAC &lt; 21 cm) during PNC4 Visit</td><td class="data-value" id="pnc_8_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>9</td><td>Mothers screened for anemia during PNC 4 Visit</td><td class="data-value" id="pnc_9_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>10</td><td>Mother with anemia (Hb&lt;9.5 Gr/Dl) detected during PNC Visits (PNC1 and PNC4)</td><td class="data-value" id="pnc_10_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>11</td><td>Mothers screened for depression at PNC1 visit</td><td class="data-value" id="pnc_11_mother">—</td><td class="data-value">N/A</td></tr>
                    <tr><td>12</td><td>Mothers screened with moderate and severe depression at PNC1 visit</td><td class="data-value" id="pnc_12_mother">—</td><td class="data-value">N/A</td></tr>
                  </tbody>
                </table>
              </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-xl-3">
        <div class="sticky-tools d-grid gap-4">
          <div class="panel p-3 no-print">
            <h5 class="section-title mb-3">Actions</h5>
            <div class="d-grid gap-2">
              <button class="btn btn-success" id="printBtn">Print Report</button>
              <button class="btn btn-outline-secondary" id="resetSearchBtn">Clear Search</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

  <!-- Client Details Modal -->
  <div class="modal fade" id="clientDetailsModal" tabindex="-1" aria-labelledby="clientDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="clientDetailsModalLabel">Client Details</h5>
          <div>
            <button type="button" class="btn btn-success btn-sm me-2" onclick="exportTableToExcel('clientDetailsTable')">Export to Excel</button>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
        </div>
        <div class="modal-body">
          <div class="table-responsive">
            <table class="table table-bordered table-hover" id="clientDetailsTable">
              <thead class="table-light">
                <tr>
                  <th>Client ID</th>
                  <th>Names</th>
                  <th>Age (DOB)</th>
                  <th>Phone Number</th>
                  <th>Visit Date</th>
                </tr>
              </thead>
              <tbody>
                <!-- Populated by JS -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>



  <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>
  <script>

    // Export to Excel
    function exportTableToExcel(tableID, filename = 'ANC_Clients_Report') {
      var tableSelect = document.getElementById(tableID);
      var html = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head><meta charset="utf-8"></head>
        <body>${tableSelect.outerHTML}</body>
        </html>
      `;
      var blob = new Blob([html], { type: 'application/vnd.ms-excel' });
      var downloadLink = document.createElement("a");
      downloadLink.href = URL.createObjectURL(blob);
      downloadLink.download = filename + ".xls";
      document.body.appendChild(downloadLink);
      downloadLink.click();
      document.body.removeChild(downloadLink);
    }

    // Tab switching
    function showTab(tabId, btn) {
      document.querySelectorAll('.tab-pane-custom').forEach(p => p.classList.remove('active'));
      document.querySelectorAll('#reportTabs .nav-link').forEach(b => b.classList.remove('active'));
      document.getElementById(tabId).classList.add('active');
      btn.classList.add('active');
    }

    function setVal(el, val) {
      if (val === 'N/A') {
        el.innerHTML = '<span class="muted-placeholder">N/A</span>';
      } else if (val === 0 || val === '0') {
        el.innerHTML = '<span style="color:#94a3b8">0</span>';
      } else {
        el.innerHTML = '<strong style="color:#0f766e">' + val + '</strong>';
      }
    }

    function setAncVal(el, val, indicator) {
      if (val === 'N/A') {
        el.innerHTML = '<span class="muted-placeholder">N/A</span>';
      } else if (val === 0 || val === '0') {
        el.innerHTML = '<span style="color:#94a3b8">0</span>';
      } else {
        el.innerHTML = '<a href="javascript:void(0)" onclick="showAncDetails(' + indicator + ')" style="color:#0f766e; font-weight:bold; text-decoration:underline;">' + val + '</a>';
      }
    }

    function showAncDetails(indicator) {
      const from = document.getElementById('from_date').value;
      const to   = document.getElementById('to_date').value;
      
      const el = document.getElementById('anc_' + indicator);
      const indicatorTitle = el && el.previousElementSibling ? el.previousElementSibling.innerText : 'Indicator Details';
      document.getElementById('clientDetailsModalLabel').innerText = indicatorTitle;
      
      const tbody = document.querySelector('#clientDetailsTable tbody');
      tbody.innerHTML = '<tr><td colspan="5" class="text-center">Loading...</td></tr>';
      
      $('#clientDetailsModal').modal('show');
      
      fetch('api/anc_report_details.php?indicator=' + indicator + '&from_date=' + from + '&to_date=' + to)
        .then(res => res.json())
        .then(data => {
          if (data.status !== 'success') throw new Error(data.message || 'API error');
          
          tbody.innerHTML = '';
          if (data.data && data.data.length > 0) {
            data.data.forEach(client => {
              const tr = document.createElement('tr');
              tr.innerHTML = `
                <td>${client.patient_id || ''}</td>
                <td>${client.names || ''}</td>
                <td>${client.age || ''}</td>
                <td>${client.phone || ''}</td>
                <td>${client.visit_date || ''}</td>
              `;
              tbody.appendChild(tr);
            });
          } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No clients found.</td></tr>';
          }
        })
        .catch(err => {
          console.error(err);
          tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error loading data.</td></tr>';
        });
    }

    // Load ANC data
    function loadAncData() {
      const from = document.getElementById('from_date').value;
      const to   = document.getElementById('to_date').value;
      for (let i = 1; i <= 33; i++) {
        const el = document.getElementById('anc_' + i);
        if (el) el.innerHTML = '<span class="muted-placeholder">...</span>';
      }
      fetch('api/anc_report.php?from_date=' + from + '&to_date=' + to)
        .then(res => res.json())
        .then(data => {
          if (data.status !== 'success') throw new Error(data.message || 'API error');
          for (const key in data.anc) {
            const el = document.getElementById('anc_' + key);
            if (el) setAncVal(el, data.anc[key], key);
          }
        })
        .catch(err => console.error('ANC API error:', err));
    }

    // Load Obstetrical, Deliveries, Postnatal data
    function loadMatData() {
      const from = document.getElementById('from_date').value;
      const to   = document.getElementById('to_date').value;
      fetch('api/mat_report.php?from_date=' + from + '&to_date=' + to)
        .then(res => res.json())
        .then(data => {
          if (data.status !== 'success') throw new Error(data.message);
          const obs = data.obstetrical;
          for (let i = 1; i <= 13; i++) {
            const c = document.getElementById('obs_' + i + '_cases');
            const d = document.getElementById('obs_' + i + '_deaths');
            if (c) setVal(c, obs[i].cases);
            if (d) setVal(d, obs[i].deaths);
          }
          ['b1','b2','b3','b4','b5','b6','c'].forEach(k => {
            const el = document.getElementById('obs_' + k);
            if (el) setVal(el, obs[k]);
          });
          const del = data.deliveries;
          for (let i = 1; i <= 28; i++) {
            const el = document.getElementById('del_' + i);
            if (el) setVal(el, del[i]);
          }
          const pnc = data.postnatal;
          for (let i = 1; i <= 12; i++) {
            const m = document.getElementById('pnc_' + i + '_mother');
            const n = document.getElementById('pnc_' + i + '_newborn');
            if (m) setVal(m, pnc[i].mother);
            if (n) setVal(n, pnc[i].newborn);
          }
        })
        .catch(err => console.error('MAT API error:', err));
    }

    // Load all on page ready
    document.addEventListener('DOMContentLoaded', function() {
      loadAncData();
      loadMatData();
    });

    // Reload after filter
    document.getElementById('dateRangeForm').addEventListener('submit', function(e) {
      if (!validateDateRange()) { e.preventDefault(); return; }
      e.preventDefault();
      const from = document.getElementById('from_date').value;
      const to   = document.getElementById('to_date').value;
      history.replaceState(null, '', '?from_date=' + from + '&to_date=' + to);
      updateMetaInfo();
      loadAncData();
      loadMatData();
    });

    // Reset dates to default (last 30 days)
    document.getElementById('resetDatesBtn').addEventListener('click', function() {
      const today = new Date();
      const thirtyDaysAgo = new Date();
      thirtyDaysAgo.setDate(today.getDate() - 30);
      
      // Format dates as YYYY-MM-DD for input fields
      const todayStr = today.toISOString().split('T')[0];
      const thirtyDaysAgoStr = thirtyDaysAgo.toISOString().split('T')[0];
      
      document.getElementById('from_date').value = thirtyDaysAgoStr;
      document.getElementById('to_date').value = todayStr;
      
      // Update meta info
      updateMetaInfo();
    });
    
    // Validate date range
    function validateDateRange() {
      const fromDate = new Date(document.getElementById('from_date').value);
      const toDate = new Date(document.getElementById('to_date').value);
      
      if (fromDate > toDate) {
        alert('From Date cannot be later than To Date');
        return false;
      }
      
      // Check if date range is too large (more than 1 year)
      const diffTime = Math.abs(toDate - fromDate);
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
      
      if (diffDays > 365) {
        alert('Date range cannot exceed 1 year');
        return false;
      }
      
      return true;
    }
    
    // Update meta information when date range changes
    function updateMetaInfo() {
      const fromDate = document.getElementById('from_date').value;
      const toDate = document.getElementById('to_date').value;
      
      if (fromDate && toDate) {
        const fromDateObj = new Date(fromDate);
        const toDateObj = new Date(toDate);
        
        // Calculate days difference
        const diffTime = Math.abs(toDateObj - fromDateObj);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        
        // Format dates for display
        const fromDisplay = fromDateObj.toLocaleDateString('en-GB');
        const toDisplay = toDateObj.toLocaleDateString('en-GB');
        
        // Update period display
        const monthYear = toDateObj.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        const periodText = diffDays === 30 ? 'Last 30 Days' : `${diffDays} Days Period`;
        
        // Update the meta cards if they exist
        const reportingPeriod = document.querySelector('.meta-card:nth-child(3) .meta-value');
        const dateRange = document.querySelector('.meta-card:nth-child(4) .meta-value');
        
        if (reportingPeriod) reportingPeriod.textContent = `${periodText} (${monthYear})`;
        if (dateRange) dateRange.textContent = fromDisplay + ' - ' + toDisplay;
      }
    }
    
    // Add event listeners for date changes
    document.addEventListener('DOMContentLoaded', function() {
      const fromDate = document.getElementById('from_date');
      const toDate = document.getElementById('to_date');
      
      if (fromDate) fromDate.addEventListener('change', updateMetaInfo);
      if (toDate) toDate.addEventListener('change', updateMetaInfo);
      
      // Set max date to today for both inputs
      const today = new Date().toISOString().split('T')[0];
      fromDate.setAttribute('max', today);
      toDate.setAttribute('max', today);
    });
    
    function filterRows(query) {
      const q = query.trim().toLowerCase();
      document.querySelectorAll('.report-table tbody tr').forEach((row) => {
        if (row.classList.contains('subhead')) {
          row.style.display = '';
          return;
        }
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
      });
    }

    document.getElementById('globalSearch').addEventListener('input', function () {
      filterRows(this.value);
    });

    document.getElementById('resetSearchBtn').addEventListener('click', function () {
      document.getElementById('globalSearch').value = '';
      filterRows('');
    });

    document.getElementById('printBtn').addEventListener('click', function () {
      window.print();
    });
  </script>
</body>
</html>