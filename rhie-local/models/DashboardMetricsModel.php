<?php

require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';

/**
 * Live RHIE metrics from database — read-only, no upload logic.
 */
final class DashboardMetricsModel
{
    private PDO $db;

    /** @var list<array<string, mixed>> */
    private const FHIR_RESOURCES = [
        [
            'key'      => 'patient',
            'label'    => 'Patient',
            'source'   => 'upid_patients',
            'uploaded' => RhieStatus::UPID_UPLOADED,
            'pending'  => [RhieStatus::UPID_PENDING, RhieStatus::UPID_RETRY],
            'error'    => RhieStatus::UPID_ERROR,
        ],
        [
            'key'   => 'visit_encounter',
            'label' => 'Visit Encounter',
            'table' => 'encounter_main',
            'type'  => 'VISIT_ENCOUNTER',
        ],
        [
            'key'   => 'transfer_encounter',
            'label' => 'Transfer Encounter',
            'table' => 'encounter_main',
            'type'  => 'E_TRANSFER',
        ],
        [
            'key'   => 'full_transfer_encounter',
            'label' => 'Full Transfer Encounter',
            'table' => 'encounter_main',
            'type'  => 'FULL_E_TRANSFER',
        ],
        [
            'key'   => 'complaint',
            'label' => 'Complaint',
            'table' => 'encounter_patients',
            'type'  => 'complaint',
        ],
        [
            'key'   => 'vital',
            'label' => 'Vital Signs',
            'table' => 'encounter_patients',
            'type'  => 'vital_sign',
        ],
        [
            'key'   => 'diagnosis',
            'label' => 'Diagnosis',
            'table' => 'encounter_patients',
            'type'  => 'diagnostic',
        ],
        [
            'key'   => 'lab_request',
            'label' => 'Lab Request',
            'table' => 'encounter_patients',
            'type'  => 'lab_request',
        ],
        [
            'key'   => 'laboratory',
            'label' => 'Lab Result',
            'table' => 'encounter_patients',
            'type'  => 'lab',
        ],
        [
            'key'   => 'medication',
            'label' => 'Medication',
            'table' => 'encounter_patients',
            'type'  => 'MEDICINE_ENCOUNTER',
        ],
        [
            'key'   => 'referral',
            'label' => 'Referral',
            'table' => 'encounter_patients',
            'type'  => 'referral',
        ],
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFacilityInfo(): array
    {
        $row = $this->db->query(
            'SELECT hc AS facility_name, fosaid AS location_id FROM address WHERE address_id = 1 LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);

        require dirname(__DIR__, 2) . '/config/hie.php';

        $envLabel = 'Test';
        if (!empty($production)) {
            $envLabel = str_contains((string) ($hie_url ?? ''), 'dev') ? 'Development' : 'Production';
        }

        return [
            'facility_name' => $row['facility_name'] ?? 'Unknown Facility',
            'location_id'   => $row['location_id'] ?? null,
            'environment'   => $envLabel,
            'hie_url'       => (string) ($hie_url ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverviewCards(): array
    {
        return [
            'patients' => [
                'uploaded' => $this->countUpidStatus(RhieStatus::UPID_UPLOADED),
                'pending'  => $this->countUpidStatus(RhieStatus::UPID_PENDING)
                    + $this->countUpidStatus(RhieStatus::UPID_RETRY),
                'errors'   => $this->countUpidStatus(RhieStatus::UPID_ERROR),
                'today'    => $this->countToday('upid_patients', 'status', RhieStatus::UPID_UPLOADED, 'updated_at'),
            ],
            'visit_encounters' => $this->encounterMainSummary('VISIT_ENCOUNTER'),
            'transfer_encounters' => $this->encounterMainSummary('E_TRANSFER'),
            'full_transfer_encounters' => $this->encounterMainSummary('FULL_E_TRANSFER'),
            'observations' => [
                'complaint'  => $this->encounterPatientsSummary('complaint'),
                'vital'      => $this->encounterPatientsSummary('vital_sign'),
                'diagnosis'  => $this->encounterPatientsSummary('diagnostic'),
                'lab_request' => $this->encounterPatientsSummary('lab_request'),
                'lab'         => $this->encounterPatientsSummary('lab'),
                'medication' => $this->encounterPatientsSummary('MEDICINE_ENCOUNTER'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPipeline(): array
    {
        $stages = [
            ['key' => 'patients', 'label' => 'Patients', 'icon' => '👤'],
            ['key' => 'visits', 'label' => 'Visit Encounters', 'icon' => '🏥'],
            ['key' => 'transfers', 'label' => 'Transfer Encounters', 'icon' => '🔄'],
            ['key' => 'full_transfers', 'label' => 'Full Transfer Encounters', 'icon' => '📦'],
            ['key' => 'complaint', 'label' => 'Complaint', 'icon' => '📝'],
            ['key' => 'vitals', 'label' => 'Vital Signs', 'icon' => '💓'],
            ['key' => 'diagnosis', 'label' => 'Diagnosis', 'icon' => '🩺'],
            ['key' => 'lab_request', 'label' => 'Lab Request', 'icon' => '📋'],
            ['key' => 'laboratory', 'label' => 'Lab Result', 'icon' => '🧪'],
            ['key' => 'medication', 'label' => 'Medication', 'icon' => '💊'],
        ];

        $queueProcessing = $this->countQueueByStatus('processing');

        $metrics = [
            'patients'  => $this->pipelineFromUpid(),
            'visits'    => $this->pipelineFromMain('VISIT_ENCOUNTER'),
            'transfers' => array_merge($this->pipelineFromMain('E_TRANSFER'), [
                'uploading' => $queueProcessing,
            ]),
            'full_transfers' => $this->pipelineFromMain('FULL_E_TRANSFER'),
            'complaint' => $this->pipelineFromPatients('complaint'),
            'vitals'    => $this->pipelineFromPatients('vital_sign'),
            'diagnosis' => $this->pipelineFromPatients('diagnostic'),
            'lab_request' => $this->pipelineFromPatients('lab_request'),
            'laboratory'  => $this->pipelineFromPatients('lab'),
            'medication' => $this->pipelineFromPatients('MEDICINE_ENCOUNTER'),
        ];

        $result = [];
        foreach ($stages as $stage) {
            $m = $metrics[$stage['key']] ?? ['pending' => 0, 'uploading' => 0, 'completed' => 0, 'failed' => 0];
            $result[] = array_merge($stage, $m);
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFhirResourceStatus(): array
    {
        $rows = [];
        foreach (self::FHIR_RESOURCES as $def) {
            if (($def['source'] ?? '') === 'upid_patients') {
                $rows[] = [
                    'resource' => $def['label'],
                    'key'      => $def['key'],
                    'uploaded' => $this->countUpidStatus($def['uploaded']),
                    'pending'  => $this->countUpidStatus(RhieStatus::UPID_PENDING)
                        + $this->countUpidStatus(RhieStatus::UPID_RETRY),
                    'failed'   => $this->countUpidStatus($def['error']),
                ];
            } else {
                $rows[] = [
                    'resource' => $def['label'],
                    'key'      => $def['key'],
                    'uploaded' => $this->countEncounter($def['table'], $def['type'], RhieStatus::UPLOADED),
                    'pending'  => $this->countEncounter($def['table'], $def['type'], RhieStatus::PENDING),
                    'failed'   => $this->countEncounter($def['table'], $def['type'], RhieStatus::ERROR),
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReconciliation(): array
    {
        $visitUploaded = $this->countEncounter('encounter_main', 'VISIT_ENCOUNTER', RhieStatus::UPLOADED);
        $patientUploaded = $this->countUpidStatus(RhieStatus::UPID_UPLOADED);

        $duplicateUuids = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_main WHERE type = 'VISIT_ENCOUNTER'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        $reconFile = dirname(__DIR__) . '/logs/phase3_final_reconciliation_*.json';
        $lastRecon = null;
        $files = glob($reconFile);
        if ($files) {
            rsort($files);
            $lastRecon = json_decode((string) file_get_contents($files[0]), true);
        }

        return [
            'local_uploaded' => [
                'patients'         => $patientUploaded,
                'visit_encounters' => $visitUploaded,
            ],
            'hie_verified'          => $lastRecon['hie_verified'] ?? null,
            'pending_verification'  => $this->countEncounter('encounter_main', 'VISIT_ENCOUNTER', RhieStatus::PENDING),
            'missing_on_hie'        => count($lastRecon['hie_missing'] ?? []),
            'duplicate_uuids'       => $duplicateUuids,
            'last_reconciliation'   => $lastRecon ? basename($files[0]) : null,
            'last_reconciliation_at' => $lastRecon ? ($files[0] ? date('c', filemtime($files[0])) : null) : null,
            'full_reconciliation'   => $lastRecon,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getChartData(): array
    {
        $pendingVsUploaded = [
            'patients' => [
                'uploaded' => $this->countUpidStatus(RhieStatus::UPID_UPLOADED),
                'pending'  => $this->countUpidStatus(RhieStatus::UPID_PENDING) + $this->countUpidStatus(RhieStatus::UPID_RETRY),
            ],
            'visits' => [
                'uploaded' => $this->countEncounter('encounter_main', 'VISIT_ENCOUNTER', RhieStatus::UPLOADED),
                'pending'  => $this->countEncounter('encounter_main', 'VISIT_ENCOUNTER', RhieStatus::PENDING),
            ],
            'observations' => [
                'uploaded' => $this->countAllObservations(RhieStatus::UPLOADED),
                'pending'  => $this->countAllObservations(RhieStatus::PENDING),
            ],
        ];

        return [
            'pending_vs_uploaded' => $pendingVsUploaded,
            'queue_length'        => $this->countQueuePending(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getUploadQueue(int $limit = 50, ?array $filters = null): array
    {
        $rows = [];

        if ($this->queueTableExists()) {
            $sql = "SELECT q.*, up.upid, p.beneficiary AS patient_name
                    FROM rhie_upload_queue q
                    LEFT JOIN upid_patients up ON up.patient_id = q.client_id
                    LEFT JOIN patients p ON p.patient_id = q.client_id
                    ORDER BY q.created_at DESC
                    LIMIT " . (int) $limit;
            $dbRows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($dbRows as $row) {
                $rows[] = [
                    'time'        => $row['created_at'],
                    'patient'     => $row['patient_name'] ?? $row['client_id'],
                    'upid'        => $row['upid'] ?? null,
                    'resource'    => ucfirst($row['upload_type'] ?? 'transfer'),
                    'batch'       => 'retry_queue',
                    'status'      => $row['status'],
                    'duration_ms' => null,
                    'retry_count' => (int) ($row['attempts'] ?? 0),
                    'error'       => $row['last_error'] ?? null,
                    'client_id'   => $row['client_id'],
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getResourceDetail(string $resourceKey, string $resourceId): ?array
    {
        if ($resourceKey === 'patient') {
            $stmt = $this->db->prepare(
                'SELECT up.*, p.beneficiary FROM upid_patients up
                 LEFT JOIN patients p ON p.patient_id = up.patient_id
                 WHERE up.upid = :id OR up.patient_id = :id2 LIMIT 1'
            );
            $stmt->execute([':id' => $resourceId, ':id2' => $resourceId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ? ['db' => $row, 'resource' => 'Patient'] : null;
        }

        $stmt = $this->db->prepare(
            'SELECT em.*, up.upid AS patient_upid FROM encounter_main em
             LEFT JOIN upid_patients up ON up.patient_id = em.client_id
             WHERE em.encount_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $resourceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return ['db' => $row, 'resource' => $row['type'] ?? 'Encounter'];
        }

        $stmt = $this->db->prepare(
            'SELECT ep.*, up.upid AS patient_upid FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id
             WHERE ep.encount_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $resourceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? ['db' => $row, 'resource' => $row['type'] ?? 'Observation'] : null;
    }

    private function encounterMainSummary(string $type): array
    {
        return [
            'uploaded' => $this->countEncounter('encounter_main', $type, RhieStatus::UPLOADED),
            'pending'  => $this->countEncounter('encounter_main', $type, RhieStatus::PENDING),
            'errors'   => $this->countEncounter('encounter_main', $type, RhieStatus::ERROR),
            'today'    => $this->countToday('encounter_main', 'rhie_status', RhieStatus::UPLOADED, 'rhie_uploaded_at', "type = '{$type}'"),
        ];
    }

    private function encounterPatientsSummary(string $type): array
    {
        return [
            'uploaded' => $this->countEncounterPatients($type, RhieStatus::UPLOADED),
            'pending'  => $this->countEncounterPatients($type, RhieStatus::PENDING),
            'errors'   => $this->countEncounterPatients($type, RhieStatus::ERROR),
            'today'    => $this->countToday('encounter_patients', 'rhie_status', RhieStatus::UPLOADED, 'rhie_uploaded_at', "type = '{$type}'"),
        ];
    }

    /**
     * @return array{pending: int, uploading: int, completed: int, failed: int}
     */
    private function pipelineFromMain(string $type): array
    {
        return [
            'pending'   => $this->countEncounter('encounter_main', $type, RhieStatus::PENDING),
            'uploading' => 0,
            'completed' => $this->countEncounter('encounter_main', $type, RhieStatus::UPLOADED),
            'failed'    => $this->countEncounter('encounter_main', $type, RhieStatus::ERROR),
        ];
    }

    /**
     * @return array{pending: int, uploading: int, completed: int, failed: int}
     */
    private function pipelineFromPatients(string $type): array
    {
        return [
            'pending'   => $this->countEncounterPatients($type, RhieStatus::PENDING),
            'uploading' => 0,
            'completed' => $this->countEncounterPatients($type, RhieStatus::UPLOADED),
            'failed'    => $this->countEncounterPatients($type, RhieStatus::ERROR),
        ];
    }

    /**
     * @return array{pending: int, uploading: int, completed: int, failed: int}
     */
    private function pipelineFromUpid(): array
    {
        return [
            'pending'   => $this->countUpidStatus(RhieStatus::UPID_PENDING) + $this->countUpidStatus(RhieStatus::UPID_RETRY),
            'uploading' => 0,
            'completed' => $this->countUpidStatus(RhieStatus::UPID_UPLOADED),
            'failed'    => $this->countUpidStatus(RhieStatus::UPID_ERROR),
        ];
    }

    private function countUpidStatus(int $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM upid_patients WHERE status = :s');
        $stmt->execute([':s' => $status]);

        return (int) $stmt->fetchColumn();
    }

    private function countEncounter(string $table, string $type, int $status): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE type = :type AND rhie_status = :status"
        );
        $stmt->execute([':type' => $type, ':status' => $status]);

        return (int) $stmt->fetchColumn();
    }

    private function countEncounterPatients(string $type, int $status): int
    {
        return $this->countEncounter('encounter_patients', $type, $status);
    }

    private function countAllObservations(int $status): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM encounter_patients WHERE rhie_status = ' . (int) $status
        )->fetchColumn();
    }

    private function countToday(string $table, string $statusCol, int $statusValue, string $dateCol, string $extraWhere = '1=1'): int
    {
        $sql = "SELECT COUNT(*) FROM {$table}
                WHERE {$statusCol} = :status AND DATE({$dateCol}) = CURDATE() AND {$extraWhere}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':status' => $statusValue]);

        return (int) $stmt->fetchColumn();
    }

    private function countQueuePending(): int
    {
        if (!$this->queueTableExists()) {
            return 0;
        }

        return (int) $this->db->query(
            "SELECT COUNT(*) FROM rhie_upload_queue WHERE status IN ('pending','processing')"
        )->fetchColumn();
    }

    private function countQueueByStatus(string $status): int
    {
        if (!$this->queueTableExists()) {
            return 0;
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM rhie_upload_queue WHERE status = :s');
        $stmt->execute([':s' => $status]);

        return (int) $stmt->fetchColumn();
    }

    private function queueTableExists(): bool
    {
        try {
            return (bool) $this->db->query("SHOW TABLES LIKE 'rhie_upload_queue'")->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }
}
