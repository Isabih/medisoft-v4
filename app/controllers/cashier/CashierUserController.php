<?php
// app/controllers/cashier/CashierUserController.php
declare(strict_types=1);

final class CashierUserController
{
    public function __construct(private CashierUserModel $model) {}

    public function handle(array $query): array
    {
        $mode = isset($query['mode']) ? trim((string)$query['mode']) : '';

        $date = isset($query['date']) ? trim((string)$query['date']) : '';
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'message' => 'Invalid or missing date (YYYY-MM-DD)', 'data' => null];
        }

        if ($mode === 'users') {
            return [
                'ok' => true,
                'message' => 'Success',
                'data' => $this->model->fetchUsersByDate($date),
            ];
        }

        $userId = isset($query['user_id']) ? (int)$query['user_id'] : 0;
        if ($userId <= 0) {
            return ['ok' => false, 'message' => 'Missing user_id', 'data' => null];
        }

        // ✅ Return only fullname, date, global_total
        $result = $this->model->fetchUserGlobalTotal($userId, $date);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => $result,
        ];
    }
}