<!DOCTYPE html>
<html lang="en">
<?php
/* care/hmis-form.php - 28 Nov 2026.
   HMIS form "II. Outpatient Consultations" (A-E) on an A4 sheet, as the HMIS / DHIS2 paper form has it,
   for one month of an OPD queue (?service=1 and the adult services) or the whole facility.
   The figures come from api/report_hmis_opd.php, the same API as the HMIS tab of reports.php:
     A  visits by <5 / 5+ and sex: NC / AC ticked at the visit, otherwise the 30-day rule (cases_form)
     B  outcome of the visit: referred to hospital / counter-referral received
     C  new cases by catchment (zone vital): zone / out of zone (hors zone + hors district)
     D  new cases of priority problems, 5 years and over, M / F (a patient once a month per row)
     E  eye, ear, oral new cases by 0-19 / 20-39 / 40+ and sex */
error_reporting(1 | 0);
session_start();
if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$date = date('Y-m-d');
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/api/hz_clinical.php';

$service = isset($_GET['service']) ? (int) $_GET['service'] : 1;
$hz_adult = hz_is_adult_service($service);
if (!$hz_adult) { $service = 1; $hz_adult = true; }
$hz_svc_name = '';
try {
    $st = $dbh->prepare("SELECT service FROM services WHERE id = ?");
    $st->execute([$service]);
    $hz_svc_name = hz_service_label($service, (string) $st->fetchColumn());
} catch (Throwable $e) {
}
$hz_svc_pretty = $hz_svc_name !== '' ? preg_replace('/\bOpd\b/', 'OPD', ucwords(strtolower($hz_svc_name))) : 'OPD';
$hz_wl = ['title' => $hz_svc_pretty . ' worklist'];
$hz_module = $hz_svc_pretty . ' Module';
$hz_nav_title = 'HMIS form';

$hz_facility = '';
try {
    $fa = $dbh->query("SELECT hc, district FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($fa) {
        $hz_facility = trim((string) $fa['hc']);
        if (!empty($fa['district'])) $hz_facility .= ($hz_facility ? ', ' : '') . trim((string) $fa['district']);
    }
} catch (Throwable $e) {
}
/* Period: a month, or a date range From / To (the range wins when both dates are given) */
$month = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$isDay = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (!$isDay($from) || !$isDay($to)) { $from = $month . '-01'; $to = date('Y-m-t', strtotime($from)); }
if ($from > $to) [$from, $to] = [$to, $from];
$isFullMonth = substr($from, 8) === '01' && $to === date('Y-m-t', strtotime($from));
$month = substr($from, 0, 7);
$periodLabel = $isFullMonth ? date('F Y', strtotime($from))
    : ($from === $to ? date('d M Y', strtotime($from)) : date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)));
$scope = (($_GET['scope'] ?? 'all') === 'svc') ? 'svc' : 'all';   // 28 Nov 2026: whole facility by default
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

/* the form's rows (labels as printed); the counts are filled by the script below from the API */
$D_ROWS = ['Diarrhea diseases' => '', 'Intestinal parasites' => 'B65-B83', 'Snake bite' => '', 'Pneumonia' => '', 'Bronchitis' => '',
    'Acute Respiratory disease acute other' => 'J22, J06.9', 'Malnutrition' => '', 'HIV/AIDS related opportunistic Infection' => '',
    'Gastritis and duodenitis' => '', 'Scabies (Crusted or classic scabies)' => '', 'Tungiasis/ Jigger Disease (amavunja)' => '',
    'Skin Diseases' => '', 'Abscesses' => '', 'Anemia' => '', 'Viral hepatitis B, C Chronic' => '', 'Diseases of Urinary tract system' => '',
    'Bone and Joint Diseases other than fractures' => '', 'Bone and Joint fractures' => '', 'Physical traumas, other than fractures' => '',
    'Sepsis' => '', 'Goitre' => '', 'Gynecological problems' => '', 'Podoconiasis (Imidido)' => ''];
