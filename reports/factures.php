<?php
require __DIR__ . '/sections/auth.php';
include __DIR__ . '/../link.php';

/* ===============================
   🚀 MONTH-BASED QUERY (FIXED)
================================ */
$sql = "
SELECT 
    o.period,
    i.insurance,
    SUM(o.quantity * o.unityp) AS total_amount
FROM orders o
LEFT JOIN patients p ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE o.deleted = 0
GROUP BY o.period, i.insurance
ORDER BY o.period DESC
";

$res = mysqli_query($link, $sql);

if (!$res) {
    die("SQL Error: " . mysqli_error($link));
}

/* ===============================
   📦 STRUCTURE DATA
================================ */
$data = [];

while ($row = mysqli_fetch_assoc($res)) {
    $period = $row['period'];
    $insurance = $row['insurance'] ?? 'UNKNOWN';

    $data[$period][$insurance] = (float)$row['total_amount'];
}

/* ===============================
   🔧 HELPERS
================================ */
function val($data, $period, $key)
{
    return $data[$period][$key] ?? 0;
}

function cell($value, $link)
{
    // Presentation only: same value, same invoice link as before.
    if ((float) $value == 0.0) {
        return "<td><span class='inv-zero'>0</span></td>";
    }
    return "<td><a href='$link' target='_blank' rel='noopener' class='inv-cell' title='Open invoice'>" . number_format($value) . "</a></td>";
}

/* ===============================
   🖼️ PRESENTATION (UI only)
================================ */
$partial = isset($_GET['partial']);

/* Display order: newest month first by real date (period is stored as text in
   mixed formats, so SQL's text sort is alphabetical). Values are untouched. */
