<?php
/**
 * eye_assessment — one row per item (1–11). right_code and left_code are independent
 * except items 3 and 4, which are one answer stored on both eyes. NULL means not assessed.
 */
class EyeCareAssessmentModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function forVisit(int $visitId): array
    {
        $s = $this->db->prepare('SELECT item_no, right_code, left_code FROM eye_assessment WHERE visit_id = ? ORDER BY item_no');
        $s->execute([$visitId]);
        $out = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'item_no' => (int) $r['item_no'],
                'right_code' => $r['right_code'] === null ? null : (int) $r['right_code'],
                'left_code' => $r['left_code'] === null ? null : (int) $r['left_code'],
            ];
        }
        return $out;
    }

    /**
     * @param mixed $items
     * @return array<int,array{item_no:int,right_code:?int,left_code:?int}>
     */
    public static function parse($items): array
    {
        if (!is_array($items) || !array_is_list($items)) throw new InvalidArgumentException('items must be a list');
        $out = [];
        $seen = [];
        foreach ($items as $row) {
            if (!is_array($row)) throw new InvalidArgumentException('Each assessment item must be an object');
            $no = $row['item_no'] ?? null;
            if (is_bool($no) || !is_scalar($no) || !preg_match('/^\d+$/', (string) $no) || !EyeCatalogue::item((int) $no)) {
                throw new InvalidArgumentException('Unknown assessment item');
            }
            $no = (int) $no;
            if (isset($seen[$no])) throw new InvalidArgumentException('Assessment item ' . $no . ' is repeated');
            $seen[$no] = true;
            $right = self::code($no, $row, 'right_code');
            $left = self::code($no, $row, 'left_code');
            if (EyeCatalogue::bothEyes($no)) {
                if ($right !== null && $left !== null && $right !== $left) {
                    throw new InvalidArgumentException('Items 3 and 4 are one answer, stored for both eyes');
                }
                $v = $right ?? $left;
                $right = $left = $v;
            }
            $out[] = ['item_no' => $no, 'right_code' => $right, 'left_code' => $left];
        }
        return $out;
    }

    private static function code(int $no, array $row, string $key): ?int
    {
        if (!array_key_exists($key, $row) || $row[$key] === null || $row[$key] === '') return null;
        $v = $row[$key];
        if (is_bool($v) || !is_scalar($v) || !preg_match('/^\d+$/', (string) $v)) {
            throw new InvalidArgumentException("Invalid answer for item $no");
        }
        $n = (int) $v;
        if (!in_array($n, EyeCatalogue::answerCodes($no), true)) throw new InvalidArgumentException("Invalid answer for item $no");
        return $n;
    }

    /** Upserts the given items. Does not delete items absent from the list. Caller holds the transaction. */
    public function upsert(int $visitId, array $items): void
    {
        $find = $this->db->prepare('SELECT id FROM eye_assessment WHERE visit_id = ? AND item_no = ?');
        $upd = $this->db->prepare('UPDATE eye_assessment SET right_code = ?, left_code = ? WHERE id = ?');
        $ins = $this->db->prepare('INSERT INTO eye_assessment (visit_id, item_no, right_code, left_code) VALUES (?, ?, ?, ?)');
        foreach ($items as $it) {
            $find->execute([$visitId, $it['item_no']]);
            $id = $find->fetchColumn();
            if ($id) $upd->execute([$it['right_code'], $it['left_code'], $id]);
            else $ins->execute([$visitId, $it['item_no'], $it['right_code'], $it['left_code']]);
        }
    }
}
