<?php
require_once __DIR__ . '/MarModel.php';

/** Read-only ward overview. Slot rows are refreshed first so today's pending doses exist. */
class CensusModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function census(?int $roomId = null, string $q = ''): array
    {
        $open = $this->db->query('SELECT id FROM ipd_admission WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN);
        $mar = new MarModel($this->db, new AdmissionModel($this->db));
        foreach ($open as $id) {
            try { $mar->regenerate((int) $id); } catch (Throwable $e) { /* a bad prescription stays unscheduled */ }
        }
        $today = date('Y-m-d');
        $sql = "SELECT a.id, a.patient_id, a.admitted_at, a.waiting_room, a.room_id, a.bed_id, a.service_id, a.hiv_detail,
                       a.presumptive_diagnosis, r.name AS room_name, b.label AS bed_label,
                       p.family_name, p.given_name, p.sex,
                       (SELECT COUNT(*) FROM ipd_mar_slot s WHERE s.admission_id = a.id AND s.status = 1 AND s.scheduled_at >= ? AND s.scheduled_at < ? + INTERVAL 1 DAY) AS pending_today,
                       (SELECT MAX(taken_at) FROM ipd_observation o WHERE o.admission_id = a.id) AS last_obs
                FROM ipd_admission a
                JOIN patients p ON p.patient_id = a.patient_id
                LEFT JOIN ipd_room r ON r.id = a.room_id
                LEFT JOIN ipd_bed b ON b.id = a.bed_id
                WHERE a.status = 1";
        $args = [$today . ' 00:00:00', $today];
        if ($roomId) { $sql .= ' AND a.room_id = ?'; $args[] = $roomId; }
        if ($q !== '') { $sql .= ' AND (p.family_name LIKE ? OR p.given_name LIKE ? OR CAST(a.patient_id AS CHAR) = ?)'; $like = '%' . $q . '%'; array_push($args, $like, $like, $q); }
        $sql .= ' ORDER BY r.name, b.label, a.admitted_at';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        $diag = $this->db->prepare('SELECT d.english FROM diag_client dc JOIN diags d ON d.id = dc.diag_id WHERE dc.client_id = ? AND dc.deleted = 0 AND dc.diag_id > 0 ORDER BY dc.date DESC, dc.id DESC LIMIT 1');
        foreach ($rows as &$row) {
            $diag->execute([(int) $row['patient_id']]);
            $row['diagnosis'] = (string) ($diag->fetchColumn() ?: $row['presumptive_diagnosis']);
            $row['patient_name'] = trim($row['family_name'] . ' ' . $row['given_name']);
            try { $row['days_in'] = IpdRules::nights($row['admitted_at'], date('Y-m-d')); }
            catch (Throwable $e) { $row['days_in'] = null; }
            $flags = [];
            if ((int) $row['waiting_room'] === 1) $flags[] = 'Waiting room';
            if ((int) $row['pending_today'] > 0) $flags[] = $row['pending_today'] . ' dose' . ((int) $row['pending_today'] === 1 ? '' : 's') . ' pending';
            if (!$row['last_obs'] || $row['last_obs'] < date('Y-m-d H:i:s', time() - 86400)) $flags[] = 'No observation in 24 h';
            if ((int) $row['hiv_detail'] === 2) $flags[] = 'Newly HIV positive';
            $row['flags'] = $flags;
        }
        $beds = (int) $this->db->query('SELECT COUNT(*) FROM ipd_bed b JOIN ipd_room r ON r.id = b.room_id WHERE b.active = 1 AND r.active = 1')->fetchColumn();
        $occupied = (int) $this->db->query('SELECT COUNT(*) FROM ipd_admission WHERE status = 1 AND bed_id IS NOT NULL')->fetchColumn();
        $waiting = (int) $this->db->query('SELECT COUNT(*) FROM ipd_admission WHERE status = 1 AND waiting_room = 1')->fetchColumn();
        return [
            'rows' => $rows,
            'counts' => ['beds' => $beds, 'occupied' => $occupied, 'free' => max(0, $beds - $occupied), 'waiting' => $waiting, 'open' => count($open)],
        ];
    }

    /** Bed label for each patient who currently has an open admission. Empty when the tables are absent. */
    public function bedChips(): array
    {
        try {
            $s = $this->db->query('SELECT a.patient_id, a.id AS admission_id, a.waiting_room, r.name AS room_name, b.label AS bed_label
                FROM ipd_admission a
                LEFT JOIN ipd_room r ON r.id = a.room_id
                LEFT JOIN ipd_bed b ON b.id = a.bed_id
                WHERE a.status = 1');
            $rows = [];
            foreach ($s as $r) {
                $waiting = (int) $r['waiting_room'] === 1 || $r['bed_label'] === null || $r['bed_label'] === '';
                $text = $waiting ? 'Waiting room' : trim($r['room_name'] . ' · ' . $r['bed_label']);
                $rows[(string) $r['patient_id']] = ['chips' => [[
                    'text' => $text,
                    'cls' => 'info',
                    'title' => 'Open inpatient admission ' . $r['admission_id'],
                ]]];
            }
            return ['available' => true, 'rows' => $rows];
        } catch (Throwable $e) {
            return ['available' => false, 'rows' => []];
        }
    }
}
