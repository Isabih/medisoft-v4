<?php
/**
 * settings/mental_deployment.php - mental deployment (23 Nov 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'mental',
    'service' => 11,
    'open'    => 'care/mh-programme.php',
    'files'   => ['care/mh-programme.php', 'care/api/mh_register.php', 'care/api/mh_worklist_extra.php', 'app/models/mental/MentalSelftestModel.php', 'db/migrations/mental/001_mh_core.php'],
    'notes'   => ['Patients are seen from the MENTAL HEALTH worklist (service 11); the programme page lists everyone enrolled, their visits, the mental state exam and PHQ-9 scores.', 'It runs only after the Shared care record is complete (visit history and physical exam).'],
];
require __DIR__ . '/sections/module-page.php';
