-- GBV insurance for reception registration (app/views/forms/registration.php).
-- GBV covers every insured line in full: its single insurance_patients row has
-- percentage = 0, the PATIENT's share of insured orders (orders.insured = 1) used as
-- `cat` by app/api/make_tot_invoice.php and app/api/make_receipt.php. Not-insured
-- orders stay fully patient-paid.
-- Id 20 is what the legacy form (app/views/js/register_patient.js) expects for GBV;
-- it is used only when free, otherwise the next AUTO_INCREMENT id is taken.
-- Safe to run multiple times (matches on the insurance name / insu_id).

INSERT INTO insurances (id, insurance)
SELECT 20, 'GBV' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM insurances WHERE insurance = 'GBV')
  AND NOT EXISTS (SELECT 1 FROM insurances WHERE id = 20);

INSERT INTO insurances (insurance)
SELECT 'GBV' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM insurances WHERE insurance = 'GBV');

INSERT INTO insurance_patients (categorie, percentage, insu_id)
SELECT 0, 0, i.id FROM insurances i
WHERE i.insurance = 'GBV'
  AND NOT EXISTS (SELECT 1 FROM insurance_patients ip WHERE ip.insu_id = i.id AND ip.percentage = 0)
ORDER BY i.id
LIMIT 1;
