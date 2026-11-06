<?php
/**
 * Shared systematic examination. A row is allowed when an inpatient stay covers
 * that patient, service, and date. It does not open the table to every service.
 */
class PhysicalExamModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function forVisit(int $patientId, string $date, int $service): array
    {
        $this->key($patientId, $date, $service);
        $s = $this->db->prepare('SELECT * FROM care_physical_exam WHERE patient_id = ? AND visit_date = ? AND service_id = ? ORDER BY system_code');
        $s->execute([$patientId, $date, $service]);
        $rows = [];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $r['findings'] = $r['findings'] ? json_decode($r['findings'], true) : [];
            $rows[] = $r;
        }
        return $rows;
    }

    public function save(int $patientId, string $date, int $service, int $system, $status, $findings, ?string $note, int $userId): array
    {
        $this->key($patientId, $date, $service);
        if (!$this->stayCovers($patientId, $date, $service)) throw new DomainException('This patient has no inpatient stay for that service on that date');
        $cat = $this->catalogue();
        if (!isset($cat[(string) $system])) throw new InvalidArgumentException('Unknown examination system');
        $note = $note !== null ? trim($note) : '';
        if (mb_strlen($note) > 4000) throw new InvalidArgumentException('The note is too long');
        if ($status === null || $status === '') {
            $this->db->prepare('DELETE FROM care_physical_exam WHERE patient_id = ? AND visit_date = ? AND service_id = ? AND system_code = ?')
                ->execute([$patientId, $date, $service, $system]);
            return $this->forVisit($patientId, $date, $service);
        }
        $status = (int) $status;
        if (!in_array($status, [1, 2], true)) throw new InvalidArgumentException('Status is Normal or Abnormal');
        $codes = [];
        if ($status === 2 && is_array($findings)) {
            foreach ($findings as $code) {
                $code = (string) $code;
                if (!isset($cat[(string) $system]['findings'][$code])) throw new InvalidArgumentException('Unknown finding');
                $codes[$code] = $code;
            }
        }
        $json = $codes ? json_encode(array_values($codes)) : null;
        $this->db->prepare('INSERT INTO care_physical_exam (patient_id, visit_date, service_id, system_code, status, findings, note, user_id)
            VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), findings = VALUES(findings), note = VALUES(note), user_id = VALUES(user_id)')
            ->execute([$patientId, $date, $service, $system, $status, $json, $note === '' ? null : $note, $userId ?: null]);
        return $this->forVisit($patientId, $date, $service);
    }

    private function key(int $patientId, string $date, int $service): void
    {
        if ($patientId <= 0 || $service <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidArgumentException('Patient, date, and service are required');
        }
    }

    private function stayCovers(int $patientId, string $date, int $service): bool
    {
        if (!$this->table('ipd_admission')) return false;
        $s = $this->db->prepare('SELECT 1 FROM ipd_admission WHERE patient_id = ? AND service_id = ? AND DATE(admitted_at) <= ? AND (discharged_at IS NULL OR DATE(discharged_at) >= ?) LIMIT 1');
        $s->execute([$patientId, $service, $date, $date]);
        return (bool) $s->fetchColumn();
    }

    private function table(string $name): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$name]);
        return (int) $s->fetchColumn() > 0;
    }

    private function catalogue(): array
    {
        $path = dirname(__DIR__, 3) . '/care/config/ipd-catalogue.json';
        $raw = json_decode((string) file_get_contents($path), true);
        return is_array($raw['exam'] ?? null) ? $raw['exam'] : [];
    }
}
