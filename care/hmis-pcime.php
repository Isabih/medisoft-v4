<!DOCTYPE html>
<html lang="en">
<?php
/* care/hmis-pcime.php - 28 Nov 2026.
   HMIS form "III. Integrated Management of Childhood Illnesses for children under 5" (A-I) on an A4 sheet,
   as the HMIS / DHIS2 paper form has it. Same criteria as the OPD form (care/hmis-form.php): whole facility by
   default (consultation services only), From / To dates, ticks OR diagnoses, referral from every record.
   Figures: api/report_hmis.php?form=1 (age at the visit: <7 days / 7 days - <2 months / 2-59 months). */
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

$service = 7;
$hz_adult = false;
$hz_wl = ['title' => 'IMCI worklist'];
$hz_module = 'PCIME Module';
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
$scope = (($_GET['scope'] ?? 'all') === 'svc') ? 'svc' : 'all';
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

/* the form's lines as printed; grey = not reported on the paper form (per column y / r / w) */
$TOP = ['A' => 'A) Children received in IMCI services', 'B' => 'B) Children who had general danger signs', 'C' => 'C) Children consulted for fever',
    'D' => 'D) Children consulted for Cough or difficult breathing', 'E' => 'E) Children consulted for Diarrhea diseases',
    'F' => 'F)  Children consulted for ear problems', 'G' => 'G) Children with danger sign referred to Hospital'];
$DIAG = [1 => 'Bacterial infection or severe disease', 2 => 'Pneumonia', 3 => 'Other respiratory diseases', 4 => 'Diarrhea with severe dehydration',
    5 => 'Diarrhea with some dehydration', 6 => 'Very severe Febrile disease', 7 => 'Severe anemia', 8 => 'Acute malnutrition',
    9 => 'Skin Infections (all forms)', 10 => 'Intestinal parasites', 11 => 'Eye problems', 12 => 'Urinary tract infection', 13 => 'Tonsillitis(angine)'];
