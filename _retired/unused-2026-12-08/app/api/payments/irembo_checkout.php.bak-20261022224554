<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

try {
    $paymentId = filter_input(
        INPUT_GET,
        'payment_id',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$paymentId) {
        throw new RuntimeException('Invalid payment reference.');
    }

    $pdo = (new Database())->connect();

    $connectedDatabase = $pdo->query('SELECT DATABASE()')->fetchColumn();

    if (
        !defined('DB_NAME') ||
        !is_string($connectedDatabase) ||
        !hash_equals((string) DB_NAME, $connectedDatabase)
    ) {
        throw new RuntimeException('Wrong payment database.');
    }

    $stmt = $pdo->prepare(
        "SELECT id, expected_amount, currency, irembo_invoice,
                status
         FROM payment_transactions
         WHERE id = ?
           AND payment_method = 'IREMBO'
         LIMIT 1"
    );

    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment || $payment['status'] !== 'PENDING') {
        throw new RuntimeException('Payment is not pending.');
    }

    $billId = 'MED-' . $paymentId;

    $central = new MedisoftCentralPaymentClient();
    $details = $central->request(
        'GET',
        '/health-center/payments/lookup',
        ['local_bill_id' => $billId]
    );

    $invoice = trim((string) ($details['invoice_number'] ?? ''));

    if (
        $invoice === '' ||
        strlen($invoice) > 100 ||
        (string) ($details['local_bill_id'] ?? '') !== $billId ||
        $invoice !== (string) $payment['irembo_invoice'] ||
        !isset($details['amount']) ||
        !is_numeric($details['amount']) ||
        number_format((float) $details['amount'], 2, '.', '') !==
            number_format((float) $payment['expected_amount'], 2, '.', '') ||
        strtoupper((string) ($details['currency'] ?? '')) !== 'RWF' ||
        (string) $payment['currency'] !== 'RWF' ||
        !in_array(
            strtoupper((string) ($details['payment_status'] ?? '')),
            ['NEW', 'PENDING'],
            true
        )
    ) {
        throw new RuntimeException(
            'Central invoice verification failed.'
        );
    }

    $configResponse = (new MedisoftCentralPaymentClient())
        ->request('GET', '/health-center/config');

    $hc = $configResponse['health_center'] ?? [];

    $code = trim((string) ($hc['code'] ?? ''));
    $account = trim((string) (
        $hc['payment_account_identifier'] ?? ''
    ));

    if (
        $code === '' ||
        $account === '' ||
        !hash_equals($code, $account) ||
        empty($hc['is_active']) ||
        empty($hc['payment_ready'])
    ) {
        throw new RuntimeException(
            'Facility merchant configuration is not verified.'
        );
    }

    $publicKey = trim((string) (
        $hc['irembopay_public_key'] ?? ''
    ));

    if (!preg_match('/^pk_live_[A-Za-z0-9]+$/', $publicKey)) {
        throw new RuntimeException('Valid public key unavailable.');
    }

} catch (Throwable $e) {
    error_log('Irembo checkout verification: ' . $e->getMessage());
    http_response_code(409);
    exit('Unable to verify this invoice. Contact cashier support.');
}

$invoiceJson = json_encode(
    $invoice,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$keyJson = json_encode(
    $publicKey,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Medisoft - IremboPay</title>
<script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>
<style>
body {
    font-family: system-ui, sans-serif;
    background: #f3f6fa;
    display: grid;
    place-items: center;
    min-height: 100vh;
    margin: 0;
}
main {
    background: white;
    padding: 32px;
    border-radius: 16px;
    max-width: 420px;
    width: calc(100% - 64px);
    text-align: center;
    box-shadow: 0 8px 30px #00000012;
}
button {
    background: #155eef;
    color: white;
    border: 0;
    padding: 14px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
}
p { color: #526071; }
</style>
</head>
<body>
<main>
    <h2>Pay with IremboPay</h2>
    <p>Invoice verified for the current health center.</p>
    <p>Amount:
        <strong><?= htmlspecialchars(
            (string) $payment['expected_amount'],
            ENT_QUOTES,
            'UTF-8'
        ) ?> RWF</strong>
    </p>
    <button id="payButton" type="button">
        Open IremboPay Checkout
    </button>
    <p id="message">Loading payment window...</p>
</main>

<script>
const invoiceNumber = <?= $invoiceJson ?>;
const publicKey = <?= $keyJson ?>;

function openPayment() {
    const message = document.getElementById("message");

    if (!window.IremboPay ||
        typeof window.IremboPay.initiate !== "function") {
        message.textContent =
            "IremboPay is unavailable. Please try again.";
        return;
    }

    try {
        IremboPay.initiate({
            publicKey: publicKey,
            invoiceNumber: invoiceNumber,
            locale: IremboPay.locale.EN,
            callback: function(error, response) {
                if (error) {
                    message.textContent =
                        "Payment was not completed. You may retry checkout.";
                    return;
                }

                message.textContent =
                    "Checking payment confirmation. Return to Medisoft and refresh payment status.";
            }
        });

        message.textContent =
            "Complete your payment in the IremboPay window.";
    } catch (error) {
        message.textContent =
            "Could not open checkout. Please try again.";
    }
}

document.getElementById("payButton")
    .addEventListener("click", openPayment);

window.addEventListener("load", openPayment);
</script>
</body>
</html>
