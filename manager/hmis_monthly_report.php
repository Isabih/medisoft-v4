<?php
/* manager/hmis_monthly_report.php - ANC & Maternity monthly report (25 Nov 2026: moved onto the Manager shell,
   the same layout as the Dashboard, Weekly IDSR, HMIS report and HMIS indicators pages).
   Fixes on the way: the session was never started (header said "login again please." and the page - with
   patient names and phones in the drill-down - was open without a login); two different Bootstrap builds
   were loaded together; client details were inserted without escaping. Data still comes from
   api/anc_report.php, api/mat_report.php and api/anc_report_details.php (now login-only). */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
include '../link2.php';
require __DIR__ . '/sections/shell.php';

$facility = ['hc' => '', 'district' => ''];
try {
    $pdo = (new Database())->connect();
    $row = $pdo->query('SELECT hc, district FROM address ORDER BY address_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if ($row) $facility = array_merge($facility, $row);
} catch (Throwable $e) { /* page still works */ }
$facilityName = trim((string) $facility['hc']) !== '' ? trim((string) $facility['hc']) . ' Health Center' : '';

$valid = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
$from = $valid($_GET['from_date'] ?? null) ? $_GET['from_date'] : date('Y-m-01');   // default: this month (a monthly report)
$to   = $valid($_GET['to_date'] ?? null)   ? $_GET['to_date']   : date('Y-m-d');
$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };

