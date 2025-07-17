<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Include database connection
require_once '../../../link.php';  // Adjust path if necessary

// Fetch POST data safely
$ppfp = $_POST['ppfp'] ?? null;
$fp_method = $_POST['fp_method'] ?? '';

// Validate input
if ($ppfp === null) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required field: ppfp.'
    ]);
    exit;
}

try {
    if ($ppfp == 1) {
        // If PPFP is Yes, insert both ppfp and method
        $stmt = $dbh->prepare("INSERT INTO cpns (ppfp, ppfp_method) VALUES (:ppfp, :ppfp_method)");
        $stmt->execute([
            ':ppfp' => $ppfp,
            ':ppfp_method' => $fp_method
        ]);
    } elseif ($ppfp == 0) {
        // If PPFP is No, insert ppfp and an empty method
        $stmt = $dbh->prepare("INSERT INTO cpns (ppfp, ppfp_method) VALUES (:ppfp, :ppfp_method)");
        $stmt->execute([
            ':ppfp' => $ppfp,
            ':ppfp_method' => ''
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'PPFP data saved successfully.'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
