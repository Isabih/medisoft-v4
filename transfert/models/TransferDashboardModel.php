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
    public function getSummary(string $from, string $to): array
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 1 THEN 1 ELSE 0 END) AS normal_transfer,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 2 THEN 1 ELSE 0 END) AS referral,
                    SUM(CASE WHEN COALESCE(r.rhie_transfer_type, 2) = 3 THEN 1 ELSE 0 END) AS counter_referral,
                    SUM(CASE WHEN r.referral_status = 1 THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN r.referral_status = 2 THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN r.referral_status = 3 THEN 1 ELSE 0 END) AS cancelled,
                    SUM(CASE WHEN r.transport_required = 1 OR r.transport_type IN (1,3,4) THEN 1 ELSE 0 END) AS with_transport
                FROM referral r
                WHERE r.deleted = 0
                  AND DATE(r.referral_date) BETWEEN :from_date AND :to_date";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':from_date' => $from, ':to_date' => $to]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'            => (int) ($row['total'] ?? 0),
            'normal_transfer'  => (int) ($row['normal_transfer'] ?? 0),
            'referral'         => (int) ($row['referral'] ?? 0),
            'counter_referral' => (int) ($row['counter_referral'] ?? 0),
            'pending'          => (int) ($row['pending'] ?? 0),
            'completed'        => (int) ($row['completed'] ?? 0),
            'cancelled'        => (int) ($row['cancelled'] ?? 0),
            'with_transport'   => (int) ($row['with_transport'] ?? 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTransfers(string $from, string $to, ?int $type = null, ?int $status = null): array
    {
        $sql = "SELECT
                    r.id,
                    r.transfer_id,
                    r.client_id,
                    r.referral_date,
                    COALESCE(r.rhie_transfer_type, 2) AS rhie_transfer_type,
                    r.referral_status,
                    r.transport_type,
                    r.transport_required,
                    r.receiving_clinician_name,
                    p.beneficiary AS patient_name,
                    up.upid,
                    rh.name AS destination_facility,
                    u.fullname AS caregiver_name,
                    rr.name AS referral_reason
                FROM referral r
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
                LEFT JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                LEFT JOIN users u ON u.id = r.caregiver_id
                LEFT JOIN reference_reasons rr ON rr.id = r.referral_reason_id
                WHERE r.deleted = 0
                  AND DATE(r.referral_date) BETWEEN :from_date AND :to_date";

        $params = [':from_date' => $from, ':to_date' => $to];

        if ($type !== null && $type > 0) {
            $sql .= ' AND COALESCE(r.rhie_transfer_type, 2) = :type';
            $params[':type'] = $type;
        }
        if ($status !== null && $status > 0) {
            $sql .= ' AND r.referral_status = :status';
            $params[':status'] = $status;
        }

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
                    rf.follow_up_date AS feedback_follow_up
                FROM referral r
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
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

        return [
            'id'                     => (int) $row['id'],
            'transfer_id'            => $row['transfer_id'] ?? null,
            'client_id'              => (int) $row['client_id'],
            'referral_date'          => $row['referral_date'],
            'referral_date_display'  => $row['referral_date'] ? date('d M Y H:i', strtotime((string) $row['referral_date'])) : '',
            'rhie_transfer_type'     => $typeId,
            'transfer_type_label'    => self::RHIE_TYPE[$typeId] ?? 'Referral',
            'referral_status'        => $statusId,
            'status_label'           => self::STATUS[$statusId] ?? 'Unknown',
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
        ];
    }
}
