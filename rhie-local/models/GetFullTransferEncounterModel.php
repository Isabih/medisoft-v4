<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieVitalSignLoincMapper.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Phase 10 — FULL_E_TRANSFER read model with split section queries.
 */
final class GetFullTransferEncounterModel
{
    private PDO $db;

    /** @var list<int> */
    // 2 height, 3 weight, 5 RR, 8/27 MUAC, 11 SBP, 12 DBP, 20 SpO2, 29 T, 30 Pulse
    private const VITAL_IDS = [2, 3, 5, 8, 11, 12, 20, 27, 29, 30];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Pending, error, or dirty FULL_E_TRANSFER rows ready for create/update sync.
     *
     * @return list<array<string, mixed>>
     */
    public function getPendingFullTransfers(int $limit = 0, ?string $onOrAfterDate = null): array
    {
        $dirtyClause = $this->hasSyncColumn('rhie_needs_resync')
            ? ' OR ft.rhie_needs_resync = 1'
            : '';

        $dateFloor = '';
        if ($onOrAfterDate !== null && $onOrAfterDate !== '') {
            $safe = preg_replace('/[^0-9\-]/', '', $onOrAfterDate) ?: '';
            if ($safe !== '') {
                $dateFloor = " AND ft.date >= '" . $safe . "'";
            }
        }

        $sql = "SELECT ft.encount_id
                FROM encounter_main ft
                INNER JOIN encounter_main ve
                    ON ve.client_id = ft.client_id
                   AND ve.date = ft.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ft.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE ft.type = 'FULL_E_TRANSFER'
                  AND (
                        ft.rhie_status = " . RhieStatus::PENDING . "
                     OR ft.rhie_status = " . RhieStatus::ERROR . "
                     {$dirtyClause}
                  )
                  AND " . RhieReferralScope::existsReferral('ft.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('ft.date') . "
                  {$dateFloor}
                " . RhieSyncPriority::sqlOrderByStatusThenDate(
                    'ft.rhie_status',
                    RhieStatus::PENDING,
                    RhieStatus::ERROR,
                    'ft.date',
                    'ft.client_id ASC'
                );

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $ids = $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        $rows = [];
        foreach ($ids as $id) {
            $aggregate = $this->getAggregateByEncountId((string) $id);
            if ($aggregate !== null) {
                $rows[] = $aggregate;
            }
        }

