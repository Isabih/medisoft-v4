<?php
declare(strict_types=1);
// PHP notices printed into the output would break the JSON on servers with display_errors=On
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

function loadEnvFile(string $envPath): void {
  if (!is_file($envPath) || !is_readable($envPath)) return;
  $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if ($lines === false) return;
  foreach ($lines as $i => $line) {
    // Windows Notepad may save .env with a UTF-8 BOM
    if ($i === 0 && strncmp($line, "\xEF\xBB\xBF", 3) === 0) $line = substr($line, 3);
    $line = trim($line);
    if ($line === '' || $line[0] === '#') continue;
    $pos = strpos($line, '=');
    if ($pos === false) continue;
    $key = trim(substr($line, 0, $pos));
    $val = trim(substr($line, $pos + 1));
    // No str_starts_with()/str_ends_with(): they need PHP 8
    if (strlen($val) >= 2 && ($val[0] === '"' || $val[0] === "'") && substr($val, -1) === $val[0]) {
      $val = substr($val, 1, -1);
    }
    if (!array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
      $_ENV[$key] = $val;
      $_SERVER[$key] = $val;
      @putenv("$key=$val");
    }
  }
}
function envv(string $key, ?string $default = null): ?string {
  $v = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
  if ($v === false || $v === null || $v === '') return $default;
  return $v;
}

/**
 * POST JSON over verified HTTPS on any OS.
 * 1st try: the CA bundle shipped with the project (plus the Windows certificate store when PHP supports it),
 *          so it does not depend on php.ini or on an outdated XAMPP bundle.
 * 2nd try: the machine's own CA settings, only if the 1st failed on certificates.
 *          (The request was not sent in that case, so nothing is submitted twice.)
 */
function postJson(string $url, array $headers, string $body, string $caBundle): array {
  $attempts = is_file($caBundle) && is_readable($caBundle) ? [$caBundle, null] : [null];
  $result = [];
  foreach ($attempts as $ca) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_CONNECTTIMEOUT => 10,
      CURLOPT_TIMEOUT        => 25,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
      CURLOPT_HTTPHEADER     => $headers,
      CURLOPT_POST           => true,
      CURLOPT_POSTFIELDS     => $body,
    ]);
    if ($ca !== null) curl_setopt($ch, CURLOPT_CAINFO, $ca);
    // Constant exists only from PHP 8.2 / curl 7.71
    if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
      curl_setopt($ch, CURLOPT_SSL_OPTIONS, constant('CURLSSLOPT_NATIVE_CA'));
    }
    $resp  = curl_exec($ch);
    $errno = curl_errno($ch);
    $result = [
      'body'  => $resp,
      'error' => $resp === false ? (curl_error($ch) ?: "cURL error $errno") : '',
      'code'  => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE),
    ];
    unset($ch); // curl_close() is deprecated in PHP 8.5
    if (!in_array($errno, [60, 77], true)) break; // 60 = untrusted certificate, 77 = CA file unreadable
  }
  return $result;
}

// Assume project root is two levels up from /app/api/…
$ROOT = dirname(__DIR__, 2);
loadEnvFile($ROOT . '/.env');

// Config
$RHIP_BASE       = rtrim((string)envv('RHIP_BASE', 'https://rhip.moh.gov.rw/backend/rssb_integration/api/v1'), '/');
$RHIP_API_KEY    = (string)envv('RHIP_API_KEY', '');
$ENV_ORIGIN      = (string)envv('RHIP_ORIGIN', 'http://localhost');
$LOCK_ORIGIN_RAW = (string)envv('RHIP_LOCK_ORIGIN', '1'); // '1' = use .env origin; '0' = allow client origin
$LOCK_ORIGIN     = !in_array(strtolower($LOCK_ORIGIN_RAW), ['0','false','no'], true);

if ($RHIP_API_KEY === '') {
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'RHIP_API_KEY missing in .env'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

if (!function_exists('curl_init')) {
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'PHP cURL extension is not enabled on this server'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

// Input
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$in = [];

if ($method === 'GET') {
  $in['scheme']     = $_GET['scheme']     ?? '';
  $in['identifier'] = $_GET['identifier'] ?? '';
  $in['origin']     = $_GET['origin']     ?? '';
} else {
  $raw = file_get_contents('php://input') ?: '{}';
  $in  = json_decode($raw, true);
  if (!is_array($in)) $in = [];
}

$scheme     = strtolower(trim((string)($in['scheme'] ?? '')));
$identifier = trim((string)($in['identifier'] ?? ''));
$originOpt  = trim((string)($in['origin'] ?? ''));

if ($scheme === '' || $identifier === '') {
  http_response_code(400);
  echo json_encode(['status'=>'error','message'=>'scheme and identifier are required'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
if (!in_array($scheme, ['cbhi','rama'], true)) {
  http_response_code(422);
  echo json_encode(['status'=>'error','message'=>"Unsupported scheme '$scheme' (use cbhi or rama)"], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

// Call RHIP
$url = $RHIP_BASE . '/members/eligibility-check';
$payload = [
  'eligibility_check_type' => $scheme,
  'identifier'             => $identifier,
];

// Prefer .env origin to avoid 401 from gateway
$originHeader = $LOCK_ORIGIN ? $ENV_ORIGIN : ($originOpt !== '' ? $originOpt : ($ENV_ORIGIN ?: 'http://localhost'));

$result = postJson($url, [
  'Accept: application/json',
  'Content-Type: application/json',
  'x-api-key: ' . $RHIP_API_KEY,
  'X-API-KEY: ' . $RHIP_API_KEY,
  'Origin: '   . $originHeader,
], (string)json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), $ROOT . '/pharmacy/stock/api/cacert.pem');
$resp = $result['body'];
$err  = $result['error'];
$code = $result['code'];

if ($resp === false) {
  http_response_code(502);
  echo json_encode([
    'status'=>'error','message'=>'Upstream error','detail'=>$err,
    'debug'=>['origin_sent'=>$originHeader,'endpoint'=>$url]
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

$data = json_decode($resp, true);

// Normalize & bubble up gateway message
if ($code === 200 && is_array($data)) {
  echo json_encode([
    'status'=>'success','http'=>200,'data'=>$data,
    'debug'=>['origin_sent'=>$originHeader]
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

http_response_code($code ?: 500);
echo json_encode([
  'status'  => 'error',
  'http'    => $code,
  'message' => is_array($data) && isset($data['message']) ? $data['message'] : 'Request failed',
  'raw'     => $data ?: $resp,
  'debug'   => ['origin_sent'=>$originHeader]
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
