<?php
class AddressModel {

    private $conn;

    public function __construct() {
        $host = "localhost";
        $dbname = "remeranew";    // your database name
        $username = "root";        // XAMPP default
        $password = "raymond1";    // your database password

        try {
            $this->conn = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password
            );

            // PDO settings
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            echo json_encode([
                "status" => "error",
                "message" => "Database connection failed: " . $e->getMessage()
            ]);
            exit;
        }
    }

    // ================= FETCH =================
    public function fetchByFosaId($fosaid) {
        try {
            // Select all columns
            $stmt = $this->conn->prepare("
                SELECT *
                FROM address
                WHERE fosaid = :fosaid
            ");
            $stmt->bindParam(":fosaid", $fosaid, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            // Return null if no record found
            return $result ?: null;

        } catch (PDOException $e) {
            return null;
        }
    }

    // ================= UPDATE =================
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

            // Return true if at least one row was updated
            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            return false;
        }
    }
}