$E_ROWS = [
    'a' => ['Eye diseases', ['Refractive errors', 'Allergic Conjunctivitis', 'Infectious Conjunctivitis', 'Eye problem other']],
    'b' => ['Diseases of the ear', ['Otitis externa, unspecified', 'Disorders of external ear, unspecified', 'Suppurative otitis media, unspecified', 'Hearing impairment/Deafness', 'Other ear diseases']],
    'c' => ['Oral and dental problems', ['Dental caries', 'Periodontal disease', 'Other Teeth and oro-buccal cavity diseases']],
];
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/hearts.css?v=127">
    <title>HMIS form - <?= $h($hz_svc_pretty) ?></title>
    <style>
    /* A4 sheet: 210 x 297 mm, 10 mm margins - the same page on screen and on paper */
    .hf-bar{display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap;margin:0 0 12px}
    .hf-bar label{display:flex;flex-direction:column;gap:3px;font-size:11px;font-weight:600;color:#64748b;margin:0}
    .hf-bar input,.hf-bar select{height:34px;border:1px solid #d6dbe3;border-radius:8px;padding:0 8px;font-size:13px;color:#111;background:#fff}
    .hf-bar .hf-r{margin-left:auto;display:flex;gap:8px}
    .hf-status{font-size:12px;color:#64748b;align-self:center}
    .hf-desk{background:#e9edf2;padding:18px 0;display:flex;justify-content:center;overflow-x:auto;border-radius:10px}
    .hf-sheet{box-sizing:border-box;width:210mm;min-height:297mm;padding:10mm;background:#fff;box-shadow:0 2px 10px rgba(15,23,42,.18);color:#111;font-family:Arial,Helvetica,sans-serif}
    .hf-head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #111;padding-bottom:4px;margin-bottom:8px}
    .hf-head h2{font-size:14px;margin:0;font-weight:700}
    .hf-head .meta{font-size:10.5px;text-align:right;line-height:1.35}
    .hf-sheet table{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 7px}
    .hf-sheet th,.hf-sheet td{border:1px solid #9aa3ae;padding:2.5px 4px;font-size:10px;line-height:1.25;vertical-align:middle}
    .hf-sheet th{background:#eef1f5;font-weight:700;text-align:center}
    .hf-sheet th.l,.hf-sheet td.l{text-align:left}
    .hf-sheet th.t{background:#fff;color:#1f3b63;text-align:left;font-size:10.5px}
    .hf-sheet td.n{text-align:center;font-variant-numeric:tabular-nums}
    .hf-sheet td.n.zero{color:#8a94a3}
    .hf-sheet td.g{background:#d9d9d9}
    .hf-sheet td.c{text-align:center}
    .hf-sheet tr.sub td{font-weight:700;color:#1f3b63}
    .hf-two{display:grid;grid-template-columns:1fr 1.45fr;gap:8px}
    .hf-two table{margin:0 0 7px}
    .hf-note{margin-top:4px;color:#555;font-size:8.5px;line-height:1.35}
    @media print{
      @page{size:A4 portrait;margin:10mm}
      .hz-sidebar,.hz-topbar,.hf-bar,.hz-rp-h1{display:none !important}
      .hz-body,.hz-app,.hz-main,.hz-content{background:#fff !important;margin:0 !important;padding:0 !important;display:block !important}
      .hf-desk{display:block;background:none;padding:0;border-radius:0;overflow:visible}
      .hf-sheet{width:auto;min-height:0;padding:0;box-shadow:none}
      .hf-sheet table{break-inside:auto}
      .hf-sheet tr{break-inside:avoid;page-break-inside:avoid}
      .hf-sheet th,.hf-sheet td{padding:2px 4px}
      .hf-sheet th,.hf-sheet td.g{-webkit-print-color-adjust:exact;print-color-adjust:exact}
    }
    </style>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <div class="hz-main">
            <?php require_once __DIR__ . '/sections/navbar.php'; ?>
            <div class="hz-content hz-rp">
                <h1 class="hz-rp-h1">HMIS form</h1>
                <form class="hf-bar" method="get" action="hmis-form.php">
                    <input type="hidden" name="service" value="<?= (int) $service ?>">
                    <label>Reporting month<input type="month" id="hfMonth" value="<?= $isFullMonth ? $h($month) : '' ?>" max="<?= date('Y-m') ?>"></label>
                    <label>From<input type="date" id="hfFrom" name="from" value="<?= $h($from) ?>" required></label>
                    <label>To<input type="date" id="hfTo" name="to" value="<?= $h($to) ?>" required></label>
                    <label>Where<select name="scope">
                        <option value="all"<?= $scope === 'all' ? ' selected' : '' ?>>Whole facility</option>
                        <option value="svc"<?= $scope === 'svc' ? ' selected' : '' ?>><?= $h($hz_svc_pretty) ?> queue</option>
                    </select></label>
                    <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-play"></i> Run report</button>
                    <span class="hf-status" id="hfStatus">Loading…</span>
                    <span class="hf-r"><button type="button" class="hz-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button></span>
                </form>

                <div class="hf-desk">
                <div class="hf-sheet">
                    <div class="hf-head">
                        <h2>II. Outpatient Consultations</h2>
                        <div class="meta"><?= $hz_facility !== '' ? '<b>' . $h($hz_facility) . '</b><br>' : '' ?>
                            <?= $h($scope === 'all' ? 'Whole facility' : $hz_svc_pretty . ' queue') ?> · Period: <b><?= $h($periodLabel) ?></b></div>
                    </div>

                    <!-- A -->
                    <table style="width:66%">
                        <tr><th class="t" colspan="5">A) Outpatient Morbidity summary table</th></tr>
                        <tr><th class="l" rowspan="2" style="width:40%">Outpatient visits</th><th colspan="2">Under 5 years</th><th colspan="2">5years and above</th></tr>
                        <tr><th>M</th><th>F</th><th>M</th><th>F</th></tr>
                        <tr><td class="l">1.New cases</td><td class="n" data-k="nc.u5_m"></td><td class="n" data-k="nc.u5_f"></td><td class="n" data-k="nc.o5_m"></td><td class="n" data-k="nc.o5_f"></td></tr>
                        <tr><td class="l">2.Old cases</td><td class="n" data-k="ac.u5_m"></td><td class="n" data-k="ac.u5_f"></td><td class="n" data-k="ac.o5_m"></td><td class="n" data-k="ac.o5_f"></td></tr>
                        <tr><td class="l">Person with disabilities</td><td class="n" colspan="4" data-k="disab"></td></tr>
                    </table>

                    <!-- B / C -->
                    <div class="hf-two">
                        <table>
                            <colgroup><col><col style="width:22%"></colgroup>
                            <tr><th class="t">B) Referrals</th><th>TOTAL</th></tr>
                            <tr><td class="l">1.Referred to Hospital</td><td class="n" data-k="ref"></td></tr>
                            <tr><td class="l">2. Counter referrals received</td><td class="n" data-k="counter"></td></tr>
                        </table>
                        <table>
                            <colgroup><col><col style="width:16%"></colgroup>
                            <tr><th class="t">C) Origin of outpatients</th><th>TOTAL</th></tr>
                            <tr><td class="l">1. New cases from the catchment area (zone)</td><td class="n" data-k="zone"></td></tr>
                            <tr><td class="l">2. New cases from out of the catchment area (hors zone)</td><td class="n" data-k="hors"></td></tr>
                        </table>
                    </div>

                    <!-- D -->
                    <table>
                        <colgroup><col style="width:7%"><col><col style="width:16%"><col style="width:8%"><col style="width:8%"></colgroup>
                        <tr><th class="t" colspan="3">D) New cases of priority health problems in OPD (not including &lt;5 years)</th><th colspan="2">5 years and above</th></tr>
                        <tr><th>#</th><th>Diagnosis</th><th>ICD-10</th><th>M</th><th>F</th></tr>
<?php $i = 0; foreach ($D_ROWS as $label => $icd): $i++; ?>
                        <tr><td class="c"><?= $i ?></td><td class="l"><?= $h($label) ?></td><td class="c"><?= $h($icd) ?></td>
                            <?php if ($i === 22): ?><td class="g"></td><?php else: ?><td class="n" data-k="d.<?= $i ?>.m"></td><?php endif; ?><td class="n" data-k="d.<?= $i ?>.f"></td></tr>
<?php endforeach; ?>
                    </table>

                    <!-- E -->
                    <table>
                        <colgroup><col style="width:5%"><col><col style="width:9%"><col style="width:6.5%"><col style="width:6.5%"><col style="width:6.5%"><col style="width:6.5%"><col style="width:6.5%"><col style="width:6.5%"></colgroup>
                        <tr><th class="t" colspan="3">E) Eye, oral and ear diseases</th><th colspan="6">New Cases</th></tr>
                        <tr><th colspan="2"></th><th>Code</th><th colspan="2">0-19 yrs</th><th colspan="2">20-39 yrs</th><th colspan="2">40+ yrs</th></tr>
<?php foreach ($E_ROWS as $k => [$title, $rows]): ?>
                        <tr class="sub"><td class="c"><?= $k ?>.</td><td class="l"><?= $h($title) ?></td>
                            <?php if ($k === 'a'): ?><td class="c"><b>ICD-11</b></td><td class="c"><b>M</b></td><td class="c"><b>F</b></td><td class="c"><b>M</b></td><td class="c"><b>F</b></td><td class="c"><b>M</b></td><td class="c"><b>F</b></td>
                            <?php else: ?><td colspan="7"></td><?php endif; ?></tr>
<?php foreach ($rows as $n => $label): ?>
                        <tr><td class="c"><?= $n + 1 ?></td><td class="l"><?= $h($label) ?></td><td></td>
                            <?php foreach (['b1_m', 'b1_f', 'b2_m', 'b2_f', 'b3_m', 'b3_f'] as $b): ?><td class="n" data-k="e.<?= $k ?>.<?= $n + 1 ?>.<?= $b ?>"></td><?php endforeach; ?></tr>
<?php endforeach; endforeach; ?>
                    </table>

                    <div class="hf-note">Source: <?= $h($scope === 'all' ? 'consultation visits of the facility (ANC, family planning and maternity visits left out)' : 'visits in the ' . $hz_svc_pretty . ' queue') ?> of the period (one patient, one day), not deleted.
                        A: new / old case as ticked at the visit, otherwise old if the patient had a visit in the 30 days before; age on the visit day. B: outcome Referred, or a referral recorded in the transfer module; counter-referral = outcome C. C: catchment recorded at triage, otherwise the patient's catchment on file.
                        D, E: new cases of the diagnoses of each row, a patient counted once per row in the period. Printed by <?= $h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?>.</div>
                </div>
                </div>
            </div>
        </div>
    </div>

<script>
(function () {
    var q = new URLSearchParams({ month: <?= json_encode($month) ?>, from: <?= json_encode($from) ?>, to: <?= json_encode($to) ?>, scope: <?= json_encode($scope) ?>, service: <?= (int) $service ?> });
    var status = document.getElementById('hfStatus');
    /* a month fills From / To with its first and last day; dates that are not a whole month empty the month */
    var m = document.getElementById('hfMonth'), f = document.getElementById('hfFrom'), t = document.getElementById('hfTo');
    var last = function (y, mo) { return String(new Date(+y, +mo, 0).getDate()).padStart(2, '0'); };
    m.addEventListener('change', function () {
        if (!/^\d{4}-\d{2}$/.test(m.value)) return;
        var p = m.value.split('-');
        f.value = m.value + '-01';
        t.value = m.value + '-' + last(p[0], p[1]);
    });
    function syncMonth() {
        var p = (f.value || '').split('-');
        m.value = (p.length === 3 && p[2] === '01' && t.value === p[0] + '-' + p[1] + '-' + last(p[0], p[1])) ? p[0] + '-' + p[1] : '';
    }
    f.addEventListener('change', syncMonth);
    t.addEventListener('change', syncMonth);
    function put(k, v) {
        var td = document.querySelector('[data-k="' + k + '"]');
        if (!td) return;
        v = (v === null || v === undefined || isNaN(v)) ? 0 : +v;
        td.textContent = v;
        td.classList.toggle('zero', v === 0);
    }
    fetch('api/report_hmis_opd.php?' + q.toString(), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Report failed');
            var cf = d.cases_form || {};
            ['nc', 'ac'].forEach(function (c) {
                ['u5_m', 'u5_f', 'o5_m', 'o5_f'].forEach(function (b) { put(c + '.' + b, (cf[c] || {})[b]); });
            });
            var ds = d.disability || {};
            put('disab', (ds.u5_m || 0) + (ds.u5_f || 0) + (ds.o5_m || 0) + (ds.o5_f || 0));
            put('ref', (d.referrals || {}).referred);
            put('counter', (d.referrals || {}).counter);
            var o = (d.origin || {}).nc_form || {};
            put('zone', o.zone);
            put('hors', (o.hors_zone || 0) + (o.hors_district || 0));
            (d.e_rows || []).forEach(function (r) { put('d.' + r.n + '.m', r.m); put('d.' + r.n + '.f', r.f); });
            (d.f_rows || []).forEach(function (r) {
                Object.keys(r.cells || {}).forEach(function (b) { put('e.' + r.k + '.' + r.n + '.' + b, r.cells[b]); });
            });
            var v = d.visits || {};
            var total = (v.u5_m || 0) + (v.u5_f || 0) + (v.o5_m || 0) + (v.o5_f || 0) + (v.unknown || 0);
            status.textContent = total + ' visits' + (v.unknown ? ' (' + v.unknown + ' with no age or sex, not counted in A)' : '');
        })
        .catch(function (e) { status.textContent = 'Could not load the figures: ' + e.message; });
})();
</script>
</body>
</html>
