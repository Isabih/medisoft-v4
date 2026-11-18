<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/jquery.js"></script>
    <script src="js/jquery.dataTables.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <script src="js/manage_products.js"></script>
</head>    
<?php
session_start();
if (!$_SESSION['valid_user']) {
    exit("Unauthorized");
}

include(__DIR__ . '/link.php');

// detect ajax
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// ================= OLD LOGIC =================

// UPDATE
if (isset($_POST['tarif'])) {
    $id = $_POST['pid'];
    $date = date('Y-m-d');
    $PA = $_POST['tarif'];
    $PV = $PA + (20 * $PA) / 100;

    $qry = mysqli_query($link, "UPDATE products SET unit_price =$PV, date='$date', verified=0 WHERE prod_id =$id");
    if(!$qry){ die("Error: " . mysqli_error($link)); }

    if ($isAjax) {
        echo "ok";
        exit;
    }
}

// DELETE
if (isset($_POST['mid'])) {
    // Delete is limited to admin / accountant / titulaire (pricingx.php hides the button for others)
    $__role = strtolower(trim((string)($_SESSION['post'] ?? '')));
    if (!in_array($__role, ['admin', 'accountant', 'titulaire'], true)) { exit('Forbidden'); }
    $mid = $_POST['mid'];

    mysqli_query($link, "DELETE FROM products WHERE prod_id='$mid'");

    if ($isAjax) {
        echo "ok";
        exit;
    }
}

// ADD
if (isset($_POST['description']) && ($_POST['unit_price'])) {
    $item = $_POST['description'];
    $code = $_POST['code'];
    $assure = $_POST['insured'];
    $type = $_POST['type'];
    $date = date('Y-m-d');
    $PA = $_POST['unit_price'];
    $PV = $PA + (20 * $PA) / 100;

    mysqli_query($link, "INSERT INTO products 
    (description, type, full_desc, code, unit_price, date, insured) 
    VALUES ('$item', '$type', '$item', $code, $PV, '$date', '$assure')");

    if ($isAjax) {
        echo "ok";
        exit;
    }
}

?>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">💊 MEDICAMENTS</h5>
    </div>

    <div class="card-body">

        <!-- ADD FORM -->
        <form id="addForm" class="row g-3 mb-4" method="POST">
            <div class="col-md-5">
                <input type="text" name="description" class="form-control" placeholder="New medicament" required>
            </div>

            <input type="hidden" name="full_desc">
            <input type="hidden" name="code" value="0000">
            <input type="hidden" name="type" value="med">

            <div class="col-md-2">
                <select name="insured" class="form-select form-control">
                    <option value="1">Yes</option>
                    <option value="0">No</option>
                </select>
            </div>

            <div class="col-md-2">
                <input type="number" name="unit_price" class="form-control" placeholder="Buying price" required>
            </div>

            <div class="col-md-2">
                <button class="btn btn-success w-100">✔ Add</button>
            </div>
        </form>
        <div class="mb-3">
            <input type="text" class="form-control" placeholder="Search Medicament" id="searchMedInput">
        </div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle" id="tarifTable">

                <thead class="table-dark text-center">
                    <tr>
                        <th>No</th>
                        <th>Designation</th>
                        <th>Insured?</th>
                        <th>Buying Price</th>
                        <th>20%</th>
                        <th>Selling Price</th>
                        <th>New Buying Price</th>
                        <!-- <th>✏</th> -->
                        <th>🗑</th>
                    </tr>
                </thead>

                <tbody id="medTableBody">
                    <?php
                    $i = 0;
                    $res = mysqli_query($link, "SELECT * FROM products ORDER BY description ASC");

                    while ($row = mysqli_fetch_assoc($res)) {
                        $i++;
                        $d = date('Y-m-d');

                        $pv = $row['unit_price'];
                        $pa = round($pv / 1.2, 0);
                        $percent = round($pa * 0.2, 0);

                        // row color logic (OLD)
                        $bg = "";
                        if ($d == $row['date']) $bg = "table-success";
                        elseif ($i % 2 == 0) $bg = "table-light";
                    ?>

                        <tr class="<?= $bg ?>">

                            <td><?= $i ?></td>
                            <td><?= $row['description'] ?></td>

                            <td>
                                <?= $row['insured'] == '1' ? 'Yes' : 'No' ?>
                            </td>

                            <td><?= $pa ?></td>
                            <td><?= $percent ?></td>
                            <td><strong><?= $pv ?></strong></td>

                            <!-- UPDATE -->
                            <td>
                                <form class="updateForm d-flex gap-2" method="POST">
                                    <input type="number" name="tarif" class="form-control form-control-sm" required>
                                    <input type="hidden" name="pid" value="<?= $row['prod_id'] ?>">
                                    <button class="btn btn-sm btn-primary">✔</button>
                                </form>
                            </td>

                            <!-- EDIT (KEEP OLD MODAL LINK) -->
                            <!-- <td>
                                <a href="tarifx.php?pid=<?= $row['prod_id'] ?>" class="btn btn-sm btn-warning">✏</a>
                            </td> -->



                            <!-- DELETE -->
                            <td>
                                <form class="deleteForm" method="POST">
                                    <input type="hidden" name="mid" value="<?= $row['prod_id'] ?>">
                                    <button class="btn btn-sm btn-danger">🗑</button>
                                </form>
                            </td>

                        </tr>

                    <?php } ?>
                </tbody>

            </table>
        </div>

    </div>
</div>