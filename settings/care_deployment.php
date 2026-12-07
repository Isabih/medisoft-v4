<?php
/**
 * settings/care_deployment.php - care deployment (23 Nov 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'care',
    'service' => null,
    'open'    => null,
    'files'   => ['care/worklist.php', 'care/api/worklist.php', 'app/models/care/VisitHistoryModel.php', 'app/models/care/PhysicalExamModel.php', 'db/migrations/care/001_care_visit_history.php', 'db/migrations/care/002_care_physical_exam.php'],
    'notes'   => ['Every consultation page (OPD, CPN, maternity, PCIME, mental health, surgery, inpatient) shows the visit history and the physical exam from these two tables.', 'Mental Health, Inpatient and Surgery are installed only after this is complete, so open this page first at a new facility.'],
];
require __DIR__ . '/sections/module-page.php';
