<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentService.php';
try {
    $body = file_get_contents('php://input') ?: '';
    $signature = (string) ($_SERVER['HTTP_IREMBOPAY_SIGNATURE'] ?? '');
    if (!IremboPaymentService::verifyWebhook($body, $signature)) {
        http_response_code(401);
        echo json_encode(['status' => 'error']);
        exit;
    }
    $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
    $invoice = (string) ($data['invoiceNumber'] ?? '');
    if ($invoice === '') throw new RuntimeException('Missing invoiceNumber.');
    $pdo = (new Database())->connect();
    $connectedDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    if (
        !defined('DB_NAME') ||
        !hash_equals((string) DB_NAME, $connectedDatabase)
    ) {
        throw new RuntimeException('Wrong database.');
    }

    require_once __DIR__ . '/../../logics/MedisoftFacilityPaymentConfig.php';
    MedisoftFacilityPaymentConfig::load();
    (new IremboPaymentService($pdo))->finalizeIfVerified($invoice);
    http_response_code(204);
} catch (Throwable $e) {
    error_log('Irembo webhook processing: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'retry']);
}
