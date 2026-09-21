<?php

require_once __DIR__ . '/../../link2.php';

final class TransferDashboardModel
{
    private PDO $conn;

    /** @var array<int, string> */
    private const RHIE_TYPE = [
        1 => 'Normal Transfer',
        2 => 'Referral',
        3 => 'Counter Referral',
    ];

    /** @var array<int, string> */
    private const STATUS = [
        1 => 'Pending',
        2 => 'Completed',
        3 => 'Cancelled',
    ];

    /** @var array<int, string> */
    private const RHIE_STATUS = [
        0 => 'Not queued',
        1 => 'Uploaded',
        2 => 'Pending',
        3 => 'Error',
    ];

    /** @var array<int, string> */
    private const TRANSPORT = [
        1 => 'Ambulance',
        2 => 'Private vehicle',
        3 => 'Facility vehicle',
        4 => 'Air ambulance',
        5 => 'Other',
    ];

    public function __construct(?PDO $conn = null)
    {
        $this->conn = $conn ?? (new Database())->connect();
    }

    /**
     * @return array<string, int|float>
     */
    public function getSummary(
        string $from,
        string $to,
        ?int $type = null,
        ?int $status = null,
        ?int $rhieStatus = null,
        ?string $upid = null
    ): array
    {
        $missingIdSql = $this->tableHasColumn('referral', 'transfer_id')
            ? "SUM(CASE WHEN r.transfer_id IS NULL OR TRIM(r.transfer_id) = '' THEN 1 ELSE 0 END)"
            : '0';
        $joins = $this->encounterJoinSql();

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 1 THEN 1 ELSE 0 END) AS normal_transfer,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 2 THEN 1 ELSE 0 END) AS referral,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 3 THEN 1 ELSE 0 END) AS counter_referral,
                    SUM(CASE WHEN r.referral_status = 1 THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN r.referral_status = 2 THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN r.referral_status = 3 THEN 1 ELSE 0 END) AS cancelled,
                    SUM(CASE WHEN r.transport_required = 1 OR r.transport_type IN (1,3,4) THEN 1 ELSE 0 END) AS with_transport,
                    {$missingIdSql} AS missing_transfer_id,
                    SUM(CASE WHEN COALESCE(ft.rhie_status, et.rhie_status) = 1 THEN 1 ELSE 0 END) AS rhie_uploaded,
                    SUM(CASE WHEN COALESCE(ft.rhie_status, et.rhie_status) = 2 THEN 1 ELSE 0 END) AS rhie_pending,
                    SUM(CASE WHEN COALESCE(ft.rhie_status, et.rhie_status) = 3 THEN 1 ELSE 0 END) AS rhie_error,
                    SUM(CASE WHEN ft.encount_id IS NULL AND et.encount_id IS NULL THEN 1 ELSE 0 END) AS rhie_not_queued
                FROM referral r
                {$joins}
                WHERE r.deleted = 0
                  AND DATE(r.referral_date) BETWEEN :from_date AND :to_date";

        $params = [':from_date' => $from, ':to_date' => $to];
        $this->applyListFilters($sql, $params, $type, $status, $rhieStatus, $upid);

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'               => (int) ($row['total'] ?? 0),
            'normal_transfer'     => (int) ($row['normal_transfer'] ?? 0),
            'referral'            => (int) ($row['referral'] ?? 0),
            'counter_referral'    => (int) ($row['counter_referral'] ?? 0),
            'pending'             => (int) ($row['pending'] ?? 0),
            'completed'           => (int) ($row['completed'] ?? 0),
            'cancelled'           => (int) ($row['cancelled'] ?? 0),
            'with_transport'      => (int) ($row['with_transport'] ?? 0),
            'missing_transfer_id' => (int) ($row['missing_transfer_id'] ?? 0),
            'rhie_uploaded'       => (int) ($row['rhie_uploaded'] ?? 0),
            'rhie_pending'        => (int) ($row['rhie_pending'] ?? 0),
            'rhie_error'          => (int) ($row['rhie_error'] ?? 0),
            'rhie_not_queued'     => (int) ($row['rhie_not_queued'] ?? 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTransfers(
        string $from,
        string $to,
        ?int $type = null,
        ?int $status = null,
        ?int $rhieStatus = null,
        ?string $upid = null
    ): array
    {
        $transferIdCol = $this->tableHasColumn('referral', 'transfer_id')
            ? 'r.transfer_id'
            : 'NULL AS transfer_id';
        $qrCol = $this->tableHasColumn('referral', 'qr_code')
            ? 'r.qr_code'
            : 'NULL AS qr_code';
        $upidStatusCol = $this->tableHasColumn('upid_patients', 'status')
            ? 'up.status AS upid_status'
            : 'NULL AS upid_status';

        $sql = "SELECT
                    r.id,
                    {$transferIdCol},
                    {$qrCol},
                    r.client_id,
                    r.referral_date,
                    COALESCE(r.rhie_transfer_type, 2) AS rhie_transfer_type,
                    r.referral_status,
                    r.transport_type,
                    r.transport_required,
                    r.receiving_clinician_name,
                    p.beneficiary AS patient_name,
                    up.upid,
                    {$upidStatusCol},
                    rh.name AS destination_facility,
                    u.fullname AS caregiver_name,
                    rr.name AS referral_reason,
                    ft.encount_id AS ft_encount_id,
                    ft.rhie_status AS ft_rhie_status,
                    et.encount_id AS et_encount_id,
                    et.rhie_status AS et_rhie_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status
                FROM referral r
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
                LEFT JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                LEFT JOIN users u ON u.id = r.caregiver_id
                LEFT JOIN reference_reasons rr ON rr.id = r.referral_reason_id
                {$this->encounterJoinSql()}
                WHERE r.deleted = 0
                  AND DATE(r.referral_date) BETWEEN :from_date AND :to_date";

        $params = [':from_date' => $from, ':to_date' => $to];

        $this->applyListFilters($sql, $params, $type, $status, $rhieStatus, $upid);

        $sql .= ' ORDER BY r.referral_date DESC, r.id DESC LIMIT 500';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(fn (array $row): array => $this->formatListRow($row), $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getTransferDetail(int $id): ?array
    {
        $sql = "SELECT
                    r.*,
                    p.beneficiary AS patient_name,
                    p.tel AS patient_phone,
                    up.upid,
                    rh.name AS destination_facility,
                    rh.ref_fosaid AS destination_fosaid,
                    pf.name AS provider_facility_name,
                    u.fullname AS caregiver_name,
                    u.contact AS caregiver_phone,
                    u.license_number AS caregiver_license,
                    u.qualification_code AS caregiver_qualification,
                    u.specialty_code AS caregiver_specialty,
                    rr.name AS referral_reason,
                    rf.outcome AS feedback_outcome,
                    rf.treatment_given AS feedback_treatment,
                    rf.final_diagnosis AS feedback_diagnosis,
                    rf.comments AS feedback_comments,
                    rf.recommendation AS feedback_recommendation,
                    rf.follow_up_date AS feedback_follow_up,
                    up.status AS upid_status,
                    ft.encount_id AS ft_encount_id,
                    ft.rhie_status AS ft_rhie_status,
                    et.encount_id AS et_encount_id,
                    et.rhie_status AS et_rhie_status,
                    ve.encount_id AS visit_encount_id,
                    ve.rhie_status AS visit_rhie_status
                FROM referral r
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
                {$this->encounterJoinSql()}
                LEFT JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                LEFT JOIN reference_hospital pf ON pf.id = r.provider_facility_id
                LEFT JOIN users u ON u.id = r.caregiver_id
                LEFT JOIN reference_reasons rr ON rr.id = r.referral_reason_id
                LEFT JOIN referral_feedback rf ON rf.referral_id = r.id AND rf.deleted = 0
                WHERE r.id = :id AND r.deleted = 0
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return $this->formatDetailRow($row);
    }

    /**
     * Daily counts for chart in a given month.
     *
     * @return array{labels: list<string>, counts: list<int>, by_type: array<string, list<int>>}
     */
    public function getMonthlyMetrics(int $year, int $month): array
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));
        $daysInMonth = (int) date('t', strtotime($from));

        $labels = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $labels[] = (string) $d;
        }

        $counts = array_fill(0, $daysInMonth, 0);
        $referral = array_fill(0, $daysInMonth, 0);
        $normal = array_fill(0, $daysInMonth, 0);
        $counter = array_fill(0, $daysInMonth, 0);

        $sql = "SELECT
                    DAY(r.referral_date) AS day_num,
                    COALESCE(r.rhie_transfer_type, 2) AS rhie_type,
                    COUNT(*) AS cnt
                FROM referral r
                WHERE r.deleted = 0
                  AND DATE(r.referral_date) BETWEEN :from_date AND :to_date
                GROUP BY DAY(r.referral_date), COALESCE(r.rhie_transfer_type, 2)";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':from_date' => $from, ':to_date' => $to]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $idx = (int) $row['day_num'] - 1;
            if ($idx < 0 || $idx >= $daysInMonth) {
                continue;
            }
            $cnt = (int) $row['cnt'];
            $counts[$idx] += $cnt;
            $type = (int) $row['rhie_type'];
            if ($type === 1) {
                $normal[$idx] += $cnt;
            } elseif ($type === 3) {
                $counter[$idx] += $cnt;
            } else {
                $referral[$idx] += $cnt;
            }
        }

        $summary = $this->getSummary($from, $to);

        return [
            'year'       => $year,
            'month'      => $month,
            'month_name' => date('F Y', strtotime($from)),
            'from'       => $from,
            'to'         => $to,
            'labels'     => $labels,
            'counts'     => $counts,
            'by_type'    => [
                'referral'         => $referral,
                'normal_transfer'  => $normal,
                'counter_referral' => $counter,
            ],
            'summary'    => $summary,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatListRow(array $row): array
    {
        $typeId = (int) ($row['rhie_transfer_type'] ?? 2);
        $statusId = (int) ($row['referral_status'] ?? 0);
        $transportId = (int) ($row['transport_type'] ?? 0);
        $statusInfo = $this->resolveStatusInfo($row);

        return [
            'id'                     => (int) $row['id'],
            'transfer_id'            => $row['transfer_id'] ?? null,
            'qr_code'                => $row['qr_code'] ?? null,
            'client_id'              => (int) $row['client_id'],
            'referral_date'          => $row['referral_date'],
            'referral_date_display'  => $row['referral_date'] ? date('d M Y H:i', strtotime((string) $row['referral_date'])) : '',
            'rhie_transfer_type'     => $typeId,
            'transfer_type_label'    => self::RHIE_TYPE[$typeId] ?? 'Referral',
            'referral_status'        => $statusId,
            'status_label'           => self::STATUS[$statusId] ?? 'Unknown',
            'rhie_status'            => $statusInfo['rhie_status'],
            'rhie_status_label'      => $statusInfo['rhie_status_label'],
            'status_cause'           => $statusInfo['cause'],
            'status_cause_code'      => $statusInfo['cause_code'],
            'transport_label'        => self::TRANSPORT[$transportId] ?? '—',
            'patient_name'           => trim((string) ($row['patient_name'] ?? '')) ?: 'Unknown',
            'upid'                   => $row['upid'] ?? null,
            'destination_facility'   => $row['destination_facility'] ?? '—',
            'caregiver_name'         => $row['caregiver_name'] ?? '—',
            'referral_reason'        => $row['referral_reason'] ?? '—',
            'receiving_clinician'    => $row['receiving_clinician_name'] ?? '',
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{rhie_status: int|null, rhie_status_label: string, cause: string, cause_code: string}
     */
    private function resolveStatusInfo(array $row): array
    {
        $referralStatus = (int) ($row['referral_status'] ?? 0);
        $transferId = trim((string) ($row['transfer_id'] ?? ''));
        $qrCode = trim((string) ($row['qr_code'] ?? ''));
        $upid = trim((string) ($row['upid'] ?? ''));
        $upidStatus = isset($row['upid_status']) && $row['upid_status'] !== null
            ? (int) $row['upid_status']
            : null;
        $ftEncountId = trim((string) ($row['ft_encount_id'] ?? ''));
        $etEncountId = trim((string) ($row['et_encount_id'] ?? ''));
        $visitEncountId = trim((string) ($row['visit_encount_id'] ?? ''));
        $ftStatus = $row['ft_rhie_status'] !== null && $row['ft_rhie_status'] !== ''
            ? (int) $row['ft_rhie_status']
            : null;
        $etStatus = $row['et_rhie_status'] !== null && $row['et_rhie_status'] !== ''
            ? (int) $row['et_rhie_status']
            : null;
        $visitStatus = $row['visit_rhie_status'] !== null && $row['visit_rhie_status'] !== ''
            ? (int) $row['visit_rhie_status']
            : null;
        $effectiveStatus = $ftStatus ?? $etStatus;
        $hasTransferEncounter = $ftEncountId !== '' || $etEncountId !== '';

        if ($referralStatus === 3) {
            return [
                'rhie_status' => $effectiveStatus,
                'rhie_status_label' => $effectiveStatus === null ? 'Not queued' : (self::RHIE_STATUS[$effectiveStatus] ?? 'Unknown'),
                'cause' => 'Referral cancelled',
                'cause_code' => 'cancelled',
            ];
        }

        if ($effectiveStatus === 1) {
            return [
                'rhie_status' => 1,
                'rhie_status_label' => 'Uploaded',
                'cause' => $ftEncountId !== '' ? 'Sent to HIE' : 'Sent to HIE (legacy E_TRANSFER)',
                'cause_code' => 'uploaded',
            ];
        }

        if ($transferId === '') {
            return $this->pendingCause($effectiveStatus, 'Missing transfer ID — collect ID to resend', 'missing_transfer_id');
        }
        if ($qrCode === '') {
            return $this->pendingCause($effectiveStatus, 'Missing QR code — collect ID to resend', 'missing_qr');
        }
        if ($upid === '' || !preg_match('/^[0-9]{6}-[0-9]{4}-[0-9]{4}$/', $upid)) {
            return $this->pendingCause($effectiveStatus, 'Patient UPID missing or invalid', 'missing_upid');
        }
        if ($upidStatus !== null && $upidStatus !== 2) {
            return $this->pendingCause($effectiveStatus, 'Patient not uploaded to HIE registry', 'patient_not_uploaded');
        }
        if ($visitEncountId === '') {
            return $this->pendingCause(null, 'Visit encounter not created yet — RHIE generate batch has not staged this visit', 'no_visit_encounter');
        }
        if (!$hasTransferEncounter) {
            return $this->pendingCause(null, 'Transfer encounter not created yet — run generate-encounters batch (needs same-day visit, diagnosis and vitals)', 'no_encounter');
        }
        if ($visitStatus !== 1) {
            return $this->pendingCause($effectiveStatus, 'Visit encounter not uploaded to HIE yet', 'visit_not_uploaded');
        }
        if ($effectiveStatus === 3) {
            return $this->pendingCause(3, 'RHIE upload error — retry batch after collect', 'rhie_error');
        }
        if ($effectiveStatus === 2) {
            return $this->pendingCause(2, 'Queued for next RHIE upload batch', 'queued');
        }
        if ($effectiveStatus === 0) {
            return $this->pendingCause(0, 'Not queued for RHIE (legacy status)', 'legacy');
        }

        return $this->pendingCause($effectiveStatus, 'Waiting for RHIE processing', 'waiting');
    }

    /**
     * @return array{rhie_status: int|null, rhie_status_label: string, cause: string, cause_code: string}
     */
    private function pendingCause(?int $ftStatus, string $cause, string $code): array
    {
        return [
            'rhie_status' => $ftStatus,
            'rhie_status_label' => $ftStatus === null ? 'Not queued' : (self::RHIE_STATUS[$ftStatus] ?? 'Unknown'),
            'cause' => $cause,
            'cause_code' => $code,
        ];
    }

    private function tableHasColumn(string $table, string $column): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
        );
        $stmt->execute([$table, $column]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Match encounters on calendar date so DATETIME times do not hide queued transfers.
     */
    private function encounterJoinSql(): string
    {
        return "
                LEFT JOIN (
                    SELECT client_id, DATE(`date`) AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'FULL_E_TRANSFER'
                    GROUP BY client_id, DATE(`date`)
                ) ft ON ft.client_id = r.client_id AND ft.visit_date = DATE(r.referral_date)
                LEFT JOIN (
                    SELECT client_id, DATE(`date`) AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'E_TRANSFER'
                    GROUP BY client_id, DATE(`date`)
                ) et ON et.client_id = r.client_id AND et.visit_date = DATE(r.referral_date)
                LEFT JOIN (
                    SELECT client_id, DATE(`date`) AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'VISIT_ENCOUNTER'
                    GROUP BY client_id, DATE(`date`)
                ) ve ON ve.client_id = r.client_id AND ve.visit_date = DATE(r.referral_date)";
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatDetailRow(array $row): array
    {
        $base = $this->formatListRow($row);
        $typeId = (int) ($row['rhie_transfer_type'] ?? 2);

        return $base + [
            'qr_code'                  => $row['qr_code'] ?? null,
            'parent_referral_id'       => $row['parent_referral_id'] ?? null,
            'ambulance_call_time'      => $row['ambulance_call_time'] ?? null,
            'departure_time'           => $row['departure_time'] ?? null,
            'transport_type'           => (int) ($row['transport_type'] ?? 0),
            'ambulance_source'         => $row['ambulance_source'] ?? null,
            'transport_required'       => (int) ($row['transport_required'] ?? 0),
            'ambulance_id'             => $row['ambulance_id'] ?? null,
            'vehicle_registration'     => $row['vehicle_registration'] ?? null,
            'transport_comments'       => $row['transport_comments'] ?? null,
            'private_provider_name'    => $row['private_provider_name'] ?? null,
            'provider_phone'           => $row['provider_phone'] ?? null,
            'provider_facility_name'   => $row['provider_facility_name'] ?? null,
            'destination_fosaid'       => $row['destination_fosaid'] ?? null,
            'patient_phone'            => $row['patient_phone'] ?? null,
            'caregiver_phone'          => $row['caregiver_phone'] ?? null,
            'caregiver_license'          => $row['caregiver_license'] ?? null,
            'caregiver_qualification'  => $row['caregiver_qualification'] ?? null,
            'caregiver_specialty'      => $row['caregiver_specialty'] ?? null,
            'receiving_clinician_contact' => $row['receiving_clinician_contact'] ?? null,
            'insurance_type'           => $row['insurance_type'] ?? null,
            'service_type'             => $row['service_type'] ?? null,
            'feedback'                 => [
                'outcome'        => $row['feedback_outcome'] ?? null,
                'treatment'      => $row['feedback_treatment'] ?? null,
                'diagnosis'      => $row['feedback_diagnosis'] ?? null,
                'comments'       => $row['feedback_comments'] ?? null,
                'recommendation' => $row['feedback_recommendation'] ?? null,
                'follow_up_date' => $row['feedback_follow_up'] ?? null,
            ],
            'rhie_transfer_type_label' => self::RHIE_TYPE[$typeId] ?? 'Referral',
            'visit_rhie_status'        => $row['visit_rhie_status'] !== null && $row['visit_rhie_status'] !== ''
                ? (int) $row['visit_rhie_status']
                : null,
            'ft_encount_id'            => $row['ft_encount_id'] ?? null,
            'et_encount_id'            => $row['et_encount_id'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $params
     */
    private function applyListFilters(
        string &$sql,
        array &$params,
        ?int $type,
        ?int $status,
        ?int $rhieStatus,
        ?string $upid
    ): void {
        if ($type !== null && $type > 0) {
            $sql .= ' AND COALESCE(r.rhie_transfer_type, 2) = :type';
            $params[':type'] = $type;
        }
        if ($status !== null && $status > 0) {
            $sql .= ' AND r.referral_status = :status';
            $params[':status'] = $status;
        }
        if ($rhieStatus !== null) {
            if ($rhieStatus === -1) {
                $sql .= ' AND ft.encount_id IS NULL AND et.encount_id IS NULL';
            } else {
                $sql .= ' AND COALESCE(ft.rhie_status, et.rhie_status) = :rhie_status';
                $params[':rhie_status'] = $rhieStatus;
            }
        }
        if ($upid !== null && trim($upid) !== '') {
            $sql .= ' AND up.upid LIKE :upid';
            $params[':upid'] = '%' . trim($upid) . '%';
        }
    }
}
