<?php

/**
 * Today-first sync priority: hot window uploads/staging before historical backfill.
 *
 * Transfer stays dependent on visit (and clinical on transfer) via existing JOINs —
 * this only changes *order* within each batch, not eligibility gates.
 *
 * Env: RHIE_HOT_DAYS (default 1 = calendar today only).
 */
final class RhieSyncPriority
{
    public const SCOPE_HOT = 'hot';
    public const SCOPE_BACKFILL = 'backfill';
    public const SCOPE_ALL = 'all';

    /** @var int|null */
    private static $hotDays = null;

    public static function hotDays(): int
    {
        if (self::$hotDays === null) {
            $raw = getenv('RHIE_HOT_DAYS');
            $n = ($raw === false || $raw === '') ? 1 : (int) $raw;
            self::$hotDays = max(1, min(30, $n));
        }

        return self::$hotDays;
    }

    /** Inclusive start of hot window (Y-m-d). */
    public static function hotSinceDate(?string $today = null): string
    {
        $today = $today ?: date('Y-m-d');
        $days = self::hotDays();

        if ($days <= 1) {
            return $today;
        }

        return date('Y-m-d', strtotime($today . ' -' . ($days - 1) . ' days'));
    }

    /**
     * SQL AND fragment: date column inside the hot window (inclusive).
     */
    public static function sqlHotDateFilter(string $dateColumn): string
    {
        return ' AND ' . $dateColumn . ' >= ' . self::quote(self::hotSinceDate());
    }

    public static function today(?string $today = null): string
    {
        return $today ?: date('Y-m-d');
    }

    /**
     * Resolve [from, to] inclusive for generate scope.
     *
     * @return array{0: string, 1: string, 2: string} from, to, scope
     */
    public static function resolveGenerateRange(string $baselineStart, string $scope = self::SCOPE_ALL, ?string $today = null): array
    {
        $scope = strtolower(trim($scope));
        if (!in_array($scope, [self::SCOPE_HOT, self::SCOPE_BACKFILL, self::SCOPE_ALL], true)) {
            $scope = self::SCOPE_ALL;
        }

        $today = self::today($today);
        $hotSince = self::hotSinceDate($today);
        $baseline = $baselineStart !== '' ? $baselineStart : $hotSince;

        if ($scope === self::SCOPE_HOT) {
            $from = max($baseline, $hotSince);
            return [$from, $today, $scope];
        }

        if ($scope === self::SCOPE_BACKFILL) {
            $backfillEnd = date('Y-m-d', strtotime($hotSince . ' -1 day'));
            if ($baseline > $backfillEnd) {
                // Nothing older than hot window
                return [$baseline, $baseline, $scope];
            }
            return [$baseline, $backfillEnd, $scope];
        }

        return [$baseline, $today, $scope];
    }

    /**
     * SQL ORDER BY fragment: hot dates first (newest within hot), then older ASC.
     * Extra columns appended after priority (e.g. client_id, id).
     */
    public static function sqlOrderByDate(string $dateColumn, string ...$tieBreakers): string
    {
        $hot = self::quote(self::hotSinceDate());
        $parts = [
            "({$dateColumn} < {$hot}) ASC",
            "CASE WHEN {$dateColumn} >= {$hot} THEN {$dateColumn} END DESC",
            "CASE WHEN {$dateColumn} < {$hot} THEN {$dateColumn} END ASC",
        ];
        foreach ($tieBreakers as $col) {
            $col = trim($col);
            if ($col !== '') {
                $parts[] = $col;
            }
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    /**
     * Status-aware pending queue: PENDING → ERROR → other, then hot-first dates.
     */
    public static function sqlOrderByStatusThenDate(
        string $statusColumn,
        int $pendingStatus,
        int $errorStatus,
        string $dateColumn,
        string ...$tieBreakers
    ): string {
        $hot = self::quote(self::hotSinceDate());
        $parts = [
            "CASE WHEN {$statusColumn} = {$pendingStatus} THEN 0"
                . " WHEN {$statusColumn} = {$errorStatus} THEN 1"
                . ' ELSE 2 END',
            "({$dateColumn} < {$hot}) ASC",
            "CASE WHEN {$dateColumn} >= {$hot} THEN {$dateColumn} END DESC",
            "CASE WHEN {$dateColumn} < {$hot} THEN {$dateColumn} END ASC",
        ];
        foreach ($tieBreakers as $col) {
            $col = trim($col);
            if ($col !== '') {
                $parts[] = $col;
            }
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    /**
     * Patients with a referral in the hot window first (for client registry).
     */
    public static function sqlOrderByRecentReferral(string $patientIdColumn, string ...$tieBreakers): string
    {
        $hot = self::quote(self::hotSinceDate());
        $parts = [
            "(NOT EXISTS (
                SELECT 1 FROM referral rh
                WHERE rh.client_id = {$patientIdColumn}
                  AND rh.deleted = 0
                  AND DATE(rh.referral_date) >= {$hot}
            )) ASC",
        ];
        foreach ($tieBreakers as $col) {
            $col = trim($col);
            if ($col !== '') {
                $parts[] = $col;
            }
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    /**
     * Visit queue: same-day transfer patients first (referral / FULL_E_TRANSFER),
     * then PENDING before ERROR, then hot-first dates.
     *
     * Speeds ambulance / transfer path — visit must upload before FULL_E_TRANSFER.
     */
    public static function sqlOrderByTransferLinkedVisit(
        string $clientIdColumn,
        string $dateColumn,
        string $statusColumn,
        int $pendingStatus,
        int $errorStatus,
        string ...$tieBreakers
    ): string {
        $hot = self::quote(self::hotSinceDate());
        $parts = [
            // 0 = has same-day referral (transfer patient)
            "(NOT EXISTS (
                SELECT 1 FROM referral rh
                WHERE rh.client_id = {$clientIdColumn}
                  AND rh.deleted = 0
                  AND DATE(rh.referral_date) = {$dateColumn}
            )) ASC",
            // 0 = has staged/pending FULL_E_TRANSFER same day
            "(NOT EXISTS (
                SELECT 1 FROM encounter_main ft
                WHERE ft.client_id = {$clientIdColumn}
                  AND ft.date = {$dateColumn}
                  AND ft.type = 'FULL_E_TRANSFER'
            )) ASC",
            "CASE WHEN {$statusColumn} = {$pendingStatus} THEN 0"
                . " WHEN {$statusColumn} = {$errorStatus} THEN 1"
                . ' ELSE 2 END',
            "({$dateColumn} < {$hot}) ASC",
            "CASE WHEN {$dateColumn} >= {$hot} THEN {$dateColumn} END DESC",
            "CASE WHEN {$dateColumn} < {$hot} THEN {$dateColumn} END ASC",
        ];
        foreach ($tieBreakers as $col) {
            $col = trim($col);
            if ($col !== '') {
                $parts[] = $col;
            }
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    private static function quote(string $date): string
    {
        return "'" . str_replace("'", "''", $date) . "'";
    }
}
