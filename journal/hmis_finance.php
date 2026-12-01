<?php
/* journal/hmis_finance.php - 28 Nov 2026.
   HMIS form "XXIV. Finances" (A-G) on an A4 sheet, for the cashier reports (journalx.php > Audit).
   Same criteria as the OPD HMIS form: a month or From / To dates, whole facility by default (or one service),
   real Medisoft data only, A4 portrait print.

   Filled from the billing of the period (orders: quantity x unit price, deleted lines left out) and its receipts:
     the line's group      med + consommable = medicines and supplies; consultation; laboratoire; hospitalisation;
                           ambulance (act type ambulance); soins: delivery acts (delivery, labour monitoring,
                           perineal tear, newborn, post-partum) = deliveries, the other acts = treatment (soins)
     who pays              private patient, or a line the insurance does not cover (insured = 0), with a receipt -> A (cash)
                           Mutuelle (MUSA / CBHI): ticket moderateur (TM) = 14.1, insurer share -> 14.2 care / 14.3 medication
                           other insurers (RSSB, MMI, FARG, prisoner ...): patient % = 15.1, insurer share -> 15.2 / 15.3
     credits (f)           what the insurers owe for the period = 14.2 + 14.3 + 15.2 + 15.3
   Not recorded in Medisoft (expenditures, government / partner contributions, PBF, bank and cash balances,
   debts): left as boxes to type in; they are kept in this browser for the period and added into the totals. */
session_start();
if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
include __DIR__ . '/../link.php';   // $dbh (PDO)
$v = '20261128a';
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

/* period */
$month = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$isDay = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (!$isDay($from) || !$isDay($to)) { $from = $month . '-01'; $to = date('Y-m-t', strtotime($from)); }
if ($from > $to) [$from, $to] = [$to, $from];
$next = date('Y-m-d', strtotime($to . ' +1 day'));
$isFullMonth = substr($from, 8) === '01' && $to === date('Y-m-t', strtotime($from));
$month = substr($from, 0, 7);
$periodLabel = $isFullMonth ? date('F Y', strtotime($from))
    : ($from === $to ? date('d M Y', strtotime($from)) : date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)));
$service = (int) ($_GET['service'] ?? 0);   // 0 = whole facility

