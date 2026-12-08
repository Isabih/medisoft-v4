<?php
declare(strict_types=1);

/**
 * Medisoft verified IremboPay receipt confirmation.
 *
 * Does not trust browser payment callbacks.
 * Does not create invoices.
 * Does not handle CASH.
 *
 * The existing payment service verifies the gateway
 * and finalizes the receipt transaction.
 */

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode([
        'status' => 'error',
        'message' => 'POST required.',
    ]);
    exit;
}

PaymentApiSecurity::requireCsrf();

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentService.php';

try {
    $input = json_decode(
        (string) file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid request.');
    }

    $invoice = trim((string) (
        $input['invoiceNumber'] ?? ''
    ));

    $clientId = filter_var(
        $input['client_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $date = trim((string) ($input['date'] ?? ''));

    $parsedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    if (
        $invoice === '' ||
        strlen($invoice) > 100 ||
        $clientId === false ||
        $clientId === null ||
        $clientId <= 0 ||
        !$parsedDate ||
        $parsedDate->format('Y-m-d') !== $date
    ) {
        throw new InvalidArgumentException(
            'Valid invoice, patient and visit date required.'
        );
    }

    $pdo = (new Database())->connect();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $database = (string) $pdo->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    if (
        !defined('DB_NAME') ||
        !hash_equals((string) DB_NAME, $database)
    ) {
        throw new RuntimeException('Database mismatch.');
    }

    // Never finalize an invoice chosen from another
    // patient, visit or payment method.

    $stmt = $pdo->prepare("
        SELECT
            id,
            status,
            receipt_id,
            gateway_source
        FROM payment_transactions
        WHERE irembo_invoice = ?
          AND client_id = ?
          AND visit_date = ?
          AND payment_method = 'IREMBO'
        LIMIT 1
    ");

    $stmt->execute([
        $invoice,
        $clientId,
        $date,
    ]);

    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        http_response_code(409);

        echo json_encode([
            'status' => 'error',
            'payment_status' => 'UNVERIFIED',
            'message' =>
                'Invoice is not linked to this patient and visit. ' .
                'No receipt created.',
        ]);

        exit;
    }

    $source = (string) (
        $payment['gateway_source'] ?? ''
    );

    if (!in_array($source, ['central', 'local'], true)) {
        throw new RuntimeException(
            'Payment gateway ownership is not established.'
        );
    }

    $service = new IremboPaymentService($pdo);

    // Existing PAID transactions must already have
    // a valid receipt. Do not invent a new one.

    if ($payment['status'] === 'PAID') {
        $existingReceipt = (int) (
            $payment['receipt_id'] ?? 0
        );

        if ($existingReceipt <= 0) {
            throw new RuntimeException(
                'Paid transaction has no valid receipt reference.'
            );
        }

        $check = $pdo->prepare("
            SELECT COUNT(*)
            FROM receipts
            WHERE receipt_id = ?
              AND client_id = ?
              AND irembo_invoice = ?
              AND deleted = 0
        ");

        $check->execute([
            $existingReceipt,
            $clientId,
            $invoice,
        ]);

        if ((int) $check->fetchColumn() === 0) {
            throw new RuntimeException(
                'Paid transaction receipt is missing.'
            );
        }

        $result = [
            'status' => 'success',
            'payment_status' => 'PAID',
            'receipt_id' => $existingReceipt,
        ];
    } else {
        if ($payment['status'] !== 'PENDING') {
            http_response_code(409);

            echo json_encode([
                'status' => 'error',
                'payment_status' => $payment['status'],
                'message' =>
                    'This transaction is not awaiting confirmation.',
            ]);

            exit;
        }

        // This function verifies the gateway's
        // authoritative payment status, invoice identity
        // and amount before issuing any receipt.
        //
        // It uses ReceiptNumberAllocator to keep receipt
        // creation, order settlement and transaction
        // finalization inside one database transaction.

        $result = $service->finalizeIfVerified($invoice);
    }

    if (($result['payment_status'] ?? '') !== 'PAID') {
        echo json_encode([
            'status' => 'success',
            'payment_status' => 'PENDING',
            'message' =>
                'Payment is not yet verified as paid. ' .
                'No receipt created.',
        ]);

        exit;
    }

    $receiptId = (int) (
        $result['receipt_id'] ?? 0
    );

    if ($receiptId <= 0) {
        // If a concurrent request completed the payment,
        // read the committed receipt reference.
        $read = $pdo->prepare("
            SELECT receipt_id
            FROM payment_transactions
            WHERE id = ?
              AND status = 'PAID'
        ");

        $read->execute([(int) $payment['id']]);

        $receiptId = (int) $read->fetchColumn();
    }

    if ($receiptId <= 0) {
        throw new RuntimeException(
            'Payment confirmed but receipt reference unavailable.'
        );
    }

    $receiptCheck = $pdo->prepare("
        SELECT COUNT(*)
        FROM receipts
        WHERE receipt_id = ?
          AND client_id = ?
          AND irembo_invoice = ?
          AND deleted = 0
    ");

    $receiptCheck->execute([
        $receiptId,
        $clientId,
        $invoice,
    ]);

    $receiptRows = (int) $receiptCheck->fetchColumn();

    if ($receiptRows <= 0) {
        throw new RuntimeException(
            'Receipt finalization requires reconciliation.'
        );
    }

    echo json_encode([
        'status' => 'success',
        'payment_status' => 'PAID',
        'receipt_id' => $receiptId,
        'total_items' => $receiptRows,
        'message' => 'Verified IremboPay receipt available.',
    ], JSON_THROW_ON_ERROR);

} catch (InvalidArgumentException $e) {
    http_response_code(422);

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);

} catch (Throwable $e) {
    $reference = bin2hex(random_bytes(6));

    error_log(
        '[Irembo receipt ' . $reference . '] ' .
        get_class($e) . ': ' . $e->getMessage()
    );

    http_response_code(409);

    echo json_encode([
        'status' => 'error',
        'message' =>
            'Payment confirmation is unavailable or requires ' .
            'reconciliation. Do not create another invoice.',
        'reference' => $reference,
    ]);
}
