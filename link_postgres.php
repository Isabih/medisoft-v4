<?php
class Database
{
  private $host = "localhost";
<<<<<<< HEAD
  private $port = "3307";
  private $db_name = "remera_new";
  private $username = "root";
  private $password = "password123";
  public $conn;


=======
  private $port = "5433";
  private $db_name = "medisoft_db";
  private $username = "postgres";
  private $password = "raymond1";
  public $conn;

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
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
