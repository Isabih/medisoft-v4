<?php
require_once(__DIR__ . '/../../link2.php');

header("Content-Type: application/json");
// Fetch from address table
$sql = "SELECT hospital, hc FROM address";
$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

// Return JSON
echo json_encode($data);
?>