<?php
class Database
{
  private $host = "104.251.216.154";
  private $port = "5432";
  private $db_name = "medisoft_db";
  private $username = "postgres";
  private $password = "raymond1";
  public $conn;

  public function connect()
  {
    $this->conn = null;
    try {
      $this->conn = new PDO(
        "pgsql:host=" . $this->host . ";port=". $this->port.";dbname=" . $this->db_name,
        $this->username,
        $this->password
      );
      $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $exception) {
      echo "Connection error: " . $exception->getMessage();
    }
    return $this->conn;
  }
}