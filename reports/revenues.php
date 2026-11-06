<?php
/* ---------------------------------------------------------------------------
   Revenues by service - rebuilt on the orders table (the invoice_act /
   invoice_prod / invoice_conso tables the old page read no longer exist).
   Two views of one month: by cost type and by service.
   TM (ticket moderateur) is the patient's co-pay: shown in its own column,
   never inside the insurer totals. Insurer share uses the same rates as
   Monthly invoices (RSSB, MMI 85% - Mediplan, Sanlam, Radiant 90%).
   --------------------------------------------------------------------------- */
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 300);

require __DIR__ . '/sections/auth.php';
require __DIR__ . '/../link.php';
require_once __DIR__ . '/sections/revenues_model.php';
require_once __DIR__ . '/sections/reports_shell.php';

$months = rev_months($link);
$ym = (string) ($_GET['m'] ?? '');
$known = array_column($months, 'ym');
if (!in_array($ym, $known, true)) $ym = $known[0] ?? '';
$idx = array_search($ym, $known, true);
$prevYm = ($idx !== false && isset($known[$idx + 1])) ? $known[$idx + 1] : null;
$nextYm = ($idx !== false && $idx > 0) ? $known[$idx - 1] : null;
$monthLabel = $ym !== '' ? date('F Y', strtotime($ym . '-01')) : 'No data';
$rows = $ym !== '' ? rev_month_rows($link, $ym) : [];

/* ---- Pivot (presentation) ---- */
$byType = [];    // insurer => type => amount   (excludes TM)
$bySvc = [];     // insurer => service => amount (excludes TM)
$tm = [];        // insurer => TM amount
$gross = [];     // insurer => amount excluding TM
$typeTot = [];
$svcTot = [];
$lines = 0;
foreach ($rows as $r) {
    $ins = $r['insurance'];
    $lines += $r['lines'];
    if (strcasecmp($r['type'], 'TM') === 0) {
        $tm[$ins] = ($tm[$ins] ?? 0) + $r['amount'];
        continue;
    }
    $t = rev_type_label($r['type']) ?? 'Other';
    $s = rev_service_label($r['service']);
    $byType[$ins][$t] = ($byType[$ins][$t] ?? 0) + $r['amount'];
    $bySvc[$ins][$s] = ($bySvc[$ins][$s] ?? 0) + $r['amount'];
    $typeTot[$t] = ($typeTot[$t] ?? 0) + $r['amount'];
    $svcTot[$s] = ($svcTot[$s] ?? 0) + $r['amount'];
    $gross[$ins] = ($gross[$ins] ?? 0) + $r['amount'];
}
$insurers = array_unique(array_merge(array_keys($gross), array_keys($tm)));
usort($insurers, function ($a, $b) use ($gross) { return ($gross[$b] ?? 0) <=> ($gross[$a] ?? 0); });

/* Column order: fixed order for cost types, largest first for services. Empty columns are dropped. */
$typeOrder = ['Consultation', 'Laboratory', 'Procedures (soins)', 'Hospitalisation', 'Medicines', 'Consumables', 'Ambulance', 'Other'];
$typeCols = array_values(array_filter($typeOrder, function ($t) use ($typeTot) { return !empty($typeTot[$t]); }));
arsort($svcTot);
$svcCols = array_keys(array_filter($svcTot));

$totGross = array_sum($gross);
$totTm = array_sum($tm);
$totShare = 0;
foreach ($gross as $ins => $g) $totShare += $g * rev_insurer_rate($ins);

$insLabel = function ($ins) { return $ins === 'UNKNOWN' ? 'No insurance linked' : $ins; };
$fmt = function ($v) { return number_format((float) $v); };
$cell = function ($v) use ($fmt) { return $v ? '<td>' . $fmt($v) . '</td>' : '<td><span class="inv-zero">0</span></td>'; };

/* ---- Page ---- */
$picker = '<div class="period-picker no-print">'
        . ($prevYm ? '<a href="?m=' . $prevYm . '" aria-label="Previous month" class="pp-btn"><span class="h-icon" data-icon="chevron-left"></span></a>' : '<span class="pp-btn is-off"><span class="h-icon" data-icon="chevron-left"></span></span>')
        . '<select id="monthSelect" aria-label="Month">';
foreach ($months as $m) {
    $picker .= '<option value="' . rep_h($m['ym']) . '"' . ($m['ym'] === $ym ? ' selected' : '') . '>' . date('F Y', strtotime($m['ym'] . '-01')) . '</option>';
}
$picker .= '</select>'
        . ($nextYm ? '<a href="?m=' . $nextYm . '" aria-label="Next month" class="pp-btn"><span class="h-icon" data-icon="chevron-right"></span></a>' : '<span class="pp-btn is-off"><span class="h-icon" data-icon="chevron-right"></span></span>')
        . '</div>';

reports_shell_head([
    'title'    => 'Revenues by service',
    'crumb'    => 'Revenues by service',
    'subtitle' => 'What one month earned, by cost type and by service, for each insurer.',
    'active'   => 'revenues',
    'actions'  => $picker
                . '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>'
                . '<button class="btn" type="button" id="revCsv"' . ($insurers ? '' : ' disabled') . '><span class="h-icon" data-icon="download"></span> Export CSV</button>',
]);
?>
      <div class="print-header print-only">
        <h1>Revenues by service - <?= rep_h($monthLabel) ?></h1>
        <div class="meta">Printed <?= date('d M Y H:i') ?><?= !empty($_SESSION['name']) ? ' by ' . rep_h($_SESSION['name']) : '' ?></div>
      </div>