        return $rows;
    }

    /**
     * Ready-to-upload pending/error FULL_E_TRANSFER count (visit + UPID gates applied).
     */
    public function countPendingReady(?string $onOrAfterDate = null): int
    {
        $dateFloor = '';
        if ($onOrAfterDate !== null && $onOrAfterDate !== '') {
            $safe = preg_replace('/[^0-9\-]/', '', $onOrAfterDate) ?: '';
            if ($safe !== '') {
                $dateFloor = " AND ft.date >= '" . $safe . "'";
            }
        }

        $sql = "SELECT COUNT(*)
                FROM encounter_main ft
                INNER JOIN encounter_main ve
                    ON ve.client_id = ft.client_id
                   AND ve.date = ft.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ft.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE ft.type = 'FULL_E_TRANSFER'
                  AND ft.rhie_status IN (" . RhieStatus::PENDING . ', ' . RhieStatus::ERROR . ')
                  AND ' . RhieReferralScope::existsReferral('ft.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('ft.date') . "
                  {$dateFloor}";

        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getEncountIdByClientAndDate(int $clientId, string $date): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT encount_id FROM encounter_main
             WHERE client_id = :client_id AND date = :date AND type = 'FULL_E_TRANSFER'
             LIMIT 1"
        );
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (string) $id;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAggregateByEncountId(string $encountId): ?array
    {
        $transfer = $this->getTransfer($encountId);
        if ($transfer === null) {
            return null;
        }

        $clientId = (int) $transfer['client_id'];
        $date = (string) $transfer['visit_date'];

        $visit = $this->getVisitEncounter($clientId, $date);
        if ($visit === null) {
            return null;
        }

        $referral = $this->getReferral($clientId, $date);
        $feedback = $this->getReferralFeedback($clientId, $date);
        $feedbackTreatments = $feedback !== null
            ? $this->getReferralFeedbackTreatments((int) ($feedback['id'] ?? 0))
            : [];
        $parentTransfer = null;
        if ($referral !== null && !empty($referral['parent_referral_id'])) {
            $parentTransfer = $this->getParentTransferEncounter((int) $referral['parent_referral_id']);
        }

        return array_merge($transfer, [
            'parent_visit_id'   => $visit['encount_id'],
            'visit_encounter'   => $visit,
            'patient'           => $this->getPatient($clientId),
            'practitioner'      => $this->getPractitioner($clientId, $date),
            'doctor'            => $this->getDoctorForTransfer($referral),
            'facility'          => $this->getFacility(),
            'referral'          => $referral,
            'referral_feedback' => $feedback,
            'referral_feedback_treatments' => $feedbackTreatments,
            'parent_transfer'   => $parentTransfer,
            'complaint'         => $this->getComplaint($clientId, $date),
            'vitals'            => $this->getVitals($clientId, $date),
            'laboratory'        => $this->getLaboratory($clientId, $date),
            'treatments'        => $this->getTreatments($clientId, $date),
            'diagnosis'         => $this->getDiagnosis($clientId, $date),
            'insurance'         => $this->getInsurance($clientId, $date),
            'clinical_scores'   => $this->getClinicalScores($clientId, $date),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getTransfer(string $encountId): ?array
    {
        // Any rhie_status — Preview/Upload/Resync must work on uploaded rows too.
        // Pending-queue filters stay in getPendingFullTransfers().
        $sql = "SELECT
                    ft.encount_id,
                    ft.client_id,
                    ft.date AS visit_date,
                    ft.upid,
                    up.upid AS patient_upid,
                    up.status AS upid_status,
                    c.time AS visit_time,
                    ft.rhie_status
                FROM encounter_main ft
                LEFT JOIN upid_patients up
                    ON up.patient_id = ft.client_id
                LEFT JOIN clientts c
                    ON c.client_id = ft.client_id
                   AND c.date = ft.date
                   AND c.deleted = 0
                WHERE ft.encount_id = :encount_id
                  AND ft.type = 'FULL_E_TRANSFER'
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':encount_id' => $encountId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPatient(int $clientId): ?array
    {
        $sql = "SELECT
                    up.upid,
                    p.patient_id,
                    p.beneficiary AS full_names,
                    p.beneficiary AS patient_name,
                    p.sex AS gender,
                    p.age AS birthdate,
                    p.tel AS phone,
                    p.disability,
                    up.document_number AS nida,
                    pr.province AS state,
                    d.district,
                    s.sector,
                    ce.cell,
                    v.village,
                    CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line
                FROM patients p
                INNER JOIN upid_patients up ON up.patient_id = p.patient_id
                LEFT JOIN districts_client d ON p.district = d.district_id
                LEFT JOIN provinces pr ON d.province_id = pr.province_id
                LEFT JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                LEFT JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                LEFT JOIN villages v ON v.village_id = p.village AND v.cell_id = ce.cell_id
                WHERE p.patient_id = :client_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getVisitEncounter(int $clientId, string $date): ?array
    {
        // Prefer uploaded visit; still return non-uploaded so Preview can explain blockers.
        $sql = "SELECT encount_id, rhie_status AS visit_rhie_status
                FROM encounter_main
                WHERE client_id = :client_id
                  AND date = :date
                  AND type = 'VISIT_ENCOUNTER'
                ORDER BY
                    CASE WHEN rhie_status = " . RhieStatus::UPLOADED . " THEN 0 ELSE 1 END,
                    rhie_uploaded_at DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPractitioner(int $clientId, string $date): array
    {
        $doctor = $this->getDoctorForTransfer($this->getReferral($clientId, $date));
        if ($doctor !== null) {
            return [
                'practitioner_name' => $doctor['name'] ?? 'System',
                'practitioner_id'   => ($doctor['license_number'] ?? '') !== ''
                    ? $doctor['license_number']
                    : 'MS-PRAC-0025-001',
            ];
        }

        return [
            'practitioner_name' => 'System',
            'practitioner_id'   => 'MS-PRAC-0025-001',
        ];
    }

    /**
     * Doctor-details for RHIE transfer: logged-in user (recorded_by) first, then referring caregiver.
     *
     * @param array<string, mixed>|null $referral
     * @return array<string, mixed>|null
     */
    public function getDoctorForTransfer(?array $referral): ?array
    {
        if ($referral === null) {
            return null;
        }

        $recordedBy = (int) ($referral['recorded_by'] ?? 0);
        $caregiverId = (int) ($referral['caregiver_id'] ?? 0);

        $recorded = $recordedBy > 0 ? $this->loadUserRhieProfile($recordedBy) : null;
        $caregiver = $caregiverId > 0 ? $this->loadUserRhieProfile($caregiverId) : null;

        if ($recorded !== null) {
            return $this->mergeDoctorProfiles($recorded, $caregiver);
        }

        return $caregiver;
    }

    /**
     * @param array<string, mixed>|null $referral
     * @return array<string, mixed>|null
     * @deprecated Use getDoctorForTransfer()
     */
    public function getDoctorFromReferral(?array $referral): ?array
    {
        return $this->getDoctorForTransfer($referral);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadUserRhieProfile(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $hasLicense = $this->columnExists('users', 'license_number');
        $licenseSelect = $hasLicense ? 'u.license_number' : "NULL AS license_number";
        $qualSelect = $this->columnExists('users', 'qualification_code')
            ? 'u.qualification_code' : "NULL AS qualification_code";
        $specSelect = $this->columnExists('users', 'specialty_code')
            ? 'u.specialty_code' : "NULL AS specialty_code";
        $emailSelect = $this->columnExists('users', 'email')
            ? 'u.email' : "NULL AS email";
        $genderSelect = $this->columnExists('users', 'gender')
            ? 'u.gender' : "NULL AS gender";

        $sql = "SELECT u.id, u.fullname, u.contact, u.post,
                       {$licenseSelect}, {$qualSelect}, {$specSelect},
                       {$emailSelect}, {$genderSelect}
                FROM users u WHERE u.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $qualCode = trim((string) ($row['qualification_code'] ?? ''));
        if ($qualCode === '') {
            $qualCode = self::qualificationFromPost((string) ($row['post'] ?? ''));
        }

        return [
            'id'                    => (int) $row['id'],
            'name'                  => trim((string) ($row['fullname'] ?? '')),
            'phone'                 => trim((string) ($row['contact'] ?? '')),
            'email'                 => trim((string) ($row['email'] ?? '')),
            'gender'                => trim((string) ($row['gender'] ?? '')),
            'license_number'        => trim((string) ($row['license_number'] ?? '')),
            'qualification_code'    => $qualCode,
            'qualification_display' => self::qualificationDisplay($qualCode),
            'specialty_code'        => trim((string) ($row['specialty_code'] ?? '')),
            'specialty_display'     => trim((string) ($row['specialty_code'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $primary
     * @param array<string, mixed>|null $fallback
     * @return array<string, mixed>
     */
    private function mergeDoctorProfiles(array $primary, ?array $fallback): array
    {
        if ($fallback === null) {
            return $primary;
        }

        foreach (['phone', 'license_number', 'qualification_code', 'qualification_display', 'specialty_code', 'specialty_display', 'email'] as $field) {
            if (($primary[$field] ?? '') === '' && ($fallback[$field] ?? '') !== '') {
                $primary[$field] = $fallback[$field];
            }
        }

        return $primary;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getParentTransferEncounter(int $parentReferralId): ?array
    {
        if ($parentReferralId <= 0) {
            return null;
        }

        $transferIdCol = $this->columnExists('referral', 'transfer_id')
            ? 'r.transfer_id'
            : "NULL AS transfer_id";

        $sql = "SELECT {$transferIdCol}, em.encount_id
                FROM referral r
                LEFT JOIN encounter_main em
                    ON em.client_id = r.client_id
                   AND em.date = DATE(r.referral_date)
                   AND em.type = 'FULL_E_TRANSFER'
                WHERE r.id = :id AND r.deleted = 0
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $parentReferralId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getReferralFeedbackTreatments(int $feedbackId): array
    {
        if ($feedbackId <= 0 || !$this->tableExists('referral_feedback_treatment')) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT treatment_type, description, sort_order
             FROM referral_feedback_treatment
             WHERE referral_feedback_id = :id
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([':id' => $feedbackId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private static function qualificationFromPost(string $post): string
    {
        $p = strtolower(trim($post));
        if (str_contains($p, 'doctor') || str_contains($p, 'medecin') || $p === '1') {
            return 'MD';
        }
        if (str_contains($p, 'nurse') || str_contains($p, 'infirm')) {
            return 'RN';
        }

        return '';
    }

    private static function qualificationDisplay(string $code): string
    {
        return match (strtoupper($code)) {
            'MD' => 'Doctor of Medicine',
            'RN' => 'Registered Nurse',
            default => $code,
        };
    }

    private function columnExists(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
        );
        $stmt->execute([$table, $column]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function hasSyncColumn(string $column): bool
    {
        return $this->columnExists('encounter_main', $column);
    }

    private function referralCol(string $column, string $default = 'NULL'): string
    {
        if ($this->columnExists('referral', $column)) {
            return 'r.' . $column;
        }

        return $default . ' AS ' . $column;
    }

    /**
     * Optional destination province/district for receiving-* extensions.
     */
    private function destinationGeoSelect(): string
    {
        $province = 'NULL AS destination_province';
        $district = 'NULL AS destination_district';

        if ($this->columnExists('reference_hospital', 'province')) {
            $province = 'rh.province AS destination_province';
        } elseif ($this->columnExists('provinces', 'province')
            && $this->columnExists('reference_hospital', 'province_id')) {
            $province = 'dest_pr.province AS destination_province';
        }

        if ($this->columnExists('reference_hospital', 'district')) {
            $district = 'rh.district AS destination_district';
        } elseif ($this->columnExists('districts_client', 'district')
            && $this->columnExists('reference_hospital', 'district_id')) {
            $district = 'dest_d.district AS destination_district';
        }

        return $province . ', ' . $district;
    }

    private function destinationGeoJoin(): string
    {
        $joins = '';
        if (!$this->columnExists('reference_hospital', 'province')
            && $this->columnExists('reference_hospital', 'province_id')
            && $this->columnExists('provinces', 'province')) {
            $joins .= ' LEFT JOIN provinces dest_pr ON dest_pr.province_id = rh.province_id';
        }
        if (!$this->columnExists('reference_hospital', 'district')
            && $this->columnExists('reference_hospital', 'district_id')
            && $this->columnExists('districts_client', 'district')) {
            $joins .= ' LEFT JOIN districts_client dest_d ON dest_d.district_id = rh.district_id';
        }

        return $joins;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFacility(): array
    {
        $row = $this->db->query(
            "SELECT hc AS origin_facility_name, fosaid AS origin_location_id, hospital AS hospital_name
             FROM address WHERE address_id = 1 LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        return $row ?: [
            'origin_facility_name' => 'Origin',
            'origin_location_id'   => '',
            'hospital_name'        => '',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getReferral(int $clientId, string $date): ?array
    {
        $rhieTypeExpr = $this->columnExists('referral', 'rhie_transfer_type')
            ? 'COALESCE(r.rhie_transfer_type, 2)'
            : '2';
        $transportTypeCol = $this->referralCol('transport_type');
        $ambulanceSourceCol = $this->referralCol('ambulance_source');
        $providerFacilityCol = $this->referralCol('provider_facility_id');
        $privateProviderCol = $this->referralCol('private_provider_name');
        $providerPhoneCol = $this->referralCol('provider_phone');
        $parentReferralCol = $this->referralCol('parent_referral_id');
        $transferIdCol = $this->referralCol('transfer_id');
        $qrCodeCol = $this->referralCol('qr_code');
        $transportRequiredCol = $this->referralCol('transport_required', '0');
        $ambulanceIdCol = $this->referralCol('ambulance_id');
        $vehicleRegCol = $this->referralCol('vehicle_registration');
        $transportCommentsCol = $this->referralCol('transport_comments');
        $recordedByCol = $this->referralCol('recorded_by');
        $providerJoin = $this->columnExists('referral', 'provider_facility_id')
            ? 'LEFT JOIN reference_hospital pf ON pf.id = r.provider_facility_id'
            : 'LEFT JOIN reference_hospital pf ON 1 = 0';

        $select = "SELECT
                    r.id AS referral_id,
                    r.referral_reason_id,
                    rr.name AS referral_reason,
                    r.referral_type,
                    {$rhieTypeExpr} AS rhie_transfer_type,
                    CASE {$rhieTypeExpr}
                        WHEN 1 THEN 'NORMAL_TRANSFER'
                        WHEN 2 THEN 'REFERRAL'
                        WHEN 3 THEN 'COUNTER_REFERRAL'
                        ELSE 'REFERRAL'
                    END AS rhie_transfer_type_code,
                    CASE {$rhieTypeExpr}
                        WHEN 1 THEN 'Normal Transfer'
                        WHEN 2 THEN 'Referral'
                        WHEN 3 THEN 'Counter Referral'
                        ELSE 'Referral'
                    END AS rhie_transfer_type_display,
                    {$transportTypeCol},
                    {$ambulanceSourceCol},
                    {$providerFacilityCol},
                    {$privateProviderCol},
                    {$providerPhoneCol},
                    {$parentReferralCol},
                    {$transferIdCol},
                    {$qrCodeCol},
                    {$transportRequiredCol},
                    {$ambulanceIdCol},
                    {$vehicleRegCol},
                    {$transportCommentsCol},
                    {$recordedByCol},
                    r.referral_status,
                    r.caregiver_id,
                    pf.name AS provider_facility_name,
                    pf.ref_fosaid AS provider_facility_fosaid,
                    CASE r.referral_type
                        WHEN 1 THEN 'Emergency'
                        WHEN 2 THEN 'Non-Emergency'
                        WHEN 3 THEN 'Follow-Up'
                        ELSE NULL
                    END AS referral_type_display,
                    CASE
                        WHEN r.referral_type = 1 THEN 'EMER'
                        WHEN r.referral_type = 2 THEN 'EMER'
                        ELSE 'AMB'
                    END AS encounter_class_code,
                    CASE r.referral_type
                        WHEN 1 THEN 'Emergency'
                        WHEN 2 THEN 'Non-Emergency'
                        WHEN 3 THEN 'Follow-Up'
                        ELSE NULL
                    END AS encounter_class_display,
                    CASE r.referral_type
                        WHEN 1 THEN 'emergency'
                        WHEN 2 THEN 'non-emergency'
                        WHEN 3 THEN 'follow-up'
                        ELSE NULL
                    END AS transfer_type_code,
                    CASE r.referral_type
                        WHEN 1 THEN 'Emergency'
                        WHEN 2 THEN 'Non-Emergency'
                        WHEN 3 THEN 'Follow-Up'
                        ELSE NULL
                    END AS transfer_type_display,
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
                    r.service_type,
                    CASE r.service_type
                        WHEN 1 THEN 'Inpatient'
                        WHEN 2 THEN 'Outpatient'
                        WHEN 3 THEN 'Emergency'
                        ELSE NULL
                    END AS care_setting_display,
                    CASE r.service_type
                        WHEN 1 THEN 'Inpatient'
                        WHEN 2 THEN 'Outpatient'
                        WHEN 3 THEN 'Emergency/Critical Care'
                        ELSE NULL
                    END AS receiving_department_display,
                    COALESCE(c.service_id, c_latest.service_id) AS service_id,
                    COALESCE(svc.service, svc_latest.service) AS service_name,
                    r.caregiver_contact,
                    COALESCE(caregiver.fullname, 'System') AS caregiver_name,
                    rh.name AS destination_facility_name,
                    rh.ref_fosaid AS destination_location_fosaid,
                    CAST(rh.id AS CHAR) AS destination_location_id,
                    {$this->destinationGeoSelect()}
                FROM referral r
                INNER JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                INNER JOIN reference_reasons rr ON rr.id = r.referral_reason_id
                {$providerJoin}
                {$this->destinationGeoJoin()}
                LEFT JOIN users caregiver ON caregiver.id = r.caregiver_id
                LEFT JOIN clientts c
                    ON c.client_id = r.client_id
                   AND c.date = DATE(r.referral_date)
                   AND c.deleted = 0
                LEFT JOIN services svc ON svc.id = c.service_id
                LEFT JOIN clientts c_latest
                    ON c_latest.client_id = r.client_id
                   AND c_latest.deleted = 0
                   AND c_latest.mouvement_id = (
                        SELECT MAX(c3.mouvement_id)
                        FROM clientts c3
                        WHERE c3.client_id = r.client_id
                          AND c3.deleted = 0
                   )
                LEFT JOIN services svc_latest ON svc_latest.id = c_latest.service_id";

        $sql = $select . "
                WHERE r.client_id = :client_id
                  AND DATE(r.referral_date) = :date
                  AND r.deleted = 0
                  AND rr.name IS NOT NULL
                  AND TRIM(rr.name) != ''
                ORDER BY r.id DESC, c.mouvement_id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
            return $row;
        }

        $fallback = $select . "
                WHERE r.client_id = :client_id
                  AND r.deleted = 0
                  AND rr.name IS NOT NULL
                  AND TRIM(rr.name) != ''
                ORDER BY r.id DESC, c.mouvement_id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($fallback);
        $stmt->execute([':client_id' => $clientId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Referral feedback / counter-referral outcome when recorded.
     *
     * @return array<string, mixed>|null
     */
    public function getReferralFeedback(int $clientId, string $date): ?array
    {
        if (!$this->tableExists('referral_feedback')) {
            return null;
        }

        $sql = "SELECT rf.*,
                        rb.name AS referred_back_facility_name,
                        rb.ref_fosaid AS referred_back_fosaid
                FROM referral_feedback rf
                INNER JOIN referral r ON r.id = rf.referral_id AND r.deleted = 0
                LEFT JOIN reference_hospital rb ON rb.id = rf.referred_back_facility_id
                WHERE r.client_id = :client_id
                  AND DATE(r.referral_date) = :date
                  AND rf.deleted = 0
                ORDER BY rf.id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $stmt->execute([$table]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getComplaint(int $clientId, string $date): ?array
    {
        $sql = "SELECT pl.plainte AS text
                FROM encounter_patients ep
                INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
                LEFT JOIN plaintes pl ON pl.id = vs.value
                WHERE ep.client_id = :client_id
                  AND ep.date = :date
                  AND ep.type = 'complaint'
                ORDER BY ep.encount_id ASC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getVitals(int $clientId, string $date): array
    {
        $placeholders = implode(',', self::VITAL_IDS);
        $sql = "SELECT vs.vital_id, vs.value, COALESCE(v.vital_name, CONCAT('vital_', vs.vital_id)) AS vital_name
                FROM vital_sign vs
                LEFT JOIN vital v ON v.vital_id = vs.vital_id
                WHERE vs.patient_id = :client_id
                  AND vs.date = :date
                  AND vs.vital_id IN ({$placeholders})
                ORDER BY vs.vital_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $vitalId = (int) ($row['vital_id'] ?? 0);
            $mapping = RhieVitalSignLoincMapper::map($vitalId);
            $result[] = [
                'vital_id'   => $vitalId,
                'value'      => $row['value'] ?? '',
                'vital_name' => $row['vital_name'] ?? '',
                'display'    => $mapping['display'] ?? ($row['vital_name'] ?? 'Vital'),
                'unit'       => $mapping['unit'] ?? '',
            ];
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLaboratory(int $clientId, string $date): array
    {
        $sql = "SELECT
                    COALESCE(a.act, 'Unknown Test') AS test_name,
                    CASE
                        WHEN lr.pos_neg_result = '1' THEN 'Positif'
                        WHEN lr.pos_neg_result = '3' THEN 'Negatif'
                        ELSE COALESCE(lr.comment, '')
                    END AS result
                FROM lab_results lr
                LEFT JOIN acts a ON lr.exam_id = a.act_id
                WHERE lr.client_id = :client_id
                  AND lr.date = :date
                ORDER BY lr.test_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getTreatments(int $clientId, string $date): array
    {
        try {
            $productName = $this->columnExists('products', 'full_desc')
                ? ($this->columnExists('products', 'description')
                    ? 'COALESCE(pr.full_desc, pr.description)'
                    : 'pr.full_desc')
                : ($this->columnExists('products', 'description')
                    ? 'pr.description'
                    : 'NULL');

            $medSql = "SELECT
                        CONCAT(
                            COALESCE({$productName}, 'Treatment'),
                            ' || ',
                            COALESCE(po.posologie, ''),
                            ' || ',
                            IF(po.duration IS NOT NULL, CONCAT(po.duration, ' days'), ''),
                            ' || ',
                            COALESCE(o.quantity, '')
                        ) AS description,
                        o.order_id
                    FROM orders o
                    LEFT JOIN posologies po ON po.order_id = o.order_id
                    LEFT JOIN products pr ON pr.prod_id = o.item
                    WHERE o.client_id = :client_id
                      AND o.date = :date
                      AND o.deleted = 0
                      AND o.type = 'med'
                      AND {$productName} IS NOT NULL
                    ORDER BY o.order_id ASC";

            $stmt = $this->db->prepare($medSql);
            $stmt->execute([':client_id' => $clientId, ':date' => $date]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Acts / procedures (soins, consultation, …) — optional; never fail the transfer.
            try {
                $actSql = "SELECT
                            CONCAT(
                                COALESCE(a.act, 'Act'),
                                IF(o.quantity IS NOT NULL AND o.quantity != '', CONCAT(' || qty ', o.quantity), '')
                            ) AS description,
                            o.order_id
                        FROM orders o
                        INNER JOIN acts a ON a.act_id = o.item
                        WHERE o.client_id = :client_id
                          AND o.date = :date
                          AND o.deleted = 0
                          AND o.type IN ('soins', 'consultation', 'hospitalisation', 'ambulance', 'acte', 'act')
                          AND a.act IS NOT NULL
                          AND TRIM(a.act) != ''
                        ORDER BY o.order_id ASC";
                $actStmt = $this->db->prepare($actSql);
                $actStmt->execute([':client_id' => $clientId, ':date' => $date]);
                $rows = array_merge($rows, $actStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
            } catch (Throwable $ignored) {
                // Schema/type differences across HCs — meds alone are enough.
            }

            $out = [];
            foreach ($rows as $row) {
                $desc = trim((string) ($row['description'] ?? ''));
                if ($desc === '' || str_starts_with($desc, 'Treatment ||')) {
                    continue;
                }
                $compact = trim(preg_replace('/\s*\|\|\s*/', ' || ', $desc) ?? $desc, " |");
                if ($compact === '' || $compact === 'Treatment') {
                    continue;
                }
                $out[] = ['description' => $desc];
            }

            return $out;
        } catch (Throwable $e) {
            error_log('GetFullTransferEncounterModel::getTreatments failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDiagnosis(int $clientId, string $date): ?array
    {
        // Prefer clinical diagnosis not tied to referral reason; fall back to any same-day diagnosis.
        $sql = "SELECT
                    ep.encount_id,
                    d.english AS diagnosis_text,
                    d.english AS display,
                    dc.diag_id,
                    dc.reference_reason
                FROM encounter_patients ep
                INNER JOIN diag_client dc ON dc.id = ep.source_id
                INNER JOIN diags d ON d.id = dc.diag_id
                WHERE ep.client_id = :client_id
                  AND ep.date = :date
                  AND ep.type = 'diagnostic'
                  AND d.english IS NOT NULL
                  AND TRIM(d.english) != ''
                ORDER BY
                    CASE WHEN dc.reference_reason IS NULL THEN 0 ELSE 1 END,
                    LENGTH(d.english) DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
            return $row;
        }

        $fallback = "SELECT
                    NULL AS encount_id,
                    d.english AS diagnosis_text,
                    d.english AS display,
                    dc.diag_id,
                    dc.reference_reason
                FROM diag_client dc
                INNER JOIN diags d ON d.id = dc.diag_id
                WHERE dc.client_id = :client_id
                  AND dc.date = :date
                  AND d.english IS NOT NULL
                  AND TRIM(d.english) != ''
                ORDER BY
                    CASE WHEN dc.reference_reason IS NULL THEN 0 ELSE 1 END,
                    LENGTH(d.english) DESC
                LIMIT 1";

        $stmt = $this->db->prepare($fallback);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Resolve insurance name + optional card/affiliate id.
     *
     * @return array{insurance_name: string, insurance_code: string, insurance_id: string}|null
     */
    public function getInsurance(int $clientId, string $date): ?array
    {
        $cardCol = $this->columnExists('insurance_patients', 'card_number')
            ? 'ip.card_number'
            : ($this->columnExists('insurance_patients', 'numero')
                ? 'ip.numero'
                : ($this->columnExists('insurance_patients', 'insurance_number')
                    ? 'ip.insurance_number'
                    : 'NULL'));
        $docCol = $this->columnExists('upid_patients', 'document_number')
            ? 'up.document_number'
            : 'NULL';

        $sql = "SELECT
                    i.insurance AS insurance_name,
                    LOWER(REPLACE(TRIM(i.insurance), ' ', '-')) AS insurance_code,
                    COALESCE({$cardCol}, {$docCol}, CAST(ip.id AS CHAR)) AS insurance_id
                FROM patients p
                INNER JOIN insurance_patients ip ON ip.id = p.insurance_id
                INNER JOIN insurances i ON i.id = ip.insu_id
                LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
                WHERE p.patient_id = :client_id
                  AND i.insurance IS NOT NULL
                  AND TRIM(i.insurance) != ''
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
            return [
                'insurance_name' => (string) ($row['insurance_name'] ?? ''),
                'insurance_code' => (string) ($row['insurance_code'] ?? ''),
                'insurance_id'   => trim((string) ($row['insurance_id'] ?? '')),
            ];
        }

        // Fallback when patient.insurance_id is unset: resolve referral.insurance_type via insurances
        $fallback = "SELECT
                        i.insurance AS insurance_name,
                        LOWER(REPLACE(TRIM(i.insurance), ' ', '-')) AS insurance_code,
                        CAST(i.id AS CHAR) AS insurance_id
                     FROM referral r
                     INNER JOIN insurances i ON i.id = r.insurance_type
                     WHERE r.client_id = :client_id
                       AND r.deleted = 0
                       AND DATE(r.referral_date) = :date
                       AND i.insurance IS NOT NULL
                       AND TRIM(i.insurance) != ''
                     ORDER BY r.id DESC
                     LIMIT 1";

        $stmt = $this->db->prepare($fallback);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
            return [
                'insurance_name' => (string) ($row['insurance_name'] ?? ''),
                'insurance_code' => (string) ($row['insurance_code'] ?? ''),
                'insurance_id'   => trim((string) ($row['insurance_id'] ?? '')),
            ];
        }

        $fallbackAny = "SELECT
                            i.insurance AS insurance_name,
                            LOWER(REPLACE(TRIM(i.insurance), ' ', '-')) AS insurance_code,
                            CAST(i.id AS CHAR) AS insurance_id
                        FROM referral r
                        INNER JOIN insurances i ON i.id = r.insurance_type
                        WHERE r.client_id = :client_id
                          AND r.deleted = 0
                          AND i.insurance IS NOT NULL
                          AND TRIM(i.insurance) != ''
                        ORDER BY r.id DESC
                        LIMIT 1";

        $stmt = $this->db->prepare($fallbackAny);
        $stmt->execute([':client_id' => $clientId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return [
            'insurance_name' => (string) ($row['insurance_name'] ?? ''),
            'insurance_code' => (string) ($row['insurance_code'] ?? ''),
            'insurance_id'   => trim((string) ($row['insurance_id'] ?? '')),
        ];
    }

    /**
     * Structured clinical scores for nested clinical-scores extension.
     *
     * @return array{bmi: string, bmi_status: string, pain_score: string, gcs_score: string}
     */
    public function getClinicalScores(int $clientId, string $date): array
    {
        $sql = "SELECT vs.vital_id, vs.value
                FROM vital_sign vs
                WHERE vs.patient_id = :client_id
                  AND vs.date = :date
                  AND vs.vital_id IN (1, 28)
                ORDER BY vs.vital_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $byId = [];
        foreach ($rows as $row) {
            $id = (int) ($row['vital_id'] ?? 0);
            $value = trim((string) ($row['value'] ?? ''));
            if ($id > 0 && $value !== '') {
                $byId[$id] = $value;
            }
        }

        $bmi = $byId[1] ?? '';
        $bmiStatus = '';
        if ($bmi !== '' && is_numeric($bmi)) {
            $v = (float) $bmi;
            $bmiStatus = $v < 18.5 ? 'Underweight' : ($v < 25 ? 'Normal' : ($v < 30 ? 'Overweight' : 'Obese'));
        }

        return [
            'bmi'         => $bmi,
            'bmi_status'  => $bmiStatus,
            'pain_score'  => $byId[28] ?? '',
            'gcs_score'   => '',
        ];
    }

    public function countPending(): int
    {
        $sql = "SELECT COUNT(*)
                FROM encounter_main ft
                INNER JOIN encounter_main ve
                    ON ve.client_id = ft.client_id
                   AND ve.date = ft.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                   AND ve.rhie_status = " . RhieStatus::UPLOADED . "
                INNER JOIN upid_patients up
                    ON up.patient_id = ft.client_id
                   AND up.status = " . RhieStatus::UPID_UPLOADED . "
                WHERE ft.type = 'FULL_E_TRANSFER'
                  AND ft.rhie_status = " . RhieStatus::PENDING . "
                  AND " . RhieReferralScope::existsReferral('ft.client_id') . "
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::onOrAfter('ft.date');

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
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER'"
        )->fetchColumn();

        $uploaded = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::UPLOADED
        )->fetchColumn();

        $pending = $this->countPending();

        $missingVisit = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main ft
             LEFT JOIN encounter_main ve
               ON ve.client_id = ft.client_id AND ve.date = ft.date
              AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = " . RhieStatus::UPLOADED . "
             WHERE ft.type = 'FULL_E_TRANSFER' AND ft.rhie_status = " . RhieStatus::PENDING . "
             AND ve.encount_id IS NULL"
        )->fetchColumn();

        $missingPatient = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main ft
             LEFT JOIN upid_patients up ON up.patient_id = ft.client_id AND up.status = " . RhieStatus::UPID_UPLOADED . "
             WHERE ft.type = 'FULL_E_TRANSFER' AND ft.rhie_status = " . RhieStatus::PENDING . "
             AND up.upid IS NULL"
        )->fetchColumn();

        $missingReferral = (int) $this->db->query(
            "SELECT COUNT(*) FROM encounter_main ft
             WHERE ft.type = 'FULL_E_TRANSFER' AND ft.rhie_status = " . RhieStatus::PENDING . "
             AND NOT " . RhieReferralScope::existsReferral('ft.client_id')
        )->fetchColumn();

        return [
            'total_full_transfers'            => $total,
            'uploaded'                        => $uploaded,
            'pending_eligible'                => $pending,
            'excluded_missing_visit'          => $missingVisit,
            'excluded_patient_not_registered' => $missingPatient,
            'excluded_non_referred'           => $missingReferral,
        ];
    }
}
