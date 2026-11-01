<?php
/**
 * Irembo settings of this facility, read from the local table `local_irembo_settings`
 * (single row, id = 1): fosa_id, payment_account_identifier, item_code, public_key,
 * secret_ciphertext, callback_url, is_enabled.
 *
 * Replaces the credentials that were hard-coded in app/api/insert_tm_and_receipt.php and
 * detail/js/irembo.js (the old lines are kept there as comments).
 *
 *  - is_enabled is NOT checked (requested 2026-11-01): the row's values are always used.
 *  - The secret is stored encrypted. It is decrypted with AES-256-GCM using the key in the
 *    environment variable IREMBO_SETTINGS_KEY, or else the file <xampp>/medisoft_private/
 *    irembo_settings.key (path overridable with IREMBO_SETTINGS_KEY_FILE). The key is 64 hex
 *    characters, base64 of 32 bytes, or a 32-character string. Keep a copy of the key file: if it
 *    is lost the secret must be saved again. Accepted layouts of base64(secret_ciphertext): iv(12) | tag(16) | data
 *    or iv(12) | data | tag(16). If there is no key, or it does not open the value, the
 *    secret is '' and the caller falls back to the IREMBO_SECRET environment variable.
 *  - Nothing here logs or returns a secret; the public key is the only value sent to a browser
 *    (app/api/irembo_public_settings.php).
 */

if (!function_exists('irembo_local_settings')) {
    /** The settings row, or null when the table/row is missing. Cached for the request. */
    function irembo_local_settings(PDO $db): ?array
    {
        static $cache = [];
        $k = spl_object_id($db);
        if (array_key_exists($k, $cache)) {
            return $cache[$k];
        }
        try {
            $row = $db->query("SELECT * FROM local_irembo_settings WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $cache[$k] = $row ?: null;
        } catch (Throwable $e) {
            error_log('irembo_settings: local_irembo_settings not read: ' . $e->getMessage());
            $cache[$k] = null;
        }
        return $cache[$k];
    }

    /** Where the key file lives: IREMBO_SETTINGS_KEY_FILE, else <xampp>/medisoft_private/irembo_settings.key
     *  (outside the web folder, so it cannot be downloaded by URL). */
    function irembo_settings_key_file(): string
    {
        $f = getenv('IREMBO_SETTINGS_KEY_FILE');
        return ($f !== false && $f !== '') ? $f : __DIR__ . '/../../../../medisoft_private/irembo_settings.key';
    }

    /** Raw 32-byte key from IREMBO_SETTINGS_KEY, else from the key file, or null. */
    function irembo_settings_key(): ?string
    {
        $v = getenv('IREMBO_SETTINGS_KEY');
        if (($v === false || $v === '') && is_readable(irembo_settings_key_file())) {
            $v = trim((string) file_get_contents(irembo_settings_key_file()));
        }
        if ($v === false || $v === '') {
            return null;
        }
        if (preg_match('/^[0-9a-fA-F]{64}$/', $v)) {
            return hex2bin($v);
        }
        $b = base64_decode($v, true);
        if ($b !== false && strlen($b) === 32) {
            return $b;
        }
        return strlen($v) === 32 ? $v : null;
    }

    /** Decrypted secret key of the settings row, '' when it cannot be read. */
    function irembo_settings_secret(?array $row): string
    {
        $blob = $row['secret_ciphertext'] ?? '';
        if ($blob === '') {
            return '';
        }
        $key = irembo_settings_key();
        if ($key === null) {
            error_log('irembo_settings: IREMBO_SETTINGS_KEY is not set, secret not decrypted');
            return '';
        }
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) < 12 + 16 + 1) {
            error_log('irembo_settings: secret_ciphertext is not base64 / too short');
            return '';
        }
        $iv = substr($raw, 0, 12);
        $body = substr($raw, 12);
        $layouts = [
            [substr($body, 16), substr($body, 0, 16)],                       // iv | tag | data
            [substr($body, 0, -16), substr($body, -16)],                     // iv | data | tag
        ];
        foreach ($layouts as [$data, $tag]) {
            $plain = openssl_decrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            if ($plain !== false && $plain !== '') {
                return $plain;
            }
        }
        error_log('irembo_settings: secret_ciphertext did not decrypt with IREMBO_SETTINGS_KEY');
        return '';
    }
}
