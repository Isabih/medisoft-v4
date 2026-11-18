<?php
ini_set('display_errors', 0);     // Turn OFF inline warnings (prevents breaking JSON)
ini_set('display_startup_errors', 0);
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

            // --- FIX: Remove unlink entirely (causing permission denied)
            // $debug_path = __DIR__ . '/debug_diagnostic.txt';
            // if (file_exists($debug_path)) {
            //     @unlink($debug_path);
            // }

            $sql = "SELECT * FROM diag_client 
                    WHERE client_id = ? AND date = ? AND `deleted` = 0 
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$client_id, $date]);

            return $stmt->rowCount() > 0;

        } catch (Exception $e) {
            error_log("CheckDiagnostic error: " . $e->getMessage());
            return false;
        }
    }
}
