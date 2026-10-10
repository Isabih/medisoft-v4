
ALTER TABLE `patients` ADD `marital_status` INT NULL DEFAULT NULL AFTER `tel`, ADD `father_name` VARCHAR(200) NULL DEFAULT NULL AFTER `marital_status`, ADD `mother_name` VARCHAR(200) NULL DEFAULT NULL AFTER `father_name`, ADD `spouse_name` VARCHAR(200) NULL DEFAULT NULL AFTER `mother_name`;
