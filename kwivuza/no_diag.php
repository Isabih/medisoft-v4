<?php
require __DIR__ . '/../link.php';

$date = $_POST['date'] ?? date('Y-m-d');

/*
    Get patients WITHOUT diagnostic (MUSA only)
*/
$query = mysqli_query($link, "
    SELECT DISTINCT 
        o.client_id,
        o.voucher_rssb,
        p.beneficiary,
        i.insurance
    FROM orders o

    LEFT JOIN diag_client dc 
        ON dc.client_id = o.client_id 
        AND dc.date = '$date'

    LEFT JOIN patients p
        ON p.patient_id = o.client_id

    LEFT JOIN insurance_patients ip
        ON p.insurance_id = ip.id

    LEFT JOIN insurances i
        ON ip.insu_id = i.id

    WHERE o.date = '$date'
      AND o.deleted = 0
      AND dc.client_id IS NULL
      AND UPPER(TRIM(i.insurance)) = 'MUSA'

    ORDER BY o.voucher_rssb
");
?>

<div class="container-fluid">

    <!-- 🔷 Filter Card -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body">
            <form class="row g-3 align-items-end" method="post">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Select Date</label>
                    <input type="date" class="form-control" value="<?= $date ?>" name="date">
                </div>

                <div class="col-md-2">
                    <button type="submit" name="code" class="btn btn-danger w-100">
                        Ok
                    </button>
                </div>

                <div class="col-md-4 text-muted">
                    <small>
                        Patients WITHOUT Diagnostic on:
                        <strong><?= $date ?></strong>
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

            while ($row = mysqli_fetch_assoc($query)) {

              $i++;
              $id = $row['client_id'];

              /* Get service */
              $serviceResult = mysqli_query($link, "
                                SELECT service 
                                FROM orders 
                                WHERE client_id = '$id'
                                  AND date = '$date'
                                LIMIT 1
                            ");

              $service = mysqli_fetch_assoc($serviceResult);

              $serviceLabel = match ($service['service'] ?? '') {
                "1"  => 'OPD ADULTS',
                "2"  => 'CPN',
                "3"  => 'IPD',
                "4"  => 'PF',
                "5"  => 'Maternity',
                "6"  => 'ARV',
                "7"  => 'OPD KIDS',
                "8"  => 'SURGERY',
                "9"  => 'DENTISTRY',
                "10" => 'NCDs',
                "11" => 'MENTAL HEALTH',
                "12" => 'BABYL',
                default => 'Unknown'
              };
            ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td><?= $row['client_id'] ?></td>
                            <td class="fw-semibold">
                                <?= strtoupper($row['beneficiary'] ?? '') ?>
                            </td>
                            <td><?= $row['voucher_rssb'] ?></td>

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
                                <?php
                  $printedCheck = mysqli_query($link, "
                                        SELECT printed 
                                        FROM orders 
                                        WHERE date = '$date'
                                          AND client_id = '$id'
                                          AND printed = 0
                                    ");

                  echo mysqli_num_rows($printedCheck) > 0
                    ? '<span class="badge bg-warning text-dark">Not Printed</span>'
                    : '<span class="badge bg-primary">Printed</span>';
                  ?>
                            </td>

                            <td>
                                <?php
                  $statusCheck = mysqli_query($link, "
                                        SELECT cache 
                                        FROM orders 
                                        WHERE date = '$date'
                                          AND client_id = '$id'
                                          AND (cache = 0 OR cache = 2)
                                    ");

                  echo mysqli_num_rows($statusCheck) > 0
                    ? '<span class="badge bg-danger">Not Completed</span>'
                    : '<span class="badge bg-info text-dark">Completed</span>';
                  ?>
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