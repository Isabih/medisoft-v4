<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Accept');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

/**
 * app/api/mmi_patient_reception.php
 * Forwards to {MMI_BASE}/patients/reception with x-api-key.
 * Also ENFORCES the official percentage rules for patientTypeNumber 1..3.
 */

function loadEnvFile(string $envPath): void {
  if (!is_file($envPath) || !is_readable($envPath)) return;
  $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if ($lines === false) return;
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') continue;
    $pos = strpos($line, '=');
    if ($pos === false) continue;
    $key = trim(substr($line, 0, $pos));
    $val = trim(substr($line, $pos + 1));
    if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
        (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
      $val = substr($val, 1, -1);
    }
    if (!array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
      $_ENV[$key] = $val; $_SERVER[$key] = $val; @putenv("$key=$val");
    }
  }
}
function envv(string $k, ?string $d=null): ?string {
  $v = $_ENV[$k] ?? $_SERVER[$k] ?? getenv($k);
  return ($v === false || $v === null || $v === '') ? $d : $v;
}

/* Load .env from project root */
$ROOT = dirname(__DIR__, 2);
loadEnvFile($ROOT . '/.env');

$debug = isset($_GET['debug']) && $_GET['debug'] === '1';
if ($debug) { error_reporting(E_ALL); ini_set('display_errors', '1'); }

/* Config */
$MMI_BASE    = rtrim((string)envv('MMI_BASE', 'https://rhip-stag.moh.gov.rw/backend/mmi_integration/api/v1'), '/');
$MMI_API_KEY = trim((string)envv('MMI_API_KEY', ''));
$MMI_ORIGIN  = trim((string)envv('MMI_ORIGIN', (string)envv('RHIP_ORIGIN', 'http://localhost')));

if ($MMI_API_KEY === '') {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'MMI_API_KEY missing in .env']); exit;
}

/* Input */
$raw = file_get_contents('php://input') ?: '{}';
$in  = json_decode($raw, true);
if (!is_array($in)) $in = [];

$fosaid             = (int)($in['fosaid'] ?? 0);
$mmiNumber          = trim((string)($in['mmiNumber'] ?? ''));
$otpCode            = trim((string)($in['otpCode'] ?? ''));
$patientTypeNumber  = (int)($in['patientTypeNumber'] ?? 0);
$patientPercent     = (int)($in['patientPercent'] ?? 0);
$mmiPercent         = (int)($in['mmiPercent'] ?? 0);
$prescriptionReq    = (bool)($in['prescriptionRequired'] ?? false);

if (!$fosaid || $mmiNumber==='' || $otpCode==='' || !$patientTypeNumber) {
  http_response_code(422);
  echo json_encode(['success'=>false,'message'=>'Provide fosaid, mmiNumber, otpCode, patientTypeNumber.']); exit;
}

/* ===== Enforce percentage rules ===== */
switch ($patientTypeNumber) {
  case 1: // Normal Illness
    $patientPercent = 15;
    $mmiPercent     = 85;
    break;
  case 2: // Road Accident
  case 3: // Professional Disease
    $patientPercent = 0;
    $mmiPercent     = 100;
    break;
  default:
    // If some other type is used, ensure total is valid:
    if ($patientPercent + $mmiPercent !== 100) {
      http_response_code(422);
      echo json_encode(['success'=>false,'message'=>'Percentages must sum to 100 for custom types.']); exit;
    }
}

/* Payload */
$payload = [
  'fosaid'              => $fosaid,
  'mmiNumber'           => $mmiNumber,
  'otpCode'             => $otpCode,
  'patientTypeNumber'   => $patientTypeNumber,
  'patientPercent'      => $patientPercent,
  'mmiPercent'          => $mmiPercent,
  'prescriptionRequired'=> $prescriptionReq
];

$url = $MMI_BASE . '/patients/reception';

$headers = [
  'Content-Type: application/json',
  'Accept: application/json',
  'x-api-key: ' . $MMI_API_KEY,
  'Origin: '   . $MMI_ORIGIN,
  'User-Agent: insomnia/11.4.0',
  'Expect:' // avoid 100-continue stalls
];

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_CONNECTTIMEOUT => 15,
  CURLOPT_TIMEOUT        => 30,
  CURLOPT_SSL_VERIFYPEER => true,
  CURLOPT_SSL_VERIFYHOST => 2,
  CURLOPT_SSLVERSION     => CURL_SSLVERSION_TLSv1_2,
  CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
  CURLOPT_HTTPHEADER     => $headers,
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
  CURLOPT_HEADER         => $debug ? true : false,
]);

if ($debug) { curl_setopt($ch, CURLOPT_VERBOSE, true); ob_start(); }

$resp    = curl_exec($ch);
$curlNo  = curl_errno($ch);
$curlErr = curl_error($ch);
$http    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

$verboseLog = '';
if ($debug) { $verboseLog = ob_get_clean(); }
curl_close($ch);

if ($curlNo) {
  http_response_code(502);
  echo json_encode([
    'success'=>false,
    'message'=>'Upstream network errorss',
    'http'=>0,
    'curl_errno'=>$curlNo,
    'curl_error'=>$curlErr,
    'sent'=>$debug ? [
      'url'=>$url,
      'payload'=>$payload,
      'headers'=>array_map(fn($h)=> (stripos($h,'x-api-key:')===0 ? 'x-api-key: ****' : $h), $headers),
      'verbose'=>$verboseLog
    ] : null
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

/* Parse upstream */
if ($debug) {
  $parts = explode("\r\n\r\n", (string)$resp, 2);
  $rawBody = $parts[1] ?? '';
  $body = json_decode($rawBody, true);
} else {
  $body = json_decode((string)$resp, true);
}

if (!is_array($body)) {
  http_response_code($http ?: 500);
  echo json_encode([
    'success'=>false,
    'http'=>$http,
    'message'=>'Non-JSON response from MMI',
    'raw'=>$debug ? (isset($rawBody) ? $rawBody : $resp) : null
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

/* Pass-through */
http_response_code($http ?: 200);
echo json_encode($body, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
