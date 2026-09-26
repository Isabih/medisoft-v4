<?php
include(__DIR__ . '/../link.php');
global $dbh;

$setupStatus = [];
$errors = [];
$warnings = [];
$tableDetails = [];
$fileDetails = [];

// Test database connection
try {
    $dbh->query("SELECT 1");
    $setupStatus[] = "✓ Database connection successful";
} catch (Exception $e) {
    $errors[] = "✗ Database connection failed: " . $e->getMessage();
}

// Get current database name
$currentDb = DB_NAME ?? 'Unknown';

// Define RMS-related tables to check
$rmsTableNames = [
    'delivery_confirmation_items',
    'delivery_confirmations',
    'purchase_order_items',
    'purchase_orders',
    'rms_fetch_log',
    'rms_products',
    'rms_products_pending'
];

// Fetch only RMS-related tables from the database
try {
    $placeholders = implode(',', array_fill(0, count($rmsTableNames), '?'));
    $stmt = $dbh->prepare("SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ($placeholders)");
    $params = array_merge([$currentDb], $rmsTableNames);
    $stmt->execute($params);
    $allTables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $setupStatus[] = "✓ Retrieved RMS-related tables (" . count($allTables) . " of " . count($rmsTableNames) . " expected tables found)";
    
    foreach ($allTables as $tableInfo) {
        $tableName = $tableInfo['TABLE_NAME'];
        $rowCount = $tableInfo['TABLE_ROWS'] ?? 0;
        $tableDetails[$tableName] = [
            'name' => $tableName,
            'rows' => $rowCount,
            'status' => 'exists'
        ];
    }
    
    // Check for missing RMS tables
    $existingTables = array_keys($tableDetails);
    $missingTables = array_diff($rmsTableNames, $existingTables);
    if (!empty($missingTables)) {
        $warnings[] = "⚠ Missing RMS tables: " . implode(', ', $missingTables);
    }
} catch (Exception $e) {
    $errors[] = "✗ Failed to retrieve RMS database tables: " . $e->getMessage();
}

// Create essential RMS tables if they don't exist
$essentialRmsTableDefinitions = [
    'rms_products' => "CREATE TABLE IF NOT EXISTS rms_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        npc_code VARCHAR(50) UNIQUE,
        material_description VARCHAR(255),
        material_type VARCHAR(50),
        program VARCHAR(50),
        cost DECIMAL(12, 2),
        created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    'rms_products_pending' => "CREATE TABLE IF NOT EXISTS rms_products_pending (
        id INT AUTO_INCREMENT PRIMARY KEY,
        npc_code VARCHAR(50) UNIQUE,
        material_description VARCHAR(255),
        material_type VARCHAR(50),
        program VARCHAR(50),
        fetched_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed BOOLEAN DEFAULT FALSE,
        approved BOOLEAN DEFAULT FALSE
    )",
    'rms_fetch_log' => "CREATE TABLE IF NOT EXISTS rms_fetch_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        endpoint VARCHAR(255),
        fetch_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(50),
        new_products_count INT,
        error_message TEXT
    )",
    'purchase_orders' => "CREATE TABLE IF NOT EXISTS purchase_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(100) NOT NULL,
        facility_id VARCHAR(100) NOT NULL,
        program VARCHAR(100) NOT NULL,
        order_date DATE NOT NULL,
        status VARCHAR(50) NOT NULL,
        created_by VARCHAR(150) NOT NULL,
        total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        delivery_date DATETIME NULL,
        UNIQUE KEY (order_number)
    )",
    'purchase_order_items' => "CREATE TABLE IF NOT EXISTS purchase_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        npc_code VARCHAR(100) NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
    )",
    'delivery_confirmations' => "CREATE TABLE IF NOT EXISTS delivery_confirmations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        delivery_id VARCHAR(120) NOT NULL,
        order_no VARCHAR(120) NOT NULL,
        customer_code VARCHAR(120) NOT NULL,
        delivery_date DATE NOT NULL,
        delivery_timestamp DATETIME NOT NULL,
        received_by_name VARCHAR(255) NOT NULL,
        received_by_role VARCHAR(255) NOT NULL,
        national_id_or_staff_id VARCHAR(255) NOT NULL,
        contact_phone VARCHAR(80) NOT NULL,
        signed_at DATETIME NOT NULL,
        overall_notes TEXT NULL,
        idempotency_key VARCHAR(150) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_delivery_id (delivery_id),
        UNIQUE KEY unique_idempotency_key (idempotency_key)
    )",
    'delivery_confirmation_items' => "CREATE TABLE IF NOT EXISTS delivery_confirmation_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        confirmation_id INT NOT NULL,
        item_no VARCHAR(50) NOT NULL,
        npc_code VARCHAR(120) NOT NULL,
        batch VARCHAR(120) NULL,
        delivered_quantity INT NOT NULL DEFAULT 0,
        accepted_quantity INT NOT NULL DEFAULT 0,
        rejected_quantity INT NOT NULL DEFAULT 0,
        uom VARCHAR(50) NULL,
        reason_code VARCHAR(120) NULL,
        reason_detail TEXT NULL,
        evidence_urls TEXT NULL,
        expiry_date DATE NULL,
        product_code VARCHAR(120) NULL,
        notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (confirmation_id) REFERENCES delivery_confirmations(id) ON DELETE CASCADE
    )"
];

