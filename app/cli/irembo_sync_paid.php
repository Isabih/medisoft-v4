<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../logics/IremboPaymentService.php';

$execute = in_array('--execute', $argv, true);

$pdo = (new Database())->connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

echo "===== MEDISOFT IREMBO RECEIPT SYNC =====\n";
echo "Mode: " . ($execute ? 'SETTLEMENT' : 'PREVIEW') . "\n";

$lock = $pdo->query(
    "SELECT GET_LOCK('medisoft_irembo_sync_job', 0)"
)->fetchColumn();

if ((int) $lock !== 1) {
    exit("Another synchronization is running.\n");
}

try {
    $rows = $pdo->query("
        SELECT id, irembo_invoice
        FROM payment_transactions
        WHERE payment_method = 'IREMBO'
          AND status = 'PENDING'
          AND irembo_invoice IS NOT NULL
          AND irembo_invoice <> ''
        ORDER BY id
    ")->fetchAll();

    echo "Pending invoices: " . count($rows) . "\n";

    if (!$execute) {
        echo "PREVIEW COMPLETE: No database changes.\n";
        echo "Execution requires --execute.\n";
        exit(0);
    }

    $service = new IremboPaymentService($pdo);

    $finalized = 0;
    $stillPending = 0;
    $errors = 0;

    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $invoice = trim((string) $row['irembo_invoice']);

        try {
            // This method must verify central PAID status,
            // invoice identity, amount and currency before
            // inserting receipt rows.
            $result = $service->finalizeIfVerified($invoice);

            if (($result['payment_status'] ?? '') === 'PAID') {
                $finalized++;

                echo "Payment #{$id}: PAID";

                if (!empty($result['receipt_id'])) {
                    echo " | Receipt #" .
                        (int) $result['receipt_id'];
                }

                echo "\n";
            } else {
                $stillPending++;
                echo "Payment #{$id}: NOT PAID\n";
            }
        } catch (Throwable $e) {
            $errors++;

            echo "Payment #{$id}: REQUIRES REVIEW\n";

            error_log(
                '[Irembo receipt sync #' . $id . '] ' .
                $e->getMessage()
            );
        }
    }

    echo "\n===== SUMMARY =====\n";
    echo "Paid/finalized: {$finalized}\n";
    echo "Still pending: {$stillPending}\n";
    echo "Errors: {$errors}\n";

    if ($errors > 0) {
        exit(2);
    }
} finally {
    $pdo->query(
        "SELECT RELEASE_LOCK('medisoft_irembo_sync_job')"
    )->fetchColumn();
}
