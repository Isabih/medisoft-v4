<?php

declare(strict_types=1);

require_once __DIR__ . '/../../link2.php';

$secureDirectory = 'C:/xampp/medisoft-private/irembopay';
$identityFile = $secureDirectory . '/installation.json';
$privateKeyFile = $secureDirectory . '/installation.key';

try {
    $pdo = (new Database())->connect();

    $rows = $pdo->query(
        'SELECT fosaid FROM address LIMIT 2'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (count($rows) !== 1) {
        throw new RuntimeException('Expected exactly one facility identity.');
    }

    $fosaId = trim((string) $rows[0]);

    if (!preg_match('/^[0-9]{1,20}$/', $fosaId)) {
        throw new RuntimeException('Invalid facility FOSA ID.');
    }

    if (!is_dir($secureDirectory) &&
        !mkdir($secureDirectory, 0700, true) &&
        !is_dir($secureDirectory)) {
        throw new RuntimeException('Cannot create secure storage.');
    }

    if (is_file($identityFile) || is_file($privateKeyFile)) {
        throw new RuntimeException(
            'An installation identity already exists. Do not regenerate it.'
        );
    }

    $key = openssl_pkey_new([
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ]);

    if ($key === false ||
        !openssl_pkey_export($key, $privateKey)) {
        throw new RuntimeException('Cannot generate installation key.');
    }

    $publicKey = openssl_pkey_get_details($key)['key'] ?? null;

    if (!is_string($publicKey)) {
        throw new RuntimeException('Cannot export public key.');
    }

    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    $hex = bin2hex($bytes);

    $installationId = sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20)
    );

    if (file_put_contents($privateKeyFile, $privateKey, LOCK_EX) === false) {
        throw new RuntimeException('Cannot save installation private key.');
    }

    @chmod($privateKeyFile, 0600);

    $identity = [
        'installation_id' => $installationId,
        'fosa_id' => $fosaId,
        'public_key' => $publicKey,
    ];

    if (file_put_contents(
        $identityFile,
        json_encode($identity, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        LOCK_EX
    ) === false) {
        throw new RuntimeException('Cannot save installation identity.');
    }

    $ch = curl_init(
        'https://irembopay.asyncafrica.com/api/health-center/installations/request'
    );

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $identity,
            JSON_THROW_ON_ERROR
        ),
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
    ]);

    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    echo "Facility FOSA: {$fosaId}\n";
    echo "Installation ID: {$installationId}\n";
    echo "Public key SHA256: " . hash('sha256', $publicKey) . "\n";
    echo "Central HTTP status: {$status}\n";

    if ($response === false) {
        echo "Connection failed. Keep the saved identity for retry.\n";
    } else {
        $result = json_decode($response, true);

        echo "Response: " . (
            is_array($result)
                ? ($result['message'] ?? 'No message')
                : 'Invalid response'
        ) . "\n";
    }

} catch (Throwable $e) {
    fwrite(STDERR, "Activation error: {$e->getMessage()}\n");
    exit(1);
}
