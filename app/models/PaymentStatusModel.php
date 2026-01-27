<?php

/**
 * PaymentStatusModel.php
 * PDO version – FIXED
 * Includes Category 2 & 3 patients with insured services
 * Ensures payment status consistency across all modules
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
  public function getPaymentStatusByDate($date)
  {
    try {
      $query = "SELECT DISTINCT
                p.patient_id AS client_id,
                p.beneficiary,
                u.upid,
                p.insurance_id,

                ip.category,
                ip.percentage,

                t.service_id,
                ser.service,
                t.token_start,

                COALESCE(
                    (SELECT SUM(o.quantity * o.unityp)
                     FROM orders o
                     WHERE o.client_id = p.patient_id
                       AND DATE(o.date) = ?
                       AND o.deleted = 0
                    ), 0
                ) AS total_service_amount,

                COALESCE(
                    (SELECT SUM(r.paid)
                     FROM receipts r
                     WHERE r.client_id = p.patient_id
                       AND DATE(r.date) = ?
                       AND r.deleted = 0
                       AND r.active = 1
                    ), 0
                ) AS total_paid_amount,

                COALESCE(
                    (SELECT SUM(o.quantity * o.unityp)
                     FROM orders o
                     WHERE o.client_id = p.patient_id
                       AND DATE(o.date) = ?
                       AND o.deleted = 0
                       AND o.insured = 1
                    ), 0
                ) AS insurance_covered_amount,

                COALESCE(
                    (SELECT SUM(d.amount - d.paid)
                     FROM dettes2 d
                     WHERE d.client_id = p.patient_id
                       AND DATE(d.date) <= ?
                    ), 0
                ) AS debt_balance

            FROM patients p
            LEFT JOIN upid_patients u ON p.patient_id = u.patient_id

            /* DO NOT CHANGE – as requested */
            LEFT JOIN insurance_patients ip ON ip.patient_id = p.patient_id

            LEFT JOIN clientts t 
                ON p.patient_id = t.client_id 
               AND DATE(t.token_start) = ?

            LEFT JOIN services ser ON t.service_id = ser.service_id

            WHERE EXISTS (
                SELECT 1 FROM orders o
                WHERE o.client_id = p.patient_id
                  AND DATE(o.date) = ?
                  AND o.deleted = 0
            )

            ORDER BY t.token_start DESC, p.beneficiary ASC
        ";

      $stmt = $this->db->prepare($query);
      $stmt->execute([
        $date, // total_service_amount
        $date, // total_paid_amount
        $date, // insurance_covered_amount
        $date, // debt_balance
        $date, // token_start
        $date  // EXISTS orders
      ]);

      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      $clients = [];

      foreach ($rows as $row) {

        $total_amount     = (float) $row['total_service_amount'];
        $paid_amount      = (float) $row['total_paid_amount'];
        $insurance_amount = (float) $row['insurance_covered_amount'];
        $old_debt         = (float) $row['debt_balance'];

        // Current day balance (clean)
        $current_balance = $total_amount - $paid_amount - $insurance_amount;

        // Final balance including previous debt
        $balance = $current_balance + $old_debt;

        /**
         * Determine category logic
         * insurance_id IN (1,2,3) → category
         * else → percentage-based
         */
        $isCategoryInsurance = in_array((int)$row['insurance_id'], [1, 2, 3]);
        $categoryValue = $isCategoryInsurance
          ? (int)$row['category']
          : (int)$row['percentage'];

        /**
         * Payment status logic
         */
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
          'token_start'      => $row['token_start'],
          'insurance_id'     => $row['insurance_id'],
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


  /**
   * Get client payment details
   */
  public function getClientPaymentDetails($client_id, $date = null)
  {
    try {
      $date_condition = $date ? "AND DATE(o.date) = ?" : "";

      $query = "SELECT
                    p.patient_id AS client_id,
                    p.beneficiary,
                    u.upid,
                    CASE
                        WHEN p.insurance_id IN (1, 2, 3) THEN ip.category
                        ELSE ip.percentage
                    END AS category,
                    i.insurance AS insurance_name,

                    o.item,
                    o.type,
                    o.quantity,
                    o.unityp,
                    o.insured,
                    (o.quantity * o.unityp) AS item_total,

                    CASE
                        WHEN o.insured = 1 THEN (o.quantity * o.unityp)
                        ELSE 0
                    END AS insurance_covered,

                    o.date AS service_date

                FROM orders o
                JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id

                WHERE o.client_id = ?
                AND o.deleted = 0
                $date_condition

                ORDER BY o.date DESC
            ";

      $stmt = $this->db->prepare($query);
      $date ? $stmt->execute([$client_id, $date]) : $stmt->execute([$client_id]);

      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

      $details = [
        'services' => [],
        'total_amount' => 0,
        'insurance_covered' => 0,
        'client_info' => null
      ];

      foreach ($rows as $row) {
        if (!$details['client_info']) {
          $details['client_info'] = [
            'client_id' => $row['client_id'],
            'beneficiary' => $row['beneficiary'],
            'upid' => $row['upid'],
            'category' => $row['category'],
            'insurance_name' => $row['insurance_name']
          ];
        }

        $details['services'][] = $row;
        $details['total_amount'] += (float)$row['item_total'];
        $details['insurance_covered'] += (float)$row['insurance_covered'];
      }

      return $details;
    } catch (Exception $e) {
      error_log("getClientPaymentDetails Error: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Verify payment consistency
   */
  public function verifyPaymentConsistency($date)
  {
    $clients = $this->getPaymentStatusByDate($date);

    $report = [
      'total_checked' => count($clients),
      'paid_count' => 0,
      'not_paid_count' => 0,
      'partial_count' => 0,
      'issues' => []
    ];

    foreach ($clients as $client) {
      if ($client['payment_status'] === 'Paid') $report['paid_count']++;
      if ($client['payment_status'] === 'Not Paid') $report['not_paid_count']++;
      if ($client['payment_status'] === 'Partial') $report['partial_count']++;

      if ($client['balance'] < 0) {
        $report['issues'][] = [
          'client_id' => $client['client_id'],
          'issue' => 'Negative balance'
        ];
      }
    }

    return $report;
  }
}
