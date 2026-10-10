<?php
// app/models/cashier/ReleveCaisseModel.php

class ReleveCaisseModel
{
  private $db;
  public function __construct($db)
  {
    $this->db = $db;
  }

  // Get itemized report for the given date range
  public function getItemReleve($start, $end)
  {
    $sql = "SELECT 
    pt.patient_id,
    pt.beneficiary,
    pt.family_name,
    pt.given_name,
    ins.insurance,
    r.receipt_id,
    r.receipt_date,
    o.type,
    CASE 
      WHEN o.type = 'consommable' THEN c.name_consommable
      WHEN o.type = 'med' THEN p.description
      WHEN o.type = 'tm' THEN o.item
      ELSE a.act
    END AS item_name,
    o.item AS item_id,
    SUM(o.quantity * o.unityp) AS total_item

    FROM receipts r
    INNER JOIN orders o ON o.order_id = r.order_id
    INNER JOIN patients pt ON pt.patient_id = r.client_id
    INNER JOIN insurance_patients ip ON ip.id = pt.insurance_id
    INNER JOIN insurances ins ON ins.id = ip.insu_id
    LEFT JOIN acts a ON a.act_id = o.item
    LEFT JOIN consommables c ON c.id = o.item
    LEFT JOIN products p ON p.prod_id = o.item
    WHERE r.receipt_date BETWEEN :start AND :end
      AND r.deleted = 0
      AND o.deleted = 0
      AND o.status = '1'
      AND o.unityp > 0
    GROUP BY o.type, item_name, item_id,
              pt.patient_id, pt.beneficiary, pt.family_name, pt.given_name,
              ins.insurance, r.receipt_id, r.receipt_date
    ORDER BY r.receipt_id DESC";


    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ":start" => $start,
      ":end"   => $end
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate global totals
    $global_total_item = 0;

    foreach ($rows as $r) {
      $global_total_item += $r["total_item"];
    }

    return [
      "rows" => $rows,
      "global_total" => $global_total_item
    ];
  }
}
