<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';
require_once __DIR__ . '/../../logics/PaymentPreflightService.php';
require_once __DIR__ . '/../../logics/LocalIremboGateway.php';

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
        "SELECT id, client_id, visit_date, expected_amount,
                currency, irembo_invoice, snapshot_hash, status, gateway_source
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

    // Do not reopen an invoice for an outdated patient bill.
    $current = (new PaymentPreflightService($pdo))->check(
        (int) $payment['client_id'],
        (string) $payment['visit_date']
    );

    $originalAmount = number_format(
        (float) $payment['expected_amount'], 2, '.', ''
    );

    $currentAmount = number_format(
        (float) $current['payable_amount'], 2, '.', ''
    );

    $amountChanged = $originalAmount !== $currentAmount;

    $fingerprintChanged = !hash_equals(
        (string) $payment['snapshot_hash'],
        (string) $current['payment_fingerprint']
    );

    if ($amountChanged || $fingerprintChanged) {
        $originalAmount = number_format(
            (float) $payment['expected_amount'], 0, '.', ','
        );

        $currentAmount = number_format(
            (float) $current['payable_amount'], 0, '.', ','
        );

        throw new RuntimeException(
            ($amountChanged ? 'PATIENT_BILL_CHANGED|' : 'PATIENT_BILL_DETAILS_CHANGED|')
            . $originalAmount . '|'
            . $currentAmount
        );
    }

    $billId = 'MED-' . $paymentId;

    $source = (string) ($payment['gateway_source'] ?? '');

    if ($source === 'local') {
        // Direct Local gateway. No Central server request.
        // Constructor rejects unapproved or mismatched merchants.
        $localGateway = new LocalIremboGateway($pdo, true);

        $invoice = trim((string) $payment['irembo_invoice']);

        $details = $localGateway->lookupInvoice($invoice);

        $localGateway->verifyIdentity(
            $details,
            $billId,
            (int) $payment['expected_amount']
        );

        if (!hash_equals(
            $invoice,
            (string) ($details['invoiceNumber'] ?? '')
        )) {
            throw new RuntimeException(
                'Local invoice number mismatch.'
            );
        }

        $status = strtoupper(trim((string) (
            $details['paymentStatus'] ?? ''
        )));

        if (!in_array($status, ['NEW', 'PENDING'], true)) {
            throw new RuntimeException(
                'Local invoice is not awaiting payment.'
            );
        }

        if ((string) $payment['currency'] !== 'RWF') {
            throw new RuntimeException(
                'Local invoice currency mismatch.'
            );
        }

        $publicKey = $localGateway->publicKey();

    } elseif ($source === 'central' || $source === '') {

        // Central invoices, including legacy unclassified
        // transactions, keep their original Central checks.
        $central = new MedisoftCentralPaymentClient();

        $details = $central->request(
            'GET',
            '/health-center/payments/lookup',
            ['local_bill_id' => $billId]
        );

        $invoice = trim((string) (
            $details['invoice_number'] ?? ''
        ));

        if (
            $invoice === '' ||
            strlen($invoice) > 100 ||
            (string) ($details['local_bill_id'] ?? '') !== $billId ||
            $invoice !== (string) $payment['irembo_invoice'] ||
            !isset($details['amount']) ||
            !is_numeric($details['amount']) ||
            number_format(
                (float) $details['amount'], 2, '.', ''
            ) !== number_format(
                (float) $payment['expected_amount'], 2, '.', ''
            ) ||
            strtoupper((string) (
                $details['currency'] ?? ''
            )) !== 'RWF' ||
            (string) $payment['currency'] !== 'RWF' ||
            !in_array(
                strtoupper((string) (
                    $details['payment_status'] ?? ''
                )),
                ['NEW', 'PENDING'],
                true
            )
        ) {
            throw new RuntimeException(
                'Central invoice verification failed.'
            );
        }

        $configResponse = $central->request(
            'GET',
            '/health-center/config'
        );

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
                'Central merchant verification failed.'
            );
        }

        $publicKey = trim((string) (
            $hc['irembopay_public_key'] ?? ''
        ));

    } else {
        throw new RuntimeException(
            'Unknown invoice gateway.'
        );
    }

    if (!preg_match(
        '/^pk_live_[A-Za-z0-9]+$/',
        $publicKey
    )) {
        throw new RuntimeException(
            'Verified public key unavailable.'
        );
    }

} catch (Throwable $e) {
    error_log('Irembo checkout verification: ' . $e->getMessage());
    http_response_code(409);

    $message = 'Unable to verify this invoice. Contact cashier support.';

    if (str_starts_with($e->getMessage(), 'PATIENT_BILL_CHANGED|') ||
        str_starts_with($e->getMessage(), 'PATIENT_BILL_DETAILS_CHANGED|')) {
        $parts = explode('|', $e->getMessage());

        if (count($parts) === 3) {
            if ($parts[0] === 'PATIENT_BILL_DETAILS_CHANGED') {
                $message = 'The patient bill details have changed, although '
                    . 'the total remains ' . $parts[2] . ' RWF. '
                    . 'Please review the services and insurance details '
                    . 'before reopening this invoice.';
            } else {
                $message = 'Patient bill amount has changed. '
                    . 'Original invoice: ' . $parts[1] . ' RWF. '
                    . 'Current bill: ' . $parts[2] . ' RWF. '
                    . 'The existing invoice requires reconciliation.';
            }
        }
    }

    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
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
