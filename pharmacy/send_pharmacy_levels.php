<?php
require_once __DIR__ . '/../link.php';

// Explicit configuration variables (declared here instead of dynamic .env loader)
$RMS_CONSUMPTION_API_URL = 'https://example-rms.test/api/pharmacy-consumption';
$RMS_CONSUMPTION_API_KEY = 'dummy-rms-api-key-123456789';
$RMS_FACILITY_ID = 'HF-001234';
$RMS_FACILITY_NAME = 'Kacyiru Health Centre';
$RMS_SUBMITTED_BY = 'facility-user-01';
$RMS_REPORTING_PERIOD_START = '2026-06-01';
$RMS_REPORTING_PERIOD_END = '2026-06-07';

function print_usage()
{
    echo "Usage:\n";
    echo "  php pharmacy/send_pharmacy_levels.php --start=2026-06-01 --end=2026-06-07 [--facility-id=HF-001234] [--facility-name='Kacyiru Health Centre'] [--submitted-by=facility-user-01]\n\n";
    echo "Environment variables:\n";
    echo "  RMS_CONSUMPTION_API_URL\n";
    echo "  RMS_CONSUMPTION_API_KEY\n";
    echo "  RMS_FACILITY_ID\n";
    echo "  RMS_FACILITY_NAME\n";
    echo "  RMS_SUBMITTED_BY\n";
    echo "\n";
}

function parse_args(array $argv)
{
    $args = [];

    foreach (array_slice($argv, 1) as $item) {
        if ($item === '--help' || $item === '-h') {
            $args['help'] = true;
            continue;
        }

        if (strpos($item, '=') === false) {
            $args['unknown'][] = $item;
            continue;
        }

        [$key, $value] = explode('=', $item, 2);
        $key = ltrim($key, '-');
        $args[$key] = $value;
    }

    return $args;
}

function get_arg_value(array $args, string $key, string $envKey, string $fallback = ''): string
{
    if (isset($args[$key]) && trim((string)$args[$key]) !== '') {
        return trim((string)$args[$key]);
    }

    $envValue = getenv($envKey);
    if (is_string($envValue) && trim($envValue) !== '') {
        return trim($envValue);
    }

    return $fallback;
}

function ensure_submission_log(PDO $pdo): void
{
    $sql = "
        CREATE TABLE IF NOT EXISTS rms_pharmacy_submission_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            submission_id VARCHAR(128) NOT NULL,
            source_system VARCHAR(64) NOT NULL,
            facility_id VARCHAR(64) NOT NULL,
            facility_name VARCHAR(255) NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            submitted_at DATETIME NOT NULL,
            payload_hash CHAR(64) NOT NULL,
            status ENUM('pending','sent','failed','duplicate') NOT NULL DEFAULT 'pending',
            response_code INT NULL,
            response_body LONGTEXT NULL,
            error_message TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_rms_submission (submission_id),
            KEY idx_rms_period (facility_id, period_start, period_end),
            KEY idx_rms_hash (payload_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";

    $pdo->exec($sql);
}

function get_existing_submission(PDO $pdo, string $facilityId, string $periodStart, string $periodEnd): ?array
{
    $sql = "
        SELECT id, submission_id, status, payload_hash
        FROM rms_pharmacy_submission_log
        WHERE facility_id = :facility_id
          AND period_start = :period_start
          AND period_end = :period_end
        ORDER BY created_at DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':facility_id' => $facilityId,
        ':period_start' => $periodStart,
        ':period_end' => $periodEnd,
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function get_latest_stock_balance_before_date(PDO $pdo, int $productId, string $referenceDate): int
{
    $sql = "
        SELECT balance
        FROM stock
        WHERE prod_id = :prod_id
          AND date < :reference_date
        ORDER BY date DESC, stock_id DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':prod_id' => $productId,
        ':reference_date' => $referenceDate,
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)($row['balance'] ?? 0);
}

function get_quantity_received(PDO $pdo, int $productId, string $startDate, string $endDate): int
{
    $sql = "
        SELECT COALESCE(SUM(received), 0) AS total_received
        FROM stock
        WHERE prod_id = :prod_id
          AND date BETWEEN :start_date AND :end_date
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':prod_id' => $productId,
        ':start_date' => $startDate,
        ':end_date' => $endDate,
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)($row['total_received'] ?? 0);
}

function get_quantity_consumed(PDO $pdo, int $productId, string $startDate, string $endDate): int
{
    $sql = "
        SELECT COALESCE(SUM(quantity), 0) AS total_consumed
        FROM orders
        WHERE item = :prod_id
          AND type = 'med'
          AND date BETWEEN :start_date AND :end_date
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':prod_id' => $productId,
        ':start_date' => $startDate,
        ':end_date' => $endDate,
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)($row['total_consumed'] ?? 0);
}

