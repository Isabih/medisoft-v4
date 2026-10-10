<?php
class Database {
    private $host = "104.251.216.154";
    private $db_name = "rhie_medisoft_db";
    private $username = "root";
    private $password = "raymond1";
    public $conn;

    public function connect() {
        $this->conn = null;
        try {
            // Set connection timeout to avoid long waits
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4;connect_timeout=5", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Set additional timeouts
            $this->conn->setAttribute(PDO::ATTR_TIMEOUT, 5);
        } catch(PDOException $e) {
            // Log connection error with more details
            error_log("Database Connection Failed: " . $e->getMessage() . " | Host: " . $this->host . " | DB: " . $this->db_name);
            return null;
        }
        return $this->conn;
    }
}