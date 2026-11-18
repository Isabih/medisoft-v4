<?php
require __DIR__ . '/../link.php';

require_once __DIR__ . '/lib/day_list.php';
$date = kwivuza_date($_POST['date'] ?? null);
$rows = kwivuza_no_diag_list($link, $date);   // one query for the whole day (see lib/day_list.php)
?>

<div class="container-fluid">

    <!-- 🔷 Filter Card -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body">
            <form class="row g-3 align-items-end" method="post">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Select Date</label>
                    <input type="date" class="form-control" value="<?= htmlspecialchars($date) ?>" name="date">
                </div>

                <div class="col-md-2">
                    <button type="submit" name="code" class="btn btn-danger w-100">
                        Ok
                    </button>
                </div>

                <div class="col-md-4 text-muted">
                    <small>
                        Patients WITHOUT Diagnostic on:
                        <strong><?= htmlspecialchars($date) ?></strong>
                    </small>
                </div>
            </form>
        </div>
    </div>

    <!-- 🔷 Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Patient ID</th>
                            <th>Patient Name</th>
                            <th>Voucher</th>
                            <th>Service</th>
                            <th>Recorded</th>
                            <th>Printed</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
            $i = 0;
            $services = ['1' => 'OPD ADULTS', '2' => 'CPN', '3' => 'IPD', '4' => 'PF', '5' => 'Maternity', '6' => 'ARV', '7' => 'OPD KIDS', '8' => 'SURGERY', '9' => 'DENTISTRY', '10' => 'NCDs', '11' => 'MENTAL HEALTH', '12' => 'BABYL'];

            foreach ($rows as $row) {
              $i++;
              $serviceLabel = $services[(string) ($row['service'] ?? '')] ?? 'Unknown';
            ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td><?= htmlspecialchars($row['client_id']) ?></td>
                            <td class="fw-semibold">
                                <?= htmlspecialchars(strtoupper((string) ($row['beneficiary'] ?? ''))) ?>
                            </td>
                            <td><?= htmlspecialchars($row['voucher_rssb']) ?></td>

                            <td>
                                <span class="badge bg-secondary">
                                    <?= $serviceLabel ?>
                                </span>
                            </td>

                            <td>
                                <?= $row['voucher_rssb'] == 0
                    ? '<span class="badge bg-danger">Not Recorded</span>'
                    : '<span class="badge bg-success">Recorded</span>' ?>
                            </td>

                            <td>
                                <?= $row['not_printed']
                    ? '<span class="badge bg-warning text-dark">Not Printed</span>'
                    : '<span class="badge bg-primary">Printed</span>' ?>
                            </td>

                            <td>
                                <?= $row['not_completed']
                    ? '<span class="badge bg-danger">Not Completed</span>'
                    : '<span class="badge bg-info text-dark">Completed</span>' ?>
                            </td>
                        </tr>
                        <?php } ?>

                        <?php if ($i === 0): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No patients without diagnostic for this date.
                            </td>
                        </tr>
                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

</div>