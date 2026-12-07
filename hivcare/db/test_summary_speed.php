<?php
/**
 * Test script to check summary.php performance
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);
set_time_limit(60);

require_once __DIR__ . '/../includes/db_link.php';

echo "=== HIV Summary Speed Test ===\n\n";

$start = microtime(true);

try {
    echo "1. Connecting to database...\n";
    $pdo = hiv_pdo();
    $elapsed = round((microtime(true) - $start) * 1000);
    echo "   Connected in {$elapsed}ms\n\n";

    $start = microtime(true);
    echo "2. Checking for hiv_ tables...\n";
    $st = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE ? ORDER BY table_name');
    $st->execute(['hiv_%']);
    $tables = $st->fetchAll(PDO::FETCH_COLUMN);
    $elapsed = round((microtime(true) - $start) * 1000);
    echo "   Found " . count($tables) . " tables in {$elapsed}ms\n";
    echo "   Tables: " . implode(', ', $tables) . "\n\n";

    $start = microtime(true);
    echo "3. Counting hiv_patients...\n";
    if (in_array('hiv_patients', $tables)) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();
        $elapsed = round((microtime(true) - $start) * 1000);
        echo "   Count: $count (took {$elapsed}ms)\n\n";
    } else {
        echo "   Table not found\n\n";
    }

    $start = microtime(true);
    echo "4. Checking migrations...\n";
    $migrTables = $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'hiv_schema_migrations'")->fetchColumn();
    if ($migrTables) {
        $rows = $pdo->query("SELECT version FROM hiv_schema_migrations ORDER BY version")->fetchAll(PDO::FETCH_COLUMN);
        $elapsed = round((microtime(true) - $start) * 1000);
        echo "   Migrations: " . implode(', ', $rows) . " (took {$elapsed}ms)\n\n";
    } else {
        echo "   No migration table (took {$elapsed}ms)\n\n";
    }

    echo "=== Test Complete ===\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