foreach ($essentialRmsTableDefinitions as $tableName => $createSQL) {
    try {
        $dbh->exec($createSQL);
        if (!isset($tableDetails[$tableName])) {
            $tableDetails[$tableName] = [
                'name' => $tableName,
                'rows' => 0,
                'status' => 'created'
            ];
            $setupStatus[] = "✓ RMS table '$tableName' verified/created";
        }
    } catch (Exception $e) {
        $errors[] = "✗ Failed to create table '$tableName': " . $e->getMessage();
    }
}

// Get all files in the rms folder
$rmsPath = __DIR__;
$phpFiles = [];
$otherFiles = [];
$fileCheckResults = [];

try {
    if ($handle = opendir($rmsPath)) {
        while (false !== ($file = readdir($handle))) {
            if ($file != "." && $file != "..") {
                $filePath = $rmsPath . '/' . $file;
                if (is_file($filePath)) {
                    $fileSize = filesize($filePath);
                    $isReadable = is_readable($filePath);
                    $isWritable = is_writable($filePath);
                    $ext = pathinfo($file, PATHINFO_EXTENSION);
                    
                    $fileCheckResults[$file] = [
                        'name' => $file,
                        'size' => $fileSize,
                        'readable' => $isReadable,
                        'writable' => $isWritable,
                        'extension' => $ext,
                        'exists' => true
                    ];
                    
                    if ($ext === 'php') {
                        $phpFiles[] = $file;
                    } else {
                        $otherFiles[] = $file;
                    }
                    
                    if (!$isReadable) {
                        $warnings[] = "⚠ File exists but not readable: $file";
                    }
                }
            }
        }
        closedir($handle);
        $setupStatus[] = "✓ RMS folder scanned (" . count($fileCheckResults) . " files found)";
    }
} catch (Exception $e) {
    $errors[] = "✗ Failed to scan RMS folder: " . $e->getMessage();
}

// Verify at least some expected files exist
$expectedPhpFiles = [
    'daily_product_fetch.php',
    'api_get_pending_products.php',
    'api_save_pending_products.php',
    'product_master_review.php',
    'rms_api_dashboard.php'
];

foreach ($expectedPhpFiles as $expectedFile) {
    if (!in_array($expectedFile, $phpFiles)) {
        $warnings[] = "⚠ Expected file not found: $expectedFile";
    }
}

// App root derived from the request instead of hardcoded (rms/ is a direct
// child of the install root), so the info/commands shown below stay correct
// after the app is moved to a different vhost/directory.
$appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');

$configInfo = [
    'Base URL' => 'http://' . $_SERVER['HTTP_HOST'],
    'RMS Path' => $appRoot . '/rms/',
    'Database' => DB_NAME ?? 'Unknown',
    'Database Host' => DB_HOST ?? 'Unknown',
    'Timezone' => date_default_timezone_get(),
    'PHP Version' => phpversion(),
    'Current Time' => date('Y-m-d H:i:s'),
    'Current Date' => date('Y-m-d')
];

$sampleCronUrl = "http://" . $_SERVER['HTTP_HOST'] . $appRoot . "/rms/cron_daily_product_fetch.php?token=YOUR_JWT_TOKEN";
$sampleCronCommand = "0 2 * * * curl -s \"" . $sampleCronUrl . "\" > /dev/null 2>&1";


