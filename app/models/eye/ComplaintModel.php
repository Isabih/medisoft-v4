<?php
/**
 * eye_complaint — one row per selected symptom. Absence means not present.
 * Headings are not rows. affected_eye is required when the row is saved (1 RE, 2 LE, 3 BE, 4 None).
 */
class EyeCareComplaintModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function forVisit(int $visitId): array
    {
        $s = $this->db->prepare('SELECT symptom_code, affected_eye FROM eye_complaint WHERE visit_id = ? ORDER BY symptom_code');
        $s->execute([$visitId]);
        $out = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'symptom_code' => (int) $r['symptom_code'],
                'affected_eye' => $r['affected_eye'] === null ? null : (int) $r['affected_eye'],
            ];
        }
        return $out;
    }

    /**
     * @param array<int,array{symptom_code:int,affected_eye:int}> $rows already validated, unique
     * Replaces the set. Caller holds the transaction.
     */
    public function replace(int $visitId, array $rows): void
    {
        $this->db->prepare('DELETE FROM eye_complaint WHERE visit_id = ?')->execute([$visitId]);
        if (!$rows) return;
        $ins = $this->db->prepare('INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES (?, ?, ?)');
        foreach ($rows as $r) $ins->execute([$visitId, $r['symptom_code'], $r['affected_eye']]);
    }

    /**
     * @param mixed $items
     * @return array{0:array<int,array{symptom_code:int,affected_eye:int}>,1:?string}
     */
    public static function parse(array $items, $otherText): array
    {
        if (!array_is_list($items)) throw new InvalidArgumentException('complaints must be a list');
        $rows = [];
        $seen = [];
        $other = false;
        foreach ($items as $i => $row) {
            if (!is_array($row)) throw new InvalidArgumentException('Each complaint must be an object');
            $code = $row['symptom_code'] ?? null;
            $eye = $row['affected_eye'] ?? null;
            if (is_bool($code) || !is_scalar($code) || !preg_match('/^\d+$/', (string) $code) || !EyeCatalogue::isSymptom((int) $code)) {
                throw new InvalidArgumentException('Unknown symptom code');
            }
            $code = (int) $code;
            if (isset($seen[$code])) throw new InvalidArgumentException('Symptom ' . $code . ' is repeated');
            $seen[$code] = true;
            if (is_bool($eye) || !is_scalar($eye) || !preg_match('/^[1-4]$/', (string) $eye) || !EyeCatalogue::eye((int) $eye)) {
                throw new InvalidArgumentException('Each selected symptom needs an affected eye (RE, LE, BE or None)');
            }
            if ($code === EyeCatalogue::otherCode()) $other = true;
            $rows[] = ['symptom_code' => $code, 'affected_eye' => (int) $eye];
        }
        $text = null;
        if ($otherText !== null && $otherText !== '') {
            if (is_bool($otherText) || !is_scalar($otherText)) throw new InvalidArgumentException('Other symptoms text is invalid');
            $text = trim((string) $otherText);
            if ($text === '') $text = null;
        }
        if ($other && $text === null) throw new InvalidArgumentException('Other symptoms needs a description');
        if (!$other) $text = null;
        if ($text !== null && mb_strlen($text) > EyeCareVisitModel::TEXT_MAX) {
            throw new InvalidArgumentException('other_symptoms is longer than ' . EyeCareVisitModel::TEXT_MAX . ' characters');
        }
        usort($rows, fn($a, $b) => $a['symptom_code'] <=> $b['symptom_code']);
        return [$rows, $text];
    }
}
