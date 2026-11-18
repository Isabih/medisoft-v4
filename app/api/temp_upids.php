<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed


$database = new Database();
$pdo = $database->connect();


$fosaStmt = $pdo->query("SELECT fosaid FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = str_pad((int)($fosaRow['fosaid'] ?? 0), 4, "0", STR_PAD_LEFT);

$stmt = $pdo->prepare("SELECT upid_id, upid, document_number FROM upid_patients WHERE document_type = 'TEMPID' AND status = 9");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$count_real = 0;
$count_failed = 0;

foreach ($rows as $row) {
	try {
		$upid_id = $row['upid_id'];
		$old_upid = $row['upid'];
		$doc_number = $row['document_number'];
		$documentType = (substr($doc_number, 0, 2) === 'TP') ? 'TEMPID' : 'NID';

		$data = json_encode([
			"documentType" => $documentType,
			"documentNumber" => $doc_number,
			"fosaid" => $fosaid
		]);

		$url = $hie_url . '/api/v1/citizens/getCitizen';
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Content-Length: ' . strlen($data)
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		if ($httpCode === 200 && $response) {
			$res = json_decode($response, true);
			if (isset($res['status']) && $res['status'] === 'ok' && isset($res['data']['upi'])) {
				$upid = htmlspecialchars($res['data']['upi']);
				$update = $pdo->prepare("UPDATE upid_patients SET upid = ?, status = 1, updated_at = NOW(), document_type = ? WHERE upid_id = ?");
				$update->execute([$upid, $documentType, $upid_id]);
				$count_real++;
				echo "✅ UPID updated for upid_id $upid_id: $upid\n";
			} else {
				throw new Exception("API returned invalid response for $upid_id: " . json_encode($res));
			}
		} else {
			throw new Exception("HTTP error ($httpCode) or CURL error: $curlError");
		}
	} catch (Exception $e) {
		$count_failed++;
		echo "❌ Error processing upid_id $upid_id: " . $e->getMessage() . "\n";
		// Optional: log to file or DB
		// file_put_contents('upid_errors.log', $e->getMessage()."\n", FILE_APPEND);
		continue; // Keep processing others
	}
}

echo "\nTotal UPIDs updated from API: $count_real\n";
echo "Total failed: $count_failed\n";
