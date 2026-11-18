<?php
require_once __DIR__ . '/../../models/mental/MentalAccess.php';
require_once __DIR__ . '/../../models/mental/MentalCatalogue.php';
require_once __DIR__ . '/../../models/mental/EnrolmentModel.php';
require_once __DIR__ . '/../../models/mental/RelativeModel.php';
require_once __DIR__ . '/../../models/mental/VisitModel.php';
require_once __DIR__ . '/../../models/mental/MseModel.php';
require_once __DIR__ . '/../../models/mental/Phq9Model.php';
require_once __DIR__ . '/../../models/mental/ProgrammeModel.php';
require_once __DIR__ . '/../../models/mental/MentalSelftestModel.php';

class MentalHttpException extends RuntimeException
{
    public int $status;
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

/** Endpoint logic for the Mental Health programme. The shared consultation is not touched. */
class MentalController
{
    private int $userId;
    private string $role;
    private EnrolmentModel $enrolments;
    private RelativeModel $relatives;
    private VisitModel $visits;
    private MseModel $mse;
    private Phq9Model $phq;
    private ProgrammeModel $programme;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->enrolments = new EnrolmentModel($db);
        $this->relatives = new RelativeModel($db, $this->enrolments);
        $this->visits = new VisitModel($db, $this->enrolments);
        $this->mse = new MseModel($db, $this->visits);
        $this->phq = new Phq9Model($db, $this->visits);
        $this->programme = new ProgrammeModel($db);
        $this->db = $db;
    }

    private PDO $db;

    public function catalogue(): array
    {
        return ['catalogue' => MentalCatalogue::all()];
    }

    public function enrolmentGet(array $q): array
    {
        $pid = $this->pid($q);
        $open = $this->enrolments->open($pid);
        return [
            'enrolment' => $this->pub($open),
            'closed_count' => $this->enrolments->closedCount($pid),
            'can_write' => MentalAccess::canWrite($this->role),
        ];
    }

    public function enrolmentOpen(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        $date = $this->date($in);
        return ['enrolment' => $this->pub($this->enrolments->openNew($pid, $date, $this->userId))];
    }

    public function enrolmentSave(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        if (!isset($in['field']) || !is_string($in['field']) || !array_key_exists('value', $in)) {
            throw new MentalHttpException('field and value are required');
        }
        return ['enrolment' => $this->pub($this->enrolments->saveField($pid, $in['field'], $in['value'], $this->userId))];
    }

    public function discharge(array $in): array
    {
        $this->needWrite();
        if (($in['confirm'] ?? '') !== 'yes') throw new MentalHttpException('Discharge needs confirm = yes');
        $pid = $this->pid($in);
        return ['enrolment' => $this->pub($this->enrolments->discharge($pid, $in, $this->userId))];
    }

    public function relativesGet(array $q): array
    {
        $pid = $this->pid($q);
        $open = $this->enrolments->open($pid);
        return ['enrolment_id' => $open ? (int) $open['id'] : null, 'relatives' => $open ? $this->relatives->listFor((int) $open['id']) : []];
    }

    public function relativeSave(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        return ['relative' => $this->relatives->save($pid, $in), 'relatives' => $this->relatives->listFor((int) $this->enrolments->open($pid)['id'])];
    }

    public function relativeDelete(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        $id = $in['id'] ?? null;
        if (!is_scalar($id) || !ctype_digit((string) $id)) throw new MentalHttpException('id is required');
        $this->relatives->delete($pid, (int) $id);
        $open = $this->enrolments->open($pid);
        return ['relatives' => $open ? $this->relatives->listFor((int) $open['id']) : []];
    }

    public function visitGet(array $q): array
    {
        $pid = $this->pid($q);
        $date = $this->date($q);
        $row = $this->visits->find($pid, $date);
        return ['visit' => $row ? $this->visits->withKind($row) : null];
    }

    public function visitSave(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        $date = $this->date($in);
        if (!isset($in['field']) || !is_string($in['field']) || !array_key_exists('value', $in)) {
            throw new MentalHttpException('field and value are required');
        }
        if (strpos($in['field'], 'phq_') === 0) throw new MentalHttpException('PHQ-9 results are calculated by the server');
        return ['visit' => $this->visits->saveField($pid, $date, $in['field'], $in['value'], $this->userId)];
    }

    public function mseGet(array $q): array
    {
        $row = $this->visits->find($this->pid($q), $this->date($q));
        return ['items' => $row ? $this->mse->listFor((int) $row['id']) : []];
    }

    public function mseSave(array $in): array
    {
        $this->needWrite();
        if (!isset($in['item_code']) || !is_string($in['item_code'])) throw new MentalHttpException('item_code is required');
        $items = $this->mse->save($this->pid($in), $this->date($in), $in['item_code'], $in['response'] ?? null, $in['specify'] ?? null, $this->userId);
        return ['items' => $items];
    }

    public function phqGet(array $q): array
    {
        $row = $this->visits->find($this->pid($q), $this->date($q));
        return $row ? $this->phq->state((int) $row['id']) : ['items' => [], 'total' => null, 'severity' => null, 'algorithm' => null, 'item9_positive' => null, 'flag_text' => null, 'flag_approved' => false, 'citation' => Phq9Rules::CITATION];
    }

    public function phqSave(array $in): array
    {
        $this->needWrite();
        $pid = $this->pid($in);
        $date = $this->date($in);
        if (array_key_exists('difficulty', $in)) return $this->phq->saveDifficulty($pid, $date, $in['difficulty'], $this->userId);
        if (!isset($in['item_no'])) throw new MentalHttpException('item_no or difficulty is required');
        return $this->phq->saveItem($pid, $date, (int) $in['item_no'], $in['score'] ?? null, $this->userId);
    }

    public function programme(array $q): array
    {
        $view = (string) ($q['view'] ?? 'active');
        return $this->programme->list($view);
    }

    public function selftest(): array
    {
        return (new MentalSelftestModel($this->db))->run();
    }

    private function needWrite(): void
    {
        if (!MentalAccess::canWrite($this->role)) {
            throw new MentalHttpException('Your role (' . ($this->role ?: 'none') . ') may not record mental health data', 403);
        }
    }

    private function pid(array $in): int
    {
        $pid = $in['patient_id'] ?? null;
        if (!is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) throw new MentalHttpException('patient_id is required');
        return (int) $pid;
    }

    private function date(array $in): string
    {
        $date = $in['date'] ?? $in['enrolled_on'] ?? null;
        if (!is_string($date) || !MentalRecord::validDate($date)) throw new MentalHttpException('date must be YYYY-MM-DD');
        return $date;
    }

    private function pub(?array $row): ?array
    {
        if (!$row) return null;
        unset($row['open_key'], $row['user_id']);
        return $row;
    }
}
