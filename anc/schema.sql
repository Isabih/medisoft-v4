-- ANC / CPN schema
-- paste of tables provided by user (edited only for consistency where needed)

CREATE TABLE IF NOT EXISTS anc_patient_details (
  anc_patient_details_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  upid VARCHAR(50),
  religion VARCHAR(50),
  marital_status ENUM('Single','Married','Separated','Divorced','Cohabitant') DEFAULT NULL,
  blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  phone_number VARCHAR(30),
  accompanied_by_partner TINYINT(1) NOT NULL DEFAULT 0,
  partner_name VARCHAR(150),
  visit_date DATE NOT NULL,
  invoiced TINYINT(1) NOT NULL DEFAULT 0,
  gravida INT NOT NULL,
  abortions INT NOT NULL DEFAULT 0,
age_of_last_born INT
    term_deliveries INT ,
    alive_children INT  ,
    premature_deliveries INT  ,
    parity_with_alive_births INT  ,
    months_since_last_born INT ,
    pregnancy_weeks INT ,
  lmp_date DATE NOT NULL,
  edd_date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
  CONSTRAINT fk_anc_patient_details_patient
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS anc_consultation (
  anc_consultation_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  practitioner_name VARCHAR(150),
  catchment_area VARCHAR(150) NOT NULL,
  visit_date DATE NOT NULL,
  is_risky TINYINT(1) DEFAULT NULL,
  comment TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
);
-- Simple, fully compatible version
CREATE INDEX idx_anc_consultation_patient_date ON anc_consultation(patient_id, visit_date);

CREATE TABLE IF NOT EXISTS anc_general_info (
  anc_general_info_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  surgical_cervical_trauma ENUM('Yes','No') NOT NULL,
  kidney_history ENUM('Yes','No') NOT NULL,
  taking_medicines ENUM('Yes','No') NOT NULL,
  specify_medicines TEXT,
  diabetes_history ENUM('Yes','No') NOT NULL,
  diabetes_medication ENUM('Yes','No'),
  diabetes_medication_specify TEXT,
  lung_disease_history ENUM('Yes','No') NOT NULL,
  medical_allergies ENUM('Yes','No') NOT NULL,
  allergy_spec TEXT,
  hypertension_history ENUM('Yes','No') NOT NULL,
  hypertension_medication ENUM('Yes','No'),
  hypertension_medication_specify TEXT,
  alcohol_use ENUM('Yes','No') NOT NULL,
  mental_illness ENUM('Yes','No') NOT NULL,
  tobacco_use ENUM('Yes','No') NOT NULL,
  hiv_test ENUM('Negative','Positive','Unknown') NOT NULL,
  heart_disease_history ENUM('Yes','No') NOT NULL,
  heart_disease_type TEXT,
  heart_disease_med_specify TEXT,
  torch_screening SET('Yes','No') NULL,
  sti_screening ENUM('Negative','Positive','Not Done','Not Applicable') NOT NULL,
  is_risky TINYINT(1) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_previous_pregnancy (
  anc_previous_pregnancy_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  premature_delivery ENUM('Yes','No') NOT NULL,
  macrosomia ENUM('Yes','No') NOT NULL,
  congenital_malformation ENUM('Yes','No') NOT NULL,
  hypertension_disorders ENUM('Yes','No') NOT NULL,
  hypertension_specific TEXT,
  previous_cs ENUM('Yes','No') NOT NULL,
  previous_cs_date DATE NULL,
  multiple_pregnancy ENUM('Yes','No') NOT NULL,
  ante_post_bleeding ENUM('Yes','No') NOT NULL,
  stillbirth_or_neonatal_death ENUM('Yes','No') NOT NULL,
  fp_before_pregnancy ENUM('Yes','No') NOT NULL,
  fp_method VARCHAR(120),
  recurrent_pregnancy_loss ENUM('Yes','No') NOT NULL,
  lt_25kg_term ENUM('Yes','No') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_obstetrical_history (
  anc_obstetrical_history_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  pregnancy_number INT NOT NULL,
  ante_post_bleeding ENUM('Yes','No') NOT NULL,
  gest_age_at_birth ENUM('Preterm','Term','Post Term','Abortion') NOT NULL,
  outcome ENUM('Stillbirth','Alive birth','N/A') NOT NULL,
  hypertension_disorders ENUM('Yes','No') NOT NULL,
  birth_weight_kg DECIMAL(5,2),
  fetuses_count INT,
  child_alive_now ENUM('Yes','No') NOT NULL,
  delivery_mode ENUM('C/S','SVD','N/A','AVD') NOT NULL,
  child_death_time_months INT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_current_pregnancy (
  anc_current_pregnancy_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  age_risk ENUM('Yes','No') NOT NULL,
  vaginal_bleeding ENUM('Yes','No') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_lab_orders (
  anc_lab_order_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  who ENUM('Woman','Partner') NOT NULL,
  lab_test_code VARCHAR(80) NOT NULL,
  lab_test_name VARCHAR(150),
  clinical_info TEXT,
  request_reason ENUM('Diagnostic','Urgent','Control','Check Up') NOT NULL,
  is_billable TINYINT(1) NOT NULL DEFAULT 0,
  non_insured_consumables TEXT,
  test_requested TINYINT(1) NOT NULL DEFAULT 0,
  invoiced TINYINT(1) NOT NULL DEFAULT 0,
  requested_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id),
  INDEX (who)
);

CREATE TABLE IF NOT EXISTS anc_rapid_tests (
  anc_rapid_test_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  who ENUM('Woman','Partner') NOT NULL,
  rapid_test_code VARCHAR(80) NOT NULL,
  rapid_test_name VARCHAR(150),
  result_value VARCHAR(120),
  result_select VARCHAR(120),
  result_type VARCHAR(120),
  item_code VARCHAR(80),
  item VARCHAR(150),
  performed_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id),
  INDEX (who)
);

CREATE TABLE IF NOT EXISTS anc_final_diagnosis (
  anc_final_diagnosis_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  department VARCHAR(150),
  treatment_action TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_med_admin (
  anc_med_admin_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  drug_presentation VARCHAR(150) NOT NULL,
  route VARCHAR(80) NOT NULL,
  drug_name VARCHAR(150),
  practitioner_name VARCHAR(150) NOT NULL,
  administered_at DATETIME NOT NULL,
  end_at DATETIME NULL,
  dosage VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_consumables (
  anc_consumable_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  who ENUM('Woman','Partner') NOT NULL,
  item_code VARCHAR(80) NOT NULL,
  stock_qty INT,
  name_desc VARCHAR(200),
  qty INT NOT NULL,
  uom VARCHAR(30) NOT NULL,
  inv_date DATE NOT NULL,
  invoiced TINYINT(1) NOT NULL DEFAULT 0,
  dispensed TINYINT(1) NOT NULL DEFAULT 0,
  comment TEXT,
  patient_code VARCHAR(50),
  company VARCHAR(120),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id),
  INDEX (who)
);

CREATE TABLE IF NOT EXISTS anc_followup (
  anc_followup_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  visit_type ENUM('Routine ANC Checkup (Standard)','Visit Due to Health Concern (Non-standard)','Continuing Care Visit (Non-standard)') NOT NULL,
  health_concern_details TEXT,
  visit_label ENUM('First Visit','Second Visit','Third Visit','Fourth Visit','Fifth Visit','Sixth Visit','Seventh Visit','Eighth Visit'),
  followup_date DATE NOT NULL,
  rendezvous DATETIME NOT NULL,
  practitioner VARCHAR(150),
  practitioner_name VARCHAR(150),
  consultation_type VARCHAR(120),
  is_risky ENUM('Yes','No') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_ultrasound (
  anc_ultrasound_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  lmp DATE,
  edd DATE,
  pregnancy_weeks VARCHAR(40),
  ultrasound ENUM('Yes','No') NOT NULL,
  ultrasound_results TEXT,
  preg_location ENUM('Intrauterine','Ectopic','Not Visualized'),
  fhr_present ENUM('Yes','No'),
  fhr_value VARCHAR(40),
  fetuses_count INT,
  fetal_presentation ENUM('Cephalic','Breech','Transverse','Oblique'),
  placental_location ENUM('Fundal','Anterior','Posterior','Low-lying','Placenta previa'),
  estimated_fetal_weight VARCHAR(40),
  crown_rump_length VARCHAR(40),
  afi_cm DECIMAL(5,2),
  est_gest_age VARCHAR(40),
  ultrasound_edd DATE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_vitals (
  anc_vitals_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  temperature DECIMAL(4,1) NOT NULL,
  height_cm DECIMAL(5,1) NOT NULL,
  weight_kg DECIMAL(5,1) NOT NULL,
  bmi DECIMAL(4,1) NOT NULL,
  bmi_status VARCHAR(40),
  muac_cm DECIMAL(4,1) NOT NULL,
  rr INT NOT NULL,
  hr INT NOT NULL,
  bp VARCHAR(20) NOT NULL,
  bp_status VARCHAR(40),
  fundal_height_cm DECIMAL(4,1) NOT NULL,
  fetal_presentation VARCHAR(40) NOT NULL,
  fetal_heartbeat_bpm INT NOT NULL,
  fetal_movement VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_lab_panel (
  anc_lab_panel_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  glucosuria VARCHAR(40),
  albuminuria VARCHAR(40),
  hiv_mother VARCHAR(40),
  rpr_mother VARCHAR(40),
  hepatitis_b VARCHAR(40),
  rbc VARCHAR(40),
  ecbu VARCHAR(40),
  gs_rhesus VARCHAR(40),
  hemoglobin VARCHAR(40),
  malaria VARCHAR(40),
  hiv_father VARCHAR(40),
  rpr_father VARCHAR(40),
  hepatitis_c VARCHAR(40),
  wbc VARCHAR(40),
  glycemia VARCHAR(40),
  platelets VARCHAR(40),
  additional_info TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_prevention_education (
  anc_prevention_education_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NOT NULL,
  iron_folic ENUM('Yes','No') NOT NULL,
  mebendazole ENUM('Yes','No') NOT NULL,
  uti_treatment ENUM('Yes','No') NOT NULL,
  mms ENUM('Yes','No') NOT NULL,
  calcium ENUM('Yes','No') NOT NULL,
  mosquito_net ENUM('Yes','No') NOT NULL,
  visit_completed TINYINT(1) NOT NULL DEFAULT 0,
  edu_family_planning TINYINT(1) DEFAULT 0,
  edu_ppfp TINYINT(1) DEFAULT 0,
  edu_malaria_prevention TINYINT(1) DEFAULT 0,
  edu_hiv_prevention TINYINT(1) DEFAULT 0,
  edu_nutrition TINYINT(1) DEFAULT 0,
  edu_birth_preparedness TINYINT(1) DEFAULT 0,
  edu_anc_calendar TINYINT(1) DEFAULT 0,
  edu_preg_complications TINYINT(1) DEFAULT 0,
  edu_danger_signs TINYINT(1) DEFAULT 0,
  edu_mental_health TINYINT(1) DEFAULT 0,
  edu_avoid_violence TINYINT(1) DEFAULT 0,
  edu_avoid_tobacco_alcohol_meds TINYINT(1) DEFAULT 0,
  edu_caffeine TINYINT(1) DEFAULT 0,
  edu_hygiene TINYINT(1) DEFAULT 0,
  vital_signs_fetched TINYINT(1) DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_vaccinations (
  anc_vaccination_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  consultation_id INT NULL,
  taken_on DATE NOT NULL,
  vaccine VARCHAR(120) NOT NULL,
  dosage ENUM('TD1','TD2','TD3','TD4','TD5','Full completed') NOT NULL,
  patient_code VARCHAR(50),
  practitioner VARCHAR(150),
  practitioner_name VARCHAR(150),
  dispensed TINYINT(1) DEFAULT 0,
  invoiced TINYINT(1) DEFAULT 0,
  company VARCHAR(120),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (consultation_id) REFERENCES anc_consultation(anc_consultation_id)
);

CREATE TABLE IF NOT EXISTS anc_discharge (
  anc_discharge_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  status ENUM('Discharged','Following','OnAntiretrovirals','PatientCured','PatientDefaulted','PatientDied','PatientTransferredOut','PatientLostFollowUp') NOT NULL,
  discharge_date DATE NOT NULL,
  service VARCHAR(150),
  clinical_summary TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
);
