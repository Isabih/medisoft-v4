<?php
/** The shared History step's endpoint logic (care_visit_history, decision D10). */
require_once __DIR__ . '/../../models/care/VisitHistoryModel.php';
require_once __DIR__ . '/../../models/dental/DentalAccess.php';

class VisitHistoryController
{
    private VisitHistoryModel $model;
    private int $userId;
    private string $role;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->model = new VisitHistoryModel($db);
        $this->userId = $userId;
        $this->role = strtolower($role);
    }

    private static function key(array $in)
    {
        foreach (['patient_id', 'service'] as $k) {
            if (!isset($in[$k]) || !is_scalar($in[$k]) || !ctype_digit((string) $in[$k]) || (int) $in[$k] <= 0) return ['ok' => false, 'error' => "$k is required", 'http' => 400];
        }
        if (!isset($in['date']) || !is_string($in['date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['date'])) return ['ok' => false, 'error' => 'date must be YYYY-MM-DD', 'http' => 400];
        return [(int) $in['patient_id'], $in['date'], (int) $in['service']];
    }

    public function get(array $q): array
    {
        $k = self::key($q); if (isset($k['ok'])) return $k;
        try { return ['ok' => true, 'history' => $this->model->find(...$k), 'can_write' => DentalAccess::canWrite($this->role)]; }
        catch (Throwable $e) { error_log('[care history] ' . $e->getMessage()); return ['ok' => false, 'error' => 'Server error', 'http' => 500]; }
    }

    public function save(array $in): array
    {
        if (!DentalAccess::canWrite($this->role)) return ['ok' => false, 'error' => 'Your role (' . ($this->role ?: 'none') . ') may not record clinical history', 'code' => 'forbidden', 'http' => 403];
        $k = self::key($in); if (isset($k['ok'])) return $k;
        if (!isset($in['field']) || !is_string($in['field']) || !array_key_exists('value', $in)) return ['ok' => false, 'error' => 'field and value are required', 'http' => 400];
        try { return ['ok' => true, 'history' => $this->model->saveField($k[0], $k[1], $k[2], $in['field'], $in['value'], $this->userId)]; }
        catch (InvalidArgumentException $e) { return ['ok' => false, 'error' => $e->getMessage(), 'http' => 400]; }
        catch (DomainException $e) { return ['ok' => false, 'error' => $e->getMessage(), 'http' => 409]; }
        catch (Throwable $e) { error_log('[care history] ' . $e->getMessage()); return ['ok' => false, 'error' => 'Server error: nothing was saved', 'http' => 500]; }
    }
}
