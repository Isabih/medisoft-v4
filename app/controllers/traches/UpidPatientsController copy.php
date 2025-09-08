<?php
class UpidPatientsController {
	private $model;

	public function __construct($model) {
		$this->model = $model;
	}

	public function processUpids() {
		$clients = $this->model->getEligibleClients();
		$success = 0;

		foreach ($clients as $client) {
			$client_id = $client['client_id'];
			$upids = $this->model->getUpidInfo($client_id);

			foreach ($upids as $upid) {
				if (!$this->model->isDuplicateUpid($upid['upid'])) {
					$patient_id = $this->model->getPatientId($client_id);
					if ($patient_id) {
						$this->model->insertUpidPatient($upid, $patient_id, $client_id);
						$success++;
					}
				}
			}
		}

		return [
			'status' => 'success',
			'processed' => $success,
			'message' => "$success UPIDs inserted/updated successfully."
		];
	}
}