ms_shell_open([
    'title'    => 'ANC & maternity report',
    'active'   => 'hmis_monthly_report.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>ANC &amp; maternity monthly report</h1>
                        <p>HMIS Health Center report, version 2025_02 · antenatal care, obstetrical complications, deliveries, postnatal care<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                    <div class="page-actions">
                        <a class="btn" href="anc_appointments.php"><span class="h-icon" data-icon="calendar"></span> ANC appointments</a>
                        <button class="btn" id="btnExcel" type="button"><span class="h-icon" data-icon="download"></span> Export Excel</button>
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print / PDF</button>
                    </div>
                </div>

                <form class="period-bar mb-4 no-print" id="periodForm" autocomplete="off">
                    <div class="btn-group" role="group" aria-label="Period presets">
                        <button type="button" class="btn small" data-preset="thismonth">This month</button>
                        <button type="button" class="btn small" data-preset="lastmonth">Last month</button>
                        <button type="button" class="btn small" data-preset="last30">Last 30 days</button>
                    </div>
                    <div class="date-wrap">
                        <span class="date-label">From</span>
                        <input type="date" id="from_date" value="<?= $h($from) ?>" max="<?= date('Y-m-d') ?>" required>
                        <span class="date-label">To</span>
                        <input type="date" id="to_date" value="<?= $h($to) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary small" id="btnGenerate"><span class="h-icon" data-icon="refresh"></span> Show report</button>
                    <span class="range-label" id="rangeLabel"></span>
                </form>

                <div class="alert-box warn hidden no-print" id="msg" role="status"></div>

                <div class="stats cols-4 no-print">
                    <div class="stat s1"><div class="label">ANC new registrations</div><div class="value" id="sAnc">–</div><div class="stat-sub" id="sAncSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="user"></span></div></div>
                    <div class="stat s7"><div class="label">Deliveries at the facility</div><div class="value" id="sDel">–</div><div class="stat-sub" id="sDelSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div></div>
                    <div class="stat s2"><div class="label">Live births</div><div class="value" id="sLive">–</div><div class="stat-sub" id="sLiveSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="baby"></span></div></div>
                    <div class="stat s6" id="statDeath"><div class="label">Maternal deaths</div><div class="value" id="sDeath">–</div><div class="stat-sub" id="sDeathSub">&nbsp;</div><div class="icon-pill"><span class="h-icon" data-icon="alert"></span></div></div>
                </div>

                <div class="panel report">
                    <div class="panel-header">
                        <div>
                            <h2>Monthly reporting form</h2>
                            <div class="sub" id="formSub">&nbsp;</div>
                        </div>
                        <div class="spacer"></div>
                        <input type="search" id="globalSearch" class="hz-search no-print" placeholder="Find a data element…" aria-label="Find a data element">
                        <label class="switch-label no-print"><input type="checkbox" id="hideZero"> Only rows with figures</label>
                    </div>
                    <div class="hz-tabs no-print" role="tablist">
                        <button type="button" class="hz-tab is-on" data-tab="ancTab" role="tab" aria-selected="true">ANC <span class="hz-tab-n" data-count="ancTab"></span></button>
                        <button type="button" class="hz-tab" data-tab="obstetricTab" role="tab" aria-selected="false">Obstetrical <span class="hz-tab-n" data-count="obstetricTab"></span></button>
                        <button type="button" class="hz-tab" data-tab="deliveryTab" role="tab" aria-selected="false">Deliveries <span class="hz-tab-n" data-count="deliveryTab"></span></button>
                        <button type="button" class="hz-tab" data-tab="postnatalTab" role="tab" aria-selected="false">Postnatal <span class="hz-tab-n" data-count="postnatalTab"></span></button>
                    </div>
                    <div class="panel-body">
                        <dl class="report-meta">
                            <div><dt>Facility</dt><dd><?= $h($facility['hc'] !== '' ? $facility['hc'] : '–') ?></dd></div>
                            <div><dt>District</dt><dd><?= $h($facility['district'] !== '' ? $facility['district'] : '–') ?></dd></div>
                            <div><dt>Period</dt><dd id="metaPeriod">–</dd></div>
                            <div><dt>Date prepared</dt><dd><?= date('d/m/Y') ?></dd></div>
                        </dl>
                        <div class="hmis-sheet hmis-mat-sheet" id="sheet">
                        <section class="hz-pane" id="ancTab" data-title="Antenatal care" role="tabpanel">
                            <table class="report-table" data-section="Antenatal care">
                                <thead><tr><th class="c-n">#</th><th>Data element</th><th class="c-num">Number</th></tr></thead>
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
                        </section>
                        <section class="hz-pane hidden" id="obstetricTab" data-title="Obstetrical complications" role="tabpanel">
                            <table class="report-table" data-section="Obstetrical complications">
                                <thead><tr><th class="c-n">#</th><th>Data element</th><th class="c-num">Received cases</th><th class="c-num">Deaths</th></tr></thead>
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
                        </section>
                        <section class="hz-pane hidden" id="deliveryTab" data-title="Deliveries and births" role="tabpanel">
                            <table class="report-table" data-section="Deliveries and births">
                                <thead><tr><th class="c-n">#</th><th>Data element</th><th class="c-num">Total</th></tr></thead>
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
                        </section>
                        <section class="hz-pane hidden" id="postnatalTab" data-title="Postnatal care" role="tabpanel">
                            <table class="report-table" data-section="Postnatal care">
                                <thead><tr><th class="c-n">#</th><th>Data element</th><th class="c-num">Mother</th><th class="c-num">Newborn</th></tr></thead>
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
                        </section>
                        </div>
                        <p class="hmis-note">Underlined ANC figures open the list of clients counted. "N/A" and "Pending": not recorded in Medisoft yet - fill in by hand on the printed form.</p>
                    </div>
                </div>
            </section>

            <dialog class="hz-dialog" id="clientDlg" aria-labelledby="clientDlgTitle">
                <div class="hz-dialog-head">
                    <div><h3 id="clientDlgTitle">Clients</h3><div class="sub" id="clientDlgSub"></div></div>
                    <div class="spacer"></div>
                    <button type="button" class="btn small" id="clientDlgExcel"><span class="h-icon" data-icon="download"></span> Export</button>
                    <button type="button" class="btn small" id="clientDlgClose" aria-label="Close">Close</button>
                </div>
                <div class="hz-dialog-body">
                    <table class="report-table" id="clientTbl">
                        <thead><tr><th>Client ID</th><th>Names</th><th>Age (DOB)</th><th>Phone</th><th>Visit date</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </dialog>
<?php ms_shell_close(); ?>
    <script>
    (function () {
        'use strict';
        var $ = function (id) { return document.getElementById(id); };
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        var from = $('from_date'), to = $('to_date');
        var FACILITY = <?= json_encode($facilityName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var iso = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
        var dmy = function (s) { var p = s.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; };
        var num = function (v) { var n = parseInt(v, 10); return isNaN(n) ? 0 : n; };
        var data = { anc: null, mat: null };

        function msg(t) { var m = $('msg'); m.textContent = t || ''; m.classList.toggle('hidden', !t); }

        /* a value cell: number (0 greyed), N/A, or a link that opens the client list (ANC) */
        function put(el, val, ancKey) {
            if (!el) return;
            var tr = el.closest('tr');
            if (val === 'N/A' || val === null || val === undefined) { el.innerHTML = '<span class="na">N/A</span>'; return; }
            var n = num(val);
            el.classList.toggle('z', n === 0);
            el.innerHTML = (n && ancKey) ? '<button type="button" class="hz-link" data-anc="' + ancKey + '">' + n + '</button>' : String(n);
            if (n) tr.classList.add('has-val');
        }
        function busy(on) {
            $('btnGenerate').disabled = on; $('btnGenerate').classList.toggle('is-busy', on);
            if (on) document.querySelectorAll('#sheet td[id]').forEach(function (td) { td.innerHTML = '<span class="na">…</span>'; td.classList.remove('z'); td.closest('tr').classList.remove('has-val'); });
        }
        function getJson(url) {
            return fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) {
                return r.json().catch(function () { throw new Error('The server did not answer correctly (HTTP ' + r.status + ').'); }).then(function (j) {
                    if (!r.ok || j.status !== 'success') throw new Error(j.message || ('HTTP ' + r.status)); return j;
                });
            });
        }

        function load() {
            msg('');
            if (!from.value || !to.value) return msg('Choose both dates.');
            if (from.value > to.value) return msg('The start date is after the end date.');
            if ((new Date(to.value) - new Date(from.value)) / 864e5 > 366) return msg('Choose a period of one year or less.');
            history.replaceState(null, '', '?from_date=' + from.value + '&to_date=' + to.value);
            var days = Math.round((new Date(to.value) - new Date(from.value)) / 864e5) + 1;
            var label = dmy(from.value) + ' – ' + dmy(to.value) + ' · ' + days + ' day' + (days === 1 ? '' : 's');
            $('metaPeriod').textContent = $('formSub').textContent = $('rangeLabel').textContent = label;
            busy(true);
            var q = '?from_date=' + encodeURIComponent(from.value) + '&to_date=' + encodeURIComponent(to.value);
            Promise.all([
                getJson('api/anc_report.php' + q).then(function (j) {
                    data.anc = j.anc || {};
                    Object.keys(data.anc).forEach(function (k) { put($('anc_' + k), data.anc[k], k); });
                }),
                getJson('api/mat_report.php' + q).then(function (j) {
                    data.mat = j;
                    var obs = j.obstetrical || {}, del = j.deliveries || {}, pnc = j.postnatal || {};
                    for (var i = 1; i <= 13; i++) if (obs[i]) { put($('obs_' + i + '_cases'), obs[i].cases); put($('obs_' + i + '_deaths'), obs[i].deaths); }
                    ['b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'c'].forEach(function (k) { put($('obs_' + k), obs[k]); });
                    for (i = 1; i <= 28; i++) put($('del_' + i), del[i]);
                    for (i = 1; i <= 12; i++) if (pnc[i]) { put($('pnc_' + i + '_mother'), pnc[i].mother); put($('pnc_' + i + '_newborn'), pnc[i].newborn); }
                })
            ].map(function (p) { return p.catch(function (e) { msg(e.message); }); })).then(function () {
                busy(false);
                document.querySelectorAll('#sheet td[id]').forEach(function (td) { if (/…/.test(td.textContent)) td.innerHTML = '<span class="na">–</span>'; });
                summary(); counts(); filter();
            });
        }

        function summary() {
            var a = data.anc || {}, d = (data.mat && data.mat.deliveries) || {};
            var anc = num(a[1]), teen = num(a[2]) + num(a[3]) + num(a[4]), del = num(d[1]), live = num(d[16]), lbw = num(d[17]), deaths = num(d[14]), still = num(d[20]) + num(d[21]);
            $('sAnc').textContent = anc; $('sAncSub').textContent = teen ? teen + ' aged under 20' : 'None aged under 20';
            $('sDel').textContent = del; $('sDelSub').textContent = num(d[15]) + ' referred for delivery';
            $('sLive').textContent = live; $('sLiveSub').textContent = lbw + ' under 2500 g · ' + still + ' stillbirth' + (still === 1 ? '' : 's');
            $('sDeath').textContent = deaths; $('sDeathSub').textContent = deaths ? 'Review and notify within 24 h' : 'None in this period';
            $('statDeath').classList.toggle('is-alarm', deaths > 0);
        }
        function counts() {   // number of rows with a figure, on each tab
            document.querySelectorAll('[data-count]').forEach(function (s) {
                var n = document.querySelectorAll('#' + s.dataset.count + ' tbody tr.has-val').length; s.textContent = n ? n : '';
            });
        }

        /* tabs */
        document.querySelectorAll('.hz-tab').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('.hz-tab').forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
                document.querySelectorAll('.hz-pane').forEach(function (p) { p.classList.toggle('hidden', p.id !== b.dataset.tab); });
            });
        });

        /* find + only rows with figures (a search looks in every tab) */
        function filter() {
            var q = $('globalSearch').value.trim().toLowerCase(), only = $('hideZero').checked;
            document.body.classList.toggle('hz-searching', !!q);
            document.querySelectorAll('#sheet tbody tr').forEach(function (tr) {
                if (tr.classList.contains('subhead')) { tr.style.display = ''; return; }
                var ok = (!q || tr.textContent.toLowerCase().indexOf(q) !== -1) && (!only || tr.classList.contains('has-val'));
                tr.style.display = ok ? '' : 'none';
            });
        }
        $('globalSearch').addEventListener('input', filter);
        $('hideZero').addEventListener('change', filter);

        /* period */
        $('periodForm').addEventListener('submit', function (e) { e.preventDefault(); load(); });
        document.querySelectorAll('[data-preset]').forEach(function (b) {
            b.addEventListener('click', function () {
                var d = new Date(), f, t = new Date(d);
                if (b.dataset.preset === 'thismonth') f = new Date(d.getFullYear(), d.getMonth(), 1);
                if (b.dataset.preset === 'lastmonth') { f = new Date(d.getFullYear(), d.getMonth() - 1, 1); t = new Date(d.getFullYear(), d.getMonth(), 0); }
                if (b.dataset.preset === 'last30') { f = new Date(d); f.setDate(d.getDate() - 29); }
                from.value = iso(f); to.value = iso(t); load();
            });
        });

        /* client list for an ANC figure */
        var dlg = $('clientDlg');
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-anc]'); if (!b) return;
            var k = b.dataset.anc, title = $('anc_' + k).previousElementSibling.textContent;
            $('clientDlgTitle').textContent = title; $('clientDlgSub').textContent = dmy(from.value) + ' – ' + dmy(to.value);
            var tb = $('clientTbl').querySelector('tbody'); tb.innerHTML = '<tr><td colspan="5" class="na">Loading…</td></tr>';
            if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
            getJson('api/anc_report_details.php?indicator=' + encodeURIComponent(k) + '&from_date=' + encodeURIComponent(from.value) + '&to_date=' + encodeURIComponent(to.value))
                .then(function (j) {
                    var rows = j.data || [];
                    tb.innerHTML = rows.length ? rows.map(function (c) { return '<tr><td>' + esc(c.patient_id) + '</td><td>' + esc(c.names) + '</td><td>' + esc(c.age) + '</td><td>' + esc(c.phone) + '</td><td>' + esc(c.visit_date) + '</td></tr>'; }).join('')
                        : '<tr><td colspan="5" class="na">No clients found.</td></tr>';
                    $('clientDlgSub').textContent += ' · ' + rows.length + ' client' + (rows.length === 1 ? '' : 's');
                })
                .catch(function (e2) { tb.innerHTML = '<tr><td colspan="5" class="na">' + esc(e2.message) + '</td></tr>'; });
        });
        $('clientDlgClose').addEventListener('click', function () { dlg.close ? dlg.close() : dlg.removeAttribute('open'); });

        /* export / print */
        function xls(name, html) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿<html><head><meta charset="utf-8"></head><body>' + html + '</body></html>'], { type: 'application/vnd.ms-excel' }));
            a.download = name + '.xls'; document.body.appendChild(a); a.click(); a.remove();
        }
        $('btnExcel').addEventListener('click', function () {
            var html = '<h3>ANC &amp; maternity monthly report</h3><p>' + esc(FACILITY) + ' · ' + dmy(from.value) + ' – ' + dmy(to.value) + '</p>';
            document.querySelectorAll('.hz-pane').forEach(function (p) {
                var t = p.querySelector('table').cloneNode(true);
                t.querySelectorAll('button').forEach(function (b) { b.replaceWith(b.textContent); });
                html += '<h4>' + esc(p.dataset.title) + '</h4>' + t.outerHTML;
            });
            xls('ANC_Maternity_' + from.value + '_' + to.value, html);
        });
        $('clientDlgExcel').addEventListener('click', function () { xls('ANC_clients_' + from.value + '_' + to.value, '<h3>' + esc($('clientDlgTitle').textContent) + '</h3>' + $('clientTbl').outerHTML); });
        $('btnPrint').addEventListener('click', function () { window.print(); });

        load();
    })();
    </script>
</body>

</html>
