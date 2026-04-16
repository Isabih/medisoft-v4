<?php
// app/controllers/cashier/FilterTwoDatesController.php

require_once __DIR__ . '/../../models/cashier/FilterTwoDatesModel.php';

class FilterTwoDatesController
{
	private FilterTwoDatesModel $model;

	public function __construct(PDO $db)
	{
		$this->model = new FilterTwoDatesModel($db);
	}

	public function handle($start, $end)
	{
		if (!$start || !$end) {
			return [
				"status" => "error",
				"message" => "start and end dates are required"
			];
		}

		$rows = $this->model->getOrdersBetweenDates($start, $end);

		$globalTotal = $this->model->getOrdersTotal($start, $end);
		$debtTotal   = $this->model->getDebtTotal($start, $end);
		$refundTotal = $this->model->getReimbursementTotal($start, $end);
		if ($refundTotal === null) {
			$refundTotal = 0;
		}

		$netTotal = 0;//$globalTotal - $refundTotal;

		return [
			"status" => "success",
			"startDate" => $start,
			"endDate" => $end,
			"global_total" => $globalTotal,
			"debt_total" => $debtTotal,
			"reimbursement_total" => $refundTotal,
			"net_total" => $netTotal,
			"data" => $rows
		];
	}
}
