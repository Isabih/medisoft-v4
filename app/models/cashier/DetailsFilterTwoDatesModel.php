<?php
// app/models/cashier/DetailsFilterTwoDatesModel.php

class DetailsFilterTwoDatesModel
{
  private $db;
  public function __construct($db)
  {
    $this->db = $db;
  }

  public function getItemCounts($start, $end)
  {

    $sql = "SELECT 
                    o.type,
                    CASE 
                        WHEN o.type = 'consommable' THEN c.name_consommable
                        WHEN o.type = 'med' THEN p.description
                        WHEN o.type = 'tm' THEN o.item
                        ELSE a.act
                    END AS item_name,
                    o.item AS item_id,
                    o.unityp,
                    COUNT(*) AS total_count,
                    SUM(o.quantity) AS total_quantity,
                    SUM(o.quantity * o.unityp) AS total_item

                FROM receipts r
                INNER JOIN orders o ON o.order_id = r.order_id
                LEFT JOIN acts a ON a.act_id = o.item
                LEFT JOIN consommables c ON c.id = o.item
                LEFT JOIN products p ON p.prod_id = o.item
                WHERE r.receipt_date BETWEEN :start AND :end
                  AND r.deleted = 0
                  AND o.deleted = 0
                  AND o.status = '1'
                GROUP BY o.type, item_name, item_id, o.unityp
                ORDER BY o.type, total_count DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ":start" => $start,
      ":end"   => $end
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate global totals
    $global_total_item = 0;
    $global_total_count = 0;

    foreach ($rows as $r) {
      $global_total_item += $r["total_item"];
      $global_total_count += $r["total_count"];
    }

    return [
      "rows" => $rows,
      "global_total" => $global_total_item,
      "total_count"  => $global_total_count
    ];
  }
}
