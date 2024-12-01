<?php
// Database credentials
include '../link.php';

try {

    // Fetch data
    $stmt = $dbh->query("SELECT * FROM encounters ORDER BY date DESC");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return JSON response
    echo json_encode($data);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
