<?php
require_once __DIR__ . '/../../models/address/AddressModel.php';

class AddressController {

    private $model;

    public function __construct() {
        $this->model = new AddressModel();
    }

    // ================= FETCH =================
    public function getAddressByFosaId($fosaid) {
        // Validate FOSAID
        if (!is_numeric($fosaid) || $fosaid <= 0) {
            return json_encode([
                "status" => "error",
                "message" => "Invalid FOSAID"
            ]);
        }

        // Fetch from model
        $result = $this->model->fetchByFosaId((int)$fosaid);

        // Check if a record was found
        if ($result === null) {
            return json_encode([
                "status" => "error",
                "message" => "No record found"
            ]);
        }

        // Return all columns
        return json_encode([
            "status" => "success",
            "data" => $result
        ]);
    }

    // ================= UPDATE =================
    public function updateAddress($data) {
        // Ensure required fields are present
        if (!isset($data['fosaid'], $data['percentage'], $data['offline'])) {
            return json_encode([
                "status" => "error",
                "message" => "All fields are required"
            ]);
        }

        // Cast values to integers
        $fosaid = (int)$data['fosaid'];
        $percentage = (int)$data['percentage'];
        $offline = (int)$data['offline'];

        // Validate inputs
        if ($fosaid <= 0) {
            return json_encode([
                "status" => "error",
                "message" => "Invalid FOSAID"
            ]);
        }

        if ($percentage < 0 || $percentage > 100) {
            return json_encode([
                "status" => "error",
                "message" => "Percentage must be between 0 and 100"
            ]);
        }

        if (!in_array($offline, [0, 1], true)) {
            return json_encode([
                "status" => "error",
                "message" => "Offline must be 0 or 1"
            ]);
        }

        // Update via model
        $updated = $this->model->updateByFosaId($fosaid, $percentage, $offline);

        // Return response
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