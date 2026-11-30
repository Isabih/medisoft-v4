<?php
/**
 * hmis/api/hmis_token.php - the signed-in user's HMIS personal access token (29 Nov 2026).
 *
 *   GET    -> {token: status or null, facility: {org_unit, name} or null} - never the token itself
 *   POST   {token, expiresOn?, orgUnit?} -> verify with HMIS (GET /api/me), store encrypted
 *            - facility already set: the HMIS account must be assigned to it
 *            - facility not set yet (first token at this centre): it is set from the account's facility;
 *              when the account has several, the answer is 422 code "choose_facility" with the list, and the
 *              same POST is repeated with orgUnit
 *   DELETE -> remove the stored token (also revoke it in HMIS: Profile > Personal access tokens)
 * The facility can be changed later in the dialog (hmis_facility.php).
 */
require __DIR__ . '/_bootstrap.php';

$userId = hmis_require_sender();
$vault = new HmisTokenVault($dbh, hmis_token_key());

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        hmis_json(200, ['ok' => true, 'token' => $vault->status($userId), 'facility' => hmis_facility_or_null($dbh)]);

    case 'POST':
        $b = hmis_body();
        $token = trim((string)($b['token'] ?? ''));
        // DHIS2 tokens start with d2p_ (or d2pat_ on older versions). HMIS itself is the real check below.
        if (!preg_match('/^d2p(at)?_[A-Za-z0-9_-]{20,}$/', $token)) {
            hmis_json(422, ['ok' => false, 'code' => 'format', 'error' => 'Paste the full HMIS access token (it starts with d2p).']);
        }
        $expires = $b['expiresOn'] ?? null;
        if ($expires !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$expires)) {
            $expires = null;
        }

        $me = (new HmisClient(HMIS_BASE_URL, $token))->me();
        if (!$me['ok']) {
            $msg = $me['kind'] === 'NETWORK'
                ? 'Medisoft could not reach HMIS (' . $me['error'] . '). Check the internet connection of this server.'
                : $me['error'];
            hmis_json(422, ['ok' => false, 'code' => strtolower($me['kind']), 'error' => $msg]);
        }
        // Facilities this account can enter data for: the assigned units and their children (health posts), once each
        $ous = [];
        foreach ($me['body']['organisationUnits'] ?? [] as $o) {
            foreach (array_merge([$o], is_array($o['children'] ?? null) ? $o['children'] : []) as $u) {
                if (is_array($u) && !empty($u['id']) && !isset($ous[$u['id']])) $ous[$u['id']] = ['id' => $u['id'], 'name' => $u['name'] ?? $u['id']];
            }
        }
        $ous = array_values($ous);
        $facility = hmis_facility_or_null($dbh);

        if ($facility === null) {
            // First token at this centre: it also sets the centre's HMIS facility.
            $pick = null;
            $want = (string)($b['orgUnit'] ?? '');
            foreach ($ous as $o) if ($want !== '' && $o['id'] === $want) $pick = $o;
            if ($pick === null && $want === '' && count($ous) === 1) $pick = $ous[0];
            if ($pick === null) {
                if (!$ous) {
                    hmis_json(422, ['ok' => false, 'code' => 'facility',
                        'error' => 'This HMIS account is not assigned to any health facility. Ask HMIS support (hisupport@moh.gov.rw) to add it.']);
                }
                hmis_json(422, ['ok' => false, 'code' => 'choose_facility',
                    'error' => 'This HMIS account can enter data for several facilities. Choose the one this Medisoft reports for.',
                    'org_units' => array_map(fn($o) => ['id' => $o['id'], 'name' => $o['name'] ?? $o['id']], $ous)]);
            }
            $dbh->prepare("INSERT INTO hmis_facility (org_unit, name, active) VALUES (?, ?, 1)
                           ON DUPLICATE KEY UPDATE name = VALUES(name), active = 1")
                ->execute([$pick['id'], mb_substr((string)($pick['name'] ?? $pick['id']), 0, 150)]);
            $facility = ['org_unit' => $pick['id'], 'name' => $pick['name'] ?? $pick['id']];
        } elseif (!array_filter($ous, fn($o) => $o['id'] === $facility['org_unit'])) {
            hmis_json(422, ['ok' => false, 'code' => 'facility',
                'error' => 'This HMIS account is not assigned to ' . $facility['name'] . '. Ask HMIS support (hisupport@moh.gov.rw) to add it.']);
        }

        $vault->save($userId, $token, $me['body']['username'] ?? null, $ous, $expires);
        hmis_json(200, ['ok' => true, 'token' => $vault->status($userId), 'facility' => $facility]);

    case 'DELETE':
        $vault->delete($userId);
        hmis_json(200, ['ok' => true, 'token' => null, 'facility' => hmis_facility_or_null($dbh)]);

    default:
        hmis_json(405, ['ok' => false, 'error' => 'Method not allowed']);
}