<?php if (!$insurers): ?>
      <div class="panel"><div class="empty-state"><span class="h-icon" data-icon="chart"></span><h4>No billed orders</h4><p>Nothing was billed in <?= rep_h($monthLabel) ?>.</p></div></div>
<?php else: ?>
      <div class="kpi-grid cols-4">
        <div class="kpi-card kpi-blue"><span class="kpi-icon"><span class="h-icon" data-icon="file"></span></span>
          <div class="kpi-label">Billed · <?= rep_h($monthLabel) ?></div>
          <div class="kpi-value"><?= $fmt($totGross) ?> <small>RWF</small></div>
          <span class="kpi-delta">Excluding TM co-pay</span></div>
        <div class="kpi-card kpi-green"><span class="kpi-icon"><span class="h-icon" data-icon="check"></span></span>
          <div class="kpi-label">Claimable from insurers</div>
          <div class="kpi-value"><?= $fmt($totShare) ?> <small>RWF</small></div>
          <span class="kpi-delta">Invoice rates applied</span></div>
        <div class="kpi-card kpi-amber"><span class="kpi-icon"><span class="h-icon" data-icon="users"></span></span>
          <div class="kpi-label">TM (patient co-pay)</div>
          <div class="kpi-value"><?= $fmt($totTm) ?> <small>RWF</small></div>
          <span class="kpi-delta">Ticket modérateur lines</span></div>
        <div class="kpi-card kpi-purple"><span class="kpi-icon"><span class="h-icon" data-icon="list"></span></span>
          <div class="kpi-label">Order lines</div>
          <div class="kpi-value"><?= number_format($lines) ?></div>
          <span class="kpi-delta"><?= count($insurers) ?> insurer<?= count($insurers) === 1 ? '' : 's' ?></span></div>
      </div>

      <nav class="subnav" role="tablist" id="revTabs">
        <button type="button" class="active" data-tab="type" role="tab" aria-selected="true">By cost type</button>
        <button type="button" data-tab="service" role="tab" aria-selected="false">By service</button>
      </nav>

<?php
    /* One table per view. $cols = column labels, $data = insurer => label => amount. */
    $renderTable = function ($id, $cols, $data, $colTotals, $caption) use ($insurers, $gross, $tm, $totGross, $totTm, $totShare, $insLabel, $fmt, $cell) {
?>
      <div class="panel rev-pane" id="<?= $id ?>">
        <div class="panel-header">
          <h2><?= rep_h($caption) ?></h2>
          <span class="sub">Amounts in RWF · gross order value</span>
          <span class="inv-note ml-auto"><b>Claimable</b> = total × insurer rate (RSSB, MMI 85% · Mediplan, Sanlam, Radiant 90% · others 100%) · <b>TM</b> shown apart</span>
        </div>
        <div class="inv-scroll">
          <table class="inv-table rev-table">
            <thead><tr>
              <th class="l">Insurer</th>
              <?php foreach ($cols as $c): ?><th><?= rep_h($c) ?></th><?php endforeach; ?>
              <th class="rev-sum">Total</th>
              <th>Rate</th>
              <th class="rev-sum">Claimable</th>
              <th class="rev-tm">TM co-pay</th>
            </tr></thead>
            <tbody>
            <?php foreach ($insurers as $ins): $g = $gross[$ins] ?? 0; $rate = rev_insurer_rate($ins); ?>
              <tr class="<?= $ins === 'UNKNOWN' ? 'rep-unknown' : '' ?>">
                <td class="l inv-month"><?= rep_h($insLabel($ins)) ?></td>
                <?php foreach ($cols as $c) echo $cell($data[$ins][$c] ?? 0); ?>
                <td class="rev-sum"><?= $fmt($g) ?></td>
                <td class="muted"><?= round($rate * 100) ?>%</td>
                <td class="rev-sum"><?= $fmt($g * $rate) ?></td>
                <td class="rev-tm"><?= ($tm[$ins] ?? 0) ? $fmt($tm[$ins]) : '<span class="inv-zero">0</span>' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr>
              <td class="l">Total</td>
              <?php foreach ($cols as $c): ?><td><?= $fmt($colTotals[$c] ?? 0) ?></td><?php endforeach; ?>
              <td><?= $fmt($totGross) ?></td>
              <td></td>
              <td><?= $fmt($totShare) ?></td>
              <td><?= $fmt($totTm) ?></td>
            </tr></tfoot>
          </table>
        </div>
      </div>
<?php
    };
    $renderTable('pane-type', $typeCols, $byType, $typeTot, 'By cost type · ' . $monthLabel);
    $renderTable('pane-service', $svcCols, $bySvc, $svcTot, 'By service · ' . $monthLabel);
?>
<?php endif; ?>

<?php reports_shell_foot([
    'scripts' => '<script src="assets/js/revenues.js?v=' . reports_shell_ver() . '"></script>',
]); ?>
