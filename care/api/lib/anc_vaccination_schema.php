<?php
/** Automatically add the vaccine appointment date to existing installations. */
declare(strict_types=1);

function anc_vaccination_ensure_schema(PDO $dbh): void
{
    $column = $dbh->query("SHOW COLUMNS FROM `anc_vaccinations` LIKE 'next_appointment'")->fetch(PDO::FETCH_ASSOC);
    if (!$column) $dbh->exec("ALTER TABLE `anc_vaccinations` ADD COLUMN `next_appointment` DATE NULL AFTER `dosage`");
}
