<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once __DIR__ . "../../link2.php";
$db = new Database();
$conn = $db->connect();

// Fetch settings_list for dropdown
$stmt = $conn->prepare("SELECT id, name FROM settings_list ORDER BY name ASC");
$stmt->execute();
$settingsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = "";

// Insert into settings_list
if (isset($_POST['add_settings_list'])) {
  $name = $_POST['name'] ?? '';
  $system_id = $_POST['system_id'] ?? '';
  $table_name = $_POST['table_name'] ?? '';

  if (!empty($name) && !empty($system_id) && !empty($table_name)) {
    $sql = "INSERT INTO settings_list (name, system_id, table_name) VALUES (:name, :system_id, :table_name)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
      ':name' => $name,
      ':system_id' => $system_id,
      ':table_name' => $table_name,
    ]);
    $message = "<div class='alert alert-success'>Settings List added successfully!</div>";
  }
}

// Insert into settings
if (isset($_POST['add_settings'])) {
  $settings_list_id = $_POST['settings_list_id'] ?? '';
  $status = $_POST['status'] ?? '';
  $service = $_POST['service'] ?? '';

  if (!empty($settings_list_id) && $status !== "" && !empty($service)) {
    $sql = "INSERT INTO settings (settings_list_id, status, service) VALUES (:settings_list_id, :status, :service)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
      ':settings_list_id' => $settings_list_id,
      ':status' => $status,
      ':service' => $service
    ]);
    $message = "<div class='alert alert-success'>Settings added successfully!</div>";
  }
}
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
      createHeaderDash('home', 'Settings', 'Settings Management');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">

        <div class="container mt-5">

          <?= $message ?>

          <div class="row">

            <!-- LEFT: Insert into settings_list -->
            <div class="col-md-6">
              <div class="card shadow">
                <div class="card-header bg-primary text-white">
                  Add to Settings List
                </div>
                <div class="card-body">

                  <form method="POST">

                    <div class="mb-3">
                      <label class="form-label">Name *</label>
                      <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">System ID *</label>
                      <input type="number" name="system_id" class="form-control" required>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Table Name *</label>
                      <input type="text" name="table_name" class="form-control" placeholder="acts, lab_tests, services..." required>
                    </div>

                    <button type="submit" name="add_settings_list" class="btn btn-success">Add Settings List</button>
                  </form>

                </div>
              </div>
            </div>

            <!-- RIGHT: Insert into settings -->
            <div class="col-md-6">
              <div class="card shadow">
                <div class="card-header bg-secondary text-white">
                  Add Settings Entry
                </div>
                <div class="card-body">

                  <form method="POST">

                    <div class="mb-3">
                      <label class="form-label">Select Settings List *</label>
                      <select name="settings_list_id" class="form-control" required>
                        <option value="">-- Choose --</option>
                        <?php foreach ($settingsList as $sl): ?>
                          <option value="<?= $sl['id'] ?>"><?= htmlspecialchars($sl['name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Service *</label>
                      <select name="service" class="form-control" required>
                        <option value="">-- Choose --</option>
                        <option value="1">OPD</option>
                        <option value="7">PCMI</option>
                        <option value="22">Laboratory</option>
                        <option value="23">Pharmacy</option>
                        <option value="24">Triage</option>
                        <option value="25">Radiology</option>
                      </select>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Status *</label>
                      <select name="status" class="form-control" required>
                        <option value="">-- Choose --</option>
                        <option value="1">Active</option>
                        <option value="0">Not Active</option>
                      </select>
                    </div>

                    <button type="submit" name="add_settings" class="btn btn-primary">Add Setting</button>
                  </form>

                </div>
              </div>
            </div>

          </div>

        </div>
      </div>

    </div>
  </div>
</body>

</html>