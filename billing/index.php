<?php
/**
 * billing/index.php — bare-folder entry point.
 *
 * "Rapid Entry" (billing/details.php) is the module's default view;
 * this just forwards there (with any query string, e.g. client_id/service/
 * date from Reception) so linking to the bare "billing/" folder works too.
 */
$qs = $_SERVER['QUERY_STRING'] ?? '';
header("Location: details.php" . ($qs !== '' ? '?' . $qs : ''));
exit;
