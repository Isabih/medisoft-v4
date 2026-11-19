<?php
require_once __DIR__ . '/VisitModel.php';
require_once __DIR__ . '/Phq9Rules.php';
require_once __DIR__ . '/MentalCatalogue.php';

/**
 * mh_phq9 plus the computed columns on mh_visit.
 * Totals, severity and the item-9 flag are calculated here. A value sent by the browser is ignored.
 */
class Phq9Model extends MentalRecord
{
    private VisitModel $visits;

    public function __construct(PDO $db, ?VisitModel $visits = null)
    {
        parent::__construct($db);
        $this->visits = $visits ?: new VisitModel($db);
    }

    public function state(int $visitId): array
    {
        $s = $this->db->prepare('SELECT item_no, score FROM mh_phq9 WHERE visit_id = ? ORDER BY item_no');
        $s->execute([$visitId]);
        $items = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $items[(int) $r['item_no']] = (int) $r['score'];
        $v = $this->db->prepare('SELECT phq_difficulty, phq_total, phq_severity, phq_algorithm, phq_item9_positive, phq_rule_version FROM mh_visit WHERE id = ?');
        $v->execute([$visitId]);
        $row = $v->fetch(PDO::FETCH_ASSOC) ?: [];
        $positive = isset($items[9]) ? ((int) $items[9] >= 1) : ((int) ($row['phq_item9_positive'] ?? 0) === 1);
        return [
            'items' => $items,
            'difficulty' => $row['phq_difficulty'] !== null ? (int) $row['phq_difficulty'] : null,
            'total' => $row['phq_total'] !== null ? (int) $row['phq_total'] : null,
            'severity' => $row['phq_severity'] !== null ? (int) $row['phq_severity'] : null,
            'algorithm' => $row['phq_algorithm'],
            'item9_positive' => array_key_exists(9, $items) ? ((int) $items[9] >= 1 ? 1 : 0) : ($row['phq_item9_positive'] !== null ? (int) $row['phq_item9_positive'] : null),
            'rule_version' => $row['phq_rule_version'],
            'citation' => Phq9Rules::CITATION,
            'flag_text' => $positive && array_key_exists(9, $items) && (int) $items[9] >= 1 ? Phq9Rules::ITEM9_FLAG_TEXT : null,
            'flag_approved' => Phq9Rules::ITEM9_FLAG_APPROVED,
        ];
    }

    public function saveItem(int $patientId, string $date, int $itemNo, $score, int $userId): array
    {
        if ($itemNo < 1 || $itemNo > 9) throw new InvalidArgumentException('PHQ-9 item must be 1 to 9');
        $visit = $this->visits->present($patientId, $date, $userId);
        $vid = (int) $visit['id'];
        if ($this->blank($score)) {
            $this->db->prepare('DELETE FROM mh_phq9 WHERE visit_id = ? AND item_no = ?')->execute([$vid, $itemNo]);
        } else {
            if (!is_scalar($score) || !MentalCatalogue::has('phq_score', $score)) throw new InvalidArgumentException('Invalid PHQ-9 score');
            $this->db->prepare('INSERT INTO mh_phq9 (visit_id, item_no, score) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE score = VALUES(score)')->execute([$vid, $itemNo, (int) $score]);
        }
        $this->recompute($vid);
        return $this->state($vid);
    }

    public function saveDifficulty(int $patientId, string $date, $value, int $userId): array
    {
        $visit = $this->visits->present($patientId, $date, $userId);
        $vid = (int) $visit['id'];
        $v = $this->blank($value) ? null : $this->code($value, 'phq_difficulty', 'phq_difficulty');
        $this->db->prepare('UPDATE mh_visit SET phq_difficulty = ?, user_id = ? WHERE id = ?')->execute([$v, $userId ?: null, $vid]);
        return $this->state($vid);
    }

    private function recompute(int $visitId): void
    {
        $s = $this->db->prepare('SELECT item_no, score FROM mh_phq9 WHERE visit_id = ?');
        $s->execute([$visitId]);
        $scores = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $scores[(int) $r['item_no']] = (int) $r['score'];
        $sum = Phq9Rules::summarise($scores);
        $item9 = array_key_exists(9, $scores) ? ((int) $scores[9] >= 1 ? 1 : 0) : null;
        if ($sum === null) {
            $this->db->prepare('UPDATE mh_visit SET phq_total = NULL, phq_severity = NULL, phq_algorithm = NULL, phq_item9_positive = ?, phq_rule_version = NULL WHERE id = ?')
                ->execute([$item9, $visitId]);
            return;
        }
        $this->db->prepare('UPDATE mh_visit SET phq_total = ?, phq_severity = ?, phq_algorithm = ?, phq_item9_positive = ?, phq_rule_version = ? WHERE id = ?')
            ->execute([$sum['total'], $sum['severity'], $sum['algorithm'], $sum['item9_positive'], $sum['rule_version'], $visitId]);
    }
}
