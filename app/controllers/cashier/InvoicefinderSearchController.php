<?php
//app/controllers/cashier/InvoicefinderSearchController.php
// This controller handles the search for receipts based on receipt_id and returns the details in JSON format

final class InvoicefinderSearchController
{
    public function __construct(private InvoicefinderSearchModel $model) {}

    public function handle(array $query): array
    {
        $receiptId = isset($query['receipt_id']) ? (int)$query['receipt_id'] : 0;

        if ($receiptId <= 0) {
            http_response_code(400);
            return [
                'ok' => false,
                'message' => 'receipt_id is required and must be a valid integer'
            ];
        }

        $data = $this->model->findReceiptDetails($receiptId);

        if (!$data) {
            http_response_code(404);
            return [
                'ok' => false,
                'message' => 'Receipt not found'
            ];
        }

        return [
            'ok' => true,
            'message' => 'Receipt found',
            'data' => $data
        ];
    }
}