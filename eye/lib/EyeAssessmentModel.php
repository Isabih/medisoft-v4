<?php
/**
 * eye_assessment — the WHO primary-eye-care screen: one row per assessed item, a code per eye.
 * NULL = not assessed; a row with both eyes NULL is deleted (absence = not assessed), so the table
 * never holds an item nobody answered. Items 3 and 4 describe both eyes: the screen asks once and
 * writes both, and the model accepts them as 'both' only (no asymmetric answer for them).
 */
require_once __DIR__ . '/EyeRules.php';

class EyeAssessmentModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** @return array item_no => ['right'=>?int,'left'=>?int] */
    public function forVisit(int $visitId): array
    {
        $s = $this->db->prepare('SELECT item_no, right_code, left_code FROM eye_assessment WHERE visit_id = ? ORDER BY item_no');
        $s->execute([$visitId]);
        $out = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['item_no']] = ['right' => $r['right_code'] === null ? null : (int) $r['right_code'],
                                         'left'  => $r['left_code']  === null ? null : (int) $r['left_code']];
        }
        return $out;
    }

    /**
     * Validates posted changes. Each: {item_no, right?, left?, both?}; a key that is present (even
     * null) is written, a key that is absent is left alone. 'both' sets right and left together.
     * @return array list of [item_no, ['right'=>v] / ['left'=>v] / both]
     */
    public function validate($items): array
    {
        if (!is_array($items) || !$items) throw new InvalidArgumentException('items must be a non-empty list');
        $out = [];
        foreach ($items as $it) {
            if (!is_array($it) || !isset($it['item_no']) || !(is_int($it['item_no']) || (is_string($it['item_no']) && ctype_digit($it['item_no'])))) {
                throw new InvalidArgumentException('Each item needs an item_no');
            }
            $no = (int) $it['item_no'];
            if (!EyeRules::item($no)) throw new InvalidArgumentException("Unknown assessment item $no");
            $set = [];
            foreach (['right', 'left', 'both'] as $k) {
                if (!array_key_exists($k, $it)) continue;
                $v = $it[$k];
                if ($v === '' ) $v = null;
                if ($v !== null && !EyeRules::isItemCode($no, $v)) throw new InvalidArgumentException("Invalid answer for item $no");
                $v = $v === null ? null : (int) $v;
                if ($k === 'both') { $set['right'] = $v; $set['left'] = $v; } else { $set[$k] = $v; }
            }
            if (!$set) throw new InvalidArgumentException("Item $no: nothing to save");
            if (EyeRules::isBothEyesItem($no) && ((array_key_exists('right', $set) xor array_key_exists('left', $set)) || (($set['right'] ?? null) !== ($set['left'] ?? null)))) {
                throw new InvalidArgumentException("Item $no describes both eyes: answer it once for both");
            }
            $out[] = [$no, $set];
        }
        return $out;
    }

    public function apply(int $visitId, array $changes): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $sel = $this->db->prepare('SELECT right_code, left_code FROM eye_assessment WHERE visit_id = ? AND item_no = ? FOR UPDATE');
            foreach ($changes as [$no, $set]) {
                $sel->execute([$visitId, $no]);
                $cur = $sel->fetch(PDO::FETCH_ASSOC);
                $r = array_key_exists('right', $set) ? $set['right'] : ($cur ? $cur['right_code'] : null);
                $l = array_key_exists('left', $set) ? $set['left'] : ($cur ? $cur['left_code'] : null);
                if ($r === null && $l === null) {
                    if ($cur) $this->db->prepare('DELETE FROM eye_assessment WHERE visit_id = ? AND item_no = ?')->execute([$visitId, $no]);
                } elseif ($cur) {
                    $this->db->prepare('UPDATE eye_assessment SET right_code = ?, left_code = ? WHERE visit_id = ? AND item_no = ?')->execute([$r, $l, $visitId, $no]);
                } else {
                    $this->db->prepare('INSERT INTO eye_assessment (visit_id, item_no, right_code, left_code) VALUES (?, ?, ?, ?)')->execute([$visitId, $no, $r, $l]);
                }
            }
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