$lastFetch = null;
try {
    $stmt = $dbh->prepare("SELECT * FROM rms_fetch_log WHERE endpoint = 'product_master' ORDER BY fetch_date DESC LIMIT 1");
    $stmt->execute();
    $lastFetch = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $warnings[] = "⚠ Unable to retrieve last fetch log: " . $e->getMessage();
}

// Helper function to sort arrays case-insensitive
function array_sort_v(&$array) {
    sort($array, SORT_STRING | SORT_FLAG_CASE);
    return $array;
}

if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => empty($errors),
        'status' => $setupStatus,
        'errors' => $errors,
        'warnings' => $warnings,
        'config' => $configInfo,
        'rms_tables' => [
            'expected_count' => count($rmsTableNames),
            'expected_tables' => $rmsTableNames,
            'found_count' => count($tableDetails),
            'details' => $tableDetails
        ],
        'files' => [
            'total' => count($fileCheckResults),
            'phpFiles' => count($phpFiles),
            'otherFiles' => count($otherFiles),
            'details' => $fileCheckResults
        ],
        'lastFetch' => $lastFetch,
        'cronUrl' => $sampleCronUrl,
        'cronCommand' => $sampleCronCommand
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RMS Setup Verification - Complete System Check</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1 {
            color: #069;
            margin-bottom: 30px;
            border-bottom: 3px solid #069;
            padding-bottom: 15px;
        }
        h2 {
            color: #069;
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 18px;
        }
        .section {
            margin-bottom: 30px;
        }
        .status-item {
            padding: 10px;
            margin: 8px 0;
            border-left: 4px solid #ddd;
            background-color: #f9f9f9;
            border-radius: 3px;
        }
        .status-item.success {
            border-left-color: #5cb85c;
            background-color: #f0f8f4;
            color: #2d5016;
        }
        .status-item.error {
            border-left-color: #d9534f;
            background-color: #faf3f2;
            color: #5a2019;
        }
        .status-item.warning {
            border-left-color: #f0ad4e;
            background-color: #fef8f0;
            color: #664d33;
        }
        .config-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .config-table th, .config-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .config-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .config-table tr:hover {
            background-color: #f9f9f9;
        }
        .cron-box {
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin-top: 15px;
            font-family: monospace;
            word-break: break-all;
        }
        .copy-btn {
            background-color: #069;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
        }
        .copy-btn:hover {
            background-color: #057;
        }
        .success-badge {
            background-color: #5cb85c;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .error-badge {
            background-color: #d9534f;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .next-steps {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 4px;
            padding: 15px;
            margin-top: 20px;
        }
        .next-steps h3 {
            color: #0c5460;
            margin-bottom: 10px;
        }
        .next-steps ol {
            margin-left: 20px;
            color: #0c5460;
        }
        .next-steps li {
            margin: 8px 0;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        h3 {
            font-size: 16px;
            color: #069;
            margin-top: 20px;
            margin-bottom: 10px;
        }
        code {
            background-color: #f5f5f5;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 RMS System Verification - Complete Setup Check</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="section">
                <h2>
                    <span class="error-badge">ERRORS FOUND</span>
                </h2>
                <?php foreach ($errors as $error): ?>
                    <div class="status-item error"><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($errors)): ?>
            <div class="section">
                <h2>
                    <span class="success-badge">✓ SETUP VERIFIED</span>
                </h2>
                <p>All required components are properly installed and configured.</p>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>✓ Status Checks</h2>
            <?php foreach ($setupStatus as $status): ?>
                <div class="status-item success"><?php echo htmlspecialchars($status); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="section">
            <h2>📊 RMS Database Tables (<?php echo count($tableDetails); ?> of <?php echo count($rmsTableNames); ?> Expected)</h2>
            <table class="config-table">
                <thead>
                    <tr>
                        <th>Table Name</th>
                        <th>Rows</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tableDetails as $tableName => $info): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($tableName); ?></code></td>
                            <td><?php echo htmlspecialchars($info['rows']); ?></td>
                            <td><span class="status-badge" style="background-color: #5cb85c; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;"><?php echo ucfirst($info['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>📁 RMS Folder Files (<?php echo count($fileCheckResults); ?> Total)</h2>
            <div style="margin-bottom: 15px; font-size: 12px; color: #666;">
                <strong>PHP Files:</strong> <?php echo count($phpFiles); ?> | 
                <strong>Other Files:</strong> <?php echo count($otherFiles); ?>
            </div>
            
            <h3 style="font-size: 16px; color: #069; margin-top: 20px; margin-bottom: 10px;">PHP Files (<?php echo count($phpFiles); ?>)</h3>
            <table class="config-table">
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Size (bytes)</th>
                        <th>Readable</th>
                        <th>Writable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_sort_v($phpFiles) as $phpFile): ?>
                        <?php $info = $fileCheckResults[$phpFile]; ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($phpFile); ?></code></td>
                            <td><?php echo htmlspecialchars(number_format($info['size'])); ?></td>
                            <td><?php echo $info['readable'] ? '<span style="color: green; font-weight: bold;">✓ Yes</span>' : '<span style="color: red; font-weight: bold;">✗ No</span>'; ?></td>
                            <td><?php echo $info['writable'] ? '<span style="color: green; font-weight: bold;">✓ Yes</span>' : '<span style="color: #f0ad4e; font-weight: bold;">⚠ No</span>'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <h3 style="font-size: 16px; color: #069; margin-top: 20px; margin-bottom: 10px;">Other Files (<?php echo count($otherFiles); ?>)</h3>
            <table class="config-table">
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Extension</th>
                        <th>Size (bytes)</th>
                        <th>Readable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_sort_v($otherFiles) as $otherFile): ?>
                        <?php $info = $fileCheckResults[$otherFile]; ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($otherFile); ?></code></td>
                            <td><?php echo htmlspecialchars($info['extension'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(number_format($info['size'])); ?></td>
                            <td><?php echo $info['readable'] ? '<span style="color: green; font-weight: bold;">✓ Yes</span>' : '<span style="color: red; font-weight: bold;">✗ No</span>'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (!empty($warnings)): ?>
            <div class="section">
                <h2>⚠ Warnings</h2>
                <?php foreach ($warnings as $warning): ?>
                    <div class="status-item warning"><?php echo htmlspecialchars($warning); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📋 Configuration</h2>
            <table class="config-table">
                <tbody>
                    <?php foreach ($configInfo as $key => $value): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($key); ?></strong></td>
                            <td><?php echo htmlspecialchars($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>📅 Last Fetch</h2>
            <?php if ($lastFetch): ?>
                <table class="config-table">
                    <tbody>
                        <tr>
                            <td><strong>Fetch Date:</strong></td>
                            <td><?php echo htmlspecialchars($lastFetch['fetch_date']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td><?php echo htmlspecialchars($lastFetch['status']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>New Products:</strong></td>
                            <td><?php echo htmlspecialchars($lastFetch['new_products_count'] ?? 'N/A'); ?></td>
                        </tr>
                        <?php if ($lastFetch['error_message']): ?>
                            <tr>
                                <td><strong>Error:</strong></td>
                                <td><?php echo htmlspecialchars($lastFetch['error_message']); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #666;">No fetch logs found yet. Run the first fetch to populate this section.</p>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>🔄 Cron Job Setup</h2>
            <p>Copy the following to set up automated daily fetching:</p>
            <div class="cron-box">
                <strong>Cron Command:</strong><br>
                <?php echo htmlspecialchars($sampleCronCommand); ?>
            </div>
            <button class="copy-btn" onclick="copyToClipboard(document.querySelector('.cron-box').textContent.replace('Cron Command:\n', ''))">
                📋 Copy Cron Command
            </button>
            
            <div class="cron-box" style="margin-top: 15px;">
                <strong>Web URL:</strong><br>
                <?php echo htmlspecialchars($sampleCronUrl); ?>
            </div>
            <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($sampleCronUrl); ?>')">
                📋 Copy URL
            </button>
        </div>
        
        <div class="next-steps">
            <h3>📝 Next Steps</h3>
            <ol>
                <li><strong>Access the Review Dashboard:</strong> Go to <code>product_master_review.php</code></li>
                <li><strong>Perform First Fetch:</strong> Click "Fetch Now" button to trigger initial product comparison</li>
                <li><strong>Review New Products:</strong> Check the list of new products found</li>
                <li><strong>Approve & Save:</strong> Select products and click "Approve & Save Selected"</li>
                <li><strong>Set Up Automation (Optional):</strong> Copy the cron command above to automate daily fetches</li>
                <li><strong>Monitor Results:</strong> Check this page regularly to verify automated execution</li>
            </ol>
        </div>
    </div>
    
    <script>
        function copyToClipboard(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            alert('Copied to clipboard!');
        }
    </script>
</body>
</html>
