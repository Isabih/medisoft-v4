<?php
/**
 * AsrhService — which `services` row is ASRH, and registering it (PLANS/10-asrh). Same contract as
 * app/models/nutrition/NutritionService.php.
 *
 * The id is read BY NAME from the host catalogue (services.service = ASRH). Registration is the one host write
 * (so it is not an asrh_ migration: the runner refuses objects outside asrh_): insert (19, 'ASRH') when there is
 * no ASRH row and id 19 is free — the same rule as db/migrations/2026_10_21_service_asrh.sql. 19 is the id the
 * host routing already sends to opd/opd-adult.php (HZ_ADULT_PAGE_SERVICES, app/views/complete_token.php). If 19
 * holds another service, nothing is written and the status says so: that centre needs a decision.
 */
final class AsrhService
{
    const NAME = 'ASRH';
    const PREFERRED_ID = 19;

    public static function id(PDO $db): ?int
    {
        $s = $db->prepare('SELECT id FROM services WHERE UPPER(TRIM(service)) = ? ORDER BY id LIMIT 1');
        $s->execute([self::NAME]);
        $v = $s->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    public static function status(PDO $db): array
    {
        $id = self::id($db);
        $s = $db->prepare('SELECT service FROM services WHERE id = ?');
        $s->execute([self::PREFERRED_ID]);
        $at = $s->fetchColumn();
        $queued = $id === null ? 0 : (int) $db->query('SELECT COUNT(*) FROM clientts WHERE service_id = ' . (int) $id)->fetchColumn();
        return [
            'registered' => $id !== null, 'id' => $id, 'preferred_id' => self::PREFERRED_ID,
            'preferred_id_holds' => $at === false ? null : (string) $at,
            'queue_rows' => $queued,
            'state' => $id !== null ? ($id === self::PREFERRED_ID ? 'registered' : 'registered under another id')
                     : ($at === false ? 'pending' : 'blocked: id ' . self::PREFERRED_ID . ' is ' . $at),
        ];
    }

    /** Insert the row (idempotent). Returns the status after; throws when id 19 belongs to another service. */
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
                if ($holder !== false) throw new DomainException('services id ' . self::PREFERRED_ID . " is already '$holder': ASRH not registered, decide with Festus");
                $db->prepare('INSERT INTO services (id, service) VALUES (?, ?)')->execute([self::PREFERRED_ID, self::NAME]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        return self::status($db);
    }

    /** Recovery only: refused once a visit has been queued under it or register data exists. */
    public static function unregister(PDO $db): array
    {
        $id = self::id($db);
        if ($id === null) return self::status($db);
        if ((int) $db->query('SELECT COUNT(*) FROM clientts WHERE service_id = ' . $id)->fetchColumn() > 0) {
            throw new DomainException('Visits are queued under the ASRH service: it cannot be removed');
        }
        foreach (['asrh_iec_session', 'asrh_counselling'] as $t) {
            $has = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'")->fetchColumn();
            if ($has && (int) $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() > 0) {
                throw new DomainException('ASRH register data exists: the service cannot be removed');
            }
        }
        $db->prepare('DELETE FROM services WHERE id = ? AND UPPER(TRIM(service)) = ?')->execute([$id, self::NAME]);
        return self::status($db);
    }
}
