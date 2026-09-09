<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieTransferParent.php';
require_once __DIR__ . '/../lib/RhieMedicationSnomedMapper.php';
require_once __DIR__ . '/../lib/RhiePosologyParser.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 9 — Medication read model.
 *
 * Requires parent FULL_E_TRANSFER or legacy E_TRANSFER uploaded.
 *
 * 2026-08-26 — La Paix: select patient sex/DOB/phone for RHIE
 * MedicationRequest patient-demographics extension.
 */
final class GetMedicationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingMedications(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'MEDICINE_ENCOUNTER'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND o.deleted = 0
                  AND o.type = 'med'
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                " . RhieSyncPriority::sqlOrderByDate('ep.date', 'ep.client_id ASC');

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_filter($rows, static fn ($row) => self::isEligible($row)));
    }

    public function getMedicationByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'MEDICINE_ENCOUNTER'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false || !self::isEligible($row)) {
            return null;
        }

        return $row;
    }

    public function countPending(): int
    {
        return count($this->getPendingMedications(0));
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
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'MEDICINE_ENCOUNTER'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'MEDICINE_ENCOUNTER' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pendingEligible = $this->countPending();

        $missingPosologie = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN orders o ON o.order_id = ep.source_id
             LEFT JOIN posologies p ON p.order_id = o.order_id
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND (p.posologie IS NULL OR TRIM(p.posologie) = '')"
        )->fetchColumn();

        $unmapped = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN orders o ON o.order_id = ep.source_id
             INNER JOIN products pr ON pr.prod_id = o.item
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING
        )->fetchColumn() - $pendingEligible - $missingPosologie;

        $requiresAdmin = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN orders o ON o.order_id = ep.source_id
             INNER JOIN products pr ON pr.prod_id = o.item
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND pr.full_desc LIKE '%inject%'"
        )->fetchColumn();

        return [
            'total_medications'              => $total,
            'uploaded'                       => $uploaded,
            'pending_eligible'               => $pendingEligible,
            'requires_administration'        => $requiresAdmin,
            'request_only'                   => max(0, $pendingEligible - $requiresAdmin),
            'excluded_missing_posologie'     => $missingPosologie,
            'excluded_unmapped_prod_id'      => max(0, $unmapped),
            'excluded_missing_visit'         => $this->countMissingParent('VISIT_ENCOUNTER'),
            'excluded_missing_transfer'      => $this->countMissingTransfer(),
            'excluded_patient_not_registered' => $this->countMissingPatient(),
            'duplicate_uuids'                => $this->countDuplicateUuids(),
            'duplicate_source_rows'          => $this->countDuplicateSources(),
            'snomed_mappings'                => RhieMedicationSnomedMapper::supportedMappings(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function isEligible(array $row): bool
    {
        if (!RhiePosologyParser::isValidPosologie((string) ($row['posologie'] ?? ''))) {
            return false;
        }

        return RhieMedicationSnomedMapper::map(
            (int) ($row['prod_id'] ?? 0),
            (string) ($row['product_name'] ?? '')
        ) !== null;
    }

    private function baseSelectSql(): string
    {
        return "SELECT
                    ep.encount_id,
                    ep.client_id,
                    ep.date AS visit_date,
                    ep.source_id AS order_id,
                    ep.rhie_status,
                    o.item AS prod_id,
                    pr.full_desc AS product_name,
                    pr.code AS npc_code,
                    o.quantity,
                    p.posologie,
                    p.duration AS duration_days,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    te.encount_id AS transfer_encount_id,
                    te.rhie_status AS transfer_rhie_status,
                    pt.beneficiary AS patient_name,
                    pt.sex AS patient_gender,
                    pt.age AS patient_dob,
                    pt.tel AS patient_phone,
                    o.time AS order_time,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id,
                    ad.hc AS facility_name,
                    ad.fosaid AS location_id
                FROM encounter_patients ep
                INNER JOIN orders o ON o.order_id = ep.source_id AND ep.source_table = 'orders'
                INNER JOIN products pr ON pr.prod_id = o.item
                LEFT JOIN posologies p ON p.order_id = o.order_id
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                " . RhieTransferParent::joinUploaded('ep.client_id', 'ep.date', 'te') . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id AND c.date = ep.date AND c.deleted = 0
                INNER JOIN patients pt ON pt.patient_id = ep.client_id
                LEFT JOIN users u ON u.id = o.user
                LEFT JOIN address ad ON ad.address_id = 1";
    }

    private function countMissingParent(string $mainType): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main em ON em.client_id = ep.client_id AND em.date = ep.date
              AND em.type = '{$mainType}' AND em.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND em.encount_id IS NULL"
        )->fetchColumn();
    }

    private function countMissingTransfer(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND NOT " . RhieTransferParent::existsUploaded('ep.client_id', 'ep.date')
        )->fetchColumn();
    }

    private function countMissingPatient(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ep.type = 'MEDICINE_ENCOUNTER' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();
    }

    private function countDuplicateUuids(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_patients WHERE type = 'MEDICINE_ENCOUNTER'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();
    }

    private function countDuplicateSources(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT source_id FROM encounter_patients WHERE type = 'MEDICINE_ENCOUNTER'
                GROUP BY source_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();
    }
}
