ALTER TABLE patients ADD marital_status INT NULL DEFAULT NULL AFTER tel;

ALTER TABLE patients ADD father_name VARCHAR(200) NULL DEFAULT NULL AFTER marital_status, 
ADD mother_name VARCHAR(200) NULL DEFAULT NULL AFTER father_name, 
ADD spouse_name VARCHAR(200) NULL DEFAULT NULL AFTER mother_name;

ALTER TABLE patients ADD uploaded INT NOT NULL DEFAULT '0' AFTER rhie_status;
ALTER TABLE clientts ADD visits VARCHAR(50) NULL DEFAULT NULL AFTER token;

ALTER TABLE clientts ADD discharge INT NOT NULL DEFAULT '0' AFTER user_id;

ALTER TABLE diag_client ADD reference_reason TEXT NULL DEFAULT NULL AFTER ref;

-- '0: old data, 1: uploaded, 2: not uploaded, 3: error
ALTER TABLE `encounter_patients` CHANGE `rhie_status` `rhie_status` INT(11) NOT NULL DEFAULT '2' COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

ALTER TABLE `vital_sign` CHANGE `rhie_status` `rhie_status` INT(11) NOT NULL DEFAULT '0' COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- 0.'Pending',1.'Generated',2.'Uploaded',3.'Error'	