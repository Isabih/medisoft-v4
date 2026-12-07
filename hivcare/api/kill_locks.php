<?php
require_once __DIR__ . '/../../medisoft/link2.php';
$db = new Database();
$pdo = $db->connect();

$stmt = $pdo->query("SHOW FULL PROCESSLIST");
$processes = $stmt->fetchAll();

foreach ($processes as $p) {
    echo "ID: {$p['Id']}, User: {$p['User']}, Host: {$p['Host']}, db: {$p['db']}, Command: {$p['Command']}, Time: {$p['Time']}, State: {$p['State']}, Info: {$p['Info']}\n";
    if ($p['Command'] === 'Sleep' && $p['Time'] > 10) {
        echo "Killing sleep process {$p['Id']}\n";
        $pdo->exec("KILL {$p['Id']}");
    }
    if ($p['db'] === 'kinyinya_0025' && $p['Time'] > 10 && $p['Id'] != $pdo->query("SELECT CONNECTION_ID()")->fetchColumn()) {
         echo "Killing long query/lock process {$p['Id']}\n";
         $pdo->exec("KILL {$p['Id']}");
    }
}
echo "Done.\n";
