<?php
// app/controllers/cashier/InvoicefinderReceiptController.php
final class InvoicefinderReceiptController
{
    public function __construct(private InvoicefinderReceiptModel $model) {}

    public function handle(array $query): array
    {
        $date = (string)($query['date'] ?? $query['finder'] ?? date('Y-m-d'));
        $page = (int)($query['page'] ?? 1);
        $limit = (int)($query['limit'] ?? 125);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->fail('Invalid date format. Use YYYY-MM-DD.', 400);
        }

        try {
            $data = $this->model->listByDate($date, $page, $limit);
            return $this->ok($data);
        } catch (Throwable $e) {
            return $this->fail($e->getMessage(), 500);
        }
    }

    private function ok(array $data): array
    {
        return ['ok' => true, 'data' => $data];
    }

    private function fail(string $message, int $status): array
    {
        return ['ok' => false, 'status' => $status, 'message' => $message];
    }
}