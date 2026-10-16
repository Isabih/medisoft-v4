<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentPreflightService.php';
require_once __DIR__ . '/ReceiptNumberAllocator.php';
require_once __DIR__ . '/MedisoftCentralPaymentClient.php';

final class IremboPaymentService
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private static function config(string $key): string
    {
        $file = __DIR__ . '/../config/irembo.local.php';

        $settings = is_file($file)
            ? require $file
            : [];

        if (!is_array($settings)) {
            throw new RuntimeException('Invalid Irembo configuration.');
        }

        $value = trim((string) ($settings[$key] ?? ''));

        if ($value === '') {
            $value = trim((string) getenv($key));
        }

        if ($value === '') {
            throw new RuntimeException(
                'Missing Irembo configuration: ' . $key
            );
        }

        return $value;
    }

    private static function gateway(string $method, string $path, ?array $payload = null): array
    {
        $base = rtrim((string) (getenv('IREMBO_API_BASE') ?: 'https://api.irembopay.com/payments'), '/');
        if ($base !== 'https://api.irembopay.com/payments' &&
            !str_starts_with($base, 'https://')) {
            throw new RuntimeException('Irembo API URL must use HTTPS.');
        }
        $url = $base . '/' . ltrim($path, '/');
        $headers = [
            'Accept: application/json',
            'X-API-Version: 2',
            'irembopay-secretKey: ' . self::config('IREMBO_SECRET'),
        ];
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Could not create payment request.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException('Irembo network request failed: ' . $err);
        }
        $json = json_decode($raw, true);
        if ($code < 200 || $code >= 300 || !is_array($json)) {
            throw new RuntimeException('Irembo rejected request (HTTP ' . $code . ').');
        }
        return is_array($json['data'] ?? null) ? $json['data'] : $json;
    }

    private static function amount(string|int|float $amount): string
    {
        if (!is_numeric($amount)) {
            throw new RuntimeException('Invalid payment amount.');
        }
        return number_format((float) $amount, 2, '.', '');
    }

    private static function checkoutUrl(string $invoice): string
    {
        $base = rtrim((string) (getenv('IREMBO_CHECKOUT_BASE') ?: 'https://checkout.irembopay.com'), '/');
        return $base . '/' . rawurlencode($invoice);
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

        // Do not contact Irembo until all required configuration is present.
        // The central server owns merchant credentials and callback URL.
        // No local Irembo secret is required.
        new MedisoftCentralPaymentClient();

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
            $insert = $this->pdo->prepare("INSERT INTO payment_transactions (client_id, visit_date, payment_method, status, expected_amount, currency, idempotency_key, snapshot_hash, created_by) VALUES (?, ?, 'IREMBO', 'PENDING', ?, 'RWF', ?, ?, ?)");
            $insert->execute([$clientId, $date, $amount, $requestKey, $invoice['payment_fingerprint'], (int) $_SESSION['user_id']]);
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
        $email = (string) ($patient['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = self::config('IREMBO_DEFAULT_CUSTOMER_EMAIL');
        }
        // This bill was reserved locally before the network request.
        // Never retry creation automatically after an uncertain failure.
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

    public static function verifyWebhook(string $body, string $header): bool
    {
        $secret = self::config('IREMBO_SECRET');
        $parts = [];
        foreach (explode(',', $header) as $piece) {
            $pair = explode('=', trim($piece), 2);
            if (count($pair) === 2) $parts[$pair[0]] = $pair[1];
        }
        $timestamp = (string) ($parts['t'] ?? '');
        $signature = (string) ($parts['s'] ?? '');
        if (!preg_match('/^\d{13}$/', $timestamp) || !preg_match('/^[0-9a-f]{64}$/i', $signature)) return false;
        if (abs((int) round(microtime(true) * 1000) - (int) $timestamp) > 300000) return false;
        return hash_equals(hash_hmac('sha256', $timestamp . '#' . $body, $secret), strtolower($signature));
    }

    public function finalizeIfVerified(string $invoiceNumber): array
    {
        if ($invoiceNumber === '' || strlen($invoiceNumber) > 100) {
            throw new InvalidArgumentException('Invalid invoice number.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT id, expected_amount, currency, status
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

        $allocator = new ReceiptNumberAllocator();
        return $allocator->run($this->pdo, function (PDO $pdo, int $receiptId) use ($invoiceNumber, $verifiedAmount): array {
            $stmt = $pdo->prepare("SELECT * FROM payment_transactions WHERE irembo_invoice = ? AND payment_method = 'IREMBO' FOR UPDATE");
            $stmt->execute([$invoiceNumber]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) throw new RuntimeException('Unrecognized Irembo invoice.');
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
            $finish = $pdo->prepare("UPDATE payment_transactions SET status = 'PAID', receipt_id = ?, confirmed_at = NOW() WHERE id = ? AND status = 'PENDING'");
            $finish->execute([$receiptId, $payment['id']]);
            if ($finish->rowCount() !== 1) throw new RuntimeException('Payment settlement race.');
            return ['status' => 'success', 'payment_status' => 'PAID', 'receipt_id' => $receiptId];
        });
    }

    public function currentStatus(int $clientId, string $date): array
    {
        $stmt = $this->pdo->prepare("SELECT id, irembo_invoice, status, receipt_id FROM payment_transactions WHERE client_id = ? AND visit_date = ? AND payment_method = 'IREMBO' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$clientId, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['status' => 'success', 'payment_status' => 'NONE'];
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
