<?php
// Include your database class
require_once  __DIR__ . '/../link2.php';

// Create a database connection
$database = new Database();
$pdo = $database->connect();

// Search function
$search_id = isset($_GET['id']) ? $_GET['id'] : '';

if (!empty($search_id)) {
  // Fetch family by ID
  $stmt = $pdo->prepare('SELECT * FROM eligible_families WHERE id = ?');
  $stmt->execute([$search_id]);
  $family = $stmt->fetch();

  if ($family) {
    $current_date = date('Y-m-d');
    $registration_date = DateTime::createFromFormat('d/m/Y', $family['fam_reg_date'])->format('Y-m-d');
    $paid_percent = str_replace('%', '', $family['paid_percent']);

    // Check if registration expired (after 1 year + 30 days)
    $grace_period_end = date('Y-m-d', strtotime($registration_date . ' +1 year +30 days'));
    $expired = $current_date > $grace_period_end;

    // Set eligibility
    if ($paid_percent == '100' && !$expired) {
      $eligibility = "YEMEREWE KWIVUZA";
    } else {
      $eligibility = "Not Eligible";
    }
  } else {
    // Redirect to Add New Patient
    header('Location: add_new_patient.php');
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Check Eligibility</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="p-4">

  <div class="container">
    <h2>Eligibility Check</h2>

    <form method="get" class="mb-4">
      <div class="input-group">
        <input type="text" name="id" class="form-control" placeholder="Enter Family ID" required>
        <button type="submit" class="btn btn-primary">Check</button>
      </div>
    </form>

    <?php if (!empty($search_id) && $family): ?>
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Family ID: <?= htmlspecialchars($family['id']) ?></h5>
          <p>Amount to Pay: <?= htmlspecialchars($family['amount_to_pay']) ?></p>
          <p>Paid: <?= htmlspecialchars($family['paid']) ?></p>
          <p>Paid Percent: <?= htmlspecialchars($family['paid_percent']) ?></p>
          <p>Family Registration Date: <?= htmlspecialchars($family['fam_reg_date']) ?></p>
          <p><strong>Eligibility Status: <?= $eligibility ?></strong></p>

          <?php if ($eligibility == "YEMEREWE KWIVUZA"): ?>
            <a href="details.php?id=<?= htmlspecialchars($family['id']) ?>" class="btn btn-success">Go to Details</a>
          <?php else: ?>
            <div class="alert alert-warning mt-2">Patient is not eligible. Please verify payment or update record.</div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

</body>

</html>