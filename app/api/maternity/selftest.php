<?php
/** Maternity selftest — read-only, login required. ?format=json for JSON, text by default. */
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/maternity/SelftestController.php';

$ctl = new SelftestController((new Database())->connect(), realpath(__DIR__ . '/../../..'));
$r = $ctl->run();
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($r, JSON_PRETTY_PRINT); }
else { header('Content-Type: text/plain; charset=utf-8'); echo SelftestController::asText($r); }
