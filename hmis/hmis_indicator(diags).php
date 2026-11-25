<?php
/* 25 Nov 2026: this page moved into the Manager area (same layout as the other manager reports).
   Old links and bookmarks land on the new page; the dates/indicator in the address are kept. */
$q = array_intersect_key($_GET, ['from' => 1, 'to' => 1, 'indicator' => 1]);
header('Location: ../manager/hmis_indicators.php' . ($q ? '?' . http_build_query($q) : ''));
exit;
