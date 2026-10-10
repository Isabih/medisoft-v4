<?php
// Check if this is an AJAX request or direct page load
$isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$isJsonRequest = !empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;

// If it's not an AJAX/JSON request, show the HTML interface
if (!$isAjaxRequest && !$isJsonRequest && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Daily Product Fetch</title>
        <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
        <style>
            body {
                padding: 20px;
                background-color: #f5f5f5;
            }
            .container {
                max-width: 600px;
                margin-top: 30px;
                background-color: white;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }
            .result {
                margin-top: 20px;
                padding: 15px;
                border-radius: 4px;
                display: none;
            }
            .result.success {
                background-color: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }
            .result.error {
                background-color: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }
            .loading {
                display: none;
            }
            .spinner-border {
                width: 1rem;
                height: 1rem;
            }
        </style>
    </head>
    <body>
        <div class="container" id="main_container">
            <h2>Daily Product Fetch</h2>
            <p class="text-muted">Fetch and save new products from the master list</p>
            
            <div id="fetchStatus" class="alert alert-info" role="alert">
                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                Loading...
            </div>
            
            <div id="result" class="result"></div>
        </div>

        <script>
            async function performFetch() {
                const resultDiv = document.getElementById('result');
                const fetchStatus = document.getElementById('fetchStatus');
                const mainContainer = document.getElementById('main_container');
                
                const token = localStorage.getItem('jwt_token');
                
                if (!token) {
                    fetchStatus.style.display = 'none';
                    resultDiv.textContent = 'Error: No authentication token found. Please log in first.';
                    resultDiv.className = 'result error';
                    resultDiv.style.display = 'block';
                    // return;
                    setTimeout(function() {
                        window.location.href = 'stock.php';
                    }, 2500); 
                }
                
                try {
                    const response = await fetch('daily_product_fetch_save.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Authorization': 'Bearer ' + token
                        },
                        body: JSON.stringify({
                            token: token
                        })
                    });
                    
                    const data = await response.json();
                    
                    fetchStatus.style.display = 'none';
                    
                    resultDiv.className = data.success ? 'result success' : 'result error';
                    resultDiv.style.display = 'block';
                    
                    if (data.success) {
                        resultDiv.innerHTML = `
                            <strong>Success!</strong><br>
                            New Products Count: ${data.newProductsCount}<br>
                            Inserted Count: ${data.insertedCount || 0}<br>
                            Failed Count: ${data.failedCount || 0}<br>
                            Last Fetch: ${data.lastFetch}<br>
                            <em>${data.message}</em>
                            ${data.errors && data.errors.length > 0 ? '<br><br><strong>Errors:</strong><br>' + data.errors.join('<br>') : ''}
                        `;
                            setTimeout(function() {
                                window.location.href = 'stock.php';
                            }, 5000); 
                    } else {                        
                        const isAlreadyFetchedError = data.error && data.error.includes('Products have already been fetched today');
                        
                        resultDiv.innerHTML = `
                            <strong>Error:</strong><br>
                            ${data.error}
                        `;
                        
                        if (isAlreadyFetchedError) {
                            resultDiv.innerHTML += `<br><br><small class="text-muted">Loading stock page in 2 seconds...</small>`;
                                                        
                            setTimeout(function() {
                                // mainContainer.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div><p>Loading stock page...</p></div>';
                                window.location.href = 'stock.php';
                            }, 2000); 
                        }
                    }
                } catch (error) {
                    fetchStatus.style.display = 'none';
                    resultDiv.className = 'result error';
                    resultDiv.style.display = 'block';
                    resultDiv.innerHTML = `
                        <strong>Network Error:</strong><br>
                        ${error.message}
                    `;
                    console.error('Error:', error);
                }
            }
            
            document.addEventListener('DOMContentLoaded', performFetch);
        </script>
    </body>
    </html>
    <?php
    exit;
}

include(__DIR__ . '/../link.php');
global $dbh;

header('Content-Type: application/json');

