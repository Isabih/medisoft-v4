<?php
/**
 * EyeRecord - the eye-care record of one visit (one patient, one date, service 3), as the endpoints use it.
 * Composes EyeVisitModel / EyeComplaintModel / EyeAssessmentModel. No HTTP, no session: the endpoints in
 * eye/api/ map its exceptions to status codes:
 *   InvalidArgumentException -> 400 (the value is wrong)      DomainException -> 409 (the state does not allow it)
 *
 * Invariants (requirements section 2):
 *  - a record needs an existing patient and a service-3 queue row on that date; the record code never writes host tables;
 *  - complaint / assessment codes must exist in the catalogue; "Other symptoms" needs text;
 *  - NULL = not assessed / not stated; nothing is defaulted to normal; no referral or urgency is derived (D1);
 *  - a completed record is read-only until it is reopened.
 */
require_once __DIR__ . '/EyeRules.php';
require_once __DIR__ . '/EyeVisitModel.php';
require_once __DIR__ . '/EyeComplaintModel.php';
require_once __DIR__ . '/EyeAssessmentModel.php';
require_once __DIR__ . '/EyeAppointmentModel.php';

class EyeRecord
{
    private PDO $db;
    private int $userId;
    public EyeVisitModel $visits;
    public EyeComplaintModel $complaints;
    public EyeAssessmentModel $assessment;

