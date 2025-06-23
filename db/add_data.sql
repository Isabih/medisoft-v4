
INSERT INTO `services` (`id`, `service`) VALUES (NULL, 'RECEPTION');

INSERT INTO `vitael_sign` (`id`, `vitael`, `service`) VALUES (NULL, 'Creatinine ', '0');
INSERT INTO `vitael_sign` (`id`, `vitael`, `service`) VALUES (NULL, 'Proteinuries ', '0'), (NULL, 'HIV status', '0');
INSERT INTO `vitael_sign` (`id`, `vitael`, `service`) VALUES (NULL, 'Fond d\'Oeil', '0');

ALTER TABLE `appointement` CHANGE `comorbidity` `diagnosis` VARCHAR(50) NOT NULL DEFAULT '0';

ALTER TABLE `ncds` ADD `rhie_status` INT NOT NULL DEFAULT '0' 
AFTER `mois`, ADD `deleted` INT NOT NULL DEFAULT '0' 
AFTER `rhie_status`, ADD `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `deleted`;