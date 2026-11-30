<?php
/**
 * hmis/api/hmis_send.php - the "Send to HMIS" button on Manager > HMIS reports (29 Nov 2026).
 *
 * POST (JSON) {
 *   "period":   "2026-10" | "202610",     // the report month
 *   "mode":     "preview" | "check" | "send",
 *   "complete": false                     // send only: also mark each dataset complete in HMIS
 * }
 *   preview  the figures that would be sent, by dataset (no token needed, nothing leaves Medisoft)
 *   check    the same figures sent to HMIS as a dry run: HMIS validates them and stores nothing
 *   send     the real import
 *
 * The figures are computed HERE from the Medisoft report (HmisReportValues), never taken from the browser, so
 * what reaches HMIS is exactly what the HMIS monthly report shows for that month. Each dataset is one HMIS
 * request that always names its dataSet (shared elements otherwise hit old, closed datasets).
 */
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/HmisReportValues.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hmis_json(405, ['ok' => false, 'error' => 'Method not allowed']);
}
$userId = hmis_require_sender();
$b = hmis_body();
$mode = in_array($b['mode'] ?? '', ['preview', 'check', 'send'], true) ? $b['mode'] : 'check';
$dryRun = $mode !== 'send';

// Month: YYYY-MM (the report page) or YYYYMM (HMIS). Must be 01-12.
$raw = (string) ($b['period'] ?? '');
if (!preg_match('/^(\d{4})-?(0[1-9]|1[0-2])$/', $raw, $pm)) {
    hmis_json(422, ['ok' => false, 'code' => 'period', 'error' => 'Choose a month (YYYY-MM).']);
}
$period = $pm[1] . $pm[2];          // 202610 for HMIS
$month = $pm[1] . '-' . $pm[2];     // 2026-10 for the report models

// A month opens in HMIS only after it ends. Say so plainly instead of one E7641 per dataset.
if ($mode !== 'preview' && $period >= date('Ym')) {
    hmis_json(422, ['ok' => false, 'code' => 'period',
        'error' => 'HMIS accepts a month only after it has ended. Choose a past month.']);
}

// Preview works before any setup; Check / Send need the facility (set when the first token is saved).
$facility = $mode === 'preview' ? (hmis_facility_or_null($dbh) ?? ['org_unit' => '', 'name' => '']) : hmis_facility($dbh);
$builder = new HmisPayloadBuilder(HMIS_MAPPING_FILE);
$report = (new HmisReportValues($dbh, $month))->compute();
$built = $builder->build($facility['org_unit'], $period, $report['values']);

if ($mode === 'preview') {
    $datasets = [];
    foreach ($built['payloads'] as $dsId => $payload) {
        $rows = [];
        foreach ($built['keysByDataset'][$dsId] as $i => $key) {
            $f = $builder->field($key);
            $rows[] = ['key' => $key, 'label' => trim(($f['formLabel'] ?? $key) . ($f['column'] && $f['column'] !== 'default' ? ' · ' . $f['column'] : '')),
                       'value' => (int) $payload['dataValues'][$i]['value']];
        }
        $datasets[] = ['dataSet' => $dsId, 'name' => $builder->datasetName($dsId), 'period' => $payload['period'], 'values' => $rows];
    }
    hmis_json(200, ['ok' => true, 'mode' => 'preview', 'period' => $period, 'facility' => $facility,
        'datasets' => $datasets, 'notes' => $report['notes'], 'localErrors' => $built['errors'],
        'warnings' => $built['warnings'], 'skipped' => $built['skipped']]);
}

// Local validation errors block a real send (they would mean a bug in the report figures).
if ($built['errors'] && !$dryRun) {
    hmis_json(422, ['ok' => false, 'code' => 'values', 'errors' => $built['errors']]);
}
if (!$built['payloads']) {
    hmis_json(422, ['ok' => false, 'code' => 'empty', 'error' => 'The report has no figures to send for this month.',
        'notes' => $report['notes'], 'errors' => $built['errors']]);
}

$vault = new HmisTokenVault($dbh, hmis_token_key());
$token = $vault->load($userId);
if ($token === null) {
    hmis_json(409, ['ok' => false, 'code' => 'no_token', 'error' => 'Add your HMIS access token first.']);
}

