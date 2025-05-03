<?php
require_once __DIR__ . '/../config/Database.php';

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

	public function insertTm()
	{
		$this->db->beginTransaction();

		try {
			$client_id = $_POST['client_id'] ?? null;
			$voucher_no = $_POST['voucher_no'] ?? 0;
			$service = $_POST['service'] ?? null;
			$period = $_POST['date'] ?? date('F-Y', strtotime($_POST['date'] ?? date('Y-m-d')));
			$date = $_POST['date'] ?? date('Y-m-d');
			$user = $_POST['user'] ?? '';

			if (!$client_id || !$date) {
				throw new Exception("Missing client_id or date TM.");
			}

			$item = $_POST['tm_item'] ?? 'TM-' . $_POST['insu'];
			$type = $_POST['type'] ?? 'TM';
			$unityp = $_POST['unityp'] ?? 200;
			$insured = 0;
			$quantity = $_POST['quantity'] ?? 1;
			$status = 'finished';

			$checkSql = "SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND item = :item AND date = :date";
			$checkStmt = $this->db->prepare($checkSql);
			$checkStmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date,
			]);

			if ($checkStmt->fetchColumn() > 0) {
				$this->db->rollBack();
				return ['status' => 'error', 'message' => 'Duplicate entry: already submitted for TM this date.'];
			}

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

			return ['status' => 'success', 'order_id' => $order_id];
		} catch (Exception $e) {
			$this->db->rollBack();
			return ['status' => 'error', 'message' => $e->getMessage()];
		}
	}

	public function insertTmOtherInsurance()
	{
		$this->db->beginTransaction();

		try {
			// Decode JSON input
			$json = file_get_contents("php://input");
			$data = json_decode($json, true);

			$client_id = $data['client_id'] ?? null;
			$voucher_no = $data['voucher_no'] ?? 0;
			$service = $data['service'] ?? null;
			$period = $data['date'] ?? date('F-Y');
			$date = $data['date'] ?? date('Y-m-d');
			$user = $data['user'] ?? '';
			$item = $data['tm_item'] ?? 'TM-' . ($data['insu'] ?? 'RSSB');
			$type = $data['type'] ?? 'TM';
			$unityp = $data['unityp'] ?? 200;
			$insured = 0;
			$quantity = $data['quantity'] ?? 1;
			$status = 'finished';

			if (!$client_id || !$date) {
				throw new Exception("Missing client_id or date TM.");
			}

			// Check for duplicate
			$checkSql = "SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND item = :item AND date = :date";
			$checkStmt = $this->db->prepare($checkSql);
			$checkStmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date,
			]);

			if ($checkStmt->fetchColumn() > 0) {
				$this->db->rollBack();
				return ['status' => 'error', 'message' => 'Duplicate entry: already submitted for TM this date.'];
			}

			// Insert into orders
			$sql = "INSERT INTO orders (client_id, voucher_no, item, type, unityp, quantity, service, period, date, status, insured, user) 
									VALUES (:client_id, :voucher_no, :item, :type, :unityp, :quantity, :service, :period, :date, :status, :insured, :user)";
			$stmt = $this->db->prepare($sql);
			$stmt->execute([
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

			// Get inserted order_id
			$order_id = $this->db->lastInsertId();

			// Generate new receipt ID
			$lastStmt = $this->db->query("SELECT MAX(receipt_id) AS last_id FROM receipts");
			$last = $lastStmt->fetch(PDO::FETCH_ASSOC);
			$new_receipt_id = $last['last_id'] ? $last['last_id'] + 1 : 1;

			// Insert into receipts
			$receiptStmt = $this->db->prepare("INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date) VALUES (:receipt_id, :client_id, :order_id, :receipt_date)");
			$receiptStmt->execute([
				':receipt_id' => $new_receipt_id,
				':client_id' => $client_id,
				':order_id' => $order_id,
				':receipt_date' => $date
			]);

			// Update order status to paid
			$updateStmt = $this->db->prepare("UPDATE orders SET status = 1 WHERE order_id = :order_id AND client_id = :client_id AND date = :date");
			$updateStmt->execute([
				':order_id' => $order_id,
				':client_id' => $client_id,
				':date' => $date
			]);

			$this->db->commit();

			return [
				'status' => 'success',
				'order_id' => $order_id,
				'receipt_id' => $new_receipt_id
			];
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

	public function checkTmExists($client_id, $item, $date)
	{
		try {
			$sql = "SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND item = :item AND date = :date";
			$stmt = $this->db->prepare($sql);
			$stmt->execute([
				':client_id' => $client_id,
				':item' => $item,
				':date' => $date
			]);

			if ($stmt->fetchColumn() > 0) {
				return ['status' => 'exists'];
			} else {
				return ['status' => 'not_found'];
			}
		} catch (Exception $e) {
			return ['status' => 'error', 'message' => $e->getMessage()];
		}
	}
}
