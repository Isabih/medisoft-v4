<?php

function rhieUpidIsExcluded(?string $upid): bool
{
    return $upid !== null && stripos($upid, 'UP') === 0;
}

function rhieUpidSqlExclude(string $column): string
{
    return "AND {$column} NOT LIKE 'UP%'";
}
