<?php
declare(strict_types=1);

require __DIR__ . '/link2.php';
require __DIR__ . '/app/logics/MedisoftFacilityPaymentConfig.php';

$pdo = (new Database())->connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
$fosa = (string) (
    MedisoftFacilityPaymentConfig::load()['HEALTH_CENTER_FOSA_ID'] ?? ''
);

if ($db !== 'zaza_445' || $fosa !== '0445') {
    exit("STOP: Database or FOSA mismatch.\n");
}

$backup = 'C:/xampp/medisoft-backups/zaza_445_before_irembo.sql';

if (!is_file($backup) || filesize($backup) === 0) {
    exit("STOP: Database backup not found.\n");
}

echo "Database: $db\nFOSA: $fosa\n";

$checkTable = $pdo->prepare(
    "SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = ?"
);

$checkTable->execute(['payment_transactions']);
if (!(int) $checkTable->fetchColumn()) {
    exit("STOP: payment_transactions missing.\n");
}

$before = (int) $pdo->query(
    'SELECT COUNT(*) FROM payment_transactions'
)->fetchColumn();

$checkTable->execute(['irembo_payment_mode']);

if (!(int) $checkTable->fetchColumn()) {
    $sql = file_get_contents(
        __DIR__ . '/db/migrations/2026_11_01_irembo_payment_mode.sql'
    );

    if ($sql === false) {
        exit("STOP: Mode migration file missing.\n");
    }

    $pdo->exec($sql);
    echo "PASS: Payment mode table created.\n";
} else {
    echo "PASS: Payment mode table already exists.\n";
}

$checkColumn = $pdo->query(
    "SELECT COUNT(*)
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'payment_transactions'
       AND COLUMN_NAME = 'gateway_source'"
);

if (!(int) $checkColumn->fetchColumn()) {
    $sql = file_get_contents(
        __DIR__ . '/db/migrations/2026_11_01_payment_gateway_source.sql'
    );

    if ($sql === false) {
        exit("STOP: Gateway migration file missing.\n");
    }

    $pdo->exec($sql);
    echo "PASS: Gateway column created.\n";
} else {
    echo "PASS: Gateway column already exists.\n";
}

$after = (int) $pdo->query(
    'SELECT COUNT(*) FROM payment_transactions'
)->fetchColumn();

if ($before !== $after) {
    throw new RuntimeException('Transaction count changed.');
}

echo "\nTransactions before: $before\n";
echo "Transactions after: $after\n";

$mode = $pdo->query(
    "SELECT active_mode, local_verified
     FROM irembo_payment_mode WHERE id = 1"
)->fetch(PDO::FETCH_ASSOC);

echo "Payment mode: " . ($mode['active_mode'] ?? 'MISSING') . "\n";
echo "Local verified: " . ($mode['local_verified'] ?? 'MISSING') . "\n";

echo "\nCOMPLETE\n";
