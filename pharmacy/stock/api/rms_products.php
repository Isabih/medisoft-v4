<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
ensure_rms_tables($pdo);

$program = trim((string) param('program', ''));
$q       = trim((string) param('q', ''));
$all     = (string) param('all', '') === '1';
if ($q === '' || ($program === '' && !$all)) ok([]);

$like = '%' . $q . '%';
if ($all) {
    $st = $pdo->prepare('SELECT npc_code, material_description, material_type, program FROM rms_products
                         WHERE material_description LIKE ? OR npc_code LIKE ?
                         ORDER BY (npc_code LIKE ?) DESC, (material_description LIKE ?) DESC, material_description ASC LIMIT 15');
    $st->execute([$like, $like, $q . '%', $q . '%']);
} else {
    $st = $pdo->prepare('SELECT npc_code, material_description, material_type, program FROM rms_products
                         WHERE program = ? AND (material_description LIKE ? OR npc_code LIKE ?)
                         ORDER BY (material_description LIKE ?) DESC, material_description ASC LIMIT 15');
    $st->execute([$program, $like, $like, $q . '%']);
}
ok($st->fetchAll());
