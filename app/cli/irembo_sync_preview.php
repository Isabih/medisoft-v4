<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../logics/MedisoftCentralPaymentClient.php';

$pdo = (new Database())->connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$rows = $pdo->query("
    SELECT id, irembo_invoice, expected_amount, currency
    FROM payment_transactions
    WHERE payment_method = 'IREMBO'
      AND status = 'PENDING'
    ORDER BY id
")->fetchAll(PDO::FETCH_ASSOC);

$central = new MedisoftCentralPaymentClient();

echo "===== IREMBO PAYMENT SYNC PREVIEW =====\n";

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $invoice = trim((string) ($row['irembo_invoice'] ?? ''));

    if ($invoice === '') {
        echo "Payment #{$id}: NO INVOICE - requires review\n";
        continue;
    }

    try {
        $result = $central->request(
            'GET',
            '/health-center/payments/lookup',
            ['local_bill_id' => 'MED-' . $id]
        );

        $identityMatches =
            ($result['local_bill_id'] ?? '') === 'MED-' . $id &&
            ($result['invoice_number'] ?? '') === $invoice;

        $amountMatches =
            isset($result['amount']) &&
            is_numeric($result['amount']) &&
            number_format((float) $result['amount'], 2, '.', '') ===
            number_format((float) $row['expected_amount'], 2, '.', '');

        $currencyMatches =
            strtoupper((string) ($result['currency'] ?? '')) === 'RWF' &&
            (string) $row['currency'] === 'RWF';

        if (!$identityMatches || !$amountMatches || !$currencyMatches) {
            echo "Payment #{$id}: MISMATCH - manual review\n";
            continue;
        }

        $status = strtoupper((string) ($result['payment_status'] ?? ''));

        if ($status === 'PAID') {
            echo "Payment #{$id}: CENTRAL PAID - eligible for finalization check\n";
        } else {
            echo "Payment #{$id}: CENTRAL {$status} - no receipt created\n";
        }
    } catch (Throwable $e) {
        // No automatic retry, receipt creation or payment mutation.
        echo "Payment #{$id}: LOOKUP FAILED - no changes\n";
    }
}

echo "===== PREVIEW COMPLETE: NO DATABASE CHANGES =====\n";
