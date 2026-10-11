<?php
// app/controllers/reports/ClientpcmiReportController.php

declare(strict_types=1);

final class ClientpcmiReportController
{
    public function __construct(private ClientpcmiReportModel $model) {}

    public function index(?string $color, ?string $dateFrom, ?string $dateTo): array
    {
        $color = trim((string) $color);
        $dateFrom = $this->normalizeDate($dateFrom);
        $dateTo = $this->normalizeDate($dateTo);

        if ($color === '' || $dateFrom === '' || $dateTo === '') {
            return [
                'success' => false,
                'message' => 'color, date_from and date_to are required.',
                'data' => [],
            ];
        }

        $allowed = ['white', 'red', 'yellow'];
        if (!in_array($color, $allowed, true)) {
            return [
                'success' => false,
                'message' => 'Invalid service range selected.',
                'data' => [],
            ];
        }

        if (!$this->isValidDate($dateFrom) || !$this->isValidDate($dateTo)) {
            return [
                'success' => false,
                'message' => 'Dates must be in Y-m-d format.',
                'data' => [],
            ];
        }

        if ($dateFrom > $dateTo) {
            return [
                'success' => false,
                'message' => 'date_from cannot be greater than date_to.',
                'data' => [],
            ];
        }

        $rows = $this->model->getReport($color, $dateFrom, $dateTo);

        return [
            'success' => true,
            'message' => 'PCMI report fetched successfully.',
            'filters' => [
                'color' => $color,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'total' => count($rows),
            'data' => $rows,
        ];
    }

    private function normalizeDate(?string $date): string
    {
        $date = trim((string) $date);
        return $date === '' ? '' : substr($date, 0, 10);
    }

    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}