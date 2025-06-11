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
            if (file_exists('debug_diagnostic.txt')) {
                unlink('debug_diagnostic.txt'); // Remove old debug file
            }

            $sql = "SELECT * FROM diag_client WHERE client_id = ? AND date = ? AND `deleted` = 0 LIMIT 10";
            $stmt = $this->db->prepare($sql);

            file_put_contents('debug_diagnostic.txt', "Running query with: [$client_id, $date]\n", FILE_APPEND);

            $stmt->execute([$client_id, $date]);

            $count = $stmt->rowCount();
            file_put_contents('debug_diagnostic.txt', "Row count: $count\n", FILE_APPEND);

            return $count > 0;
        } catch (Exception $e) {
            file_put_contents('debug_diagnostic.txt', "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }
}