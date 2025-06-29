

SELECT o.client_id, o.order_id, o.item, r.receipt_id
FROM orders o
LEFT JOIN receipts r ON r.order_id = o.order_id
WHERE o.client_id IN (
    SELECT client_id
    FROM orders
    WHERE item = 'TM-MUSA'
    GROUP BY client_id
    HAVING COUNT(*) >= 2
)
AND o.item = 'TM-MUSA';
