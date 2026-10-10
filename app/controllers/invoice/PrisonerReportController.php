<?php
// app/controllers/invoice/PrisonerReportController.php
declare(strict_types=1);

final class PrisonerReportController
{
    private const INSU_ID = 18;

    public function __construct(private PrisonnerReportModel $model) {}

    public function summaryByPeriod(array $query): array
    {
        $p1 = isset($query["p1"]) ? trim((string)$query["p1"]) : "";
        if ($p1 === "") {
            return [
                "status" => 400,
                "body" => [
                    "ok" => false,
                    "message" => "Missing required param: p1 (example: ?p1=Feb-2024)"
                ],
            ];
        }

        $periodMY = $this->normalizeToMY($p1);
        if ($periodMY === null) {
            return [
                "status" => 400,
                "body" => [
                    "ok" => false,
                    "message" => "Invalid p1 format. Use: Feb-2024 or February-2024."
                ],
            ];
        }

        $rows = $this->model->fetchSummaryByPeriod($periodMY, self::INSU_ID);
        $totals = $this->model->computeTotals($rows);

        return [
            "status" => 200,
            "body" => [
                "ok" => true,
                "message" => "Success",
                "filters" => [
                    "period" => $periodMY,
                    "insu_id" => self::INSU_ID,
                ],
                "count" => count($rows),
                "data" => $rows,
                "totals" => $totals,
            ],
        ];
    }

    private function normalizeToMY(string $p1): ?string
    {
        $p1 = str_replace(["/", " "], ["-", ""], $p1);

        $dt = DateTime::createFromFormat("F-Y", $p1) ?: DateTime::createFromFormat("M-Y", $p1);
        if (!$dt) return null;

        return $dt->format("M-Y"); // "Feb-2024"
    }
}
