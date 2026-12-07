<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/**
 * Live medication stock.
 *
 * For catalog-linked drugs (medication_catalog.prod_id), Medisoft
 * `products.qtty` is the source of truth. The local medication_stock ledger is
 * only a fallback for non-linked or temporarily unavailable Medisoft rows.
 *
 *   GET  api/medication-stock.php                 -> all active meds with balances
 *   GET  api/medication-stock.php?medication_id=ID -> one medication
 *   GET  api/medication-stock.php?facility_id=ID   -> balances for one facility only
 *
 * on_hand = products.qtty for linked drugs, else SUM(quantity_change) over the
 * local ledger. batch_no / expiry_date come from the most recent receipt.
 * status is derived from on_hand vs the catalog reorder_level (minimum).
 */
safe_endpoint(function (): void {
    require_method(['GET']);

    $medId = query_param('medication_id');
    $facId = query_param('facility_id');

    // Optional facility scoping on the ledger sum + latest-receipt lookup.
    $facSum = $facId ? ' AND facility_id = :facA' : '';
    $facRec = $facId ? ' AND facility_id = :facB' : '';
    $medFilter = $medId ? ' AND mc.id = :mid' : '';

    $sql =
                     'SELECT mc.id AS medication_id, mc.code, mc.name AS medication_name, mc.reorder_level, mc.pack_size, mc.prod_id,
                                 p.description AS medisoft_product_name, p.qtty AS medisoft_quantity, p.min_qty AS medisoft_min_qty, p.batchno AS medisoft_batch_no, p.expdate AS medisoft_expiry_date,
                                 CASE
                                     WHEN mc.prod_id IS NOT NULL AND p.qtty IS NOT NULL THEN p.qtty
                                     ELSE COALESCE(s.on_hand, 0)
                                 END AS on_hand,
                                 CASE
                                     WHEN mc.prod_id IS NOT NULL AND p.qtty IS NOT NULL THEN "medisoft"
                                     ELSE "ledger"
                                 END AS stock_source,
                                 r.batch_no, r.expiry_date
           FROM ncd_medication_catalog mc
           LEFT JOIN (
                SELECT medication_id, SUM(quantity_change) AS on_hand
                  FROM ncd_medication_stock
                 WHERE 1=1' . $facSum . '
                 GROUP BY medication_id
           ) s ON s.medication_id = mc.id
             /* products is a MEDISOFT table, not one of ours. Qualified with
                DB_NAME this raised Table hearts360_v2.products does not exist
                on every request, and safe_endpoint turned that into an empty
                payload - so Stock Visibility rendered nothing and merely
                looked slow rather than broken. */
             LEFT JOIN ' . MEDISOFT_DB . '.products p ON p.prod_id = mc.prod_id
           LEFT JOIN (
                SELECT ms.medication_id, ms.batch_no, ms.expiry_date
                  FROM ncd_medication_stock ms
                  JOIN (
                        SELECT medication_id, MAX(id) AS max_id
                          FROM ncd_medication_stock
                         WHERE movement_type = "receipt"' . $facRec . '
                         GROUP BY medication_id
                  ) lr ON lr.medication_id = ms.medication_id AND lr.max_id = ms.id
           ) r ON r.medication_id = mc.id
          WHERE mc.is_active = 1' . $medFilter . '
          ORDER BY mc.name';

    $params = [];
    if ($facId) { $params['facA'] = $facId; $params['facB'] = $facId; }
    if ($medId) { $params['mid'] = $medId; }

    $rows = run_select($sql, $params);

    // Derive a stock status the UI can colour-code.
    foreach ($rows as &$row) {
        $onHand = (float) $row['on_hand'];
        $min = $row['reorder_level'] !== null ? (float) $row['reorder_level'] : null;
        $row['on_hand'] = $onHand;
        if ($min === null) {
            $row['status'] = 'unknown';
        } elseif ($onHand <= 0) {
            $row['status'] = 'critical';
        } elseif ($onHand <= $min * 0.5) {
            $row['status'] = 'critical';
        } elseif ($onHand < $min) {
            $row['status'] = 'low';
        } else {
            $row['status'] = 'healthy';
        }
    }
    unset($row);

    json_response(['ok' => true, 'data' => $rows]);
}, 'medication-stock');
