<?php
/**
 * homex.php — compatibility redirect.
 *
 * Reception's functionality and presentation now live at
 * medisoft/reception/index.php (see docs/MEDISOFT_DESIGN_SYSTEM.md for the
 * design system it follows, and docs/CARE_DESIGN_SYSTEM.md for the
 * reference implementation it's built from).
 *
 * This file is kept, unremoved, because dozens of files across nearly every
 * Medisoft module link straight to "homex.php" / "../homex.php" (navbars,
 * post-login redirects in authentificating.php, iframes, forms) — moving
 * the destination without this shim would break every one of them. Any
 * query string (e.g. admin/index.html's
 * "homex.php?client_id=...&beneficiary=...&nida=...&upid=...&date=...")
 * is forwarded unchanged. reception/index.php re-runs the exact same
 * session/auth/CBHI-role checks homex.php always ran, so nothing about
 * authentication or authorization is skipped by going through this
 * redirect first.
 */

$qs = $_SERVER['QUERY_STRING'] ?? '';
header("Location: reception/index.php" . ($qs !== '' ? '?' . $qs : ''));
exit;
