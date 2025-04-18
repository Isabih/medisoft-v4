
UPDATE encounter_patients SET rhie_status = 2;
UPDATE encounter_main SET rhie_status = 2;
UPDATE evaluations_old SET rhie_status = 0;
UPDATE orders SET rhie_status = 0;
UPDATE lab_results SET rhie_status = 0;
UPDATE diag_client SET rhie_status = 0;

UPDATE orders SET rhie_status = 0;
UPDATE encounters SET rhie_status = 2;
