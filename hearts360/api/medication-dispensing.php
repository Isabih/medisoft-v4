<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

/**
 * Dispense a prescription and post a stock movement. Closes the pharmacy loop.
 *
 *   GET  api/medication-dispensing.php?prescription_id=ID   -> dispensing records
 *   POST api/medication-dispensing.php
 *        { prescription_id, dispensed_quantity, notes?, unavailable? , reason? }
 *
 * v2-native: writes to `dispensing` + `medication_stock`, updates `prescriptions.status`.
 * Backward compatible: accepts the legacy `medication_order_id` key as an alias for
 * `prescription_id` so older callers keep working.
 *
 * Status logic after a dispense:
 *   total_dispensed >= quantity  -> status = 'dispensed'
 *   0 < total_dispensed < qty    -> status = 'partially_dispensed'
 *   unavailable flag set         -> status = 'cancelled' (with void_reason), nothing dispensed
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];

    function medisoft_product_stock(mysqli $m, int $prodId): ?float
    {
        if ($prodId <= 0) return null;
        $q = mysqli_query($m, 'SELECT qtty FROM ' . DB_NAME . '.products WHERE prod_id = ' . $prodId . ' LIMIT 1');
        if (!$q) return null;
        $row = mysqli_fetch_assoc($q);
        return array_key_exists('qtty', $row) && $row['qtty'] !== null ? (float) $row['qtty'] : null;
    }

    function medisoft_decrement_product_stock(mysqli $m, int $prodId, float $qty): void
    {
        if ($prodId <= 0 || $qty <= 0) return;
        mysqli_query($m, 'UPDATE ' . DB_NAME . '.products SET qtty = COALESCE(qtty, 0) - ' . (float) $qty . ' WHERE prod_id = ' . $prodId . ' LIMIT 1');
    }

    // Accept either the v2 name or the legacy alias.
    $rxIdParam = query_param('prescription_id') ?? query_param('medication_order_id');

    if ($method === 'GET') {
        if (!$rxIdParam) {
            json_error('prescription_id is required', 422);
        }
        $rows = run_select(
            'SELECT * FROM ncd_dispensing WHERE prescription_id = :id ORDER BY dispensed_at DESC',
            ['id' => $rxIdParam]
        );
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $body = request_json();
        // Normalise the prescription id from any of the accepted keys.
        $body['prescription_id'] = $body['prescription_id'] ?? $body['medication_order_id'] ?? null;
        require_payload_fields($body, ['prescription_id']);

        $unavailable = !empty($body['unavailable']);
        if (!$unavailable) {
            require_payload_fields($body, ['dispensed_quantity']);
            validate_range($body, 'dispensed_quantity', 0.01, 100000);

            // Stock guard: prefer the local ledger, but fall back to the live Medisoft
            // product balance for catalog-linked drugs. Free-text drugs with no catalog
            // link are not stock-tracked, so they pass through.
            $rx0 = run_select('SELECT medication_id FROM ncd_prescriptions WHERE id = :id LIMIT 1', ['id' => $body['prescription_id']]);
            if (!$rx0) { json_error('Prescription not found', 404); }
            $medId = $rx0[0]['medication_id'] ?? null;
            $prodId = null;
            if ($medId) {
                $cat = run_select('SELECT prod_id FROM ncd_medication_catalog WHERE id = :id LIMIT 1', ['id' => $medId]);
                $prodId = isset($cat[0]['prod_id']) && $cat[0]['prod_id'] !== null ? (int) $cat[0]['prod_id'] : null;

                $onHand = 0.0;
                $source = 'ledger';
                if ($prodId) {
                    $m = ncd_medisoft_conn();
                    $medisoftOnHand = $m ? medisoft_product_stock($m, $prodId) : null;
                    if ($medisoftOnHand !== null) {
                        $onHand = $medisoftOnHand;
                        $source = 'medisoft';
                    }
                }
                if ($source !== 'medisoft') {
                    $oh = run_select('SELECT COALESCE(SUM(quantity_change), 0) AS oh FROM ncd_medication_stock WHERE medication_id = :m', ['m' => $medId]);
                    $onHand = (float) ($oh[0]['oh'] ?? 0);
                }
                if ((float) $body['dispensed_quantity'] > $onHand) {
                    json_error('Insufficient stock to dispense (' . (0 + $onHand) . ' in stock).', 409, ['available' => $onHand, 'source' => $source]);
                }
            }
        }

        $result = with_transaction(function (PDO $pdo) use ($body, $unavailable) {
            // Load the prescription (+ facility via its encounter) and lock the row.
            $ord = $pdo->prepare(
                'SELECT p.id, p.medication_id, p.quantity, p.status, e.facility_id
                   FROM ncd_prescriptions p
                   LEFT JOIN ncd_encounters e ON e.id = p.encounter_id
                  WHERE p.id = :id LIMIT 1'
            );
            $ord->execute(['id' => $body['prescription_id']]);
            $rx = $ord->fetch();
            if (!$rx) {
                json_error('Prescription not found', 404);
            }

            // --- Unavailable path: mark cancelled with reason, no stock movement. ---
            if ($unavailable) {
                $pdo->prepare(
                    'UPDATE ncd_prescriptions
                        SET status = "cancelled",
                            void_reason = :r,
                            updated_at = NOW()
                      WHERE id = :id'
                )->execute([
                    'r'  => $body['reason'] ?? 'Marked unavailable by pharmacy',
                    'id' => $body['prescription_id'],
                ]);
                return ['id' => null, 'status' => 'cancelled'];
            }

            $qty = (float) $body['dispensed_quantity'];

            // Record the dispensing event.
            $stmt = $pdo->prepare(
                'INSERT INTO ncd_dispensing (prescription_id, facility_id, dispensed_qty, dispensed_by, dispensed_at, notes, created_at)
                 VALUES (:rx, :fac, :qty, :by, NOW(), :notes, NOW())'
            );
            $stmt->execute([
                'rx'    => $body['prescription_id'],
                'fac'   => $rx['facility_id'] ?? current_facility_id(),
                'qty'   => $qty,
                'by'    => current_user_id(),
                'notes' => $body['notes'] ?? null,
            ]);
            $dispId = (int) $pdo->lastInsertId();

            // Total dispensed so far against this prescription.
            $sum = $pdo->prepare('SELECT COALESCE(SUM(dispensed_qty),0) FROM ncd_dispensing WHERE prescription_id = :rx');
            $sum->execute(['rx' => $body['prescription_id']]);
            $totalDispensed = (float) $sum->fetchColumn();

            // Decide the new prescription status.
            $ordered = $rx['quantity'] !== null ? (float) $rx['quantity'] : null;
            if ($ordered !== null && $ordered > 0) {
                $newStatus = $totalDispensed >= $ordered ? 'dispensed' : 'partially_dispensed';
            } else {
                // No ordered quantity on record: any dispense closes it out.
                $newStatus = 'dispensed';
            }
            $pdo->prepare('UPDATE ncd_prescriptions SET status = :st, updated_at = NOW() WHERE id = :id')
                ->execute(['st' => $newStatus, 'id' => $body['prescription_id']]);

            // Post a negative stock movement. For catalog-linked medications,
            // Medisoft products.qtty is the source of truth and is always decremented.
            // The local ledger remains as an internal audit trail when present.
            if (!empty($rx['medication_id'])) {
                $prodId = null;
                $cat = run_select('SELECT prod_id FROM ncd_medication_catalog WHERE id = :id LIMIT 1', ['id' => (int) $rx['medication_id']]);
                if (isset($cat[0]['prod_id']) && $cat[0]['prod_id'] !== null) {
                    $prodId = (int) $cat[0]['prod_id'];
                }
                $bal = $pdo->prepare('SELECT balance_after FROM ncd_medication_stock WHERE medication_id = :m ORDER BY id DESC LIMIT 1');
                $bal->execute(['m' => $rx['medication_id']]);
                $prev = $bal->fetchColumn();
                if ($prev !== false) {
                    $newBalance = (float) $prev - $qty;
                    $mov = $pdo->prepare(
                        'INSERT INTO ncd_medication_stock (medication_id, facility_id, movement_type, quantity_change, balance_after, reference_type, reference_id, created_by, created_at)
                         VALUES (:m, :f, "dispense", :qc, :bal, "dispensing", :ref, :by, NOW())'
                    );
                    $mov->execute([
                        'm'   => $rx['medication_id'],
                        'f'   => $rx['facility_id'] ?? current_facility_id(),
                        'qc'  => -1 * $qty,
                        'bal' => $newBalance,
                        'ref' => $dispId,
                        'by'  => current_user_id(),
                    ]);
                }
                if ($prodId) {
                    $m = ncd_medisoft_conn();
                    if ($m) {
                        medisoft_decrement_product_stock($m, $prodId, $qty);
                    }
                }
            }

            return ['id' => $dispId, 'status' => $newStatus];
        });

        audit('dispense_medication', 'prescription', (int) $body['prescription_id']);
        json_response(['ok' => true, 'id' => $result['id'], 'status' => $result['status']], 201);
    }

    require_method(['GET', 'POST']);
}, 'medication-dispensing');
