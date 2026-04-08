<?php
// app/controllers/hmis/HmisIndicatorController.php

declare(strict_types=1);

final class HmisIndicatorController
{
    public function __construct(private HmisIndicatorModel $model) {}

    public function handle(array $input): array
    {
        $action = strtolower(trim((string)($input['action'] ?? 'indicators')));
        $indicator = trim((string)($input['hmis_indicator'] ?? ''));

        return match ($action) {
            'indicators' => $this->indicators(),
            'diagnoses'  => $this->diagnoses($indicator),
            default      => [
                'status' => 'error',
                'message' => 'Invalid action. Allowed actions: indicators, diagnoses.',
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
}