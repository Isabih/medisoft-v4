<?php
require_once  __DIR__ . '/../../../link2.php';

class Fiche
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    public function getPatientReport()
    {
        $query = "SELECT * FROM patients ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
