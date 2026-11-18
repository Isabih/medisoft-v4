<?php
class Vitael
{
    private $conn;
    private $table = "vitael_sign";

    public $id;
    public $vitael;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getAll()
    {
        $query = "SELECT * FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}