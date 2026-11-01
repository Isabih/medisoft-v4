<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/admin_guard.php';
medisoft_require_admin('../../');

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
$submittedToken = (string) ($_POST['csrf_token'] ?? '');

if (
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

require_once __DIR__ . '/../../app/logics/LocalIremboSettings.php';

try {
    LocalIremboSettings::migrate();

    LocalIremboSettings::save([
        'payment_account_identifier' =>
            $_POST['payment_account_identifier'] ?? '',
        'item_code' => $_POST['item_code'] ?? '',
        'public_key' => $_POST['public_key'] ?? '',
        'secret_key' => $_POST['secret_key'] ?? '',
        'callback_url' => $_POST['callback_url'] ?? '',
    ]);

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'success',
        'message' => 'Local IremboPay credentials saved successfully. Backup payment mode remains disabled.',
    ];

} catch (Throwable $e) {
    error_log('[Local IremboPay Settings] ' . $e->getMessage());

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'error',
        'message' => 'Unable to save IremboPay settings. Check the entered values and server logs.',
    ];
}

header('Location: ../irembo-payment.php', true, 303);
exit;
