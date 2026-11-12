<?php

require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieUploadDuration.php';

/**
 * Read model for HIE Transfer Upload Manager (queues, counts, sync log).
 */
final class UploadManagerModel
{
    private PDO $db;
    private ?bool $hasSyncColumns = null;
    private ?bool $hasSyncLog = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<string, int>
     */
    public function getSummaryCounts(?string $from = null, ?string $to = null): array
    {
        $where = ["ft.type = 'FULL_E_TRANSFER'"];
        $params = [];

        $baseline = trim(RhieProcessingBaseline::onOrAfter('ft.date'));
        if ($baseline !== '') {
            $where[] = ltrim($baseline, ' AND');
        }
        if ($from !== null && $from !== '') {
            $where[] = 'ft.date >= :from';
            $params[':from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where[] = 'ft.date <= :to';
            $params[':to'] = $to;
        }

        $dirtyExpr = $this->hasSyncColumns()
            ? 'SUM(CASE WHEN ft.rhie_needs_resync = 1 THEN 1 ELSE 0 END)'
            : '0';

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN ft.rhie_status = " . RhieStatus::UPLOADED . " THEN 1 ELSE 0 END) AS uploaded,
                    SUM(CASE WHEN ft.rhie_status = " . RhieStatus::PENDING . " THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN ft.rhie_status = " . RhieStatus::ERROR . " THEN 1 ELSE 0 END) AS error,
                    {$dirtyExpr} AS needs_resync
                FROM encounter_main ft
                WHERE " . implode(' AND ', $where);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $timing = $this->getUploadDurationStats($from, $to);

        return [
            'total' => (int) ($row['total'] ?? 0),
            'uploaded' => (int) ($row['uploaded'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'error' => (int) ($row['error'] ?? 0),
            'needs_resync' => (int) ($row['needs_resync'] ?? 0),
            'avg_upload_minutes' => $timing['avg_minutes'],
            'min_upload_minutes' => $timing['min_minutes'],
            'max_upload_minutes' => $timing['max_minutes'],
            'upload_duration_sample' => $timing['sample'],
            'avg_upload_label' => $timing['avg_label'],
            'min_upload_label' => $timing['min_label'],
            'max_upload_label' => $timing['max_label'],
        ];
    }

    /**
     * @return array{avg_minutes:?int,min_minutes:?int,max_minutes:?int,sample:int,avg_label:string,min_label:string,max_label:string}
     */
    private function getUploadDurationStats(?string $from, ?string $to): array
    {
        $where = ["ft.type = 'FULL_E_TRANSFER'", 'ft.rhie_status = ' . RhieStatus::UPLOADED];
        $params = [];
        $baseline = trim(RhieProcessingBaseline::onOrAfter('ft.date'));
        if ($baseline !== '') {
            $where[] = ltrim($baseline, ' AND');
        }
        if ($from !== null && $from !== '') {
            $where[] = 'ft.date >= :from';
            $params[':from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where[] = 'ft.date <= :to';
            $params[':to'] = $to;
        }

        $sql = "SELECT
                    AVG(mins) AS avg_m,
                    MIN(mins) AS min_m,
                    MAX(mins) AS max_m,
                    COUNT(*) AS sample
                FROM (
                    SELECT TIMESTAMPDIFF(MINUTE, r.referral_date, ft.rhie_uploaded_at) AS mins
                    FROM encounter_main ft
                    INNER JOIN referral r
                        ON r.client_id = ft.client_id
                       AND r.deleted = 0
                       AND r.referral_date >= CONCAT(ft.date, ' 00:00:00')
                       AND r.referral_date < DATE_ADD(ft.date, INTERVAL 1 DAY)
                    WHERE " . implode(' AND ', $where) . "
                      AND ft.rhie_uploaded_at IS NOT NULL
                      AND ft.rhie_uploaded_at >= r.referral_date
                ) t
                WHERE mins IS NOT NULL";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $ignored) {
            $row = [];
        }

        return RhieUploadDuration::summarizeStats([
            'avg' => $row['avg_m'] ?? null,
            'min' => $row['min_m'] ?? null,
            'max' => $row['max_m'] ?? null,
            'sample' => (int) ($row['sample'] ?? 0),
        ]);
    }

    /**
     * Global last success / last failure (not limited by date filters).
     * Helps see when HIE sending stopped working.
     *
     * @return array<string, mixed>
     */
    public function getUploadHealth(): array
    {
        $baseline = trim(RhieProcessingBaseline::onOrAfter('ft.date'));
        $baselineSql = $baseline !== '' ? ' AND ' . ltrim($baseline, ' AND') : '';

        $transferIdCol = $this->columnExists('referral', 'transfer_id')
            ? 'r.transfer_id'
            : "'' AS transfer_id";

        $actionSelect = $this->hasSyncColumns() ? 'ft.rhie_last_sync_action' : 'NULL AS rhie_last_sync_action';

        $lastOk = null;
        $sqlOk = "SELECT
                    ft.encount_id,
                    ft.date AS visit_date,
                    ft.rhie_uploaded_at,
                    {$actionSelect},
                    p.beneficiary AS patient_name,
                    up.upid,
                    {$transferIdCol}
                  FROM encounter_main ft
                  LEFT JOIN patients p ON p.patient_id = ft.client_id
                  LEFT JOIN upid_patients up ON up.patient_id = ft.client_id
                  LEFT JOIN referral r
                    ON r.client_id = ft.client_id
                   AND DATE(r.referral_date) = ft.date
                   AND r.deleted = 0
                  WHERE ft.type = 'FULL_E_TRANSFER'
                    AND ft.rhie_status = " . RhieStatus::UPLOADED . "
                    AND ft.rhie_uploaded_at IS NOT NULL
                    {$baselineSql}
                  ORDER BY ft.rhie_uploaded_at DESC
                  LIMIT 1";
        $stmt = $this->db->query($sqlOk);
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (is_array($row)) {
            $lastOk = [
                'at' => $row['rhie_uploaded_at'],
                'visit_date' => $row['visit_date'],
                'patient_name' => $row['patient_name'] ?? null,
                'upid' => $row['upid'] ?? null,
                'transfer_id' => $row['transfer_id'] ?? null,
                'encount_id' => $row['encount_id'],
                'sync_action' => $row['rhie_last_sync_action'] ?? null,
            ];
        }

        $lastFail = null;
        if ($this->hasSyncLogTable()) {
            $stmtFail = $this->db->query(
                "SELECT created_at, encount_id, sync_action, http_status, error_message, transfer_id
                 FROM rhie_upload_sync_log
                 WHERE success = 0
                   AND sync_action IN ('create', 'update')
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $failRow = $stmtFail ? $stmtFail->fetch(PDO::FETCH_ASSOC) : false;
            if (is_array($failRow)) {
                $lastFail = [
                    'at' => $failRow['created_at'],
                    'encount_id' => $failRow['encount_id'],
                    'sync_action' => $failRow['sync_action'],
                    'http_status' => $failRow['http_status'],
                    'error' => $failRow['error_message'],
                    'transfer_id' => $failRow['transfer_id'],
                ];
            }
        }

        if ($lastFail === null && $this->hasSyncColumns()) {
            $sqlFail = "SELECT
                          ft.encount_id,
                          ft.rhie_last_attempt_at,
                          ft.rhie_last_error,
                          ft.rhie_last_http_status,
                          ft.rhie_last_sync_action,
                          p.beneficiary AS patient_name,
                          {$transferIdCol}
                        FROM encounter_main ft
                        LEFT JOIN patients p ON p.patient_id = ft.client_id
                        LEFT JOIN referral r
                          ON r.client_id = ft.client_id
                         AND DATE(r.referral_date) = ft.date
                         AND r.deleted = 0
                        WHERE ft.type = 'FULL_E_TRANSFER'
                          AND ft.rhie_status = " . RhieStatus::ERROR . "
                          AND ft.rhie_last_attempt_at IS NOT NULL
                          {$baselineSql}
                        ORDER BY ft.rhie_last_attempt_at DESC
                        LIMIT 1";
            $stmt2 = $this->db->query($sqlFail);
            $failRow2 = $stmt2 ? $stmt2->fetch(PDO::FETCH_ASSOC) : false;
            if (is_array($failRow2)) {
                $lastFail = [
                    'at' => $failRow2['rhie_last_attempt_at'],
                    'encount_id' => $failRow2['encount_id'],
                    'sync_action' => $failRow2['rhie_last_sync_action'],
                    'http_status' => $failRow2['rhie_last_http_status'],
                    'error' => $failRow2['rhie_last_error'],
                    'transfer_id' => $failRow2['transfer_id'] ?? null,
                    'patient_name' => $failRow2['patient_name'] ?? null,
                ];
            }
        }

        return [
            'last_success' => $lastOk,
            'last_failure' => $lastFail,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTransfers(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);

        $hashCol = $this->hasSyncColumns() ? 'ft.rhie_content_hash' : 'NULL AS rhie_content_hash';
        $dirtyCol = $this->hasSyncColumns() ? 'ft.rhie_needs_resync' : '0 AS rhie_needs_resync';
        $errorCol = $this->hasSyncColumns() ? 'ft.rhie_last_error' : 'NULL AS rhie_last_error';
        $httpCol = $this->hasSyncColumns() ? 'ft.rhie_last_http_status' : 'NULL AS rhie_last_http_status';
        $actionCol = $this->hasSyncColumns() ? 'ft.rhie_last_sync_action' : 'NULL AS rhie_last_sync_action';
        $attemptCol = $this->hasSyncColumns() ? 'ft.rhie_last_attempt_at' : 'NULL AS rhie_last_attempt_at';

        $transferIdCol = $this->columnExists('referral', 'transfer_id')
            ? 'r.transfer_id'
            : "'' AS transfer_id";

        $where = ["ft.type = 'FULL_E_TRANSFER'"];
        $params = [];

        $baseline = trim(RhieProcessingBaseline::onOrAfter('ft.date'));
        if ($baseline !== '') {
            $where[] = ltrim($baseline, ' AND');
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status === 'uploaded') {
            $where[] = 'ft.rhie_status = ' . RhieStatus::UPLOADED;
        } elseif ($status === 'pending') {
            $where[] = 'ft.rhie_status = ' . RhieStatus::PENDING;
        } elseif ($status === 'error') {
            $where[] = 'ft.rhie_status = ' . RhieStatus::ERROR;
        } elseif ($status === 'needs_resync' && $this->hasSyncColumns()) {
            $where[] = 'ft.rhie_needs_resync = 1';
        }

        if (!empty($filters['from'])) {
            $where[] = 'ft.date >= :from';
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = 'ft.date <= :to';
            $params[':to'] = $filters['to'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(ft.encount_id LIKE :q OR up.upid LIKE :q OR p.beneficiary LIKE :q OR r.transfer_id LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }

        $sql = "SELECT
                    ft.encount_id,
                    ft.client_id,
                    ft.date AS visit_date,
                    ft.rhie_status,
                    ft.rhie_uploaded_at,
                    {$hashCol},
                    {$dirtyCol},
                    {$errorCol},
                    {$httpCol},
                    {$actionCol},
                    {$attemptCol},
                    up.upid,
                    up.status AS upid_status,
                    p.beneficiary AS patient_name,
                    {$transferIdCol},
                    r.referral_date,
                    r.id AS referral_id,
                    ve.encount_id AS parent_visit_id,
                    ve.rhie_status AS visit_rhie_status
                FROM encounter_main ft
                LEFT JOIN upid_patients up ON up.patient_id = ft.client_id
                LEFT JOIN patients p ON p.patient_id = ft.client_id
                LEFT JOIN referral r
                    ON r.client_id = ft.client_id
                   AND DATE(r.referral_date) = ft.date
                   AND r.deleted = 0
                LEFT JOIN encounter_main ve
                    ON ve.client_id = ft.client_id
                   AND ve.date = ft.date
                   AND ve.type = 'VISIT_ENCOUNTER'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ft.date DESC, ft.client_id DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['rhie_status'] = (int) ($row['rhie_status'] ?? 0);
            $row['rhie_needs_resync'] = (int) ($row['rhie_needs_resync'] ?? 0);
            $row['status_label'] = $this->statusLabel(
                (int) $row['rhie_status'],
                (int) $row['rhie_needs_resync']
            );
            $row['cause'] = $this->resolveCause($row);
            $started = $row['referral_date'] ?? ($row['visit_date'] ? ((string) $row['visit_date'] . ' 00:00:00') : null);
            $duration = RhieUploadDuration::fromTimestamps(
                $started !== null ? (string) $started : null,
                isset($row['rhie_uploaded_at']) ? (string) $row['rhie_uploaded_at'] : null,
                (int) $row['rhie_status'] === RhieStatus::UPLOADED
            );
            $row['upload_minutes'] = $duration['minutes'];
            $row['upload_duration_label'] = $duration['label'];
            $row['upload_duration_state'] = $duration['state'];
        }
        unset($row);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSyncLog(int $limit = 40, ?string $encountId = null): array
    {
        if (!$this->hasSyncLogTable()) {
            return [];
        }

        $limit = max(1, min(200, $limit));
        if ($encountId !== null && $encountId !== '') {
            $stmt = $this->db->prepare(
                "SELECT * FROM rhie_upload_sync_log
                 WHERE encount_id = :encount_id
                 ORDER BY id DESC LIMIT {$limit}"
            );
            $stmt->execute([':encount_id' => $encountId]);
        } else {
            $stmt = $this->db->query(
                "SELECT * FROM rhie_upload_sync_log ORDER BY id DESC LIMIT {$limit}"
            );
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            if (!empty($row['payload_summary']) && is_string($row['payload_summary'])) {
                $decoded = json_decode($row['payload_summary'], true);
                $row['payload_summary'] = is_array($decoded) ? $decoded : $row['payload_summary'];
            }
        }
        unset($row);

        return $rows;
    }

    public function hasSyncColumns(): bool
    {
        if ($this->hasSyncColumns !== null) {
            return $this->hasSyncColumns;
        }
        $this->hasSyncColumns = $this->columnExists('encounter_main', 'rhie_content_hash');

        return $this->hasSyncColumns;
    }

    public function hasSyncLogTable(): bool
    {
        if ($this->hasSyncLog !== null) {
            return $this->hasSyncLog;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rhie_upload_sync_log'"
        );
        $stmt->execute();
        $this->hasSyncLog = ((int) $stmt->fetchColumn()) > 0;

        return $this->hasSyncLog;
    }

    private function statusLabel(int $status, int $needsResync): string
    {
        if ($needsResync === 1) {
            return 'Needs resync';
        }

        return match ($status) {
            RhieStatus::UPLOADED => 'Uploaded',
            RhieStatus::PENDING => 'Pending',
            RhieStatus::ERROR => 'Error',
            default => 'Legacy/Other',
        };
    }

    /**
     * @param array<string, mixed> $row
     */
    private function resolveCause(array $row): string
    {
        $lastError = trim((string) ($row['rhie_last_error'] ?? ''));
        if ($lastError !== '') {
            return $lastError;
        }

        if ((int) ($row['rhie_needs_resync'] ?? 0) === 1) {
            return 'Local data changed — waiting to update HIE';
        }

        $status = (int) ($row['rhie_status'] ?? 0);
        if ($status === RhieStatus::UPLOADED) {
            return 'Synced to HIE';
        }
        if ($status === RhieStatus::PENDING) {
            $transferId = trim((string) ($row['transfer_id'] ?? ''));
            if ($transferId === '') {
                return 'Missing transfer_id — collect ID first';
            }
            if ((int) ($row['visit_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
                return 'Visit encounter not uploaded yet';
            }
            if ((int) ($row['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
                return 'Patient not registered on HIE';
            }

            return 'Queued for create/update upload';
        }
        if ($status === RhieStatus::ERROR) {
            return 'Last upload failed — use Retry / Preview';
        }

        return 'Not tracked';
    }

    /**
     * EMR referrals that appear on Transfers Dashboard but are not FULL_E_TRANSFER yet,
     * with the first failing staging gate (same order as generate).
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listUnstagedReferrals(array $filters = [], int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        if ($from === '') {
            $from = date('Y-m-d');
        }
        if ($to === '') {
            $to = date('Y-m-d');
        }
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

        $hasTransferId = $this->columnExists('referral', 'transfer_id');
        $transferIdCol = $hasTransferId
            ? 'r.transfer_id'
            : "'' AS transfer_id";

        $diagDeleted = $this->columnExists('diag_client', 'deleted')
            ? 'AND dc.deleted = 0'
            : '';

        $params = [
            ':from_date' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ];
        $qSql = '';
        if (!empty($filters['q'])) {
            $transferQ = $hasTransferId ? ' OR r.transfer_id LIKE :q' : '';
            $qSql = " AND (up.upid LIKE :q OR p.beneficiary LIKE :q{$transferQ} OR CAST(r.id AS CHAR) LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }

        $sql = "SELECT
                    r.id AS referral_id,
                    r.client_id,
                    DATE(r.referral_date) AS visit_date,
                    r.referral_date,
                    {$transferIdCol},
                    up.upid,
                    up.status AS upid_status,
                    p.beneficiary AS patient_name,
                    CASE
                        WHEN up.upid IS NULL OR TRIM(up.upid) = '' THEN 'missing_upid'
                        WHEN up.upid LIKE 'UP%' THEN 'placeholder_upid'
                        WHEN r.referral_reason_id IS NULL OR TRIM(CAST(r.referral_reason_id AS CHAR)) = '' THEN 'missing_referral_reason'
                        WHEN NOT EXISTS (
                            SELECT 1 FROM clientts c
                            WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                        ) THEN 'no_same_day_visit'
                        WHEN NOT EXISTS (
                            SELECT 1 FROM encounter_main ve
                            WHERE ve.client_id = r.client_id
                              AND ve.type = 'VISIT_ENCOUNTER'
                              AND ve.date = DATE(r.referral_date)
                        ) THEN 'no_visit_encounter'
                        WHEN NOT EXISTS (
                            SELECT 1 FROM diag_client dc
                            INNER JOIN diags d ON d.id = dc.diag_id
                            WHERE dc.client_id = r.client_id
                              AND DATE(dc.date) = DATE(r.referral_date)
                              {$diagDeleted}
                              AND dc.diag_id > 0
                              AND d.english IS NOT NULL
                              AND TRIM(d.english) != ''
                        ) THEN 'no_same_day_diagnosis'
                        WHEN NOT EXISTS (
                            SELECT 1 FROM vital_sign vs
                            WHERE vs.patient_id = r.client_id
                              AND DATE(vs.date) = DATE(r.referral_date)
                              AND vs.vital_id IN (2, 3, 5, 8, 9, 11, 12, 20, 27, 29, 30)
                        ) THEN 'no_same_day_vitals'
                        ELSE 'ready_to_stage'
                    END AS gap_code
                FROM referral r
                LEFT JOIN upid_patients up ON up.patient_id = r.client_id
                LEFT JOIN patients p ON p.patient_id = r.client_id
                WHERE r.deleted = 0
                  AND r.referral_date >= :from_date
                  AND r.referral_date < :to_exclusive
                  AND NOT EXISTS (
                      SELECT 1 FROM encounter_main ft
                      WHERE ft.client_id = r.client_id
                        AND ft.date = DATE(r.referral_date)
                        AND ft.type = 'FULL_E_TRANSFER'
                  )
                  {$qSql}
                ORDER BY r.referral_date DESC, r.id DESC
                LIMIT {$limit}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $gap = (string) ($row['gap_code'] ?? 'no_encounter');
            $row['row_kind'] = 'unstaged_referral';
            $row['encount_id'] = 'unstaged:' . (int) ($row['referral_id'] ?? 0);
            $row['rhie_status'] = null;
            $row['rhie_needs_resync'] = 0;
            $row['status_label'] = 'Not staged';
            $row['gap_code'] = $gap;
            $row['cause'] = $this->gapCauseLabel($gap);
            $row['upload_minutes'] = null;
            $row['upload_duration_label'] = '—';
            $row['upload_duration_state'] = 'waiting';
            $row['rhie_last_sync_action'] = null;
            $row['rhie_last_http_status'] = null;
            $row['parent_visit_id'] = null;
            $row['visit_rhie_status'] = null;
        }
        unset($row);

        return $rows;
    }

    public function gapCauseLabel(string $gapCode): string
    {
        return match ($gapCode) {
            'missing_upid' => 'Patient not in upid_patients — register / link UPID',
            'placeholder_upid' => 'Placeholder UPID (UP…) — register patient on HIE first',
            'missing_referral_reason' => 'Missing referral reason on the transfer form',
            'no_same_day_visit' => 'No same-day clinic visit (clientts) — open a visit on the referral date',
            'no_visit_encounter' => 'Missing VISIT_ENCOUNTER — Start / restart all services, then Run generate now',
            'no_same_day_diagnosis' => 'No same-day diagnosis — add diagnostic before transfer can stage',
            'no_same_day_vitals' => 'No same-day vitals/complaint — add vitals (and complaint) on the referral date',
            'ready_to_stage' => 'Clinical data ready — click Run generate now / wait for rhie-sync',
            default => 'Not staged for HIE yet — check visit, diagnosis, vitals, UPID',
        };
    }

    /**
     * Bridge EMR referrals (Transfers Dashboard) vs staged FULL_E_TRANSFER (this page).
     *
     * @return array{referrals:int,staged:int,not_staged:int,from:?string,to:?string,why_not_staged?:array<string,int>}
     */
    public function getReferralBridgeStats(?string $from = null, ?string $to = null, bool $includeWhy = true): array
    {
        $from = ($from !== null && $from !== '') ? $from : date('Y-m-d');
        $to = ($to !== null && $to !== '') ? $to : date('Y-m-d');
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

        // Prefer range on referral_date (sargable) over DATE(referral_date) BETWEEN.
        $sql = "SELECT
                    COUNT(*) AS referrals,
                    SUM(CASE WHEN EXISTS (
                        SELECT 1 FROM encounter_main ft
                        WHERE ft.client_id = r.client_id
                          AND ft.date = DATE(r.referral_date)
                          AND ft.type = 'FULL_E_TRANSFER'
                    ) THEN 1 ELSE 0 END) AS staged,
                    SUM(CASE WHEN NOT EXISTS (
                        SELECT 1 FROM encounter_main ft
                        WHERE ft.client_id = r.client_id
                          AND ft.date = DATE(r.referral_date)
                          AND ft.type = 'FULL_E_TRANSFER'
                    ) THEN 1 ELSE 0 END) AS not_staged
                FROM referral r
                WHERE r.deleted = 0
                  AND r.referral_date >= :from_date
                  AND r.referral_date < :to_exclusive";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from_date' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $out = [
            'referrals' => (int) ($row['referrals'] ?? 0),
            'staged' => (int) ($row['staged'] ?? 0),
            'not_staged' => (int) ($row['not_staged'] ?? 0),
            'from' => $from,
            'to' => $to,
        ];

        if ($includeWhy && $out['not_staged'] > 0) {
            $out['why_not_staged'] = $this->explainWhyNotStaged($from, $to);
        } else {
            $out['why_not_staged'] = [];
        }

        return $out;
    }

    /**
     * Why EMR referrals in range are not FULL_E_TRANSFER yet (same gates as generate).
     * Single aggregate query — no per-row PHP loop / correlated COUNT(*).
     *
     * @return array<string, int>
     */
    public function explainWhyNotStaged(string $from, string $to): array
    {
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

        $sql = "SELECT
                    SUM(CASE WHEN EXISTS (
                        SELECT 1 FROM encounter_main ft0
                        WHERE ft0.client_id = r.client_id
                          AND ft0.date = DATE(r.referral_date)
                          AND ft0.type = 'FULL_E_TRANSFER'
                    ) THEN 1 ELSE 0 END) AS already_staged,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' THEN 1 ELSE 0 END) AS missing_upid,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' THEN 0
                        WHEN u.upid LIKE 'UP%' THEN 1 ELSE 0 END) AS placeholder_upid,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 1 ELSE 0 END) AS missing_referral_reason,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM clientts c
                           WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                         ) THEN 1 ELSE 0 END) AS no_same_day_visit,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM clientts c
                           WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM encounter_main ve
                           WHERE ve.client_id = r.client_id
                             AND ve.type = 'VISIT_ENCOUNTER'
                             AND ve.date = DATE(r.referral_date)
                         ) THEN 1 ELSE 0 END) AS no_visit_encounter,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM clientts c
                           WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM encounter_main ve
                           WHERE ve.client_id = r.client_id
                             AND ve.type = 'VISIT_ENCOUNTER'
                             AND ve.date = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM diag_client dc
                           INNER JOIN diags d ON d.id = dc.diag_id
                           WHERE dc.client_id = r.client_id
                             AND DATE(dc.date) = DATE(r.referral_date)
                             AND dc.deleted = 0
                             AND dc.diag_id > 0
                             AND d.english IS NOT NULL
                             AND TRIM(d.english) != ''
                         ) THEN 1 ELSE 0 END) AS no_same_day_diagnosis,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM clientts c
                           WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM encounter_main ve
                           WHERE ve.client_id = r.client_id
                             AND ve.type = 'VISIT_ENCOUNTER'
                             AND ve.date = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM diag_client dc
                           INNER JOIN diags d ON d.id = dc.diag_id
                           WHERE dc.client_id = r.client_id
                             AND DATE(dc.date) = DATE(r.referral_date)
                             AND dc.deleted = 0
                             AND dc.diag_id > 0
                             AND d.english IS NOT NULL
                             AND TRIM(d.english) != ''
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM vital_sign vs
                           WHERE vs.patient_id = r.client_id
                             AND DATE(vs.date) = DATE(r.referral_date)
                             AND vs.vital_id IN (2, 3, 5, 8, 9, 11, 12, 20, 27, 29, 30)
                         ) THEN 1 ELSE 0 END) AS no_same_day_vitals,
                    SUM(CASE
                        WHEN EXISTS (
                          SELECT 1 FROM encounter_main ft0
                          WHERE ft0.client_id = r.client_id
                            AND ft0.date = DATE(r.referral_date)
                            AND ft0.type = 'FULL_E_TRANSFER'
                        ) THEN 0
                        WHEN u.upid IS NULL OR TRIM(u.upid) = '' OR u.upid LIKE 'UP%' THEN 0
                        WHEN r.referral_reason_id IS NULL OR TRIM(r.referral_reason_id) = '' THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM clientts c
                           WHERE c.client_id = r.client_id AND DATE(c.date) = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM encounter_main ve
                           WHERE ve.client_id = r.client_id
                             AND ve.type = 'VISIT_ENCOUNTER'
                             AND ve.date = DATE(r.referral_date)
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM diag_client dc
                           INNER JOIN diags d ON d.id = dc.diag_id
                           WHERE dc.client_id = r.client_id
                             AND DATE(dc.date) = DATE(r.referral_date)
                             AND dc.deleted = 0
                             AND dc.diag_id > 0
                             AND d.english IS NOT NULL
                             AND TRIM(d.english) != ''
                         ) THEN 0
                        WHEN NOT EXISTS (
                           SELECT 1 FROM vital_sign vs
                           WHERE vs.patient_id = r.client_id
                             AND DATE(vs.date) = DATE(r.referral_date)
                             AND vs.vital_id IN (2, 3, 5, 8, 9, 11, 12, 20, 27, 29, 30)
                         ) THEN 0
                        ELSE 1 END) AS ready_to_stage
                FROM referral r
                LEFT JOIN upid_patients u ON u.patient_id = r.client_id
                WHERE r.deleted = 0
                  AND r.referral_date >= :from_date
                  AND r.referral_date < :to_exclusive";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from_date' => $from . ' 00:00:00',
            ':to_exclusive' => $toExclusive . ' 00:00:00',
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'already_staged' => (int) ($row['already_staged'] ?? 0),
            'missing_upid' => (int) ($row['missing_upid'] ?? 0),
            'placeholder_upid' => (int) ($row['placeholder_upid'] ?? 0),
            'missing_referral_reason' => (int) ($row['missing_referral_reason'] ?? 0),
            'no_same_day_visit' => (int) ($row['no_same_day_visit'] ?? 0),
            'no_visit_encounter' => (int) ($row['no_visit_encounter'] ?? 0),
            'no_same_day_diagnosis' => (int) ($row['no_same_day_diagnosis'] ?? 0),
            'no_same_day_vitals' => (int) ($row['no_same_day_vitals'] ?? 0),
            'ready_to_stage' => (int) ($row['ready_to_stage'] ?? 0),
        ];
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
}
