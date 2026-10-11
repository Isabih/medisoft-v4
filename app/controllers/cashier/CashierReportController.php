<?php
// app/controllers/cashier/CashierReportController.php
declare(strict_types=1);

require_once __DIR__ . '/../../models/cashier/CashierReportModel.php';

final class CashierReportController
{
    public function __construct(private CashierReportModel $model) {}

    public function dashboard(array $input): array
    {
        [$ok, $msg, $range] = $this->validateRange($input);
        if (!$ok) return ['ok' => false, 'message' => $msg];

        $p1 = $range['p1'];
        $p2 = $range['p2'];

        $caisse = $this->model->totalCaisse($p1, $p2);
        $debts  = $this->model->totalDebts($p1, $p2);

        $weekly  = $this->model->weeklyIncomeCurrentWeek();
        $monthly = $this->model->monthlyIncomeCurrentYear();

        $items   = $this->model->listReceiptItems();
        $periods = $this->model->listOrderPeriods();

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'filters' => ['p1' => $p1, 'p2' => $p2],

                // Cards
                'cards' => [
                    'caisse' => $caisse,
                    'debts'  => $debts,
                    'total'  => $caisse + $debts,
                ],

                // Chart 1 (Caisse vs Debts)
                'incomeOverview' => [
                    'labels' => ['Caisse', 'Debts'],
                    'values' => [$caisse, $debts],
                ],

                // Chart 2 (Weekly)
                'weeklyIncome' => [
                    'labels' => ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
                    'values' => array_values($weekly),
                ],

                // Chart 3 (Monthly)
                'monthlyIncome' => [
                    'labels' => ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
                    'values' => array_values($monthly),
                ],

                // Details of income
                'receiptItems' => $items,

                // Data collection tools
                'orderPeriods' => $periods,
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
