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
    <link rel="stylesheet" href="css/ipd.css?v=3">
    <title><?= ipd_h($hz_nav_title ?? 'Inpatient') ?></title>
    <script>const base_url = "<?= BASE_URL ?>";</script>
</head>
<body class="hz-body">
<div class="hz-app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="hz-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <div class="hz-content">
            <?php
            $hz_ipd_current = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $hz_ipd_pages = [
                'ipd-census.php' => 'Ward census',
                'ipd-beds.php' => 'Rooms & beds',
                'ipd-register.php' => 'Inpatient register',
            ];
            ?>
            <nav class="hz-ipd-module-nav" aria-label="Inpatient pages">
                <?php foreach ($hz_ipd_pages as $file => $label): ?>
                    <a class="<?= $hz_ipd_current === $file ? 'active' : '' ?>" href="<?= ipd_h($file) ?>"<?= $hz_ipd_current === $file ? ' aria-current="page"' : '' ?>><?= ipd_h($label) ?></a>
                <?php endforeach; ?>
            </nav>
