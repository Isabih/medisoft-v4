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
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // Serialize mode changes with invoice reservations
    // and Local merchant-settings updates.
    $lock = $pdo->query(
        "SELECT id FROM irembo_payment_mode
         WHERE id = 1 FOR UPDATE"
    );

    if ($lock->fetchColumn() === false) {
        throw new RuntimeException('Payment mode row missing.');
    }

    // TEST-ONLY LOCAL MODE.
    // New payment initiation remains blocked by requireCentral().
    // Legacy invoice and push initiation remain blocked.
    // Existing Central invoices retain their original verification.

    $stmt = $pdo->prepare(
        "UPDATE irembo_payment_mode
         SET active_mode = :mode,
             changed_by = :actor,
             changed_at = NOW()
         WHERE id = 1"
    );

    $stmt->execute([
        ':mode' => $mode,
        ':actor' => (string) ($_SESSION['valid_user'] ?? 'admin'),
    ]);

    // An unchanged mode is valid; rowCount may be zero.
    $savedMode = $pdo->query(
        "SELECT active_mode
         FROM irembo_payment_mode
         WHERE id = 1"
    )->fetchColumn();

    if ($savedMode !== $mode) {
        throw new RuntimeException(
            'Payment mode was not saved correctly.'
        );
    }
    $pdo->commit();

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'success',
        'message' => $mode === 'local'
            ? 'LOCAL TEST MODE selected. Live Local payments are BLOCKED until merchant ownership and payment verification are completed.'
            : 'Central IremboPay selected successfully.',
    ];

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[Irembo payment mode] ' . $e->getMessage());

    $_SESSION['irembo_settings_notice'] = [
        'type' => 'error',
        'message' => 'Payment mode could not be changed. Local activation is not yet available.',
    ];
}

header('Location: ../irembo-payment.php', true, 303);
exit;
