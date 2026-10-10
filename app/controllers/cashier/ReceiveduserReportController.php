<?php
// app/controllers/cashier/ReceiveduserReportController.php
declare(strict_types=1);

final class ReceiveduserReportController
{
    public function __construct(private ReceiveduserReportModel $model) {}

    /**
     * GET behavior:
     * - ?mode=users                       => list users who have received clients
     * - ?user_id=3 [&date=YYYY-MM-DD]     => list clients received by that user (optional date filter)
     *
     * If mode not provided, we default:
     * - if user_id present => clients
     * - else => users
     */
    public function handle(array $query): array
    {
        $mode = isset($query['mode']) ? trim((string)$query['mode']) : '';

        // Default routing
        if ($mode === '') {
            $mode = isset($query['user_id']) ? 'clients' : 'users';
        }

        if ($mode === 'users') {
            $users = $this->model->fetchUsersWithReceivedClients();

            return [
                'ok' => true,
                'message' => 'Success',
                'data' => [
                    'users' => $users,
                ],
            ];
        }

        // clients mode
        $userIdRaw = $query['user_id'] ?? null;
        $userId = is_numeric($userIdRaw) ? (int)$userIdRaw : 0;

        if ($userId <= 0) {
            return [
                'ok' => false,
                'message' => 'Missing or invalid parameter: user_id',
                'data' => null,
            ];
        }

        $date = isset($query['date']) ? trim((string)$query['date']) : null;
        if ($date === '') {
            $date = null;
        }

        $clients = $this->model->fetchReceivedClientsByUser($userId, $date);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'filters' => [
                    'user_id' => $userId,
                    'date' => $date,
                ],
                'clients' => $clients,
            ],
        ];
    }
}