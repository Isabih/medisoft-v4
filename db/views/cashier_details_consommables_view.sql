DROP VIEW IF EXISTS cashier_details_consommables_view;

CREATE VIEW cashier_details_consommables_view AS
SELECT
    r.receipt_id,
    r.receipt_date,
    r.client_id,
    o.order_id,
    o.item,
    o.type AS order_type,
    o.quantity,
    o.unityp,
    o.status,
    o.date AS order_date,
    o.insured AS order_insured,
    p.patient_id,
    p.insurance_id,
    ip.categorie,
    ip.percentage,
    i.insurance,
    c.name_consommable,
    c.full_desc AS consommable_description,
    c.insured AS consommable_insured
FROM receipts r
JOIN orders o ON o.order_id = r.order_id
LEFT JOIN patients p ON p.patient_id = o.client_id
LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
LEFT JOIN insurances i ON i.id = ip.insu_id 
LEFT JOIN consommables c ON c.id = o.item
WHERE r.deleted = 0
  AND o.deleted = 0
  AND o.type = 'consommable'
  AND o.unityp > 0
  AND (
      o.insured = 0
      OR i.insurance = 'PRIVE'
  );
