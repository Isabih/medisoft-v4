<?php

require_once __DIR__ . '/../../../link2.php';

class AddressModel {

    private $conn;

    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->connect();

            if (!$this->conn) {
                throw new Exception("Database connection failed.");
            }

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            exit;
        }
    }

    public function fetchByFosaId($fosaid) {
        try {
            $stmt = $this->conn->prepare("
                SELECT *
                FROM address
                WHERE fosaid = :fosaid
            ");

            $stmt->bindParam(":fosaid", $fosaid, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetch() ?: null;

        } catch (PDOException $e) {
            return null;
        }
    }

    public function updateByFosaId($fosaid, $percentage, $offline) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE address
                SET percentage = :percentage,
                    offline = :offline
                WHERE fosaid = :fosaid
            ");

            $stmt->bindParam(":percentage", $percentage, PDO::PARAM_INT);
            $stmt->bindParam(":offline", $offline, PDO::PARAM_INT);
            $stmt->bindParam(":fosaid", $fosaid, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            return false;
        }
    }
}