function inv_period_ts($p)
{
    $p = trim((string) $p);
    foreach (['!F-Y', '!M-Y', '!Y-m', '!Y-m-d', '!Y-m-d H:i:s'] as $f) {
        $d = DateTime::createFromFormat($f, $p);
        if ($d && $d->format(ltrim($f, '!')) === $p) return (int) $d->format('U');
    }
    return null;
}
function inv_period_flag($p)
{
    $ts = inv_period_ts($p);
    if ($ts === null) return 'unreadable date';
    $y = (int) date('Y', $ts);
    if ($y < 2000) return 'check year';
    if (date('Y-m', $ts) > date('Y-m')) return 'future month';
    return '';
}
uksort($data, function ($a, $b) {
    $ta = inv_period_ts($a); $tb = inv_period_ts($b);
    if ($ta === $tb) return strcmp((string) $a, (string) $b);
    if ($ta === null) return 1;
    if ($tb === null) return -1;
    return $tb <=> $ta;
});
$colTotals = array_fill(0, 16, 0);
$insurerCols = [
    ['MUSA', 'Mutuelle de Santé (CBHI)'],
    ['RSSB', 'RSSB (RAMA) - shown at 85%'],
    ['MMI',  'MMI - shown at 85%'],
    ['MED',  'Mediplan - shown at 90%'],
    ['SAN',  'Sanlam - shown at 90%'],
    ['PRI',  'Prime'],
    ['RAD',  'Radiant - shown at 90%'],
    ['COM',  'Compassion'],
    ['IND',  'Indigents'],
    ['PRV',  'Privé (private)'],
    ['ALI',  'Alight / UNHCR'],
    ['MIS',  'MIS UR'],
    ['PRS',  'Prisoners'],
    ['UBF',  'UBF'],
    ['EDN',  'Eden Care'],
];
if (!$partial) {
    require_once __DIR__ . '/sections/reports_shell.php';
    reports_shell_head([
        'title'    => 'Monthly invoices',
        'crumb'    => 'Monthly invoices',
        'subtitle' => 'Amount claimable from each insurer per month. Click an amount to open that invoice.',
        'active'   => 'invoices',
        'actions'  => '<a class="btn" href="dashboard.php"><span class="h-icon" data-icon="arrow-left"></span> Dashboard</a>'
                    . '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
    ]);
    echo '<div class="print-header print-only"><h1>Monthly insurance invoices</h1><div class="meta">Printed ' . date('d M Y H:i') . '</div></div>';
}
?>
<div class="panel">
    <div class="panel-header">
        <h2>Monthly insurance summary</h2>
        <span class="sub"><?= count($data) ?> month<?= count($data) === 1 ? '' : 's' ?> · amounts in RWF</span>
        <span class="inv-note ml-auto"><b>RSSB, MMI</b> at 85% · <b>Mediplan, Sanlam, Radiant</b> at 90% (insurer share)</span>
    </div>

    <?php if (!$data): ?>
    <div class="empty-state"><span class="h-icon" data-icon="file"></span><h4>No invoices yet</h4><p>Billed orders will appear here grouped by month.</p></div>
    <?php else: ?>
    <div class="inv-scroll">
        <table class="inv-table">
            <thead>
                <tr>
                    <th class="l">#</th>
                    <th class="l">Month</th>
                    <?php foreach ($insurerCols as $c): ?>
                    <th><abbr title="<?= htmlspecialchars($c[1], ENT_QUOTES) ?>"><?= $c[0] ?></abbr></th>
                    <?php endforeach; ?>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>

                <?php
                $i = 0;

                foreach ($data as $period => $row) {

                    $i++;

                    // RAW VALUES
                    $musa       = val($data, $period, 'MUSA');
                    $rama       = val($data, $period, 'RSSB');
                    $mmi        = val($data, $period, 'MMI');
                    $mediplan   = val($data, $period, 'MEDIPLAN');
                    $sanlam     = val($data, $period, 'SANLAM');
                    $prime      = val($data, $period, 'PRIME');
                    $radiant    = val($data, $period, 'RADIANT');
                    $compassion = val($data, $period, 'COMPASSION');
                    $indigent   = val($data, $period, 'INDIGENT');
                    $prive      = val($data, $period, 'PRIVE');
                    $alight     = val($data, $period, 'ALIGHT/UNHCR');
                    $misur      = val($data, $period, 'UR');
                    $prisoner   = val($data, $period, 'PRISONER');
                    $ubf        = val($data, $period, 'UBF');
                    $eden       = val($data, $period, 'EDEN CARE');

                    /* ===============================
                   🎯 APPLY OLD LOGIC RULES
                ================================ */

                    $rama *= 0.85;
                    $mmi *= 0.85;
                    $mediplan *= 0.90;
                    $sanlam *= 0.90;
                    $radiant *= 0.90;

                    /* ===============================
                   💰 TOTAL
                ================================ */
                    $total =
                        $musa + $rama + $mmi +
                        $mediplan + $sanlam + $radiant +
                        $compassion + $indigent + $prive +
                        $alight + $misur +
                        $prisoner + $ubf + $eden;

                    // Footer totals (display only)
                    foreach ([$musa, $rama, $mmi, $mediplan, $sanlam, $prime, $radiant, $compassion, $indigent, $prive, $alight, $misur, $prisoner, $ubf, $eden, $total] as $k => $v) {
                        $colTotals[$k] += $v;
                    }

                    echo "<tr>";

                    echo "<td class='l muted'>$i</td>";
                    $flag = inv_period_flag($period);
                    echo "<td class='l inv-month'>" . htmlspecialchars((string) $period) . ($flag !== '' ? " <span class='inv-flag' title='This period value looks wrong in orders.period'>" . $flag . "</span>" : '') . "</td>";

                    echo cell($musa, "../vouchers.php?p=$period");
                    echo cell($rama, "../rssbinvoice.php?p=$period");
                    echo cell($mmi, "../mminvoice.php?p=$period");
                    echo cell($mediplan, "../mediplaninvoice.php?p=$period");
                    echo cell($sanlam, "../sanlaminvoice.php?p=$period");
                    echo cell($prime, "../priminvoice.php?p=$period");
                    echo cell($radiant, "../radiantinvoice.php?p=$period");
                    echo cell($compassion, "../compassinvoice.php?p=$period");
                    echo cell($indigent, "../indigentinvoice.php?p=$period");
                    echo cell($prive, "../priveinvoice.php?p=$period");
                    echo cell($alight, "../savechildreninvoice.php?p=$period");
                    echo cell($misur, "../misurinvoice.php?p=$period");
                    echo cell($prisoner, "../prisonerinvoice.php?p=$period");
                    echo cell($ubf, "../ubfinvoice.php?p=$period");
                    echo cell($eden, "../edeninvoice.php?p=$period");

                    echo "<td class='inv-total'>" . number_format($total) . "</td>";

                    echo "</tr>";
                }
                ?>

            </tbody>
            <tfoot>
                <tr>
                    <td class="l" colspan="2">All months</td>
                    <?php foreach ($colTotals as $v): ?>
                    <td><?= number_format($v) ?></td>
                    <?php endforeach; ?>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php
if (!$partial) {
    reports_shell_foot();
}
