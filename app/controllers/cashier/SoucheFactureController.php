<?php
// app/controllers/cashier/SoucheFactureController.php
declare(strict_types=1);

final class SoucheFactureController
{
    public function __construct(private SoucheFactureModel $model) {}

    /**
     * GET ?p1=YYYY-MM-DD
     * Returns ALL receipts (each receipt_id) for that date.
     */
    public function receiptsByDate(array $query): array
    {
        $date = isset($query['p1']) ? trim((string)$query['p1']) : '';
        if ($date === '') {
            return ['ok' => false, 'message' => 'Missing p1 (date). Example: ?p1=2026-02-06', 'data' => null];
        }

        $headers = $this->model->fetchReceiptsByDate($date);
        if (!$headers) {
            return ['ok' => false, 'message' => 'No receipts found for this date.', 'data' => ['filters' => ['p1' => $date]]];
        }

        $address = $this->model->fetchAddress();
        $results = [];

        foreach ($headers as $h) {
            $receiptId = (int)$h['receipt_id'];
            $rows = $this->model->fetchReceiptOrders($receiptId);

            $grand = 0.0;
            $by = null;
            $lines = [];

            foreach ($rows as $r) {

                $qty = (float)($r['quantity'] ?? 0);
                $up  = (float)($r['unityp'] ?? 0);
                $total = (float)($r['line_total'] ?? ($qty * $up));

                $fullname = trim((string)($r['fullname'] ?? ''));
                if ($by === null && $fullname !== '') {
                    $by = $fullname;
                }

                $type = $r['type'];
                $item = $r['item'];

                $label = null;

                if ($type === 'consommable') {
                    $label = $this->model->resolveConsommableName($item);
                } elseif ($type === 'med') {
                    $label = $this->model->resolveProductName($item);
                } elseif ($type === 'TM') {
                    $act = $this->model->resolveActName($item);
                    $label = $act ? "TM-" . $act : $item;
                } elseif (in_array($type, [
                    'soins',
                    'ambulance',
                    'consultation',
                    'laboratoire',
                    'hospitalisation'
                ])) {
                    $label = $this->model->resolveActName($item);
                }

                if (!$label) {
                    continue; // skip invalid items
                }

                // only add valid items
                $grand += $total;

                $formatted = sprintf(
                    '%s(%s*%s)=%s',
                    $label,
                    $this->cleanNumber($qty),
                    $this->cleanNumber($up),
                    $this->cleanNumber($total)
                );

                $lines[] = [
                    'order_id' => (int)($r['order_id'] ?? 0),
                    'item_id' => (string)$item,
                    'label' => $label,
                    'quantity' => $qty,
                    'unityp' => $up,
                    'total' => $total,
                    'text' => $formatted,
                ];
            }

            $results[] = [
                'receipt_id' => $receiptId,
                'client_id' => (int)$h['client_id'],
                'date' => (string)$h['receipt_date'],
                'by' => $by,
                'lines' => $lines,
                'grand_total' => $grand,
            ];
        }

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'address' => $address,
                'filters' => ['p1' => $date],
                'receipts' => $results,
            ],
        ];
    }

    private function cleanNumber(float $n): string
    {
        // show 200 not 200.0
        if (floor($n) == $n) return (string)((int)$n);
        return rtrim(rtrim((string)$n, '0'), '.');
    }
}