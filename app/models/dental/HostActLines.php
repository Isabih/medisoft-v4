<?php
/**
 * The host's act lines for one patient and visit date, as the dental module may see them.
 *
 * Spec §6 phase 2: "tooth rows need a live act line in orders for the same patient and date,
 * read through the host's order_act_medicals.php, never a new query on orders". So the live
 * lines come from the host model behind that endpoint, Orders::getActsMedOrders() — the exact
 * query the Acts step itself lists (type 'soins', not deleted, that client, that date). Only the
 * act's own row in `acts` (name, speciality) is read here, to decide whether the line is dental.
 *
 * Known host limit, inherited on purpose: getActsMedOrders() has LIMIT 15 and no ORDER BY, so on a
 * day with more than 15 act lines a line may be missing here. A missing line is REFUSED (fails
 * safe), never attached to the wrong order.
 *
 * $fetch is injectable for tests: callable(int $patientId, string $date): list of
 * ['order_id', 'item', 'quantity', 'act'] — the host method's own row shape.
 */
class HostActLines
{
    private PDO $db;
    /** @var callable */
    private $fetch;

    public function __construct(PDO $db, ?callable $fetch = null)
    {
        $this->db = $db;
        $this->fetch = $fetch ?: static function (int $pid, string $date): array {
            require_once __DIR__ . '/../Orders.php';
            return (new Orders())->getActsMedOrders($pid, $date);
        };
    }

    /** Live DENTAL act lines: order_id => [order_id, act_id, act, quantity, unit, takes_surface]. */
    public function dentalLines(int $patientId, string $date): array
    {
        $rows = ($this->fetch)($patientId, $date);
        if (!$rows) return [];
        $acts = $this->acts(array_map(fn($r) => (int) $r['item'], $rows));
        $out = [];
        foreach ($rows as $r) {
            $a = $acts[(int) $r['item']] ?? null;
            if (!$a || !DentalRules::isDentalAct((string) $a['act'], $a['speciality'])) continue;
            $out[(int) $r['order_id']] = self::shape((int) $r['order_id'], (int) $r['item'], (string) $a['act'], (int) $r['quantity']);
        }
        return $out;
    }

    /** One live dental line, or null when the order is not a live dental act of this patient on this date. */
    public function line(int $patientId, string $date, int $orderId): ?array
    {
        return $this->dentalLines($patientId, $date)[$orderId] ?? null;
    }

    /** act_id => [act, speciality] from the host catalogue (read only). */
    public function acts(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $s = $this->db->prepare('SELECT act_id, act, speciality FROM acts WHERE act_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $s->execute($ids);
        $out = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $a) $out[(int) $a['act_id']] = $a;
        return $out;
    }

    public static function shape(int $orderId, int $actId, string $act, ?int $quantity): array
    {
        return ['order_id' => $orderId, 'act_id' => $actId, 'act' => $act, 'quantity' => $quantity,
                'unit' => DentalRules::unitOf($act), 'takes_surface' => DentalRules::takesSurface($act)];
    }
}
