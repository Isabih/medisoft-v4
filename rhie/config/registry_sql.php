<?php
// rhie/config/registry_sql.php
// SQL helpers for cross-database joins (facility DB -> medisoft_hie).

function rhieCentralDbName(): string
{
    return 'medisoft_hie';
}

function rhiePatientRegisteredSql(int $facilityId, string $upidAlias = 'up.upid'): string
{
    $db = rhieCentralDbName();
    $facilityId = (int) $facilityId;

    return "EXISTS (
        SELECT 1 FROM `{$db}`.rhie_patient_registry rpr
        WHERE rpr.facility_id = {$facilityId}
          AND rpr.upid = {$upidAlias}
          AND rpr.registry_status = 'registered'
    )";
}

function rhieManifestStagedSql(int $facilityId, string $encountAlias, string $typeFilter = ''): string
{
    $db = rhieCentralDbName();
    $facilityId = (int) $facilityId;
    $typeSql = $typeFilter !== '' ? " AND rem.type = '" . addslashes($typeFilter) . "'" : '';

    return "EXISTS (
        SELECT 1 FROM `{$db}`.rhie_encounter_manifest rem
        WHERE rem.facility_id = {$facilityId}
          AND rem.encount_id = {$encountAlias}
          AND rem.push_status = 'staged'
          {$typeSql}
    )";
}
