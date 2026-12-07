<?php
require_once __DIR__ . '/common.php';

$pdo = hiv_pdo();

if (!$pdo) {
    die("Database connection failed.");
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS hiv_collections (
    collection_name VARCHAR(50),
    record_id VARCHAR(100),
    client_id VARCHAR(100),
    data LONGTEXT,
    PRIMARY KEY (collection_name, record_id),
    INDEX (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

echo "Table hiv_collections created successfully.\n";
