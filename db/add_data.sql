
SELECT p.nida, up.document_number FROM `patients` p LEFT JOIN upid_patients up ON up.patient_id = p.patient_id WHERE up.patient_id IS NULL;

INSERT INTO `services` (`id`, `service`) VALUES (NULL, 'RECEPTION');

ALTER TABLE `appointement` CHANGE `comorbidity` `diagnosis` VARCHAR(50) NOT NULL DEFAULT '0';

ALTER TABLE `ncds` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `mois`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;

ALTER TABLE `orders` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `online`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;

ALTER TABLE `posologies` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `date`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;

ALTER TABLE `orders` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `online`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;

ALTER TABLE `diag_client` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `online`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;

ALTER TABLE `acts` ADD `code` VARCHAR(20) NOT NULL DEFAULT 'LAB-00' AFTER `online`;