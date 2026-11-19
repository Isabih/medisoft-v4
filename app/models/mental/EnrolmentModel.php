<?php
require_once __DIR__ . '/MentalRecord.php';
require_once __DIR__ . '/MentalCatalogue.php';

/**
 * mh_enrolment. One open episode per patient (open_key UNIQUE while discharged = 0).
 * Discharge writes only this table. It never writes the visit outcome.
 */
class EnrolmentModel extends MentalRecord
{
    const FIELDS = [
        'accompanied' => 'yes_no',
        'accompanied_by' => 'name',
        'accompanied_relation' => 'accompanied_relation',
        'accompanied_relation_other' => 'short',
        'accompanied_contact' => 'contact',
        'referral_source' => 'referral_source',
        'referral_other' => 'short',
        'referral_details' => 'text',
        'programme_status' => 'programme_status',
        'abandoned_reason' => 'text',
        'married' => 'yes_no',
        'marital_status' => 'marital_status',
        'side_partners_count' => 'count',
        'ever_had_children' => 'yes_no',
        'children_count' => 'count',
        'spouse_legally_married' => 'yes_no',
        'spouse_has_children' => 'yes_no',
        'spouse_children_count' => 'count',
        'spouse_alive' => 'yes_no',
        'spouse_death_date' => 'date',
        'spouse_still_together' => 'yes_no',
        'father_alive' => 'yes_no',
        'father_death_date' => 'date',
        'father_other_partners' => 'yes_no',
        'father_other_partners_count' => 'count',
        'mother_alive' => 'yes_no',
        'mother_death_date' => 'date',
        'mother_other_partners' => 'yes_no',
        'mother_other_partners_count' => 'count',
        'parents_legally_married' => 'yes_no',
        'parents_together' => 'yes_no',
        'has_siblings' => 'yes_no',
        'siblings_count' => 'count',
    ];

    const SPOUSE = [
        'marital_status', 'side_partners_count', 'spouse_legally_married', 'spouse_has_children',
        'spouse_children_count', 'spouse_alive', 'spouse_death_date', 'spouse_still_together',
    ];

    public function open(int $patientId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM mh_enrolment WHERE patient_id = ? AND discharged = 0 ORDER BY id DESC LIMIT 1');
        $s->execute([$patientId]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function closedCount(int $patientId): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM mh_enrolment WHERE patient_id = ? AND discharged = 1');
        $s->execute([$patientId]);
        return (int) $s->fetchColumn();
    }

    /** Explicit enrolment. A second open episode is refused, including a concurrent insert. */
    public function openNew(int $patientId, string $date, int $userId): array
    {
        $this->requirePatient($patientId);
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid enrolment date');
        if ($this->open($patientId)) throw new DomainException('This patient already has an open mental health episode');
        try {
            $this->db->prepare('INSERT INTO mh_enrolment (patient_id, enrolled_on, user_id) VALUES (?,?,?)')
                ->execute([$patientId, $date, $userId ?: null]);
        } catch (PDOException $e) {
            if ($this->isDuplicateOpen($e)) throw new DomainException('This patient already has an open mental health episode');
            throw $e;
        }
        return $this->open($patientId);
    }

    /** Used by the first visit of an episode. Reuses the open row if a concurrent request created it. */
    public function openOrCreate(int $patientId, string $date, int $userId): array
    {
        $this->requirePatient($patientId);
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        if (!$this->queued($patientId, $date)) throw new DomainException('This patient is not in the Mental Health queue on ' . $date);
        $row = $this->open($patientId);
        if ($row) return $row;
        try {
            $this->db->prepare('INSERT INTO mh_enrolment (patient_id, enrolled_on, user_id) VALUES (?,?,?)')
                ->execute([$patientId, $date, $userId ?: null]);
        } catch (PDOException $e) {
            if (!$this->isDuplicateOpen($e)) throw $e;
        }
        $row = $this->open($patientId);
        if (!$row) throw new DomainException('The mental health episode could not be opened');
        return $row;
    }

    public function saveField(int $patientId, string $field, $value, int $userId): array
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        $row = $this->open($patientId);
        if (!$row) throw new DomainException('No open mental health episode');
        $v = $this->normalise($field, $value);
        $clear = $this->clears($field, $v);
        $set = ["`$field` = ?"];
        $args = [$v];
        foreach ($clear as $c) $set[] = "`$c` = NULL";
        $set[] = '`user_id` = ?';
        $args[] = $userId ?: null;
        $args[] = (int) $row['id'];
        $this->db->prepare('UPDATE mh_enrolment SET ' . implode(', ', $set) . ' WHERE id = ? AND discharged = 0')->execute($args);
        return $this->open($patientId);
    }

