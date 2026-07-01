<?php

/**
 * Referral validity window for RHIE encounter linking.
 *
 * Business rule (facility workflow):
 * - A referral is valid from its issue date through the end of that month.
 * - Referrals issued near month-end may be used in the following month
 *   (configurable via rebuild.php month_extension_from_day).
 */
final class RhieReferralValidity
{
    public static function config(): array
    {
        static $referralConfig = null;
        if ($referralConfig === null) {
            $rebuild = require __DIR__ . '/../config/rebuild.php';
            $referralConfig = $rebuild['referral'] ?? ['month_extension_from_day' => 25];
        }

        return $referralConfig;
    }

    public static function startDate(string $referralDate): string
    {
        return date('Y-m-d', strtotime($referralDate));
    }

    public static function endDate(string $referralDate): string
    {
        $start = new DateTime(self::startDate($referralDate));
        $dayOfMonth = (int) $start->format('d');
        $extensionFrom = (int) (self::config()['month_extension_from_day'] ?? 25);

        if ($dayOfMonth >= $extensionFrom) {
            $end = clone $start;
            $end->modify('first day of next month');
            $end->modify('last day of this month');

            return $end->format('Y-m-d');
        }

        $end = clone $start;
        $end->modify('last day of this month');

        return $end->format('Y-m-d');
    }

    /**
     * SQL expression: visit_date is within the referral validity window.
     *
     * @param string $visitDateColumn e.g. 'em.date' or 'c.date'
     * @param string $referralDateColumn e.g. 'r.referral_date'
     */
    public static function sqlVisitInWindow(string $visitDateColumn, string $referralDateColumn): string
    {
        $extensionFrom = (int) (self::config()['month_extension_from_day'] ?? 25);

        return "(
            DATE({$visitDateColumn}) >= DATE({$referralDateColumn})
            AND (
                (
                    DAY(DATE({$referralDateColumn})) < {$extensionFrom}
                    AND DATE({$visitDateColumn}) <= LAST_DAY(DATE({$referralDateColumn}))
                )
                OR (
                    DAY(DATE({$referralDateColumn})) >= {$extensionFrom}
                    AND DATE({$visitDateColumn}) <= LAST_DAY(DATE_ADD(DATE({$referralDateColumn}), INTERVAL 1 MONTH))
                )
            )
        )";
    }
}
