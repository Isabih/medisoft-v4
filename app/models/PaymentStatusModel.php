<?php

/**
 * PaymentStatusModel.php
 * PDO version – CORRECTED
 * Query logic preserved exactly as requested
 */

class PaymentStatusModel
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Get payment status by date
     */

                // WHERE EXISTS (
                // SELECT 1
                // FROM orders o
                // WHERE o.client_id = p.patient_id
                // AND DATE(o.date) = ?
                // AND o.deleted = 0
    public function getPaymentStatusByDate($date)
    {
        try {
            $query = "SELECT DISTINCT
            p.patient_id AS client_id,
            p.beneficiary,
            u.upid,

            p.insurance_id AS insurance_patient_id,
            i.id AS insurance_master_id,

            ip.categorie AS category,
            ip.percentage,

            t.service_id,
            ser.service,
            t.time AS token_time,

            /* Total services amount */
            COALESCE(
                (SELECT SUM(o.quantity * o.unityp)
                FROM orders o
                WHERE o.client_id = p.patient_id
                AND o.date = ?
                AND o.deleted = 0
                ), 0
            ) AS total_service_amount,

            /* Payment existence for same date */
            COALESCE(
                (SELECT COUNT(*)
                FROM receipts r
                WHERE r.client_id = p.patient_id
                AND r.receipt_date = ?
                AND r.deleted = 0
                AND r.active = 1
                ), 0
            ) AS total_paid_amount,

            /* Insurance covered amount */
            COALESCE(
                (SELECT SUM(o.quantity * o.unityp)
                FROM orders o
                WHERE o.client_id = p.patient_id
                AND o.date = ?
                AND o.deleted = 0
                AND o.insured = 1
                ), 0
            ) AS insurance_covered_amount,

            /* Previous debt */
            COALESCE(
                (SELECT SUM(d.total - d.paid)
                FROM dettes2 d
                WHERE d.client_id = p.patient_id
                AND d.date <= ?
                ), 0
            ) AS debt_balance

            FROM patients p
            LEFT JOIN upid_patients u 
                ON p.patient_id = u.patient_id

            LEFT JOIN insurance_patients ip 
                ON p.insurance_id = ip.id

            LEFT JOIN insurances i
                ON ip.insu_id = i.id

            LEFT JOIN clientts t 
                ON p.patient_id = t.client_id
                AND t.date = ?

            LEFT JOIN services ser 
                ON ser.id = t.service_id

            /* 8 Dec 2026 (speed): the dates are DATE columns, so col = ? is the same test as DATE(col) = ? and can
               use the indexes (the DATE() form scanned every patient: ~20 s). The LEFT JOIN on orders that stood here
               selected nothing and only multiplied the rows DISTINCT then removed again; its amounts are the
               subqueries above. Same rows, same values. */
            WHERE t.date = ?

            ORDER BY t.time DESC, p.beneficiary ASC;

            ";

            $stmt = $this->db->prepare($query);
            $stmt->execute([
                $date, // total_service_amount
                $date, // total_paid_amount
                $date, // insurance_covered_amount
                $date, // debt_balance
                $date, // t.date (join)
                $date  // t.date (where)
            ]);


            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $clients = [];

            foreach ($rows as $row) {

                $total_amount     = (float) $row['total_service_amount'];
                // $paid_amount = (int) $row['total_paid_amount']; // simply use COUNT

                $paid_amount      = (int)   $row['total_paid_amount'] > 0 ? $total_amount : 0;
                $insurance_amount = (float) $row['insurance_covered_amount'];
                $old_debt         = (float) $row['debt_balance'];

                /* Current day balance */
                $current_balance = $total_amount - $paid_amount - $insurance_amount;

                /* Final balance */
                $balance = $current_balance + $old_debt;

                /* Insurance category logic */
                $isCategoryInsurance = in_array((int)$row['insurance_master_id'], [1, 2, 3]);
                $categoryValue = $isCategoryInsurance
                    ? (int)$row['category']
                    : (int)$row['percentage'];

                /* Payment status */
                if ($isCategoryInsurance && in_array($categoryValue, [2, 3])) {
                    if ($balance <= 0 && $total_amount > 0) {
                        $payment_status = "Paid";
                    } elseif ($paid_amount > 0 || $insurance_amount > 0) {
                        $payment_status = "Partial";
                    } else {
                        $payment_status = "Not Paid";
                    }
                } else {
                    if ($balance <= 0 && ($paid_amount > 0 || $insurance_amount > 0)) {
                        $payment_status = "Paid";
                    } elseif ($paid_amount > 0 || $insurance_amount > 0) {
                        $payment_status = "Partial";
                    } else {
                        $payment_status = "Not Paid";
                    }
                }

                $clients[] = [
                    'client_id'        => $row['client_id'],
                    'beneficiary'      => $row['beneficiary'],
                    'upid'             => $row['upid'],
                    'service'          => $row['service'] ?? 'General',
                    'service_id'       => $row['service_id'],
                    'token_time'       => $row['token_time'],
                    'insurance_id'     => $row['insurance_master_id'],
                    'category'         => $categoryValue,
                    'total_amount'     => $total_amount,
                    'paid_amount'      => $paid_amount,
                    'insurance_amount' => $insurance_amount,
                    'old_debt'         => $old_debt,
                    'balance'          => $balance,
                    'payment_status'   => $payment_status
                ];
            }

            return $clients;
        } catch (Exception $e) {
            error_log("PaymentStatusModel Error: " . $e->getMessage());
            return [];
        }
    }
}
