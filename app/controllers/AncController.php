<?php
require_once __DIR__ . '/../models/AncPatientsModel.php';

class AncController
{
    private $model;

    public function __construct($conn)
    {
        $this->model = new AncPatientsModel($conn);
    }

    public function getPaymentStatusByDateRange($from, $to)
    {
        $result = $this->model->getPaymentStatusByDateRange($from, $to);
        echo json_encode($result ?? []);
    }

    public function searchMaleByUPID($upid)
    {
        $result = $this->model->getMaleByUPID($upid);
        echo json_encode($result ?? []);
    }

    public function linkPartner($femaleId, $maleId)
    {
        $success = $this->model->linkPartner($femaleId, $maleId);

        if ($success) {
            echo json_encode(["success" => true, "message" => "Partner linked successfully"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Failed to link partner"]);
        }
    }
}
