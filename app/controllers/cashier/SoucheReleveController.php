<?php
// app/controllers/cashier/SoucheReleveController.php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../models/cashier/SoucheReleveModel.php';
final class SoucheReleveController
{
    public function __construct(private SoucheReleveModel $model) {}

    /**
     * GET ?p1=YYYY-MM-DD
     * Returns the releve rows + totals like your HTML page logic.
     */
    public function releveByDate(array $query): array
    {
        $date = isset($query['p1']) ? trim((string)$query['p1']) : '';
        if ($date === '') {
            return [
                'ok' => false,
                'message' => 'Missing p1 (date). Example: ?p1=2026-02-02',
                'data' => null,
            ];
        }

        $address  = $this->model->fetchAddress();
        $receipts = $this->model->fetchReceiptsForDate($date);

        $rows = [];
        $i = 0;
        $gtot = 0.0; // only fully paid normal bills (not remboursement, not dette)

        foreach ($receipts as $r) {
            $clientId  = (int)$r['client_id'];
            $receiptId = (int)$r['receipt_id'];

            // dettes2 per receipt/client
            $det = $this->model->fetchDettesTotals($date, $clientId, $receiptId);
            $paid  = (float)$det['paid'];
            $reste = (float)$det['reste'];

            $isRemboursement = ($paid > 0); // same as your legacy code
            $tot = 0.0;
            $items = [];

            if ($isRemboursement) {
                // tot = paid only
                $tot = $paid;
                $items[] = ['label' => 'Remboursement', 'text' => 'Remboursement'];
            } else {
                // compute item totals from orders
                $lines = $this->model->fetchBillableOrderLines($date, $clientId, $receiptId);

                if ($paid == 0.0 && $reste > 0.0) {
                    // show dette in items column
                    $items[] = ['label' => 'Dette', 'text' => 'Dette'];
                }

                foreach ($lines as $ln) {
                    $q = (float)($ln['quantity'] ?? 0);
                    $u = (float)($ln['unityp'] ?? 0);
                    $lineTotal = $q * $u;
                    $tot += $lineTotal;

                    $typ = (string)($ln['type'] ?? '');
                    $itm = $ln['item'];

                    $label = $this->resolveItemLabel($typ, $itm);

                    // "(q x u = total)" like your page
                    $text = $label . " (" . $this->fmt($q) . " x " . $this->fmt($u) . " = " . $this->fmt($lineTotal) . ")";

                    $items[] = [
                        'type' => $typ,
                        'item_id' => (string)$itm,
                        'label' => $label,
                        'quantity' => $q,
                        'unityp' => $u,
                        'total' => $lineTotal,
                        'text' => $text,
                    ];
                }
            }

            // Display row if anything was paid or billed or reste
            if ($paid > 0 || $tot > 0 || $reste > 0) {
                $i++;

                $receptionist = $this->model->fetchReceptionist($date, $clientId);

                $rows[] = [
                    'no' => $i,
                    'client_id' => $clientId,
                    'client_name' => (string)($r['beneficiary'] ?? ''),
                    'receipt_id' => $receiptId,
                    'insurance' => (string)($r['insurance'] ?? ''),
                    'items' => $items,
                    'total' => $tot,
                    'receptionist' => $receptionist,
                    'paid' => $paid,
                    'reste' => $reste,
                    'is_remboursement' => $isRemboursement,
                ];
            }

            // ✅ Add to gtot only if fully paid and not remboursement and not dette
            if (!$isRemboursement && $paid == 0.0 && $reste == 0.0 && $tot > 0.0) {
                $gtot += $tot;
            }
        }

        // daily dettes totals
        $dayDet = $this->model->fetchDettesTotalsForDate($date);
        $totalPaid  = (float)$dayDet['total_paid'];
        $totalReste = (float)$dayDet['total_reste'];

        // ✅ Final totals (same as your script)
        $totalEnCaisse = $gtot + $totalPaid;
        $totalGeneral  = $totalEnCaisse + $totalReste;

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'date' => $date,
                'address' => $address,
                'rows' => $rows,
                'totals' => [
                    'gtot' => $gtot,
                    'total_paid' => $totalPaid,
                    'total_reste' => $totalReste,
                    'total_en_caisse' => $totalEnCaisse,
                    'total_general' => $totalGeneral,
                ],
            ],
        ];
    }

    private function resolveItemLabel(string $typ, string|int $itm): string
    {
        // This matches your old page types.
        if ($typ === 'consommable') {
            return $this->model->resolveConsommableName($itm) ?? (string)$itm;
        }
        if ($typ === 'med') {
            return $this->model->resolveProductDescription($itm) ?? (string)$itm;
        }
        if (in_array($typ, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'], true)) {
            return $this->model->resolveActName($itm) ?? (string)$itm;
        }
        if ($typ === 'TM') {
            return '-' . (string)$itm;
        }
        if ($typ === 'Remboursement') {
            return (string)$itm;
        }
        return (string)$itm;
    }

    private function fmt(float $n): string
    {
        // keep it readable (avoid 200.00)
        if (floor($n) == $n) return (string)((int)$n);
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}