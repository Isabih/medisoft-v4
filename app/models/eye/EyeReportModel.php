<?php
/**
 * Read models for the worklist chips and the eye register. Never writes a host table.
 * A missing eye table is "not known" (available false), never an empty count.
 */
class EyeReportModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** @return array{available:bool,rows:array<string,array>} keyed by patient id (string) */
    public function worklist(string $date): array
    {
        $queued = $this->db->prepare('SELECT DISTINCT client_id FROM clientts WHERE service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0)');
        $queued->execute([EyeCareVisitModel::SERVICE_ID, $date]);
        $ids = array_map('intval', $queued->fetchAll(PDO::FETCH_COLUMN));
        $rows = [];
        foreach ($ids as $id) $rows[(string) $id] = ['chips' => []];
        if (!$ids) return ['available' => true, 'rows' => $rows];
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $v = $this->db->prepare("SELECT id, patient_id, context FROM eye_visit WHERE service_id = ? AND visit_date = ? AND patient_id IN ($in)");
            $v->execute(array_merge([EyeCareVisitModel::SERVICE_ID, $date], $ids));
            $visits = $v->fetchAll(PDO::FETCH_ASSOC);
            $byVisit = [];
            foreach ($visits as $row) $byVisit[(int) $row['id']] = (int) $row['patient_id'];
            $dist = [];
            if ($byVisit) {
                $in2 = implode(',', array_fill(0, count($byVisit), '?'));
                $a = $this->db->prepare("SELECT visit_id, right_code, left_code FROM eye_assessment WHERE item_no = ? AND visit_id IN ($in2)");
                $a->execute(array_merge([(int) EyeCatalogue::all()['distance_item']], array_keys($byVisit)));
                foreach ($a->fetchAll(PDO::FETCH_ASSOC) as $r) $dist[(int) $r['visit_id']] = $r;
            }
            foreach ($visits as $row) {
                $pid = (string) (int) $row['patient_id'];
                if (!isset($rows[$pid])) continue;
                $chips = [];
                if ((int) $row['context'] === 1) {
                    $chips[] = ['text' => 'Campaign', 'cls' => 'info', 'title' => 'Consultation context: Campaign'];
                }
                $d = $dist[(int) $row['id']] ?? null;
                $right = $d && $d['right_code'] !== null ? (int) $d['right_code'] : null;
                $left = $d && $d['left_code'] !== null ? (int) $d['left_code'] : null;
                $worst = EyeCatalogue::worstDistance($right, $left);
                if ($worst !== null) {
                    $item = (int) EyeCatalogue::all()['distance_item'];
                    $bits = [];
                    $bits[] = 'Right eye: ' . ($right === null ? 'not assessed' : (EyeCatalogue::answerLabel($item, $right) ?? 'recorded'));
                    $bits[] = 'Left eye: ' . ($left === null ? 'not assessed' : (EyeCatalogue::answerLabel($item, $left) ?? 'recorded'));
                    $bits[] = 'An eye with no result is not given one.';
                    $chips[] = [
                        'text' => 'Vision ' . (EyeCatalogue::answerShort($item, $worst) ?? ''),
                        'cls' => 'muted',
                        'title' => 'Distance vision, worst assessed eye. ' . implode(' ', $bits),
                    ];
                }
                $rows[$pid]['chips'] = $chips;
            }
            return ['available' => true, 'rows' => $rows];
        } catch (Throwable $e) {
            return ['available' => false, 'rows' => (object) []];
        }
    }

    /**
     * Eye half of the register, keyed "patient_id|Y-m-d" for queue visits in the range.
     * available false: the eye tables could not be read. A visit with no eye row is simply absent.
     */
    public function register(string $from, string $to): array
    {
        try {
            $q = $this->db->prepare("SELECT c.client_id, DATE(c.`date`) d
                FROM clientts c
                WHERE c.service_id = ? AND DATE(c.`date`) BETWEEN ? AND ? AND (c.deleted IS NULL OR c.deleted = 0)
                GROUP BY c.client_id, DATE(c.`date`)");
            $q->execute([EyeCareVisitModel::SERVICE_ID, $from, $to]);
            $keys = [];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $keys[$r['client_id'] . '|' . $r['d']] = true;

            $v = $this->db->prepare('SELECT * FROM eye_visit WHERE service_id = ? AND visit_date BETWEEN ? AND ?');
            $v->execute([EyeCareVisitModel::SERVICE_ID, $from, $to]);
            $visits = $v->fetchAll(PDO::FETCH_ASSOC);
            $byId = [];
            foreach ($visits as $row) $byId[(int) $row['id']] = $row;
            $complaints = [];
            $assess = [];
            if ($byId) {
                $in = implode(',', array_fill(0, count($byId), '?'));
                $c = $this->db->prepare("SELECT visit_id, symptom_code, affected_eye FROM eye_complaint WHERE visit_id IN ($in) ORDER BY symptom_code");
                $c->execute(array_keys($byId));
                foreach ($c->fetchAll(PDO::FETCH_ASSOC) as $r) $complaints[(int) $r['visit_id']][] = $r;
                $a = $this->db->prepare("SELECT visit_id, item_no, right_code, left_code FROM eye_assessment WHERE visit_id IN ($in)");
                $a->execute(array_keys($byId));
                foreach ($a->fetchAll(PDO::FETCH_ASSOC) as $r) $assess[(int) $r['visit_id']][(int) $r['item_no']] = $r;
            }
            $rows = [];
            foreach ($visits as $row) {
                $k = $row['patient_id'] . '|' . $row['visit_date'];
                if (!isset($keys[$k])) continue;
                $vid = (int) $row['id'];
                $parts = [];
                foreach ($complaints[$vid] ?? [] as $c) {
                    $sym = EyeCatalogue::symptom((int) $c['symptom_code']);
                    $eye = $c['affected_eye'] === null ? null : EyeCatalogue::eye((int) $c['affected_eye']);
                    if (!$sym) continue;
                    $label = $sym['label'];
                    if ((int) $c['symptom_code'] === EyeCatalogue::otherCode() && $row['other_symptoms'] !== null && $row['other_symptoms'] !== '') {
                        $label .= ': ' . $row['other_symptoms'];
                    }
                    $parts[] = $label . ($eye ? ' (' . $eye['short'] . ')' : '');
                }
                $side = function (int $item, string $which) use ($assess, $vid) {
                    $cell = $assess[$vid][$item] ?? null;
                    if (!$cell || $cell[$which] === null) return null;
                    return EyeCatalogue::answerLabel($item, (int) $cell[$which]);
                };
                $dist = (int) EyeCatalogue::all()['distance_item'];
                $pin = (int) EyeCatalogue::all()['pinhole_item'];
                $near = (int) EyeCatalogue::all()['near_item'];
                $ctx = $row['context'] === null ? null : EyeCatalogue::context((int) $row['context']);
                $tx = $row['treatment_type'] === null ? null : EyeCatalogue::treatment((int) $row['treatment_type']);
                $rows[$k] = [
                    'context' => $ctx['label'] ?? null,
                    'context_code' => $row['context'] === null ? null : (int) $row['context'],
                    'complaints' => $parts ? implode('; ', $parts) : null,
                    'distance_re' => $side($dist, 'right_code'),
                    'distance_le' => $side($dist, 'left_code'),
                    'pinhole_re' => $side($pin, 'right_code'),
                    'pinhole_le' => $side($pin, 'left_code'),
                    'near_re' => $side($near, 'right_code'),
                    'near_le' => $side($near, 'left_code'),
                    'treatment_type' => $tx['label'] ?? null,
                    'treatment_action' => $row['treatment_action'] !== null && $row['treatment_action'] !== '' ? (string) $row['treatment_action'] : null,
                ];
            }
            return ['available' => true, 'rows' => $rows];
        } catch (Throwable $e) {
            return ['available' => false, 'rows' => []];
        }
    }
}
