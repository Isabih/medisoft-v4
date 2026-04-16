<?php
// app/models/cashier/FilterTwoDatesModel.php

class FilterTwoDatesModel
{
  private PDO $db;

  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  /* -------------------------------------------------
       ORDERS BETWEEN TWO DATES (DETAILS)
    ------------------------------------------------- */
  public function getOrdersBetweenDates($start, $end)
  {
    $sql = "SELECT 
                o.date AS receipt_date,
                o.client_id,
                o.order_id,
                o.item AS item_id,
                o.quantity,
                o.unityp,
                o.type,
                o.insured,
                o.user,
                (o.quantity * o.unityp) AS total_item
            FROM orders o
            LEFT JOIN receipts r ON r.order_id = o.order_id
            WHERE o.date BETWEEN :start AND :end
            ORDER BY o.date ASC
        ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      'start' => $start,
      'end'   => $end
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /* -------------------------------------------------
       GLOBAL TOTAL (ORDERS)
    ------------------------------------------------- */
  public function getOrdersTotal($start, $end)
  {
    $sql = "SELECT COALESCE(SUM(o.quantity * o.unityp),0)
            FROM orders o
            INNER JOIN receipts r ON r.order_id = o.order_id
            WHERE o.date BETWEEN :start AND :end
        ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      'start' => $start,
      'end'   => $end
    ]);

    return (float)$stmt->fetchColumn();
  }

  /* -------------------------------------------------
       TOTAL DEBTS (FROM dettes TABLE)
    ------------------------------------------------- */
  public function getDebtTotal($start, $end)
  {
    $sql = "SELECT COALESCE(SUM(total),0)
            FROM dettes2
            WHERE date BETWEEN :start AND :end
        ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      'start' => $start,
      'end'   => $end
    ]);

    return (float)$stmt->fetchColumn();
  }

  /* -------------------------------------------------
       TOTAL REIMBURSEMENTS (FROM dettes TABLE)
    ------------------------------------------------- */
  public function getReimbursementTotal($start, $end)
  {
    $sql = "SELECT COALESCE(SUM(paid),0)
            FROM dettes2
            WHERE date BETWEEN :start AND :end
        ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      'start' => $start,
      'end'   => $end
    ]);

    return (float)$stmt->fetchColumn();
  }


}