$client = new HmisClient(HMIS_BASE_URL, $token);
$batch = bin2hex(random_bytes(16));
$batch = substr($batch, 0, 8) . '-' . substr($batch, 8, 4) . '-' . substr($batch, 12, 4) . '-' . substr($batch, 16, 4) . '-' . substr($batch, 20);
$log = $dbh->prepare("INSERT INTO hmis_submissions
    (batch_id, user_id, org_unit, period, data_set, dry_run, http_code, status, imported, updated, ignored, deleted,
     value_count, payload_sha1, payload_json, conflicts_json, response_json, completed)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

$results = [];
$blocking = false;
foreach ($built['payloads'] as $dsId => $payload) {
    $res = $client->sendDataValueSet($payload, $dryRun);

    if ($res['kind'] === 'AUTH') {
        $vault->mark($userId, 'invalid');
        // Datasets before this one may already be stored in HMIS (real send): report them,
        // so the data manager knows what went through before the token was refused.
        hmis_json(401, ['ok' => false, 'code' => 'hmis_auth', 'mode' => $mode, 'batchId' => $batch,
            'error' => 'HMIS rejected your token. Create a new one in HMIS and save it again.',
            'datasets' => $results]);
    }

    $sum = $res['summary'] ?? ['status' => $res['kind'], 'importCount' => [], 'conflicts' => []];
    $keys = $built['keysByDataset'][$dsId];
    $conflicts = [];
    foreach ($sum['conflicts'] as $c) {
        $idx = $c['indexes'] ?? [];
        $ck = array_values(array_filter(array_map(fn($i) => $keys[$i] ?? null, $idx)));
        $conflicts[] = [
            'code'    => $c['errorCode'] ?? null,
            'message' => $c['value'] ?? '',
            'keys'    => $ck,
            'labels'  => array_map(fn($k) => $builder->field($k)['formLabel'] ?? $k, $ck),
            'hint'    => hmis_hint($c['errorCode'] ?? ''),
        ];
    }
    $blocking = $blocking || !$res['ok'] || $conflicts;

    // Only mark complete when every value was accepted (not on WARNING = partial import).
    $completed = false;
    if (!$dryRun && $res['kind'] === 'SUCCESS' && !$conflicts && !empty($b['complete'])) {
        $completed = $client->complete($dsId, $payload['period'], $payload['orgUnit'])['ok'];
    }

    $ic = $sum['importCount'] + ['imported' => 0, 'updated' => 0, 'ignored' => 0, 'deleted' => 0];
    $json = json_encode($payload);
    $log->execute([
        $batch, $userId, $payload['orgUnit'], $payload['period'], $dsId, $dryRun ? 1 : 0, $res['http'],
        $res['kind'], $ic['imported'], $ic['updated'], $ic['ignored'], $ic['deleted'],
        count($payload['dataValues']), sha1($json), $json,
        $conflicts ? json_encode($conflicts) : null,
        $res['body'] ? json_encode($res['body']) : null, $completed ? 1 : 0,
    ]);

    $results[] = [
        'dataSet' => $dsId, 'name' => $builder->datasetName($dsId), 'period' => $payload['period'],
        'status' => $res['kind'], 'error' => $res['error'] ?? null, 'importCount' => $ic,
        'values' => count($payload['dataValues']), 'conflicts' => $conflicts, 'completed' => $completed,
    ];
}

hmis_json(200, [
    'ok'          => true,
    'mode'        => $mode,
    'dryRun'      => $dryRun,
    'batchId'     => $batch,
    'canSend'     => $dryRun && !$blocking && !$built['errors'],
    'localErrors' => $built['errors'],
    'warnings'    => $built['warnings'],
    'skipped'     => $built['skipped'],
    'notes'       => $report['notes'],
    'datasets'    => $results,
]);

function hmis_hint(string $code): ?string
{
    return [
        'E7641' => 'This month is not open yet in HMIS. Send after the month ends.',
        'E7640' => 'The entry period for this month has closed. Contact the district HMIS officer.',
        'E7619' => 'Value does not match the HMIS value type. Check the Medisoft figure.',
        // Add codes here as they are met in the field (locked/approved periods, org unit access...).
    ][$code] ?? null;
}
