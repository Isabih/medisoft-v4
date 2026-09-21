<?php
// app/api/patients/serviceMetrics.php
require_once __DIR__ . '/../../controllers/patients/ServiceMetricsController.php';

$controller = new ServiceMetricsController();
$controller->handleRequest();
