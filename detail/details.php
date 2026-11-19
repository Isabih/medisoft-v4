<?php
/**
 * detail/details.php — compatibility redirect.
 *
 * Billing's "Rapid Entry" functionality and presentation live at
 * medisoft/billing/details.php (Medisoft design system,
 * docs/MEDISOFT_DESIGN_SYSTEM.md). That page runs the same session/auth
 * checks, includes, queries and scripts this page used to run - including
 * the TM-MUSA rule of commit 3a4397fed - so nothing about authentication or
 * billing is skipped or changed by going through this redirect.
 *
 * Kept, not removed, because Medisoft navigates here with GET query strings
 * (client_id, service, date, categorie, ...), all forwarded unchanged:
 *   app/views/new_service.php, app/views/ncds_patients.php,
 *   app/views/js/registration.js, app/views/js/new_service.js,
 *   app/views/js/list_patient.js, app/controllers/ExistingFamilleController.php,
 *   reception/sections/waiting-list.php, detail/eligible.php,
 *   detail/js/navbar.js (same-page "details.php" navigation from Billing).
 * Nothing includes this file or POSTs to it. The many "../details.php" /
 * "details.php" forms in home/, insurances/, musa.php etc. target the
 * different root-level details.php, which is untouched.
 *
 * detail/sections/*, detail/css/* and detail/js/* are still used in place by
 * billing/details.php - only this one top-level entry file is a redirect.
 * The full previous page is in git history (e.g. commit 3a4397fed).
 */

$qs = $_SERVER['QUERY_STRING'] ?? '';
header("Location: ../billing/details.php" . ($qs !== '' ? '?' . $qs : ''));
exit;
