<?php
// app/controllers/cashier/AnalysisReportController.php
declare(strict_types=1);

final class AnalysisReportController
{
    public function __construct(private AnalysisReportModel $model) {}

    public function handle(array $query): array
    {
        $date = isset($query['d']) ? trim((string)$query['d']) : '';
        if ($date === '') {
            return [
                'ok' => false,
                'message' => 'Missing required parameter: d (YYYY-MM-DD)',
                'data' => null,
            ];
        }

        $patientId = isset($query['patient_id']) ? trim((string)$query['patient_id']) : '';
        if ($patientId === '') {
            // main list now includes total_to_pay
            $rows = $this->model->fetchNotPaidPatientsByDate($date);

            return [
                'ok' => true,
                'message' => 'Success',
                'data' => [
                    'filters' => ['d' => $date],
                    'patients' => $rows,
                ],
            ];
        }

        // Patient details:
        $orders = $this->model->fetchOrders($patientId, $date);

        // Resolve lines (your existing logic)
        $resolved = [];
        foreach ($orders as $o) {
            $item = (string)($o['item'] ?? '');
            $type = (string)($o['type'] ?? '');
            $orderId = (string)($o['order_id'] ?? '');

            $line = null;

            if ($type === 'ACT') {
                $line = $this->model->fetchActLine($patientId, $date, $item);
            } elseif ($type === 'MED') {
                $line = $this->model->fetchMedLine($patientId, $date, $item);
            } elseif ($type === 'CONS') {
                $line = $this->model->fetchConsoLine($patientId, $date, $item, $orderId);
            } elseif ($type === 'TM') {
                $line = $this->model->fetchTmLine($patientId, $date, $item);
            }

            $qty = (float)($o['quantity'] ?? 0);
            $unit = (float)($o['unityp'] ?? 0);

            $resolved[] = [
                'verified' => $o['verified'] ?? null,
                'item' => $o['item'] ?? null,
                'type' => $o['type'] ?? null,
                'quantity' => $o['quantity'] ?? null,
                'order_id' => $o['order_id'] ?? null,
                'unityp' => $o['unityp'] ?? null,
                'insured' => $o['insured'] ?? null,

                'total' => $qty * $unit,

                'label' => $line['act']
                    ?? $line['description']
                    ?? $line['name_consommable']
                    ?? ($line['item'] ?? $item),
                'user_fullname' => $line['fullname'] ?? null,
                'resolved_insured' => $line['insured'] ?? null,
            ];
        }

        // NEW: totals + lists you requested
        // calculate total using the same logic used for the patient list
        $totalToPay = $this->model->fetchTotalToPay($patientId, $date);

        $itemsToPay = $this->model->fetchItemsToPay($patientId, $date);
        $insuredNotPaidItems = $this->model->fetchInsuredNotPaidItems($patientId, $date);
        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'filters' => ['d' => $date, 'patient_id' => $patientId],

                'total_to_pay' => $totalToPay, // TM + insured=0

                'items_to_pay' => $itemsToPay, // TM + insured=0, status!=1
                'insured_not_paid_items' => $insuredNotPaidItems, // insured!=0, status!=1

                'orders_raw' => $orders,
                'orders_resolved' => $resolved,
            ],
        ];
    }
}
