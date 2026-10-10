<?php
    /**
     * api/cashier/report/incomeReport.php
     *
     * Returns summary or detailed income reports between two dates,
     * now with formatted numbers for all totals.
     *
     * @package MedisoftV2\Api\Reports
     */

    session_start();
    header('Content-Type: application/json');

    require_once __DIR__ . '/../../../config/db.php';

    function sendResponse(string $status, $data): void {
        echo json_encode(['status' => $status, 'data' => $data]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse('error', 'Only POST method allowed');
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $from  = trim($input['from'] ?? '');
    $to    = trim($input['to']   ?? '');
    $full  = !empty($input['full']);

    if (!$from || !$to) {
        sendResponse('error', 'Both `from` and `to` dates are required');
    }

    try {
        // Fetch HC & district
        $hdr = $pdo
            ->query("SELECT hc,district FROM address LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);

        // Get distinct item/type combos from orders via receipts
        $comboStmt = $pdo->prepare(<<<SQL
            SELECT DISTINCT o.item, o.type
              FROM receipts r
              JOIN orders   o ON r.order_id = o.order_id
             WHERE o.date BETWEEN :from AND :to
               AND r.active = 1
             ORDER BY o.item ASC
        SQL
        );
        $comboStmt->execute(['from'=>$from,'to'=>$to]);
        $combos = $comboStmt->fetchAll(PDO::FETCH_ASSOC);

        // Name‐lookup statements
        $lookups = [
            'consommable' => $pdo->prepare("SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1"),
            'med'         => $pdo->prepare("SELECT description       FROM products       WHERE prod_id = :id LIMIT 1"),
            'act'         => $pdo->prepare("SELECT act               FROM acts            WHERE act_id   = :id LIMIT 1"),
        ];

        // Prepare order‐line query
        $lineStmt = $pdo->prepare(<<<SQL
            SELECT o.quantity, o.unityp
              FROM receipts r
              JOIN orders   o ON r.order_id = o.order_id
             WHERE o.item = :item
               AND o.type = :type
               AND o.date BETWEEN :from AND :to
               AND r.active = 1
        SQL
        );

        $entries    = [];
        $grandTotal = 0.0;
        $counter    = 1;

        foreach ($combos as $row) {
            $item = $row['item'];
            $type = $row['type'];

            // Sum up quantity & total
            $lineStmt->execute(['item'=>$item,'type'=>$type,'from'=>$from,'to'=>$to]);
            $qtySum = 0;
            $subtotal = 0.0;
            while ($r = $lineStmt->fetch(PDO::FETCH_ASSOC)) {
                $q = (int)$r['quantity'];
                $u = (float)$r['unityp'];
                $qtySum   += $q;
                $subtotal += $q * $u;
            }

            // Resolve human‐friendly name
            $name = $item;
            if ($type === 'consommable') {
                $lookups['consommable']->execute(['id'=>$item]);
                $name = $lookups['consommable']->fetchColumn() ?: $item;
            } elseif ($type === 'med') {
                $lookups['med']->execute(['id'=>$item]);
                $name = $lookups['med']->fetchColumn() ?: $item;
            } elseif (in_array($type, ['TM','soins','ambulance','consultation','laboratoire','hospitalisation'], true)) {
                $lookups['act']->execute(['id'=>$item]);
                $act = $lookups['act']->fetchColumn();
                $name = $type === 'TM' ? "TM-{$act}" : ($act ?: $item);
            }

            $entries[] = [
                'no'              => $counter++,
                'type'            => $type,
                'item_id'         => $item,
                'item'            => $name,
                'quantity'        => $qtySum,
                'total'           => $subtotal,
                'formatted_total' => number_format($subtotal),
            ];
            $grandTotal += $subtotal;
        }

        // Build final response
        $response = [
            'hc'          => $hdr['hc']       ?? 'UNKNOWN',
            'district'    => $hdr['district'] ?? 'UNKNOWN',
            'date_range'  => [$from, $to],
            'grand_total' => $grandTotal,
            'formatted'   => [
                'grand_total' => number_format($grandTotal) . ' FRW',
            ],
        ];

        if ($full) {
            $response['rows'] = $entries;
        }

        sendResponse('success', $response);

    } catch (PDOException $e) {
        sendResponse('error', 'Database error: ' . $e->getMessage());
    }
