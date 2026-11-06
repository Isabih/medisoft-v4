<?php
/**
 * eye_complaint — the ticked presenting eye complaints of a visit, plus eye_visit.other_symptoms.
 * The whole set is replaced in one transaction (the screen sends the full set on every change), so
 * "Other symptoms needs text" can be enforced without a half-saved state. A row exists only for a
 * ticked symptom; affected_eye NULL = ticked, eye not stated yet (never defaulted).
 */
require_once __DIR__ . '/EyeRules.php';

class EyeComplaintModel
{
    const OTHER_MAX = 2000;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** @return array [ ['symptom_code'=>int,'affected_eye'=>?int], … ] ordered by code */
    public function forVisit(int $visitId): array
    {
        $s = $this->db->prepare('SELECT symptom_code, affected_eye FROM eye_complaint WHERE visit_id = ? ORDER BY symptom_code');
        $s->execute([$visitId]);
        return array_map(fn($r) => ['symptom_code' => (int) $r['symptom_code'], 'affected_eye' => $r['affected_eye'] === null ? null : (int) $r['affected_eye']],
                         $s->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Validates a posted set. Returns [rows, otherText]. Throws InvalidArgumentException.
     * @param mixed $complaints list of {symptom_code, affected_eye?}
     */
    public function validate($complaints, $other): array
    {
        if (!is_array($complaints)) throw new InvalidArgumentException('complaints must be a list');
        $rows = []; $seen = [];
        foreach ($complaints as $c) {
            if (!is_array($c) || !array_key_exists('symptom_code', $c)) throw new InvalidArgumentException('Each complaint needs a symptom_code');
            if (!EyeRules::isSymptom($c['symptom_code'])) throw new InvalidArgumentException('Unknown symptom code');
            $code = (int) $c['symptom_code'];
            if (isset($seen[$code])) throw new InvalidArgumentException('Symptom ' . $code . ' is listed twice');
            $seen[$code] = true;
            $eye = $c['affected_eye'] ?? null;
            if ($eye === '' ) $eye = null;
            if ($eye !== null && !EyeRules::isCode('eye', $eye)) throw new InvalidArgumentException('Invalid affected eye');
            $rows[] = ['symptom_code' => $code, 'affected_eye' => $eye === null ? null : (int) $eye];
        }
        $otherCode = EyeRules::otherSymptomCode();
        $text = null;
        if ($other !== null && !is_string($other)) throw new InvalidArgumentException('other_symptoms must be text');
        if (is_string($other) && trim($other) !== '') $text = trim($other);
        if (isset($seen[$otherCode])) {
            if ($text === null) throw new InvalidArgumentException('Other symptoms: please describe them');
            if (mb_strlen($text) > self::OTHER_MAX) throw new InvalidArgumentException('Other symptoms is longer than ' . self::OTHER_MAX . ' characters');
        } else {
            $text = null;   // the text belongs to the ticked "Other symptoms" line only
        }
        usort($rows, fn($a, $b) => $a['symptom_code'] <=> $b['symptom_code']);
        return [$rows, $text];
    }

    /** Replaces the set (and other_symptoms) atomically. $rows/$text come from validate(). */
    public function replace(int $visitId, array $rows, ?string $text): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM eye_complaint WHERE visit_id = ?')->execute([$visitId]);
            $ins = $this->db->prepare('INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES (?, ?, ?)');
            foreach ($rows as $r) $ins->execute([$visitId, $r['symptom_code'], $r['affected_eye']]);
            $this->db->prepare('UPDATE eye_visit SET other_symptoms = ? WHERE id = ?')->execute([$text, $visitId]);
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
