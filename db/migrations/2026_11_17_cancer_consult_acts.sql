-- Seed Cancer Screening consultation acts (facility tariff placeholders).
-- Safe to re-run: skips when act text already exists.
INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te, code, date, insured, rssb)
SELECT 525, 'consultation', 'Cancer screening consultation (cervical/breast)', 575.00, 591.00, 575.00, 575.00, 575.00, 'CAN-CONS', CURDATE(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM acts WHERE act = 'Cancer screening consultation (cervical/breast)' OR code = 'CAN-CONS');

INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te, code, date, insured, rssb)
SELECT 526, 'consultation', 'Cancer screening follow-up consultation', 431.00, 447.00, 431.00, 431.00, 431.00, 'CAN-FU', CURDATE(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM acts WHERE act = 'Cancer screening follow-up consultation' OR code = 'CAN-FU');

INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te, code, date, insured, rssb)
SELECT 527, 'laboratoire', 'HPV DNA test (oncology screening)', 0.00, 0.00, 0.00, 0.00, 0.00, 'CAN-HPV', CURDATE(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM acts WHERE code = 'CAN-HPV');

INSERT INTO acts (act_id, type, act, ta, tb, tc, td, te, code, date, insured, rssb)
SELECT 528, 'soins', 'Breast ultrasound (oncology screening)', 0.00, 0.00, 0.00, 0.00, 0.00, 'CAN-BUS', CURDATE(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM acts WHERE code = 'CAN-BUS');
