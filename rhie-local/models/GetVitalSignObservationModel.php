<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieVitalSignLoincMapper.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 6 — Vital Sign Observation read model.
 */
final class GetVitalSignObservationModel
{
    private PDO $db;

    /** @var list<int> */
    private const EXCLUDED_VITAL_IDS = [8, 9];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingVitalSigns(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'vital_sign'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND vs.vital_id NOT IN (" . implode(',', self::EXCLUDED_VITAL_IDS) . ")
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND vs.value IS NOT NULL
                  AND TRIM(vs.value) != ''
                  AND vs.value REGEXP '^[0-9]+(\\\\.[0-9]+)?$'
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                ORDER BY ep.date ASC, ep.client_id ASC, vs.vital_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVitalSignByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'vital_sign'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND vs.vital_id NOT IN (" . implode(',', self::EXCLUDED_VITAL_IDS) . ")
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function countPending(): int
    {
        $sql = "SELECT COUNT(*)
                FROM encounter_patients ep
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN encounter_main te
                    ON te.client_id = ep.client_id AND te.date = ep.date
                   AND te.type = 'E_TRANSFER' AND te.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
                WHERE ep.type = 'vital_sign'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND vs.vital_id NOT IN (" . implode(',', self::EXCLUDED_VITAL_IDS) . ")
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND vs.value REGEXP '^[0-9]+(\\\\.[0-9]+)?$'
                  " . RhieProcessingBaseline::onOrAfter('ep.date');

        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getRhieStatus(string $encountId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT rhie_status FROM encounter_patients WHERE encount_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $encountId]);
        $status = $stmt->fetchColumn();

        return $status === false ? null : (int) $status;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSelectionAudit(): array
    {
        $total = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'vital_sign'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'vital_sign' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pendingEligible = $this->countPending();

        $excludedCase = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND vs.vital_id = 9"
        )->fetchColumn();

        $excludedZone = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND vs.vital_id = 8"
        )->fetchColumn();

        $excludedInvalidValue = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND vs.vital_id NOT IN (8, 9)
             AND (vs.value IS NULL OR TRIM(vs.value) = '' OR vs.value NOT REGEXP '^[0-9]+(\\\\.[0-9]+)?$')"
        )->fetchColumn();

        $excludedUnmapped = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND vs.vital_id NOT IN (1,2,3,8,9,11,12,20,27,28,29,30)"
        )->fetchColumn();

        $missingVisit = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main ve ON ve.client_id = ep.client_id AND ve.date = ep.date
              AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND ve.encount_id IS NULL"
        )->fetchColumn();

        $missingTransfer = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main te ON te.client_id = ep.client_id AND te.date = ep.date
              AND te.type = 'E_TRANSFER' AND te.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND te.encount_id IS NULL"
        )->fetchColumn();

        $missingPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $duplicateUuids = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_patients WHERE type = 'vital_sign'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        $duplicateSources = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT source_id FROM encounter_patients WHERE type = 'vital_sign'
                GROUP BY source_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        $byVital = $this->db->query(
            "SELECT vs.vital_id, COALESCE(v.vital_name, CONCAT('vital_', vs.vital_id)) AS vital_name, COUNT(*) AS count
             FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             LEFT JOIN vital v ON v.vital_id = vs.vital_id
             WHERE ep.type = 'vital_sign' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND vs.vital_id NOT IN (8, 9)
             GROUP BY vs.vital_id, v.vital_name
             ORDER BY count DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total_vital_records'            => $total,
            'uploaded'                       => $uploaded,
            'pending_eligible'               => $pendingEligible,
            'excluded_case_vital_id_9'       => $excludedCase,
            'excluded_zone_vital_id_8'       => $excludedZone,
            'excluded_invalid_value'         => $excludedInvalidValue,
            'excluded_unmapped_vital_id'     => $excludedUnmapped,
            'excluded_missing_visit'         => $missingVisit,
            'excluded_missing_transfer'      => $missingTransfer,
            'excluded_patient_not_registered' => $missingPatient,
            'duplicate_uuids'                => $duplicateUuids,
            'duplicate_source_rows'          => $duplicateSources,
            'pending_by_vital_id'            => $byVital,
            'loinc_exclusions'               => RhieVitalSignLoincMapper::exclusionReport(),
            'loinc_mappings'                 => RhieVitalSignLoincMapper::supportedMappings(),
        ];
    }

    private function baseSelectSql(): string
    {
        return "SELECT
                    ep.encount_id,
                    ep.client_id,
                    ep.date AS visit_date,
                    ep.source_id,
                    ep.rhie_status,
                    vs.vital_id,
                    vs.value AS vital_value,
                    COALESCE(v.vital_name, CONCAT('vital_', vs.vital_id)) AS vital_name,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    te.encount_id AS transfer_encount_id,
                    te.rhie_status AS transfer_rhie_status,
                    p.beneficiary AS patient_name,
                    vs.created_at AS order_time,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id
                FROM encounter_patients ep
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN encounter_main te
                    ON te.client_id = ep.client_id AND te.date = ep.date
                   AND te.type = 'E_TRANSFER' AND te.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN vital_sign vs
                    ON vs.vital_sign_id = ep.source_id AND ep.source_table = 'vital_sign'
                LEFT JOIN vital v ON v.vital_id = vs.vital_id
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id AND c.date = ep.date AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = ep.client_id
                LEFT JOIN users u ON u.id = vs.user_id";
    }
}
