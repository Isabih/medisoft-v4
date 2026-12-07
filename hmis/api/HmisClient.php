<?php
/**
 * Minimal Rwanda HMIS (DHIS2 2.41) client using a Personal Access Token.
 *
 * Every method returns:
 *   ['ok' => bool, 'kind' => 'SUCCESS'|'WARNING'|'ERROR'|'AUTH'|'NETWORK',
 *    'http' => int|null, 'body' => array|null, 'error' => string|null]
 */
final class HmisClient
{
    public function __construct(private string $baseUrl, private string $token) {}

    /** Who owns this token, and which facilities it can enter data for (assigned units and their direct children,
        e.g. a health centre and its health posts). */
    public function me(): array
    {
        return $this->request('GET', '/api/me?fields=username,organisationUnits[id,name,children[id,name]]');
    }

    /** Send one dataset for one facility and period. Always include dataSet in $payload. */
    public function sendDataValueSet(array $payload, bool $dryRun): array
    {
        $q = http_build_query([
            'dryRun'         => $dryRun ? 'true' : 'false',
            'importStrategy' => 'CREATE_AND_UPDATE',
        ]);
        $res = $this->request('POST', '/api/dataValueSets?' . $q, $payload);
        if ($res['body'] !== null) {
            // DHIS2 wraps the ImportSummary in "response" (2.38+); older shapes are flat.
            $sum = $res['body']['response'] ?? $res['body'];
            $res['summary'] = [
                'status'      => $sum['status'] ?? null,
                'importCount' => $sum['importCount'] ?? ['imported' => 0, 'updated' => 0, 'ignored' => 0, 'deleted' => 0],
                'conflicts'   => $sum['conflicts'] ?? [],
                'dryRun'      => $sum['importOptions']['dryRun'] ?? $dryRun,
            ];
            $res['kind'] = match ($res['summary']['status']) {
                'SUCCESS' => 'SUCCESS',
                'WARNING' => 'WARNING',
                default   => $res['kind'] === 'AUTH' ? 'AUTH' : 'ERROR',
            };
            // 409 + WARNING = partially accepted; the accepted values ARE stored (when not dry run).
            $res['ok'] = in_array($res['kind'], ['SUCCESS', 'WARNING'], true);
        }
        return $res;
    }

    /** Mark a dataset complete for a facility/period (optional step after a real send). */
    public function complete(string $dataSet, string $period, string $orgUnit): array
    {
        return $this->request('POST', '/api/completeDataSetRegistrations', [
            'completeDataSetRegistrations' => [[
                'dataSet' => $dataSet, 'period' => $period,
                'organisationUnit' => $orgUnit, 'completed' => true,
            ]],
        ]);
    }

    private function request(string $method, string $path, ?array $json = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        $headers = [
            'Authorization: ApiToken ' . $this->token,
            'Accept: application/json',
        ];
        $opts = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            // HMIS answers an unauthenticated request with a 302 to the login page
            // (and that Location is http://). Never follow it: treat 3xx as AUTH.
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => HMIS_CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT        => HMIS_TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        $ca = function_exists('hmis_ca_bundle') ? hmis_ca_bundle() : '';   // hmis_config.php: found on any OS
        if ($ca !== '') {
            $opts[CURLOPT_CAINFO] = $ca;
        }
        if ($json !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_SLASHES);
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $opts);

        $raw  = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'kind' => 'NETWORK', 'http' => null, 'body' => null, 'error' => $err ?: 'Network error'];
        }
        $body = json_decode($raw, true);
        // A mistyped/garbled token gets HTTP 400 "Checksum validation failed" (seen on HMIS 2.41.10).
        $badToken = $http === 400 && is_array($body) && preg_match('/checksum|token/i', (string)($body['message'] ?? ''));
        if ($badToken || $http === 401 || $http === 403 || ($http >= 300 && $http < 400)) {
            return ['ok' => false, 'kind' => 'AUTH', 'http' => $http, 'body' => is_array($body) ? $body : null,
                    'error' => 'HMIS refused the token (expired, revoked, or no access).'];
        }
        if (!is_array($body)) {
            return ['ok' => false, 'kind' => 'ERROR', 'http' => $http, 'body' => null,
                    'error' => 'Unexpected response from HMIS (HTTP ' . $http . ').'];
        }
        $ok = $http >= 200 && $http < 300;
        return ['ok' => $ok, 'kind' => $ok ? 'SUCCESS' : 'ERROR', 'http' => $http, 'body' => $body,
                'error' => $ok ? null : ($body['message'] ?? 'HMIS error')];
    }
}
