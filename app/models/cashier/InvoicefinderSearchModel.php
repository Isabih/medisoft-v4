<?php
// app/models/cashier/InvoicefinderSearchModel.php

final class InvoicefinderSearchModel
{
    public function __construct(private PDO $pdo) {}

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Receipt header (client + date + reason + active)
     * NOTE: Your old code sometimes uses `receipt` table and sometimes `receipts`.
     * Here we read from `receipts` (the table you use later for joins).
     * If you still need client_name from `receipt`, tell me and I’ll add fallback.
     */
    public function fetchReceiptHeader(int $receiptId): ?array
    {
        $sql = "
            SELECT
                r.receipt_id,
                r.client_id,
                r.receipt_date,
                r.active,
                r.why,
                p.beneficiary,
                p.nida,
                p.tel,
                p.district,
                p.sector,
                p.cellule,
                p.village
            FROM receipts r
            LEFT JOIN patients p ON p.patient_id = r.client_id
            WHERE r.receipt_id = :rid
            ORDER BY r.id DESC
            LIMIT 1
        ";

        return $this->fetchOne($sql, [':rid' => $receiptId]);
    }

    /**
     * Receipt items from:
     * receipts.order_id -> orders.order_id
     * Then description depends on orders.type and joins.
     */
    public function fetchReceiptItems(int $receiptId): array
    {
        $sql = "
            SELECT
                o.order_id,
                o.client_id,
                o.item AS item_code,
                o.unityp,
                o.quantity,
                o.type,
                r.active,
                co.name_consommable,
                pr.description,
                a.act
            FROM orders o
            INNER JOIN receipts r ON r.order_id = o.order_id
            LEFT JOIN consommables co ON co.id = o.item AND o.type = 'consommable'
            LEFT JOIN products pr ON pr.prod_id = o.item AND o.type = 'med'
            LEFT JOIN acts a ON a.act_id = o.item AND o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation')
            WHERE r.receipt_id = :rid
              AND o.deleted = 0
        ";

        $rows = $this->fetchAll($sql, [':rid' => $receiptId]);

        // Exclusions used in your original code (acts excluded by item id)
        $excluded = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];

        $out = [];
        $i = 1;
        foreach ($rows as $row) {
            $desc = '';
            $typ = (string)$row['type'];
            $itm = $row['item_code'];

            if ($typ === 'consommable') {
                $desc = (string)($row['name_consommable'] ?? '');
            } elseif ($typ === 'med') {
                $desc = (string)($row['description'] ?? '');
            } elseif ($typ === 'TM') {
                $desc = ((string)$itm === 'MUSA-TM') ? 'MUSA-TM' : 'TM-Ambulance';
            } elseif (in_array($typ, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'], true)) {
                if (in_array((int)$itm, $excluded, true)) {
                    continue;
                }
                $desc = (string)($row['act'] ?? '');
            }

            if ($desc === '') continue;

            $qty  = (float)$row['quantity'];
            $unit = (float)$row['unityp'];
            $total = $qty * $unit;

            $out[] = [
                'no' => $i++,
                'description' => $desc,
                'quantity' => $qty,
                'unit_price' => $unit,
                'total' => $total,
                'type' => $typ,
                'item_code' => $itm,
                'active' => (int)$row['active'],
            ];
        }

        return $out;
    }

    public function computeGrandTotal(array $items): float
    {
        $gt = 0.0;
        foreach ($items as $it) {
            $gt += (float)$it['total'];
        }
        return $gt;
    }