$services = [];
$facility = '';
try {
    foreach ($dbh->query("SELECT id, service FROM services ORDER BY service") as $r) $services[(int) $r['id']] = (string) $r['service'];
    $fa = $dbh->query("SELECT hc, district FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($fa) $facility = trim((string) $fa['hc']) . (!empty($fa['district']) ? ', ' . trim((string) $fa['district']) : '');
} catch (Throwable $e) {
}
if ($service && !isset($services[$service])) $service = 0;

/* figures - 28 Nov 2026 (rebuilt): cash = what the cashier really collected, with the cashier's own rules
   (journal "Paid items" / PaidItemReportModel): a billed line with an active receipt (receipts.active not 0 / 2,
   not deleted), for a private patient (insurance PRIVE) or a line the insurance does not cover (insured = 0);
   a Mutuelle patient pays 1/10 of the ambulance; patients with a debt record in the period (dettes2) are counted
   through the debt record, not through their lines. Insurer shares are what is invoiced to the insurer. */
$A = ['med' => 0.0, 'cons' => 0.0, 'deliv' => 0.0, 'soins' => 0.0, 'hosp' => 0.0, 'lab' => 0.0, 'amb' => 0.0, 'other' => 0.0];
$C = ['copay' => 0.0, 'care' => 0.0, 'med' => 0.0];
$D = ['copay' => 0.0, 'care' => 0.0, 'med' => 0.0];
$owedByPatients = 0.0;   // billed to patients, no receipt yet
$debtNew = 0.0; $debtPaid = 0.0;
$lines = 0;
$error = '';
try {
    $debtClients = [];
    try {
        $dq = $dbh->prepare("SELECT client_id, SUM(paid) AS paid, SUM(reste) AS reste FROM dettes2 WHERE date BETWEEN :f AND :t GROUP BY client_id");
        $dq->execute([':f' => $from, ':t' => $to]);
        while ($r = $dq->fetch(PDO::FETCH_ASSOC)) {
            $debtClients[(int) $r['client_id']] = true;
            $debtPaid += (float) $r['paid'];
            $debtNew += (float) $r['reste'];
        }
    } catch (Throwable $e) { /* no debt table */ }

    $sql = "SELECT o.client_id, o.type, o.item, o.insured, a.act, a.type AS act_type, p.insurance_id AS ipid,
                   UPPER(TRIM(COALESCE(i.insurance, ''))) AS ins, COALESCE(ip.percentage, 0) AS pct,
                   (pd.order_id IS NOT NULL) AS paid,
                   SUM(o.quantity * o.unityp) AS amount, COUNT(*) AS n
              FROM orders o
              LEFT JOIN acts a ON a.act_id = o.item AND o.type NOT IN ('med', 'consommable', 'TM')
              LEFT JOIN patients p ON p.patient_id = o.client_id
              LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
              LEFT JOIN insurances i ON i.id = ip.insu_id
              LEFT JOIN (SELECT DISTINCT order_id FROM receipts
                          WHERE receipt_date >= :rf AND active NOT IN (0, 2) AND (deleted IS NULL OR deleted = 0)) pd ON pd.order_id = o.order_id
             WHERE o.date >= :f AND o.date < :n AND (o.deleted IS NULL OR o.deleted = 0) AND o.type <> 'debts'"
         . ($service ? " AND o.service = :s" : "") . "
             GROUP BY o.client_id, o.type, o.item, o.insured, ipid, ins, pct, paid";
    $args = [':rf' => $from, ':f' => $from, ':n' => $next];
    if ($service) $args[':s'] = $service;
    $st = $dbh->prepare($sql);
    $st->execute($args);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $amt = (float) $r['amount'];
        $lines += (int) $r['n'];
        if ($amt == 0.0) continue;
        $type = strtolower(trim((string) $r['type']));
        $act = (string) $r['act'];
        $ins = (string) $r['ins'];
        $paid = (int) $r['paid'] === 1;
        $debtor = isset($debtClients[(int) $r['client_id']]);
        $mutuelle = in_array($ins, ['MUSA', 'CBHI', 'MUTUELLE', 'MUTUELLE DE SANTE'], true);
        $private = (int) $r['ipid'] === 62 || $ins === '' || $ins === 'PRIVE' || $ins === 'PRIVATE';

        if ($type === 'med' || $type === 'consommable' || $type === 'medicament') $grp = 'med';
        elseif ($type === 'consultation') $grp = 'cons';
        elseif ($type === 'laboratoire' || $type === 'labo') $grp = 'lab';
        elseif ($type === 'hospitalisation') $grp = 'hosp';
        elseif ($type === 'ambulance' || strtolower((string) $r['act_type']) === 'ambulance' || preg_match('/ambulan/i', $act)) $grp = 'amb';
        elseif ($type === 'soins') $grp = preg_match('/deliver|accouch|labou?r monitoring|perineal|newborn|post ?partum|c(a)?esar/i', $act) ? 'deliv' : 'soins';
        elseif ($type === 'tm') $grp = 'tm';
        else $grp = 'other';
        $kind = $grp === 'med' ? 'med' : 'care';

        if ($private || (int) $r['insured'] !== 1 || $grp === 'tm') {      // the patient pays this line at the cashier
            $part = ($mutuelle && $grp === 'amb') ? $amt / 10 : $amt;      // Mutuelle: 10 % of the ambulance
            if ($mutuelle && $grp === 'amb') $C['care'] += $amt - $part;
            if ($debtor) continue;                                         // counted through the debt record
            if (!$paid) { $owedByPatients += $part; continue; }
            if ($grp === 'tm') { if ($mutuelle) $C['copay'] += $part; elseif ($private) $A['other'] += $part; else $D['copay'] += $part; }
            else $A[$grp] += $part;
            continue;
        }
        $pct = (int) $r['pct'];
        $pct = ($pct > 0 && $pct < 100) ? $pct : 0;            // 100 % (prisoners) = the payer covers it all
        $share = $amt * (100 - $pct) / 100;                     // invoiced to the insurer
        $copay = $amt - $share;                                 // the patient's %, collected with the receipt
        if ($mutuelle) $C[$kind] += $share; else $D[$kind] += $share;
        if ($copay > 0 && !$debtor) {
            if ($paid) { if ($mutuelle) $C['copay'] += $copay; else $D['copay'] += $copay; }
            else $owedByPatients += $copay;
        }
    }
    $A['other'] += $debtPaid;                                   // debts paid in the period
} catch (Throwable $e) {
    $error = 'Could not read the billing lines: ' . $e->getMessage();
}
$credits = $C['care'] + $C['med'] + $D['care'] + $D['med'] + $owedByPatients + $debtNew;
$money = fn($x) => number_format(round((float) $x), 0, '.', ',');

