<?php
class UpidPatientsModel {
	private $conn;

	public function __construct($db) {
		$this->conn = $db;
	}

	// Clients that exist in both patients and upids but not upid_patients
	public function getEligibleClients() {
		$sql = "SELECT DISTINCT c.client_id
			FROM clients c
			INNER JOIN patients p ON c.client_id = p.client_id
			INNER JOIN upids u ON c.client_id = u.client_id
			LEFT JOIN upid_patients up ON c.client_id = up.client_id
			WHERE up.client_id IS NULL
		";
		return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	// Get best UPID with 6-digit date prefix preferred
	public function getBestUpid($client_id) {
		$sql = "SELECT * FROM upids WHERE client_id = ? AND upid != '' AND CHAR_LENGTH(document_number) <= 16 ORDER BY CASE WHEN LEFT(upid, 6) REGEXP '^[0-9]{6}$' THEN 0 ELSE 1 END, upid ASC LIMIT 1
		";
		$stmt = $this->conn->prepare($sql);
		$stmt->execute([$client_id]);
		return $stmt->fetch(PDO::FETCH_ASSOC);
	}

	public function isDuplicateUpid($upid) {
		$sql = "SELECT COUNT(*) FROM upid_patients WHERE upid = ?";
		$stmt = $this->conn->prepare($sql);
		$stmt->execute([$upid]);
		return $stmt->fetchColumn() > 0;
	}

	public function getPatientId($client_id) {
		$sql = "SELECT patient_id FROM patients WHERE client_id = ? LIMIT 1";
		$stmt = $this->conn->prepare($sql);
		$stmt->execute([$client_id]);
		return $stmt->fetchColumn();
	}

	public function insertUpidPatient($upidData, $patient_id, $client_id) {
		$sql = "INSERT INTO upid_patients (upid_id, upid, document_type, document_number, patient_id,client_id, status) VALUES (?, ?, ?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE upid = VALUES(upid), updated_at = CURRENT_TIMESTAMP
		";
		$stmt = $this->conn->prepare($sql);
		return $stmt->execute([
			$upidData['upid_id'], $upidData['upid'], $upidData['document_type'],
			$upidData['document_number'], $patient_id, $client_id
		]);
	}
}
