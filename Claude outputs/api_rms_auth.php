<?php
/**
 * RMS ordering API — sign-in with an optional server-side saved password.
 *
 *   GET  ?action=status            → { saved, username, updated_at, updated_by }
 *   POST action=login  {username,password,remember}
 *                                  → { token, expires_ms }  (remember=1 stores the
 *                                    credentials encrypted; level-3 users only)
 *   POST action=auto               → { token, expires_ms }  using the saved credentials
 *   POST action=forget             → removes the saved credentials (level-3 only)
 *
 * The password is stored AES-256-GCM encrypted in `rms_settings`; the key lives
 * in api/_rms_key.php (generated once, never sent to the browser). The legacy
 * rms_api_login.php page kept the password in plain HTML — this replaces that.
 */
require __DIR__ . '/_bootstrap.php';

/* Ordering API host — same one the legacy proxies in /rms use. */
$ORDER_AUTH_URL = 'http://197.243.23.190:9099/api/authenticate';   // production
$TOKEN_VALIDITY_MS = 9 * 60 * 60 * 1000;                           // 9 h, as in rms_api_login.php

$pdo->exec("CREATE TABLE IF NOT EXISTS rms_settings (
    k VARCHAR(64) NOT NULL PRIMARY KEY,
    v TEXT NULL,
    updated_at DATETIME NULL,
    updated_by VARCHAR(120) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function rms_key()
{
    $f = __DIR__ . '/_rms_key.php';
    if (!file_exists($f)) {
        $hex = bin2hex(random_bytes(32));
        $src = "<?php\n/* Encryption key for the saved RMS password. Generated automatically — keep it out of backups you share. */\nreturn '" . $hex . "';\n";
        if (file_put_contents($f, $src, LOCK_EX) === false) fail('Cannot write api/_rms_key.php — check folder permissions', 500);
    }
    $hex = include $f;
    return hex2bin($hex);
}
function seal($plain)
{
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', rms_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) fail('Encryption failed', 500);
    return base64_encode($iv . $tag . $ct);
}
function unseal($blob)
{
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $iv = substr($raw, 0, 12); $tag = substr($raw, 12, 16); $ct = substr($raw, 28);
    $p = openssl_decrypt($ct, 'aes-256-gcm', rms_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $p === false ? null : $p;
}
function setting(PDO $pdo, $k)
{
    $s = $pdo->prepare("SELECT v, updated_at, updated_by FROM rms_settings WHERE k = ?");
    $s->execute([$k]);
    return $s->fetch() ?: null;
}
function put_setting(PDO $pdo, $k, $v)
{
    global $ME;
    $s = $pdo->prepare("INSERT INTO rms_settings (k, v, updated_at, updated_by) VALUES (?, ?, NOW(), ?)
                        ON DUPLICATE KEY UPDATE v = VALUES(v), updated_at = NOW(), updated_by = VALUES(updated_by)");
    $s->execute([$k, $v, $ME['name'] ?? '']);
}

/** Sign in against the RMS ordering API. Returns [status, body]. */
function rms_sign_in($url, $username, $password)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['username' => $username, 'password' => $password]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) return [0, $err ?: 'Could not reach the RMS server'];
    return [$code, $body];
}

$action = param('action', 'status');
$saved = setting($pdo, 'order_api_user');
$savedPw = setting($pdo, 'order_api_pass');
$hasSaved = $saved && $savedPw && $savedPw['v'] !== null && $savedPw['v'] !== '';

if ($action === 'status') {
    ok([
        'saved'      => $hasSaved,
        'username'   => $hasSaved ? $saved['v'] : 'USER.MEDISOFT',
        'updated_at' => $hasSaved ? $saved['updated_at'] : null,
        'updated_by' => $hasSaved ? $saved['updated_by'] : null,
        'can_manage' => ($ME['levels'] ?? '') === '3',
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST required', 405);

if ($action === 'forget') {
    require_stock_manager();
    $pdo->prepare("DELETE FROM rms_settings WHERE k IN ('order_api_user','order_api_pass')")->execute();
    ok(['saved' => false]);
}

if ($action === 'login' || $action === 'auto') {
    if ($action === 'auto') {
        if (!$hasSaved) fail('No saved RMS password on this server', 404, ['code' => 'no-saved']);
        $u = $saved['v'];
        $p = unseal($savedPw['v']);
        if ($p === null) fail('Saved RMS password cannot be read (key changed?). Sign in again and re-save.', 500, ['code' => 'unsealable']);
    } else {
        $u = trim((string) param('username', ''));
        $p = (string) param('password', '');
        if ($u === '' || $p === '') fail('Username and password are required');
    }

    [$code, $bodyTxt] = rms_sign_in($ORDER_AUTH_URL, $u, $p);
    if ($code === 200 && $bodyTxt !== '') {
        if ($action === 'login' && (int) param('remember', 0) === 1) {
            if (($ME['levels'] ?? '') !== '3') fail('Only stock managers can save the RMS password', 403);
            put_setting($pdo, 'order_api_user', $u);
            put_setting($pdo, 'order_api_pass', seal($p));
            $hasSaved = true;
        }
        ok(['token' => $bodyTxt, 'expires_ms' => $TOKEN_VALIDITY_MS, 'saved' => $hasSaved, 'username' => $u]);
    }
    if ($code === 401 || $code === 403) {
        if ($action === 'auto') {
            // the saved password no longer works — drop it so the UI asks again
            $pdo->prepare("DELETE FROM rms_settings WHERE k IN ('order_api_user','order_api_pass')")->execute();
        }
        fail('Incorrect RMS username or password', 401, ['code' => 'bad-credentials']);
    }
    if ($code === 0) fail($bodyTxt, 502, ['code' => 'unreachable']);
    fail('Unexpected reply from RMS (' . $code . ')', 502, ['code' => 'upstream', 'body' => substr($bodyTxt, 0, 300)]);
}

fail('Unknown action');
