<?php
/**
 * hmis/api/hmis_facility.php - choose which HMIS facility this Medisoft sends for (30 Nov 2026).
 *
 *   POST {orgUnit} -> make that organisation unit this centre's HMIS facility (the one active row of hmis_facility)
 *
 * The facility must be one the signed-in user's own HMIS account can enter data for (the list HMIS returned when the
 * token was verified), so nobody can point Medisoft at a facility their account has no access to.
 * An HMIS account often covers a health centre and its health posts: the data manager picks the right one.
 */
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hmis_json(405, ['ok' => false, 'error' => 'Method not allowed']);
}
$userId = hmis_require_sender();
$vault = new HmisTokenVault($dbh, hmis_token_key());
$status = $vault->status($userId);
if (!$status || $status['status'] !== 'active') {
    hmis_json(409, ['ok' => false, 'code' => 'no_token', 'error' => 'Add your HMIS access token first.']);
}

$want = (string)(hmis_body()['orgUnit'] ?? '');
$pick = null;
foreach ($status['org_units'] ?? [] as $o) {
    if (is_array($o) && ($o['id'] ?? '') === $want) $pick = $o;
}
if ($pick === null) {
    hmis_json(422, ['ok' => false, 'code' => 'facility', 'error' => 'Your HMIS account cannot enter data for that facility.']);
}

$dbh->beginTransaction();
try {
    $dbh->exec("UPDATE hmis_facility SET active = 0");
    $dbh->prepare("INSERT INTO hmis_facility (org_unit, name, active) VALUES (?, ?, 1)
                   ON DUPLICATE KEY UPDATE name = VALUES(name), active = 1")
        ->execute([$pick['id'], mb_substr((string)($pick['name'] ?? $pick['id']), 0, 150)]);
    $dbh->commit();
} catch (Throwable $e) {
    $dbh->rollBack();
    throw $e;
}
hmis_json(200, ['ok' => true, 'facility' => hmis_facility_or_null($dbh), 'token' => $status]);
