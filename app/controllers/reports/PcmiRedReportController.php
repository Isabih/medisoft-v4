<?php
// app/controllers/reports/PcmiRedReportController.php

declare(strict_types=1);

final class PcmiRedReportController
{
    public function __construct(private PcmiRedReportModel $model) {}

    public function report(array $input): array
    {
        $dateFrom = $input['date_from'] ?? null;
        $dateTo   = $input['date_to'] ?? null;

        return [
            'success' => true,
            'message' => 'PCMI red report fetched successfully.',
            'data'    => $this->model->getReport($dateFrom, $dateTo),
        ];
    }
}