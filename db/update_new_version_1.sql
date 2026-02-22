ALTER TABLE patients ADD marital_status INT NULL DEFAULT NULL AFTER tel;

ALTER TABLE patients ADD father_name VARCHAR(200) NULL DEFAULT NULL AFTER marital_status, 
ADD mother_name VARCHAR(200) NULL DEFAULT NULL AFTER father_name, 
ADD spouse_name VARCHAR(200) NULL DEFAULT NULL AFTER mother_name;

ALTER TABLE patients ADD uploaded INT NOT NULL DEFAULT '0' AFTER rhie_status;
ALTER TABLE clientts ADD visits VARCHAR(50) NULL DEFAULT NULL AFTER token;

ALTER TABLE clientts ADD discharge INT NOT NULL DEFAULT '0' AFTER user_id;

ALTER TABLE diag_client ADD reference_reason TEXT NULL DEFAULT NULL AFTER ref;