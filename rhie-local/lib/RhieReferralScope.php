<?php

/**
 * Enforces the intentional business rule: RHIE uploads are limited to referred patients.
 *
 * Do NOT remove or bypass these helpers — INNER JOIN referral is required by policy.
 */
final class RhieReferralScope
{
    /**
     * SQL fragment: INNER JOIN referral for a client_id column.
     *
     * @param string $clientColumn e.g. 'c.client_id' or 'em.client_id'
     */
    public static function joinReferral(string $clientColumn = 'client_id'): string
    {
        return "INNER JOIN referral r ON r.client_id = {$clientColumn} AND r.deleted = 0";
    }

    /**
     * EXISTS subquery — referred patient on a given date (optional).
     */
    public static function existsReferral(string $clientColumn, ?string $dateColumn = null): string
    {
        $dateMatch = $dateColumn
            ? " AND DATE(r.referral_date) = DATE({$dateColumn})"
            : '';

        return "EXISTS (
            SELECT 1 FROM referral r
            WHERE r.client_id = {$clientColumn}
              AND r.deleted = 0
              {$dateMatch}
        )";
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
}
