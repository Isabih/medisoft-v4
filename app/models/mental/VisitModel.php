<?php
require_once __DIR__ . '/MentalRecord.php';
require_once __DIR__ . '/MentalCatalogue.php';
require_once __DIR__ . '/EnrolmentModel.php';

/**
 * mh_visit. One row per patient, date and service 11.
 * Initial versus follow-up is the first visit of the enrolment, computed here, never stored.
 * next_rdv is this table only. The host appointement table is not written.
 * PHQ totals are not in the field allow-list: Phq9Model writes them.
 */
class VisitModel extends MentalRecord
{
    const FIELDS = [
        'programmed_visit' => 'yes_no',
        'missed_rdv_date' => 'date',
        'hiv_detail' => 'hiv_detail',
        'tpt' => 'yes_no',
        'tpt_year' => 'year',
        'classification' => 'classification',
        'treatment_type' => 'treatment_type',
        'treatment_action' => 'text',
        'education' => 'text',
        'session_observations' => 'text',
        'treatment_provided' => 'text',
        'next_rdv' => 'future_date',
    ];

    private EnrolmentModel $enrolments;

    public function __construct(PDO $db, ?EnrolmentModel $enrolments = null)
    {
        parent::__construct($db);
        $this->enrolments = $enrolments ?: new EnrolmentModel($db);
    }

    public function find(int $patientId, string $date): ?array
    {
        $s = $this->db->prepare('SELECT * FROM mh_visit WHERE patient_id = ? AND visit_date = ? AND service_id = ?');
        $s->execute([$patientId, $date, self::SERVICE_ID]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function present(int $patientId, string $date, int $userId): array
    {
        if (!self::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        $row = $this->find($patientId, $date);
        if ($row) return $this->withKind($row);
        $ep = $this->enrolments->openOrCreate($patientId, $date, $userId);
        try {
            $this->db->prepare('INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id, user_id) VALUES (?,?,?,?,?)')
                ->execute([(int) $ep['id'], $patientId, $date, self::SERVICE_ID, $userId ?: null]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
        }
        $row = $this->find($patientId, $date);
        if (!$row) throw new DomainException('The mental health visit could not be recorded');
        return $this->withKind($row);
    }

    public function saveField(int $patientId, string $date, string $field, $value, int $userId): array
    {
        if (!isset(self::FIELDS[$field])) throw new InvalidArgumentException("Unknown field '$field'");
        $row = $this->find($patientId, $date) ?: $this->present($patientId, $date, $userId);
        $v = $this->normalise($field, $value, $date);
        if ($field === 'tpt_year' && $v !== null && (int) $row['tpt'] !== 1) throw new InvalidArgumentException('Record the TPT year only when TPT was received');
        if ($field === 'missed_rdv_date' && $v !== null && (int) $row['programmed_visit'] !== 2) throw new InvalidArgumentException('Record the missed appointment only when the visit was not programmed');
        if (in_array($field, ['hiv_detail', 'tpt', 'tpt_year'], true) && $v !== null && !$row['hiv_detail'] && $field !== 'hiv_detail') {
            throw new InvalidArgumentException('HIV detail is required before TPT');
        }
        $clear = [];
        if ($field === 'programmed_visit' && $v !== 2) $clear[] = 'missed_rdv_date';
        if ($field === 'hiv_detail' && $v === null) $clear = ['tpt', 'tpt_year'];
        if ($field === 'tpt' && $v !== 1) $clear[] = 'tpt_year';
        $set = ["`$field` = ?"];
        $args = [$v];
        foreach ($clear as $c) $set[] = "`$c` = NULL";
        $set[] = '`user_id` = ?';
        $args[] = $userId ?: null;
        $args[] = (int) $row['id'];
        $this->db->prepare('UPDATE mh_visit SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
        return $this->withKind($this->find($patientId, $date));
    }

    /** @return array the visit plus follow_up (true from the second visit of the episode). */
    public function withKind(array $row): array
    {
        $s = $this->db->prepare('SELECT MIN(visit_date) FROM mh_visit WHERE enrolment_id = ?');
        $s->execute([(int) $row['enrolment_id']]);
        $first = (string) $s->fetchColumn();
        $row['follow_up'] = $first !== '' && $row['visit_date'] > $first;
        $row['session_observations_required'] = $row['follow_up'];
        unset($row['user_id']);
        return $row;
    }

    private function normalise(string $field, $value, string $visitDate)
    {
        if ($this->blank($value)) return null;
        switch (self::FIELDS[$field]) {
            case 'yes_no': return $this->code($value, 'yes_no', $field);
            case 'hiv_detail':
            case 'classification':
            case 'treatment_type':
                return $this->code($value, self::FIELDS[$field], $field);
            case 'year':
                $max = (int) substr($visitDate, 0, 4);
                if (!is_scalar($value) || !preg_match('/^\d{4}$/', (string) $value) || (int) $value < 1990 || (int) $value > $max) {
                    throw new InvalidArgumentException("TPT year must be a year between 1990 and $max");
                }
                return (int) $value;
            case 'date':
                if (!is_string($value) || !self::validDate($value)) throw new InvalidArgumentException("Invalid date for $field");
                return $value;
            case 'future_date':
                if (!is_string($value) || !self::validDate($value)) throw new InvalidArgumentException('Invalid date for next_rdv');
                if ($value <= $visitDate) throw new InvalidArgumentException('The next appointment must be after the visit date (' . $visitDate . ')');
                return $value;
            default:
                return $this->text($value, 4000, $field);
        }
    }
}
