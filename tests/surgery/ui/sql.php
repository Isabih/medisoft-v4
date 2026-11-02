<?php
/** UI-test helper: runs one read query on the scratch DB (<dev>_sgtest only) and prints the rows as JSON. */
require __DIR__ . '/../_bootstrap.php';
echo json_encode(test_pdo()->query((string) ($argv[1] ?? 'SELECT 1'))->fetchAll());
