<?php
/**
 * Eye endpoints. app/api/eye/*.php are thin wrappers. Answers use hz_ok / hz_fail.
 *
 * A visit needs a real patient and a service-3 queue row on that date.
 * Codes must exist in care/config/eye-catalogue.json. Nothing here writes a host table,
 * and nothing here turns an answer into a referral or a normal result.
 */
require_once __DIR__ . '/../../models/eye/EyeCatalogue.php';
require_once __DIR__ . '/../../models/eye/EyeAccess.php';
require_once __DIR__ . '/../../models/eye/VisitModel.php';
require_once __DIR__ . '/../../models/eye/ComplaintModel.php';
require_once __DIR__ . '/../../models/eye/AssessmentModel.php';
require_once __DIR__ . '/../../models/eye/EyeReportModel.php';
require_once __DIR__ . '/../../models/eye/EyeSelftestModel.php';

class EyeDenied extends RuntimeException
{
    public function __construct(string $message = 'Your role may not record eye-care data')
    {
        parent::__construct($message);
    }
}

class EyeController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private EyeCareVisitModel $visits;
    private EyeCareComplaintModel $complaints;
    private EyeCareAssessmentModel $assessments;
    private EyeReportModel $reports;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->visits = new EyeCareVisitModel($db);
        $this->complaints = new EyeCareComplaintModel($db);
        $this->assessments = new EyeCareAssessmentModel($db);
        $this->reports = new EyeReportModel($db);
    }

    public function visitGet(array $q): array
    {
        [$pid, $date] = $this->key($q);
        $v = $this->visits->find($pid, $date);
        return [
            'visit' => EyeCareVisitModel::present($v),
            'queued' => $this->visits->queued($pid, $date),
            'can_write' => EyeAccess::canWrite($this->role),
        ];
    }

    public function visitSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $field = $in['field'] ?? null;
        if (!is_string($field) || !array_key_exists('value', $in)) throw new InvalidArgumentException('field and value are required');
        $value = $this->visits->normalise($field, $in['value']);
        $row = $this->tx(function () use ($pid, $date, $field, $value) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $this->visits->writeField($id, $field, $value, $this->userId);
            if ($field !== 'context') $this->visits->applyDefaultContext($id);
            return $this->visits->find($pid, $date);
        });
        return ['visit' => EyeCareVisitModel::present($row), 'can_write' => true];
    }

    public function complaintsGet(array $q): array
    {
        [$pid, $date] = $this->key($q);
        $v = $this->visits->find($pid, $date);
        return [
            'visit_id' => $v ? (int) $v['id'] : null,
            'complaints' => $v ? $this->complaints->forVisit((int) $v['id']) : [],
            'other_symptoms' => $v ? EyeCareVisitModel::present($v)['other_symptoms'] : null,
            'can_write' => EyeAccess::canWrite($this->role),
        ];
    }

    public function complaintsSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        if (!isset($in['complaints']) || !is_array($in['complaints'])) throw new InvalidArgumentException('complaints must be a list');
        [$rows, $text] = EyeCareComplaintModel::parse($in['complaints'], $in['other_symptoms'] ?? null);
        if (!$rows && !$this->visits->find($pid, $date)) {
            return ['visit_id' => null, 'complaints' => [], 'other_symptoms' => null, 'visit' => null, 'can_write' => true];
        }
        $saved = $this->tx(function () use ($pid, $date, $rows, $text) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $owned = $this->visits->findById($id);
            if (!$owned || (int) $owned['patient_id'] !== $pid || substr((string) $owned['visit_date'], 0, 10) !== $date) {
                throw new DomainException('The complaint does not belong to this patient and visit');
            }
            $this->complaints->replace($id, $rows);
            $this->visits->writeOther($id, $text, $this->userId);
            $this->visits->applyDefaultContext($id);
            return $id;
        });
        $v = $this->visits->find($pid, $date);
        return [
            'visit_id' => $saved,
            'complaints' => $this->complaints->forVisit($saved),
            'other_symptoms' => EyeCareVisitModel::present($v)['other_symptoms'],
            'visit' => EyeCareVisitModel::present($v),
            'can_write' => true,
        ];
    }

    public function assessmentGet(array $q): array
    {
        [$pid, $date] = $this->key($q);
        $v = $this->visits->find($pid, $date);
        return [
            'visit_id' => $v ? (int) $v['id'] : null,
            'items' => $v ? $this->assessments->forVisit((int) $v['id']) : [],
            'can_write' => EyeAccess::canWrite($this->role),
        ];
    }

    public function assessmentSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        if (!isset($in['items']) || !is_array($in['items'])) throw new InvalidArgumentException('items must be a list');
        $items = EyeCareAssessmentModel::parse($in['items']);
        if (!$items && !$this->visits->find($pid, $date)) {
            return ['visit_id' => null, 'items' => [], 'can_write' => true];
        }
        $saved = $this->tx(function () use ($pid, $date, $items) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $owned = $this->visits->findById($id);
            if (!$owned || (int) $owned['patient_id'] !== $pid || substr((string) $owned['visit_date'], 0, 10) !== $date) {
                throw new DomainException('The assessment does not belong to this patient and visit');
            }
            $this->assessments->upsert($id, $items);
            $this->visits->applyDefaultContext($id);
            $this->visits->touch($id, $this->userId);
            return $id;
        });
        return [
            'visit_id' => $saved,
            'items' => $this->assessments->forVisit($saved),
            'visit' => EyeCareVisitModel::present($this->visits->find($pid, $date)),
            'can_write' => true,
        ];
    }

    public function worklist(array $q): array
    {
        $date = $q['date'] ?? '';
        if (!EyeCareVisitModel::validDate(is_string($date) ? $date : '')) throw new InvalidArgumentException('date must be YYYY-MM-DD');
        $service = (int) ($q['service'] ?? 0);
        if ($service !== EyeCareVisitModel::SERVICE_ID) throw new InvalidArgumentException('Not an eye-care service');
        $r = $this->reports->worklist($date);
        return ['date' => $date, 'available' => $r['available'], 'rows' => $r['rows']];
    }

    public function register(array $q): array
    {
        $from = $q['date_from'] ?? '';
        $to = $q['date_to'] ?? '';
        if (!EyeCareVisitModel::validDate(is_string($from) ? $from : '') || !EyeCareVisitModel::validDate(is_string($to) ? $to : '') || $from > $to) {
            throw new InvalidArgumentException('date_from and date_to must be YYYY-MM-DD, in order');
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 92) throw new InvalidArgumentException('At most 92 days at a time');
        $service = (int) ($q['service'] ?? 0);
        if ($service !== EyeCareVisitModel::SERVICE_ID) throw new InvalidArgumentException('Not an eye-care service');
        $r = $this->reports->register($from, $to);
        return ['available' => $r['available'], 'rows' => $r['rows'] ?: (object) []];
    }

    public function selftest(): array
    {
        return (new EyeSelftestModel($this->db))->run();
    }

    private function key(array $in): array
    {
        $pid = $in['patient_id'] ?? null;
        $date = $in['date'] ?? null;
        if (is_bool($pid) || !is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) {
            throw new InvalidArgumentException('patient_id is required');
        }
        if (!EyeCareVisitModel::validDate(is_string($date) ? $date : null)) throw new InvalidArgumentException('date must be YYYY-MM-DD');
        return [(int) $pid, (string) $date];
    }

    private function guardWrite(): void
    {
        if (!EyeAccess::canWrite($this->role)) throw new EyeDenied();
    }

    private function tx(callable $fn)
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $result = $fn();
            if ($own) $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
