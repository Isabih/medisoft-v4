<?php
require_once __DIR__ . '/../../models/maternity/MaternityRecordModel.php';

/** MaternityRecordController — per-field autosave of the maternity record (28 Sep 2026). */
class MaternityRecordController
{
    private MaternityRecordModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new MaternityRecordModel($db);
    }

    /** @return array JSON-ready: ['ok'=>bool, 'id'?, 'op'?, 'error'?] (same shape the views expect) */
    public function saveField(array $in): array
    {
        $patientId = trim((string) ($in['patient_id'] ?? ''));
        $field     = trim((string) ($in['field'] ?? ''));
        $value     = array_key_exists('value', $in) ? (is_array($in['value']) ? implode(',', $in['value']) : (string) $in['value']) : '';
        $id        = isset($in['id']) && ctype_digit((string) $in['id']) ? (int) $in['id'] : null;

        if ($patientId === '') return ['ok' => false, 'error' => 'Missing patient ID'];
        if ($field === '' || !MaternityRecordModel::isAllowed($field)) return ['ok' => false, 'error' => 'Invalid field'];
        try {
            return ['ok' => true] + $this->model->saveField($patientId, $field, $value, $id);
        } catch (Throwable $e) {
            error_log('MaternityRecordController::saveField ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function get(string $patientId): array
    {
        try { return ['ok' => true, 'data' => $this->model->findByPatient($patientId)]; }
        catch (Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
    }
}
