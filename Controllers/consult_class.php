<?php
require_once "../link2.php"; 

class Database {
    protected $conn;
    protected $table;

    public function __construct($table) {
        $this->conn = DBConnection::connect();
        $this->table = $table;
    }

    // Create Record
    public function create($data) {
        $columns = implode(", ", array_keys($data));
        $placeholders = implode(", ", array_fill(0, count($data), "?"));
        $query = "INSERT INTO $this->table ($columns) VALUES ($placeholders)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param(str_repeat("s", count($data)), ...array_values($data));
        return $stmt->execute();
    }

    // Read Records
    public function read($conditions = "") {
        $query = "SELECT * FROM $this->table $conditions";
        return $this->conn->query($query);
    }

    // Update Record
    public function update($data, $where) {
        $set = implode(", ", array_map(fn($key) => "$key = ?", array_keys($data)));
        $query = "UPDATE $this->table SET $set WHERE $where";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param(str_repeat("s", count($data)), ...array_values($data));
        return $stmt->execute();
    }

    // Delete Record
    public function delete($where) {
        $query = "DELETE FROM $this->table WHERE $where";
        return $this->conn->query($query);
    }
}
?>
