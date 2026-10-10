<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=remera", "root", "raymond1");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    // Step 1: Get all TM rows from the view
    $query = "SELECT * FROM cashier_details_create_TM_view";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        // Step 2: Insert into orders
        $per = date('F-Y', strtotime($row['tm_date'])); // Format
        $user = $row['user'] ?? 6; // Default user if not provided
        $insertOrder = "
            INSERT INTO orders (client_id, voucher_no, item, type, unityp, quantity, service, period, date, status, insured, user)
            VALUES (:client_id, 0, :item, 'TM', :unityp, :quantity, 17, :period, :date, 1, 0, :user)
        ";

        $orderStmt = $pdo->prepare($insertOrder);
        $orderStmt->execute([
            ':client_id' => $row['client_id'],
            ':item' => $row['item'],
            ':unityp' => $row['unityp'],
            ':quantity' => $row['quantity'],
            ':period' => $per,
            ':date' => $row['tm_date'],
            ':user' => $user ?? 6 // Default user if not provided
        ]);

        $orderId = $pdo->lastInsertId();

        // Step 3: Insert into receipts using receipt info from the view
        $insertReceipt = "
            INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date)
            VALUES (:receipt_id, :client_id, :order_id, :receipt_date)
        ";

        $receiptStmt = $pdo->prepare($insertReceipt);
        $receiptStmt->execute([
            ':receipt_id' => $row['receipt_id'],
            ':client_id' => $row['client_id'],
            ':order_id' => $orderId,
            ':receipt_date' => $row['receipt_date']
        ]);
    }

    echo "✅ TM services inserted successfully.";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
