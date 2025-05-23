<?php
class ClientData
{
    private $conn;
    private $table = "ncds";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getVitalSignsWithNames()
    {
        $query = "SELECT cd.client_id, cd.value, cd.comment, cd.vitael_id, v.vitael, cd.date_admission FROM ncds cd LEFT JOIN vitael_sign v ON cd.vitael_id = v.id WHERE cd.value IS NOT NULL";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}