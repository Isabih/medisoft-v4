<?php
require '../../link_postgres.php';

$db = new Database();
$conn = $db->connect();

// Fetch all insurances
$insurances = [];
try {
  $query = "SELECT insurance_id, insurance_name FROM insurance ORDER BY insurance_id ASC";
  $insurances = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $message = "❌ Error fetching data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>View Insurances</title>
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
    <a href="../dashboard.php">🏠 Dashboard</a>
    <a href="add_new_insurance.php">➕ Add Insurance</a>
    <a href="view_insurances.php" class="bg-secondary">📋 View Insurances</a>
  </div>

  <!-- Content -->
  <div class="content">
    <h2 class="mb-4">Existing Insurances</h2>

    <div class="card">
      <div class="card-body">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Insurance Name</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($insurances)): ?>
              <?php foreach ($insurances as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['insurance_id']) ?></td>
                  <td><?= htmlspecialchars($row['insurance_name']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="2">No insurances found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</body>

</html>