<?php

require_once __DIR__ . '/../../models/patients/PatientMetricsModel.php';

class PatientMetricsController
{
    private $model;

    public function __construct($model = null)
    {
        $this->model = $model ?: new PatientMetricsModel();
    }

    public function handleRequest(): void
    {
        header("Content-Type: application/json");

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->respondJson(405, [
                'status' => 'error',
                'message' => 'Method not allowed'
            ]);
        }

        $fromDate = $this->normalizeDate($_GET['from_date'] ?? null, 'from_date');
        $toDate = $this->normalizeDate($_GET['to_date'] ?? null, 'to_date');

        if ($fromDate && !$toDate) {
            $toDate = $fromDate;
        }
        if ($toDate && !$fromDate) {
            $fromDate = $toDate;
        }
        if ($fromDate && $toDate && $fromDate > $toDate) {
            $this->respondJson(400, [
                'status' => 'error',
                'message' => 'from_date must be earlier than or equal to to_date.'
            ]);
        }

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }
        $limit = 100;
        $offset = ($page - 1) * $limit;

        $today = date('Y-m-d');

        try {
            $totals = $this->model->getTotals($today);
            $totalRange = ($fromDate && $toDate)
                ? $this->model->getRangeTotal($fromDate, $toDate)
                : (int) $totals['total_all'];

            $totalRecords = $this->model->countRecords($fromDate, $toDate);
            $records = $this->model->getRecords($fromDate, $toDate, $limit, $offset);
        } catch (Throwable $e) {
            $this->respondJson(500, [
                'status' => 'error',
                'message' => 'Failed to load patient metrics',
                'detail' => $e->getMessage()
            ]);
        }

        $totalPages = $limit > 0 ? (int) ceil($totalRecords / $limit) : 0;
        $nextPage = $page < $totalPages ? $page + 1 : null;
        $prevPage = $page > 1 ? $page - 1 : null;

        $this->respondJson(200, [
            'status' => 'success',
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'today' => $today
            ],
            'metrics' => [
                'total_patients_all' => (int) $totals['total_all'],
                'total_patients_today' => (int) $totals['total_today'],
                'total_patients_range' => (int) $totalRange
            ],
            'records' => $records,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
                'next_page' => $nextPage,
                'prev_page' => $prevPage,
                'next_url' => $nextPage ? $this->buildPageUrl($nextPage) : null,
                'prev_url' => $prevPage ? $this->buildPageUrl($prevPage) : null
            ]
        ]);
    }

    private function respondJson(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        echo json_encode($payload);
        exit;
    }

    private function normalizeDate(?string $value, string $fieldName): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            $this->respondJson(400, [
                'status' => 'error',
                'message' => "Invalid {$fieldName}. Expected YYYY-MM-DD."
            ]);
        }

        return $value;
    }

    private function buildPageUrl(int $page): ?string
    {
        if ($page < 1) {
            return null;
        }

        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if ($host === '' || $uri === '') {
            return null;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $parts = parse_url($uri);
        $path = $parts['path'] ?? $uri;
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $query['page'] = $page;
        $queryString = http_build_query($query);

        return $scheme . '://' . $host . $path . ($queryString !== '' ? '?' . $queryString : '');
    }
}
