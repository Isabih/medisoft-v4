<?php
/**
 * dn_visit — one row per (patient, visit date, service 9). Spec §5, §2.4, §2.6, D7.
 *
 * Saved one field at a time (the care modal autosaves), with an allow-list and coded values;
 * a blank always saves as NULL (the maternity autosave could not clear a field — not repeated).
 * The row is created on the first write and only for a patient who exists and is in the
 * service-9 queue on that date. Host tables are read, never written.
 */
class DentalVisitModel
{
    const SERVICE_ID = 9;   // services.id 9 = DENTISTRY (checked by the selftest)

    /** field => kind. Codes are the catalogue's (care/config/dn-catalogue.json "codes"). */
    const FIELDS = [
        'programmed_visit'    => 'yes_no',
        'general_exam_status' => 'exam_status',
        'general_exam_note'   => 'text',
        'hiv_detail'          => 'hiv_detail',
        'tpt'                 => 'yes_no',
        'tpt_year'            => 'year',
        'treatment_action'    => 'text',
        'education'           => 'text',
        'conclusion_of_exam'  => 'text',
        'next_rdv'            => 'date',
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

    /**
     * A return visit = the patient had an earlier live service-9 queue row. Derived from the host
     * queue at read time, never stored (same rule for the modal's "conclusion required", the
     * worklist chip and the register column).
     */
    public function previousVisitDate(int $patientId, string $date): ?string
    {
        $s = $this->db->prepare('SELECT MAX(`date`) FROM clientts WHERE client_id = ? AND service_id = ? AND `date` < ? AND `date` > \'1970-01-01\' AND (deleted IS NULL OR deleted = 0)');
        $s->execute([$patientId, self::SERVICE_ID, $date]); $v = $s->fetchColumn();
        return $v ? (string) $v : null;
    }

    public function find(int $patientId, string $date): ?array
    {
        $s = $this->db->prepare('SELECT * FROM dn_visit WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, self::SERVICE_ID]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** The visit id, creating the row on first use. Throws DomainException when the patient/queue check fails. */
    public function ensure(int $patientId, string $date, int $userId): int
    {
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        $row = $this->find($patientId, $date);
        if ($row) return (int) $row['id'];
        if (!$this->patientExists($patientId)) throw new DomainException('No such patient');
        if (!$this->queued($patientId, $date)) throw new DomainException('This patient is not in the Dentistry queue on ' . $date);
        $s = $this->db->prepare('INSERT IGNORE INTO dn_visit (patient_id, visit_date, service_id, user_id) VALUES (?, ?, ?, ?)');
        $s->execute([$patientId, $date, self::SERVICE_ID, $userId ?: null]);
        return (int) $this->find($patientId, $date)['id'];
    }

    /** Validates one value; returns what is stored (NULL for blank). */
    public function normalise(string $field, $value, string $visitDate)
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        if ($value === null || (is_string($value) && trim($value) === '')) return null;
        if (!is_scalar($value)) throw new InvalidArgumentException("Invalid value for $field");
        $v = is_string($value) ? trim($value) : $value;
        switch (self::FIELDS[$field]) {
            case 'yes_no': case 'exam_status': case 'hiv_detail':
                if (!in_array((string) $v, ['1', '2'], true)) throw new InvalidArgumentException("Invalid value for $field");
                return (int) $v;
            case 'year':
                $max = (int) substr($visitDate, 0, 4);
                if (!preg_match('/^\d{4}$/', (string) $v) || (int) $v < 1990 || (int) $v > $max) {
                    throw new InvalidArgumentException("TPT year must be a year between 1990 and $max");
                }
                return (int) $v;
            case 'date':
                if (!self::validDate((string) $v)) throw new InvalidArgumentException('Invalid date for ' . $field);
                if ((string) $v <= $visitDate) throw new InvalidArgumentException('The next appointment must be after the visit date (' . $visitDate . ')');
                return (string) $v;
            default:
                $v = (string) $v;
                if (mb_strlen($v) > self::TEXT_MAX) throw new InvalidArgumentException("$field is longer than " . self::TEXT_MAX . ' characters');
                return $v;
        }
    }

    /**
     * Saves one field and returns the whole row as stored. Dependent fields are kept coherent:
     * TPT only for PLHIV (hiv_detail 1), the TPT year only when TPT = yes; changing the parent clears
     * the dependants instead of leaving a contradiction behind.
     */
    public function saveField(int $patientId, string $date, string $field, $value, int $userId): array
    {
        $visitId = $this->ensure($patientId, $date, $userId);
        $v = $this->normalise($field, $value, $date);
        $row = $this->find($patientId, $date);
        if ($field === 'tpt' && $v !== null && (int) $row['hiv_detail'] !== 1) throw new InvalidArgumentException('TPT is recorded for PLHIV only: set the HIV detail first');
        if ($field === 'tpt_year' && $v !== null && (int) $row['tpt'] !== 1) throw new InvalidArgumentException('The TPT year needs TPT = Yes');
        $set = ["`$field` = ?"]; $args = [$v];
        if ($field === 'hiv_detail' && $v !== 1) { $set[] = '`tpt` = NULL'; $set[] = '`tpt_year` = NULL'; }
        if ($field === 'tpt' && $v !== 1) { $set[] = '`tpt_year` = NULL'; }
        $set[] = '`user_id` = ?'; $args[] = $userId ?: null;
        $args[] = $visitId;
        $this->db->prepare('UPDATE dn_visit SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
        return $this->find($patientId, $date);
    }

    /** RDV state derived at read time (D7): null | 'due' | 'overdue' | 'upcoming', relative to $today. */
    public static function rdvState(?string $nextRdv, string $today): ?string
    {
        if (!$nextRdv || $nextRdv <= '1970-01-01') return null;
        if ($nextRdv < $today) return 'overdue';
        if ($nextRdv === $today) return 'due';
        return 'upcoming';
    }
}
