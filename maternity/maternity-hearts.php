<?php
/* maternity-hearts.php - promoted to maternity.php on 6 Oct 2026.
 * Kept as a redirect so older links and bookmarks keep working. */
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: maternity.php' . ($qs !== '' ? '?' . $qs : ''), true, 302);
exit;
