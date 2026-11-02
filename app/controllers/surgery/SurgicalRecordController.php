<?php
require_once __DIR__ . '/../../models/surgery/SurgeryAccess.php';
require_once __DIR__ . '/../../models/surgery/ProcedureModel.php';
require_once __DIR__ . '/../../models/surgery/SurgerySelftestModel.php';

class SurgeryHttpException extends RuntimeException
{
    public int $status;
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

/**
 * Endpoint logic for the surgical record (service 8). The shared consultation is not touched.
 * (Named SurgicalRecordController: app/controllers/hmis/SurgeryController.php already declares SurgeryController.)
 */
class SurgicalRecordController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private ProcedureModel $procedures;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->procedures = new ProcedureModel($db);
    }

    /** Everything tab 4 shows for one visit. */
    public function visit(array $q): array
    {
        $pid = $this->pid($q);
        $date = (string) ($q['date'] ?? '');
        return [
            'procedures' => $this->procedures->forVisit($pid, $date),
            'acts'       => $this->procedures->billedActs($pid, $date),
            'history'    => $this->procedures->history($pid, $date),
            'can_write'  => SurgeryAccess::canWrite($this->role),
        ];
    }

    public function write(array $in, string $action): array
    {
        if (!SurgeryAccess::canWrite($this->role)) throw new SurgeryHttpException('Your role (' . ($this->role ?: 'none') . ') may not record surgical data', 403);
        $pid = $this->pid($in);
        if ($action === 'create') {
            $order = isset($in['order_id']) && $in['order_id'] !== '' ? (int) $in['order_id'] : null;
            $name = isset($in['procedure_name']) && is_scalar($in['procedure_name']) ? (string) $in['procedure_name'] : null;
            return ['procedure' => $this->procedures->create($pid, (string) ($in['date'] ?? ''), $order, $name, $this->userId)];
        }
        $id = (int) ($in['id'] ?? 0);
        if ($id <= 0) throw new SurgeryHttpException('id is required');
        switch ($action) {
            case 'save':
                if (!isset($in['field']) || !is_string($in['field']) || !array_key_exists('value', $in)) throw new SurgeryHttpException('field and value are required');
                return ['procedure' => $this->procedures->saveField($pid, $id, $in['field'], $in['value'], $this->userId)];
            case 'checklist':
                if (!isset($in['item_code']) || !is_string($in['item_code'])) throw new SurgeryHttpException('item_code is required');
                return ['procedure' => $this->procedures->saveChecklist($pid, $id, $in['item_code'], $in['response'] ?? null, $this->userId)];
            case 'complete':
                return ['procedure' => $this->procedures->complete($pid, $id, $this->userId)];
            case 'reopen':
                return ['procedure' => $this->procedures->reopen($pid, $id, $in['reason'] ?? '', $this->userId)];
            case 'delete':
                $this->procedures->remove($pid, $id, $this->userId);
                return ['removed' => $id];
        }
        throw new SurgeryHttpException('unknown action');
    }

    public function selftest(): array
    {
        return (new SurgerySelftestModel($this->db))->run();
    }

    private function pid(array $in): int
    {
        $p = (int) ($in['patient_id'] ?? 0);
        if ($p <= 0) throw new SurgeryHttpException('patient_id is required');
        return $p;
    }
}
