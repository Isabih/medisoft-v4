<?php
/**
 * HMIS integration settings. One definition per fact - everything else reads this.
 */

// Rwanda HMIS (DHIS2 2.41). No trailing slash.
const HMIS_BASE_URL = 'https://aggregate.moh.gov.rw';

// Mapping generated from HMIS metadata (see README, "Refreshing the mapping").
const HMIS_MAPPING_FILE = __DIR__ . '/../mapping/hmis_mapping.json';

// Medisoft users.post values (set at sign-in in authentificating.php) allowed to send to HMIS, lower-case.
// Medisoft has no "data manager" post: the HMIS report lives in the Manager module, used by these posts.
const HMIS_SEND_ROLES = ['titulaire', 'manager', 'admin'];

// Network timeouts (seconds).
const HMIS_CONNECT_TIMEOUT = 15;
const HMIS_TIMEOUT = 120;

// CA certificate bundle for HTTPS to HMIS. XAMPP on Windows often ships PHP without
// curl.cainfo set, so every call fails with "SSL certificate problem". Point this at
// a cacert.pem (https://curl.se/ca/cacert.pem) or leave '' to use php.ini's curl.cainfo.
const HMIS_CA_BUNDLE = 'C:/xampp/php/extras/ssl/cacert.pem';

// Mapping fields with inMedisoftReport = 'no' are not produced by Medisoft yet.
// They are reported as warnings if they appear; set true to refuse them outright.
const HMIS_BLOCK_UNMAPPED = false;

// File holding the token encryption key, OUTSIDE htdocs (never in git, never in the database).
// Windows/XAMPP: C:\xampp\secrets\hmis_token_key.txt. Ubuntu: /etc/medisoft/hmis_token_key.txt
// (create it once as root, readable by www-data: see hmis/docs/README.md section 3).
const HMIS_TOKEN_KEY_FILE = DIRECTORY_SEPARATOR === '\\' ? 'C:/xampp/secrets/hmis_token_key.txt' : '/etc/medisoft/hmis_token_key.txt';

/**
 * 32-byte encryption key for stored tokens, base64-encoded.
 * Read from the environment (Apache: SetEnv HMIS_TOKEN_KEY ...) or from HMIS_TOKEN_KEY_FILE. When neither exists and
 * the folder can be written (normal on XAMPP), the key is created there once, on first use.
 * Losing the key only means each user saves their HMIS token again.
 */
function hmis_token_key(): string
{
    $b64 = getenv('HMIS_TOKEN_KEY');
    if (!$b64 && is_readable(HMIS_TOKEN_KEY_FILE)) {
        $b64 = trim((string) file_get_contents(HMIS_TOKEN_KEY_FILE));
    }
    if (!$b64 && !file_exists(HMIS_TOKEN_KEY_FILE)) {
        $dir = dirname(HMIS_TOKEN_KEY_FILE);
        if ((is_dir($dir) || @mkdir($dir, 0700, true))
            && @file_put_contents(HMIS_TOKEN_KEY_FILE, base64_encode(random_bytes(32)) . PHP_EOL, LOCK_EX | FILE_APPEND) !== false) {
            @chmod(HMIS_TOKEN_KEY_FILE, 0600);
            clearstatcache();
            $b64 = trim((string) file_get_contents(HMIS_TOKEN_KEY_FILE));   // re-read: another request may have written first
            $b64 = strtok($b64, "\r\n") ?: '';
        }
    }
    $key = $b64 ? base64_decode($b64, true) : false;
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('HMIS_TOKEN_KEY is missing: create ' . HMIS_TOKEN_KEY_FILE
            . ' with one line from  php -r "echo base64_encode(random_bytes(32));"  (see hmis/docs/README.md).');
    }
    return $key;
}
