<?php
/**
 * eye_visit — one row per (patient, visit date, service 3). PLANS/03-eye-care §5.
 *
 * Saved one field at a time (the care modal autosaves) with an allow-list and coded values; a blank
 * always saves as NULL. The row is created on the first write, only for a patient who exists and is
 * in the service-3 queue on that date; a new row starts with the Regular context (requirements §6:
 * default Regular). Host tables are read, never written.
 * other_symptoms is not saved here: it belongs to the complaint set (EyeComplaintModel).
 */
require_once __DIR__ . '/EyeRules.php';

class EyeVisitModel
{
    const SERVICE_ID = 3;   // services.id 3 = OPHTALMOLOGY (host spelling, checked by the selftest)

    /** field => kind */
    const FIELDS = [
        'context'          => 'context',
        'treatment_type'   => 'treatment',
        'treatment_action' => 'text',
        'education'        => 'text',
    ];
    const TEXT_MAX = 4000;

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
        $s->execute([$patientId]); return (bool) $s->fetchColumn();
    }

    /** The patient has a live queue row in this service on this date (host clientts, read only). */
    public function queued(int $patientId, string $date, int $service = self::SERVICE_ID): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
        $s->execute([$patientId, $service, $date]); return (bool) $s->fetchColumn();
    }

    public function find(int $patientId, string $date): ?array
    {
        $s = $this->db->prepare('SELECT * FROM eye_visit WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, self::SERVICE_ID]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** The visit id, creating the row on first use. DomainException when the patient / queue check fails. */
    public function ensure(int $patientId, string $date, int $userId): int
    {
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        $row = $this->find($patientId, $date);
        if ($row) return (int) $row['id'];
        if (!$this->patientExists($patientId)) throw new DomainException('No such patient');
        if (!$this->queued($patientId, $date)) throw new DomainException('This patient is not in the Eye-care queue on ' . $date);
        $default = (int) (EyeRules::catalogue()['default_context'] ?? 2);
        $s = $this->db->prepare('INSERT IGNORE INTO eye_visit (patient_id, visit_date, service_id, context, user_id) VALUES (?, ?, ?, ?, ?)');
        $s->execute([$patientId, $date, self::SERVICE_ID, $default, $userId ?: null]);
        return (int) $this->find($patientId, $date)['id'];
    }

    /** Validates one value; returns what is stored (NULL for blank). */
    public function normalise(string $field, $value)
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        if ($value === null || (is_string($value) && trim($value) === '')) return null;
        if (!is_scalar($value) || is_bool($value)) throw new InvalidArgumentException("Invalid value for $field");
        $v = is_string($value) ? trim($value) : $value;
        switch (self::FIELDS[$field]) {
            case 'context':
                if (!EyeRules::isCode('context', $v)) throw new InvalidArgumentException('Invalid consultation context');
                return (int) $v;
            case 'treatment':
                if (!EyeRules::isCode('treatment', $v)) throw new InvalidArgumentException('Invalid "patient prescribed to" value');
                return (int) $v;
            default:
                $v = (string) $v;
                if (mb_strlen($v) > self::TEXT_MAX) throw new InvalidArgumentException("$field is longer than " . self::TEXT_MAX . ' characters');
                return $v;
        }
    }

    /** Saves one field and returns the whole row as stored. */
    public function saveField(int $patientId, string $date, string $field, $value, int $userId): array
    {
        $v = $this->normalise($field, $value);      // validate before creating anything
        $visitId = $this->ensure($patientId, $date, $userId);
        $this->db->prepare("UPDATE eye_visit SET `$field` = ?, user_id = ? WHERE id = ?")->execute([$v, $userId ?: null, $visitId]);
        return $this->find($patientId, $date);
    }
}
