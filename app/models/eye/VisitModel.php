<?php
/**
 * eye_visit — one row per patient, date and service 3.
 * Class name is EyeCareVisitModel so it does not collide with mental VisitModel
 * or the standalone module's EyeVisitModel.
 */
class EyeCareVisitModel
{
    const SERVICE_ID = 3;
    const TEXT_MAX = 4000;
    const FIELDS = [
        'context' => 'context',
        'treatment_type' => 'treatment',
        'treatment_action' => 'text',
        'education' => 'text',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public static function validDate($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
        [$y, $m, $dd] = array_map('intval', explode('-', $d));
        return checkdate($m, $dd, $y) && $y > 1970;
    }

    public function patientExists(int $patientId): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
        $s->execute([$patientId]);
        return (bool) $s->fetchColumn();
    }

    /** Live service-3 queue row for this patient on this date. Host clientts, read only. */
    public function queued(int $patientId, string $date): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
        $s->execute([$patientId, self::SERVICE_ID, $date]);
        return (bool) $s->fetchColumn();
    }

    public function find(int $patientId, string $date): ?array
    {
        $s = $this->db->prepare('SELECT * FROM eye_visit WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, self::SERVICE_ID]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function findById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM eye_visit WHERE id = ? AND service_id = ?');
        $s->execute([$id, self::SERVICE_ID]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * The visit id, creating the row on first use. Does not start a transaction.
     * context stays NULL until a save sets it (the caller applies the Regular default).
     */
    public function ensure(int $patientId, string $date, int $userId): int
    {
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        $row = $this->find($patientId, $date);
        if ($row) return (int) $row['id'];
        if (!$this->patientExists($patientId)) throw new DomainException('No such patient');
        if (!$this->queued($patientId, $date)) throw new DomainException('This patient is not in the Eye-care queue on ' . $date);
        $s = $this->db->prepare('INSERT IGNORE INTO eye_visit (patient_id, visit_date, service_id, user_id) VALUES (?, ?, ?, ?)');
        $s->execute([$patientId, $date, self::SERVICE_ID, $userId ?: null]);
        $row = $this->find($patientId, $date);
        if (!$row) throw new DomainException('The eye visit could not be opened');
        return (int) $row['id'];
    }

    public function normalise(string $field, $value)
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        if ($value === null || (is_string($value) && trim($value) === '')) return null;
        if (is_bool($value) || !is_scalar($value)) throw new InvalidArgumentException("Invalid value for $field");
        $v = is_string($value) ? trim($value) : $value;
        switch (self::FIELDS[$field]) {
            case 'context':
                if (!preg_match('/^[12]$/', (string) $v) || !EyeCatalogue::context((int) $v)) {
                    throw new InvalidArgumentException('Consultation context must be Campaign or Regular Consultation');
                }
                return (int) $v;
            case 'treatment':
                if (!preg_match('/^[123]$/', (string) $v) || !EyeCatalogue::treatment((int) $v)) {
                    throw new InvalidArgumentException('Treatment type must be eyewear, pharmacotherapy or both');
                }
                return (int) $v;
            default:
                $v = (string) $v;
                if (mb_strlen($v) > self::TEXT_MAX) throw new InvalidArgumentException("$field is longer than " . self::TEXT_MAX . ' characters');
                return $v;
        }
    }

    public function writeField(int $visitId, string $field, $value, int $userId): void
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        $s = $this->db->prepare("UPDATE eye_visit SET `$field` = ?, user_id = ? WHERE id = ? AND service_id = ?");
        $s->execute([$value, $userId ?: null, $visitId, self::SERVICE_ID]);
    }

    public function writeOther(int $visitId, ?string $text, int $userId): void
    {
        if ($text !== null && mb_strlen($text) > self::TEXT_MAX) {
            throw new InvalidArgumentException('other_symptoms is longer than ' . self::TEXT_MAX . ' characters');
        }
        $s = $this->db->prepare('UPDATE eye_visit SET other_symptoms = ?, user_id = ? WHERE id = ? AND service_id = ?');
        $s->execute([$text, $userId ?: null, $visitId, self::SERVICE_ID]);
    }

    public function touch(int $visitId, int $userId): void
    {
        $s = $this->db->prepare('UPDATE eye_visit SET user_id = ? WHERE id = ? AND service_id = ?');
        $s->execute([$userId ?: null, $visitId, self::SERVICE_ID]);
    }

    /** Regular Consultation when the visit was saved and the context is still empty. */
    public function applyDefaultContext(int $visitId): void
    {
        $s = $this->db->prepare('UPDATE eye_visit SET context = ? WHERE id = ? AND context IS NULL AND service_id = ?');
        $s->execute([EyeCatalogue::defaultContext(), $visitId, self::SERVICE_ID]);
    }

    public static function present(?array $row): ?array
    {
        if (!$row) return null;
        $int = function ($v) { return $v === null || $v === '' ? null : (int) $v; };
        return [
            'id' => (int) $row['id'],
            'patient_id' => (int) $row['patient_id'],
            'visit_date' => (string) $row['visit_date'],
            'service_id' => (int) $row['service_id'],
            'context' => $int($row['context']),
            'other_symptoms' => $row['other_symptoms'] !== null && $row['other_symptoms'] !== '' ? (string) $row['other_symptoms'] : null,
            'treatment_type' => $int($row['treatment_type']),
            'treatment_action' => $row['treatment_action'] !== null && $row['treatment_action'] !== '' ? (string) $row['treatment_action'] : null,
            'education' => $row['education'] !== null && $row['education'] !== '' ? (string) $row['education'] : null,
        ];
    }
}
