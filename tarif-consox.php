<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <script src="js/manage_products.js"></script>
</head>    
<?php
session_start();
if (!$_SESSION['valid_user']) {
  exit("Unauthorized");
}

include(__DIR__ . '/link.php');

// ================= OLD LOGIC (UNCHANGED) =================

// UPDATE
if (isset($_POST['tarif'])) {
  $id = $_POST['pid'];
  $new = $_POST['tarif'];
  $date = date('Y-m-d');

  mysqli_query($link, "UPDATE consommables 
    SET unit_price ='$new', date='$date', verified=0  
    WHERE id =$id");

//   exit;
}

// DELETE
if (isset($_POST['mid'])) {
  // Delete is limited to admin / accountant / titulaire (pricingx.php hides the button for others)
  $__role = strtolower(trim((string)($_SESSION['post'] ?? '')));
  if (!in_array($__role, ['admin', 'accountant', 'titulaire'], true)) { exit('Forbidden'); }
  $mid = $_POST['mid'];

  mysqli_query($link, "DELETE FROM consommables WHERE id='$mid'");

//   exit;
}

// ADD
if (isset($_POST['item']) && ($_POST['unityp'])) {
  $item = $_POST['item'];
  $assure = $_POST['insured'];
  $medical = $_POST['medical'];
  $unityp = $_POST['unityp'];
  $date = date('Y-m-d');

  if ($medical == 'non-med') {
    mysqli_query($link, "INSERT INTO consommables 
      (name_consommable,type,full_desc,code, unit_price, date, insured)  
      VALUES ('$item','$medical','No Comment','00000', '$unityp', '$date', $assure)");
  } else {
    mysqli_query($link, "INSERT INTO consommables 
      (name_consommable,type,full_desc,code, unit_price, date, insured)  
      VALUES ('$item','$medical','No Comment', '00000', '$unityp', '$date', $assure)");
  }

//   exit;
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">🧴 CONSUMABLES</h5>
    </div>

    <div class="card-body">

        <!-- ADD FORM -->
        <form id="addConsoForm" class="row g-3 mb-3" method="POST">
            <div class="col-md-4">
                <input type="text" name="item" class="form-control" placeholder="New consumable" required>
            </div>

            <div class="col-md-2">
                <select name="medical" class="form-control">
                    <option value="med">Medical</option>
                    <option value="non-med">Non Medical</option>
                </select>
            </div>

            <div class="col-md-2">
                <select name="insured" class="form-control">
                    <option value="1">Yes</option>
                    <option value="0">No</option>
                </select>
            </div>

            <div class="col-md-2">
                <input type="number" name="unityp" class="form-control" placeholder="Price" required>
            </div>

            <div class="col-md-2">
                <button class="btn btn-success w-100">✔ Add</button>
            </div>
        </form>

        <!-- SEARCH -->
        <div class="mb-3">
            <input type="text" class="form-control" placeholder="Search Consumable" id="searchInput">
        </div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">

                <thead class="table-dark text-center">
                    <tr>
                        <th>No</th>
                        <th>Designation</th>
                        <th>Medical</th>
                        <th>Insured</th>
                        <th>Actual Price</th>
                        <th>New Price</th>
                        <th colspan="2">Actions</th>
                    </tr>
                </thead>

                <tbody id="tableBody">
                    <?php
          $i = 0;
          $res = mysqli_query($link, "SELECT * FROM consommables ORDER BY name_consommable ASC");

          while ($row = mysqli_fetch_assoc($res)) {
            $i++;
            $d = date('Y-m-d');

            $bg = "";
            if ($d == $row['date']) $bg = "table-success";
            elseif ($i % 2 == 0) $bg = "table-light";
          ?>

                    <tr class="<?= $bg ?>">

                        <td><?= $i ?></td>
                        <td><?= $row['name_consommable'] ?></td>
                        <td><?= $row['type'] ?></td>
                        <td><?= $row['insured'] == '1' ? 'Yes' : 'No' ?></td>
                        <td><?= $row['unit_price'] ?></td>

                        <!-- UPDATE -->
                        <td>
                            <form class="updateConsoForm d-flex gap-2" method="POST">
                                <input type="text" name="tarif" class="form-control form-control-sm" required>
                                <input type="hidden" name="pid" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-primary">✔</button>
                            </form>
                        </td>

                        <!-- DELETE -->
                        <td>
                            <form class="deleteConsoForm" method="POST">
                                <input type="hidden" name="mid" value="<?= $row['id'] ?>">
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