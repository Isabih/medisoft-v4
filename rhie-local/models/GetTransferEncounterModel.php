<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 4 — Transfer Encounter read model.
 *
 * Every row requires:
 * - Referred patient (EXISTS referral)
 * - Patient registered on HIE (upid_patients.status = 2)
 * - Parent VISIT_ENCOUNTER uploaded (rhie_status = 1)
 * - E_TRANSFER pending (rhie_status = 2)
 */
final class GetTransferEncounterModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingTransfers(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE et.type = 'E_TRANSFER'
                  AND et.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('et.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('et.date') . "
                ORDER BY et.date ASC, et.client_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTransferByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE et.encount_id = :encount_id
                  AND et.type = 'E_TRANSFER'
                  AND et.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('et.client_id') . "
                  " . RhieProcessingBaseline::onOrAfter('et.date') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function countPending(): int
    {
        $sql = "SELECT COUNT(*)
                FROM encounter_main et
                INNER JOIN encounter_main ve
                    ON ve.client_id = et.client_id
                   AND ve.date = et.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = et.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE et.type = 'E_TRANSFER'
                  AND et.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('et.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('et.date');

        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getRhieStatus(string $encountId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT rhie_status FROM encounter_main WHERE encount_id = :id LIMIT 1'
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
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'E_TRANSFER'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'E_TRANSFER' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pending = $this->countPending();

        $missingVisit = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main et
             LEFT JOIN encounter_main ve
               ON ve.client_id = et.client_id AND ve.date = et.date
              AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE et.type = 'E_TRANSFER' AND et.rhie_status = " . RhieStatus::PENDING . "
             AND ve.encount_id IS NULL"
        )->fetchColumn();

        $missingPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main et
             LEFT JOIN upid_patients up ON up.patient_id = et.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE et.type = 'E_TRANSFER' AND et.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $missingReferral = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main et
             WHERE et.type = 'E_TRANSFER' AND et.rhie_status = " . RhieStatus::PENDING . "
             AND NOT " . RhieReferralScope::existsReferral('et.client_id')
        )->fetchColumn();

        $duplicateUuids = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_main WHERE type = 'E_TRANSFER'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        return [
            'total_transfers'              => $total,
            'uploaded'                     => $uploaded,
            'pending_eligible'             => $pending,
            'excluded_missing_visit'       => $missingVisit,
            'excluded_patient_not_registered' => $missingPatient,
            'excluded_non_referred'        => $missingReferral,
            'duplicate_uuids'              => $duplicateUuids,
        ];
    }

    public function getEncountIdByClientAndDate(int $clientId, string $date): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT encount_id FROM encounter_main
             WHERE client_id = :client_id AND date = :date AND type = 'E_TRANSFER'
             LIMIT 1"
        );
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (string) $id;
    }

    private function baseSelectSql(): string
    {
        return "SELECT
                    et.encount_id,
                    et.client_id,
                    et.date AS visit_date,
                    et.upid,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS parent_visit_id,
                    ve.rhie_status AS visit_rhie_status,
                    p.beneficiary AS patient_name,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id,
                    ad.hc AS origin_facility_name,
                    ad.fosaid AS origin_location_id,
                    rh.name AS destination_facility_name,
                    rh.ref_fosaid AS destination_location_fosaid,
                    CAST(rh.id AS CHAR) AS destination_location_id,
                    r.id AS referral_id,
                    et.rhie_status
                FROM encounter_main et
                INNER JOIN encounter_main ve
                    ON ve.client_id = et.client_id
                   AND ve.date = et.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = et.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN clientts c
                    ON c.client_id = et.client_id
                   AND c.date = et.date
                   AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = et.client_id
                INNER JOIN (
                    SELECT client_id, MAX(id) AS referral_id
                    FROM referral
                    WHERE deleted = 0
                    " . RhieReferralScope::andReferralDateOnOrAfter('referral_date') . "
                    GROUP BY client_id
                ) rpick ON rpick.client_id = et.client_id
                INNER JOIN referral r ON r.id = rpick.referral_id
                INNER JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                LEFT JOIN users u ON u.id = c.user_id
                LEFT JOIN address ad ON ad.address_id = 1";
    }
}
