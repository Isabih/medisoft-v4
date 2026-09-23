<?php
function parseDate($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    if (preg_match('/^\d{8}$/', $value)) {
        return substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6, 2);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d', $timestamp) : null;
}

function parseDateTime($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    try {
        $dt = new DateTime($value);
        return $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }
}

function saveDeliveryConfirmationLocal($link, array $input) {
    if (!isset($input['deliveryId'], $input['orderNo'], $input['customerCode'], $input['deliveryDate'], $input['deliveryTimestamp'], $input['items'], $input['signoff'])) {
        return ['success' => false, 'error' => 'Missing required fields for local save'];
    }

    $deliveryId = trim($input['deliveryId']);
    $orderNo = trim($input['orderNo']);
    $customerCode = trim($input['customerCode']);
    $deliveryDate = trim($input['deliveryDate']);
    $deliveryTimestamp = trim($input['deliveryTimestamp']);
    $items = $input['items'];
    $signoff = $input['signoff'];
    $overallNotes = trim($input['overallNotes'] ?? '');
    $idempotencyKey = trim($input['idempotencyKey'] ?? '');

    if ($deliveryId === '' || $orderNo === '' || $customerCode === '' || $deliveryDate === '' || $deliveryTimestamp === '' || !is_array($items) || count($items) === 0 || !is_array($signoff)) {
        return ['success' => false, 'error' => 'Required delivery confirmation fields are invalid or missing'];
    }

    $receivedByName = trim($signoff['receivedByName'] ?? '');
    $receivedByRole = trim($signoff['receivedByRole'] ?? '');
    $nationalIdOrStaffId = trim($signoff['nationalIdOrStaffId'] ?? '');
    $contactPhone = trim($signoff['contactPhone'] ?? '');
    $signedAt = trim($signoff['signedAt'] ?? '');

    if ($receivedByName === '' || $receivedByRole === '' || $contactPhone === '' || $signedAt === '') {
        return ['success' => false, 'error' => 'Required signoff fields are invalid or missing'];
    }

    $deliveryDateSql = parseDate($deliveryDate);
    $deliveryTimestampSql = parseDateTime($deliveryTimestamp);
    $signedAtSql = parseDateTime($signedAt);

    if (!$deliveryDateSql || !$deliveryTimestampSql || !$signedAtSql) {
        return ['success' => false, 'error' => 'Invalid date format for deliveryDate, deliveryTimestamp, or signedAt'];
    }

    $createConfirmations = "CREATE TABLE IF NOT EXISTS delivery_confirmations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        delivery_id VARCHAR(120) NOT NULL,
        order_no VARCHAR(120) NOT NULL,
        customer_code VARCHAR(120) NOT NULL,
        delivery_date DATE NOT NULL,
        delivery_timestamp DATETIME NOT NULL,
        received_by_name VARCHAR(255) NOT NULL,
        received_by_role VARCHAR(255) NOT NULL,
        national_id_or_staff_id VARCHAR(255) NOT NULL,
        contact_phone VARCHAR(80) NOT NULL,
        signed_at DATETIME NOT NULL,
        overall_notes TEXT NULL,
        idempotency_key VARCHAR(150) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_delivery_id (delivery_id),
        UNIQUE KEY unique_idempotency_key (idempotency_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $createItems = "CREATE TABLE IF NOT EXISTS delivery_confirmation_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        confirmation_id INT NOT NULL,
        item_no VARCHAR(50) NOT NULL,
        npc_code VARCHAR(120) NOT NULL,
        batch VARCHAR(120) NULL,
        delivered_quantity INT NOT NULL DEFAULT 0,
        accepted_quantity INT NOT NULL DEFAULT 0,
        rejected_quantity INT NOT NULL DEFAULT 0,
        uom VARCHAR(50) NULL,
        reason_code VARCHAR(120) NULL,
        reason_detail TEXT NULL,
        evidence_urls TEXT NULL,
        expiry_date DATE NULL,
        product_code VARCHAR(120) NULL,
        notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (confirmation_id) REFERENCES delivery_confirmations(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    if (!mysqli_query($link, $createConfirmations)) {
        return ['success' => false, 'error' => 'Failed to create delivery_confirmations table: ' . mysqli_error($link)];
    }

    if (!mysqli_query($link, $createItems)) {
        return ['success' => false, 'error' => 'Failed to create delivery_confirmation_items table: ' . mysqli_error($link)];
    }

    mysqli_begin_transaction($link);

    try {
        $existingSql = "SELECT id FROM delivery_confirmations WHERE delivery_id = ? OR (idempotency_key IS NOT NULL AND idempotency_key = ?) LIMIT 1";
        $stmt = mysqli_prepare($link, $existingSql);
        if (!$stmt) {
            throw new Exception('Failed to prepare existing record query: ' . mysqli_error($link));
        }
        mysqli_stmt_bind_param($stmt, 'ss', $deliveryId, $idempotencyKey);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $existingRow = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($existingRow) {
            $confirmationId = $existingRow['id'];
            $deleteSql = "DELETE FROM delivery_confirmation_items WHERE confirmation_id = ?";
            $stmt = mysqli_prepare($link, $deleteSql);
            if (!$stmt) {
                throw new Exception('Failed to prepare delete items: ' . mysqli_error($link));
            }
            mysqli_stmt_bind_param($stmt, 'i', $confirmationId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $updateSql = "UPDATE delivery_confirmations SET order_no = ?, customer_code = ?, delivery_date = ?, delivery_timestamp = ?, received_by_name = ?, received_by_role = ?, national_id_or_staff_id = ?, contact_phone = ?, signed_at = ?, overall_notes = ?, idempotency_key = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = mysqli_prepare($link, $updateSql);
            if (!$stmt) {
                throw new Exception('Failed to prepare update confirmation: ' . mysqli_error($link));
            }
            mysqli_stmt_bind_param($stmt, 'sssssssssssi', $orderNo, $customerCode, $deliveryDateSql, $deliveryTimestampSql, $receivedByName, $receivedByRole, $nationalIdOrStaffId, $contactPhone, $signedAtSql, $overallNotes, $idempotencyKey, $confirmationId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $insertSql = "INSERT INTO delivery_confirmations (delivery_id, order_no, customer_code, delivery_date, delivery_timestamp, received_by_name, received_by_role, national_id_or_staff_id, contact_phone, signed_at, overall_notes, idempotency_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($link, $insertSql);
            if (!$stmt) {
                throw new Exception('Failed to prepare insert confirmation: ' . mysqli_error($link));
            }
            mysqli_stmt_bind_param($stmt, 'ssssssssssss', $deliveryId, $orderNo, $customerCode, $deliveryDateSql, $deliveryTimestampSql, $receivedByName, $receivedByRole, $nationalIdOrStaffId, $contactPhone, $signedAtSql, $overallNotes, $idempotencyKey);
            mysqli_stmt_execute($stmt);
            $confirmationId = mysqli_insert_id($link);
            mysqli_stmt_close($stmt);
        }

        $itemSql = "INSERT INTO delivery_confirmation_items (confirmation_id, item_no, npc_code, batch, delivered_quantity, accepted_quantity, rejected_quantity, uom, reason_code, reason_detail, evidence_urls, expiry_date, product_code, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($link, $itemSql);
        if (!$stmt) {
            throw new Exception('Failed to prepare insert item: ' . mysqli_error($link));
        }

        foreach ($items as $item) {
            $itemNo = trim((string)($item['itemNo'] ?? ''));
            $npcCode = trim((string)($item['npcCode'] ?? ''));
            $batch = trim((string)($item['batch'] ?? '')) ?: null;
            $deliveredQuantity = intval($item['deliveredQuantity'] ?? 0);
            $acceptedQuantity = intval($item['acceptedQuantity'] ?? 0);
            $rejectedQuantity = intval($item['rejectedQuantity'] ?? 0);
            $uom = trim((string)($item['uom'] ?? '')) ?: null;
            $expiryDate = parseDate($item['expiryDate'] ?? '');
            $productCode = trim((string)($item['productCode'] ?? '')) ?: null;
            $notes = trim((string)($item['notes'] ?? '')) ?: null;
            $reasonCode = null;
            $reasonDetail = null;
            $evidenceUrls = null;

            if (isset($item['rejection']) && is_array($item['rejection'])) {
                $reasonCode = trim((string)($item['rejection']['reasonCode'] ?? '')) ?: null;
                $reasonDetail = trim((string)($item['rejection']['reasonDetail'] ?? '')) ?: null;
                $evidence = $item['rejection']['evidenceUrls'] ?? null;
                if (is_array($evidence)) {
                    $evidenceUrls = json_encode(array_values(array_filter(array_map('trim', $evidence))));
                } elseif (is_string($evidence) && trim($evidence) !== '') {
                    $evidenceUrls = json_encode([trim($evidence)]);
                }
            }

            if ($npcCode === '') {
                throw new Exception('Every item must include npcCode');
            }

            mysqli_stmt_bind_param($stmt, 'issiiissssssss', $confirmationId, $itemNo, $npcCode, $batch, $deliveredQuantity, $acceptedQuantity, $rejectedQuantity, $uom, $reasonCode, $reasonDetail, $evidenceUrls, $expiryDate, $productCode, $notes);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to insert item: ' . mysqli_stmt_error($stmt));
            }
        }

        mysqli_stmt_close($stmt);
        mysqli_commit($link);
        return ['success' => true, 'confirmationId' => $confirmationId];
    } catch (Exception $e) {
        mysqli_rollback($link);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Self-healing: adds the two columns applyDeliveryToStock() needs to remember whether a
 * confirmation's accepted quantities have already been pushed into the stock ledger, the
 * same information_schema-guarded pattern the pharmacy/stock/api/_*.php files already use.
 * Safe to call on every request.
 */
function ensureDeliveryStockColumns($link) {
    $cols = [];
    $res = mysqli_query($link, "SELECT COLUMN_NAME FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'delivery_confirmations'");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) $cols[] = $row['COLUMN_NAME'];
    }
    if (!in_array('stock_applied_at', $cols, true)) {
        mysqli_query($link, "ALTER TABLE delivery_confirmations ADD COLUMN stock_applied_at DATETIME NULL AFTER idempotency_key");
    }
    if (!in_array('stock_apply_summary', $cols, true)) {
        mysqli_query($link, "ALTER TABLE delivery_confirmations ADD COLUMN stock_apply_summary TEXT NULL AFTER stock_applied_at");
    }
}

/**
 * Pushes each accepted-quantity line of a confirmed RMS delivery straight into the store-side
 * stock ledger - the same effect the pharmacist used to have to reproduce by hand afterward
 * under "Manual entry" (Receive Stock), for the batch/expiry/quantity RMS actually reported.
 *
 * Only called once the delivery has already been accepted by RMS and saved locally
 * (saveDeliveryConfirmationLocal() above), so a problem here never blocks the confirmation
 * itself - at worst a line is left for the pharmacist to key in by hand, and that reason is
 * reported back to the frontend instead of silently doing nothing.
 *
 * Idempotency: saveDeliveryConfirmationLocal() already lets the same delivery_id/
 * idempotency_key be resubmitted (it updates the existing confirmation row rather than
 * inserting a new one), which a network retry can genuinely trigger. Stock inserts are not
 * naturally idempotent the same way an UPSERT is, so this checks stock_applied_at first and,
 * if the delivery has already been applied once, returns the summary that was recorded then
 * instead of crediting the same stock a second time. A confirmation that needs correcting
 * after stock was already applied should be corrected via a manual stock entry/adjustment,
 * not by resubmitting the confirmation - resubmitting only replaces the audit-trail row, it
 * will not re-run or adjust the stock side.
 *
 * Returns ['applied' => [...], 'skipped' => [...], 'alreadyApplied' => bool].
 */
function applyDeliveryToStock($link, $confirmationId, array $input) {
    ensureDeliveryStockColumns($link);

    $chk = mysqli_prepare($link, 'SELECT stock_applied_at, stock_apply_summary FROM delivery_confirmations WHERE id = ?');
    mysqli_stmt_bind_param($chk, 'i', $confirmationId);
    mysqli_stmt_execute($chk);
    $chkRow = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
    mysqli_stmt_close($chk);
    if ($chkRow && !empty($chkRow['stock_applied_at'])) {
        $prev = json_decode((string) $chkRow['stock_apply_summary'], true);
        if (!is_array($prev)) $prev = ['applied' => [], 'skipped' => []];
        $prev['alreadyApplied'] = true;
        return $prev;
    }

    $orderNo = trim((string) ($input['orderNo'] ?? ''));
    $deliveryDateSql = parseDate($input['deliveryDate'] ?? '');
    $today = date('Y-m-d');
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $levels = isset($_SESSION['levels']) ? (string) $_SESSION['levels'] : '0';

    $applied = [];
    $skipped = [];

    if ($levels !== '3') {
        // Every other place in this codebase that writes to `stock` requires store-manager
        // (level 3) access - stay consistent rather than let this one path bypass it. The
        // confirmation to RMS has already gone through by the time this runs, so nothing
        // here blocks that; it only decides whether we also touch the local stock ledger.
        foreach ((array) ($input['items'] ?? []) as $item) {
            $npc = trim((string) ($item['npcCode'] ?? ''));
            if ($npc === '' || (int) ($item['acceptedQuantity'] ?? 0) <= 0) continue;
            $skipped[] = ['npc_code' => $npc, 'reason' => 'not applied automatically - your account is not store-manager (level 3); enter this line manually'];
        }
        $summary = ['applied' => $applied, 'skipped' => $skipped, 'alreadyApplied' => false];
        $json = json_encode($summary);
        $st = mysqli_prepare($link, 'UPDATE delivery_confirmations SET stock_applied_at = NOW(), stock_apply_summary = ? WHERE id = ?');
        mysqli_stmt_bind_param($st, 'si', $json, $confirmationId);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
        return $summary;
    }

    foreach ((array) ($input['items'] ?? []) as $item) {
        $npc = trim((string) ($item['npcCode'] ?? ''));
        if ($npc === '') continue;
        $accepted = (int) ($item['acceptedQuantity'] ?? 0);
        $batch = trim((string) ($item['batch'] ?? ''));
        $expiry = parseDate($item['expiryDate'] ?? '');

        if ($accepted <= 0) { $skipped[] = ['npc_code' => $npc, 'reason' => 'nothing accepted on this line']; continue; }
        if (!$expiry) { $skipped[] = ['npc_code' => $npc, 'reason' => 'missing or invalid expiry date - enter this line manually']; continue; }

        $mapSt = mysqli_prepare($link, 'SELECT prod_id FROM rms_product_map WHERE rms_npc_code = ? LIMIT 1');
        mysqli_stmt_bind_param($mapSt, 's', $npc);
        mysqli_stmt_execute($mapSt);
        $mapRow = mysqli_fetch_assoc(mysqli_stmt_get_result($mapSt));
        mysqli_stmt_close($mapSt);
        if (!$mapRow) {
            $skipped[] = ['npc_code' => $npc, 'reason' => 'not mapped to a local product yet - map it under RMS > Consumption mapping, then enter this line manually'];
            continue;
        }
        $prodId = (int) $mapRow['prod_id'];

        // Best-effort buying price, from what this item was actually ordered at (RMS's
        // delivery-details response carries no price of its own to compare against).
        $pa = 0.0;
        if ($orderNo !== '') {
            $priceSt = mysqli_prepare($link, 'SELECT poi.price FROM purchase_order_items poi
                                               JOIN purchase_orders po ON po.id = poi.order_id
                                               WHERE po.order_number = ? AND poi.npc_code = ?
                                               ORDER BY poi.id DESC LIMIT 1');
            mysqli_stmt_bind_param($priceSt, 'ss', $orderNo, $npc);
            mysqli_stmt_execute($priceSt);
            $priceRow = mysqli_fetch_assoc(mysqli_stmt_get_result($priceSt));
            mysqli_stmt_close($priceSt);
            if ($priceRow && (float) $priceRow['price'] > 0) $pa = (float) $priceRow['price'];
        }

        mysqli_begin_transaction($link);
        try {
            $lastSt = mysqli_prepare($link, 'SELECT balance FROM stock WHERE prod_id = ? ORDER BY stock_id DESC LIMIT 1');
            mysqli_stmt_bind_param($lastSt, 'i', $prodId);
            mysqli_stmt_execute($lastSt);
            $lastRow = mysqli_fetch_assoc(mysqli_stmt_get_result($lastSt));
            mysqli_stmt_close($lastSt);
            $balance = ($lastRow ? (int) $lastRow['balance'] : 0) + $accepted;

            $dateSql = $deliveryDateSql ?: $today;
            $from = 'RMS delivery' . ($orderNo !== '' ? ' ' . $orderNo : '');
            if (strlen($from) > 70) $from = substr($from, 0, 70);

            $insSt = mysqli_prepare($link, 'INSERT INTO stock (prod_id, date, from_to, batchno, expdate, received, balance, user) VALUES (?,?,?,?,?,?,?,?)');
            mysqli_stmt_bind_param($insSt, 'isssiiii', $prodId, $dateSql, $from, $batch, $expiry, $accepted, $balance, $userId);
            if (!mysqli_stmt_execute($insSt)) throw new Exception(mysqli_stmt_error($insSt));
            $stockId = (int) mysqli_insert_id($link);
            mysqli_stmt_close($insSt);

            // Same 20% markup formula new_stock1.php / stock.php's `receive` action uses -
            // only applied when we actually found what this item was ordered at, since
            // guessing a price would be worse than leaving the existing one alone.
            if ($pa > 0) {
                $unitPrice = $pa + (20 * $pa) / 100;
                $upSt = mysqli_prepare($link, 'UPDATE products SET unit_price = ?, date = ?, verified = 0 WHERE prod_id = ?');
                mysqli_stmt_bind_param($upSt, 'dsi', $unitPrice, $dateSql, $prodId);
                mysqli_stmt_execute($upSt);
                mysqli_stmt_close($upSt);
            }

            mysqli_commit($link);
            $applied[] = [
                'npc_code' => $npc, 'prod_id' => $prodId, 'stock_id' => $stockId,
                'received' => $accepted, 'balance' => $balance, 'batchno' => $batch,
                'expdate' => $expiry, 'priced' => $pa > 0,
            ];
        } catch (Exception $e) {
            @mysqli_rollback($link);
            $skipped[] = ['npc_code' => $npc, 'reason' => 'could not write to stock: ' . $e->getMessage()];
        }
    }

    $summary = ['applied' => $applied, 'skipped' => $skipped, 'alreadyApplied' => false];
    $json = json_encode($summary);
    $st = mysqli_prepare($link, 'UPDATE delivery_confirmations SET stock_applied_at = NOW(), stock_apply_summary = ? WHERE id = ?');
    mysqli_stmt_bind_param($st, 'si', $json, $confirmationId);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);

    return $summary;
}
