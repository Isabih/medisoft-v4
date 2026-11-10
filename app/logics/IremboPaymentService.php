<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentPreflightService.php';
require_once __DIR__ . '/ReceiptNumberAllocator.php';
require_once __DIR__ . '/MedisoftCentralPaymentClient.php';
require_once __DIR__ . '/IremboPaymentMode.php';
require_once __DIR__ . '/LocalIremboGateway.php';
require_once __DIR__ . '/MedisoftPaymentSchemaInstaller.php';

final class IremboPaymentService
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        MedisoftPaymentSchemaInstaller::ensure($this->pdo);
    }

    private static function amount(string|int|float $amount): string
    {
        if (!is_numeric($amount)) {
            throw new RuntimeException('Invalid payment amount.');
        }
        return number_format((float) $amount, 2, '.', '');
    }

    public function initiate(int $clientId, string $date, string $expectedHash, string $phone, string $requestKey): array
    {
        if ($clientId <= 0 || !DateTimeImmutable::createFromFormat('!Y-m-d', $date) ||
            DateTimeImmutable::createFromFormat('!Y-m-d', $date)->format('Y-m-d') !== $date ||
            !preg_match('/^[0-9a-f]{64}$/', $expectedHash) ||
            !preg_match('/^[a-zA-Z0-9-]{20,100}$/', $requestKey)) {
            throw new InvalidArgumentException('Invalid invoice request.');
        }
        // Use the patient's registered phone when checkout starts
        // without asking the cashier for a phone number.
        if (trim($phone) === '') {
            $phoneStmt = $this->pdo->prepare(
                'SELECT tel FROM patients WHERE patient_id = ? LIMIT 1'
            );
            $phoneStmt->execute([$clientId]);
            $phone = (string) ($phoneStmt->fetchColumn() ?: '');
        }

        $phone = preg_replace('/\D/', '', $phone);

        if (preg_match('/^2507\d{8}$/', $phone)) {
            $phone = '0' . substr($phone, 3);
        }

        if (!preg_match('/^07[2389]\d{7}$/', $phone)) {
            throw new InvalidArgumentException(
                'Patient has no valid registered phone number. Update the patient profile before initiating IremboPay.'
            );
        }

        // Select the gateway before reserving the payment.
        // Local mode must not contact the Central server.
        $gatewayMode = IremboPaymentMode::current($this->pdo);
        $localGateway = null;

        if ($gatewayMode !== 'local') {
            $centralReadiness = (new MedisoftCentralPaymentClient())
                ->request('GET', '/health-center/config');

            $centralFacility = $centralReadiness['health_center'] ?? [];

            $localConfig = MedisoftFacilityPaymentConfig::load();

            if (
                !is_array($centralFacility) ||
                !hash_equals(
                    (string) $localConfig['HEALTH_CENTER_FOSA_ID'],
                    (string) ($centralFacility['fosa_id'] ?? '')
                ) ||
                empty($centralFacility['payment_ready'])
            ) {
                throw new RuntimeException(
                    'Central payment facility verification failed.'
                );
            }

        }

        // Same receipt lock also serializes the new CASH flow.
        $lock = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute(['medisoft_receipt_sequence']);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Cashier busy. Please retry.');
        }
        $paymentId = 0;
        $amount = '';
        try {
            $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $this->pdo->beginTransaction();

            // Serialize gateway selection, merchant updates and
            // payment reservation using the same singleton row.
            $modeLock = $this->pdo->query(
                "SELECT active_mode, local_verified
                 FROM irembo_payment_mode
                 WHERE id = 1
                 FOR UPDATE"
            )->fetch(PDO::FETCH_ASSOC);

            if (
                !$modeLock ||
                $modeLock['active_mode'] !== $gatewayMode
            ) {
                throw new RuntimeException(
                    'Payment gateway changed. Refresh and retry.'
                );
            }

            if ($gatewayMode === 'local') {
                if ((int) $modeLock['local_verified'] !== 1) {
                    throw new RuntimeException(
                        'Local merchant is not approved.'
                    );
                }

                $merchantLock = $this->pdo->query(
                    "SELECT is_enabled
                     FROM local_irembo_settings
                     WHERE id = 1
                     FOR UPDATE"
                )->fetch(PDO::FETCH_ASSOC);

                if (
                    !$merchantLock ||
                    (int) $merchantLock['is_enabled'] !== 1
                ) {
                    throw new RuntimeException(
                        'Local merchant is not enabled.'
                    );
                }

                // Load the merchant only after taking the locks.
                $localGateway = new LocalIremboGateway($this->pdo);
            }

            $existingKey = $this->pdo->prepare('SELECT id FROM payment_transactions WHERE idempotency_key = ?');
            $existingKey->execute([$requestKey]);
            if ($existingKey->fetchColumn()) {
                throw new RuntimeException('Payment request already submitted. Refresh to check its status.');
            }
            $orders = $this->pdo->prepare("SELECT order_id FROM orders WHERE client_id = ? AND date = ? AND deleted = 0 AND status = 'finished' ORDER BY order_id FOR UPDATE");
            $orders->execute([$clientId, $date]);
            $lockedIds = array_map('intval', $orders->fetchAll(PDO::FETCH_COLUMN));
            if (!$lockedIds) {
                throw new RuntimeException('There are no unpaid orders.');
            }
            $invoice = (new PaymentPreflightService($this->pdo))->check($clientId, $date);
            if (!hash_equals($invoice['order_snapshot_hash'], $expectedHash)) {
                throw new RuntimeException('Invoice changed. Refresh the page.');
            }
            $invoiceIds = array_map('intval', array_column($invoice['items'], 'order_id'));
            sort($lockedIds);
            sort($invoiceIds);
            if ($lockedIds !== $invoiceIds) {
                throw new RuntimeException('Outstanding orders changed.');
            }
            $amount = self::amount($invoice['payable_amount']);
            if ((float) $amount <= 0 || str_ends_with($amount, '.00') === false) {
                throw new RuntimeException('Irembo invoice requires a whole-RWF amount.');
            }
            $marks = implode(',', array_fill(0, count($invoiceIds), '?'));
            $receipt = $this->pdo->prepare("SELECT 1 FROM receipts WHERE order_id IN ($marks) AND deleted = 0 LIMIT 1");
            $receipt->execute($invoiceIds);
            if ($receipt->fetchColumn() !== false) {
                throw new RuntimeException('An order already has a receipt.');
            }
            $active = $this->pdo->prepare("SELECT 1 FROM payment_transaction_items i JOIN payment_transactions t ON t.id = i.payment_transaction_id WHERE i.order_id IN ($marks) AND t.status IN ('PENDING','PAID') LIMIT 1");
            $active->execute($invoiceIds);
            if ($active->fetchColumn() !== false) {
                throw new RuntimeException('An active payment already exists for this visit.');
            }
            $insert = $this->pdo->prepare("INSERT INTO payment_transactions (client_id, visit_date, payment_method, gateway_source, status, expected_amount, currency, idempotency_key, snapshot_hash, created_by) VALUES (?, ?, 'IREMBO', ?, 'PENDING', ?, 'RWF', ?, ?, ?)");
            $insert->execute([$clientId, $date, $gatewayMode, $amount, $requestKey, $invoice['payment_fingerprint'], (int) $_SESSION['user_id']]);
            $paymentId = (int) $this->pdo->lastInsertId();
            $insertItem = $this->pdo->prepare('INSERT INTO payment_transaction_items (payment_transaction_id, order_id, item_name, quantity, unit_price, line_total, insured) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($invoice['items'] as $item) {
                $insertItem->execute([$paymentId, $item['order_id'], $item['item_name'], $item['quantity'], $item['unit_price'], $item['line_total'], $item['insured']]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('medisoft_receipt_sequence')")->fetchColumn();
        }

        // Reserve first, then call gateway: CASH cannot settle the same orders meanwhile.
        // On network uncertainty PENDING stays reserved for reconciliation, not retried blindly.
        $patientStmt = $this->pdo->prepare('SELECT * FROM patients WHERE patient_id = ? LIMIT 1');
        $patientStmt->execute([$clientId]);
        $patient = $patientStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $name = trim(($patient['given_name'] ?? '') . ' ' . ($patient['family_name'] ?? '')) ?: ('Patient #' . $clientId);
        $email = trim((string) ($patient['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = null;
        }
        // This bill was reserved locally before the network request.
        // Never retry creation automatically after an uncertain failure.
        if ($gatewayMode === 'local') {
            $direct = $localGateway->createInvoice(
                $paymentId,
                (int) $amount,
                $phone,
                $name,
                $email
            );

            $gatewayData = [
                'invoice_number' => $direct['invoiceNumber'],
                'amount' => $direct['amount'],
                'currency' => $direct['currency'],
            ];
        } else {
            $central = new MedisoftCentralPaymentClient();

            $gatewayData = $central->request(
                'POST',
                '/health-center/payments/create',
            [
                'local_bill_id' => 'MED-' . $paymentId,
                'amount' => (int) $amount,
                'description' => 'Medisoft patient invoice',
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => $email,
                'language' => 'EN',
                'expiry_at' => date('c', strtotime('+2 days')),
            ]
        );

        }

        $invoiceNo = trim((string) (
            $gatewayData['invoice_number'] ?? ''
        ));

        $returnedAmount = $gatewayData['amount'] ?? null;
        $returnedCurrency = strtoupper((string) (
            $gatewayData['currency'] ?? ''
        ));

        if (
            $invoiceNo === '' ||
            strlen($invoiceNo) > 100 ||
            !is_numeric($returnedAmount) ||
            self::amount($returnedAmount) !== $amount ||
            $returnedCurrency !== 'RWF'
        ) {
            throw new RuntimeException(
                'Central invoice verification failed. Payment remains pending review.'
            );
        }

        // IremboPay invoice creation does not return paymentLinkUrl.
        // Open our verified invoice checkout page instead.
        $checkout = '/hie/medisoft/app/api/payments/irembo_checkout.php'
            . '?payment_id=' . $paymentId;

        $save = $this->pdo->prepare(
            "UPDATE payment_transactions
             SET irembo_invoice = ?
             WHERE id = ?
               AND status = 'PENDING'
               AND irembo_invoice IS NULL"
        );

        $save->execute([$invoiceNo, $paymentId]);

        if ($save->rowCount() !== 1) {
            throw new RuntimeException(
                'Invoice registration requires manual reconciliation.'
            );
        }

        return [
            'status' => 'success',
            'payment_status' => 'PENDING',
            'invoice_number' => $invoiceNo,
            'checkout_url' => $checkout,
            'payment_id' => $paymentId,
        ];
    }

    public function finalizeIfVerified(string $invoiceNumber): array
    {
        if ($invoiceNumber === '' || strlen($invoiceNumber) > 100) {
            throw new InvalidArgumentException('Invalid invoice number.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT id, expected_amount, currency, status, gateway_source
             FROM payment_transactions
             WHERE irembo_invoice = ?
               AND payment_method = 'IREMBO'
             LIMIT 1"
        );
        $stmt->execute([$invoiceNumber]);
        $local = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$local) {
            throw new RuntimeException('Unknown local Irembo invoice.');
        }

        if ($local['status'] === 'PAID') {
            return [
                'status' => 'success',
                'payment_status' => 'PAID',
            ];
        }

        if ($local['status'] !== 'PENDING') {
            throw new RuntimeException('Invoice is not payable.');
        }

        $source = (string) ($local['gateway_source'] ?? '');

        if ($source === 'local') {
            // Direct verification: this branch never calls Central.
            $gateway = new LocalIremboGateway(
                $this->pdo,
                true
            );

            $gatewayInvoice = $gateway->lookupInvoice(
                $invoiceNumber
            );

            $gateway->verifyIdentity(
                $gatewayInvoice,
                'MED-' . (int) $local['id'],
                (int) $local['expected_amount']
            );

            if (!hash_equals(
                $invoiceNumber,
                (string) ($gatewayInvoice['invoiceNumber'] ?? '')
            )) {
                throw new RuntimeException(
                    'Local invoice number mismatch.'
                );
            }

            $status = strtoupper(trim((string) (
                $gatewayInvoice['paymentStatus'] ?? ''
            )));

            if ($status !== 'PAID') {
                return [
                    'status' => 'success',
                    'payment_status' => 'PENDING',
                ];
            }

            // Do not settle an invoice without a confirmed
            // provider payment transaction identifier.
            $transactionId = trim((string) (
                $gatewayInvoice['paymentTransactionId']
                ?? $gatewayInvoice['paymentId']
                ?? ''
            ));

            if ($transactionId === '') {
                throw new RuntimeException(
                    'Local payment lacks a verified provider transaction ID.'
                );
            }

            $verifiedAmount = self::amount(
                $gatewayInvoice['amount']
            );

            if (
                $verifiedAmount !== self::amount(
                    $local['expected_amount']
                ) ||
                (string) $local['currency'] !== 'RWF'
            ) {
                throw new RuntimeException(
                    'Local payment amount mismatch.'
                );
            }

            $gatewayInvoice['payer_phone'] = '';
            $gatewayInvoice['payer_phone_source'] = '';

        } elseif ($source === 'central' || $source === '') {
            $billId = 'MED-' . (int) $local['id'];

            $central = new MedisoftCentralPaymentClient();

            $gatewayInvoice = $central->request(
                'GET',
                '/health-center/payments/lookup',
                ['local_bill_id' => $billId]
            );

            if (
                (string) ($gatewayInvoice['local_bill_id'] ?? '') !== $billId ||
                (string) ($gatewayInvoice['invoice_number'] ?? '') !== $invoiceNumber
            ) {
                throw new RuntimeException(
                    'Central payment identity mismatch.'
                );
            }

            $status = strtoupper((string) (
                $gatewayInvoice['payment_status'] ?? ''
            ));

            if ($status !== 'PAID') {
                return [
                    'status' => 'success',
                    'payment_status' => 'PENDING',
                ];
            }

            if (
                !isset($gatewayInvoice['amount'], $gatewayInvoice['currency']) ||
                !is_numeric($gatewayInvoice['amount']) ||
                strtoupper((string) $gatewayInvoice['currency']) !== 'RWF'
            ) {
                throw new RuntimeException(
                    'Central payment amount or currency is invalid.'
                );
            }

            $verifiedAmount = self::amount($gatewayInvoice['amount']);

            if (
                $verifiedAmount !== self::amount($local['expected_amount']) ||
                (string) $local['currency'] !== 'RWF'
            ) {
                throw new RuntimeException(
                    'Central payment amount mismatch.'
                );
            }

        } else {
            throw new RuntimeException(
                'Unknown payment gateway ownership.'
            );
        }

        $payerPhone = trim((string) ($gatewayInvoice['payer_phone'] ?? ''));
        $payerSource = trim((string) ($gatewayInvoice['payer_phone_source'] ?? ''));

        if (
            $payerPhone === '' ||
            !preg_match('/^(?:\+250|250|0)?7[2389][0-9]{7}$/', $payerPhone) ||
            $payerSource !== 'webhook_customer_phone'
        ) {
            $payerPhone = null;
            $payerSource = null;
        }

        $allocator = new ReceiptNumberAllocator();
        return $allocator->run($this->pdo, function (PDO $pdo, int $receiptId) use ($invoiceNumber, $verifiedAmount, $payerPhone, $payerSource, $source): array {
            $stmt = $pdo->prepare("SELECT * FROM payment_transactions WHERE irembo_invoice = ? AND payment_method = 'IREMBO' FOR UPDATE");
            $stmt->execute([$invoiceNumber]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) throw new RuntimeException('Unrecognized Irembo invoice.');

            $lockedSource = (string) (
                $payment['gateway_source'] ?? ''
            );

            if (!hash_equals($source, $lockedSource)) {
                throw new RuntimeException(
                    'Payment gateway changed during verification.'
                );
            }
            if ($payment['status'] === 'PAID') {
                return ['status' => 'success', 'payment_status' => 'PAID', 'receipt_id' => (int) $payment['receipt_id']];
            }
            if ($payment['status'] !== 'PENDING') throw new RuntimeException('Invoice is not payable.');
            if (self::amount($payment['expected_amount']) !== $verifiedAmount || $payment['currency'] !== 'RWF') {
                throw new RuntimeException('Irembo payment amount mismatch.');
            }
            $items = $pdo->prepare('SELECT order_id FROM payment_transaction_items WHERE payment_transaction_id = ? ORDER BY order_id');
            $items->execute([(int) $payment['id']]);
            $ids = array_map('intval', $items->fetchAll(PDO::FETCH_COLUMN));
            if (!$ids) throw new RuntimeException('Payment has no orders.');
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $orders = $pdo->prepare("SELECT order_id, status, client_id, date, deleted FROM orders WHERE order_id IN ($marks) ORDER BY order_id FOR UPDATE");
            $orders->execute($ids);
            $rows = $orders->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) !== count($ids)) throw new RuntimeException('Payment order count mismatch.');
            foreach ($rows as $row) {
                if ((string) $row['status'] !== 'finished' || (int) $row['client_id'] !== (int) $payment['client_id'] || $row['date'] !== $payment['visit_date'] || (int) $row['deleted'] !== 0) {
                    throw new RuntimeException('Payment order changed; manual review required.');
                }
            }
            $duplicate = $pdo->prepare("SELECT 1 FROM receipts WHERE order_id IN ($marks) AND deleted = 0 LIMIT 1");
            $duplicate->execute($ids);
            if ($duplicate->fetchColumn() !== false) throw new RuntimeException('Order already receipted.');
            $receiptInsert = $pdo->prepare('INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date, irembo_invoice, irembo_status) VALUES (?, ?, ?, ?, ?, 1)');
            $orderUpdate = $pdo->prepare("UPDATE orders SET status = '1' WHERE order_id = ? AND status = 'finished' AND deleted = 0");
            foreach ($ids as $id) {
                $orderUpdate->execute([$id]);
                if ($orderUpdate->rowCount() !== 1) throw new RuntimeException('Order settlement failed.');
                $receiptInsert->execute([$receiptId, $payment['client_id'], $id, $payment['visit_date'], $invoiceNumber]);
            }
            $finish = $pdo->prepare("
                UPDATE payment_transactions
                SET status = 'PAID',
                    receipt_id = ?,
                    confirmed_at = NOW(),
                    payer_phone = ?,
                    payer_phone_source = ?
                WHERE id = ?
                  AND status = 'PENDING'
            ");
            $finish->execute([
                $receiptId,
                $payerPhone,
                $payerSource,
                $payment['id']
            ]);
            if ($finish->rowCount() !== 1) throw new RuntimeException('Payment settlement race.');
            return ['status' => 'success', 'payment_status' => 'PAID', 'receipt_id' => $receiptId];
        });
    }

    public function currentStatus(int $clientId, string $date): array
    {
        $stmt = $this->pdo->prepare("SELECT id, irembo_invoice, status, receipt_id, gateway_source FROM payment_transactions WHERE client_id = ? AND visit_date = ? AND payment_method = 'IREMBO' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$clientId, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['status' => 'success', 'payment_status' => 'NONE'];
        if ($row && ($row['gateway_source'] ?? null) === 'local') {
            if ($row['status'] !== 'PENDING' ||
                empty($row['irembo_invoice'])) {
                return [
                    'status' => 'success',
                    'payment_status' => $row['status'],
                    'receipt_id' => $row['receipt_id'],
                ];
            }

            try {
                $result = $this->finalizeIfVerified(
                    (string) $row['irembo_invoice']
                );
            } catch (Throwable $e) {
                error_log(
                    'Local Irembo verification unavailable: ' .
                    $e->getMessage()
                );
                $result = [
                    'status' => 'success',
                    'payment_status' => 'PENDING',
                ];
            }

            if (($result['payment_status'] ?? '') === 'PENDING') {
                $result['invoice_number'] =
                    (string) $row['irembo_invoice'];
                $result['payment_id'] = (int) $row['id'];
            }

            return $result;
        }

        if ($row['status'] === 'PENDING' && $row['irembo_invoice']) {
            $number = (string) $row['irembo_invoice'];
            try {
                $result = $this->finalizeIfVerified($number);
            } catch (Throwable $e) {
                // An unavailable gateway must not trigger another invoice.
                error_log('Irembo existing invoice status: ' . $e->getMessage());
                $result = ['status' => 'success', 'payment_status' => 'PENDING'];
            }
            if (($result['payment_status'] ?? '') === 'PENDING') {
                $result['invoice_number'] = $number;
                $result['payment_id'] = (int) $row['id'];
                // Checkout URLs must come from central, not be guessed.
                try {
                    $central = new MedisoftCentralPaymentClient();
                    $details = $central->request(
                        'GET',
                        '/health-center/payments/lookup',
                        ['local_bill_id' => 'MED-' . (int) $row['id']]
                    );

                    if (
                        (string) ($details['invoice_number'] ?? '') === $number &&
                        (string) ($details['local_bill_id'] ?? '') ===
                            'MED-' . (int) $row['id']
                    ) {
                        $url = (string) ($details['payment_link_url'] ?? '');
                        $parts = parse_url($url);

                        if (
                            is_array($parts) &&
                            ($parts['scheme'] ?? '') === 'https' &&
                            in_array(
                                strtolower((string) ($parts['host'] ?? '')),
                                ['checkout.irembopay.com', 'dashboard.irembopay.com'],
                                true
                            ) &&
                            !isset($parts['user']) &&
                            !isset($parts['pass'])
                        ) {
                            $result['checkout_url'] = $url;
                        }
                    }
                } catch (Throwable $e) {
                    error_log('Central checkout lookup unavailable.');
                }
            }
            return $result;
        }
        return ['status' => 'success', 'payment_status' => $row['status'], 'receipt_id' => $row['receipt_id']];
    }
}
