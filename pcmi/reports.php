<?php
/* reports.php moved to care/reports.php on 13 Sep 2026 (the shared HEARTS shell is no longer
   inside the PCIME folder). This stub keeps old links and bookmarks working. */
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ../care/reports.php' . $qs, true, 301);
exit;
