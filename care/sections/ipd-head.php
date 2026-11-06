<?php
/** Opens the care shell. The page sets $hz_nav_title and $hz_ipd_nav before including this. */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/hearts.css?v=123">
    <link rel="stylesheet" href="css/ipd.css?v=2">
    <title><?= ipd_h($hz_nav_title ?? 'Inpatient') ?></title>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>
<body class="hz-body">
<div class="hz-app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="hz-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <div class="hz-content">
