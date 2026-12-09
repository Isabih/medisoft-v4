<?php
/**
 * The CPN row in the host `services` catalogue (8 Dec 2026). The code routes CPN by id 2 (the launcher tile,
 * care/worklist.php?service=2, cpn/cpn.php), so the row is only ever inserted AS 2. Same contract as AsrhService:
 *   status()    registered? which id? who holds id 2?  (read only)
 *   register()  inserts (2, 'CPN') when no CPN row exists and id 2 is free; refuses otherwise (DomainException)
 */
final class AncService
{
    const PREFERRED_ID = 2;
    const NAMES = ['CPN', 'ANC'];
    const ADMIN_ROLES = ['admin', 'titulaire'];

    /** Installing / registering: localhost or an admin session (same rule as the other deployment pages). */
    public static function canAdmin(): bool
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        $role = strtolower(trim((string) ($_SESSION['post'] ?? '')));
        return in_array($remote, ['127.0.0.1', '::1'], true) || in_array($role, self::ADMIN_ROLES, true);
    }

    public static function status(PDO $db): array
    {
        $in = implode(',', array_map([$db, 'quote'], self::NAMES));
        $id = $db->query("SELECT MIN(id) FROM services WHERE UPPER(TRIM(service)) IN ($in)")->fetchColumn();
        $holder = $db->query('SELECT service FROM services WHERE id = ' . self::PREFERRED_ID . ' LIMIT 1')->fetchColumn();
        $queue = 0;
        if ($id !== null && $id !== false) {
            try {
                $s = $db->prepare('SELECT COUNT(*) FROM clientts WHERE service_id = ?');
                $s->execute([(int) $id]);
                $queue = (int) $s->fetchColumn();
            } catch (Throwable $e) { /* queue table differs on this centre: count unknown */ }
        }
        $registered = $id !== null && $id !== false;
        $state = $registered ? ((int) $id === self::PREFERRED_ID ? 'registered' : 'registered with id ' . (int) $id . ' (the code expects ' . self::PREFERRED_ID . ')')
               : ($holder !== false && $holder !== null ? 'blocked: id ' . self::PREFERRED_ID . ' holds ' . $holder : 'not registered');
        return ['registered' => $registered, 'id' => $registered ? (int) $id : null, 'state' => $state,
                'preferred_id' => self::PREFERRED_ID, 'preferred_id_holds' => $holder === false ? null : $holder, 'queue_rows' => $queue];
    }

    public static function register(PDO $db): array
    {
        $st = self::status($db);
        if ($st['registered']) return $st;
        if ($st['preferred_id_holds'] !== null) throw new DomainException('services id ' . self::PREFERRED_ID . ' already holds "' . $st['preferred_id_holds'] . '": CPN was not registered');
        $db->exec("INSERT INTO services (id, service) VALUES (" . self::PREFERRED_ID . ", 'CPN')");
        return self::status($db);
    }
}
