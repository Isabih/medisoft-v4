<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php'; // reuse ncd_medisoft_conn()

/**
 * Search the live Medisoft product catalogue (kinyinya_25_new.products) by name, so the
 * Medication tab can let clinicians pick the exact product. Picking a product means
 * the prescription's drug name is the exact Medisoft description, which the orders
 * bridge resolves to the precise prod_id (no fuzzy matching).
 *
 *   GET api/medisoft-products.php?q=amox  ->  [{ prod_id, name, unit_price, insured, on_hand }]
 */
safe_endpoint(function (): void {
    require_method(['GET']);
    $q = trim((string) query_param('q'));
    if (mb_strlen($q) < 2) { json_response(['ok' => true, 'data' => []]); }

    $m = ncd_medisoft_conn();
    if (!$m) { json_error('Medisoft catalogue unavailable', 503); }

    $dn = mysqli_real_escape_string($m, $q);
    $rows = [];
        $res = mysqli_query($m, "SELECT prod_id, description, unit_price, insured, qtty
            FROM " . MEDISOFT_DB . ".products
         WHERE description LIKE '%$dn%'
         ORDER BY (description = '$dn') DESC, (description LIKE '$dn%') DESC, description
         LIMIT 30");
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'prod_id'    => (int) $r['prod_id'],
            'name'       => $r['description'],
            'unit_price' => (float) $r['unit_price'],
            'insured'    => (int) $r['insured'],
            'on_hand'    => ($r['qtty'] === null) ? null : (float) $r['qtty'],
        ];
    }
    json_response(['ok' => true, 'data' => $rows]);
}, 'medisoft-products');

