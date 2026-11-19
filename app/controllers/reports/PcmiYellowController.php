<?php
// app/controllers/reports/PcmiYellowReportController.php

declare(strict_types=1);

final class PcmiYellowReportController
{
    public function __construct(private PcmiYellowReportModel $model) {}

    public function report(array $input): array
    {
        $dateFrom = $input['date_from'] ?? null;
        $dateTo   = $input['date_to'] ?? null;
        $clientId = isset($input['client_id']) && $input['client_id'] !== ''
            ? (int) $input['client_id']
            : null;

        return [
            'success' => true,
            'message' => 'PCMI yellow report fetched successfully.',
            'data'    => $this->model->getReport($dateFrom, $dateTo, $clientId),
        ];
    }
}