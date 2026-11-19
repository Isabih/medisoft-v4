<?php
require_once  __DIR__ . '/../link2.php'; // Ensure this path is correct

// Initialize database connection
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

// Query to get counts based on conditions
$queries = [
  "total_records" => "SELECT COUNT(*) AS count FROM clients",
  "unique_nida_numeric_16" => "SELECT COUNT(*) AS count FROM (SELECT nida FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' GROUP BY nida HAVING COUNT(nida) = 1) AS unique_nidas",
  "total_insured" => "SELECT COUNT(*) AS count FROM clients WHERE insurance IS NOT NULL AND insurance <> ''"
];

$counts = [];
foreach ($queries as $key => $sql) {
  $stmt = $pdo->query($sql);
  $counts[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
}

// Get total clients and total insured clients
$total_unique_nida = $counts["unique_nida_numeric_16"] ?: 1; // Avoid division by zero

// Query to get Unique 16-digit Numeric NIDA by Insurance
$sql_insurance = "SELECT insurance, COUNT(*) AS count FROM (
                    SELECT insurance, nida FROM clients 
                    WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' 
                    AND insurance IS NOT NULL AND insurance <> ''
                    GROUP BY insurance, nida
                  ) AS unique_insured_nidas 
                  GROUP BY insurance";

$stmt_insurance = $pdo->query($sql_insurance);
$insurance_counts = $stmt_insurance->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NIDA Statistics</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    }
  </style>
</head>

<body>
  <div class="container mt-5">
    <div class="row mb-4">
      <div class="col-md-12">
        <div class="card text-white bg-success shadow">
          <div class="card-body text-center">
            <h4 class="card-title">Total Unique 16-digit Numeric NIDA</h4>
            <p class="card-text display-3"><?php echo $counts["unique_nida_numeric_16"]; ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Cards for Insurance-wise Unique NIDA Distribution -->
    <div class="row bg-light p-3 rounded shadow">
      <h3 class="text-center mb-3">Unique 16-digit Numeric NIDA by Insurance</h3>
      <?php
      foreach ($insurance_counts as $row) {
        $insurance = $row["insurance"];
        $count = $row["count"];
        $percentage = number_format(($count / $total_unique_nida) * 100, 2);
        echo '<div class="col-md-4 mb-3">
                <div class="card text-white bg-info shadow">
                  <div class="card-body text-center">
                    <h5 class="card-title">' . htmlspecialchars($insurance) . '</h5>
                    <p class="card-text display-4">' . $count . '</p>
                    <p class="small">(' . $percentage . '% of Unique NIDA)</p>
                  </div>
                </div>
              </div>';
      }
      ?>
    </div>
  </div>
</body>

</html>