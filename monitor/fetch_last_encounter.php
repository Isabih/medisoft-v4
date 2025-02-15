<?php
// Database connection (update credentials)
// $pdo = new PDO("mysql:host=YOUR_HOST;dbname=YOUR_DB;charset=utf8mb4", "YOUR_USER", "YOUR_PASSWORD");
// $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
include '../link.php';
// Fetch the last uploaded encounter
$query = "
    SELECT type, date, rhie_uploaded_at 
    FROM encounters 
    WHERE rhie_status = 1 
    ORDER BY rhie_uploaded_at DESC 
    LIMIT 1";

$stmt = $dbh->prepare($query);
$stmt->execute();
$lastEncounter = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lastEncounter) {
    echo json_encode($lastEncounter);
} else {
    echo json_encode(["error" => "No uploaded encounters found."]);
}
?>
