<?php
// app/controllers/hmis/HmisIndicatorController.php

declare(strict_types=1);

final class HmisIndicatorController
{
    public function __construct(private HmisIndicatorModel $model) {}

    public function handle(array $input): array
    {
        $action    = strtolower(trim((string)($input['action'] ?? 'indicators')));
        $indicator = trim((string)($input['hmis_indicator'] ?? ''));
        $dateFrom  = trim((string)($input['date_from'] ?? ''));
        $dateTo    = trim((string)($input['date_to'] ?? ''));

        return match ($action) {
            'indicators' => $this->indicators(),
            'diagnoses'  => $this->diagnoses($indicator),
            'summary'    => $this->summary($indicator, $dateFrom, $dateTo),
            default      => [
                'status' => 'error',
                'message' => 'Invalid action. Allowed actions: indicators, diagnoses, summary.',
                'data' => [],
            ],
        };
    }

    private function indicators(): array
    {
        $rows = $this->model->getIndicators();

        return [
            'status' => 'success',
            'message' => 'HMIS indicators fetched successfully.',
            'count' => count($rows),
            'data' => $rows,
        ];
    }

    private function diagnoses(string $indicator): array
    {
        if ($indicator === '') {
            return [
                'status' => 'error',
                'message' => 'The hmis_indicator parameter is required.',
                'data' => [],
            ];
        }

        if (!$this->model->indicatorExists($indicator)) {
            return [
                'status' => 'error',
                'message' => 'Selected HMIS indicator was not found.',
                'data' => [],
            ];
        }

        $result = $this->model->getIndicatorWithDiagnoses($indicator);

        return [
            'status' => 'success',
            'message' => 'Mapped diagnoses fetched successfully.',
            'hmis_indicator' => $result['indicator'],
            'count' => count($result['diagnoses']),
            'data' => $result['diagnoses'],
        ];
    }

private function summary(string $indicator, string $dateFrom, string $dateTo): array
{
    if ($indicator === '') {
        return [
            'status' => 'error',
            'message' => 'The hmis_indicator parameter is required.',
            'data' => [],
        ];
    }

    if ($dateFrom === '' || $dateTo === '') {
        return [
            'status' => 'error',
            'message' => 'Both date_from and date_to are required.',
            'data' => [],
        ];
    }

    if (!$this->model->indicatorExists($indicator)) {
        return [
            'status' => 'error',
            'message' => 'Selected HMIS indicator was not found.',
            'data' => [],
        ];
    }

    $rows = $this->model->getIndicatorAgeSexSummary($indicator, $dateFrom, $dateTo);

    return [
        'status' => 'success',
        'message' => 'HMIS diagnosis summary fetched successfully.',
        'hmis_indicator' => $indicator,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'count' => count($rows),
        'data' => $rows,
    ];
}
}