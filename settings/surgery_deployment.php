<?php
/**
 * settings/surgery_deployment.php - surgery deployment (23 Nov 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'surgery',
    'service' => 8,
    'open'    => 'care/worklist.php?service=8',
    'files'   => ['opd/surgery.php', 'app/models/surgery/SurgerySelftestModel.php', 'db/migrations/surgery/001_sg_core.php'],
    'notes'   => ['Patients are seen from the SURGERY worklist (service 8), which opens opd/surgery.php: the procedure record and the surgical safety checklist.', 'It runs only after the Shared care record is complete.'],
];
require __DIR__ . '/sections/module-page.php';
