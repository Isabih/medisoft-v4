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

    if ($receivedByName === '' || $receivedByRole === '' || $nationalIdOrStaffId === '' || $contactPhone === '' || $signedAt === '') {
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
