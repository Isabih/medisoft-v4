<?php

declare(strict_types=1);

final class IremboReportController
{
    public function __construct(
        private IremboReportModel $model
    ) {}

    public function listByDate(array $query): array
    {
        $from = trim((string)($query['from'] ?? date('Y-m-01')));
        $to   = trim((string)($query['to'] ?? date('Y-m-d')));

        $rows = $this->model->fetchInvoices($from, $to);

        $grossRevenue = 0.0;

        foreach ($rows as $row) {
            $grossRevenue += (float)($row['amount'] ?? 0);
        }

        $hcRevenue = $grossRevenue * 0.9764;
        $iremboRevenue = $grossRevenue * 0.0236;

        return [
            'ok' => true,

            'data' => [

                'filters' => [
                    'from' => $from,
                    'to'   => $to
                ],

                'summary' => [

                    'invoice_count' => count($rows),

                    'gross_revenue' => round($grossRevenue, 2),

                    'hc_revenue' => round($hcRevenue, 2),

                    'irembo_revenue' => round($iremboRevenue, 2),

                    'hc_percentage' => 97.64,

                    'irembo_percentage' => 2.36
                ],

                'rows' => $rows
            ]
        ];
    }
}