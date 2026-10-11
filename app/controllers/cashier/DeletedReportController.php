<?php
// app/controllers/cashier/DeletedReportController.php
declare(strict_types=1);

final class DeletedReportController
{
    public function __construct(private DeletedReportModel $model) {}

    public function listByDate(array $query, array $session): array
    {
        // optional security
        // if (empty($session["valid_user"])) {
        //     return ["ok" => false, "error" => "Unauthorized"];
        // }

        $date = isset($query["p1"]) && trim((string)$query["p1"]) !== ""
            ? trim((string)$query["p1"])
            : date("Y-m-d");

        $rows = $this->model->fetchDeletedItemsByDate($date);
        $total = $this->model->fetchTotalToBePaidByDate($date);

        return [
            "ok" => true,
            "data" => [
                "filters" => ["p1" => $date],
                "rows" => $rows,
                "total_to_be_paid" => $total
            ]
        ];
    }
}