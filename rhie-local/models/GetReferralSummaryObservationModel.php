<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Referral Clinical Summary read model — lean SQL, fields consumed by summary payload only.
 *
 * Uses encounter_patients.type = 'referral' (staged UUID).
 * Links to Visit Encounter only (not Transfer Encounter).
 */
final class GetReferralSummaryObservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingSummaries(int $limit = 0): array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.type = 'referral'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND r.referral_reason_id IS NOT NULL
                  AND TRIM(r.referral_reason_id) != ''
                  " . RhieProcessingBaseline::onOrAfter('ep.date') . "
                ORDER BY ep.date ASC, ep.client_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSummaryByEncountId(string $encountId): ?array
    {
        $sql = $this->baseSelectSql() . "
                WHERE ep.encount_id = :encount_id
                  AND ep.type = 'referral'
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
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN referral r
                    ON r.id = ep.source_id
                   AND r.client_id = ep.client_id
                   AND r.deleted = 0
                WHERE ep.type = 'referral'
                  AND ep.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ep.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND r.referral_reason_id IS NOT NULL
                  AND TRIM(r.referral_reason_id) != ''
                  " . RhieReferralScope::andReferralDateOnOrAfter('r.referral_date') . "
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

    private function baseSelectSql(): string
    {
        return "SELECT
                    ep.encount_id,
                    ep.client_id,
                    ep.date AS visit_date,
                    ep.source_id,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status,
                    p.beneficiary AS patient_name,
                    c.time AS visit_time,
                    r.referral_reason_id,
                    rr.name AS referral_reason,
                    r.referral_type,
                    CASE r.referral_type
                        WHEN 1 THEN 'Emergency'
                        WHEN 2 THEN 'Non-Emergency'
                        WHEN 3 THEN 'Follow-Up'
                        ELSE NULL
                    END AS referral_type_display,
                    r.referral_date,
                    r.ambulance_call_time,
                    r.departure_time,
                    r.receiving_clinician_name,
                    r.receiving_clinician_contact,
                    r.receiving_clinician_title,
                    CASE r.receiving_clinician_title
                        WHEN 1 THEN 'Doctor'
                        WHEN 2 THEN 'Nurse'
                        WHEN 3 THEN 'Paramedic'
                        WHEN 4 THEN 'Other'
                        ELSE NULL
                    END AS receiving_clinician_title_label,
                    r.insurance_type,
                    i.insurance AS insurance_name,
                    r.service_type,
                    CASE r.service_type
                        WHEN 1 THEN 'Inpatient'
                        WHEN 2 THEN 'Outpatient'
                        WHEN 3 THEN 'Emergency'
                        ELSE NULL
                    END AS care_setting_display,
                    svc.service AS service_name,
                    r.caregiver_contact,
                    rh.name AS destination_hospital,
                    rh.ref_fosaid AS destination_hospital_fosaid,
                    ad.hc AS origin_facility_name,
                    COALESCE(caregiver.fullname, 'System') AS caregiver_name,
                    COALESCE(caregiver.fullname, 'System') AS practitioner_name,
                    'MS-PRAC-0025-001' AS practitioner_id
                FROM encounter_patients ep
                INNER JOIN encounter_main ve
                    ON ve.client_id = ep.client_id
                   AND ve.date = ep.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ep.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                INNER JOIN referral r
                    ON r.id = ep.source_id
                   AND r.client_id = ep.client_id
                   AND r.deleted = 0
                   " . RhieReferralScope::andReferralDateOnOrAfter('r.referral_date') . "
                INNER JOIN reference_reasons rr
                    ON rr.id = r.referral_reason_id
                INNER JOIN reference_hospital rh
                    ON rh.id = r.reference_hospital_id
                INNER JOIN clientts c
                    ON c.client_id = ep.client_id
                   AND c.date = ep.date
                   AND c.deleted = 0
                LEFT JOIN services svc ON svc.id = c.service_id
                INNER JOIN patients p
                    ON p.patient_id = ep.client_id
                LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                LEFT JOIN insurances i ON i.id = ip.insu_id
                LEFT JOIN users caregiver
                    ON caregiver.id = r.caregiver_id
                LEFT JOIN address ad
                    ON ad.address_id = 1";
    }
}
