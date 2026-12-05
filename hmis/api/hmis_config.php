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

// CA certificate bundle for HTTPS to HMIS. '' = found automatically (hmis_ca_bundle() below, any OS).
// Set a full path only if HMIS calls fail with "SSL certificate problem" (download https://curl.se/ca/cacert.pem).
const HMIS_CA_BUNDLE = '';

// Mapping fields with inMedisoftReport = 'no' are not produced by Medisoft yet.
// They are reported as warnings if they appear; set true to refuse them outright.
const HMIS_BLOCK_UNMAPPED = false;

/**
 * The folder that holds the web root, worked out from where Medisoft is installed (works on any OS and folder):
 *   C:\xampp\htdocs\medisoft -> C:\xampp      /opt/lampp/htdocs/medisoft -> /opt/lampp
 *   /var/www/html/medisoft -> /var/www         /Applications/XAMPP/xamppfiles/htdocs/medisoft -> .../xamppfiles
 */
function hmis_server_root(): string
{
    return dirname(__DIR__, 4);   // hmis/api -> hmis -> medisoft -> htdocs -> server root
}

/**
 * File holding the token encryption key, OUTSIDE the web root (never in git, never in the database):
 * <server root>/secrets/hmis_token_key.txt (C:\xampp\secrets\..., /opt/lampp/secrets/..., /var/www/secrets/...).
 * Override with the environment variable HMIS_TOKEN_KEY_FILE. /etc/medisoft/hmis_token_key.txt is still read if present.
 */
function hmis_token_key_file(): string
{
    $env = getenv('HMIS_TOKEN_KEY_FILE');
    if ($env) return $env;
    $default = hmis_server_root() . DIRECTORY_SEPARATOR . 'secrets' . DIRECTORY_SEPARATOR . 'hmis_token_key.txt';
    foreach ([$default, '/etc/medisoft/hmis_token_key.txt'] as $f) {
        if (@is_readable($f)) return $f;
    }
    return $default;
}

/**
 * CA bundle for HTTPS to HMIS, or '' to let PHP/curl use its own setting (php.ini curl.cainfo or the system store).
 * Tried in order: HMIS_CA_BUNDLE, curl.cainfo, the bundle XAMPP ships (Windows / Linux / macOS), the OS bundle.
 */
function hmis_ca_bundle(): string
{
    if (HMIS_CA_BUNDLE !== '') return HMIS_CA_BUNDLE;
    $ini = (string) ini_get('curl.cainfo');
    if ($ini !== '' && @is_readable($ini)) return '';
    $root = hmis_server_root();
    foreach ([
        $root . '/php/extras/ssl/cacert.pem',          // XAMPP Windows
        $root . '/apache/bin/curl-ca-bundle.crt',      // XAMPP Windows (older)
        $root . '/share/curl/curl-ca-bundle.crt',      // XAMPP Linux / macOS
        '/etc/ssl/certs/ca-certificates.crt',          // Debian / Ubuntu
        '/etc/pki/tls/certs/ca-bundle.crt',            // RHEL / CentOS / Fedora
        '/etc/ssl/cert.pem',                           // macOS / Alpine / BSD
    ] as $f) {
        if (@is_readable($f)) return $f;
    }
    return '';
}

/**
 * 32-byte encryption key for stored tokens, base64-encoded.
 * Read from the environment (Apache: SetEnv HMIS_TOKEN_KEY ...) or from hmis_token_key_file(). When neither exists and
 * the folder can be written (normal on XAMPP), the key is created there once, on first use.
 * Losing the key only means each user saves their HMIS token again.
 */
function hmis_token_key(): string
{
    $b64 = getenv('HMIS_TOKEN_KEY');
    if (!$b64 && is_readable(hmis_token_key_file())) {
        $b64 = trim((string) file_get_contents(hmis_token_key_file()));
    }
    if (!$b64 && !file_exists(hmis_token_key_file())) {
        $dir = dirname(hmis_token_key_file());
        if ((is_dir($dir) || @mkdir($dir, 0700, true))
            && @file_put_contents(hmis_token_key_file(), base64_encode(random_bytes(32)) . PHP_EOL, LOCK_EX | FILE_APPEND) !== false) {
            @chmod(hmis_token_key_file(), 0600);
            clearstatcache();
            $b64 = trim((string) file_get_contents(hmis_token_key_file()));   // re-read: another request may have written first
            $b64 = strtok($b64, "\r\n") ?: '';
        }
    }
    $key = $b64 ? base64_decode($b64, true) : false;
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('HMIS_TOKEN_KEY is missing: create ' . hmis_token_key_file()
            . ' with one line from  php -r "echo base64_encode(random_bytes(32));"  (see hmis/docs/README.md).');
    }
    return $key;
}