/* a typed box (not recorded in Medisoft) */
$box = fn($k) => '<td class="n in"><input type="text" inputmode="decimal" data-in="' . $k . '" aria-label="' . $k . '"></td>';
$val = fn($k, $x) => '<td class="n" data-v="' . $k . '" data-amt="' . round((float) $x) . '">' . $money($x) . '</td>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HMIS Finances · Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<link rel="stylesheet" href="../assets/ui/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/ui/css/reports.css?v=<?= $v ?>">
<style>
  .hf-bar{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 12px}
  .hf-bar label{display:flex;flex-direction:column;gap:3px;font-size:11px;font-weight:600;color:var(--muted,#64748b);margin:0}
  .hf-bar input,.hf-bar select{height:32px;border:1px solid var(--border,#d6dbe3);border-radius:6px;padding:0 8px;font-size:12px;background:#fff;color:#111}
  .hf-bar .hf-r{margin-left:auto;display:flex;gap:8px;align-items:center}
  .hf-status{font-size:12px;color:var(--muted,#64748b);align-self:center}
  .hf-desk{background:#e9edf2;padding:18px 0;display:flex;justify-content:center;overflow-x:auto;border-radius:10px}
  .hf-sheet{box-sizing:border-box;width:210mm;min-height:297mm;padding:9mm;background:#fff;box-shadow:0 2px 10px rgba(15,23,42,.18);color:#111;font-family:Arial,Helvetica,sans-serif}
  .hf-head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #111;padding-bottom:4px;margin-bottom:6px}
  .hf-head h2{font-size:14px;margin:0;font-weight:700}
  .hf-head .meta{font-size:10px;text-align:right;line-height:1.35}
  .hf-sheet table{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 6px}
  .hf-sheet th,.hf-sheet td{border:1px solid #9aa3ae;padding:2px 4px;font-size:9px;line-height:1.2;vertical-align:middle}
  .hf-sheet th{background:#eef1f5;font-weight:700;text-align:center;color:#1f3b63}
  .hf-sheet td.l{text-align:left}
  .hf-sheet td.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
  .hf-sheet td.in{padding:0;background:#fffdf3}
  .hf-sheet td.in input{width:100%;border:0;background:transparent;text-align:right;font:inherit;padding:2px 4px;height:16px}
  .hf-sheet td.in input:focus{outline:1px solid #2563eb;background:#fff}
  .hf-sheet tr.tot td{font-weight:700;background:#f6f8fb}
  .hf-sheet .sp td{border:0;height:3px;padding:0}
  .hf-note{margin-top:3px;color:#555;font-size:8px;line-height:1.35}
  .hf-err{color:#b91c1c;font-size:12px;margin:0 0 8px}
  @media print{
    @page{size:A4 portrait;margin:8mm}
    body{background:#fff}
    .hf-bar,.standalone-only,.hf-err{display:none !important}
    .hf-desk{display:block;background:none;padding:0;overflow:visible}
    .hf-sheet{width:auto;min-height:0;padding:0;box-shadow:none}
    .hf-sheet tr{break-inside:avoid}
    .hf-sheet td.in{background:none}
    .hf-sheet th,.hf-sheet tr.tot td{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  }
</style>
</head>
<body>
<div class="standalone-only"><h1>HMIS Finances</h1></div>

<form class="hf-bar" method="get" action="hmis_finance.php">
  <label>Reporting month<input type="month" id="hfMonth" value="<?= $isFullMonth ? $h($month) : '' ?>" max="<?= date('Y-m') ?>"></label>
  <label>From<input type="date" id="hfFrom" name="from" value="<?= $h($from) ?>" required></label>
  <label>To<input type="date" id="hfTo" name="to" value="<?= $h($to) ?>" required></label>
  <label>Where<select name="service">
    <option value="0"<?= $service === 0 ? ' selected' : '' ?>>Whole facility</option>
<?php foreach ($services as $id => $name): ?>
    <option value="<?= $id ?>"<?= $service === $id ? ' selected' : '' ?>><?= $h($name) ?></option>
<?php endforeach; ?>
  </select></label>
  <button type="submit" class="btn btn-primary">Run report</button>
  <span class="hf-status"><?= number_format($lines) ?> billed lines in the period</span>
  <span class="hf-r"><button type="button" class="btn" id="hfClear" title="Empty the boxes you typed for this period">Clear typed amounts</button><button type="button" class="btn" onclick="window.print()">Print</button></span>
</form>
<?php if ($error !== ''): ?><p class="hf-err"><?= $h($error) ?></p><?php endif; ?>

<div class="hf-desk">
<div class="hf-sheet">
  <div class="hf-head">
    <h2>XXIV. Finances</h2>
    <div class="meta"><?= $facility !== '' ? '<b>' . $h($facility) . '</b><br>' : '' ?><?= $h($service ? $services[$service] : 'Whole facility') ?> · Period: <b><?= $h($periodLabel) ?></b> · Amounts in RWF</div>
  </div>

  <!-- A / B -->
  <table>
    <colgroup><col style="width:33%"><col style="width:14%"><col style="width:39%"><col style="width:14%"></colgroup>
    <tr><th colspan="2">A) Receipts (from all sources)</th><th colspan="2">B) Expenditures</th></tr>
    <tr><th>Description</th><th>Total Amount</th><th>Description</th><th>Total Amount</th></tr>
<?php
$aRows = [
    ['1. Sale of medicines and supplies', $val('a1', $A['med'])],
    ['2. Curative consultation (OPD)', $val('a2', $A['cons'])],
    ['3. Deliveries', $val('a3', $A['deliv'])],
    ['4. Treatment (Soins)', $val('a4', $A['soins'])],
    ['5. Hopitalization', $val('a5', $A['hosp'])],
    ['6. Laboratory', $val('a6', $A['lab'])],
    ['7. Transport of patients (Ambulance)', $val('a7', $A['amb'])],
    ['8. Government subsidies', $box('a8')],
    ['9. Contributions from Partners (External)', '<td class="n" data-sum="a9">0</td>'],
    ['9.1 Contributions from Belgium Government', $box('a91')],
    ['9.2 Contributions from US Government', $box('a92')],
    ['9.3 Contributions from GAVI', $box('a93')],
    ['9.4.1 Contributions from Global Fund-RBF HIV', $box('a941')],
    ['9.4.2 Contributions from Global Fund-RBF TB', $box('a942')],
    ['9.4.3 Contributions from Global Fund-RBF Malaria', $box('a943')],
    ['9.5 Contributions from United Kingdom', $box('a95')],
    ['9.6 Contributions from UN Agencies', $box('a96')],
    ['9.7 Contributions from other Partners', $box('a97')],
    ['10 Performance Based Financing', $box('a10')],
    ['11 Other receipts', '<td class="n" data-v="a11" data-amt="' . round($A['other']) . '" data-plus="a11x">' . $money($A['other']) . '</td>'],
];
$bRows = ['1. Purchase of medicines, medical materials', '2. Salaries, social security, professional taxes, personnel payments', '3. Employee bonuses',
    '4. Attendance fees, periderm and Travel expenses', '5. Nutritional rehabilitation', '6. Fuel, motor oil and car rental', '7. Communication (Telephone, Internet…)',
    '8. Water and electricity', '9. Maintenance and repair of medical equipment', '10. Maintenance and repair of non-medical equipment',
    '11. Maintenance and repair of vehicles & Motorcycles', '12. Maintenance and repair of infrastructure', '13. Maintenance/cleaning supplies', '14. Car insurance',
    '15. Social supports', '16. Repayment of loan by the health facility', '17. Purchase of medical equipment', '18. Office supplies / printed materials / medical record',
    '19. Purchase transportation means (car,moto,etc)', '20. Purchase of non-medical equipment', '21. Construction', '22. Training', '23. Bank charges', '24. Other Expenses'];
for ($i = 0; $i < 24; $i++):
    $a = $aRows[$i] ?? null;
?>
    <tr><?= $a ? '<td class="l">' . $h($a[0]) . '</td>' . $a[1] : '<td></td><td></td>' ?><td class="l"><?= $h($bRows[$i]) ?></td><?= $box('b' . ($i + 1)) ?></tr>
<?php endfor; ?>
    <tr class="tot"><td class="l">Total Receipts (A+C+D)</td><td class="n" id="totReceipts">0</td><td class="l">Total Expenses (B)</td><td class="n" id="totExpenses">0</td></tr>
  </table>

  <!-- C / D -->
  <table>
    <colgroup><col style="width:33%"><col style="width:14%"><col style="width:39%"><col style="width:14%"></colgroup>
    <tr><th>C) Mutuelle receipts</th><th>Total Amount</th><th>D) Other health receipts insurance (RAMA / MMI / FARG/ Private insurers)</th><th>Total Amount</th></tr>
    <tr><td class="l">14.1 Co-payments</td><?= $val('c1', $C['copay']) ?><td class="l">15.1 Co-payments</td><?= $val('d1', $D['copay']) ?></tr>
    <tr><td class="l">14.2 Payment for care</td><?= $val('c2', $C['care']) ?><td class="l">15.2 Payment for care</td><?= $val('d2', $D['care']) ?></tr>
    <tr><td class="l">14.3 Payment for medication</td><?= $val('c3', $C['med']) ?><td class="l">15.3 Payment for medication</td><?= $val('d3', $D['med']) ?></tr>
  </table>

  <!-- E / F -->
  <table>
    <colgroup><col style="width:33%"><col style="width:14%"><col style="width:39%"><col style="width:14%"></colgroup>
    <tr><th colspan="2">E) Credits</th><th colspan="2">F) Debts</th></tr>
    <tr><th>Description</th><th>Amount</th><th>Description</th><th>Amount</th></tr>
    <tr><td class="l">1. Credits at the beginning of the month (e)</td><?= $box('e') ?><td class="l">1. Debts at the beginning of the month (i)</td><?= $box('i') ?></tr>
    <tr><td class="l">2. (+) Additional credits during the month (f)</td><?= $val('f', $credits) ?><td class="l">2. (+) Total debts this month (j)</td><?= $box('j') ?></tr>
    <tr><td class="l">3. (-) Reimbursements during the month (g)</td><?= $box('g') ?><td class="l">3. (-) Reimbursements this month (k)</td><?= $box('k') ?></tr>
    <tr class="tot"><td class="l">4. Total credits at the end of the month (H) = (e+f)-(g)</td><td class="n" id="totH">0</td><td class="l">4. Debt at the end of the month (L) = (i+ j) -(k)</td><td class="n" id="totL">0</td></tr>
  </table>
  <div class="hf-note" style="margin:-3px 0 6px">Total credit: all parties who owe the FOSA money, goods (e.g. medicines) or services (ex. consultations) provided. Total debts: all parties to whom the FOSA owes money, goods or services.</div>

  <!-- G -->
  <table>
    <colgroup><col style="width:33%"><col style="width:14%"><col style="width:39%"><col style="width:14%"></colgroup>
    <tr><th colspan="4">G) Financial Statement</th></tr>
    <tr><th>Description</th><th>Amount</th><th>Description</th><th>Amount</th></tr>
    <tr><td class="l">1. General bank account (m)</td><?= $box('m') ?><td class="l">6. Total available at the beginning of the month (r)</td><?= $box('r') ?></tr>
    <tr><td class="l">2. (+) Pharmacy bank account (n)</td><?= $box('n') ?><td class="l">7. (+) balance of receipts and expenses (s) = ((A+C+D)-B)</td><td class="n" id="totS">0</td></tr>
    <tr><td class="l">3. (+) General cash on hand (o)</td><?= $box('o') ?><td class="l">8. Payment received from CHW</td><?= $box('chw') ?></tr>
    <tr><td class="l">4. (+) Pharmacy cash on hand (p)</td><?= $box('p') ?><td class="l">9. Community health account</td><?= $box('cha') ?></tr>
    <tr class="tot"><td class="l">5. Total available at the end of month (Q) = m+n+o+p</td><td class="n" id="totQ">0</td><td class="l">10. Total available at the end of the month (T) = r + s</td><td class="n" id="totT">0</td></tr>
  </table>

  <div class="hf-note">Source: Medisoft billing of the period<?= $service ? ', ' . $h($services[$service]) . ' only' : '' ?>. A and the co-payments = cash really collected
    (invoice lines with an active receipt, the cashier's "Paid items" rules: private patients and lines the insurance does not cover; Mutuelle patients pay 10 % of the ambulance).
    C 14.2-14.3 and D 15.2-15.3 = the insurers' shares invoiced to them. E (f) = those insurer shares + what patients still owe (lines without a receipt<?= $debtNew > 0 ? ', debts' : '' ?>).
    White boxes are not recorded in Medisoft: type them (kept in this browser for this period). Printed by <?= $h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?>.</div>
</div>
</div>

<script>
(function () {
    /* period: a month fills From / To; dates that are not a whole month empty the month */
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

    /* typed boxes: kept per period and service in this browser */
    var KEY = 'ms_hmis_fin|' + <?= json_encode($from . '|' . $to . '|' . $service) ?>;
    var store = {};
    try { store = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { store = {}; }
    var num = function (s) { var n = parseFloat(String(s || '').replace(/[,\s]/g, '')); return isNaN(n) ? 0 : n; };
    var fmt = function (n) { return Math.round(n).toLocaleString('en-US'); };
    var inputs = document.querySelectorAll('[data-in]');
    var I = function (k) { var el = document.querySelector('[data-in="' + k + '"]'); return el ? num(el.value) : 0; };
    var V = function (k) { var el = document.querySelector('[data-v="' + k + '"]'); return el ? num(el.getAttribute('data-amt')) : 0; };
    var set = function (id, n) { var el = document.getElementById(id); if (el) el.textContent = fmt(n); };

    function recalc() {
        var a9 = ['a91', 'a92', 'a93', 'a941', 'a942', 'a943', 'a95', 'a96', 'a97'].reduce(function (s, k) { return s + I(k); }, 0);
        document.querySelector('[data-sum="a9"]').textContent = fmt(a9);
        var A = ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a11'].reduce(function (s, k) { return s + V(k); }, 0) + I('a8') + a9 + I('a10');
        var C = V('c1') + V('c2') + V('c3'), D = V('d1') + V('d2') + V('d3');
        var B = 0; for (var i = 1; i <= 24; i++) B += I('b' + i);
        set('totReceipts', A + C + D);
        set('totExpenses', B);
        set('totH', I('e') + V('f') - I('g'));
        set('totL', I('i') + I('j') - I('k'));
        var s = (A + C + D) - B;
        set('totS', s);
        set('totQ', I('m') + I('n') + I('o') + I('p'));
        set('totT', I('r') + s);
    }
    inputs.forEach(function (el) {
        var k = el.getAttribute('data-in');
        if (store[k] !== undefined) el.value = store[k];
        el.addEventListener('input', function () {
            store[k] = el.value;
            try { localStorage.setItem(KEY, JSON.stringify(store)); } catch (e) { /* storage off: still adds up */ }
            recalc();
        });
        el.addEventListener('blur', function () { if (el.value.trim() !== '') el.value = fmt(num(el.value)); });
    });
    document.getElementById('hfClear').addEventListener('click', function () {
        inputs.forEach(function (el) { el.value = ''; });
        store = {};
        try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
        recalc();
    });
    recalc();
})();
</script>
</body>
</html>
