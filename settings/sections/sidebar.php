<?php
declare(strict_types=1);

$current = $hz_settings_page ?? 'overview';

$items = [
    ['overview', 'Settings Overview', 'index.php'],
    ['insurance-coverage', 'Insurance Billing', 'insurance-coverage.php'],
    ['irembo-payment', 'IremboPay', 'irembo-payment.php'],
];
?>

<aside class="hz-sidebar">
    <nav class="hz-st-shell-nav" aria-label="Settings navigation">

        <div class="hz-st-shell-brand">
            Medisoft Settings
        </div>

        <?php foreach ($items as [$id, $label, $href]): ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
               <?= $current === $id ? 'aria-current="page"' : '' ?>>
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>

        <hr>

        <a href="../reception/">
            Back to Medisoft
        </a>

    </nav>
</aside>