function get_next_submission_sequence(PDO $pdo): int
{
    $sql = "
        SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(submission_id, '-', -1) AS UNSIGNED)), 0) + 1
        FROM rms_pharmacy_submission_log
        WHERE submission_id LIKE 'MEDISOFT-%'
          AND DATE(created_at) = CURDATE()
    ";

    $stmt = $pdo->query($sql);
    return (int)($stmt->fetchColumn() ?: 1);
}

function build_submission_id(PDO $pdo): string
{
    $sequence = get_next_submission_sequence($pdo);
    return sprintf('MEDISOFT-%s-%06d', date('Ymd'), $sequence);
}

function send_to_api(array $payload, string $apiUrl, string $apiKey): array
{
    $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $headers = "Content-Type: application/json\r\nAccept: application/json\r\nX-API-KEY: {$apiKey}\r\n";

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => $body,
            'timeout' => 45,
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ];

    $context = stream_context_create($opts);
    $raw = @file_get_contents($apiUrl, false, $context);

    $httpCode = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $hdr) {
            if (preg_match('#HTTP/\d+\.\d+\s+(\d{3})#', $hdr, $m)) {
                $httpCode = (int)$m[1];
                break;
            }
        }
    }

    $error = null;
    if ($raw === false) {
        $err = error_get_last();
        $error = $err['message'] ?? 'Unknown error during HTTP request';
    }

    return [
        'http_code' => (int)$httpCode,
        'response_body' => $raw === false ? '' : (string)$raw,
        'error' => $error,
    ];
}

function ensure_valid_date(string $value, string $label): string
{
    $date = trim($value);
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        throw new InvalidArgumentException("Invalid {$label}. Use YYYY-MM-DD.");
    }

    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException("Invalid {$label}. Use YYYY-MM-DD.");
    }

    return $date;
}

