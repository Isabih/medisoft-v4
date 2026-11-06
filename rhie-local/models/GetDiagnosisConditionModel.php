<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieDiagnosisIcd11Mapper.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 7 — Diagnosis Condition read model.
 */
final class GetDiagnosisConditionModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingDiagnoses(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'diagnostic'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND dc.reference_reason IS NULL
                  AND d.english IS NOT NULL
                  AND TRIM(d.english) != ''
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                ORDER BY ep.date ASC, ep.client_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_filter($rows, static fn ($row) => RhieDiagnosisIcd11Mapper::map(
            (int) ($row['diag_id'] ?? 0),
            (string) ($row['diagnosis_text'] ?? '')
        ) !== null));
    }

    public function getDiagnosisByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'diagnostic'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        if (RhieDiagnosisIcd11Mapper::map((int) $row['diag_id'], (string) $row['diagnosis_text']) === null) {
            return null;
        }

        return $row;
    }

    public function countPending(): int
    {
        return count($this->getPendingDiagnoses(0));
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
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'diagnostic'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'diagnostic' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pendingEligible = $this->countPending();

        $invalidDbCode = 0;
        if ($this->columnExists('diags', 'code')) {
            $invalidDbCode = (int) $this->db->query(
                "SELECT COUNT(*) FROM encounter_patients ep
                 INNER JOIN diag_client dc ON dc.id = ep.source_id
                 INNER JOIN diags d ON d.id = dc.diag_id
                 WHERE ep.type = 'diagnostic' AND ep.rhie_status = " . RhieStatus::PENDING . "
                 AND (d.code IS NULL OR TRIM(d.code) = '' OR d.code = 'NUM-00')"
            )->fetchColumn();
        }

        $unmapped = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN diag_client dc ON dc.id = ep.source_id
             WHERE ep.type = 'diagnostic' AND ep.rhie_status = " . RhieStatus::PENDING
        )->fetchColumn() - $pendingEligible;

        $missingVisit = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main ve ON ve.client_id = ep.client_id AND ve.date = ep.date
              AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'diagnostic' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND ve.encount_id IS NULL"
        )->fetchColumn();

        $missingTransfer = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main te ON te.client_id = ep.client_id AND te.date = ep.date
              AND te.type IN ('FULL_E_TRANSFER', 'E_TRANSFER') AND te.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'diagnostic' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND te.encount_id IS NULL"
        )->fetchColumn();

        $missingPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ep.type = 'diagnostic' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $duplicateUuids = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_patients WHERE type = 'diagnostic'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        $duplicateSources = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT source_id FROM encounter_patients WHERE type = 'diagnostic'
                GROUP BY source_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        return [
            'total_diagnoses'                => $total,
            'uploaded'                       => $uploaded,
            'pending_eligible'               => $pendingEligible,
            'excluded_invalid_db_code'       => $invalidDbCode,
            'excluded_unmapped_diag_id'      => max(0, $unmapped),
            'excluded_missing_visit'         => $missingVisit,
            'excluded_missing_transfer'      => $missingTransfer,
            'excluded_patient_not_registered' => $missingPatient,
            'duplicate_uuids'                => $duplicateUuids,
            'duplicate_source_rows'          => $duplicateSources,
            'icd11_mappings'                 => RhieDiagnosisIcd11Mapper::supportedMappings(),
        ];
    }

    private function columnExists(string $table, string $column): bool
    {
        static $cache = [];
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
        );
        $stmt->execute([$table, $column]);
        $cache[$key] = (int) $stmt->fetchColumn() > 0;

        return $cache[$key];
    }

    private function baseSelectSql(): string
    {
        // Older Medisoft diags tables have english/french only — no code column.
        // ICD-11 mapping uses diag_id + english via RhieDiagnosisIcd11Mapper.
        $dbCodeSelect = $this->columnExists('diags', 'code')
            ? 'd.code AS db_code'
            : 'NULL AS db_code';

        $deletedFilter = $this->columnExists('clientts', 'deleted')
            ? 'AND c.deleted = 0'
            : '';

        return "SELECT
                    ep.encount_id,
                    ep.client_id,
                    ep.date AS visit_date,
                    ep.source_id,
                    ep.rhie_status,
                    dc.diag_id,
                    {$dbCodeSelect},
                    d.english AS diagnosis_text,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    te.encount_id AS transfer_encount_id,
                    te.rhie_status AS transfer_rhie_status,
                    p.beneficiary AS patient_name,
                    dc.time AS order_time,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id
                FROM encounter_patients ep
                INNER JOIN diag_client dc ON dc.id = ep.source_id AND ep.source_table = 'diag_client'
                INNER JOIN diags d ON d.id = dc.diag_id
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN encounter_main te
                    ON te.client_id = ep.client_id AND te.date = ep.date
                   AND te.type IN ('FULL_E_TRANSFER', 'E_TRANSFER')
                   AND te.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id AND c.date = ep.date {$deletedFilter}
                INNER JOIN patients p ON p.patient_id = ep.client_id
                LEFT JOIN users u ON u.id = dc.user";
    }
}
