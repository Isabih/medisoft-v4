<?php
declare(strict_types=1);

require_once __DIR__ . '/LocalIremboSettings.php';
require_once __DIR__ . '/MedisoftFacilityPaymentConfig.php';

final class LocalIremboGateway
{
    private array $config;

    public function __construct(
        private PDO $pdo,
        bool $existingInvoice = false
    ) {
        $stmt = $pdo->query(
            "SELECT active_mode, local_verified
             FROM irembo_payment_mode
             WHERE id = 1"
        );

        $mode = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$mode ||
            (int) $mode['local_verified'] !== 1 ||
            (!$existingInvoice && $mode['active_mode'] !== 'local')
        ) {
            throw new RuntimeException(
                'Local IremboPay is not approved for live payments.'
            );
        }

        $settings = LocalIremboSettings::get(true, $pdo);
        $facility = MedisoftFacilityPaymentConfig::load();

        if (!$settings || (int) $settings['is_enabled'] !== 1) {
            throw new RuntimeException(
                'Local IremboPay merchant is not enabled.'
            );
        }

        $expectedFosa = (string) (
            $facility['HEALTH_CENTER_FOSA_ID'] ?? ''
        );

        $actualFosa = (string) ($settings['fosa_id'] ?? '');

        if (
            $expectedFosa === '' ||
            !hash_equals($expectedFosa, $actualFosa)
        ) {
            throw new RuntimeException(
                'Local IremboPay FOSA identity mismatch.'
            );
        }

        // This authorization is independent of the editable
        // Local Merchant Settings and Central Health Center code.
        $authorizationFile = __DIR__ .
            '/../config/private/local-irembo-merchant.php';

        if (!is_file($authorizationFile)) {
            throw new RuntimeException(
                'Local merchant authorization is missing.'
            );
        }

        $authorization = require $authorizationFile;

        if (!is_array($authorization)) {
            throw new RuntimeException(
                'Invalid Local merchant authorization.'
            );
        }

        $approvedFosa = trim((string) (
            $authorization['fosa_id'] ?? ''
        ));

        $expectedMerchant = trim((string) (
            $authorization['payment_account_identifier'] ?? ''
        ));

        $actualMerchant = trim((string) (
            $settings['payment_account_identifier'] ?? ''
        ));

        if (
            $approvedFosa === '' ||
            $expectedMerchant === '' ||
            !hash_equals($expectedFosa, $approvedFosa) ||
            !hash_equals($expectedMerchant, $actualMerchant)
        ) {
            throw new RuntimeException(
                'Local merchant authorization does not match this facility.'
            );
        }

        foreach ([
            'secret_key',
            'public_key',
            'item_code',
            'callback_url'
        ] as $field) {
            if (trim((string) ($settings[$field] ?? '')) === '') {
                throw new RuntimeException(
                    'Local IremboPay configuration is incomplete.'
                );
            }
        }

        $this->config = $settings;
    }

    public function publicKey(): string
    {
        return (string) $this->config['public_key'];
    }

    private function request(
        string $method,
        string $path,
        ?array $body = null
    ): array {
        $method = strtoupper($method);

        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new InvalidArgumentException(
                'Unsupported IremboPay request method.'
            );
        }

        $url = 'https://api.irembopay.com/payments/'
             . ltrim($path, '/');

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'IremboPay connection unavailable.'
            );
        }

        $headers = [
            'Accept: application/json',
            'X-API-Version: 2',
            'irembopay-secretKey: '
                . $this->config['secret_key']
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
        ];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';

            $options[CURLOPT_HTTPHEADER] = $headers;
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $body,
                JSON_THROW_ON_ERROR
            );
        }

        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        curl_close($ch);

        if (
            !is_string($response) ||
            $httpCode < 200 ||
            $httpCode >= 300
        ) {
            throw new RuntimeException(
                'IremboPay request failed. Check the existing ' .
                'invoice before retrying.'
            );
        }

        $decoded = json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (
            !is_array($decoded) ||
            !is_array($decoded['data'] ?? null)
        ) {
            throw new RuntimeException(
                'Unexpected IremboPay response.'
            );
        }

        return $decoded['data'];
    }

    public function createInvoice(
        int $paymentId,
        int $amount,
        string $phone,
        string $name,
        ?string $email
    ): array {
        if ($paymentId <= 0 || $amount <= 0) {
            throw new InvalidArgumentException(
                'Invalid payment details.'
            );
        }

        $transactionId = 'MED-' . $paymentId;

        $payload = [
            'transactionId' => $transactionId,

            'paymentAccountIdentifier' =>
                $this->config['payment_account_identifier'],

            'customer' => [
                'email' => $email ?: 'user@email.com',
                'phoneNumber' => $phone,
                'name' => $name,
            ],

            'paymentItems' => [[
                'unitAmount' => $amount,
                'quantity' => 1,
                'code' => $this->config['item_code'],
            ]],

            'description' => 'Medisoft patient invoice',
            'expiryAt' => date('c', strtotime('+2 days')),
            'language' => 'EN',
            'callbackUrl' => $this->config['callback_url'],
        ];

        $result = $this->request(
            'POST',
            'invoices',
            $payload
        );

        $this->verifyIdentity(
            $result,
            $transactionId,
            $amount
        );

        return $result;
    }

    public function lookupInvoice(string $invoiceNumber): array
    {
        if (
            $invoiceNumber === '' ||
            strlen($invoiceNumber) > 100 ||
            !preg_match(
                '/^[A-Za-z0-9_-]+$/',
                $invoiceNumber
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid IremboPay invoice number.'
            );
        }

        return $this->request(
            'GET',
            'invoices/' . rawurlencode($invoiceNumber)
        );
    }

    public function verifyIdentity(
        array $invoice,
        string $transactionId,
        int $expectedAmount
    ): void {
        $invoiceNumber = trim((string) (
            $invoice['invoiceNumber'] ?? ''
        ));

        $returnedTransaction = (string) (
            $invoice['transactionId'] ?? ''
        );

        $returnedMerchant = (string) (
            $invoice['paymentAccountIdentifier'] ?? ''
        );

        $returnedCurrency = strtoupper((string) (
            $invoice['currency'] ?? ''
        ));

        $returnedAmount = $invoice['amount'] ?? null;

        if (
            $invoiceNumber === '' ||
            strlen($invoiceNumber) > 100 ||
            !hash_equals(
                $transactionId,
                $returnedTransaction
            ) ||
            !hash_equals(
                (string) $this->config[
                    'payment_account_identifier'
                ],
                $returnedMerchant
            ) ||
            !is_numeric($returnedAmount) ||
            (float) $returnedAmount !== (float) $expectedAmount ||
            $returnedCurrency !== 'RWF'
        ) {
            throw new RuntimeException(
                'IremboPay invoice identity, merchant, ' .
                'currency or amount verification failed.'
            );
        }
    }
}
