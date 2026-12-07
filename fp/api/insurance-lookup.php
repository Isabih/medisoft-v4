<?php
/* =============================================================================
   /api/insurance-lookup.php - insurance eligibility (MUSA / RSSB), same call as
   Medisoft's registration form
   -----------------------------------------------------------------------------
   Medisoft's registration (app/api/rssb_lookup.php) asks the national insurance
   gateway (RHIP eligibility-check) who is covered under a household identifier
   or card; this is the same call, behind the FP session, so the FP registration
   form can fill the client in exactly as reception does.

     GET api/insurance-lookup.php?scheme=cbhi&identifier=<head of household id>   (MUSA)
     GET api/insurance-lookup.php?scheme=rama&identifier=<RSSB card id>          (RSSB)

   Success: { ok: true, data: <gateway answer> } - data.is_eligible and
     data.details (CBHI: details.members[]; RAMA: the single member).
   404 = household / card not found, 502/504 = gateway unreachable.

   No credentials live here: the gateway key and URL come from the Medisoft
   install's root .env (RHIP_API_KEY, RHIP_BASE, RHIP_ORIGIN), exactly as
   app/api/rssb_lookup.php reads them. Nothing from .env is ever echoed.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

/* ---- read the root .env without touching the host's own loader --------------- */
function il_env(string $key, ?string $default = null): ?string
{
    static $env = null;
    if ($env === null) {
        $env = [];
        $file = dirname(__DIR__, 2) . '/.env';
        $lines = (is_file($file) && is_readable($file)) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        foreach ($lines ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $pos = strpos($line, '=');
            if ($pos === false) continue;
            $k = trim(substr($line, 0, $pos));
            $v = trim(substr($line, $pos + 1));
            if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
                $v = substr($v, 1, -1);
            }
            $env[$k] = $v;
        }
    }
    $v = $env[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : (string)$v;
}

$scheme     = strtolower(trim((string)($_GET['scheme'] ?? '')));
$identifier = trim((string)($_GET['identifier'] ?? ''));
if ($scheme === '' || $identifier === '') json_error('scheme and identifier are required', 422);
if (!in_array($scheme, ['cbhi', 'rama'], true)) json_error("Unsupported scheme '$scheme' (use cbhi or rama)", 422);

$apiKey = (string)il_env('RHIP_API_KEY', '');
if ($apiKey === '') json_error('The insurance gateway is not configured on this server (RHIP_API_KEY missing in .env).', 503);
$base   = rtrim((string)il_env('RHIP_BASE', 'https://rhip.moh.gov.rw/backend/rssb_integration/api/v1'), '/');
$origin = (string)il_env('RHIP_ORIGIN', 'http://localhost');

$payload = json_encode(['eligibility_check_type' => $scheme, 'identifier' => $identifier], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$ch = curl_init($base . '/members/eligibility-check');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT        => 25,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json',
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'Origin: ' . $origin,
    ],
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
]);
$resp = curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr = curl_errno($ch);
curl_close($ch);

if ($resp === false || $cerr) json_error('Could not reach the insurance service. Check the internet connection and try again.', 504);

$data = json_decode((string)$resp, true);
if ($code === 200 && is_array($data)) json_ok($data);

if ($code === 404) json_error('Not found. Check the ' . ($scheme === 'cbhi' ? 'Head of Household Identifier' : 'RSSB card ID') . ' and try again.', 404);
$msg = (is_array($data) && isset($data['message']) && is_string($data['message'])) ? $data['message'] : 'Eligibility check failed';
json_error($msg, ($code >= 400 && $code < 600 && $code !== 401 && $code !== 403) ? $code : 502);
