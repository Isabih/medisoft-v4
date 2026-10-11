<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/RhieFullTransferValidator.php';
require_once __DIR__ . '/RhieHieClient.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';

/**
 * Phase 10.5 — Pre-rollout integrity, payload, size, and HIE dependency audit.
 * Read-only: does not upload or mutate encounter status.
 */
final class RhieFullTransferPreRolloutAuditor
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var list<string> */
    private const PLACEHOLDER_STRINGS = [
        'No vital signs recorded',
        'No laboratory results recorded',
        'No procedures recorded',
        '[To be filled from form]',
    ];

    private PDO $db;
    private GetFullTransferEncounterModel $readModel;

    /** @var array<string, mixed> */
    private array $config;

    private ?RhieHieClient $hieClient;
    private bool $skipHie;
    private int $limit;

    /** @var list<array<string, mixed>> */
    private array $blockingIssues = [];

    public function __construct(
        PDO $db,
        ?RhieHieClient $hieClient = null,
        bool $skipHie = false,
        int $limit = 0
    ) {
        $this->db = $db;
        $this->readModel = new GetFullTransferEncounterModel($db);
        $this->config = require __DIR__ . '/../config/full_transfer.php';
        $this->hieClient = $hieClient;
        $this->skipHie = $skipHie;
        $this->limit = $limit;
    }

    /**
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $this->blockingIssues = [];

        $summary = $this->auditSummaryCounts();
        $integrity = $this->auditDatabaseIntegrity();
        $payloadAudit = $this->auditAllPayloads();
        $hieAudit = $this->auditHieDependencies($payloadAudit['records'] ?? []);

        $pass = $this->evaluateProductionReadiness($integrity, $payloadAudit, $hieAudit);

        return [
            'phase'                  => '10.5',
            'generated_at'           => date('c'),
            'skip_hie'               => $this->skipHie,
            'limit'                  => $this->limit > 0 ? $this->limit : null,
            'full_transfer_summary'  => $summary,
            'integrity'              => $integrity,
            'payload'                => $payloadAudit['summary'],
            'payload_records'        => $payloadAudit['records'],
            'hie'                    => $hieAudit,
            'production_readiness'   => [
                'pass'            => $pass,
                'blocking_issues' => $this->groupBlockingIssues(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function auditSummaryCounts(): array
    {
        $total = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER'"
        )->fetchColumn();

        $pending = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::PENDING
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $failed = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::ERROR
        )->fetchColumn();

        return [
            'generated' => $total,
            'pending'   => $pending,
            'uploaded'  => $uploaded,
            'failed'    => $failed,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditDatabaseIntegrity(): array
    {
        $duplicates = $this->findDuplicateEncounters();
        $duplicateByReferral = $this->findDuplicateByReferral();
        $parentFailures = $this->findParentVisitFailures();
        $localDependencyFailures = $this->findLocalDependencyFailures();

        $duplicateCount = count($duplicates) + count($duplicateByReferral);
        if ($duplicateCount > 0) {
            $this->addBlocking('integrity', 'duplicate_encounters', 'Duplicate FULL_E_TRANSFER rows detected', [
                'by_client_date' => $duplicates,
                'by_referral'    => $duplicateByReferral,
            ]);
        }

        if ($parentFailures !== []) {
            $this->addBlocking('integrity', 'missing_or_invalid_visit_parent', 'FULL_E_TRANSFER parent VISIT_ENCOUNTER failures', $parentFailures);
        }

        return [
            'duplicate_encounters'        => count($duplicates) + count($duplicateByReferral),
            'duplicate_by_client_date'    => $duplicates,
            'duplicate_by_referral'       => $duplicateByReferral,
            'missing_visit_parent'        => count(array_filter($parentFailures, static fn ($r) => ($r['issue'] ?? '') === 'missing_parent')),
            'invalid_parent_uuid'         => count(array_filter($parentFailures, static fn ($r) => ($r['issue'] ?? '') === 'invalid_parent_uuid')),
            'parent_not_uploaded'         => count(array_filter($parentFailures, static fn ($r) => ($r['issue'] ?? '') === 'parent_not_uploaded')),
            'parent_wrong_type'           => count(array_filter($parentFailures, static fn ($r) => ($r['issue'] ?? '') === 'parent_wrong_type')),
            'parent_failures'             => $parentFailures,
            'missing_patient'             => $localDependencyFailures['missing_patient']['count'] ?? 0,
            'missing_referral'            => $localDependencyFailures['missing_referral']['count'] ?? 0,
            'missing_practitioner'        => $localDependencyFailures['missing_practitioner']['count'] ?? 0,
            'missing_diagnosis'           => $localDependencyFailures['missing_diagnosis']['count'] ?? 0,
            'missing_referral_reason'     => $localDependencyFailures['missing_referral_reason']['count'] ?? 0,
            'missing_origin'              => $localDependencyFailures['missing_origin']['count'] ?? 0,
            'missing_destination'         => $localDependencyFailures['missing_destination']['count'] ?? 0,
            'local_dependency_failures'   => $localDependencyFailures,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findDuplicateEncounters(): array
    {
        $sql = "SELECT ft.client_id, ft.date, COUNT(*) AS duplicate_count,
                       GROUP_CONCAT(ft.encount_id ORDER BY ft.encount_id SEPARATOR ',') AS encount_ids
                FROM encounter_main ft
                WHERE ft.type = 'FULL_E_TRANSFER'
                GROUP BY ft.client_id, ft.date
                HAVING duplicate_count > 1";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findDuplicateByReferral(): array
    {
        $sql = "SELECT ft.client_id, ft.date, r.id AS referral_id, COUNT(*) AS duplicate_count,
                       GROUP_CONCAT(ft.encount_id ORDER BY ft.encount_id SEPARATOR ',') AS encount_ids
                FROM encounter_main ft
                INNER JOIN referral r
                    ON r.client_id = ft.client_id
                   AND DATE(r.referral_date) = ft.date
                   AND r.deleted = 0
                WHERE ft.type = 'FULL_E_TRANSFER'
                GROUP BY ft.client_id, ft.date, r.id
                HAVING duplicate_count > 1";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findParentVisitFailures(): array
    {
        $sql = "SELECT
                    ft.encount_id,
                    ft.client_id,
                    ft.date AS visit_date,
                    ft.rhie_status,
                    ve.encount_id AS parent_visit_id,
                    ve.type AS parent_type,
                    ve.rhie_status AS parent_rhie_status
                FROM encounter_main ft
                LEFT JOIN encounter_main ve
                    ON ve.client_id = ft.client_id
                   AND ve.date = ft.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                WHERE ft.type = 'FULL_E_TRANSFER'
                  AND ft.rhie_status IN (" . RhieStatus::PENDING . ", " . RhieStatus::ERROR . ")
                ORDER BY ft.date, ft.client_id";

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $failures = [];

        foreach ($rows as $row) {
            $parentId = trim((string) ($row['parent_visit_id'] ?? ''));
            $parentType = (string) ($row['parent_type'] ?? '');
            $parentStatus = (int) ($row['parent_rhie_status'] ?? 0);

            if ($parentId === '') {
                $failures[] = array_merge($row, ['issue' => 'missing_parent']);
                continue;
            }

            if (!preg_match(self::UUID_PATTERN, $parentId)) {
                $failures[] = array_merge($row, ['issue' => 'invalid_parent_uuid']);
                continue;
            }

            if ($parentType !== '' && $parentType !== 'VISIT_ENCOUNTER') {
                $failures[] = array_merge($row, ['issue' => 'parent_wrong_type']);
                continue;
            }

            if ($parentStatus !== RhieStatus::UPLOADED) {
                $failures[] = array_merge($row, ['issue' => 'parent_not_uploaded']);
            }
        }

        return $failures;
    }

    /**
     * @return array<string, array{count: int, records: list<array<string, mixed>>, message: string, check: string}>
     */
    private function findLocalDependencyFailures(): array
    {
        $pendingIds = $this->fetchPendingEncountIds();
        $checks = [
            'missing_patient'         => [],
            'missing_referral'        => [],
            'missing_practitioner'    => [],
            'missing_diagnosis'       => [],
            'missing_referral_reason' => [],
            'missing_origin'          => [],
            'missing_destination'     => [],
        ];

        foreach ($pendingIds as $encountId) {
            $transfer = $this->readModel->getTransfer($encountId);
            if ($transfer === null) {
                continue;
            }

            $clientId = (int) $transfer['client_id'];
            $date = (string) $transfer['visit_date'];
            $record = [
                'encount_id' => $encountId,
                'client_id'  => $clientId,
                'visit_date' => $date,
            ];

            if ($this->readModel->getPatient($clientId) === null) {
                $checks['missing_patient'][] = $record;
            }

            $referral = $this->readModel->getReferral($clientId, $date);
            if ($referral === null) {
                $checks['missing_referral'][] = $record;
            } else {
                $reason = trim((string) ($referral['referral_reason'] ?? ''));
                if ($reason === '') {
                    $checks['missing_referral_reason'][] = array_merge($record, ['referral_id' => $referral['referral_id'] ?? null]);
                }

                $destId = trim((string) ($referral['destination_location_id'] ?? ''));
                if ($destId === '') {
                    $checks['missing_destination'][] = array_merge($record, ['referral_id' => $referral['referral_id'] ?? null]);
                }
            }

            $practitioner = $this->readModel->getPractitioner($clientId, $date);
            $practitionerId = trim((string) ($practitioner['practitioner_id'] ?? ''));
            if ($practitionerId === '') {
                $checks['missing_practitioner'][] = $record;
            }

            if ($this->readModel->getDiagnosis($clientId, $date) === null) {
                $checks['missing_diagnosis'][] = $record;
            }

            $facility = $this->readModel->getFacility();
            $originId = trim((string) ($facility['origin_location_id'] ?? ''));
            if ($originId === '') {
                $checks['missing_origin'][] = $record;
            }
        }

        $result = [];
        foreach ($checks as $key => $records) {
            if ($records !== []) {
                $this->addBlocking('integrity', $key, $this->dependencyMessage($key), $records);
            }
            $result[$key] = [
                'count'   => count($records),
                'records' => $records,
                'check'   => $key,
                'message' => $this->dependencyMessage($key),
            ];
        }

        return $result;
    }

    private function dependencyMessage(string $key): string
    {
        return match ($key) {
            'missing_patient'         => 'Patient record missing for pending FULL_E_TRANSFER',
            'missing_referral'        => 'Referral record missing for pending FULL_E_TRANSFER',
            'missing_practitioner'    => 'Practitioner id missing for pending FULL_E_TRANSFER',
            'missing_diagnosis'       => 'Primary diagnosis missing for pending FULL_E_TRANSFER',
            'missing_referral_reason' => 'Referral reason missing for pending FULL_E_TRANSFER',
            'missing_origin'          => 'Origin facility (fosaid) missing for pending FULL_E_TRANSFER',
            'missing_destination'     => 'Destination facility missing for pending FULL_E_TRANSFER',
            default                   => 'Local dependency failure: ' . $key,
        };
    }

    /**
     * @return array{summary: array<string, mixed>, records: list<array<string, mixed>>}
     */
    private function auditAllPayloads(): array
    {
        $pendingIds = $this->fetchPendingEncountIds();
        $sizes = [];
        $records = [];
        $validCount = 0;
        $invalidCount = 0;
        $oversizedCount = 0;
        $placeholderCount = 0;

        $warnBytes = (int) ($this->config['payload_size_warn_bytes'] ?? 262144);
        $maxBytes = (int) ($this->config['payload_size_max_bytes'] ?? 524288);

        foreach ($pendingIds as $encountId) {
            $aggregate = $this->readModel->getAggregateByEncountId($encountId);
            $record = [
                'encount_id'      => $encountId,
                'client_id'       => null,
                'parent_visit_id' => null,
                'build_errors'    => [],
                'validation'      => ['valid' => false, 'errors' => ['Aggregate not eligible']],
                'placeholder_hits'=> [],
                'payload_bytes'   => 0,
                'payload_size_ok' => true,
                'ready_for_build' => false,
            ];

            if ($aggregate === null) {
                $invalidCount++;
                $this->addBlocking('payload', 'aggregate_ineligible', 'Cannot build aggregate for pending FULL_E_TRANSFER', [
                    ['encount_id' => $encountId],
                ]);
                $records[] = $record;
                continue;
            }

            $record['client_id'] = (int) $aggregate['client_id'];
            $record['parent_visit_id'] = $aggregate['parent_visit_id'] ?? null;

            $built = RhieFullTransferPayloadBuilder::build($aggregate);
            $record['build_errors'] = $built['errors'];
            $record['ready_for_build'] = $built['payload'] !== null;

            if ($built['payload'] === null) {
                $record['validation'] = ['valid' => false, 'errors' => $built['errors']];
                $invalidCount++;
                $this->addBlocking('payload', 'build_failed', 'Payload build failed', [
                    [
                        'encount_id'   => $encountId,
                        'client_id'    => $record['client_id'],
                        'build_errors' => $built['errors'],
                    ],
                ]);
                $records[] = $record;
                continue;
            }

            $validation = RhieFullTransferValidator::validate($built['payload']);
            $record['validation'] = $validation;

            $placeholderHits = $this->detectPlaceholders($built['payload']);
            $record['placeholder_hits'] = $placeholderHits;
            if ($placeholderHits !== []) {
                $placeholderCount++;
                $this->addBlocking('payload', 'placeholder_values', 'Payload contains placeholder extension values', [
                    [
                        'encount_id'        => $encountId,
                        'client_id'         => $record['client_id'],
                        'placeholder_hits'  => $placeholderHits,
                    ],
                ]);
            }

            $json = json_encode($built['payload'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $bytes = is_string($json) ? strlen($json) : 0;
            $record['payload_bytes'] = $bytes;
            $sizes[] = $bytes;

            if ($bytes > $maxBytes) {
                $record['payload_size_ok'] = false;
                $oversizedCount++;
                $this->addBlocking('payload', 'payload_too_large', 'Payload exceeds maximum allowed size', [
                    [
                        'encount_id'  => $encountId,
                        'client_id'   => $record['client_id'],
                        'payload_bytes' => $bytes,
                        'max_bytes'   => $maxBytes,
                    ],
                ]);
            } elseif ($bytes > $warnBytes) {
                $record['payload_size_warn'] = true;
            }

            if ($validation['valid'] && $placeholderHits === [] && $record['payload_size_ok']) {
                $validCount++;
            } else {
                $invalidCount++;
                if (!$validation['valid']) {
                    $this->addBlocking('payload', 'validation_failed', 'Payload schema validation failed', [
                        [
                            'encount_id' => $encountId,
                            'client_id'  => $record['client_id'],
                            'errors'     => $validation['errors'],
                        ],
                    ]);
                }
            }

            $records[] = $record;
        }

        $summary = [
            'pending_audited'        => count($pendingIds),
            'valid_payloads'         => $validCount,
            'invalid_payloads'       => $invalidCount,
            'placeholder_violations' => $placeholderCount,
            'oversized_payloads'     => $oversizedCount,
            'average_payload_bytes'  => $sizes !== [] ? (int) round(array_sum($sizes) / count($sizes)) : 0,
            'largest_payload_bytes'  => $sizes !== [] ? max($sizes) : 0,
            'smallest_payload_bytes' => $sizes !== [] ? min($sizes) : 0,
            'payload_size_warn_bytes'=> $warnBytes,
            'payload_size_max_bytes' => $maxBytes,
        ];

        return ['summary' => $summary, 'records' => $records];
    }

    /**
     * @param list<array<string, mixed>> $payloadRecords
     * @return array<string, mixed>
     */
    private function auditHieDependencies(array $payloadRecords): array
    {
        $patientsAvailable = 0;
        $patientsMissing = 0;
        $visitsAvailable = 0;
        $visitsMissing = 0;
        $readyForUpload = 0;
        $blockedUploads = 0;
        $blockedRecords = [];

        if ($this->skipHie || $this->hieClient === null) {
            return [
                'skipped'           => true,
                'reason'            => 'HIE checks skipped (--skip-hie or no client)',
                'patients_available'=> null,
                'patients_missing'  => null,
                'visits_available'  => null,
                'visits_missing'    => null,
                'ready_for_upload'  => null,
                'blocked_uploads'   => null,
                'blocked_records'   => [],
            ];
        }

        foreach ($payloadRecords as $record) {
            if (!($record['ready_for_build'] ?? false) || !($record['validation']['valid'] ?? false)) {
                $blockedUploads++;
                $blockedRecords[] = [
                    'encount_id' => $record['encount_id'],
                    'reason'     => 'Local payload not valid — HIE check skipped',
                ];
                continue;
            }

            $aggregate = $this->readModel->getAggregateByEncountId((string) $record['encount_id']);
            if ($aggregate === null) {
                $blockedUploads++;
                $blockedRecords[] = [
                    'encount_id' => $record['encount_id'],
                    'reason'     => 'Aggregate unavailable',
                ];
                continue;
            }

            $upid = trim((string) ($aggregate['patient_upid'] ?? $aggregate['upid'] ?? ''));
            $visitId = trim((string) ($aggregate['parent_visit_id'] ?? ''));
            $blockReasons = [];

            $patientCheck = $this->hieClient->getPatientByIdentifier($upid);
            if (!$this->patientExistsOnHie($patientCheck['response_json'] ?? null)) {
                $patientsMissing++;
                $blockReasons[] = 'Patient not found on HIE (HTTP ' . ($patientCheck['http_status'] ?? '?') . ')';
            } else {
                $patientsAvailable++;
            }

            $visitCheck = $this->hieClient->getEncounterById($visitId);
            if (!$this->isValidEncounterOnHie($visitCheck['response_json'] ?? null, $visitId)) {
                $visitsMissing++;
                $blockReasons[] = 'Visit encounter not retrievable on HIE (HTTP ' . ($visitCheck['http_status'] ?? '?') . ')';
            } else {
                $visitsAvailable++;
            }

            if ($blockReasons === []) {
                $readyForUpload++;
            } else {
                $blockedUploads++;
                $entry = [
                    'encount_id'      => $record['encount_id'],
                    'client_id'       => $record['client_id'],
                    'patient_upid'    => $upid,
                    'parent_visit_id' => $visitId,
                    'reasons'         => $blockReasons,
                ];
                $blockedRecords[] = $entry;
                $this->addBlocking('hie', 'dependency_missing', 'HIE dependency not satisfied', [$entry]);
            }
        }

        return [
            'skipped'            => false,
            'patients_available' => $patientsAvailable,
            'patients_missing'   => $patientsMissing,
            'visits_available'   => $visitsAvailable,
            'visits_missing'     => $visitsMissing,
            'ready_for_upload'   => $readyForUpload,
            'blocked_uploads'    => $blockedUploads,
            'blocked_records'    => $blockedRecords,
        ];
    }

    /**
     * @return list<string>
     */
    private function fetchPendingEncountIds(): array
    {
        $sql = "SELECT ft.encount_id
                FROM encounter_main ft
                WHERE ft.type = 'FULL_E_TRANSFER'
                  AND ft.rhie_status = " . RhieStatus::PENDING . "
                ORDER BY ft.date ASC, ft.client_id ASC";

        if ($this->limit > 0) {
            $sql .= ' LIMIT ' . (int) $this->limit;
        }

        return array_map('strval', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<string>
     */
    private function detectPlaceholders(array $payload): array
    {
        $hits = [];
        $extensions = $payload['extension'] ?? [];

        foreach ($extensions as $ext) {
            $this->scanValueForPlaceholders($ext, $hits);
        }

        $reasonText = (string) ($payload['reasonCode'][0]['text'] ?? '');
        foreach (self::PLACEHOLDER_STRINGS as $needle) {
            if ($reasonText !== '' && str_contains($reasonText, $needle)) {
                $hits[] = 'reasonCode.text: ' . $needle;
            }
        }

        return array_values(array_unique($hits));
    }

    /**
     * @param mixed $value
     * @param list<string> $hits
     */
    private function scanValueForPlaceholders($value, array &$hits): void
    {
        if (is_string($value)) {
            foreach (self::PLACEHOLDER_STRINGS as $needle) {
                if (str_contains($value, $needle)) {
                    $hits[] = $needle;
                }
            }
            return;
        }

        if (!is_array($value)) {
            return;
        }

        foreach ($value as $v) {
            $this->scanValueForPlaceholders($v, $hits);
        }
    }

    private function patientExistsOnHie($response): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'Bundle') {
            foreach ($response['entry'] ?? [] as $entry) {
                if (($entry['resource']['resourceType'] ?? '') === 'Patient') {
                    return true;
                }
            }

            return false;
        }

        return ($response['resourceType'] ?? '') === 'Patient';
    }

    private function isValidEncounterOnHie($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'Encounter'
            && ($response['id'] ?? '') === $expectedId;
    }

    /**
     * @param array<string, mixed> $integrity
     * @param array{summary: array<string, mixed>} $payloadAudit
     * @param array<string, mixed> $hieAudit
     */
    private function evaluateProductionReadiness(array $integrity, array $payloadAudit, array $hieAudit): bool
    {
        if (($integrity['duplicate_encounters'] ?? 0) > 0) {
            return false;
        }

        if (($integrity['parent_failures'] ?? []) !== []) {
            return false;
        }

        foreach ([
            'missing_patient', 'missing_referral', 'missing_practitioner',
            'missing_diagnosis', 'missing_referral_reason', 'missing_origin', 'missing_destination',
        ] as $key) {
            if (($integrity[$key] ?? 0) > 0) {
                return false;
            }
        }

        $payloadSummary = $payloadAudit['summary'] ?? [];
        if (($payloadSummary['invalid_payloads'] ?? 0) > 0) {
            return false;
        }

        if (($payloadSummary['placeholder_violations'] ?? 0) > 0) {
            return false;
        }

        if (($payloadSummary['oversized_payloads'] ?? 0) > 0) {
            return false;
        }

        if ($this->skipHie || ($hieAudit['skipped'] ?? false)) {
            $this->addBlocking('hie', 'hie_checks_skipped', 'HIE dependency validation was not performed — rollout blocked until HIE checks pass', []);
            return false;
        }

        if (($hieAudit['blocked_uploads'] ?? 0) > 0) {
            return false;
        }

        return true;
    }

    /**
     * @param list<mixed> $records
     */
    private function addBlocking(string $category, string $code, string $message, array $records): void
    {
        $this->blockingIssues[] = [
            'category' => $category,
            'code'     => $code,
            'message'  => $message,
            'count'    => count($records),
            'records'  => $records,
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function groupBlockingIssues(): array
    {
        $grouped = [];
        foreach ($this->blockingIssues as $issue) {
            $cat = (string) $issue['category'];
            $grouped[$cat][] = $issue;
        }

        return $grouped;
    }
}
