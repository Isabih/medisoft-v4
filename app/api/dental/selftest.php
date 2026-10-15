<?php
/** Dental selftest, read only, login required. ?format=json for JSON; plain text otherwise. */
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../models/dental/DentalSelftestModel.php';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['REQUEST_URI'] ?? '/'), '/') . '/';
try {
    $r = (new DentalSelftestModel((new Database())->connect(), strtok($base, '?')))->run();
} catch (Throwable $e) {
    $r = ['database' => '?', 'lines' => [['FAIL', 'selftest crashed: ' . $e->getMessage()]], 'summary' => ['PASS' => 0, 'WARN' => 0, 'FAIL' => 1]];
}
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($r, JSON_PRETTY_PRINT); }
else { header('Content-Type: text/plain; charset=utf-8'); echo DentalSelftestModel::asText($r); }
