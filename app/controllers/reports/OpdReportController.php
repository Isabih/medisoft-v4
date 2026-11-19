<?php
// app/controllers/reports/OpdReportController.php
final class OpdReportController
{
    public function __construct(private OpdReportModel $model) {}

    public function report(array $input): array
    {
        [$ok, $msg, $range] = $this->validateRange($input);

        if (!$ok) {
            return [
                'ok' => false,
                'message' => $msg,
                'data' => null,
            ];
        }

        $dateFrom = $range['date_from'];
        $dateTo   = $range['date_to'];

        $rows = $this->model->getOpdReport($dateFrom, $dateTo);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'count'     => count($rows),
                'rows'      => $rows,
            ],
        ];
    }

    private function validateRange(array $input): array
    {
        $dateFrom = $input['date_from'] ?? date('Y-m-d');
        $dateTo   = $input['date_to'] ?? date('Y-m-d');

        if (!$this->isDate($dateFrom) || !$this->isDate($dateTo)) {
            return [false, 'Invalid date format. Use YYYY-MM-DD.', null];
        }

        if (strtotime($dateFrom) > strtotime($dateTo)) {
            return [false, 'date_from must be before or equal to date_to.', null];
        }

        return [true, '', [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]];
    }

    private function isDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
    }
}