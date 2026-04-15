-- 1.


DELETE FROM clientts;
ALTER TABLE clientts AUTO_INCREMENT = 1;

DELETE FROM diag_client;
ALTER TABLE diag_client AUTO_INCREMENT = 1;

DELETE FROM diag_client_s;
ALTER TABLE diag_client_s AUTO_INCREMENT = 1;

DELETE FROM encounter_patients;
ALTER TABLE encounter_patients AUTO_INCREMENT = 1;

DELETE FROM encounter_main;
ALTER TABLE encounter_main AUTO_INCREMENT = 1;

DELETE FROM evaluations;
ALTER TABLE evaluations AUTO_INCREMENT = 1;

DELETE FROM evaluations_old;
ALTER TABLE evaluations_old AUTO_INCREMENT = 1;

DELETE FROM evaluations_red;
ALTER TABLE evaluations_red AUTO_INCREMENT = 1;

DELETE FROM evaluations_yellow;
ALTER TABLE evaluations_yellow AUTO_INCREMENT = 1;

DELETE FROM hospitals;
ALTER TABLE hospitals AUTO_INCREMENT = 1;

DELETE FROM lab_results;
ALTER TABLE lab_results AUTO_INCREMENT = 1;

DELETE FROM ncds;
ALTER TABLE ncds AUTO_INCREMENT = 1;
 
DELETE FROM orders;
ALTER TABLE orders AUTO_INCREMENT = 1;

DELETE FROM patients;
ALTER TABLE patients AUTO_INCREMENT = 1;
 
DELETE FROM posologies;
ALTER TABLE posologies AUTO_INCREMENT = 1;
 
DELETE FROM receipts;
ALTER TABLE receipts AUTO_INCREMENT = 1;

DELETE FROM recyclebin;
ALTER TABLE recyclebin AUTO_INCREMENT = 1;

DELETE FROM upid_patients;
ALTER TABLE upid_patients AUTO_INCREMENT = 1;

DELETE FROM eligible_families;
ALTER TABLE eligible_families AUTO_INCREMENT = 1;

DELETE FROM users WHERE username != 'admin';


DELETE FROM anc_consultation;
ALTER TABLE anc_consultation AUTO_INCREMENT = 1;

DELETE FROM anc_current_pregnancy;
ALTER TABLE anc_current_pregnancy AUTO_INCREMENT = 1;

DELETE FROM anc_obstetrical_history;
ALTER TABLE anc_obstetrical_history AUTO_INCREMENT = 1;


DELETE FROM anc_previous_pregnancy;
ALTER TABLE anc_previous_pregnancy AUTO_INCREMENT = 1;

DELETE FROM anc_followup;
ALTER TABLE anc_followup AUTO_INCREMENT = 1;

DELETE FROM anc_lab_panel;
ALTER TABLE anc_lab_panel AUTO_INCREMENT = 1;

DELETE FROM anc_prevention_education;
ALTER TABLE anc_prevention_education AUTO_INCREMENT = 1;

DELETE FROM anc_ultrasound;
ALTER TABLE anc_ultrasound AUTO_INCREMENT = 1;

DELETE FROM anc_vaccinations;
ALTER TABLE anc_vaccinations AUTO_INCREMENT = 1;

DELETE FROM anc_patient_details;
ALTER TABLE anc_patient_details AUTO_INCREMENT = 1;