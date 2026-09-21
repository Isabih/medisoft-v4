<?php
/* worklist.php moved to care/worklist.php on 13 Sep 2026 (the shared HEARTS shell is no longer
   inside the PCIME folder). This stub keeps old links and bookmarks working. */
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ../care/worklist.php' . $qs, true, 301);
exit;
