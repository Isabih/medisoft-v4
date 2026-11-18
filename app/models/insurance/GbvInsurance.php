<?php
/**
 * The GBV insurance in the host `insurances` / `insurance_patients` tables, per centre.
 * GBV pays every insured line: its insurance_patients row has percentage = 0, the patient's
 * share of insured orders (see db/migrations/2026_10_16_insurance_gbv.sql).
 *
 * register() runs that SQL file itself, so the file stays the one definition of the change;
 * every statement in it is guarded by NOT EXISTS, so running it again changes nothing.
 * Nothing here deletes or updates a row.
 */
final class GbvInsurance
{
    const NAME = 'GBV';
    const SQL_FILE = __DIR__ . '/../../../db/migrations/2026_10_16_insurance_gbv.sql';

    /** registered = the GBV insurance exists and has its 0% patient-share row. */
    public static function status(PDO $db): array
    {
        $st = $db->prepare("SELECT id FROM insurances WHERE insurance = ? ORDER BY id LIMIT 1");
        $st->execute([self::NAME]);
        $insuId = $st->fetchColumn();
        $insuId = $insuId === false ? null : (int) $insuId;

        $rows = [];
        if ($insuId !== null) {
            $st = $db->prepare("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = ? ORDER BY id");
            $st->execute([$insuId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        $zero = array_values(array_filter($rows, fn($r) => (int) $r['percentage'] === 0));

        return [
            'registered'       => $insuId !== null && $zero !== [],
            'insurance_id'     => $insuId,
            'patient_share_id' => $zero ? (int) $zero[0]['id'] : null,
            // rows with another patient share would bill GBV patients for insured lines
            'other_shares'     => array_values(array_map(fn($r) => (int) $r['percentage'],
                                    array_filter($rows, fn($r) => (int) $r['percentage'] !== 0))),
            'migration'        => basename(self::SQL_FILE),
            'migration_found'  => is_file(self::SQL_FILE),
        ];
    }

    /** Apply the migration when GBV is not registered yet; returns the status afterwards. */
    public static function register(PDO $db): array
    {
        $before = self::status($db);
        if ($before['registered']) {
            return $before + ['changed' => false];
        }
        if (!$before['migration_found']) {
            throw new DomainException('Migration file missing: db/migrations/' . $before['migration']);
        }

        $db->beginTransaction();
        try {
            foreach (self::statements((string) file_get_contents(self::SQL_FILE)) as $sql) {
                $db->exec($sql);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        return self::status($db) + ['changed' => true];
    }

    /** Drop -- comment lines, split on ";" at line end. */
    private static function statements(string $sql): array
    {
        $lines = array_filter(preg_split('/\R/', $sql), fn($l) => !preg_match('/^\s*--/', $l));
        return array_values(array_filter(array_map('trim', preg_split('/;\s*$/m', implode("\n", $lines)))));
    }
}
