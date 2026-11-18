<?php
// app/api/otp_verification.php
// Receives: { insuranceType, identifier, otpCode, fosaid }
// Calls RHIP OTP endpoint using server-side API key
// Returns RHIP response (JSON/text) with same HTTP status

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

/* ---------- CORS (safe defaults) ---------- */
$reqOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($reqOrigin) {
  header('Access-Control-Allow-Origin: ' . $reqOrigin);
  header('Vary: Origin');
} else {
  header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method not allowed. Use POST.']);
  exit;
}

/* ---------- PHP < 8 helpers ---------- */
if (!function_exists('str_starts_with')) {
  function str_starts_with($haystack, $needle) {
    return $needle === '' || (strpos($haystack, $needle) === 0);
  }
}
if (!function_exists('str_contains')) {
  function str_contains($haystack, $needle) {
    return $needle !== '' && strpos($haystack, $needle) !== false;
  }
}

/** Load .env (plain PHP project) */
function load_env_file($path)
{
  if (!file_exists($path)) return;
  $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) continue;
    if (!str_contains($line, '=')) continue;

    [$k, $v] = explode('=', $line, 2);
    $k = trim($k);
    $v = trim($v);
    $v = trim($v, "\"'");

    if ($k !== '' && getenv($k) === false) {
      putenv("$k=$v");
      $_ENV[$k] = $v;
    }
  }
}

function json_out($code, $arr) {
  http_response_code($code);
  echo json_encode($arr);
  exit;
}

function read_json_body() {
  $raw = file_get_contents('php://input');
  $body = json_decode($raw, true);
  if (!is_array($body)) json_out(400, ['success' => false, 'error' => 'Invalid JSON body']);
  return $body;
}

function ends_with($s, $suffix) {
  $s = (string)$s; $suffix = (string)$suffix;
  if ($suffix === '') return true;
  return substr($s, -strlen($suffix)) === $suffix;
}

/* ✅ adjust path if your .env is located elsewhere */
load_env_file(__DIR__ . '/../../.env');

function get_rhip_cfg() {
  // Prefer RHIP_*; fallback to RHIP_INS_*; fallback to HIE_*
  $base   = getenv('RHIP_BASE') ?: (getenv('RHIP_INS_BASE') ?: (getenv('HIE_BASE_URL') ?: ''));
  $apiKey = getenv('RHIP_API_KEY') ?: (getenv('RHIP_INS_API_KEY') ?: (getenv('HIE_API_KEY') ?: ''));
  $origin = getenv('RHIP_ORIGIN') ?: (getenv('RHIP_INS_ORIGIN') ?: (getenv('HIE_ORIGIN') ?: ''));

  $otpPathEnv = getenv('RHIP_OTP_PATH') ?: '';

  if ($base === '' || $apiKey === '') {
    json_out(500, [
      'success' => false,
      'error' => 'RHIP configuration missing in .env',
      'need'  => ['RHIP_BASE (or RHIP_INS_BASE / HIE_BASE_URL)', 'RHIP_API_KEY (or RHIP_INS_API_KEY / HIE_API_KEY)'],
    ]);
  }

  $base = rtrim($base, '/');

  // ✅ If base already ends with /api/v2, OTP path must be /otp-verification
  $defaultOtpPath = ends_with($base, '/api/v2')
    ? '/otp-verification'
    : '/insurance_integration/api/v2/otp-verification';

  $otpPath = $otpPathEnv !== '' ? $otpPathEnv : $defaultOtpPath;

  // If otpPath is a full URL, use it directly
  $url = (str_starts_with($otpPath, 'http://') || str_starts_with($otpPath, 'https://'))
    ? $otpPath
    : ($base . (str_starts_with($otpPath, '/') ? $otpPath : ('/' . $otpPath)));

  return [
    'url' => $url,
    'apiKey' => $apiKey,
    'origin' => $origin,
  ];
}

/* ---------- main ---------- */
$body = read_json_body();

$insuranceType = trim($body['insuranceType'] ?? '');
$identifier    = trim($body['identifier'] ?? '');
$otpCode       = trim($body['otpCode'] ?? '');
$fosaid        = trim($body['fosaid'] ?? '');

if ($insuranceType === '' || $identifier === '' || $otpCode === '' || $fosaid === '') {
  json_out(422, [
    'success' => false,
    'error' => 'Missing required fields',
    'required' => ['insuranceType','identifier','otpCode','fosaid']
  ]);
}

$cfg = get_rhip_cfg();

$payload = [
  'insuranceType' => $insuranceType,
  'identifier'    => $identifier,
  'otpCode'       => $otpCode,
  'fosaid'        => $fosaid,
];

$ch = curl_init($cfg['url']);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_CUSTOMREQUEST  => 'POST',
  CURLOPT_POSTFIELDS     => json_encode($payload),
  CURLOPT_HTTPHEADER     => array_filter([
    'Content-Type: application/json',
    'Accept: application/json',
    'X-API-KEY: ' . $cfg['apiKey'],
    'RHIP-API-KEY: ' . $cfg['apiKey'],
    $cfg['origin'] ? ('Origin: ' . $cfg['origin']) : null,
    $cfg['origin'] ? ('Referer: ' . $cfg['origin'] . '/') : null,
  ]),
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_TIMEOUT        => 35,
]);

$response    = curl_exec($ch);
$errno       = curl_errno($ch);
$error       = curl_error($ch);
$httpCode    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($errno) {
  json_out(502, [
    'success' => false,
    'error' => 'Failed calling RHIP (OTP)',
    'curl_errno' => $errno,
    'curl_error' => $error,
    'url' => $cfg['url'],
  ]);
}

http_response_code($httpCode ?: 200);

// If RHIP returns JSON, pass it through
if ($contentType && stripos($contentType, 'application/json') !== false) {
  echo $response;
  exit;
}

// Try decode JSON even if content-type is wrong
$trim = ltrim((string)$response);
if ($trim !== '' && ($trim[0] === '{' || $trim[0] === '[')) {
  $decoded = json_decode($response, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    echo json_encode($decoded);
    exit;
  }
}

// Otherwise wrap as raw
echo json_encode([
  'success' => ($httpCode >= 200 && $httpCode < 300),
  'status'  => $httpCode,
  'url'     => $cfg['url'],
  'raw'     => $response
]);