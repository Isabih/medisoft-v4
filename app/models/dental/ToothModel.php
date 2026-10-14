<?php
/**
 * dn_tooth + dn_act_note — which teeth / quadrants / arches an act line was done on, and the
 * free-text note per act line (spec §2.1, §2.6, §5, D4, D5).
 *
 * Keyed on the host order (orders.order_id) from outside: the host order is never read here and
 * never written. A soft-deleted host order keeps its rows (D5): they are returned with the
 * visit and shown struck through.
 */
class ToothModel
{
    const NOTE_MAX = 255;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** order_id => ['act_id', 'items' => [...], 'note'] for every order with teeth or a note on this visit. */
    public function forVisit(int $visitId): array
    {
        $out = [];
        $s = $this->db->prepare('SELECT order_id, act_id, tooth, quadrant, arch, surface FROM dn_tooth WHERE visit_id = ? ORDER BY order_id, COALESCE(tooth, quadrant, arch)');
        $s->execute([$visitId]);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $o = (int) $r['order_id'];
            $out[$o] = $out[$o] ?? ['act_id' => (int) $r['act_id'], 'items' => [], 'note' => null];
            $out[$o]['items'][] = self::item($r);
        }
        $s = $this->db->prepare('SELECT n.order_id, n.note, (SELECT t.act_id FROM dn_tooth t WHERE t.order_id = n.order_id LIMIT 1) AS act_id FROM dn_act_note n WHERE n.visit_id = ?');
        $s->execute([$visitId]);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $o = (int) $r['order_id'];
            $out[$o] = $out[$o] ?? ['act_id' => $r['act_id'] === null ? null : (int) $r['act_id'], 'items' => [], 'note' => null];
            $out[$o]['note'] = $r['note'];
        }
        return $out;
    }

    /** Stored unit numbers for one order (for the over-quantity removal rule). */
    public function storedKeys(int $orderId, string $unit): array
    {
        if (!in_array($unit, ['tooth', 'quadrant', 'arch'], true)) return [];
        $s = $this->db->prepare("SELECT `$unit` FROM dn_tooth WHERE order_id = ? AND `$unit` IS NOT NULL");
        $s->execute([$orderId]); return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    /** The visit an order's teeth already belong to (an order never moves between visits). */
    public function visitOfOrder(int $orderId): ?int
    {
        $s = $this->db->prepare('SELECT visit_id FROM dn_tooth WHERE order_id = ? UNION SELECT visit_id FROM dn_act_note WHERE order_id = ? LIMIT 1');
        $s->execute([$orderId, $orderId]); $v = $s->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    /** Replaces the whole set for one order, atomically. $rows come from DentalRules::validateSet(). */
    public function replace(int $visitId, int $orderId, int $actId, array $rows, int $userId): array
    {
        $own = $this->visitOfOrder($orderId);
        if ($own !== null && $own !== $visitId) throw new DomainException('This act line belongs to another visit');
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM dn_tooth WHERE order_id = ?')->execute([$orderId]);
            $ins = $this->db->prepare('INSERT INTO dn_tooth (visit_id, order_id, act_id, tooth, quadrant, arch, surface, user_id) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($rows as $r) $ins->execute([$visitId, $orderId, $actId, $r['tooth'], $r['quadrant'], $r['arch'], $r['surface'], $userId ?: null]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $this->forVisit($visitId)[$orderId]['items'] ?? [];
    }

    /** Sets (or, when blank, removes) the note of one act line. Returns the stored note. */
    public function setNote(int $visitId, int $orderId, ?string $note, int $userId): ?string
    {
        $own = $this->visitOfOrder($orderId);
        if ($own !== null && $own !== $visitId) throw new DomainException('This act line belongs to another visit');
        $note = $note === null ? '' : trim($note);
        if (mb_strlen($note) > self::NOTE_MAX) throw new InvalidArgumentException('The note is longer than ' . self::NOTE_MAX . ' characters');
        if ($note === '') {
            $this->db->prepare('DELETE FROM dn_act_note WHERE order_id = ?')->execute([$orderId]);
            return null;
        }
        $this->db->prepare('INSERT INTO dn_act_note (visit_id, order_id, note, user_id) VALUES (?,?,?,?)
                            ON DUPLICATE KEY UPDATE note = VALUES(note), user_id = VALUES(user_id)')->execute([$visitId, $orderId, $note, $userId ?: null]);
        $s = $this->db->prepare('SELECT note FROM dn_act_note WHERE order_id = ?');
        $s->execute([$orderId]); $v = $s->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    public static function item(array $r): array
    {
        return ['tooth' => $r['tooth'] === null ? null : (int) $r['tooth'], 'quadrant' => $r['quadrant'] === null ? null : (int) $r['quadrant'],
                'arch' => $r['arch'] === null ? null : (int) $r['arch'], 'surface' => $r['surface']];
    }

    /** "36 MO, 46" · "Q1, Q4" · "upper, lower" — the one text form used by the invoice, overview and register. */
    public static function label(array $items): string
    {
        return implode(', ', array_map(function ($i) {
            if ($i['tooth'] !== null) return $i['tooth'] . ($i['surface'] ? ' ' . $i['surface'] : '');
            if ($i['quadrant'] !== null) return 'Q' . $i['quadrant'];
            return (int) $i['arch'] === 1 ? 'upper' : 'lower';
        }, $items));
    }
}
