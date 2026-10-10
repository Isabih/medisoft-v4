<?php
// app/controllers/cashier/TotalAmountReportController.php
declare(strict_types=1);

require_once __DIR__ . '/../../models/cashier/TotalAmountReportModel.php';

final class TotalAmountReportController
{
    public function __construct(private TotalAmountReportModel $model) {}

    public function totals(array $input): array
    {
        [$ok, $msg, $range] = $this->validateRange($input);
        if (!$ok) return ['ok' => false, 'message' => $msg, 'data' => null];

        $p1 = $range['p1'];
        $p2 = $range['p2'];

        $caisse = $this->model->totalCaisse($p1, $p2);
        $debts  = $this->model->totalDebts($p1, $p2);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'p1' => $p1,
                'p2' => $p2,
                'caisse' => $caisse,
                'debts' => $debts,
                'total' => $caisse + $debts,
            ],
        ];
    }

    private function validateRange(array $input): array
    {
        $p1 = $input['p1'] ?? date('Y-m-01');
        $p2 = $input['p2'] ?? date('Y-m-d');

        if (!$this->isDate($p1) || !$this->isDate($p2)) {
            return [false, 'Invalid date format. Use YYYY-MM-DD.', null];
        }
        if (strtotime($p1) > strtotime($p2)) {
            return [false, 'From date must be before To date.', null];
        }

        return [true, '', ['p1' => $p1, 'p2' => $p2]];
    }

    private function isDate(string $v): bool
    {
        return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
    }
}
