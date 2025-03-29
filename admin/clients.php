<?php
require_once '../link2.php'; // Ensure this path is correct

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
  "nida_0" => "SELECT COUNT(*) AS count FROM clients WHERE nida = '0'",
  "nida_less_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) < 16 AND nida <> '0'",
  "nida_more_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) > 16",
  "nida_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) = 16",
  "duplicate_nida" => "SELECT COUNT(*) AS count FROM (SELECT nida FROM clients GROUP BY nida HAVING COUNT(nida) > 1) AS duplicates",
  "nida_start_pt" => "SELECT COUNT(*) AS count FROM clients WHERE nida LIKE 'TP%'",
  "nida_numeric_16" => "SELECT COUNT(*) AS count FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$'",
  "unique_nida_numeric_16" => "SELECT COUNT(*) AS count FROM (SELECT nida FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' GROUP BY nida HAVING COUNT(nida) = 1) AS unique_nidas",
  "total_insured" => "SELECT COUNT(*) AS count FROM clients WHERE insurance IS NOT NULL AND insurance <> ''",
  "unique_nida_numeric_16_insured" => "SELECT COUNT(*) AS count FROM (SELECT nida FROM clients WHERE LENGTH(nida) = 16 AND nida REGEXP '^[0-9]{16}$' AND insurance IS NOT NULL AND insurance <> '' GROUP BY nida HAVING COUNT(nida) = 1) AS insured_unique_nidas"
];

$counts = [];
foreach ($queries as $key => $sql) {
  $stmt = $pdo->query($sql);
  $counts[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
}

// Get total clients and total insured clients
$total_clients = $counts["total_records"] ?: 1; // Avoid division by zero
$total_insured = $counts["total_insured"] ?: 1; // Avoid division by zero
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
    <!-- Header Card: Total Clients -->
    <div class="row mb-4">
      <div class="col-md-12">
        <div class="card text-white bg-success shadow">
          <div class="card-body text-center">
            <h4 class="card-title">Total Clients</h4>
            <p class="card-text display-3"><?php echo $counts["total_records"]; ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Cards for NIDA Conditions -->
    <div class="row bg-light p-3 rounded shadow">
      <?php
      $cards = [
        "NIDA = 0" => "nida_0",
        "NIDA < 16 chars" => "nida_less_16",
        "NIDA > 16 chars" => "nida_more_16",
        "NIDA = 16 chars" => "nida_16",
        "Duplicate NIDA" => "duplicate_nida",
        "NIDA starts with PT" => "nida_start_pt",
        "NIDA 16-digit numeric" => "nida_numeric_16",
        "Unique NIDA 16-digit numeric" => "unique_nida_numeric_16"
      ];

      foreach ($cards as $title => $key) {
        $count = $counts[$key];
        $percentage = number_format(($count / $total_clients) * 100, 2);
        echo '<div class="col-md-4 mb-3">
                <div class="card text-white bg-primary shadow">
                    <div class="card-body text-center">
                        <h5 class="card-title">' . $title . '</h5>
                        <p class="card-text display-4">' . $count . '</p>
                        <p class="small">(' . $percentage . '% of total)</p>
                    </div>
                </div>
              </div>';
      }

      // Add Unique NIDA Numeric 16 (Insured) card
      $unique_nida_insured = $counts["unique_nida_numeric_16_insured"];
      $unique_nida_insured_percentage = number_format(($unique_nida_insured / $total_insured) * 100, 2);
      ?>
      
      <div class="col-md-4 mb-3">
        <div class="card text-white bg-danger shadow">
          <div class="card-body text-center">
            <h5 class="card-title">Unique NIDA 16-digit Numeric (Insured)</h5>
            <p class="card-text display-4"><?php echo $unique_nida_insured; ?></p>
            <p class="small">(<?php echo $unique_nida_insured_percentage; ?>% of insured)</p>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>

</html>
