<?php
/**
 * EyeController — the eye-care endpoints' logic (app/api/eye/*.php are thin wrappers).
 * Envelope as dental / maternity: {ok:true, ...} | {ok:false, error, code?}; HTTP status in 'http'.
 *
 * Invariants enforced here (requirements §6 phase 2):
 *  - every write needs a clinical role (EyeAccess), checked on the server;
 *  - a visit needs an existing patient and a service-3 queue row on that date;
 *  - complaint / assessment codes must exist in the catalogue; "Other symptoms" needs text;
 *  - host tables are read, never written; nothing is derived (no referral, no "normal").
 */
require_once __DIR__ . '/../../models/eye/EyeRules.php';
require_once __DIR__ . '/../../models/eye/EyeAccess.php';
require_once __DIR__ . '/../../models/eye/EyeVisitModel.php';
require_once __DIR__ . '/../../models/eye/EyeComplaintModel.php';
require_once __DIR__ . '/../../models/eye/EyeAssessmentModel.php';

class EyeController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private EyeVisitModel $visits;
    private EyeComplaintModel $complaints;
    private EyeAssessmentModel $assessment;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->visits = new EyeVisitModel($db);
        $this->complaints = new EyeComplaintModel($db);
        $this->assessment = new EyeAssessmentModel($db);
    }

    private static function fail(string $msg, int $http = 400, string $code = 'invalid'): array
    {
        return ['ok' => false, 'error' => $msg, 'code' => $code, 'http' => $http];
    }

    /** [patient_id, date] from a request, or a failure array. */
    private function key(array $in)
    {
        $pid = $in['patient_id'] ?? null;
        $date = $in['date'] ?? null;
        if (!is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) return self::fail('patient_id is required');
        if (!EyeVisitModel::validDate($date)) return self::fail('date must be YYYY-MM-DD');
        return [(int) $pid, (string) $date];
    }

    private function guardWrite(): ?array
    {
        return EyeAccess::canWrite($this->role) ? null : self::fail('Your role (' . ($this->role ?: 'none') . ') may not record eye-care data', 403, 'forbidden');
    }

    private function run(callable $fn): array
    {
        try { return $fn(); }
        catch (InvalidArgumentException $e) { return self::fail($e->getMessage()); }
        catch (DomainException $e) { return self::fail($e->getMessage(), 409, 'state'); }
        catch (Throwable $e) {
            error_log('[eye] ' . $e->getMessage());
            return self::fail(stripos($e->getMessage(), "doesn't exist") !== false
                ? 'The eye-care tables are not installed on this database (run app/api/eye/migrate.php)'
                : 'Server error: nothing was saved', 500, 'server');
        }
    }

    /* ---------------- visit ---------------- */

    public function visitGet(array $q): array
    {
        $k = $this->key($q); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(fn() => ['ok' => true, 'visit' => $this->visits->find($pid, $date),
                                   'queued' => $this->visits->queued($pid, $date), 'can_write' => EyeAccess::canWrite($this->role)]);
    }

    public function visitSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        $field = $in['field'] ?? null;
        if (!is_string($field) || !array_key_exists('value', $in)) return self::fail('field and value are required');
        return $this->run(fn() => ['ok' => true, 'visit' => $this->visits->saveField($pid, $date, $field, $in['value'], $this->userId)]);
    }

    /* ---------------- complaints ---------------- */

    public function complaintsGet(array $q): array
    {
        $k = $this->key($q); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(function () use ($pid, $date) {
            $v = $this->visits->find($pid, $date);
            return ['ok' => true, 'complaints' => $v ? $this->complaints->forVisit((int) $v['id']) : [],
                    'other_symptoms' => $v['other_symptoms'] ?? null, 'can_write' => EyeAccess::canWrite($this->role)];
        });
    }

    /** POST {patient_id, date, complaints:[{symptom_code, affected_eye}], other_symptoms} — replaces the set. */
    public function complaintsSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        if (!array_key_exists('complaints', $in)) return self::fail('complaints is required');
        return $this->run(function () use ($pid, $date, $in) {
            [$rows, $text] = $this->complaints->validate($in['complaints'], $in['other_symptoms'] ?? null);
            if (!$rows && !$this->visits->find($pid, $date)) {
                return ['ok' => true, 'complaints' => [], 'other_symptoms' => null];   // nothing ticked, nothing stored: no row is created
            }
            $visitId = $this->visits->ensure($pid, $date, $this->userId);
            $this->complaints->replace($visitId, $rows, $text);
            return ['ok' => true, 'complaints' => $this->complaints->forVisit($visitId), 'other_symptoms' => $text];
        });
    }

    /* ---------------- assessment ---------------- */

    public function assessmentGet(array $q): array
    {
        $k = $this->key($q); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(function () use ($pid, $date) {
            $v = $this->visits->find($pid, $date);
            return ['ok' => true, 'items' => $v ? (object) $this->assessment->forVisit((int) $v['id']) : (object) [],
                    'can_write' => EyeAccess::canWrite($this->role)];
        });
    }

    /** POST {patient_id, date, items:[{item_no, right?, left?, both?}]} — upserts the items given. */
    public function assessmentSave(array $in): array
    {
        if ($f = $this->guardWrite()) return $f;
        $k = $this->key($in); if (isset($k['ok'])) return $k;
        [$pid, $date] = $k;
        return $this->run(function () use ($pid, $date, $in) {
            $changes = $this->assessment->validate($in['items'] ?? null);
            $visitId = $this->visits->ensure($pid, $date, $this->userId);
            $this->assessment->apply($visitId, $changes);
            return ['ok' => true, 'items' => (object) $this->assessment->forVisit($visitId)];
        });
    }
}
