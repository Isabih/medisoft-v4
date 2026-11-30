<?php
require_once __DIR__ . '/HivDatabase.php';
$s = HivDatabase::read();
$active = 0;
$exited = 0;
$dead = 0;
foreach ($s['clients'] as $c) {
    if ($c['status'] === 'Active') $active++;
    elseif ($c['status'] === 'Exited') $exited++;
    elseif ($c['status'] === 'Dead') $dead++;
}
echo "Total Clients: " . count($s['clients']) . "\n";
echo "Active: $active\n";
echo "Exited: $exited\n";
echo "Dead: $dead\n";
echo "Exited + Dead: " . ($exited + $dead) . "\n";
