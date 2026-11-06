<?php
/**
 * care_visit_history — the shared clinical History step (decision D10, PLANS/06-mental-health §2.3,
 * §5; reused by PLANS/08-dental §2.3). The nine eBuzima history fields, one row per
 * (patient, visit date, service), saved one field at a time. Not a dental table: any care module
 * whose service is listed in SERVICES may use it.
 *
 * A row is created only for a patient in that service's queue on that date (host clientts, read only).
 */
class VisitHistoryModel
{
    /** Queue services allowed to write history. An inpatient stay may also write it for its own service and dates. */
    const SERVICES = [8, 9, 11];   // 8 Surgery (PLANS/12-surgery §3.1)

    const FIELDS = [
        'history_present_illness'  => 'text',
        'immunization_vat'         => 'text',
        'gyneco_obstetric_history' => 'text',
        'allergy'                  => 'allergy',   // 1 yes · 2 no · 3 unknown
        'allergy_specify'          => 'short',
        'lifestyle'                => 'text',
        'psychosocial_status'      => 'text',
        'family_history'           => 'text',
        'current_medications'      => 'text',
    ];
    const TEXT_MAX = 4000;
    const SHORT_MAX = 255;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function find(int $patientId, string $date, int $service): ?array
    {
        $s = $this->db->prepare('SELECT * FROM care_visit_history WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, $service]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function saveField(int $patientId, string $date, int $service, string $field, $value, int $userId): array
    {
        $stay = $this->stayCovers($patientId, $date, $service);
        if (!in_array($service, self::SERVICES, true) && !$stay) throw new InvalidArgumentException("History is not enabled for service $service");
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new InvalidArgumentException('Invalid visit date');
        }
        $v = $this->normalise($field, $value);
        $row = $this->find($patientId, $date, $service);
        if (!$row) {
            $s = $this->db->prepare('SELECT 1 FROM patients WHERE patient_id = ?'); $s->execute([$patientId]);
            if (!$s->fetchColumn()) throw new DomainException('No such patient');
            if (!$stay) {
                $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
                $s->execute([$patientId, $service, $date]);
                if (!$s->fetchColumn()) throw new DomainException('This patient is not in that queue on ' . $date);
            }
            $this->db->prepare('INSERT IGNORE INTO care_visit_history (patient_id, visit_date, service_id, user_id) VALUES (?,?,?,?)')
                     ->execute([$patientId, $date, $service, $userId ?: null]);
            $row = $this->find($patientId, $date, $service);
        }
        if ($field === 'allergy_specify' && $v !== null && (int) $row['allergy'] !== 1) throw new InvalidArgumentException('Specify the allergy only when Allergy = Yes');
        $set = ["`$field` = ?"]; $args = [$v];
        if ($field === 'allergy' && $v !== 1) $set[] = '`allergy_specify` = NULL';
        $set[] = '`user_id` = ?'; $args[] = $userId ?: null; $args[] = (int) $row['id'];
        $this->db->prepare('UPDATE care_visit_history SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
        return $this->find($patientId, $date, $service);
    }

    /** True when an open or closed inpatient stay covers this patient, service, and date. */
    private function stayCovers(int $patientId, string $date, int $service): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ipd_admission'");
        $s->execute();
        if ((int) $s->fetchColumn() === 0) return false;
        $s = $this->db->prepare('SELECT 1 FROM ipd_admission WHERE patient_id = ? AND service_id = ? AND DATE(admitted_at) <= ? AND (discharged_at IS NULL OR DATE(discharged_at) >= ?) LIMIT 1');
        $s->execute([$patientId, $service, $date, $date]);
        return (bool) $s->fetchColumn();
    }

    private function normalise(string $field, $value)
    {
        if ($value === null || (is_string($value) && trim($value) === '')) return null;
        if (!is_scalar($value)) throw new InvalidArgumentException("Invalid value for $field");
        $v = trim((string) $value);
        switch (self::FIELDS[$field]) {
            case 'allergy':
                if (!in_array($v, ['1', '2', '3'], true)) throw new InvalidArgumentException('Invalid value for allergy');
                return (int) $v;
            case 'short':
                if (mb_strlen($v) > self::SHORT_MAX) throw new InvalidArgumentException("$field is longer than " . self::SHORT_MAX . ' characters');
                return $v;
            default:
                if (mb_strlen($v) > self::TEXT_MAX) throw new InvalidArgumentException("$field is longer than " . self::TEXT_MAX . ' characters');
                return $v;
        }
    }
}
