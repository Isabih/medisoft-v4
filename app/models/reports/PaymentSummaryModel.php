<?php
// app/models/reports/PaymentSummaryModel.php

class PaymentSummaryModel
{
  private PDO $db;

  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  public function getSummary($start, $end, $type = null)
  {
    $typeFilter = $type ? "AND o.type = :type" : "";

    /* ==========================
           EXPECTED (ORDERS)
        ===========================*/
    $sqlOrders = "SELECT
                COUNT(DISTINCT o.client_id) AS total_clients,
                SUM(o.quantity * o.unityp) AS expected_amount
            FROM orders o
            WHERE o.date BETWEEN :start AND :end
              AND o.deleted = 0
              $typeFilter
        ";
    $stmt = $this->db->prepare($sqlOrders);
    $stmt->bindValue(':start', $start);
    $stmt->bindValue(':end', $end);
    if ($type) $stmt->bindValue(':type', $type);
    $stmt->execute();
    $orders = $stmt->fetch(PDO::FETCH_ASSOC);

    /* ==========================
           PAID (RECEIPTS)
        ===========================*/
    $sqlPaid = "SELECT
                COUNT(DISTINCT r.client_id) AS paid_clients,
                SUM(o.quantity * o.unityp) AS paid_amount
            FROM receipts r
            JOIN orders o ON o.order_id = r.order_id
            WHERE r.receipt_date BETWEEN :start AND :end
              AND r.deleted = 0
              AND o.deleted = 0
              $typeFilter
        ";
    $stmt = $this->db->prepare($sqlPaid);
    $stmt->bindValue(':start', $start);
    $stmt->bindValue(':end', $end);
    if ($type) $stmt->bindValue(':type', $type);
    $stmt->execute();
    $paid = $stmt->fetch(PDO::FETCH_ASSOC);

    /* ==========================
           DETTES
        ===========================*/
    $sqlDettes = "SELECT
                SUM(total) AS debt_total,
                SUM(paid) AS debt_paid,
                SUM(reste) AS debt_remaining
            FROM dettes2
            WHERE date BETWEEN :start AND :end
        ";
    $stmt = $this->db->prepare($sqlDettes);
    $stmt->bindValue(':start', $start);
    $stmt->bindValue(':end', $end);
    $stmt->execute();
    $dettes = $stmt->fetch(PDO::FETCH_ASSOC);

    return [
      'clients' => [
        'total' => (int)$orders['total_clients'],
        'paid' => (int)$paid['paid_clients'],
        'unpaid' => (int)$orders['total_clients'] - (int)$paid['paid_clients']
      ],
      'amounts' => [
        'expected' => (float)$orders['expected_amount'],
        'paid' => (float)$paid['paid_amount'],
        'unpaid' => (float)$orders['expected_amount'] - (float)$paid['paid_amount']
      ],
      'dettes' => [
        'total' => (float)$dettes['debt_total'],
        'paid' => (float)$dettes['debt_paid'],
        'remaining' => (float)$dettes['debt_remaining']
      ]
    ];
  }
}
