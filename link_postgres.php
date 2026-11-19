<?php
class DatabasePgsql
{
  private $host = "localhost";
  private $port = "3307";
  private $db_name = "remera_new";
  private $username = "root";
  private $password = "password123";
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
