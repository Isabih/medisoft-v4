<?php
require __DIR__ . '/ipd-boot.php';
require_once __DIR__ . '/../app/models/ipd/RegisterModel.php';
$hz_nav_title = 'Inpatient register';
$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['from']) ? $_GET['from'] : date('Y-m-01');
$to = isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['to']) ? $_GET['to'] : date('Y-m-d');
$error = null;
$report = ['rows' => [], 'counts' => ['admissions' => 0, 'discharges' => 0, 'deaths' => 0, 'mean_nights' => null]];
try {
    $report = (new RegisterModel($dbh))->report($from, $to);
} catch (Throwable $e) {
    $missing = stripos($e->getMessage(), 'exist') !== false;
    $error = $missing ? 'The inpatient tables are not installed. An administrator applies them in Settings → Database Migrations.' : 'The register could not be read.';
}
require __DIR__ . '/sections/ipd-head.php';
?>
<div id="hzIpdRoot">
    <header class="hz-ipd-head">
        <div>
            <h1>Inpatient register</h1>
            <p class="hz-ipd-meta">Admissions, discharges, deaths, nights, ward, and insurance. This is not an HMIS inpatient return; no HMIS section was identified for it.</p>
        </div>
    </header>
    <?php if ($error): ?><p class="hz-ipd-bad"><?= ipd_h($error) ?></p><?php else: ?>
    <form method="get" class="hz-ipd-actions">
        <label>From <input type="date" name="from" value="<?= ipd_h($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= ipd_h($to) ?>"></label>
        <button class="hz-btn" type="submit">Show</button>
    </form>
    <div class="hz-ipd-kpis">
        <span><?= (int) $report['counts']['admissions'] ?> admissions</span>
        <span><?= (int) $report['counts']['discharges'] ?> discharges</span>
        <span><?= (int) $report['counts']['deaths'] ?> deaths</span>
        <span>Mean nights <?= $report['counts']['mean_nights'] === null ? '—' : ipd_h($report['counts']['mean_nights']) ?></span>
    </div>
    <div class="hz-ipd-card">
        <table class="hz-ipd-table">
            <thead><tr><th>Admitted</th><th>Patient</th><th>Ward</th><th>Insurance</th><th>Discharged</th><th>Outcome</th><th>Nights spent</th><th>Nights billed</th></tr></thead>
            <tbody>
            <?php foreach ($report['rows'] as $row): ?>
                <tr>
                    <td><?= ipd_h($row['admitted_at']) ?></td>
                    <td><a href="ipd.php?admission=<?= (int) $row['id'] ?>"><?= ipd_h(trim($row['family_name'] . ' ' . $row['given_name'])) ?></a></td>
                    <td><?= ipd_h($row['room_name']) ?></td>
                    <td><?= ipd_h($row['insurance']) ?></td>
                    <td><?= ipd_h($row['discharged_at']) ?></td>
                    <td><?= (int) ($row['discharge_status'] ?? 0) === 4 ? 'Died' : ((int) $row['status'] === 2 ? 'Discharged' : 'Still in') ?></td>
                    <td><?= $row['nights_spent'] === null ? '—' : (int) $row['nights_spent'] ?></td>
                    <td><?= (int) $row['nights_billed'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/sections/ipd-foot.php'; ?>
