<?php
// app/api/patient_geo.php?level=districts|sectors|cells|villages&parent=<id>
// The Rwanda address lists for the patient profile's cascading selects (districts_client, sectors_client,
// cells_client, villages). Requires a logged-in user; read-only. Returns [{id, name}, ...].
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo '[]'; exit; }

$map = [
    'districts' => ['districts_client', 'district_id', 'district', null],
    'sectors'   => ['sectors_client',   'sector_id',   'sector',   'district_id'],
    'cells'     => ['cells_client',     'cell_id',     'cell',     'sector_id'],
    'villages'  => ['villages',         'village_id',  'village',  'cell_id'],
];
$lv = (string) ($_GET['level'] ?? '');
if (!isset($map[$lv])) { http_response_code(400); echo '[]'; exit; }
[$t, $idc, $nc, $pc] = $map[$lv];
try {
    require_once __DIR__ . '/../../link2.php';
    $pdo = (new Database())->connect();
    if ($pc) { $st = $pdo->prepare("SELECT `$idc` id, `$nc` name FROM `$t` WHERE `$pc` = ? ORDER BY `$nc`"); $st->execute([(int) ($_GET['parent'] ?? 0)]); }
    else { $st = $pdo->query("SELECT `$idc` id, `$nc` name FROM `$t` ORDER BY `$nc`"); }
    echo json_encode($st->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { error_log('patient_geo: ' . $e->getMessage()); http_response_code(500); echo '[]'; }
