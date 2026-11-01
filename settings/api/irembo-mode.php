<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/admin_guard.php';
medisoft_require_admin('../../');

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$expected = (string) ($_SESSION['csrf_token'] ?? '');
$received = (string) ($_POST['csrf_token'] ?? '');

if (
    $expected === '' ||
    !hash_equals($expected, $received)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

$mode = (string) ($_POST['active_mode'] ?? '');

if (!in_array($mode, ['central', 'local'], true)) {
    http_response_code(422);
    exit('Invalid payment mode.');
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../app/logics/IremboPaymentMode.php';

try {
    $pdo = (new Database())->connect();

    // TEST-ONLY LOCAL MODE.
    // New payment initiation remains blocked by requireCentral().
    // Legacy invoice and push initiation remain blocked.
    // Existing Central invoices retain their original verification.

    $stmt = $pdo->prepare(
        "UPDATE irembo_payment_mode
         SET active_mode = :mode,
             local_verified = 0,
             changed_by = :actor,
             changed_at = NOW()
         WHERE id = 1"
    );

    $stmt->execute([
        ':mode' => $mode,
        ':actor' => (string) ($_SESSION['valid_user'] ?? 'admin'),
    ]);

    if ($stmt->rowCount() < 1) {
        throw new RuntimeException('Payment mode row missing or unchanged.');
    }

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'success',
        'message' => $mode === 'local'
            ? 'LOCAL TEST MODE selected. Live Local payments are BLOCKED until merchant ownership and payment verification are completed.'
            : 'Central IremboPay selected successfully.',
    ];

} catch (Throwable $e) {
    error_log('[Irembo payment mode] ' . $e->getMessage());

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'error',
        'message' => 'Payment mode could not be changed. Local activation is not yet available.',
    ];
}

header('Location: ../irembo-payment.php', true, 303);
exit;
