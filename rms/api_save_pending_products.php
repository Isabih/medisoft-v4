<?php
include(__DIR__ . '/../link.php');
global $dbh;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$inputData = json_decode(file_get_contents('php://input'), true);

if (!isset($inputData['ids']) || !is_array($inputData['ids']) || empty($inputData['ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No product IDs provided']);
    exit;
}

try {
    $dbh->beginTransaction();
    
    $savedCount = 0;
    $errors = [];
    
    foreach ($inputData['ids'] as $pendingId) {
        $query = "SELECT npc_code, material_description, material_type, program 
                  FROM rms_products_pending WHERE id = ? AND approved = FALSE";
        
        $stmt = $dbh->prepare($query);
        $stmt->execute([$pendingId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $errors[] = "Product ID {$pendingId} not found or already approved";
            continue;
        }
        
        $checkStmt = $dbh->prepare("SELECT id FROM rms_products WHERE npc_code = ?");
        $checkStmt->execute([$product['npc_code']]);
        $existing = $checkStmt->fetch();
        
        if (!$existing) {
            $insertStmt = $dbh->prepare("
                INSERT INTO rms_products (npc_code, material_description, material_type, program)
                VALUES (?, ?, ?, ?)
            ");
            
            $insertStmt->execute([
                $product['npc_code'],
                $product['material_description'],
                $product['material_type'],
                $product['program']
            ]);
        }
        
        $approveStmt = $dbh->prepare("UPDATE rms_products_pending SET approved = TRUE WHERE id = ?");
        $approveStmt->execute([$pendingId]);
        
        $savedCount++;
    }
    
    $dbh->commit();
    
    $response = [
        'success' => true,
        'savedCount' => $savedCount,
        'totalProcessed' => count($inputData['ids'])
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $dbh->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Transaction failed: ' . $e->getMessage()
    ]);
}
?>
