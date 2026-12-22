<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../rhie-local/lib/RhieUploadDuration.php';
require_once __DIR__ . '/../../rhie-local/lib/RhieTransferUploadPolicy.php';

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
        $upidJoin = ($upid !== null && trim($upid) !== '')
            ? 'LEFT JOIN upid_patients up ON up.patient_id = r.client_id'
            : '';
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));
        // Summary only needs FULL_E_TRANSFER (not visit/legacy) — one bounded aggregate join.
        $encJoin = "
                LEFT JOIN (
                    SELECT client_id, `date` AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status,
                           MAX(CASE WHEN rhie_status = 1 THEN rhie_uploaded_at END) AS rhie_uploaded_at
                    FROM encounter_main
                    WHERE type = 'FULL_E_TRANSFER'
                      AND `date` BETWEEN :enc_from AND :enc_to
                      AND client_id IN (SELECT rr.client_id FROM referral rr
                                         WHERE rr.deleted = 0 AND rr.referral_date >= :ref_from AND rr.referral_date < :ref_to)
                    GROUP BY client_id, `date`
                ) ft ON ft.client_id = r.client_id AND ft.visit_date = DATE(r.referral_date)";
        /* 25 Nov 2026: the encounters are read only for the patients referred in the period (indexed client_id + date
           + type lookups). Before, every FULL_E_TRANSFER of the period in encounter_main was grouped first - a full
           scan of the biggest table on every load and on every 1-minute auto-refresh, even with 0 transfers. */

        $durationExpr = "CASE
            WHEN ft.rhie_status = 1
             AND ft.rhie_uploaded_at IS NOT NULL
             AND ft.rhie_uploaded_at >= r.referral_date
            THEN TIMESTAMPDIFF(MINUTE, r.referral_date, ft.rhie_uploaded_at)
            ELSE NULL
        END";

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
                    SUM(CASE WHEN ft.rhie_status = 1 THEN 1 ELSE 0 END) AS rhie_uploaded,
                    SUM(CASE WHEN ft.rhie_status = 2 THEN 1 ELSE 0 END) AS rhie_pending,
                    SUM(CASE WHEN ft.rhie_status = 3 THEN 1 ELSE 0 END) AS rhie_error,
                    SUM(CASE WHEN ft.encount_id IS NULL THEN 1 ELSE 0 END) AS rhie_not_queued,
                    AVG({$durationExpr}) AS avg_upload_minutes,
                    MIN({$durationExpr}) AS min_upload_minutes,
                    MAX({$durationExpr}) AS max_upload_minutes,
                    SUM(CASE WHEN ({$durationExpr}) IS NOT NULL THEN 1 ELSE 0 END) AS upload_duration_sample
                FROM referral r
                {$upidJoin}
                {$encJoin}
                WHERE r.deleted = 0
                  AND r.referral_date >= :from_dt
                  AND r.referral_date < :to_exclusive";

        $params = [
            ':from_dt' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
            ':enc_from' => $from,
            ':enc_to' => $to,
            ':ref_from' => $from . ' 00:00:00',
            ':ref_to' => $toExclusive . ' 00:00:00',
        ];
        $this->applyListFilters($sql, $params, $type, $status, $rhieStatus, $upid);

        // no referral in the period: nothing to aggregate (answer at once)
        $cnt = $this->conn->prepare('SELECT COUNT(*) FROM referral WHERE deleted = 0 AND referral_date >= ? AND referral_date < ?');
        $cnt->execute([$from . ' 00:00:00', $toExclusive . ' 00:00:00']);
        if ((int) $cnt->fetchColumn() === 0) {
            $row = [];
        } else {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        $timing = RhieUploadDuration::summarizeStats([
            'avg' => $row['avg_upload_minutes'] ?? null,
            'min' => $row['min_upload_minutes'] ?? null,
            'max' => $row['max_upload_minutes'] ?? null,
            'sample' => (int) ($row['upload_duration_sample'] ?? 0),
        ]);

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
            'avg_upload_minutes'  => $timing['avg_minutes'],
            'min_upload_minutes'  => $timing['min_minutes'],
            'max_upload_minutes'  => $timing['max_minutes'],
            'upload_duration_sample' => $timing['sample'],
            'avg_upload_label'    => $timing['avg_label'],
            'min_upload_label'    => $timing['min_label'],
            'max_upload_label'    => $timing['max_label'],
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
        ?string $upid = null,
        int $limit = 25,
        int $offset = 0
    ): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

        $transferIdCol = $this->tableHasColumn('referral', 'transfer_id')
            ? 'r.transfer_id'
            : 'NULL AS transfer_id';
        $qrCol = $this->tableHasColumn('referral', 'qr_code')
            ? 'r.qr_code'
            : 'NULL AS qr_code';
        $upidStatusCol = $this->tableHasColumn('upid_patients', 'status')
            ? 'up.status AS upid_status'
            : 'NULL AS upid_status';

        // Page referral IDs first, then enrich — keeps encounter joins on ~25 rows.
        $idSql = "SELECT r.id
                  FROM referral r
                  " . (($upid !== null && trim($upid) !== '') || $rhieStatus !== null
                        ? (($upid !== null && trim($upid) !== '') ? 'LEFT JOIN upid_patients up ON up.patient_id = r.client_id ' : '')
                          . ($rhieStatus !== null ? $this->encounterJoinSqlBounded() : '')
                        : '') . "
                  WHERE r.deleted = 0
                    AND r.referral_date >= :from_dt
                    AND r.referral_date < :to_exclusive";

        $params = [
            ':from_dt' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ];
        if ($rhieStatus !== null) {
            $params[':enc_from'] = $from;
            $params[':enc_to'] = $to;
        }
        $this->applyListFilters($idSql, $params, $type, $status, $rhieStatus, $upid);
        $idSql .= " ORDER BY r.referral_date DESC, r.id DESC LIMIT {$limit} OFFSET {$offset}";

        $idStmt = $this->conn->prepare($idSql);
        $idStmt->execute($params);
        $ids = array_map('intval', $idStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        if ($ids === []) {
            return [];
        }

        $in = implode(',', $ids);
        // Lightweight page join — attach encounter RHIE status in one bounded batch (no correlated subqueries).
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
                    p.nida,
                    up.upid,
                    {$upidStatusCol},
                    rh.name AS destination_facility,
                    u.fullname AS caregiver_name,
                    rr.name AS referral_reason
                FROM referral r
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
                LEFT JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
                LEFT JOIN users u ON u.id = r.caregiver_id
                LEFT JOIN reference_reasons rr ON rr.id = r.referral_reason_id
                WHERE r.id IN ({$in})
                ORDER BY r.referral_date DESC, r.id DESC";

        $stmt = $this->conn->query($sql);
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $rows = $this->attachEncounterStatuses($rows);

        return array_map(
            fn (array $row): array => $this->formatListRow($row, false),
            $rows
        );
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    /**
     * Referrals in the range that still need to go to HIE and can be attempted
     * by the bulk push: not cancelled, not already uploaded as
     * FULL_E_TRANSFER, and with a valid UPID. Oldest first (FIFO) so the
     * longest-waiting transfers leave first. Transfers that turn out to be
     * missing diagnosis/vitals/etc. are attempted, fail staging locally
     * (no HTTP), and are reported as skipped with the reason.
     *
     * @return list<array<string, mixed>>
     */
    public function listPushCandidates(string $from, string $to, int $limit = 25, array $excludeIds = []): array
    {
        $limit = max(1, min(50, $limit));
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

        // Bulk push passes IDs that were already attempted (and blocked) in
        // this run so the next chunk moves on to other transfers.
        $excludeSql = '';
        $excludeInts = array_values(array_filter(array_map('intval', $excludeIds), static fn (int $id): bool => $id > 0));
        if ($excludeInts !== []) {
            $excludeSql = ' AND r.id NOT IN (' . implode(',', $excludeInts) . ')';
        }

        $sql = "SELECT
                    r.id AS referral_id,
                    r.client_id,
                    DATE(r.referral_date) AS referral_date,
                    p.beneficiary AS patient_name,
                    up.upid,
                    up.status AS upid_status,
                    ft.encount_id AS ft_encount_id,
                    ft.rhie_status AS ft_rhie_status
                FROM referral r
                INNER JOIN upid_patients up
                    ON up.patient_id = r.client_id
                   AND up.upid NOT LIKE 'UP%'
                   AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                LEFT JOIN patients p ON p.patient_id = r.client_id
                LEFT JOIN encounter_main ft
                    ON ft.client_id = r.client_id
                   AND ft.date >= :ft_from AND ft.date <= :ft_to
                   AND ft.type = 'FULL_E_TRANSFER'
                WHERE r.deleted = 0
                  AND r.referral_status <> 3
                  AND r.referral_date >= :from_dt
                  AND r.referral_date < :to_exclusive
                  AND (ft.encount_id IS NULL OR ft.rhie_status IS NULL OR ft.rhie_status <> 1)
                  {$excludeSql}
                ORDER BY r.referral_date ASC, r.id ASC
                LIMIT {$limit}";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':ft_from' => $from,
            ':ft_to' => $to,
            ':from_dt' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // One row per referral (a patient could have >1 valid UPID row).
        $seen = [];
        $unique = [];
        foreach ($rows as $row) {
            $rid = (int) $row['referral_id'];
            if (isset($seen[$rid])) {
                continue;
            }
            $seen[$rid] = true;
            $unique[] = $row;
        }

        return $unique;
    }

    public function countTransfers(
        string $from,
        string $to,
        ?int $type = null,
        ?int $status = null,
        ?int $rhieStatus = null,
        ?string $upid = null
    ): int {
        $summary = $this->getSummary($from, $to, $type, $status, $rhieStatus, $upid);

        return (int) ($summary['total'] ?? 0);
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
                    p.nida,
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
                    up.status AS upid_status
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
        /* 24 Nov 2026: the FULL_E_TRANSFER / E_TRANSFER / visit encounters come from ONE indexed query (the same
           helper the list uses) instead of three correlated sub-selects in the JOIN, which re-scanned
           encounter_main and made the Transfer Details popup spin for a long time. */
        $row = $this->attachEncounterStatuses([$row])[0];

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

        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));
        $sql = "SELECT
                    DAY(r.referral_date) AS day_num,
                    COALESCE(r.rhie_transfer_type, 2) AS rhie_type,
                    COUNT(*) AS cnt
                FROM referral r
                WHERE r.deleted = 0
                  AND r.referral_date >= :from_dt
                  AND r.referral_date < :to_exclusive
                GROUP BY DAY(r.referral_date), COALESCE(r.rhie_transfer_type, 2)";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':from_dt' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ]);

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
    private function formatListRow(array $row, bool $deepExplain = true): array
    {
        $typeId = (int) ($row['rhie_transfer_type'] ?? 2);
        $statusId = (int) ($row['referral_status'] ?? 0);
        $transportId = (int) ($row['transport_type'] ?? 0);
        $statusInfo = $this->resolveStatusInfo($row, $deepExplain);
        $uploadedAt = $row['ft_rhie_uploaded_at'] ?? $row['rhie_uploaded_at'] ?? null;
        $isUploaded = ((int) ($statusInfo['rhie_status'] ?? 0)) === 1;
        $duration = RhieUploadDuration::fromTimestamps(
            isset($row['referral_date']) ? (string) $row['referral_date'] : null,
            $uploadedAt !== null ? (string) $uploadedAt : null,
            $isUploaded
        );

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
            'rhie_uploaded_at'       => $uploadedAt,
            'upload_minutes'         => $duration['minutes'],
            'upload_duration_label'  => $duration['label'],
            'upload_duration_state'  => $duration['state'],
            'transport_label'        => self::TRANSPORT[$transportId] ?? '—',
            'patient_name'           => trim((string) ($row['patient_name'] ?? '')) ?: 'Unknown',
            'upid'                   => $row['upid'] ?? null,
            'destination_facility'   => $row['destination_facility'] ?? '—',
            'caregiver_name'         => $row['caregiver_name'] ?? '—',
            'referral_reason'        => $row['referral_reason'] ?? '—',
            'receiving_clinician'    => $row['receiving_clinician_name'] ?? '',
            'ft_encount_id'          => $row['ft_encount_id'] ?? null,
            'et_encount_id'          => $row['et_encount_id'] ?? null,
            'nida'                   => $row['nida'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{rhie_status: int|null, rhie_status_label: string, cause: string, cause_code: string}
     */
    private function resolveStatusInfo(array $row, bool $deepExplain = true): array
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
        // Transfer-first: a patient who is not on the Client Registry yet is
        // NOT a problem anymore — the transfer is sent first and the patient
        // is registered right after. Do not block the status on upid_status.

        $requireVisit = RhieTransferUploadPolicy::requireVisitForUpload();

        // Visit-first only: do not block "Not queued" on visit when independent mode
        // (patient → transfer). Otherwise dashboard blames visit while sync can stage transfer.
        if ($requireVisit && $visitEncountId === '') {
            return $this->pendingCause(null, 'Visit encounter not created yet — RHIE generate batch has not staged this visit', 'no_visit_encounter');
        }
        if (!$hasTransferEncounter) {
            if ($deepExplain) {
                $gap = $this->explainMissingFullTransfer(
                    (int) ($row['client_id'] ?? 0),
                    (string) ($row['referral_date'] ?? '')
                );

                return $this->pendingCause(null, $gap['cause'], $gap['code']);
            }

            return $this->pendingCause(
                null,
                'Transfer encounter not queued yet — waiting for generate / sync (patient → transfer)',
                'no_encounter'
            );
        }
        if ($requireVisit && $visitStatus !== 1) {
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

    /**
     * Explain why FULL_E_TRANSFER is not staged yet (diagnosis / vitals / pending generate).
     *
     * @return array{cause: string, code: string}
     */
    private function explainMissingFullTransfer(int $clientId, string $referralDate): array
    {
        $date = date('Y-m-d', strtotime($referralDate));
        $next = date('Y-m-d', strtotime($date . ' +1 day'));   // 24 Nov 2026: date >= day AND date < next day (index-friendly; DATE(col) = ? scanned the whole table)
        if ($clientId <= 0 || $date === '1970-01-01') {
            return [
                'cause' => 'Transfer encounter not created yet — run generate-encounters batch',
                'code' => 'no_encounter',
            ];
        }

        try {
            $visitStmt = $this->conn->prepare(
                'SELECT COUNT(*) FROM clientts
                 WHERE client_id = ?
                   AND `date` >= ? AND `date` < ?
                   AND deleted = 0'
            );
            try {
                $visitStmt->execute([$clientId, $date, $next]);
            } catch (Throwable $e) {
                // Older schemas may lack clientts.deleted
                $visitStmt = $this->conn->prepare(
                    'SELECT COUNT(*) FROM clientts WHERE client_id = ? AND `date` >= ? AND `date` < ?'
                );
                $visitStmt->execute([$clientId, $date, $next]);
            }
            $hasVisit = (int) $visitStmt->fetchColumn() > 0;
            if (!$hasVisit) {
                return [
                    'cause' => 'Transfer not queued — no same-day clinic visit (open a visit on the referral date)',
                    'code' => 'no_same_day_visit',
                ];
            }

            $diagStmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM diag_client dc
                 INNER JOIN diags d ON d.id = dc.diag_id
                 WHERE dc.client_id = ?
                   AND dc.date >= ? AND dc.date < ?
                   AND dc.diag_id > 0
                   AND d.english IS NOT NULL
                   AND TRIM(d.english) != ''"
            );
            $diagStmt->execute([$clientId, $date, $next]);
            $hasDiag = (int) $diagStmt->fetchColumn() > 0;

            // Same vital set that staging requires (EncounterController).
            // Complaint (id 9) alone does NOT pass staging.
            $vitalStmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM vital_sign
                 WHERE patient_id = ?
                   AND `date` >= ? AND `date` < ?
                   AND vital_id IN (2, 3, 5, 11, 12, 20, 27, 29, 30)"
            );
            $vitalStmt->execute([$clientId, $date, $next]);
            $hasVitals = (int) $vitalStmt->fetchColumn() > 0;

            if (!$hasDiag && !$hasVitals) {
                return [
                    'cause' => 'Transfer not queued — add same-day diagnosis and vital signs, then run generate',
                    'code' => 'missing_diag_and_vitals',
                ];
            }
            if (!$hasDiag) {
                return [
                    'cause' => 'Transfer not queued — same-day diagnosis missing (required for Upload Manager staging)',
                    'code' => 'missing_diagnosis',
                ];
            }
            if (!$hasVitals) {
                return [
                    'cause' => 'Transfer not queued — same-day vital signs missing (required for staging; complaint alone is not enough)',
                    'code' => 'missing_vitals',
                ];
            }
        } catch (Throwable $ignored) {
        }

        return [
            'cause' => 'Transfer encounter not created yet — clinical data looks ready; wait for generate-encounters / Run generate now',
            'code' => 'no_encounter',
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
     * Batch-attach FT / E_TRANSFER / visit statuses for a page of referral rows.
     * Avoids correlated subqueries that re-scan encounter_main per list row.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function attachEncounterStatuses(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }

        $clientIds = [];
        $dates = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['client_id'] ?? 0);
            $date = date('Y-m-d', strtotime((string) ($row['referral_date'] ?? '')));
            if ($cid > 0 && $date !== '' && $date !== '1970-01-01') {
                $clientIds[$cid] = $cid;
                $dates[$date] = $date;
            }
        }
        if ($clientIds === [] || $dates === []) {
            foreach ($rows as &$row) {
                $row['ft_encount_id'] = null;
                $row['ft_rhie_status'] = null;
                $row['ft_rhie_uploaded_at'] = null;
                $row['et_encount_id'] = null;
                $row['et_rhie_status'] = null;
                $row['visit_encount_id'] = null;
                $row['visit_rhie_status'] = null;
            }
            unset($row);

            return $rows;
        }

        $inClients = implode(',', array_map('intval', $clientIds));
        $quotedDates = [];
        foreach ($dates as $d) {
            $quotedDates[] = $this->conn->quote($d);
        }
        $inDates = implode(',', $quotedDates);

        $map = [];
        $stmt = $this->conn->query(
            "SELECT client_id, `date` AS visit_date, type, encount_id, rhie_status, rhie_uploaded_at
             FROM encounter_main
             WHERE type IN ('FULL_E_TRANSFER', 'E_TRANSFER', 'VISIT_ENCOUNTER')
               AND client_id IN ({$inClients})
               AND `date` IN ({$inDates})
             ORDER BY FIELD(rhie_status, 1, 2, 3, 0), encount_id"
        );
        foreach (($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : []) as $em) {
            $key = ((int) $em['client_id']) . '|' . $em['visit_date'] . '|' . $em['type'];
            if (!isset($map[$key])) {
                $map[$key] = $em;
            }
        }

        foreach ($rows as &$row) {
            $cid = (int) ($row['client_id'] ?? 0);
            $date = date('Y-m-d', strtotime((string) ($row['referral_date'] ?? '')));
            $ft = $map[$cid . '|' . $date . '|FULL_E_TRANSFER'] ?? null;
            $et = $map[$cid . '|' . $date . '|E_TRANSFER'] ?? null;
            $ve = $map[$cid . '|' . $date . '|VISIT_ENCOUNTER'] ?? null;
            $row['ft_encount_id'] = $ft['encount_id'] ?? null;
            $row['ft_rhie_status'] = isset($ft['rhie_status']) ? (int) $ft['rhie_status'] : null;
            $row['ft_rhie_uploaded_at'] = $ft['rhie_uploaded_at'] ?? null;
            $row['et_encount_id'] = $et['encount_id'] ?? null;
            $row['et_rhie_status'] = isset($et['rhie_status']) ? (int) $et['rhie_status'] : null;
            $row['visit_encount_id'] = $ve['encount_id'] ?? null;
            $row['visit_rhie_status'] = isset($ve['rhie_status']) ? (int) $ve['rhie_status'] : null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Per-row indexed lookups for a detail row only.
     */
    private function encounterJoinSql(): string
    {
        return "
                LEFT JOIN encounter_main ft
                  ON ft.encount_id = (
                    SELECT em.encount_id FROM encounter_main em
                    WHERE em.client_id = r.client_id
                      AND em.date = DATE(r.referral_date)
                      AND em.type = 'FULL_E_TRANSFER'
                    ORDER BY FIELD(em.rhie_status, 1, 2, 3, 0), em.encount_id
                    LIMIT 1
                  )
                LEFT JOIN encounter_main et
                  ON et.encount_id = (
                    SELECT em.encount_id FROM encounter_main em
                    WHERE em.client_id = r.client_id
                      AND em.date = DATE(r.referral_date)
                      AND em.type = 'E_TRANSFER'
                    ORDER BY FIELD(em.rhie_status, 1, 2, 3, 0), em.encount_id
                    LIMIT 1
                  )
                LEFT JOIN encounter_main ve
                  ON ve.encount_id = (
                    SELECT em.encount_id FROM encounter_main em
                    WHERE em.client_id = r.client_id
                      AND em.date = DATE(r.referral_date)
                      AND em.type = 'VISIT_ENCOUNTER'
                    ORDER BY FIELD(em.rhie_status, 1, 2, 3, 0), em.encount_id
                    LIMIT 1
                  )";
    }

    /**
     * Date-bounded aggregates for summary / RHIE filters (params :enc_from, :enc_to).
     */
    private function encounterJoinSqlBounded(): string
    {
        return "
                LEFT JOIN (
                    SELECT client_id, `date` AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'FULL_E_TRANSFER'
                      AND `date` BETWEEN :enc_from AND :enc_to
                    GROUP BY client_id, `date`
                ) ft ON ft.client_id = r.client_id AND ft.visit_date = DATE(r.referral_date)
                LEFT JOIN (
                    SELECT client_id, `date` AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'E_TRANSFER'
                      AND `date` BETWEEN :enc_from AND :enc_to
                    GROUP BY client_id, `date`
                ) et ON et.client_id = r.client_id AND et.visit_date = DATE(r.referral_date)
                LEFT JOIN (
                    SELECT client_id, `date` AS visit_date,
                           SUBSTRING_INDEX(GROUP_CONCAT(encount_id ORDER BY FIELD(rhie_status, 1, 2, 3, 0)), ',', 1) AS encount_id,
                           CASE
                             WHEN SUM(rhie_status = 1) > 0 THEN 1
                             WHEN SUM(rhie_status = 2) > 0 THEN 2
                             WHEN SUM(rhie_status = 3) > 0 THEN 3
                             ELSE MAX(rhie_status)
                           END AS rhie_status
                    FROM encounter_main
                    WHERE type = 'VISIT_ENCOUNTER'
                      AND `date` BETWEEN :enc_from AND :enc_to
                    GROUP BY client_id, `date`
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
            'referral_type'            => $row['referral_type'] ?? null,
            'referral_reason_id'       => $row['referral_reason_id'] ?? null,
            'receiving_facility_id'    => $row['reference_hospital_id'] ?? null,
            'caregiver_id'             => $row['caregiver_id'] ?? null,
            'caregiver_contact'        => $row['caregiver_contact'] ?? null,
            'receiving_clinician_name' => $row['receiving_clinician_name'] ?? null,
            'receiving_clinician_title'=> $row['receiving_clinician_title'] ?? null,
            'receiving_service'        => $row['receiving_service'] ?? null,
            'provider_facility_id'     => $row['provider_facility_id'] ?? null,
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
                $sql .= ' AND ft.encount_id IS NULL';
            } else {
                $sql .= ' AND ft.rhie_status = :rhie_status';
                $params[':rhie_status'] = $rhieStatus;
            }
        }
        if ($upid !== null && trim($upid) !== '') {
            $sql .= ' AND up.upid LIKE :upid';
            $params[':upid'] = '%' . trim($upid) . '%';
        }
    }
}
