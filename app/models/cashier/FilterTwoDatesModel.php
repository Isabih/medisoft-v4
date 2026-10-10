<?php
// app/api/cashier/FilterTwoDatesModel.php

class FilterTwoDatesModel
{
  private $db;

  public function __construct($db)
  {
    $this->db = $db;
  }

  // Fetch item details + totals per client + global total
  public function getPaidTotalsByDateRange($startDate, $endDate)
  {
    $sql = "SELECT 
    r.receipt_date,
    r.client_id,
    o.order_id,
    o.item AS item_id,

    CASE
      WHEN o.type = 'consommable' THEN c.name_consommable
      WHEN o.type = 'med' THEN pr.description
      WHEN o.type = 'debts' THEN o.item
      WHEN o.type = 'Remboursement' THEN o.item
      WHEN o.type ='TM' THEN o.item
      ELSE a.act
    END AS item_name,

    o.quantity,
    o.unityp,
    o.type,
    o.insured,
    o.user,
    (o.quantity * o.unityp) AS total_item

    -- FROM receipts r
    -- INNER JOIN orders o ON o.order_id = r.order_id
    FROM orders o
    INNER JOIN receipts r ON r.order_id = o.order_id

    LEFT JOIN acts a ON a.act_id = o.item
    LEFT JOIN consommables c ON c.id = o.item
    LEFT JOIN products pr ON pr.prod_id = o.item

    WHERE r.receipt_date BETWEEN :start AND :end
      AND r.deleted = 0
      AND o.deleted = 0
      AND o.status = '1'

    ORDER BY r.receipt_date, r.client_id, o.order_id;
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':start' => $startDate,
      ':end'   => $endDate
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate global total
    $global = 0;
    foreach ($rows as $row) {
      $global += $row['total_item'];
    }

    return [
      "rows" => $rows,
      "global_total" => $global
    ];
  }
}
