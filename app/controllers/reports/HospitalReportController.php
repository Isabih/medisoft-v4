<?php
// app/controllers/reports/HospitalReportController.php

final class HospitalReportController
{
    private HospitalReportModel $model;

    public function __construct(HospitalReportModel $model)
    {
        $this->model = $model;
    }

    public function index(array $input): array
    {
        try {
            $period = trim($input['period'] ?? '');

            if ($period === '') {
                throw new Exception('Period is required');
            }

            // normalize spacing + casing only
            $period = ucwords(strtolower($period)); 
            // example: march-2026 → March-2026

            // validate format: Month-YYYY
            if (!preg_match('/^[A-Za-z]+-\d{4}$/', $period)) {
                throw new Exception('Invalid period format (e.g. March-2026 expected)');
            }

            $rows = $this->model->getReport($period);

            return [
                'ok' => true,
                'data' => [
                    'period' => $period,
                    'count'  => count($rows),
                    'rows'   => $rows
                ]
            ];

        } catch (Throwable $e) {

            return [
                'ok' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}