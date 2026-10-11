<?php
/**
 * Simple database test
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db_link.php';
require_once __DIR__ . '/common.php';

echo "Testing HIV Care database connection...\n";

try {
    $pdo = hiv_pdo();
    echo "✓ Database connection successful\n";

    // Check if hiv_patients table exists
    $tables = $pdo->query("SHOW TABLES LIKE 'hiv_patients'")->fetchAll();
    echo "✓ hiv_patients table exists: " . (count($tables) > 0 ? 'yes' : 'no') . "\n";

    if (count($tables) > 0) {
        $count = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();
        echo "✓ Active patients in hiv_patients: $count\n";

        // Check entry_point distribution
        $stmt = $pdo->query("SELECT entry_point, COUNT(*) as cnt FROM hiv_patients WHERE is_active = 1 GROUP BY entry_point LIMIT 5");
        echo "Entry point distribution:\n";
        while ($row = $stmt->fetch()) {
            echo "  " . ($row['entry_point'] ?: '(empty)') . ": " . $row['cnt'] . "\n";
        }
    }

    // Try HivDatabase::read()
    echo "\nTesting HivDatabase::read()...\n";
    require_once __DIR__ . '/HivDatabase.php';
    $store = HivDatabase::read();
    echo "✓ Total clients from store: " . count($store['clients']) . "\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