function fetchProductMaster($token) {
    // $baseUrl = 'http://197.243.23.190:8089'; // Testing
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
    // if (json_last_error() !== JSON_ERROR_NONE) {
    //     return ['success' => false, 'error' => 'Invalid JSON response from API', 'data' => $data];
    // }
    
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

function compareAndStoreDifferences($masterProducts, $existingProducts, $saveDirectly = false) {
    global $dbh;
    
    $newProducts = [];
    
    // if (!is_array($masterProducts)) {
    //     return ['success' => false, 'error' => 'Invalid master products format'];
    // }
    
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
    
    if ($saveDirectly) {
        return saveProductsDirectly($newProducts);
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
             return ['success' => false, 'error' => 'Failed to create pending products table: ' . $e->getMessage()];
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

function saveProductsDirectly($newProducts) {
    global $dbh;
    
    if (empty($newProducts)) {
        return [
            'success' => true,
            'newProductsCount' => 0,
            'newProducts' => [],
            'lastFetch' => date('Y-m-d H:i:s'),
            'savedDirectly' => false,
            'message' => 'No new products to save'
        ];
    }
    
    try {
        $stmt = $dbh->prepare("
            INSERT INTO rms_products (npc_code, material_description, material_type, program)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                material_description = VALUES(material_description),
                material_type = VALUES(material_type),
                program = VALUES(program)
        ");
        
        if (!$stmt) {
            return [
                'success' => false,
                'error' => 'Failed to prepare SQL statement: ' . $dbh->errorInfo()[2],
                'savedDirectly' => false
            ];
        }
        
        $insertedCount = 0;
        $failedCount = 0;
        $errors = [];
        
        foreach ($newProducts as $product) {
            try {
                $result = $stmt->execute([
                    $product['npcCode'],
                    $product['materialDescription'],
                    $product['materialType'],
                    $product['program']
                ]);
                
                if ($result) {
                    $insertedCount++;
                } else {
                    $failedCount++;
                    $errors[] = "Failed to insert " . $product['npcCode'] . ": " . implode(", ", $stmt->errorInfo());
                }
            } catch (Exception $e) {
                $failedCount++;
                $errors[] = "Error inserting product " . ($product['npcCode'] ?? 'unknown') . ": " . $e->getMessage();
                error_log("Error inserting product: " . $e->getMessage());
            }
        }
        
        return [
            'success' => $insertedCount > 0,
            'newProductsCount' => count($newProducts),
            'insertedCount' => $insertedCount,
            'failedCount' => $failedCount,
            'newProducts' => $newProducts,
            'lastFetch' => date('Y-m-d H:i:s'),
            'savedDirectly' => true,
            'message' => "Products processed. Successfully inserted: $insertedCount, Failed: $failedCount",
            'errors' => $errors
        ];
    } catch (Exception $e) {
        error_log("Error in saveProductsDirectly: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Failed to save products directly: ' . $e->getMessage(),
            'savedDirectly' => false
        ];
    }
}

function hasAlreadyFetchedToday() {
    global $dbh;
    
    try {
        $today = date('Y-m-d');
        $query = "SELECT fetch_date FROM rms_fetch_log 
                  WHERE endpoint = 'product_master' 
                  AND DATE(fetch_date) = ?
                  ORDER BY fetch_date DESC LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->execute([$today]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result !== false;
    } catch (Exception $e) {
        return false; 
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

session_start(); 
$token = $_SESSION['jwt_token'] ?? null;

if (!$token) {
    $authHeader = null;
    
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (!empty($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        }
    }
    
    if ($authHeader && preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        $token = trim($matches[1]);
    }
}

if (!$token) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!empty($input['token'])) {
        $token = $input['token'];
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No authentication token provided']);
    exit;
}

if (hasAlreadyFetchedToday()) {
    echo json_encode([
        'success' => false, 
        'error' => 'Products have already been fetched today. Next fetch will be tomorrow.',
        'lastFetch' => date('Y-m-d H:i:s')
    ]);
    exit;
}

$fetchResult = fetchProductMaster($token);

if (!$fetchResult['success']) {
    recordFetchTimestamp();
    echo json_encode($fetchResult);
    exit;
}

$existingProducts = getExistingProducts();

$comparisonResult = compareAndStoreDifferences($fetchResult['data'], $existingProducts, true);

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
