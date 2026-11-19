<?php
declare(strict_types=1);

require_once __DIR__ . '/LocalIremboSettings.php';
require_once __DIR__ . '/MedisoftFacilityPaymentConfig.php';

final class LocalIremboGateway
{
    private array $config;

    private const API_BASE =
        'https://api.irembopay.com/payments/';

    public function __construct(
        private PDO $pdo,
        bool $existingInvoice = false
    ) {
        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $mode = $this->pdo->query(
            "SELECT active_mode, local_verified
             FROM irembo_payment_mode
             WHERE id = 1"
        )->fetch(PDO::FETCH_ASSOC);

        if (
            !$mode ||
            (int) $mode['local_verified'] !== 1 ||
            (!$existingInvoice && $mode['active_mode'] !== 'local')
        ) {
            throw new RuntimeException(
                'Local IremboPay merchant is not approved.'
            );
        }

        // Reuse the payment transaction connection.
        $settings = LocalIremboSettings::get(true, $pdo);
        $facility = MedisoftFacilityPaymentConfig::load();

        if (
            !$settings ||
            (int) ($settings['is_enabled'] ?? 0) !== 1
        ) {
            throw new RuntimeException(
                'Local IremboPay merchant is not enabled.'
            );
        }

        $fosa = (string) (
            $facility['HEALTH_CENTER_FOSA_ID'] ?? ''
        );

        if (
            $fosa === '' ||
            !hash_equals(
                $fosa,
                (string) ($settings['fosa_id'] ?? '')
            )
        ) {
            throw new RuntimeException(
                'Local merchant FOSA identity mismatch.'
            );
        }

        foreach ([
            'payment_account_identifier',
            'item_code',
            'public_key',
            'secret_key',
            'callback_url',
        ] as $field) {
            if (
                trim((string) ($settings[$field] ?? '')) === ''
            ) {
                throw new RuntimeException(
                    'Local IremboPay credentials are incomplete.'
                );
            }
        }

        $callback = (string) $settings['callback_url'];

        if (
            !filter_var($callback, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url(
                $callback,
                PHP_URL_SCHEME
            )) !== 'https' ||
            parse_url($callback, PHP_URL_USER) !== null ||
            parse_url($callback, PHP_URL_PASS) !== null
        ) {
            throw new RuntimeException(
                'Invalid secure IremboPay callback URL.'
            );
        }

        $this->verifyAuthorization($settings, $fosa);

        $this->config = $settings;
    }

    private static function fingerprint(array $settings): string
    {
        // Must match the approval script's fingerprint format.
        $data = [
            'fosa' => (string) ($settings['fosa_id'] ?? ''),
            'merchant' => (string) (
                $settings['payment_account_identifier'] ?? ''
            ),
            'item' => (string) ($settings['item_code'] ?? ''),
            'public' => (string) ($settings['public_key'] ?? ''),
            'secret' => (string) ($settings['secret_key'] ?? ''),
            'callback' => (string) ($settings['callback_url'] ?? ''),
        ];

        return hash(
            'sha256',
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }

    private function verifyAuthorization(
        array $settings,
        string $fosa
    ): void {
        $path = __DIR__ .
            '/../config/private/local-irembo-merchant.php';

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                'Independent Local merchant authorization is missing.'
            );
        }

        $authorization = require $path;

        if (!is_array($authorization)) {
            throw new RuntimeException(
                'Invalid merchant authorization record.'
            );
        }

        $merchant = (string) (
            $settings['payment_account_identifier'] ?? ''
        );

        $fingerprint = self::fingerprint($settings);

        $authorizedFingerprint = strtolower(trim(
            (string) (
                $authorization['credential_fingerprint'] ?? ''
            )
        ));

        $evidence = trim((string) (
            $authorization['evidence_reference'] ?? ''
        ));

        if (
            !hash_equals(
                $fosa,
                (string) ($authorization['fosa_id'] ?? '')
            ) ||
            !hash_equals(
                $merchant,
                (string) (
                    $authorization['payment_account_identifier'] ?? ''
                )
            ) ||
            !preg_match(
                '/^[a-f0-9]{64}$/',
                $authorizedFingerprint
            ) ||
            !hash_equals(
                $fingerprint,
                $authorizedFingerprint
            ) ||
            $evidence === ''
        ) {
            throw new RuntimeException(
                'Merchant authorization does not match ' .
                'the current facility and credentials.'
            );
        }

