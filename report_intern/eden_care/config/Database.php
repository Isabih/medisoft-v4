<?php
class OnlineDatabase
{
  private $host = "104.251.216.154";
  private $db_name = "rhie_medisoft_db";
  private $username = "root";
  private $password = "raymond1";
  public $conn;
  public function connect()
  {
    $this->conn = null;
    try {
      $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
      $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
      echo "Connection Error: " . $e->getMessage();
    }
    return $this->conn;
  }
}