<?php
require_once __DIR__ . '/../link2.php'; // Adjust if needed

if (!isset($_GET['q']) || strlen($_GET['q']) < 4) {
    exit;
}

$q = $_GET['q'];

$db = new Database();
$conn = $db->connect();

// Use LIKE for partial search, and limit results
$stmt = $conn->prepare("
    SELECT patient_id, nida 
    FROM patients 
    WHERE nida LIKE :nida 
    ORDER BY nida ASC 
    LIMIT 10
");

$stmt->execute([':nida' => "%$q%"]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($results) === 0) {
    echo "<div class='list-group-item'>No matches found</div>";
    exit;
}

// Output each result as a clickable list item
foreach ($results as $row) {
    $nida = htmlspecialchars($row['nida']);
    $pid = htmlspecialchars($row['patient_id']);
    echo "<div class='list-group-item nida-result' data-nida='$nida' data-patient='$pid'>$nida (ID: $pid)</div>";
}
