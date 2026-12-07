<?php
/**
 * settings/dental_deployment.php - dental deployment (23 Nov 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'dental',
    'service' => 9,
    'open'    => 'care/worklist.php?service=9',
    'files'   => ['care/api/dn_register.php', 'care/api/dn_worklist_extra.php', 'care/api/dn_tarif_gap.php', 'care/dn-tarif-gap.php', 'app/models/dental/DentalSelftestModel.php', 'db/migrations/dental/001_dn_core.php'],
    'notes'   => ['Dental consultations are opened from the DENTISTRY worklist (service 9). The tooth chart, presumptive diagnoses and act notes are saved in the dn_ tables; billing uses the normal acts and orders.', 'Dental tarif gap (care/dn-tarif-gap.php) lists the dental acts that have no price for an insurance.'],
];
require __DIR__ . '/sections/module-page.php';
