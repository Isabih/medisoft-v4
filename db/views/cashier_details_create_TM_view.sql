
DROP VIEW IF EXISTS cashier_details_create_TM_view;

CREATE VIEW cashier_details_create_TM_view AS
SELECT
  r.receipt_id,
  r.receipt_date,
    o.date AS tm_date,
    o.client_id,
    CONCAT('TM-', i.insurance) AS item,
    'TM' AS type,
    1 AS quantity,
    ROUND(SUM(o.quantity * o.unityp * (ip.percentage / 100)), 0) AS unityp,
    p.insurance_id,
    i.insurance,
    ip.percentage
FROM orders o
JOIN receipts r ON r.order_id = o.order_id
JOIN patients p ON p.patient_id = o.client_id
JOIN insurance_patients ip ON ip.id = p.insurance_id
JOIN insurances i ON i.id = ip.insu_id
WHERE o.deleted = 0
  AND o.type != 'TM'
  AND o.insured = 1
  AND i.insurance NOT IN ('MUSA', 'PRIVE') -- TM required
  AND NOT EXISTS (
      SELECT 1
      FROM orders tm
      WHERE tm.client_id = o.client_id
        AND tm.date = o.date
        AND tm.type = 'TM'
        AND tm.deleted = 0
  )
GROUP BY o.date, o.client_id, i.insurance, p.insurance_id, ip.percentage, r.receipt_id,r.receipt_date;
