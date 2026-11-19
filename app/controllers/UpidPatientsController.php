<?php
class UpidPatientsController {
	private $model;

	public function __construct($model) {
		$this->model = $model;
	}

	public function processUpids() {
		$clients = $this->model->getEligibleClients();
		$processed = 0;
		$skipped = 0;

		foreach ($clients as $client) {
			$client_id = $client['client_id'];
			$upid = $this->model->getBestUpid($client_id); // pick only the best one

			if ($upid && !$this->model->isDuplicateUpid($upid['upid'])) {
				$patient_id = $this->model->getPatientId($client_id);
				if ($patient_id) {
					$this->model->insertUpidPatient($upid, $patient_id, $client_id);
					$processed++;
				} else {
					$skipped++;
				}
			} else {
				$skipped++;
			}
		}

		return [
			'status' => 'success',
			'processed' => $processed,
			'skipped' => $skipped,
			'message' => "$processed UPIDs inserted/updated. $skipped skipped due to duplication or missing patient."
		];
	}
}