function run_send_pharmacy_levels(array $options = []): array
{
    global $RMS_CONSUMPTION_API_URL, $RMS_CONSUMPTION_API_KEY, $RMS_FACILITY_ID, $RMS_FACILITY_NAME, $RMS_SUBMITTED_BY, $RMS_REPORTING_PERIOD_START, $RMS_REPORTING_PERIOD_END;

    try {
        $startDate = ensure_valid_date(trim((string)($options['start'] ?? $options['reportingStart'] ?? $RMS_REPORTING_PERIOD_START)), 'start date');
        $endDate = ensure_valid_date(trim((string)($options['end'] ?? $options['reportingEnd'] ?? $RMS_REPORTING_PERIOD_END)), 'end date');

        if (strtotime($endDate) < strtotime($startDate)) {
            throw new InvalidArgumentException('End date must be after or equal to start date.');
        }

        $facilityId = trim((string)($options['facility_id'] ?? $options['facilityId'] ?? $RMS_FACILITY_ID));
        $facilityName = trim((string)($options['facility_name'] ?? $options['facilityName'] ?? $RMS_FACILITY_NAME));
        $submittedBy = trim((string)($options['submitted_by'] ?? $options['submittedBy'] ?? $RMS_SUBMITTED_BY));
        $apiUrl = trim((string)($options['url'] ?? $options['api_url'] ?? $RMS_CONSUMPTION_API_URL));
        $apiKey = trim((string)($options['api_key'] ?? $options['apiKey'] ?? $RMS_CONSUMPTION_API_KEY));

        if ($apiUrl === '' || $apiKey === '') {
            throw new InvalidArgumentException('Missing API credentials. Provide api_url and api_key in options or set defaults in this file.');
        }

        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        ensure_submission_log($pdo);

        $existing = get_existing_submission($pdo, $facilityId, $startDate, $endDate);
        if ($existing) {
            return [
                'success' => false,
                'reason' => 'duplicate',
                'message' => "Duplicate submission skipped for facility {$facilityId} and period {$startDate} to {$endDate}.",
                'existing' => $existing,
            ];
        }

        $items = [];
        $productStatement = $pdo->query("SELECT prod_id, description, code, qtty FROM products WHERE type = 'med' ORDER BY description ASC");
        $lineId = 1;

        while ($row = $productStatement->fetch()) {
            $productId = (int)$row['prod_id'];
            $productCode = trim((string)$row['code']);
            $closingBalance = (int)($row['qtty'] ?? 0);
            $quantityReceived = get_quantity_received($pdo, $productId, $startDate, $endDate);
            $quantityConsumed = get_quantity_consumed($pdo, $productId, $startDate, $endDate);

            if ($productCode === '' && $quantityReceived === 0 && $quantityConsumed === 0 && $closingBalance === 0) {
                continue;
            }

            $latestStock = $pdo->prepare("SELECT batchno, expdate, balance FROM stock WHERE prod_id = :prod_id ORDER BY date DESC, stock_id DESC LIMIT 1");
            $latestStock->execute([':prod_id' => $productId]);
            $stockRow = $latestStock->fetch();

            $openingBalance = get_latest_stock_balance_before_date($pdo, $productId, $startDate);
            $batchNumber = $stockRow['batchno'] ?? '';
            $expiryDate = $stockRow['expdate'] ?? null;

            $items[] = [
                'lineId' => (string)$lineId++,
                'externalItemCode' => $productCode !== '' ? $productCode : 'ITEM-' . str_pad((string)$productId, 6, '0', STR_PAD_LEFT),
                'npcCode' => $productCode !== '' ? $productCode : '0',
                'materialCode' => 'MAT-' . str_pad((string)$productId, 6, '0', STR_PAD_LEFT),
                'itemDescription' => $row['description'],
                'unitOfMeasure' => 'BOX',
                'openingBalance' => $openingBalance,
                'quantityReceived' => $quantityReceived,
                'quantityConsumed' => $quantityConsumed,
                'adjustments' => 0,
                'losses' => 0,
                'closingBalance' => $closingBalance,
                'daysOutOfStock' => 0,
                'batchNumber' => $batchNumber,
                'expiryDate' => $expiryDate ? date('Y-m-d', strtotime((string)$expiryDate)) : null,
                'remarks' => 'Normal consumption',
            ];
        }

        if (empty($items)) {
            return [
                'success' => false,
                'reason' => 'no_items',
                'message' => "No pharmacy items found for facility {$facilityId} and period {$startDate} to {$endDate}.",
            ];
        }

        $payload = [
            'submissionId' => build_submission_id($pdo),
            'sourceSystem' => 'MEDISOFT',
            'facilityId' => $facilityId,
            'facilityName' => $facilityName,
            'reportingPeriodStart' => $startDate,
            'reportingPeriodEnd' => $endDate,
            'submittedAt' => gmdate('c'),
            'submittedBy' => $submittedBy,
            'items' => $items,
        ];

        $payloadHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $insertSql = "
            INSERT INTO rms_pharmacy_submission_log (
                submission_id, source_system, facility_id, facility_name, period_start, period_end, submitted_at, payload_hash, status
            ) VALUES (
                :submission_id, :source_system, :facility_id, :facility_name, :period_start, :period_end, :submitted_at, :payload_hash, 'pending'
            )
        ";

        $stmt = $pdo->prepare($insertSql);
        $stmt->execute([
            ':submission_id' => $payload['submissionId'],
            ':source_system' => 'MEDISOFT',
            ':facility_id' => $facilityId,
            ':facility_name' => $facilityName,
            ':period_start' => $startDate,
            ':period_end' => $endDate,
            ':submitted_at' => date('Y-m-d H:i:s'),
            ':payload_hash' => $payloadHash,
        ]);

        $apiResponse = send_to_api($payload, $apiUrl, $apiKey);

        $status = ($apiResponse['http_code'] >= 200 && $apiResponse['http_code'] < 300) ? 'sent' : 'failed';
        $errorMessage = null;
        if ($status === 'failed') {
            $errorMessage = $apiResponse['error'] ?? ('API returned HTTP ' . $apiResponse['http_code']);
        }

        $updateSql = "
            UPDATE rms_pharmacy_submission_log
            SET status = :status,
                response_code = :response_code,
                response_body = :response_body,
                error_message = :error_message,
                updated_at = CURRENT_TIMESTAMP
            WHERE submission_id = :submission_id
        ";

        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([
            ':status' => $status,
            ':response_code' => $apiResponse['http_code'],
            ':response_body' => $apiResponse['response_body'],
            ':error_message' => $errorMessage,
            ':submission_id' => $payload['submissionId'],
        ]);

        if ($status === 'sent') {
            return [
                'success' => true,
                'message' => 'Pharmacy consumption payload sent successfully.',
                'submission_id' => $payload['submissionId'],
                'api_response' => $apiResponse,
            ];
        }

        return [
            'success' => false,
            'message' => 'Pharmacy consumption submission failed.',
            'submission_id' => $payload['submissionId'],
            'api_response' => $apiResponse,
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
        ];
    }
}

// CLI entry-point: support calling the script directly.
if (php_sapi_name() === 'cli' && isset($argv) && basename(__FILE__) === basename($argv[0])) {
    $arguments = parse_args($argv);
    if (!empty($arguments['help'])) {
        print_usage();
        exit(0);
    }

    $opts = [
        'start' => $arguments['start'] ?? null,
        'end' => $arguments['end'] ?? null,
        'facility_id' => $arguments['facility-id'] ?? null,
        'facility_name' => $arguments['facility-name'] ?? null,
        'submitted_by' => $arguments['submitted-by'] ?? null,
        'url' => $arguments['url'] ?? null,
        'api_key' => $arguments['api-key'] ?? null,
    ];

    $res = run_send_pharmacy_levels($opts);
    if (!empty($res['message'])) {
        echo $res['message'] . PHP_EOL;
    }
    if (!empty($res['submission_id'])) {
        echo 'Submission ID: ' . $res['submission_id'] . PHP_EOL;
    }
    if (!empty($res['api_response'])) {
        echo 'API response code: ' . ($res['api_response']['http_code'] ?? '0') . PHP_EOL;
    }

    exit(!empty($res['success']) ? 0 : 1);
}
