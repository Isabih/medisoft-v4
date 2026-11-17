<?php
/**
 * Cancer Screening service catalogue helper — resolve/register services.service = CANCER SCREENING.
 * Preferred id 27 (the next free id after VMMC 26; 21 belongs to HIV Testing Services). Id is read by name, never typed in care URLs.
 */
final class CancerService
{
    public const NAME = 'CANCER SCREENING';
    public const PREFERRED_ID = 27;

    /** @var array<int, int|null> */
    private static array $ids = [];

    public static function id(PDO $db): ?int
    {
        $k = spl_object_id($db);
        if (!array_key_exists($k, self::$ids)) {
            $s = $db->prepare('SELECT id FROM services WHERE UPPER(TRIM(service)) = ? ORDER BY id LIMIT 1');
            $s->execute([self::NAME]);
            $v = $s->fetchColumn();
            self::$ids[$k] = $v === false ? null : (int) $v;
        }

        return self::$ids[$k];
    }

    public static function is(PDO $db, $service): bool
    {
        $id = self::id($db);

        return $id !== null && (int) $service === $id;
    }

    /** @return array<string, mixed> */
    public static function status(PDO $db): array
    {
        $id = self::id($db);
        $s = $db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([self::PREFERRED_ID]);
        $atPreferred = $s->fetchColumn();

        return [
            'registered' => $id !== null,
            'id' => $id,
            'preferred_id' => self::PREFERRED_ID,
            'preferred_id_holds' => $atPreferred === false ? null : (string) $atPreferred,
            'state' => $id !== null
                ? ($id === self::PREFERRED_ID ? 'registered' : 'registered under another id')
                : ($atPreferred === false ? 'pending' : 'blocked: id ' . self::PREFERRED_ID . ' is ' . $atPreferred),
        ];
    }

    /** @return array<string, mixed> */
    public static function register(PDO $db): array
    {
        $db->beginTransaction();
        try {
            $s = $db->prepare('SELECT id FROM services WHERE UPPER(TRIM(service)) = ? FOR UPDATE');
            $s->execute([self::NAME]);
            if ($s->fetchColumn() === false) {
                $t = $db->prepare('SELECT service FROM services WHERE id = ? FOR UPDATE');
                $t->execute([self::PREFERRED_ID]);
                $holder = $t->fetchColumn();
                if ($holder !== false) {
                    throw new DomainException(
                        'services id ' . self::PREFERRED_ID . " is already '$holder': not registered"
                    );
                }
                $db->prepare('INSERT INTO services (id, service) VALUES (?, ?)')
                    ->execute([self::PREFERRED_ID, self::NAME]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        self::$ids = [];

        return self::status($db);
    }
}
