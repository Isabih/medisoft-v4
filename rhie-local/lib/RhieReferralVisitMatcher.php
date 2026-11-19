<?php

require_once __DIR__ . '/RhieReferralValidity.php';

/**
 * Resolves which Visit Encounter a referral should link to (partOf / parent visit).
 *
 * Algorithm: first VISIT_ENCOUNTER on or after referral_date whose visit date
 * falls within the referral validity window (see RhieReferralValidity).
 */
final class RhieReferralVisitMatcher
{
    /**
     * @return array{visit_date: string, encount_id: string}|null
     */
    public static function resolveVisitForReferral(PDO $db, int $clientId, string $referralDate): ?array
    {
        $validFrom = RhieReferralValidity::startDate($referralDate);
        $validThrough = RhieReferralValidity::endDate($referralDate);

        $sql = "SELECT em.date AS visit_date, em.encount_id
                FROM encounter_main em
                WHERE em.client_id = ?
                  AND em.type = 'VISIT_ENCOUNTER'
                  AND em.date >= ?
                  AND em.date <= ?
                ORDER BY em.date ASC, em.id ASC
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([$clientId, $validFrom, $validThrough]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'visit_date' => $row['visit_date'],
            'encount_id' => $row['encount_id'],
        ];
    }

    /**
     * Resolve from an existing referral row id.
     *
     * @return array{visit_date: string, encount_id: string, referral_id: int, referral_date: string}|null
     */
    public static function resolveVisitForReferralId(PDO $db, int $referralId): ?array
    {
        $sql = "SELECT id, client_id, referral_date
                FROM referral
                WHERE id = ? AND deleted = 0 AND referral_reason_id IS NOT NULL
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$referralId]);
        $referral = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$referral) {
            return null;
        }

        $visit = self::resolveVisitForReferral(
            $db,
            (int) $referral['client_id'],
            $referral['referral_date']
        );

        if (!$visit) {
            return null;
        }

        return $visit + [
            'referral_id' => (int) $referral['id'],
            'referral_date' => $referral['referral_date'],
        ];
    }
}
