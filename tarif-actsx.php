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

// ================= SAVE / DELETE / ADD =================
// 24 Nov 2026: the price update failed for EVERY act ("Not saved — the server refused the change") because it set
// acts.verified, a column the acts table does not have (products and consommables have it). PHP 8 turns the SQL
// error into a fatal error, which pricingx.php reports as refused. Now: prepared statements, numbers validated,
// `verified` set only when the column exists (db/migrations/2026_11_24_acts_verified.sql adds it), and a clear
// "Error: ..." text on failure (pricingx.php shows that as Not saved).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** A price from the form: a number >= 0 ("1,350" and spaces accepted), or null when it is not one. */
function hz_act_price($v): ?float
{
  $v = str_replace([',', ' '], '', trim((string) $v));
  if ($v === '' || !is_numeric($v) || (float) $v < 0) return null;
  return round((float) $v, 2);
}
function hz_act_has_verified(mysqli $link): bool
{
  $r = mysqli_query($link, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'acts' AND column_name = 'verified'");
  return (int) mysqli_fetch_row($r)[0] > 0;
}
function hz_act_fail(string $msg): void
{
  http_response_code(422);
  exit('Error: ' . $msg);
}

try {
  // UPDATE (the price cells of pricingx.php; MUSA is posted as "tta")
  if (isset($_POST['tta'])) {
    $id = (int) ($_POST['pid'] ?? 0);
    if ($id <= 0) hz_act_fail('act id missing');
    $p = [];
    foreach (['ta' => 'tta', 'tb' => 'tb', 'tc' => 'tc', 'td' => 'td', 'te' => 'te'] as $col => $field) {
      $p[$col] = hz_act_price($_POST[$field] ?? '');
      if ($p[$col] === null) hz_act_fail(strtoupper($col) . ' price must be a number, 0 or more');
    }
    $date = date('Y-m-d');
    $sql = 'UPDATE acts SET ta = ?, tb = ?, tc = ?, td = ?, te = ?, date = ?' . (hz_act_has_verified($link) ? ', verified = 0' : '') . ' WHERE act_id = ?';
    $st = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($st, 'dddddsi', $p['ta'], $p['tb'], $p['tc'], $p['td'], $p['te'], $date, $id);
    mysqli_stmt_execute($st);
  }

  // DELETE
  if (isset($_POST['mid'])) {
    // Delete is limited to admin / accountant / titulaire (pricingx.php hides the button for others)
    $__role = strtolower(trim((string)($_SESSION['post'] ?? '')));
    if (!in_array($__role, ['admin', 'accountant', 'titulaire'], true)) { exit('Forbidden'); }
    $mid = (int) $_POST['mid'];
    $st = mysqli_prepare($link, 'DELETE FROM acts WHERE act_id = ?');
    mysqli_stmt_bind_param($st, 'i', $mid);
    mysqli_stmt_execute($st);
  }

  // ADD
  if (isset($_POST['cat']) && isset($_POST['ta']) && $_POST['ta'] !== '') {
    $item = trim((string) ($_POST['act'] ?? ''));
    if ($item === '') hz_act_fail('the act name is required');
    $category = trim((string) $_POST['cat']);
    $assure = ((string) ($_POST['insured'] ?? '1')) === '0' ? 0 : 1;
    $p = [];
    foreach (['ta', 'tb', 'tc', 'td', 'te'] as $col) {
      $raw = $_POST[$col] ?? '';
      $p[$col] = ($col !== 'ta' && trim((string) $raw) === '') ? 0.0 : hz_act_price($raw);   // only MUSA is required on the form
      if ($p[$col] === null) hz_act_fail(strtoupper($col) . ' price must be a number, 0 or more');
    }
    $date = date('Y-m-d');
    $st = mysqli_prepare($link, 'INSERT INTO acts (act_old, act, type, ta, tb, tc, td, te, insured, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($st, 'sssdddddis', $item, $item, $category, $p['ta'], $p['tb'], $p['tc'], $p['td'], $p['te'], $assure, $date);
    mysqli_stmt_execute($st);
  }
} catch (mysqli_sql_exception $e) {
  error_log('[tarif-actsx] ' . $e->getMessage());
  http_response_code(500);
  exit('Error: the database refused the change (' . $e->getMessage() . ')');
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