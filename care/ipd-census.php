<?php
require __DIR__ . '/ipd-boot.php';
require_once __DIR__ . '/../app/models/ipd/CensusModel.php';
require_once __DIR__ . '/../app/models/ipd/BedModel.php';
$hz_nav_title = 'Census';
$roomId = isset($_GET['room_id']) && $_GET['room_id'] !== '' ? (int) $_GET['room_id'] : null;
$q = trim((string) ($_GET['q'] ?? ''));
$error = null;
$data = ['rows' => [], 'counts' => ['beds' => 0, 'occupied' => 0, 'free' => 0, 'waiting' => 0, 'open' => 0]];
$rooms = [];
try {
    $rooms = (new BedModel($dbh))->rooms();
    $data = (new CensusModel($dbh))->census($roomId, $q);
} catch (Throwable $e) {
    $missing = stripos($e->getMessage(), 'exist') !== false;
    $error = $missing ? 'The inpatient tables are not installed. An administrator applies them in Settings → Database Migrations.' : 'The census could not be read.';
}
require __DIR__ . '/sections/ipd-head.php';
?>
<div id="hzIpdRoot">
    <header class="hz-ipd-head"><div><h1>Ward census</h1><p class="hz-ipd-meta">Who is in a bed now. Recording a dose or a note is done on the patient’s own page.</p></div></header>
    <?php if ($error): ?><p class="hz-ipd-bad"><?= ipd_h($error) ?></p><?php else: ?>
    <div class="hz-ipd-kpis">
        <span><?= (int) $data['counts']['beds'] ?> beds</span>
        <span><?= (int) $data['counts']['occupied'] ?> occupied</span>
        <span><?= (int) $data['counts']['free'] ?> free</span>
        <span><?= (int) $data['counts']['waiting'] ?> waiting</span>
        <span><?= (int) $data['counts']['open'] ?> open admissions</span>
    </div>
    <form method="get" class="hz-ipd-actions">
        <label>Room
            <select name="room_id">
                <option value="">All rooms</option>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= (int) $room['id'] ?>"<?= $roomId === (int) $room['id'] ? ' selected' : '' ?>><?= ipd_h($room['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Name or patient id <input name="q" value="<?= ipd_h($q) ?>"></label>
        <button class="hz-btn" type="submit">Filter</button>
    </form>
    <div class="hz-ipd-card">
        <table class="hz-ipd-table">
            <thead><tr><th>Room / bed</th><th>Patient</th><th>Admitted</th><th>Days in</th><th>Diagnosis</th><th>Doses pending today</th><th>Last observation</th><th>Flags</th></tr></thead>
            <tbody>
            <?php foreach ($data['rows'] as $row): ?>
                <tr>
                    <td><?= (int) $row['waiting_room'] === 1 ? 'Waiting room' : ipd_h($row['room_name'] . ' · ' . $row['bed_label']) ?></td>
                    <td><a href="ipd.php?admission=<?= (int) $row['id'] ?>"><?= ipd_h($row['patient_name']) ?></a><br><span class="hz-ipd-meta"><?= (int) $row['patient_id'] ?></span></td>
                    <td><?= ipd_h($row['admitted_at']) ?></td>
                    <td><?= $row['days_in'] === null ? '—' : (int) $row['days_in'] ?></td>
                    <td><?= ipd_h($row['diagnosis']) ?></td>
                    <td><?= (int) $row['pending_today'] ?></td>
                    <td><?= $row['last_obs'] ? ipd_h($row['last_obs']) : 'none' ?></td>
                    <td><div class="hz-ipd-flags"><?php foreach ($row['flags'] as $flag): ?><span class="hz-badge hz-badge-info"><?= ipd_h($flag) ?></span><?php endforeach; ?></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$data['rows']): ?><p>No open admission matches this filter.</p><?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/sections/ipd-foot.php'; ?>