    /**
     * Cancel receipt:
     * - receipts: deleted=2, deleted_at=NOW(), active=0, why=...
     * - recyclebin insert (like your original)
     */
    public function cancelReceipt(int $receiptId, string $why, float $gt, string $userName): void
    {
        $this->pdo->beginTransaction();
        try {
            $up = $this->pdo->prepare("
                UPDATE receipts
                SET deleted = 2,
                    deleted_at = NOW(),
                    active = 0,
                    why = :why
                WHERE receipt_id = :rid
            ");
            $up->execute([':why' => $why, ':rid' => $receiptId]);

            // Find client_id from receipts
            $hdr = $this->fetchOne("SELECT client_id FROM receipts WHERE receipt_id = :rid ORDER BY id DESC LIMIT 1", [':rid' => $receiptId]);
            $clientId = $hdr ? (int)$hdr['client_id'] : 0;

            $date = date('Y-m-d');
            $period = date("F-Y", strtotime($date));
            $type = 'Receipt-#' . $receiptId;

            $ins = $this->pdo->prepare("
                INSERT INTO recyclebin (client_id, item, type, quantity, unityp, period, date, status, insured, user, reason)
                VALUES (:client_id, :item, 'Receipt', 1, :unityp, :period, :date, '0', 0, :user, :reason)
            ");
            $ins->execute([
                ':client_id' => $clientId,
                ':item' => $type,
                ':unityp' => $gt,
                ':period' => $period,
                ':date' => $date,
                ':user' => $userName,
                ':reason' => $why,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Prefill patient latest info for debt form (like your original query).
     */
    public function fetchDebtPrefill(int $clientId): array
    {
        $sql = "
            SELECT
                p.beneficiary,
                p.nida,
                p.tel,
                p.district,
                p.sector,
                p.cellule,
                p.village
            FROM patients p
            WHERE p.patient_id = :cid
            LIMIT 1
        ";

        $p = $this->fetchOne($sql, [':cid' => $clientId]) ?: [
            'beneficiary' => '',
            'nida' => '',
            'tel' => '',
            'district' => '',
            'sector' => '',
            'cellule' => '',
            'village' => '',
        ];

        // Resolve names (your lookup tables)
        $districtName = $this->fetchOne("SELECT district FROM districts_client WHERE district_id = :id", [':id' => $p['district']])['district'] ?? '';
        $sectorName   = $this->fetchOne("SELECT sector FROM sectors_client WHERE sector_id = :id", [':id' => $p['sector']])['sector'] ?? '';
        $cellName     = $this->fetchOne("SELECT cell FROM cells_client WHERE cell_id = :id", [':id' => $p['cellule']])['cell'] ?? '';
        $villageName  = $this->fetchOne("SELECT village FROM villages WHERE village_id = :id", [':id' => $p['village']])['village'] ?? '';

        return [
            'patient' => $p,
            'labels' => [
                'district' => $districtName,
                'sector' => $sectorName,
                'cellule' => $cellName,
                'village' => $villageName,
            ],
        ];
    }

    /**
     * Register debt (insert dettes2 + create debt order + create receipt row)
     * Mirrors your original behavior but safely and consistently.
     */
    public function registerDebt(array $payload, string $userName): array
    {
        $clientId  = (int)$payload['client_id'];
        $receiptId = (int)$payload['receipt_id'];
        $nid       = (string)$payload['nid'];
        $tel       = (string)$payload['tel'];
        $district  = (string)$payload['district'];
        $sec       = (string)$payload['sec'];
        $cell      = (string)$payload['cell'];
        $village   = (string)$payload['village'];
        $amount    = (float)$payload['amount'];
        $paid      = (float)$payload['dispo'];
        $pdate     = (string)$payload['pdate'];
        $date      = (string)$payload['date'];

        $reste = $amount - $paid;
        $period = date("F-Y", strtotime($date));

        $this->pdo->beginTransaction();
        try {
            // dettes2
            $a = $this->pdo->prepare("
                INSERT INTO dettes2
                (receipt_id, client_id, nid, tel, district, sector, cell, village, total, paid, reste, pdate, period, date, user)
                VALUES
                (:receipt_id, :client_id, :nid, :tel, :district, :sector, :cell, :village, :total, :paid, :reste, :pdate, :period, :date, :user)
            ");
            $a->execute([
                ':receipt_id' => $receiptId,
                ':client_id' => $clientId,
                ':nid' => $nid,
                ':tel' => $tel,
                ':district' => $district,
                ':sector' => $sec,
                ':cell' => $cell,
                ':village' => $village,
                ':total' => $amount,
                ':paid' => $paid,
                ':reste' => $reste,
                ':pdate' => $pdate,
                ':period' => $period,
                ':date' => $date,
                ':user' => $userName,
            ]);
            $detteRowId = (int)$this->pdo->lastInsertId();

            // orders (debt record)
            $item = 'debts';
            $type = 'debts';
            $unityp = $reste;

            $c = $this->pdo->prepare("
                INSERT INTO orders (client_id, item, type, unityp, date, period)
                VALUES (:client_id, :item, :type, :unityp, :date, :period)
            ");
            $c->execute([
                ':client_id' => $clientId,
                ':item' => $item,
                ':type' => $type,
                ':unityp' => $unityp,
                ':date' => $date,
                ':period' => $period,
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            // receipts (mark it as debt row like your original: active=3, deleted=3)
            $b = $this->pdo->prepare("
                INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date, active, deleted)
                VALUES (:receipt_id, :client_id, :order_id, :receipt_date, 3, 3)
            ");
            $b->execute([
                ':receipt_id' => $receiptId,
                ':client_id' => $clientId,
                ':order_id' => $orderId,
                ':receipt_date' => $date,
            ]);

            $this->pdo->commit();

            return [
                'dette_id' => $detteRowId,
                'order_id' => $orderId,
                'reste' => $reste,
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}