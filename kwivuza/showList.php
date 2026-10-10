<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// error_reporting(1 | 0);
require __DIR__ . '/../link.php';
$date = $_POST['date'] ?? date('Y-m-d');
$query = mysqli_query($link, "SELECT DISTINCT orders.client_id,orders.voucher_rssb FROM orders,patients WHERE orders.date = '$date' AND orders.deleted = 0 AND orders.client_id = patients.patient_id AND patients.insurance_id IN (1,2,3) ORDER BY orders.voucher_rssb");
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
                    <button type="submit" name="code" class="btn btn-success w-100">
                        Ok </button>
                </div>

                <div class="col-md-4 text-muted">
                    <small>Showing results for: <strong><?= $date ?></strong></small>
                </div>
            </form>

        </div>
    </div>

    <!-- 🔷 Table Card -->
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
                            <th>Diagnostic</th>
                            <th>Recorded</th>
                            <th>Printed</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
            $i = 0;
            while ($row = mysqli_fetch_array($query)) {
              $i++;
              $id = $row['client_id'];

              $clients = mysqli_query($link, "
                                SELECT beneficiary, insurance
                                FROM patients p
                                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                                LEFT JOIN insurances i ON ip.insu_id = i.id
                                WHERE patient_id = '$id'
                                AND p.insurance_id IN (1,2,3)
                            ");

              $diagnostics = mysqli_query($link, "
                                SELECT english, date 
                                FROM diag_client, diags 
                                WHERE diag_client.client_id ='$id'
                                AND diag_client.diag_id=diags.id 
                                AND diag_client.date ='$date'
                            ");

              $diagnostic = mysqli_fetch_array($diagnostics);
              $client = mysqli_fetch_array($clients);

              if (trim(strtoupper($client['insurance'])) == 'MUSA'):
            ?>
                        <tr>
                            <td><?= $i ?></td>
                            <td><?= $row['client_id'] ?></td>
                            <td class="fw-semibold"><?= strtoupper($client['beneficiary']) ?></td>
                            <td><?= $row['voucher_rssb'] ?></td>

                            <td>
                                <?php if (!empty($diagnostic['english'] ?? null)) : ?>
                                <span class="badge bg-success">Available</span>
                                <?php else : ?>
                                <span class="badge bg-secondary">No Diagnostic</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= $row['voucher_rssb'] == 0
                      ? '<span class="badge bg-danger">Not Recorded</span>'
                      : '<span class="badge bg-success">Recorded</span>' ?>
                            </td>

                            <td>
                                <?php
                    $query5 = mysqli_query($link, "
                                    SELECT printed 
                                    FROM orders 
                                    WHERE date = '$date' 
                                    AND client_id = '$id' 
                                    AND printed = 0
                                ");

                    if (mysqli_num_rows($query5) > 0) {
                      echo '<span class="badge bg-warning text-dark">Not Printed</span>';
                    } else {
                      echo '<span class="badge bg-primary">Printed</span>';
                    }
                    ?>
                            </td>

                            <td>
                                <?php
                    $query5 = mysqli_query($link, "
                                    SELECT cache 
                                    FROM orders 
                                    WHERE date = '$date' 
                                    AND client_id = '$id' 
                                    AND (cache = 0 OR cache = 2)
                                ");

                    if (mysqli_num_rows($query5) > 0) {
                      echo '<span class="badge bg-danger">Not Completed</span>';
                    } else {
                      echo '<span class="badge bg-info text-dark">Completed</span>';
                    }
                    ?>
                            </td>
                        </tr>
                        <?php
              endif;
            }
            ?>
                        <?php if ($i === 0): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No patients received on this date: <?= $date ?>.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>