        // Approval must have been recorded by the separate
        // approval process, not just declared in a PHP file.
        $stmt = $this->pdo->prepare(
            "SELECT action, credential_fingerprint,
                    evidence_reference
             FROM local_irembo_approval_audit
             WHERE fosa_id = ?
               AND merchant = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        $stmt->execute([$fosa, $merchant]);
        $approval = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$approval ||
            $approval['action'] !== 'APPROVE' ||
            !hash_equals(
                $fingerprint,
                (string) $approval['credential_fingerprint']
            ) ||
            !hash_equals(
                $evidence,
                (string) $approval['evidence_reference']
            )
        ) {
            throw new RuntimeException(
                'Current Local merchant credentials have ' .
                'no valid recorded approval.'
            );
        }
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

        if (
            !preg_match(
                '~^invoices(?:/[A-Za-z0-9_-]+)?$~',
                $path
            )
        ) {
            throw new InvalidArgumentException(
                'Unsupported IremboPay API path.'
            );
        }

        $url = self::API_BASE . $path;

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Cannot initialize IremboPay connection.'
            );
        }

        $headers = [
            'Accept: application/json',
            'X-API-Version: 2',
            'irembopay-secretKey: ' .
                $this->config['secret_key'],
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';

            $options[CURLOPT_POSTFIELDS] = json_encode(
                $body,
                JSON_THROW_ON_ERROR
            );
        }

        $options[CURLOPT_HTTPHEADER] = $headers;

        try {
            curl_setopt_array($ch, $options);

            $response = curl_exec($ch);

            $httpCode = (int) curl_getinfo(
                $ch,
                CURLINFO_HTTP_CODE
            );

            if (
                !is_string($response) ||
                $httpCode < 200 ||
                $httpCode >= 300
            ) {
                // Do not automatically retry an uncertain POST.
                throw new RuntimeException(
                    'IremboPay request failed. Check the ' .
                    'existing invoice before retrying.'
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
                    'Unexpected IremboPay response structure.'
                );
            }

            return $decoded['data'];
        } finally {
            curl_close($ch);
        }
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
                'Invalid invoice amount or payment ID.'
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
            'expiryAt' => date(
                'c',
                strtotime('+2 days')
            ),
            'language' => 'EN',
            'callbackUrl' => $this->config['callback_url'],
        ];

        $invoice = $this->request(
            'POST',
            'invoices',
            $payload
        );

        $this->verifyIdentity(
            $invoice,
            $transactionId,
            $amount
        );

        return $invoice;
    }

    public function lookupInvoice(
        string $invoiceNumber
    ): array {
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

        $invoice = $this->request(
            'GET',
            'invoices/' . rawurlencode($invoiceNumber)
        );

        if (
            !hash_equals(
                $invoiceNumber,
                (string) ($invoice['invoiceNumber'] ?? '')
            )
        ) {
            throw new RuntimeException(
                'IremboPay returned a different invoice.'
            );
        }

        return $invoice;
    }

    public function verifyIdentity(
        array $invoice,
        string $transactionId,
        int $expectedAmount
    ): void {
        $invoiceNumber = trim((string) (
            $invoice['invoiceNumber'] ?? ''
        ));

        $returnedTransaction = trim((string) (
            $invoice['transactionId'] ?? ''
        ));

        $returnedMerchant = trim((string) (
            $invoice['paymentAccountIdentifier'] ?? ''
        ));

        $currency = strtoupper(trim((string) (
            $invoice['currency'] ?? ''
        )));

        $returnedAmount = $invoice['amount'] ?? null;

        if (
            $invoiceNumber === '' ||
            strlen($invoiceNumber) > 100 ||
            !preg_match(
                '/^[A-Za-z0-9_-]+$/',
                $invoiceNumber
            ) ||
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
            $currency !== 'RWF'
        ) {
            throw new RuntimeException(
                'IremboPay invoice identity, merchant, ' .
                'amount or currency verification failed.'
            );
        }
    }
}
