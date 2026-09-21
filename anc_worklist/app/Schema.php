<?php

declare(strict_types=1);

namespace ANC;

use Throwable;

/**
 * Knows which tables this module owns, and can tell you what is wrong.
 *
 * Every ANC table carries an `anc_` prefix so the module can share a database
 * with other applications without ever colliding with, or dropping, their
 * tables. Nothing outside this list is read, written or dropped — by the
 * installer, the seeder or the API.
 */
final class Schema
{
    public const TABLES = [
        'anc_facilities',
        'anc_users',
        'anc_providers',
        'anc_patients',
        'anc_pregnancies',
        'anc_visits',
        'anc_visit_danger_signs',
        'anc_tt_doses',
        'anc_screenings',
        'anc_hbv',
        'anc_deliveries',
        'anc_followup_actions',
        'anc_chw_assignments',
        'anc_sms_messages',
    ];

    /** Tables of this module that exist in the configured database. @return array<int,string> */
    public static function present(): array
    {
        $rows = Database::all(
            'SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
        );
        $all = array_map(static fn (array $r): string => (string) $r['t'], $rows);

        return array_values(array_intersect(self::TABLES, $all));
    }

    /** @return array<int,string> Tables this module needs but cannot find. */
    public static function missing(): array
    {
        return array_values(array_diff(self::TABLES, self::present()));
    }

    /**
     * A sentence explaining an installation problem, or null when the schema
     * looks right. Used to turn a raw SQL error into something actionable.
     */
    public static function diagnose(): ?string
    {
        try {
            $missing = self::missing();
        } catch (Throwable $e) {
            return 'The database cannot be read: ' . $e->getMessage();
        }

        if ($missing === []) {
            return null;
        }

        if (count($missing) === count(self::TABLES)) {
            return 'The ANC tables have not been created in the database "'
                . Config::get('db.name') . '". Open db/install.php and run ?action=schema, then ?action=seed.';
        }

        return 'The ANC schema is incomplete — ' . count($missing) . ' table(s) missing: '
            . implode(', ', $missing) . '. Open db/install.php and run ?action=schema.';
    }
}
