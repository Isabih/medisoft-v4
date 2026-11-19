<?php
require __DIR__ . '/link2.php';

$database = new Database();
$dbh = $database->connect();

$tables = ['patients', 'upid_patients'];

foreach ($tables as $table) {
    echo "Table: $table\n";
    $stmt = $dbh->query("DESCRIBE $table");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . "\n";
    }
    echo "\n";
}
