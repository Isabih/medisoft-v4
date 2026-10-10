<?php
require_once __DIR__ . '/../../models/maternity/ChildRecordModel.php';

/**
 * ChildRecordController — JSON-ready wrapper for a ChildRecordModel (list / get / latest /
 * save / delete) with input validation and error handling. Response shape, same as the
 * other maternity APIs: {ok:true, ...} | {ok:false, error}. Phase 1, 28 Sep 2026.
 */
class ChildRecordController
{
    protected ChildRecordModel $model;
    protected int $userId;

    public function __construct(ChildRecordModel $model, int $userId)
    {
        $this->model = $model; $this->userId = $userId;
    }

    /** GET dispatcher: ?id= | ?patient_id=[&latest=1] */
    public function get(array $q): array
    {
        try {
            if (!empty($q['id'])) {
                if (!ctype_digit((string) $q['id'])) return ['ok' => false, 'error' => 'Invalid id'];
                $r = $this->model->find((int) $q['id']);
                return $r ? ['ok' => true, 'data' => $r] : ['ok' => false, 'error' => 'Record not found'];
            }
            $pid = $this->patientId($q); if ($pid === null) return ['ok' => false, 'error' => 'Missing patient_id'];
            if (!empty($q['latest'])) return ['ok' => true, 'data' => $this->model->latest($pid)];
            return ['ok' => true, 'data' => $this->model->listByPatient($pid)];
        } catch (Throwable $e) { return $this->fail($e); }
    }

    /** POST {patient_id, data:{…}[, id]} */
    public function save(array $in): array
    {
        $pid = $this->patientId($in); if ($pid === null) return ['ok' => false, 'error' => 'Missing patient_id'];
        $data = $in['data'] ?? null; if (!is_array($data)) return ['ok' => false, 'error' => 'Missing data'];
        $id = isset($in['id']) && $in['id'] !== '' && $in['id'] !== null ? (ctype_digit((string) $in['id']) ? (int) $in['id'] : -1) : null;
        if ($id === -1) return ['ok' => false, 'error' => 'Invalid id'];
        $unknown = array_diff(array_keys($data), $this->model::FIELDS);
        if ($unknown) return ['ok' => false, 'error' => 'Unknown field(s): ' . implode(', ', $unknown)];
        try { return ['ok' => true] + $this->model->save($pid, $data, $id, $this->userId); }
        catch (InvalidArgumentException $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
        catch (Throwable $e) { return $this->fail($e); }
    }

    /** POST {patient_id, id} */
    public function delete(array $in): array
    {
        $pid = $this->patientId($in); if ($pid === null) return ['ok' => false, 'error' => 'Missing patient_id'];
        if (empty($in['id']) || !ctype_digit((string) $in['id'])) return ['ok' => false, 'error' => 'Invalid id'];
        try { return $this->model->delete((int) $in['id'], $pid) ? ['ok' => true, 'id' => (int) $in['id']] : ['ok' => false, 'error' => 'Record not found']; }
        catch (Throwable $e) { return $this->fail($e); }
    }

    private function patientId(array $a): ?int
    {
        $p = (string) ($a['patient_id'] ?? '');
        return ctype_digit($p) && (int) $p > 0 ? (int) $p : null;
    }

    private function fail(Throwable $e): array
    {
        error_log(static::class . ' ' . get_class($this->model) . ': ' . $e->getMessage());
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}
