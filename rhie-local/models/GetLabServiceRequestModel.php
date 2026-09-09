<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieTransferParent.php';
require_once __DIR__ . '/../lib/RhieLaboratoryActMapper.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 8 — Laboratory ServiceRequest read model.
 *
 * Requires parent FULL_E_TRANSFER or legacy E_TRANSFER uploaded.
 */
final class GetLabServiceRequestModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingRequests(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'lab_request'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND o.deleted = 0
                  AND o.type = 'laboratoire'
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                " . RhieSyncPriority::sqlOrderByDate('ep.date', 'ep.client_id ASC');

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_filter($rows, static fn ($row) => RhieLaboratoryActMapper::map(
            (int) ($row['act_id'] ?? 0),
            (string) ($row['act_name'] ?? '')
        ) !== null));
    }

    public function getRequestByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'lab_request'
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

        if (RhieLaboratoryActMapper::map((int) $row['act_id'], (string) $row['act_name']) === null) {
            return null;
        }

        return $row;
    }

    public function countPending(): int
    {
        return count($this->getPendingRequests(0));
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
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'lab_request'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'lab_request' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pendingEligible = $this->countPending();

        $invalidDbCode = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN orders o ON o.order_id = ep.source_id
             INNER JOIN acts a ON a.act_id = o.item
             WHERE ep.type = 'lab_request' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND (a.code IS NULL OR TRIM(a.code) = '' OR a.code = '0')"
        )->fetchColumn();

        $unmapped = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN orders o ON o.order_id = ep.source_id
             WHERE ep.type = 'lab_request' AND ep.rhie_status = " . RhieStatus::PENDING
        )->fetchColumn() - $pendingEligible;

        return [
            'total_lab_requests'         => $total,
            'uploaded'                   => $uploaded,
            'pending_eligible'           => $pendingEligible,
            'excluded_invalid_db_code'   => $invalidDbCode,
            'excluded_unmapped_act_id'   => max(0, $unmapped),
            'excluded_missing_visit'     => $this->countMissingParent('lab_request', 'VISIT_ENCOUNTER'),
            'excluded_missing_transfer'  => $this->countMissingTransfer('lab_request'),
            'excluded_patient_not_registered' => $this->countMissingPatient('lab_request'),
            'duplicate_uuids'            => $this->countDuplicateUuids('lab_request'),
            'duplicate_source_rows'      => $this->countDuplicateSources('lab_request'),
            'act_mappings'               => RhieLaboratoryActMapper::supportedMappings(),
        ];
    }

    private function baseSelectSql(): string
    {
        return "SELECT
                    ep.encount_id,
                    ep.client_id,
                    ep.date AS visit_date,
                    ep.source_id AS order_id,
                    ep.rhie_status,
                    o.item AS act_id,
                    a.act AS act_name,
                    a.code AS db_code,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    te.encount_id AS transfer_encount_id,
                    te.rhie_status AS transfer_rhie_status,
                    p.beneficiary AS patient_name,
                    o.time AS order_time,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id,
                    ad.hc AS facility_name,
                    ad.fosaid AS location_id
                FROM encounter_patients ep
                INNER JOIN orders o ON o.order_id = ep.source_id AND ep.source_table = 'orders'
                INNER JOIN acts a ON a.act_id = o.item
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                " . RhieTransferParent::joinUploaded('ep.client_id', 'ep.date', 'te') . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id AND c.date = ep.date AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = ep.client_id
                LEFT JOIN users u ON u.id = o.user
                LEFT JOIN address ad ON ad.address_id = 1";
    }

    private function countMissingParent(string $type, string $mainType): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main em ON em.client_id = ep.client_id AND em.date = ep.date
              AND em.type = '{$mainType}' AND em.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = '{$type}' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND em.encount_id IS NULL"
        )->fetchColumn();
    }

    private function countMissingTransfer(string $type): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             WHERE ep.type = '{$type}' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND NOT " . RhieTransferParent::existsUploaded('ep.client_id', 'ep.date')
        )->fetchColumn();
    }

    private function countMissingPatient(string $type): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ep.type = '{$type}' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();
    }

    private function countDuplicateUuids(string $type): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_patients WHERE type = '{$type}'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();
    }

    private function countDuplicateSources(string $type): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT source_id FROM encounter_patients WHERE type = '{$type}'
                GROUP BY source_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();
    }
}
