<?php
/**
 * One-time migration: create central HIE registry tables in medisoft_hie.
 * Usage: php rhie/batches/migrate_central_registry.php
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

require_once APP_ROOT . '/config/hie_link.php';

$sqlFile = APP_ROOT . '/db/rhie_central_registry.sql';

if (!is_readable($sqlFile)) {
    fwrite(STDERR, "Missing migration file: {$sqlFile}\n");
    exit(1);
}

$pdo = getCentralPDOConnection();

if (!$pdo) {
    fwrite(STDERR, "Cannot connect to central database.\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
$statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));

echo "Running central HIE registry migration on medisoft_hie...\n";

foreach ($statements as $statement) {
    if ($statement === '' || stripos($statement, 'USE ') === 0) {
        continue;
    }

    try {
        $pdo->exec($statement);
        echo "OK: " . substr(str_replace(["\n", "\r"], ' ', $statement), 0, 72) . "...\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "FAIL: {$e->getMessage()}\n");
        exit(1);
    }
}

echo "Central HIE registry migration completed.\n";
