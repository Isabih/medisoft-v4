<?php
define('NCD_PUBLIC_ENDPOINT', true);
require __DIR__ . '/../includes/bootstrap.php';

/** GET api/health.php — liveness + DB connectivity probe (no auth required; names no host or database). */
require_method(['GET']);

$db = 'down';
try {
    db()->query('SELECT 1');
    $db = 'up';
} catch (Throwable $e) {
    $db = 'down';
}

$medisoft = [
    'db' => 'down',
    'views' => [
        'view_ncd_clients' => 'down',
        'view_ncd_vital_signs' => 'down',
        'view_ncd_lab_orders' => 'down',
    ],
    'error' => null,
];
try {
    db()->query('SELECT 1 FROM ' . MEDISOFT_DB . '.view_ncd_clients LIMIT 1');
    $medisoft['db'] = 'up';
    $medisoft['views']['view_ncd_clients'] = 'up';

    db()->query('SELECT 1 FROM ' . MEDISOFT_DB . '.view_ncd_vital_signs LIMIT 1');
    $medisoft['views']['view_ncd_vital_signs'] = 'up';

    db()->query('SELECT 1 FROM ' . MEDISOFT_DB . '.view_ncd_lab_orders LIMIT 1');
    $medisoft['views']['view_ncd_lab_orders'] = 'up';
} catch (Throwable $e) {
    $medisoft['error'] = $e->getMessage();
}

// Schema state: the ncd_ ledger says whether db/migrate.php has run here.
$schema = ['ledger' => 'absent', 'applied' => 0];
try {
    $schema['applied'] = (int) db()->query('SELECT COUNT(*) FROM ncd_schema_migrations')->fetchColumn();
    $schema['ledger'] = 'present';
} catch (Throwable $e) {}

json_response([
    'ok' => true,
    'service' => 'hearts360-api',
    'time' => date('c'),
    'database' => $db,
    'medisoft' => $medisoft,
    'schema' => $schema,
    'signed_in' => current_user() !== null,
]);
