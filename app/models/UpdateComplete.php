<?php
require_once __DIR__ . '/../logics/ReceiptSequenceLock.php';

require_once __DIR__ . '/../../link2.php';

class Complete
{
	private $db;

	public function __construct()
	{
		$database = new Database(true);  // Use PDO
		$this->db = $database->connect();
	}

	public function updateComplete()
	{
		$this->db->beginTransaction();

		$code = $_POST['code'] ?? null;
		$date = $_POST['date'] ?? null;

		if ($code && $date) {
			try {
				$sql = "UPDATE clientts SET token_end = NOW() WHERE client_id = :code AND date = :date";

				$stmt = $this->db->prepare($sql);
				$stmt->bindParam(':code', $code, PDO::PARAM_INT);
				$stmt->bindParam(':date', $date, PDO::PARAM_STR);
				$stmt->execute();

				$this->db->commit();

				return ['status' => 'success', 'message' => 'Complete updated successfully'];
			} catch (Exception $e) {
				$this->db->rollBack();
				return ['status' => 'error', 'message' => $e->getMessage()];
			}
		} else {
			return ['status' => 'error', 'message' => 'Missing code or date'];
		}
	}

	public function insertTmAndReceipt()
	{
		$receiptLockAcquired = false;

            try {
                ReceiptSequenceLock::acquire($this->db);
                $receiptLockAcquired = true;

                $this->db->beginTransaction();
            } catch (Throwable $e) {
                if ($receiptLockAcquired) {
                    ReceiptSequenceLock::release($this->db);
                }

                throw $e;
            }

		try {
			$client_id = $_POST['client_id'] ?? null;
			$voucher_no = $_POST['voucher_no'] ?? 0;
			$service = $_POST['service'] ?? null;
			$period = $_POST['date'] ?? date('F-Y', strtotime($_POST['date'] ?? date('Y-m-d')));
			$date = $_POST['date'] ?? date('Y-m-d');
			$user = $_POST['user'] ?? '';
			$item = $_POST['tm_item'] ?? 'TM-' . ($_POST['insu'] ?? 'UNKNOWN');
			$type = $_POST['type'] ?? 'TM';
			$unityp = $_POST['unityp'] ?? 200;
			$tmAmb = $_POST['ambulance'] ?? 0;
			$insured = 0;
			$quantity = $_POST['quantity'] ?? 1;
			$status = 'finished';

			if (!$client_id || !$date || !$service || !$user) {
				throw new Exception("Missing required TM or receipt fields.");
			}

			// Check if the TM item (e.g., TM-MUSA) already exists
			$checkSql = "SELECT order_id FROM orders WHERE client_id = :client_id AND item = :item AND date = :date";
			$checkStmt = $this->db->prepare($checkSql);
			$checkStmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date
			]);
			$existingOrderId = $checkStmt->fetchColumn();

			if (!$existingOrderId) {
				// Insert only if 'TM-MUSA' doesn't already exist
				$insertSql = "INSERT INTO orders (client_id, voucher_no, item, type, unityp, quantity, service, period, date, status, insured, user) VALUES (:client_id, :voucher_no, :item, :type, :unityp, :quantity, :service, :period, :date, :status, :insured, :user)";
				$insertStmt = $this->db->prepare($insertSql);
				$insertStmt->execute([
					':client_id' => $client_id,
					':voucher_no' => $voucher_no,
					':item' => $item,
					':type' => $type,
					':unityp' => $unityp,
					':quantity' => $quantity,
					':service' => $service,
					':period' => $period,
					':date' => $date,
					':status' => $status,
					':insured' => $insured,
					':user' => $user
				]);
			}

			// Insert TM-AMB if ambulance fee is greater than 0
			if ($tmAmb > 0) {
				$insertAmbulanceSql = "INSERT INTO orders (client_id, voucher_no, item, type, unityp, quantity, service, period, date, status, insured, user) VALUES (:client_id, :voucher_no, :item, :type, :unityp, :quantity, :service, :period, :date, :status, :insured, :user)";
				$insertAmbulanceStmt = $this->db->prepare($insertAmbulanceSql);
				$insertAmbulanceStmt->execute([
					':client_id' => $client_id,
					':voucher_no' => $voucher_no,
					':item' => 'TM-AMB',
					':type' => $type,
					':unityp' => $tmAmb,
					':quantity' => 1,
					':service' => $service,
					':period' => $period,
					':date' => $date,
					':status' => $status,
					':insured' => $insured,
					':user' => $user
				]);
			}

