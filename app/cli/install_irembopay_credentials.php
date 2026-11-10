<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require_once __DIR__ . '/../../link2.php';

$host = 'irembopay.asyncafrica.com';
$path = '/api/health-center/installations/config';

$identityDir = 'C:/xampp/medisoft-private/irembopay';

$destination = __DIR__ .
    '/../config/private/health-center-auth.php';

try {
    if (file_exists($destination)) {
        throw new RuntimeException(
            'Credentials already exist. Refusing overwrite.'
        );
    }

    $pdo = (new Database())->connect();

    $rows = $pdo->query(
        'SELECT fosaid FROM address LIMIT 2'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (count($rows) !== 1) {
        throw new RuntimeException(
            'Invalid local facility identity.'
        );
    }

    $fosa = str_pad(
        trim((string) $rows[0]),
        4,
        '0',
        STR_PAD_LEFT
    );

    $identity = json_decode(
        file_get_contents($identityDir . '/installation.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (
        !is_array($identity) ||
        !hash_equals('0445', $fosa) ||
        !hash_equals(
            $fosa,
            (string) ($identity['fosa_id'] ?? '')
        )
    ) {
        throw new RuntimeException(
            'Installation FOSA mismatch.'
        );
    }

    $key = openssl_pkey_get_private(
        file_get_contents($identityDir . '/installation.key')
    );

    $details = $key === false
        ? false
        : openssl_pkey_get_details($key);

    if (
        !is_array($details) ||
        !hash_equals(
            (string) ($identity['public_key'] ?? ''),
            (string) ($details['key'] ?? '')
        )
    ) {
        throw new RuntimeException(
            'Installation private key mismatch.'
        );
    }

    $timestamp = (string) time();
    $nonce = bin2hex(random_bytes(16));

    $message = implode("\n", [
        'GET',
        $path,
        $timestamp,
        $nonce,
        hash('sha256', ''),
    ]);

    if (!openssl_sign(
        $message,
        $signature,
        $key,
        OPENSSL_ALGO_SHA256
    )) {
        throw new RuntimeException('Signing failed.');
    }

    $ip = gethostbyname($host);

    if (!filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_IPV4
    )) {
        throw new RuntimeException(
            'Central DNS resolution failed.'
        );
    }

    $ch = curl_init('https://' . $host . $path);

    if ($ch === false) {
        throw new RuntimeException('Cannot initialize cURL.');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_RESOLVE => [
            $host . ':443:' . $ip,
        ],
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-Medisoft-Installation-Id: ' .
                $identity['installation_id'],
            'X-Fosa-Id: ' . $fosa,
            'X-Medisoft-Timestamp: ' . $timestamp,
            'X-Medisoft-Nonce: ' . $nonce,
            'X-Medisoft-Signature: ' .
                base64_encode($signature),
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
    ]);

    $raw = curl_exec($ch);
    $status = (int) curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );
    $errno = curl_errno($ch);

    curl_close($ch);

    if ($raw === false || $errno !== 0 || $status !== 200) {
        throw new RuntimeException(
            'Central provisioning failed (HTTP ' .
            $status . ', cURL ' . $errno . ').'
        );
    }

    $data = json_decode(
        $raw,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($data)) {
        throw new RuntimeException(
            'Invalid configuration response.'
        );
    }

    $centralFosa = trim((string) (
        $data['health_center']['fosa_id'] ?? ''
    ));

    $code = trim((string) (
        $data['health_center']['code'] ?? ''
    ));

    $token = trim((string) (
        $data['credentials']['sync_token'] ?? ''
    ));

    if (
        ($data['status'] ?? null) !== 'success' ||
        !hash_equals($fosa, $centralFosa) ||
        !hash_equals('ZAZAHC_RWF', $code) ||
        $token === ''
    ) {
        throw new RuntimeException(
            'Central facility configuration mismatch.'
        );
    }

    $contents = "<?php\n\nreturn " .
        var_export([
            'code' => $code,
            'sync_token' => $token,
        ], true) .
        ";\n";

    // Exclusive creation: never overwrite credentials.
    $handle = @fopen($destination, 'xb');

    if ($handle === false) {
        throw new RuntimeException(
            'Cannot exclusively create private configuration.'
        );
    }

    $complete = false;

    try {
        $length = strlen($contents);
        $written = 0;

        while ($written < $length) {
            $n = fwrite(
                $handle,
                substr($contents, $written)
            );

            if ($n === false || $n === 0) {
                throw new RuntimeException(
                    'Unable to save facility configuration.'
                );
            }

            $written += $n;
        }

        if (!fflush($handle)) {
            throw new RuntimeException(
                'Unable to flush facility configuration.'
            );
        }

        $complete = true;
    } finally {
        fclose($handle);

        if (!$complete) {
            @unlink($destination);
        }
    }

    echo "===== IREMBOPAY CONFIGURATION =====\n";
    echo "Facility: ZAZA\n";
    echo "FOSA: {$fosa}\n";
    echo "Health center code: VERIFIED\n";
    echo "Sync token: INSTALLED\n";
    echo "Existing credentials overwritten: NO\n";
    echo "RESULT: SUCCESS\n";

} catch (Throwable $e) {
    fwrite(
        STDERR,
        "RESULT: FAILED - " . $e->getMessage() . PHP_EOL
    );
    exit(1);
}
