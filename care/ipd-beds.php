<?php
require __DIR__ . '/ipd-boot.php';
require_once __DIR__ . '/../app/models/ipd/BedModel.php';
$hz_nav_title = 'Rooms and beds';
$error = null;
$rooms = [];
$beds = [];
try {
    $model = new BedModel($dbh);
    $rooms = $model->rooms();
    $beds = $model->beds();
} catch (Throwable $e) {
    $missing = stripos($e->getMessage(), 'exist') !== false;
    $error = $missing ? 'The inpatient tables are not installed. An administrator applies them in Settings → Database Migrations.' : 'Rooms and beds could not be read.';
}
require __DIR__ . '/sections/ipd-head.php';
?>
<div id="hzIpdRoot">
    <header class="hz-ipd-head"><div><h1>Rooms and beds</h1><p class="hz-ipd-meta">The register starts empty. An administrator or titulaire adds rooms and beds.</p></div></header>
    <?php if ($error): ?><p class="hz-ipd-bad"><?= ipd_h($error) ?></p><?php else: ?>
    <?php if (!$hz_ipd_manage): ?><p class="hz-ipd-note">Your role can see the register. Changing it needs an administrator.</p><?php endif; ?>
    <?php if ($hz_ipd_manage): ?>
    <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/beds.php" data-ipd-reload>
        <h2>Add or rename a room</h2>
        <input type="hidden" name="id" value="">
        <label>Name <input name="name" required maxlength="80"></label>
        <label>Active <select name="active"><option value="1">Yes</option><option value="0">No</option></select></label>
        <button class="hz-btn hz-btn-primary" type="submit">Save room</button>
        <p class="hz-ipd-ok"></p>
    </form>
    <form class="hz-ipd-card" data-ipd-action="../app/api/ipd/beds.php?action=bed" data-ipd-reload>
        <h2>Add a bed</h2>
        <label>Room
            <select name="room_id" required>
                <?php foreach ($rooms as $room): if (!(int) $room['active']) continue; ?>
                    <option value="<?= (int) $room['id'] ?>"><?= ipd_h($room['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Label <input name="label" required maxlength="40"></label>
        <button class="hz-btn hz-btn-primary" type="submit">Save bed</button>
        <p class="hz-ipd-ok"></p>
    </form>
    <?php endif; ?>
    <div class="hz-ipd-card">
        <table class="hz-ipd-table">
            <thead><tr><th>Room</th><th>Bed</th><th>Active</th><th>Current admission</th></tr></thead>
            <tbody>
            <?php foreach ($beds as $bed): ?>
                <tr>
                    <td><?= ipd_h($bed['room_name']) ?></td>
                    <td><?= ipd_h($bed['label']) ?></td>
                    <td><?= (int) $bed['active'] === 1 ? 'Yes' : 'No' ?></td>
                    <td><?= !empty($bed['admission_id']) ? '<a href="ipd.php?admission=' . (int) $bed['admission_id'] . '">' . (int) $bed['patient_id'] . '</a>' : 'empty' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$beds): ?><p>No beds yet.</p><?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/sections/ipd-foot.php'; ?>
