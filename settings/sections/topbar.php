<?php
declare(strict_types=1);

$breadcrumb = $hz_settings_crumb ?? 'Overview';
?>

<header class="hz-topbar hz-st-shell-topbar">

    <strong>
        Settings / <?= htmlspecialchars(
            $breadcrumb,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </strong>

    <a href="../reception/">
        Back to Dashboard
    </a>

</header>
