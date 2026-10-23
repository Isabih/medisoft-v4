<?php
/**
 * EyeAppointmentModel - the Eye-care appointment book (table eye_appointment, migration 003).
 * No HTTP, no session. Exceptions: InvalidArgumentException -> 400, DomainException -> 409, OutOfBoundsException -> 404.
 *
 * Status words are the Family planning ones: scheduled, attended, missed, cancelled.
 *  - a 'scheduled' booking whose date has passed is rolled to 'missed' (rollover(), run before every read);
 *  - completing a client's eye record on or after the date of an open (scheduled / missed) booking marks it
 *    'attended' (attendOnComplete); reopening that record undoes it (revertOnReopen);
 *  - a booking made from a visit (source_date) is changed, not duplicated, when the nurse books again from that visit.
 */
require_once __DIR__ . '/EyeRules.php';

class EyeAppointmentModel
{
    public const STATUSES = ['scheduled', 'attended', 'missed', 'cancelled'];

    private PDO $db;
    private int $userId;

    public function __construct(PDO $db, int $userId = 0)
    {
        $this->db = $db;
        $this->userId = $userId;
    }

    public static function ready(PDO $db): bool
    {
        $s = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'eye_appointment'");
        return (int) $s->fetchColumn() === 1;
    }

    public static function validDate($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
        $t = strtotime($d);
        return $t !== false && date('Y-m-d', $t) === $d;
    }

