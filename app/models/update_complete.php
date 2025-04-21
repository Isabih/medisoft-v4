<?php
require_once __DIR__ . '/../config/Database.php';

class Complete
{
    private $db;

    public function __construct()
    {
        $database = new Database(true);  // Use PDO for the database connection
        $this->db = $database->connect();
    }


    public function updateComplete()
    {
        $this->db->beginTransaction();
        if (isset($_POST['complete'])) {


            try {
                $sql = "UPDATE clientts SET token_end = NOW() WHERE client_id = :code AND date = :date";

                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':code', $_POST['code'], PDO::PARAM_INT);
                $stmt->bindParam(':date', $_POST['date'], PDO::PARAM_STR);
                $stmt->execute();

                $this->db->commit();
                return ['status' => 'success', 'message' => 'Complete updated successfully'];
            } catch (Exception $e) {
                $this->db->rollBack();
                return ['status' => 'error', 'message' => $e->getMessage()];
            }
        }
    }
}