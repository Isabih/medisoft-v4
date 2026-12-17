<?php
/* app/api/facility_name.php - the health centre for the sidebar footer of the HTML-only modules (17 Dec 2026).
   GET -> {"label":"REMERA MEDICALIZED - 0023"}. Signed-in users only. See config/facility_name.php. */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=300');
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo json_encode(['label' => '']); exit; }
session_write_close();
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../config/facility_name.php';
echo json_encode(['label' => medisoft_facility_label()], JSON_UNESCAPED_UNICODE);
