<?php
/* =============================================================================
   locations.php — Rwanda administrative units, for cascading address pickers
   -----------------------------------------------------------------------------
   Reads the same tables Medisoft's insurances/php/fetch_*.php use, which live in
   the Medisoft schema (districts_client / sectors_client / cells_client /
   villages). Cells and villages are far too numerous to hard-code — and typing
   them free-hand is how a register ends up with six spellings of one cell — so
   they are served from the database and chosen from a list.

     GET api/locations.php?level=districts
     GET api/locations.php?level=sectors&district_id=42
     GET api/locations.php?level=cells&sector_id=4201
     GET api/locations.php?level=villages&cell_id=420101

   Always: { ok: true, data: [ { id, name }, ... ] }
   ============================================================================= */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

require_method(['GET']);
safe_endpoint(function (): void {
    $level = strtolower(trim((string) query_param('level', 'districts')));

    // table, id column, name column, parent column, parent query-param
    $levels = [
        'districts' => ['districts_client', 'district_id', 'district', null,          null],
        'sectors'   => ['sectors_client',   'sector_id',   'sector',   'district_id', 'district_id'],
        'cells'     => ['cells_client',     'cell_id',     'cell',     'sector_id',   'sector_id'],
        'villages'  => ['villages',         'village_id',  'village',  'cell_id',     'cell_id'],
    ];
    if (!isset($levels[$level])) {
        json_error('level must be one of: districts, sectors, cells, villages', 422);
    }

    [$table, $idCol, $nameCol, $parentCol, $parentParam] = $levels[$level];

    $sql = 'SELECT ' . $idCol . ' AS id, ' . $nameCol . ' AS name FROM '
         . MEDISOFT_DB . '.' . $table;
    $params = [];

    if ($parentCol !== null) {
        $parent = query_param($parentParam);
        // A child list without its parent would return every cell in the
        // country, so require it rather than quietly serving the wrong set.
        if ($parent === null || $parent === '' || !ctype_digit((string) $parent)) {
            json_error($parentParam . ' is required for level=' . $level, 422);
        }
        $sql .= ' WHERE ' . $parentCol . ' = :parent';
        $params['parent'] = (int) $parent;
    }

    $sql .= ' ORDER BY ' . $nameCol;

    json_response(['ok' => true, 'level' => $level, 'data' => run_select($sql, $params)]);

}, 'locations');
