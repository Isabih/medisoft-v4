<?php
$date = date('Y-m-d'); // Current date

try {
  // Database connection ($dbh) should already be established
  if (!$dbh) {
    die("Database connection failed!");
  }

  // Prepare the query
  $stmt = $dbh->prepare("SELECT upid FROM upids WHERE status IN (0, 1, 3) AND DATE(created_at) = :date");
  $stmt->bindParam(':date', $date, PDO::PARAM_STR);

  // Execute the query
  if (!$stmt->execute()) {
    print_r($stmt->errorInfo()); // Print SQL errors
    exit;
  }

  // Fetch results
  $upids = $stmt->fetchAll(PDO::FETCH_COLUMN);

  // Check if any rows are returned
  if (empty($upids)) {
    echo "No data found for the given date: $date";
  } else {
    foreach ($upids as $upid) {
      echo $upid . "<br>";
    }
  }
} catch (PDOException $e) {
  echo "Error: " . $e->getMessage();
}

// 241201-0022-7549
