<?php
// app/controllers/reports/PcmiReportController.php
declare(strict_types=1);

require_once __DIR__ . '/../../models/reports/PcmiReportModel.php';

final class PcmiReportController
{
    public function __construct(private PcmiReportModel $model)
    {
    }

    public function index(?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->model->getAllRows($dateFrom, $dateTo);
    }

    public function show(int $clientId, string $date): ?array
    {
        return $this->model->buildRow($clientId, $date);
    }
}