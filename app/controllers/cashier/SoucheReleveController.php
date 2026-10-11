<?php
// app/controllers/cashier/SoucheReleveController.php

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../models/cashier/SoucheReleveModel.php';

final class SoucheReleveController
{
    public function __construct(private SoucheReleveModel $model) {}

    public function releveByDate(array $query): array
    {
        $date = isset($query['p1']) ? trim((string)$query['p1']) : '';

        if ($date === '') {
            return [
                'ok' => false,
                'message' => 'Missing p1 (date)',
                'data' => null
            ];
        }

        $address = $this->model->fetchAddress();

        $receipts = $this->model->fetchReceiptsForDate($date);

        // optimized datasets
        $debtsMap  = $this->model->fetchAllDebtsForDate($date);
        $linesMap  = $this->model->fetchAllOrderLinesForDate($date);

        $rows = [];
        $i = 0;
        $gtot = 0.0;

        foreach ($receipts as $r) {

            $clientId  = (int)$r['client_id'];
            $receiptId = (int)$r['receipt_id'];
            // var_dump($clientId, $date);
            $receptionist = $this->model->fetchReceptionist($date, $clientId);

            $key = $receiptId . '_' . $clientId;

            $paid  = $debtsMap[$key]['paid']  ?? 0;
            $reste = $debtsMap[$key]['reste'] ?? 0;

            $isRemboursement = ($paid > 0);

            $tot = 0.0;
            $items = [];

            if ($isRemboursement) {

                $tot = $paid;

                $items[] = [
                    'label' => 'Remboursement',
                    'text' => 'Remboursement'
                ];
            } else {

                if ($paid == 0.0 && $reste > 0.0) {

                    $items[] = [
                        'label' => 'Dette',
                        'text' => 'Dette'
                    ];
                }

                $lines = $linesMap[$key]['items'] ?? [];

                foreach ($lines as $ln) {

                    $q = (float)($ln['quantity'] ?? 0);
                    $u = (float)($ln['unityp'] ?? 0);

                    $lineTotal = $q * $u;

                    $tot += $lineTotal;

                    $label = $this->resolveItemLabelFromRow($ln);

                    $items[] = [
                        'type' => $ln['type'],
                        'item_id' => $ln['item'],
                        'label' => $label,
                        'quantity' => $q,
                        'unityp' => $u,
                        'total' => $lineTotal,
                        'text' => $label . " (" . $this->fmt($q) . " x " . $this->fmt($u) . " = " . $this->fmt($lineTotal) . ")"
                    ];
                }
            }

            if ($paid > 0 || $tot > 0 || $reste > 0) {

                $i++;

                $rows[] = [

                    'no' => $i,
                    'client_id' => $clientId,
                    'client_name' => $r['beneficiary'] ?? '',
                    'receipt_id' => $receiptId,
                    'insurance' => $r['insurance'] ?? '',
                    'payment_method' => $r['payment_method'] ?? 'CASH',
                    'irembo_invoice' => $r['irembo_invoice'] ?? null,
                    'items' => $items,
                    'total' => $tot,
                    'receptionist' => $receptionist,
                    'paid' => $paid,
                    'reste' => $reste,
                    'is_remboursement' => $isRemboursement
                ];
            }

            if (!$isRemboursement && $paid == 0.0 && $reste == 0.0 && $tot > 0.0) {
                $gtot += $tot;
            }
        }

        $dayDet = $this->model->fetchDettesTotalsForDate($date);

        $totalPaid  = (float)$dayDet['total_paid'];
        $totalReste = (float)$dayDet['total_reste'];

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
                    'total_general' => $totalGeneral
                ]
            ]
        ];
    }

    private function resolveItemLabelFromRow(array $row): string
    {
        if ($row['type'] === 'consommable') {
            return $row['name_consommable'] ?? (string)$row['item'];
        }

        if ($row['type'] === 'med') {
            return $row['product_name'] ?? (string)$row['item'];
        }

        if (in_array($row['type'], ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'])) {
            return $row['act_name'] ?? (string)$row['item'];
        }

        if ($row['type'] === 'TM') {
            return '-' . (string)$row['item'];
        }

        return (string)$row['item'];
    }

    private function fmt(float $n): string
    {
        if (floor($n) == $n) {
            return (string)((int)$n);
        }

        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}