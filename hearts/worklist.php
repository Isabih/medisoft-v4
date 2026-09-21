<?php
/* The shared shell was renamed hearts/ -> care/ on 13 Sep 2026 ("hearts" is the NCD module's name). */
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ../care/worklist.php' . $qs, true, 301);
exit;