    public function __construct(PDO $db, int $userId)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->visits = new EyeVisitModel($db);
        $this->complaints = new EyeComplaintModel($db);
        $this->assessment = new EyeAssessmentModel($db);
    }

    /** Everything the consultation screen needs for one visit. */
    public function load(int $patientId, string $date): array
    {
        if (!EyeVisitModel::validDate($date)) throw new InvalidArgumentException('Invalid visit date');
        $v = $this->visits->find($patientId, $date);
        $id = $v ? (int) $v['id'] : 0;
        return [
            'patientId'     => $patientId,
            'date'          => $date,
            'queued'        => $this->visits->queued($patientId, $date),
            'visit'         => $v ? self::visitOut($v) : null,
            'complaints'    => $id ? $this->complaints->forVisit($id) : [],
            'otherSymptoms' => $v['other_symptoms'] ?? null,
            'assessment'    => (object) ($id ? $this->assessment->forVisit($id) : []),
            'check'         => $id ? $this->check($id) : null,
        ];
    }

    /** The visit row as the screen sees it (camelCase, no internals). */
    public static function visitOut(array $v): array
    {
        return [
            'id'              => (int) $v['id'],
            'context'         => $v['context'] === null ? null : (int) $v['context'],
            'treatmentType'   => $v['treatment_type'] === null ? null : (int) $v['treatment_type'],
            'treatmentAction' => $v['treatment_action'],
            'education'       => $v['education'],
            'visitCode'       => $v['visit_code'] ?? null,
            'status'          => $v['status'] ?? 'draft',
            'completedAt'     => $v['completed_at'] ?? null,
        ];
    }

    public function saveField(int $patientId, string $date, string $field, $value): array
    {
        $this->visits->saveField($patientId, $date, $field, $value, $this->userId);
        return $this->load($patientId, $date);
    }

    /** POST complaints: the full set replaces the stored one (atomic). An empty set with no record stores nothing. */
    public function saveComplaints(int $patientId, string $date, $complaints, $other): array
    {
        [$rows, $text] = $this->complaints->validate($complaints, $other);
        $existing = $this->visits->find($patientId, $date);
        EyeVisitModel::assertOpen($existing);
        if (!$rows && !$existing) return $this->load($patientId, $date);   // nothing ticked, nothing stored: no row is created
        $visitId = $this->visits->ensure($patientId, $date, $this->userId);
        $this->complaints->replace($visitId, $rows, $text);
        return $this->load($patientId, $date);
    }

    /** POST assessment: upserts the items given. */
    public function saveAssessment(int $patientId, string $date, $items): array
    {
        $changes = $this->assessment->validate($items);
        EyeVisitModel::assertOpen($this->visits->find($patientId, $date));
        $visitId = $this->visits->ensure($patientId, $date, $this->userId);
        $this->assessment->apply($visitId, $changes);
        return $this->load($patientId, $date);
    }

    /**
     * What stops completion ('blocking') and what is only worth a second look ('notes').
     * Notes state what was NOT recorded; they never say a result is normal or abnormal.
     */
    public function check(int $visitId): array
    {
        $cat = EyeRules::catalogue();
        $v = $this->db->prepare('SELECT * FROM eye_visit WHERE id = ?');
        $v->execute([$visitId]);
        $visit = $v->fetch(PDO::FETCH_ASSOC) ?: [];
        $complaints = $this->complaints->forVisit($visitId);
        $items = $this->assessment->forVisit($visitId);
        $blocking = []; $notes = [];

        if (($visit['context'] ?? null) === null) $blocking[] = 'Choose the consultation context (Campaign or Regular consultation).';
        $noEye = array_filter($complaints, fn($c) => $c['affected_eye'] === null);
        if ($noEye) {
            $names = [];
            foreach ($cat['symptom_groups'] as $g) foreach ($g['symptoms'] as $s) {
                foreach ($noEye as $c) if ((int) $s['code'] === $c['symptom_code']) $names[] = $s['label'];
            }
            $blocking[] = 'Choose the affected eye (RE, LE, BE or None) for: ' . implode(', ', $names) . '.';
        }
        $otherCode = EyeRules::otherSymptomCode();
        foreach ($complaints as $c) {
            if ($c['symptom_code'] === $otherCode && trim((string) ($visit['other_symptoms'] ?? '')) === '') $blocking[] = 'Describe the other symptoms.';
        }

        if (!$complaints) $notes[] = 'No presenting complaint is ticked.';
        $total = count($cat['assessment_items']);
        $none = [];
        foreach ($cat['assessment_items'] as $it) if (!isset($items[(int) $it['no']])) $none[] = (int) $it['no'];
        if (count($none) === $total) $notes[] = 'The eye assessment has not been started.';
        elseif ($none) $notes[] = 'Eye assessment: items not assessed - ' . implode(', ', $none) . '.';
        else {
            foreach ($items as $no => $a) {
                if (!EyeRules::isBothEyesItem((int) $no) && ($a['right'] === null || $a['left'] === null)) {
                    $notes[] = 'Eye assessment item ' . $no . ' is answered for one eye only.';
                }
            }
        }
        if (($visit['treatment_type'] ?? null) === null) $notes[] = 'Patient prescribed to (eyewear / pharmacotherapy / both) is not chosen.';
        return ['blocking' => $blocking, 'notes' => $notes];
    }

    public function complete(int $patientId, string $date): array
    {
        $v = $this->visits->find($patientId, $date);
        if (!$v) throw new DomainException('Nothing is recorded yet for this visit.');
        if (EyeVisitModel::isCompleted($v)) return $this->load($patientId, $date);
        $check = $this->check((int) $v['id']);
        if ($check['blocking']) throw new DomainException(implode(' ', $check['blocking']));
        $this->db->beginTransaction();
        try {
            $this->visits->complete((int) $v['id'], $this->userId);
            /* the client came: open appointment(s) dated on or before this visit are attended (migration 003 may not be applied yet) */
            if (EyeAppointmentModel::ready($this->db)) (new EyeAppointmentModel($this->db, $this->userId))->attendOnComplete($patientId, $date);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $this->load($patientId, $date);
    }

    public function reopen(int $patientId, string $date): array
    {
        $v = $this->visits->find($patientId, $date);
        if (!$v) throw new DomainException('Nothing is recorded yet for this visit.');
        $this->db->beginTransaction();
        try {
            $this->visits->reopen((int) $v['id']);
            if (EyeAppointmentModel::ready($this->db)) (new EyeAppointmentModel($this->db, $this->userId))->revertOnReopen($patientId, $date);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $this->load($patientId, $date);
    }
}