    /**
     * Programme discharge. Updates mh_enrolment only.
     * The caller must already have confirmed. Visit outcome tables are not named here.
     */
    public function discharge(int $patientId, array $in, int $userId): array
    {
        $row = $this->open($patientId);
        if (!$row) throw new DomainException('No open mental health episode');
        $status = $this->code($in['discharge_status'] ?? null, 'discharge_status', 'discharge_status');
        $date = $in['discharge_date'] ?? null;
        if (!is_string($date) || !self::validDate($date)) throw new InvalidArgumentException('discharge_date must be YYYY-MM-DD');
        if ($date < $row['enrolled_on']) throw new InvalidArgumentException('The discharge date cannot be before the enrolment date');
        $service = $this->blank($in['discharging_service'] ?? null) ? null : $this->text($in['discharging_service'], 150, 'discharging_service');
        $summary = $this->blank($in['clinical_summary'] ?? null) ? null : $this->text($in['clinical_summary'], 4000, 'clinical_summary');
        $autopsy = $this->blank($in['autopsy'] ?? null) ? null : $this->code($in['autopsy'], 'yes_no', 'autopsy');
        $reason = $this->blank($in['discharge_abandon_reason'] ?? null) ? null : $this->text($in['discharge_abandon_reason'], 4000, 'discharge_abandon_reason');
        if ($status === 4 && $autopsy === null) throw new InvalidArgumentException('Autopsy is required when the patient died');
        if ($status !== 4) $autopsy = null;
        if ($status === 6 && $reason === null) throw new InvalidArgumentException('A reason is required when the patient abandoned');
        if ($status !== 6) $reason = null;
        $this->db->prepare('UPDATE mh_enrolment SET discharged = 1, discharge_status = ?, discharge_date = ?, discharging_service = ?, autopsy = ?, discharge_abandon_reason = ?, clinical_summary = ?, user_id = ? WHERE id = ? AND discharged = 0')
            ->execute([$status, $date, $service, $autopsy, $reason, $summary, $userId ?: null, (int) $row['id']]);
        $s = $this->db->prepare('SELECT * FROM mh_enrolment WHERE id = ?');
        $s->execute([(int) $row['id']]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    private function normalise(string $field, $value)
    {
        if ($this->blank($value)) return null;
        switch (self::FIELDS[$field]) {
            case 'yes_no': return $this->code($value, 'yes_no', $field);
            case 'accompanied_relation':
            case 'referral_source':
            case 'programme_status':
            case 'marital_status':
                return $this->code($value, self::FIELDS[$field], $field);
            case 'count':
                if (!is_scalar($value) || !preg_match('/^\d{1,2}$/', (string) $value)) throw new InvalidArgumentException("Invalid value for $field");
                return (int) $value;
            case 'date':
                if (!is_string($value) || !self::validDate($value)) throw new InvalidArgumentException("Invalid date for $field");
                if ($value > date('Y-m-d')) throw new InvalidArgumentException("$field cannot be in the future");
                return $value;
            case 'name': return $this->text($value, 150, $field);
            case 'contact': return $this->text($value, 80, $field);
            case 'short': return $this->text($value, 255, $field);
            default: return $this->text($value, 4000, $field);
        }
    }

    /** Conditional details that must not survive once their condition is gone. */
    private function clears(string $field, $value): array
    {
        $c = [];
        if ($field === 'accompanied' && $value !== 1) $c = ['accompanied_by', 'accompanied_relation', 'accompanied_relation_other', 'accompanied_contact'];
        if ($field === 'accompanied_relation' && $value !== 4) $c = ['accompanied_relation_other'];
        if ($field === 'referral_source' && $value !== 5) $c = ['referral_other'];
        if ($field === 'programme_status' && $value !== 2) $c = ['abandoned_reason'];
        if ($field === 'married' && $value !== 1) $c = self::SPOUSE;
        if ($field === 'married' && $value === 1) $c = ['ever_had_children', 'children_count'];
        if ($field === 'marital_status' && $value !== 2) $c = ['side_partners_count'];
        if ($field === 'ever_had_children' && $value !== 1) $c = ['children_count'];
        if ($field === 'spouse_has_children' && $value !== 1) $c = ['spouse_children_count'];
        if ($field === 'spouse_alive' && $value !== 2) $c = ['spouse_death_date'];
        if ($field === 'father_alive' && $value !== 2) $c = ['father_death_date'];
        if ($field === 'mother_alive' && $value !== 2) $c = ['mother_death_date'];
        if ($field === 'father_other_partners' && $value !== 1) $c = ['father_other_partners_count'];
        if ($field === 'mother_other_partners' && $value !== 1) $c = ['mother_other_partners_count'];
        if ($field === 'has_siblings' && $value !== 1) $c = ['siblings_count'];
        return $c;
    }

    private function isDuplicateOpen(PDOException $e): bool
    {
        return $e->getCode() === '23000' && stripos($e->getMessage(), 'uq_mh_enrolment_open') !== false;
    }
}
