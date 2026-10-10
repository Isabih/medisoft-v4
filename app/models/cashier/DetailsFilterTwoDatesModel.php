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
        ins.insurance AS insurance_name,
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

        -- 🔑 Amount paid by patient
        SUM(
          CASE
            -- MUSA pays ONLY uninsured items
            WHEN ins.insurance = 'MUSA' AND o.insured = 0
              THEN o.quantity * o.unityp

            -- PRIVE & others pay full uninsured items
            WHEN ins.insurance <> 'MUSA' AND o.insured = 0
              THEN o.quantity * o.unityp

            -- PRIVE & others pay percentage on insured items
            WHEN ins.insurance <> 'MUSA' AND o.insured = 1
              THEN (o.quantity * o.unityp * ip.percentage / 100)

            ELSE 0
          END
        ) AS total_item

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

        -- 🚫 Exclude insured items for MUSA
        AND NOT (ins.insurance = 'MUSA' AND o.insured = 1)

      GROUP BY 
        ins.insurance,
        o.type,
        item_name,
        item_id,
        o.unityp

      ORDER BY 
        ins.insurance,
        o.type,
        total_count DESC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':start' => $start,
      ':end'   => $end
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Global totals
    $global_total = 0;
    $total_count = 0;

    foreach ($rows as $r) {
      $global_total += $r['total_item'];
      $total_count  += $r['total_count'];
    }

    return [
      'rows' => $rows,
      'global_total' => $global_total,
      'total_count' => $total_count
    ];
  }
}