$GREY = ['H2' => 'yr', 'H3' => 'yr', 'H4' => 'yr', 'H5' => 'yr', 'H6' => 'yr', 'H7' => 'yr', 'H10' => 'y'];
$TREAT = [1 => 'U5s treated who received amoxicillin for Pneumonia', 2 => 'U5s treated who received ORS and Zinc for Diarrhea', 3 => 'Children given pre -referral treatment'];
$cells = function (string $k) use ($GREY) {
    $o = '';
    foreach (['y', 'r', 'w'] as $c) {
        $o .= (isset($GREY[$k]) && strpos($GREY[$k], $c) !== false) ? '<td class="g"></td>' : '<td class="n" data-k="' . $k . '.' . $c . '"></td>';
    }
    return $o;
};
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/hearts.css?v=127">
    <title>HMIS form - PCIME</title>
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
    .hf-head h2{font-size:13.5px;margin:0;font-weight:700}
    .hf-head .meta{font-size:10.5px;text-align:right;line-height:1.35}
    .hf-sheet table{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 7px}
    .hf-sheet th,.hf-sheet td{border:1px solid #9aa3ae;padding:5px 5px;font-size:10.5px;line-height:1.25;vertical-align:middle}
    .hf-sheet th{background:#eef1f5;font-weight:700;text-align:center}
    .hf-sheet th.t{background:#fff;color:#1f3b63;text-align:left;font-size:11px}
    .hf-sheet td.l{text-align:left}
    .hf-sheet td.n{text-align:center;font-variant-numeric:tabular-nums}
    .hf-sheet td.n.zero{color:#8a94a3}
    .hf-sheet td.g{background:#d9d9d9}
    .hf-sheet td.c{text-align:center}
    .hf-sheet tr.sec td{font-weight:700}
    .hf-note{margin-top:4px;color:#555;font-size:8.5px;line-height:1.35}
    @media print{
      @page{size:A4 portrait;margin:10mm}
      .hz-sidebar,.hz-topbar,.hf-bar,.hz-rp-h1{display:none !important}
      .hz-body,.hz-app,.hz-main,.hz-content{background:#fff !important;margin:0 !important;padding:0 !important;display:block !important}
      .hf-desk{display:block;background:none;padding:0;border-radius:0;overflow:visible}
      .hf-sheet{width:auto;min-height:0;padding:0;box-shadow:none}
      .hf-sheet tr{break-inside:avoid;page-break-inside:avoid}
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
                <form class="hf-bar" method="get" action="hmis-pcime.php">
                    <label>Reporting month<input type="month" id="hfMonth" value="<?= $isFullMonth ? $h($month) : '' ?>" max="<?= date('Y-m') ?>"></label>
                    <label>From<input type="date" id="hfFrom" name="from" value="<?= $h($from) ?>" required></label>
                    <label>To<input type="date" id="hfTo" name="to" value="<?= $h($to) ?>" required></label>
                    <label>Where<select name="scope">
                        <option value="all"<?= $scope === 'all' ? ' selected' : '' ?>>Whole facility</option>
                        <option value="svc"<?= $scope === 'svc' ? ' selected' : '' ?>>PCIME queue</option>
                    </select></label>
                    <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-play"></i> Run report</button>
                    <span class="hf-status" id="hfStatus">Loading…</span>
                    <span class="hf-r"><button type="button" class="hz-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button></span>
                </form>

                <div class="hf-desk">
                <div class="hf-sheet">
                    <div class="hf-head">
                        <h2>III. Integrated Management of Childhood Illnesses for children under 5</h2>
                        <div class="meta"><?= $hz_facility !== '' ? '<b>' . $h($hz_facility) . '</b><br>' : '' ?>
                            <?= $h($scope === 'all' ? 'Whole facility' : 'PCIME queue') ?> · Period: <b><?= $h($periodLabel) ?></b></div>
                    </div>
                    <table>
                        <colgroup><col style="width:7%"><col><col style="width:13%"><col style="width:17%"><col style="width:15%"></colgroup>
                        <tr><th class="t" colspan="2">III. Integrated Management of Childhood Illnesses for children under 5</th><th>&lt;7 days</th><th>7 days - &lt; 2 months</th><th>&ge; 2-59 months</th></tr>
<?php foreach ($TOP as $k => $label): ?>
                        <tr><td class="l" colspan="2"><?= $h($label) ?></td><?= $cells($k) ?></tr>
<?php endforeach; ?>
                        <tr class="sec"><td class="l" colspan="5">H) Diagnoses</td></tr>
<?php foreach ($DIAG as $n => $label): ?>
                        <tr><td class="c"><?= $n ?></td><td class="l"><?= $h($label) ?></td><?= $cells('H' . $n) ?></tr>
<?php endforeach; ?>
                        <tr class="sec"><td class="l" colspan="5">I)Treatment/<i>traitement</i></td></tr>
<?php foreach ($TREAT as $n => $label): ?>
                        <tr><td class="c"><?= $n ?></td><td class="l"><?= $h($label) ?></td><?= $cells('I' . $n) ?></tr>
<?php endforeach; ?>
                    </table>
                    <div class="hf-note">Source: <?= $h($scope === 'all' ? 'under-5 consultation visits of the facility (ANC, family planning and maternity visits left out)' : 'visits in the PCIME queue') ?> of the period (one child, one day), not deleted; age on the visit day.
                        A line counts a visit when the IMCI assessment ticked it or a diagnosis of the same group was recorded that day; fever also from temperature &ge; 37.5&deg;C.
                        Referred = IMCI outcome referred, visit outcome Referred, or a referral in the transfer module. Treatment = the medicine on the visit's orders.
                        Printed by <?= $h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?>.</div>
                </div>
                </div>
            </div>
        </div>
    </div>

<script>
(function () {
    var q = new URLSearchParams({ form: '1', date_from: <?= json_encode($from) ?>, date_to: <?= json_encode($to) ?>, scope: <?= json_encode($scope) ?> });
    var status = document.getElementById('hfStatus');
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
        v = (v === null || v === undefined || v === 'na' || isNaN(v)) ? 0 : +v;
        td.textContent = v;
        td.classList.toggle('zero', v === 0);
    }
    fetch('api/report_hmis.php?' + q.toString(), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Report failed');
            (d.rows || []).forEach(function (r) {
                if (!r.cells) return;
                ['y', 'r', 'w'].forEach(function (c) { put(r.k + '.' + c, r.cells[c]); });
            });
            var v = d.visits || {};
            status.textContent = ((v.y || 0) + (v.r || 0) + (v.w || 0)) + ' visits of children under 5' + (d.visits_no_age ? ' (' + d.visits_no_age + ' with no date of birth or 5 years and over left out)' : '');
        })
        .catch(function (e) { status.textContent = 'Could not load the figures: ' + e.message; });
})();
</script>
</body>
</html>
