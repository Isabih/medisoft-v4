<?php

require_once __DIR__ . '/../../models/anc/DeliveryReportModel.php';

class DeliveryReportController
{
    private DeliveryReportModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new DeliveryReportModel($db);
    }

    /**
     * Get Delivery Report Statistics
     */
    public function getReport(): array
    {
        $period = trim($_GET['period'] ?? '');

        if ($period === '') {
            $period = date('Y-m');
        }

        if (!$this->isValidPeriod($period)) {
            return [
                'success' => false,
                'message' => 'Invalid period format. Expected YYYY-MM.'
            ];
        }

        try {

            $data = $this->model->getDeliveryStatistics($period);

            return [
                'success' => true,
                'period'  => $period,
                'data'    => $data
            ];
        } catch (Throwable $e) {

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Validate YYYY-MM format
     */
    private function isValidPeriod(string $period): bool
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
            return false;
        }

        [$year, $month] = explode('-', $period);

        return checkdate((int)$month, 1, (int)$year);
    }
}