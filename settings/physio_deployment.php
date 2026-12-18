<?php
/**
 * settings/physio_deployment.php - Physiotherapy deployment (18 Dec 2026).
 * The page itself is settings/sections/module-page.php (shared by every module on ModuleMigrationModel);
 * this file only says which module it is, where it opens, which files it needs.
 * On every load every table and column of the module is checked and anything missing is migrated automatically.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_mod = [
    'id'      => 'physio',
    'service' => 15,
    'open'    => 'care/worklist.php?service=15',
    'files'   => ['care/physio.php', 'care/js/physio-modal.js', 'care/js/physio-pages.js', 'care/css/physio.css', 'care/css/physio-pages.css',
                  'app/api/physio/exam.php', 'app/api/physio/reports.php', 'app/api/physio/settings.php', 'app/api/physio/_settings.php',
                  'app/models/physio/PhysioSelftestModel.php', 'db/migrations/physio/001_phy_core.php',
                  'db/migrations/2026_12_18_phy_exam.sql', 'db/migrations/2026_12_18_phy_settings.sql'],
    'notes'   => ['Patients are seen from the PHYSIOTHERAPY worklist (service 15). The care window has a "Physio exam" step (pain, observation, range of motion, strength, function, special tests, assessment and treatment plan) saved in phy_exam.',
                  'The module pages (Dashboard, Calendar, Follow-up, Appointment report, Daily activity report, Settings) are in the Physiotherapy menu, care/physio.php. Appointments are the "Next RDV" of the Physio exam.',
                  'Treatment options, session defaults, the missed-RDV rule and the working days are kept in phy_settings and changed from Physiotherapy > Settings.',
                  'The same two tables are also created by the auto migration (db/migrations/2026_12_18_phy_*.sql): whichever runs first creates them.'],
];
require __DIR__ . '/sections/module-page.php';