    /** Scheduled bookings whose date has passed become missed. Safe to repeat. */
    public function rollover(?string $today = null): void
    {
        $today = $today ?: date('Y-m-d');
        $this->db->prepare("UPDATE eye_appointment SET status = 'missed', missed_marked_at = NOW() WHERE status = 'scheduled' AND appt_date < ?")->execute([$today]);
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM eye_appointment WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** The open booking made from this visit (or null). */
    public function forVisit(int $patientId, string $sourceDate): ?array
    {
        $s = $this->db->prepare("SELECT * FROM eye_appointment WHERE patient_id = ? AND source_date = ? AND status IN ('scheduled','missed') ORDER BY id DESC LIMIT 1");
        $s->execute([$patientId, $sourceDate]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ? self::out($r) : null;
    }

    /** Every open (scheduled / missed) booking of one client, soonest first. */
    public function openForPatient(int $patientId): array
    {
        $s = $this->db->prepare("SELECT * FROM eye_appointment WHERE patient_id = ? AND status IN ('scheduled','missed') ORDER BY appt_date, id");
        $s->execute([$patientId]);
        return array_map([self::class, 'out'], $s->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function out(array $r): array
    {
        return [
            'id'         => (int) $r['id'],
            'patientId'  => (int) $r['patient_id'],
            'apptDate'   => $r['appt_date'],
            'apptType'   => (string) $r['appt_type'],
            'note'       => $r['note'],
            'status'     => (string) $r['status'],
            'sourceDate' => $r['source_date'],
        ];
    }

    private function patientExists(int $patientId): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
        $s->execute([$patientId]);
        return (bool) $s->fetchColumn();
    }

    /**
     * Book (or change the booking of) a next visit. $sourceDate = the visit it is booked from (null on the Appointments page).
     * The date must not be in the past and must be after the visit it follows.
     */
    public function book(int $patientId, $date, $type, $note, ?string $sourceDate, ?string $today = null): array
    {
        $today = $today ?: date('Y-m-d');
        if (!self::validDate($date)) throw new InvalidArgumentException('The next visit date must be YYYY-MM-DD');
        if ($date < $today) throw new InvalidArgumentException('The next visit cannot be in the past');
        if ($sourceDate !== null) {
            if (!self::validDate($sourceDate)) throw new InvalidArgumentException('Invalid visit date');
            if ($date <= $sourceDate) throw new InvalidArgumentException('The next visit must be after the visit it follows (' . $sourceDate . ')');
        }
        $type = ($type === null || $type === '') ? EyeRules::defaultAppointmentType() : $type;
        if (!EyeRules::isAppointmentType($type)) throw new InvalidArgumentException('Unknown appointment type');
        $note = $note === null ? null : trim((string) $note);
        if ($note === '') $note = null;
        if ($note !== null && mb_strlen($note) > 255) throw new InvalidArgumentException('The note is longer than 255 characters');
        if (!$this->patientExists($patientId)) throw new OutOfBoundsException("Patient $patientId not found in the register");

        $existing = $sourceDate !== null ? $this->forVisit($patientId, $sourceDate) : null;
        if ($existing) {
            $this->db->prepare("UPDATE eye_appointment SET appt_date = ?, appt_type = ?, note = ?, status = 'scheduled', missed_marked_at = NULL WHERE id = ?")
                ->execute([$date, $type, $note, $existing['id']]);
            return self::out($this->find($existing['id']));
        }
        $this->db->prepare('INSERT INTO eye_appointment (patient_id, appt_date, appt_type, note, status, source_date, created_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([$patientId, $date, $type, $note, 'scheduled', $sourceDate, $this->userId ?: null]);
        return self::out($this->find((int) $this->db->lastInsertId()));
    }

    /** Remove the booking made from a visit (it becomes 'cancelled'; nothing is deleted). */
    public function clearForVisit(int $patientId, string $sourceDate): ?array
    {
        if (!self::validDate($sourceDate)) throw new InvalidArgumentException('Invalid visit date');
        $ex = $this->forVisit($patientId, $sourceDate);
        if (!$ex) return null;
        $this->db->prepare("UPDATE eye_appointment SET status = 'cancelled' WHERE id = ?")->execute([$ex['id']]);
        return self::out($this->find($ex['id']));
    }

    /** Move a booking: it is a live booking again (a client who missed a date and was given a new one is no longer overdue). */
    public function reschedule(int $id, $date, ?string $today = null): array
    {
        $today = $today ?: date('Y-m-d');
        $a = $this->find($id);
        if (!$a) throw new OutOfBoundsException('Appointment not found');
        if (!self::validDate($date)) throw new InvalidArgumentException('date must be YYYY-MM-DD');
        if ($date < $today) throw new InvalidArgumentException('Cannot move an appointment into the past');
        $this->db->prepare("UPDATE eye_appointment SET appt_date = ?, status = 'scheduled', missed_marked_at = NULL, attended_date = NULL WHERE id = ?")->execute([$date, $id]);
        return self::out($this->find($id));
    }

    public function setStatus(int $id, $status, ?string $today = null): array
    {
        $today = $today ?: date('Y-m-d');
        $a = $this->find($id);
        if (!$a) throw new OutOfBoundsException('Appointment not found');
        if (!is_string($status) || !in_array($status, self::STATUSES, true)) throw new InvalidArgumentException('status must be scheduled, attended, missed or cancelled');
        $attended = $status === 'attended' ? $today : null;
        $missedAt = $status === 'missed' ? date('Y-m-d H:i:s') : null;
        $this->db->prepare('UPDATE eye_appointment SET status = ?, attended_date = ?, missed_marked_at = ? WHERE id = ?')->execute([$status, $attended, $missedAt, $id]);
        return self::out($this->find($id));
    }

    /** The client's eye record of $visitDate was completed: open bookings dated on or before it are attended. @return int rows changed */
    public function attendOnComplete(int $patientId, string $visitDate): int
    {
        $s = $this->db->prepare("UPDATE eye_appointment SET status = 'attended', attended_date = ?, missed_marked_at = NULL
                                 WHERE patient_id = ? AND status IN ('scheduled','missed') AND appt_date <= ?
                                   AND (source_date IS NULL OR source_date <> ?)");
        $s->execute([$visitDate, $patientId, $visitDate, $visitDate]);
        return $s->rowCount();
    }

    /** The record was reopened: bookings it had marked attended go back to scheduled (date still ahead) or missed. @return int rows changed */
    public function revertOnReopen(int $patientId, string $visitDate, ?string $today = null): int
    {
        $today = $today ?: date('Y-m-d');
        $s = $this->db->prepare("UPDATE eye_appointment
                                 SET status = IF(appt_date < ?, 'missed', 'scheduled'), attended_date = NULL,
                                     missed_marked_at = IF(appt_date < ?, NOW(), NULL)
                                 WHERE patient_id = ? AND status = 'attended' AND attended_date = ?");
        $s->execute([$today, $today, $patientId, $visitDate]);
        return $s->rowCount();
    }
}
