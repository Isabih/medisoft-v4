<?php
/**
 * API endpoint to get pending new products that haven't been reviewed yet
 */

include(__DIR__ . '/../link.php');
global $dbh;

header('Content-Type: application/json');

try {
    $query = "SELECT id, npc_code, material_description, material_type, program, fetched_date 
              FROM rms_products_pending 
              WHERE approved = FALSE 
              ORDER BY fetched_date DESC";
    
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Count by program
    $countByProgram = [];
    foreach ($products as $product) {
        $program = $product['program'];
        if (!isset($countByProgram[$program])) {
            $countByProgram[$program] = 0;
        }
        $countByProgram[$program]++;
    }
    
    echo json_encode([
        'success' => true,
        'total' => count($products),
        'countByProgram' => $countByProgram,
        'products' => $products
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
