<?php

class ReceiptModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getReceiptsByDate($date, $limit, $page)
    {
        $page = max(1, (int)$page);
        $offset = ($page - 1) * $limit;

        /* Step 1: find start receipt */
        $stmt = $this->db->prepare("
        SELECT receipt_id
        FROM receipts
        WHERE receipt_date = :date
        AND active > 0
        ORDER BY receipt_id DESC
        LIMIT 1 OFFSET :offset
    ");

        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $start = $stmt->fetchColumn();

        if (!$start) {
            return [];
        }

        /* Step 2: get receipts list */
        $stmt = $this->db->prepare("
        SELECT DISTINCT receipt_id
        FROM receipts
        WHERE receipt_date = :date
        AND active > 0
        AND receipt_id <= :start
        ORDER BY receipt_id DESC
        LIMIT :limit
    ");

        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':start', $start);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $receipts = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $data = [];

        foreach ($receipts as $receipt_id) {

            $info = $this->getReceiptFullInfo($receipt_id);

            $data[] = $info;
        }

        return $data;
    }

    public function getReceiptFullInfo($receipt)
    {
        $stmt = $this->db->prepare("
        SELECT
            r.receipt_id,
            r.receipt_date,
            r.client_id,
            r.active,
            p.beneficiary,
            u.fullname AS user_fullname,
            i.insurance,

            o.type,
            o.item,
            o.quantity,
            o.unityp,
            o.insured,

            c.name_consommable,
            pr.description AS product_name,
            a.act AS act_name

        FROM receipts r
        JOIN orders o ON r.order_id = o.order_id
        LEFT JOIN patients p ON r.client_id = p.patient_id
        LEFT JOIN users u ON o.user = u.id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON i.id = ip.insu_id

        LEFT JOIN consommables c ON o.item = c.id
        LEFT JOIN products pr ON o.item = pr.prod_id
        LEFT JOIN acts a ON o.item = a.act_id

        WHERE r.receipt_id = :receipt
        AND o.insured = 0
        AND u.fullname IS NOT NULL
    ");

        $stmt->execute(['receipt' => $receipt]);

        $med = 0;
        $tm = 0;
        $consomable = 0;
        $act = 0;

        $items = "";

        $names = "";
        $client_id = "";
        $insurance = "";
        $date = "";
        $user = "";

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $type = $row['type'];
            $qty = $row['quantity'];
            $price = $row['unityp'];
            $line = $qty * $price;

            $insurance = $row['insurance'];
            $names = $row['beneficiary'];
            $client_id = $row['client_id'];
            $date = $row['receipt_date'];
            $user = $row['user_fullname'];

            /* =========================
           CONSOMMABLE
        ========================= */

            if ($type == 'consommable') {

                $name = $row['name_consommable'];

                if (!empty($name)) {
                    $items .= $name . " (" . $qty . "*" . $price . ") = " . $line . "<br>";
                    $consomable += $line;
                }
            }

            /* =========================
           MED
        ========================= */ elseif ($type == 'med') {

                $name = $row['product_name'];

                if (!empty($name)) {
                    $items .= $name . " (" . $qty . "*" . $price . ") = " . $line . "<br>";
                    $med += $line;
                }
            }

            /* =========================
           TM
        ========================= */ elseif ($type == 'TM') {

                if ($row['item'] == 'TM-MUSA')
                    $items .= $row['item'] . "(" . $qty . "*" . $price . ")=" . $line . "<br>";

                elseif ($insurance != 'MUSA')
                    $items .= "TM-" . $insurance . "(" . $qty . "*" . $price . ")=" . $line . "<br>";

                else
                    $items .= "TM-Ambulance(" . $qty . "*" . $price . ")=" . $line . "<br>";

                $tm += $line;
            }

            /* =========================
           ACTS
        ========================= */ elseif (
                $type == 'soins' ||
                $type == 'ambulance' ||
                $type == 'consultation' ||
                $type == 'laboratoire' ||
                $type == 'hospitalisation'
            ) {

                $excluded = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];

                if (!in_array($row['item'], $excluded)) {

                    $name = $row['act_name'];

                    if (!empty($name)) {
                        $items .= $name . " (" . $qty . "*" . $price . ")=" . $line . "<br>";
                        $act += $line;
                    }

                    $act += $line;
                }
            }
        }

        $total = $med + $tm + $consomable + $act;

        return [
            "receipt_id" => $receipt,
            "names" => $names,
            "patient_id" => $client_id,
            "insurance" => $insurance,
            "items" => $items,
            "total" => $total . " RWF",
            "receipt_date" => $date,
            "user_id" => $user
        ];
    }

    public function countReceiptsByDate($date)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT receipt_id)
            FROM receipts
            WHERE receipt_date = :date
            AND active > 0
        ");

        $stmt->execute(['date' => $date]);

        return $stmt->fetchColumn();
    }


    public function findByReceiptNumber($receipt)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM receipts
            WHERE receipt_id = ?
        ");

        $stmt->execute([$receipt]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getReceiptHeader($receipt)
    {
        $stmt = $this->db->prepare("
        SELECT r.receipt_id,
               r.receipt_date,
               p.patient_id,
               p.beneficiary
        FROM receipts r
        LEFT JOIN patients p ON r.client_id = p.patient_id
        WHERE r.receipt_id = ?
        LIMIT 1");

        $stmt->execute([$receipt]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getReceiptItems($receipt)
    {
        $stmt = $this->db->prepare("
        SELECT 
            o.item AS item_code,
            o.unityp,
            o.quantity,
            o.type,
            o.insured,
            co.name_consommable,
            pr.description,
            a.act,
            i.insurance AS insurance_name
        FROM orders o
        LEFT JOIN receipts r ON o.order_id = r.order_id
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON i.id = ip.insu_id
        LEFT JOIN consommables co ON co.id = o.item AND o.type='consommable'
        LEFT JOIN products pr ON pr.prod_id = o.item AND o.type='med'
        LEFT JOIN acts a ON a.act_id = o.item 
             AND o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation')
        WHERE r.receipt_id = ?
        AND o.deleted = 0");

        $stmt->execute([$receipt]);

        $items = [];
        $total = 0;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $desc = "";

            if ($row['type'] == 'consommable')
                $desc = $row['name_consommable'];

            elseif ($row['type'] == 'med')
                $desc = $row['description'];

            elseif ($row['type'] == 'TM')
                $desc = "TM";

            else
                $desc = $row['act'];

            $unit = $row['unityp'];
            $qty  = $row['quantity'];

            $line = $qty * $unit;

            $items[] = [
                "desc" => $desc,
                "qty" => $qty,
                "unit" => $unit,
                "total" => $line
            ];

            $total += $line;
        }

        return [
            "rows" => $items,
            "grand_total" => $total
        ];
    }
    public function getClientInfo($client_id)
    {
        $stmt = $this->db->prepare("
        SELECT 
            p.beneficiary,
            p.nida,
            p.tel,

            d.district,
            s.sector,
            c.cell,
            v.village,

            o.client_id

        FROM orders o
        LEFT JOIN receipts r ON o.order_id = r.order_id
        LEFT JOIN patients p ON o.client_id = p.patient_id

        LEFT JOIN districts_client d ON d.district_id = p.district
        LEFT JOIN sectors_client s ON s.sector_id = p.sector
        LEFT JOIN cells_client c ON c.cell_id = p.cellule
        LEFT JOIN villages v ON v.village_id = p.village

        WHERE o.client_id = ?
        ORDER BY r.receipt_date DESC
        LIMIT 1
    ");

        $stmt->execute([$client_id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function registerDebt($data)
    {
        $receipt   = (int)$data['receipt'];
        $client_id = (int)$data['client_id'];

        $nid       = $data['nid'];
        $tel       = $data['tel'];

        $district  = $data['district'];
        $sec       = $data['sec'];
        $cell      = $data['cell'];
        $village   = $data['village'];

        $amount    = (float)$data['amount'];
        $dispo     = (float)$data['dispo'];

        $reste     = $amount - $dispo;

        $pdate     = $data['pdate'];
        $date      = $data['date'];

        $user      = $data['user'];

        $period = date("F-Y", strtotime($date));

        try {

            $this->db->beginTransaction();

            /* INSERT INTO dettes2 */

            $stmt = $this->db->prepare("
            INSERT INTO dettes2
            (receipt_id, client_id, nid, tel, district, sector, cell, village,
             total, paid, reste, pdate, period, date, user)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");

            $stmt->execute([
                $receipt,
                $client_id,
                $nid,
                $tel,
                $district,
                $sec,
                $cell,
                $village,
                $amount,
                $dispo,
                $reste,
                $pdate,
                $period,
                $date,
                $user
            ]);

            /* INSERT debt order */

            $stmt = $this->db->prepare("
            INSERT INTO orders
            (client_id, item, type, unityp, status, date, period)
            VALUES (?, 'debts', 'debts', ?, 1, ?, ?)
        ");

            $stmt->execute([
                $client_id,
                $reste,
                $date,
                $period
            ]);

            $order_id = $this->db->lastInsertId();

            /* INSERT receipt for debt */

            $stmt = $this->db->prepare("
            INSERT INTO receipts
            (receipt_id, client_id, order_id, receipt_date, active, deleted)
            VALUES (?, ?, ?, ?, 3, 0)
        ");

            $stmt->execute([
                $receipt,
                $client_id,
                $order_id,
                $date
            ]);

            /* INSERT remboursement order */

            $stmt = $this->db->prepare("
            INSERT INTO orders
            (client_id, item, type, quantity, unityp, status, date, period)
            VALUES (?, 'remboursement-dette', 'Remboursement', 1, ?, 1, ?, ?)
        ");

            $stmt->execute([
                $client_id,
                $dispo,
                $date,
                $period
            ]);

            $remboursement_order = $this->db->lastInsertId();

            /* INSERT remboursement receipt */

            $stmt = $this->db->prepare("
            INSERT INTO receipts
            (receipt_id, client_id, order_id, receipt_date, active, deleted)
            VALUES (?, ?, ?, ?, 3, 0)
        ");

            $stmt->execute([
                $receipt,
                $client_id,
                $remboursement_order,
                $date
            ]);

            $this->db->commit();

            return [
                "success" => true,
                "message" => "Debt registered successfully"
            ];
        } catch (Exception $e) {

            $this->db->rollBack();

            return [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }
    }
    public function getReceiptForPrint($receipt)
    {

        $stmt = $this->db->prepare("
        SELECT
            r.receipt_id,
            r.receipt_date,
            r.client_id,
            o.type,
            o.item,
            o.quantity,
            o.unityp,
            o.insured,

            c.name_consommable,
            pr.description AS product_name,
            a.act AS act_name

        FROM receipts r
        JOIN orders o ON r.order_id=o.order_id

        LEFT JOIN consommables c ON o.item=c.id
        LEFT JOIN products pr ON o.item=pr.prod_id
        LEFT JOIN acts a ON o.item=a.act_id

        WHERE r.receipt_id=?
    ");

        $stmt->execute([$receipt]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function cancelReceipt($receipt, $reason)
    {
        $this->db->beginTransaction();

        try {

            /* Update receipt */

            $stmt = $this->db->prepare("
            UPDATE receipts
            SET deleted = 2,
                deleted_at = NOW(),
                active = 0,
                why = ?
            WHERE receipt_id = ?
        ");

            $stmt->execute([$reason, $receipt]);

            /* Get orders to insert recyclebin */

            $stmt = $this->db->prepare("
            SELECT o.client_id, o.item, o.quantity, o.unityp
            FROM orders o
            JOIN receipts r ON o.order_id = r.order_id
            WHERE r.receipt_id = ?
        ");

            $stmt->execute([$receipt]);

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $user = $_SESSION['name'];
            $date = date('Y-m-d');
            $period = date("F-Y");

            foreach ($rows as $row) {

                $amount = $row['quantity'] * $row['unityp'];

                $insert = $this->db->prepare("
                INSERT INTO recyclebin
                (client_id, item, type, quantity, unityp, period, date, status, insured, user, reason)
                VALUES (?, ?, 'Receipt', 1, ?, ?, ?, 0, 0, ?, ?)
            ");

                $insert->execute([
                    $row['client_id'],
                    'Receipt-#' . $receipt,
                    $amount,
                    $period,
                    $date,
                    $user,
                    $reason
                ]);
            }

            $this->db->commit();

            return true;
        } catch (Exception $e) {

            $this->db->rollBack();
            throw $e;
        }
    }
    // dettes functions
    public function getPatientsWithDebts()
    {
        $stmt = $this->db->prepare("
        SELECT d.dette_id, d.receipt_id, d.client_id, d.nid, d.tel, d.district, d.sector, d.cell, d.village, d.total, d.paid, d.reste,
            d.pdate, d.date, p.beneficiary 

        FROM dettes2 d
        JOIN patients p ON p.patient_id = d.client_id

        WHERE d.reste > 0
        ORDER BY d.date DESC
    ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // method to pay debt
    public function payDebt($data, $user)
    {
        $dette_id   = (int)$data['dette_id'];
        $reste      = (float)$data['reste'];
        $paid       = (float)$data['paid'];
        $receipt_id = (int)$data['receipt_id'];
        $client_id  = (int)$data['client_id'];
        $pay_amount = (float)$data['pay'];

        $date   = date('Y-m-d');
        $period = date('Y-m');

        $new_reste = $reste - $pay_amount;
        $new_paid  = $paid + $pay_amount;

        try {

            $this->db->beginTransaction();

            /* 1️⃣ Update dettes2 */

            $stmt = $this->db->prepare("
            UPDATE dettes2
            SET reste = ?, paid = ?
            WHERE dette_id = ?
        ");

            $stmt->execute([
                $new_reste,
                $new_paid,
                $dette_id
            ]);


            /* 2️⃣ Insert remboursement order */

            $stmt = $this->db->prepare("
            INSERT INTO orders
            (client_id, item, type, unityp, quantity, period, date, insured, user)
            VALUES (?, 'remboursement-dette', 'Remboursement', ?, 1, ?, ?, 0, ?)
        ");

            $stmt->execute([
                $client_id,
                $pay_amount,
                $period,
                $date,
                $user
            ]);

            $order_id = $this->db->lastInsertId();


            /* 3️⃣ Insert receipt (same receipt_id like old system) */

            $stmt = $this->db->prepare("
            INSERT INTO receipts
            (receipt_id, client_id, order_id, receipt_date, active)
            VALUES (?, ?, ?, ?, 1)
        ");

            $stmt->execute([
                $receipt_id,
                $client_id,
                $order_id,
                $date
            ]);

            $this->db->commit();

            return [
                "success" => true,
                "message" => "Remboursement registered successfully"
            ];
        } catch (Exception $e) {

            $this->db->rollBack();

            return [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }
    }
}
