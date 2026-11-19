-- 0008 Emergency / next-of-kin contact captured at NCD registration.
-- Added to the patients table because it belongs to patient identity, not a visit.
ALTER TABLE patients
  ADD COLUMN emergency_contact_name     VARCHAR(160) NULL AFTER address_line,
  ADD COLUMN emergency_contact_phone    VARCHAR(40)  NULL AFTER emergency_contact_name,
  ADD COLUMN emergency_contact_relation VARCHAR(80)  NULL AFTER emergency_contact_phone;
