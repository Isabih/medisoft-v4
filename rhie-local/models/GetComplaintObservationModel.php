<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 5 — Complaint Observation read model.
 *
 * Every row requires:
 * - Referred patient (EXISTS referral)
 * - Patient registered on HIE (upid_patients.status = 2)
 * - Parent VISIT_ENCOUNTER uploaded (rhie_status = 1)
 * - Parent E_TRANSFER uploaded (rhie_status = 1) — referred workflow
 * - Complaint pending (encounter_patients.rhie_status = 2)
 */
final class GetComplaintObservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingComplaints(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'complaint'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND pl.plainte IS NOT NULL
                  AND TRIM(pl.plainte) != ''
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                ORDER BY ep.date ASC, ep.client_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getComplaintByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'complaint'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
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
                    ON ve.client_id = ep.client_id
                   AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN encounter_main te
                    ON te.client_id = ep.client_id
                   AND te.date = ep.date
                   AND te.type = 'E_TRANSFER'
                   AND te.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
                INNER JOIN plaintes pl ON pl.id = vs.value
                WHERE ep.type = 'complaint'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND TRIM(pl.plainte) != ''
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
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'complaint'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients WHERE type = 'complaint' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pending = $this->countPending();

        $missingVisit = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main ve
               ON ve.client_id = ep.client_id AND ve.date = ep.date
              AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'complaint' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND ve.encount_id IS NULL"
        )->fetchColumn();

        $missingTransfer = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN encounter_main te
               ON te.client_id = ep.client_id AND te.date = ep.date
              AND te.type = 'E_TRANSFER' AND te.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ep.type = 'complaint' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND te.encount_id IS NULL"
        )->fetchColumn();

        $missingPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             LEFT JOIN upid_patients up ON up.patient_id = ep.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ep.type = 'complaint' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $emptyText = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_patients ep
             INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
             LEFT JOIN plaintes pl ON pl.id = vs.value
             WHERE ep.type = 'complaint' AND ep.rhie_status = " . RhieStatus::PENDING . "
             AND (pl.plainte IS NULL OR TRIM(pl.plainte) = '')"
        )->fetchColumn();

        $duplicateUuids = (int) $this->db->query(
            "SELECT COUNT(*) FROM (
                SELECT encount_id FROM encounter_patients WHERE type = 'complaint'
                GROUP BY encount_id HAVING COUNT(*) > 1
            ) dup"
        )->fetchColumn();

        return [
            'total_complaints'           => $total,
            'uploaded'                   => $uploaded,
            'pending_eligible'           => $pending,
            'excluded_missing_visit'     => $missingVisit,
            'excluded_missing_transfer'  => $missingTransfer,
            'excluded_patient_not_registered' => $missingPatient,
            'excluded_empty_complaint_text' => $emptyText,
            'duplicate_uuids'            => $duplicateUuids,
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
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    te.encount_id AS transfer_encount_id,
                    te.rhie_status AS transfer_rhie_status,
                    p.beneficiary AS patient_name,
                    pl.plainte AS complaint_text,
                    vs.created_at AS order_time,
                    c.time AS visit_time,
                    COALESCE(u.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id
                FROM encounter_patients ep
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id
                   AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN encounter_main te
                    ON te.client_id = ep.client_id
                   AND te.date = ep.date
                   AND te.type = 'E_TRANSFER'
                   AND te.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN vital_sign vs
                    ON vs.vital_sign_id = ep.source_id
                   AND ep.source_table = 'vital_sign'
                INNER JOIN plaintes pl ON pl.id = vs.value
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id
                   AND c.date = ep.date
                   AND c.deleted = 0
                INNER JOIN patients p ON p.patient_id = ep.client_id
                LEFT JOIN users u ON u.id = vs.user_id";
    }
}
