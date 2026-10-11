<?php

/**
 * Enforces the intentional business rule: RHIE uploads are limited to referred patients.
 *
 * Do NOT remove or bypass these helpers — INNER JOIN referral is required by policy.
 *
 * Also enforces the configurable upload.min_referral_date cutover from rebuild.php:
 * only referrals with DATE(referral_date) >= min_referral_date are eligible.
 * Disable by setting upload.min_referral_date to null or ''.
 */
final class RhieReferralScope
{
    private const MIN_DATE_PLACEHOLDER = ':rhie_min_referral_date';

    /** @var array{min_referral_date: ?string}|null */
    private static ?array $uploadConfig = null;

    /**
     * @return array{min_referral_date: ?string}
     */
    public static function uploadConfig(): array
    {
        if (self::$uploadConfig === null) {
            $rebuild = require dirname(__DIR__) . '/config/rebuild.php';
            $upload = is_array($rebuild['upload'] ?? null) ? $rebuild['upload'] : [];
            $raw = $upload['min_referral_date'] ?? null;

            if ($raw === null || $raw === '') {
                self::$uploadConfig = ['min_referral_date' => null];
            } elseif (is_string($raw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                self::$uploadConfig = ['min_referral_date' => $raw];
            } else {
                throw new RuntimeException(
                    'rebuild.php upload.min_referral_date must be YYYY-MM-DD, null, or empty string.'
                );
            }
        }

        return self::$uploadConfig;
    }

    /**
     * Configured minimum referral date, or null when the filter is disabled.
     */
    public static function minReferralDate(): ?string
    {
        return self::uploadConfig()['min_referral_date'];
    }

    public static function hasMinReferralDate(): bool
    {
        return self::minReferralDate() !== null;
    }

    /**
     * Raise a generation start date to at least the configured min referral date.
     * Used with PDO bound parameters (e.g. BETWEEN ? AND CURRENT_DATE()).
     */
    public static function clampStartDate(string $startDate): string
    {
        $min = self::minReferralDate();
        if ($min === null) {
            return $startDate;
        }

        return $startDate > $min ? $startDate : $min;
    }

    /**
     * SQL fragment for ON / WHERE: alias.client_id + deleted + optional min date.
     *
     * @param string $clientColumn e.g. 'up.patient_id'
     * @param string $alias        referral table alias (default r)
     */
    public static function onReferral(string $clientColumn, string $alias = 'r'): string
    {
        return "{$alias}.client_id = {$clientColumn} AND {$alias}.deleted = 0"
            . self::andReferralDateOnOrAfter("{$alias}.referral_date");
    }

    /**
     * SQL AND fragment: DATE(dateColumn) >= configured min (empty when disabled).
     *
     * Date is taken from validated config (YYYY-MM-DD only). Prefer
     * {@see bindMinReferralDate()} / {@see andReferralDateOnOrAfterBound()}
     * in prepared statements that already use parameter binding.
     */
    public static function andReferralDateOnOrAfter(string $dateColumn = 'r.referral_date'): string
    {
        $min = self::minReferralDate();
        if ($min === null) {
            return '';
        }

        return ' AND DATE(' . $dateColumn . ') >= ' . self::quote($min);
    }

    /**
     * Same as andReferralDateOnOrAfter, but uses a named PDO placeholder.
     * Callers must bind via {@see bindMinReferralDate()}.
     */
    public static function andReferralDateOnOrAfterBound(
        string $dateColumn = 'r.referral_date',
        string $placeholder = self::MIN_DATE_PLACEHOLDER
    ): string {
        if (!self::hasMinReferralDate()) {
            return '';
        }

        return ' AND DATE(' . $dateColumn . ') >= ' . $placeholder;
    }

    /**
     * Bind the configured min referral date onto a prepared statement.
     * No-op when the filter is disabled.
     *
     * @param array<string, mixed>|null $params Optional params array to merge into (by ref style return)
     * @return array<string, mixed> Params to merge into execute()
     */
    public static function bindMinReferralDate(
        ?PDOStatement $stmt = null,
        string $placeholder = self::MIN_DATE_PLACEHOLDER
    ): array {
        $min = self::minReferralDate();
        if ($min === null) {
            return [];
        }

        $params = [$placeholder => $min];

        if ($stmt !== null) {
            $stmt->bindValue($placeholder, $min);
        }

        return $params;
    }

    /**
     * SQL fragment: INNER JOIN referral for a client_id column.
     *
     * @param string $clientColumn e.g. 'c.client_id' or 'em.client_id'
     */
    public static function joinReferral(string $clientColumn = 'client_id'): string
    {
        return 'INNER JOIN referral r ON ' . self::onReferral($clientColumn, 'r');
    }

    /**
     * EXISTS subquery — referred patient with optional same-day match,
     * always respecting upload.min_referral_date when configured.
     */
    public static function existsReferral(string $clientColumn, ?string $dateColumn = null): string
    {
        $dateMatch = $dateColumn
            ? " AND DATE(r.referral_date) = DATE({$dateColumn})"
            : '';

        return 'EXISTS (
            SELECT 1 FROM referral r
            WHERE r.client_id = ' . $clientColumn . '
              AND r.deleted = 0
              ' . $dateMatch . '
              ' . self::andReferralDateOnOrAfter('r.referral_date') . '
        )';
    }

    /**
     * Standard referred-patient + UPID eligibility used by upload batches.
     */
    public static function uploadPatientFilters(string $clientAlias = 'em'): string
    {
        return implode("\n      AND ", [
            self::joinReferral("{$clientAlias}.client_id"),
            "up.upid NOT LIKE 'UP%'",
            "up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'",
            'up.document_number IS NOT NULL',
            "up.document_number NOT LIKE 'TP-%'",
            'p.age IS NOT NULL',
            "p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'",
        ]);
    }

    private static function quote(string $date): string
    {
        return "'" . $date . "'";
    }
}
