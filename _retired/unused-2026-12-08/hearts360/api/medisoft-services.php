<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/**
 * Medisoft clinical services (the `services` table), as [{id, name}].
 *
 * 2026-09-23: rewritten. The old query asked for `service_id, service`, which do
 * not exist in this Medisoft's `services` table (it has `id` and a name column),
 * so the endpoint failed on every call - and on PHP 8.1+ the mysqli error became
 * an uncaught exception, i.e. an HTTP 500. The columns are now looked up once,
 * so the endpoint works whichever of the known spellings a centre's Medisoft uses,
 * and it goes through the module's own PDO like the other endpoints.
 */
safe_endpoint(function (): void {
    require_method(['GET']);

    $cols = array_map('strtolower', array_column(run_select('SHOW COLUMNS FROM `services`'), 'Field'));
    $pick = static function (array $want) use ($cols): ?string {
        foreach ($want as $c) { if (in_array($c, $cols, true)) { return $c; } }
        return null;
    };
    $id   = $pick(['service_id', 'id', 'id_service']);
    $name = $pick(['service', 'name', 'service_name', 'libelle', 'designation', 'description']);
    if ($id === null) { json_response(['ok' => true, 'data' => [], 'note' => 'services has no id column here']); }
    if ($name === null) { $name = $id; }

    $rows = run_select("SELECT `$id` AS id, `$name` AS name FROM `services` ORDER BY `$name` ASC");
    json_response(['ok' => true, 'data' => array_map(
        static fn($r) => ['id' => is_numeric($r['id']) ? (int) $r['id'] : $r['id'], 'name' => (string) $r['name']],
        $rows
    )]);
}, 'medisoft-services');
