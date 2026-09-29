<?php
/**
 * detail/details.php — compatibility redirect.
 *
 * Billing's "Rapid Entry" functionality and presentation now live at
 * medisoft/billing/details.php (see docs/MEDISOFT_DESIGN_SYSTEM.md for the
 * design system it follows, and docs/CARE_DESIGN_SYSTEM.md for the
 * reference implementation it's built from).
 *
 * This file is kept, unremoved, because several files across Medisoft
 * navigate straight to "detail/details.php" (app/views/new_service.php,
 * app/views/ncds_patients.php, app/views/js/registration.js,
 * app/views/js/new_service.js, app/views/js/list_patient.js,
 * app/controllers/ExistingFamilleController.php) - moving the destination
 * without this shim would break every one of them. Any query string
 * (client_id, service, date, categorie, etc.) is forwarded unchanged.
 * billing/details.php re-runs the exact same session/auth checks this file
 * always ran, so nothing about authentication is skipped by going through
 * this redirect first.
 *
 * detail/sections/navbar.php, detail/sections/patient.php,
 * detail/sections/receipt_on_right.php, detail/css/*, detail/js/* are all
 * still used in place by billing/details.php - only this one top-level
 * entry file was replaced.
 */

$qs = $_SERVER['QUERY_STRING'] ?? '';
header("Location: ../billing/details.php" . ($qs !== '' ? '?' . $qs : ''));
exit;
