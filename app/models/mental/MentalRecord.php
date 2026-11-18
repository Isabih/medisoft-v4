<?php
/** Shared checks for the Mental Health models. Host tables are read, never written. */
class MentalRecord
{
    const SERVICE_ID = 11;

    protected PDO $db;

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

    public function queued(int $patientId, string $date): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND `date` = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
        $s->execute([$patientId, self::SERVICE_ID, $date]);
        return (bool) $s->fetchColumn();
    }

    protected function requirePatient(int $patientId): void
    {
        if ($patientId <= 0 || !$this->patientExists($patientId)) throw new DomainException('No such patient');
    }

    protected function blank($value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    protected function code($value, string $list, string $field): int
    {
        if (!is_scalar($value) || !MentalCatalogue::has($list, $value)) {
            throw new InvalidArgumentException("Invalid value for $field");
        }
        return (int) $value;
    }

    protected function text($value, int $max, string $field): string
    {
        if (!is_scalar($value)) throw new InvalidArgumentException("Invalid value for $field");
        $v = trim((string) $value);
        if (mb_strlen($v) > $max) throw new InvalidArgumentException("$field is longer than $max characters");
        return $v;
    }
}
