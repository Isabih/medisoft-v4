<?php
/* =============================================================================
   /api/locations.php - Rwanda administrative units for the cascading pickers
   -----------------------------------------------------------------------------
   Reads the host tables Medisoft's own registration uses (districts_client,
   sectors_client, cells_client, villages) - the same source the NCD module's
   address pickers use - so a client is registered against the same spelling of
   every district / sector / cell / village everywhere.

     GET api/locations.php?level=districts            -> [{id, name, province}]
     GET api/locations.php?level=sectors&district_id=N
     GET api/locations.php?level=cells&sector_id=N
     GET api/locations.php?level=villages&cell_id=N

   Always { ok: true, data: [ { id, name } ... ] }.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$level = strtolower(trim((string)($_GET['level'] ?? 'districts')));

if ($level === 'districts') {
    $rows = db()->query(
        "SELECT d.district_id AS id, d.district AS name, p.province AS province
         FROM districts_client d
         LEFT JOIN provinces p ON p.province_id = d.province_id
         ORDER BY d.district")->fetchAll();
    json_ok($rows);
}

/* level => [table, id column, name column, parent column, parent query-param] */
$levels = [
    'sectors'  => ['sectors_client', 'sector_id',  'sector',  'district_id', 'district_id'],
    'cells'    => ['cells_client',   'cell_id',    'cell',    'sector_id',   'sector_id'],
    'villages' => ['villages',       'village_id', 'village', 'cell_id',     'cell_id'],
];
if (!isset($levels[$level])) json_error('level must be one of: districts, sectors, cells, villages', 422);

[$table, $idCol, $nameCol, $parentCol, $param] = $levels[$level];
$parent = $_GET[$param] ?? '';
/* A child list without its parent would be every cell in the country. */
if (!ctype_digit((string)$parent)) json_error($param . ' is required for level=' . $level, 422);

$st = db()->prepare("SELECT $idCol AS id, $nameCol AS name FROM $table WHERE $parentCol = ? ORDER BY $nameCol");
$st->execute([(int)$parent]);
json_ok($st->fetchAll());
