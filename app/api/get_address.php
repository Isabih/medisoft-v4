<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(0 | E_ALL);
// require_once should use absolute or validated relative paths
require_once  __DIR__ . '/../../link2.php'; // Adjust if necessary

try {
  // Initialize PDO connection
  $database = new Database();
  $pdo = $database->connect();

  // Format a number with leading zeros (e.g., 3 → "0003")
  function formatNumber(int $num): string
  {
    return str_pad($num, 4, '0', STR_PAD_LEFT);
  }

  /**
   * Fetch facility data from address table
   * @param PDO $pdo
   * @return array|null
   */
  function getFacilityData(PDO $pdo): ?array
  {
    $stmt = $pdo->prepare("SELECT fosaid, hc, district, percentage FROM address WHERE address_id = 1");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  }

  $facilityData = getFacilityData($pdo);

  if ($facilityData) {
    $fosaid = formatNumber((int)($facilityData['fosaid'] ?? 0));
    $hc = htmlspecialchars($facilityData['hc'] ?? 'Unknown Facility', ENT_QUOTES, 'UTF-8');
    $district = htmlspecialchars($facilityData['district'] ?? 'Unknown District', ENT_QUOTES, 'UTF-8');
    $percen = htmlspecialchars($facilityData['percentage'] ?? '0', ENT_QUOTES, 'UTF-8');
    $percentage = htmlspecialchars($facilityData['percentage'] ?? '0', ENT_QUOTES, 'UTF-8');
  } else {
    // Handle case when no data is found
    throw new Exception("Facility data not found in address table.");
  }

  // Output for debugging or return
  // echo json_encode([
  //     'fosaid' => $fosaid,
  //     'hc' => $hc,
  //     'district' => $district,
  //     'percen' => $percen,
  //     'percentage' => $percentage
  // ]);

} catch (PDOException $e) {
  // Log error securely in production
  die("Database error: " . $e->getMessage());
} catch (Exception $e) {
  // Handle general errors
  die("Error: " . $e->getMessage());
}
