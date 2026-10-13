-- Maternity: the Delivery tab saves "Date and time of placenta delivery" into
-- maternity.placenta_delivery_time (datetime-local input, save_field_maternity.php allows
-- it) and the WHO Labour Care Guide reads it — but the column does not exist at zaza_445
-- (the guide fatals "Invalid column name: placenta_delivery_time"). Run after a backup.
ALTER TABLE maternity ADD COLUMN placenta_delivery_time DATETIME NULL AFTER placenta_delivery;
