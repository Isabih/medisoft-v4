<?php
/**
 * NutritionService — which `services` row is Nutrition, and registering it (PLANS/09-nutrition D1).
 *
 * The id is never typed in code: it is read BY NAME from the host catalogue (services.service = NUTRITION).
 * Registration (the one write to a host table this module makes, so it is not a nut_ migration — the
 * shared runner refuses any object outside nut_): insert (18, 'NUTRITION') when there is no NUTRITION
 * row and id 18 is free. 18 is the next id after RECEPTION (17) on every centre checked (zaza, kayanga,
 * kinyinya, 16 Oct 2026) and is the id the host routing already sends to opd/opd-adult.php
 * (app/views/complete_token.php, opd/opd-adult.php). If 18 is taken by another service, nothing is written
 * and the status says so: that centre needs a decision (Festus), never a guess.
 */
final class NutritionService
{
    const NAME = 'NUTRITION';
    const PREFERRED_ID = 18;

    private static array $ids = [];

    /** The Nutrition service id from the catalogue, or null when the row does not exist on this centre. */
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

    public static function status(PDO $db): array
    {
        $id = self::id($db);
        $s = $db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([self::PREFERRED_ID]);
        $at18 = $s->fetchColumn();
        $queued = $id === null ? 0 : (int) $db->query('SELECT COUNT(*) FROM clientts WHERE service_id = ' . (int) $id)->fetchColumn();
        return [
            'registered' => $id !== null, 'id' => $id, 'preferred_id' => self::PREFERRED_ID,
            'preferred_id_holds' => $at18 === false ? null : (string) $at18,
            'queue_rows' => $queued,
            'state' => $id !== null ? ($id === self::PREFERRED_ID ? 'registered' : 'registered under another id')
                     : ($at18 === false ? 'pending' : 'blocked: id ' . self::PREFERRED_ID . ' is ' . $at18),
        ];
    }

    /** Insert the row (idempotent). Returns the status after; throws when id 18 belongs to another service. */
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
                if ($holder !== false) throw new DomainException('services id ' . self::PREFERRED_ID . " is already '$holder': not registered, decide with Festus");
                $db->prepare('INSERT INTO services (id, service) VALUES (?, ?)')->execute([self::PREFERRED_ID, self::NAME]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        self::$ids = [];
        return self::status($db);
    }

    /** Remove the row again (recovery only): refused once a visit has been queued under it or programme data exists. */
    public static function unregister(PDO $db): array
    {
        $id = self::id($db);
        if ($id === null) return self::status($db);
        if ((int) $db->query('SELECT COUNT(*) FROM clientts WHERE service_id = ' . $id)->fetchColumn() > 0) {
            throw new DomainException('Visits are queued under the Nutrition service: it cannot be removed');
        }
        $has = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nut_enrolment'")->fetchColumn();
        if ($has && (int) $db->query('SELECT COUNT(*) FROM nut_enrolment')->fetchColumn() > 0) {
            throw new DomainException('Nutrition episodes exist: the service cannot be removed');
        }
        $db->prepare('DELETE FROM services WHERE id = ? AND UPPER(TRIM(service)) = ?')->execute([$id, self::NAME]);
        self::$ids = [];
        return self::status($db);
    }
}
