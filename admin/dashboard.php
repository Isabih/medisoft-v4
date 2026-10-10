<?php
require '../link_postgres.php';

$db = new Database();
$conn = $db->connect();

// Insert new insurance
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['insurance_name'])) {
    $name = trim($_POST['insurance_name']);

    try {
        $sql = "INSERT INTO insurance (insurance_name) VALUES (:name)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':name', $name);

        if ($stmt->execute()) {
            $message = "✅ Insurance added successfully!";
        } else {
            $message = "❌ Failed to add insurance.";
        }
    } catch (PDOException $e) {
        $message = "❌ Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Insurance</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      display: flex;
      min-height: 100vh;
    }
    .sidebar {
      width: 250px;
      background: #343a40;
      color: #fff;
    }
    .sidebar a {
      color: #ddd;
      text-decoration: none;
      display: block;
      padding: 10px 15px;
    }
    .sidebar a:hover {
      background: #495057;
      color: #fff;
    }
    .content {
      flex: 1;
      padding: 20px;
      background: #f8f9fa;
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <h4 class="p-3">Admin Panel</h4>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="dashboard/add_new_insurance.php" class="bg-secondary">➕ Add Insurance</a>
    <a href="dashboard/view_insurances.php">📋 View Insurances</a>
  </div>

  <!-- Content -->
  <div class="content">
    <h2 class="mb-4">Add New Insurance</h2>

    <?php if (!empty($message)): ?>
      <div class="alert alert-info"><?= $message ?></div>
    <?php endif; ?>

    <div class="card">
      <div class="card-body">
        <form method="POST" action="">
          <div class="mb-3">
            <label for="insurance_name" class="form-label">Insurance Name</label>
            <input type="text" class="form-control" id="insurance_name" name="insurance_name" required>
          </div>
          <button type="submit" class="btn btn-primary">Add Insurance</button>
        </form>
      </div>
    </div>
  </div>

</body>
</html>
