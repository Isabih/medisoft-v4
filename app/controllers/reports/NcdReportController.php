<?php
// app/controllers/reports/NcdReportController.php

require_once __DIR__ . '/../../models/reports/NcdReportModel.php';

final class NcdReportController
{
    public function __construct(private NcdReportModel $model) {}

    public function index(array $request): array
    {
        $today = date('Y-m-d');

        $dateFrom = $request['p1'] ?? $request['date_from'] ?? $today;
        $dateTo   = $request['p2'] ?? $request['date_to'] ?? $today;
        $service  = isset($request['service']) ? (int)$request['service'] : 10;

        if (empty($dateFrom) || empty($dateTo)) {
            http_response_code(422);
            return [
                'success' => false,
                'message' => 'p1/date_from and p2/date_to are required.',
            ];
        }

        try {
            $data = $this->model->getReport($dateFrom, $dateTo, $service);

            return [
                'success' => true,
                'message' => 'NCD report fetched successfully.',
                'data' => $data,
            ];
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            http_response_code(500);
            return [
                'success' => false,
                'message' => 'Failed to fetch NCD report.',
                'error' => $e->getMessage(),
            ];
        }
    }
}