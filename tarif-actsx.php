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
if (isset($_POST['tta'])) {
  $id = $_POST['pid'];
  $ta = $_POST['tta'];
  $tb = $_POST['tb'];
  $tc = $_POST['tc'];
  $td = $_POST['td'];
  $te = $_POST['te'];
  $date = date('Y-m-d');

  mysqli_query($link, "UPDATE acts 
    SET ta=$ta, tb=$tb, tc=$tc, td=$td, te=$te, date='$date', verified=0 
    WHERE act_id =$id");

//   exit;
}

// DELETE
if (isset($_POST['mid'])) {
  // Delete is limited to admin / accountant / titulaire (pricingx.php hides the button for others)
  $__role = strtolower(trim((string)($_SESSION['post'] ?? '')));
  if (!in_array($__role, ['admin', 'accountant', 'titulaire'], true)) { exit('Forbidden'); }
  $mid = $_POST['mid'];

  mysqli_query($link, "DELETE FROM acts WHERE act_id='$mid'");

//   exit;
}

// ADD
if (isset($_POST['cat']) && ($_POST['ta'])) {
  $item = $_POST['act'];
  $category = $_POST['cat'];
  $assure = $_POST['insured'];
  $ta = $_POST['ta'];
  $tb = $_POST['tb'];
  $tc = $_POST['tc'];
  $td = $_POST['td'];
  $te = $_POST['te'];
  $date = date('Y-m-d');

  mysqli_query($link, "INSERT INTO acts 
    (act_old, act, type, ta, tb, tc, td, te, insured, date) 
    VALUES ('$item','$item','$category',$ta,$tb,$tc,$td,$te,'$assure','$date')");

//   exit;
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">🏥 MEDICAL ACTS</h5>
    </div>

    <div class="card-body">

        <!-- ADD FORM -->
        <form id="addActForm" class="row g-2 mb-3" method="POST">

            <div class="col-md-2">
                <input type="text" name="act" class="form-control" placeholder="Act name" required>
            </div>

            <div class="col-md-2">
                <select name="cat" class="form-control" required>
                    <option value="">Category</option>
                    <option value="laboratoire">laboratoire</option>
                    <option value="soins">soins</option>
                    <option value="consultation">consultation</option>
                    <option value="ambulance">ambulance</option>
                    <option value="hospitalisation">hospitalisation</option>
                    <option value="nfs">NFS</option>
                </select>
            </div>

            <div class="col-md-1">
                <select name="insured" class="form-control">
                    <option value="1">Yes</option>
                    <option value="0">No</option>
                </select>
            </div>

            <div class="col-md-1"><input type="number" name="ta" class="form-control" placeholder="MUSA" required></div>
            <div class="col-md-1"><input type="number" name="tb" class="form-control" placeholder="RSSB"></div>
            <div class="col-md-1"><input type="number" name="tc" class="form-control" placeholder="MMI"></div>
            <div class="col-md-1"><input type="number" name="td" class="form-control" placeholder="P.Insu"></div>
            <div class="col-md-1"><input type="number" name="te" class="form-control" placeholder="Private"></div>

            <div class="col-md-2">
                <button class="btn btn-success w-100">✔ Add</button>
            </div>
        </form>

        <!-- SEARCH -->
        <div class="mb-3">
            <input type="text" class="form-control" placeholder="Search Act" id="searchActInput">
        </div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">

                <thead class="table-dark text-center">
                    <tr>
                        <th>No</th>
                        <th>Designation</th>
                        <th>Type</th>
                        <th>Insured</th>
                        <th>MUSA</th>
                        <th>RSSB</th>
                        <th>MMI</th>
                        <th>P.Insurance</th>
                        <th>Private</th>
                        <th colspan="2">Actions</th>
                    </tr>
                </thead>

                <tbody id="actTableBody">
                    <?php
          $i = 0;
          $res = mysqli_query($link, "SELECT * FROM acts ORDER BY act ASC");

          while ($row = mysqli_fetch_assoc($res)) {
            $i++;
            $bg = ($row['date'] == date('Y-m-d')) ? "table-success" : "";
          ?>

                    <tr class="<?= $bg ?>">

                        <td><?= $i ?></td>
                        <td><?= $row['act'] ?></td>
                        <td><?= $row['type'] ?></td>
                        <td><?= $row['insured'] == '1' ? 'Yes' : 'No' ?></td>

                        <!-- UPDATE -->
                        <td><input type="number" form="f<?= $i ?>" name="tta" value="<?= $row['ta'] ?>"
                                class="form-control form-control-sm"></td>
                        <td><input type="number" form="f<?= $i ?>" name="tb" value="<?= $row['tb'] ?>"
                                class="form-control form-control-sm"></td>
                        <td><input type="number" form="f<?= $i ?>" name="tc" value="<?= $row['tc'] ?>"
                                class="form-control form-control-sm"></td>
                        <td><input type="number" form="f<?= $i ?>" name="td" value="<?= $row['td'] ?>"
                                class="form-control form-control-sm"></td>
                        <td><input type="number" form="f<?= $i ?>" name="te" value="<?= $row['te'] ?>"
                                class="form-control form-control-sm"></td>

                        <!-- FORM -->
                        <td>
                            <form id="f<?= $i ?>" class="updateActForm" method="POST">
                                <input type="hidden" name="pid" value="<?= $row['act_id'] ?>">
                                <button class="btn btn-sm btn-primary">✔</button>
                            </form>
                        </td>

                        <!-- DELETE -->
                        <td>
                            <form class="deleteActForm" method="POST">
                                <input type="hidden" name="mid" value="<?= $row['act_id'] ?>">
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