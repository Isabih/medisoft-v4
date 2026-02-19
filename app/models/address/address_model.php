<?php
class AddressModel {

    private $conn;

    public function __construct() {

        try {
            $this->conn = new PDO(
                "mysql:host=localhost;dbname=your_database;charset=utf8mb4",
                "root",
                ""
            );

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (PDOException $e) {

            echo json_encode([
                "status" => "error",
                "message" => "Database connection failed"
            ]);
            exit;
        }
    }

    // ================= FETCH =================
    public function fetchByFosaId($fosaid) {

        try {

            $stmt = $this->conn->prepare("
                SELECT fosaid, percentage, offline_status
                FROM addresses
                WHERE fosaid = :fosaid
            ");

            $stmt->bindParam(":fosaid", $fosaid, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetch();

        } catch (PDOException $e) {
            return false;
        }
    }

    // ================= UPDATE =================
    public function updateByFosaId($fosaid, $percentage, $offline_status) {

        try {

            $stmt = $this->conn->prepare("
                UPDATE addresses
                SET percentage = :percentage,
                    offline_status = :offline_status
                WHERE fosaid = :fosaid
            ");

            $stmt->bindParam(":percentage", $percentage, PDO::PARAM_INT);
            $stmt->bindParam(":offline_status", $offline_status, PDO::PARAM_INT);
            $stmt->bindParam(":fosaid", $fosaid, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            return false;
        }
    }
}
