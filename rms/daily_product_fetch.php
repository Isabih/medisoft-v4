<?php
include(__DIR__ . '/../link.php');
global $dbh;

header('Content-Type: application/json');

function getAuthToken() {    
    $authHeader = null;
        
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    }    
    elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }    
    elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (!empty($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        }
    }
        
    if ($authHeader && preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        return trim($matches[1]);
    }
        
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['token'])) {
        return $_POST['token'];
    }
        
    if (!empty($_GET['token'])) {
        return $_GET['token'];
    }
    
    return null;
}

function fetchProductMaster($token) {
    // $baseUrl = 'http://197.243.23.190:8089'; //Testing
    $baseUrl = 'http://197.243.23.190:9099'; // Production
    $url = $baseUrl . '/api/integration/product-master';
    
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => [
                'Accept: application/json',
                'Authorization: Bearer ' . $token
            ],
            'ignore_errors' => true,
            'timeout' => 10
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        return ['success' => false, 'error' => 'Failed to connect to API server'];
    }
    
    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'error' => 'Invalid JSON response from API'];
    }
    
    return ['success' => true, 'data' => $data];
}

function getExistingProducts() {
    global $dbh;
    
    $query = "SELECT npc_code FROM rms_products WHERE npc_code IS NOT NULL";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
return array_flip($products); 
}

function compareAndStoreDifferences($masterProducts, $existingProducts) {
    global $dbh;
    
    $newProducts = [];
    
    if (!is_array($masterProducts)) {
        return ['success' => false, 'error' => 'Invalid master products format'];
    }
        
    foreach ($masterProducts as $program) {
        if (!isset($program['program']) || !isset($program['items'])) {
            continue;
        }
        
        foreach ($program['items'] as $item) {
            $npcCode = $item['npcCode'] ?? '';
                        
            if ($npcCode && !isset($existingProducts[$npcCode])) {
                $newProducts[] = [
                    'program' => $program['program'],
                    'npcCode' => $npcCode,
                    'materialDescription' => $item['materialDescription'] ?? '',
                    'materialType' => $item['materialType'] ?? ''
                ];
            }
        }
    }
        
    if (!empty($newProducts)) {        
        $createTableSql = "CREATE TABLE IF NOT EXISTS rms_products_pending (
            id INT AUTO_INCREMENT PRIMARY KEY,
            npc_code VARCHAR(50) UNIQUE,
            material_description VARCHAR(255),
            material_type VARCHAR(50),
            program VARCHAR(50),
            fetched_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            reviewed BOOLEAN DEFAULT FALSE,
            approved BOOLEAN DEFAULT FALSE
        )";
        
        try {
            $dbh->exec($createTableSql);
        } catch (Exception $e) {
            error_log("Error creating rms_products_pending table: " . $e->getMessage());
        }
                
        $stmt = $dbh->prepare("
            INSERT INTO rms_products_pending (npc_code, material_description, material_type, program)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                material_description = VALUES(material_description),
                material_type = VALUES(material_type),
                program = VALUES(program)
        ");
        
        foreach ($newProducts as $product) {
            try {
                $stmt->execute([
                    $product['npcCode'],
                    $product['materialDescription'],
                    $product['materialType'],
                    $product['program']
                ]);
            } catch (Exception $e) {                
                error_log("Error inserting product: " . $e->getMessage());
            }
        }
    }
    
    return [
        'success' => true,
        'newProductsCount' => count($newProducts),
        'newProducts' => $newProducts,
        'lastFetch' => date('Y-m-d H:i:s')
    ];
}

function recordFetchTimestamp() {
    global $dbh;
        
    $createTableSql = "CREATE TABLE IF NOT EXISTS rms_fetch_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        endpoint VARCHAR(255),
        fetch_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(50),
        new_products_count INT,
        error_message TEXT
    )";
    
    try {
        $dbh->exec($createTableSql);
    } catch (Exception $e) {
        error_log("Error creating rms_fetch_log table: " . $e->getMessage());
    }
}

function checkLastFetchTime() {
    global $dbh;
    
    try {
        $query = "SELECT fetch_date FROM rms_fetch_log 
                  WHERE endpoint = 'product_master' 
                  ORDER BY fetch_date DESC LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $lastFetch = strtotime($result['fetch_date']);
            $now = time();
            $hoursSinceLastFetch = ($now - $lastFetch) / 3600;
            
            return $hoursSinceLastFetch >= 24; // Fetch if 24+ hours have passed
        }
        
    return true; 
    } catch (Exception $e) {
    return true; 
    }
}

$token = getAuthToken();

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No authentication token provided']);
    exit;
}

$shouldFetch = checkLastFetchTime();

if (!$shouldFetch && $_GET['force'] == 'true') {
    echo json_encode(['success' => false, 'error' => 'Products were fetched recently. Use ?force=true to override']);
    exit;
}

$fetchResult = fetchProductMaster($token);

if (!$fetchResult['success']) {
    recordFetchTimestamp();
    echo json_encode($fetchResult);
    exit;
}

$existingProducts = getExistingProducts();

$comparisonResult = compareAndStoreDifferences($fetchResult['data'], $existingProducts);

recordFetchTimestamp();

try {
    $stmt = $dbh->prepare("
        INSERT INTO rms_fetch_log (endpoint, status, new_products_count)
        VALUES ('product_master', 'success', ?)
    ");
    $stmt->execute([$comparisonResult['newProductsCount']]);
} catch (Exception $e) {
    error_log("Error logging fetch: " . $e->getMessage());
}

echo json_encode($comparisonResult);
?>
