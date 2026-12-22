<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 3 — Visit Encounter read model.
 *
 * Every selected row requires:
 * - INNER JOIN referral (referred patient)
 * - upid_patients.status = 2 (patient registered on HIE)
 * - encounter_main.rhie_status = 2 (pending upload)
 */
final class GetVisitEncounterModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getPdo(): PDO
    {
        return $this->db;
    }

    /**
     * Pending visit encounters eligible for upload.
     * Transfer-linked / hot visits are uploaded first so FULL_E_TRANSFER is not blocked
     * behind a large historical backlog.
     *
     * @return list<array<string, mixed>>
     */
    public function getPendingVisits(int $limit = 0, bool $hotOnly = false): array
    {
        $sql = "SELECT
                    em.encount_id,
                    em.client_id,
                    em.date AS visit_date,
                    em.upid,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    p.beneficiary AS patient_name,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id,
                    ad.hc AS facility_name,
                    ad.fosaid AS location_id,
                    em.rhie_status
                FROM encounter_main em
                INNER JOIN upid_patients up
                    ON up.patient_id = em.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN clientts c
                    ON c.client_id = em.client_id
                   AND c.date = em.date
                   AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = em.client_id
                LEFT JOIN users u ON u.id = c.user_id
                LEFT JOIN address ad ON ad.address_id = 1
                WHERE em.type = 'VISIT_ENCOUNTER'
                  AND em.rhie_status IN (" . RhieStatus::PENDING . ', ' . RhieStatus::ERROR . ")
                  AND " . RhieReferralScope::existsReferral('em.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('em.date') . "
                  " . ($hotOnly ? RhieSyncPriority::sqlHotDateFilter('em.date') : '') . "
                " . RhieSyncPriority::sqlOrderByTransferLinkedVisit(
                    'em.client_id',
                    'em.date',
                    'em.rhie_status',
                    RhieStatus::PENDING,
                    RhieStatus::ERROR,
                    'em.client_id ASC'
                );

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }


    public function countPendingBlockingTransfers(?string $onOrAfterDate = null): int
    {
        $dateFilter = '';
        if ($onOrAfterDate !== null && $onOrAfterDate !== '') {
            $safe = preg_replace('/[^0-9\-]/', '', $onOrAfterDate) ?: '';
            if ($safe !== '') {
                $dateFilter = " AND em.date >= '" . str_replace("'", "''", $safe) . "'";
            }
        }
        $sql = "SELECT COUNT(*)
                FROM encounter_main em
                INNER JOIN upid_patients up
                    ON up.patient_id = em.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE em.type = 'VISIT_ENCOUNTER'
                  AND em.rhie_status IN (" . RhieStatus::PENDING . ', ' . RhieStatus::ERROR . ")
                  AND " . RhieReferralScope::existsReferral('em.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('em.date') . "
                  {$dateFilter}
                  AND (
                    EXISTS (
                      SELECT 1 FROM referral rh
                      WHERE rh.client_id = em.client_id
                        AND rh.deleted = 0
                        AND DATE(rh.referral_date) = em.date
                    )
                    OR EXISTS (
                      SELECT 1 FROM encounter_main ft
                      WHERE ft.client_id = em.client_id
                        AND ft.date = em.date
                        AND ft.type = 'FULL_E_TRANSFER'
                    )
                  )";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getVisitByEncountId(string $encountId): ?array
    {
        $sql = "SELECT
                    em.encount_id,
                    em.client_id,
                    em.date AS visit_date,
                    em.upid,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    p.beneficiary AS patient_name,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id,
                    ad.hc AS facility_name,
                    ad.fosaid AS location_id,
                    em.rhie_status
                FROM encounter_main em
                INNER JOIN upid_patients up
                    ON up.patient_id = em.client_id
                   AND up.upid NOT LIKE 'UP%'
                   AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                INNER JOIN clientts c
                    ON c.client_id = em.client_id
                   AND c.date = em.date
                   AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = em.client_id
                LEFT JOIN users u ON u.id = c.user_id
                LEFT JOIN address ad ON ad.address_id = 1
                WHERE em.encount_id = :encount_id
                  AND em.type = 'VISIT_ENCOUNTER'
                  AND em.rhie_status IN (" . RhieStatus::PENDING . ', ' . RhieStatus::ERROR . ")
                  AND " . RhieReferralScope::existsReferral('em.client_id') . "
                  " . RhieProcessingBaseline::onOrAfter('em.date') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function countPending(): int
    {
        $sql = "SELECT COUNT(*)
                FROM encounter_main em
                INNER JOIN upid_patients up
                    ON up.patient_id = em.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE em.type = 'VISIT_ENCOUNTER'
                  AND em.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('em.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('em.date');

        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getEncountIdByClientAndDate(int $clientId, string $date): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT encount_id FROM encounter_main
             WHERE client_id = :client_id AND date = :date AND type = 'VISIT_ENCOUNTER'
             LIMIT 1"
        );
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (string) $id;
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
     * Selection audit for Phase 3 validation reporting.
     *
     * @return array<string, mixed>
     */
    public function getSelectionAudit(): array
    {
        $totalVisits = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'VISIT_ENCOUNTER'"
        )->fetchColumn();

        $selected = $this->countPending();

        $excludedNoPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main em
             LEFT JOIN upid_patients up ON up.patient_id = em.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE em.type = 'VISIT_ENCOUNTER' AND em.rhie_status = " . RhieStatus::PENDING . "
             AND " . RhieReferralScope::existsReferral('em.client_id') . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $excludedNonReferred = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main em
             LEFT JOIN referral r ON " . RhieReferralScope::onReferral('em.client_id') . "
             WHERE em.type = 'VISIT_ENCOUNTER' AND em.rhie_status = " . RhieStatus::PENDING . "
             AND r.id IS NULL"
        )->fetchColumn();

        return [
            'total_visit_encounters' => $totalVisits,
            'selected_pending'       => $selected,
            'excluded_patient_not_registered' => $excludedNoPatient,
            'excluded_non_referred'  => $excludedNonReferred,
        ];
    }
}