			// Generate new receipt ID
			$new_receipt_id = ReceiptSequenceLock::nextId($this->db);

			$orders = $this->db->prepare("
                            SELECT order_id
                            FROM orders
                            WHERE client_id = :client_id
                              AND date = :date
                              AND status = 'finished'
                              AND deleted = 0
                            ORDER BY order_id
                            FOR UPDATE
                        ");

                        $orders->execute([
                            ':client_id' => $client_id,
                            ':date' => $date
                        ]);

                        $orderList = $orders->fetchAll(PDO::FETCH_COLUMN);

			if (empty($orderList)) {
				throw new Exception("No finished orders found for receipt.");
			}


                        // Check receipts and active payment reservations.
                        $placeholders = implode(
                            ',',
                            array_fill(0, count($orderList), '?')
                        );

                        $receiptCheck = $this->db->prepare("
                            SELECT order_id
                            FROM receipts
                            WHERE order_id IN ($placeholders)
                              AND deleted = 0
                            LIMIT 1
                        ");

                        $receiptCheck->execute($orderList);

                        if ($receiptCheck->fetchColumn() !== false) {
                            throw new RuntimeException(
                                'One or more orders already have a receipt.'
                            );
                        }

                        $paymentCheck = $this->db->prepare("
                            SELECT pti.order_id
                            FROM payment_transaction_items pti
                            JOIN payment_transactions pt
                              ON pt.id = pti.payment_transaction_id
                            WHERE pti.order_id IN ($placeholders)
                              AND pt.status IN ('PENDING', 'PAID')
                            LIMIT 1
                        ");

                        $paymentCheck->execute($orderList);

                        if ($paymentCheck->fetchColumn() !== false) {
                            throw new RuntimeException(
                                'One or more orders have a pending or paid payment.'
                            );
                        }

                        // Insert into receipts
			$insert = $this->db->prepare("INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date)
                                      VALUES (:receipt_id, :client_id, :order_id, :receipt_date)");
			foreach ($orderList as $order_id) {
				$insert->execute([
					':receipt_id' => $new_receipt_id,
					':client_id' => $client_id,
					':order_id' => $order_id,
					':receipt_date' => $date
				]);
			}

			// Update orders status to 1 (processed)
			$update = $this->db->prepare("UPDATE orders SET status = 1 WHERE client_id = :client_id AND date = :date AND status = 'finished'");
			$update->execute([':client_id' => $client_id, ':date' => $date]);

			$this->db->commit();

			return [
				"status" => "success",
				"message" => $existingOrderId ? "TM already existed, skipped insert. Receipt created." : "TM inserted and receipt created.",
				"receipt_id" => $new_receipt_id,
				"total_items" => count($orderList)
			];
		} catch (Throwable $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }

                    error_log(
                        'TM receipt settlement failed: ' . $e->getMessage()
                    );

                    return [
                        'status' => 'error',
                        'message' => 'Unable to complete the receipt. Please contact support.'
                    ];
                }
 finally {
                if ($receiptLockAcquired) {
                    ReceiptSequenceLock::release($this->db);
                }
            }
	}

	public function insertTm()
	{
		$this->db->beginTransaction();

		try {
			$client_id = $_POST['client_id'] ?? null;
			$voucher_no = $_POST['voucher_no'] ?? 0;
			$service = $_POST['service'] ?? null;
			$user = $_POST['user'] ?? '';
			$date = $_POST['date'] ?? date('Y-m-d');             // actual date
			$period = date('F-Y', strtotime($date));            // derive period from date
			$item = $_POST['tm_item'] ?? 'TM-' . ($_POST['insu'] ?? 'UNKNOWN');
			$type = $_POST['type'] ?? 'TM';
			$unityp = $_POST['unityp'] ?? 200;
			$insured = 0;
			$quantity = $_POST['quantity'] ?? 1;
			$status = 'finished';

			if (!$client_id || !$date) {
				throw new Exception("Missing client_id or date for TM.");
			}

			// Check if a deleted TM exists
			$checkDeleted = $this->db->prepare("SELECT order_id FROM orders WHERE client_id = :client_id AND item = :item AND date = :date AND deleted = 1");
			$checkDeleted->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date
			]);
			$deletedOrderId = $checkDeleted->fetchColumn();

			if ($deletedOrderId) {
				// Restore the deleted TM
				$restore = $this->db->prepare("UPDATE orders SET deleted = 0 WHERE order_id = :order_id");
				$restore->execute([':order_id' => $deletedOrderId]);
				$this->db->commit();
				return ['status' => 'success', 'message' => 'TM restored successfully', 'order_id' => $deletedOrderId];
			}

			// Check for duplicate active TM
			$checkSql = "SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND item = :item AND date = :date AND deleted = 0";
			$checkStmt = $this->db->prepare($checkSql);
			$checkStmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date,
			]);

			if ($checkStmt->fetchColumn() > 0) {
				$this->db->rollBack();
				return ['status' => 'error', 'message' => 'Duplicate entry: TM already submitted for this date.'];
			}

			// Insert new TM
			$sql = "INSERT INTO orders (client_id, voucher_no, item, type, unityp, quantity, service, period, date, status, insured, user) 
                VALUES (:client_id, :voucher_no, :item, :type, :unityp, :quantity, :service, :period, :date, :status, :insured, :user)";
			$stmt = $this->db->prepare($sql);

			$stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
			$stmt->bindParam(':voucher_no', $voucher_no, PDO::PARAM_INT);
			$stmt->bindParam(':item', $item, PDO::PARAM_STR);
			$stmt->bindParam(':type', $type, PDO::PARAM_STR);
			$stmt->bindParam(':unityp', $unityp, PDO::PARAM_INT);
			$stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
			$stmt->bindParam(':service', $service, PDO::PARAM_STR);
			$stmt->bindParam(':period', $period, PDO::PARAM_STR);
			$stmt->bindParam(':date', $date, PDO::PARAM_STR);
			$stmt->bindParam(':status', $status, PDO::PARAM_STR);
			$stmt->bindParam(':insured', $insured, PDO::PARAM_INT);
			$stmt->bindParam(':user', $user, PDO::PARAM_STR);

			$stmt->execute();
			$order_id = $this->db->lastInsertId();

			$this->db->commit();

			return ['status' => 'success', 'order_id' => $order_id, 'message' => 'TM inserted successfully'];
		} catch (Exception $e) {
			$this->db->rollBack();
			return ['status' => 'error', 'message' => $e->getMessage()];
		}
	}


	public function insertSignature()
	{
		$this->db->beginTransaction();

		$id = $_POST['client'] ?? null;
		$img = $_POST['image'] ?? null; // base64-encoded string
		$today = $_POST['date'] ?? date('Y-m-d H:i:s');


		try {
			// Check if already exists
			$stmt = $this->db->prepare("SELECT COUNT(*) FROM signatures WHERE client_id = ? AND date = ?");
			$stmt->execute([$id, $today]);
			$exists = $stmt->fetchColumn();

			if ($exists == 0) {
				// Insert new signature
				$insert = $this->db->prepare("INSERT INTO signatures (client_id, signature, date) VALUES (?, ?, ?)");
				$insert->execute([$id, $img, $today]);

				$this->db->commit();
				echo "✅ Signature saved.";
			} else {
				$this->db->rollBack(); // optional, since we didn't write yet
				echo "⚠️ Signature for this client already exists today.";
			}
		} catch (PDOException $e) {
			$this->db->rollBack();
			echo "❌ Error: " . $e->getMessage();
		}
	}

	public function tmExists($client_id, $item, $date)
{
    $sql = "SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND item = :item AND date = :date AND deleted = 0";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':client_id' => $client_id,
        ':item' => $item,
        ':date' => $date
    ]);
    return $stmt->fetchColumn() > 0;
}

	public function deleteTm()
	{
		$this->db->beginTransaction();

		try {
			$client_id = $_POST['client_id'] ?? null;
			$item = $_POST['tm_item'] ?? null;
			$date = $_POST['date'] ?? null;

			if (!$client_id || !$item || !$date) {
				throw new Exception("Missing client_id, item, or date for TM deletion.");
			}

			$sql = "UPDATE orders SET deleted = 1 
                WHERE client_id = :client_id AND item = :item AND date = :date AND deleted = 0";

			$stmt = $this->db->prepare($sql);
			$stmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date
			]);

			$this->db->commit();

			return [
				'status' => 'success',
				'message' => 'TM deleted successfully',
				'affected_rows' => $stmt->rowCount()
			];

		} catch (Exception $e) {
			$this->db->rollBack();
			return [
				'status' => 'error',
				'message' => $e->getMessage()
			];
		}
	}
	
public function getDb()
{
    return $this->db;
}


}
