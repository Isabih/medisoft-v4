<?php
/**
 * rms/stock.php — legacy RMS gateway dashboard.
 * The RMS integration now lives natively inside the pharmacy stock module
 * (Receive tab → "From RMS"). This page only redirects there.
 * The old dashboard is kept as stock.legacy.php for reference.
 */
session_start();
$target = '../pharmacy/stock/index.php#Receive';
header('Location: ' . $target, true, 302);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta http-equiv="refresh" content="0;url=<?= htmlspecialchars($target) ?>">
<title>Redirecting…</title></head>
<body style="font-family:system-ui,sans-serif;padding:32px">
The RMS gateway has moved to the pharmacy stock module.
<a href="<?= htmlspecialchars($target) ?>">Continue to Receive → From RMS</a>
</body></html>
