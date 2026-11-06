<?php
/** Nutrition selftest, read only, login required. ?format=json for JSON; plain text otherwise (as app/api/dental/selftest.php). */
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/nutrition/NutritionSelftestModel.php';
try {
    $r = (new NutritionSelftestModel((new Database())->connect()))->run();
} catch (Throwable $e) {
    $r = ['database' => '?', 'lines' => [['FAIL', 'selftest crashed: ' . $e->getMessage()]], 'summary' => ['PASS' => 0, 'WARN' => 0, 'FAIL' => 1]];
}
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); }
else { header('Content-Type: text/plain; charset=utf-8'); echo NutritionSelftestModel::asText($r); }
