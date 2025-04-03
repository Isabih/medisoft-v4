<?php
require_once __DIR__ . '/../config/Database.php';

class Consult
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Use PDO for the database connection
    $this->db = $database->connect();
  }
}