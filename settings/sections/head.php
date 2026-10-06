<?php
/**
 * Settings <head> - same stylesheet stack as billing/insurance-eligibility.php
 * (Bootstrap 5.3 CSS, vendored Font Awesome, care/css/hearts.css), with
 * paths relative to settings/ so it works under any install folder name.
 * No JavaScript is needed yet.
 *
 * Expects $hz_settings_crumb (set by the including page) for the <title>.
 */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($hz_settings_crumb ?? 'Overview') ?> &middot; Medisoft Settings</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../care/css/hearts.css">
<link rel="stylesheet" href="css/settings.css">
