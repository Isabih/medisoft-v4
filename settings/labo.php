<?php
require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "../../link2.php";
$db = new Database();
$conn = $db->connect();


// Handle AJAX toggle update
if (isset($_POST['toggle_update'])) {

  $id = $_POST['id'];       // settings.id
  $status = $_POST['status']; // 1 or 0

  $stmt = $conn->prepare("UPDATE settings SET status = :status WHERE id = :id");
  $stmt->execute([
    ':status' => $status,
    ':id' => $id
  ]);

  echo "success";
  exit;
}


// Load all settings + name
$sql = "SELECT s.id, s.status, sl.name
        FROM settings s
        JOIN settings_list sl ON sl.id = s.settings_list_id
        WHERE s.service = 22
        ORDER BY sl.name ASC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .switch {
      position: relative;
      display: inline-block;
      width: 55px;
      height: 28px;
    }

    .switch input {
      display: none;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 34px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 22px;
      width: 22px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked+.slider {
      background-color: #0d6efd;
    }

    input:checked+.slider:before {
      transform: translateX(26px);
    }
  </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../php/reports-header.php";
      createHeaderDash('home', 'Dashboard', 'Underconstraction');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="container mt-4">

          <h3 class="mb-4">Activate / Deactivate Settings</h3>

          <table class="table table-bordered table-striped bg-white">
            <thead class="table-dark">
              <tr>
                <th width="70%">Setting Name</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>

              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['name']) ?></td>
                  <td>
                    <label class="switch">
                      <input type="checkbox"
                        class="toggleSwitch"
                        data-id="<?= $row['id'] ?>"
                        <?= $row['status'] == 1 ? "checked" : "" ?>>
                      <span class="slider"></span>
                    </label>
                  </td>
                </tr>
              <?php endforeach; ?>

            </tbody>
          </table>

        </div>

      </div>

    </div>
  </div>

  <script src="<?= ms_vendor('jquery') ?>"></script>

  <script>
    $(".toggleSwitch").on("change", function() {
      let id = $(this).data("id");
      let status = $(this).is(":checked") ? 1 : 0;

      $.post("labo.php", {
        toggle_update: 1,
        id: id,
        status: status
      });
    });
  </script>

</body>

</html>