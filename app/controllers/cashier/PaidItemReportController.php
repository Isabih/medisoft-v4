<?php
// app/controllers/cashier/PaidItemReportController.php
declare(strict_types=1);

require_once __DIR__ . '/../../models/cashier/PaidItemReportModel.php';

final class PaidItemReportController
{
    public function __construct(private PaidItemReportModel $model) {}

    public function handle(array $input): array
    {
        [$ok, $msg, $range] = $this->validateRange($input);
        if (!$ok) return ['ok' => false, 'message' => $msg, 'data' => null];

        $p1 = $range['p1'];
        $p2 = $range['p2'];

        $rows = $this->model->incomeDetails($p1, $p2);
        $grandTotal = $this->model->totalEnCaisse($p1, $p2);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'filters' => ['p1' => $p1, 'p2' => $p2],
                'total_en_caisse' => $grandTotal,
                'total_items' => array_reduce($rows, fn($carry, $r) => $carry + $r['quantity'], 0),
                'rows' => array_map(function ($r) {
                    return [
                        'item' => (string)$r['item'],
                        'quantity' => (float)$r['quantity'],
                        'unityp' => (float)$r['unityp'],
                        'total' => (float)$r['total'],
                    ];
                }, $rows),
            ],
        ];
    }

    private function validateRange(array $input): array
    {
        $p1 = $input['p1'] ?? '';
        $p2 = $input['p2'] ?? '';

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
