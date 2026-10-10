<?php
// app/controllers/cashier/NurseReportController.php    

declare(strict_types=1);

require_once __DIR__ . '/../../models/cashier/NurseReportModel.php';

final class NurseReportController
{
    public function __construct(private NurseReportModel $model) {}

    public function validateFilters(array $input): array
    {
        $user = isset($input['user']) ? (int)$input['user'] : 0;
        $p1   = $input['p1'] ?? '';
        $p2   = $input['p2'] ?? '';

        if ($user <= 0) return [false, 'Invalid provider.', null];
        if (!$this->isDate($p1) || !$this->isDate($p2)) return [false, 'Invalid date range.', null];

        // optional: enforce p1 <= p2
        if (strtotime($p1) > strtotime($p2)) return [false, 'From date must be before To date.', null];

        return [true, '', ['user' => $user, 'p1' => $p1, 'p2' => $p2]];
    }

    public function report(array $input): array
    {
        [$ok, $msg, $filters] = $this->validateFilters($input);
        if (!$ok) return ['ok' => false, 'message' => $msg, 'data' => []];

        $rows = $this->model->getReportRows($filters['user'], $filters['p1'], $filters['p2']);
        return ['ok' => true, 'message' => 'Success', 'data' => $rows];
    }

    private function isDate(string $v): bool
    {
        return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
    }
}
