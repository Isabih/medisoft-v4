<?php
/**
 * Test script to check hiv_clients table structure
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db_link.php';

$pdo = hiv_pdo();

echo "=== Checking hiv_clients table ===\n\n";

// Check if table exists
$tables = $pdo->query("SHOW TABLES LIKE 'hiv_clients'")->fetchAll();
if (empty($tables)) {
    echo "Table hiv_clients does not exist\n";
    echo "\nAvailable HIV tables:\n";
    $hivTables = $pdo->query("SHOW TABLES LIKE 'hiv_%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($hivTables as $table) {
        echo "- $table\n";
    }
} else {
    echo "Table hiv_clients exists\n\n";
    
    // Show structure
    echo "Table structure:\n";
    $structure = $pdo->query("DESCRIBE hiv_clients")->fetchAll();
    foreach ($structure as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }
    
    // Count records
    $count = $pdo->query("SELECT COUNT(*) FROM hiv_clients")->fetchColumn();
    echo "\nTotal records in hiv_clients: $count\n";
    
    // Show sample data
    if ($count > 0) {
        echo "\nSample record:\n";
        $sample = $pdo->query("SELECT * FROM hiv_clients LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        foreach ($sample as $key => $value) {
            if ($key === 'data') {
                echo "$key: " . substr($value, 0, 200) . "...\n";
            } else {
                echo "$key: $value\n";
            }
        }
    }
}

echo "\n=== Checking hiv_patients table ===\n\n";
// Show hiv_patients structure
echo "Table structure:\n";
$structure = $pdo->query("DESCRIBE hiv_patients")->fetchAll();
foreach ($structure as $col) {
    echo "- {$col['Field']} ({$col['Type']})\n";
}
