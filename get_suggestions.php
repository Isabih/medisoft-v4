<?php
include __DIR__ . '/link.php';

if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit;
}

$q = trim(mysqli_real_escape_string($link, $_GET['q']));

$sql = "SELECT nida, CONCAT(beneficiary, ' ', chef) AS name 
        FROM patients 
        WHERE nida LIKE '%$q%' 
        LIMIT 10";

$result = mysqli_query($link, $sql);
$suggestions = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $suggestions[] = [
            'nida' => $row['nida'],
            'name' => $row['name']
        ];
    }
}

echo json_encode($suggestions);
mysqli_close($link);
