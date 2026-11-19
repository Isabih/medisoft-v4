<?php
// app/api/irembo_public_settings.php
//
// Gives detail/js/irembo.js the Irembo PUBLIC key of this facility (local_irembo_settings.public_key)
// instead of a key written in the script. Only the public key is returned, never the secret.
// Requires a logged-in user.

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Session expired. Sign in again.']);
    exit;
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../config/irembo_settings.php';

$row = irembo_local_settings((new Database())->connect());
$key = trim((string) ($row['public_key'] ?? ''));

if ($key === '') {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'No Irembo public key in local_irembo_settings.']);
    exit;
}

echo json_encode(['status' => 'success', 'publicKey' => $key], JSON_UNESCAPED_SLASHES);
