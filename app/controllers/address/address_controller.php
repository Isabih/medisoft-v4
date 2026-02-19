<?php
require_once __DIR__ . '/../../models/address/address_model.php';


class AddressController {

    private $model;

    public function __construct() {
        $this->model = new AddressModel();
    }

    // ================= FETCH =================
    public function getAddressByFosaId($fosaid) {

        if (!is_numeric($fosaid)) {
            return json_encode([
                "status" => "error",
                "message" => "Invalid FOSAID"
            ]);
        }

        $result = $this->model->fetchByFosaId((int)$fosaid);

        if ($result) {
            return json_encode([
                "status" => "success",
                "data" => $result
            ]);
        }

        return json_encode([
            "status" => "error",
            "message" => "No record found"
        ]);
    }

    // ================= UPDATE =================
    public function updateAddress($data) {

        // Required fields
        if (!isset($data['fosaid'], $data['percentage'], $data['offline_status'])) {
            return json_encode([
                "status" => "error",
                "message" => "All fields are required"
            ]);
        }

        $fosaid = $data['fosaid'];
        $percentage = $data['percentage'];
        $offline_status = $data['offline_status'];

        // Validation
        if (!is_numeric($fosaid)) {
            return json_encode([
                "status" => "error",
                "message" => "Invalid FOSAID"
            ]);
        }

        if (!is_numeric($percentage) || $percentage < 0 || $percentage > 100) {
            return json_encode([
                "status" => "error",
                "message" => "Percentage must be between 0 and 100"
            ]);
        }

        if (!in_array($offline_status, [0, 1], true)) {
            return json_encode([
                "status" => "error",
                "message" => "Offline status must be 0 or 1"
            ]);
        }

        $updated = $this->model->updateByFosaId(
            (int)$fosaid,
            (int)$percentage,
            (int)$offline_status
        );

        if ($updated) {
            return json_encode([
                "status" => "success",
                "message" => "Address updated successfully"
            ]);
        }

        return json_encode([
            "status" => "error",
            "message" => "Update failed or record not found"
        ]);
    }
}
