<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/Database.php';

class CheckDiagnostic
{
    private $db;

    public function __construct()
    {
        $database = new Database(true);
        $this->db = $database->connect();
    }

    public function checkDiagnosticExists($client_id, $date)
    {
        try {
            $sql = "SELECT * FROM diag_client WHERE client_id = ? AND date = ? AND `deleted` = 0 LIMIT 10";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$client_id, $date]);

            $count = $stmt->rowCount();
            return $count > 0;
        } catch (Exception $e) {
            // Optionally log to PHP error log or just return false
            error_log("CheckDiagnostic error: " . $e->getMessage());
            return false;
        }
    }
}
