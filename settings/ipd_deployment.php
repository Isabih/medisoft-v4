<?php
/**
 * settings/ipd_deployment.php - ipd deployment (23 Nov 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'ipd',
    'service' => null,
    'open'    => 'care/ipd-census.php',
    'files'   => ['care/ipd.php', 'care/ipd-beds.php', 'care/ipd-census.php', 'care/ipd-register.php', 'care/ipd-boot.php', 'care/api/ipd_worklist_extra.php', 'app/models/ipd/IpdSelftestModel.php', 'db/migrations/ipd/001_ipd_stay.php', 'db/migrations/ipd/002_ipd_mar.php', 'db/migrations/ipd/003_ipd_monitoring.php'],
    'notes'   => ['The ward is set up in Beds (rooms and beds). Admissions, transfers between beds, medication administration (MAR), observations, oxygen and therapy are recorded per stay; the census shows who is in which bed.', 'It runs only after the Shared care record is complete.'],
];
require __DIR__ . '/sections/module-page.php';
