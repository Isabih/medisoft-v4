
<!-- orders -->
DELETE o
FROM orders o
JOIN (
    SELECT 
        o1.order_id,
        ROW_NUMBER() OVER (
            PARTITION BY o1.client_id 
            ORDER BY r1.receipt_date DESC
        ) AS rn
    FROM orders o1
    LEFT JOIN receipts r1 ON r1.order_id = o1.order_id
    WHERE o1.item = 'TM-MUSA'
      AND EXISTS (
          SELECT 1
          FROM orders o2
          LEFT JOIN receipts r2 ON r2.order_id = o2.order_id
          WHERE o2.client_id = o1.client_id
            AND o2.item = 'TM-MUSA'
            AND r2.receipt_date = r1.receipt_date
          GROUP BY o2.client_id, r2.receipt_date
          HAVING COUNT(*) >= 2
      )
) ranked
ON o.order_id = ranked.order_id
WHERE ranked.rn > 1;

<!-- receipts  -->
 DELETE r
FROM receipts r
JOIN (
    SELECT 
        r1.receipt_id,
        ROW_NUMBER() OVER (
            PARTITION BY o1.client_id 
            ORDER BY r1.receipt_date DESC
        ) AS rn
    FROM orders o1
    LEFT JOIN receipts r1 ON r1.order_id = o1.order_id
    WHERE o1.item = 'TM-MUSA'
      AND EXISTS (
          SELECT 1
          FROM orders o2
          LEFT JOIN receipts r2 ON r2.order_id = o2.order_id
          WHERE o2.client_id = o1.client_id
            AND o2.item = 'TM-MUSA'
            AND r2.receipt_date = r1.receipt_date
          GROUP BY o2.client_id, r2.receipt_date
          HAVING COUNT(*) >= 2
      )
) ranked
ON r.receipt_id = ranked.receipt_id
WHERE ranked.rn > 1 AND ranked.receipt_id IS NOT NULL;
