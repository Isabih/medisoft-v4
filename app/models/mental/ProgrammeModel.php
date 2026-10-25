<?php
require_once __DIR__ . '/MentalRecord.php';
require_once __DIR__ . '/MentalCatalogue.php';

/**
 * Read-only programme lists. Due and overdue come from mh_visit.next_rdv.
 * Defaulter day counts are not approved (decision D8): that view is unavailable, not zero.
 * Nothing here writes programme_status.
 */
class ProgrammeModel extends MentalRecord
{
    const VIEWS = ['active', 'due', 'overdue', 'defaulters', 'discharged'];

    public function list(string $view): array
    {
        if (!in_array($view, self::VIEWS, true)) throw new InvalidArgumentException('Unknown programme view');
        if ($view === 'defaulters') {
            return [
                'view' => 'defaulters',
                'available' => false,
                'count' => null,
                'rows' => null,
                'window' => null,
                'message' => 'Defaulter status is not calculated. The day counts are not approved (decision D8). Due and overdue are taken from the next appointment only.',
            ];
        }
        $today = date('Y-m-d');
        $n = (int) date('N');
        $monday = date('Y-m-d', strtotime($today . ' -' . ($n - 1) . ' days'));
        $sunday = date('Y-m-d', strtotime($today . ' +' . (7 - $n) . ' days'));
        $where = $view === 'discharged' ? 'e.discharged = 1' : 'e.discharged = 0';
        $sql = "SELECT e.id AS enrolment_id, e.patient_id, e.programme_status, e.discharged, e.discharge_status,
                       e.discharge_date, e.enrolled_on, p.family_name, p.given_name,
                       v.visit_date AS last_visit, v.next_rdv, v.phq_severity, v.phq_total, v.phq_item9_positive, v.classification,
                       (SELECT COUNT(*) FROM mh_visit x WHERE x.enrolment_id = e.id) AS visits
                FROM mh_enrolment e
                JOIN patients p ON p.patient_id = e.patient_id
                LEFT JOIN mh_visit v ON v.enrolment_id = e.id
                  AND v.visit_date = (SELECT MAX(v2.visit_date) FROM mh_visit v2 WHERE v2.enrolment_id = e.id)
                WHERE $where
                ORDER BY e.enrolled_on, e.id";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $rdv = ($r['next_rdv'] && $r['next_rdv'] > '1970-01-01') ? $r['next_rdv'] : null;
            $due = $rdv !== null && $rdv >= $today && $rdv <= $sunday;
            $overdue = $rdv !== null && $rdv < $today;
            if ($view === 'due' && !$due) continue;
            if ($view === 'overdue' && !$overdue) continue;
            $r['next_rdv'] = $rdv;
            $r['appointment'] = $overdue ? 'overdue' : ($due ? 'due' : ($rdv ? 'scheduled' : null));
            $r['kind'] = (int) $r['visits'] > 1 ? 'followup' : 'initial';
            $cat = MentalCatalogue::all();
            $r['programme_status_label'] = $cat['programme_status'][(string) $r['programme_status']] ?? null;
            $r['phq_severity_label'] = $r['phq_severity'] !== null ? ($cat['phq_severity'][(string) $r['phq_severity']] ?? null) : null;
            $r['item9_positive'] = $r['phq_item9_positive'] === null ? null : (int) $r['phq_item9_positive'];
            unset($r['phq_item9_positive']);
            $out[] = $r;
        }
        return [
            'view' => $view,
            'available' => true,
            'count' => count($out),
            'rows' => $out,
            'window' => ['from' => $monday, 'to' => $sunday, 'today' => $today],
            'message' => null,
        ];
    }

    /**
     * Chips for one day's service-11 queue. Host queue rows always come back.
     * Programme fields are null-as-unavailable when the mh_ tables cannot be read, never a made-up status.
     */
    public function queue(string $date): array
    {
        if (!self::validDate($date)) throw new InvalidArgumentException('date must be YYYY-MM-DD');
        require_once __DIR__ . '/MentalCatalogue.php';
        require_once __DIR__ . '/Phq9Rules.php';
        $q = $this->db->prepare('SELECT DISTINCT client_id FROM clientts WHERE service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0)');
        $q->execute([self::SERVICE_ID, $date]);
        $ids = array_values(array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN)));
        $rows = [];
        foreach ($ids as $id) $rows[$id] = ['chips' => []];
        if (!$ids) return ['available' => true, 'rows' => $rows];
        try {
            $this->db->query('SELECT 1 FROM mh_enrolment LIMIT 1');
            $in = implode(',', array_fill(0, count($ids), '?'));
            $e = $this->db->prepare("SELECT id, patient_id, programme_status FROM mh_enrolment WHERE discharged = 0 AND patient_id IN ($in)");
            $e->execute($ids);
            $open = [];
            foreach ($e->fetchAll(PDO::FETCH_ASSOC) as $r) $open[(int) $r['patient_id']] = $r;
            $visits = [];
            if ($open) {
                $eids = array_values(array_map(fn($r) => (int) $r['id'], $open));
                $in2 = implode(',', array_fill(0, count($eids), '?'));
                $v = $this->db->prepare("SELECT enrolment_id, visit_date, next_rdv, phq_severity, phq_item9_positive FROM mh_visit WHERE enrolment_id IN ($in2) ORDER BY visit_date");
                $v->execute($eids);
                foreach ($v->fetchAll(PDO::FETCH_ASSOC) as $r) $visits[(int) $r['enrolment_id']][] = $r;
            }
            $cat = MentalCatalogue::all();
            foreach ($ids as $id) {
                if (!isset($open[$id])) {
                    $rows[$id]['chips'] = [['text' => 'Not enrolled', 'cls' => 'muted', 'title' => 'No open mental health episode']];
                    continue;
                }
                $ep = $open[$id];
                $list = $visits[(int) $ep['id']] ?? [];
                $prior = array_values(array_filter($list, fn($r) => $r['visit_date'] < $date));
                $today = null;
                foreach ($list as $r) if ($r['visit_date'] === $date) $today = $r;
                $latest = $today ?: ($prior ? $prior[count($prior) - 1] : null);
                $chips = [[
                    'text' => $cat['programme_status'][(string) $ep['programme_status']] ?? 'Open',
                    'cls' => 'info',
                    'title' => 'Programme status',
                ], [
                    'text' => $prior ? 'Follow-up' : 'Initial',
                    'cls' => $prior ? 'info' : 'muted',
                    'title' => 'From the visits of this episode',
                ]];
                if ($latest && $latest['phq_severity'] !== null) {
                    $chips[] = ['text' => 'PHQ ' . ($cat['phq_severity'][(string) $latest['phq_severity']] ?? ''), 'cls' => 'muted', 'title' => 'Last recorded PHQ-9 severity'];
                }
                if ($latest && (int) $latest['phq_item9_positive'] === 1) {
                    $chips[] = ['text' => 'Item 9', 'cls' => 'danger', 'title' => Phq9Rules::ITEM9_FLAG_TEXT];
                }
                $rdv = $latest && $latest['next_rdv'] && $latest['next_rdv'] > '1970-01-01' ? $latest['next_rdv'] : null;
                if ($rdv) {
                    $state = $rdv < $date ? 'overdue' : ($rdv === $date ? 'due' : 'scheduled');
                    $chips[] = ['text' => ($state === 'overdue' ? 'Overdue ' : ($state === 'due' ? 'Due ' : 'Next ')) . $rdv, 'cls' => $state === 'overdue' ? 'warning' : 'muted', 'title' => 'Next appointment on the programme visit'];
                }
                $rows[$id]['chips'] = $chips;
            }
            return ['available' => true, 'rows' => $rows];
        } catch (Throwable $e) {
            error_log('[mh queue] ' . $e->getMessage());
            foreach ($ids as $id) {
                $rows[$id]['chips'] = [['text' => 'Programme record unavailable', 'cls' => 'warning', 'title' => 'The mental health tables could not be read']];
            }
            return ['available' => false, 'rows' => $rows];
        }
    }
}
